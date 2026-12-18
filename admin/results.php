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
     ORDER BY s.first_name ASC"
)->fetchAll();

$selectedStudentId = (int) ($_GET['student_id'] ?? ($students[0]['id'] ?? 0));
$results = [];
if ($selectedStudentId > 0) {
    $stmt = $pdo->prepare('SELECT * FROM student_results WHERE student_id = ? ORDER BY semester ASC, subject_code ASC');
    $stmt->execute([$selectedStudentId]);
    $results = $stmt->fetchAll();
}

$pageTitle = 'Exam Results & Grades';
$activeNav = 'admin_results';
$portalMode = 'admin';
$breadcrumbs = [
    ['label' => 'Admin Panel', 'url' => app_url('admin/dashboard.php')],
    ['label' => 'Exam Results', 'url' => null],
];
require __DIR__ . '/../layout/header.php';
?>

<div class="page-header">
  <div>
    <h1 class="page-title">Examination Results &amp; GPA Manager</h1>
    <p class="page-subtitle">Enter internal and external marks; grades and SGPA points are computed automatically.</p>
  </div>
</div>

<div class="row g-4">
  <div class="col-lg-5">
    <section class="portal-card">
      <div class="portal-card-header">
        <h2 class="portal-card-title">Publish / Update Subject Grade</h2>
      </div>
      <?php if (!$students): ?>
        <div class="small text-muted">No students with an assigned course yet.</div>
      <?php else: ?>
        <form method="get" class="row g-2 mb-3 align-items-end">
          <div class="col-9">
            <label class="form-label-portal small mb-1" for="resStuSel">Select Student</label>
            <select id="resStuSel" name="student_id" class="form-select-portal">
              <?php foreach ($students as $st): ?>
                <option value="<?= (int) $st['id'] ?>" <?= $selectedStudentId === (int) $st['id'] ? 'selected' : '' ?>>
                  <?= e(trim($st['first_name'] . ' ' . $st['last_name'])) ?> (<?= e($st['course_code']) ?>)
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-3">
            <button type="submit" class="btn-portal btn-portal-outline w-100" style="min-height:44px;">Load</button>
          </div>
        </form>

        <form id="adminResultForm" class="p-3 rounded-3 bg-light border" novalidate>
          <?= csrf_field() ?>
          <input type="hidden" name="student_id" value="<?= (int) $selectedStudentId ?>">
          <div class="row g-2">
            <div class="col-4">
              <label class="form-label-portal small mb-1" for="resCode">Code *</label>
              <input type="text" id="resCode" name="subject_code" class="form-control-portal" placeholder="CS101" required>
            </div>
            <div class="col-8">
              <label class="form-label-portal small mb-1" for="resName">Subject Name *</label>
              <input type="text" id="resName" name="subject_name" class="form-control-portal" placeholder="Data Structures" required>
            </div>
            <div class="col-3">
              <label class="form-label-portal small mb-1" for="resSem">Sem *</label>
              <input type="number" id="resSem" name="semester" min="1" max="8" value="1" class="form-control-portal" required>
            </div>
            <div class="col-3">
              <label class="form-label-portal small mb-1" for="resCred">Credits *</label>
              <input type="number" id="resCred" name="credits" min="1" max="10" value="4" class="form-control-portal" required>
            </div>
            <div class="col-3">
              <label class="form-label-portal small mb-1" for="resInt">Int (40) *</label>
              <input type="number" step="0.5" min="0" max="40" id="resInt" name="internal_marks" class="form-control-portal" placeholder="35" required>
            </div>
            <div class="col-3">
              <label class="form-label-portal small mb-1" for="resExt">Ext (60) *</label>
              <input type="number" step="0.5" min="0" max="60" id="resExt" name="external_marks" class="form-control-portal" placeholder="50" required>
            </div>
          </div>
          <button type="submit" id="saveResBtn" class="btn-portal btn-portal-primary btn-sm-portal mt-3">
            <i class="bi bi-check2-circle"></i> Save Result
          </button>
        </form>
      <?php endif; ?>
    </section>
  </div>

  <div class="col-lg-7">
    <section class="portal-card h-100">
      <div class="portal-card-header">
        <h2 class="portal-card-title">Published Grades</h2>
      </div>
      <?php if (!$results): ?>
        <div class="empty-state">
          <i class="bi bi-award"></i>
          <div>No results recorded for this student yet.</div>
        </div>
      <?php else: ?>
        <div class="portal-table-wrap">
          <table class="portal-table portal-table-responsive">
            <thead><tr><th>Subject</th><th>Marks</th><th>Grade</th><th>Status</th></tr></thead>
            <tbody>
              <?php foreach ($results as $r): ?>
                <tr>
                  <td data-label="Subject">
                    <strong><?= e($r['subject_code']) ?></strong>
                    <div class="small text-muted"><?= e($r['subject_name']) ?> (<?= (int) $r['credits'] ?> cr)</div>
                  </td>
                  <td data-label="Marks"><?= e((string) $r['total_marks']) ?> / 100</td>
                  <td data-label="Grade"><span class="status-badge badge-info"><?= e($r['grade']) ?></span></td>
                  <td data-label="Status">
                    <span class="status-badge <?= $r['result_status'] === 'Pass' ? 'badge-success' : 'badge-danger' ?>"><?= e($r['result_status']) ?></span>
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

<?php require __DIR__ . '/../layout/footer.php'; ?>
<script>
$(function () {
  $('#adminResultForm').on('submit', function (e) {
    e.preventDefault();
    PortalUI.ajaxPost('api/admin_result_save.php', $(this).serialize(), $('#saveResBtn'), 'Saving...')
      .done(function (res) {
        if (res && res.success) {
          PortalUI.showToast(res.message, 'success');
          setTimeout(function () { window.location.reload(); }, 600);
        }
      })
      .fail(function (xhr) {
        var json = xhr.responseJSON || {};
        PortalUI.showToast(json.message || 'Could not save result.', 'danger');
      });
  });
});
</script>
