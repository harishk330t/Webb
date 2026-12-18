<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

require_management();

$pdo = get_db();
$notices = $pdo->query(
    'SELECT cn.*, COALESCE(au.full_name, "Management Office") AS author_name
     FROM campus_notices cn
     LEFT JOIN admin_users au ON au.id = cn.published_by
     ORDER BY cn.is_pinned DESC, cn.created_at DESC'
)->fetchAll();

$pageTitle = 'Executive Circulars';
$activeNav = 'mgmt_notices';
$portalMode = 'management';
$breadcrumbs = [
    ['label' => 'Management Portal', 'url' => app_url('management/dashboard.php')],
    ['label' => 'Executive Circulars', 'url' => null],
];
require __DIR__ . '/../layout/header.php';
?>

<div class="page-header">
  <div>
    <h1 class="page-title">Executive Circulars &amp; Policy Notices</h1>
    <p class="page-subtitle">Publish institutional circulars, scholarship announcements, and urgent campus notices.</p>
  </div>
</div>

<div class="row g-4">
  <div class="col-lg-5">
    <section class="portal-card">
      <div class="portal-card-header"><h2 class="portal-card-title">Issue Circular</h2></div>
      <form id="mgmtNoticeForm" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="create">
        <div class="form-group-portal">
          <label class="form-label-portal" for="mgNtTitle">Title *</label>
          <input type="text" id="mgNtTitle" name="title" class="form-control-portal" required>
        </div>
        <div class="row g-2">
          <div class="col-sm-6">
            <div class="form-group-portal">
              <label class="form-label-portal" for="mgNtCat">Category</label>
              <select id="mgNtCat" name="category" class="form-select-portal">
                <option value="Academic">Academic</option>
                <option value="Scholarship">Scholarship</option>
                <option value="Exam">Exam</option>
                <option value="Event">Event</option>
                <option value="Urgent">Urgent (Notifies Students)</option>
              </select>
            </div>
          </div>
          <div class="col-sm-6">
            <div class="form-group-portal">
              <label class="form-label-portal" for="mgNtAud">Audience</label>
              <select id="mgNtAud" name="audience" class="form-select-portal">
                <option value="All Students">All Students</option>
                <option value="Approved Only">Approved Only</option>
              </select>
            </div>
          </div>
        </div>
        <div class="form-group-portal">
          <label class="form-label-portal" for="mgNtBody">Circular Text *</label>
          <textarea id="mgNtBody" name="body" rows="4" class="form-control-portal" required></textarea>
        </div>
        <div class="form-check mb-3">
          <input class="form-check-input" type="checkbox" value="1" id="mgNtPin" name="is_pinned">
          <label class="form-check-label small" for="mgNtPin">Pin to top of Notice Board</label>
        </div>
        <button type="submit" id="mgNtBtn" class="btn-portal btn-portal-primary w-100">Publish Circular</button>
      </form>
    </section>
  </div>

  <div class="col-lg-7">
    <section class="portal-card h-100">
      <div class="portal-card-header"><h2 class="portal-card-title">Active Campus Notices</h2></div>
      <?php if (!$notices): ?>
        <div class="small text-muted">No notices published yet.</div>
      <?php else: ?>
        <div class="d-flex flex-column gap-3">
          <?php foreach ($notices as $n): ?>
            <div class="p-3 rounded-3 border bg-light" data-mg-notice="<?= (int) $n['id'] ?>">
              <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                <div>
                  <span class="status-badge badge-info me-1"><?= e($n['category']) ?></span>
                  <strong class="small"><?= e($n['title']) ?></strong>
                </div>
                <button type="button" class="btn-portal btn-portal-outline btn-sm-portal text-danger del-mg-notice" data-id="<?= (int) $n['id'] ?>">
                  <i class="bi bi-trash"></i>
                </button>
              </div>
              <div class="small text-secondary mb-1"><?= e($n['body']) ?></div>
              <div class="text-muted" style="font-size:11px;">Issued by <?= e($n['author_name']) ?> &bull; <?= e(format_datetime($n['created_at'])) ?></div>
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
  $('#mgmtNoticeForm').on('submit', function (e) {
    e.preventDefault();
    PortalUI.ajaxPost('api/management_notice_save.php', $(this).serialize(), $('#mgNtBtn'), 'Publishing...')
      .done(function (res) {
        if (res && res.success) {
          PortalUI.showToast(res.message, 'success');
          setTimeout(function () { window.location.reload(); }, 600);
        }
      })
      .fail(function (xhr) {
        var json = xhr.responseJSON || {};
        PortalUI.showToast(json.message || 'Could not publish circular.', 'danger');
      });
  });

  $(document).on('click', '.del-mg-notice', function () {
    var $b = $(this);
    var id = $b.data('id');
    PortalUI.ajaxPost('api/management_notice_save.php', { action: 'delete', notice_id: id }, $b, '...')
      .done(function (res) {
        if (res && res.success) {
          PortalUI.showToast(res.message, 'success');
          $('[data-mg-notice="' + id + '"]').fadeOut(200, function () { $(this).remove(); });
        }
      });
  });
});
</script>
