<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

require_teacher();

$pdo = get_db();
$notices = $pdo->query(
    'SELECT cn.*, au.full_name AS author_name
     FROM campus_notices cn
     LEFT JOIN admin_users au ON au.id = cn.published_by
     ORDER BY cn.is_pinned DESC, cn.created_at DESC'
)->fetchAll();

$catBadgeMap = [
    'Urgent'      => 'badge-danger',
    'Exam'        => 'badge-warning',
    'Scholarship' => 'badge-success',
    'Event'       => 'badge-info',
    'Academic'    => 'badge-neutral',
];

$pageTitle = 'Campus Notices';
$activeNav = 'teacher_notices';
$portalMode = 'teacher';
$breadcrumbs = [
    ['label' => 'Teacher Portal', 'url' => app_url('teacher/dashboard.php')],
    ['label' => 'Notice Board', 'url' => null],
];
require __DIR__ . '/../layout/header.php';
?>

<div class="page-header">
  <div>
    <h1 class="page-title">Campus Notice Board</h1>
    <p class="page-subtitle">Official circulars, examination schedules, and academic alerts from administration.</p>
  </div>
</div>

<?php if (!$notices): ?>
  <section class="portal-card">
    <div class="empty-state"><i class="bi bi-megaphone"></i><div>No notices published yet.</div></div>
  </section>
<?php else: ?>
  <div class="d-flex flex-column gap-3">
    <?php foreach ($notices as $n): ?>
      <article class="portal-card">
        <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-2">
          <div class="d-flex align-items-center gap-2 flex-wrap">
            <?php if ((int) $n['is_pinned'] === 1): ?>
              <span class="status-badge badge-warning"><i class="bi bi-pin-angle-fill"></i> Pinned</span>
            <?php endif; ?>
            <span class="status-badge <?= e($catBadgeMap[$n['category']] ?? 'badge-neutral') ?>"><?= e($n['category']) ?></span>
            <h2 class="fs-6 fw-semibold mb-0"><?= e($n['title']) ?></h2>
          </div>
          <span class="small text-muted"><?= e(format_datetime($n['created_at'])) ?></span>
        </div>
        <p class="small text-secondary mb-2" style="white-space:pre-line;"><?= e($n['body']) ?></p>
        <div class="small text-muted">Issued by <?= e($n['author_name'] ?: 'Administration') ?></div>
      </article>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<?php require __DIR__ . '/../layout/footer.php'; ?>
