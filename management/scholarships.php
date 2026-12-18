<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

require_management();

$pdo = get_db();

$students = $pdo->query(
    "SELECT s.id, s.register_no, s.first_name, s.last_name, c.code AS course_code
     FROM students s
     LEFT JOIN courses c ON c.id = s.course_id
     ORDER BY s.first_name ASC, s.last_name ASC"
)->fetchAll();

$scholarships = $pdo->query(
    'SELECT ss.*, s.register_no, s.first_name, s.last_name, c.code AS course_code,
            COALESCE(m.full_name, "Management Office") AS approver_name
     FROM student_scholarships ss
     INNER JOIN students s ON s.id = ss.student_id
     LEFT JOIN courses c ON c.id = s.course_id
     LEFT JOIN management_users m ON m.id = ss.approved_by
     ORDER BY ss.created_at DESC'
)->fetchAll();

$activeWaiverTotal = 0.0;
$activeCount = 0;
foreach ($scholarships as $sc) {
    if ($sc['status'] === 'Approved') {
        $activeWaiverTotal += (float) $sc['waiver_amount'];
        $activeCount++;
    }
}

$pageTitle = 'Scholarships & Fee Waivers';
$activeNav = 'mgmt_scholarships';
$portalMode = 'management';
$breadcrumbs = [
    ['label' => 'Management Portal', 'url' => app_url('management/dashboard.php')],
    ['label' => 'Scholarships & Waivers', 'url' => null],
];
require __DIR__ . '/../layout/header.php';
?>

<div class="page-header">
  <div>
    <h1 class="page-title">Scholarships &amp; Fee Waivers</h1>
    <p class="page-subtitle">Grant merit or need-based fee waivers; approved waivers automatically reduce student pending fee balances.</p>
  </div>
</div>

<section class="row g-3 mb-4">
  <div class="col-12 col-sm-6">
    <div class="stat-card">
      <div class="stat-icon stat-icon-royal"><i class="bi bi-award-fill"></i></div>
      <div>
        <div class="stat-label">Active Scholarship Waivers</div>
        <div class="stat-value" style="font-size:1.15rem;"><?= e(format_inr($activeWaiverTotal)) ?></div>
        <div class="stat-meta"><?= $activeCount ?> approved grants</div>
      </div>
    </div>
  </div>
  <div class="col-12 col-sm-6">
    <div class="stat-card">
      <div class="stat-icon stat-icon-navy"><i class="bi bi-journal-check"></i></div>
      <div>
        <div class="stat-label">Total Grant Records</div>
        <div class="stat-value"><?= count($scholarships) ?></div>
        <div class="stat-meta">Approved &amp; revoked history</div>
      </div>
    </div>
  </div>
</section>

<div class="row g-4">
  <div class="col-lg-4">
    <section class="portal-card">
      <div class="portal-card-header"><h2 class="portal-card-title">Grant Scholarship Waiver</h2></div>
      <form id="mgmtScholarshipForm" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="grant">
        <div class="form-group-portal">
          <label class="form-label-portal" for="schStudent">Student *</label>
          <select id="schStudent" name="student_id" class="form-select-portal" required>
            <option value="">Select student...</option>
            <?php foreach ($students as $st): ?>
              <option value="<?= (int) $st['id'] ?>">
                <?= e(trim($st['first_name'] . ' ' . $st['last_name'])) ?> (<?= e($st['register_no'] ?: 'Pending') ?> &bull; <?= e($st['course_code'] ?: 'N/A') ?>)
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group-portal">
          <label class="form-label-portal" for="schScheme">Scholarship / Waiver Scheme *</label>
          <input type="text" id="schScheme" name="scheme_name" class="form-control-portal" placeholder="e.g. Dean's Merit Scholarship 2026" required>
        </div>
        <div class="row g-2">
          <div class="col-6">
            <div class="form-group-portal">
              <label class="form-label-portal" for="schAmount">Waiver Amount (INR) *</label>
              <input type="number" step="0.01" min="1" max="500000" id="schAmount" name="waiver_amount" class="form-control-portal" value="15000" required>
            </div>
          </div>
          <div class="col-6">
            <div class="form-group-portal">
              <label class="form-label-portal" for="schYear">Academic Year</label>
              <input type="text" id="schYear" name="academic_year" class="form-control-portal" value="2026-27">
            </div>
          </div>
        </div>
        <div class="form-group-portal">
          <label class="form-label-portal" for="schRemarks">Approval Notes</label>
          <input type="text" id="schRemarks" name="remarks" class="form-control-portal" placeholder="Top rank / need-based waiver">
        </div>
        <button type="submit" id="schSubmitBtn" class="btn-portal btn-portal-primary w-100">
          <i class="bi bi-check2-circle"></i> Approve Waiver
        </button>
      </form>
    </section>
  </div>

  <div class="col-lg-8">
    <section class="portal-card h-100">
      <div class="portal-card-header"><h2 class="portal-card-title">Scholarship Ledger</h2></div>
      <?php if (!$scholarships): ?>
        <div class="empty-state">
          <i class="bi bi-award"></i>
          <div class="fw-semibold">No Scholarships Granted Yet</div>
        </div>
      <?php else: ?>
        <div class="portal-table-wrap">
          <table class="portal-table portal-table-responsive">
            <thead>
              <tr>
                <th>Student</th>
                <th>Scheme</th>
                <th>Waiver</th>
                <th>Status</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($scholarships as $sc): ?>
                <tr>
                  <td data-label="Student">
                    <div class="fw-semibold"><?= e(trim($sc['first_name'] . ' ' . $sc['last_name'])) ?></div>
                    <div class="small text-muted"><?= e($sc['register_no'] ?: 'Pending') ?> &bull; <?= e($sc['course_code'] ?: 'N/A') ?></div>
                  </td>
                  <td data-label="Scheme">
                    <div class="fw-semibold"><?= e($sc['scheme_name']) ?></div>
                    <div class="small text-muted"><?= e($sc['academic_year']) ?> &bull; <?= e($sc['approver_name']) ?></div>
                  </td>
                  <td data-label="Waiver" class="fw-semibold text-success"><?= e(format_inr($sc['waiver_amount'])) ?></td>
                  <td data-label="Status">
                    <?php if ($sc['status'] === 'Approved'): ?>
                      <span class="status-badge badge-success">Approved</span>
                    <?php else: ?>
                      <span class="status-badge badge-danger">Revoked</span>
                    <?php endif; ?>
                  </td>
                  <td data-label="Action">
                    <button type="button" class="btn-portal btn-portal-outline btn-sm-portal toggle-sch-btn" data-id="<?= (int) $sc['id'] ?>">
                      <?= $sc['status'] === 'Approved' ? 'Revoke' : 'Re-Approve' ?>
                    </button>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </section>
  </div>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
<script>
$(function () {
  var csrfToken = $('input[name="csrf_token"]').first().val();

  $('#mgmtScholarshipForm').on('submit', function (e) {
    e.preventDefault();
    PortalUI.ajaxPost('api/management_scholarship_save.php', $(this).serialize(), $('#schSubmitBtn'), 'Saving...')
      .done(function (res) {
        if (res && res.success) {
          PortalUI.showToast(res.message, 'success');
          setTimeout(function () { window.location.reload(); }, 500);
        }
      })
      .fail(function (xhr) {
        var json = xhr.responseJSON || {};
        PortalUI.showToast(json.message || 'Could not grant scholarship.', 'danger');
      });
  });

  $(document).on('click', '.toggle-sch-btn', function () {
    var $btn = $(this);
    PortalUI.ajaxPost('api/management_scholarship_save.php', {
      action: 'toggle',
      scholarship_id: $btn.data('id'),
      csrf_token: csrfToken
    }, $btn, 'Updating...')
      .done(function (res) {
        if (res && res.success) {
          PortalUI.showToast(res.message, 'success');
          setTimeout(function () { window.location.reload(); }, 450);
        }
      })
      .fail(function (xhr) {
        var json = xhr.responseJSON || {};
        PortalUI.showToast(json.message || 'Failed to update scholarship.', 'danger');
      });
  });
});
</script>
