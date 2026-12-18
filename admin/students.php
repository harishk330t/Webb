<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/validators.php';
require_once __DIR__ . '/../includes/student_queries.php';

require_admin();

$pdo = get_db();
$filterStatus = clean_input($_GET['status'] ?? '');
$q = clean_input($_GET['q'] ?? '');

$where = ["u.role = 'student'"];
$params = [];
if (in_array($filterStatus, ['Not Applied', 'Submitted', 'Under Review', 'Approved', 'Rejected'], true)) {
    $where[] = 's.admission_status = ?';
    $params[] = $filterStatus;
}
if ($q !== '') {
    $where[] = '(s.first_name LIKE ? OR s.last_name LIKE ? OR u.email LIKE ? OR COALESCE(s.register_no, "") LIKE ?)';
    $like = '%' . $q . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

$sql = "SELECT s.id, s.register_no, s.first_name, s.last_name, s.admission_status, s.created_at,
               u.email, u.is_active, u.last_login_at,
               c.code AS course_code, c.name AS course_name,
               sp.mobile,
               COALESCE((SELECT SUM(fp.amount) FROM fee_payments fp WHERE fp.student_id = s.id AND fp.payment_status = 'Successful'), 0) AS total_paid
        FROM students s
        INNER JOIN users u ON u.id = s.user_id
        LEFT JOIN courses c ON c.id = s.course_id
        LEFT JOIN student_profiles sp ON sp.student_id = s.id
        WHERE " . implode(' AND ', $where) . '
        ORDER BY s.created_at DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$students = $stmt->fetchAll();

$pageTitle = 'Student Directory';
$activeNav = 'admin_students';
$portalMode = 'admin';
$breadcrumbs = [
    ['label' => 'Admin Panel', 'url' => app_url('admin/dashboard.php')],
    ['label' => 'Students', 'url' => null],
];
require __DIR__ . '/../layout/header.php';
?>

<div class="page-header">
  <div>
    <h1 class="page-title">Student Directory</h1>
    <p class="page-subtitle">Browse registered students, verify admission and fee progress, or activate/deactivate portal accounts.</p>
  </div>
  <a href="<?= e(app_url('admin/academics.php')) ?>" class="btn-portal btn-portal-outline">
    <i class="bi bi-calendar3"></i> Manage Attendance &amp; Schedule
  </a>
</div>

<section class="portal-card">
  <form method="get" class="row g-2 mb-4 align-items-end">
    <div class="col-md-5">
      <label class="form-label-portal small mb-1" for="stuFilterQ">Search Name / Email / Register No.</label>
      <input type="search" id="stuFilterQ" name="q" class="form-control-portal" value="<?= e($q) ?>" placeholder="VIT2026... or student name/email">
    </div>
    <div class="col-md-4">
      <label class="form-label-portal small mb-1" for="stuFilterStatus">Admission Status</label>
      <select id="stuFilterStatus" name="status" class="form-select-portal">
        <option value="">All Statuses</option>
        <?php foreach (['Not Applied', 'Submitted', 'Under Review', 'Approved', 'Rejected'] as $st): ?>
          <option value="<?= e($st) ?>" <?= $filterStatus === $st ? 'selected' : '' ?>><?= e($st) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-3 d-flex gap-2">
      <button type="submit" class="btn-portal btn-portal-primary w-100" style="min-height:44px;">Filter</button>
      <a href="<?= e(app_url('admin/students.php')) ?>" class="btn-portal btn-portal-outline" style="min-height:44px;">Reset</a>
    </div>
  </form>

  <?php if (!$students): ?>
    <div class="empty-state">
      <i class="bi bi-people"></i>
      <div class="fw-semibold">No matching students found</div>
      <div class="small text-muted">Try adjusting your search or admission status filter.</div>
    </div>
  <?php else: ?>
    <div class="portal-table-wrap">
      <table class="portal-table portal-table-responsive">
        <thead>
          <tr>
            <th>Student</th>
            <th>Register No.</th>
            <th>Program</th>
            <th>Admission</th>
            <th>Fees Paid</th>
            <th>Account</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($students as $st): ?>
            <?php $active = (int) $st['is_active'] === 1; ?>
            <tr data-student-row="<?= (int) $st['id'] ?>">
              <td data-label="Student">
                <div class="fw-semibold"><?= e(trim($st['first_name'] . ' ' . $st['last_name'])) ?></div>
                <div class="small text-muted"><?= e($st['email']) ?><?= $st['mobile'] ? ' • ' . e($st['mobile']) : '' ?></div>
              </td>
              <td data-label="Register No."><strong><?= e($st['register_no'] ?: '—') ?></strong></td>
              <td data-label="Program"><?= e($st['course_code'] ?: 'Not Selected') ?></td>
              <td data-label="Admission"><?= render_badge_html($st['admission_status']) ?></td>
              <td data-label="Fees Paid"><?= e(format_inr($st['total_paid'])) ?></td>
              <td data-label="Account" class="stu-active-cell">
                <?php if ($active): ?>
                  <span class="status-badge badge-success"><i class="bi bi-check-circle-fill"></i> Active</span>
                <?php else: ?>
                  <span class="status-badge badge-danger"><i class="bi bi-slash-circle"></i> Inactive</span>
                <?php endif; ?>
              </td>
              <td data-label="Action">
                <button type="button"
                        class="btn-portal btn-sm-portal toggle-student-btn <?= $active ? 'btn-portal-outline' : 'btn-portal-teal' ?>"
                        data-id="<?= (int) $st['id'] ?>"
                        data-name="<?= e(trim($st['first_name'] . ' ' . $st['last_name'])) ?>"
                        data-next="<?= $active ? '0' : '1' ?>">
                  <?= $active ? 'Deactivate' : 'Activate' ?>
                </button>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<?php require __DIR__ . '/../layout/footer.php'; ?>
<script>
$(function () {
  $(document).on('click', '.toggle-student-btn', function () {
    var $btn = $(this);
    var id = $btn.data('id');
    var name = $btn.data('name');
    var nextActive = parseInt($btn.data('next'), 10);
    var actionLabel = nextActive === 1 ? 'Activate' : 'Deactivate';

    PortalUI.confirmAction({
      title: actionLabel + ' Student Account',
      message: 'Are you sure you want to ' + actionLabel.toLowerCase() + ' portal login access for ' + name + '?',
      confirmText: actionLabel,
      confirmClass: nextActive === 1 ? 'btn-portal-teal' : 'btn-portal-danger',
      onConfirm: function () {
        PortalUI.ajaxPost('api/admin_student_toggle.php', { student_id: id, is_active: nextActive }, $btn, 'Updating...')
          .done(function (res) {
            if (res && res.success) {
              PortalUI.showToast(res.message, 'success');
              var $row = $('tr[data-student-row="' + id + '"]');
              var isNowActive = parseInt(res.data.is_active, 10) === 1;
              $row.find('.stu-active-cell').html(
                isNowActive
                  ? '<span class="status-badge badge-success"><i class="bi bi-check-circle-fill"></i> Active</span>'
                  : '<span class="status-badge badge-danger"><i class="bi bi-slash-circle"></i> Inactive</span>'
              );
              $btn
                .data('next', isNowActive ? 0 : 1)
                .text(isNowActive ? 'Deactivate' : 'Activate')
                .toggleClass('btn-portal-outline', isNowActive)
                .toggleClass('btn-portal-teal', !isNowActive);
            }
          })
          .fail(function (xhr) {
            var json = xhr.responseJSON || {};
            PortalUI.showToast(json.message || 'Could not update account status.', 'danger');
          });
      }
    });
  });
});
</script>
