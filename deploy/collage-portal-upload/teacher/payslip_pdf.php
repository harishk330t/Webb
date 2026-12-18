<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../vendor-lib/fpdf/fpdf.php';

start_secure_session();
if (!is_logged_in() || !in_array(current_user_role(), ['teacher', 'management'], true)) {
    http_response_code(401);
    exit('Authentication required.');
}

$pdo = get_db();
$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0) {
    http_response_code(400);
    exit('Invalid payslip ID.');
}

$sql = 'SELECT * FROM staff_payroll WHERE id = ?';
$params = [$id];
if (current_user_role() === 'teacher') {
    $sql .= ' AND staff_user_id = ?';
    $params[] = (int) current_user_id();
}

$stmt = $pdo->prepare($sql . ' LIMIT 1');
$stmt->execute($params);
$pay = $stmt->fetch();

if (!$pay) {
    http_response_code(404);
    exit('Payslip not found or access denied.');
}

$pdf = new SimplePdfWriter();

$pdf->setFillColor(11, 31, 58);
$pdf->rect(14, 14, 182, 28, 'F');
$pdf->setTextColor(255, 255, 255);
$pdf->setFont(true, 15);
$pdf->text(20, 25, COLLEGE_NAME);
$pdf->setFont(false, 9.5);
$pdf->text(20, 32, COLLEGE_ADDRESS);
$pdf->text(20, 37, 'FACULTY & STAFF SALARY PAYSLIP');

$pdf->setDrawColor(203, 213, 225);
$pdf->setFillColor(248, 250, 252);
$pdf->rect(14, 48, 182, 24, 'DF');
$pdf->setTextColor(30, 41, 59);
$pdf->setFont(true, 10);
$pdf->text(20, 56, 'Payslip Ref: ' . $pay['payout_ref']);
$pdf->text(120, 56, 'Pay Month: ' . $pay['pay_month']);
$pdf->setFont(false, 9.5);
$pdf->text(20, 64, 'Employee: ' . $pay['staff_name'] . ' (' . $pay['employee_code'] . ')');
$pdf->text(120, 64, 'Status: ' . $pay['status']);

$pdf->setFont(true, 11);
$pdf->text(14, 84, 'Earnings & Deductions Summary');
$pdf->line(14, 86, 196, 86);

$pdf->setFont(false, 10);
$pdf->text(18, 96, 'Department:');
$pdf->text(90, 96, $pay['department_name']);
$pdf->text(18, 105, 'Payment Mode:');
$pdf->text(90, 105, $pay['payment_method']);
$pdf->text(18, 118, 'Base Monthly Salary:');
$pdf->text(140, 118, format_inr($pay['base_salary']));
$pdf->text(18, 127, 'Allowances & Grants:');
$pdf->text(140, 127, '+ ' . format_inr($pay['allowances']));
$pdf->text(18, 136, 'Tax & PF Deductions:');
$pdf->text(140, 136, '- ' . format_inr($pay['deductions']));

$pdf->line(14, 144, 196, 144);
$pdf->setFont(true, 12);
$pdf->setTextColor(11, 31, 58);
$pdf->text(18, 154, 'Net Payable Amount:');
$pdf->text(140, 154, format_inr($pay['net_payout']));

$pdf->setFont(false, 9.5);
$pdf->setTextColor(71, 85, 105);
$pdf->text(18, 172, 'Net Amount in Words: ' . amount_to_words((float) $pay['net_payout']));
if (!empty($pay['remarks'])) {
    $pdf->text(18, 182, 'Remarks: ' . $pay['remarks']);
}
$pdf->text(18, 200, 'Issued electronically by Management Finance Office, ' . COLLEGE_NAME . '.');

while (ob_get_level() > 0) {
    ob_end_clean();
}
$pdf->outputDownload('Payslip_' . $pay['payout_ref'] . '.pdf');
exit;
