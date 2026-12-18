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

$stmt = $pdo->prepare(
    'SELECT * FROM leave_applications WHERE student_id = ? ORDER BY created_at DESC LIMIT 15'
);
$stmt->execute([$studentId]);
$leaves = $stmt->fetchAll();

$minPastDate = date('Y-m-d', strtotime('-1 year'));

$pageTitle = 'Leave Application';
$activeNav = 'leave';
$portalMode = 'student';
$breadcrumbs = [
    ['label' => 'Dashboard', 'url' => app_url('student/dashboard.php')],
    ['label' => 'Leave Application', 'url' => null],
];
require __DIR__ . '/../layout/header.php';
?>

<div class="page-header">
  <div>
    <h1 class="page-title">Leave Applications</h1>
    <p class="page-subtitle">Apply for medical, personal, or academic leave and track approval decisions.</p>
  </div>
  <a href="<?= e(app_url('student/status.php?tab=leaves')) ?>" class="btn-portal btn-portal-outline">
    <i class="bi bi-list-check"></i> View All Leave History
  </a>
</div>

<div class="row g-4">
  <!-- Left: Leave Form -->
  <div class="col-lg-5">
    <section class="portal-card">
      <div class="portal-card-header">
        <h2 class="portal-card-title">Request New Leave</h2>
      </div>

      <div id="leaveSummaryError" class="form-error-summary" role="alert"></div>

      <form id="leaveApplyForm" novalidate>
        <?= csrf_field() ?>

        <div class="form-group-portal">
          <label class="form-label-portal" for="lvRegNo">
            Register Number <i class="bi bi-lock-fill text-muted" title="Managed by administration"></i>
          </label>
          <input type="text" id="lvRegNo" class="form-control-portal form-control-locked"
                 value="<?= e($student['register_no'] ?: 'Pending Admission Approval') ?>" readonly>
        </div>

        <div class="form-group-portal">
          <label class="form-label-portal" for="lvType">Leave Type <span class="required-star">*</span></label>
          <select id="lvType" name="leave_type" class="form-select-portal" data-rules="required" data-label="Leave type" required>
            <option value="">Select leave category...</option>
            <option value="Medical">Medical</option>
            <option value="Personal">Personal</option>
            <option value="Academic">Academic</option>
            <option value="Family Emergency">Family Emergency</option>
          </select>
          <div id="lvType_error" class="field-error"></div>
        </div>

        <div class="row g-3">
          <div class="col-sm-6">
            <div class="form-group-portal mb-0">
              <label class="form-label-portal" for="lvStart">Start Date <span class="required-star">*</span></label>
              <input type="date" id="lvStart" name="start_date" class="form-control-portal"
                     min="<?= e($minPastDate) ?>"
                     data-rules="required" data-label="Start date" required>
              <div id="lvStart_error" class="field-error"></div>
            </div>
          </div>
          <div class="col-sm-6">
            <div class="form-group-portal mb-0">
              <label class="form-label-portal" for="lvEnd">End Date <span class="required-star">*</span></label>
              <input type="date" id="lvEnd" name="end_date" class="form-control-portal"
                     min="<?= e($minPastDate) ?>"
                     data-rules="required" data-label="End date" required>
              <div id="lvEnd_error" class="field-error"></div>
            </div>
          </div>
        </div>

        <div class="mt-3 mb-3 p-2 px-3 rounded-2 bg-light border d-flex justify-content-between align-items-center small">
          <span class="text-muted">Calculated Leave Duration:</span>
          <strong id="lvDayCount" class="text-primary">0 days</strong>
        </div>

        <div class="form-group-portal">
          <div class="d-flex justify-content-between align-items-center">
            <label class="form-label-portal" for="lvReason">Reason <span class="required-star">*</span></label>
            <span id="lvCharCount" class="small text-muted">0 / 600</span>
          </div>
          <textarea id="lvReason" name="reason" maxlength="600" class="form-control-portal"
                    placeholder="Provide clear details for your leave request (minimum 10 characters)..."
                    data-rules="required|minlen:10" data-label="Reason" required></textarea>
          <div id="lvReason_error" class="field-error"></div>
        </div>

        <button type="submit" id="lvSubmitBtn" class="btn-portal btn-portal-primary w-100">
          <i class="bi bi-send-check"></i> Submit Leave Application
        </button>
      </form>
    </section>
  </div>

  <!-- Right: My Leave Requests -->
  <div class="col-lg-7">
    <section class="portal-card h-100">
      <div class="portal-card-header">
        <h2 class="portal-card-title">My Leave Requests</h2>
      </div>

      <div id="myLeavesWrap">
        <?php if (!$leaves): ?>
          <div id="leavesEmptyState" class="empty-state">
            <i class="bi bi-calendar2-check"></i>
            <div class="fw-semibold">No leave applications yet</div>
            <div class="small text-muted">Submit a request using the form on the left.</div>
          </div>
        <?php else: ?>
          <div class="portal-table-wrap">
            <table class="portal-table portal-table-responsive">
              <thead>
                <tr>
                  <th scope="col">Reference</th>
                  <th scope="col">Type</th>
                  <th scope="col">Period</th>
                  <th scope="col">Status</th>
                  <th scope="col">Action</th>
                </tr>
              </thead>
              <tbody id="leavesTbody">
                <?php foreach ($leaves as $lv): ?>
                  <tr data-leave-row="<?= (int) $lv['id'] ?>">
                    <td data-label="Reference">
                      <div class="fw-semibold"><?= e($lv['leave_ref_no']) ?></div>
                      <div class="small text-muted text-truncate" style="max-width:190px;"><?= e($lv['reason']) ?></div>
                    </td>
                    <td data-label="Type"><?= e($lv['leave_type']) ?></td>
                    <td data-label="Period">
                      <div><?= e(format_date($lv['start_date'])) ?> &ndash; <?= e(format_date($lv['end_date'])) ?></div>
                      <div class="small text-muted"><?= (int) $lv['total_days'] ?> day(s)</div>
                    </td>
                    <td data-label="Status" class="leave-status-cell"><?= render_badge_html($lv['status']) ?></td>
                    <td data-label="Action" class="leave-action-cell">
                      <?php if ($lv['status'] === 'Pending'): ?>
                        <button type="button"
                                class="btn-portal btn-portal-outline btn-sm-portal text-danger cancel-leave-btn"
                                data-leave-id="<?= (int) $lv['id'] ?>"
                                data-leave-ref="<?= e($lv['leave_ref_no']) ?>">
                          Cancel
                        </button>
                      <?php else: ?>
                        <span class="small text-muted"><?= e($lv['admin_remarks'] ?: '—') ?></span>
                      <?php endif; ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>
    </section>
  </div>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
<script>
$(function () {
  var formEl = document.getElementById('leaveApplyForm');
  var summaryEl = document.getElementById('leaveSummaryError');
  var $start = $('#lvStart');
  var $end = $('#lvEnd');
  var $days = $('#lvDayCount');
  var $reason = $('#lvReason');
  var $charCount = $('#lvCharCount');

  PortalValidators.attachValidation(formEl);

  function updateDays() {
    var s = $start.val();
    var e = $end.val();
    if (s) {
      $end.attr('min', s);
    }
    if (!s || !e) {
      $days.text('0 days');
      return;
    }
    var sd = new Date(s + 'T00:00:00');
    var ed = new Date(e + 'T00:00:00');
    if (ed < sd) {
      $days.text('Invalid range').addClass('text-danger').removeClass('text-primary');
      PortalValidators.setFieldError($end[0], 'End date must be on or after the start date.');
    } else {
      var diff = Math.round((ed - sd) / 86400000) + 1;
      $days.text(diff + (diff === 1 ? ' day' : ' days')).removeClass('text-danger').addClass('text-primary');
      PortalValidators.setFieldError($end[0], '');
    }
  }

  $start.on('change', updateDays);
  $end.on('change', updateDays);

  $reason.on('input', function () {
    $charCount.text(($reason.val() || '').length + ' / 600');
  });

  $('#leaveApplyForm').on('submit', function (e) {
    e.preventDefault();
    if (!PortalValidators.validateContainer(formEl, summaryEl)) return;

    var s = $start.val(), ed = $end.val();
    if (new Date(ed + 'T00:00:00') < new Date(s + 'T00:00:00')) {
      PortalValidators.setFieldError($end[0], 'End date must be on or after the start date.');
      $end.trigger('focus');
      return;
    }

    var $btn = $('#lvSubmitBtn');
    PortalUI.ajaxPost('api/leave_submit.php', $(this).serialize(), $btn, 'Submitting...')
      .done(function (res) {
        if (res && res.success && res.data && res.data.leave) {
          var lv = res.data.leave;
          PortalUI.showToast(res.message, 'success');
          formEl.reset();
          $days.text('0 days');
          $charCount.text('0 / 600');

          if (!$('#leavesTbody').length) {
            window.location.reload();
            return;
          }

          var esc = PortalUI.escapeHtml;
          var rowHtml =
            '<tr data-leave-row="' + esc(lv.id) + '">' +
              '<td data-label="Reference"><div class="fw-semibold">' + esc(lv.leave_ref_no) + '</div><div class="small text-muted text-truncate" style="max-width:190px;">' + esc(lv.reason) + '</div></td>' +
              '<td data-label="Type">' + esc(lv.leave_type) + '</td>' +
              '<td data-label="Period"><div>' + esc(lv.start_date_fmt) + ' &ndash; ' + esc(lv.end_date_fmt) + '</div><div class="small text-muted">' + esc(lv.total_days) + ' day(s)</div></td>' +
              '<td data-label="Status" class="leave-status-cell">' + PortalUI.renderStatusBadge(lv.status) + '</td>' +
              '<td data-label="Action" class="leave-action-cell"><button type="button" class="btn-portal btn-portal-outline btn-sm-portal text-danger cancel-leave-btn" data-leave-id="' + esc(lv.id) + '" data-leave-ref="' + esc(lv.leave_ref_no) + '">Cancel</button></td>' +
            '</tr>';
          $('#leavesTbody').prepend(rowHtml);
        }
      })
      .fail(function (xhr) {
        var json = xhr.responseJSON || {};
        PortalValidators.showServerErrors(formEl, json.data && json.data.errors, summaryEl, json.message || 'Leave submission failed.');
        PortalUI.showToast(json.message || 'Unable to submit leave application.', 'danger');
      });
  });

  $(document).on('click', '.cancel-leave-btn', function () {
    var $btn = $(this);
    var leaveId = $btn.data('leave-id');
    var leaveRef = $btn.data('leave-ref');

    PortalUI.confirmAction({
      title: 'Cancel Leave Request',
      message: 'Are you sure you want to cancel leave request ' + leaveRef + '? This action cannot be undone.',
      confirmText: 'Cancel Leave',
      confirmClass: 'btn-portal-danger',
      onConfirm: function () {
        PortalUI.ajaxPost('api/leave_cancel.php', { leave_id: leaveId }, $btn, 'Cancelling...')
          .done(function (res) {
            if (res && res.success) {
              PortalUI.showToast(res.message, 'info');
              var $row = $('tr[data-leave-row="' + leaveId + '"]');
              $row.find('.leave-status-cell').html(PortalUI.renderStatusBadge('Cancelled'));
              $row.find('.leave-action-cell').html('<span class="small text-muted">Cancelled by student</span>');
            }
          })
          .fail(function (xhr) {
            var json = xhr.responseJSON || {};
            PortalUI.showToast(json.message || 'Failed to cancel leave.', 'danger');
          });
      }
    });
  });
});
</script>
