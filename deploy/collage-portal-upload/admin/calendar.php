<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/validators.php';

require_admin();

$pdo = get_db();
$events = $pdo->query('SELECT * FROM academic_events ORDER BY event_date ASC, start_time ASC')->fetchAll();

$pageTitle = 'Academic Calendar Manager';
$activeNav = 'admin_calendar';
$portalMode = 'admin';
$breadcrumbs = [
    ['label' => 'Admin Panel', 'url' => app_url('admin/dashboard.php')],
    ['label' => 'Calendar of Events', 'url' => null],
];
require __DIR__ . '/../layout/header.php';
?>

<div class="page-header">
  <div>
    <h1 class="page-title">Academic Calendar of Events</h1>
    <p class="page-subtitle">Schedule exams, institutional holidays, fee deadlines, and campus cultural/tech events.</p>
  </div>
</div>

<div class="row g-4">
  <div class="col-lg-5">
    <section class="portal-card">
      <div class="portal-card-header">
        <h2 class="portal-card-title">Add Calendar Event</h2>
      </div>
      <div id="calSummaryError" class="form-error-summary" role="alert"></div>
      <form id="adminCalendarForm" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="create">
        <div class="form-group-portal">
          <label class="form-label-portal" for="calTitle">Event Title <span class="required-star">*</span></label>
          <input type="text" id="calTitle" name="title" class="form-control-portal" data-rules="required|minlen:3" data-label="Event title" required>
          <div id="calTitle_error" class="field-error"></div>
        </div>
        <div class="row g-2">
          <div class="col-sm-6">
            <div class="form-group-portal">
              <label class="form-label-portal" for="calType">Event Type</label>
              <select id="calType" name="event_type" class="form-select-portal">
                <option value="Academic">Academic</option>
                <option value="Exam">Exam</option>
                <option value="Holiday">Holiday</option>
                <option value="Deadline">Deadline</option>
                <option value="Cultural / Tech">Cultural / Tech</option>
              </select>
            </div>
          </div>
          <div class="col-sm-6">
            <div class="form-group-portal">
              <label class="form-label-portal" for="calTime">Start Time (Optional)</label>
              <input type="time" id="calTime" name="start_time" class="form-control-portal">
            </div>
          </div>
        </div>
        <div class="row g-2">
          <div class="col-sm-6">
            <div class="form-group-portal">
              <label class="form-label-portal" for="calDate">Start Date <span class="required-star">*</span></label>
              <input type="date" id="calDate" name="event_date" class="form-control-portal" data-rules="required" data-label="Start date" required>
              <div id="calDate_error" class="field-error"></div>
            </div>
          </div>
          <div class="col-sm-6">
            <div class="form-group-portal">
              <label class="form-label-portal" for="calEndDate">End Date (Optional)</label>
              <input type="date" id="calEndDate" name="end_date" class="form-control-portal">
            </div>
          </div>
        </div>
        <div class="form-group-portal">
          <label class="form-label-portal" for="calVenue">Venue</label>
          <input type="text" id="calVenue" name="venue" class="form-control-portal" value="Main Campus">
        </div>
        <div class="form-group-portal">
          <label class="form-label-portal" for="calDesc">Description</label>
          <textarea id="calDesc" name="description" rows="3" class="form-control-portal"></textarea>
        </div>
        <button type="submit" id="calSaveBtn" class="btn-portal btn-portal-primary w-100">
          <i class="bi bi-calendar-plus"></i> Add Event
        </button>
      </form>
    </section>
  </div>

  <div class="col-lg-7">
    <section class="portal-card h-100">
      <div class="portal-card-header">
        <h2 class="portal-card-title">Scheduled Events</h2>
      </div>
      <?php if (!$events): ?>
        <div class="empty-state">
          <i class="bi bi-calendar-event"></i>
          <div>No calendar events scheduled yet.</div>
        </div>
      <?php else: ?>
        <div class="portal-table-wrap">
          <table class="portal-table portal-table-responsive">
            <thead><tr><th>Date</th><th>Event</th><th>Type</th><th></th></tr></thead>
            <tbody>
              <?php foreach ($events as $ev): ?>
                <tr data-event-row="<?= (int) $ev['id'] ?>">
                  <td data-label="Date">
                    <strong><?= e(format_date($ev['event_date'])) ?></strong>
                    <?php if (!empty($ev['end_date'])): ?>
                      <div class="small text-muted">to <?= e(format_date($ev['end_date'])) ?></div>
                    <?php endif; ?>
                  </td>
                  <td data-label="Event">
                    <div class="fw-semibold"><?= e($ev['title']) ?></div>
                    <div class="small text-muted"><?= e($ev['venue']) ?><?= !empty($ev['start_time']) ? ' • ' . e(substr($ev['start_time'], 0, 5)) : '' ?></div>
                  </td>
                  <td data-label="Type"><span class="status-badge badge-info"><?= e($ev['event_type']) ?></span></td>
                  <td data-label="Action">
                    <button type="button" class="btn-portal btn-portal-outline btn-sm-portal text-danger del-event-btn" data-id="<?= (int) $ev['id'] ?>">
                      <i class="bi bi-trash"></i>
                    </button>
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
  var form = document.getElementById('adminCalendarForm');
  var summary = document.getElementById('calSummaryError');
  PortalValidators.attachValidation(form);

  $('#adminCalendarForm').on('submit', function (e) {
    e.preventDefault();
    if (!PortalValidators.validateContainer(form, summary)) return;
    PortalUI.ajaxPost('api/admin_calendar_save.php', $(this).serialize(), $('#calSaveBtn'), 'Saving...')
      .done(function (res) {
        if (res && res.success) {
          PortalUI.showToast(res.message, 'success');
          setTimeout(function () { window.location.reload(); }, 500);
        }
      })
      .fail(function (xhr) {
        var json = xhr.responseJSON || {};
        PortalValidators.showServerErrors(form, json.data && json.data.errors, summary, json.message || 'Save failed.');
      });
  });

  $(document).on('click', '.del-event-btn', function () {
    var $b = $(this);
    var id = $b.data('id');
    PortalUI.ajaxPost('api/admin_calendar_save.php', { action: 'delete', event_id: id }, $b, '...')
      .done(function (res) {
        if (res && res.success) {
          PortalUI.showToast(res.message, 'success');
          $('tr[data-event-row="' + id + '"]').fadeOut(200, function () { $(this).remove(); });
        }
      });
  });
});
</script>
