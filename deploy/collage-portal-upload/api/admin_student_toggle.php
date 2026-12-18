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
$studentId = (int) ($_POST['student_id'] ?? 0);
$newActive = isset($_POST['is_active']) && (int) $_POST['is_active'] === 1 ? 1 : 0;

if ($studentId <= 0) {
    json_response(false, 'Invalid student ID.', [], 400);
}

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare(
        "SELECT s.id, s.first_name, s.last_name, u.id AS user_id, u.email, u.is_active
         FROM students s
         INNER JOIN users u ON u.id = s.user_id
         WHERE s.id = ? AND u.role = 'student'
         LIMIT 1 FOR UPDATE"
    );
    $stmt->execute([$studentId]);
    $row = $stmt->fetch();

    if (!$row) {
        $pdo->rollBack();
        json_response(false, 'Student record not found.', [], 404);
    }

    $pdo->prepare('UPDATE users SET is_active = ? WHERE id = ?')
        ->execute([$newActive, (int) $row['user_id']]);

    $fullName = trim($row['first_name'] . ' ' . $row['last_name']);
    $stateLabel = $newActive === 1 ? 'Activated' : 'Deactivated';

    record_admin_audit(
        $pdo,
        $adminId,
        'STUDENT_ACCOUNT_STATUS',
        'student',
        $studentId,
        "$stateLabel student account for $fullName ({$row['email']})",
        ['is_active' => $newActive]
    );

    $pdo->commit();

    json_response(true, "Student account for $fullName has been $stateLabel.", [
        'student_id' => $studentId,
        'is_active'  => $newActive,
    ]);
} catch (Throwable $ex) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    app_log('ERROR', 'Student status toggle failed: ' . $ex->getMessage());
    json_response(false, 'Unable to update student account status.', [], 500);
}
