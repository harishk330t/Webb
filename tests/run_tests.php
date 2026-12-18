<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only.');
}

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers.php';

$baseUrl = rtrim($argv[1] ?? 'http://127.0.0.1:8000', '/');
$passed = 0;
$failed = 0;
$createdFiles = [];
$testEmail = 'autotest_' . bin2hex(random_bytes(4)) . '@student.edu';

function check(bool $cond, string $label, string $detail = ''): void
{
    global $passed, $failed;
    if ($cond) {
        $passed++;
        echo "[PASS] $label\n";
    } else {
        $failed++;
        echo "[FAIL] $label" . ($detail !== '' ? " -- $detail" : '') . "\n";
    }
}

function http_call(
    string $url,
    string $method = 'GET',
    ?string $cookieFile = null,
    array|string|null $body = null,
    array $headers = [],
    bool $followRedirects = true
): array {
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, $followRedirects);
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);
    if ($cookieFile !== null) {
        curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
        curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
    }
    if ($body !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
    }
    if ($headers) {
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    }
    $respBody = (string) curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $effUrl = (string) curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
    $err = curl_error($ch);
    curl_close($ch);
    return ['status' => $status, 'body' => $respBody, 'url' => $effUrl, 'error' => $err];
}

function extract_csrf(string $html): string
{
    if (preg_match('/name="csrf_token"\s+value="([^"]+)"/', $html, $m)) {
        return $m[1];
    }
    if (preg_match('/name="csrf-token"\s+content="([^"]+)"/', $html, $m)) {
        return $m[1];
    }
    return '';
}

echo "=== College Portal Automated Test Suite ($baseUrl) ===\n\n";

// 1. Database & Schema Check
$pdo = get_db();
$tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
$expectedTables = [
    'users', 'admin_users', 'departments', 'courses', 'fee_structures',
    'students', 'student_profiles', 'admissions', 'fee_payments',
    'leave_applications', 'notifications', 'admission_documents',
    'admin_audit_logs', 'course_timetable', 'student_attendance',
    'campus_notices', 'support_tickets',
    'student_attendance_logs', 'academic_events', 'student_results',
    'library_books', 'library_issues',
    'teachers', 'management_users', 'teacher_subjects', 'assignments', 'assignment_submissions',
    'staff_payroll', 'student_scholarships', 'campus_expenses',
];
check(count(array_diff($expectedTables, $tables)) === 0, 'DB connectivity & all 30 normalized tables exist');

$healthResp = http_call($baseUrl . '/health.php', 'GET');
$healthJson = json_decode($healthResp['body'], true);
check($healthResp['status'] === 200 && ($healthJson['status'] ?? '') === 'ok' && (int) ($healthJson['tables_present'] ?? 0) === 30, 'Deployment health check /health.php reports ok with 30 tables');

$tmpDir = sys_get_temp_dir();
$cookieStudent = tempnam($tmpDir, 'stu_');
$cookieAarav   = tempnam($tmpDir, 'aar_');
$cookieTeacher = tempnam($tmpDir, 'tch_');
$cookieMgmt    = tempnam($tmpDir, 'mgt_');
$cookieAdmin   = tempnam($tmpDir, 'adm_');
$tmpPdf        = tempnam($tmpDir, 'pdf_') . '.pdf';
file_put_contents($tmpPdf, "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF\n");

try {
    // 2. Public Pages & Auth Guards
    foreach (['/login.php', '/register.php', '/teacher/login.php', '/management/login.php', '/admin/login.php', '/styleguide.php', '/verify.php'] as $pub) {
        $r = http_call($baseUrl . $pub);
        check($r['status'] === 200, "Public page GET $pub returns 200", "status={$r['status']}");
    }

    $verStu = http_call($baseUrl . '/verify.php?type=student&ref=VIT2026CSE001&sig=' . portal_verify_signature('student', 'VIT2026CSE001'));
    check($verStu['status'] === 200 && str_contains($verStu['body'], 'Signature Valid') && str_contains($verStu['body'], 'Aarav Sharma'), 'Public verifier validates HMAC-signed student ID');

    $verRcpt = http_call($baseUrl . '/verify.php?type=receipt&ref=RCPT-2026-00001');
    check($verRcpt['status'] === 200 && str_contains($verRcpt['body'], 'Authentic University Record'), 'Public verifier validates fee receipt lookup');

    $unauthPage = http_call($baseUrl . '/student/dashboard.php');
    check(str_contains($unauthPage['url'], 'login.php'), 'TC-04a Unauthenticated dashboard redirects to login', $unauthPage['url']);

    $unauthApi = http_call($baseUrl . '/api/dashboard_summary.php', 'GET', null, null, ['X-Requested-With: XMLHttpRequest']);
    check($unauthApi['status'] === 401, 'TC-04b Unauthenticated AJAX returns 401', "status={$unauthApi['status']}");

    // 3. Invalid Login & Duplicate Registration
    $loginPage = http_call($baseUrl . '/login.php', 'GET', $cookieAarav);
    $badLogin = http_call($baseUrl . '/login.php', 'POST', $cookieAarav, http_build_query([
        'csrf_token' => extract_csrf($loginPage['body']),
        'email'      => 'aarav.sharma@student.edu',
        'password'   => 'wrong_pass',
    ]));
    check(str_contains($badLogin['body'], 'Invalid email or password'), 'TC-02 Invalid login shows generic inline error');

    // Valid Aarav login + page smoke test
    $goodAarav = http_call($baseUrl . '/login.php', 'POST', $cookieAarav, http_build_query([
        'csrf_token' => extract_csrf($badLogin['body']),
        'email'      => 'aarav.sharma@student.edu',
        'password'   => 'password',
    ]));
    check(str_contains($goodAarav['url'], 'student/dashboard.php') && str_contains($goodAarav['body'], 'VIT2026CSE001'), 'TC-01 Valid student login lands on dashboard');

    foreach ([
        '/student/dashboard.php', '/student/admission.php', '/student/fees.php',
        '/student/receipt.php?id=1', '/student/leave.php', '/student/academics.php',
        '/student/calendar.php', '/student/results.php', '/student/library.php',
        '/student/assignments.php',
        '/student/id_card.php', '/student/notices.php', '/student/helpdesk.php',
        '/student/profile.php', '/student/status.php', '/student/change_password.php',
        '/api/dashboard_summary.php', '/api/notifications.php',
        '/api/attendance_logs.php?subject_code=CS101&semester=1',
        '/api/status_list.php?tab=admission', '/api/status_list.php?tab=payments', '/api/status_list.php?tab=leaves',
    ] as $route) {
        $resp = http_call($baseUrl . $route, 'GET', $cookieAarav);
        check($resp['status'] === 200, "Student route $route returns 200", "status={$resp['status']}");
    }

    $attLogResp = http_call($baseUrl . '/api/attendance_logs.php?subject_code=CS101&semester=1', 'GET', $cookieAarav);
    $attLogJson = json_decode($attLogResp['body'], true);
    check($attLogResp['status'] === 200 && count($attLogJson['data']['logs'] ?? []) >= 5, 'Subject attendance drill-down returns dated P/A logs');

    $bonafide = http_call($baseUrl . '/student/bonafide_pdf.php', 'GET', $cookieAarav);
    check($bonafide['status'] === 200 && str_starts_with($bonafide['body'], '%PDF-1.4'), 'Approved student downloads Bonafide Certificate PDF');

    // 4. Register Fresh Test Student
    $regGet = http_call($baseUrl . '/register.php', 'GET', $cookieStudent);
    $regCsrf = extract_csrf($regGet['body']);
    $dupReg = http_call($baseUrl . '/register.php', 'POST', $cookieStudent, http_build_query([
        'csrf_token' => $regCsrf, 'first_name' => 'Dup', 'last_name' => 'User',
        'email' => 'aarav.sharma@student.edu', 'mobile' => '9876543210',
        'password' => 'Password@123', 'confirm_password' => 'Password@123',
    ]));
    check(str_contains($dupReg['body'], 'already exists'), 'TC-03a Duplicate email registration blocked');

    $newReg = http_call($baseUrl . '/register.php', 'POST', $cookieStudent, http_build_query([
        'csrf_token' => extract_csrf($dupReg['body']), 'first_name' => 'Auto', 'last_name' => 'Tester',
        'email' => $testEmail, 'mobile' => '9876543210',
        'password' => 'Password@123', 'confirm_password' => 'Password@123',
    ]));
    check(str_contains($newReg['url'], 'student/dashboard.php'), 'TC-03b New registration redirects to dashboard', $newReg['url']);
    $stuCsrf = extract_csrf($newReg['body']);
    $stuHeaders = ["X-CSRF-Token: $stuCsrf", 'X-Requested-With: XMLHttpRequest'];

    // 5. Admission Validation + Submission with Study Mode & PDF Marksheet + Duplicate Check
    $badAdm = http_call($baseUrl . '/api/admission_submit.php', 'POST', $cookieStudent, [
        'full_name' => 'Auto Tester', 'email' => 'invalid-email', 'mobile' => '123',
        'dob' => '2006-05-10', 'gender' => 'Female', 'guardian_name' => 'Parent Name',
        'guardian_mobile' => '9876500001', 'address_line' => '12 MG Road',
        'city' => 'Bengaluru', 'state' => 'Karnataka', 'pin_code' => '560001',
        'previous_qualification' => 'Class XII', 'board_university' => 'CBSE',
        'percentage' => '91.50', 'course_id' => '1', 'study_mode' => '',
    ], $stuHeaders);
    check($badAdm['status'] === 422, 'TC-07 Invalid admission (email/mobile/study_mode) returns 422', "status={$badAdm['status']}");

    $goodAdm = http_call($baseUrl . '/api/admission_submit.php', 'POST', $cookieStudent, [
        'full_name' => 'Auto Tester', 'email' => $testEmail, 'mobile' => '9876543210',
        'dob' => '2006-05-10', 'gender' => 'Female', 'guardian_name' => 'Parent Name',
        'guardian_mobile' => '9876500001', 'address_line' => '12 MG Road',
        'city' => 'Bengaluru', 'state' => 'Karnataka', 'pin_code' => '560001',
        'previous_qualification' => 'Class XII', 'board_university' => 'CBSE',
        'percentage' => '91.50', 'course_id' => '1', 'study_mode' => 'Online / Hybrid',
        'marksheet' => new CURLFile($tmpPdf, 'application/pdf', 'marksheet.pdf'),
    ], $stuHeaders);
    $admJson = json_decode($goodAdm['body'], true);
    $admId = (int) ($admJson['data']['admission']['id'] ?? 0);
    $docId = (int) ($admJson['data']['admission']['doc_id'] ?? 0);
    check(
        $goodAdm['status'] === 201 && $admId > 0 && $docId > 0 && ($admJson['data']['admission']['study_mode'] ?? '') === 'Online / Hybrid',
        'TC-06/TC-23 Admission with study_mode & PDF marksheet returns 201',
        $goodAdm['body']
    );

    if ($docId > 0) {
        $docStmt = $pdo->prepare('SELECT stored_name FROM admission_documents WHERE id = ?');
        $docStmt->execute([$docId]);
        $stored = $docStmt->fetchColumn();
        if ($stored) {
            $createdFiles[] = __DIR__ . '/../uploads/admissions/' . $stored;
        }
    }

    $dupAdm = http_call($baseUrl . '/api/admission_submit.php', 'POST', $cookieStudent, [
        'full_name' => 'Auto Tester', 'email' => $testEmail, 'mobile' => '9876543210',
        'dob' => '2006-05-10', 'gender' => 'Female', 'guardian_name' => 'Parent Name',
        'guardian_mobile' => '9876500001', 'address_line' => '12 MG Road',
        'city' => 'Bengaluru', 'state' => 'Karnataka', 'pin_code' => '560001',
        'previous_qualification' => 'Class XII', 'board_university' => 'CBSE',
        'percentage' => '91.50', 'course_id' => '1', 'study_mode' => 'Full-Time',
    ], $stuHeaders);
    check($dupAdm['status'] === 409, 'TC-08 Duplicate admission returns 409 Conflict', "status={$dupAdm['status']}");

    // 6. Document Download + IDOR Checks
    $ownDoc = http_call($baseUrl . "/api/document_download.php?id=$docId", 'GET', $cookieStudent);
    check($ownDoc['status'] === 200 && str_starts_with($ownDoc['body'], '%PDF-1.4'), 'TC-23b Owner downloads PDF marksheet');

    $idorDoc = http_call($baseUrl . "/api/document_download.php?id=$docId", 'GET', $cookieAarav);
    check($idorDoc['status'] === 404, 'TC-05a IDOR document download blocked (404)', "status={$idorDoc['status']}");

    $idorRcpt = http_call($baseUrl . '/student/receipt.php?id=1', 'GET', $cookieStudent);
    check($idorRcpt['status'] === 404, 'TC-05b IDOR receipt access blocked (404)', "status={$idorRcpt['status']}");

    // 7. Fee Payment + PDF Receipt
    $badPay = http_call($baseUrl . '/api/payment_submit.php', 'POST', $cookieStudent, http_build_query([
        'amount' => '999999', 'payment_method' => 'UPI', 'simulated_outcome' => 'Successful',
    ]), $stuHeaders);
    check($badPay['status'] === 422, 'TC-10 Over-limit fee payment rejected (422)', "status={$badPay['status']}");

    $goodPay = http_call($baseUrl . '/api/payment_submit.php', 'POST', $cookieStudent, http_build_query([
        'amount' => '15000.00', 'payment_method' => 'UPI', 'simulated_outcome' => 'Successful', 'remarks' => 'Auto test fee',
    ]), $stuHeaders);
    $payJson = json_decode($goodPay['body'], true);
    $payId = (int) ($payJson['data']['payment']['id'] ?? 0);
    check($goodPay['status'] === 201 && $payId > 0, 'TC-09 Valid partial fee payment returns 201', $goodPay['body']);

    $pdfResp = http_call($baseUrl . "/student/receipt.php?id=$payId&format=pdf", 'GET', $cookieStudent);
    check($pdfResp['status'] === 200 && str_starts_with($pdfResp['body'], '%PDF-1.4'), 'TC-09b Fee PDF receipt returns %PDF-1.4');

    // 8. Leave Application + Overlap + Cancel + XSS Safety
    $sDate = date('Y-m-d', strtotime('+5 days'));
    $eBad  = date('Y-m-d', strtotime('+2 days'));
    $eGood = date('Y-m-d', strtotime('+7 days'));

    $badLeave = http_call($baseUrl . '/api/leave_submit.php', 'POST', $cookieStudent, http_build_query([
        'leave_type' => 'Medical', 'start_date' => $sDate, 'end_date' => $eBad, 'reason' => 'Testing bad date range validation.',
    ]), $stuHeaders);
    check($badLeave['status'] === 422, 'TC-13 Leave with end < start rejected (422)', "status={$badLeave['status']}");

    $goodLeave = http_call($baseUrl . '/api/leave_submit.php', 'POST', $cookieStudent, http_build_query([
        'leave_type' => 'Academic', 'start_date' => $sDate, 'end_date' => $eGood, 'reason' => 'Attending conference <script>alert(1)</script>',
    ]), $stuHeaders);
    $lvJson = json_decode($goodLeave['body'], true);
    $lvId = (int) ($lvJson['data']['leave']['id'] ?? 0);
    check($goodLeave['status'] === 201 && $lvId > 0, 'TC-12 Valid leave returns 201', $goodLeave['body']);

    $overlapLeave = http_call($baseUrl . '/api/leave_submit.php', 'POST', $cookieStudent, http_build_query([
        'leave_type' => 'Personal', 'start_date' => $sDate, 'end_date' => $eGood, 'reason' => 'Overlapping leave request validation test.',
    ]), $stuHeaders);
    check($overlapLeave['status'] === 409, 'TC-14 Overlapping leave returns 409', "status={$overlapLeave['status']}");

    $leavePage = http_call($baseUrl . '/student/leave.php', 'GET', $cookieStudent);
    check(!str_contains($leavePage['body'], '<script>alert(1)</script>') && str_contains($leavePage['body'], '&lt;script&gt;alert(1)&lt;/script&gt;'), 'TC-22 XSS payload escaped on render');

    $cancelLeave = http_call($baseUrl . '/api/leave_cancel.php', 'POST', $cookieStudent, http_build_query(['leave_id' => $lvId]), $stuHeaders);
    check($cancelLeave['status'] === 200, 'Leave cancellation returns 200');

    // 9. Profile Update + Tampering + Notifications + Password Change
    $badProf = http_call($baseUrl . '/api/profile_update.php', 'POST', $cookieStudent, http_build_query([
        'register_no' => 'HACK', 'mobile' => '9876543210', 'guardian_mobile' => '9876500001',
        'address_line' => '12 MG Road', 'city' => 'Bengaluru', 'state' => 'Karnataka', 'pin_code' => '560001',
    ]), $stuHeaders);
    check($badProf['status'] === 403, 'TC-16 Profile forbidden field tampering returns 403', "status={$badProf['status']}");

    $goodProf = http_call($baseUrl . '/api/profile_update.php', 'POST', $cookieStudent, http_build_query([
        'mobile' => '9876543219', 'guardian_mobile' => '9876500001',
        'address_line' => '14 MG Road', 'city' => 'Mysuru', 'state' => 'Karnataka', 'pin_code' => '570001',
    ]), $stuHeaders);
    check($goodProf['status'] === 200, 'TC-15 Valid profile update returns 200');

    $notifRead = http_call($baseUrl . '/api/notifications.php', 'POST', $cookieStudent, http_build_query(['action' => 'mark_all_read']), $stuHeaders);
    check($notifRead['status'] === 200, 'Notifications mark_all_read returns 200');

    $pwChange = http_call($baseUrl . '/api/password_update.php', 'POST', $cookieStudent, http_build_query([
        'current_password' => 'Password@123', 'new_password' => 'Password@456', 'confirm_password' => 'Password@456',
    ]), $stuHeaders);
    check($pwChange['status'] === 200, 'Student password update returns 200');

    // 9b. Student Helpdesk Ticket Submit
    $tktCreate = http_call($baseUrl . '/api/helpdesk_submit.php', 'POST', $cookieStudent, http_build_query([
        'category' => 'Bonafide Certificate', 'priority' => 'High',
        'subject' => 'Auto test bonafide request', 'description' => 'Testing automated helpdesk ticket creation flow.',
    ]), $stuHeaders);
    $tktJson = json_decode($tktCreate['body'], true);
    $tktId = (int) ($tktJson['data']['ticket']['id'] ?? 0);
    check($tktCreate['status'] === 201 && $tktId > 0, 'Student helpdesk ticket submit returns 201', $tktCreate['body']);

    // 10. Admin Workflows
    $admLoginGet = http_call($baseUrl . '/admin/login.php', 'GET', $cookieAdmin);
    $admDash = http_call($baseUrl . '/admin/login.php', 'POST', $cookieAdmin, http_build_query([
        'csrf_token' => extract_csrf($admLoginGet['body']),
        'email'      => 'admin@vanguardcollege.edu',
        'password'   => 'password',
    ]));
    check(str_contains($admDash['url'], 'admin/dashboard.php'), 'Admin login lands on admin/dashboard.php');
    $admCsrf = extract_csrf($admDash['body']);
    $admHeaders = ["X-CSRF-Token: $admCsrf", 'X-Requested-With: XMLHttpRequest'];

    foreach ([
        '/admin/dashboard.php', '/admin/admissions.php', '/admin/leaves.php',
        '/admin/payments.php', '/admin/courses.php', '/admin/students.php',
        '/admin/academics.php', '/admin/calendar.php', '/admin/results.php', '/admin/library.php',
        '/admin/staff.php',
        '/admin/notices.php', '/admin/helpdesk.php', '/admin/audit_logs.php',
        '/api/admin_export.php?type=admissions', '/api/admin_export.php?type=payments',
        '/api/admin_export.php?type=leaves', '/api/admin_export.php?type=audit_logs',
    ] as $route) {
        $resp = http_call($baseUrl . $route, 'GET', $cookieAdmin);
        check($resp['status'] === 200, "Admin route $route returns 200", "status={$resp['status']}");
    }

    $admDoc = http_call($baseUrl . "/api/document_download.php?id=$docId", 'GET', $cookieAdmin);
    check($admDoc['status'] === 200, 'Admin can view student uploaded marksheet');

    $admApprove = http_call($baseUrl . '/api/admin_admission_action.php', 'POST', $cookieAdmin, http_build_query([
        'admission_id' => $admId, 'status' => 'Approved', 'admin_remarks' => 'Auto-approved in test suite.',
    ]), $admHeaders);
    $admAppJson = json_decode($admApprove['body'], true);
    check($admApprove['status'] === 200 && str_starts_with((string) ($admAppJson['data']['register_no'] ?? ''), 'VIT'), 'TC-17 Admin approves admission & assigns Register No.');

    $testStudentId = (int) $pdo->query("SELECT s.id FROM students s INNER JOIN users u ON u.id = s.user_id WHERE u.email = " . $pdo->quote($testEmail))->fetchColumn();

    $toggleOff = http_call($baseUrl . '/api/admin_student_toggle.php', 'POST', $cookieAdmin, http_build_query([
        'student_id' => $testStudentId, 'is_active' => 0,
    ]), $admHeaders);
    check($toggleOff['status'] === 200, 'TC-24 Admin deactivates test student account');

    $attSave = http_call($baseUrl . '/api/admin_attendance_save.php', 'POST', $cookieAdmin, http_build_query([
        'mode' => 'session', 'student_id' => $testStudentId, 'semester' => 1, 'subject_code' => 'CS101',
        'subject_name' => 'Programming in C', 'class_date' => date('Y-m-d'), 'start_time' => '09:00',
        'end_time' => '10:00', 'status' => 'A', 'topic' => 'Automated session log test',
    ]), $admHeaders);
    check($attSave['status'] === 403, 'TC-25 Admin blocked (403) from marking attendance (Teacher-only)', "status={$attSave['status']}");

    // Calendar Event Add & Delete + Result Publish + Library Borrow & Return
    $calAdd = http_call($baseUrl . '/api/admin_calendar_save.php', 'POST', $cookieAdmin, http_build_query([
        'action' => 'create', 'title' => 'Automated Calendar Event', 'event_type' => 'Academic',
        'event_date' => date('Y-m-d', strtotime('+3 days')), 'venue' => 'Hall A', 'description' => 'Test event',
    ]), $admHeaders);
    $calJson = json_decode($calAdd['body'], true);
    $evId = (int) ($calJson['data']['event_id'] ?? 0);
    check($calAdd['status'] === 201 && $evId > 0, 'Admin calendar event add returns 201');

    $calDel = http_call($baseUrl . '/api/admin_calendar_save.php', 'POST', $cookieAdmin, http_build_query([
        'action' => 'delete', 'event_id' => $evId,
    ]), $admHeaders);
    check($calDel['status'] === 200, 'Admin calendar event delete returns 200');

    $resSave = http_call($baseUrl . '/api/admin_result_save.php', 'POST', $cookieAdmin, http_build_query([
        'student_id' => $testStudentId, 'semester' => 1, 'subject_code' => 'CS101',
        'subject_name' => 'Programming in C', 'credits' => 4, 'internal_marks' => 36, 'external_marks' => 52,
    ]), $admHeaders);
    check($resSave['status'] === 200, 'Admin exam result save returns 200');

    // Reactivate test student briefly to test Library borrow & return
    http_call($baseUrl . '/api/admin_student_toggle.php', 'POST', $cookieAdmin, http_build_query([
        'student_id' => $testStudentId, 'is_active' => 1,
    ]), $admHeaders);
    $reLogin = http_call($baseUrl . '/login.php', 'POST', $cookieStudent, http_build_query([
        'csrf_token' => extract_csrf(http_call($baseUrl . '/login.php', 'GET', $cookieStudent)['body']),
        'email' => $testEmail, 'password' => 'Password@456',
    ]));
    $reCsrf = extract_csrf($reLogin['body']);
    $reHdrs = ["X-CSRF-Token: $reCsrf", 'X-Requested-With: XMLHttpRequest'];

    $borrow = http_call($baseUrl . '/api/library_action.php', 'POST', $cookieStudent, http_build_query([
        'action' => 'borrow', 'book_id' => 2,
    ]), $reHdrs);
    $borJson = json_decode($borrow['body'], true);
    $issId = (int) ($borJson['data']['issue_id'] ?? 0);
    check($borrow['status'] === 201 && $issId > 0, 'Student library book borrow returns 201');

    $retBook = http_call($baseUrl . '/api/library_action.php', 'POST', $cookieStudent, http_build_query([
        'action' => 'return', 'issue_id' => $issId,
    ]), $reHdrs);
    check($retBook['status'] === 200, 'Student library book return returns 200');

    $ttAdd = http_call($baseUrl . '/api/admin_timetable_save.php', 'POST', $cookieAdmin, http_build_query([
        'action' => 'add', 'course_id' => 1, 'semester' => 1, 'day_of_week' => 'Saturday',
        'start_time' => '11:00', 'end_time' => '12:00', 'subject_code' => 'TEST101',
        'subject_name' => 'Automated Test Slot', 'faculty_name' => 'Prof. Test', 'room_no' => 'T-101',
    ]), $admHeaders);
    $ttJson = json_decode($ttAdd['body'], true);
    $slotId = (int) ($ttJson['data']['slot']['id'] ?? 0);
    check($ttAdd['status'] === 201 && $slotId > 0, 'TC-26a Admin timetable add returns 201');

    $ttDel = http_call($baseUrl . '/api/admin_timetable_save.php', 'POST', $cookieAdmin, http_build_query([
        'action' => 'delete', 'slot_id' => $slotId,
    ]), $admHeaders);
    check($ttDel['status'] === 200, 'TC-26b Admin timetable delete returns 200');

    // Admin resolves helpdesk ticket & publishes/deletes campus notice
    $tktResolve = http_call($baseUrl . '/api/admin_helpdesk_action.php', 'POST', $cookieAdmin, http_build_query([
        'ticket_id' => $tktId, 'status' => 'Resolved', 'admin_reply' => 'Resolved automatically in test suite.',
    ]), $admHeaders);
    check($tktResolve['status'] === 200, 'Admin resolves helpdesk ticket');

    $ntAdd = http_call($baseUrl . '/api/admin_notice_save.php', 'POST', $cookieAdmin, http_build_query([
        'action' => 'create', 'title' => 'Automated Test Circular', 'category' => 'Academic',
        'audience' => 'All Students', 'body' => 'Automated test circular verification body text.', 'is_pinned' => 0,
    ]), $admHeaders);
    $ntJson = json_decode($ntAdd['body'], true);
    $ntId = (int) ($ntJson['data']['notice_id'] ?? 0);
    check($ntAdd['status'] === 201 && $ntId > 0, 'Admin publishes campus notice (201)');

    $ntDel = http_call($baseUrl . '/api/admin_notice_save.php', 'POST', $cookieAdmin, http_build_query([
        'action' => 'delete', 'notice_id' => $ntId,
    ]), $admHeaders);
    check($ntDel['status'] === 200, 'Admin deletes test notice (200)');

    // 11. Teacher Portal Workflows & Role Isolation
    $stuTryTch = http_call($baseUrl . '/teacher/dashboard.php', 'GET', $cookieAarav, null, [], false);
    check($stuTryTch['status'] === 302, 'Role isolation: student blocked from teacher dashboard (302)', "status={$stuTryTch['status']}");

    $tchLoginGet = http_call($baseUrl . '/teacher/login.php', 'GET', $cookieTeacher);
    $tchDash = http_call($baseUrl . '/teacher/login.php', 'POST', $cookieTeacher, http_build_query([
        'csrf_token' => extract_csrf($tchLoginGet['body']),
        'email' => 'arvind.rao@vanguardcollege.edu', 'password' => 'password',
    ]));
    check(str_contains($tchDash['url'], 'teacher/dashboard.php'), 'Teacher login lands on teacher/dashboard.php');
    $tchCsrf = extract_csrf($tchDash['body']);
    $tchHeaders = ["X-CSRF-Token: $tchCsrf", 'X-Requested-With: XMLHttpRequest'];

    foreach (['/teacher/dashboard.php', '/teacher/attendance.php', '/teacher/assignments.php', '/teacher/results.php', '/teacher/timetable.php', '/teacher/students.php', '/teacher/leaves.php', '/teacher/payouts.php', '/teacher/notices.php', '/change_password.php'] as $tr) {
        $resp = http_call($baseUrl . $tr, 'GET', $cookieTeacher);
        check($resp['status'] === 200, "Teacher route $tr returns 200", "status={$resp['status']}");
    }

    $tchPayslipPdf = http_call($baseUrl . '/teacher/payslip_pdf.php?id=1', 'GET', $cookieTeacher);
    check($tchPayslipPdf['status'] === 200 && str_starts_with($tchPayslipPdf['body'], '%PDF-1.4'), 'Teacher payslip PDF streams valid %PDF-1.4');

    $tchAsg = http_call($baseUrl . '/api/teacher_assignment_save.php', 'POST', $cookieTeacher, http_build_query([
        'action' => 'create', 'subject_alloc_id' => 1, 'title' => 'Automated Teacher Assignment',
        'description' => 'Automated assignment verification instructions.', 'due_date' => date('Y-m-d', strtotime('+5 days')), 'max_marks' => 20,
    ]), $tchHeaders);
    $tchAsgJson = json_decode($tchAsg['body'], true);
    $newAsgId = (int) ($tchAsgJson['data']['assignment_id'] ?? 0);
    check($tchAsg['status'] === 201 && $newAsgId > 0, 'Teacher publishes assignment (201)');

    $stuSub = http_call($baseUrl . '/api/assignment_submit.php', 'POST', $cookieStudent, http_build_query([
        'assignment_id' => $newAsgId, 'submission_text' => 'Automated student submission solution link.',
    ]), $reHdrs);
    check($stuSub['status'] === 201, 'Student submits assignment (201)');

    $tchRes = http_call($baseUrl . '/api/teacher_result_save.php', 'POST', $cookieTeacher, http_build_query([
        'subject_alloc_id' => 1, 'student_id' => $testStudentId, 'credits' => 4, 'internal_marks' => 35, 'external_marks' => 50,
    ]), $tchHeaders);
    check($tchRes['status'] === 200, 'Teacher enters subject marks (200)');

    $tchAtt = http_call($baseUrl . '/api/teacher_attendance_save.php', 'POST', $cookieTeacher, http_build_query([
        'subject_alloc_id' => 1, 'class_date' => date('Y-m-d', strtotime('-1 day')), 'start_time' => '09:00', 'end_time' => '10:00',
        'topic' => 'Teacher class test', "status[$testStudentId]" => 'P',
    ]), $tchHeaders);
    check($tchAtt['status'] === 200, 'Teacher marks class P/A attendance (200)');

    $tchAttSum = http_call($baseUrl . '/api/teacher_attendance_save.php', 'POST', $cookieTeacher, http_build_query([
        'mode' => 'summary', 'subject_alloc_id' => 1, 'student_id' => $testStudentId,
        'classes_attended' => 9, 'classes_conducted' => 10,
    ]), $tchHeaders);
    check($tchAttSum['status'] === 200, 'Teacher updates subject attendance summary totals (200)');

    $testLeaveAdd = http_call($baseUrl . '/api/leave_submit.php', 'POST', $cookieStudent, http_build_query([
        'leave_type' => 'Academic', 'start_date' => date('Y-m-d', strtotime('+20 days')),
        'end_date' => date('Y-m-d', strtotime('+20 days')), 'reason' => 'Automated teacher leave test',
    ]), $reHdrs);
    $testLeaveJson = json_decode($testLeaveAdd['body'], true);
    $testLeaveId = (int) ($testLeaveJson['data']['leave']['id'] ?? 0);
    $tchLeaveAct = http_call($baseUrl . '/api/teacher_leave_action.php', 'POST', $cookieTeacher, http_build_query([
        'leave_id' => $testLeaveId, 'decision' => 'Approved', 'remarks' => 'Auto endorsed',
    ]), $tchHeaders);
    check($testLeaveId > 0 && $tchLeaveAct['status'] === 200, 'Teacher approves student leave in assigned course (200)');

    // 12. Management Portal Workflows & Role Isolation
    $tchTryMgmt = http_call($baseUrl . '/management/dashboard.php', 'GET', $cookieTeacher, null, [], false);
    check($tchTryMgmt['status'] === 302, 'Role isolation: teacher blocked from management dashboard (302)', "status={$tchTryMgmt['status']}");

    $mgLoginGet = http_call($baseUrl . '/management/login.php', 'GET', $cookieMgmt);
    $mgDash = http_call($baseUrl . '/management/login.php', 'POST', $cookieMgmt, http_build_query([
        'csrf_token' => extract_csrf($mgLoginGet['body']),
        'email' => 'management@vanguardcollege.edu', 'password' => 'password',
    ]));
    check(str_contains($mgDash['url'], 'management/dashboard.php'), 'Management login lands on management/dashboard.php');

    foreach (['/management/dashboard.php', '/management/finance.php', '/management/payroll.php', '/management/scholarships.php', '/management/expenses.php', '/management/attendance.php', '/management/courses.php', '/management/admissions.php', '/management/notices.php', '/management/audit.php', '/change_password.php', '/api/management_export.php?type=finance', '/api/management_export.php?type=intake', '/api/management_export.php?type=payroll', '/api/management_export.php?type=expenses'] as $mr) {
        $resp = http_call($baseUrl . $mr, 'GET', $cookieMgmt);
        check($resp['status'] === 200, "Management route $mr returns 200", "status={$resp['status']}");
    }

    $mgAttLog = http_call($baseUrl . '/api/attendance_logs.php?student_id=1&subject_code=CS101&semester=1', 'GET', $cookieMgmt, null, ['X-Requested-With: XMLHttpRequest']);
    check($mgAttLog['status'] === 200, 'Management read-only attendance log inspection returns 200');

    $mgCsrf = extract_csrf($mgDash['body']);
    $mgHdrs = ["X-CSRF-Token: $mgCsrf", 'X-Requested-With: XMLHttpRequest'];

    $mgFee = http_call($baseUrl . '/api/management_fee_save.php', 'POST', $cookieMgmt, http_build_query([
        'course_id' => 1, 'intake_capacity' => 120, 'tuition_fee' => 105000, 'exam_fee' => 6500, 'library_fee' => 4500, 'lab_fee' => 9000, 'is_active' => 1,
    ]), $mgHdrs);
    check($mgFee['status'] === 200, 'Management updates course fee & intake policy (200)');

    $mgNtAdd = http_call($baseUrl . '/api/management_notice_save.php', 'POST', $cookieMgmt, http_build_query([
        'action' => 'create', 'title' => 'Automated Management Circular', 'category' => 'Academic', 'audience' => 'All Students', 'body' => 'Management circular test body text.', 'is_pinned' => 0,
    ]), $mgHdrs);
    $mgNtJson = json_decode($mgNtAdd['body'], true);
    $mgNtId = (int) ($mgNtJson['data']['notice_id'] ?? 0);
    check($mgNtAdd['status'] === 201 && $mgNtId > 0, 'Management publishes executive circular (201)');

    $mgNtDel = http_call($baseUrl . '/api/management_notice_save.php', 'POST', $cookieMgmt, http_build_query([
        'action' => 'delete', 'notice_id' => $mgNtId,
    ]), $mgHdrs);
    check($mgNtDel['status'] === 200, 'Management deletes test circular (200)');

    // Management Payroll, Scholarship Waiver, & Expense Workflows
    $arvindUid = (int) $pdo->query("SELECT id FROM users WHERE email = 'arvind.rao@vanguardcollege.edu' LIMIT 1")->fetchColumn();
    $mgPayAdd = http_call($baseUrl . '/api/management_payroll_save.php', 'POST', $cookieMgmt, http_build_query([
        'action' => 'create', 'staff_user_id' => $arvindUid, 'pay_month' => '2028-12',
        'base_salary' => 70000, 'allowances' => 10000, 'deductions' => 5000,
        'payment_method' => 'NEFT', 'status' => 'Pending', 'remarks' => 'Auto test payroll',
    ]), $mgHdrs);
    $mgPayJson = json_decode($mgPayAdd['body'], true);
    $newPayId = (int) ($mgPayJson['data']['id'] ?? 0);
    check($mgPayAdd['status'] === 200 && $newPayId > 0, 'Management creates teacher payroll entry (200)');

    $mgPayPaid = http_call($baseUrl . '/api/management_payroll_save.php', 'POST', $cookieMgmt, http_build_query([
        'action' => 'mark_paid', 'payroll_id' => $newPayId,
    ]), $mgHdrs);
    check($mgPayPaid['status'] === 200, 'Management marks teacher payroll Paid (200)');

    $mgSchAdd = http_call($baseUrl . '/api/management_scholarship_save.php', 'POST', $cookieMgmt, http_build_query([
        'action' => 'grant', 'student_id' => $testStudentId, 'scheme_name' => 'Auto Merit Waiver',
        'waiver_amount' => 10000, 'academic_year' => '2026-27', 'remarks' => 'Auto test grant',
    ]), $mgHdrs);
    $mgSchJson = json_decode($mgSchAdd['body'], true);
    $newSchId = (int) ($mgSchJson['data']['id'] ?? 0);
    check($mgSchAdd['status'] === 200 && $newSchId > 0, 'Management grants student scholarship waiver (200)');

    $mgSchToggle = http_call($baseUrl . '/api/management_scholarship_save.php', 'POST', $cookieMgmt, http_build_query([
        'action' => 'toggle', 'scholarship_id' => $newSchId,
    ]), $mgHdrs);
    check($mgSchToggle['status'] === 200, 'Management toggles scholarship waiver status (200)');

    $mgExpAdd = http_call($baseUrl . '/api/management_expense_save.php', 'POST', $cookieMgmt, http_build_query([
        'action' => 'create', 'department_id' => 1, 'category' => 'Lab Equipment',
        'title' => 'Auto Test Lab Gear', 'vendor_name' => 'Auto Vendors', 'amount' => 12500,
        'expense_date' => date('Y-m-d'), 'approval_status' => 'Pending', 'remarks' => 'Auto test expense',
    ]), $mgHdrs);
    $mgExpJson = json_decode($mgExpAdd['body'], true);
    $newExpId = (int) ($mgExpJson['data']['id'] ?? 0);
    check($mgExpAdd['status'] === 200 && $newExpId > 0, 'Management records campus expense (200)');

    $mgExpAppr = http_call($baseUrl . '/api/management_expense_save.php', 'POST', $cookieMgmt, http_build_query([
        'action' => 'approve', 'expense_id' => $newExpId,
    ]), $mgHdrs);
    check($mgExpAppr['status'] === 200, 'Management approves campus expense (200)');

    $mgExpDel = http_call($baseUrl . '/api/management_expense_save.php', 'POST', $cookieMgmt, http_build_query([
        'action' => 'delete', 'expense_id' => $newExpId,
    ]), $mgHdrs);
    check($mgExpDel['status'] === 200, 'Management deletes test campus expense (200)');

    $mgFeeRem = http_call($baseUrl . '/api/management_fee_reminder.php', 'POST', $cookieMgmt, http_build_query([
        'student_id' => $testStudentId,
    ]), $mgHdrs);
    check($mgFeeRem['status'] === 200, 'Management sends pending fee reminder (200)');

    if ($newPayId > 0) {
        $pdo->prepare('DELETE FROM staff_payroll WHERE id = ?')->execute([$newPayId]);
    }
    if ($newSchId > 0) {
        $pdo->prepare('DELETE FROM student_scholarships WHERE id = ?')->execute([$newSchId]);
    }

    // 13. Admin Head Staff Creation & Cleanup
    $staffEmail = 'auto_staff_' . bin2hex(random_bytes(3)) . '@vanguardcollege.edu';
    $stAdd = http_call($baseUrl . '/api/admin_staff_save.php', 'POST', $cookieAdmin, http_build_query([
        'action' => 'create_staff', 'role' => 'teacher', 'department_id' => 1,
        'full_name' => 'Dr. Auto Faculty', 'email' => $staffEmail, 'designation' => 'Lecturer', 'password' => 'Staff@1234',
    ]), $admHeaders);
    $stAddJson = json_decode($stAdd['body'], true);
    $newStaffUid = (int) ($stAddJson['data']['user_id'] ?? 0);
    check($stAdd['status'] === 201 && $newStaffUid > 0, 'Admin Head creates new faculty account (201)');
    if ($newStaffUid > 0) {
        $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$newStaffUid]);
    }
    if ($newAsgId > 0) {
        $pdo->prepare('DELETE FROM assignments WHERE id = ?')->execute([$newAsgId]);
    }
} finally {
    // Cleanup temporary test user + records so DB remains in clean seeded state
    $uStmt = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
    $uStmt->execute([$testEmail]);
    $testUserId = (int) $uStmt->fetchColumn();
    if ($testUserId > 0) {
        $sStmt = $pdo->prepare('SELECT id FROM students WHERE user_id = ? LIMIT 1');
        $sStmt->execute([$testUserId]);
        $testSid = (int) $sStmt->fetchColumn();
        if ($testSid > 0) {
            $pdo->prepare('DELETE FROM fee_payments WHERE student_id = ?')->execute([$testSid]);
            $pdo->prepare('DELETE FROM leave_applications WHERE student_id = ?')->execute([$testSid]);
            $pdo->prepare('DELETE FROM admissions WHERE student_id = ?')->execute([$testSid]);
        }
        $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$testUserId]);
    }
    $pdo->prepare("DELETE FROM notifications WHERE title LIKE 'Salary Disbursed (2028-12)'")->execute();
    $pdo->prepare("DELETE FROM admin_audit_logs WHERE summary LIKE '%Auto%' OR summary LIKE '%TEST101%' OR summary LIKE '%Automated%' OR summary LIKE '%Dr. Auto%' OR summary LIKE '%2028-12%' OR action_type IN ('NOTICE_PUBLISHED','NOTICE_DELETED','HELPDESK_UPDATE','CALENDAR_EVENT_ADDED','CALENDAR_EVENT_DELETED','RESULT_PUBLISHED','STAFF_CREATED','MGMT_NOTICE_PUBLISHED','MGMT_NOTICE_DELETED','MGMT_FEE_POLICY_UPDATED','PAYROLL_CREATE','PAYROLL_MARK_PAID','SCHOLARSHIP_GRANT','SCHOLARSHIP_STATUS','EXPENSE_CREATE','EXPENSE_APPROVE','EXPENSE_DELETE','TEACHER_LEAVE_APPROVED','TEACHER_LEAVE_REJECTED','MGMT_FEE_REMINDER')")->execute();
    foreach ($createdFiles as $f) {
        if (is_file($f)) {
            @unlink($f);
        }
    }
    @unlink($cookieStudent);
    @unlink($cookieAarav);
    @unlink($cookieTeacher);
    @unlink($cookieMgmt);
    @unlink($cookieAdmin);
    @unlink($tmpPdf);
}

$logFile = __DIR__ . '/../logs/app.log';
$logSize = is_file($logFile) ? (int) filesize($logFile) : 0;
check($logSize === 0, 'Server logs/app.log has zero PHP errors', "size=$logSize bytes");

echo "\n=== RESULT: Passed=$passed Failed=$failed ===\n";
exit($failed > 0 ? 1 : 0);
