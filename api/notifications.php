<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/validators.php';

start_secure_session();
if (!is_logged_in()) {
    json_response(false, 'Authentication required.', ['redirect' => app_url('login.php')], 401);
}

$pdo = get_db();
$userId = (int) current_user_id();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_or_fail();
    $action = clean_input($_POST['action'] ?? '');
    if ($action === 'mark_all_read') {
        $stmt = $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ?');
        $stmt->execute([$userId]);
        json_response(true, 'All notifications marked as read.', ['unread_count' => 0]);
    }
    json_response(false, 'Invalid notification action.', [], 400);
}

$stmt = $pdo->prepare(
    'SELECT id, title, message, type, link_url, is_read, created_at
     FROM notifications
     WHERE user_id = ?
     ORDER BY created_at DESC
     LIMIT 12'
);
$stmt->execute([$userId]);
$rows = $stmt->fetchAll();

$unread = 0;
foreach ($rows as &$row) {
    $row['is_read'] = (int) $row['is_read'] === 1;
    if (!$row['is_read']) {
        $unread++;
    }
    $row['created_at_fmt'] = format_datetime($row['created_at']);
}

json_response(true, 'Notifications fetched.', [
    'items'        => $rows,
    'unread_count' => $unread,
]);
