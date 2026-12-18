<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/validators.php';

require_teacher();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(false, 'Method not allowed.', [], 405);
}
verify_csrf_or_fail();

$pdo       = get_db();
$teacherId = (int) current_teacher_id();
$leaveId   = (int) ($_POST['leave_id'] ?? 0);
$decision  = clean_input($_POST['decision'] ?? '');
$remarks   = clean_input($_POST['remarks'] ?? '');

if ($leaveId <= 0 || !in_array($decision, ['Approved', 'Rejected'], true)) {
    json_response(false, 'Invalid leave action or decision.', [], 422);
}

$tStmt = $pdo->prepare('SELECT full_name FROM teachers WHERE id = ? LIMIT 1');
$tStmt->execute([$teacherId]);
$teacherName = (string) ($tStmt->fetchColumn() ?: 'Faculty Advisor');

$lvStmt = $pdo->prepare(
    'SELECT la.*, s.user_id, s.course_id, s.first_name, s.last_name
     FROM leave_applications la
     INNER JOIN students s ON s.id = la.student_id
     WHERE la.id = ? LIMIT 1'
);
$lvStmt->execute([$leaveId]);
$leave = $lvStmt->fetch();
if (!$leave) {
    json_response(false, 'Leave application not found.', [], 404);
}

$scopeStmt = $pdo->prepare('SELECT COUNT(*) FROM teacher_subjects WHERE teacher_id = ? AND course_id = ?');
$scopeStmt->execute([$teacherId, (int) $leave['course_id']]);
if ((int) $scopeStmt->fetchColumn() === 0) {
    json_response(false, 'You can only review leave requests for courses you teach.', [], 403);
}

if ($leave['status'] !== 'Pending') {
    json_response(false, 'Only pending leave requests can be updated.', [], 409);
}

$noteText = $remarks !== '' ? "Faculty ($teacherName): $remarks" : "Reviewed by $teacherName ($decision)";
$pdo->prepare('UPDATE leave_applications SET status = ?, admin_remarks = ?, reviewed_at = NOW() WHERE id = ?')
    ->execute([$decision, substr($noteText, 0, 500), $leaveId]);

add_notification(
    $pdo,
    (int) $leave['user_id'],
    "Leave Request {$decision}",
    "Your leave ({$leave['leave_ref_no']}) was {$decision} by faculty ($teacherName).",
    $decision === 'Approved' ? 'success' : 'warning',
    'student/leave.php'
);

record_admin_audit(
    $pdo,
    null,
    'TEACHER_LEAVE_' . strtoupper($decision),
    'leave_applications',
    $leaveId,
    "Faculty {$teacherName} marked leave {$leave['leave_ref_no']} ({$leave['first_name']} {$leave['last_name']}) as {$decision}"
);

json_response(true, "Leave {$leave['leave_ref_no']} marked as {$decision}.", ['status' => $decision]);
