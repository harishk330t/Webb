<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/student_queries.php';

require_student();

try {
    $pdo = get_db();
    $studentId = (int) current_student_id();
    $userId = (int) current_user_id();

    $ctx = fetch_student_context($pdo, $studentId, $userId);
    $student = $ctx['student'];
    $courseId = $student['course_id'] !== null ? (int) $student['course_id'] : null;

    $feeSummary = get_student_fee_summary($pdo, $studentId, $courseId);
    $admission  = get_student_admission($pdo, $studentId);
    $leaveStats = get_student_leave_stats($pdo, $studentId);
    $attendance = get_student_attendance_summary($pdo, $studentId);

    json_response(true, 'Dashboard summary loaded.', [
        'admission_status' => $student['admission_status'],
        'application_no'   => $admission['application_no'] ?? null,
        'register_no'      => $student['register_no'] ?? null,
        'fee'              => $feeSummary,
        'leaves'           => $leaveStats,
        'attendance'       => $attendance,
    ]);
} catch (Throwable $ex) {
    app_log('ERROR', 'Dashboard summary API failed: ' . $ex->getMessage());
    json_response(false, 'Unable to load dashboard summary.', [], 500);
}
