<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/student_queries.php';

require_admin();

$pdo = get_db();

$totalStudents = (int) $pdo->query('SELECT COUNT(*) FROM students')->fetchColumn();
$pendingAdm = (int) $pdo->query("SELECT COUNT(*) FROM admissions WHERE status IN ('Submitted', 'Under Review')")->fetchColumn();
$pendingLeaves = (int) $pdo->query("SELECT COUNT(*) FROM leave_applications WHERE status = 'Pending'")->fetchColumn();
$totalCollected = (float) $pdo->query("SELECT COALESCE(SUM(amount), 0) FROM fee_payments WHERE payment_status = 'Successful'")->fetchColumn();

$recentAdm = $pdo->query(
    "SELECT a.id, a.application_no, a.full_name, a.status, a.created_at, c.code AS course_code
     FROM admissions a
     INNER JOIN courses c ON c.id = a.course_id
     ORDER BY a.created_at DESC LIMIT 5"
)->fetchAll();

$recentLeaves = $pdo->query(
    "SELECT la.id, la.leave_ref_no, la.leave_type, la.total_days, la.status, s.first_name, s.last_name
     FROM leave_applications la
     INNER JOIN students s ON s.id = la.student_id
     ORDER BY la.created_at DESC LIMIT 5"
)->fetchAll();

$recentAudit = $pdo->query(
    'SELECT al.action_type, al.summary, al.created_at, COALESCE(NULLIF(al.actor_name, ""), au.full_name, "System") AS admin_name
     FROM admin_audit_logs al
     LEFT JOIN admin_users au ON au.id = al.admin_id
     ORDER BY al.created_at DESC LIMIT 5'
)->fetchAll();

$pageTitle = 'Admin Dashboard';
$activeNav = 'admin_dashboard';
$portalMode = 'admin';
$breadcrumbs = [
    ['label' => 'Admin Panel', 'url' => null],
    ['label' => 'Overview', 'url' => null],
];
require __DIR__ . '/../layout/header.php';
?>

<div class="page-header">
  <div>
    <h1 class="page-title">Administration Overview</h1>
    <p class="page-subtitle">Monitor admissions queue, pending leave approvals, fee collections, and course settings.</p>
  </div>
  <div class="d-flex flex-wrap gap-2">
    <a href="<?= e(app_url('admin/admissions.php')) ?>" class="btn-portal btn-portal-primary">Review Admissions</a>
    <a href="<?= e(app_url('admin/leaves.php')) ?>" class="btn-portal btn-portal-outline">Review Leaves</a>
  </div>
</div>

<section class="row g-3 mb-4">
  <div class="col-12 col-sm-6 col-lg-3">
    <div class="stat-card">
      <div class="stat-icon stat-icon-navy"><i class="bi bi-people-fill"></i></div>
      <div>
        <div class="stat-label">Registered Students</div>
        <div class="stat-value"><?= $totalStudents ?></div>
        <div class="stat-meta">Active student accounts</div>
      </div>
    </div>
  </div>
  <div class="col-12 col-sm-6 col-lg-3">
    <div class="stat-card">
      <div class="stat-icon stat-icon-warning"><i class="bi bi-hourglass-split"></i></div>
      <div>
        <div class="stat-label">Admissions Queue</div>
        <div class="stat-value"><?= $pendingAdm ?></div>
        <div class="stat-meta">Submitted / Under Review</div>
      </div>
    </div>
  </div>
  <div class="col-12 col-sm-6 col-lg-3">
    <div class="stat-card">
      <div class="stat-icon stat-icon-royal"><i class="bi bi-calendar2-event"></i></div>
      <div>
        <div class="stat-label">Pending Leaves</div>
        <div class="stat-value"><?= $pendingLeaves ?></div>
        <div class="stat-meta">Awaiting decision</div>
      </div>
    </div>
  </div>
  <div class="col-12 col-sm-6 col-lg-3">
    <div class="stat-card">
      <div class="stat-icon stat-icon-success"><i class="bi bi-cash-coin"></i></div>
      <div>
        <div class="stat-label">Total Fee Collected</div>
        <div class="stat-value" style="font-size:1.1rem;"><?= e(format_inr($totalCollected)) ?></div>
        <div class="stat-meta">Verified successful txns</div>
      </div>
    </div>
  </div>
</section>

<div class="row g-4">
  <div class="col-lg-6">
    <section class="portal-card h-100">
      <div class="portal-card-header">
        <h2 class="portal-card-title">Recent Admission Applications</h2>
        <a href="<?= e(app_url('admin/admissions.php')) ?>" class="small fw-semibold">Manage all</a>
      </div>
      <?php if (!$recentAdm): ?>
        <div class="empty-state"><i class="bi bi-inbox"></i><div>No admission applications yet.</div></div>
      <?php else: ?>
        <div class="portal-table-wrap">
          <table class="portal-table portal-table-responsive">
            <thead><tr><th>App No.</th><th>Applicant</th><th>Course</th><th>Status</th></tr></thead>
            <tbody>
              <?php foreach ($recentAdm as $a): ?>
                <tr>
                  <td data-label="App No."><strong><?= e($a['application_no']) ?></strong></td>
                  <td data-label="Applicant"><?= e($a['full_name']) ?></td>
                  <td data-label="Course"><?= e($a['course_code']) ?></td>
                  <td data-label="Status"><?= render_badge_html($a['status']) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </section>
  </div>

  <div class="col-lg-6">
    <section class="portal-card h-100">
      <div class="portal-card-header">
        <h2 class="portal-card-title">Recent Leave Requests</h2>
        <a href="<?= e(app_url('admin/leaves.php')) ?>" class="small fw-semibold">Manage all</a>
      </div>
      <?php if (!$recentLeaves): ?>
        <div class="empty-state"><i class="bi bi-calendar2"></i><div>No leave requests yet.</div></div>
      <?php else: ?>
        <div class="portal-table-wrap">
          <table class="portal-table portal-table-responsive">
            <thead><tr><th>Ref No.</th><th>Student</th><th>Type / Days</th><th>Status</th></tr></thead>
            <tbody>
              <?php foreach ($recentLeaves as $l): ?>
                <tr>
                  <td data-label="Ref No."><strong><?= e($l['leave_ref_no']) ?></strong></td>
                  <td data-label="Student"><?= e($l['first_name'] . ' ' . $l['last_name']) ?></td>
                  <td data-label="Type / Days"><?= e($l['leave_type']) ?> (<?= (int) $l['total_days'] ?>d)</td>
                  <td data-label="Status"><?= render_badge_html($l['status']) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </section>
  </div>
</div>

<section class="portal-card mt-4">
  <div class="portal-card-header">
    <h2 class="portal-card-title">Recent Administrative Audit Activity</h2>
    <a href="<?= e(app_url('admin/audit_logs.php')) ?>" class="small fw-semibold">View full audit log</a>
  </div>
  <?php if (!$recentAudit): ?>
    <div class="small text-muted">No administrative actions logged yet.</div>
  <?php else: ?>
    <div class="portal-table-wrap">
      <table class="portal-table portal-table-responsive">
        <thead><tr><th>Time</th><th>Admin</th><th>Action</th><th>Summary</th></tr></thead>
        <tbody>
          <?php foreach ($recentAudit as $au): ?>
            <tr>
              <td data-label="Time" class="small text-muted"><?= e(format_datetime($au['created_at'])) ?></td>
              <td data-label="Admin" class="fw-medium"><?= e($au['admin_name']) ?></td>
              <td data-label="Action"><span class="status-badge badge-info"><?= e($au['action_type']) ?></span></td>
              <td data-label="Summary"><?= e($au['summary']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<?php require __DIR__ . '/../layout/footer.php'; ?>
