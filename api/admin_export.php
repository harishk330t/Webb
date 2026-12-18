<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/validators.php';

require_admin();

$type = clean_input($_GET['type'] ?? 'payments');
if (!in_array($type, ['admissions', 'payments', 'leaves', 'audit_logs'], true)) {
    http_response_code(400);
    exit('Invalid export type.');
}

$pdo = get_db();

$safeCsvCell = static function (mixed $val): string {
    $str = (string) ($val ?? '');
    if ($str !== '' && preg_match('/^[=+\-@\t\r]/', $str)) {
        return "'" . $str;
    }
    return $str;
};

while (ob_get_level() > 0) {
    ob_end_clean();
}

$filename = sprintf('portal_%s_%s.csv', $type, date('Ymd_His'));
header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Cache-Control: no-store, no-cache, must-revalidate');

$out = fopen('php://output', 'wb');
fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM for Excel

if ($type === 'admissions') {
    fputcsv($out, ['Application No', 'Full Name', 'Email', 'Mobile', 'Course', 'Percentage', 'Register No', 'Status', 'Submitted On']);
    $rows = $pdo->query(
        'SELECT a.application_no, a.full_name, a.email, a.mobile, c.code AS course_code, a.percentage, s.register_no, a.status, a.created_at
         FROM admissions a
         INNER JOIN courses c ON c.id = a.course_id
         INNER JOIN students s ON s.id = a.student_id
         ORDER BY a.created_at DESC'
    )->fetchAll();
    foreach ($rows as $r) {
        fputcsv($out, array_map($safeCsvCell, [
            $r['application_no'], $r['full_name'], $r['email'], $r['mobile'],
            $r['course_code'], $r['percentage'], $r['register_no'] ?: 'Pending', $r['status'], $r['created_at'],
        ]));
    }
} elseif ($type === 'payments') {
    fputcsv($out, ['Receipt No', 'Transaction ID', 'Student Name', 'Register No', 'Course', 'Method', 'Amount (INR)', 'Status', 'Paid At']);
    $rows = $pdo->query(
        'SELECT fp.receipt_no, fp.transaction_id, CONCAT(s.first_name, " ", s.last_name) AS student_name,
                s.register_no, c.code AS course_code, fp.payment_method, fp.amount, fp.payment_status, fp.paid_at
         FROM fee_payments fp
         INNER JOIN students s ON s.id = fp.student_id
         INNER JOIN courses c ON c.id = fp.course_id
         ORDER BY fp.paid_at DESC'
    )->fetchAll();
    foreach ($rows as $r) {
        fputcsv($out, array_map($safeCsvCell, [
            $r['receipt_no'], $r['transaction_id'], $r['student_name'],
            $r['register_no'] ?: 'Pending', $r['course_code'], $r['payment_method'],
            $r['amount'], $r['payment_status'], $r['paid_at'],
        ]));
    }
} elseif ($type === 'leaves') {
    fputcsv($out, ['Leave Ref No', 'Student Name', 'Register No', 'Type', 'Start Date', 'End Date', 'Days', 'Status', 'Reason']);
    $rows = $pdo->query(
        'SELECT la.leave_ref_no, CONCAT(s.first_name, " ", s.last_name) AS student_name, s.register_no,
                la.leave_type, la.start_date, la.end_date, la.total_days, la.status, la.reason
         FROM leave_applications la
         INNER JOIN students s ON s.id = la.student_id
         ORDER BY la.created_at DESC'
    )->fetchAll();
    foreach ($rows as $r) {
        fputcsv($out, array_map($safeCsvCell, [
            $r['leave_ref_no'], $r['student_name'], $r['register_no'] ?: 'Pending',
            $r['leave_type'], $r['start_date'], $r['end_date'], $r['total_days'], $r['status'], $r['reason'],
        ]));
    }
} else {
    fputcsv($out, ['Log ID', 'Timestamp', 'Admin', 'Action', 'Target Type', 'Target ID', 'Summary', 'IP Address']);
    $rows = $pdo->query(
        'SELECT al.id, al.created_at, COALESCE(NULLIF(al.actor_name, ""), au.full_name, "System") AS admin_name, al.action_type,
                al.target_type, al.target_id, al.summary, al.ip_address
         FROM admin_audit_logs al
         LEFT JOIN admin_users au ON au.id = al.admin_id
         ORDER BY al.created_at DESC'
    )->fetchAll();
    foreach ($rows as $r) {
        fputcsv($out, array_map($safeCsvCell, [
            $r['id'], $r['created_at'], $r['admin_name'], $r['action_type'],
            $r['target_type'], $r['target_id'], $r['summary'], $r['ip_address'],
        ]));
    }
}

fclose($out);
exit;
