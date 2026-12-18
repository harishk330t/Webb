<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/validators.php';
require_once __DIR__ . '/includes/student_queries.php';

start_secure_session();
$pdo = get_db();

$type = strtolower(clean_input($_GET['type'] ?? 'student'));
$ref  = strtoupper(clean_input($_GET['ref'] ?? ''));
$sig  = strtoupper(clean_input($_GET['sig'] ?? ''));

if (!in_array($type, ['student', 'receipt', 'admission'], true)) {
    $type = 'student';
}

$result = null;
$sigValid = null;
$notFound = false;

if ($ref !== '') {
    if ($sig !== '') {
        $expected = portal_verify_signature($type, $ref);
        $sigValid = hash_equals($expected, $sig);
    }

    if ($type === 'student') {
        $stmt = $pdo->prepare(
            "SELECT s.register_no, s.first_name, s.last_name, s.admission_status,
                    c.name AS course_name, c.code AS course_code, d.name AS department_name,
                    u.is_active
             FROM students s
             INNER JOIN users u ON u.id = s.user_id
             LEFT JOIN courses c ON c.id = s.course_id
             LEFT JOIN departments d ON d.id = c.department_id
             WHERE s.register_no = ? LIMIT 1"
        );
        $stmt->execute([$ref]);
        $result = $stmt->fetch() ?: null;
    } elseif ($type === 'receipt') {
        $stmt = $pdo->prepare(
            "SELECT fp.receipt_no, fp.transaction_id, fp.amount, fp.payment_method, fp.payment_status, fp.paid_at,
                    s.first_name, s.last_name, s.register_no, c.name AS course_name, c.code AS course_code
             FROM fee_payments fp
             INNER JOIN students s ON s.id = fp.student_id
             INNER JOIN courses c ON c.id = fp.course_id
             WHERE fp.receipt_no = ? LIMIT 1"
        );
        $stmt->execute([$ref]);
        $result = $stmt->fetch() ?: null;
    } else {
        $stmt = $pdo->prepare(
            "SELECT a.application_no, a.full_name, a.academic_year, a.study_mode, a.status, a.created_at,
                    c.name AS course_name, c.code AS course_code, s.register_no
             FROM admissions a
             INNER JOIN courses c ON c.id = a.course_id
             INNER JOIN students s ON s.id = a.student_id
             WHERE a.application_no = ? LIMIT 1"
        );
        $stmt->execute([$ref]);
        $result = $stmt->fetch() ?: null;
    }

    if (!$result) {
        $notFound = true;
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Credential &amp; Receipt Verifier — <?= e(COLLEGE_SHORT) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" crossorigin="anonymous">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet" crossorigin="anonymous">
  <link href="<?= e(app_url('assets/css/tokens.css')) ?>" rel="stylesheet">
  <link href="<?= e(app_url('assets/css/components.css')) ?>" rel="stylesheet">
</head>
<body class="py-5 px-3">
  <main class="mx-auto" style="max-width:720px;">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
      <div class="d-flex align-items-center gap-2">
        <img src="<?= e(app_url('assets/img/logo.svg')) ?>" alt="Logo" style="width:36px;height:36px;">
        <div>
          <div class="fw-bold"><?= e(COLLEGE_NAME) ?></div>
          <div class="small text-muted">Public Credential &amp; Receipt Verification Portal</div>
        </div>
      </div>
      <a href="<?= e(app_url('login.php')) ?>" class="btn-portal btn-portal-outline btn-sm-portal">
        <i class="bi bi-box-arrow-in-right"></i> Portal Sign In
      </a>
    </div>

    <section class="portal-card mb-4">
      <h1 class="fs-5 fw-semibold mb-2">Verify Student ID, Receipt, or Application</h1>
      <p class="small text-muted mb-3">Enter a Register Number, Fee Receipt Number, or Application Number to confirm authenticity directly against university records.</p>

      <form method="get" class="row g-2 align-items-end">
        <div class="col-md-4">
          <label class="form-label-portal small mb-1" for="verType">Record Type</label>
          <select id="verType" name="type" class="form-select-portal">
            <option value="student" <?= $type === 'student' ? 'selected' : '' ?>>Student ID / Register No.</option>
            <option value="receipt" <?= $type === 'receipt' ? 'selected' : '' ?>>Fee Receipt No.</option>
            <option value="admission" <?= $type === 'admission' ? 'selected' : '' ?>>Admission Application No.</option>
          </select>
        </div>
        <div class="col-md-5">
          <label class="form-label-portal small mb-1" for="verRef">Reference Number</label>
          <input type="text" id="verRef" name="ref" class="form-control-portal"
                 value="<?= e($ref) ?>" placeholder="e.g. VIT2026CSE001 or RCPT-2026-00001" required>
        </div>
        <div class="col-md-3">
          <button type="submit" class="btn-portal btn-portal-primary w-100" style="min-height:44px;">
            <i class="bi bi-shield-check"></i> Verify
          </button>
        </div>
      </form>
    </section>

    <?php if ($notFound): ?>
      <section class="portal-card border-danger">
        <div class="d-flex align-items-center gap-3 text-danger">
          <i class="bi bi-x-octagon-fill fs-3"></i>
          <div>
            <div class="fw-semibold">No Matching Record Found</div>
            <div class="small text-muted">Reference <strong><?= e($ref) ?></strong> could not be verified in our registry.</div>
          </div>
        </div>
      </section>
    <?php elseif ($result): ?>
      <section class="portal-card">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 pb-3 mb-3 border-bottom">
          <div class="d-flex align-items-center gap-2">
            <i class="bi bi-patch-check-fill text-success fs-4"></i>
            <div>
              <div class="fw-semibold text-success">Authentic University Record</div>
              <div class="small text-muted">Reference: <strong><?= e($ref) ?></strong></div>
            </div>
          </div>
          <?php if ($sigValid === true): ?>
            <span class="status-badge badge-success"><i class="bi bi-lock-fill"></i> Signature Valid</span>
          <?php elseif ($sigValid === false): ?>
            <span class="status-badge badge-danger"><i class="bi bi-exclamation-triangle-fill"></i> Signature Mismatch</span>
          <?php else: ?>
            <span class="status-badge badge-info"><i class="bi bi-search"></i> Registry Lookup</span>
          <?php endif; ?>
        </div>

        <?php if ($type === 'student'): ?>
          <div class="row g-3 small">
            <div class="col-sm-6"><span class="text-muted d-block">Student Name</span><strong><?= e(trim($result['first_name'] . ' ' . $result['last_name'])) ?></strong></div>
            <div class="col-sm-6"><span class="text-muted d-block">Register No.</span><strong><?= e($result['register_no']) ?></strong></div>
            <div class="col-sm-6"><span class="text-muted d-block">Program</span><strong><?= e($result['course_name'] ?? '—') ?> (<?= e($result['course_code'] ?? '') ?>)</strong></div>
            <div class="col-sm-6"><span class="text-muted d-block">Department</span><strong><?= e($result['department_name'] ?? '—') ?></strong></div>
            <div class="col-sm-6"><span class="text-muted d-block">Admission Status</span><?= render_badge_html($result['admission_status']) ?></div>
            <div class="col-sm-6"><span class="text-muted d-block">Portal Account</span><strong><?= (int) $result['is_active'] === 1 ? 'Active' : 'Inactive' ?></strong></div>
          </div>
        <?php elseif ($type === 'receipt'): ?>
          <div class="row g-3 small">
            <div class="col-sm-6"><span class="text-muted d-block">Receipt No.</span><strong><?= e($result['receipt_no']) ?></strong></div>
            <div class="col-sm-6"><span class="text-muted d-block">Transaction ID</span><strong><?= e($result['transaction_id']) ?></strong></div>
            <div class="col-sm-6"><span class="text-muted d-block">Student</span><strong><?= e(trim($result['first_name'] . ' ' . $result['last_name'])) ?> (<?= e($result['register_no'] ?: 'Pending') ?>)</strong></div>
            <div class="col-sm-6"><span class="text-muted d-block">Course</span><strong><?= e($result['course_name']) ?> (<?= e($result['course_code']) ?>)</strong></div>
            <div class="col-sm-4"><span class="text-muted d-block">Amount</span><strong><?= e(format_inr($result['amount'])) ?></strong></div>
            <div class="col-sm-4"><span class="text-muted d-block">Paid On</span><strong><?= e(format_datetime($result['paid_at'])) ?></strong></div>
            <div class="col-sm-4"><span class="text-muted d-block">Status</span><?= render_badge_html($result['payment_status']) ?></div>
          </div>
        <?php else: ?>
          <div class="row g-3 small">
            <div class="col-sm-6"><span class="text-muted d-block">Application No.</span><strong><?= e($result['application_no']) ?></strong></div>
            <div class="col-sm-6"><span class="text-muted d-block">Applicant Name</span><strong><?= e($result['full_name']) ?></strong></div>
            <div class="col-sm-6"><span class="text-muted d-block">Program &amp; Mode</span><strong><?= e($result['course_name']) ?> (<?= e($result['study_mode'] ?? 'Full-Time') ?>)</strong></div>
            <div class="col-sm-6"><span class="text-muted d-block">Status</span><?= render_badge_html($result['status']) ?></div>
            <div class="col-sm-6"><span class="text-muted d-block">Academic Year</span><strong><?= e($result['academic_year']) ?></strong></div>
            <div class="col-sm-6"><span class="text-muted d-block">Assigned Register No.</span><strong><?= e($result['register_no'] ?: 'Pending') ?></strong></div>
          </div>
        <?php endif; ?>
      </section>
    <?php endif; ?>
  </main>
</body>
</html>
