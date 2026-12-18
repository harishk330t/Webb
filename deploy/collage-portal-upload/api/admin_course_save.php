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

$courseId    = (int) ($_POST['course_id'] ?? 0);
$tuitionFee  = (float) ($_POST['tuition_fee'] ?? -1);
$examFee     = (float) ($_POST['exam_fee'] ?? -1);
$libraryFee  = (float) ($_POST['library_fee'] ?? -1);
$labFee      = (float) ($_POST['lab_fee'] ?? -1);
$isActive    = isset($_POST['is_active']) && (int) $_POST['is_active'] === 1 ? 1 : 0;

if ($courseId <= 0) {
    json_response(false, 'Invalid course selected.', [], 400);
}
if ($tuitionFee < 0 || $examFee < 0 || $libraryFee < 0 || $labFee < 0) {
    json_response(false, 'All fee components must be zero or positive amounts.', [], 422);
}

$totalFee = round($tuitionFee + $examFee + $libraryFee + $labFee, 2);
if ($totalFee <= 0) {
    json_response(false, 'Total course fee must be greater than zero.', [], 422);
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

    $pdo->prepare('UPDATE courses SET is_active = ? WHERE id = ?')->execute([$isActive, $courseId]);

    $fsStmt = $pdo->prepare('SELECT id FROM fee_structures WHERE course_id = ? LIMIT 1');
    $fsStmt->execute([$courseId]);
    if ($fsStmt->fetch()) {
        $pdo->prepare(
            'UPDATE fee_structures
             SET tuition_fee = ?, exam_fee = ?, library_fee = ?, lab_fee = ?, total_fee = ?
             WHERE course_id = ?'
        )->execute([
            number_format($tuitionFee, 2, '.', ''),
            number_format($examFee, 2, '.', ''),
            number_format($libraryFee, 2, '.', ''),
            number_format($labFee, 2, '.', ''),
            number_format($totalFee, 2, '.', ''),
            $courseId,
        ]);
    } else {
        $pdo->prepare(
            'INSERT INTO fee_structures (course_id, tuition_fee, exam_fee, library_fee, lab_fee, total_fee, academic_year)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        )->execute([
            $courseId,
            number_format($tuitionFee, 2, '.', ''),
            number_format($examFee, 2, '.', ''),
            number_format($libraryFee, 2, '.', ''),
            number_format($labFee, 2, '.', ''),
            number_format($totalFee, 2, '.', ''),
            CURRENT_ACADEMIC_YEAR,
        ]);
    }

    record_admin_audit(
        $pdo,
        (int) current_admin_id(),
        'FEE_STRUCTURE_UPDATE',
        'course',
        $courseId,
        "Updated fee structure for {$course['name']} (Total: " . format_inr($totalFee) . ")",
        ['total_fee' => $totalFee, 'is_active' => $isActive]
    );

    $pdo->commit();
    json_response(true, "Fee structure updated for {$course['name']}.", [
        'total_fee_fmt' => format_inr($totalFee),
        'total_fee'     => $totalFee,
        'is_active'     => $isActive,
    ]);
} catch (Throwable $ex) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    app_log('ERROR', 'Course fee save failed: ' . $ex->getMessage());
    json_response(false, 'Unable to update course fee structure.', [], 500);
}
