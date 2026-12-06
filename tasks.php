<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/classes/auth.php';
require_once __DIR__ . '/classes/task.php';
require_once __DIR__ . '/classes/category.php';
require_once __DIR__ . '/classes/project.php';

auth::requireLogin();
$db = (new Database())->getConnection();
$userId = auth::userId();

$taskModel = new Task($db);
$categoryModel = new Category($db);
$projectModel = new Project($db);

// Handle Create, Update, Delete
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $ok = $taskModel->create($userId, $_POST);
        auth::setFlash($ok ? 'success' : 'danger', $ok ? 'Task created.' : 'Failed to create task.');
    } elseif ($action === 'update') {
        $taskId = (int)($_POST['task_id'] ?? 0);
        $ok = $taskModel->update($taskId, $userId, $_POST);
        auth::setFlash($ok ? 'success' : 'danger', $ok ? 'Task updated.' : 'Failed to update task.');
    } elseif ($action === 'delete') {
        $taskId = (int)($_POST['task_id'] ?? 0);
        $ok = $taskModel->delete($taskId, $userId);
        auth::setFlash($ok ? 'success' : 'danger', $ok ? 'Task deleted.' : 'Failed to delete task.');
    }

    header('Location: tasks.php');
    exit;
}

$editTask = isset($_GET['edit']) ? $taskModel->getById((int)$_GET['edit'], $userId) : null;
$categoryFilter = isset($_GET['category']) && $_GET['category'] !== '' ? (int)$_GET['category'] : null;
$statusFilter = $_GET['status'] ?? null;

$categories = $categoryModel->getAllByUser($userId);
$projects = $projectModel->getAllByUser($userId);
$tasks = $taskModel->getAllByUser($userId, $categoryFilter, $statusFilter);

$pageTitle = 'Tasks Management';
require_once __DIR__ . '/includes/header.php';
?>

<h1 class="h3 mb-4">Tasks Management</h1>

<div class="row g-4">
    <!-- Create / Update Task Form -->
    <div class="col-12 lg:col-4">
        <div class="card">
            <div class="card-header bg-white">
                <h2 class="h6 mb-0"><?= $editTask ? 'Edit Task' : 'Add New Task' ?></h2>
            </div>
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="action" value="<?= $editTask ? 'update' : 'create' ?>">
                    <?php if ($editTask): ?>
                        <input type="hidden" name="task_id" value="<?= (int)$editTask['task_id'] ?>">
                    <?php endif; ?>

                    <div class="mb-3">
                        <label class="form-label">Task Title *</label>
                        <input type="text" name="task_title" class="form-control" maxlength="150" required
                               value="<?= auth::escape($editTask['task_title'] ?? '') ?>">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-control" rows="2"><?= auth::escape($editTask['description'] ?? '') ?></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Category</label>
                        <select name="category_id" class="form-select">
                            <option value="">-- Uncategorized --</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= (int)$cat['category_id'] ?>"
                                    <?= ((int)($editTask['category_id'] ?? 0) === (int)$cat['category_id']) ? 'selected' : '' ?>>
                                    <?= auth::escape($cat['category_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Project</label>
                        <select name="project_id" class="form-select">
                            <option value="">-- No Project --</option>
                            <?php foreach ($projects as $proj): ?>
                                <option value="<?= (int)$proj['project_id'] ?>"
                                    <?= ((int)($editTask['project_id'] ?? 0) === (int)$proj['project_id']) ? 'selected' : '' ?>>
                                    <?= auth::escape($proj['project_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label">Priority *</label>
                            <select name="priority" class="form-select" required>
                                <?php foreach (['Low', 'Medium', 'High'] as $prio): ?>
                                    <option value="<?= $prio ?>" <?= (($editTask['priority'] ?? 'Medium') === $prio) ? 'selected' : '' ?>>
                                        <?= $prio ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label">Status *</label>
                            <select name="status" class="form-select" required>
                                <?php foreach (['Pending', 'Ongoing', 'Completed'] as $st): ?>
                                    <option value="<?= $st ?>" <?= (($editTask['status'] ?? 'Pending') === $st) ? 'selected' : '' ?>>
                                        <?= $st ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Due Date & Time</label>
                        <?php $dueVal = !empty($editTask['due_date']) ? date('Y-m-d\TH:i', strtotime($editTask['due_date'])) : ''; ?>
                        <input type="datetime-local" name="due_date" class="form-control" value="<?= auth::escape($dueVal) ?>">
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary flex-grow-1">
                            <?= $editTask ? 'Update Task' : 'Create Task' ?>
                        </button>
                        <?php if ($editTask): ?>
                            <a href="tasks.php" class="btn btn-outline-secondary">Cancel</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Tasks List & Filter -->
    <div class="col-12 lg:col-8">
        <div class="card">
            <div class="card-header bg-white">
                <form method="GET" class="row g-2 align-items-center">
                    <div class="col-12 md:col-4">
                        <select name="category" class="form-select form-select-sm">
                            <option value="">All Categories</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= (int)$cat['category_id'] ?>" <?= ($categoryFilter === (int)$cat['category_id']) ? 'selected' : '' ?>>
                                    <?= auth::escape($cat['category_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12 md:col-4">
                        <select name="status" class="form-select form-select-sm">
                            <option value="">All Statuses</option>
                            <?php foreach (['Pending', 'Ongoing', 'Completed'] as $st): ?>
                                <option value="<?= $st ?>" <?= ($statusFilter === $st) ? 'selected' : '' ?>><?= $st ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12 md:col-4 d-flex gap-2">
                        <button type="submit" class="btn btn-sm btn-outline-primary flex-grow-1">Filter</button>
                        <a href="tasks.php" class="btn btn-sm btn-outline-secondary">Reset</a>
                    </div>
                </form>
            </div>

            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Task Details</th>
                                <th>Category / Project</th>
                                <th>Priority & Status</th>
                                <th>Due Date</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if (empty($tasks)): ?>
                            <tr><td colspan="5" class="text-center text-muted py-4">No tasks found.</td></tr>
                        <?php else: ?>
                            <?php foreach ($tasks as $t): ?>
                                <tr>
                                    <td>
                                        <strong><?= auth::escape($t['task_title']) ?></strong>
                                        <?php if (!empty($t['description'])): ?>
                                            <div class="small text-muted"><?= auth::escape($t['description']) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="small">
                                        <div><span class="badge text-bg-light border"><?= auth::escape($t['category_name'] ?? 'None') ?></span></div>
                                        <div class="text-muted mt-1"><?= auth::escape($t['project_name'] ?? 'No Project') ?></div>
                                    </td>
                                    <td>
                                        <span class="badge text-bg-secondary"><?= auth::escape($t['priority']) ?></span>
                                        <span class="badge text-bg-primary"><?= auth::escape($t['status']) ?></span>
                                    </td>
                                    <td class="small">
                                        <?= $t['due_date'] ? date('M d, Y h:i A', strtotime($t['due_date'])) : '—' ?>
                                    </td>
                                    <td class="text-end text-nowrap">
                                        <a href="tasks.php?edit=<?= (int)$t['task_id'] ?>" class="btn btn-sm btn-outline-primary">Edit</a>
                                        <form method="POST" class="d-inline" onsubmit="return confirm('Delete this task?');">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="task_id" value="<?= (int)$t['task_id'] ?>">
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