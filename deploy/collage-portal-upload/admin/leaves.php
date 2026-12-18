<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/validators.php';
require_once __DIR__ . '/../includes/student_queries.php';

require_admin();

$pdo = get_db();
$filterStatus = clean_input($_GET['status'] ?? '');

$where = ['1=1'];
$params = [];
if (in_array($filterStatus, ['Pending', 'Approved', 'Rejected', 'Cancelled'], true)) {
    $where[] = 'la.status = ?';
    $params[] = $filterStatus;
}

$sql = 'SELECT la.*, s.first_name, s.last_name, s.register_no
        FROM leave_applications la
        INNER JOIN students s ON s.id = la.student_id
        WHERE ' . implode(' AND ', $where) . '
        ORDER BY la.created_at DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$leaves = $stmt->fetchAll();

$pageTitle = 'Manage Leave Requests';
$activeNav = 'admin_leaves';
$portalMode = 'admin';
$breadcrumbs = [
    ['label' => 'Admin Panel', 'url' => app_url('admin/dashboard.php')],
    ['label' => 'Leave Requests', 'url' => null],
];
require __DIR__ . '/../layout/header.php';
?>

<div class="page-header">
  <div>
    <h1 class="page-title">Student Leave Requests</h1>
    <p class="page-subtitle">Approve or reject pending student leave requests with administrative remarks.</p>
  </div>
  <a href="<?= e(app_url('api/admin_export.php?type=leaves')) ?>" class="btn-portal btn-portal-outline">
    <i class="bi bi-download"></i> Export CSV
  </a>
</div>

<section class="portal-card">
  <form method="get" class="row g-2 mb-4 align-items-end">
    <div class="col-md-4">
      <label class="form-label-portal small mb-1" for="lvFilterStatus">Filter by Status</label>
      <select id="lvFilterStatus" name="status" class="form-select-portal">
        <option value="">All Statuses</option>
        <?php foreach (['Pending', 'Approved', 'Rejected', 'Cancelled'] as $st): ?>
          <option value="<?= e($st) ?>" <?= $filterStatus === $st ? 'selected' : '' ?>><?= e($st) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-3 d-flex gap-2">
      <button type="submit" class="btn-portal btn-portal-primary" style="min-height:44px;">Apply Filter</button>
      <a href="<?= e(app_url('admin/leaves.php')) ?>" class="btn-portal btn-portal-outline" style="min-height:44px;">Reset</a>
    </div>
  </form>

  <?php if (!$leaves): ?>
    <div class="empty-state">
      <i class="bi bi-calendar2-check"></i>
      <div class="fw-semibold">No leave requests found</div>
    </div>
  <?php else: ?>
    <div class="portal-table-wrap">
      <table class="portal-table portal-table-responsive">
        <thead>
          <tr>
            <th>Ref No.</th>
            <th>Student</th>
            <th>Type &amp; Period</th>
            <th>Reason</th>
            <th>Status</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($leaves as $lv): ?>
            <tr data-lv-row="<?= (int) $lv['id'] ?>">
              <td data-label="Ref No."><strong><?= e($lv['leave_ref_no']) ?></strong></td>
              <td data-label="Student">
                <div><?= e($lv['first_name'] . ' ' . $lv['last_name']) ?></div>
                <div class="small text-muted"><?= e($lv['register_no'] ?: 'Unassigned Reg. No.') ?></div>
              </td>
              <td data-label="Type &amp; Period">
                <div><?= e($lv['leave_type']) ?> (<?= (int) $lv['total_days'] ?>d)</div>
                <div class="small text-muted"><?= e(format_date($lv['start_date'])) ?> &ndash; <?= e(format_date($lv['end_date'])) ?></div>
              </td>
              <td data-label="Reason"><div class="small" style="max-width:260px;"><?= e($lv['reason']) ?></div></td>
              <td data-label="Status" class="lv-status-cell"><?= render_badge_html($lv['status']) ?></td>
              <td data-label="Action">
                <?php if ($lv['status'] !== 'Cancelled'): ?>
                  <button type="button"
                          class="btn-portal btn-portal-primary btn-sm-portal open-lv-review"
                          data-id="<?= (int) $lv['id'] ?>"
                          data-ref="<?= e($lv['leave_ref_no']) ?>"
                          data-student="<?= e($lv['first_name'] . ' ' . $lv['last_name']) ?>"
                          data-reason="<?= e($lv['reason']) ?>"
                          data-remarks="<?= e($lv['admin_remarks'] ?? '') ?>">
                    Decide
                  </button>
                <?php else: ?>
                  <span class="small text-muted">Cancelled</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<!-- Leave Decision Modal -->
<div class="modal fade" id="adminLeaveModal" tabindex="-1" aria-labelledby="adminLeaveModalTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow-lg" style="border-radius:12px;">
      <div class="modal-header border-bottom">
        <h2 class="modal-title fs-6 fw-semibold" id="adminLeaveModalTitle">Leave Decision</h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <form id="adminLeaveActionForm">
        <div class="modal-body">
          <input type="hidden" name="leave_id" id="decLeaveId">
          <div class="p-3 rounded bg-light border small mb-3">
            <div><span class="text-muted">Student:</span> <strong id="decLeaveStudent"></strong></div>
            <div class="mt-2"><span class="text-muted d-block">Reason:</span><span id="decLeaveReason"></span></div>
          </div>
          <div class="form-group-portal">
            <label class="form-label-portal" for="decLeaveStatus">Decision <span class="required-star">*</span></label>
            <select id="decLeaveStatus" name="status" class="form-select-portal" required>
              <option value="Approved">Approve Leave</option>
              <option value="Rejected">Reject Leave</option>
            </select>
          </div>
          <div class="form-group-portal mb-0">
            <label class="form-label-portal" for="decLeaveRemarks">Remarks</label>
            <textarea id="decLeaveRemarks" name="admin_remarks" class="form-control-portal" placeholder="Optional feedback for student..."></textarea>
          </div>
        </div>
        <div class="modal-footer border-top">
          <button type="button" class="btn-portal btn-portal-outline" data-bs-dismiss="modal">Close</button>
          <button type="submit" id="decLeaveSaveBtn" class="btn-portal btn-portal-primary">Save Decision</button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
<script>
$(function () {
  var modalEl = document.getElementById('adminLeaveModal');
  $(document).on('click', '.open-lv-review', function () {
    var $b = $(this);
    $('#decLeaveId').val($b.data('id'));
    $('#adminLeaveModalTitle').text('Leave Decision — ' + $b.data('ref'));
    $('#decLeaveStudent').text($b.data('student'));
    $('#decLeaveReason').text($b.data('reason'));
    $('#decLeaveRemarks').val($b.data('remarks'));
    bootstrap.Modal.getOrCreateInstance(modalEl).show();
  });

  $('#adminLeaveActionForm').on('submit', function (e) {
    e.preventDefault();
    var $btn = $('#decLeaveSaveBtn');
    var id = $('#decLeaveId').val();
    PortalUI.ajaxPost('api/admin_leave_action.php', $(this).serialize(), $btn, 'Saving...')
      .done(function (res) {
        if (res && res.success) {
          bootstrap.Modal.getInstance(modalEl).hide();
          PortalUI.showToast(res.message, 'success');
          var $row = $('tr[data-lv-row="' + id + '"]');
          $row.find('.lv-status-cell').html(PortalUI.renderStatusBadge(res.data.status));
          $row.find('.open-lv-review').data('remarks', $('#decLeaveRemarks').val());
        }
      })
      .fail(function (xhr) {
        var json = xhr.responseJSON || {};
        PortalUI.showToast(json.message || 'Could not update leave.', 'danger');
      });
  });
});
</script>
