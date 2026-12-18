<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/validators.php';

require_student();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(false, 'Method not allowed.', [], 405);
}
verify_csrf_or_fail();

$pdo = get_db();
$studentId = (int) current_student_id();

$assignmentId   = (int) ($_POST['assignment_id'] ?? 0);
$submissionText = clean_input($_POST['submission_text'] ?? '');

if ($assignmentId <= 0) {
    json_response(false, 'Invalid assignment selected.', [], 400);
}
if ($err = validate_required($submissionText, 'Submission content', 10, 2000)) {
    json_response(false, $err, [], 422);
}

try {
    $sStmt = $pdo->prepare('SELECT course_id, first_name, last_name FROM students WHERE id = ? LIMIT 1');
    $sStmt->execute([$studentId]);
    $student = $sStmt->fetch();

    $aStmt = $pdo->prepare(
        'SELECT a.*, t.user_id AS teacher_user_id FROM assignments a INNER JOIN teachers t ON t.id = a.teacher_id WHERE a.id = ? LIMIT 1'
    );
    $aStmt->execute([$assignmentId]);
    $asg = $aStmt->fetch();

    if (!$asg || !$student || (int) $student['course_id'] !== (int) $asg['course_id']) {
        json_response(false, 'Assignment not found for your enrolled course.', [], 404);
    }

    $chk = $pdo->prepare('SELECT marks_awarded FROM assignment_submissions WHERE assignment_id = ? AND student_id = ? LIMIT 1');
    $chk->execute([$assignmentId, $studentId]);
    $existing = $chk->fetch();
    if ($existing && $existing['marks_awarded'] !== null) {
        json_response(false, 'This assignment has already been graded and cannot be edited.', [], 409);
    }

    $pdo->prepare(
        'INSERT INTO assignment_submissions (assignment_id, student_id, submission_text)
         VALUES (?, ?, ?)
         ON DUPLICATE KEY UPDATE submission_text = VALUES(submission_text), submitted_at = NOW()'
    )->execute([$assignmentId, $studentId, $submissionText]);

    add_notification(
        $pdo,
        (int) $asg['teacher_user_id'],
        'Assignment Submitted',
        trim($student['first_name'] . ' ' . $student['last_name']) . " submitted {$asg['subject_code']}: {$asg['title']}.",
        'info',
        'teacher/assignments.php'
    );

    json_response(true, 'Assignment submitted successfully.', ['assignment_id' => $assignmentId], 201);
} catch (Throwable $ex) {
    app_log('ERROR', 'Assignment submit failed: ' . $ex->getMessage());
    json_response(false, 'Unable to submit assignment.', [], 500);
}
