<?php
require_once __DIR__ . '/../src/auth/auth.php';

startSecureSession();

if (isLoggedIn()) {
    header('Location: /dashboard.php');
    exit;
}

header('Location: /login.php');
exit;
