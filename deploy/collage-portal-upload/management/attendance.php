<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

require_management();

$pdo = get_db();

$students = $pdo->query(
    "SELECT s.id, s.first_name, s.last_name, s.register_no, c.code AS course_code
     FROM students s
     INNER JOIN courses c ON c.id = s.course_id
     ORDER BY s.first_name ASC, s.last_name ASC"
)->fetchAll();

$selectedStudentId = (int) ($_GET['student_id'] ?? ($students[0]['id'] ?? 0));

$attendanceRows = [];
if ($selectedStudentId > 0) {
    $stmt = $pdo->prepare('SELECT * FROM student_attendance WHERE student_id = ? ORDER BY semester ASC, subject_code ASC');
    $stmt->execute([$selectedStudentId]);
    $attendanceRows = $stmt->fetchAll();
}

$shortageCount = (int) $pdo->query(
    'SELECT COUNT(*) FROM student_attendance WHERE classes_conducted > 0 AND (classes_attended / classes_conducted) < 0.75'
)->fetchColumn();

$avgRow = $pdo->query(
    'SELECT COALESCE(SUM(classes_attended), 0) AS att, COALESCE(SUM(classes_conducted), 0) AS cond FROM student_attendance'
)->fetch();
$campusPct = ((int) ($avgRow['cond'] ?? 0)) > 0
    ? round(((float) $avgRow['att'] / (float) $avgRow['cond']) * 100, 1)
    : 0.0;

$pageTitle = 'Attendance Oversight (Read-Only)';
$activeNav = 'mgmt_attendance';
$portalMode = 'management';
$breadcrumbs = [
    ['label' => 'Management Portal', 'url' => app_url('management/dashboard.php')],
    ['label' => 'Attendance Oversight', 'url' => null],
];
require __DIR__ . '/../layout/header.php';
?>

<div class="page-header">
  <div>
    <h1 class="page-title">Student Attendance Oversight</h1>
    <p class="page-subtitle">Read-only institutional view of student attendance and dated class logs. Faculty members mark attendance in the Teacher Portal.</p>
  </div>
  <span class="status-badge badge-neutral"><i class="bi bi-eye"></i> Read-Only Inspection</span>
</div>

<section class="row g-3 mb-4">
  <div class="col-12 col-sm-6">
    <div class="stat-card">
      <div class="stat-icon stat-icon-royal"><i class="bi bi-clipboard-data"></i></div>
      <div>
        <div class="stat-label">Institutional Average Attendance</div>
        <div class="stat-value"><?= number_format($campusPct, 1) ?>%</div>
        <div class="stat-meta">Across all logged subjects</div>
      </div>
    </div>
  </div>
  <div class="col-12 col-sm-6">
    <div class="stat-card">
      <div class="stat-icon stat-icon-warning"><i class="bi bi-exclamation-triangle"></i></div>
      <div>
        <div class="stat-label">Subject Shortages (&lt;75%)</div>
        <div class="stat-value"><?= $shortageCount ?></div>
        <div class="stat-meta">Subject enrollments needing review</div>
      </div>
    </div>
  </div>
</section>

<section class="portal-card">
  <div class="portal-card-header">
    <h2 class="portal-card-title">Inspect Student Attendance</h2>
  </div>

  <?php if (!$students): ?>
    <div class="empty-state">
      <i class="bi bi-people"></i>
      <div class="fw-semibold">No Enrolled Students Found</div>
    </div>
  <?php else: ?>
    <form method="get" class="row g-2 mb-3 align-items-end">
      <div class="col-sm-9 col-md-7">
        <label class="form-label-portal small mb-1" for="mgmtAttStudent">Select Student</label>
        <select id="mgmtAttStudent" name="student_id" class="form-select-portal">
          <?php foreach ($students as $st): ?>
            <option value="<?= (int) $st['id'] ?>" <?= $selectedStudentId === (int) $st['id'] ? 'selected' : '' ?>>
              <?= e(trim($st['first_name'] . ' ' . $st['last_name'])) ?> (<?= e($st['course_code']) ?><?= $st['register_no'] ? ' - ' . e($st['register_no']) : '' ?>)
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-sm-3 col-md-2">
        <button type="submit" class="btn-portal btn-portal-primary w-100" style="min-height:44px;">Inspect</button>
      </div>
    </form>

    <?php if (!$attendanceRows): ?>
      <div class="small text-muted">No attendance records logged for this student yet.</div>
    <?php else: ?>
      <div class="portal-table-wrap">
        <table class="portal-table portal-table-responsive">
          <thead>
            <tr>
              <th>Subject</th>
              <th>Semester</th>
              <th>Attended / Conducted</th>
              <th>Percentage</th>
              <th>Daily Log</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($attendanceRows as $ar): ?>
              <?php $pct = (int) $ar['classes_conducted'] > 0 ? round(($ar['classes_attended'] / $ar['classes_conducted']) * 100, 1) : 0.0; ?>
              <tr>
                <td data-label="Subject">
                  <strong><?= e($ar['subject_code']) ?></strong> &mdash; <?= e($ar['subject_name']) ?>
                </td>
                <td data-label="Semester">Sem <?= (int) $ar['semester'] ?></td>
                <td data-label="Attended / Conducted"><?= (int) $ar['classes_attended'] ?> / <?= (int) $ar['classes_conducted'] ?></td>
                <td data-label="Percentage">
                  <span class="status-badge <?= $pct >= 75 ? 'badge-success' : 'badge-warning' ?>"><?= number_format($pct, 1) ?>%</span>
                </td>
                <td data-label="Daily Log">
                  <button type="button" class="btn-portal btn-portal-outline btn-sm-portal mgmt-view-att-log"
                          data-sid="<?= (int) $selectedStudentId ?>"
                          data-code="<?= e($ar['subject_code']) ?>"
                          data-sem="<?= (int) $ar['semester'] ?>">
                    Days
                  </button>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  <?php endif; ?>
</section>

<!-- Read-Only Subject Attendance Log Modal -->
<div class="modal fade" id="mgmtAttLogModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
    <div class="modal-content border-0 shadow-lg" style="border-radius:12px;">
      <div class="modal-header border-bottom">
        <h2 class="modal-title fs-6 fw-semibold" id="mgmtAttLogTitle">Attendance Session Log</h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body" id="mgmtAttLogBody"></div>
    </div>
  </div>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
<script>
$(function () {
  $(document).on('click', '.mgmt-view-att-log', function () {
    var $b = $(this);
    $('#mgmtAttLogTitle').text($b.data('code') + ' — Class History (Read-Only)');
    $('#mgmtAttLogBody').html('<div class="p-3 text-center text-muted small">Loading...</div>');
    bootstrap.Modal.getOrCreateInstance(document.getElementById('mgmtAttLogModal')).show();
    $.ajax({
      url: PortalUI.apiUrl('api/attendance_logs.php'),
      method: 'GET',
      dataType: 'json',
      headers: { 'X-Requested-With': 'XMLHttpRequest' },
      data: { student_id: $b.data('sid'), subject_code: $b.data('code'), semester: $b.data('sem') }
    }).done(function (res) {
      var esc = PortalUI.escapeHtml;
      var logs = (res && res.data && res.data.logs) || [];
      if (!logs.length) {
        $('#mgmtAttLogBody').html('<div class="small text-muted p-3">No dated sessions logged yet.</div>');
        return;
      }
      var html = '<div class="portal-table-wrap"><table class="portal-table portal-table-responsive"><thead><tr><th>Date</th><th>Time</th><th>Topic</th><th>Status</th></tr></thead><tbody>';
      logs.forEach(function (r) {
        var pill = r.status === 'P' ? '<span class="att-pill att-pill-p">P</span>' : '<span class="att-pill att-pill-a">A</span>';
        html += '<tr><td data-label="Date"><strong>' + esc(r.date_fmt) + '</strong> (' + esc(r.day_name) + ')</td><td data-label="Time">' + esc(r.time_range) + '</td><td data-label="Topic">' + esc(r.topic) + '</td><td data-label="Status">' + pill + '</td></tr>';
      });
      html += '</tbody></table></div>';
      $('#mgmtAttLogBody').html(html);
    });
  });
});
</script>
