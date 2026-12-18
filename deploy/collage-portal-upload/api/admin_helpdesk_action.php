<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/validators.php';

require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(false, 'Method not allowed.', [], 405);
}
verify_csrf_or_fail();

$pdo = get_db();
$adminId = (int) current_admin_id();

$ticketId = (int) ($_POST['ticket_id'] ?? 0);
$status   = clean_input($_POST['status'] ?? '');
$reply    = clean_input($_POST['admin_reply'] ?? '');

if ($ticketId <= 0) {
    json_response(false, 'Invalid ticket ID.', [], 400);
}
if ($err = validate_enum_value($status, ['In Progress', 'Resolved', 'Closed'], 'status')) {
    json_response(false, $err, [], 422);
}
if ($err = validate_required($reply, 'Resolution reply', 4, 600)) {
    json_response(false, $err, [], 422);
}

try {
    $stmt = $pdo->prepare(
        'SELECT st.*, s.user_id FROM support_tickets st INNER JOIN students s ON s.id = st.student_id WHERE st.id = ? LIMIT 1'
    );
    $stmt->execute([$ticketId]);
    $tkt = $stmt->fetch();

    if (!$tkt) {
        json_response(false, 'Support ticket not found.', [], 404);
    }

    $pdo->prepare(
        "UPDATE support_tickets
         SET status = ?, admin_reply = ?, handled_by = ?,
             resolved_at = CASE WHEN ? IN ('Resolved', 'Closed') THEN NOW() ELSE resolved_at END
         WHERE id = ?"
    )->execute([$status, $reply, $adminId, $status, $ticketId]);

    $notifType = $status === 'Resolved' ? 'success' : 'info';
    add_notification(
        $pdo,
        (int) $tkt['user_id'],
        "Ticket {$tkt['ticket_no']} Updated",
        "Status: $status. Response: $reply",
        $notifType,
        'student/helpdesk.php'
    );

    record_admin_audit(
        $pdo,
        $adminId,
        'HELPDESK_UPDATE',
        'ticket',
        $ticketId,
        "Updated ticket {$tkt['ticket_no']} to $status",
        ['status' => $status]
    );

    json_response(true, "Ticket {$tkt['ticket_no']} updated to $status.", ['status' => $status]);
} catch (Throwable $ex) {
    app_log('ERROR', 'Admin helpdesk update failed: ' . $ex->getMessage());
    json_response(false, 'Unable to update support ticket.', [], 500);
}
