<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

require_management();

$pdo = get_db();
$userId = (int) current_user_id();
$nStmt = $pdo->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0');
$nStmt->execute([$userId]);
$unreadCount = (int) $nStmt->fetchColumn();

$modeStats = $pdo->query('SELECT study_mode, COUNT(*) AS cnt FROM admissions GROUP BY study_mode ORDER BY cnt DESC')->fetchAll();
$statusStats = $pdo->query('SELECT status, COUNT(*) AS cnt FROM admissions GROUP BY status ORDER BY cnt DESC')->fetchAll();
$deptStats = $pdo->query(
    'SELECT d.code, d.name, SUM(c.intake_capacity) AS total_seats,
            COUNT(a.id) AS total_apps,
            SUM(CASE WHEN a.status = "Approved" THEN 1 ELSE 0 END) AS approved_apps
     FROM departments d
     LEFT JOIN courses c ON c.department_id = d.id
     LEFT JOIN admissions a ON a.course_id = c.id
     GROUP BY d.id
     ORDER BY d.name ASC'
)->fetchAll();

$pageTitle = 'Admission Intake Analytics';
$activeNav = 'mgmt_admissions';
$portalMode = 'management';
$breadcrumbs = [
    ['label' => 'Management Portal', 'url' => app_url('management/dashboard.php')],
    ['label' => 'Intake Analytics', 'url' => null],
];
require __DIR__ . '/../layout/header.php';
?>

<div class="page-header">
  <div>
    <h1 class="page-title">Admission Intake &amp; Capacity Analytics</h1>
    <p class="page-subtitle">Department seat fill rates, study mode preferences, and pipeline conversion.</p>
  </div>
  <a href="<?= e(app_url('api/management_export.php?type=intake')) ?>" class="btn-portal btn-portal-outline">
    <i class="bi bi-download"></i> Export Intake CSV
  </a>
</div>

<div class="row g-4 mb-4">
  <div class="col-lg-6">
    <section class="portal-card h-100">
      <div class="portal-card-header"><h2 class="portal-card-title">Pipeline Status Breakdown</h2></div>
      <div class="d-flex flex-column gap-2">
        <?php foreach ($statusStats as $ss): ?>
          <div class="d-flex justify-content-between align-items-center p-2 px-3 rounded bg-light border">
            <span class="fw-medium"><?= e($ss['status']) ?></span>
            <strong><?= (int) $ss['cnt'] ?></strong>
          </div>
        <?php endforeach; ?>
      </div>
    </section>
  </div>
  <div class="col-lg-6">
    <section class="portal-card h-100">
      <div class="portal-card-header"><h2 class="portal-card-title">Preferred Study Mode Demand</h2></div>
      <div class="d-flex flex-column gap-2">
        <?php foreach ($modeStats as $ms): ?>
          <div class="d-flex justify-content-between align-items-center p-2 px-3 rounded bg-light border">
            <span class="fw-medium"><?= e($ms['study_mode']) ?></span>
            <strong><?= (int) $ms['cnt'] ?></strong>
          </div>
        <?php endforeach; ?>
      </div>
    </section>
  </div>
</div>

<section class="portal-card">
  <div class="portal-card-header"><h2 class="portal-card-title">Department Seat Capacity Utilization</h2></div>
  <div class="portal-table-wrap">
    <table class="portal-table portal-table-responsive">
      <thead><tr><th>Department</th><th>Intake Capacity</th><th>Applications</th><th>Approved</th><th>Fill Rate</th></tr></thead>
      <tbody>
        <?php foreach ($deptStats as $ds): ?>
          <?php
            $cap = (int) $ds['total_seats'];
            $app = (int) $ds['approved_apps'];
            $fill = $cap > 0 ? round(($app / $cap) * 100, 1) : 0.0;
          ?>
          <tr>
            <td data-label="Department"><strong><?= e($ds['code']) ?></strong> &mdash; <?= e($ds['name']) ?></td>
            <td data-label="Intake Capacity"><?= $cap ?></td>
            <td data-label="Applications"><?= (int) $ds['total_apps'] ?></td>
            <td data-label="Approved"><?= $app ?></td>
            <td data-label="Fill Rate"><span class="status-badge badge-info"><?= number_format($fill, 1) ?>%</span></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>

<?php require __DIR__ . '/../layout/footer.php'; ?>
