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

$leaveType = clean_input($_POST['leave_type'] ?? '');
$startDate = clean_input($_POST['start_date'] ?? '');
$endDate   = clean_input($_POST['end_date'] ?? '');
$reason    = clean_input($_POST['reason'] ?? '');

$errors = [];
$allowedTypes = ['Medical', 'Personal', 'Academic', 'Family Emergency'];
if ($err = validate_enum_value($leaveType, $allowedTypes, 'leave type')) {
    $errors['leave_type'] = $err;
}

if ($err = validate_date_iso($startDate, 'Start date')) {
    $errors['start_date'] = $err;
}
if ($err = validate_date_iso($endDate, 'End date')) {
    $errors['end_date'] = $err;
}

if (!isset($errors['start_date'], $errors['end_date'])) {
    $startDt = new DateTimeImmutable($startDate);
    $endDt   = new DateTimeImmutable($endDate);
    $minAllowed = (new DateTimeImmutable('today'))->modify('-1 year');

    if ($startDt < $minAllowed) {
        $errors['start_date'] = 'Start date cannot be more than 1 year in the past.';
    }
    if ($endDt < $startDt) {
        $errors['end_date'] = 'End date must be on or after the start date.';
    } else {
        $days = (int) $startDt->diff($endDt)->days + 1;
        if ($days > 90) {
            $errors['end_date'] = 'Single leave application cannot exceed 90 days.';
        }
    }
}

if ($err = validate_required($reason, 'Reason', 10, 600)) {
    $errors['reason'] = $err;
}

if ($errors) {
    json_response(false, 'Please correct the leave application fields.', ['errors' => $errors], 422);
}

$totalDays = (int) (new DateTimeImmutable($startDate))->diff(new DateTimeImmutable($endDate))->days + 1;

try {
    $pdo->beginTransaction();

    // Lock student row to serialize overlap checks
    $pdo->prepare('SELECT id FROM students WHERE id = ? FOR UPDATE')->execute([$studentId]);

    // Overlap rule: cannot overlap existing Pending or Approved leave
    $ovStmt = $pdo->prepare(
        "SELECT leave_ref_no, start_date, end_date, status
         FROM leave_applications
         WHERE student_id = ?
           AND status IN ('Pending', 'Approved')
           AND start_date <= ?
           AND end_date >= ?
         LIMIT 1"
    );
    $ovStmt->execute([$studentId, $endDate, $startDate]);
    $overlap = $ovStmt->fetch();

    if ($overlap) {
        $pdo->rollBack();
        json_response(
            false,
            sprintf(
                'These dates overlap with your %s leave (%s: %s to %s).',
                $overlap['status'],
                $overlap['leave_ref_no'],
                format_date($overlap['start_date']),
                format_date($overlap['end_date'])
            ),
            ['errors' => ['start_date' => 'Selected dates overlap an existing Pending or Approved leave.']],
            409
        );
    }

    // Generate LV-YYYY-00001
    $year = date('Y');
    $seqStmt = $pdo->prepare('SELECT COUNT(*) FROM leave_applications WHERE leave_ref_no LIKE ?');
    $seqStmt->execute(["LV-$year-%"]);
    $nextNum = (int) $seqStmt->fetchColumn() + 1;
    do {
        $refNo = sprintf('LV-%s-%05d', $year, $nextNum);
        $chk = $pdo->prepare('SELECT id FROM leave_applications WHERE leave_ref_no = ? LIMIT 1');
        $chk->execute([$refNo]);
        $dup = $chk->fetch();
        if ($dup) {
            $nextNum++;
        }
    } while ($dup);

    $insStmt = $pdo->prepare(
        "INSERT INTO leave_applications
         (student_id, leave_ref_no, leave_type, start_date, end_date, total_days, reason, status)
         VALUES (?, ?, ?, ?, ?, ?, ?, 'Pending')"
    );
    $insStmt->execute([$studentId, $refNo, $leaveType, $startDate, $endDate, $totalDays, $reason]);
    $leaveId = (int) $pdo->lastInsertId();

    add_notification(
        $pdo,
        $userId,
        'Leave Request Submitted',
        "Leave request $refNo ($leaveType, $totalDays day(s)) has been submitted for review.",
        'info',
        'student/leave.php'
    );

    $pdo->commit();

    json_response(true, "Leave application $refNo submitted successfully.", [
        'leave' => [
            'id'             => $leaveId,
            'leave_ref_no'   => $refNo,
            'leave_type'     => $leaveType,
            'start_date'     => $startDate,
            'end_date'       => $endDate,
            'start_date_fmt' => format_date($startDate),
            'end_date_fmt'   => format_date($endDate),
            'total_days'     => $totalDays,
            'reason'         => $reason,
            'status'         => 'Pending',
        ],
    ], 201);
} catch (Throwable $ex) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    app_log('ERROR', 'Leave submit failed: ' . $ex->getMessage());
    json_response(false, 'Unable to submit leave application right now. Please try again.', [], 500);
}
