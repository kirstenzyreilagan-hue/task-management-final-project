<?php
// classes/Reminder.php

class Reminder
{
    private mysqli $conn;
    private array $allowedStatuses = ['Pending', 'Sent'];

    public function __construct(mysqli $db)
    {
        $this->conn = $db;
    }

    private function formatDateTime(string $input): string
    {
        return str_replace('T', ' ', $input) . (strlen($input) === 16 ? ':00' : '');
    }

    private function taskBelongsToUser(int $taskId, int $userId): bool
    {
        $stmt = $this->conn->prepare(
            'SELECT task_id FROM tasks WHERE task_id = ? AND user_id = ?'
        );
        $stmt->bind_param('ii', $taskId, $userId);
        $stmt->execute();
        $exists = $stmt->get_result()->num_rows > 0;
        $stmt->close();
        return $exists;
    }

    public function create(int $userId, array $data): bool
    {
        $taskId = (int)($data['task_id'] ?? 0);
        if (!$this->taskBelongsToUser($taskId, $userId)) {
            return false;
        }

        $reminderDate = $this->formatDateTime($data['reminder_date'] ?? '');
        $message = trim($data['message'] ?? '');
        $status = in_array($data['notification_status'] ?? '', $this->allowedStatuses, true)
            ? $data['notification_status']
            : 'Pending';

        $stmt = $this->conn->prepare(
            'INSERT INTO reminders (task_id, user_id, reminder_date, message, notification_status)
             VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->bind_param('iisss', $taskId, $userId, $reminderDate, $message, $status);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }

    public function getAllByUser(int $userId): array
    {
        $sql = 'SELECT r.*, t.task_title, t.due_date AS task_due_date, t.priority, u.name, u.email, u.role
                FROM reminders r
                INNER JOIN tasks t ON r.task_id = t.task_id
                INNER JOIN users u ON r.user_id = u.user_id
                WHERE r.user_id = ?
                ORDER BY r.reminder_date ASC';
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $rows;
    }

    public function getUpcomingAlerts(int $userId, int $limit = 5): array
    {
        $sql = "SELECT r.*, t.task_title, t.due_date AS task_due_date
                FROM reminders r
                INNER JOIN tasks t ON r.task_id = t.task_id
                WHERE r.user_id = ? AND r.notification_status = 'Pending'
                ORDER BY r.reminder_date ASC
                LIMIT ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param('ii', $userId, $limit);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $rows;
    }

    public function getById(int $reminderId, int $userId): ?array
    {
        $stmt = $this->conn->prepare(
            'SELECT * FROM reminders WHERE reminder_id = ? AND user_id = ?'
        );
        $stmt->bind_param('ii', $reminderId, $userId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $row ?: null;
    }

    public function getByIdWithUser(int $reminderId, int $userId): ?array
    {
        $sql = 'SELECT r.*, t.task_title, t.due_date AS task_due_date, t.priority,
                       u.name, u.email, u.role
                FROM reminders r
                INNER JOIN tasks t ON r.task_id = t.task_id
                INNER JOIN users u ON r.user_id = u.user_id
                WHERE r.reminder_id = ? AND r.user_id = ?';
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param('ii', $reminderId, $userId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $row ?: null;
    }

    public function getDuePendingWithUser(int $userId): array
    {
        $now = date('Y-m-d H:i:s');
        $sql = "SELECT r.*, t.task_title, t.due_date AS task_due_date, t.priority,
                       u.name, u.email, u.role
                FROM reminders r
                INNER JOIN tasks t ON r.task_id = t.task_id
                INNER JOIN users u ON r.user_id = u.user_id
                WHERE r.user_id = ?
                  AND r.notification_status = 'Pending'
                  AND r.reminder_date <= ?
                ORDER BY r.reminder_date ASC";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param('is', $userId, $now);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $rows;
    }

    public function dispatchDueAlerts(int $userId, Mailer $mailer): array
    {
        $dueReminders = $this->getDuePendingWithUser($userId);
        $sentCount = 0;
        $failedCount = 0;
        $lastError = '';

        foreach ($dueReminders as $rem) {
            $result = $mailer->sendDeadlineAlert($rem);
            if ($result['success']) {
                $this->markAsSent((int)$rem['reminder_id'], $userId);
                $sentCount++;
            } else {
                $failedCount++;
                $lastError = $result['error'];
            }
        }

        return [
            'checked' => count($dueReminders),
            'sent'    => $sentCount,
            'failed'  => $failedCount,
            'error'   => $lastError
        ];
    }

    public function sendSingleAlert(int $reminderId, int $userId, Mailer $mailer): array
    {
        $rem = $this->getByIdWithUser($reminderId, $userId);
        if (!$rem) {
            return ['success' => false, 'message' => 'Reminder not found.'];
        }

        $result = $mailer->sendDeadlineAlert($rem);
        if ($result['success']) {
            $this->markAsSent($reminderId, $userId);
            return [
                'success' => true,
                'message' => 'Deadline alert emailed to ' . $rem['email'] . ' and marked as Sent.'
            ];
        }

        return [
            'success' => false,
            'message' => 'Email failed: ' . $result['error']
        ];
    }

    public function update(int $reminderId, int $userId, array $data): bool
    {
        $taskId = (int)($data['task_id'] ?? 0);
        if (!$this->taskBelongsToUser($taskId, $userId)) {
            return false;
        }

        $reminderDate = $this->formatDateTime($data['reminder_date'] ?? '');
        $message = trim($data['message'] ?? '');
        $status = in_array($data['notification_status'] ?? '', $this->allowedStatuses, true)
            ? $data['notification_status']
            : 'Pending';

        $stmt = $this->conn->prepare(
            'UPDATE reminders
             SET task_id = ?, reminder_date = ?, message = ?, notification_status = ?
             WHERE reminder_id = ? AND user_id = ?'
        );
        $stmt->bind_param('isssii', $taskId, $reminderDate, $message, $status, $reminderId, $userId);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }

    public function markAsSent(int $reminderId, int $userId): bool
    {
        $stmt = $this->conn->prepare(
            "UPDATE reminders SET notification_status = 'Sent'
             WHERE reminder_id = ? AND user_id = ?"
        );
        $stmt->bind_param('ii', $reminderId, $userId);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }

    public function delete(int $reminderId, int $userId): bool
    {
        $stmt = $this->conn->prepare(
            'DELETE FROM reminders WHERE reminder_id = ? AND user_id = ?'
        );
        $stmt->bind_param('ii', $reminderId, $userId);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }
}
?>