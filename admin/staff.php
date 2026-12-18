<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/validators.php';

require_admin();

$pdo = get_db();
$departments = $pdo->query('SELECT id, code, name FROM departments ORDER BY name ASC')->fetchAll();
$courses = $pdo->query('SELECT id, code, name FROM courses ORDER BY name ASC')->fetchAll();

$teachers = $pdo->query(
    'SELECT t.*, u.email, u.is_active, d.code AS dept_code,
            (SELECT GROUP_CONCAT(CONCAT(ts.subject_code, " (", c.code, ")") SEPARATOR ", ")
             FROM teacher_subjects ts INNER JOIN courses c ON c.id = ts.course_id
             WHERE ts.teacher_id = t.id) AS assigned_subjects
     FROM teachers t
     INNER JOIN users u ON u.id = t.user_id
     INNER JOIN departments d ON d.id = t.department_id
     ORDER BY t.full_name ASC'
)->fetchAll();

$mgmtUsers = $pdo->query(
    'SELECT m.*, u.email, u.is_active
     FROM management_users m
     INNER JOIN users u ON u.id = m.user_id
     ORDER BY m.full_name ASC'
)->fetchAll();

$pageTitle = 'Staff & Role Management';
$activeNav = 'admin_staff';
$portalMode = 'admin';
$breadcrumbs = [
    ['label' => 'Admin Head', 'url' => app_url('admin/dashboard.php')],
    ['label' => 'Staff & Roles', 'url' => null],
];
require __DIR__ . '/../layout/header.php';
?>

<div class="page-header">
  <div>
    <h1 class="page-title">Faculty &amp; Management Role Control</h1>
    <p class="page-subtitle">Admin Head console to provision Teachers and Management officers, toggle access, and allocate subjects.</p>
  </div>
</div>

<div class="row g-4 mb-4">
  <div class="col-lg-5">
    <section class="portal-card h-100">
      <div class="portal-card-header"><h2 class="portal-card-title">Create Teacher / Management Account</h2></div>
      <form id="createStaffForm" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="create_staff">
        <div class="row g-2">
          <div class="col-sm-6">
            <div class="form-group-portal">
              <label class="form-label-portal" for="stRole">Portal Role *</label>
              <select id="stRole" name="role" class="form-select-portal">
                <option value="teacher">Teacher (Faculty)</option>
                <option value="management">Management</option>
              </select>
            </div>
          </div>
          <div class="col-sm-6" id="stDeptWrap">
            <div class="form-group-portal">
              <label class="form-label-portal" for="stDept">Department</label>
              <select id="stDept" name="department_id" class="form-select-portal">
                <?php foreach ($departments as $d): ?>
                  <option value="<?= (int) $d['id'] ?>"><?= e($d['code']) ?> — <?= e($d['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
        </div>
        <div class="form-group-portal">
          <label class="form-label-portal" for="stName">Full Name *</label>
          <input type="text" id="stName" name="full_name" class="form-control-portal" required>
        </div>
        <div class="form-group-portal">
          <label class="form-label-portal" for="stEmail">Official Email *</label>
          <input type="email" id="stEmail" name="email" class="form-control-portal" required>
        </div>
        <div class="row g-2">
          <div class="col-sm-6">
            <div class="form-group-portal">
              <label class="form-label-portal" for="stDesig">Designation *</label>
              <input type="text" id="stDesig" name="designation" class="form-control-portal" placeholder="Assistant Professor" required>
            </div>
          </div>
          <div class="col-sm-6">
            <div class="form-group-portal">
              <label class="form-label-portal" for="stPw">Temp Password *</label>
              <input type="password" id="stPw" name="password" class="form-control-portal" placeholder="Min 8 chars, mixed" required>
            </div>
          </div>
        </div>
        <button type="submit" id="stCreateBtn" class="btn-portal btn-portal-primary w-100">Create Staff Account</button>
      </form>
    </section>
  </div>

  <div class="col-lg-7">
    <section class="portal-card h-100">
      <div class="portal-card-header"><h2 class="portal-card-title">Assign Subject to Teacher</h2></div>
      <form id="assignSubjectForm" class="mb-4" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="assign_subject">
        <div class="row g-2">
          <div class="col-sm-6">
            <label class="form-label-portal small mb-1" for="asTch">Teacher *</label>
            <select id="asTch" name="teacher_id" class="form-select-portal">
              <?php foreach ($teachers as $t): ?>
                <option value="<?= (int) $t['id'] ?>"><?= e($t['full_name']) ?> (<?= e($t['dept_code']) ?>)</option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-sm-6">
            <label class="form-label-portal small mb-1" for="asCourse">Course *</label>
            <select id="asCourse" name="course_id" class="form-select-portal">
              <?php foreach ($courses as $c): ?>
                <option value="<?= (int) $c['id'] ?>"><?= e($c['code']) ?> — <?= e($c['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-sm-3">
            <label class="form-label-portal small mb-1" for="asSem">Sem *</label>
            <input type="number" id="asSem" name="semester" min="1" max="8" value="1" class="form-control-portal" required>
          </div>
          <div class="col-sm-4">
            <label class="form-label-portal small mb-1" for="asCode">Subject Code *</label>
            <input type="text" id="asCode" name="subject_code" class="form-control-portal" placeholder="CS104" required>
          </div>
          <div class="col-sm-5">
            <label class="form-label-portal small mb-1" for="asName">Subject Name *</label>
            <input type="text" id="asName" name="subject_name" class="form-control-portal" placeholder="Operating Systems" required>
          </div>
        </div>
        <button type="submit" id="asSaveBtn" class="btn-portal btn-portal-teal btn-sm-portal mt-3">Assign Subject</button>
      </form>

      <h3 class="fs-6 fw-semibold mb-2">Management Leadership</h3>
      <div class="portal-table-wrap">
        <table class="portal-table portal-table-responsive">
          <thead><tr><th>Name</th><th>Designation</th><th>Status</th><th></th></tr></thead>
          <tbody>
            <?php foreach ($mgmtUsers as $m): ?>
              <?php $act = (int) $m['is_active'] === 1; ?>
              <tr>
                <td data-label="Name"><strong><?= e($m['full_name']) ?></strong><div class="small text-muted"><?= e($m['email']) ?></div></td>
                <td data-label="Designation"><?= e($m['designation']) ?></td>
                <td data-label="Status"><span class="status-badge <?= $act ? 'badge-success' : 'badge-danger' ?>"><?= $act ? 'Active' : 'Disabled' ?></span></td>
                <td data-label="Action">
                  <button type="button" class="btn-portal btn-portal-outline btn-sm-portal toggle-staff-btn"
                          data-uid="<?= (int) $m['user_id'] ?>" data-next="<?= $act ? '0' : '1' ?>">
                    <?= $act ? 'Disable' : 'Enable' ?>
                  </button>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </section>
  </div>
</div>

<section class="portal-card">
  <div class="portal-card-header"><h2 class="portal-card-title">Faculty Directory &amp; Subject Allocations</h2></div>
  <div class="portal-table-wrap">
    <table class="portal-table portal-table-responsive">
      <thead><tr><th>Faculty</th><th>Emp Code</th><th>Dept</th><th>Assigned Subjects</th><th>Status</th><th>Action</th></tr></thead>
      <tbody>
        <?php foreach ($teachers as $t): ?>
          <?php $act = (int) $t['is_active'] === 1; ?>
          <tr>
            <td data-label="Faculty"><strong><?= e($t['full_name']) ?></strong><div class="small text-muted"><?= e($t['email']) ?></div></td>
            <td data-label="Emp Code"><?= e($t['employee_code']) ?></td>
            <td data-label="Dept"><?= e($t['dept_code']) ?></td>
            <td data-label="Assigned Subjects" class="small"><?= e($t['assigned_subjects'] ?: 'None assigned') ?></td>
            <td data-label="Status"><span class="status-badge <?= $act ? 'badge-success' : 'badge-danger' ?>"><?= $act ? 'Active' : 'Disabled' ?></span></td>
            <td data-label="Action">
              <button type="button" class="btn-portal btn-portal-outline btn-sm-portal toggle-staff-btn"
                      data-uid="<?= (int) $t['user_id'] ?>" data-next="<?= $act ? '0' : '1' ?>">
                <?= $act ? 'Disable' : 'Enable' ?>
              </button>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>

<?php require __DIR__ . '/../layout/footer.php'; ?>
<script>
$(function () {
  $('#stRole').on('change', function () {
    $('#stDeptWrap').toggleClass('d-none', $(this).val() !== 'teacher');
  });

  $('#createStaffForm').on('submit', function (e) {
    e.preventDefault();
    PortalUI.ajaxPost('api/admin_staff_save.php', $(this).serialize(), $('#stCreateBtn'), 'Creating...')
      .done(function (res) {
        if (res && res.success) {
          PortalUI.showToast(res.message, 'success');
          setTimeout(function () { window.location.reload(); }, 600);
        }
      })
      .fail(function (xhr) {
        var json = xhr.responseJSON || {};
        PortalUI.showToast(json.message || 'Could not create staff account.', 'danger');
      });
  });

  $('#assignSubjectForm').on('submit', function (e) {
    e.preventDefault();
    PortalUI.ajaxPost('api/admin_staff_save.php', $(this).serialize(), $('#asSaveBtn'), 'Assigning...')
      .done(function (res) {
        if (res && res.success) {
          PortalUI.showToast(res.message, 'success');
          setTimeout(function () { window.location.reload(); }, 600);
        }
      })
      .fail(function (xhr) {
        var json = xhr.responseJSON || {};
        PortalUI.showToast(json.message || 'Could not assign subject.', 'danger');
      });
  });

  $(document).on('click', '.toggle-staff-btn', function () {
    var $b = $(this);
    PortalUI.ajaxPost('api/admin_staff_save.php', { action: 'toggle_user', user_id: $b.data('uid'), is_active: $b.data('next') }, $b, '...')
      .done(function (res) {
        if (res && res.success) {
          PortalUI.showToast(res.message, 'success');
          setTimeout(function () { window.location.reload(); }, 500);
        }
      });
  });
});
</script>
