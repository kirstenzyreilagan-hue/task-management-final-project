<?php


class project
{
    private mysqli $conn;
    private array $allowedStatuses = ['Pending', 'Ongoing', 'Completed'];

    public function __construct(mysqli $db)
    {
        $this->conn = $db;
    }

    public function create(int $userId, array $data): bool
    {
        $name = trim($data['project_name'] ?? '');
        $desc = trim($data['description'] ?? '') !== '' ? trim($data['description']) : null;
        $startDate = !empty($data['start_date']) ? $data['start_date'] : null;
        $dueDate = !empty($data['due_date']) ? $data['due_date'] : null;
        $status = in_array($data['status'] ?? '', $this->allowedStatuses, true)
            ? $data['status']
            : 'Pending';

        $stmt = $this->conn->prepare(
            'INSERT INTO projects (user_id, project_name, description, start_date, due_date, status)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->bind_param('isssss', $userId, $name, $desc, $startDate, $dueDate, $status);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }

    public function getAllByUser(int $userId): array
    {
        $sql = 'SELECT p.*, COUNT(t.task_id) AS task_count
                FROM projects p
                LEFT JOIN tasks t ON p.project_id = t.project_id AND t.user_id = p.user_id
                WHERE p.user_id = ?
                GROUP BY p.project_id
                ORDER BY p.project_id DESC';
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $rows;
    }

    public function getById(int $projectId, int $userId): ?array
    {
        $stmt = $this->conn->prepare(
            'SELECT * FROM projects WHERE project_id = ? AND user_id = ?'
        );
        $stmt->bind_param('ii', $projectId, $userId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $row ?: null;
    }

    public function update(int $projectId, int $userId, array $data): bool
    {
        $name = trim($data['project_name'] ?? '');
        $desc = trim($data['description'] ?? '') !== '' ? trim($data['description']) : null;
        $startDate = !empty($data['start_date']) ? $data['start_date'] : null;
        $dueDate = !empty($data['due_date']) ? $data['due_date'] : null;
        $status = in_array($data['status'] ?? '', $this->allowedStatuses, true)
            ? $data['status']
            : 'Pending';

        $stmt = $this->conn->prepare(
            'UPDATE projects
             SET project_name = ?, description = ?, start_date = ?, due_date = ?, status = ?
             WHERE project_id = ? AND user_id = ?'
        );
        $stmt->bind_param('sssssii', $name, $desc, $startDate, $dueDate, $status, $projectId, $userId);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }

    public function delete(int $projectId, int $userId): bool
    {
        $stmt = $this->conn->prepare(
            'DELETE FROM projects WHERE project_id = ? AND user_id = ?'
        );
        $stmt->bind_param('ii', $projectId, $userId);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }
}
?>