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
$action = clean_input($_POST['action'] ?? 'add');

if ($action === 'delete') {
    $slotId = (int) ($_POST['slot_id'] ?? 0);
    if ($slotId <= 0) {
        json_response(false, 'Invalid timetable slot ID.', [], 400);
    }
    try {
        $stmt = $pdo->prepare('SELECT id, course_id, day_of_week, subject_code FROM course_timetable WHERE id = ? LIMIT 1');
        $stmt->execute([$slotId]);
        $slot = $stmt->fetch();
        if (!$slot) {
            json_response(false, 'Timetable slot not found.', [], 404);
        }
        $pdo->prepare('DELETE FROM course_timetable WHERE id = ?')->execute([$slotId]);
        record_admin_audit(
            $pdo,
            $adminId,
            'TIMETABLE_UPDATE',
            'course',
            (int) $slot['course_id'],
            "Removed timetable slot {$slot['subject_code']} ({$slot['day_of_week']})"
        );
        json_response(true, 'Timetable slot removed.', ['slot_id' => $slotId]);
    } catch (Throwable $ex) {
        app_log('ERROR', 'Timetable delete failed: ' . $ex->getMessage());
        json_response(false, 'Unable to remove timetable slot.', [], 500);
    }
}

$courseId    = (int) ($_POST['course_id'] ?? 0);
$semester    = (int) ($_POST['semester'] ?? 1);
$dayOfWeek   = clean_input($_POST['day_of_week'] ?? '');
$startTime   = clean_input($_POST['start_time'] ?? '');
$endTime     = clean_input($_POST['end_time'] ?? '');
$subjectCode = strtoupper(clean_input($_POST['subject_code'] ?? ''));
$subjectName = clean_input($_POST['subject_name'] ?? '');
$facultyName = clean_input($_POST['faculty_name'] ?? '');
$roomNo      = clean_input($_POST['room_no'] ?? '');

$errors = [];
if ($courseId <= 0) $errors['course_id'] = 'Select a valid course.';
if ($semester < 1 || $semester > 8) $errors['semester'] = 'Semester must be 1 to 8.';
$allowedDays = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
if ($err = validate_enum_value($dayOfWeek, $allowedDays, 'day of week')) $errors['day_of_week'] = $err;
if (!preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $startTime)) $errors['start_time'] = 'Enter valid start time (HH:MM).';
if (!preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $endTime)) $errors['end_time'] = 'Enter valid end time (HH:MM).';
if (empty($errors['start_time']) && empty($errors['end_time']) && strcmp($startTime, $endTime) >= 0) {
    $errors['end_time'] = 'End time must be after start time.';
}
if ($err = validate_required($subjectCode, 'Subject code', 2, 20)) $errors['subject_code'] = $err;
if ($err = validate_required($subjectName, 'Subject name', 2, 120)) $errors['subject_name'] = $err;
if ($err = validate_required($facultyName, 'Faculty name', 2, 100)) $errors['faculty_name'] = $err;
if ($err = validate_required($roomNo, 'Room number', 1, 30)) $errors['room_no'] = $err;

if ($errors) {
    json_response(false, 'Please correct the timetable slot details.', ['errors' => $errors], 422);
}

$startSql = strlen($startTime) === 5 ? $startTime . ':00' : $startTime;
$endSql   = strlen($endTime) === 5 ? $endTime . ':00' : $endTime;

try {
    $cStmt = $pdo->prepare('SELECT id, code FROM courses WHERE id = ? LIMIT 1');
    $cStmt->execute([$courseId]);
    $course = $cStmt->fetch();
    if (!$course) {
        json_response(false, 'Course not found.', [], 404);
    }

    $ins = $pdo->prepare(
        'INSERT INTO course_timetable (course_id, semester, day_of_week, start_time, end_time, subject_code, subject_name, faculty_name, room_no)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $ins->execute([$courseId, $semester, $dayOfWeek, $startSql, $endSql, $subjectCode, $subjectName, $facultyName, $roomNo]);
    $slotId = (int) $pdo->lastInsertId();

    record_admin_audit(
        $pdo,
        $adminId,
        'TIMETABLE_UPDATE',
        'course',
        $courseId,
        "Added timetable slot $subjectCode on $dayOfWeek (" . substr($startSql, 0, 5) . '-' . substr($endSql, 0, 5) . ") for {$course['code']}"
    );

    json_response(true, "Timetable slot added for {$course['code']}.", [
        'slot' => [
            'id'           => $slotId,
            'day_of_week'  => $dayOfWeek,
            'start_time'   => substr($startSql, 0, 5),
            'end_time'     => substr($endSql, 0, 5),
            'subject_code' => $subjectCode,
            'subject_name' => $subjectName,
            'faculty_name' => $facultyName,
            'room_no'      => $roomNo,
        ],
    ], 201);
} catch (Throwable $ex) {
    app_log('ERROR', 'Timetable add failed: ' . $ex->getMessage());
    json_response(false, 'Unable to add timetable slot.', [], 500);
}
