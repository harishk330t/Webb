<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/validators.php';

require_admin();

$pdo = get_db();

$students = $pdo->query(
    "SELECT s.id, s.first_name, s.last_name, s.register_no, c.code AS course_code
     FROM students s
     INNER JOIN courses c ON c.id = s.course_id
     ORDER BY s.first_name ASC, s.last_name ASC"
)->fetchAll();

$courses = $pdo->query('SELECT id, code, name FROM courses ORDER BY name ASC')->fetchAll();

$selectedStudentId = (int) ($_GET['student_id'] ?? ($students[0]['id'] ?? 0));
$selectedCourseId  = (int) ($_GET['course_id'] ?? ($courses[0]['id'] ?? 0));

$attendanceRows = [];
if ($selectedStudentId > 0) {
    $aStmt = $pdo->prepare('SELECT * FROM student_attendance WHERE student_id = ? ORDER BY semester ASC, subject_code ASC');
    $aStmt->execute([$selectedStudentId]);
    $attendanceRows = $aStmt->fetchAll();
}

$timetableRows = [];
if ($selectedCourseId > 0) {
    $tStmt = $pdo->prepare(
        "SELECT * FROM course_timetable
         WHERE course_id = ?
         ORDER BY semester ASC, FIELD(day_of_week, 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'), start_time ASC"
    );
    $tStmt->execute([$selectedCourseId]);
    $timetableRows = $tStmt->fetchAll();
}

$pageTitle = 'Academics & Schedule';
$activeNav = 'admin_academics';
$portalMode = 'admin';
$breadcrumbs = [
    ['label' => 'Admin Head', 'url' => app_url('admin/dashboard.php')],
    ['label' => 'Academics & Schedule', 'url' => null],
];
require __DIR__ . '/../layout/header.php';
?>

<div class="page-header">
  <div>
    <h1 class="page-title">Attendance Oversight &amp; Course Timetable</h1>
    <p class="page-subtitle">Inspect student attendance records (marked by faculty) and configure weekly course timetables.</p>
  </div>
</div>

<div class="row g-4">
  <!-- Read-Only Attendance Oversight -->
  <div class="col-lg-6">
    <section class="portal-card h-100">
      <div class="portal-card-header">
        <h2 class="portal-card-title">Student Attendance Oversight</h2>
        <span class="status-badge badge-neutral"><i class="bi bi-eye"></i> Read-Only (Faculty Marks)</span>
      </div>

      <?php if (!$students): ?>
        <div class="empty-state">
          <i class="bi bi-people"></i>
          <div>No students have an assigned course yet.</div>
        </div>
      <?php else: ?>
        <form method="get" class="row g-2 mb-3 align-items-end">
          <input type="hidden" name="course_id" value="<?= (int) $selectedCourseId ?>">
          <div class="col-9">
            <label class="form-label-portal small mb-1" for="attStudentFilter">Select Student to Inspect</label>
            <select id="attStudentFilter" name="student_id" class="form-select-portal">
              <?php foreach ($students as $st): ?>
                <option value="<?= (int) $st['id'] ?>" <?= $selectedStudentId === (int) $st['id'] ? 'selected' : '' ?>>
                  <?= e(trim($st['first_name'] . ' ' . $st['last_name'])) ?> (<?= e($st['course_code']) ?><?= $st['register_no'] ? ' - ' . e($st['register_no']) : '' ?>)
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-3">
            <button type="submit" class="btn-portal btn-portal-outline w-100" style="min-height:44px;">View</button>
          </div>
        </form>

        <?php if (!$attendanceRows): ?>
          <div class="small text-muted">No attendance records logged for this student yet.</div>
        <?php else: ?>
          <div class="portal-table-wrap">
            <table class="portal-table portal-table-responsive">
              <thead><tr><th>Subject</th><th>Attended</th><th>%</th><th>Log</th></tr></thead>
              <tbody>
                <?php foreach ($attendanceRows as $ar): ?>
                  <?php $pct = (int) $ar['classes_conducted'] > 0 ? round(($ar['classes_attended'] / $ar['classes_conducted']) * 100, 1) : 0; ?>
                  <tr>
                    <td data-label="Subject">
                      <strong><?= e($ar['subject_code']) ?></strong>
                      <div class="small text-muted"><?= e($ar['subject_name']) ?> (Sem <?= (int) $ar['semester'] ?>)</div>
                    </td>
                    <td data-label="Attended"><?= (int) $ar['classes_attended'] ?> / <?= (int) $ar['classes_conducted'] ?></td>
                    <td data-label="%">
                      <span class="status-badge <?= $pct >= 75 ? 'badge-success' : 'badge-warning' ?>"><?= number_format($pct, 1) ?>%</span>
                    </td>
                    <td data-label="Log">
                      <button type="button" class="btn-portal btn-portal-outline btn-sm-portal adm-view-att-log"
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
  </div>

  <!-- Timetable Card -->
  <div class="col-lg-6">
    <section class="portal-card h-100">
      <div class="portal-card-header">
        <h2 class="portal-card-title">Course Weekly Timetable</h2>
      </div>

      <form method="get" class="row g-2 mb-3 align-items-end">
        <input type="hidden" name="student_id" value="<?= (int) $selectedStudentId ?>">
        <div class="col-9">
          <label class="form-label-portal small mb-1" for="ttCourseFilter">Select Course</label>
          <select id="ttCourseFilter" name="course_id" class="form-select-portal">
            <?php foreach ($courses as $c): ?>
              <option value="<?= (int) $c['id'] ?>" <?= $selectedCourseId === (int) $c['id'] ? 'selected' : '' ?>>
                <?= e($c['code']) ?> &mdash; <?= e($c['name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-3">
          <button type="submit" class="btn-portal btn-portal-outline w-100" style="min-height:44px;">Load</button>
        </div>
      </form>

      <form id="adminTimetableForm" class="p-3 rounded-3 bg-light border mb-4" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="add">
        <input type="hidden" name="course_id" value="<?= (int) $selectedCourseId ?>">
        <div class="row g-2">
          <div class="col-md-4">
            <label class="form-label-portal small mb-1" for="ttDay">Day *</label>
            <select id="ttDay" name="day_of_week" class="form-select-portal" required>
              <?php foreach (['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'] as $d): ?>
                <option value="<?= e($d) ?>"><?= e($d) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label-portal small mb-1" for="ttStart">Start *</label>
            <input type="time" id="ttStart" name="start_time" class="form-control-portal" value="09:00" required>
          </div>
          <div class="col-md-4">
            <label class="form-label-portal small mb-1" for="ttEnd">End *</label>
            <input type="time" id="ttEnd" name="end_time" class="form-control-portal" value="10:00" required>
          </div>
          <div class="col-md-4">
            <label class="form-label-portal small mb-1" for="ttSubjCode">Subject Code *</label>
            <input type="text" id="ttSubjCode" name="subject_code" class="form-control-portal" placeholder="CS104" required>
          </div>
          <div class="col-md-8">
            <label class="form-label-portal small mb-1" for="ttSubjName">Subject Name *</label>
            <input type="text" id="ttSubjName" name="subject_name" class="form-control-portal" placeholder="Computer Networks" required>
          </div>
          <div class="col-md-6">
            <label class="form-label-portal small mb-1" for="ttFaculty">Faculty *</label>
            <input type="text" id="ttFaculty" name="faculty_name" class="form-control-portal" placeholder="Prof. Meera Nair" required>
          </div>
          <div class="col-md-3">
            <label class="form-label-portal small mb-1" for="ttRoom">Room *</label>
            <input type="text" id="ttRoom" name="room_no" class="form-control-portal" placeholder="CS-204" required>
          </div>
          <div class="col-md-3">
            <label class="form-label-portal small mb-1" for="ttSem">Sem *</label>
            <input type="number" id="ttSem" name="semester" min="1" max="8" value="1" class="form-control-portal" required>
          </div>
        </div>
        <button type="submit" id="saveTtBtn" class="btn-portal btn-portal-teal btn-sm-portal mt-3">
          <i class="bi bi-plus-circle"></i> Add Timetable Slot
        </button>
      </form>

      <h3 class="fs-6 fw-semibold mb-2">Published Slots</h3>
      <?php if (!$timetableRows): ?>
        <div class="small text-muted">No timetable slots added for this course yet.</div>
      <?php else: ?>
        <div class="portal-table-wrap">
          <table class="portal-table portal-table-responsive" id="ttSlotsTable">
            <thead><tr><th>Day &amp; Time</th><th>Subject</th><th>Faculty / Room</th><th></th></tr></thead>
            <tbody>
              <?php foreach ($timetableRows as $sl): ?>
                <tr data-slot-row="<?= (int) $sl['id'] ?>">
                  <td data-label="Day & Time">
                    <strong><?= e($sl['day_of_week']) ?></strong>
                    <div class="small text-muted"><?= e(substr($sl['start_time'], 0, 5)) ?> - <?= e(substr($sl['end_time'], 0, 5)) ?></div>
                  </td>
                  <td data-label="Subject">
                    <strong><?= e($sl['subject_code']) ?></strong>
                    <div class="small text-muted"><?= e($sl['subject_name']) ?></div>
                  </td>
                  <td data-label="Faculty / Room" class="small">
                    <?= e($sl['faculty_name']) ?><div class="text-muted">Room <?= e($sl['room_no']) ?></div>
                  </td>
                  <td data-label="Action">
                    <button type="button" class="btn-portal btn-portal-outline btn-sm-portal delete-slot-btn" data-id="<?= (int) $sl['id'] ?>" title="Remove slot">
                      <i class="bi bi-trash"></i>
                    </button>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </section>
  </div>
</div>

<!-- Read-Only Subject Attendance Log Modal -->
<div class="modal fade" id="admAttLogModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
    <div class="modal-content border-0 shadow-lg" style="border-radius:12px;">
      <div class="modal-header border-bottom">
        <h2 class="modal-title fs-6 fw-semibold" id="admAttLogTitle">Subject Attendance Register</h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body" id="admAttLogBody"></div>
    </div>
  </div>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
<script>
$(function () {
  $(document).on('click', '.adm-view-att-log', function () {
    var $b = $(this);
    $('#admAttLogTitle').text($b.data('code') + ' — Session Log (Read-Only)');
    $('#admAttLogBody').html('<div class="p-3 text-center text-muted small">Loading...</div>');
    bootstrap.Modal.getOrCreateInstance(document.getElementById('admAttLogModal')).show();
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
        $('#admAttLogBody').html('<div class="small text-muted p-3">No dated sessions logged yet.</div>');
        return;
      }
      var html = '<div class="portal-table-wrap"><table class="portal-table portal-table-responsive"><thead><tr><th>Date</th><th>Time</th><th>Topic</th><th>P / A</th></tr></thead><tbody>';
      logs.forEach(function (r) {
        var pill = r.status === 'P' ? '<span class="att-pill att-pill-p">P</span>' : '<span class="att-pill att-pill-a">A</span>';
        html += '<tr><td data-label="Date"><strong>' + esc(r.date_fmt) + '</strong> (' + esc(r.day_name) + ')</td><td data-label="Time">' + esc(r.time_range) + '</td><td data-label="Topic">' + esc(r.topic) + '</td><td data-label="P / A">' + pill + '</td></tr>';
      });
      html += '</tbody></table></div>';
      $('#admAttLogBody').html(html);
    });
  });

  $('#adminTimetableForm').on('submit', function (e) {
    e.preventDefault();
    var $btn = $('#saveTtBtn');
    PortalUI.ajaxPost('api/admin_timetable_save.php', $(this).serialize(), $btn, 'Adding...')
      .done(function (res) {
        if (res && res.success) {
          PortalUI.showToast(res.message, 'success');
          setTimeout(function () { window.location.reload(); }, 700);
        }
      })
      .fail(function (xhr) {
        var json = xhr.responseJSON || {};
        PortalUI.showToast(json.message || 'Could not add timetable slot.', 'danger');
      });
  });

  $(document).on('click', '.delete-slot-btn', function () {
    var $btn = $(this);
    var slotId = $btn.data('id');
    PortalUI.ajaxPost('api/admin_timetable_save.php', { action: 'delete', slot_id: slotId }, $btn, '...')
      .done(function (res) {
        if (res && res.success) {
          PortalUI.showToast(res.message, 'success');
          $('tr[data-slot-row="' + slotId + '"]').fadeOut(200, function () { $(this).remove(); });
        }
      })
      .fail(function (xhr) {
        var json = xhr.responseJSON || {};
        PortalUI.showToast(json.message || 'Could not remove slot.', 'danger');
      });
  });
});
</script>
