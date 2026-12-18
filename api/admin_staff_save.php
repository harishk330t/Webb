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
$action = clean_input($_POST['action'] ?? '');

if ($action === 'toggle_user') {
    $userId = (int) ($_POST['user_id'] ?? 0);
    $active = isset($_POST['is_active']) && (int) $_POST['is_active'] === 1 ? 1 : 0;
    if ($userId <= 0) {
        json_response(false, 'Invalid user ID.', [], 400);
    }
    $stmt = $pdo->prepare("SELECT id, email, role FROM users WHERE id = ? AND role IN ('teacher', 'management') LIMIT 1");
    $stmt->execute([$userId]);
    $u = $stmt->fetch();
    if (!$u) {
        json_response(false, 'Staff user not found.', [], 404);
    }
    $pdo->prepare('UPDATE users SET is_active = ? WHERE id = ?')->execute([$active, $userId]);
    $lbl = $active ? 'Activated' : 'Deactivated';
    record_admin_audit($pdo, $adminId, 'STAFF_STATUS_TOGGLE', $u['role'], $userId, "$lbl {$u['role']} account ({$u['email']})");
    json_response(true, "$lbl account {$u['email']}.", ['is_active' => $active]);
}

if ($action === 'assign_subject') {
    $teacherId   = (int) ($_POST['teacher_id'] ?? 0);
    $courseId    = (int) ($_POST['course_id'] ?? 0);
    $semester    = (int) ($_POST['semester'] ?? 1);
    $subjectCode = strtoupper(clean_input($_POST['subject_code'] ?? ''));
    $subjectName = clean_input($_POST['subject_name'] ?? '');

    if ($teacherId <= 0 || $courseId <= 0 || $semester < 1 || $semester > 8 || $subjectCode === '' || $subjectName === '') {
        json_response(false, 'Please provide valid teacher, course, semester, subject code, and subject name.', [], 422);
    }

    $pdo->prepare(
        'INSERT INTO teacher_subjects (teacher_id, course_id, semester, subject_code, subject_name)
         VALUES (?, ?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE subject_name = VALUES(subject_name)'
    )->execute([$teacherId, $courseId, $semester, $subjectCode, $subjectName]);

    record_admin_audit($pdo, $adminId, 'TEACHER_SUBJECT_ASSIGNED', 'teacher', $teacherId, "Assigned $subjectCode ($subjectName) to teacher #$teacherId");
    json_response(true, "Assigned $subjectCode to faculty member.", ['subject_code' => $subjectCode], 201);
}

if ($action === 'create_staff') {
    $role        = clean_input($_POST['role'] ?? '');
    $fullName    = clean_input($_POST['full_name'] ?? '');
    $email       = strtolower(clean_input($_POST['email'] ?? ''));
    $designation = clean_input($_POST['designation'] ?? '');
    $deptId      = (int) ($_POST['department_id'] ?? 1);
    $password    = (string) ($_POST['password'] ?? '');

    $errors = [];
    if ($err = validate_enum_value($role, ['teacher', 'management'], 'staff role')) $errors['role'] = $err;
    if ($err = validate_required($fullName, 'Full name', 2, 120)) $errors['full_name'] = $err;
    if ($err = validate_email_addr($email)) $errors['email'] = $err;
    if ($err = validate_required($designation, 'Designation', 2, 100)) $errors['designation'] = $err;
    if ($err = validate_password_strength($password)) $errors['password'] = $err;

    if ($errors) {
        json_response(false, 'Please correct the highlighted staff fields.', ['errors' => $errors], 422);
    }

    try {
        $pdo->beginTransaction();

        $chk = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $chk->execute([$email]);
        if ($chk->fetch()) {
            $pdo->rollBack();
            json_response(false, 'An account with this email already exists.', ['errors' => ['email' => 'Email already in use.']], 409);
        }

        $hash = password_hash($password, PASSWORD_DEFAULT);
        $uIns = $pdo->prepare('INSERT INTO users (email, password_hash, role, is_active) VALUES (?, ?, ?, 1)');
        $uIns->execute([$email, $hash, $role]);
        $newUserId = (int) $pdo->lastInsertId();

        $empCode = ($role === 'teacher' ? 'TCH' : 'MGT') . date('Y') . strtoupper(bin2hex(random_bytes(2)));
        if ($role === 'teacher') {
            $pdo->prepare('INSERT INTO teachers (user_id, department_id, employee_code, full_name, designation) VALUES (?, ?, ?, ?, ?)')
                ->execute([$newUserId, max(1, $deptId), $empCode, $fullName, $designation]);
        } else {
            $pdo->prepare('INSERT INTO management_users (user_id, employee_code, full_name, designation) VALUES (?, ?, ?, ?)')
                ->execute([$newUserId, $empCode, $fullName, $designation]);
        }

        record_admin_audit($pdo, $adminId, 'STAFF_CREATED', $role, $newUserId, "Created $role account for $fullName ($email)");
        $pdo->commit();

        json_response(true, ucfirst($role) . " account created for $fullName ($empCode).", ['user_id' => $newUserId], 201);
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        app_log('ERROR', 'Staff creation failed: ' . $ex->getMessage());
        json_response(false, 'Unable to create staff account.', [], 500);
    }
}

json_response(false, 'Unsupported staff action.', [], 400);
