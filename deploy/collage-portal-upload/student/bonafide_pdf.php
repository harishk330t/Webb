<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/student_queries.php';
require_once __DIR__ . '/../vendor-lib/fpdf/fpdf.php';

require_student();

$pdo = get_db();
$studentId = (int) current_student_id();
$userId = (int) current_user_id();

$ctx = fetch_student_context($pdo, $studentId, $userId);
$student = $ctx['student'];
$admission = get_student_admission($pdo, $studentId);

if ($student['admission_status'] !== 'Approved' || empty($student['register_no'])) {
    http_response_code(403);
    exit('Bonafide certificate is available only after your admission is approved.');
}

$fullName = trim($student['first_name'] . ' ' . $student['last_name']);
$regNo = (string) $student['register_no'];
$sig = portal_verify_signature('student', $regNo);
$issueDate = date('d M Y');
$studyMode = (string) ($admission['study_mode'] ?? 'Full-Time');
$duration = 4;
if (!empty($student['course_id'])) {
    $dStmt = $pdo->prepare('SELECT duration_years FROM courses WHERE id = ? LIMIT 1');
    $dStmt->execute([(int) $student['course_id']]);
    $duration = (int) ($dStmt->fetchColumn() ?: 4);
}

$pdf = new SimplePdfWriter();

// Header Banner
$pdf->setFillColor(11, 31, 58);
$pdf->rect(14, 14, 182, 30, 'F');
$pdf->setTextColor(255, 255, 255);
$pdf->setFont(true, 15);
$pdf->text(20, 25, COLLEGE_NAME);
$pdf->setFont(false, 9.5);
$pdf->text(20, 32, COLLEGE_ADDRESS);
$pdf->text(20, 38, 'OFFICE OF THE REGISTRAR & STUDENT AFFAIRS');

// Title
$pdf->setTextColor(11, 31, 58);
$pdf->setFont(true, 16);
$pdf->text(54, 60, 'BONAFIDE STUDENT CERTIFICATE');
$pdf->setDrawColor(13, 148, 136);
$pdf->line(52, 63, 158, 63);

// Ref & Date
$pdf->setTextColor(71, 85, 105);
$pdf->setFont(false, 10);
$pdf->text(18, 76, 'Certificate Ref: BON-' . $regNo);
$pdf->text(146, 76, 'Issue Date: ' . $issueDate);

// Body Content
$pdf->setTextColor(30, 41, 59);
$pdf->setFont(false, 11.5);
$pdf->text(18, 96, 'TO WHOMSOEVER IT MAY CONCERN');

$pdf->setFont(false, 11);
$pdf->text(18, 112, 'This is to certify that ' . $fullName . ' (Register No: ' . $regNo . ') is a bonafide');
$pdf->text(18, 121, 'student of ' . COLLEGE_NAME . ', enrolled in the');
$pdf->text(18, 130, ($student['course_name'] ?? 'Undergraduate Program') . ' (' . ($student['course_code'] ?? '') . ') under the');
$pdf->text(18, 139, 'Department of ' . ($student['department_name'] ?? 'Engineering') . ' for the Academic Year ' . CURRENT_ACADEMIC_YEAR . '.');

$pdf->text(18, 154, 'Program Duration: ' . $duration . ' Years  |  Study Mode: ' . $studyMode);
$pdf->text(18, 163, 'Admission Application No: ' . ($admission['application_no'] ?? 'Verified'));
$pdf->text(18, 172, 'Enrollment Status: Active & Approved');

$pdf->text(18, 188, 'This digital certificate is issued upon student request for academic, internship,');
$pdf->text(18, 197, 'scholarship, or banking verification purposes.');

// Verification Box
$pdf->setDrawColor(203, 213, 225);
$pdf->setFillColor(248, 250, 252);
$pdf->rect(18, 214, 174, 28, 'DF');
$pdf->setFont(true, 10);
$pdf->setTextColor(11, 31, 58);
$pdf->text(24, 224, 'Digital Verification Code: ' . $sig);
$pdf->setFont(false, 9.5);
$pdf->setTextColor(71, 85, 105);
$pdf->text(24, 232, 'Verify authenticity online via /verify.php?type=student&ref=' . $regNo . '&sig=' . $sig);

// Signature Footer
$pdf->setTextColor(30, 41, 59);
$pdf->setFont(true, 10.5);
$pdf->text(136, 264, 'Dean of Student Affairs');
$pdf->setFont(false, 9.5);
$pdf->text(136, 270, COLLEGE_NAME);

while (ob_get_level() > 0) {
    ob_end_clean();
}

$filename = 'Bonafide_' . preg_replace('/[^A-Za-z0-9_-]/', '', $regNo) . '.pdf';
$pdf->outputDownload($filename);
exit;
