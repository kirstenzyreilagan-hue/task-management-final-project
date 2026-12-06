<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/classes/auth.php';
require_once __DIR__ . '/classes/task.php';
require_once __DIR__ . '/classes/reminder.php';

auth::requireLogin();
$db = (new Database())->getConnection();
$userId = auth::userId();

$taskModel = new Task($db);
$reminderModel = new Reminder($db);

$stats = $taskModel->getStats($userId);
$recentTasks = $taskModel->getRecentByUser($userId, 6);
$upcomingReminders = $reminderModel->getUpcomingAlerts($userId, 5);

$pageTitle = 'Dashboard';
require_once __DIR__ . '/includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h1 class="h3 mb-0">Dashboard</h1>
        <p class="text-muted mb-0">
            Personal <?= auth::escape(auth::userRole()) ?> Workspace for <?= auth::escape(auth::userName()) ?>
        </p>
    </div>
    <div class="d-flex gap-2">
        <a href="tasks.php" class="btn btn-primary btn-sm">+ Manage Tasks</a>
        <a href="reminders.php" class="btn btn-outline-secondary btn-sm">View Reminders</a>
    </div>
</div>

<!-- KPI Summary Cards -->
<div class="row g-3 mb-4">
    <div class="col-6 md:col-3">
        <div class="card text-center p-3">
            <span class="text-muted small">Total Tasks</span>
            <span class="h3 mb-0"><?= $stats['total'] ?></span>
        </div>
    </div>
    <div class="col-6 md:col-3">
        <div class="card text-center p-3">
            <span class="text-muted small">Pending</span>
            <span class="h3 text-warning mb-0"><?= $stats['pending'] ?></span>
        </div>
    </div>
    <div class="col-6 md:col-3">
        <div class="card text-center p-3">
            <span class="text-muted small">Ongoing</span>
            <span class="h3 text-info mb-0"><?= $stats['ongoing'] ?></span>
        </div>
    </div>
    <div class="col-6 md:col-3">
        <div class="card text-center p-3">
            <span class="text-muted small">Completed</span>
            <span class="h3 text-success mb-0"><?= $stats['completed'] ?></span>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Recent Tasks Table -->
    <div class="col-12 lg:col-8">
        <div class="card">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h2 class="h6 mb-0">Recent Tasks</h2>
                <a href="tasks.php" class="small text-decoration-none">See all tasks &rarr;</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Task</th>
                                <th>Category</th>
                                <th>Priority</th>
                                <th>Status</th>
                                <th>Due Date</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if (empty($recentTasks)): ?>
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">
                                    No tasks yet. Go to <a href="tasks.php">Tasks</a> to create your first item.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($recentTasks as $t): ?>
                                <?php
                                $prioClass = match ($t['priority']) {
                                    'High' => 'text-bg-danger',
                                    'Medium' => 'text-bg-warning',
                                    default => 'text-bg-secondary'
                                };
                                $statusClass = match ($t['status']) {
                                    'Completed' => 'text-bg-success',
                                    'Ongoing' => 'text-bg-info',
                                    default => 'text-bg-secondary'
                                };
                                ?>
                                <tr>
                                    <td>
                                        <strong><?= auth::escape($t['task_title']) ?></strong>
                                        <?php if (!empty($t['project_name'])): ?>
                                            <div class="small text-muted">Project: <?= auth::escape($t['project_name']) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= auth::escape($t['category_name'] ?? 'Uncategorized') ?></td>
                                    <td><span class="badge <?= $prioClass ?>"><?= auth::escape($t['priority']) ?></span></td>
                                    <td><span class="badge <?= $statusClass ?>"><?= auth::escape($t['status']) ?></span></td>
                                    <td class="small">
                                        <?= $t['due_date'] ? date('M d, Y h:i A', strtotime($t['due_date'])) : 'No deadline' ?>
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

    <!-- Upcoming Reminders Widget -->
    <div class="col-12 lg:col-4">
        <div class="card">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h2 class="h6 mb-0">Upcoming Deadline Alerts</h2>
                <a href="reminders.php" class="small text-decoration-none">Manage</a>
            </div>
            <div class="card-body">
                <?php if (empty($upcomingReminders)): ?>
                    <p class="text-muted small mb-0">No pending reminders scheduled.</p>
                <?php else: ?>
                    <div class="d-flex flex-column gap-3">
                        <?php foreach ($upcomingReminders as $rem): ?>
                            <?php $isDueNow = strtotime($rem['reminder_date']) <= time(); ?>
                            <div class="p-2 rounded border <?= $isDueNow ? 'border-danger bg-danger-subtle' : 'bg-light' ?>">
                                <div class="d-flex justify-content-between align-items-center">
                                    <strong class="small"><?= auth::escape($rem['task_title']) ?></strong>
                                    <?php if ($isDueNow): ?>
                                        <span class="badge text-bg-danger">Due Now</span>
                                    <?php endif; ?>
                                </div>
                                <div class="small text-muted"><?= auth::escape($rem['message']) ?></div>
                                <div class="small fw-semibold mt-1">
                                    <?= date('M d, Y h:i A', strtotime($rem['reminder_date'])) ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>