<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/validators.php';

start_secure_session();
if (!is_logged_in()) {
    json_response(false, 'Authentication required.', ['redirect' => app_url('login.php')], 401);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(false, 'Method not allowed.', [], 405);
}
verify_csrf_or_fail();

$pdo = get_db();
$userId = (int) current_user_id();

$currentPw = (string) ($_POST['current_password'] ?? '');
$newPw     = (string) ($_POST['new_password'] ?? '');
$confirmPw = (string) ($_POST['confirm_password'] ?? '');

$errors = [];
if ($currentPw === '') {
    $errors['current_password'] = 'Current password is required.';
}
if ($err = validate_password_strength($newPw)) {
    $errors['new_password'] = $err;
}
if ($newPw !== $confirmPw) {
    $errors['confirm_password'] = 'Confirm password does not match new password.';
}
if ($currentPw !== '' && $newPw === $currentPw) {
    $errors['new_password'] = 'New password must be different from your current password.';
}

if ($errors) {
    json_response(false, 'Please correct the password fields.', ['errors' => $errors], 422);
}

try {
    $stmt = $pdo->prepare('SELECT password_hash FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([$userId]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($currentPw, $user['password_hash'])) {
        json_response(false, 'Current password is incorrect.', ['errors' => ['current_password' => 'Current password does not match our records.']], 422);
    }

    $newHash = password_hash($newPw, PASSWORD_DEFAULT);
    $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([$newHash, $userId]);
    session_regenerate_id(true);

    json_response(true, 'Password changed successfully.');
} catch (Throwable $ex) {
    app_log('ERROR', 'Password update failed: ' . $ex->getMessage());
    json_response(false, 'Unable to update password right now.', [], 500);
}
