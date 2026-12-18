<?php
declare(strict_types=1);

/**
 * Shared formatting, escaping, logging, and JSON response helpers.
 */

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function app_url(string $path = ''): string
{
    $cleanPath = ltrim($path, '/');
    if ($cleanPath === '') {
        return APP_BASE_PATH !== '' ? APP_BASE_PATH . '/' : '/';
    }
    return (APP_BASE_PATH !== '' ? APP_BASE_PATH : '') . '/' . $cleanPath;
}

function is_ajax_request(): bool
{
    $xrw = $_SERVER['HTTP_X_REQUESTED_WITH'] ?? '';
    $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
    return strcasecmp($xrw, 'XMLHttpRequest') === 0 || str_contains($accept, 'application/json');
}

function json_response(bool $success, string $message, array $data = [], int $statusCode = 200): never
{
    if (!headers_sent()) {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=UTF-8');
        header('Cache-Control: no-store, no-cache, must-revalidate');
    }
    echo json_encode([
        'success' => $success,
        'message' => $message,
        'data'    => $data,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function app_log(string $level, string $message, array $context = []): void
{
    $logFile = APP_ROOT . '/logs/app.log';
    $line = sprintf(
        "[%s] [%s] %s %s\n",
        date('Y-m-d H:i:s'),
        strtoupper($level),
        $message,
        $context ? json_encode($context, JSON_UNESCAPED_SLASHES) : ''
    );
    @file_put_contents($logFile, $line, FILE_APPEND | LOCK_EX);
}

/**
 * Formats number in Indian Rupees with Indian digit grouping: Rs. 1,25,000.00
 */
function format_inr(float|int|string|null $amount): string
{
    $num = (float) ($amount ?? 0);
    $negative = $num < 0;
    $num = abs($num);

    $formatted = number_format($num, 2, '.', '');
    [$intPart, $decPart] = explode('.', $formatted);

    if (strlen($intPart) > 3) {
        $lastThree = substr($intPart, -3);
        $rest = substr($intPart, 0, -3);
        $restFormatted = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest);
        $intPart = $restFormatted . ',' . $lastThree;
    }

    return ($negative ? '-' : '') . 'Rs. ' . $intPart . '.' . $decPart;
}

/**
 * Consistent date formatting: DD MMM YYYY (e.g., 17 Dec 2026)
 */
function format_date(?string $dateStr): string
{
    if (!$dateStr) {
        return '—';
    }
    $ts = strtotime($dateStr);
    return $ts !== false ? date('d M Y', $ts) : '—';
}

function format_datetime(?string $dateStr): string
{
    if (!$dateStr) {
        return '—';
    }
    $ts = strtotime($dateStr);
    return $ts !== false ? date('d M Y, h:i A', $ts) : '—';
}

/**
 * Converts INR decimal amount into readable Indian English words for receipts.
 */
function amount_to_words(float $amount): string
{
    $amount = round($amount, 2);
    $rupees = (int) floor($amount);
    $paise = (int) round(($amount - $rupees) * 100);

    $wordsMap = [
        0 => 'Zero', 1 => 'One', 2 => 'Two', 3 => 'Three', 4 => 'Four', 5 => 'Five',
        6 => 'Six', 7 => 'Seven', 8 => 'Eight', 9 => 'Nine', 10 => 'Ten',
        11 => 'Eleven', 12 => 'Twelve', 13 => 'Thirteen', 14 => 'Fourteen', 15 => 'Fifteen',
        16 => 'Sixteen', 17 => 'Seventeen', 18 => 'Eighteen', 19 => 'Nineteen',
        20 => 'Twenty', 30 => 'Thirty', 40 => 'Forty', 50 => 'Fifty',
        60 => 'Sixty', 70 => 'Seventy', 80 => 'Eighty', 90 => 'Ninety',
    ];

    $convertTwoDigits = static function (int $n) use ($wordsMap): string {
        if ($n === 0) {
            return '';
        }
        if ($n < 21) {
            return $wordsMap[$n];
        }
        $tens = (int) (floor($n / 10) * 10);
        $ones = $n % 10;
        return $wordsMap[$tens] . ($ones > 0 ? ' ' . $wordsMap[$ones] : '');
    };

    $convertNumber = static function (int $num) use ($convertTwoDigits, $wordsMap): string {
        if ($num === 0) {
            return 'Zero';
        }
        $parts = [];
        $crore = intdiv($num, 10000000);
        $num %= 10000000;
        $lakh = intdiv($num, 100000);
        $num %= 100000;
        $thousand = intdiv($num, 1000);
        $num %= 1000;
        $hundred = intdiv($num, 100);
        $rest = $num % 100;

        if ($crore > 0) {
            $parts[] = $convertTwoDigits($crore) . ' Crore';
        }
        if ($lakh > 0) {
            $parts[] = $convertTwoDigits($lakh) . ' Lakh';
        }
        if ($thousand > 0) {
            $parts[] = $convertTwoDigits($thousand) . ' Thousand';
        }
        if ($hundred > 0) {
            $parts[] = $wordsMap[$hundred] . ' Hundred';
        }
        if ($rest > 0) {
            $parts[] = ($parts ? 'and ' : '') . $convertTwoDigits($rest);
        }
        return implode(' ', $parts);
    };

    $result = 'Rupees ' . $convertNumber($rupees);
    if ($paise > 0) {
        $result .= ' and ' . $convertTwoDigits($paise) . ' Paise';
    }
    return $result . ' Only';
}

function add_notification(PDO $pdo, int $userId, string $title, string $message, string $type = 'info', string $linkUrl = ''): void
{
    $allowed = ['info', 'success', 'warning', 'danger'];
    if (!in_array($type, $allowed, true)) {
        $type = 'info';
    }
    $stmt = $pdo->prepare(
        'INSERT INTO notifications (user_id, title, message, type, link_url) VALUES (?, ?, ?, ?, ?)'
    );
    $stmt->execute([$userId, $title, $message, $type, $linkUrl]);
}

function get_unread_notification_count(PDO $pdo, int $userId): int
{
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0');
    $stmt->execute([$userId]);
    return (int) $stmt->fetchColumn();
}

function record_admin_audit(
    PDO $pdo,
    ?int $adminId,
    string $actionType,
    string $targetType,
    int $targetId,
    string $summary,
    array $details = []
): void {
    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
    $actorRole = (string) ($_SESSION['role'] ?? 'admin');
    $actorName = (string) ($_SESSION['display_name'] ?? 'System');
    $stmt = $pdo->prepare(
        'INSERT INTO admin_audit_logs (admin_id, actor_role, actor_name, action_type, target_type, target_id, summary, details, ip_address)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([
        $adminId && $adminId > 0 ? $adminId : null,
        substr($actorRole, 0, 30),
        substr($actorName, 0, 120),
        substr($actionType, 0, 60),
        substr($targetType, 0, 40),
        $targetId,
        substr($summary, 0, 255),
        $details ? json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
        substr($ip, 0, 45),
    ]);
}

function safe_internal_link(?string $url): string
{
    if (!$url) {
        return '#';
    }
    $trimmed = trim($url);
    if (preg_match('/^(javascript|data|vbscript):/i', $trimmed)) {
        return '#';
    }
    if (str_starts_with($trimmed, '/')) {
        return app_url(ltrim($trimmed, '/'));
    }
    return app_url($trimmed);
}

/**
 * Generates a deterministic HMAC-SHA256 verification signature for ID cards, certificates, and receipts.
 */
function portal_verify_signature(string $type, string $reference): string
{
    $secret = env_val('APP_KEY', 'VIT-CAMPUS-PORTAL-2026-VERIFY-KEY');
    $raw = hash_hmac('sha256', strtolower(trim($type)) . '|' . strtoupper(trim($reference)), $secret);
    return strtoupper(substr($raw, 0, 12));
}

/**
 * Renders a deterministic scannable-style SVG verification matrix (zero external dependencies).
 */
function render_verification_matrix_svg(string $payload, int $size = 96): string
{
    $hash = hash('sha256', $payload);
    $grid = 9;
    $cell = 10;
    $pad = 10;
    $vb = $grid * $cell + $pad * 2;
    $rects = '';
    $bitIndex = 0;

    for ($r = 0; $r < $grid; $r++) {
        for ($c = 0; $c < $grid; $c++) {
            $isFinder = ($r < 3 && $c < 3) || ($r < 3 && $c >= $grid - 3) || ($r >= $grid - 3 && $c < 3);
            $filled = false;
            if ($isFinder) {
                $lr = $r >= $grid - 3 ? $r - ($grid - 3) : $r;
                $lc = $c >= $grid - 3 ? $c - ($grid - 3) : $c;
                $filled = ($lr === 0 || $lr === 2 || $lc === 0 || $lc === 2 || ($lr === 1 && $lc === 1));
            } else {
                $nibble = hexdec($hash[$bitIndex % strlen($hash)]);
                $filled = (($nibble + $r + $c) % 2) === 0;
                $bitIndex++;
            }
            if ($filled) {
                $x = $pad + $c * $cell;
                $y = $pad + $r * $cell;
                $rects .= "<rect x=\"$x\" y=\"$y\" width=\"$cell\" height=\"$cell\" rx=\"1.5\" fill=\"#0B1F3A\"/>";
            }
        }
    }

    return '<svg xmlns="http://www.w3.org/2000/svg" width="' . $size . '" height="' . $size . '" viewBox="0 0 ' . $vb . ' ' . $vb . '" role="img" aria-label="Verification Matrix" style="background:#fff;border-radius:8px;border:1px solid #CBD5E1;">' . $rects . '</svg>';
}

/**
 * Computes total marks, letter grade, grade point, and Pass/Fail status from internal (40) & external (60).
 */
function compute_exam_grade(float $internal, float $external): array
{
    $total = round($internal + $external, 2);
    if ($external < 21 || $total < 40) {
        return ['total' => $total, 'grade' => 'F', 'gp' => 0.0, 'status' => 'Fail'];
    }
    if ($total >= 90)      { $grade = 'O';  $gp = 10.0; }
    elseif ($total >= 80)  { $grade = 'A+'; $gp = 9.0; }
    elseif ($total >= 70)  { $grade = 'A';  $gp = 8.0; }
    elseif ($total >= 60)  { $grade = 'B+'; $gp = 7.0; }
    elseif ($total >= 50)  { $grade = 'B';  $gp = 6.0; }
    else                   { $grade = 'C';  $gp = 5.0; }

    return ['total' => $total, 'grade' => $grade, 'gp' => $gp, 'status' => 'Pass'];
}
