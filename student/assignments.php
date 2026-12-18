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
$assignments = [];

if ($courseId !== null) {
    $stmt = $pdo->prepare(
        'SELECT a.*, t.full_name AS teacher_name,
                sub.id AS submission_id, sub.submission_text, sub.submitted_at, sub.marks_awarded, sub.feedback
         FROM assignments a
         INNER JOIN teachers t ON t.id = a.teacher_id
         LEFT JOIN assignment_submissions sub ON sub.assignment_id = a.id AND sub.student_id = ?
         WHERE a.course_id = ?
         ORDER BY a.due_date ASC, a.created_at DESC'
    );
    $stmt->execute([$studentId, $courseId]);
    $assignments = $stmt->fetchAll();
}

$pageTitle = 'Course Assignments';
$activeNav = 'assignments';
$portalMode = 'student';
$breadcrumbs = [
    ['label' => 'Dashboard', 'url' => app_url('student/dashboard.php')],
    ['label' => 'Assignments', 'url' => null],
];
require __DIR__ . '/../layout/header.php';
?>

<div class="page-header">
  <div>
    <h1 class="page-title">Coursework &amp; Assignments</h1>
    <p class="page-subtitle">View faculty-assigned coursework, submit solutions, and check marks &amp; feedback.</p>
  </div>
</div>

<?php if ($courseId === null): ?>
  <section class="portal-card">
    <div class="empty-state">
      <i class="bi bi-journal-x"></i>
      <div class="fw-semibold">No Enrolled Course Yet</div>
      <div class="small text-muted mb-3">Assignments will appear once you select a course in your admission form.</div>
      <a href="<?= e(app_url('student/admission.php')) ?>" class="btn-portal btn-portal-primary">Open Admission Form</a>
    </div>
  </section>
<?php elseif (!$assignments): ?>
  <section class="portal-card">
    <div class="empty-state">
      <i class="bi bi-journal-text"></i>
      <div class="fw-semibold">No Assignments Posted Yet</div>
      <div class="small text-muted">Your course faculty has not posted assignments yet.</div>
    </div>
  </section>
<?php else: ?>
  <div class="d-flex flex-column gap-3">
    <?php foreach ($assignments as $a): ?>
      <?php
        $submitted = !empty($a['submission_id']);
        $graded = $a['marks_awarded'] !== null;
      ?>
      <article class="portal-card">
        <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-2">
          <div>
            <span class="status-badge badge-info me-1"><?= e($a['subject_code']) ?></span>
            <strong class="fs-6"><?= e($a['title']) ?></strong>
            <div class="small text-muted mt-1">
              Posted by <?= e($a['teacher_name']) ?> &bull; Due: <strong><?= e(format_date($a['due_date'])) ?></strong> &bull; Max Marks: <?= (int) $a['max_marks'] ?>
            </div>
          </div>
          <?php if ($graded): ?>
            <span class="status-badge badge-success">Graded: <?= e((string) $a['marks_awarded']) ?> / <?= (int) $a['max_marks'] ?></span>
          <?php elseif ($submitted): ?>
            <span class="status-badge badge-info">Submitted</span>
          <?php else: ?>
            <span class="status-badge badge-warning">Pending Submission</span>
          <?php endif; ?>
        </div>

        <p class="small text-secondary mb-3"><?= e($a['description']) ?></p>

        <?php if ($submitted): ?>
          <div class="p-3 rounded-3 bg-light border small mb-2">
            <div class="fw-semibold text-dark mb-1">Your Submission (<?= e(format_datetime($a['submitted_at'])) ?>)</div>
            <div class="text-secondary"><?= e($a['submission_text']) ?></div>
            <?php if (!empty($a['feedback'])): ?>
              <div class="mt-2 pt-2 border-top">
                <strong class="text-primary">Faculty Feedback:</strong> <?= e($a['feedback']) ?>
              </div>
            <?php endif; ?>
          </div>
        <?php endif; ?>

        <?php if (!$graded): ?>
          <button type="button"
                  class="btn-portal btn-sm-portal <?= $submitted ? 'btn-portal-outline' : 'btn-portal-primary' ?> open-asg-submit"
                  data-id="<?= (int) $a['id'] ?>"
                  data-title="<?= e($a['title']) ?>"
                  data-text="<?= e($a['submission_text'] ?? '') ?>">
            <i class="bi bi-upload"></i> <?= $submitted ? 'Update Submission' : 'Submit Work' ?>
          </button>
        <?php endif; ?>
      </article>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<div class="modal fade" id="asgSubmitModal" tabindex="-1" aria-labelledby="asgSubmitTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow-lg" style="border-radius:12px;">
      <div class="modal-header border-bottom">
        <h2 class="modal-title fs-6 fw-semibold" id="asgSubmitTitle">Submit Assignment</h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <form id="asgSubmitForm">
        <div class="modal-body">
          <input type="hidden" id="subAsgId" name="assignment_id">
          <div class="form-group-portal mb-0">
            <label class="form-label-portal" for="subAsgText">Solution Summary / Repository or Drive Link <span class="required-star">*</span></label>
            <textarea id="subAsgText" name="submission_text" rows="4" class="form-control-portal"
                      placeholder="Paste your solution notes, GitHub/Drive link, or summary (min 10 chars)..." required></textarea>
          </div>
        </div>
        <div class="modal-footer border-top">
          <button type="button" class="btn-portal btn-portal-outline" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" id="subAsgBtn" class="btn-portal btn-portal-primary">Submit</button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
<script>
$(function () {
  var modalEl = document.getElementById('asgSubmitModal');
  $(document).on('click', '.open-asg-submit', function () {
    var $b = $(this);
    $('#subAsgId').val($b.data('id'));
    $('#asgSubmitTitle').text('Submit — ' + $b.data('title'));
    $('#subAsgText').val($b.data('text') || '');
    bootstrap.Modal.getOrCreateInstance(modalEl).show();
  });

  $('#asgSubmitForm').on('submit', function (e) {
    e.preventDefault();
    PortalUI.ajaxPost('api/assignment_submit.php', $(this).serialize(), $('#subAsgBtn'), 'Submitting...')
      .done(function (res) {
        if (res && res.success) {
          bootstrap.Modal.getInstance(modalEl).hide();
          PortalUI.showToast(res.message, 'success');
          setTimeout(function () { window.location.reload(); }, 600);
        }
      })
      .fail(function (xhr) {
        var json = xhr.responseJSON || {};
        PortalUI.showToast(json.message || 'Submission failed.', 'danger');
      });
  });
});
</script>
