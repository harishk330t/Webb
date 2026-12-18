<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/validators.php';

require_student();

$pdo = get_db();
$studentId = (int) current_student_id();
$userId = (int) current_user_id();

$ctx = fetch_student_context($pdo, $studentId, $userId);
$unreadCount = $ctx['unread_count'];

$monthParam = clean_input($_GET['month'] ?? date('Y-m'));
if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $monthParam)) {
    $monthParam = date('Y-m');
}
$filterType = clean_input($_GET['type'] ?? '');
$allowedTypes = ['Academic', 'Exam', 'Holiday', 'Cultural / Tech', 'Deadline'];
if (!in_array($filterType, $allowedTypes, true)) {
    $filterType = '';
}

$monthStart = new DateTimeImmutable($monthParam . '-01');
$monthEnd   = $monthStart->modify('last day of this month');
$prevMonth  = $monthStart->modify('-1 month')->format('Y-m');
$nextMonth  = $monthStart->modify('+1 month')->format('Y-m');

$where = ['(event_date <= ? AND COALESCE(end_date, event_date) >= ?)'];
$params = [$monthEnd->format('Y-m-d'), $monthStart->format('Y-m-d')];
if ($filterType !== '') {
    $where[] = 'event_type = ?';
    $params[] = $filterType;
}

$stmt = $pdo->prepare(
    'SELECT * FROM academic_events WHERE ' . implode(' AND ', $where) . ' ORDER BY event_date ASC, start_time ASC'
);
$stmt->execute($params);
$monthEvents = $stmt->fetchAll();

// Map events to every day in this month grid
$eventsByDay = [];
foreach ($monthEvents as $ev) {
    $start = new DateTimeImmutable($ev['event_date']);
    $end   = !empty($ev['end_date']) ? new DateTimeImmutable($ev['end_date']) : $start;
    if ($start < $monthStart) $start = $monthStart;
    if ($end > $monthEnd) $end = $monthEnd;
    for ($d = $start; $d <= $end; $d = $d->modify('+1 day')) {
        $eventsByDay[$d->format('Y-m-d')][] = $ev;
    }
}

$upcomingStmt = $pdo->prepare(
    'SELECT * FROM academic_events WHERE COALESCE(end_date, event_date) >= CURDATE() ORDER BY event_date ASC LIMIT 8'
);
$upcomingStmt->execute();
$upcomingEvents = $upcomingStmt->fetchAll();

$chipMap = [
    'Exam'            => 'event-chip-exam',
    'Holiday'         => 'event-chip-holiday',
    'Deadline'        => 'event-chip-deadline',
    'Cultural / Tech' => 'event-chip-tech',
    'Academic'        => 'event-chip-academic',
];

$firstWeekday = (int) $monthStart->format('w'); // 0 (Sun) - 6 (Sat)
$daysInMonth  = (int) $monthStart->format('t');
$todayStr     = date('Y-m-d');

$pageTitle = 'Academic Calendar';
$activeNav = 'calendar';
$portalMode = 'student';
$breadcrumbs = [
    ['label' => 'Dashboard', 'url' => app_url('student/dashboard.php')],
    ['label' => 'Academic Calendar', 'url' => null],
];
require __DIR__ . '/../layout/header.php';
?>

<div class="page-header">
  <div>
    <h1 class="page-title">Academic Calendar of Events</h1>
    <p class="page-subtitle">Stay on top of exam dates, fee deadlines, institutional holidays, and campus events.</p>
  </div>
  <div class="d-flex align-items-center gap-2">
    <a href="<?= e(app_url('student/calendar.php?month=' . $prevMonth . ($filterType !== '' ? '&type=' . urlencode($filterType) : ''))) ?>"
       class="btn-portal btn-portal-outline btn-sm-portal" aria-label="Previous month">
      <i class="bi bi-chevron-left"></i>
    </a>
    <span class="fw-semibold px-2"><?= e($monthStart->format('F Y')) ?></span>
    <a href="<?= e(app_url('student/calendar.php?month=' . $nextMonth . ($filterType !== '' ? '&type=' . urlencode($filterType) : ''))) ?>"
       class="btn-portal btn-portal-outline btn-sm-portal" aria-label="Next month">
      <i class="bi bi-chevron-right"></i>
    </a>
    <a href="<?= e(app_url('student/calendar.php')) ?>" class="btn-portal btn-portal-outline btn-sm-portal">Today</a>
  </div>
</div>

<section class="portal-card mb-4">
  <div class="d-flex flex-wrap gap-2">
    <a href="<?= e(app_url('student/calendar.php?month=' . $monthParam)) ?>"
       class="btn-portal btn-sm-portal <?= $filterType === '' ? 'btn-portal-primary' : 'btn-portal-outline' ?>">All Events</a>
    <?php foreach ($allowedTypes as $tp): ?>
      <a href="<?= e(app_url('student/calendar.php?month=' . $monthParam . '&type=' . urlencode($tp))) ?>"
         class="btn-portal btn-sm-portal <?= $filterType === $tp ? 'btn-portal-primary' : 'btn-portal-outline' ?>">
        <?= e($tp) ?>
      </a>
    <?php endforeach; ?>
  </div>
</section>

<div class="row g-4">
  <div class="col-lg-8">
    <section class="portal-card">
      <div class="calendar-grid mb-1">
        <?php foreach (['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'] as $wd): ?>
          <div class="calendar-weekday"><?= $wd ?></div>
        <?php endforeach; ?>
      </div>
      <div class="calendar-grid">
        <?php for ($i = 0; $i < $firstWeekday; $i++): ?>
          <div class="calendar-cell is-empty"></div>
        <?php endfor; ?>

        <?php for ($day = 1; $day <= $daysInMonth; $day++): ?>
          <?php
            $dateStr = $monthStart->format('Y-m-') . sprintf('%02d', $day);
            $dayEvs = $eventsByDay[$dateStr] ?? [];
            $cls = 'calendar-cell' . ($dateStr === $todayStr ? ' is-today' : '') . ($dayEvs ? ' has-events' : '');
          ?>
          <div class="<?= $cls ?>"
               <?php if ($dayEvs): ?>
                 data-date-label="<?= e(format_date($dateStr)) ?>"
                 data-events="<?= e(json_encode($dayEvs, JSON_UNESCAPED_UNICODE)) ?>"
               <?php endif; ?>>
            <div class="d-flex justify-content-between align-items-center">
              <span class="calendar-day-num"><?= $day ?></span>
              <?php if ($dateStr === $todayStr): ?>
                <span class="badge bg-primary" style="font-size:9px;">Today</span>
              <?php endif; ?>
            </div>
            <?php foreach (array_slice($dayEvs, 0, 2) as $ev): ?>
              <span class="event-chip <?= e($chipMap[$ev['event_type']] ?? 'event-chip-academic') ?>" title="<?= e($ev['title']) ?>">
                <?= e($ev['title']) ?>
              </span>
            <?php endforeach; ?>
            <?php if (count($dayEvs) > 2): ?>
              <span class="text-muted" style="font-size:10px;">+<?= count($dayEvs) - 2 ?> more</span>
            <?php endif; ?>
          </div>
        <?php endfor; ?>
      </div>
    </section>
  </div>

  <div class="col-lg-4">
    <section class="portal-card h-100">
      <div class="portal-card-header">
        <h2 class="portal-card-title">Upcoming Schedule</h2>
      </div>
      <?php if (!$upcomingEvents): ?>
        <div class="small text-muted">No upcoming events scheduled.</div>
      <?php else: ?>
        <div class="d-flex flex-column gap-3">
          <?php foreach ($upcomingEvents as $ue): ?>
            <div class="p-3 rounded-3 border bg-light">
              <div class="d-flex justify-content-between align-items-center gap-2 mb-1">
                <span class="event-chip <?= e($chipMap[$ue['event_type']] ?? 'event-chip-academic') ?>"><?= e($ue['event_type']) ?></span>
                <span class="small text-muted">
                  <?= e(format_date($ue['event_date'])) ?><?= !empty($ue['end_date']) ? ' – ' . e(format_date($ue['end_date'])) : '' ?>
                </span>
              </div>
              <div class="fw-semibold small text-dark"><?= e($ue['title']) ?></div>
              <div class="text-muted mt-1" style="font-size:12px;">
                <?= e($ue['venue']) ?><?= !empty($ue['start_time']) ? ' • ' . e(substr($ue['start_time'], 0, 5)) : '' ?>
              </div>
              <?php if (!empty($ue['description'])): ?>
                <div class="small text-secondary mt-1"><?= e($ue['description']) ?></div>
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>
  </div>
</div>

<!-- Day Events Detail Modal -->
<div class="modal fade" id="dayEventsModal" tabindex="-1" aria-labelledby="dayEventsTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow-lg" style="border-radius:12px;">
      <div class="modal-header border-bottom">
        <h2 class="modal-title fs-6 fw-semibold" id="dayEventsTitle">Events</h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body" id="dayEventsBody"></div>
      <div class="modal-footer border-top">
        <button type="button" class="btn-portal btn-portal-outline" data-bs-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
<script>
$(function () {
  var chipMap = {
    'Exam': 'event-chip-exam',
    'Holiday': 'event-chip-holiday',
    'Deadline': 'event-chip-deadline',
    'Cultural / Tech': 'event-chip-tech',
    'Academic': 'event-chip-academic'
  };
  $(document).on('click', '.calendar-cell.has-events', function () {
    var dateLabel = $(this).data('date-label');
    var evs = $(this).data('events') || [];
    var esc = PortalUI.escapeHtml;
    $('#dayEventsTitle').text('Events on ' + dateLabel);
    var html = '<div class="d-flex flex-column gap-3">';
    evs.forEach(function (ev) {
      var cls = chipMap[ev.event_type] || 'event-chip-academic';
      html += '<div class="p-3 rounded-3 border bg-light">' +
        '<div class="d-flex justify-content-between align-items-center mb-1">' +
          '<span class="event-chip ' + cls + '">' + esc(ev.event_type) + '</span>' +
          (ev.start_time ? '<span class="small text-muted">' + esc(ev.start_time.slice(0, 5)) + '</span>' : '') +
        '</div>' +
        '<div class="fw-semibold text-dark">' + esc(ev.title) + '</div>' +
        '<div class="small text-muted mt-1"><i class="bi bi-geo-alt"></i> ' + esc(ev.venue) + '</div>' +
        (ev.description ? '<div class="small text-secondary mt-1">' + esc(ev.description) + '</div>' : '') +
      '</div>';
    });
    html += '</div>';
    $('#dayEventsBody').html(html);
    bootstrap.Modal.getOrCreateInstance(document.getElementById('dayEventsModal')).show();
  });
});
</script>
