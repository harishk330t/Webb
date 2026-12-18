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

if ($action === 'approve') {
    $expenseId = (int) ($_POST['expense_id'] ?? 0);
    if ($expenseId <= 0) {
        json_response(false, 'Invalid expense ID.', [], 422);
    }

    $stmt = $pdo->prepare('SELECT id, title, amount, approval_status FROM campus_expenses WHERE id = ? LIMIT 1');
    $stmt->execute([$expenseId]);
    $exp = $stmt->fetch();
    if (!$exp) {
        json_response(false, 'Expense record not found.', [], 404);
    }

    $pdo->prepare("UPDATE campus_expenses SET approval_status = 'Approved', recorded_by = ? WHERE id = ?")
        ->execute([$mgmtId, $expenseId]);

    record_admin_audit(
        $pdo,
        null,
        'EXPENSE_APPROVE',
        'campus_expenses',
        $expenseId,
        "Approved expense '{$exp['title']}': " . format_inr((float) $exp['amount'])
    );

    json_response(true, 'Expense approved.', ['id' => $expenseId]);
}

if ($action === 'delete') {
    $expenseId = (int) ($_POST['expense_id'] ?? 0);
    if ($expenseId <= 0) {
        json_response(false, 'Invalid expense ID.', [], 422);
    }

    $stmt = $pdo->prepare('SELECT id, title, amount FROM campus_expenses WHERE id = ? LIMIT 1');
    $stmt->execute([$expenseId]);
    $exp = $stmt->fetch();
    if (!$exp) {
        json_response(false, 'Expense record not found.', [], 404);
    }

    $pdo->prepare('DELETE FROM campus_expenses WHERE id = ?')->execute([$expenseId]);

    record_admin_audit(
        $pdo,
        null,
        'EXPENSE_DELETE',
        'campus_expenses',
        $expenseId,
        "Deleted expense '{$exp['title']}': " . format_inr((float) $exp['amount'])
    );

    json_response(true, 'Expense deleted.', ['id' => $expenseId]);
}

if ($action === 'create') {
    $deptRaw    = (int) ($_POST['department_id'] ?? 0);
    $deptId     = $deptRaw > 0 ? $deptRaw : null;
    $category   = clean_input($_POST['category'] ?? 'Other');
    $title      = clean_input($_POST['title'] ?? '');
    $vendor     = clean_input($_POST['vendor_name'] ?? '');
    $amount     = (float) ($_POST['amount'] ?? 0);
    $expDate    = clean_input($_POST['expense_date'] ?? '');
    $status     = clean_input($_POST['approval_status'] ?? 'Approved');
    $remarks    = clean_input($_POST['remarks'] ?? '');

    $allowedCats = ['Lab Equipment', 'Infrastructure', 'Events & Tech Fest', 'Library Books', 'Utilities', 'Other'];
    $errors = [];
    if (!in_array($category, $allowedCats, true)) {
        $errors['category'] = 'Select a valid expense category.';
    }
    if ($title === '' || strlen($title) > 160) {
        $errors['title'] = 'Enter an expense title.';
    }
    if ($vendor === '' || strlen($vendor) > 120) {
        $errors['vendor_name'] = 'Enter vendor or payee name.';
    }
    if ($amount <= 0 || $amount > 10000000) {
        $errors['amount'] = 'Amount must be greater than zero.';
    }
    if ($err = validate_date_iso($expDate, 'Expense date')) {
        $errors['expense_date'] = $err;
    }
    if (!in_array($status, ['Approved', 'Pending'], true)) {
        $errors['approval_status'] = 'Invalid approval status.';
    }
    if ($deptId !== null) {
        $dChk = $pdo->prepare('SELECT id FROM departments WHERE id = ? LIMIT 1');
        $dChk->execute([$deptId]);
        if (!$dChk->fetch()) {
            $errors['department_id'] = 'Selected department does not exist.';
        }
    }

    if ($errors) {
        json_response(false, 'Please correct the highlighted expense fields.', ['errors' => $errors], 422);
    }

    $pdo->prepare(
        'INSERT INTO campus_expenses (department_id, category, title, vendor_name, amount, expense_date, approval_status, remarks, recorded_by)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
    )->execute([
        $deptId,
        $category,
        $title,
        $vendor,
        round($amount, 2),
        $expDate,
        $status,
        $remarks !== '' ? substr($remarks, 0, 300) : null,
        $mgmtId,
    ]);
    $newId = (int) $pdo->lastInsertId();

    record_admin_audit(
        $pdo,
        null,
        'EXPENSE_CREATE',
        'campus_expenses',
        $newId,
        "Recorded {$category} expense '{$title}' ({$status}): " . format_inr($amount)
    );

    json_response(true, "Recorded expense '{$title}'.", ['id' => $newId]);
}

json_response(false, 'Unsupported expense action.', [], 400);
