<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/validators.php';
require_once __DIR__ . '/../includes/student_queries.php';

require_student();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(false, 'Method not allowed.', [], 405);
}
verify_csrf_or_fail();

$pdo = get_db();
$studentId = (int) current_student_id();
$userId = (int) current_user_id();

$amountRaw = clean_input($_POST['amount'] ?? '');
$method    = clean_input($_POST['payment_method'] ?? '');
$outcome   = clean_input($_POST['simulated_outcome'] ?? 'Successful');
$remarks   = clean_input($_POST['remarks'] ?? '');

$errors = [];

if ($amountRaw === '' || !preg_match('/^\d+(\.\d{1,2})?$/', $amountRaw)) {
    $errors['amount'] = 'Enter a valid positive amount (up to 2 decimal places).';
} else {
    $amount = round((float) $amountRaw, 2);
    if ($amount <= 0.0) {
        $errors['amount'] = 'Payment amount must be greater than Rs. 0.00.';
    }
}

$allowedMethods = ['UPI', 'Debit Card', 'Credit Card', 'Net Banking'];
if ($err = validate_enum_value($method, $allowedMethods, 'payment method')) {
    $errors['payment_method'] = $err;
}

$allowedOutcomes = ['Successful', 'Pending', 'Failed'];
if (!in_array($outcome, $allowedOutcomes, true)) {
    $outcome = 'Successful';
}

if (mb_strlen($remarks) > 250) {
    $errors['remarks'] = 'Remarks must not exceed 250 characters.';
}

if ($errors) {
    json_response(false, 'Please fix the payment details and try again.', ['errors' => $errors], 422);
}

$amount = round((float) $amountRaw, 2);

try {
    $pdo->beginTransaction();

    // Row lock on student ensures serialized fee calculation (stops concurrent over-payments)
    $sStmt = $pdo->prepare('SELECT id, course_id, first_name, last_name FROM students WHERE id = ? FOR UPDATE');
    $sStmt->execute([$studentId]);
    $student = $sStmt->fetch();

    if (!$student || $student['course_id'] === null) {
        $pdo->rollBack();
        json_response(false, 'Please submit an admission application with a selected course before paying fees.', [], 422);
    }

    $courseId = (int) $student['course_id'];
    $feeSummary = get_student_fee_summary($pdo, $studentId, $courseId);
    $pendingFee = (float) $feeSummary['pending_fee'];

    if ($feeSummary['total_fee'] <= 0) {
        $pdo->rollBack();
        json_response(false, 'Fee structure is not configured for your course yet. Contact administration.', [], 422);
    }

    if ($pendingFee <= 0) {
        $pdo->rollBack();
        json_response(false, 'Your course fee is already 100% paid. No pending balance remains.', ['errors' => ['amount' => 'No pending balance remaining.']], 422);
    }

    if ($amount > $pendingFee) {
        $pdo->rollBack();
        json_response(
            false,
            'Amount exceeds your pending balance of ' . format_inr($pendingFee) . '.',
            ['errors' => ['amount' => 'Amount cannot exceed pending fee (' . format_inr($pendingFee) . ').']],
            422
        );
    }

    $balanceAfter = $outcome === 'Successful' ? round($pendingFee - $amount, 2) : $pendingFee;

    // Generate unique Transaction ID and Receipt No.
    $txnId = 'TXN' . date('YmdHis') . strtoupper(bin2hex(random_bytes(3)));
    $year = date('Y');
    $seqStmt = $pdo->prepare('SELECT COUNT(*) FROM fee_payments WHERE receipt_no LIKE ?');
    $seqStmt->execute(["RCPT-$year-%"]);
    $nextNum = (int) $seqStmt->fetchColumn() + 1;
    do {
        $receiptNo = sprintf('RCPT-%s-%05d', $year, $nextNum);
        $chk = $pdo->prepare('SELECT id FROM fee_payments WHERE receipt_no = ? LIMIT 1');
        $chk->execute([$receiptNo]);
        $dup = $chk->fetch();
        if ($dup) {
            $nextNum++;
        }
    } while ($dup);

    $insStmt = $pdo->prepare(
        'INSERT INTO fee_payments
         (student_id, course_id, transaction_id, receipt_no, amount, payment_method, payment_status, balance_after, remarks, paid_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())'
    );
    $insStmt->execute([
        $studentId,
        $courseId,
        $txnId,
        $receiptNo,
        number_format($amount, 2, '.', ''),
        $method,
        $outcome,
        number_format($balanceAfter, 2, '.', ''),
        $remarks !== '' ? $remarks : null,
    ]);
    $paymentId = (int) $pdo->lastInsertId();

    $notifType = $outcome === 'Successful' ? 'success' : ($outcome === 'Pending' ? 'warning' : 'danger');
    add_notification(
        $pdo,
        $userId,
        "Fee Payment $outcome",
        "Transaction $txnId for " . format_inr($amount) . " recorded as $outcome (Receipt: $receiptNo).",
        $notifType,
        'student/fees.php'
    );

    $pdo->commit();

    $updatedFee = get_student_fee_summary($pdo, $studentId, $courseId);

    $msg = $outcome === 'Successful'
        ? "Payment of " . format_inr($amount) . " completed successfully!"
        : "Simulated transaction recorded with status: $outcome (pending fee unchanged).";

    json_response(true, $msg, [
        'payment' => [
            'id'             => $paymentId,
            'transaction_id' => $txnId,
            'receipt_no'     => $receiptNo,
            'amount'         => $amount,
            'amount_fmt'     => format_inr($amount),
            'payment_method' => $method,
            'payment_status' => $outcome,
            'balance_after'  => $balanceAfter,
            'receipt_url'    => app_url('student/receipt.php?id=' . $paymentId),
            'pdf_url'        => app_url('student/receipt.php?id=' . $paymentId . '&format=pdf'),
        ],
        'fee_summary' => $updatedFee,
    ], 201);
} catch (Throwable $ex) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    app_log('ERROR', 'Fee payment transaction failed: ' . $ex->getMessage());
    json_response(false, 'Unable to process simulated payment right now. Please try again.', [], 500);
}
