<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/validators.php';
require_once __DIR__ . '/../includes/student_queries.php';

require_admin();

$pdo = get_db();
$filterStatus = clean_input($_GET['status'] ?? '');
$q = clean_input($_GET['q'] ?? '');

$where = ['1=1'];
$params = [];
if (in_array($filterStatus, ['Successful', 'Pending', 'Failed'], true)) {
    $where[] = 'fp.payment_status = ?';
    $params[] = $filterStatus;
}
if ($q !== '') {
    $where[] = '(fp.receipt_no LIKE ? OR fp.transaction_id LIKE ? OR s.first_name LIKE ? OR s.last_name LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like, $like);
}

$sql = 'SELECT fp.*, s.first_name, s.last_name, s.register_no, c.code AS course_code
        FROM fee_payments fp
        INNER JOIN students s ON s.id = fp.student_id
        INNER JOIN courses c ON c.id = fp.course_id
        WHERE ' . implode(' AND ', $where) . '
        ORDER BY fp.paid_at DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$payments = $stmt->fetchAll();

$pageTitle = 'Fee Payments Ledger';
$activeNav = 'admin_payments';
$portalMode = 'admin';
$breadcrumbs = [
    ['label' => 'Admin Panel', 'url' => app_url('admin/dashboard.php')],
    ['label' => 'Fee Payments', 'url' => null],
];
require __DIR__ . '/../layout/header.php';
?>

<div class="page-header">
  <div>
    <h1 class="page-title">Student Fee Payments</h1>
    <p class="page-subtitle">Inspect all simulated fee transactions across courses and view official receipts.</p>
  </div>
  <a href="<?= e(app_url('api/admin_export.php?type=payments')) ?>" class="btn-portal btn-portal-outline">
    <i class="bi bi-download"></i> Export CSV
  </a>
</div>

<section class="portal-card">
  <form method="get" class="row g-2 mb-4 align-items-end">
    <div class="col-md-5">
      <label class="form-label-portal small mb-1" for="payQ">Search Receipt / Transaction / Student</label>
      <input type="search" id="payQ" name="q" class="form-control-portal" value="<?= e($q) ?>" placeholder="RCPT-2026-... or student name">
    </div>
    <div class="col-md-4">
      <label class="form-label-portal small mb-1" for="payStatusFilter">Payment Status</label>
      <select id="payStatusFilter" name="status" class="form-select-portal">
        <option value="">All Statuses</option>
        <?php foreach (['Successful', 'Pending', 'Failed'] as $st): ?>
          <option value="<?= e($st) ?>" <?= $filterStatus === $st ? 'selected' : '' ?>><?= e($st) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-3 d-flex gap-2">
      <button type="submit" class="btn-portal btn-portal-primary w-100" style="min-height:44px;">Filter</button>
      <a href="<?= e(app_url('admin/payments.php')) ?>" class="btn-portal btn-portal-outline" style="min-height:44px;">Reset</a>
    </div>
  </form>

  <?php if (!$payments): ?>
    <div class="empty-state">
      <i class="bi bi-cash-stack"></i>
      <div class="fw-semibold">No fee payments match this filter</div>
    </div>
  <?php else: ?>
    <div class="portal-table-wrap">
      <table class="portal-table portal-table-responsive">
        <thead>
          <tr>
            <th>Receipt</th>
            <th>Student</th>
            <th>Course</th>
            <th>Method</th>
            <th>Amount</th>
            <th>Date</th>
            <th>Status</th>
            <th>Receipt</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($payments as $p): ?>
            <tr>
              <td data-label="Receipt">
                <strong><?= e($p['receipt_no']) ?></strong>
                <div class="small text-muted"><?= e($p['transaction_id']) ?></div>
              </td>
              <td data-label="Student">
                <div><?= e($p['first_name'] . ' ' . $p['last_name']) ?></div>
                <div class="small text-muted"><?= e($p['register_no'] ?: 'Pending Reg.') ?></div>
              </td>
              <td data-label="Course"><?= e($p['course_code']) ?></td>
              <td data-label="Method"><?= e($p['payment_method']) ?></td>
              <td data-label="Amount" class="fw-semibold"><?= e(format_inr($p['amount'])) ?></td>
              <td data-label="Date"><?= e(format_datetime($p['paid_at'])) ?></td>
              <td data-label="Status"><?= render_badge_html($p['payment_status']) ?></td>
              <td data-label="Receipt">
                <a href="<?= e(app_url('student/receipt.php?id=' . (int) $p['id'])) ?>" class="btn-portal btn-portal-outline btn-sm-portal">View</a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<?php require __DIR__ . '/../layout/footer.php'; ?>
