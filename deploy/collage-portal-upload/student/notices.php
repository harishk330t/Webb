<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/validators.php';

require_student();

$pdo = get_db();
$studentId = (int) current_student_id();
$userId = (int) current_user_id();

$ctx = fetch_student_context($pdo, $studentId, $userId);
$student = $ctx['student'];
$unreadCount = $ctx['unread_count'];

$filterCat = clean_input($_GET['category'] ?? '');
$where = ['1=1'];
$params = [];
if ($student['admission_status'] !== 'Approved') {
    $where[] = "cn.audience = 'All Students'";
}
if (in_array($filterCat, ['Academic', 'Exam', 'Event', 'Scholarship', 'Urgent'], true)) {
    $where[] = 'cn.category = ?';
    $params[] = $filterCat;
}

$sql = 'SELECT cn.*, au.full_name AS author_name
        FROM campus_notices cn
        LEFT JOIN admin_users au ON au.id = cn.published_by
        WHERE ' . implode(' AND ', $where) . '
        ORDER BY cn.is_pinned DESC, cn.created_at DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$notices = $stmt->fetchAll();

$catBadgeMap = [
    'Urgent'      => 'badge-danger',
    'Exam'        => 'badge-warning',
    'Scholarship' => 'badge-success',
    'Event'       => 'badge-info',
    'Academic'    => 'badge-neutral',
];

$pageTitle = 'Campus Notice Board';
$activeNav = 'notices';
$portalMode = 'student';
$breadcrumbs = [
    ['label' => 'Dashboard', 'url' => app_url('student/dashboard.php')],
    ['label' => 'Notice Board', 'url' => null],
];
require __DIR__ . '/../layout/header.php';
?>

<div class="page-header">
  <div>
    <h1 class="page-title">Campus Notice Board</h1>
    <p class="page-subtitle">Official university announcements, exam alerts, scholarship windows, and campus events.</p>
  </div>
</div>

<section class="portal-card mb-4">
  <div class="d-flex flex-wrap gap-2">
    <a href="<?= e(app_url('student/notices.php')) ?>" class="btn-portal btn-sm-portal <?= $filterCat === '' ? 'btn-portal-primary' : 'btn-portal-outline' ?>">All</a>
    <?php foreach (['Urgent', 'Academic', 'Exam', 'Scholarship', 'Event'] as $cat): ?>
      <a href="<?= e(app_url('student/notices.php?category=' . urlencode($cat))) ?>"
         class="btn-portal btn-sm-portal <?= $filterCat === $cat ? 'btn-portal-primary' : 'btn-portal-outline' ?>">
        <?= e($cat) ?>
      </a>
    <?php endforeach; ?>
  </div>
</section>

<?php if (!$notices): ?>
  <section class="portal-card">
    <div class="empty-state">
      <i class="bi bi-megaphone"></i>
      <div class="fw-semibold">No notices in this category</div>
      <div class="small text-muted">Check back later for updates from the administration office.</div>
    </div>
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
        <div class="small text-muted">
          Issued by <?= e($n['author_name'] ?: 'Administration') ?> &bull; Audience: <?= e($n['audience']) ?>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<?php require __DIR__ . '/../layout/footer.php'; ?>
