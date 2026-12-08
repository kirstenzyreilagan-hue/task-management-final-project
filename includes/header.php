<?php

$pageTitle = $pageTitle ?? 'TaskFlow';
$currentPage = basename($_SERVER['PHP_SELF']);
$flash = auth::getFlash();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= auth::escape($pageTitle) ?> | Personal Task Manager</title>
    <!-- Bootstrap 6 -->
     <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@6.0.0-alpha.2/dist/css/bootstrap.min.css">
     <style>
        body {background-color: #f8f9fa; }
        .card{border: 0; box-shadow: 0 0.125rem 0.5rem rgba(0, 0, 0, 0.06); }
        .nav-link.active{font-weight: 600;}
     </style>
</head>
<body>
    <?php if(auth::isLoggedIn()): ?>
        <nav class="navbar lg:navbar-expand bg-dark mb-4" data-bs-theme="dark">
            <div class="container">
                <a class="navbar-brand fw-bold" href="dashboard.php">TaskFlow</a>
                <div class="d-flex flex-wrap align-items-center gap-2 ms-auto">
                    <ul class="navbar-nav flex-row flex-wrap gap-2 me-3">
                        <li class="nav-item">
                            <a class="nav-link <?= $currentPage === 'dashboard.php' ? 'active' : '' ?>" href="dashboard.php">Dashboard</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= $currentPage === 'tasks.php' ? 'active' : '' ?>" href="tasks.php">Tasks</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= $currentPage === 'projects.php' ? 'active' : '' ?>" href="projects.php">Projects</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= $currentPage === 'categories.php' ? 'active' : '' ?>" href="categories.php">Categories</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= $currentPage === 'reminders.php' ? 'active' : '' ?>" href="reminders.php">Reminders</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= $currentPage === 'settings.php' ? 'active' : '' ?>" href="settings.php">Settings</a>
                        </li>
                    </ul>
                    <span class="badge text-bg-primary"><?= auth::escape(auth::userRole()) ?></span>
                    <span class="text-light small"><?= auth::escape(auth::userName()) ?></span>
                    <a href="logout.php" class="btn btn-outline-light btn-sm">Logout</a>
                </div>
            </div>
        </nav>
        <?php endif; ?>

        <main class="container pb-5">
            <?php if ($flash): ?>
                <div class="alert alert-<?= auth::escape($flash['type']) ?>" role="alert">
                    <?= auth::escape($flash['message']) ?>
                </div>
            <?php endif; ?>

</body>
</html>
