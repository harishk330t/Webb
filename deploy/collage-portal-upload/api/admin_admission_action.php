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

$admissionId = (int) ($_POST['admission_id'] ?? 0);
$newStatus   = clean_input($_POST['status'] ?? '');
$remarks     = clean_input($_POST['admin_remarks'] ?? '');

if ($admissionId <= 0) {
    json_response(false, 'Invalid admission ID.', [], 400);
}
if ($err = validate_enum_value($newStatus, ['Under Review', 'Approved', 'Rejected'], 'status')) {
    json_response(false, $err, [], 422);
}
if ($newStatus === 'Rejected' && mb_strlen($remarks) < 5) {
    json_response(false, 'Please provide a brief reason in remarks when rejecting an application.', [], 422);
}

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare(
        'SELECT a.*, s.user_id, s.register_no, d.code AS dept_code
         FROM admissions a
         INNER JOIN students s ON s.id = a.student_id
         INNER JOIN courses c ON c.id = a.course_id
         INNER JOIN departments d ON d.id = c.department_id
         WHERE a.id = ? FOR UPDATE'
    );
    $stmt->execute([$admissionId]);
    $adm = $stmt->fetch();

    if (!$adm) {
        $pdo->rollBack();
        json_response(false, 'Admission record not found.', [], 404);
    }

    $registerNo = $adm['register_no'];

    // Business rule: Register number is generated ONLY after admission is Approved
    if ($newStatus === 'Approved' && empty($registerNo)) {
        $year = date('Y');
        $dept = preg_replace('/[^A-Z0-9]/', '', strtoupper((string) $adm['dept_code']));
        $prefix = 'VIT' . $year . $dept;
        $seqStmt = $pdo->prepare('SELECT COUNT(*) FROM students WHERE register_no LIKE ?');
        $seqStmt->execute([$prefix . '%']);
        $nextNum = (int) $seqStmt->fetchColumn() + 1;
        do {
            $candidate = sprintf('%s%03d', $prefix, $nextNum);
            $chk = $pdo->prepare('SELECT id FROM students WHERE register_no = ? LIMIT 1');
            $chk->execute([$candidate]);
            $dup = $chk->fetch();
            if ($dup) {
                $nextNum++;
            }
        } while ($dup);
        $registerNo = $candidate;
    }

    $pdo->prepare(
        'UPDATE admissions
         SET status = ?, admin_remarks = ?, reviewed_by = ?, reviewed_at = NOW()
         WHERE id = ?'
    )->execute([$newStatus, $remarks !== '' ? $remarks : null, $adminId, $admissionId]);

    $pdo->prepare(
        'UPDATE students
         SET admission_status = ?, course_id = ?, register_no = ?
         WHERE id = ?'
    )->execute([$newStatus, (int) $adm['course_id'], $registerNo, (int) $adm['student_id']]);

    $notifType = $newStatus === 'Approved' ? 'success' : ($newStatus === 'Rejected' ? 'danger' : 'warning');
    $msg = $newStatus === 'Approved'
        ? "Congratulations! Admission {$adm['application_no']} is Approved. Your Register No. is $registerNo."
        : "Your admission {$adm['application_no']} status is now: $newStatus." . ($remarks !== '' ? " Remarks: $remarks" : '');

    add_notification($pdo, (int) $adm['user_id'], "Admission $newStatus", $msg, $notifType, 'student/status.php');

    record_admin_audit(
        $pdo,
        $adminId,
        'ADMISSION_STATUS_CHANGE',
        'admission',
        $admissionId,
        "Updated admission {$adm['application_no']} to $newStatus" . ($registerNo ? " (Register No: $registerNo)" : ''),
        ['status' => $newStatus, 'register_no' => $registerNo, 'remarks' => $remarks]
    );

    $pdo->commit();

    json_response(true, "Admission {$adm['application_no']} updated to $newStatus.", [
        'status'      => $newStatus,
        'register_no' => $registerNo,
    ]);
} catch (Throwable $ex) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    app_log('ERROR', 'Admin admission action failed: ' . $ex->getMessage());
    json_response(false, 'Unable to update admission status.', [], 500);
}
