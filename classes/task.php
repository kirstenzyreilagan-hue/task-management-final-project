<?php


class task
{
    private mysqli $conn;
    private array $allowedPriorities = ['Low', 'Medium', 'High'];
    private array $allowedStatuses = ['Pending', 'Ongoing', 'Completed'];

    public function __construct(mysqli $db)
    {
        $this->conn = $db;
    }

    private function formatDateTime(?string $input): ?string
    {
        if (empty($input)) {
            return null;
        }
        return str_replace('T', ' ', $input) . (strlen($input) === 16 ? ':00' : '');
    }

    public function create(int $userId, array $data): bool
    {
        $categoryId = !empty($data['category_id']) ? (int)$data['category_id'] : null;
        $projectId = !empty($data['project_id']) ? (int)$data['project_id'] : null;
        $title = trim($data['task_title'] ?? '');
        $desc = trim($data['description'] ?? '') !== '' ? trim($data['description']) : null;
        $priority = in_array($data['priority'] ?? '', $this->allowedPriorities, true)
            ? $data['priority']
            : 'Medium';
        $status = in_array($data['status'] ?? '', $this->allowedStatuses, true)
            ? $data['status']
            : 'Pending';
        $dueDate = $this->formatDateTime($data['due_date'] ?? null);

        $stmt = $this->conn->prepare(
            'INSERT INTO tasks (user_id, category_id, project_id, task_title, description, priority, status, due_date)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->bind_param(
            'iiisssss',
            $userId,
            $categoryId,
            $projectId,
            $title,
            $desc,
            $priority,
            $status,
            $dueDate
        );
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }

    public function getAllByUser(int $userId, ?int $categoryFilter = null, ?string $statusFilter = null): array
    {
        $sql = 'SELECT t.*, c.category_name, p.project_name
                FROM tasks t
                LEFT JOIN categories c ON t.category_id = c.category_id
                LEFT JOIN projects p ON t.project_id = p.project_id
                WHERE t.user_id = ?';
        $types = 'i';
        $params = [$userId];

        if ($categoryFilter !== null && $categoryFilter > 0) {
            $sql .= ' AND t.category_id = ?';
            $types .= 'i';
            $params[] = $categoryFilter;
        }

        if ($statusFilter !== null && in_array($statusFilter, $this->allowedStatuses, true)) {
            $sql .= ' AND t.status = ?';
            $types .= 's';
            $params[] = $statusFilter;
        }

        $sql .= ' ORDER BY t.created_at DESC';

        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $rows;
    }

    public function getRecentByUser(int $userId, int $limit = 6): array
    {
        $sql = 'SELECT t.*, c.category_name, p.project_name
                FROM tasks t
                LEFT JOIN categories c ON t.category_id = c.category_id
                LEFT JOIN projects p ON t.project_id = p.project_id
                WHERE t.user_id = ?
                ORDER BY t.created_at DESC
                LIMIT ?';
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param('ii', $userId, $limit);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $rows;
    }

    public function getStats(int $userId): array
    {
        $sql = "SELECT
                    COUNT(*) AS total,
                    SUM(CASE WHEN status = 'Pending' THEN 1 ELSE 0 END) AS pending,
                    SUM(CASE WHEN status = 'Ongoing' THEN 1 ELSE 0 END) AS ongoing,
                    SUM(CASE WHEN status = 'Completed' THEN 1 ELSE 0 END) AS completed
                FROM tasks
                WHERE user_id = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $stats = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        return [
            'total' => (int)($stats['total'] ?? 0),
            'pending' => (int)($stats['pending'] ?? 0),
            'ongoing' => (int)($stats['ongoing'] ?? 0),
            'completed' => (int)($stats['completed'] ?? 0)
        ];
    }

    public function getById(int $taskId, int $userId): ?array
    {
        $stmt = $this->conn->prepare(
            'SELECT * FROM tasks WHERE task_id = ? AND user_id = ?'
        );
        $stmt->bind_param('ii', $taskId, $userId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $row ?: null;
    }

    public function update(int $taskId, int $userId, array $data): bool
    {
        $categoryId = !empty($data['category_id']) ? (int)$data['category_id'] : null;
        $projectId = !empty($data['project_id']) ? (int)$data['project_id'] : null;
        $title = trim($data['task_title'] ?? '');
        $desc = trim($data['description'] ?? '') !== '' ? trim($data['description']) : null;
        $priority = in_array($data['priority'] ?? '', $this->allowedPriorities, true)
            ? $data['priority']
            : 'Medium';
        $status = in_array($data['status'] ?? '', $this->allowedStatuses, true)
            ? $data['status']
            : 'Pending';
        $dueDate = $this->formatDateTime($data['due_date'] ?? null);

        $stmt = $this->conn->prepare(
            'UPDATE tasks
             SET category_id = ?, project_id = ?, task_title = ?, description = ?,
                 priority = ?, status = ?, due_date = ?
             WHERE task_id = ? AND user_id = ?'
        );
        $stmt->bind_param(
            'iisssssii',
            $categoryId,
            $projectId,
            $title,
            $desc,
            $priority,
            $status,
            $dueDate,
            $taskId,
            $userId
        );
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }

    public function delete(int $taskId, int $userId): bool
    {
        $stmt = $this->conn->prepare(
            'DELETE FROM tasks WHERE task_id = ? AND user_id = ?'
        );
        $stmt->bind_param('ii', $taskId, $userId);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }
}
?>