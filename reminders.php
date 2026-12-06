<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/classes/auth.php';
require_once __DIR__ . '/classes/reminder.php';
require_once __DIR__ . '/classes/task.php';

auth::requireLogin();
$db = (new Database())->getConnection();
$userId = auth::userId();

$reminderModel = new Reminder($db);
$taskModel = new Task($db);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $ok = $reminderModel->create($userId, $_POST);
        auth::setFlash($ok ? 'success' : 'danger', $ok ? 'Reminder scheduled.' : 'Failed to create reminder.');
    } elseif ($action === 'update') {
        $ok = $reminderModel->update((int)$_POST['reminder_id'], $userId, $_POST);
        auth::setFlash($ok ? 'success' : 'danger', $ok ? 'Reminder updated.' : 'Failed to update reminder.');
    } elseif ($action === 'mark_sent') {
        $ok = $reminderModel->markAsSent((int)$_POST['reminder_id'], $userId);
        auth::setFlash($ok ? 'success' : 'danger', $ok ? 'Reminder marked as Sent.' : 'Update failed.');
    } elseif ($action === 'delete') {
        $ok = $reminderModel->delete((int)$_POST['reminder_id'], $userId);
        auth::setFlash($ok ? 'success' : 'danger', $ok ? 'Reminder deleted.' : 'Delete failed.');
    }

    header('Location: reminders.php');
    exit;
}

$editReminder = isset($_GET['edit']) ? $reminderModel->getById((int)$_GET['edit'], $userId) : null;
$tasks = $taskModel->getAllByUser($userId);
$reminders = $reminderModel->getAllByUser($userId);

$pageTitle = 'Reminders';
require_once __DIR__ . '/includes/header.php';
?>

<h1 class="h3 mb-4">Deadline Reminders & Alerts</h1>

<div class="row g-4">
    <!-- Create / Update Reminder Form -->
    <div class="col-12 lg:col-4">
        <div class="card">
            <div class="card-header bg-white">
                <h2 class="h6 mb-0"><?= $editReminder ? 'Edit Reminder' : 'Schedule Reminder' ?></h2>
            </div>
            <div class="card-body">
                <?php if (empty($tasks)): ?>
                    <div class="alert alert-info small mb-0">
                        Create at least one task in <a href="tasks.php">Tasks Management</a> before adding a reminder.
                    </div>
                <?php else: ?>
                    <form method="POST">
                        <input type="hidden" name="action" value="<?= $editReminder ? 'update' : 'create' ?>">
                        <?php if ($editReminder): ?>
                            <input type="hidden" name="reminder_id" value="<?= (int)$editReminder['reminder_id'] ?>">
                        <?php endif; ?>

                        <div class="mb-3">
                            <label class="form-label">Linked Task *</label>
                            <select name="task_id" class="form-select" required>
                                <option value="">-- Select Task --</option>
                                <?php foreach ($tasks as $t): ?>
                                    <option value="<?= (int)$t['task_id'] ?>"
                                        <?= ((int)($editReminder['task_id'] ?? 0) === (int)$t['task_id']) ? 'selected' : '' ?>>
                                        <?= auth::escape($t['task_title']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Reminder Date & Time *</label>
                            <?php $remDate = !empty($editReminder['reminder_date']) ? date('Y-m-d\TH:i', strtotime($editReminder['reminder_date'])) : ''; ?>
                            <input type="datetime-local" name="reminder_date" class="form-control" required
                                   value="<?= auth::escape($remDate) ?>">
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Alert Message *</label>
                            <input type="text" name="message" class="form-control" maxlength="255" required
                                   placeholder="e.g., Submit report before 5:00 PM"
                                   value="<?= auth::escape($editReminder['message'] ?? '') ?>">
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Notification Status</label>
                            <select name="notification_status" class="form-select">
                                <?php foreach (['Pending', 'Sent'] as $st): ?>
                                    <option value="<?= $st ?>" <?= (($editReminder['notification_status'] ?? 'Pending') === $st) ? 'selected' : '' ?>>
                                        <?= $st ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary flex-grow-1">
                                <?= $editReminder ? 'Update Reminder' : 'Save Reminder' ?>
                            </button>
                            <?php if ($editReminder): ?>
                                <a href="reminders.php" class="btn btn-outline-secondary">Cancel</a>
                            <?php endif; ?>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Reminders Queue -->
    <div class="col-12 lg:col-8">
        <div class="card">
            <div class="card-header bg-white">
                <h2 class="h6 mb-0">Scheduled Alerts (<?= count($reminders) ?>)</h2>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Task & Message</th>
                                <th>Trigger Time</th>
                                <th>Status</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if (empty($reminders)): ?>
                            <tr><td colspan="4" class="text-center text-muted py-4">No reminders scheduled.</td></tr>
                        <?php else: ?>
                            <?php foreach ($reminders as $r): ?>
                                <?php $isOverdue = ($r['notification_status'] === 'Pending' && strtotime($r['reminder_date']) <= time()); ?>
                                <tr class="<?= $isOverdue ? 'table-danger' : '' ?>">
                                    <td>
                                        <strong><?= auth::escape($r['task_title']) ?></strong>
                                        <div class="small text-muted"><?= auth::escape($r['message']) ?></div>
                                    </td>
                                    <td class="small">
                                        <?= date('M d, Y h:i A', strtotime($r['reminder_date'])) ?>
                                        <?php if ($isOverdue): ?>
                                            <div><span class="badge text-bg-danger">Alert Due</span></div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge <?= $r['notification_status'] === 'Sent' ? 'text-bg-success' : 'text-bg-warning' ?>">
                                            <?= auth::escape($r['notification_status']) ?>
                                        </span>
                                    </td>
                                    <td class="text-end text-nowrap">
                                        <?php if ($r['notification_status'] === 'Pending'): ?>
                                            <form method="POST" class="d-inline">
                                                <input type="hidden" name="action" value="mark_sent">
                                                <input type="hidden" name="reminder_id" value="<?= (int)$r['reminder_id'] ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-success">Mark Sent</button>
                                            </form>
                                        <?php endif; ?>
                                        <a href="reminders.php?edit=<?= (int)$r['reminder_id'] ?>" class="btn btn-sm btn-outline-primary">Edit</a>
                                        <form method="POST" class="d-inline" onsubmit="return confirm('Delete this reminder?');">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="reminder_id" value="<?= (int)$r['reminder_id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>