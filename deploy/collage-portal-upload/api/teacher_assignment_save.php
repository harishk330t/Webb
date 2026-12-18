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
$action = clean_input($_POST['action'] ?? 'create');

if ($action === 'grade') {
    $subId = (int) ($_POST['submission_id'] ?? 0);
    $marks = (float) ($_POST['marks_awarded'] ?? -1);
    $feedback = clean_input($_POST['feedback'] ?? '');

    if ($subId <= 0) {
        json_response(false, 'Invalid submission ID.', [], 400);
    }

    $stmt = $pdo->prepare(
        'SELECT sub.id, sub.student_id, a.teacher_id, a.max_marks, a.title, a.subject_code, s.user_id
         FROM assignment_submissions sub
         INNER JOIN assignments a ON a.id = sub.assignment_id
         INNER JOIN students s ON s.id = sub.student_id
         WHERE sub.id = ? AND a.teacher_id = ? LIMIT 1'
    );
    $stmt->execute([$subId, $teacherId]);
    $row = $stmt->fetch();

    if (!$row) {
        json_response(false, 'Submission not found for your assignments.', [], 404);
    }
    if ($marks < 0 || $marks > (float) $row['max_marks']) {
        json_response(false, 'Marks must be between 0 and ' . $row['max_marks'] . '.', [], 422);
    }

    $pdo->prepare(
        'UPDATE assignment_submissions SET marks_awarded = ?, feedback = ?, graded_by = ?, graded_at = NOW() WHERE id = ?'
    )->execute([$marks, $feedback !== '' ? $feedback : null, $teacherId, $subId]);

    add_notification(
        $pdo,
        (int) $row['user_id'],
        'Assignment Graded',
        "{$row['subject_code']} ({$row['title']}): You scored $marks / {$row['max_marks']}.",
        'success',
        'student/assignments.php'
    );

    json_response(true, "Graded submission ($marks / {$row['max_marks']}).", ['marks' => $marks]);
}

$allocId     = (int) ($_POST['subject_alloc_id'] ?? 0);
$title       = clean_input($_POST['title'] ?? '');
$description = clean_input($_POST['description'] ?? '');
$dueDate     = clean_input($_POST['due_date'] ?? '');
$maxMarks    = (int) ($_POST['max_marks'] ?? 20);

$errors = [];
if ($allocId <= 0) $errors['subject_alloc_id'] = 'Select an assigned subject.';
if ($err = validate_required($title, 'Assignment title', 4, 160)) $errors['title'] = $err;
if ($err = validate_required($description, 'Instructions', 10, 2000)) $errors['description'] = $err;
if ($err = validate_date_iso($dueDate, 'Due date')) $errors['due_date'] = $err;
if ($maxMarks < 1 || $maxMarks > 100) $errors['max_marks'] = 'Max marks must be 1 to 100.';

if ($errors) {
    json_response(false, 'Please correct the assignment fields.', ['errors' => $errors], 422);
}

$aStmt = $pdo->prepare('SELECT * FROM teacher_subjects WHERE id = ? AND teacher_id = ? LIMIT 1');
$aStmt->execute([$allocId, $teacherId]);
$alloc = $aStmt->fetch();
if (!$alloc) {
    json_response(false, 'Subject not assigned to you.', [], 403);
}

try {
    $pdo->beginTransaction();

    $ins = $pdo->prepare(
        'INSERT INTO assignments (teacher_id, course_id, semester, subject_code, title, description, due_date, max_marks)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $ins->execute([
        $teacherId,
        (int) $alloc['course_id'],
        (int) $alloc['semester'],
        $alloc['subject_code'],
        $title,
        $description,
        $dueDate,
        $maxMarks,
    ]);
    $asgId = (int) $pdo->lastInsertId();

    $stuStmt = $pdo->prepare('SELECT user_id FROM students WHERE course_id = ?');
    $stuStmt->execute([(int) $alloc['course_id']]);
    foreach ($stuStmt->fetchAll(PDO::FETCH_COLUMN) as $uid) {
        add_notification($pdo, (int) $uid, 'New Assignment Posted', "{$alloc['subject_code']}: $title (Due " . format_date($dueDate) . ').', 'info', 'student/assignments.php');
    }

    $pdo->commit();
    json_response(true, "Assignment \"$title\" published.", ['assignment_id' => $asgId], 201);
} catch (Throwable $ex) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    app_log('ERROR', 'Teacher assignment publish failed: ' . $ex->getMessage());
    json_response(false, 'Unable to publish assignment.', [], 500);
}
