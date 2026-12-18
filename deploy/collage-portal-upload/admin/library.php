<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/validators.php';

require_admin();

$pdo = get_db();
$books = $pdo->query('SELECT * FROM library_books ORDER BY title ASC')->fetchAll();
$issues = $pdo->query(
    'SELECT li.*, lb.title, s.first_name, s.last_name, s.register_no
     FROM library_issues li
     INNER JOIN library_books lb ON lb.id = li.book_id
     INNER JOIN students s ON s.id = li.student_id
     ORDER BY FIELD(li.status, "Overdue", "Issued", "Returned"), li.issued_at DESC'
)->fetchAll();

$pageTitle = 'Library Catalog & Issues';
$activeNav = 'admin_library';
$portalMode = 'admin';
$breadcrumbs = [
    ['label' => 'Admin Panel', 'url' => app_url('admin/dashboard.php')],
    ['label' => 'Library Management', 'url' => null],
];
require __DIR__ . '/../layout/header.php';
?>

<div class="page-header">
  <div>
    <h1 class="page-title">Campus Library Management</h1>
    <p class="page-subtitle">Add catalog titles, monitor active student borrowings, and record returns.</p>
  </div>
</div>

<div class="row g-4">
  <div class="col-lg-5">
    <section class="portal-card">
      <div class="portal-card-header">
        <h2 class="portal-card-title">Add Book to Catalog</h2>
      </div>
      <div id="libSummaryError" class="form-error-summary" role="alert"></div>
      <form id="adminAddBookForm" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="add_book">
        <div class="form-group-portal">
          <label class="form-label-portal" for="bkTitle">Book Title <span class="required-star">*</span></label>
          <input type="text" id="bkTitle" name="title" class="form-control-portal" data-rules="required|minlen:2" data-label="Book title" required>
          <div id="bkTitle_error" class="field-error"></div>
        </div>
        <div class="row g-2">
          <div class="col-sm-6">
            <div class="form-group-portal">
              <label class="form-label-portal" for="bkAuthor">Author <span class="required-star">*</span></label>
              <input type="text" id="bkAuthor" name="author" class="form-control-portal" data-rules="required|minlen:2" data-label="Author" required>
              <div id="bkAuthor_error" class="field-error"></div>
            </div>
          </div>
          <div class="col-sm-6">
            <div class="form-group-portal">
              <label class="form-label-portal" for="bkIsbn">ISBN <span class="required-star">*</span></label>
              <input type="text" id="bkIsbn" name="isbn" class="form-control-portal" data-rules="required|minlen:4" data-label="ISBN" required>
              <div id="bkIsbn_error" class="field-error"></div>
            </div>
          </div>
          <div class="col-sm-6">
            <div class="form-group-portal">
              <label class="form-label-portal" for="bkCat">Category <span class="required-star">*</span></label>
              <input type="text" id="bkCat" name="category" class="form-control-portal" placeholder="Computer Science" data-rules="required|minlen:2" data-label="Category" required>
              <div id="bkCat_error" class="field-error"></div>
            </div>
          </div>
          <div class="col-sm-3">
            <div class="form-group-portal">
              <label class="form-label-portal" for="bkCopies">Copies</label>
              <input type="number" id="bkCopies" name="total_copies" min="1" max="200" value="3" class="form-control-portal" required>
            </div>
          </div>
          <div class="col-sm-3">
            <div class="form-group-portal">
              <label class="form-label-portal" for="bkShelf">Shelf</label>
              <input type="text" id="bkShelf" name="shelf_location" value="CS-R1-05" class="form-control-portal">
            </div>
          </div>
        </div>
        <button type="submit" id="bkSaveBtn" class="btn-portal btn-portal-primary w-100">
          <i class="bi bi-journal-plus"></i> Add to Catalog
        </button>
      </form>
    </section>
  </div>

  <div class="col-lg-7">
    <section class="portal-card mb-4">
      <div class="portal-card-header">
        <h2 class="portal-card-title">Active &amp; Recent Circulation</h2>
      </div>
      <?php if (!$issues): ?>
        <div class="small text-muted">No books borrowed yet.</div>
      <?php else: ?>
        <div class="portal-table-wrap">
          <table class="portal-table portal-table-responsive">
            <thead><tr><th>Student</th><th>Book</th><th>Due</th><th>Status</th><th></th></tr></thead>
            <tbody>
              <?php foreach ($issues as $iss): ?>
                <tr>
                  <td data-label="Student">
                    <div><?= e(trim($iss['first_name'] . ' ' . $iss['last_name'])) ?></div>
                    <div class="small text-muted"><?= e($iss['register_no'] ?: 'Pending') ?></div>
                  </td>
                  <td data-label="Book"><?= e($iss['title']) ?></td>
                  <td data-label="Due"><?= e(format_date($iss['due_date'])) ?></td>
                  <td data-label="Status"><span class="status-badge <?= $iss['status'] === 'Returned' ? 'badge-neutral' : 'badge-info' ?>"><?= e($iss['status']) ?></span></td>
                  <td data-label="Action">
                    <?php if ($iss['status'] !== 'Returned'): ?>
                      <button type="button" class="btn-portal btn-portal-outline btn-sm-portal adm-return-btn" data-id="<?= (int) $iss['id'] ?>">Mark Returned</button>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </section>

    <section class="portal-card">
      <div class="portal-card-header">
        <h2 class="portal-card-title">Catalog Inventory (<?= count($books) ?> Titles)</h2>
      </div>
      <div class="portal-table-wrap">
        <table class="portal-table portal-table-responsive">
          <thead><tr><th>Title</th><th>Shelf</th><th>Available</th></tr></thead>
          <tbody>
            <?php foreach ($books as $bk): ?>
              <tr>
                <td data-label="Title"><strong><?= e($bk['title']) ?></strong><div class="small text-muted"><?= e($bk['author']) ?></div></td>
                <td data-label="Shelf"><?= e($bk['shelf_location']) ?></td>
                <td data-label="Available"><?= (int) $bk['available_copies'] ?> / <?= (int) $bk['total_copies'] ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </section>
  </div>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
<script>
$(function () {
  var form = document.getElementById('adminAddBookForm');
  var summary = document.getElementById('libSummaryError');
  PortalValidators.attachValidation(form);

  $('#adminAddBookForm').on('submit', function (e) {
    e.preventDefault();
    if (!PortalValidators.validateContainer(form, summary)) return;
    PortalUI.ajaxPost('api/library_action.php', $(this).serialize(), $('#bkSaveBtn'), 'Adding...')
      .done(function (res) {
        if (res && res.success) {
          PortalUI.showToast(res.message, 'success');
          setTimeout(function () { window.location.reload(); }, 600);
        }
      })
      .fail(function (xhr) {
        var json = xhr.responseJSON || {};
        PortalValidators.showServerErrors(form, json.data && json.data.errors, summary, json.message || 'Could not add book.');
      });
  });

  $(document).on('click', '.adm-return-btn', function () {
    var $b = $(this);
    PortalUI.ajaxPost('api/library_action.php', { action: 'admin_return', issue_id: $b.data('id') }, $b, '...')
      .done(function (res) {
        if (res && res.success) {
          PortalUI.showToast(res.message, 'success');
          setTimeout(function () { window.location.reload(); }, 500);
        }
      });
  });
});
</script>
