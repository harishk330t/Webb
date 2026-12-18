<?php
declare(strict_types=1);

/**
 * Server-side validation helpers returning clean field-level messages.
 */

function clean_input(?string $value): string
{
    return trim((string) ($value ?? ''));
}

function validate_required(string $value, string $label, int $minLen = 1, int $maxLen = 255): ?string
{
    $len = mb_strlen($value);
    if ($len === 0) {
        return "$label is required.";
    }
    if ($len < $minLen) {
        return "$label must be at least $minLen characters.";
    }
    if ($len > $maxLen) {
        return "$label must not exceed $maxLen characters.";
    }
    return null;
}

function validate_email_addr(string $email): ?string
{
    if ($email === '') {
        return 'Email address is required.';
    }
    if (mb_strlen($email) > 190 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return 'Enter a valid email address (e.g., student@domain.com).';
    }
    return null;
}

function validate_mobile_in(string $mobile, string $label = 'Mobile number'): ?string
{
    if ($mobile === '') {
        return "$label is required.";
    }
    if (!preg_match('/^[6-9]\d{9}$/', $mobile)) {
        return "Enter a valid 10-digit $label starting with 6-9.";
    }
    return null;
}

function validate_pin_in(string $pin): ?string
{
    if ($pin === '') {
        return 'PIN code is required.';
    }
    if (!preg_match('/^[1-9]\d{5}$/', $pin)) {
        return 'Enter a valid 6-digit PIN code.';
    }
    return null;
}

function validate_date_iso(string $dateStr, string $label = 'Date'): ?string
{
    if ($dateStr === '') {
        return "$label is required.";
    }
    $dt = DateTimeImmutable::createFromFormat('Y-m-d', $dateStr);
    if (!$dt || $dt->format('Y-m-d') !== $dateStr) {
        return "Enter a valid $label (YYYY-MM-DD).";
    }
    return null;
}

function validate_enum_value(string $value, array $allowed, string $label): ?string
{
    if (!in_array($value, $allowed, true)) {
        return "Please select a valid $label.";
    }
    return null;
}

function validate_password_strength(string $password): ?string
{
    if (strlen($password) < 8) {
        return 'Password must be at least 8 characters long.';
    }
    if (!preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
        return 'Password must contain at least one letter and one number.';
    }
    return null;
}
