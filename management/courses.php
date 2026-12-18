<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

require_management();

$pdo = get_db();
$courses = $pdo->query(
    'SELECT c.*, d.name AS dept_name,
            COALESCE(fs.tuition_fee, 0) AS tuition_fee,
            COALESCE(fs.exam_fee, 0) AS exam_fee,
            COALESCE(fs.library_fee, 0) AS library_fee,
            COALESCE(fs.lab_fee, 0) AS lab_fee,
            COALESCE(fs.total_fee, 0) AS total_fee
     FROM courses c
     INNER JOIN departments d ON d.id = c.department_id
     LEFT JOIN fee_structures fs ON fs.course_id = c.id
     ORDER BY c.name ASC'
)->fetchAll();

$pageTitle = 'Fee & Intake Policy';
$activeNav = 'mgmt_courses';
$portalMode = 'management';
$breadcrumbs = [
    ['label' => 'Management Portal', 'url' => app_url('management/dashboard.php')],
    ['label' => 'Fee & Intake Policy', 'url' => null],
];
require __DIR__ . '/../layout/header.php';
?>

<div class="page-header">
  <div>
    <h1 class="page-title">Course Fee &amp; Seat Intake Policy</h1>
    <p class="page-subtitle">Set annual tuition/fee structures, intake seat limits, and program admission availability.</p>
  </div>
</div>

<div class="row g-3">
  <?php foreach ($courses as $c): ?>
    <div class="col-lg-6">
      <section class="portal-card h-100">
        <div class="portal-card-header">
          <div>
            <h2 class="portal-card-title"><?= e($c['code']) ?> &mdash; <?= e($c['name']) ?></h2>
            <div class="small text-muted"><?= e($c['dept_name']) ?> &bull; <?= (int) $c['duration_years'] ?> Years</div>
          </div>
          <span class="status-badge <?= (int) $c['is_active'] === 1 ? 'badge-success' : 'badge-neutral' ?>">
            <?= (int) $c['is_active'] === 1 ? 'Open' : 'Closed' ?>
          </span>
        </div>

        <form class="mgmt-course-form" novalidate>
          <?= csrf_field() ?>
          <input type="hidden" name="course_id" value="<?= (int) $c['id'] ?>">
          <div class="row g-2">
            <div class="col-6">
              <label class="form-label-portal small mb-1">Tuition Fee</label>
              <input type="number" step="0.01" name="tuition_fee" value="<?= e((string) $c['tuition_fee']) ?>" class="form-control-portal" required>
            </div>
            <div class="col-6">
              <label class="form-label-portal small mb-1">Exam Fee</label>
              <input type="number" step="0.01" name="exam_fee" value="<?= e((string) $c['exam_fee']) ?>" class="form-control-portal" required>
            </div>
            <div class="col-6">
              <label class="form-label-portal small mb-1">Library Fee</label>
              <input type="number" step="0.01" name="library_fee" value="<?= e((string) $c['library_fee']) ?>" class="form-control-portal" required>
            </div>
            <div class="col-6">
              <label class="form-label-portal small mb-1">Lab Fee</label>
              <input type="number" step="0.01" name="lab_fee" value="<?= e((string) $c['lab_fee']) ?>" class="form-control-portal" required>
            </div>
            <div class="col-6">
              <label class="form-label-portal small mb-1">Intake Seats</label>
              <input type="number" min="10" max="1000" name="intake_capacity" value="<?= (int) $c['intake_capacity'] ?>" class="form-control-portal" required>
            </div>
            <div class="col-6">
              <label class="form-label-portal small mb-1">Admission Status</label>
              <select name="is_active" class="form-select-portal">
                <option value="1" <?= (int) $c['is_active'] === 1 ? 'selected' : '' ?>>Open for Admission</option>
                <option value="0" <?= (int) $c['is_active'] === 0 ? 'selected' : '' ?>>Closed</option>
              </select>
            </div>
          </div>
          <div class="d-flex justify-content-between align-items-center mt-3 pt-2 border-top">
            <span class="small text-muted">Total: <strong class="text-dark mgmt-total-fmt"><?= e(format_inr($c['total_fee'])) ?></strong></span>
            <button type="submit" class="btn-portal btn-portal-primary btn-sm-portal save-mgmt-course-btn">Save Policy</button>
          </div>
        </form>
      </section>
    </div>
  <?php endforeach; ?>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
<script>
$(function () {
  $('.mgmt-course-form').on('submit', function (e) {
    e.preventDefault();
    var $form = $(this);
    var $btn = $form.find('.save-mgmt-course-btn');
    PortalUI.ajaxPost('api/management_fee_save.php', $form.serialize(), $btn, 'Saving...')
      .done(function (res) {
        if (res && res.success) {
          $form.find('.mgmt-total-fmt').text(res.data.total_fee_fmt);
          PortalUI.showToast(res.message, 'success');
        }
      })
      .fail(function (xhr) {
        var json = xhr.responseJSON || {};
        PortalUI.showToast(json.message || 'Could not save policy.', 'danger');
      });
  });
});
</script>
