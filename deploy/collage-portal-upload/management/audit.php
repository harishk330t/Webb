<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

require_management();

$pdo = get_db();
$userId = (int) current_user_id();
$nStmt = $pdo->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0');
$nStmt->execute([$userId]);
$unreadCount = (int) $nStmt->fetchColumn();

$logs = $pdo->query(
    'SELECT al.*, COALESCE(NULLIF(al.actor_name, ""), au.full_name, "System") AS admin_name
     FROM admin_audit_logs al
     LEFT JOIN admin_users au ON au.id = al.admin_id
     ORDER BY al.created_at DESC LIMIT 100'
)->fetchAll();

$pageTitle = 'Governance & Audit Oversight';
$activeNav = 'mgmt_audit';
$portalMode = 'management';
$breadcrumbs = [
    ['label' => 'Management Portal', 'url' => app_url('management/dashboard.php')],
    ['label' => 'Governance Audit', 'url' => null],
];
require __DIR__ . '/../layout/header.php';
?>

<div class="page-header">
  <div>
    <h1 class="page-title">Governance &amp; Audit Oversight</h1>
    <p class="page-subtitle">Read-only compliance log of administrative approvals, fee modifications, and staff changes.</p>
  </div>
</div>

<section class="portal-card">
  <?php if (!$logs): ?>
    <div class="small text-muted">No audit entries recorded yet.</div>
  <?php else: ?>
    <div class="portal-table-wrap">
      <table class="portal-table portal-table-responsive">
        <thead><tr><th>Timestamp</th><th>Administrator</th><th>Action</th><th>Summary</th></tr></thead>
        <tbody>
          <?php foreach ($logs as $row): ?>
            <tr>
              <td data-label="Timestamp" class="small text-muted"><?= e(format_datetime($row['created_at'])) ?></td>
              <td data-label="Administrator" class="fw-medium"><?= e($row['admin_name']) ?></td>
              <td data-label="Action"><span class="status-badge badge-info"><?= e($row['action_type']) ?></span></td>
              <td data-label="Summary"><?= e($row['summary']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<?php require __DIR__ . '/../layout/footer.php'; ?>
