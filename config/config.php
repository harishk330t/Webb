<?php
declare(strict_types=1);

/**
 * Application Configuration & Environment Loader
 * Reads .env (if present) or server environment variables.
 */

if (!defined('APP_ROOT')) {
    define('APP_ROOT', realpath(__DIR__ . '/..') ?: dirname(__DIR__));
}

// Lightweight zero-dependency .env parser for XAMPP & shared hosting
$envFile = APP_ROOT . '/.env';
if (is_file($envFile) && is_readable($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines !== false) {
        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || str_starts_with($trimmed, '#')) {
                continue;
            }
            $eqPos = strpos($trimmed, '=');
            if ($eqPos === false) {
                continue;
            }
            $key = trim(substr($trimmed, 0, $eqPos));
            $val = trim(substr($trimmed, $eqPos + 1));
            if (
                (str_starts_with($val, '"') && str_ends_with($val, '"')) ||
                (str_starts_with($val, "'") && str_ends_with($val, "'"))
            ) {
                $val = substr($val, 1, -1);
            }
            if ($key !== '' && getenv($key) === false && !isset($_ENV[$key])) {
                $_ENV[$key] = $val;
                $_SERVER[$key] = $val;
            }
        }
    }
}

if (!function_exists('env_val')) {
    function env_val(string $key, string $default = ''): string
    {
        if (isset($_ENV[$key])) {
            return (string) $_ENV[$key];
        }
        $val = getenv($key);
        return $val !== false ? (string) $val : $default;
    }
}

define('APP_ENV', env_val('APP_ENV', 'local'));
define('COLLEGE_NAME', env_val('COLLEGE_NAME', 'Vanguard Institute of Technology'));
define('COLLEGE_SHORT', env_val('COLLEGE_SHORT', 'VIT Campus Portal'));
define('COLLEGE_TAGLINE', env_val('COLLEGE_TAGLINE', 'Integrated Student Services & Administration'));
define('COLLEGE_EMAIL', env_val('COLLEGE_EMAIL', 'admissions@vanguardcollege.edu'));
define('COLLEGE_PHONE', env_val('COLLEGE_PHONE', '+91 80 4120 8800'));
define('COLLEGE_ADDRESS', env_val('COLLEGE_ADDRESS', '14 Academic Enclave, Bengaluru - 560064'));

define('DB_HOST', env_val('DB_HOST', '127.0.0.1'));
define('DB_PORT', env_val('DB_PORT', '3306'));
define('DB_NAME', env_val('DB_NAME', 'college_portal'));
define('DB_USER', env_val('DB_USER', 'root'));
define('DB_PASS', env_val('DB_PASS', ''));

define('SESSION_LIFETIME', max(300, (int) env_val('SESSION_LIFETIME', '1800')));
define('CURRENT_ACADEMIC_YEAR', '2026-27');

// Auto-detect base URL path so links work both in XAMPP subfolder (/college-portal) and root domain (/)
$docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? realpath((string) $_SERVER['DOCUMENT_ROOT']) : false;
$basePath = '';
if ($docRoot !== false) {
    $normDocRoot = rtrim(str_replace('\\', '/', $docRoot), '/');
    $normAppRoot = rtrim(str_replace('\\', '/', APP_ROOT), '/');
    if ($normDocRoot !== '' && strncasecmp($normAppRoot, $normDocRoot, strlen($normDocRoot)) === 0) {
        $basePath = rtrim(substr($normAppRoot, strlen($normDocRoot)), '/');
    }
} elseif (env_val('APP_URL', '') !== '') {
    $parsedPath = parse_url(env_val('APP_URL'), PHP_URL_PATH);
    $basePath = is_string($parsedPath) ? rtrim($parsedPath, '/') : '';
}
define('APP_BASE_PATH', $basePath);

date_default_timezone_set('Asia/Kolkata');

// Error reporting: log internally, never leak PHP/SQL errors to users in production
$logDir = APP_ROOT . '/logs';
if (!is_dir($logDir)) {
    @mkdir($logDir, 0755, true);
}
ini_set('log_errors', '1');
ini_set('error_log', $logDir . '/app.log');
if (APP_ENV === 'production') {
    ini_set('display_errors', '0');
    error_reporting(E_ALL & ~E_DEPRECATED & ~E_STRICT);
} else {
    ini_set('display_errors', '0'); // Keep JSON endpoints clean; inspect /logs/app.log
    error_reporting(E_ALL);
}
