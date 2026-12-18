<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/validators.php';

start_secure_session();

if (is_logged_in()) {
    header('Location: ' . app_url(current_user_role() === 'admin' ? 'admin/dashboard.php' : 'student/dashboard.php'));
    exit;
}

$errors = [];
$old = [
    'first_name' => '',
    'last_name'  => '',
    'email'      => '',
    'mobile'     => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_or_fail();

    $old['first_name'] = clean_input($_POST['first_name'] ?? '');
    $old['last_name']  = clean_input($_POST['last_name'] ?? '');
    $old['email']      = strtolower(clean_input($_POST['email'] ?? ''));
    $old['mobile']     = clean_input($_POST['mobile'] ?? '');
    $password          = (string) ($_POST['password'] ?? '');
    $confirmPassword   = (string) ($_POST['confirm_password'] ?? '');

    if ($err = validate_required($old['first_name'], 'First name', 2, 80)) {
        $errors['first_name'] = $err;
    }
    if ($err = validate_required($old['last_name'], 'Last name', 1, 80)) {
        $errors['last_name'] = $err;
    }
    if ($err = validate_email_addr($old['email'])) {
        $errors['email'] = $err;
    }
    if ($err = validate_mobile_in($old['mobile'], 'Mobile number')) {
        $errors['mobile'] = $err;
    }
    if ($err = validate_password_strength($password)) {
        $errors['password'] = $err;
    }
    if ($password !== $confirmPassword) {
        $errors['confirm_password'] = 'Confirm password does not match.';
    }

    if (!$errors) {
        try {
            $pdo = get_db();
            $checkStmt = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
            $checkStmt->execute([$old['email']]);
            if ($checkStmt->fetch()) {
                $errors['email'] = 'An account with this email address already exists.';
            } else {
                $pdo->beginTransaction();
                $hash = password_hash($password, PASSWORD_DEFAULT);

                $uStmt = $pdo->prepare(
                    "INSERT INTO users (email, password_hash, role, is_active) VALUES (?, ?, 'student', 1)"
                );
                $uStmt->execute([$old['email'], $hash]);
                $userId = (int) $pdo->lastInsertId();

                $sStmt = $pdo->prepare(
                    "INSERT INTO students (user_id, first_name, last_name, admission_status) VALUES (?, ?, ?, 'Not Applied')"
                );
                $sStmt->execute([$userId, $old['first_name'], $old['last_name']]);
                $studentId = (int) $pdo->lastInsertId();

                $pStmt = $pdo->prepare(
                    'INSERT INTO student_profiles (student_id, mobile) VALUES (?, ?)'
                );
                $pStmt->execute([$studentId, $old['mobile']]);

                add_notification(
                    $pdo,
                    $userId,
                    'Welcome to ' . COLLEGE_SHORT,
                    'Your student portal account is ready. Complete your admission form to get started.',
                    'info',
                    'student/admission.php'
                );

                $pdo->commit();

                establish_user_session(
                    ['id' => $userId, 'email' => $old['email'], 'role' => 'student'],
                    ['id' => $studentId, 'first_name' => $old['first_name'], 'last_name' => $old['last_name'], 'register_no' => null]
                );

                header('Location: ' . app_url('student/dashboard.php?welcome=1'));
                exit;
            }
        } catch (Throwable $ex) {
            if (isset($pdo) && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            app_log('ERROR', 'Student registration failed: ' . $ex->getMessage());
            $errors['general'] = 'Could not create your account right now. Please try again.';
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Student Registration — <?= e(COLLEGE_SHORT) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" crossorigin="anonymous">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet" crossorigin="anonymous">
  <link href="<?= e(app_url('assets/css/tokens.css')) ?>" rel="stylesheet">
  <link href="<?= e(app_url('assets/css/components.css')) ?>" rel="stylesheet">
</head>
<body>
<div class="auth-split">
  <section class="auth-brand-panel">
    <div class="d-flex align-items-center gap-3">
      <img src="<?= e(app_url('assets/img/logo.svg')) ?>" alt="<?= e(COLLEGE_SHORT) ?> Logo" width="44" height="44">
      <div>
        <div class="fw-semibold fs-5"><?= e(COLLEGE_NAME) ?></div>
        <div class="small text-white-50"><?= e(COLLEGE_TAGLINE) ?></div>
      </div>
    </div>

    <div class="my-4">
      <h1 class="text-white fw-semibold mb-3" style="font-size:2rem;">Create Your Student Account</h1>
      <p class="text-white-50 mb-4" style="max-width:480px;">
        Register once to submit your online admission application, monitor verification updates, manage fees, and apply for leave.
      </p>
      <div class="small text-white-50">
        <div><i class="bi bi-shield-check text-info me-2"></i> Password encrypted securely on server</div>
        <div><i class="bi bi-lightning-charge text-info me-2"></i> Instant access to admission wizard after signup</div>
      </div>
    </div>

    <div class="small text-white-50">
      Need assistance? Email <?= e(COLLEGE_EMAIL) ?>
    </div>
  </section>

  <section class="auth-form-panel">
    <div class="auth-card" style="max-width:520px;">
      <div class="mb-4">
        <h2 class="fs-4 mb-1">Student Registration</h2>
        <p class="text-muted small mb-0">Fields marked with <span class="required-star">*</span> are mandatory.</p>
      </div>

      <div id="regSummaryError" class="form-error-summary <?= !empty($errors['general']) ? 'show' : '' ?>" role="alert">
        <?= !empty($errors['general']) ? e($errors['general']) : '' ?>
      </div>

      <form id="studentRegisterForm" method="post" action="<?= e(app_url('register.php')) ?>" novalidate>
        <?= csrf_field() ?>

        <div class="row g-3">
          <div class="col-sm-6">
            <div class="form-group-portal mb-0">
              <label class="form-label-portal" for="regFirstName">First Name <span class="required-star">*</span></label>
              <input type="text"
                     id="regFirstName"
                     name="first_name"
                     class="form-control-portal <?= !empty($errors['first_name']) ? 'is-invalid' : '' ?>"
                     value="<?= e($old['first_name']) ?>"
                     autocomplete="given-name"
                     data-rules="required|minlen:2"
                     data-label="First name"
                     required>
              <div id="regFirstName_error" class="field-error <?= !empty($errors['first_name']) ? 'show' : '' ?>"><?= e($errors['first_name'] ?? '') ?></div>
            </div>
          </div>

          <div class="col-sm-6">
            <div class="form-group-portal mb-0">
              <label class="form-label-portal" for="regLastName">Last Name <span class="required-star">*</span></label>
              <input type="text"
                     id="regLastName"
                     name="last_name"
                     class="form-control-portal <?= !empty($errors['last_name']) ? 'is-invalid' : '' ?>"
                     value="<?= e($old['last_name']) ?>"
                     autocomplete="family-name"
                     data-rules="required"
                     data-label="Last name"
                     required>
              <div id="regLastName_error" class="field-error <?= !empty($errors['last_name']) ? 'show' : '' ?>"><?= e($errors['last_name'] ?? '') ?></div>
            </div>
          </div>
        </div>

        <div class="form-group-portal mt-3">
          <label class="form-label-portal" for="regEmail">Email Address <span class="required-star">*</span></label>
          <input type="email"
                 id="regEmail"
                 name="email"
                 class="form-control-portal <?= !empty($errors['email']) ? 'is-invalid' : '' ?>"
                 value="<?= e($old['email']) ?>"
                 autocomplete="email"
                 data-rules="email"
                 data-label="Email address"
                 required>
          <div id="regEmail_error" class="field-error <?= !empty($errors['email']) ? 'show' : '' ?>"><?= e($errors['email'] ?? '') ?></div>
        </div>

        <div class="form-group-portal">
          <label class="form-label-portal" for="regMobile">Mobile Number <span class="required-star">*</span></label>
          <input type="tel"
                 id="regMobile"
                 name="mobile"
                 inputmode="numeric"
                 pattern="[6-9][0-9]{9}"
                 maxlength="10"
                 class="form-control-portal <?= !empty($errors['mobile']) ? 'is-invalid' : '' ?>"
                 value="<?= e($old['mobile']) ?>"
                 autocomplete="tel"
                 data-rules="mobile"
                 data-label="Mobile number"
                 required>
          <span class="form-help">10-digit Indian mobile number starting with 6–9.</span>
          <div id="regMobile_error" class="field-error <?= !empty($errors['mobile']) ? 'show' : '' ?>"><?= e($errors['mobile'] ?? '') ?></div>
        </div>

        <div class="form-group-portal">
          <label class="form-label-portal" for="regPassword">Password <span class="required-star">*</span></label>
          <div class="password-wrap">
            <input type="password"
                   id="regPassword"
                   name="password"
                   class="form-control-portal <?= !empty($errors['password']) ? 'is-invalid' : '' ?>"
                   autocomplete="new-password"
                   data-rules="password"
                   data-label="Password"
                   required>
            <button type="button" class="password-toggle-btn" aria-label="Show password">
              <i class="bi bi-eye"></i>
            </button>
          </div>
          <span id="passwordStrengthHint" class="form-help">Use at least 8 characters with letters and numbers.</span>
          <div id="regPassword_error" class="field-error <?= !empty($errors['password']) ? 'show' : '' ?>"><?= e($errors['password'] ?? '') ?></div>
        </div>

        <div class="form-group-portal">
          <label class="form-label-portal" for="regConfirmPassword">Confirm Password <span class="required-star">*</span></label>
          <div class="password-wrap">
            <input type="password"
                   id="regConfirmPassword"
                   name="confirm_password"
                   class="form-control-portal <?= !empty($errors['confirm_password']) ? 'is-invalid' : '' ?>"
                   autocomplete="new-password"
                   data-rules="required|match:regPassword"
                   data-label="Confirm password"
                   required>
            <button type="button" class="password-toggle-btn" aria-label="Show password">
              <i class="bi bi-eye"></i>
            </button>
          </div>
          <div id="regConfirmPassword_error" class="field-error <?= !empty($errors['confirm_password']) ? 'show' : '' ?>"><?= e($errors['confirm_password'] ?? '') ?></div>
        </div>

        <button type="submit" class="btn-portal btn-portal-primary w-100 mt-2">
          <i class="bi bi-person-plus"></i> Create Student Account
        </button>
      </form>

      <div class="mt-4 pt-3 border-top text-center small">
        Already registered? <a href="<?= e(app_url('login.php')) ?>" class="fw-semibold">Sign In</a>
      </div>
    </div>
  </section>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js" crossorigin="anonymous"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
<script src="<?= e(app_url('assets/js/ui.js')) ?>"></script>
<script src="<?= e(app_url('assets/js/validators.js')) ?>"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
  var form = document.getElementById('studentRegisterForm');
  var summary = document.getElementById('regSummaryError');
  var pwInput = document.getElementById('regPassword');
  var hint = document.getElementById('passwordStrengthHint');

  PortalValidators.attachValidation(form);

  pwInput.addEventListener('input', function () {
    var v = pwInput.value;
    if (!v) {
      hint.textContent = 'Use at least 8 characters with letters and numbers.';
      hint.className = 'form-help';
      return;
    }
    var score = (v.length >= 8 ? 1 : 0) + (/[A-Za-z]/.test(v) ? 1 : 0) + (/\d/.test(v) ? 1 : 0) + (/[^A-Za-z0-9]/.test(v) || v.length >= 12 ? 1 : 0);
    if (score <= 2) {
      hint.textContent = 'Strength: Weak — add more characters and numbers.';
      hint.className = 'form-help text-danger';
    } else if (score === 3) {
      hint.textContent = 'Strength: Good — meets requirements.';
      hint.className = 'form-help text-warning';
    } else {
      hint.textContent = 'Strength: Strong password.';
      hint.className = 'form-help text-success';
    }
  });

  form.addEventListener('submit', function (e) {
    if (!PortalValidators.validateContainer(form, summary)) {
      e.preventDefault();
    }
  });
});
</script>
</body>
</html>
