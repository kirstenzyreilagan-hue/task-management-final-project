<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/classes/auth.php';
require_once __DIR__ . '/classes/project.php';

auth::requireLogin();
$db = (new Database())->getConnection();
$userId = auth::userId();
$projectModel = new Project($db);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $ok = $projectModel->create($userId, $_POST);
        auth::setFlash($ok ? 'success' : 'danger', $ok ? 'Project created.' : 'Failed to create project.');
    } elseif ($action === 'update') {
        $ok = $projectModel->update((int)$_POST['project_id'], $userId, $_POST);
        auth::setFlash($ok ? 'success' : 'danger', $ok ? 'Project updated.' : 'Failed to update project.');
    } elseif ($action === 'delete') {
        $ok = $projectModel->delete((int)$_POST['project_id'], $userId);
        auth::setFlash($ok ? 'success' : 'danger', $ok ? 'Project deleted.' : 'Failed to delete project.');
    }

    header('Location: projects.php');
    exit;
}

$editProject = isset($_GET['edit']) ? $projectModel->getById((int)$_GET['edit'], $userId) : null;
$projects = $projectModel->getAllByUser($userId);

$pageTitle = 'Projects Management';
require_once __DIR__ . '/includes/header.php';
?>

<h1 class="h3 mb-4">Projects Management</h1>

<div class="row g-4">
    <!-- Create / Update Project Form -->
    <div class="col-12 lg:col-4">
        <div class="card">
            <div class="card-header bg-white">
                <h2 class="h6 mb-0"><?= $editProject ? 'Edit Project' : 'Add New Project' ?></h2>
            </div>
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="action" value="<?= $editProject ? 'update' : 'create' ?>">
                    <?php if ($editProject): ?>
                        <input type="hidden" name="project_id" value="<?= (int)$editProject['project_id'] ?>">
                    <?php endif; ?>

                    <div class="mb-3">
                        <label class="form-label">Project Name *</label>
                        <input type="text" name="project_name" class="form-control" maxlength="150" required
                               value="<?= auth::escape($editProject['project_name'] ?? '') ?>">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-control" rows="3"><?= auth::escape($editProject['description'] ?? '') ?></textarea>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label">Start Date</label>
                            <input type="date" name="start_date" class="form-control"
                                   value="<?= auth::escape($editProject['start_date'] ?? '') ?>">
                        </div>
                        <div class="col-6">
                            <label class="form-label">Due Date</label>
                            <input type="date" name="due_date" class="form-control"
                                   value="<?= auth::escape($editProject['due_date'] ?? '') ?>">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Status *</label>
                        <select name="status" class="form-select" required>
                            <?php foreach (['Pending', 'Ongoing', 'Completed'] as $st): ?>
                                <option value="<?= $st ?>" <?= (($editProject['status'] ?? 'Pending') === $st) ? 'selected' : '' ?>>
                                    <?= $st ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary flex-grow-1">
                            <?= $editProject ? 'Update Project' : 'Create Project' ?>
                        </button>
                        <?php if ($editProject): ?>
                            <a href="projects.php" class="btn btn-outline-secondary">Cancel</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Projects List -->
    <div class="col-12 lg:col-8">
        <div class="card">
            <div class="card-header bg-white">
                <h2 class="h6 mb-0">My Projects (<?= count($projects) ?>)</h2>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Project</th>
                                <th>Timeline</th>
                                <th>Tasks</th>
                                <th>Status</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if (empty($projects)): ?>
                            <tr><td colspan="5" class="text-center text-muted py-4">No projects created yet.</td></tr>
                        <?php else: ?>
                            <?php foreach ($projects as $p): ?>
                                <tr>
                                    <td>
                                        <strong><?= auth::escape($p['project_name']) ?></strong>
                                        <?php if (!empty($p['description'])): ?>
                                            <div class="small text-muted"><?= auth::escape($p['description']) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="small">
                                        Start: <?= $p['start_date'] ? date('M d, Y', strtotime($p['start_date'])) : '—' ?><br>
                                        Due: <?= $p['due_date'] ? date('M d, Y', strtotime($p['due_date'])) : '—' ?>
                                    </td>
                                    <td><span class="badge text-bg-light border"><?= (int)$p['task_count'] ?></span></td>
                                    <td><span class="badge text-bg-primary"><?= auth::escape($p['status']) ?></span></td>
                                    <td class="text-end text-nowrap">
                                        <a href="projects.php?edit=<?= (int)$p['project_id'] ?>" class="btn btn-sm btn-outline-primary">Edit</a>
                                        <form method="POST" class="d-inline" onsubmit="return confirm('Delete this project? Tasks will stay unlinked.');">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="project_id" value="<?= (int)$p['project_id'] ?>">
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