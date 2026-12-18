<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/validators.php';

require_admin();

$pdo = get_db();
$filterAction = clean_input($_GET['action'] ?? '');
$q = clean_input($_GET['q'] ?? '');

$where = ['1=1'];
$params = [];
if ($filterAction !== '') {
    $where[] = 'al.action_type = ?';
    $params[] = $filterAction;
}
if ($q !== '') {
    $where[] = '(al.summary LIKE ? OR COALESCE(NULLIF(al.actor_name, ""), au.full_name, "") LIKE ?)';
    $like = '%' . $q . '%';
    $params[] = $like;
    $params[] = $like;
}

$sql = 'SELECT al.*, COALESCE(NULLIF(al.actor_name, ""), au.full_name, "System") AS admin_name
        FROM admin_audit_logs al
        LEFT JOIN admin_users au ON au.id = al.admin_id
        WHERE ' . implode(' AND ', $where) . '
        ORDER BY al.created_at DESC
        LIMIT 100';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$logs = $stmt->fetchAll();

$actionTypes = $pdo->query('SELECT DISTINCT action_type FROM admin_audit_logs ORDER BY action_type ASC')->fetchAll(PDO::FETCH_COLUMN);

$pageTitle = 'Admin Audit Logs';
$activeNav = 'admin_audit';
$portalMode = 'admin';
$breadcrumbs = [
    ['label' => 'Admin Panel', 'url' => app_url('admin/dashboard.php')],
    ['label' => 'Audit Logs', 'url' => null],
];
require __DIR__ . '/../layout/header.php';
?>

<div class="page-header">
  <div>
    <h1 class="page-title">Administrative Audit Trail</h1>
    <p class="page-subtitle">Immutable log of admission decisions, leave approvals, fee edits, attendance updates, and account changes.</p>
  </div>
  <a href="<?= e(app_url('api/admin_export.php?type=audit_logs')) ?>" class="btn-portal btn-portal-outline">
    <i class="bi bi-download"></i> Export CSV
  </a>
</div>

<section class="portal-card">
  <form method="get" class="row g-2 mb-4 align-items-end">
    <div class="col-md-5">
      <label class="form-label-portal small mb-1" for="auditFilterQ">Search Summary or Admin</label>
      <input type="search" id="auditFilterQ" name="q" class="form-control-portal" value="<?= e($q) ?>" placeholder="APP-2026, Register No., admin name...">
    </div>
    <div class="col-md-4">
      <label class="form-label-portal small mb-1" for="auditFilterAction">Action Type</label>
      <select id="auditFilterAction" name="action" class="form-select-portal">
        <option value="">All Actions</option>
        <?php foreach ($actionTypes as $act): ?>
          <option value="<?= e((string) $act) ?>" <?= $filterAction === $act ? 'selected' : '' ?>><?= e((string) $act) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-3 d-flex gap-2">
      <button type="submit" class="btn-portal btn-portal-primary w-100" style="min-height:44px;">Filter</button>
      <a href="<?= e(app_url('admin/audit_logs.php')) ?>" class="btn-portal btn-portal-outline" style="min-height:44px;">Reset</a>
    </div>
  </form>

  <?php if (!$logs): ?>
    <div class="empty-state">
      <i class="bi bi-shield-check"></i>
      <div class="fw-semibold">No audit entries match your filter</div>
      <div class="small text-muted">Administrative changes will appear here automatically.</div>
    </div>
  <?php else: ?>
    <div class="portal-table-wrap">
      <table class="portal-table portal-table-responsive">
        <thead>
          <tr>
            <th>Timestamp</th>
            <th>Administrator</th>
            <th>Action</th>
            <th>Target</th>
            <th>Summary</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($logs as $row): ?>
            <tr>
              <td data-label="Timestamp" class="small text-muted"><?= e(format_datetime($row['created_at'])) ?></td>
              <td data-label="Administrator" class="fw-medium"><?= e($row['admin_name']) ?></td>
              <td data-label="Action"><span class="status-badge badge-info"><?= e($row['action_type']) ?></span></td>
              <td data-label="Target" class="small text-muted"><?= e($row['target_type']) ?> #<?= (int) $row['target_id'] ?></td>
              <td data-label="Summary"><?= e($row['summary']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<?php require __DIR__ . '/../layout/footer.php'; ?>
