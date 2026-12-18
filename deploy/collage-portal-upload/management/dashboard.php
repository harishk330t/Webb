<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/student_queries.php';

require_management();

$pdo = get_db();
$mgmtId = (int) current_management_id();
$userId = (int) current_user_id();

$mStmt = $pdo->prepare('SELECT * FROM management_users WHERE id = ? LIMIT 1');
$mStmt->execute([$mgmtId]);
$mgmt = $mStmt->fetch();

$nStmt = $pdo->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0');
$nStmt->execute([$userId]);
$unreadCount = (int) $nStmt->fetchColumn();

$totalCollected = (float) $pdo->query("SELECT COALESCE(SUM(amount), 0) FROM fee_payments WHERE payment_status = 'Successful'")->fetchColumn();
$totalExpected = (float) $pdo->query(
    'SELECT COALESCE(SUM(fs.total_fee), 0)
     FROM students s
     INNER JOIN fee_structures fs ON fs.course_id = s.course_id
     WHERE s.course_id IS NOT NULL'
)->fetchColumn();
$totalPending = max(0.0, round($totalExpected - $totalCollected, 2));
$collectionPct = $totalExpected > 0 ? min(100, round(($totalCollected / $totalExpected) * 100, 1)) : 0.0;

$totalPayrollPaid = (float) $pdo->query("SELECT COALESCE(SUM(net_payout), 0) FROM staff_payroll WHERE status = 'Paid'")->fetchColumn();
$totalPayrollPending = (float) $pdo->query("SELECT COALESCE(SUM(net_payout), 0) FROM staff_payroll WHERE status = 'Pending'")->fetchColumn();
$totalWaivers = (float) $pdo->query("SELECT COALESCE(SUM(waiver_amount), 0) FROM student_scholarships WHERE status = 'Approved'")->fetchColumn();
$totalExpenses = (float) $pdo->query("SELECT COALESCE(SUM(amount), 0) FROM campus_expenses WHERE approval_status = 'Approved'")->fetchColumn();
$netBalance = round($totalCollected - $totalPayrollPaid - $totalExpenses, 2);

$totalPending = max(0.0, round($totalExpected - $totalCollected - $totalWaivers, 2));

$totalStudents = (int) $pdo->query('SELECT COUNT(*) FROM students')->fetchColumn();
$approvedStudents = (int) $pdo->query("SELECT COUNT(*) FROM students WHERE admission_status = 'Approved'")->fetchColumn();
$openTickets = (int) $pdo->query("SELECT COUNT(*) FROM support_tickets WHERE status IN ('Open', 'In Progress')")->fetchColumn();
$totalTeachers = (int) $pdo->query('SELECT COUNT(*) FROM teachers')->fetchColumn();

$courseRows = $pdo->query(
    "SELECT c.code, c.name, c.intake_capacity, d.name AS dept_name,
            COALESCE(fs.total_fee, 0) AS annual_fee,
            COUNT(DISTINCT s.id) AS assigned_students,
            SUM(CASE WHEN s.admission_status = 'Approved' THEN 1 ELSE 0 END) AS approved_count,
            COALESCE((SELECT SUM(fp.amount) FROM fee_payments fp WHERE fp.course_id = c.id AND fp.payment_status = 'Successful'), 0) AS collected
     FROM courses c
     INNER JOIN departments d ON d.id = c.department_id
     LEFT JOIN fee_structures fs ON fs.course_id = c.id
     LEFT JOIN students s ON s.course_id = c.id
     GROUP BY c.id
     ORDER BY c.name ASC"
)->fetchAll();

$pageTitle = 'Management Overview';
$activeNav = 'mgmt_dashboard';
$portalMode = 'management';
$breadcrumbs = [
    ['label' => 'Management Portal', 'url' => null],
    ['label' => 'Executive Overview', 'url' => null],
];
require __DIR__ . '/../layout/header.php';
?>

<div class="page-header">
  <div>
    <h1 class="page-title">Executive Overview</h1>
    <p class="page-subtitle">
      <?= e($mgmt['full_name'] ?? 'Management') ?> &bull; <?= e($mgmt['designation'] ?? '') ?>
    </p>
  </div>
  <div class="d-flex flex-wrap gap-2">
    <a href="<?= e(app_url('management/payroll.php')) ?>" class="btn-portal btn-portal-primary">
      <i class="bi bi-wallet2"></i> Faculty Payroll
    </a>
    <a href="<?= e(app_url('management/finance.php')) ?>" class="btn-portal btn-portal-outline">
      <i class="bi bi-cash-coin"></i> Financial Report
    </a>
  </div>
</div>

<section class="row g-3 mb-4">
  <div class="col-12 col-sm-6 col-lg-3">
    <div class="stat-card">
      <div class="stat-icon stat-icon-success"><i class="bi bi-cash-stack"></i></div>
      <div>
        <div class="stat-label">Revenue Collected</div>
        <div class="stat-value" style="font-size:1.1rem;"><?= e(format_inr($totalCollected)) ?></div>
        <div class="stat-meta"><?= number_format($collectionPct, 1) ?>% of billed fees</div>
      </div>
    </div>
  </div>
  <div class="col-12 col-sm-6 col-lg-3">
    <div class="stat-card">
      <div class="stat-icon stat-icon-warning"><i class="bi bi-hourglass-split"></i></div>
      <div>
        <div class="stat-label">Pending Receivables</div>
        <div class="stat-value" style="font-size:1.1rem;"><?= e(format_inr($totalPending)) ?></div>
        <div class="stat-meta">Expected: <?= e(format_inr($totalExpected)) ?></div>
      </div>
    </div>
  </div>
  <div class="col-12 col-sm-6 col-lg-3">
    <div class="stat-card">
      <div class="stat-icon stat-icon-royal"><i class="bi bi-mortarboard-fill"></i></div>
      <div>
        <div class="stat-label">Admissions Approved</div>
        <div class="stat-value"><?= $approvedStudents ?> / <?= $totalStudents ?></div>
        <div class="stat-meta">Enrolled vs registered</div>
      </div>
    </div>
  </div>
  <div class="col-12 col-sm-6 col-lg-3">
    <div class="stat-card">
      <div class="stat-icon stat-icon-navy"><i class="bi bi-people-fill"></i></div>
      <div>
        <div class="stat-label">Faculty &amp; Helpdesk</div>
        <div class="stat-value"><?= $totalTeachers ?> Faculty</div>
        <div class="stat-meta"><?= $openTickets ?> open support tickets</div>
      </div>
    </div>
  </div>
</section>

<section class="row g-3 mb-4">
  <div class="col-12 col-sm-6 col-lg-3">
    <div class="stat-card">
      <div class="stat-icon stat-icon-royal"><i class="bi bi-wallet2"></i></div>
      <div>
        <div class="stat-label">Payroll Disbursed</div>
        <div class="stat-value" style="font-size:1.1rem;"><?= e(format_inr($totalPayrollPaid)) ?></div>
        <div class="stat-meta">Pending: <?= e(format_inr($totalPayrollPending)) ?></div>
      </div>
    </div>
  </div>
  <div class="col-12 col-sm-6 col-lg-3">
    <div class="stat-card">
      <div class="stat-icon stat-icon-warning"><i class="bi bi-receipt-cutoff"></i></div>
      <div>
        <div class="stat-label">Campus Expenses</div>
        <div class="stat-value" style="font-size:1.1rem;"><?= e(format_inr($totalExpenses)) ?></div>
        <div class="stat-meta">Approved CapEx &amp; OpEx</div>
      </div>
    </div>
  </div>
  <div class="col-12 col-sm-6 col-lg-3">
    <div class="stat-card">
      <div class="stat-icon stat-icon-navy"><i class="bi bi-award-fill"></i></div>
      <div>
        <div class="stat-label">Scholarship Waivers</div>
        <div class="stat-value" style="font-size:1.1rem;"><?= e(format_inr($totalWaivers)) ?></div>
        <div class="stat-meta">Active fee concessions</div>
      </div>
    </div>
  </div>
  <div class="col-12 col-sm-6 col-lg-3">
    <div class="stat-card">
      <div class="stat-icon stat-icon-success"><i class="bi bi-bank"></i></div>
      <div>
        <div class="stat-label">Net Institutional Balance</div>
        <div class="stat-value" style="font-size:1.1rem;"><?= e(format_inr($netBalance)) ?></div>
        <div class="stat-meta">Collected &minus; Payroll &minus; Expenses</div>
      </div>
    </div>
  </div>
</section>

<section class="portal-card">
  <div class="portal-card-header">
    <h2 class="portal-card-title">Program-Wise Revenue &amp; Seat Utilization</h2>
    <a href="<?= e(app_url('api/management_export.php?type=finance')) ?>" class="btn-portal btn-portal-outline btn-sm-portal">
      <i class="bi bi-download"></i> Export CSV
    </a>
  </div>
  <div class="portal-table-wrap">
    <table class="portal-table portal-table-responsive">
      <thead>
        <tr>
          <th>Program</th>
          <th>Seats Filled</th>
          <th>Annual Fee</th>
          <th>Collected</th>
          <th>Expected</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($courseRows as $c): ?>
          <?php
            $assigned = (int) $c['assigned_students'];
            $cap = (int) $c['intake_capacity'];
            $expected = $assigned * (float) $c['annual_fee'];
          ?>
          <tr>
            <td data-label="Program">
              <strong><?= e($c['code']) ?></strong> &mdash; <?= e($c['name']) ?>
              <div class="small text-muted"><?= e($c['dept_name']) ?></div>
            </td>
            <td data-label="Seats Filled">
              <strong><?= (int) $c['approved_count'] ?></strong> / <?= $cap ?>
              <span class="small text-muted">(<?= $assigned ?> applicants)</span>
            </td>
            <td data-label="Annual Fee"><?= e(format_inr($c['annual_fee'])) ?></td>
            <td data-label="Collected" class="text-success fw-semibold"><?= e(format_inr($c['collected'])) ?></td>
            <td data-label="Expected"><?= e(format_inr($expected)) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>

<?php require __DIR__ . '/../layout/footer.php'; ?>
