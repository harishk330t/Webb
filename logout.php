<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

start_secure_session();

$role = current_user_role();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_or_fail();
    logout_user();
    $target = role_login_path($role) . '?logged_out=1';
    header('Location: ' . app_url($target));
    exit;
}

header('Location: ' . app_url('index.php'));
exit;
