<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/validators.php';

require_management();

$type = clean_input($_GET['type'] ?? 'finance');
if (!in_array($type, ['finance', 'intake', 'payroll', 'expenses'], true)) {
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

$filename = sprintf('management_%s_%s.csv', $type, date('Ymd_His'));
header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Cache-Control: no-store, no-cache, must-revalidate');

$out = fopen('php://output', 'wb');
fwrite($out, "\xEF\xBB\xBF");

if ($type === 'finance') {
    fputcsv($out, ['Course Code', 'Course Name', 'Department', 'Annual Fee (INR)', 'Assigned Students', 'Approved Students', 'Collected (INR)']);
    $rows = $pdo->query(
        "SELECT c.code, c.name, d.name AS dept_name, COALESCE(fs.total_fee, 0) AS annual_fee,
                COUNT(DISTINCT s.id) AS assigned_students,
                SUM(CASE WHEN s.admission_status = 'Approved' THEN 1 ELSE 0 END) AS approved_count,
                COALESCE((SELECT SUM(fp.amount) FROM fee_payments fp WHERE fp.course_id = c.id AND fp.payment_status = 'Successful'), 0) AS collected
         FROM courses c
         INNER JOIN departments d ON d.id = c.department_id
         LEFT JOIN fee_structures fs ON fs.course_id = c.id
         LEFT JOIN students s ON s.course_id = c.id
         GROUP BY c.id ORDER BY c.name ASC"
    )->fetchAll();
    foreach ($rows as $r) {
        fputcsv($out, array_map($safeCsvCell, [
            $r['code'], $r['name'], $r['dept_name'], $r['annual_fee'], $r['assigned_students'], $r['approved_count'], $r['collected'],
        ]));
    }
} elseif ($type === 'payroll') {
    fputcsv($out, ['Payout Ref', 'Month', 'Employee Code', 'Staff Name', 'Role', 'Department', 'Base Salary', 'Allowances', 'Deductions', 'Net Payout', 'Method', 'Status', 'Paid At']);
    $rows = $pdo->query('SELECT * FROM staff_payroll ORDER BY pay_month DESC, created_at DESC')->fetchAll();
    foreach ($rows as $r) {
        fputcsv($out, array_map($safeCsvCell, [
            $r['payout_ref'], $r['pay_month'], $r['employee_code'], $r['staff_name'], $r['staff_role'], $r['department_name'],
            $r['base_salary'], $r['allowances'], $r['deductions'], $r['net_payout'], $r['payment_method'], $r['status'], $r['paid_at'] ?? '',
        ]));
    }
} elseif ($type === 'expenses') {
    fputcsv($out, ['Date', 'Title', 'Category', 'Department', 'Vendor', 'Amount (INR)', 'Approval Status', 'Remarks']);
    $rows = $pdo->query(
        'SELECT ce.*, COALESCE(d.name, "Central Campus") AS dept_name
         FROM campus_expenses ce
         LEFT JOIN departments d ON d.id = ce.department_id
         ORDER BY ce.expense_date DESC, ce.created_at DESC'
    )->fetchAll();
    foreach ($rows as $r) {
        fputcsv($out, array_map($safeCsvCell, [
            $r['expense_date'], $r['title'], $r['category'], $r['dept_name'], $r['vendor_name'], $r['amount'], $r['approval_status'], $r['remarks'] ?? '',
        ]));
    }
} else {
    fputcsv($out, ['Department', 'Intake Capacity', 'Applications', 'Approved']);
    $rows = $pdo->query(
        'SELECT d.name, SUM(c.intake_capacity) AS total_seats, COUNT(a.id) AS total_apps,
                SUM(CASE WHEN a.status = "Approved" THEN 1 ELSE 0 END) AS approved_apps
         FROM departments d
         LEFT JOIN courses c ON c.department_id = d.id
         LEFT JOIN admissions a ON a.course_id = c.id
         GROUP BY d.id ORDER BY d.name ASC'
    )->fetchAll();
    foreach ($rows as $r) {
        fputcsv($out, array_map($safeCsvCell, [$r['name'], $r['total_seats'], $r['total_apps'], $r['approved_apps']]));
    }
}

fclose($out);
exit;
