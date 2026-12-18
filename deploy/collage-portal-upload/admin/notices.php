<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/validators.php';

require_admin();

$pdo = get_db();
$notices = $pdo->query(
    'SELECT cn.*, au.full_name AS author_name
     FROM campus_notices cn
     LEFT JOIN admin_users au ON au.id = cn.published_by
     ORDER BY cn.is_pinned DESC, cn.created_at DESC'
)->fetchAll();

$pageTitle = 'Manage Campus Notices';
$activeNav = 'admin_notices';
$portalMode = 'admin';
$breadcrumbs = [
    ['label' => 'Admin Panel', 'url' => app_url('admin/dashboard.php')],
    ['label' => 'Notice Board', 'url' => null],
];
require __DIR__ . '/../layout/header.php';
?>

<div class="page-header">
  <div>
    <h1 class="page-title">Campus Notice Board Manager</h1>
    <p class="page-subtitle">Publish announcements, pin critical circulars, and broadcast urgent alerts to students.</p>
  </div>
</div>

<div class="row g-4">
  <div class="col-lg-5">
    <section class="portal-card">
      <div class="portal-card-header">
        <h2 class="portal-card-title">Publish New Notice</h2>
      </div>
      <div id="noticeSummaryError" class="form-error-summary" role="alert"></div>
      <form id="publishNoticeForm" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="create">
        <div class="form-group-portal">
          <label class="form-label-portal" for="ntTitle">Notice Title <span class="required-star">*</span></label>
          <input type="text" id="ntTitle" name="title" class="form-control-portal" data-rules="required|minlen:4" data-label="Notice title" required>
          <div id="ntTitle_error" class="field-error"></div>
        </div>
        <div class="row g-2">
          <div class="col-sm-6">
            <div class="form-group-portal">
              <label class="form-label-portal" for="ntCategory">Category</label>
              <select id="ntCategory" name="category" class="form-select-portal">
                <option value="Academic">Academic</option>
                <option value="Exam">Exam</option>
                <option value="Scholarship">Scholarship</option>
                <option value="Event">Event</option>
                <option value="Urgent">Urgent (Notifies Students)</option>
              </select>
            </div>
          </div>
          <div class="col-sm-6">
            <div class="form-group-portal">
              <label class="form-label-portal" for="ntAudience">Audience</label>
              <select id="ntAudience" name="audience" class="form-select-portal">
                <option value="All Students">All Students</option>
                <option value="Approved Only">Approved Only</option>
              </select>
            </div>
          </div>
        </div>
        <div class="form-group-portal">
          <label class="form-label-portal" for="ntBody">Circular Message <span class="required-star">*</span></label>
          <textarea id="ntBody" name="body" rows="4" class="form-control-portal" data-rules="required|minlen:10" data-label="Notice message" required></textarea>
          <div id="ntBody_error" class="field-error"></div>
        </div>
        <div class="form-check mb-3">
          <input class="form-check-input" type="checkbox" value="1" id="ntPin" name="is_pinned">
          <label class="form-check-label small" for="ntPin">Pin this notice to the top of the board</label>
        </div>
        <button type="submit" id="publishNoticeBtn" class="btn-portal btn-portal-primary w-100">
          <i class="bi bi-megaphone"></i> Publish Notice
        </button>
      </form>
    </section>
  </div>

  <div class="col-lg-7">
    <section class="portal-card h-100">
      <div class="portal-card-header">
        <h2 class="portal-card-title">Published Notices</h2>
      </div>
      <?php if (!$notices): ?>
        <div class="empty-state">
          <i class="bi bi-megaphone"></i>
          <div>No notices published yet.</div>
        </div>
      <?php else: ?>
        <div class="d-flex flex-column gap-3">
          <?php foreach ($notices as $n): ?>
            <div class="p-3 rounded-3 border bg-light" data-notice-card="<?= (int) $n['id'] ?>">
              <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                <div>
                  <span class="status-badge badge-info me-1"><?= e($n['category']) ?></span>
                  <?php if ((int) $n['is_pinned'] === 1): ?>
                    <span class="status-badge badge-warning me-1">Pinned</span>
                  <?php endif; ?>
                  <strong class="small"><?= e($n['title']) ?></strong>
                </div>
                <div class="d-flex gap-1 flex-shrink-0">
                  <button type="button" class="btn-portal btn-portal-outline btn-sm-portal toggle-pin-btn"
                          data-id="<?= (int) $n['id'] ?>" data-pin="<?= (int) $n['is_pinned'] === 1 ? '0' : '1' ?>">
                    <i class="bi bi-pin-angle"></i>
                  </button>
                  <button type="button" class="btn-portal btn-portal-outline btn-sm-portal text-danger delete-notice-btn"
                          data-id="<?= (int) $n['id'] ?>">
                    <i class="bi bi-trash"></i>
                  </button>
                </div>
              </div>
              <div class="small text-secondary mb-1"><?= e($n['body']) ?></div>
              <div class="text-muted" style="font-size:11px;"><?= e($n['audience']) ?> &bull; <?= e(format_datetime($n['created_at'])) ?></div>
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
  var form = document.getElementById('publishNoticeForm');
  var summary = document.getElementById('noticeSummaryError');
  PortalValidators.attachValidation(form);

  $('#publishNoticeForm').on('submit', function (e) {
    e.preventDefault();
    if (!PortalValidators.validateContainer(form, summary)) return;
    PortalUI.ajaxPost('api/admin_notice_save.php', $(this).serialize(), $('#publishNoticeBtn'), 'Publishing...')
      .done(function (res) {
        if (res && res.success) {
          PortalUI.showToast(res.message, 'success');
          setTimeout(function () { window.location.reload(); }, 600);
        }
      })
      .fail(function (xhr) {
        var json = xhr.responseJSON || {};
        PortalValidators.showServerErrors(form, json.data && json.data.errors, summary, json.message || 'Publish failed.');
      });
  });

  $(document).on('click', '.toggle-pin-btn', function () {
    var $b = $(this);
    PortalUI.ajaxPost('api/admin_notice_save.php', { action: 'toggle_pin', notice_id: $b.data('id'), is_pinned: $b.data('pin') }, $b, '...')
      .done(function (res) {
        if (res && res.success) {
          PortalUI.showToast(res.message, 'success');
          setTimeout(function () { window.location.reload(); }, 500);
        }
      });
  });

  $(document).on('click', '.delete-notice-btn', function () {
    var $b = $(this);
    var id = $b.data('id');
    PortalUI.confirmAction({
      title: 'Delete Notice',
      message: 'Remove this notice from the campus notice board?',
      confirmText: 'Delete',
      confirmClass: 'btn-portal-danger',
      onConfirm: function () {
        PortalUI.ajaxPost('api/admin_notice_save.php', { action: 'delete', notice_id: id }, $b, '...')
          .done(function (res) {
            if (res && res.success) {
              PortalUI.showToast(res.message, 'success');
              $('[data-notice-card="' + id + '"]').fadeOut(200, function () { $(this).remove(); });
            }
          });
      }
    });
  });
});
</script>
