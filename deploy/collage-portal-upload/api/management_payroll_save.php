<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/validators.php';

require_management();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(false, 'Method not allowed.', [], 405);
}
verify_csrf_or_fail();

$pdo    = get_db();
$mgmtId = (int) current_management_id();
$action = clean_input($_POST['action'] ?? 'create');

if ($action === 'mark_paid') {
    $payrollId = (int) ($_POST['payroll_id'] ?? 0);
    if ($payrollId <= 0) {
        json_response(false, 'Invalid payroll record.', [], 422);
    }

    $stmt = $pdo->prepare('SELECT * FROM staff_payroll WHERE id = ? LIMIT 1');
    $stmt->execute([$payrollId]);
    $row = $stmt->fetch();
    if (!$row) {
        json_response(false, 'Payroll record not found.', [], 404);
    }
    if ($row['status'] === 'Paid') {
        json_response(true, 'Payout is already marked Paid.', ['id' => $payrollId]);
    }

    $pdo->prepare("UPDATE staff_payroll SET status = 'Paid', paid_at = NOW(), processed_by = ? WHERE id = ?")
        ->execute([$mgmtId, $payrollId]);

    $link = $row['staff_role'] === 'teacher' ? 'teacher/payouts.php' : null;
    add_notification(
        $pdo,
        (int) $row['staff_user_id'],
        'Salary Disbursed (' . $row['pay_month'] . ')',
        'Your salary payout of ' . format_inr((float) $row['net_payout']) . ' (Ref: ' . $row['payout_ref'] . ') has been credited.',
        'success',
        $link
    );

    record_admin_audit(
        $pdo,
        null,
        'PAYROLL_MARK_PAID',
        'staff_payroll',
        $payrollId,
        "Marked payroll {$row['payout_ref']} ({$row['pay_month']}) Paid for {$row['staff_name']}: " . format_inr((float) $row['net_payout'])
    );

    json_response(true, "Marked {$row['payout_ref']} as Paid.", ['id' => $payrollId]);
}

if ($action === 'create') {
    $staffUserId   = (int) ($_POST['staff_user_id'] ?? 0);
    $payMonth      = clean_input($_POST['pay_month'] ?? '');
    $baseSalary    = (float) ($_POST['base_salary'] ?? 0);
    $allowances    = (float) ($_POST['allowances'] ?? 0);
    $deductions    = (float) ($_POST['deductions'] ?? 0);
    $paymentMethod = clean_input($_POST['payment_method'] ?? 'Bank Transfer');
    $status        = clean_input($_POST['status'] ?? 'Pending');
    $remarks       = clean_input($_POST['remarks'] ?? '');

    $errors = [];
    if ($staffUserId <= 0) {
        $errors['staff_user_id'] = 'Select a faculty or staff member.';
    }
    if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $payMonth)) {
        $errors['pay_month'] = 'Provide pay month in YYYY-MM format.';
    }
    if ($baseSalary <= 0 || $baseSalary > 2000000) {
        $errors['base_salary'] = 'Base salary must be greater than zero.';
    }
    if ($allowances < 0 || $allowances > 500000) {
        $errors['allowances'] = 'Allowances cannot be negative.';
    }
    if ($deductions < 0 || $deductions > 500000) {
        $errors['deductions'] = 'Deductions cannot be negative.';
    }
    if (!in_array($paymentMethod, ['Bank Transfer', 'NEFT', 'Cheque'], true)) {
        $errors['payment_method'] = 'Invalid payment method.';
    }
    if (!in_array($status, ['Pending', 'Paid'], true)) {
        $errors['status'] = 'Invalid payout status.';
    }

    $netPayout = round($baseSalary + $allowances - $deductions, 2);
    if ($netPayout <= 0) {
        $errors['deductions'] = 'Net payout after deductions must exceed zero.';
    }

    if ($errors) {
        json_response(false, 'Please correct the highlighted payroll fields.', ['errors' => $errors], 422);
    }

    $staffStmt = $pdo->prepare(
        "SELECT u.id AS user_id, u.role,
                COALESCE(t.employee_code, m.employee_code, CONCAT('ADM-', LPAD(au.id, 3, '0'))) AS employee_code,
                COALESCE(t.full_name, m.full_name, au.full_name) AS full_name,
                COALESCE(d.name, IF(u.role = 'management', 'Executive Management', 'Portal Administration')) AS dept_name
         FROM users u
         LEFT JOIN teachers t ON t.user_id = u.id
         LEFT JOIN departments d ON d.id = t.department_id
         LEFT JOIN management_users m ON m.user_id = u.id
         LEFT JOIN admin_users au ON au.user_id = u.id
         WHERE u.id = ? AND u.role IN ('teacher', 'admin', 'management') AND u.is_active = 1
         LIMIT 1"
    );
    $staffStmt->execute([$staffUserId]);
    $staff = $staffStmt->fetch();
    if (!$staff) {
        json_response(false, 'Active staff member not found.', [], 404);
    }

    $dupStmt = $pdo->prepare('SELECT id FROM staff_payroll WHERE staff_user_id = ? AND pay_month = ? LIMIT 1');
    $dupStmt->execute([$staffUserId, $payMonth]);
    if ($dupStmt->fetch()) {
        json_response(false, "Payroll for {$staff['full_name']} in {$payMonth} already exists.", [], 409);
    }

    $payoutRef = 'PAY-' . str_replace('-', '', $payMonth) . '-' . strtoupper(bin2hex(random_bytes(3)));
    $paidAt    = $status === 'Paid' ? date('Y-m-d H:i:s') : null;

    $pdo->prepare(
        'INSERT INTO staff_payroll
         (staff_user_id, staff_role, employee_code, staff_name, department_name, pay_month, base_salary, allowances, deductions, net_payout, payment_method, payout_ref, status, paid_at, remarks, processed_by)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    )->execute([
        $staffUserId,
        $staff['role'],
        $staff['employee_code'],
        $staff['full_name'],
        $staff['dept_name'],
        $payMonth,
        round($baseSalary, 2),
        round($allowances, 2),
        round($deductions, 2),
        $netPayout,
        $paymentMethod,
        $payoutRef,
        $status,
        $paidAt,
        $remarks !== '' ? substr($remarks, 0, 255) : null,
        $mgmtId,
    ]);
    $newId = (int) $pdo->lastInsertId();

    if ($status === 'Paid') {
        $link = $staff['role'] === 'teacher' ? 'teacher/payouts.php' : null;
        add_notification(
            $pdo,
            $staffUserId,
            'Salary Disbursed (' . $payMonth . ')',
            'Your salary payout of ' . format_inr($netPayout) . ' (Ref: ' . $payoutRef . ') has been credited.',
            'success',
            $link
        );
    }

    record_admin_audit(
        $pdo,
        null,
        'PAYROLL_CREATE',
        'staff_payroll',
        $newId,
        "Created {$payMonth} payroll ({$status}) for {$staff['full_name']}: " . format_inr($netPayout),
        ['ref' => $payoutRef, 'net_payout' => $netPayout]
    );

    json_response(true, "Payroll entry {$payoutRef} recorded for {$staff['full_name']}.", [
        'id'         => $newId,
        'payout_ref' => $payoutRef,
        'net_payout' => $netPayout,
    ]);
}

json_response(false, 'Unsupported payroll action.', [], 400);
