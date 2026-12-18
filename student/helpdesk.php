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

$stmt = $pdo->prepare('SELECT * FROM support_tickets WHERE student_id = ? ORDER BY created_at DESC LIMIT 20');
$stmt->execute([$studentId]);
$tickets = $stmt->fetchAll();

$statusBadgeMap = [
    'Open'        => 'badge-info',
    'In Progress' => 'badge-warning',
    'Resolved'    => 'badge-success',
    'Closed'      => 'badge-neutral',
];

$pageTitle = 'Student Helpdesk';
$activeNav = 'helpdesk';
$portalMode = 'student';
$breadcrumbs = [
    ['label' => 'Dashboard', 'url' => app_url('student/dashboard.php')],
    ['label' => 'Helpdesk', 'url' => null],
];
require __DIR__ . '/../layout/header.php';
?>

<div class="page-header">
  <div>
    <h1 class="page-title">Student Helpdesk &amp; Certificate Desk</h1>
    <p class="page-subtitle">Raise support queries, request Bonafide certificates, or report fee/ID discrepancies.</p>
  </div>
</div>

<div class="row g-4">
  <div class="col-lg-5">
    <section class="portal-card">
      <div class="portal-card-header">
        <h2 class="portal-card-title">Create Support Ticket</h2>
      </div>
      <div id="ticketSummaryError" class="form-error-summary" role="alert"></div>
      <form id="ticketCreateForm" novalidate>
        <?= csrf_field() ?>
        <div class="row g-2">
          <div class="col-sm-7">
            <div class="form-group-portal">
              <label class="form-label-portal" for="tktCategory">Category <span class="required-star">*</span></label>
              <select id="tktCategory" name="category" class="form-select-portal" data-rules="required" data-label="Category" required>
                <option value="">Select category...</option>
                <option value="Bonafide Certificate">Bonafide Certificate</option>
                <option value="Fee & Receipt Query">Fee &amp; Receipt Query</option>
                <option value="ID Card / Academic">ID Card / Academic</option>
                <option value="Technical Support">Technical Support</option>
                <option value="Other">Other</option>
              </select>
              <div id="tktCategory_error" class="field-error"></div>
            </div>
          </div>
          <div class="col-sm-5">
            <div class="form-group-portal">
              <label class="form-label-portal" for="tktPriority">Priority</label>
              <select id="tktPriority" name="priority" class="form-select-portal">
                <option value="Normal">Normal</option>
                <option value="High">High</option>
              </select>
            </div>
          </div>
        </div>
        <div class="form-group-portal">
          <label class="form-label-portal" for="tktSubject">Subject <span class="required-star">*</span></label>
          <input type="text" id="tktSubject" name="subject" class="form-control-portal" data-rules="required|minlen:4" data-label="Subject" required>
          <div id="tktSubject_error" class="field-error"></div>
        </div>
        <div class="form-group-portal">
          <label class="form-label-portal" for="tktDesc">Details <span class="required-star">*</span></label>
          <textarea id="tktDesc" name="description" rows="4" class="form-control-portal" data-rules="required|minlen:10" data-label="Description" required></textarea>
          <div id="tktDesc_error" class="field-error"></div>
        </div>
        <button type="submit" id="tktSubmitBtn" class="btn-portal btn-portal-primary w-100">
          <i class="bi bi-life-preserver"></i> Submit Ticket
        </button>
      </form>
    </section>
  </div>

  <div class="col-lg-7">
    <section class="portal-card h-100">
      <div class="portal-card-header">
        <h2 class="portal-card-title">My Support Tickets</h2>
      </div>
      <?php if (!$tickets): ?>
        <div class="empty-state">
          <i class="bi bi-life-preserver"></i>
          <div class="fw-semibold">No support tickets yet</div>
          <div class="small text-muted">Need help or an official letter? Submit a ticket on the left.</div>
        </div>
      <?php else: ?>
        <div class="d-flex flex-column gap-3">
          <?php foreach ($tickets as $t): ?>
            <div class="p-3 rounded-3 border bg-light" data-ticket-row="<?= (int) $t['id'] ?>">
              <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-1">
                <div>
                  <strong class="small"><?= e($t['ticket_no']) ?></strong>
                  <span class="badge bg-secondary-subtle text-dark border ms-1"><?= e($t['category']) ?></span>
                  <?php if ($t['priority'] === 'High'): ?>
                    <span class="badge bg-danger-subtle text-danger border ms-1">High Priority</span>
                  <?php endif; ?>
                </div>
                <span class="status-badge <?= e($statusBadgeMap[$t['status']] ?? 'badge-neutral') ?> tkt-status-badge"><?= e($t['status']) ?></span>
              </div>
              <div class="fw-semibold small text-dark mb-1"><?= e($t['subject']) ?></div>
              <div class="small text-muted mb-2"><?= e($t['description']) ?></div>
              <?php if (!empty($t['admin_reply'])): ?>
                <div class="p-2 rounded bg-white border small mb-2">
                  <strong class="text-primary">Admin Response:</strong> <?= e($t['admin_reply']) ?>
                </div>
              <?php endif; ?>
              <div class="d-flex justify-content-between align-items-center">
                <span class="text-muted" style="font-size:11px;">Created <?= e(format_datetime($t['created_at'])) ?></span>
                <?php if (in_array($t['status'], ['Open', 'Resolved'], true)): ?>
                  <button type="button" class="btn-portal btn-portal-outline btn-sm-portal close-ticket-btn" data-id="<?= (int) $t['id'] ?>">
                    Close Ticket
                  </button>
                <?php endif; ?>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>
  </div>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
<script>
$(function () {
  var form = document.getElementById('ticketCreateForm');
  var summary = document.getElementById('ticketSummaryError');
  PortalValidators.attachValidation(form);

  $('#ticketCreateForm').on('submit', function (e) {
    e.preventDefault();
    if (!PortalValidators.validateContainer(form, summary)) return;
    PortalUI.ajaxPost('api/helpdesk_submit.php', $(this).serialize(), $('#tktSubmitBtn'), 'Submitting...')
      .done(function (res) {
        if (res && res.success) {
          PortalUI.showToast(res.message, 'success');
          setTimeout(function () { window.location.reload(); }, 600);
        }
      })
      .fail(function (xhr) {
        var json = xhr.responseJSON || {};
        PortalValidators.showServerErrors(form, json.data && json.data.errors, summary, json.message || 'Could not submit ticket.');
      });
  });

  $(document).on('click', '.close-ticket-btn', function () {
    var $b = $(this);
    var id = $b.data('id');
    PortalUI.ajaxPost('api/helpdesk_submit.php', { action: 'close', ticket_id: id }, $b, 'Closing...')
      .done(function (res) {
        if (res && res.success) {
          PortalUI.showToast(res.message, 'success');
          var $card = $('[data-ticket-row="' + id + '"]');
          $card.find('.tkt-status-badge').attr('class', 'status-badge badge-neutral tkt-status-badge').text('Closed');
          $b.remove();
        }
      });
  });
});
</script>
