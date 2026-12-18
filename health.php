<?php
declare(strict_types=1);

/**
 * Post-Deployment Smoke & Health Verification Endpoint.
 * Safely verifies PHP extensions, MySQL PDO connectivity, and all 30 schema tables
 * without exposing credentials or environment secrets.
 */

require_once __DIR__ . '/config/db.php';

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

$expectedTables = [
    'users', 'admin_users', 'departments', 'courses', 'fee_structures',
    'students', 'student_profiles', 'admissions', 'fee_payments',
    'leave_applications', 'notifications', 'admission_documents',
    'admin_audit_logs', 'course_timetable', 'student_attendance',
    'campus_notices', 'support_tickets', 'student_attendance_logs',
    'academic_events', 'student_results', 'library_books', 'library_issues',
    'teachers', 'management_users', 'teacher_subjects', 'assignments',
    'assignment_submissions', 'staff_payroll', 'student_scholarships', 'campus_expenses',
];

$extensions = [
    'pdo_mysql' => extension_loaded('pdo_mysql'),
    'mbstring'  => extension_loaded('mbstring'),
    'openssl'   => extension_loaded('openssl'),
];

$dbConnected = false;
$tablesPresent = 0;
$missingTables = [];

try {
    $pdo = get_db();
    $pdo->query('SELECT 1');
    $dbConnected = true;
    $existing = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
    $missingTables = array_values(array_diff($expectedTables, $existing));
    $tablesPresent = count($expectedTables) - count($missingTables);
} catch (Throwable $ex) {
    $dbConnected = false;
}

$healthy = $dbConnected
    && empty($missingTables)
    && $extensions['pdo_mysql']
    && $extensions['mbstring']
    && $extensions['openssl'];

http_response_code($healthy ? 200 : 503);
echo json_encode([
    'status'             => $healthy ? 'ok' : 'degraded',
    'php_version'        => PHP_VERSION,
    'database_connected' => $dbConnected,
    'tables_present'     => $tablesPresent,
    'expected_tables'    => count($expectedTables),
    'missing_tables'     => $missingTables,
    'extensions'         => $extensions,
], JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
