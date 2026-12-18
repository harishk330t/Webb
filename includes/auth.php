<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/csrf.php';

/**
 * Session bootstrap, role guards, and inactivity timeout enforcement.
 */
function start_secure_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443)
        || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');

    session_name('CAMPUS_SESSID');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'domain'   => '',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_start();

    // Enforce inactivity timeout for authenticated users
    if (isset($_SESSION['user_id'], $_SESSION['last_activity'])) {
        if ((time() - (int) $_SESSION['last_activity']) > SESSION_LIFETIME) {
            logout_user();
            if (is_ajax_request()) {
                json_response(false, 'Your session has expired due to inactivity. Please log in again.', ['redirect' => app_url('login.php')], 401);
            }
            header('Location: ' . app_url('login.php?timeout=1'));
            exit;
        }
    }
    $_SESSION['last_activity'] = time();
}

function is_logged_in(): bool
{
    return isset($_SESSION['user_id'], $_SESSION['role']);
}

function current_user_role(): ?string
{
    return isset($_SESSION['role']) ? (string) $_SESSION['role'] : null;
}

function current_user_id(): ?int
{
    return isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
}

function current_student_id(): ?int
{
    return isset($_SESSION['student_id']) ? (int) $_SESSION['student_id'] : null;
}

function current_admin_id(): ?int
{
    return isset($_SESSION['admin_id']) ? (int) $_SESSION['admin_id'] : null;
}

function current_teacher_id(): ?int
{
    return isset($_SESSION['teacher_id']) ? (int) $_SESSION['teacher_id'] : null;
}

function current_management_id(): ?int
{
    return isset($_SESSION['management_id']) ? (int) $_SESSION['management_id'] : null;
}

function role_dashboard_path(?string $role): string
{
    return match ($role) {
        'admin'      => 'admin/dashboard.php',
        'teacher'    => 'teacher/dashboard.php',
        'management' => 'management/dashboard.php',
        default      => 'student/dashboard.php',
    };
}

function role_login_path(?string $role): string
{
    return match ($role) {
        'admin'      => 'admin/login.php',
        'teacher'    => 'teacher/login.php',
        'management' => 'management/login.php',
        default      => 'login.php',
    };
}

function require_student(): void
{
    start_secure_session();
    if (!is_logged_in() || current_user_role() !== 'student' || current_student_id() === null) {
        if (is_ajax_request()) {
            json_response(false, 'Authentication required. Please log in as a student.', ['redirect' => app_url('login.php')], 401);
        }
        header('Location: ' . app_url('login.php'));
        exit;
    }
}

function require_admin(): void
{
    start_secure_session();
    if (!is_logged_in() || current_user_role() !== 'admin' || current_admin_id() === null) {
        if (is_ajax_request()) {
            json_response(false, 'Admin Head authentication required.', ['redirect' => app_url('admin/login.php')], 401);
        }
        header('Location: ' . app_url('admin/login.php'));
        exit;
    }
}

function require_teacher(): void
{
    start_secure_session();
    if (!is_logged_in() || current_user_role() !== 'teacher' || current_teacher_id() === null) {
        if (is_ajax_request()) {
            json_response(false, 'Faculty authentication required.', ['redirect' => app_url('teacher/login.php')], 401);
        }
        header('Location: ' . app_url('teacher/login.php'));
        exit;
    }
}

function require_management(): void
{
    start_secure_session();
    if (!is_logged_in() || current_user_role() !== 'management' || current_management_id() === null) {
        if (is_ajax_request()) {
            json_response(false, 'Management authentication required.', ['redirect' => app_url('management/login.php')], 401);
        }
        header('Location: ' . app_url('management/login.php'));
        exit;
    }
}

function establish_user_session(array $userRow, array $roleProfile): void
{
    start_secure_session();
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $userRow['id'];
    $_SESSION['email'] = (string) $userRow['email'];
    $_SESSION['role'] = (string) $userRow['role'];
    $_SESSION['last_activity'] = time();
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

    unset($_SESSION['student_id'], $_SESSION['register_no'], $_SESSION['admin_id'], $_SESSION['teacher_id'], $_SESSION['management_id'], $_SESSION['department_id']);

    if ($userRow['role'] === 'student') {
        $_SESSION['student_id'] = (int) $roleProfile['id'];
        $_SESSION['display_name'] = trim($roleProfile['first_name'] . ' ' . $roleProfile['last_name']);
        $_SESSION['first_name'] = (string) $roleProfile['first_name'];
        $_SESSION['register_no'] = $roleProfile['register_no'] ?? null;
    } elseif ($userRow['role'] === 'teacher') {
        $_SESSION['teacher_id'] = (int) $roleProfile['id'];
        $_SESSION['department_id'] = (int) $roleProfile['department_id'];
        $_SESSION['display_name'] = (string) $roleProfile['full_name'];
        $_SESSION['first_name'] = explode(' ', (string) $roleProfile['full_name'])[0];
        $_SESSION['designation'] = (string) ($roleProfile['designation'] ?? 'Faculty');
    } elseif ($userRow['role'] === 'management') {
        $_SESSION['management_id'] = (int) $roleProfile['id'];
        $_SESSION['display_name'] = (string) $roleProfile['full_name'];
        $_SESSION['first_name'] = explode(' ', (string) $roleProfile['full_name'])[0];
        $_SESSION['designation'] = (string) ($roleProfile['designation'] ?? 'Management');
    } else {
        $_SESSION['admin_id'] = (int) $roleProfile['id'];
        $_SESSION['display_name'] = (string) $roleProfile['full_name'];
        $_SESSION['first_name'] = explode(' ', (string) $roleProfile['full_name'])[0];
        $_SESSION['designation'] = (string) ($roleProfile['designation'] ?? 'Admin Head');
    }
}

function logout_user(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        return;
    }
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            (bool) $params['secure'],
            (bool) $params['httponly']
        );
    }
    session_destroy();
}

/**
 * Fetches fresh student header info + unread notification count for layout rendering.
 */
function fetch_student_context(PDO $pdo, int $studentId, int $userId): array
{
    $stmt = $pdo->prepare(
        'SELECT s.*, u.email, c.code AS course_code, c.name AS course_name, d.name AS department_name
         FROM students s
         INNER JOIN users u ON u.id = s.user_id
         LEFT JOIN courses c ON c.id = s.course_id
         LEFT JOIN departments d ON d.id = c.department_id
         WHERE s.id = ? LIMIT 1'
    );
    $stmt->execute([$studentId]);
    $student = $stmt->fetch();

    if (!$student) {
        logout_user();
        header('Location: ' . app_url('login.php'));
        exit;
    }

    $_SESSION['display_name'] = trim($student['first_name'] . ' ' . $student['last_name']);
    $_SESSION['first_name'] = $student['first_name'];
    $_SESSION['register_no'] = $student['register_no'];

    return [
        'student'      => $student,
        'unread_count' => get_unread_notification_count($pdo, $userId),
    ];
}

/**
 * Shared POST login handler for Student, Teacher, Management, and Admin Head portals.
 * Returns ['errors' => array, 'email' => string].
 */
function handle_role_login(
    string $expectedRole,
    string $profileTable,
    string $redirectPath,
    string $invalidMsg,
    string $disabledMsg
): array {
    $errors = [];
    $email  = '';

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        return ['errors' => $errors, 'email' => $email];
    }

    verify_csrf_or_fail();

    $email = strtolower(clean_input($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if ($err = validate_email_addr($email)) {
        $errors['email'] = $err;
    }
    if ($password === '') {
        $errors['password'] = 'Password is required.';
    }

    $allowedTables = ['students', 'teachers', 'management_users', 'admin_users'];
    if (!$errors && in_array($profileTable, $allowedTables, true)) {
        try {
            $pdo = get_db();
            $stmt = $pdo->prepare('SELECT id, email, password_hash, role, is_active FROM users WHERE email = ? LIMIT 1');
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if (!$user || $user['role'] !== $expectedRole || !password_verify($password, $user['password_hash'])) {
                $errors['general'] = $invalidMsg;
            } elseif ((int) $user['is_active'] !== 1) {
                $errors['general'] = $disabledMsg;
            } else {
                $pStmt = $pdo->prepare("SELECT * FROM $profileTable WHERE user_id = ? LIMIT 1");
                $pStmt->execute([$user['id']]);
                $profile = $pStmt->fetch();

                if (!$profile) {
                    $errors['general'] = 'Account profile record missing. Please contact the Admin Head.';
                } else {
                    $pdo->prepare('UPDATE users SET last_login_at = NOW() WHERE id = ?')->execute([$user['id']]);
                    establish_user_session($user, $profile);
                    header('Location: ' . app_url($redirectPath));
                    exit;
                }
            }
        } catch (Throwable $ex) {
            app_log('ERROR', ucfirst($expectedRole) . ' login failed: ' . $ex->getMessage());
            $errors['general'] = 'Unable to sign in right now. Please try again.';
        }
    }

    return ['errors' => $errors, 'email' => $email];
}
