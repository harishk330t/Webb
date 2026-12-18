<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

require_management();

$pdo = get_db();

$staffList = $pdo->query(
    "SELECT u.id AS user_id, u.role,
            COALESCE(t.employee_code, m.employee_code, CONCAT('ADM-', LPAD(au.id, 3, '0'))) AS employee_code,
            COALESCE(t.full_name, m.full_name, au.full_name) AS full_name,
            COALESCE(d.name, IF(u.role = 'management', 'Executive Management', 'Portal Administration')) AS dept_name
     FROM users u
     LEFT JOIN teachers t ON t.user_id = u.id
     LEFT JOIN departments d ON d.id = t.department_id
     LEFT JOIN management_users m ON m.user_id = u.id
     LEFT JOIN admin_users au ON au.user_id = u.id
     WHERE u.role IN ('teacher', 'admin', 'management') AND u.is_active = 1
     ORDER BY FIELD(u.role, 'teacher', 'admin', 'management'), full_name ASC"
)->fetchAll();

$payrollRows = $pdo->query(
    'SELECT sp.*, m.full_name AS processor_name
     FROM staff_payroll sp
     LEFT JOIN management_users m ON m.id = sp.processed_by
     ORDER BY sp.pay_month DESC, sp.created_at DESC'
)->fetchAll();

$totalPaid = 0.0;
$totalPending = 0.0;
foreach ($payrollRows as $row) {
    if ($row['status'] === 'Paid') {
        $totalPaid += (float) $row['net_payout'];
    } else {
        $totalPending += (float) $row['net_payout'];
    }
}

$pageTitle = 'Faculty & Staff Payroll';
$activeNav = 'mgmt_payroll';
$portalMode = 'management';
$breadcrumbs = [
    ['label' => 'Management Portal', 'url' => app_url('management/dashboard.php')],
    ['label' => 'Teacher & Staff Payroll', 'url' => null],
];
require __DIR__ . '/../layout/header.php';
?>

<div class="page-header">
  <div>
    <h1 class="page-title">Teacher &amp; Staff Payroll Disbursements</h1>
    <p class="page-subtitle">Generate monthly faculty payouts, release pending salaries, and download official PDF payslips.</p>
  </div>
  <a href="<?= e(app_url('api/management_export.php?type=payroll')) ?>" class="btn-portal btn-portal-outline">
    <i class="bi bi-download"></i> Export Payroll CSV
  </a>
</div>

<section class="row g-3 mb-4">
  <div class="col-12 col-sm-4">
    <div class="stat-card">
      <div class="stat-icon stat-icon-success"><i class="bi bi-cash-coin"></i></div>
      <div>
        <div class="stat-label">Total Salary Disbursed</div>
        <div class="stat-value" style="font-size:1.15rem;"><?= e(format_inr($totalPaid)) ?></div>
        <div class="stat-meta">Settled payouts</div>
      </div>
    </div>
  </div>
  <div class="col-12 col-sm-4">
    <div class="stat-card">
      <div class="stat-icon stat-icon-warning"><i class="bi bi-hourglass-split"></i></div>
      <div>
        <div class="stat-label">Pending Release</div>
        <div class="stat-value" style="font-size:1.15rem;"><?= e(format_inr($totalPending)) ?></div>
        <div class="stat-meta">Awaiting disbursement</div>
      </div>
    </div>
  </div>
  <div class="col-12 col-sm-4">
    <div class="stat-card">
      <div class="stat-icon stat-icon-royal"><i class="bi bi-people"></i></div>
      <div>
        <div class="stat-label">Active Staff Roster</div>
        <div class="stat-value"><?= count($staffList) ?></div>
        <div class="stat-meta">Eligible faculty &amp; officers</div>
      </div>
    </div>
  </div>
</section>

<div class="row g-4">
  <div class="col-lg-4">
    <section class="portal-card">
      <div class="portal-card-header"><h2 class="portal-card-title">Process Monthly Payout</h2></div>
      <form id="mgmtPayrollForm" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="create">
        <div class="form-group-portal">
          <label class="form-label-portal" for="payStaffUser">Faculty / Staff Member *</label>
          <select id="payStaffUser" name="staff_user_id" class="form-select-portal" required>
            <option value="">Select staff...</option>
            <?php foreach ($staffList as $s): ?>
              <option value="<?= (int) $s['user_id'] ?>">
                <?= e($s['full_name']) ?> (<?= e(ucfirst($s['role'])) ?> &bull; <?= e($s['employee_code']) ?>)
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="row g-2">
          <div class="col-6">
            <div class="form-group-portal">
              <label class="form-label-portal" for="payMonth">Pay Month *</label>
              <input type="month" id="payMonth" name="pay_month" class="form-control-portal" value="<?= e(date('Y-m')) ?>" required>
            </div>
          </div>
          <div class="col-6">
            <div class="form-group-portal">
              <label class="form-label-portal" for="payStatus">Initial Status</label>
              <select id="payStatus" name="status" class="form-select-portal">
                <option value="Paid">Paid (Disburse Now)</option>
                <option value="Pending">Pending Approval</option>
              </select>
            </div>
          </div>
        </div>
        <div class="form-group-portal">
          <label class="form-label-portal" for="payBase">Base Salary (INR) *</label>
          <input type="number" step="0.01" min="1" id="payBase" name="base_salary" class="form-control-portal" value="65000" required>
        </div>
        <div class="row g-2">
          <div class="col-6">
            <div class="form-group-portal">
              <label class="form-label-portal" for="payAllow">Allowances</label>
              <input type="number" step="0.01" min="0" id="payAllow" name="allowances" class="form-control-portal" value="12000">
            </div>
          </div>
          <div class="col-6">
            <div class="form-group-portal">
              <label class="form-label-portal" for="payDeduct">PF / TDS Deductions</label>
              <input type="number" step="0.01" min="0" id="payDeduct" name="deductions" class="form-control-portal" value="4500">
            </div>
          </div>
        </div>
        <div class="form-group-portal">
          <label class="form-label-portal" for="payMethod">Payment Mode</label>
          <select id="payMethod" name="payment_method" class="form-select-portal">
            <option value="Bank Transfer">Bank Transfer</option>
            <option value="NEFT">NEFT</option>
            <option value="Cheque">Cheque</option>
          </select>
        </div>
        <div class="form-group-portal">
          <label class="form-label-portal" for="payRemarks">Remarks</label>
          <input type="text" id="payRemarks" name="remarks" class="form-control-portal" placeholder="Monthly salary + academic allowance">
        </div>
        <button type="submit" id="paySubmitBtn" class="btn-portal btn-portal-primary w-100">
          <i class="bi bi-check2-circle"></i> Record Salary Payout
        </button>
      </form>
    </section>
  </div>

  <div class="col-lg-8">
    <section class="portal-card h-100">
      <div class="portal-card-header"><h2 class="portal-card-title">Payroll Register</h2></div>
      <?php if (!$payrollRows): ?>
        <div class="empty-state">
          <i class="bi bi-wallet2"></i>
          <div class="fw-semibold">No Payroll Entries Yet</div>
        </div>
      <?php else: ?>
        <div class="portal-table-wrap">
          <table class="portal-table portal-table-responsive">
            <thead>
              <tr>
                <th>Staff Member</th>
                <th>Month &amp; Ref</th>
                <th>Net Payout</th>
                <th>Status</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($payrollRows as $p): ?>
                <tr>
                  <td data-label="Staff Member">
                    <div class="fw-semibold"><?= e($p['staff_name']) ?></div>
                    <div class="small text-muted"><?= e(ucfirst($p['staff_role'])) ?> &bull; <?= e($p['employee_code']) ?></div>
                  </td>
                  <td data-label="Month &amp; Ref">
                    <div class="fw-semibold"><?= e($p['pay_month']) ?></div>
                    <div class="small text-muted"><?= e($p['payout_ref']) ?> &bull; <?= e($p['payment_method']) ?></div>
                  </td>
                  <td data-label="Net Payout">
                    <div class="fw-semibold"><?= e(format_inr($p['net_payout'])) ?></div>
                    <div class="small text-muted">Base <?= e(format_inr($p['base_salary'])) ?></div>
                  </td>
                  <td data-label="Status">
                    <?php if ($p['status'] === 'Paid'): ?>
                      <span class="status-badge badge-success">Paid</span>
                    <?php else: ?>
                      <span class="status-badge badge-warning">Pending</span>
                    <?php endif; ?>
                  </td>
                  <td data-label="Actions">
                    <div class="d-flex flex-wrap gap-1">
                      <?php if ($p['status'] !== 'Paid'): ?>
                        <button type="button" class="btn-portal btn-portal-primary btn-sm-portal mark-paid-btn" data-id="<?= (int) $p['id'] ?>">
                          Mark Paid
                        </button>
                      <?php endif; ?>
                      <a href="<?= e(app_url('teacher/payslip_pdf.php?id=' . (int) $p['id'])) ?>" class="btn-portal btn-portal-outline btn-sm-portal" target="_blank" rel="noopener">
                        <i class="bi bi-file-earmark-pdf"></i> PDF
                      </a>
                    </div>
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

  $('#mgmtPayrollForm').on('submit', function (e) {
    e.preventDefault();
    PortalUI.ajaxPost('api/management_payroll_save.php', $(this).serialize(), $('#paySubmitBtn'), 'Saving...')
      .done(function (res) {
        if (res && res.success) {
          PortalUI.showToast(res.message, 'success');
          setTimeout(function () { window.location.reload(); }, 500);
        }
      })
      .fail(function (xhr) {
        var json = xhr.responseJSON || {};
        PortalUI.showToast(json.message || 'Could not process payroll.', 'danger');
      });
  });

  $(document).on('click', '.mark-paid-btn', function () {
    var $btn = $(this);
    PortalUI.ajaxPost('api/management_payroll_save.php', {
      action: 'mark_paid',
      payroll_id: $btn.data('id'),
      csrf_token: csrfToken
    }, $btn, 'Paying...')
      .done(function (res) {
        if (res && res.success) {
          PortalUI.showToast(res.message, 'success');
          setTimeout(function () { window.location.reload(); }, 450);
        }
      })
      .fail(function (xhr) {
        var json = xhr.responseJSON || {};
        PortalUI.showToast(json.message || 'Failed to mark paid.', 'danger');
      });
  });
});
</script>
