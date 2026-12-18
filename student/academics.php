<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/student_queries.php';

require_student();

$pdo = get_db();
$studentId = (int) current_student_id();
$userId = (int) current_user_id();

$ctx = fetch_student_context($pdo, $studentId, $userId);
$student = $ctx['student'];
$unreadCount = $ctx['unread_count'];

$courseId = $student['course_id'] !== null ? (int) $student['course_id'] : null;

$attendanceRows = [];
$timetableByDay = [];
$totalAttended = 0;
$totalConducted = 0;

if ($courseId !== null) {
    $aStmt = $pdo->prepare(
        'SELECT * FROM student_attendance
         WHERE student_id = ?
         ORDER BY semester ASC, subject_code ASC'
    );
    $aStmt->execute([$studentId]);
    $attendanceRows = $aStmt->fetchAll();

    foreach ($attendanceRows as $row) {
        $totalAttended += (int) $row['classes_attended'];
        $totalConducted += (int) $row['classes_conducted'];
    }

    $tStmt = $pdo->prepare(
        "SELECT * FROM course_timetable
         WHERE course_id = ?
         ORDER BY FIELD(day_of_week, 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'), start_time ASC"
    );
    $tStmt->execute([$courseId]);
    foreach ($tStmt->fetchAll() as $slot) {
        $timetableByDay[$slot['day_of_week']][] = $slot;
    }
}

$overallPct = $totalConducted > 0 ? round(($totalAttended / $totalConducted) * 100, 1) : 0.0;

$pageTitle = 'Attendance & Schedule';
$activeNav = 'academics';
$portalMode = 'student';
$breadcrumbs = [
    ['label' => 'Dashboard', 'url' => app_url('student/dashboard.php')],
    ['label' => 'Attendance & Schedule', 'url' => null],
];
require __DIR__ . '/../layout/header.php';
?>

<div class="page-header">
  <div>
    <h1 class="page-title">Attendance &amp; Weekly Schedule</h1>
    <p class="page-subtitle">Click any subject below to inspect all dated classes, session times, and Present (P) / Absent (A) status.</p>
  </div>
  <?php if ($courseId !== null): ?>
    <span class="status-badge <?= $totalConducted === 0 ? 'badge-neutral' : ($overallPct >= 75.0 ? 'badge-success' : 'badge-warning') ?>">
      <i class="bi <?= $overallPct >= 75.0 ? 'bi-check-circle-fill' : 'bi-exclamation-triangle-fill' ?>"></i>
      <?= $totalConducted > 0 ? 'Overall Attendance: ' . number_format($overallPct, 1) . '%' : 'No classes logged yet' ?>
    </span>
  <?php endif; ?>
</div>

<?php if ($courseId === null): ?>
  <section class="portal-card">
    <div class="empty-state">
      <i class="bi bi-journal-x"></i>
      <div class="fw-semibold">No Enrolled Program Yet</div>
      <div class="small text-muted mb-3">Submit your admission application and select a course to view attendance and class schedules.</div>
      <a href="<?= e(app_url('student/admission.php')) ?>" class="btn-portal btn-portal-primary">Open Admission Form</a>
    </div>
  </section>
<?php else: ?>
  <section class="row g-3 mb-4">
    <div class="col-12 col-sm-6 col-lg-4">
      <div class="stat-card">
        <div class="stat-icon stat-icon-navy"><i class="bi bi-mortarboard-fill"></i></div>
        <div>
          <div class="stat-label">Program</div>
          <div class="stat-value" style="font-size:1.05rem;"><?= e($student['course_code'] ?? '—') ?></div>
          <div class="stat-meta"><?= e($student['course_name'] ?? '') ?></div>
        </div>
      </div>
    </div>
    <div class="col-12 col-sm-6 col-lg-4">
      <div class="stat-card">
        <div class="stat-icon <?= $overallPct >= 75.0 ? 'stat-icon-success' : 'stat-icon-warning' ?>"><i class="bi bi-bar-chart-fill"></i></div>
        <div>
          <div class="stat-label">Overall Attendance</div>
          <div class="stat-value"><?= $totalConducted > 0 ? e(number_format($overallPct, 1)) . '%' : '—' ?></div>
          <div class="stat-meta"><?= $totalAttended ?> / <?= $totalConducted ?> classes attended</div>
        </div>
      </div>
    </div>
    <div class="col-12 col-sm-12 col-lg-4">
      <div class="stat-card">
        <div class="stat-icon stat-icon-royal"><i class="bi bi-shield-check"></i></div>
        <div>
          <div class="stat-label">Exam Eligibility</div>
          <div class="stat-value" style="font-size:1.05rem;">
            <?php if ($totalConducted === 0): ?>
              Pending Data
            <?php elseif ($overallPct >= 75.0): ?>
              Eligible (&ge; 75%)
            <?php else: ?>
              Shortage (&lt; 75%)
            <?php endif; ?>
          </div>
          <div class="stat-meta">Minimum 75% required per university norms</div>
        </div>
      </div>
    </div>
  </section>

  <div class="row g-4">
    <div class="col-lg-6">
      <section class="portal-card h-100">
        <div class="portal-card-header">
          <div>
            <h2 class="portal-card-title">Subject-Wise Attendance</h2>
            <div class="small text-muted">Click a subject row to view day-by-day P / A log</div>
          </div>
          <span class="small text-muted">Semester 1</span>
        </div>
        <?php if (!$attendanceRows): ?>
          <div class="empty-state">
            <i class="bi bi-clipboard-data"></i>
            <div class="fw-semibold">No Attendance Recorded Yet</div>
            <div class="small text-muted">Your faculty or administration will update subject attendance here.</div>
          </div>
        <?php else: ?>
          <div class="portal-table-wrap">
            <table class="portal-table portal-table-responsive">
              <thead>
                <tr>
                  <th>Subject</th>
                  <th>Classes</th>
                  <th>Percentage</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($attendanceRows as $ar): ?>
                  <?php
                    $att = (int) $ar['classes_attended'];
                    $cond = (int) $ar['classes_conducted'];
                    $pct = $cond > 0 ? round(($att / $cond) * 100, 1) : 0.0;
                    $barColor = $pct >= 75.0 ? 'bg-success' : ($pct >= 65.0 ? 'bg-warning' : 'bg-danger');
                  ?>
                  <tr class="clickable-row subject-att-row"
                      tabindex="0"
                      role="button"
                      aria-label="View day-wise attendance for <?= e($ar['subject_code']) ?>"
                      data-code="<?= e($ar['subject_code']) ?>"
                      data-sem="<?= (int) $ar['semester'] ?>">
                    <td data-label="Subject">
                      <div class="d-flex align-items-center justify-content-between gap-2">
                        <div>
                          <strong><?= e($ar['subject_code']) ?></strong>
                          <div class="small text-muted"><?= e($ar['subject_name']) ?></div>
                        </div>
                        <span class="small text-primary d-none d-md-inline"><i class="bi bi-chevron-right"></i></span>
                      </div>
                    </td>
                    <td data-label="Classes"><?= $att ?> / <?= $cond ?></td>
                    <td data-label="Percentage" style="min-width:140px;">
                      <div class="d-flex justify-content-between small mb-1">
                        <span class="fw-semibold"><?= number_format($pct, 1) ?>%</span>
                        <span class="<?= $pct >= 75.0 ? 'text-success' : 'text-danger' ?>"><?= $pct >= 75.0 ? 'OK' : 'Low' ?></span>
                      </div>
                      <div class="progress" style="height:6px;">
                        <div class="progress-bar <?= $barColor ?>" role="progressbar" style="width: <?= min(100, (int) round($pct)) ?>%;" aria-valuenow="<?= (int) round($pct) ?>" aria-valuemin="0" aria-valuemax="100"></div>
                      </div>
                    </td>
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
          <h2 class="portal-card-title">Weekly Class Timetable</h2>
          <span class="small text-muted"><?= e($student['course_code'] ?? '') ?></span>
        </div>
        <?php if (!$timetableByDay): ?>
          <div class="empty-state">
            <i class="bi bi-calendar-week"></i>
            <div class="fw-semibold">Timetable Not Published</div>
            <div class="small text-muted">Weekly schedule for your course has not been added yet.</div>
          </div>
        <?php else: ?>
          <div class="d-flex flex-column gap-3">
            <?php foreach ($timetableByDay as $day => $slots): ?>
              <div class="p-3 rounded-3 border bg-light">
                <div class="fw-semibold text-dark small text-uppercase mb-2"><?= e($day) ?></div>
                <div class="d-flex flex-column gap-2">
                  <?php foreach ($slots as $sl): ?>
                    <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 bg-white p-2 rounded border">
                      <div>
                        <div class="fw-semibold small"><?= e($sl['subject_code']) ?> &mdash; <?= e($sl['subject_name']) ?></div>
                        <div class="text-muted" style="font-size:12px;"><?= e($sl['faculty_name']) ?> &bull; Room <?= e($sl['room_no']) ?></div>
                      </div>
                      <span class="status-badge badge-info">
                        <?= e(substr($sl['start_time'], 0, 5)) ?> - <?= e(substr($sl['end_time'], 0, 5)) ?>
                      </span>
                    </div>
                  <?php endforeach; ?>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </section>
    </div>
  </div>
<?php endif; ?>

<!-- Subject Day-Wise Attendance Modal -->
<div class="modal fade" id="subjectLogsModal" tabindex="-1" aria-labelledby="subjectLogsTitle" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
    <div class="modal-content border-0 shadow-lg" style="border-radius:12px;">
      <div class="modal-header border-bottom">
        <div>
          <h2 class="modal-title fs-6 fw-semibold" id="subjectLogsTitle">Subject Attendance Register</h2>
          <div class="small text-muted" id="subjectLogsSubtitle"></div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
          <div class="d-flex gap-1" id="attLogFilterGroup">
            <button type="button" class="btn-portal btn-portal-primary btn-sm-portal att-log-filter" data-filter="ALL">All Days</button>
            <button type="button" class="btn-portal btn-portal-outline btn-sm-portal att-log-filter" data-filter="P">Present (P)</button>
            <button type="button" class="btn-portal btn-portal-outline btn-sm-portal att-log-filter" data-filter="A">Absent (A)</button>
          </div>
          <span class="small text-muted" id="attLogCountSummary"></span>
        </div>
        <div id="subjectLogsBody"></div>
      </div>
      <div class="modal-footer border-top">
        <button type="button" class="btn-portal btn-portal-outline" data-bs-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
<script>
$(function () {
  var currentLogs = [];
  var activeFilter = 'ALL';
  var modalEl = document.getElementById('subjectLogsModal');

  function renderLogs() {
    var esc = PortalUI.escapeHtml;
    var filtered = currentLogs.filter(function (item) {
      return activeFilter === 'ALL' || item.status === activeFilter;
    });
    if (!filtered.length) {
      $('#subjectLogsBody').html('<div class="empty-state py-4"><i class="bi bi-calendar-x"></i><div>No dated class sessions recorded for this filter.</div></div>');
      return;
    }
    var html = '<div class="portal-table-wrap"><table class="portal-table portal-table-responsive"><thead><tr>' +
               '<th>Date</th><th>Class Time</th><th>Topic Covered</th><th>Status</th></tr></thead><tbody>';
    filtered.forEach(function (row) {
      var pill = row.status === 'P'
        ? '<span class="att-pill att-pill-p">P &bull; Present</span>'
        : '<span class="att-pill att-pill-a">A &bull; Absent</span>';
      html += '<tr>' +
        '<td data-label="Date"><strong>' + esc(row.date_fmt) + '</strong> <span class="small text-muted">(' + esc(row.day_name) + ')</span></td>' +
        '<td data-label="Class Time"><span class="small">' + esc(row.time_range) + '</span></td>' +
        '<td data-label="Topic">' + esc(row.topic) + '</td>' +
        '<td data-label="Status">' + pill + '</td>' +
      '</tr>';
    });
    html += '</tbody></table></div>';
    $('#subjectLogsBody').html(html);
  }

  function openSubjectLogs(code, sem) {
    activeFilter = 'ALL';
    $('.att-log-filter').removeClass('btn-portal-primary').addClass('btn-portal-outline');
    $('.att-log-filter[data-filter="ALL"]').removeClass('btn-portal-outline').addClass('btn-portal-primary');
    $('#subjectLogsTitle').text(code + ' — Class Attendance Log');
    $('#subjectLogsSubtitle').text('Loading sessions...');
    $('#attLogCountSummary').text('');
    $('#subjectLogsBody').html('<div class="p-4 text-center text-muted small"><span class="spinner-border spinner-border-sm me-2"></span>Loading day-wise register...</div>');
    bootstrap.Modal.getOrCreateInstance(modalEl).show();

    $.ajax({
      url: PortalUI.apiUrl('api/attendance_logs.php'),
      method: 'GET',
      dataType: 'json',
      headers: { 'X-Requested-With': 'XMLHttpRequest' },
      data: { subject_code: code, semester: sem }
    }).done(function (res) {
      if (!res || !res.success) {
        $('#subjectLogsBody').html('<div class="text-danger small p-3">Could not load attendance sessions.</div>');
        return;
      }
      var s = res.data.subject;
      currentLogs = res.data.logs || [];
      $('#subjectLogsTitle').text(s.code + ' — ' + s.name);
      $('#subjectLogsSubtitle').text('Total: ' + s.attended + ' / ' + s.conducted + ' classes (' + s.percentage + '%)');
      var pCount = currentLogs.filter(function (x) { return x.status === 'P'; }).length;
      var aCount = currentLogs.filter(function (x) { return x.status === 'A'; }).length;
      $('#attLogCountSummary').text('Logged sessions: ' + currentLogs.length + ' (' + pCount + ' P, ' + aCount + ' A)');
      renderLogs();
    }).fail(function () {
      $('#subjectLogsBody').html('<div class="text-danger small p-3">Failed to load attendance sessions.</div>');
    });
  }

  $(document).on('click', '.subject-att-row', function () {
    openSubjectLogs($(this).data('code'), $(this).data('sem'));
  });
  $(document).on('keydown', '.subject-att-row', function (e) {
    if (e.key === 'Enter' || e.key === ' ') {
      e.preventDefault();
      openSubjectLogs($(this).data('code'), $(this).data('sem'));
    }
  });
  $(document).on('click', '.att-log-filter', function () {
    activeFilter = $(this).data('filter');
    $('.att-log-filter').removeClass('btn-portal-primary').addClass('btn-portal-outline');
    $(this).removeClass('btn-portal-outline').addClass('btn-portal-primary');
    renderLogs();
  });
});
</script>
