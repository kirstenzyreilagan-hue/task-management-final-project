<?php
require_once __DIR__ . '/classes/auth.php';
auth::logout();
header('Location: login.php');
exit;
?>