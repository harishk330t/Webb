<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/validators.php';

start_secure_session();
if (!is_logged_in()) {
    json_response(false, 'Authentication required.', ['redirect' => app_url('login.php')], 401);
}

$pdo = get_db();
$role = current_user_role();
if ($role === 'student') {
    $studentId = (int) current_student_id();
} elseif (in_array($role, ['admin', 'teacher', 'management'], true)) {
    $studentId = (int) ($_GET['student_id'] ?? 0);
} else {
    json_response(false, 'Forbidden.', [], 403);
}

$subjectCode = strtoupper(clean_input($_GET['subject_code'] ?? ''));
$semester    = max(1, (int) ($_GET['semester'] ?? 1));

if ($studentId <= 0 || $subjectCode === '') {
    json_response(false, 'Invalid student or subject code.', [], 400);
}

try {
    $sumStmt = $pdo->prepare(
        'SELECT subject_code, subject_name, semester, classes_attended, classes_conducted
         FROM student_attendance
         WHERE student_id = ? AND semester = ? AND subject_code = ?
         LIMIT 1'
    );
    $sumStmt->execute([$studentId, $semester, $subjectCode]);
    $summary = $sumStmt->fetch();

    if (!$summary) {
        json_response(false, 'Attendance record not found for this subject.', [], 404);
    }

    $logStmt = $pdo->prepare(
        'SELECT id, class_date, start_time, end_time, status, topic
         FROM student_attendance_logs
         WHERE student_id = ? AND semester = ? AND subject_code = ?
         ORDER BY class_date DESC, start_time DESC'
    );
    $logStmt->execute([$studentId, $semester, $subjectCode]);
    $logs = $logStmt->fetchAll();

    foreach ($logs as &$row) {
        $ts = strtotime((string) $row['class_date']);
        $row['date_fmt'] = $ts !== false ? date('d M Y', $ts) : $row['class_date'];
        $row['day_name'] = $ts !== false ? date('D', $ts) : '';
        $row['time_range'] = substr((string) $row['start_time'], 0, 5) . ' - ' . substr((string) $row['end_time'], 0, 5);
    }

    $att = (int) $summary['classes_attended'];
    $cond = (int) $summary['classes_conducted'];
    $pct = $cond > 0 ? round(($att / $cond) * 100, 1) : 0.0;

    json_response(true, 'Attendance logs loaded.', [
        'subject' => [
            'code'       => $summary['subject_code'],
            'name'       => $summary['subject_name'],
            'semester'   => (int) $summary['semester'],
            'attended'   => $att,
            'conducted'  => $cond,
            'percentage' => $pct,
        ],
        'logs' => $logs,
    ]);
} catch (Throwable $ex) {
    app_log('ERROR', 'Attendance logs fetch failed: ' . $ex->getMessage());
    json_response(false, 'Unable to load session attendance logs.', [], 500);
}
