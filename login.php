<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/validators.php';

start_secure_session();

if (is_logged_in()) {
    header('Location: ' . app_url(role_dashboard_path(current_user_role())));
    exit;
}

$infoNotice = isset($_GET['timeout']) ? 'Your session timed out due to inactivity. Please sign in again.' : '';
if (isset($_GET['logged_out'])) {
    $infoNotice = 'You have been signed out securely.';
}

$loginRes = handle_role_login(
    'student',
    'students',
    'student/dashboard.php',
    'Invalid email or password. Please verify your credentials and try again.',
    'Your account has been deactivated. Contact the college administration office.'
);
$errors = $loginRes['errors'];
$email  = $loginRes['email'];
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Student Sign In — <?= e(COLLEGE_SHORT) ?></title>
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
      <h1 class="text-white fw-semibold mb-3" style="font-size:2rem;">Unified Campus Portal for Every Student Service</h1>
      <p class="text-white-50 mb-4" style="max-width:480px;">
        Apply for admission, pay semester fees with instant receipts, submit leave requests, and track every update in real time.
      </p>
      <div class="d-flex flex-column gap-2 small text-white-50">
        <div><i class="bi bi-check-circle-fill text-info me-2"></i> Real-time Admission &amp; Register No. tracking</div>
        <div><i class="bi bi-check-circle-fill text-info me-2"></i> Secure fee ledger &amp; downloadable PDF receipts</div>
        <div><i class="bi bi-check-circle-fill text-info me-2"></i> Digital leave requests with instant status alerts</div>
      </div>
    </div>

    <div class="small text-white-50">
      <?= e(COLLEGE_ADDRESS) ?> &bull; <?= e(COLLEGE_PHONE) ?>
    </div>
  </section>

  <section class="auth-form-panel">
    <div class="auth-card">
      <div class="mb-4">
        <h2 class="fs-4 mb-1">Student Sign In</h2>
        <p class="text-muted small mb-0">Enter your registered student email and password.</p>
      </div>

      <?php if ($infoNotice !== ''): ?>
        <div class="alert alert-info small py-2 mb-3" role="status">
          <i class="bi bi-info-circle me-1"></i> <?= e($infoNotice) ?>
        </div>
      <?php endif; ?>

      <div id="loginSummaryError" class="form-error-summary <?= !empty($errors['general']) ? 'show' : '' ?>" role="alert">
        <?= !empty($errors['general']) ? e($errors['general']) : '' ?>
      </div>

      <form id="studentLoginForm" method="post" action="<?= e(app_url('login.php')) ?>" novalidate>
        <?= csrf_field() ?>

        <div class="form-group-portal">
          <label class="form-label-portal" for="loginEmail">Email Address <span class="required-star">*</span></label>
          <input type="email"
                 id="loginEmail"
                 name="email"
                 class="form-control-portal <?= !empty($errors['email']) ? 'is-invalid' : '' ?>"
                 value="<?= e($email) ?>"
                 autocomplete="email"
                 data-rules="email"
                 data-label="Email address"
                 required>
          <div id="loginEmail_error" class="field-error <?= !empty($errors['email']) ? 'show' : '' ?>"><?= e($errors['email'] ?? '') ?></div>
        </div>

        <div class="form-group-portal">
          <label class="form-label-portal" for="loginPassword">Password <span class="required-star">*</span></label>
          <div class="password-wrap">
            <input type="password"
                   id="loginPassword"
                   name="password"
                   class="form-control-portal <?= !empty($errors['password']) ? 'is-invalid' : '' ?>"
                   autocomplete="current-password"
                   data-rules="required"
                   data-label="Password"
                   required>
            <button type="button" class="password-toggle-btn" aria-label="Show password">
              <i class="bi bi-eye"></i>
            </button>
          </div>
          <div id="loginPassword_error" class="field-error <?= !empty($errors['password']) ? 'show' : '' ?>"><?= e($errors['password'] ?? '') ?></div>
        </div>

        <button type="submit" class="btn-portal btn-portal-primary w-100 mt-2">
          <i class="bi bi-box-arrow-in-right"></i> Sign In to Student Portal
        </button>
      </form>

      <div class="mt-4 pt-3 border-top d-flex flex-column gap-2 text-center small">
        <div>New applicant? <a href="<?= e(app_url('register.php')) ?>" class="fw-semibold">Create a Student Account</a></div>
        <div>
          <a href="<?= e(app_url('teacher/login.php')) ?>" class="text-muted">Teacher</a>
          &bull;
          <a href="<?= e(app_url('management/login.php')) ?>" class="text-muted">Management</a>
          &bull;
          <a href="<?= e(app_url('admin/login.php')) ?>" class="text-muted">Admin Head</a>
        </div>
        <div>
          <a href="<?= e(app_url('verify.php')) ?>" class="text-muted">Verify ID / Receipt</a>
          &bull;
          <a href="<?= e(app_url('styleguide.php')) ?>" class="text-muted">UI Style Guide</a>
        </div>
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
  var form = document.getElementById('studentLoginForm');
  var summary = document.getElementById('loginSummaryError');
  PortalValidators.attachValidation(form);
  form.addEventListener('submit', function (e) {
    if (!PortalValidators.validateContainer(form, summary)) {
      e.preventDefault();
    }
  });
});
</script>
</body>
</html>
