<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/validators.php';

require_admin();

$pdo = get_db();
$filterStatus = clean_input($_GET['status'] ?? '');
$where = ['1=1'];
$params = [];
if (in_array($filterStatus, ['Open', 'In Progress', 'Resolved', 'Closed'], true)) {
    $where[] = 'st.status = ?';
    $params[] = $filterStatus;
}

$sql = 'SELECT st.*, s.first_name, s.last_name, s.register_no, u.email
        FROM support_tickets st
        INNER JOIN students s ON s.id = st.student_id
        INNER JOIN users u ON u.id = s.user_id
        WHERE ' . implode(' AND ', $where) . '
        ORDER BY FIELD(st.status, "Open", "In Progress", "Resolved", "Closed"), st.created_at DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$tickets = $stmt->fetchAll();

$statusBadgeMap = [
    'Open'        => 'badge-info',
    'In Progress' => 'badge-warning',
    'Resolved'    => 'badge-success',
    'Closed'      => 'badge-neutral',
];

$pageTitle = 'Student Helpdesk Queue';
$activeNav = 'admin_helpdesk';
$portalMode = 'admin';
$breadcrumbs = [
    ['label' => 'Admin Panel', 'url' => app_url('admin/dashboard.php')],
    ['label' => 'Helpdesk Queue', 'url' => null],
];
require __DIR__ . '/../layout/header.php';
?>

<div class="page-header">
  <div>
    <h1 class="page-title">Student Helpdesk &amp; Requests</h1>
    <p class="page-subtitle">Respond to student queries, Bonafide certificate requests, and technical support tickets.</p>
  </div>
</div>

<section class="portal-card">
  <form method="get" class="row g-2 mb-4 align-items-end">
    <div class="col-md-5">
      <label class="form-label-portal small mb-1" for="admTktStatus">Filter by Status</label>
      <select id="admTktStatus" name="status" class="form-select-portal">
        <option value="">All Statuses</option>
        <?php foreach (['Open', 'In Progress', 'Resolved', 'Closed'] as $st): ?>
          <option value="<?= e($st) ?>" <?= $filterStatus === $st ? 'selected' : '' ?>><?= e($st) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-3 d-flex gap-2">
      <button type="submit" class="btn-portal btn-portal-primary w-100" style="min-height:44px;">Filter</button>
      <a href="<?= e(app_url('admin/helpdesk.php')) ?>" class="btn-portal btn-portal-outline" style="min-height:44px;">Reset</a>
    </div>
  </form>

  <?php if (!$tickets): ?>
    <div class="empty-state">
      <i class="bi bi-life-preserver"></i>
      <div class="fw-semibold">No support tickets found</div>
    </div>
  <?php else: ?>
    <div class="portal-table-wrap">
      <table class="portal-table portal-table-responsive">
        <thead>
          <tr>
            <th>Ticket No.</th>
            <th>Student</th>
            <th>Category &amp; Subject</th>
            <th>Status</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($tickets as $t): ?>
            <tr data-adm-tkt-row="<?= (int) $t['id'] ?>">
              <td data-label="Ticket No.">
                <strong><?= e($t['ticket_no']) ?></strong>
                <div class="small text-muted"><?= e(format_date($t['created_at'])) ?></div>
              </td>
              <td data-label="Student">
                <div><?= e(trim($t['first_name'] . ' ' . $t['last_name'])) ?></div>
                <div class="small text-muted"><?= e($t['register_no'] ?: $t['email']) ?></div>
              </td>
              <td data-label="Subject">
                <span class="badge bg-light text-dark border mb-1"><?= e($t['category']) ?></span>
                <div class="small fw-semibold"><?= e($t['subject']) ?></div>
              </td>
              <td data-label="Status" class="adm-tkt-status">
                <span class="status-badge <?= e($statusBadgeMap[$t['status']] ?? 'badge-neutral') ?>"><?= e($t['status']) ?></span>
              </td>
              <td data-label="Action">
                <button type="button"
                        class="btn-portal btn-portal-primary btn-sm-portal open-tkt-modal"
                        data-id="<?= (int) $t['id'] ?>"
                        data-no="<?= e($t['ticket_no']) ?>"
                        data-student="<?= e(trim($t['first_name'] . ' ' . $t['last_name'])) ?>"
                        data-subject="<?= e($t['subject']) ?>"
                        data-desc="<?= e($t['description']) ?>"
                        data-status="<?= e($t['status']) ?>"
                        data-reply="<?= e($t['admin_reply'] ?? '') ?>">
                  Respond
                </button>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<div class="modal fade" id="adminTktModal" tabindex="-1" aria-labelledby="adminTktTitle" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content border-0 shadow-lg" style="border-radius:12px;">
      <div class="modal-header border-bottom">
        <h2 class="modal-title fs-6 fw-semibold" id="adminTktTitle">Update Ticket</h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <form id="adminTktForm">
        <div class="modal-body">
          <input type="hidden" id="revTktId" name="ticket_id">
          <div class="p-3 rounded bg-light border small mb-3">
            <div><span class="text-muted">Student:</span> <strong id="revTktStu"></strong></div>
            <div class="mt-1"><span class="text-muted">Subject:</span> <strong id="revTktSub"></strong></div>
            <div class="mt-2 text-secondary" id="revTktDesc"></div>
          </div>
          <div class="form-group-portal">
            <label class="form-label-portal" for="revTktStatus">Status <span class="required-star">*</span></label>
            <select id="revTktStatus" name="status" class="form-select-portal" required>
              <option value="In Progress">In Progress</option>
              <option value="Resolved">Resolved</option>
              <option value="Closed">Closed</option>
            </select>
          </div>
          <div class="form-group-portal mb-0">
            <label class="form-label-portal" for="revTktReply">Official Response <span class="required-star">*</span></label>
            <textarea id="revTktReply" name="admin_reply" rows="3" class="form-control-portal" required></textarea>
          </div>
        </div>
        <div class="modal-footer border-top">
          <button type="button" class="btn-portal btn-portal-outline" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" id="revTktSaveBtn" class="btn-portal btn-portal-primary">Save Response</button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
<script>
$(function () {
  var modalEl = document.getElementById('adminTktModal');
  $(document).on('click', '.open-tkt-modal', function () {
    var $b = $(this);
    $('#revTktId').val($b.data('id'));
    $('#adminTktTitle').text('Respond — ' + $b.data('no'));
    $('#revTktStu').text($b.data('student'));
    $('#revTktSub').text($b.data('subject'));
    $('#revTktDesc').text($b.data('desc'));
    var st = $b.data('status');
    $('#revTktStatus').val(st === 'Open' ? 'Resolved' : st);
    $('#revTktReply').val($b.data('reply'));
    bootstrap.Modal.getOrCreateInstance(modalEl).show();
  });

  $('#adminTktForm').on('submit', function (e) {
    e.preventDefault();
    var id = $('#revTktId').val();
    PortalUI.ajaxPost('api/admin_helpdesk_action.php', $(this).serialize(), $('#revTktSaveBtn'), 'Saving...')
      .done(function (res) {
        if (res && res.success) {
          bootstrap.Modal.getInstance(modalEl).hide();
          PortalUI.showToast(res.message, 'success');
          setTimeout(function () { window.location.reload(); }, 500);
        }
      })
      .fail(function (xhr) {
        var json = xhr.responseJSON || {};
        PortalUI.showToast(json.message || 'Could not update ticket.', 'danger');
      });
  });
});
</script>
