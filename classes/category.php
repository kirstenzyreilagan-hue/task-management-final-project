<?php


class category{
    private mysqli $conn;

    public function __construct(mysqli $db)
    {
        $this->conn = $db;
    }

    public function getRoleDefaultPresets(string $role): array
    {
        if ($role === 'Employee') {
            return [
                ['To Do', 'Queued work deliverables, errands, and upcoming personal tasks.'],
                ['In Progress', 'Active workplace tasks and daily responsibilities currently underway.'],
                ['Waiting', 'Items pending manager approval, client feedback, or external confirmation.'],
                ['Done', 'Completed deliverables, reports, and finished personal tasks.']
            ];
        }

        // Default presets for Student role
        return [
            ['To Do', 'Upcoming assignments, readings, and exam prep not yet started.'],
            ['In Progress', 'Coursework, lab exercises, and study tasks currently being worked on.'],
            ['Waiting', 'Submissions awaiting professor feedback, grades, or clearance.'],
            ['Done', 'Completed assignments, quizzes, and personal study goals.']
        ];
    }

    public function seedRoleDefaults(int $userId, string $role): void
    {
        $presets = $this->getRoleDefaultPresets($role);
        $checkStmt = $this->conn->prepare(
            'SELECT category_id FROM categories WHERE user_id = ? AND category_name = ?'
        );
        $insertStmt = $this->conn->prepare(
            'INSERT INTO categories (user_id, category_name, description) VALUES (?, ?, ?)'
        );

        foreach ($presets as [$name, $desc]) {
            $checkStmt->bind_param('is', $userId, $name);
            $checkStmt->execute();
            $res = $checkStmt->get_result();

            if ($res->num_rows === 0) {
                $insertStmt->bind_param('iss', $userId, $name, $desc);
                $insertStmt->execute();
            }
        }

        $checkStmt->close();
        $insertStmt->close();
    }

    public function create(int $userId, string $name, ?string $description): bool
    {
        $name = trim($name);
        $desc = trim((string)$description) !== '' ? trim((string)$description) : null;

        $stmt = $this->conn->prepare(
            'INSERT INTO categories (user_id, category_name, description) VALUES (?, ?, ?)'
        );
        $stmt->bind_param('iss', $userId, $name, $desc);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }

    public function getAllByUser(int $userId): array
    {
        $sql = 'SELECT c.*, COUNT(t.task_id) AS task_count
                FROM categories c
                LEFT JOIN tasks t ON c.category_id = t.category_id AND t.user_id = c.user_id
                WHERE c.user_id = ?
                GROUP BY c.category_id
                ORDER BY c.category_id ASC';
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $rows;
    }

    public function getById(int $categoryId, int $userId): ?array
    {
        $stmt = $this->conn->prepare(
            'SELECT * FROM categories WHERE category_id = ? AND user_id = ?'
        );
        $stmt->bind_param('ii', $categoryId, $userId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $row ?: null;
    }

    public function update(int $categoryId, int $userId, string $name, ?string $description): bool
    {
        $name = trim($name);
        $desc = trim((string)$description) !== '' ? trim((string)$description) : null;

        $stmt = $this->conn->prepare(
            'UPDATE categories SET category_name = ?, description = ?
             WHERE category_id = ? AND user_id = ?'
        );
        $stmt->bind_param('ssii', $name, $desc, $categoryId, $userId);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }

    public function delete(int $categoryId, int $userId): bool
    {
        $stmt = $this->conn->prepare(
            'DELETE FROM categories WHERE category_id = ? AND user_id = ?'
        );
        $stmt->bind_param('ii', $categoryId, $userId);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }
}

?>