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

$leaveId   = (int) ($_POST['leave_id'] ?? 0);
$newStatus = clean_input($_POST['status'] ?? '');
$remarks   = clean_input($_POST['admin_remarks'] ?? '');

if ($leaveId <= 0) {
    json_response(false, 'Invalid leave ID.', [], 400);
}
if ($err = validate_enum_value($newStatus, ['Approved', 'Rejected'], 'decision status')) {
    json_response(false, $err, [], 422);
}

try {
    $stmt = $pdo->prepare(
        'SELECT la.*, s.user_id
         FROM leave_applications la
         INNER JOIN students s ON s.id = la.student_id
         WHERE la.id = ? LIMIT 1'
    );
    $stmt->execute([$leaveId]);
    $lv = $stmt->fetch();

    if (!$lv) {
        json_response(false, 'Leave application not found.', [], 404);
    }
    if ($lv['status'] === 'Cancelled') {
        json_response(false, 'Cannot modify a leave request already cancelled by the student.', [], 409);
    }

    $pdo->prepare(
        'UPDATE leave_applications
         SET status = ?, admin_remarks = ?, reviewed_by = ?, reviewed_at = NOW()
         WHERE id = ?'
    )->execute([$newStatus, $remarks !== '' ? $remarks : null, $adminId, $leaveId]);

    $notifType = $newStatus === 'Approved' ? 'success' : 'danger';
    add_notification(
        $pdo,
        (int) $lv['user_id'],
        "Leave $newStatus",
        "Your leave request {$lv['leave_ref_no']} has been $newStatus." . ($remarks !== '' ? " Remarks: $remarks" : ''),
        $notifType,
        'student/leave.php'
    );

    record_admin_audit(
        $pdo,
        $adminId,
        'LEAVE_DECISION',
        'leave',
        $leaveId,
        "Marked leave {$lv['leave_ref_no']} as $newStatus",
        ['status' => $newStatus, 'remarks' => $remarks]
    );

    json_response(true, "Leave {$lv['leave_ref_no']} marked as $newStatus.", ['status' => $newStatus]);
} catch (Throwable $ex) {
    app_log('ERROR', 'Admin leave action failed: ' . $ex->getMessage());
    json_response(false, 'Unable to update leave application.', [], 500);
}
