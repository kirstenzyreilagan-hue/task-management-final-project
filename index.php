<?php
require_once __DIR__ . '/classes/auth.php';
header('Location: ' . (auth::isLoggedIn() ? 'dashboard.php' : 'login.php'));
exit;
?>