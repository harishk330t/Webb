<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

start_secure_session();
if (!is_logged_in()) {
    header('Location: ' . app_url('login.php'));
    exit;
}

$role = current_user_role() ?: 'student';
$pageTitle = 'Change Password';
$activeNav = 'password';
$portalMode = $role;
$breadcrumbs = [
    ['label' => 'Dashboard', 'url' => app_url(role_dashboard_path($role))],
    ['label' => 'Change Password', 'url' => null],
];
require __DIR__ . '/layout/header.php';
require __DIR__ . '/layout/password_form.php';
