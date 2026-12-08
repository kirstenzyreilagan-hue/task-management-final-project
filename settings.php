<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/classes/auth.php';
require_once __DIR__ . '/classes/user.php';

auth::requireLogin();
$db = (new Database())->getConnection();
$userId = auth::userId();
$userModel = new User($db);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // UPDATE current personal account
    if ($action === 'update_account') {
        $res = $userModel->update(
            $userId,
            $_POST['name'] ?? '',
            $_POST['email'] ?? '',
            $_POST['role'] ?? '',
            $_POST['new_password'] ?? null
        );

        if ($res['success']) {
            $_SESSION['user_name'] = trim($_POST['name']);
            $_SESSION['user_email'] = trim(strtolower($_POST['email']));
            $_SESSION['user_role'] = $_POST['role'];
        }
        auth::setFlash($res['success'] ? 'success' : 'danger', $res['message']);
    }

    // CREATE a new personal account (e.g., separate Student or Employee profile)
    if ($action === 'create_account') {
        $res = $userModel->create(
            $_POST['new_name'] ?? '',
            $_POST['new_email'] ?? '',
            $_POST['new_account_password'] ?? '',
            $_POST['new_role'] ?? ''
        );
        auth::setFlash($res['success'] ? 'success' : 'danger', $res['message']);
    }

    header('Location: settings.php');
    exit;
}

// READ current account record
$account = $userModel->getById($userId);
/* december 8 added
if(!$account){
    auth::logout();
    auth::setFlash('warning', 'Your account was not found. Please login again.');
    header('Location: login.php');
    exit();
}
*/
$pageTitle = 'Account Settings';
require_once __DIR__ . '/includes/header.php';
?>

<h1 class="h3 mb-4">User Account Settings</h1>

<div class="row g-4">
    <!-- READ: Personal Account Summary -->
    <div class="col-12 lg:col-4">
        <div class="card mb-4">
            <div class="card-header bg-white">
                <h2 class="h6 mb-0">Profile Overview (Read)</h2>
            </div>
            <div class="card-body">
                <dl class="mb-0">
                    <dt class="small text-muted">Account ID</dt>
                    <dd>#<?= (int)$account['user_id'] ?></dd>

                    <dt class="small text-muted">Full Name</dt>
                    <dd><?= auth::escape($account['name']) ?></dd>

                    <dt class="small text-muted">Email</dt>
                    <dd><?= auth::escape($account['email']) ?></dd>

                    <dt class="small text-muted">Role</dt>
                    <dd><span class="badge text-bg-primary"><?= auth::escape($account['role']) ?></span></dd>

                    <dt class="small text-muted">Member Since</dt>
                    <dd class="mb-0"><?= date('F d, Y h:i A', strtotime($account['created_at'])) ?></dd><!-- Added this -->
                </dl>
            </div>
        </div>
    </div>

    <!-- UPDATE: Edit Personal Account -->
    <div class="col-12 lg:col-4">
        <div class="card">
            <div class="card-header bg-white">
                <h2 class="h6 mb-0">Update Personal Account</h2>
            </div>
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="action" value="update_account">

                    <div class="mb-3">
                        <label class="form-label">Full Name *</label>
                        <input type="text" name="name" class="form-control" required
                               value="<?= auth::escape($account['name']) ?>">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Email Address *</label>
                        <input type="email" name="email" class="form-control" required
                               value="<?= auth::escape($account['email']) ?>">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">User Role *</label>
                        <select name="role" class="form-select" required>
                            <option value="Student" <?= $account['role'] === 'Student' ? 'selected' : '' ?>>Student</option>
                            <option value="Employee" <?= $account['role'] === 'Employee' ? 'selected' : '' ?>>Employee</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">New Password (leave blank to keep current)</label>
                        <input type="password" name="new_password" class="form-control" minlength="6">
                    </div>

                    <button type="submit" class="btn btn-primary w-100">Save Changes</button>
                </form>
            </div>
        </div>
    </div>

    <!-- CREATE: Add Separate Personal Account -->
    <div class="col-12 lg:col-4">
        <div class="card">
            <div class="card-header bg-white">
                <h2 class="h6 mb-0">Create Additional Personal Account</h2>
            </div>
            <div class="card-body">
                <p class="small text-muted">
                    Need a separate workspace (for example, a working student keeping Student and Employee tasks isolated)? Create a new personal account below.
                </p>
                <form method="POST">
                    <input type="hidden" name="action" value="create_account">

                    <div class="mb-3">
                        <label class="form-label">Full Name *</label>
                        <input type="text" name="new_name" class="form-control" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Email Address *</label>
                        <input type="email" name="new_email" class="form-control" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Role *</label>
                        <select name="new_role" class="form-select" required>
                            <option value="Student">Student</option>
                            <option value="Employee">Employee</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Password (min 6 chars) *</label>
                        <input type="password" name="new_account_password" class="form-control" minlength="6" required>
                    </div>

                    <button type="submit" class="btn btn-outline-primary w-100">Create Account</button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>