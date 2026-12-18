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

$studentId     = (int) ($_POST['student_id'] ?? 0);
$semester      = (int) ($_POST['semester'] ?? 1);
$subjectCode   = strtoupper(clean_input($_POST['subject_code'] ?? ''));
$subjectName   = clean_input($_POST['subject_name'] ?? '');
$credits       = (int) ($_POST['credits'] ?? 4);
$internalMarks = (float) ($_POST['internal_marks'] ?? -1);
$externalMarks = (float) ($_POST['external_marks'] ?? -1);

$errors = [];
if ($studentId <= 0) $errors['student_id'] = 'Select a valid student.';
if ($semester < 1 || $semester > 8) $errors['semester'] = 'Semester must be 1 to 8.';
if ($err = validate_required($subjectCode, 'Subject code', 2, 20)) $errors['subject_code'] = $err;
if ($err = validate_required($subjectName, 'Subject name', 2, 120)) $errors['subject_name'] = $err;
if ($credits < 1 || $credits > 10) $errors['credits'] = 'Credits must be 1 to 10.';
if ($internalMarks < 0 || $internalMarks > 40) $errors['internal_marks'] = 'Internal marks must be between 0 and 40.';
if ($externalMarks < 0 || $externalMarks > 60) $errors['external_marks'] = 'External marks must be between 0 and 60.';

if ($errors) {
    json_response(false, 'Please correct the highlighted marks fields.', ['errors' => $errors], 422);
}

$calc   = compute_exam_grade($internalMarks, $externalMarks);
$total  = $calc['total'];
$grade  = $calc['grade'];
$gp     = $calc['gp'];
$status = $calc['status'];

try {
    $sStmt = $pdo->prepare('SELECT id, user_id, first_name, last_name FROM students WHERE id = ? LIMIT 1');
    $sStmt->execute([$studentId]);
    $student = $sStmt->fetch();
    if (!$student) {
        json_response(false, 'Student not found.', [], 404);
    }

    $stmt = $pdo->prepare(
        'INSERT INTO student_results
         (student_id, semester, subject_code, subject_name, credits, internal_marks, external_marks, total_marks, grade, grade_point, result_status, updated_by)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE
           subject_name = VALUES(subject_name),
           credits = VALUES(credits),
           internal_marks = VALUES(internal_marks),
           external_marks = VALUES(external_marks),
           total_marks = VALUES(total_marks),
           grade = VALUES(grade),
           grade_point = VALUES(grade_point),
           result_status = VALUES(result_status),
           updated_by = VALUES(updated_by)'
    );
    $stmt->execute([
        $studentId, $semester, $subjectCode, $subjectName, $credits,
        $internalMarks, $externalMarks, $total, $grade, $gp, $status, $adminId,
    ]);

    $fullName = trim($student['first_name'] . ' ' . $student['last_name']);
    add_notification(
        $pdo,
        (int) $student['user_id'],
        'Exam Result Published',
        "Grade $grade ($total/100) published for $subjectCode ($subjectName).",
        $status === 'Pass' ? 'success' : 'warning',
        'student/results.php'
    );

    record_admin_audit(
        $pdo,
        $adminId,
        'RESULT_PUBLISHED',
        'student',
        $studentId,
        "Published result for $fullName in $subjectCode: $total/100 ($grade)"
    );

    json_response(true, "Result saved for $fullName ($subjectCode: $grade).", [
        'total_marks' => $total,
        'grade'       => $grade,
        'status'      => $status,
    ]);
} catch (Throwable $ex) {
    app_log('ERROR', 'Result save failed: ' . $ex->getMessage());
    json_response(false, 'Unable to save exam result.', [], 500);
}
