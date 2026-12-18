<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

require_teacher();

$pdo = get_db();
$teacherId = (int) current_teacher_id();
$userId = (int) current_user_id();

$nStmt = $pdo->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0');
$nStmt->execute([$userId]);
$unreadCount = (int) $nStmt->fetchColumn();

$sStmt = $pdo->prepare('SELECT course_id, subject_code FROM teacher_subjects WHERE teacher_id = ?');
$sStmt->execute([$teacherId]);
$allocs = $sStmt->fetchAll();

$courseIds = array_values(array_unique(array_map('intval', array_column($allocs, 'course_id'))));
$subjCodes = array_values(array_unique(array_column($allocs, 'subject_code')));

$timetableByDay = [];
if ($courseIds && $subjCodes) {
    $cIn = implode(',', array_fill(0, count($courseIds), '?'));
    $sIn = implode(',', array_fill(0, count($subjCodes), '?'));
    $tStmt = $pdo->prepare(
        "SELECT ct.*, c.code AS course_code
         FROM course_timetable ct
         INNER JOIN courses c ON c.id = ct.course_id
         WHERE ct.course_id IN ($cIn) AND ct.subject_code IN ($sIn)
         ORDER BY FIELD(ct.day_of_week, 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'), ct.start_time ASC"
    );
    $tStmt->execute(array_merge($courseIds, $subjCodes));
    foreach ($tStmt->fetchAll() as $slot) {
        $timetableByDay[$slot['day_of_week']][] = $slot;
    }
}

$events = $pdo->query('SELECT * FROM academic_events WHERE COALESCE(end_date, event_date) >= CURDATE() ORDER BY event_date ASC LIMIT 8')->fetchAll();

$pageTitle = 'Teaching Schedule & Calendar';
$activeNav = 'teacher_timetable';
$portalMode = 'teacher';
$breadcrumbs = [
    ['label' => 'Teacher Portal', 'url' => app_url('teacher/dashboard.php')],
    ['label' => 'Teaching Schedule', 'url' => null],
];
require __DIR__ . '/../layout/header.php';
?>

<div class="page-header">
  <div>
    <h1 class="page-title">Teaching Timetable &amp; Academic Events</h1>
    <p class="page-subtitle">Your weekly lecture/lab slots and upcoming institutional dates.</p>
  </div>
</div>

<div class="row g-4">
  <div class="col-lg-7">
    <section class="portal-card h-100">
      <div class="portal-card-header">
        <h2 class="portal-card-title">Weekly Teaching Slots</h2>
      </div>
      <?php if (!$timetableByDay): ?>
        <div class="small text-muted">No timetable slots linked to your assigned subjects yet.</div>
      <?php else: ?>
        <div class="d-flex flex-column gap-3">
          <?php foreach ($timetableByDay as $day => $slots): ?>
            <div class="p-3 rounded-3 border bg-light">
              <div class="fw-semibold small text-uppercase mb-2"><?= e($day) ?></div>
              <div class="d-flex flex-column gap-2">
                <?php foreach ($slots as $sl): ?>
                  <div class="bg-white p-2 rounded border d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div>
                      <div class="fw-semibold small"><?= e($sl['subject_code']) ?> &mdash; <?= e($sl['subject_name']) ?></div>
                      <div class="text-muted" style="font-size:12px;"><?= e($sl['course_code']) ?> &bull; Room <?= e($sl['room_no']) ?></div>
                    </div>
                    <span class="status-badge badge-info"><?= e(substr($sl['start_time'], 0, 5)) ?> - <?= e(substr($sl['end_time'], 0, 5)) ?></span>
                  </div>
                <?php endforeach; ?>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>
  </div>

  <div class="col-lg-5">
    <section class="portal-card h-100">
      <div class="portal-card-header">
        <h2 class="portal-card-title">Upcoming Academic Events</h2>
      </div>
      <?php if (!$events): ?>
        <div class="small text-muted">No upcoming events.</div>
      <?php else: ?>
        <div class="d-flex flex-column gap-2">
          <?php foreach ($events as $ev): ?>
            <div class="p-3 rounded-3 border bg-light">
              <div class="d-flex justify-content-between align-items-center mb-1">
                <span class="status-badge badge-info"><?= e($ev['event_type']) ?></span>
                <span class="small text-muted"><?= e(format_date($ev['event_date'])) ?></span>
              </div>
              <div class="fw-semibold small"><?= e($ev['title']) ?></div>
              <div class="text-muted" style="font-size:12px;"><?= e($ev['venue']) ?></div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>
  </div>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
