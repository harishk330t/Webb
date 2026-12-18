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
$action = clean_input($_POST['action'] ?? 'create');

if ($action === 'delete') {
    $id = (int) ($_POST['event_id'] ?? 0);
    if ($id <= 0) {
        json_response(false, 'Invalid event ID.', [], 400);
    }
    $stmt = $pdo->prepare('SELECT id, title FROM academic_events WHERE id = ? LIMIT 1');
    $stmt->execute([$id]);
    $ev = $stmt->fetch();
    if (!$ev) {
        json_response(false, 'Event not found.', [], 404);
    }
    $pdo->prepare('DELETE FROM academic_events WHERE id = ?')->execute([$id]);
    record_admin_audit($pdo, $adminId, 'CALENDAR_EVENT_DELETED', 'calendar_event', $id, "Removed event: {$ev['title']}");
    json_response(true, 'Calendar event removed.', ['event_id' => $id]);
}

$title       = clean_input($_POST['title'] ?? '');
$eventType   = clean_input($_POST['event_type'] ?? 'Academic');
$eventDate   = clean_input($_POST['event_date'] ?? '');
$endDate     = clean_input($_POST['end_date'] ?? '');
$startTime   = clean_input($_POST['start_time'] ?? '');
$venue       = clean_input($_POST['venue'] ?? 'Main Campus');
$description = clean_input($_POST['description'] ?? '');

$errors = [];
$allowedTypes = ['Academic', 'Exam', 'Holiday', 'Cultural / Tech', 'Deadline'];
if ($err = validate_required($title, 'Event title', 3, 160)) $errors['title'] = $err;
if ($err = validate_enum_value($eventType, $allowedTypes, 'event type')) $errors['event_type'] = $err;
if ($err = validate_date_iso($eventDate, 'Event date')) $errors['event_date'] = $err;
if ($endDate !== '') {
    if ($err = validate_date_iso($endDate, 'End date')) {
        $errors['end_date'] = $err;
    } elseif ($endDate < $eventDate) {
        $errors['end_date'] = 'End date cannot be earlier than start date.';
    }
}
if ($startTime !== '' && !preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $startTime)) {
    $errors['start_time'] = 'Enter a valid time (HH:MM).';
}

if ($errors) {
    json_response(false, 'Please correct the highlighted event fields.', ['errors' => $errors], 422);
}

$timeSql = $startTime !== '' ? (strlen($startTime) === 5 ? $startTime . ':00' : $startTime) : null;

try {
    $ins = $pdo->prepare(
        'INSERT INTO academic_events (title, event_type, event_date, end_date, start_time, venue, description, created_by)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $ins->execute([
        $title,
        $eventType,
        $eventDate,
        $endDate !== '' ? $endDate : null,
        $timeSql,
        $venue !== '' ? $venue : 'Main Campus',
        $description,
        $adminId,
    ]);
    $eventId = (int) $pdo->lastInsertId();

    record_admin_audit($pdo, $adminId, 'CALENDAR_EVENT_ADDED', 'calendar_event', $eventId, "Added [$eventType] event: $title ($eventDate)");
    json_response(true, 'Academic calendar event added.', ['event_id' => $eventId], 201);
} catch (Throwable $ex) {
    app_log('ERROR', 'Calendar event add failed: ' . $ex->getMessage());
    json_response(false, 'Unable to add calendar event.', [], 500);
}
