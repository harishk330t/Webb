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

$admission = get_student_admission($pdo, $studentId);

$profStmt = $pdo->prepare('SELECT * FROM student_profiles WHERE student_id = ? LIMIT 1');
$profStmt->execute([$studentId]);
$profile = $profStmt->fetch() ?: [];

$coursesStmt = $pdo->query(
    'SELECT c.id, c.code, c.name, c.duration_years, d.name AS department_name, fs.total_fee
     FROM courses c
     INNER JOIN departments d ON d.id = c.department_id
     LEFT JOIN fee_structures fs ON fs.course_id = c.id
     WHERE c.is_active = 1
     ORDER BY c.name ASC'
);
$courses = $coursesStmt->fetchAll();

$pageTitle = 'Admission Application';
$activeNav = 'admission';
$portalMode = 'student';
$breadcrumbs = [
    ['label' => 'Dashboard', 'url' => app_url('student/dashboard.php')],
    ['label' => 'Admission Form', 'url' => null],
];
require __DIR__ . '/../layout/header.php';
?>

<div class="page-header no-print">
  <div>
    <h1 class="page-title">Online Admission Application</h1>
    <p class="page-subtitle">Complete all four steps carefully. Once submitted, your application enters administrative review.</p>
  </div>
  <a href="<?= e(app_url('student/status.php')) ?>" class="btn-portal btn-portal-outline">
    <i class="bi bi-clipboard2-pulse"></i> Track Application Status
  </a>
</div>

<?php if ($admission): ?>
  <section class="portal-card" aria-label="Submitted Admission Summary">
    <div class="alert alert-success border d-flex align-items-center justify-content-between flex-wrap gap-3 mb-4 no-print">
      <div class="d-flex align-items-center gap-2">
        <i class="bi bi-check-circle-fill fs-4"></i>
        <div>
          <div class="fw-semibold">Application Submitted — <?= e($admission['application_no']) ?></div>
          <div class="small">Your admission record is retrieved below directly from our system.</div>
        </div>
      </div>
      <div class="d-flex gap-2">
        <button type="button" class="btn-portal btn-portal-outline btn-sm-portal" onclick="window.print()">
          <i class="bi bi-printer"></i> Print / Save PDF
        </button>
        <a href="<?= e(app_url('student/status.php')) ?>" class="btn-portal btn-portal-primary btn-sm-portal">Track Status</a>
      </div>
    </div>

    <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 pb-3 mb-4 border-bottom">
      <div>
        <div class="small text-muted"><?= e(COLLEGE_NAME) ?> &bull; Academic Year <?= e($admission['academic_year']) ?></div>
        <h2 class="fs-5 mb-0 mt-1">Admission Summary: <?= e($admission['application_no']) ?></h2>
      </div>
      <div><?= render_badge_html($admission['status']) ?></div>
    </div>

    <div class="row g-3">
      <div class="col-md-6">
        <div class="small text-muted">Applicant Full Name</div>
        <div class="fw-semibold"><?= e($admission['full_name']) ?></div>
      </div>
      <div class="col-md-6">
        <div class="small text-muted">Selected Course &amp; Department</div>
        <div class="fw-semibold"><?= e($admission['course_name']) ?> (<?= e($admission['course_code']) ?>) &mdash; <?= e($admission['department_name']) ?></div>
      </div>
      <div class="col-md-6">
        <div class="small text-muted">Preferred Mode of Study</div>
        <div class="fw-medium"><?= e($admission['study_mode'] ?? 'Full-Time') ?></div>
      </div>
      <div class="col-md-4">
        <div class="small text-muted">Email Address</div>
        <div class="fw-medium"><?= e($admission['email']) ?></div>
      </div>
      <div class="col-md-4">
        <div class="small text-muted">Mobile Number</div>
        <div class="fw-medium"><?= e($admission['mobile']) ?></div>
      </div>
      <div class="col-md-4">
        <div class="small text-muted">Date of Birth / Gender</div>
        <div class="fw-medium"><?= e(format_date($admission['dob'])) ?> &bull; <?= e($admission['gender']) ?></div>
      </div>
      <div class="col-md-6">
        <div class="small text-muted">Guardian Details</div>
        <div class="fw-medium"><?= e($admission['guardian_name']) ?> (<?= e($admission['guardian_mobile']) ?>)</div>
      </div>
      <div class="col-md-6">
        <div class="small text-muted">Previous Qualification</div>
        <div class="fw-medium"><?= e($admission['previous_qualification']) ?> &bull; <?= e($admission['board_university']) ?> (<?= e((string) $admission['percentage']) ?>%)</div>
      </div>
      <div class="col-12">
        <div class="small text-muted">Residential Address</div>
        <div class="fw-medium"><?= e($admission['address_summary']) ?></div>
      </div>
      <?php if (!empty($admission['doc_id'])): ?>
      <div class="col-12 no-print">
        <div class="small text-muted mb-1">Uploaded Marksheet / Academic Proof</div>
        <a href="<?= e(app_url('api/document_download.php?id=' . (int) $admission['doc_id'])) ?>"
           target="_blank" rel="noopener"
           class="btn-portal btn-portal-outline btn-sm-portal">
          <i class="bi bi-file-earmark-pdf"></i> View <?= e($admission['doc_name'] ?: 'Marksheet') ?>
        </a>
      </div>
      <?php endif; ?>
      <?php if (!empty($admission['admin_remarks'])): ?>
      <div class="col-12">
        <div class="p-3 rounded-3 bg-light border">
          <div class="small fw-semibold text-dark">Administration Remarks</div>
          <div class="small text-muted mt-1"><?= e($admission['admin_remarks']) ?></div>
        </div>
      </div>
      <?php endif; ?>
    </div>
  </section>

<?php else: ?>
  <div id="admissionWizardWrap" class="portal-card">
    <!-- 4-Step Indicator -->
    <div id="admStepper" class="portal-stepper" role="tablist" aria-label="Admission Steps">
      <div class="stepper-item active" data-step-indicator="1">
        <span class="stepper-num">1</span>
        <div>
          <div class="small fw-semibold">Personal</div>
          <div style="font-size:11px;">Identity &amp; Contact</div>
        </div>
      </div>
      <div class="stepper-item" data-step-indicator="2">
        <span class="stepper-num">2</span>
        <div>
          <div class="small fw-semibold">Academic</div>
          <div style="font-size:11px;">Past Qualification</div>
        </div>
      </div>
      <div class="stepper-item" data-step-indicator="3">
        <span class="stepper-num">3</span>
        <div>
          <div class="small fw-semibold">Course</div>
          <div style="font-size:11px;">Program Selection</div>
        </div>
      </div>
      <div class="stepper-item" data-step-indicator="4">
        <span class="stepper-num">4</span>
        <div>
          <div class="small fw-semibold">Review</div>
          <div style="font-size:11px;">Verify &amp; Submit</div>
        </div>
      </div>
    </div>

    <div id="admSummaryError" class="form-error-summary" role="alert"></div>

    <form id="admissionForm" enctype="multipart/form-data" novalidate>
      <?= csrf_field() ?>

      <!-- Step 1: Personal -->
      <div class="adm-step" data-step="1">
        <h2 class="fs-5 mb-3">Step 1: Personal &amp; Contact Details</h2>
        <div class="row g-3">
          <div class="col-md-6">
            <div class="form-group-portal mb-0">
              <label class="form-label-portal" for="admFullName">Full Name <span class="required-star">*</span></label>
              <input type="text" id="admFullName" name="full_name" class="form-control-portal"
                     value="<?= e(trim($student['first_name'] . ' ' . $student['last_name'])) ?>"
                     data-rules="required|minlen:2" data-label="Full name" required>
              <div id="admFullName_error" class="field-error"></div>
            </div>
          </div>
          <div class="col-md-6">
            <div class="form-group-portal mb-0">
              <label class="form-label-portal" for="admEmail">Email Address <span class="required-star">*</span></label>
              <input type="email" id="admEmail" name="email" class="form-control-portal"
                     value="<?= e($student['email']) ?>"
                     data-rules="email" data-label="Email address" required>
              <div id="admEmail_error" class="field-error"></div>
            </div>
          </div>
          <div class="col-md-4">
            <div class="form-group-portal mb-0">
              <label class="form-label-portal" for="admMobile">Mobile Number <span class="required-star">*</span></label>
              <input type="tel" id="admMobile" name="mobile" inputmode="numeric" maxlength="10" class="form-control-portal"
                     value="<?= e($profile['mobile'] ?? '') ?>"
                     data-rules="mobile" data-label="Mobile number" required>
              <div id="admMobile_error" class="field-error"></div>
            </div>
          </div>
          <div class="col-md-4">
            <div class="form-group-portal mb-0">
              <label class="form-label-portal" for="admDob">Date of Birth <span class="required-star">*</span></label>
              <input type="date" id="admDob" name="dob" class="form-control-portal"
                     max="<?= date('Y-m-d', strtotime('-15 years')) ?>"
                     value="<?= e($profile['dob'] ?? '') ?>"
                     data-rules="required" data-label="Date of birth" required>
              <div id="admDob_error" class="field-error"></div>
            </div>
          </div>
          <div class="col-md-4">
            <div class="form-group-portal mb-0">
              <label class="form-label-portal" for="admGender">Gender <span class="required-star">*</span></label>
              <select id="admGender" name="gender" class="form-select-portal" data-rules="required" data-label="Gender" required>
                <option value="">Select gender</option>
                <?php foreach (['Male', 'Female', 'Other', 'Prefer not to say'] as $g): ?>
                  <option value="<?= e($g) ?>" <?= ($profile['gender'] ?? '') === $g ? 'selected' : '' ?>><?= e($g) ?></option>
                <?php endforeach; ?>
              </select>
              <div id="admGender_error" class="field-error"></div>
            </div>
          </div>
          <div class="col-md-6">
            <div class="form-group-portal mb-0">
              <label class="form-label-portal" for="admGuardianName">Parent / Guardian Name <span class="required-star">*</span></label>
              <input type="text" id="admGuardianName" name="guardian_name" class="form-control-portal"
                     value="<?= e($profile['guardian_name'] ?? '') ?>"
                     data-rules="required|minlen:2" data-label="Guardian name" required>
              <div id="admGuardianName_error" class="field-error"></div>
            </div>
          </div>
          <div class="col-md-6">
            <div class="form-group-portal mb-0">
              <label class="form-label-portal" for="admGuardianMobile">Guardian Mobile Number <span class="required-star">*</span></label>
              <input type="tel" id="admGuardianMobile" name="guardian_mobile" inputmode="numeric" maxlength="10" class="form-control-portal"
                     value="<?= e($profile['guardian_mobile'] ?? '') ?>"
                     data-rules="mobile" data-label="Guardian mobile number" required>
              <div id="admGuardianMobile_error" class="field-error"></div>
            </div>
          </div>
          <div class="col-12">
            <div class="form-group-portal mb-0">
              <label class="form-label-portal" for="admAddress">Street Address <span class="required-star">*</span></label>
              <input type="text" id="admAddress" name="address_line" class="form-control-portal"
                     value="<?= e($profile['address_line'] ?? '') ?>"
                     data-rules="required|minlen:5" data-label="Address line" required>
              <div id="admAddress_error" class="field-error"></div>
            </div>
          </div>
          <div class="col-md-4">
            <div class="form-group-portal mb-0">
              <label class="form-label-portal" for="admCity">City <span class="required-star">*</span></label>
              <input type="text" id="admCity" name="city" class="form-control-portal"
                     value="<?= e($profile['city'] ?? '') ?>"
                     data-rules="required|minlen:2" data-label="City" required>
              <div id="admCity_error" class="field-error"></div>
            </div>
          </div>
          <div class="col-md-4">
            <div class="form-group-portal mb-0">
              <label class="form-label-portal" for="admState">State <span class="required-star">*</span></label>
              <input type="text" id="admState" name="state" class="form-control-portal"
                     value="<?= e($profile['state'] ?? '') ?>"
                     data-rules="required|minlen:2" data-label="State" required>
              <div id="admState_error" class="field-error"></div>
            </div>
          </div>
          <div class="col-md-4">
            <div class="form-group-portal mb-0">
              <label class="form-label-portal" for="admPin">PIN Code <span class="required-star">*</span></label>
              <input type="tel" id="admPin" name="pin_code" inputmode="numeric" maxlength="6" class="form-control-portal"
                     value="<?= e($profile['pin_code'] ?? '') ?>"
                     data-rules="pin" data-label="PIN code" required>
              <div id="admPin_error" class="field-error"></div>
            </div>
          </div>
        </div>
      </div>

      <!-- Step 2: Academic -->
      <div class="adm-step d-none" data-step="2">
        <h2 class="fs-5 mb-3">Step 2: Academic Background</h2>
        <div class="row g-3">
          <div class="col-md-6">
            <div class="form-group-portal mb-0">
              <label class="form-label-portal" for="admQual">Last Qualifying Exam / School <span class="required-star">*</span></label>
              <input type="text" id="admQual" name="previous_qualification" class="form-control-portal"
                     value="<?= e($profile['previous_school'] ?? '') ?>"
                     placeholder="e.g., Class XII (PCM) / B.Sc Computer Science"
                     data-rules="required|minlen:2" data-label="Previous qualification" required>
              <div id="admQual_error" class="field-error"></div>
            </div>
          </div>
          <div class="col-md-6">
            <div class="form-group-portal mb-0">
              <label class="form-label-portal" for="admBoard">Board / University <span class="required-star">*</span></label>
              <input type="text" id="admBoard" name="board_university" class="form-control-portal"
                     value="<?= e($profile['board_university'] ?? '') ?>"
                     placeholder="e.g., CBSE / ISC / State Board"
                     data-rules="required|minlen:2" data-label="Board / University" required>
              <div id="admBoard_error" class="field-error"></div>
            </div>
          </div>
          <div class="col-md-4">
            <div class="form-group-portal mb-0">
              <label class="form-label-portal" for="admPct">Aggregate Percentage (%) <span class="required-star">*</span></label>
              <input type="number" step="0.01" min="35" max="100" id="admPct" name="percentage" class="form-control-portal"
                     value="<?= e((string) ($profile['percentage'] ?? '')) ?>"
                     data-rules="percentage" data-label="Percentage" required>
              <span class="form-help">Enter percentage between 35.00 and 100.00.</span>
              <div id="admPct_error" class="field-error"></div>
            </div>
          </div>
          <div class="col-md-8">
            <div class="form-group-portal mb-0">
              <label class="form-label-portal" for="admMarksheet">Marksheet / Score Card (Optional)</label>
              <input type="file" id="admMarksheet" name="marksheet" class="form-control-portal"
                     accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png">
              <span class="form-help">PDF, JPG, or PNG up to 2 MB.</span>
              <div id="admMarksheet_error" class="field-error"></div>
            </div>
          </div>
        </div>
      </div>

      <!-- Step 3: Course -->
      <div class="adm-step d-none" data-step="3">
        <h2 class="fs-5 mb-3">Step 3: Select Academic Program</h2>
        <div class="form-group-portal">
          <label class="form-label-portal" for="admCourseId">Course Preference <span class="required-star">*</span></label>
          <select id="admCourseId" name="course_id" class="form-select-portal" data-rules="required" data-label="Course" required>
            <option value="">Choose a degree program...</option>
            <?php foreach ($courses as $c): ?>
              <option value="<?= (int) $c['id'] ?>"
                      data-dept="<?= e($c['department_name']) ?>"
                      data-fee="<?= e(format_inr($c['total_fee'] ?? 0)) ?>"
                      data-duration="<?= (int) $c['duration_years'] ?> Years">
                <?= e($c['name']) ?> (<?= e($c['code']) ?>) — <?= e(format_inr($c['total_fee'] ?? 0)) ?>/yr
              </option>
            <?php endforeach; ?>
          </select>
          <div id="admCourseId_error" class="field-error"></div>
        </div>

        <div id="coursePreviewBox" class="p-3 rounded-3 bg-light border d-none mb-3">
          <div class="row g-2 small">
            <div class="col-md-4"><span class="text-muted">Department:</span> <strong id="cpDept"></strong></div>
            <div class="col-md-4"><span class="text-muted">Duration:</span> <strong id="cpDuration"></strong></div>
            <div class="col-md-4"><span class="text-muted">Annual Fee:</span> <strong id="cpFee"></strong></div>
          </div>
        </div>

        <div class="form-group-portal mb-0">
          <label class="form-label-portal" for="admStudyMode">Preferred Mode of Study <span class="required-star">*</span></label>
          <select id="admStudyMode" name="study_mode" class="form-select-portal" data-rules="required" data-label="Preferred mode of study" required>
            <option value="">Select study mode...</option>
            <option value="Full-Time">Full-Time (On-Campus Regular)</option>
            <option value="Part-Time">Part-Time</option>
            <option value="Online / Hybrid">Online / Hybrid</option>
          </select>
          <div id="admStudyMode_error" class="field-error"></div>
        </div>
      </div>

      <!-- Step 4: Review -->
      <div class="adm-step d-none" data-step="4">
        <h2 class="fs-5 mb-3">Step 4: Review &amp; Submit Application</h2>
        <p class="small text-muted">Please confirm all details below before submitting. Only one admission application is allowed per student.</p>
        <div id="admReviewTable" class="p-3 rounded-3 border bg-light"></div>
      </div>

      <!-- Stepper Actions -->
      <div class="d-flex justify-content-between align-items-center mt-4 pt-3 border-top">
        <button type="button" id="admPrevBtn" class="btn-portal btn-portal-outline d-none">
          <i class="bi bi-arrow-left"></i> Back
        </button>
        <div class="ms-auto d-flex gap-2">
          <button type="button" id="admNextBtn" class="btn-portal btn-portal-primary">
            Next <i class="bi bi-arrow-right"></i>
          </button>
          <button type="submit" id="admSubmitBtn" class="btn-portal btn-portal-teal d-none">
            <i class="bi bi-check2-circle"></i> Submit Application
          </button>
        </div>
      </div>
    </form>
  </div>

  <!-- Post-submit DB-retrieved summary container -->
  <section id="admSuccessCard" class="portal-card d-none" aria-live="polite"></section>
<?php endif; ?>

<?php
$pageScript = null;
require __DIR__ . '/../layout/footer.php';
?>
<?php if (!$admission): ?>
<script>
$(function () {
  var currentStep = 1;
  var totalSteps = 4;
  var form = document.getElementById('admissionForm');
  var summary = document.getElementById('admSummaryError');
  PortalValidators.attachValidation(form);

  function updateStepper() {
    $('.adm-step').addClass('d-none');
    $('.adm-step[data-step="' + currentStep + '"]').removeClass('d-none');

    $('[data-step-indicator]').each(function () {
      var step = parseInt($(this).data('step-indicator'), 10);
      $(this).removeClass('active done');
      if (step < currentStep) $(this).addClass('done');
      else if (step === currentStep) $(this).addClass('active');
    });

    $('#admPrevBtn').toggleClass('d-none', currentStep === 1);
    $('#admNextBtn').toggleClass('d-none', currentStep === totalSteps);
    $('#admSubmitBtn').toggleClass('d-none', currentStep !== totalSteps);

    if (currentStep === 4) {
      buildReview();
    }
  }

  function buildReview() {
    var $sel = $('#admCourseId option:selected');
    var rows = [
      ['Full Name', $('#admFullName').val()],
      ['Email', $('#admEmail').val()],
      ['Mobile', $('#admMobile').val()],
      ['Date of Birth / Gender', $('#admDob').val() + ' • ' + $('#admGender').val()],
      ['Guardian', $('#admGuardianName').val() + ' (' + $('#admGuardianMobile').val() + ')'],
      ['Address', $('#admAddress').val() + ', ' + $('#admCity').val() + ', ' + $('#admState').val() + ' - ' + $('#admPin').val()],
      ['Previous Qualification', $('#admQual').val() + ' (' + $('#admBoard').val() + ') — ' + $('#admPct').val() + '%'],
      ['Marksheet Attachment', ($('#admMarksheet')[0].files && $('#admMarksheet')[0].files[0]) ? $('#admMarksheet')[0].files[0].name : 'Not attached (optional)'],
      ['Selected Program', $sel.text()],
      ['Preferred Mode of Study', $('#admStudyMode').val()]
    ];
    var $grid = $('<div class="row g-3"></div>');
    rows.forEach(function (pair) {
      var $col = $('<div class="col-md-6"></div>');
      $col.append($('<div class="small text-muted"></div>').text(pair[0]));
      $col.append($('<div class="fw-semibold small text-dark"></div>').text(pair[1] || '—'));
      $grid.append($col);
    });
    $('#admReviewTable').empty().append($grid);
  }

  $('#admCourseId').on('change', function () {
    var $opt = $(this).find('option:selected');
    if ($(this).val()) {
      $('#cpDept').text($opt.data('dept'));
      $('#cpDuration').text($opt.data('duration'));
      $('#cpFee').text($opt.data('fee'));
      $('#coursePreviewBox').removeClass('d-none');
    } else {
      $('#coursePreviewBox').addClass('d-none');
    }
  });

  $('#admNextBtn').on('click', function () {
    var stepEl = document.querySelector('.adm-step[data-step="' + currentStep + '"]');
    if (PortalValidators.validateContainer(stepEl, summary)) {
      if (currentStep < totalSteps) {
        currentStep++;
        updateStepper();
      }
    }
  });

  $('#admPrevBtn').on('click', function () {
    if (currentStep > 1) {
      $(summary).removeClass('show').empty();
      currentStep--;
      updateStepper();
    }
  });

  $('#admissionForm').on('submit', function (e) {
    e.preventDefault();
    if (!PortalValidators.validateContainer(form, summary)) return;

    var $btn = $('#admSubmitBtn');
    var formData = new FormData(form);
    PortalUI.ajaxPost('api/admission_submit.php', formData, $btn, 'Submitting...')
      .done(function (res) {
        if (res && res.success && res.data && res.data.admission) {
          var a = res.data.admission;
          PortalUI.showToast(res.message, 'success');
          $('#admissionWizardWrap').addClass('d-none');
          var esc = PortalUI.escapeHtml;
          var docHtml = a.doc_url
            ? '<div class="col-12 no-print"><span class="text-muted d-block mb-1">Marksheet Attachment</span><a href="' + esc(a.doc_url) + '" target="_blank" rel="noopener" class="btn-portal btn-portal-outline btn-sm-portal"><i class="bi bi-file-earmark-pdf"></i> View ' + esc(a.doc_name || 'Marksheet') + '</a></div>'
            : '';
          var html =
            '<div class="alert alert-success border d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4 no-print">' +
              '<div><i class="bi bi-check-circle-fill me-1"></i> <strong>Application Submitted!</strong> Reference: ' + esc(a.application_no) + '</div>' +
              '<div class="d-flex gap-2">' +
                '<button type="button" class="btn-portal btn-portal-outline btn-sm-portal" onclick="window.print()"><i class="bi bi-printer"></i> Print Summary</button>' +
                '<a href="' + esc(PortalUI.apiUrl('student/status.php')) + '" class="btn-portal btn-portal-primary btn-sm-portal">Track Status</a>' +
              '</div>' +
            '</div>' +
            '<div class="d-flex justify-content-between align-items-center border-bottom pb-3 mb-3">' +
              '<div><div class="small text-muted">Application Number</div><h2 class="fs-5 mb-0">' + esc(a.application_no) + '</h2></div>' +
              PortalUI.renderStatusBadge(a.status) +
            '</div>' +
            '<div class="row g-3 small">' +
              '<div class="col-md-6"><span class="text-muted d-block">Applicant</span><strong>' + esc(a.full_name) + '</strong></div>' +
              '<div class="col-md-6"><span class="text-muted d-block">Course</span><strong>' + esc(a.course_name) + ' (' + esc(a.course_code) + ')</strong></div>' +
              '<div class="col-md-4"><span class="text-muted d-block">Mode of Study</span><strong>' + esc(a.study_mode || 'Full-Time') + '</strong></div>' +
              '<div class="col-md-4"><span class="text-muted d-block">Email</span><strong>' + esc(a.email) + '</strong></div>' +
              '<div class="col-md-4"><span class="text-muted d-block">Mobile</span><strong>' + esc(a.mobile) + '</strong></div>' +
              '<div class="col-md-4"><span class="text-muted d-block">Submitted On</span><strong>' + esc(a.created_at_fmt) + '</strong></div>' +
              '<div class="col-12"><span class="text-muted d-block">Address</span><strong>' + esc(a.address_summary) + '</strong></div>' +
              docHtml +
            '</div>';
          $('#admSuccessCard').html(html).removeClass('d-none');
        }
      })
      .fail(function (xhr) {
        var json = xhr.responseJSON || {};
        PortalValidators.showServerErrors(form, json.data && json.data.errors, summary, json.message || 'Submission failed.');
        PortalUI.showToast(json.message || 'Please review the errors and try again.', 'danger');
      });
  });
});
</script>
<?php endif; ?>
