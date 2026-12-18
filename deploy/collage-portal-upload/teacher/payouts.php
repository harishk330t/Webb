<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

require_teacher();

$pdo = get_db();
$userId = (int) current_user_id();

$stmt = $pdo->prepare('SELECT * FROM staff_payroll WHERE staff_user_id = ? ORDER BY pay_month DESC, created_at DESC');
$stmt->execute([$userId]);
$payouts = $stmt->fetchAll();

$totalReceived = 0.0;
$pendingAmount = 0.0;
foreach ($payouts as $p) {
    if ($p['status'] === 'Paid') {
        $totalReceived += (float) $p['net_payout'];
    } else {
        $pendingAmount += (float) $p['net_payout'];
    }
}

$pageTitle = 'My Salary & Payouts';
$activeNav = 'teacher_payouts';
$portalMode = 'teacher';
$breadcrumbs = [
    ['label' => 'Teacher Portal', 'url' => app_url('teacher/dashboard.php')],
    ['label' => 'Salary & Payslips', 'url' => null],
];
require __DIR__ . '/../layout/header.php';
?>

<div class="page-header">
  <div>
    <h1 class="page-title">Faculty Salary &amp; Payslips</h1>
    <p class="page-subtitle">View monthly salary disbursements processed by Management and download official PDF payslips.</p>
  </div>
</div>

<section class="row g-3 mb-4">
  <div class="col-12 col-sm-6">
    <div class="stat-card">
      <div class="stat-icon stat-icon-success"><i class="bi bi-wallet2"></i></div>
      <div>
        <div class="stat-label">Total Salary Disbursed</div>
        <div class="stat-value" style="font-size:1.15rem;"><?= e(format_inr($totalReceived)) ?></div>
        <div class="stat-meta">Paid by Management Finance</div>
      </div>
    </div>
  </div>
  <div class="col-12 col-sm-6">
    <div class="stat-card">
      <div class="stat-icon stat-icon-warning"><i class="bi bi-hourglass-split"></i></div>
      <div>
        <div class="stat-label">Pending Disbursement</div>
        <div class="stat-value" style="font-size:1.15rem;"><?= e(format_inr($pendingAmount)) ?></div>
        <div class="stat-meta">Queued for payout</div>
      </div>
    </div>
  </div>
</section>

<section class="portal-card">
  <div class="portal-card-header">
    <h2 class="portal-card-title">Monthly Payout History</h2>
  </div>
  <?php if (!$payouts): ?>
    <div class="empty-state">
      <i class="bi bi-cash-coin"></i>
      <div class="fw-semibold">No Salary Payouts Recorded Yet</div>
      <div class="small text-muted">Once Management processes your monthly salary, your payslips will appear here.</div>
    </div>
  <?php else: ?>
    <div class="portal-table-wrap">
      <table class="portal-table portal-table-responsive">
        <thead>
          <tr>
            <th>Month &amp; Ref</th>
            <th>Base</th>
            <th>Allowances</th>
            <th>Deductions</th>
            <th>Net Payout</th>
            <th>Status</th>
            <th>Payslip</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($payouts as $p): ?>
            <tr>
              <td data-label="Month & Ref">
                <strong><?= e($p['pay_month']) ?></strong>
                <div class="small text-muted"><?= e($p['payout_ref']) ?> &bull; <?= e($p['payment_method']) ?></div>
              </td>
              <td data-label="Base"><?= e(format_inr($p['base_salary'])) ?></td>
              <td data-label="Allowances" class="text-success">+<?= e(format_inr($p['allowances'])) ?></td>
              <td data-label="Deductions" class="text-danger">-<?= e(format_inr($p['deductions'])) ?></td>
              <td data-label="Net Payout"><strong><?= e(format_inr($p['net_payout'])) ?></strong></td>
              <td data-label="Status">
                <span class="status-badge <?= $p['status'] === 'Paid' ? 'badge-success' : 'badge-warning' ?>"><?= e($p['status']) ?></span>
              </td>
              <td data-label="Payslip">
                <a href="<?= e(app_url('teacher/payslip_pdf.php?id=' . (int) $p['id'])) ?>" class="btn-portal btn-portal-primary btn-sm-portal">
                  <i class="bi bi-file-earmark-pdf"></i> PDF
                </a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<?php require __DIR__ . '/../layout/footer.php'; ?>
