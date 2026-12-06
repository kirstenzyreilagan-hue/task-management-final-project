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
    $result = $userModel->login($_POST['email'] ?? '', $_POST['password'] ?? '');

    if ($result['success']) {
        auth::loginUser($result['user']);
        auth::setFlash('success', 'Welcome back, ' . $result['user']['name'] . '!');
        header('Location: dashboard.php');
        exit;
    }
    $error = $result['message'];
}

$pageTitle = 'Login';
require_once __DIR__ . '/includes/header.php';
?>

<div class="row justify-content-center mt-5">
    <div class="col-12 md:col-6 lg:col-5">
        <div class="card">
            <div class="card-body p-4">
                <h2 class="h4 mb-1">Personal Task Manager</h2>
                <p class="text-muted small mb-4">Sign in as a Student or Employee</p>

                <?php if ($error): ?>
                    <div class="alert alert-danger"><?= auth::escape($error) ?></div>
                <?php endif; ?>

                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label">Email Address</label>
                        <input type="email" name="email" class="form-control" required
                               value="<?= auth::escape($_POST['email'] ?? '') ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Password</label>
                        <input type="password" name="password" class="form-control" required>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Login</button>
                </form>

                <hr class="my-4">
                <p class="text-center mb-0 small">
                    Don't have an account? <a href="register.php">Create one here</a>
                </p>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

