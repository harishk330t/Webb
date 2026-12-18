<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/validators.php';

require_teacher();

$pdo = get_db();
$teacherId = (int) current_teacher_id();
$userId = (int) current_user_id();

$nStmt = $pdo->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0');
$nStmt->execute([$userId]);
$unreadCount = (int) $nStmt->fetchColumn();

$sStmt = $pdo->prepare(
    'SELECT ts.*, c.code AS course_code, c.name AS course_name
     FROM teacher_subjects ts
     INNER JOIN courses c ON c.id = ts.course_id
     WHERE ts.teacher_id = ?
     ORDER BY c.code ASC, ts.subject_code ASC'
);
$sStmt->execute([$teacherId]);
$allocs = $sStmt->fetchAll();

$selectedAllocId = (int) ($_GET['alloc_id'] ?? ($allocs[0]['id'] ?? 0));
$selectedAlloc = null;
foreach ($allocs as $a) {
    if ((int) $a['id'] === $selectedAllocId) {
        $selectedAlloc = $a;
        break;
    }
}

$students = [];
if ($selectedAlloc) {
    $stStmt = $pdo->prepare(
        'SELECT s.id, s.first_name, s.last_name, s.register_no, s.admission_status,
                COALESCE(sa.classes_attended, 0) AS classes_attended,
                COALESCE(sa.classes_conducted, 0) AS classes_conducted
         FROM students s
         LEFT JOIN student_attendance sa
           ON sa.student_id = s.id AND sa.semester = ? AND sa.subject_code = ?
         WHERE s.course_id = ?
         ORDER BY s.register_no ASC, s.first_name ASC'
    );
    $stStmt->execute([(int) $selectedAlloc['semester'], $selectedAlloc['subject_code'], (int) $selectedAlloc['course_id']]);
    $students = $stStmt->fetchAll();
}

$pageTitle = 'Mark Class Attendance';
$activeNav = 'teacher_attendance';
$portalMode = 'teacher';
$breadcrumbs = [
    ['label' => 'Teacher Portal', 'url' => app_url('teacher/dashboard.php')],
    ['label' => 'Mark Attendance', 'url' => null],
];
require __DIR__ . '/../layout/header.php';
?>

<div class="page-header">
  <div>
    <h1 class="page-title">Class Attendance Register</h1>
    <p class="page-subtitle">Select an assigned subject and mark Present (P) or Absent (A) for the class session.</p>
  </div>
</div>

<?php if (!$allocs): ?>
  <section class="portal-card">
    <div class="empty-state">
      <i class="bi bi-journal-x"></i>
      <div>No subjects assigned to your faculty profile yet.</div>
    </div>
  </section>
<?php else: ?>
  <section class="portal-card mb-4">
    <form method="get" class="row g-2 align-items-end">
      <div class="col-md-8">
        <label class="form-label-portal small mb-1" for="tchAllocSel">Assigned Subject &amp; Course</label>
        <select id="tchAllocSel" name="alloc_id" class="form-select-portal">
          <?php foreach ($allocs as $a): ?>
            <option value="<?= (int) $a['id'] ?>" <?= $selectedAllocId === (int) $a['id'] ? 'selected' : '' ?>>
              <?= e($a['subject_code']) ?> — <?= e($a['subject_name']) ?> (<?= e($a['course_code']) ?>, Sem <?= (int) $a['semester'] ?>)
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-4">
        <button type="submit" class="btn-portal btn-portal-primary w-100" style="min-height:44px;">Load Class Roster</button>
      </div>
    </form>
  </section>

  <?php if ($selectedAlloc): ?>
    <section class="portal-card">
      <form id="teacherBatchAttForm" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="subject_alloc_id" value="<?= (int) $selectedAlloc['id'] ?>">

        <div class="row g-3 p-3 rounded-3 bg-light border mb-4">
          <div class="col-md-3">
            <label class="form-label-portal small mb-1" for="tchAttDate">Class Date *</label>
            <input type="date" id="tchAttDate" name="class_date" value="<?= date('Y-m-d') ?>" class="form-control-portal" required>
          </div>
          <div class="col-md-2">
            <label class="form-label-portal small mb-1" for="tchAttStart">Start *</label>
            <input type="time" id="tchAttStart" name="start_time" value="09:00" class="form-control-portal" required>
          </div>
          <div class="col-md-2">
            <label class="form-label-portal small mb-1" for="tchAttEnd">End *</label>
            <input type="time" id="tchAttEnd" name="end_time" value="10:00" class="form-control-portal" required>
          </div>
          <div class="col-md-5">
            <label class="form-label-portal small mb-1" for="tchAttTopic">Topic Covered</label>
            <input type="text" id="tchAttTopic" name="topic" class="form-control-portal" placeholder="e.g., Trees & Graph Traversals">
          </div>
        </div>

        <?php if (!$students): ?>
          <div class="empty-state">
            <i class="bi bi-people"></i>
            <div>No students enrolled in <?= e($selectedAlloc['course_code']) ?> yet.</div>
          </div>
        <?php else: ?>
          <div class="portal-table-wrap mb-3">
            <table class="portal-table portal-table-responsive">
              <thead>
                <tr>
                  <th>Student</th>
                  <th>Register No.</th>
                  <th>Current Total</th>
                  <th>Mark Session</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($students as $st): ?>
                  <?php
                    $att = (int) $st['classes_attended'];
                    $cond = (int) $st['classes_conducted'];
                    $pct = $cond > 0 ? round(($att / $cond) * 100, 1) : 0.0;
                  ?>
                  <tr>
                    <td data-label="Student">
                      <div class="fw-semibold"><?= e(trim($st['first_name'] . ' ' . $st['last_name'])) ?></div>
                      <div class="small text-muted"><?= e($st['admission_status']) ?></div>
                    </td>
                    <td data-label="Register No."><strong><?= e($st['register_no'] ?: 'Pending') ?></strong></td>
                    <td data-label="Current Total">
                      <div class="d-flex align-items-center justify-content-between gap-2">
                        <span><?= $att ?> / <?= $cond ?> (<?= number_format($pct, 1) ?>%)</span>
                        <div class="d-flex gap-1">
                          <?php if ($cond > 0): ?>
                            <button type="button" class="btn-portal btn-portal-outline btn-sm-portal view-stu-att-log"
                                    data-sid="<?= (int) $st['id'] ?>"
                                    data-name="<?= e(trim($st['first_name'] . ' ' . $st['last_name'])) ?>"
                                    data-code="<?= e($selectedAlloc['subject_code']) ?>"
                                    data-sem="<?= (int) $selectedAlloc['semester'] ?>">
                              Log
                            </button>
                          <?php endif; ?>
                          <button type="button" class="btn-portal btn-portal-outline btn-sm-portal open-adj-att-modal"
                                  data-sid="<?= (int) $st['id'] ?>"
                                  data-name="<?= e(trim($st['first_name'] . ' ' . $st['last_name'])) ?>"
                                  data-att="<?= $att ?>"
                                  data-cond="<?= $cond ?>">
                            Adjust
                          </button>
                        </div>
                      </div>
                    </td>
                    <td data-label="Mark Session">
                      <div class="d-flex gap-3 justify-content-end justify-content-md-start">
                        <label class="form-check-label d-inline-flex align-items-center gap-1 cursor-pointer">
                          <input type="radio" class="form-check-input" name="status[<?= (int) $st['id'] ?>]" value="P" checked>
                          <span class="att-pill att-pill-p">P</span>
                        </label>
                        <label class="form-check-label d-inline-flex align-items-center gap-1 cursor-pointer">
                          <input type="radio" class="form-check-input" name="status[<?= (int) $st['id'] ?>]" value="A">
                          <span class="att-pill att-pill-a">A</span>
                        </label>
                      </div>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
          <button type="submit" id="tchSaveAttBtn" class="btn-portal btn-portal-primary">
            <i class="bi bi-check2-circle"></i> Save Class Attendance
          </button>
        <?php endif; ?>
      </form>
    </section>
  <?php endif; ?>
<?php endif; ?>

<!-- Student Subject Day-Wise Log Modal -->
<div class="modal fade" id="tchAttLogModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
    <div class="modal-content border-0 shadow-lg" style="border-radius:12px;">
      <div class="modal-header border-bottom">
        <h2 class="modal-title fs-6 fw-semibold" id="tchAttLogTitle">Attendance History</h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body" id="tchAttLogBody"></div>
    </div>
  </div>
</div>

<!-- Adjust Subject Attendance Totals Modal (Teacher Only) -->
<div class="modal fade" id="tchAdjAttModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow-lg" style="border-radius:12px;">
      <div class="modal-header border-bottom">
        <h2 class="modal-title fs-6 fw-semibold" id="tchAdjAttTitle">Adjust Subject Attendance</h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <form id="tchAdjAttForm" novalidate>
        <div class="modal-body">
          <?= csrf_field() ?>
          <input type="hidden" name="mode" value="summary">
          <input type="hidden" name="subject_alloc_id" value="<?= (int) ($selectedAlloc['id'] ?? 0) ?>">
          <input type="hidden" name="student_id" id="tchAdjStudentId" value="0">
          <div class="row g-3">
            <div class="col-6">
              <label class="form-label-portal" for="tchAdjAttended">Classes Attended *</label>
              <input type="number" id="tchAdjAttended" name="classes_attended" min="0" max="500" class="form-control-portal" required>
            </div>
            <div class="col-6">
              <label class="form-label-portal" for="tchAdjConducted">Classes Conducted *</label>
              <input type="number" id="tchAdjConducted" name="classes_conducted" min="1" max="500" class="form-control-portal" required>
            </div>
          </div>
          <p class="small text-muted mt-2 mb-0">Alerts the student automatically if attendance falls below 75%.</p>
        </div>
        <div class="modal-footer border-top">
          <button type="button" class="btn-portal btn-portal-outline" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" id="tchAdjSaveBtn" class="btn-portal btn-portal-primary">Update Totals</button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
<script>
$(function () {
  $(document).on('click', '.view-stu-att-log', function () {
    var $b = $(this);
    $('#tchAttLogTitle').text($b.data('name') + ' — ' + $b.data('code') + ' Log');
    $('#tchAttLogBody').html('<div class="p-3 text-center text-muted small">Loading...</div>');
    bootstrap.Modal.getOrCreateInstance(document.getElementById('tchAttLogModal')).show();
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
        $('#tchAttLogBody').html('<div class="small text-muted p-3">No dated sessions logged yet.</div>');
        return;
      }
      var html = '<div class="portal-table-wrap"><table class="portal-table portal-table-responsive"><thead><tr><th>Date</th><th>Time</th><th>Topic</th><th>P / A</th></tr></thead><tbody>';
      logs.forEach(function (r) {
        var pill = r.status === 'P' ? '<span class="att-pill att-pill-p">P</span>' : '<span class="att-pill att-pill-a">A</span>';
        html += '<tr><td data-label="Date"><strong>' + esc(r.date_fmt) + '</strong> (' + esc(r.day_name) + ')</td><td data-label="Time">' + esc(r.time_range) + '</td><td data-label="Topic">' + esc(r.topic) + '</td><td data-label="P / A">' + pill + '</td></tr>';
      });
      html += '</tbody></table></div>';
      $('#tchAttLogBody').html(html);
    });
  });

  $(document).on('click', '.open-adj-att-modal', function () {
    var $b = $(this);
    $('#tchAdjAttTitle').text('Adjust Attendance — ' + $b.data('name'));
    $('#tchAdjStudentId').val($b.data('sid'));
    $('#tchAdjAttended').val($b.data('att'));
    $('#tchAdjConducted').val(Math.max(1, parseInt($b.data('cond'), 10) || 1));
    bootstrap.Modal.getOrCreateInstance(document.getElementById('tchAdjAttModal')).show();
  });

  $('#tchAdjAttForm').on('submit', function (e) {
    e.preventDefault();
    PortalUI.ajaxPost('api/teacher_attendance_save.php', $(this).serialize(), $('#tchAdjSaveBtn'), 'Updating...')
      .done(function (res) {
        if (res && res.success) {
          PortalUI.showToast(res.message, 'success');
          setTimeout(function () { window.location.reload(); }, 500);
        }
      })
      .fail(function (xhr) {
        var json = xhr.responseJSON || {};
        PortalUI.showToast(json.message || 'Could not update totals.', 'danger');
      });
  });

  $('#teacherBatchAttForm').on('submit', function (e) {
    e.preventDefault();
    PortalUI.ajaxPost('api/teacher_attendance_save.php', $(this).serialize(), $('#tchSaveAttBtn'), 'Saving...')
      .done(function (res) {
        if (res && res.success) {
          PortalUI.showToast(res.message, 'success');
          setTimeout(function () { window.location.reload(); }, 600);
        }
      })
      .fail(function (xhr) {
        var json = xhr.responseJSON || {};
        PortalUI.showToast(json.message || 'Could not save attendance.', 'danger');
      });
  });
});
</script>
