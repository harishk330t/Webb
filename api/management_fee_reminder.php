<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/student_queries.php';

require_management();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(false, 'Method not allowed.', [], 405);
}
verify_csrf_or_fail();

$pdo       = get_db();
$studentId = (int) ($_POST['student_id'] ?? 0);
if ($studentId <= 0) {
    json_response(false, 'Select a valid student.', [], 422);
}

$stuStmt = $pdo->prepare('SELECT id, user_id, course_id, first_name, last_name FROM students WHERE id = ? LIMIT 1');
$stuStmt->execute([$studentId]);
$stu = $stuStmt->fetch();
if (!$stu) {
    json_response(false, 'Student not found.', [], 404);
}

$courseId   = isset($stu['course_id']) && (int) $stu['course_id'] > 0 ? (int) $stu['course_id'] : null;
$feeSummary = get_student_fee_summary($pdo, $studentId, $courseId);
$pending    = (float) ($feeSummary['pending_fee'] ?? 0);
if ($pending <= 0) {
    json_response(true, 'No pending fee balance for this student.', ['pending_fee' => 0]);
}

$stuName = trim($stu['first_name'] . ' ' . $stu['last_name']);
add_notification(
    $pdo,
    (int) $stu['user_id'],
    'Fee Payment Reminder',
    'Your pending tuition balance is ' . format_inr($pending) . '. Please complete payment in the Fee Portal.',
    'warning',
    'student/fees.php'
);

record_admin_audit(
    $pdo,
    null,
    'MGMT_FEE_REMINDER',
    'students',
    $studentId,
    "Sent fee balance reminder (" . format_inr($pending) . ") to {$stuName}"
);

json_response(true, "Sent fee reminder to {$stuName} (" . format_inr($pending) . ").", ['pending_fee' => $pending]);
