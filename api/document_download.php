<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

start_secure_session();
if (!is_logged_in()) {
    http_response_code(401);
    exit('Authentication required.');
}

$docId = (int) ($_GET['id'] ?? 0);
if ($docId <= 0) {
    http_response_code(400);
    exit('Invalid document ID.');
}

$pdo = get_db();
$sql = 'SELECT id, student_id, original_name, stored_name, mime_type, file_size
        FROM admission_documents
        WHERE id = ?';
$params = [$docId];

if (current_user_role() === 'student') {
    $sql .= ' AND student_id = ?';
    $params[] = (int) current_student_id();
} elseif (current_user_role() !== 'admin') {
    http_response_code(403);
    exit('Forbidden.');
}

$stmt = $pdo->prepare($sql . ' LIMIT 1');
$stmt->execute($params);
$doc = $stmt->fetch();

if (!$doc) {
    http_response_code(404);
    exit('Document not found or access denied.');
}

$safeStored = basename((string) $doc['stored_name']);
$filePath = APP_ROOT . '/uploads/admissions/' . $safeStored;
if (!is_file($filePath) || !is_readable($filePath)) {
    http_response_code(404);
    exit('Uploaded file is missing from storage.');
}

$allowedMimes = ['application/pdf', 'image/jpeg', 'image/png'];
$mime = in_array($doc['mime_type'], $allowedMimes, true) ? $doc['mime_type'] : 'application/octet-stream';
$dispName = str_replace(['"', "\r", "\n"], '', (string) $doc['original_name']);

while (ob_get_level() > 0) {
    ob_end_clean();
}

header('Content-Type: ' . $mime);
header('Content-Length: ' . (string) filesize($filePath));
header('Content-Disposition: inline; filename="' . $dispName . '"');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, max-age=3600');
readfile($filePath);
exit;
