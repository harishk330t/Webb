<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/student_queries.php';

require_management();

$pdo = get_db();
$userId = (int) current_user_id();
$nStmt = $pdo->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0');
$nStmt->execute([$userId]);
$unreadCount = (int) $nStmt->fetchColumn();

$methodStats = $pdo->query(
    "SELECT payment_method, COUNT(*) AS txns, COALESCE(SUM(amount), 0) AS total_amount
     FROM fee_payments
     WHERE payment_status = 'Successful'
     GROUP BY payment_method
     ORDER BY total_amount DESC"
)->fetchAll();

$recentPayments = $pdo->query(
    'SELECT fp.*, s.first_name, s.last_name, s.register_no, c.code AS course_code
     FROM fee_payments fp
     INNER JOIN students s ON s.id = fp.student_id
     INNER JOIN courses c ON c.id = fp.course_id
     ORDER BY fp.paid_at DESC LIMIT 20'
)->fetchAll();

$receivables = $pdo->query(
    "SELECT s.id, s.register_no, s.first_name, s.last_name, c.code AS course_code,
            fs.total_fee,
            COALESCE((SELECT SUM(ss.waiver_amount) FROM student_scholarships ss WHERE ss.student_id = s.id AND ss.status = 'Approved'), 0) AS waiver_amount,
            COALESCE((SELECT SUM(fp.amount) FROM fee_payments fp WHERE fp.student_id = s.id AND fp.payment_status = 'Successful'), 0) AS paid_amount
     FROM students s
     INNER JOIN courses c ON c.id = s.course_id
     INNER JOIN fee_structures fs ON fs.course_id = s.course_id
     WHERE s.admission_status = 'Approved'
     ORDER BY s.first_name ASC, s.last_name ASC"
)->fetchAll();

$pageTitle = 'Financial Analytics';
$activeNav = 'mgmt_finance';
$portalMode = 'management';
$breadcrumbs = [
    ['label' => 'Management Portal', 'url' => app_url('management/dashboard.php')],
    ['label' => 'Financial Analytics', 'url' => null],
];
require __DIR__ . '/../layout/header.php';
?>

<div class="page-header">
  <div>
    <h1 class="page-title">Institutional Finance &amp; Fee Analytics</h1>
    <p class="page-subtitle">Review payment channel breakdown and recent fee collections.</p>
  </div>
  <a href="<?= e(app_url('api/management_export.php?type=finance')) ?>" class="btn-portal btn-portal-outline">
    <i class="bi bi-download"></i> Export Finance CSV
  </a>
</div>

<section class="row g-3 mb-4">
  <?php foreach ($methodStats as $ms): ?>
    <div class="col-12 col-sm-6 col-lg-3">
      <div class="stat-card">
        <div class="stat-icon stat-icon-teal"><i class="bi bi-credit-card"></i></div>
        <div>
          <div class="stat-label"><?= e($ms['payment_method']) ?></div>
          <div class="stat-value" style="font-size:1.05rem;"><?= e(format_inr($ms['total_amount'])) ?></div>
          <div class="stat-meta"><?= (int) $ms['txns'] ?> successful txns</div>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
</section>

<section class="portal-card mb-4">
  <div class="portal-card-header">
    <h2 class="portal-card-title">Pending Student Receivables</h2>
  </div>
  <div class="portal-table-wrap">
    <table class="portal-table portal-table-responsive">
      <thead><tr><th>Student</th><th>Course</th><th>Total Fee</th><th>Waiver</th><th>Paid</th><th>Net Due</th><th>Action</th></tr></thead>
      <tbody>
        <?php $hasDue = false; foreach ($receivables as $r): ?>
          <?php
            $netFee = max(0.0, (float) $r['total_fee'] - (float) $r['waiver_amount']);
            $due    = max(0.0, round($netFee - (float) $r['paid_amount'], 2));
            if ($due <= 0) continue;
            $hasDue = true;
          ?>
          <tr>
            <td data-label="Student">
              <div class="fw-semibold"><?= e(trim($r['first_name'] . ' ' . $r['last_name'])) ?></div>
              <div class="small text-muted"><?= e($r['register_no'] ?: 'Pending') ?></div>
            </td>
            <td data-label="Course"><?= e($r['course_code']) ?></td>
            <td data-label="Total Fee"><?= e(format_inr($r['total_fee'])) ?></td>
            <td data-label="Waiver" class="text-success"><?= e(format_inr($r['waiver_amount'])) ?></td>
            <td data-label="Paid"><?= e(format_inr($r['paid_amount'])) ?></td>
            <td data-label="Net Due" class="fw-semibold text-warning"><?= e(format_inr($due)) ?></td>
            <td data-label="Action">
              <button type="button" class="btn-portal btn-portal-outline btn-sm-portal send-fee-rem-btn" data-id="<?= (int) $r['id'] ?>">
                <i class="bi bi-bell"></i> Send Reminder
              </button>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$hasDue): ?>
          <tr><td colspan="7" class="text-center small text-muted">All approved students have cleared their net fee balance.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</section>

<section class="portal-card">
  <div class="portal-card-header">
    <h2 class="portal-card-title">Recent Fee Transactions</h2>
  </div>
  <div class="portal-table-wrap">
    <table class="portal-table portal-table-responsive">
      <thead><tr><th>Receipt</th><th>Student</th><th>Course</th><th>Method</th><th>Amount</th><th>Status</th></tr></thead>
      <tbody>
        <?php foreach ($recentPayments as $p): ?>
          <tr>
            <td data-label="Receipt"><strong><?= e($p['receipt_no']) ?></strong><div class="small text-muted"><?= e(format_datetime($p['paid_at'])) ?></div></td>
            <td data-label="Student"><?= e(trim($p['first_name'] . ' ' . $p['last_name'])) ?> (<?= e($p['register_no'] ?: 'Pending') ?>)</td>
            <td data-label="Course"><?= e($p['course_code']) ?></td>
            <td data-label="Method"><?= e($p['payment_method']) ?></td>
            <td data-label="Amount" class="fw-semibold"><?= e(format_inr($p['amount'])) ?></td>
            <td data-label="Status"><?= render_badge_html($p['payment_status']) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>

<?= csrf_field() ?>
<?php require __DIR__ . '/../layout/footer.php'; ?>
<script>
$(function () {
  var csrfToken = $('input[name="csrf_token"]').first().val();
  $(document).on('click', '.send-fee-rem-btn', function () {
    var $btn = $(this);
    PortalUI.ajaxPost('api/management_fee_reminder.php', {
      student_id: $btn.data('id'),
      csrf_token: csrfToken
    }, $btn, 'Sending...')
      .done(function (res) {
        if (res && res.success) {
          PortalUI.showToast(res.message, 'success');
        }
      })
      .fail(function (xhr) {
        var json = xhr.responseJSON || {};
        PortalUI.showToast(json.message || 'Could not send fee reminder.', 'danger');
      });
  });
});
</script>
