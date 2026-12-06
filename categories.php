<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/classes/auth.php';
require_once __DIR__ . '/classes/category.php';

auth::requireLogin();
$db = (new Database())->getConnection();
$userId = auth::userId();
$userRole = auth::userRole();
$categoryModel = new Category($db);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $ok = $categoryModel->create($userId, $_POST['category_name'] ?? '', $_POST['description'] ?? '');
        auth::setFlash($ok ? 'success' : 'danger', $ok ? 'Category added.' : 'Failed to add category.');
    } elseif ($action === 'update') {
        $ok = $categoryModel->update(
            (int)$_POST['category_id'],
            $userId,
            $_POST['category_name'] ?? '',
            $_POST['description'] ?? ''
        );
        auth::setFlash($ok ? 'success' : 'danger', $ok ? 'Category updated.' : 'Failed to update category.');
    } elseif ($action === 'delete') {
        $ok = $categoryModel->delete((int)$_POST['category_id'], $userId);
        auth::setFlash($ok ? 'success' : 'danger', $ok ? 'Category deleted.' : 'Failed to delete category.');
    } elseif ($action === 'seed_defaults') {
        $categoryModel->seedRoleDefaults($userId, $userRole);
        auth::setFlash('success', "Default {$userRole} categories (To Do, In Progress, Waiting, Done) restored.");
    }

    header('Location: categories.php');
    exit;
}

$editCategory = isset($_GET['edit']) ? $categoryModel->getById((int)$_GET['edit'], $userId) : null;
$categories = $categoryModel->getAllByUser($userId);

$pageTitle = 'Categories';
require_once __DIR__ . '/includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h1 class="h3 mb-0">Task Categories</h1>
        <p class="text-muted small mb-0">
            Organize tasks into workflow stages (To Do, In Progress, Waiting, Done) tailored for <strong><?= auth::escape($userRole) ?>s</strong>
        </p>
    </div>
    <form method="POST">
        <input type="hidden" name="action" value="seed_defaults">
        <button type="submit" class="btn btn-outline-primary btn-sm">
            Load Default <?= auth::escape($userRole) ?> Categories
        </button>
    </form>
</div>

<div class="row g-4">
    <!-- Create / Update Category Form -->
    <div class="col-12 lg:col-4">
        <div class="card">
            <div class="card-header bg-white">
                <h2 class="h6 mb-0"><?= $editCategory ? 'Edit Category' : 'Add New Category' ?></h2>
            </div>
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="action" value="<?= $editCategory ? 'update' : 'create' ?>">
                    <?php if ($editCategory): ?>
                        <input type="hidden" name="category_id" value="<?= (int)$editCategory['category_id'] ?>">
                    <?php endif; ?>

                    <div class="mb-3">
                        <label class="form-label">Category Name *</label>
                        <input type="text" name="category_name" class="form-control" maxlength="100" required
                               placeholder="e.g., To Do, In Progress, Waiting, Done"
                               value="<?= auth::escape($editCategory['category_name'] ?? '') ?>">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-control" rows="3"
                                  placeholder="Explain which tasks belong here..."><?= auth::escape($editCategory['description'] ?? '') ?></textarea>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary flex-grow-1">
                            <?= $editCategory ? 'Update Category' : 'Create Category' ?>
                        </button>
                        <?php if ($editCategory): ?>
                            <a href="categories.php" class="btn btn-outline-secondary">Cancel</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Categories List -->
    <div class="col-12 lg:col-8">
        <div class="card">
            <div class="card-header bg-white">
                <h2 class="h6 mb-0">My Categories (<?= count($categories) ?>)</h2>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Category Name</th>
                                <th>Description</th>
                                <th>Tasks</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if (empty($categories)): ?>
                            <tr><td colspan="4" class="text-center text-muted py-4">No categories yet.</td></tr>
                        <?php else: ?>
                            <?php foreach ($categories as $c): ?>
                                <tr>
                                    <td><strong><?= auth::escape($c['category_name']) ?></strong></td>
                                    <td class="small text-muted"><?= auth::escape($c['description'] ?? '—') ?></td>
                                    <td>
                                        <a href="tasks.php?category=<?= (int)$c['category_id'] ?>" class="badge text-bg-primary text-decoration-none">
                                            <?= (int)$c['task_count'] ?> tasks
                                        </a>
                                    </td>
                                    <td class="text-end text-nowrap">
                                        <a href="categories.php?edit=<?= (int)$c['category_id'] ?>" class="btn btn-sm btn-outline-primary">Edit</a>
                                        <form method="POST" class="d-inline" onsubmit="return confirm('Delete this category? Linked tasks will become uncategorized.');">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="category_id" value="<?= (int)$c['category_id'] ?>">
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