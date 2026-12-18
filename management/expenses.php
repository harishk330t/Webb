<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/validators.php';

require_management();

$pdo = get_db();
$departments = $pdo->query('SELECT id, code, name FROM departments ORDER BY name ASC')->fetchAll();

$catFilter = clean_input($_GET['category'] ?? '');
$allowedCats = ['Lab Equipment', 'Infrastructure', 'Events & Tech Fest', 'Library Books', 'Utilities', 'Other'];

$sql = 'SELECT ce.*, COALESCE(d.name, "Central Campus") AS dept_name,
               COALESCE(m.full_name, "Management Office") AS recorder_name
        FROM campus_expenses ce
        LEFT JOIN departments d ON d.id = ce.department_id
        LEFT JOIN management_users m ON m.id = ce.recorded_by';
$params = [];
if ($catFilter !== '' && in_array($catFilter, $allowedCats, true)) {
    $sql .= ' WHERE ce.category = ?';
    $params[] = $catFilter;
}
$sql .= ' ORDER BY ce.expense_date DESC, ce.created_at DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$expenses = $stmt->fetchAll();

$approvedSpent = 0.0;
$pendingSpent = 0.0;
foreach ($expenses as $ex) {
    if ($ex['approval_status'] === 'Approved') {
        $approvedSpent += (float) $ex['amount'];
    } else {
        $pendingSpent += (float) $ex['amount'];
    }
}

$pageTitle = 'Campus Expenses & Budgets';
$activeNav = 'mgmt_expenses';
$portalMode = 'management';
$breadcrumbs = [
    ['label' => 'Management Portal', 'url' => app_url('management/dashboard.php')],
    ['label' => 'Expenses & Budgets', 'url' => null],
];
require __DIR__ . '/../layout/header.php';
?>

<div class="page-header">
  <div>
    <h1 class="page-title">Campus Expenses &amp; Department Budgets</h1>
    <p class="page-subtitle">Track capital equipment, lab upgrades, library procurement, and campus operational expenditure.</p>
  </div>
  <a href="<?= e(app_url('api/management_export.php?type=expenses')) ?>" class="btn-portal btn-portal-outline">
    <i class="bi bi-download"></i> Export Expenses CSV
  </a>
</div>

<section class="row g-3 mb-4">
  <div class="col-12 col-sm-6">
    <div class="stat-card">
      <div class="stat-icon stat-icon-navy"><i class="bi bi-receipt-cutoff"></i></div>
      <div>
        <div class="stat-label">Approved Expenditure</div>
        <div class="stat-value" style="font-size:1.15rem;"><?= e(format_inr($approvedSpent)) ?></div>
        <div class="stat-meta"><?= $catFilter !== '' ? e($catFilter) : 'All categories' ?></div>
      </div>
    </div>
  </div>
  <div class="col-12 col-sm-6">
    <div class="stat-card">
      <div class="stat-icon stat-icon-warning"><i class="bi bi-clock-history"></i></div>
      <div>
        <div class="stat-label">Pending Approval</div>
        <div class="stat-value" style="font-size:1.15rem;"><?= e(format_inr($pendingSpent)) ?></div>
        <div class="stat-meta">Awaiting sign-off</div>
      </div>
    </div>
  </div>
</section>

<div class="row g-4">
  <div class="col-lg-4">
    <section class="portal-card">
      <div class="portal-card-header"><h2 class="portal-card-title">Record Campus Expense</h2></div>
      <form id="mgmtExpenseForm" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="create">
        <div class="form-group-portal">
          <label class="form-label-portal" for="expTitle">Expense Title *</label>
          <input type="text" id="expTitle" name="title" class="form-control-portal" placeholder="e.g. High-Speed Oscilloscope Set" required>
        </div>
        <div class="row g-2">
          <div class="col-6">
            <div class="form-group-portal">
              <label class="form-label-portal" for="expCat">Category *</label>
              <select id="expCat" name="category" class="form-select-portal">
                <?php foreach ($allowedCats as $cat): ?>
                  <option value="<?= e($cat) ?>"><?= e($cat) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
          <div class="col-6">
            <div class="form-group-portal">
              <label class="form-label-portal" for="expDept">Department</label>
              <select id="expDept" name="department_id" class="form-select-portal">
                <option value="0">Central Campus</option>
                <?php foreach ($departments as $d): ?>
                  <option value="<?= (int) $d['id'] ?>"><?= e($d['code']) ?> &mdash; <?= e($d['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
        </div>
        <div class="form-group-portal">
          <label class="form-label-portal" for="expVendor">Vendor / Payee *</label>
          <input type="text" id="expVendor" name="vendor_name" class="form-control-portal" placeholder="e.g. Tektronix India Pvt Ltd" required>
        </div>
        <div class="row g-2">
          <div class="col-6">
            <div class="form-group-portal">
              <label class="form-label-portal" for="expAmount">Amount (INR) *</label>
              <input type="number" step="0.01" min="1" id="expAmount" name="amount" class="form-control-portal" required>
            </div>
          </div>
          <div class="col-6">
            <div class="form-group-portal">
              <label class="form-label-portal" for="expDate">Expense Date *</label>
              <input type="date" id="expDate" name="expense_date" class="form-control-portal" value="<?= e(date('Y-m-d')) ?>" required>
            </div>
          </div>
        </div>
        <div class="form-group-portal">
          <label class="form-label-portal" for="expStatus">Status</label>
          <select id="expStatus" name="approval_status" class="form-select-portal">
            <option value="Approved">Approved</option>
            <option value="Pending">Pending Sign-Off</option>
          </select>
        </div>
        <div class="form-group-portal">
          <label class="form-label-portal" for="expRemarks">Remarks</label>
          <input type="text" id="expRemarks" name="remarks" class="form-control-portal" placeholder="PO reference / notes">
        </div>
        <button type="submit" id="expSubmitBtn" class="btn-portal btn-portal-primary w-100">
          <i class="bi bi-plus-circle"></i> Record Expense
        </button>
      </form>
    </section>
  </div>

  <div class="col-lg-8">
    <section class="portal-card h-100">
      <div class="portal-card-header">
        <h2 class="portal-card-title">Expense Ledger</h2>
        <form method="get" class="d-flex gap-2">
          <select name="category" class="form-select-portal" style="min-width:170px;" onchange="this.form.submit()">
            <option value="">All Categories</option>
            <?php foreach ($allowedCats as $cat): ?>
              <option value="<?= e($cat) ?>" <?= $catFilter === $cat ? 'selected' : '' ?>><?= e($cat) ?></option>
            <?php endforeach; ?>
          </select>
        </form>
      </div>
      <?php if (!$expenses): ?>
        <div class="empty-state">
          <i class="bi bi-receipt"></i>
          <div class="fw-semibold">No Expenses Match This Filter</div>
        </div>
      <?php else: ?>
        <div class="portal-table-wrap">
          <table class="portal-table portal-table-responsive">
            <thead>
              <tr>
                <th>Expense &amp; Vendor</th>
                <th>Category &amp; Dept</th>
                <th>Amount</th>
                <th>Status</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($expenses as $ex): ?>
                <tr>
                  <td data-label="Expense &amp; Vendor">
                    <div class="fw-semibold"><?= e($ex['title']) ?></div>
                    <div class="small text-muted"><?= e($ex['vendor_name']) ?> &bull; <?= e(format_date($ex['expense_date'])) ?></div>
                  </td>
                  <td data-label="Category &amp; Dept">
                    <div><?= e($ex['category']) ?></div>
                    <div class="small text-muted"><?= e($ex['dept_name']) ?></div>
                  </td>
                  <td data-label="Amount" class="fw-semibold"><?= e(format_inr($ex['amount'])) ?></td>
                  <td data-label="Status">
                    <?php if ($ex['approval_status'] === 'Approved'): ?>
                      <span class="status-badge badge-success">Approved</span>
                    <?php else: ?>
                      <span class="status-badge badge-warning">Pending</span>
                    <?php endif; ?>
                  </td>
                  <td data-label="Actions">
                    <div class="d-flex gap-1">
                      <?php if ($ex['approval_status'] !== 'Approved'): ?>
                        <button type="button" class="btn-portal btn-portal-primary btn-sm-portal approve-exp-btn" data-id="<?= (int) $ex['id'] ?>">Approve</button>
                      <?php endif; ?>
                      <button type="button" class="btn-portal btn-portal-outline btn-sm-portal delete-exp-btn" data-id="<?= (int) $ex['id'] ?>">Delete</button>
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

  $('#mgmtExpenseForm').on('submit', function (e) {
    e.preventDefault();
    PortalUI.ajaxPost('api/management_expense_save.php', $(this).serialize(), $('#expSubmitBtn'), 'Saving...')
      .done(function (res) {
        if (res && res.success) {
          PortalUI.showToast(res.message, 'success');
          setTimeout(function () { window.location.reload(); }, 500);
        }
      })
      .fail(function (xhr) {
        var json = xhr.responseJSON || {};
        PortalUI.showToast(json.message || 'Could not record expense.', 'danger');
      });
  });

  $(document).on('click', '.approve-exp-btn', function () {
    var $btn = $(this);
    PortalUI.ajaxPost('api/management_expense_save.php', {
      action: 'approve',
      expense_id: $btn.data('id'),
      csrf_token: csrfToken
    }, $btn, 'Approving...')
      .done(function (res) {
        if (res && res.success) {
          PortalUI.showToast(res.message, 'success');
          setTimeout(function () { window.location.reload(); }, 400);
        }
      });
  });

  $(document).on('click', '.delete-exp-btn', function () {
    var $btn = $(this);
    PortalUI.ajaxPost('api/management_expense_save.php', {
      action: 'delete',
      expense_id: $btn.data('id'),
      csrf_token: csrfToken
    }, $btn, 'Removing...')
      .done(function (res) {
        if (res && res.success) {
          PortalUI.showToast(res.message, 'success');
          setTimeout(function () { window.location.reload(); }, 400);
        }
      });
  });
});
</script>
