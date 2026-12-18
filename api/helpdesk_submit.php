<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/validators.php';

require_student();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(false, 'Method not allowed.', [], 405);
}
verify_csrf_or_fail();

$pdo = get_db();
$studentId = (int) current_student_id();
$userId = (int) current_user_id();
$action = clean_input($_POST['action'] ?? 'create');

if ($action === 'close') {
    $ticketId = (int) ($_POST['ticket_id'] ?? 0);
    if ($ticketId <= 0) {
        json_response(false, 'Invalid ticket ID.', [], 400);
    }
    $stmt = $pdo->prepare(
        "UPDATE support_tickets SET status = 'Closed' WHERE id = ? AND student_id = ? AND status IN ('Open', 'Resolved')"
    );
    $stmt->execute([$ticketId, $studentId]);
    if ($stmt->rowCount() === 0) {
        json_response(false, 'Ticket cannot be closed in its current state.', [], 409);
    }
    json_response(true, 'Support ticket closed.', ['ticket_id' => $ticketId]);
}

$category    = clean_input($_POST['category'] ?? '');
$priority    = clean_input($_POST['priority'] ?? 'Normal');
$subject     = clean_input($_POST['subject'] ?? '');
$description = clean_input($_POST['description'] ?? '');

$errors = [];
$allowedCategories = ['Bonafide Certificate', 'Fee & Receipt Query', 'ID Card / Academic', 'Technical Support', 'Other'];
if ($err = validate_enum_value($category, $allowedCategories, 'category')) $errors['category'] = $err;
if ($err = validate_enum_value($priority, ['Normal', 'High'], 'priority')) $errors['priority'] = $err;
if ($err = validate_required($subject, 'Subject', 4, 160)) $errors['subject'] = $err;
if ($err = validate_required($description, 'Description', 10, 1500)) $errors['description'] = $err;

if ($errors) {
    json_response(false, 'Please correct the highlighted ticket fields.', ['errors' => $errors], 422);
}

try {
    $pdo->beginTransaction();

    $year = date('Y');
    $seqStmt = $pdo->prepare('SELECT COUNT(*) FROM support_tickets WHERE ticket_no LIKE ?');
    $seqStmt->execute(["TKT-$year-%"]);
    $nextNum = (int) $seqStmt->fetchColumn() + 1;
    do {
        $ticketNo = sprintf('TKT-%s-%05d', $year, $nextNum);
        $chk = $pdo->prepare('SELECT id FROM support_tickets WHERE ticket_no = ? LIMIT 1');
        $chk->execute([$ticketNo]);
        $dup = $chk->fetch();
        if ($dup) {
            $nextNum++;
        }
    } while ($dup);

    $ins = $pdo->prepare(
        "INSERT INTO support_tickets (student_id, ticket_no, category, priority, subject, description, status)
         VALUES (?, ?, ?, ?, ?, ?, 'Open')"
    );
    $ins->execute([$studentId, $ticketNo, $category, $priority, $subject, $description]);
    $ticketId = (int) $pdo->lastInsertId();

    add_notification(
        $pdo,
        $userId,
        'Helpdesk Ticket Created',
        "Ticket $ticketNo ($category) has been logged and assigned to student support.",
        'info',
        'student/helpdesk.php'
    );

    $pdo->commit();

    json_response(true, "Support ticket $ticketNo submitted.", [
        'ticket' => [
            'id'         => $ticketId,
            'ticket_no'  => $ticketNo,
            'category'   => $category,
            'priority'   => $priority,
            'subject'    => $subject,
            'status'     => 'Open',
            'created_at' => date('d M Y'),
        ],
    ], 201);
} catch (Throwable $ex) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    app_log('ERROR', 'Helpdesk submit failed: ' . $ex->getMessage());
    json_response(false, 'Unable to submit support ticket.', [], 500);
}
