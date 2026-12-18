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
    'SELECT ts.*, c.code AS course_code FROM teacher_subjects ts INNER JOIN courses c ON c.id = ts.course_id WHERE ts.teacher_id = ? ORDER BY ts.subject_code ASC'
);
$sStmt->execute([$teacherId]);
$allocs = $sStmt->fetchAll();

$aStmt = $pdo->prepare(
    'SELECT a.*, c.code AS course_code,
            (SELECT COUNT(*) FROM assignment_submissions sub WHERE sub.assignment_id = a.id) AS submission_count
     FROM assignments a
     INNER JOIN courses c ON c.id = a.course_id
     WHERE a.teacher_id = ?
     ORDER BY a.created_at DESC'
);
$aStmt->execute([$teacherId]);
$assignments = $aStmt->fetchAll();

$subStmt = $pdo->prepare(
    'SELECT sub.*, a.title AS assignment_title, a.subject_code, a.max_marks, s.first_name, s.last_name, s.register_no
     FROM assignment_submissions sub
     INNER JOIN assignments a ON a.id = sub.assignment_id
     INNER JOIN students s ON s.id = sub.student_id
     WHERE a.teacher_id = ?
     ORDER BY (sub.marks_awarded IS NOT NULL) ASC, sub.submitted_at DESC'
);
$subStmt->execute([$teacherId]);
$submissions = $subStmt->fetchAll();

$pageTitle = 'Faculty Assignments';
$activeNav = 'teacher_assignments';
$portalMode = 'teacher';
$breadcrumbs = [
    ['label' => 'Teacher Portal', 'url' => app_url('teacher/dashboard.php')],
    ['label' => 'Assignments', 'url' => null],
];
require __DIR__ . '/../layout/header.php';
?>

<div class="page-header">
  <div>
    <h1 class="page-title">Assignments &amp; Evaluation</h1>
    <p class="page-subtitle">Publish coursework for your assigned subjects and grade student submissions.</p>
  </div>
</div>

<div class="row g-4 mb-4">
  <div class="col-lg-5">
    <section class="portal-card h-100">
      <div class="portal-card-header">
        <h2 class="portal-card-title">Publish Assignment</h2>
      </div>
      <?php if (!$allocs): ?>
        <div class="small text-muted">No subjects assigned to publish assignments.</div>
      <?php else: ?>
        <form id="tchPublishAsgForm" novalidate>
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="create">
          <div class="form-group-portal">
            <label class="form-label-portal" for="asgAlloc">Subject *</label>
            <select id="asgAlloc" name="subject_alloc_id" class="form-select-portal" required>
              <?php foreach ($allocs as $al): ?>
                <option value="<?= (int) $al['id'] ?>"><?= e($al['subject_code']) ?> — <?= e($al['subject_name']) ?> (<?= e($al['course_code']) ?>)</option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group-portal">
            <label class="form-label-portal" for="asgTitle">Assignment Title *</label>
            <input type="text" id="asgTitle" name="title" class="form-control-portal" required>
          </div>
          <div class="row g-2">
            <div class="col-sm-7">
              <div class="form-group-portal">
                <label class="form-label-portal" for="asgDue">Due Date *</label>
                <input type="date" id="asgDue" name="due_date" value="<?= date('Y-m-d', strtotime('+7 days')) ?>" class="form-control-portal" required>
              </div>
            </div>
            <div class="col-sm-5">
              <div class="form-group-portal">
                <label class="form-label-portal" for="asgMax">Max Marks *</label>
                <input type="number" id="asgMax" name="max_marks" min="1" max="100" value="20" class="form-control-portal" required>
              </div>
            </div>
          </div>
          <div class="form-group-portal">
            <label class="form-label-portal" for="asgDesc">Instructions *</label>
            <textarea id="asgDesc" name="description" rows="3" class="form-control-portal" required></textarea>
          </div>
          <button type="submit" id="tchPubAsgBtn" class="btn-portal btn-portal-primary w-100">Publish Assignment</button>
        </form>
      <?php endif; ?>
    </section>
  </div>

  <div class="col-lg-7">
    <section class="portal-card h-100">
      <div class="portal-card-header">
        <h2 class="portal-card-title">Published Assignments</h2>
      </div>
      <?php if (!$assignments): ?>
        <div class="small text-muted">No assignments published yet.</div>
      <?php else: ?>
        <div class="portal-table-wrap">
          <table class="portal-table portal-table-responsive">
            <thead><tr><th>Subject &amp; Title</th><th>Due</th><th>Submissions</th></tr></thead>
            <tbody>
              <?php foreach ($assignments as $a): ?>
                <tr>
                  <td data-label="Title">
                    <strong><?= e($a['subject_code']) ?></strong> &bull; <?= e($a['title']) ?>
                    <div class="small text-muted"><?= e($a['course_code']) ?> &bull; Max <?= (int) $a['max_marks'] ?> marks</div>
                  </td>
                  <td data-label="Due"><?= e(format_date($a['due_date'])) ?></td>
                  <td data-label="Submissions"><span class="status-badge badge-info"><?= (int) $a['submission_count'] ?></span></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </section>
  </div>
</div>

<section class="portal-card">
  <div class="portal-card-header">
    <h2 class="portal-card-title">Student Submissions Queue</h2>
  </div>
  <?php if (!$submissions): ?>
    <div class="small text-muted">No submissions received yet.</div>
  <?php else: ?>
    <div class="portal-table-wrap">
      <table class="portal-table portal-table-responsive">
        <thead><tr><th>Student</th><th>Assignment</th><th>Submission</th><th>Marks</th><th>Action</th></tr></thead>
        <tbody>
          <?php foreach ($submissions as $sub): ?>
            <tr>
              <td data-label="Student">
                <div class="fw-semibold"><?= e(trim($sub['first_name'] . ' ' . $sub['last_name'])) ?></div>
                <div class="small text-muted"><?= e($sub['register_no'] ?: 'Pending') ?></div>
              </td>
              <td data-label="Assignment"><strong><?= e($sub['subject_code']) ?></strong><div class="small text-muted"><?= e($sub['assignment_title']) ?></div></td>
              <td data-label="Submission" class="small"><?= e($sub['submission_text']) ?></td>
              <td data-label="Marks">
                <?php if ($sub['marks_awarded'] !== null): ?>
                  <span class="status-badge badge-success"><?= e((string) $sub['marks_awarded']) ?> / <?= (int) $sub['max_marks'] ?></span>
                <?php else: ?>
                  <span class="status-badge badge-warning">Pending</span>
                <?php endif; ?>
              </td>
              <td data-label="Action">
                <button type="button" class="btn-portal btn-portal-primary btn-sm-portal open-grade-modal"
                        data-id="<?= (int) $sub['id'] ?>"
                        data-max="<?= (int) $sub['max_marks'] ?>"
                        data-marks="<?= e((string) ($sub['marks_awarded'] ?? '')) ?>"
                        data-feedback="<?= e($sub['feedback'] ?? '') ?>">
                  Grade
                </button>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<div class="modal fade" id="gradeSubModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow-lg" style="border-radius:12px;">
      <div class="modal-header border-bottom">
        <h2 class="modal-title fs-6 fw-semibold">Grade Submission</h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <form id="gradeSubForm">
        <div class="modal-body">
          <input type="hidden" name="action" value="grade">
          <input type="hidden" id="grSubId" name="submission_id">
          <div class="form-group-portal">
            <label class="form-label-portal" for="grMarks">Marks Awarded (Max <span id="grMaxLbl"></span>) *</label>
            <input type="number" step="0.5" min="0" id="grMarks" name="marks_awarded" class="form-control-portal" required>
          </div>
          <div class="form-group-portal mb-0">
            <label class="form-label-portal" for="grFeedback">Faculty Feedback</label>
            <textarea id="grFeedback" name="feedback" rows="3" class="form-control-portal"></textarea>
          </div>
        </div>
        <div class="modal-footer border-top">
          <button type="button" class="btn-portal btn-portal-outline" data-bs-dismiss="modal">Close</button>
          <button type="submit" id="grSaveBtn" class="btn-portal btn-portal-primary">Save Grade</button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
<script>
$(function () {
  $('#tchPublishAsgForm').on('submit', function (e) {
    e.preventDefault();
    PortalUI.ajaxPost('api/teacher_assignment_save.php', $(this).serialize(), $('#tchPubAsgBtn'), 'Publishing...')
      .done(function (res) {
        if (res && res.success) {
          PortalUI.showToast(res.message, 'success');
          setTimeout(function () { window.location.reload(); }, 600);
        }
      })
      .fail(function (xhr) {
        var json = xhr.responseJSON || {};
        PortalUI.showToast(json.message || 'Could not publish assignment.', 'danger');
      });
  });

  var modalEl = document.getElementById('gradeSubModal');
  $(document).on('click', '.open-grade-modal', function () {
    var $b = $(this);
    $('#grSubId').val($b.data('id'));
    $('#grMaxLbl').text($b.data('max'));
    $('#grMarks').attr('max', $b.data('max')).val($b.data('marks'));
    $('#grFeedback').val($b.data('feedback'));
    bootstrap.Modal.getOrCreateInstance(modalEl).show();
  });

  $('#gradeSubForm').on('submit', function (e) {
    e.preventDefault();
    PortalUI.ajaxPost('api/teacher_assignment_save.php', $(this).serialize(), $('#grSaveBtn'), 'Saving...')
      .done(function (res) {
        if (res && res.success) {
          bootstrap.Modal.getInstance(modalEl).hide();
          PortalUI.showToast(res.message, 'success');
          setTimeout(function () { window.location.reload(); }, 600);
        }
      })
      .fail(function (xhr) {
        var json = xhr.responseJSON || {};
        PortalUI.showToast(json.message || 'Could not grade submission.', 'danger');
      });
  });
});
</script>
