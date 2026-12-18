<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

require_admin();

$pdo = get_db();
$courses = $pdo->query(
    'SELECT c.*, d.name AS department_name,
            fs.tuition_fee, fs.exam_fee, fs.library_fee, fs.lab_fee, fs.total_fee, fs.academic_year
     FROM courses c
     INNER JOIN departments d ON d.id = c.department_id
     LEFT JOIN fee_structures fs ON fs.course_id = c.id
     ORDER BY c.name ASC'
)->fetchAll();

$pageTitle = 'Courses & Fee Structures';
$activeNav = 'admin_courses';
$portalMode = 'admin';
$breadcrumbs = [
    ['label' => 'Admin Panel', 'url' => app_url('admin/dashboard.php')],
    ['label' => 'Courses & Fees', 'url' => null],
];
require __DIR__ . '/../layout/header.php';
?>

<div class="page-header">
  <div>
    <h1 class="page-title">Courses &amp; Fee Structures</h1>
    <p class="page-subtitle">Configure annual tuition, exam, library, and lab fee components for each academic program.</p>
  </div>
</div>

<section class="portal-card">
  <div class="portal-table-wrap">
    <table class="portal-table portal-table-responsive">
      <thead>
        <tr>
          <th>Code</th>
          <th>Course &amp; Department</th>
          <th>Tuition</th>
          <th>Exam / Lib / Lab</th>
          <th>Total Annual Fee</th>
          <th>Status</th>
          <th>Action</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($courses as $c): ?>
          <tr data-course-row="<?= (int) $c['id'] ?>">
            <td data-label="Code"><strong><?= e($c['code']) ?></strong></td>
            <td data-label="Course">
              <div class="fw-semibold"><?= e($c['name']) ?></div>
              <div class="small text-muted"><?= e($c['department_name']) ?> &bull; <?= (int) $c['duration_years'] ?> yrs</div>
            </td>
            <td data-label="Tuition"><?= e(format_inr($c['tuition_fee'] ?? 0)) ?></td>
            <td data-label="Other Fees" class="small text-muted">
              <?= e(format_inr($c['exam_fee'] ?? 0)) ?> /
              <?= e(format_inr($c['library_fee'] ?? 0)) ?> /
              <?= e(format_inr($c['lab_fee'] ?? 0)) ?>
            </td>
            <td data-label="Total Fee" class="fw-bold course-total-cell"><?= e(format_inr($c['total_fee'] ?? 0)) ?></td>
            <td data-label="Status" class="course-status-cell">
              <?php if ((int) $c['is_active'] === 1): ?>
                <span class="status-badge badge-success"><i class="bi bi-check-circle-fill"></i> Active</span>
              <?php else: ?>
                <span class="status-badge badge-neutral"><i class="bi bi-slash-circle"></i> Inactive</span>
              <?php endif; ?>
            </td>
            <td data-label="Action">
              <button type="button"
                      class="btn-portal btn-portal-outline btn-sm-portal edit-course-fee-btn"
                      data-id="<?= (int) $c['id'] ?>"
                      data-name="<?= e($c['name']) ?>"
                      data-tuition="<?= e((string) ($c['tuition_fee'] ?? '0.00')) ?>"
                      data-exam="<?= e((string) ($c['exam_fee'] ?? '0.00')) ?>"
                      data-library="<?= e((string) ($c['library_fee'] ?? '0.00')) ?>"
                      data-lab="<?= e((string) ($c['lab_fee'] ?? '0.00')) ?>"
                      data-active="<?= (int) $c['is_active'] ?>">
                Edit Fees
              </button>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>

<!-- Edit Course Fee Modal -->
<div class="modal fade" id="editCourseFeeModal" tabindex="-1" aria-labelledby="editCourseFeeTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow-lg" style="border-radius:12px;">
      <div class="modal-header border-bottom">
        <h2 class="modal-title fs-6 fw-semibold" id="editCourseFeeTitle">Edit Course Fee</h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <form id="editCourseFeeForm">
        <div class="modal-body">
          <input type="hidden" name="course_id" id="cfCourseId">
          <div class="row g-3">
            <div class="col-6">
              <label class="form-label-portal" for="cfTuition">Tuition Fee</label>
              <input type="number" step="0.01" min="0" id="cfTuition" name="tuition_fee" class="form-control-portal cf-part" required>
            </div>
            <div class="col-6">
              <label class="form-label-portal" for="cfExam">Exam Fee</label>
              <input type="number" step="0.01" min="0" id="cfExam" name="exam_fee" class="form-control-portal cf-part" required>
            </div>
            <div class="col-6">
              <label class="form-label-portal" for="cfLibrary">Library Fee</label>
              <input type="number" step="0.01" min="0" id="cfLibrary" name="library_fee" class="form-control-portal cf-part" required>
            </div>
            <div class="col-6">
              <label class="form-label-portal" for="cfLab">Lab Fee</label>
              <input type="number" step="0.01" min="0" id="cfLab" name="lab_fee" class="form-control-portal cf-part" required>
            </div>
          </div>

          <div class="mt-3 p-2 px-3 rounded bg-light border d-flex justify-content-between small">
            <span>Calculated Total Annual Fee:</span>
            <strong id="cfTotalPreview" class="text-primary">Rs. 0.00</strong>
          </div>

          <div class="form-check mt-3">
            <input class="form-check-input" type="checkbox" id="cfIsActive" name="is_active" value="1">
            <label class="form-check-label small fw-medium" for="cfIsActive">Course open for new admissions</label>
          </div>
        </div>
        <div class="modal-footer border-top">
          <button type="button" class="btn-portal btn-portal-outline" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" id="cfSaveBtn" class="btn-portal btn-portal-primary">Save Fee Structure</button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
<script>
$(function () {
  var modalEl = document.getElementById('editCourseFeeModal');

  function updateTotal() {
    var sum = 0;
    $('.cf-part').each(function () {
      var v = parseFloat($(this).val());
      if (!isNaN(v) && v >= 0) sum += v;
    });
    $('#cfTotalPreview').text(PortalUI.formatInr(sum));
  }

  $('.cf-part').on('input', updateTotal);

  $(document).on('click', '.edit-course-fee-btn', function () {
    var $b = $(this);
    $('#cfCourseId').val($b.data('id'));
    $('#editCourseFeeTitle').text('Edit Fees — ' + $b.data('name'));
    $('#cfTuition').val($b.data('tuition'));
    $('#cfExam').val($b.data('exam'));
    $('#cfLibrary').val($b.data('library'));
    $('#cfLab').val($b.data('lab'));
    $('#cfIsActive').prop('checked', parseInt($b.data('active'), 10) === 1);
    updateTotal();
    bootstrap.Modal.getOrCreateInstance(modalEl).show();
  });

  $('#editCourseFeeForm').on('submit', function (e) {
    e.preventDefault();
    var $btn = $('#cfSaveBtn');
    PortalUI.ajaxPost('api/admin_course_save.php', $(this).serialize(), $btn, 'Saving...')
      .done(function (res) {
        if (res && res.success) {
          bootstrap.Modal.getInstance(modalEl).hide();
          PortalUI.showToast(res.message, 'success');
          setTimeout(function () { window.location.reload(); }, 600);
        }
      })
      .fail(function (xhr) {
        var json = xhr.responseJSON || {};
        PortalUI.showToast(json.message || 'Unable to save fee structure.', 'danger');
      });
  });
});
</script>
