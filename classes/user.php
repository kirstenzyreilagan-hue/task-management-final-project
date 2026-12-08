<?php

require_once __DIR__ . '/category.php';

class user
{
    private mysqli $conn;
    private array $allowedRoles = ['Student', 'Employee'];

    public function __construct(mysqli $db)
    {
        $this->conn = $db;
    }

    public function create(string $name, string $email, string $password, string $role): array
    {
        $name = trim($name);
        $email = trim(strtolower($email));

        if ($name === '' || $email === '' || strlen($password) < 6) {
            return ['success' => false, 'message' => 'Name, valid email, and password (min 6 chars) are required.'];
        }

        if (!in_array($role, $this->allowedRoles, true)) {
            return ['success' => false, 'message' => 'Role must be Student or Employee only.'];
        }

        // Check duplicate email
        $check = $this->conn->prepare('SELECT user_id FROM users WHERE email = ?');
        $check->bind_param('s', $email);
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            $check->close();
            return ['success' => false, 'message' => 'This email address is already registered.'];
        }
        $check->close();

        $hashed = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $this->conn->prepare(
            'INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)'
        );
        $stmt->bind_param('ssss', $name, $email, $hashed, $role);

        if ($stmt->execute()) {
            $newUserId = (int)$this->conn->insert_id;
            $stmt->close();

            // Automatically seed role-based default categories (To Do, In Progress, Waiting, Done)
            $categoryModel = new Category($this->conn);
            $categoryModel->seedRoleDefaults($newUserId, $role);

            return ['success' => true, 'user_id' => $newUserId, 'message' => 'Account created successfully!'];
        }

        $stmt->close();
        return ['success' => false, 'message' => 'Failed to create account.'];
    }

    public function login(string $email, string $password): array
    {
        $email = trim(strtolower($email));
        $stmt = $this->conn->prepare(
            'SELECT user_id, name, email, password, role, created_at FROM users WHERE email = ?'
        );
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($user && password_verify($password, $user['password'])) {
            return ['success' => true, 'user' => $user];
        }

        return ['success' => false, 'message' => 'Invalid email or password.'];
    }

    public function getById(int $userId): ?array
    {
        $stmt = $this->conn->prepare(
            'SELECT user_id, name, email, role, created_at FROM users WHERE user_id = ?'
        );
/*added this
        if(!$stmt){
            die('SQL Prepare Error: ' . $this->conn->error);
        }
*/
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $row ?: null;
    }

    public function update(int $userId, string $name, string $email, string $role, ?string $newPassword = null): array
    {
        $name = trim($name);
        $email = trim(strtolower($email));

        if ($name === '' || $email === '') {
            return ['success' => false, 'message' => 'Name and email are required.'];
        }

        if (!in_array($role, $this->allowedRoles, true)) {
            return ['success' => false, 'message' => 'Role must be Student or Employee only.'];
        }

        // Prevent duplicate email owned by another user
        $check = $this->conn->prepare('SELECT user_id FROM users WHERE email = ? AND user_id != ?');
        $check->bind_param('si', $email, $userId);
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            $check->close();
            return ['success' => false, 'message' => 'That email is already in use by another account.'];
        }
        $check->close();

        if ($newPassword !== null && trim($newPassword) !== '') {
            if (strlen($newPassword) < 6) {
                return ['success' => false, 'message' => 'New password must be at least 6 characters.'];
            }
            $hashed = password_hash($newPassword, PASSWORD_DEFAULT);
            $stmt = $this->conn->prepare(
                'UPDATE users SET name = ?, email = ?, role = ?, password = ? WHERE user_id = ?'
            );
            $stmt->bind_param('ssssi', $name, $email, $role, $hashed, $userId);
        } else {
            $stmt = $this->conn->prepare(
                'UPDATE users SET name = ?, email = ?, role = ? WHERE user_id = ?'
            );
            $stmt->bind_param('sssi', $name, $email, $role, $userId);
        }

        $ok = $stmt->execute();
        $stmt->close();

        return $ok
            ? ['success' => true, 'message' => 'Account settings updated successfully.']
            : ['success' => false, 'message' => 'Unable to update account settings.'];
    }
}

?>