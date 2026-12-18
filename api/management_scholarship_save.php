<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/validators.php';

require_management();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(false, 'Method not allowed.', [], 405);
}
verify_csrf_or_fail();

$pdo    = get_db();
$mgmtId = (int) current_management_id();
$action = clean_input($_POST['action'] ?? 'grant');

if ($action === 'toggle') {
    $scholId = (int) ($_POST['scholarship_id'] ?? 0);
    if ($scholId <= 0) {
        json_response(false, 'Invalid scholarship record.', [], 422);
    }

    $stmt = $pdo->prepare(
        'SELECT ss.*, s.user_id, s.first_name, s.last_name
         FROM student_scholarships ss
         INNER JOIN students s ON s.id = ss.student_id
         WHERE ss.id = ? LIMIT 1'
    );
    $stmt->execute([$scholId]);
    $row = $stmt->fetch();
    if (!$row) {
        json_response(false, 'Scholarship record not found.', [], 404);
    }

    $newStatus = $row['status'] === 'Approved' ? 'Revoked' : 'Approved';
    $pdo->prepare('UPDATE student_scholarships SET status = ?, approved_by = ? WHERE id = ?')
        ->execute([$newStatus, $mgmtId, $scholId]);

    add_notification(
        $pdo,
        (int) $row['user_id'],
        'Scholarship Status Updated',
        "{$row['scheme_name']} (" . format_inr((float) $row['waiver_amount']) . ") is now {$newStatus}.",
        $newStatus === 'Approved' ? 'success' : 'warning',
        'student/fees.php'
    );

    record_admin_audit(
        $pdo,
        null,
        'SCHOLARSHIP_STATUS',
        'student_scholarships',
        $scholId,
        "{$newStatus} scholarship {$row['scheme_name']} for {$row['first_name']} {$row['last_name']}"
    );

    json_response(true, "Scholarship marked as {$newStatus}.", ['status' => $newStatus]);
}

if ($action === 'grant') {
    $studentId    = (int) ($_POST['student_id'] ?? 0);
    $schemeName   = clean_input($_POST['scheme_name'] ?? '');
    $waiverAmount = (float) ($_POST['waiver_amount'] ?? 0);
    $academicYear = clean_input($_POST['academic_year'] ?? '2026-27');
    $remarks      = clean_input($_POST['remarks'] ?? '');

    $errors = [];
    if ($studentId <= 0) {
        $errors['student_id'] = 'Select a student.';
    }
    if ($schemeName === '' || strlen($schemeName) > 160) {
        $errors['scheme_name'] = 'Enter a valid scholarship scheme name.';
    }
    if ($waiverAmount <= 0 || $waiverAmount > 500000) {
        $errors['waiver_amount'] = 'Waiver amount must be between ₹1 and ₹5,00,000.';
    }
    if ($academicYear === '' || strlen($academicYear) > 20) {
        $academicYear = '2026-27';
    }

    if ($errors) {
        json_response(false, 'Please correct the highlighted scholarship fields.', ['errors' => $errors], 422);
    }

    $stuStmt = $pdo->prepare('SELECT id, user_id, first_name, last_name FROM students WHERE id = ? LIMIT 1');
    $stuStmt->execute([$studentId]);
    $stu = $stuStmt->fetch();
    if (!$stu) {
        json_response(false, 'Student not found.', [], 404);
    }

    $pdo->prepare(
        "INSERT INTO student_scholarships (student_id, scheme_name, waiver_amount, academic_year, status, remarks, approved_by)
         VALUES (?, ?, ?, ?, 'Approved', ?, ?)"
    )->execute([
        $studentId,
        $schemeName,
        round($waiverAmount, 2),
        $academicYear,
        $remarks !== '' ? substr($remarks, 0, 300) : null,
        $mgmtId,
    ]);
    $newId = (int) $pdo->lastInsertId();

    $stuName = trim($stu['first_name'] . ' ' . $stu['last_name']);
    add_notification(
        $pdo,
        (int) $stu['user_id'],
        'Scholarship Waiver Approved',
        "{$schemeName} fee waiver of " . format_inr($waiverAmount) . ' has been applied to your account.',
        'success',
        'student/fees.php'
    );

    record_admin_audit(
        $pdo,
        null,
        'SCHOLARSHIP_GRANT',
        'student_scholarships',
        $newId,
        "Granted {$schemeName} (" . format_inr($waiverAmount) . ") to {$stuName}"
    );

    json_response(true, "Granted {$schemeName} to {$stuName}.", ['id' => $newId]);
}

json_response(false, 'Unsupported scholarship action.', [], 400);
