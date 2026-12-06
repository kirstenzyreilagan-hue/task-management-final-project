<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/classes/auth.php';
require_once __DIR__ . '/classes/user.php';

if (auth::isLoggedIn()) {
    header('Location: dashboard.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $db = (new Database())->getConnection();
    $userModel = new User($db);
    $result = $userModel->create(
        $_POST['name'] ?? '',
        $_POST['email'] ?? '',
        $_POST['password'] ?? '',
        $_POST['role'] ?? ''
    );

    if ($result['success']) {
        auth::setFlash('success', 'Registration successful! Default role categories were added. Please log in.');
        header('Location: login.php');
        exit;
    }
    $error = $result['message'];
}

$pageTitle = 'Register';
require_once __DIR__ . '/includes/header.php';
?>

<div class="row justify-content-center mt-5">
    <div class="col-12 md:col-6 lg:col-5">
        <div class="card">
            <div class="card-body p-4">
                <h2 class="h4 mb-1">Create Personal Account</h2>
                <p class="text-muted small mb-4">Available for Students and Employees only</p>

                <?php if ($error): ?>
                    <div class="alert alert-danger"><?= auth::escape($error) ?></div>
                <?php endif; ?>

                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label">Full Name</label>
                        <input type="text" name="name" class="form-control" required
                               value="<?= auth::escape($_POST['name'] ?? '') ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email Address</label>
                        <input type="email" name="email" class="form-control" required
                               value="<?= auth::escape($_POST['email'] ?? '') ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">User Role</label>
                        <select name="role" class="form-select" required>
                            <option value="">-- Select Role --</option>
                            <option value="Student" <?= (($_POST['role'] ?? '') === 'Student') ? 'selected' : '' ?>>Student</option>
                            <option value="Employee" <?= (($_POST['role'] ?? '') === 'Employee') ? 'selected' : '' ?>>Employee</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Password (min 6 characters)</label>
                        <input type="password" name="password" class="form-control" minlength="6" required>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Register Account</button>
                </form>

                <hr class="my-4">
                <p class="text-center mb-0 small">
                    Already registered? <a href="login.php">Back to Login</a>
                </p>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>