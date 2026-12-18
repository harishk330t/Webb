<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

require_student();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(false, 'Method not allowed.', [], 405);
}
verify_csrf_or_fail();

$pdo = get_db();
$studentId = (int) current_student_id();
$leaveId = (int) ($_POST['leave_id'] ?? 0);

if ($leaveId <= 0) {
    json_response(false, 'Invalid leave application ID.', [], 400);
}

try {
    // Ownership + Pending status enforced directly in UPDATE
    $stmt = $pdo->prepare(
        "UPDATE leave_applications
         SET status = 'Cancelled'
         WHERE id = ? AND student_id = ? AND status = 'Pending'"
    );
    $stmt->execute([$leaveId, $studentId]);

    if ($stmt->rowCount() === 0) {
        json_response(false, 'Only your own Pending leave requests can be cancelled.', [], 404);
    }

    json_response(true, 'Leave application cancelled successfully.', ['leave_id' => $leaveId]);
} catch (Throwable $ex) {
    app_log('ERROR', 'Leave cancel failed: ' . $ex->getMessage());
    json_response(false, 'Unable to cancel leave application.', [], 500);
}
