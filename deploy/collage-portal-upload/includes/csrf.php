<?php
declare(strict_types=1);

require_once __DIR__ . '/helpers.php';

/**
 * CSRF Token Generation & Validation
 */

function csrf_token(): string
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        return '';
    }
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf_token(?string $token): bool
{
    if (session_status() !== PHP_SESSION_ACTIVE || empty($_SESSION['csrf_token']) || !is_string($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

function verify_csrf_or_fail(): void
{
    $token = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);
    if (!verify_csrf_token(is_string($token) ? $token : null)) {
        if (is_ajax_request()) {
            json_response(false, 'Security token expired or invalid. Please refresh the page and try again.', [], 403);
        }
        http_response_code(403);
        exit('Invalid or expired security token. Please go back, refresh the page, and try again.');
    }
}
