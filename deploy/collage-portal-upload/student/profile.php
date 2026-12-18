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

$courseId = $student['course_id'] !== null ? (int) $student['course_id'] : null;
$feeSummary = get_student_fee_summary($pdo, $studentId, $courseId);

$profStmt = $pdo->prepare('SELECT * FROM student_profiles WHERE student_id = ? LIMIT 1');
$profStmt->execute([$studentId]);
$profile = $profStmt->fetch() ?: [];

$pageTitle = 'My Profile';
$activeNav = 'profile';
$portalMode = 'student';
$breadcrumbs = [
    ['label' => 'Dashboard', 'url' => app_url('student/dashboard.php')],
    ['label' => 'My Profile', 'url' => null],
];
require __DIR__ . '/../layout/header.php';
?>

<div class="page-header">
  <div>
    <h1 class="page-title">Student Profile</h1>
    <p class="page-subtitle">View your personal, academic, and contact records. Contact details can be edited directly.</p>
  </div>
  <div class="d-flex gap-2">
    <button type="button" id="editProfileToggleBtn" class="btn-portal btn-portal-primary">
      <i class="bi bi-pencil-square"></i> Edit Contact Details
    </button>
    <a href="<?= e(app_url('student/change_password.php')) ?>" class="btn-portal btn-portal-outline">
      <i class="bi bi-shield-lock"></i> Change Password
    </a>
  </div>
</div>

<div class="row g-4">
  <!-- Personal & Academic (Locked / Managed by Administration) -->
  <div class="col-lg-6">
    <section class="portal-card mb-4">
      <div class="portal-card-header">
        <h2 class="portal-card-title">Personal Information</h2>
        <span class="small text-muted" title="Managed by administration"><i class="bi bi-lock-fill"></i> Verified Record</span>
      </div>
      <div class="row g-3 small">
        <div class="col-sm-6">
          <div class="text-muted">Full Name</div>
          <div class="fw-semibold text-dark fs-6"><?= e(trim($student['first_name'] . ' ' . $student['last_name'])) ?></div>
        </div>
        <div class="col-sm-6">
          <div class="text-muted">Email Address <i class="bi bi-lock-fill text-muted" title="Managed by administration"></i></div>
          <div class="fw-medium text-dark"><?= e($student['email']) ?></div>
        </div>
        <div class="col-sm-6">
          <div class="text-muted">Date of Birth</div>
          <div class="fw-medium text-dark"><?= e(format_date($profile['dob'] ?? null)) ?></div>
        </div>
        <div class="col-sm-6">
          <div class="text-muted">Gender</div>
          <div class="fw-medium text-dark"><?= e($profile['gender'] ?? '—') ?></div>
        </div>
        <div class="col-12">
          <div class="text-muted">Parent / Guardian</div>
          <div class="fw-medium text-dark"><?= e($profile['guardian_name'] ?: '—') ?></div>
        </div>
      </div>
    </section>

    <section class="portal-card">
      <div class="portal-card-header">
        <h2 class="portal-card-title">Academic &amp; Fee Allocation</h2>
        <span class="small text-muted" data-bs-toggle="tooltip" title="Managed by administration">
          <i class="bi bi-lock-fill"></i> Managed by administration
        </span>
      </div>
      <div class="row g-3">
        <div class="col-sm-6">
          <label class="form-label-portal" for="profRegNo">Register Number <i class="bi bi-lock-fill text-muted" title="Managed by administration"></i></label>
          <input type="text" id="profRegNo" class="form-control-portal form-control-locked" value="<?= e($student['register_no'] ?: 'Pending Approval') ?>" readonly title="Managed by administration">
        </div>
        <div class="col-sm-6">
          <label class="form-label-portal" for="profAdmStatus">Admission Status <i class="bi bi-lock-fill text-muted" title="Managed by administration"></i></label>
          <input type="text" id="profAdmStatus" class="form-control-portal form-control-locked" value="<?= e($student['admission_status']) ?>" readonly title="Managed by administration">
        </div>
        <div class="col-12">
          <label class="form-label-portal" for="profCourse">Course &amp; Department <i class="bi bi-lock-fill text-muted" title="Managed by administration"></i></label>
          <input type="text" id="profCourse" class="form-control-portal form-control-locked" value="<?= e($student['course_name'] ? ($student['course_name'] . ' — ' . $student['department_name']) : 'Not assigned yet') ?>" readonly title="Managed by administration">
        </div>
        <div class="col-sm-6">
          <label class="form-label-portal" for="profTotalFee">Annual Fee <i class="bi bi-lock-fill text-muted" title="Managed by administration"></i></label>
          <input type="text" id="profTotalFee" class="form-control-portal form-control-locked" value="<?= e(format_inr($feeSummary['total_fee'])) ?>" readonly title="Managed by administration">
        </div>
        <div class="col-sm-6">
          <label class="form-label-portal" for="profPendingFee">Pending Balance <i class="bi bi-lock-fill text-muted" title="Managed by administration"></i></label>
          <input type="text" id="profPendingFee" class="form-control-portal form-control-locked" value="<?= e(format_inr($feeSummary['pending_fee'])) ?>" readonly title="Managed by administration">
        </div>
      </div>
    </section>
  </div>

  <!-- Contact Information (View + In-Place Edit Mode) -->
  <div class="col-lg-6">
    <section class="portal-card h-100">
      <div class="portal-card-header">
        <h2 class="portal-card-title">Contact &amp; Address Details</h2>
        <span id="contactModeBadge" class="status-badge badge-neutral"><i class="bi bi-eye"></i> View Mode</span>
      </div>

      <!-- View Mode -->
      <div id="profileViewMode" class="row g-3 small">
        <div class="col-sm-6">
          <div class="text-muted">Student Mobile</div>
          <div class="fw-semibold text-dark" id="viewMobile"><?= e($profile['mobile'] ?: '—') ?></div>
        </div>
        <div class="col-sm-6">
          <div class="text-muted">Guardian Mobile</div>
          <div class="fw-semibold text-dark" id="viewGuardianMobile"><?= e($profile['guardian_mobile'] ?: '—') ?></div>
        </div>
        <div class="col-12">
          <div class="text-muted">Address Line</div>
          <div class="fw-semibold text-dark" id="viewAddressLine"><?= e($profile['address_line'] ?: '—') ?></div>
        </div>
        <div class="col-sm-4">
          <div class="text-muted">City</div>
          <div class="fw-semibold text-dark" id="viewCity"><?= e($profile['city'] ?: '—') ?></div>
        </div>
        <div class="col-sm-4">
          <div class="text-muted">State</div>
          <div class="fw-semibold text-dark" id="viewState"><?= e($profile['state'] ?: '—') ?></div>
        </div>
        <div class="col-sm-4">
          <div class="text-muted">PIN Code</div>
          <div class="fw-semibold text-dark" id="viewPinCode"><?= e($profile['pin_code'] ?: '—') ?></div>
        </div>
      </div>

      <!-- Edit Mode -->
      <div id="profileEditMode" class="d-none">
        <div id="profSummaryError" class="form-error-summary" role="alert"></div>
        <form id="profileUpdateForm" novalidate>
          <?= csrf_field() ?>

          <div class="row g-3">
            <div class="col-sm-6">
              <div class="form-group-portal mb-0">
                <label class="form-label-portal" for="edMobile">Student Mobile <span class="required-star">*</span></label>
                <input type="tel" id="edMobile" name="mobile" inputmode="numeric" maxlength="10" class="form-control-portal"
                       value="<?= e($profile['mobile'] ?? '') ?>" data-rules="mobile" data-label="Mobile number" required>
                <div id="edMobile_error" class="field-error"></div>
              </div>
            </div>
            <div class="col-sm-6">
              <div class="form-group-portal mb-0">
                <label class="form-label-portal" for="edGuardianMobile">Guardian Mobile</label>
                <input type="tel" id="edGuardianMobile" name="guardian_mobile" inputmode="numeric" maxlength="10" class="form-control-portal"
                       value="<?= e($profile['guardian_mobile'] ?? '') ?>" data-label="Guardian mobile">
                <div id="edGuardianMobile_error" class="field-error"></div>
              </div>
            </div>
            <div class="col-12">
              <div class="form-group-portal mb-0">
                <label class="form-label-portal" for="edAddress">Street Address <span class="required-star">*</span></label>
                <input type="text" id="edAddress" name="address_line" class="form-control-portal"
                       value="<?= e($profile['address_line'] ?? '') ?>" data-rules="required|minlen:5" data-label="Address line" required>
                <div id="edAddress_error" class="field-error"></div>
              </div>
            </div>
            <div class="col-sm-4">
              <div class="form-group-portal mb-0">
                <label class="form-label-portal" for="edCity">City <span class="required-star">*</span></label>
                <input type="text" id="edCity" name="city" class="form-control-portal"
                       value="<?= e($profile['city'] ?? '') ?>" data-rules="required|minlen:2" data-label="City" required>
                <div id="edCity_error" class="field-error"></div>
              </div>
            </div>
            <div class="col-sm-4">
              <div class="form-group-portal mb-0">
                <label class="form-label-portal" for="edState">State <span class="required-star">*</span></label>
                <input type="text" id="edState" name="state" class="form-control-portal"
                       value="<?= e($profile['state'] ?? '') ?>" data-rules="required|minlen:2" data-label="State" required>
                <div id="edState_error" class="field-error"></div>
              </div>
            </div>
            <div class="col-sm-4">
              <div class="form-group-portal mb-0">
                <label class="form-label-portal" for="edPin">PIN Code <span class="required-star">*</span></label>
                <input type="tel" id="edPin" name="pin_code" inputmode="numeric" maxlength="6" class="form-control-portal"
                       value="<?= e($profile['pin_code'] ?? '') ?>" data-rules="pin" data-label="PIN code" required>
                <div id="edPin_error" class="field-error"></div>
              </div>
            </div>
          </div>

          <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
            <button type="button" id="cancelProfileEditBtn" class="btn-portal btn-portal-outline">Cancel</button>
            <button type="submit" id="saveProfileBtn" class="btn-portal btn-portal-primary">
              <i class="bi bi-check2"></i> Save Changes
            </button>
          </div>
        </form>
      </div>
    </section>
  </div>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
<script>
$(function () {
  var formEl = document.getElementById('profileUpdateForm');
  var summaryEl = document.getElementById('profSummaryError');
  PortalValidators.attachValidation(formEl);

  function setEditMode(editing) {
    window.PortalDirtyForm = editing;
    $('#profileViewMode').toggleClass('d-none', editing);
    $('#profileEditMode').toggleClass('d-none', !editing);
    $('#editProfileToggleBtn').toggleClass('d-none', editing);
    if (editing) {
      $('#contactModeBadge').removeClass('badge-neutral').addClass('badge-info').html('<i class="bi bi-pencil"></i> Editing');
    } else {
      $('#contactModeBadge').removeClass('badge-info').addClass('badge-neutral').html('<i class="bi bi-eye"></i> View Mode');
      $(summaryEl).removeClass('show').empty();
    }
  }

  $('#editProfileToggleBtn').on('click', function () { setEditMode(true); });
  $('#cancelProfileEditBtn').on('click', function () { setEditMode(false); });

  $('#profileUpdateForm').on('submit', function (e) {
    e.preventDefault();
    if (!PortalValidators.validateContainer(formEl, summaryEl)) return;

    var gMob = $('#edGuardianMobile').val().trim();
    if (gMob && !/^[6-9]\d{9}$/.test(gMob)) {
      PortalValidators.setFieldError(document.getElementById('edGuardianMobile'), 'Enter a 10-digit guardian mobile starting with 6-9.');
      return;
    }

    var $btn = $('#saveProfileBtn');
    PortalUI.ajaxPost('api/profile_update.php', $(this).serialize(), $btn, 'Saving...')
      .done(function (res) {
        if (res && res.success && res.data && res.data.profile) {
          var p = res.data.profile;
          $('#viewMobile').text(p.mobile || '—');
          $('#viewGuardianMobile').text(p.guardian_mobile || '—');
          $('#viewAddressLine').text(p.address_line || '—');
          $('#viewCity').text(p.city || '—');
          $('#viewState').text(p.state || '—');
          $('#viewPinCode').text(p.pin_code || '—');
          setEditMode(false);
          PortalUI.showToast(res.message, 'success');
        }
      })
      .fail(function (xhr) {
        var json = xhr.responseJSON || {};
        PortalValidators.showServerErrors(formEl, json.data && json.data.errors, summaryEl, json.message || 'Update failed.');
        PortalUI.showToast(json.message || 'Unable to save profile.', 'danger');
      });
  });
});
</script>
