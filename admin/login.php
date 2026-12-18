<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/validators.php';

start_secure_session();

if (is_logged_in()) {
    header('Location: ' . app_url(role_dashboard_path(current_user_role())));
    exit;
}

$infoNotice = isset($_GET['logged_out']) ? 'Admin Head signed out securely.' : '';
$loginRes = handle_role_login(
    'admin',
    'admin_users',
    'admin/dashboard.php',
    'Invalid Admin Head email or password.',
    'This Admin Head account is disabled.'
);
$errors = $loginRes['errors'];
$email  = $loginRes['email'];
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Admin Head Sign In — <?= e(COLLEGE_SHORT) ?></title>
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
        <div class="small text-white-50">Administrative Control Center</div>
      </div>
    </div>

    <div class="my-4">
      <h1 class="text-white fw-semibold mb-3" style="font-size:2rem;">Admissions, Fee &amp; Leave Administration</h1>
      <p class="text-white-50 mb-4" style="max-width:460px;">
        Review student applications, issue official register numbers upon approval, monitor fee collections, and manage course fee structures.
      </p>
    </div>

    <div class="small text-white-50">Restricted to authorized college administrators.</div>
  </section>

  <section class="auth-form-panel">
    <div class="auth-card">
      <div class="mb-4">
        <h2 class="fs-4 mb-1">Admin Head Sign In</h2>
        <p class="text-muted small mb-0">Sign in with your Admin Head credentials.</p>
      </div>

      <?php if ($infoNotice !== ''): ?>
        <div class="alert alert-info small py-2 mb-3"><?= e($infoNotice) ?></div>
      <?php endif; ?>

      <div id="adminLoginError" class="form-error-summary <?= !empty($errors['general']) ? 'show' : '' ?>" role="alert">
        <?= !empty($errors['general']) ? e($errors['general']) : '' ?>
      </div>

      <form id="adminLoginForm" method="post" action="<?= e(app_url('admin/login.php')) ?>" novalidate>
        <?= csrf_field() ?>

        <div class="form-group-portal">
          <label class="form-label-portal" for="admEmail">Admin Email <span class="required-star">*</span></label>
          <input type="email" id="admEmail" name="email" class="form-control-portal <?= !empty($errors['email']) ? 'is-invalid' : '' ?>"
                 value="<?= e($email) ?>" autocomplete="email" data-rules="email" data-label="Admin email" required>
          <div id="admEmail_error" class="field-error <?= !empty($errors['email']) ? 'show' : '' ?>"><?= e($errors['email'] ?? '') ?></div>
        </div>

        <div class="form-group-portal">
          <label class="form-label-portal" for="admPw">Password <span class="required-star">*</span></label>
          <div class="password-wrap">
            <input type="password" id="admPw" name="password" class="form-control-portal <?= !empty($errors['password']) ? 'is-invalid' : '' ?>"
                   autocomplete="current-password" data-rules="required" data-label="Password" required>
            <button type="button" class="password-toggle-btn" aria-label="Show password"><i class="bi bi-eye"></i></button>
          </div>
          <div id="admPw_error" class="field-error <?= !empty($errors['password']) ? 'show' : '' ?>"><?= e($errors['password'] ?? '') ?></div>
        </div>

        <button type="submit" class="btn-portal btn-portal-secondary w-100 mt-2">
          <i class="bi bi-shield-lock"></i> Sign In to Admin Panel
        </button>
      </form>

      <div class="mt-4 pt-3 border-top text-center small">
        Switch portal:
        <a href="<?= e(app_url('login.php')) ?>" class="fw-semibold">Student</a> &bull;
        <a href="<?= e(app_url('teacher/login.php')) ?>" class="fw-semibold">Teacher</a> &bull;
        <a href="<?= e(app_url('management/login.php')) ?>" class="fw-semibold">Management</a>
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
  var form = document.getElementById('adminLoginForm');
  var summary = document.getElementById('adminLoginError');
  PortalValidators.attachValidation(form);
  form.addEventListener('submit', function (e) {
    if (!PortalValidators.validateContainer(form, summary)) e.preventDefault();
  });
});
</script>
</body>
</html>
