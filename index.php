<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

start_secure_session();

if (is_logged_in()) {
    header('Location: ' . app_url(role_dashboard_path(current_user_role())));
    exit;
}

header('Location: ' . app_url('login.php'));
exit;
