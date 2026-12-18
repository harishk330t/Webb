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
$mode = clean_input($_POST['mode'] ?? 'session');

$subjectAllocId = (int) ($_POST['subject_alloc_id'] ?? 0);
if ($subjectAllocId <= 0) {
    json_response(false, 'Select an assigned subject.', ['errors' => ['subject_alloc_id' => 'Select an assigned subject.']], 422);
}

$tsStmt = $pdo->prepare('SELECT * FROM teacher_subjects WHERE id = ? AND teacher_id = ? LIMIT 1');
$tsStmt->execute([$subjectAllocId, $teacherId]);
$alloc = $tsStmt->fetch();
if (!$alloc) {
    json_response(false, 'You are not assigned to this subject.', [], 403);
}

$courseId    = (int) $alloc['course_id'];
$semester    = (int) $alloc['semester'];
$subjectCode = (string) $alloc['subject_code'];
$subjectName = (string) $alloc['subject_name'];

if ($mode === 'summary') {
    $studentId        = (int) ($_POST['student_id'] ?? 0);
    $classesAttended  = (int) ($_POST['classes_attended'] ?? -1);
    $classesConducted = (int) ($_POST['classes_conducted'] ?? -1);

    if ($studentId <= 0 || $classesConducted <= 0 || $classesConducted > 500 || $classesAttended < 0 || $classesAttended > $classesConducted) {
        json_response(false, 'Provide valid student and attended/conducted counts (0 <= attended <= conducted).', [], 422);
    }

    $stuStmt = $pdo->prepare('SELECT id, user_id, first_name, last_name FROM students WHERE id = ? AND course_id = ? LIMIT 1');
    $stuStmt->execute([$studentId, $courseId]);
    $stu = $stuStmt->fetch();
    if (!$stu) {
        json_response(false, 'Student not enrolled in this course.', [], 404);
    }

    $pdo->prepare(
        'INSERT INTO student_attendance (student_id, course_id, semester, subject_code, subject_name, classes_attended, classes_conducted)
         VALUES (?, ?, ?, ?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE
           subject_name = VALUES(subject_name),
           classes_attended = VALUES(classes_attended),
           classes_conducted = VALUES(classes_conducted)'
    )->execute([$studentId, $courseId, $semester, $subjectCode, $subjectName, $classesAttended, $classesConducted]);

    $pct = round(($classesAttended / $classesConducted) * 100, 1);
    if ($pct < 75.0) {
        add_notification($pdo, (int) $stu['user_id'], 'Attendance Shortage Alert', "Your attendance in $subjectCode is {$pct}% ($classesAttended/$classesConducted).", 'warning', 'student/academics.php');
    }

    json_response(true, "Updated $subjectCode totals for {$stu['first_name']} ({$pct}%).", ['percentage' => $pct]);
}

$classDate = clean_input($_POST['class_date'] ?? '');
$startTime = clean_input($_POST['start_time'] ?? '');
$endTime   = clean_input($_POST['end_time'] ?? '');
$topic     = clean_input($_POST['topic'] ?? 'Regular Lecture');
$statuses  = $_POST['status'] ?? [];

$errors = [];
if ($err = validate_date_iso($classDate, 'Class date')) $errors['class_date'] = $err;
if (!preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $startTime)) $errors['start_time'] = 'Valid start time required.';
if (!preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $endTime)) $errors['end_time'] = 'Valid end time required.';
if (empty($errors['start_time']) && empty($errors['end_time']) && strcmp($startTime, $endTime) >= 0) {
    $errors['end_time'] = 'End time must be after start time.';
}
if (!is_array($statuses) || !$statuses) {
    $errors['status'] = 'Mark at least one student as Present (P) or Absent (A).';
}

if ($errors) {
    json_response(false, 'Please correct the highlighted class attendance fields.', ['errors' => $errors], 422);
}

$startSql = strlen($startTime) === 5 ? $startTime . ':00' : $startTime;
$endSql   = strlen($endTime) === 5 ? $endTime . ':00' : $endTime;
if ($topic === '') $topic = 'Regular Lecture';

try {
    $pdo->beginTransaction();

    $markedCount = 0;
    foreach ($statuses as $stuIdRaw => $stValRaw) {
        $sid = (int) $stuIdRaw;
        $st  = strtoupper(clean_input((string) $stValRaw));
        if ($sid <= 0 || !in_array($st, ['P', 'A'], true)) {
            continue;
        }

        $stuStmt = $pdo->prepare('SELECT id, user_id, course_id FROM students WHERE id = ? AND course_id = ? LIMIT 1 FOR UPDATE');
        $stuStmt->execute([$sid, $courseId]);
        $stu = $stuStmt->fetch();
        if (!$stu) {
            continue;
        }

        $prevStmt = $pdo->prepare(
            'SELECT id, status FROM student_attendance_logs
             WHERE student_id = ? AND semester = ? AND subject_code = ? AND class_date = ? AND start_time = ? LIMIT 1'
        );
        $prevStmt->execute([$sid, $semester, $subjectCode, $classDate, $startSql]);
        $prev = $prevStmt->fetch();

        $pdo->prepare(
            'INSERT INTO student_attendance_logs
             (student_id, course_id, semester, subject_code, class_date, start_time, end_time, status, topic, marked_by)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NULL)
             ON DUPLICATE KEY UPDATE end_time = VALUES(end_time), status = VALUES(status), topic = VALUES(topic)'
        )->execute([$sid, $courseId, $semester, $subjectCode, $classDate, $startSql, $endSql, $st, substr($topic, 0, 160)]);

        $attStmt = $pdo->prepare(
            'SELECT id, classes_attended, classes_conducted FROM student_attendance
             WHERE student_id = ? AND semester = ? AND subject_code = ? LIMIT 1 FOR UPDATE'
        );
        $attStmt->execute([$sid, $semester, $subjectCode]);
        $attRow = $attStmt->fetch();

        if (!$attRow) {
            $newAtt = $st === 'P' ? 1 : 0;
            $newCond = 1;
            $pdo->prepare(
                'INSERT INTO student_attendance (student_id, course_id, semester, subject_code, subject_name, classes_attended, classes_conducted)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            )->execute([$sid, $courseId, $semester, $subjectCode, $subjectName, $newAtt, $newCond]);
        } else {
            $newAtt = (int) $attRow['classes_attended'];
            $newCond = (int) $attRow['classes_conducted'];
            if (!$prev) {
                $newCond++;
                if ($st === 'P') $newAtt++;
            } elseif ($prev['status'] !== $st) {
                $newAtt += ($st === 'P' ? 1 : -1);
                $newAtt = max(0, min($newCond, $newAtt));
            }
            $pdo->prepare('UPDATE student_attendance SET subject_name = ?, classes_attended = ?, classes_conducted = ? WHERE id = ?')
                ->execute([$subjectName, $newAtt, $newCond, (int) $attRow['id']]);
        }

        $pct = $newCond > 0 ? round(($newAtt / $newCond) * 100, 1) : 0.0;
        if ($pct < 75.0) {
            add_notification($pdo, (int) $stu['user_id'], 'Attendance Shortage Alert', "Your attendance in $subjectCode is {$pct}% ($newAtt/$newCond).", 'warning', 'student/academics.php');
        }
        $markedCount++;
    }

    $pdo->commit();
    json_response(true, "Saved $subjectCode class attendance for $markedCount student(s) on $classDate.", ['marked' => $markedCount]);
} catch (Throwable $ex) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    app_log('ERROR', 'Teacher attendance save failed: ' . $ex->getMessage());
    json_response(false, 'Unable to save class attendance.', [], 500);
}
