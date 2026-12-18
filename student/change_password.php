<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

require_student();

$pdo = get_db();
$ctx = fetch_student_context($pdo, (int) current_student_id(), (int) current_user_id());
$unreadCount = $ctx['unread_count'];

$pageTitle = 'Change Password';
$activeNav = 'password';
$portalMode = 'student';
$breadcrumbs = [
    ['label' => 'Profile', 'url' => app_url('student/profile.php')],
    ['label' => 'Change Password', 'url' => null],
];
require __DIR__ . '/../layout/header.php';
require __DIR__ . '/../layout/password_form.php';
