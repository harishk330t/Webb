<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/validators.php';

require_management();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(false, 'Method not allowed.', [], 405);
}
verify_csrf_or_fail();

$pdo = get_db();

$courseId   = (int) ($_POST['course_id'] ?? 0);
$intakeCap  = (int) ($_POST['intake_capacity'] ?? 0);
$tuitionFee = (float) ($_POST['tuition_fee'] ?? -1);
$examFee    = (float) ($_POST['exam_fee'] ?? -1);
$libraryFee = (float) ($_POST['library_fee'] ?? -1);
$labFee     = (float) ($_POST['lab_fee'] ?? -1);
$isActive   = isset($_POST['is_active']) && (int) $_POST['is_active'] === 1 ? 1 : 0;

if ($courseId <= 0 || $intakeCap < 10 || $intakeCap > 1000) {
    json_response(false, 'Provide a valid course and intake capacity (10–1000).', [], 422);
}
if ($tuitionFee < 0 || $examFee < 0 || $libraryFee < 0 || $labFee < 0) {
    json_response(false, 'Fee amounts must be zero or positive.', [], 422);
}
$totalFee = round($tuitionFee + $examFee + $libraryFee + $labFee, 2);
if ($totalFee <= 0) {
    json_response(false, 'Total course fee must exceed zero.', [], 422);
}

try {
    $pdo->beginTransaction();

    $cStmt = $pdo->prepare('SELECT id, name FROM courses WHERE id = ? LIMIT 1');
    $cStmt->execute([$courseId]);
    $course = $cStmt->fetch();
    if (!$course) {
        $pdo->rollBack();
        json_response(false, 'Course not found.', [], 404);
    }

    $pdo->prepare('UPDATE courses SET intake_capacity = ?, is_active = ? WHERE id = ?')
        ->execute([$intakeCap, $isActive, $courseId]);

    $pdo->prepare(
        'INSERT INTO fee_structures (course_id, tuition_fee, exam_fee, library_fee, lab_fee, total_fee, academic_year)
         VALUES (?, ?, ?, ?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE
           tuition_fee = VALUES(tuition_fee),
           exam_fee = VALUES(exam_fee),
           library_fee = VALUES(library_fee),
           lab_fee = VALUES(lab_fee),
           total_fee = VALUES(total_fee)'
    )->execute([$courseId, $tuitionFee, $examFee, $libraryFee, $labFee, $totalFee, CURRENT_ACADEMIC_YEAR]);

    record_admin_audit($pdo, null, 'MGMT_FEE_POLICY_UPDATED', 'course', $courseId, "Management updated policy for {$course['name']}: intake=$intakeCap, total_fee=$totalFee, active=$isActive");
    $pdo->commit();

    json_response(true, "Updated intake & fee policy for {$course['name']}.", [
        'total_fee_fmt' => format_inr($totalFee),
        'intake'        => $intakeCap,
    ]);
} catch (Throwable $ex) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    app_log('ERROR', 'Management policy save failed: ' . $ex->getMessage());
    json_response(false, 'Unable to update fee & intake policy.', [], 500);
}
