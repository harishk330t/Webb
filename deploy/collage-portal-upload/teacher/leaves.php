<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/student_queries.php';

require_teacher();

$pdo = get_db();
$teacherId = (int) current_teacher_id();

$cStmt = $pdo->prepare('SELECT DISTINCT course_id FROM teacher_subjects WHERE teacher_id = ?');
$cStmt->execute([$teacherId]);
$courseIds = array_map('intval', $cStmt->fetchAll(PDO::FETCH_COLUMN));

$leaves = [];
if ($courseIds) {
    $in = implode(',', array_fill(0, count($courseIds), '?'));
    $stmt = $pdo->prepare(
        "SELECT la.*, s.first_name, s.last_name, s.register_no, c.code AS course_code
         FROM leave_applications la
         INNER JOIN students s ON s.id = la.student_id
         INNER JOIN courses c ON c.id = s.course_id
         WHERE s.course_id IN ($in)
         ORDER BY FIELD(la.status, 'Pending', 'Approved', 'Rejected', 'Cancelled'), la.start_date DESC"
    );
    $stmt->execute($courseIds);
    $leaves = $stmt->fetchAll();
}

$pageTitle = 'Student Leave Roster';
$activeNav = 'teacher_leaves';
$portalMode = 'teacher';
$breadcrumbs = [
    ['label' => 'Teacher Portal', 'url' => app_url('teacher/dashboard.php')],
    ['label' => 'Student Leaves', 'url' => null],
];
require __DIR__ . '/../layout/header.php';
?>

<div class="page-header">
  <div>
    <h1 class="page-title">Student Leave Roster</h1>
    <p class="page-subtitle">View approved and pending student leave requests across courses you teach.</p>
  </div>
</div>

<section class="portal-card">
  <?php if (!$leaves): ?>
    <div class="empty-state">
      <i class="bi bi-calendar2-check"></i>
      <div class="fw-semibold">No Leave Applications for Your Courses</div>
      <div class="small text-muted">Student leave requests in your assigned courses will appear here.</div>
    </div>
  <?php else: ?>
    <div class="portal-table-wrap">
      <table class="portal-table portal-table-responsive">
        <thead><tr><th>Ref No.</th><th>Student</th><th>Course</th><th>Type &amp; Period</th><th>Reason</th><th>Status</th><th>Faculty Action</th></tr></thead>
        <tbody>
          <?php foreach ($leaves as $lv): ?>
            <tr>
              <td data-label="Ref No."><strong><?= e($lv['leave_ref_no']) ?></strong></td>
              <td data-label="Student">
                <div class="fw-semibold"><?= e(trim($lv['first_name'] . ' ' . $lv['last_name'])) ?></div>
                <div class="small text-muted"><?= e($lv['register_no'] ?: 'Pending') ?></div>
              </td>
              <td data-label="Course"><?= e($lv['course_code']) ?></td>
              <td data-label="Period">
                <div><?= e($lv['leave_type']) ?> (<?= (int) $lv['total_days'] ?>d)</div>
                <div class="small text-muted"><?= e(format_date($lv['start_date'])) ?> &ndash; <?= e(format_date($lv['end_date'])) ?></div>
              </td>
              <td data-label="Reason" class="small">
                <?= e($lv['reason']) ?>
                <?php if (!empty($lv['admin_remarks'])): ?>
                  <div class="text-muted mt-1"><em>Note: <?= e($lv['admin_remarks']) ?></em></div>
                <?php endif; ?>
              </td>
              <td data-label="Status"><?= render_badge_html($lv['status']) ?></td>
              <td data-label="Faculty Action">
                <?php if ($lv['status'] === 'Pending'): ?>
                  <div class="d-flex gap-1">
                    <button type="button" class="btn-portal btn-portal-primary btn-sm-portal tch-leave-btn" data-id="<?= (int) $lv['id'] ?>" data-decision="Approved">Approve</button>
                    <button type="button" class="btn-portal btn-portal-outline btn-sm-portal tch-leave-btn" data-id="<?= (int) $lv['id'] ?>" data-decision="Rejected">Reject</button>
                  </div>
                <?php else: ?>
                  <span class="small text-muted">Reviewed</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<?= csrf_field() ?>
<?php require __DIR__ . '/../layout/footer.php'; ?>
<script>
$(function () {
  var csrfToken = $('input[name="csrf_token"]').first().val();
  $(document).on('click', '.tch-leave-btn', function () {
    var $btn = $(this);
    PortalUI.ajaxPost('api/teacher_leave_action.php', {
      leave_id: $btn.data('id'),
      decision: $btn.data('decision'),
      csrf_token: csrfToken
    }, $btn, 'Saving...')
      .done(function (res) {
        if (res && res.success) {
          PortalUI.showToast(res.message, 'success');
          setTimeout(function () { window.location.reload(); }, 450);
        }
      })
      .fail(function (xhr) {
        var json = xhr.responseJSON || {};
        PortalUI.showToast(json.message || 'Unable to update leave status.', 'danger');
      });
  });
});
</script>
