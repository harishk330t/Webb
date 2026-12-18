<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/validators.php';

require_teacher();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(false, 'Method not allowed.', [], 405);
}
verify_csrf_or_fail();

$pdo = get_db();
$teacherId = (int) current_teacher_id();

$allocId       = (int) ($_POST['subject_alloc_id'] ?? 0);
$studentId     = (int) ($_POST['student_id'] ?? 0);
$credits       = (int) ($_POST['credits'] ?? 4);
$internalMarks = (float) ($_POST['internal_marks'] ?? -1);
$externalMarks = (float) ($_POST['external_marks'] ?? -1);

$errors = [];
if ($allocId <= 0) $errors['subject_alloc_id'] = 'Select an assigned subject.';
if ($studentId <= 0) $errors['student_id'] = 'Select a student.';
if ($credits < 1 || $credits > 10) $errors['credits'] = 'Credits must be 1 to 10.';
if ($internalMarks < 0 || $internalMarks > 40) $errors['internal_marks'] = 'Internal marks must be 0 to 40.';
if ($externalMarks < 0 || $externalMarks > 60) $errors['external_marks'] = 'External marks must be 0 to 60.';

if ($errors) {
    json_response(false, 'Please correct the marks fields.', ['errors' => $errors], 422);
}

$aStmt = $pdo->prepare('SELECT * FROM teacher_subjects WHERE id = ? AND teacher_id = ? LIMIT 1');
$aStmt->execute([$allocId, $teacherId]);
$alloc = $aStmt->fetch();
if (!$alloc) {
    json_response(false, 'You are not assigned to grade this subject.', [], 403);
}

$sStmt = $pdo->prepare('SELECT id, user_id, course_id, first_name, last_name FROM students WHERE id = ? AND course_id = ? LIMIT 1');
$sStmt->execute([$studentId, (int) $alloc['course_id']]);
$student = $sStmt->fetch();
if (!$student) {
    json_response(false, 'Student is not enrolled in this subject course.', [], 404);
}

$calc = compute_exam_grade($internalMarks, $externalMarks);

try {
    $stmt = $pdo->prepare(
        'INSERT INTO student_results
         (student_id, semester, subject_code, subject_name, credits, internal_marks, external_marks, total_marks, grade, grade_point, result_status)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE
           subject_name = VALUES(subject_name),
           credits = VALUES(credits),
           internal_marks = VALUES(internal_marks),
           external_marks = VALUES(external_marks),
           total_marks = VALUES(total_marks),
           grade = VALUES(grade),
           grade_point = VALUES(grade_point),
           result_status = VALUES(result_status)'
    );
    $stmt->execute([
        $studentId,
        (int) $alloc['semester'],
        $alloc['subject_code'],
        $alloc['subject_name'],
        $credits,
        $internalMarks,
        $externalMarks,
        $calc['total'],
        $calc['grade'],
        $calc['gp'],
        $calc['status'],
    ]);

    $fullName = trim($student['first_name'] . ' ' . $student['last_name']);
    add_notification(
        $pdo,
        (int) $student['user_id'],
        'Subject Marks Updated',
        "{$alloc['subject_code']} ({$alloc['subject_name']}): {$calc['total']}/100 ({$calc['grade']}).",
        $calc['status'] === 'Pass' ? 'success' : 'warning',
        'student/results.php'
    );

    json_response(true, "Saved {$alloc['subject_code']} marks for $fullName ({$calc['grade']}).", $calc);
} catch (Throwable $ex) {
    app_log('ERROR', 'Teacher result save failed: ' . $ex->getMessage());
    json_response(false, 'Unable to save marks.', [], 500);
}
