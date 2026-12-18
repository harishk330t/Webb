<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/validators.php';

require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(false, 'Method not allowed.', [], 405);
}
verify_csrf_or_fail();

$pdo = get_db();
$adminId = (int) current_admin_id();
$action = clean_input($_POST['action'] ?? 'create');

if ($action === 'delete') {
    $id = (int) ($_POST['notice_id'] ?? 0);
    if ($id <= 0) {
        json_response(false, 'Invalid notice ID.', [], 400);
    }
    $stmt = $pdo->prepare('SELECT id, title FROM campus_notices WHERE id = ? LIMIT 1');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if (!$row) {
        json_response(false, 'Notice not found.', [], 404);
    }
    $pdo->prepare('DELETE FROM campus_notices WHERE id = ?')->execute([$id]);
    record_admin_audit($pdo, $adminId, 'NOTICE_DELETED', 'notice', $id, "Deleted notice: {$row['title']}");
    json_response(true, 'Notice deleted successfully.', ['notice_id' => $id]);
}

if ($action === 'toggle_pin') {
    $id = (int) ($_POST['notice_id'] ?? 0);
    $pin = isset($_POST['is_pinned']) && (int) $_POST['is_pinned'] === 1 ? 1 : 0;
    if ($id <= 0) {
        json_response(false, 'Invalid notice ID.', [], 400);
    }
    $stmt = $pdo->prepare('UPDATE campus_notices SET is_pinned = ? WHERE id = ?');
    $stmt->execute([$pin, $id]);
    if ($stmt->rowCount() === 0) {
        json_response(false, 'Notice not found.', [], 404);
    }
    record_admin_audit($pdo, $adminId, 'NOTICE_UPDATED', 'notice', $id, ($pin ? 'Pinned' : 'Unpinned') . " notice #$id");
    json_response(true, $pin ? 'Notice pinned to top.' : 'Notice unpinned.', ['is_pinned' => $pin]);
}

$title    = clean_input($_POST['title'] ?? '');
$category = clean_input($_POST['category'] ?? 'Academic');
$audience = clean_input($_POST['audience'] ?? 'All Students');
$body     = clean_input($_POST['body'] ?? '');
$isPinned = isset($_POST['is_pinned']) && (int) $_POST['is_pinned'] === 1 ? 1 : 0;

$errors = [];
if ($err = validate_required($title, 'Notice title', 4, 160)) $errors['title'] = $err;
if ($err = validate_enum_value($category, ['Academic', 'Exam', 'Event', 'Scholarship', 'Urgent'], 'category')) $errors['category'] = $err;
if ($err = validate_enum_value($audience, ['All Students', 'Approved Only'], 'audience')) $errors['audience'] = $err;
if ($err = validate_required($body, 'Notice message', 10, 2000)) $errors['body'] = $err;

if ($errors) {
    json_response(false, 'Please correct the highlighted fields.', ['errors' => $errors], 422);
}

try {
    $pdo->beginTransaction();

    $ins = $pdo->prepare(
        'INSERT INTO campus_notices (title, category, audience, body, is_pinned, published_by)
         VALUES (?, ?, ?, ?, ?, ?)'
    );
    $ins->execute([$title, $category, $audience, $body, $isPinned, $adminId]);
    $noticeId = (int) $pdo->lastInsertId();

    if ($category === 'Urgent') {
        $sqlUsers = $audience === 'Approved Only'
            ? "SELECT u.id FROM users u INNER JOIN students s ON s.user_id = u.id WHERE u.role = 'student' AND u.is_active = 1 AND s.admission_status = 'Approved'"
            : "SELECT u.id FROM users u WHERE u.role = 'student' AND u.is_active = 1";
        foreach ($pdo->query($sqlUsers)->fetchAll(PDO::FETCH_COLUMN) as $uid) {
            add_notification($pdo, (int) $uid, 'Urgent Campus Notice', $title, 'warning', 'student/notices.php');
        }
    }

    record_admin_audit($pdo, $adminId, 'NOTICE_PUBLISHED', 'notice', $noticeId, "Published [$category] notice: $title");
    $pdo->commit();

    json_response(true, 'Campus notice published.', ['notice_id' => $noticeId], 201);
} catch (Throwable $ex) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    app_log('ERROR', 'Publish notice failed: ' . $ex->getMessage());
    json_response(false, 'Unable to publish notice.', [], 500);
}
