<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/student_queries.php';

require_student();

$pdo = get_db();
$studentId = (int) current_student_id();
$userId = (int) current_user_id();

$ctx = fetch_student_context($pdo, $studentId, $userId);
$student = $ctx['student'];
$unreadCount = $ctx['unread_count'];

$profStmt = $pdo->prepare('SELECT * FROM student_profiles WHERE student_id = ? LIMIT 1');
$profStmt->execute([$studentId]);
$profile = $profStmt->fetch() ?: [];

$admission = get_student_admission($pdo, $studentId);
$isApproved = $student['admission_status'] === 'Approved' && !empty($student['register_no']);

$regNo = (string) ($student['register_no'] ?? '');
$sig = $isApproved ? portal_verify_signature('student', $regNo) : '';
$verifyUrl = $isApproved
    ? app_url('verify.php?type=student&ref=' . rawurlencode($regNo) . '&sig=' . rawurlencode($sig))
    : '';
$initials = strtoupper(substr((string) $student['first_name'], 0, 1) . substr((string) $student['last_name'], 0, 1));

$pageTitle = 'Digital Student ID Card';
$activeNav = 'id_card';
$portalMode = 'student';
$breadcrumbs = [
    ['label' => 'Dashboard', 'url' => app_url('student/dashboard.php')],
    ['label' => 'Digital ID Card', 'url' => null],
];
require __DIR__ . '/../layout/header.php';
?>

<style>
  .id-card-stage { perspective: 1200px; max-width: 440px; margin: 0 auto; }
  .id-card-flipper { position: relative; transition: transform 0.6s cubic-bezier(.4,.2,.2,1); transform-style: preserve-3d; min-height: 278px; }
  .id-card-flipper.flipped { transform: rotateY(180deg); }
  .id-card-face {
    position: absolute; inset: 0; backface-visibility: hidden; -webkit-backface-visibility: hidden;
    border-radius: 16px; overflow: hidden; box-shadow: 0 18px 36px rgba(11, 31, 58, 0.22);
    border: 1px solid rgba(255,255,255,0.18);
  }
  .id-card-front {
    background: linear-gradient(135deg, #0B1F3A 0%, #15345E 58%, #0F766E 100%);
    color: #fff; padding: 20px; display: flex; flex-direction: column; justify-content: space-between;
  }
  .id-card-back {
    background: #FFFFFF; color: #1E293B; transform: rotateY(180deg);
    padding: 20px; display: flex; flex-direction: column; justify-content: space-between;
    border: 1px solid #CBD5E1;
  }
  .id-avatar {
    width: 68px; height: 68px; border-radius: 14px;
    background: rgba(255,255,255,0.14); border: 2px solid rgba(255,255,255,0.35);
    display: flex; align-items: center; justify-content: center;
    font-size: 1.5rem; font-weight: 700; letter-spacing: 1px; color: #fff; flex-shrink: 0;
  }
  @media print {
    .id-card-flipper { transform: none !important; min-height: auto; display: flex; flex-direction: column; gap: 18px; }
    .id-card-face { position: relative !important; transform: none !important; box-shadow: none !important; page-break-inside: avoid; }
  }
</style>

<div class="page-header no-print">
  <div>
    <h1 class="page-title">Digital Smart ID &amp; Bonafide</h1>
    <p class="page-subtitle">Your cryptographically verifiable student identity card and official enrollment certificate.</p>
  </div>
  <?php if ($isApproved): ?>
    <div class="d-flex flex-wrap gap-2">
      <button type="button" id="flipIdCardBtn" class="btn-portal btn-portal-outline">
        <i class="bi bi-arrow-repeat"></i> Flip Card
      </button>
      <button type="button" onclick="window.print()" class="btn-portal btn-portal-outline">
        <i class="bi bi-printer"></i> Print Card
      </button>
      <a href="<?= e(app_url('student/bonafide_pdf.php')) ?>" class="btn-portal btn-portal-primary">
        <i class="bi bi-file-earmark-pdf"></i> Bonafide Certificate (PDF)
      </a>
    </div>
  <?php endif; ?>
</div>

<?php if (!$isApproved): ?>
  <section class="portal-card">
    <div class="empty-state">
      <i class="bi bi-person-badge"></i>
      <div class="fw-semibold">Digital ID Card Locked Until Admission Approval</div>
      <div class="small text-muted mb-3">
        Your current admission status is <strong><?= e($student['admission_status']) ?></strong>.
        Once approved by administration and assigned a Register Number, your Smart ID Card and Bonafide PDF unlock automatically.
      </div>
      <a href="<?= e(app_url('student/status.php')) ?>" class="btn-portal btn-portal-primary">Check Admission Status</a>
    </div>
  </section>
<?php else: ?>
  <div class="row g-4 align-items-center">
    <div class="col-lg-6">
      <div class="id-card-stage">
        <div id="idCardFlipper" class="id-card-flipper">
          <!-- Front -->
          <div class="id-card-face id-card-front">
            <div class="d-flex justify-content-between align-items-center">
              <div class="d-flex align-items-center gap-2">
                <img src="<?= e(app_url('assets/img/logo.svg')) ?>" alt="Logo" style="width:30px;height:30px;background:#fff;border-radius:6px;padding:3px;">
                <div>
                  <div class="fw-bold" style="font-size:13px;letter-spacing:.4px;"><?= e(COLLEGE_NAME) ?></div>
                  <div style="font-size:10px;opacity:.8;"><?= e(COLLEGE_TAGLINE) ?></div>
                </div>
              </div>
              <span class="badge rounded-pill" style="background:rgba(16,185,129,0.22);border:1px solid rgba(16,185,129,0.5);color:#A7F3D0;font-size:10px;">
                ACTIVE ENROLLED
              </span>
            </div>

            <div class="d-flex align-items-center gap-3 my-3">
              <div class="id-avatar"><?= e($initials) ?></div>
              <div>
                <div class="fw-bold fs-5 lh-sm"><?= e(trim($student['first_name'] . ' ' . $student['last_name'])) ?></div>
                <div class="mt-1" style="font-size:12px;color:#CBD5E1;">
                  Reg. No: <strong class="text-white"><?= e($regNo) ?></strong>
                </div>
                <div style="font-size:12px;color:#CBD5E1;"><?= e($student['course_name'] ?? '') ?></div>
              </div>
            </div>

            <div class="d-flex justify-content-between align-items-end pt-2" style="border-top:1px solid rgba(255,255,255,0.16);font-size:11px;">
              <div>
                <div style="opacity:.7;">Department</div>
                <div class="fw-semibold"><?= e($student['department_name'] ?? 'Engineering') ?></div>
              </div>
              <div class="text-end">
                <div style="opacity:.7;">Mode / Academic Year</div>
                <div class="fw-semibold"><?= e($admission['study_mode'] ?? 'Full-Time') ?> &bull; <?= e(CURRENT_ACADEMIC_YEAR) ?></div>
              </div>
            </div>
          </div>

          <!-- Back -->
          <div class="id-card-face id-card-back">
            <div class="d-flex justify-content-between align-items-start gap-3">
              <div class="small" style="font-size:12px;">
                <div class="fw-bold text-uppercase text-primary mb-1" style="font-size:11px;letter-spacing:.5px;">Verification &amp; Emergency Info</div>
                <div><span class="text-muted">DOB:</span> <strong><?= e(format_date($profile['dob'] ?? null)) ?></strong></div>
                <div><span class="text-muted">Mobile:</span> <strong><?= e($profile['mobile'] ?: '—') ?></strong></div>
                <div><span class="text-muted">Guardian:</span> <strong><?= e($profile['guardian_name'] ?: '—') ?></strong></div>
                <div><span class="text-muted">Emergency:</span> <strong><?= e($profile['guardian_mobile'] ?: '—') ?></strong></div>
                <div class="mt-2"><span class="text-muted">Signature:</span> <code><?= e($sig) ?></code></div>
              </div>
              <div class="text-center flex-shrink-0">
                <?= render_verification_matrix_svg($regNo . '|' . $sig, 92) ?>
                <div class="text-muted mt-1" style="font-size:10px;">Scan / Verify ID</div>
              </div>
            </div>

            <div class="pt-2 border-top d-flex justify-content-between align-items-center" style="font-size:11px;">
              <span class="text-muted"><?= e(COLLEGE_ADDRESS) ?></span>
              <a href="<?= e($verifyUrl) ?>" target="_blank" rel="noopener" class="fw-semibold text-decoration-none">Verify Online &rarr;</a>
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="col-lg-6 no-print">
      <section class="portal-card">
        <div class="portal-card-header">
          <h2 class="portal-card-title">Instant Credential Verification</h2>
          <span class="status-badge badge-success"><i class="bi bi-patch-check-fill"></i> HMAC Signed</span>
        </div>
        <p class="small text-muted">
          Your ID card carries a tamper-evident signature (<code><?= e($sig) ?></code>). Campus security, recruiters, or banks can verify your enrollment status or Bonafide Certificate at any time using the public verifier.
        </p>
        <div class="p-3 rounded-3 bg-light border small mb-3">
          <div class="text-muted mb-1">Public Verification Link</div>
          <code class="d-block text-break"><?= e($verifyUrl) ?></code>
        </div>
        <div class="d-flex flex-wrap gap-2">
          <a href="<?= e($verifyUrl) ?>" target="_blank" rel="noopener" class="btn-portal btn-portal-teal btn-sm-portal">
            <i class="bi bi-shield-check"></i> Open Public Verifier
          </a>
          <a href="<?= e(app_url('student/bonafide_pdf.php')) ?>" class="btn-portal btn-portal-outline btn-sm-portal">
            <i class="bi bi-download"></i> Download Bonafide PDF
          </a>
        </div>
      </section>
    </div>
  </div>
<?php endif; ?>

<?php require __DIR__ . '/../layout/footer.php'; ?>
<?php if ($isApproved): ?>
<script>
$(function () {
  $('#flipIdCardBtn').on('click', function () {
    $('#idCardFlipper').toggleClass('flipped');
  });
});
</script>
<?php endif; ?>
