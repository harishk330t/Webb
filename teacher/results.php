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

$aStmt = $pdo->prepare(
    'SELECT ts.*, c.code AS course_code FROM teacher_subjects ts INNER JOIN courses c ON c.id = ts.course_id WHERE ts.teacher_id = ? ORDER BY ts.subject_code ASC'
);
$aStmt->execute([$teacherId]);
$allocs = $aStmt->fetchAll();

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
        'SELECT s.id, s.first_name, s.last_name, s.register_no,
                sr.credits, sr.internal_marks, sr.external_marks, sr.total_marks, sr.grade, sr.result_status
         FROM students s
         LEFT JOIN student_results sr
           ON sr.student_id = s.id AND sr.semester = ? AND sr.subject_code = ?
         WHERE s.course_id = ?
         ORDER BY s.register_no ASC, s.first_name ASC'
    );
    $stStmt->execute([(int) $selectedAlloc['semester'], $selectedAlloc['subject_code'], (int) $selectedAlloc['course_id']]);
    $students = $stStmt->fetchAll();
}

$pageTitle = 'Faculty Marks Entry';
$activeNav = 'teacher_results';
$portalMode = 'teacher';
$breadcrumbs = [
    ['label' => 'Teacher Portal', 'url' => app_url('teacher/dashboard.php')],
    ['label' => 'Marks Entry', 'url' => null],
];
require __DIR__ . '/../layout/header.php';
?>

<div class="page-header">
  <div>
    <h1 class="page-title">Subject Marks &amp; Grading</h1>
    <p class="page-subtitle">Enter internal and external assessment marks for students in your assigned subjects.</p>
  </div>
</div>

<?php if (!$allocs): ?>
  <section class="portal-card">
    <div class="empty-state">
      <i class="bi bi-award"></i>
      <div>No subjects assigned to your faculty profile yet.</div>
    </div>
  </section>
<?php else: ?>
  <section class="portal-card mb-4">
    <form method="get" class="row g-2 align-items-end">
      <div class="col-md-8">
        <label class="form-label-portal small mb-1" for="resAllocSel">Select Subject</label>
        <select id="resAllocSel" name="alloc_id" class="form-select-portal">
          <?php foreach ($allocs as $a): ?>
            <option value="<?= (int) $a['id'] ?>" <?= $selectedAllocId === (int) $a['id'] ? 'selected' : '' ?>>
              <?= e($a['subject_code']) ?> — <?= e($a['subject_name']) ?> (<?= e($a['course_code']) ?>)
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-4">
        <button type="submit" class="btn-portal btn-portal-primary w-100" style="min-height:44px;">Load Roster</button>
      </div>
    </form>
  </section>

  <?php if ($selectedAlloc): ?>
    <section class="portal-card">
      <div class="portal-card-header">
        <h2 class="portal-card-title"><?= e($selectedAlloc['subject_code']) ?> &mdash; <?= e($selectedAlloc['subject_name']) ?></h2>
      </div>
      <?php if (!$students): ?>
        <div class="small text-muted">No students enrolled in this course yet.</div>
      <?php else: ?>
        <div class="portal-table-wrap">
          <table class="portal-table portal-table-responsive">
            <thead><tr><th>Student</th><th>Internal (40)</th><th>External (60)</th><th>Total / Grade</th><th>Action</th></tr></thead>
            <tbody>
              <?php foreach ($students as $st): ?>
                <tr>
                  <td data-label="Student">
                    <div class="fw-semibold"><?= e(trim($st['first_name'] . ' ' . $st['last_name'])) ?></div>
                    <div class="small text-muted"><?= e($st['register_no'] ?: 'Pending') ?></div>
                  </td>
                  <td data-label="Internal"><?= $st['internal_marks'] !== null ? e((string) $st['internal_marks']) : '—' ?></td>
                  <td data-label="External"><?= $st['external_marks'] !== null ? e((string) $st['external_marks']) : '—' ?></td>
                  <td data-label="Grade">
                    <?php if ($st['grade'] !== null): ?>
                      <span class="status-badge <?= $st['result_status'] === 'Pass' ? 'badge-success' : 'badge-danger' ?>">
                        <?= e((string) $st['total_marks']) ?> &bull; <?= e($st['grade']) ?>
                      </span>
                    <?php else: ?>
                      <span class="text-muted small">Not entered</span>
                    <?php endif; ?>
                  </td>
                  <td data-label="Action">
                    <button type="button" class="btn-portal btn-portal-primary btn-sm-portal open-tch-mark-btn"
                            data-sid="<?= (int) $st['id'] ?>"
                            data-name="<?= e(trim($st['first_name'] . ' ' . $st['last_name'])) ?>"
                            data-cred="<?= (int) ($st['credits'] ?? 4) ?>"
                            data-int="<?= e((string) ($st['internal_marks'] ?? '')) ?>"
                            data-ext="<?= e((string) ($st['external_marks'] ?? '')) ?>">
                      Enter Marks
                    </button>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </section>
  <?php endif; ?>
<?php endif; ?>

<div class="modal fade" id="tchMarkModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow-lg" style="border-radius:12px;">
      <div class="modal-header border-bottom">
        <h2 class="modal-title fs-6 fw-semibold" id="tchMarkTitle">Enter Marks</h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <form id="tchMarkForm">
        <div class="modal-body">
          <input type="hidden" name="subject_alloc_id" value="<?= (int) $selectedAllocId ?>">
          <input type="hidden" id="tmSid" name="student_id">
          <div class="row g-2">
            <div class="col-4">
              <label class="form-label-portal small mb-1" for="tmCred">Credits *</label>
              <input type="number" id="tmCred" name="credits" min="1" max="10" value="4" class="form-control-portal" required>
            </div>
            <div class="col-4">
              <label class="form-label-portal small mb-1" for="tmInt">Internal (40) *</label>
              <input type="number" step="0.5" min="0" max="40" id="tmInt" name="internal_marks" class="form-control-portal" required>
            </div>
            <div class="col-4">
              <label class="form-label-portal small mb-1" for="tmExt">External (60) *</label>
              <input type="number" step="0.5" min="0" max="60" id="tmExt" name="external_marks" class="form-control-portal" required>
            </div>
          </div>
        </div>
        <div class="modal-footer border-top">
          <button type="button" class="btn-portal btn-portal-outline" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" id="tmSaveBtn" class="btn-portal btn-portal-primary">Save Marks</button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
<script>
$(function () {
  var modalEl = document.getElementById('tchMarkModal');
  $(document).on('click', '.open-tch-mark-btn', function () {
    var $b = $(this);
    $('#tmSid').val($b.data('sid'));
    $('#tchMarkTitle').text('Marks — ' + $b.data('name'));
    $('#tmCred').val($b.data('cred') || 4);
    $('#tmInt').val($b.data('int'));
    $('#tmExt').val($b.data('ext'));
    bootstrap.Modal.getOrCreateInstance(modalEl).show();
  });

  $('#tchMarkForm').on('submit', function (e) {
    e.preventDefault();
    PortalUI.ajaxPost('api/teacher_result_save.php', $(this).serialize(), $('#tmSaveBtn'), 'Saving...')
      .done(function (res) {
        if (res && res.success) {
          bootstrap.Modal.getInstance(modalEl).hide();
          PortalUI.showToast(res.message, 'success');
          setTimeout(function () { window.location.reload(); }, 600);
        }
      })
      .fail(function (xhr) {
        var json = xhr.responseJSON || {};
        PortalUI.showToast(json.message || 'Could not save marks.', 'danger');
      });
  });
});
</script>
