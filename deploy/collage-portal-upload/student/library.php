<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/validators.php';
require_once __DIR__ . '/../includes/student_queries.php';

require_student();

$pdo = get_db();
$studentId = (int) current_student_id();
$userId = (int) current_user_id();

$ctx = fetch_student_context($pdo, $studentId, $userId);
$unreadCount = $ctx['unread_count'];

$q = clean_input($_GET['q'] ?? '');
$cat = clean_input($_GET['category'] ?? '');

$where = ['1=1'];
$params = [];
if ($q !== '') {
    $where[] = '(title LIKE ? OR author LIKE ? OR isbn LIKE ?)';
    $like = '%' . $q . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}
if ($cat !== '') {
    $where[] = 'category = ?';
    $params[] = $cat;
}

$bStmt = $pdo->prepare('SELECT * FROM library_books WHERE ' . implode(' AND ', $where) . ' ORDER BY title ASC');
$bStmt->execute($params);
$books = $bStmt->fetchAll();

$categories = $pdo->query('SELECT DISTINCT category FROM library_books ORDER BY category ASC')->fetchAll(PDO::FETCH_COLUMN);

$iStmt = $pdo->prepare(
    'SELECT li.*, lb.title, lb.author, lb.isbn
     FROM library_issues li
     INNER JOIN library_books lb ON lb.id = li.book_id
     WHERE li.student_id = ?
     ORDER BY FIELD(li.status, "Overdue", "Issued", "Returned"), li.due_date ASC'
);
$iStmt->execute([$studentId]);
$issues = $iStmt->fetchAll();

$pageTitle = 'Campus Library';
$activeNav = 'library';
$portalMode = 'student';
$breadcrumbs = [
    ['label' => 'Dashboard', 'url' => app_url('student/dashboard.php')],
    ['label' => 'Campus Library', 'url' => null],
];
require __DIR__ . '/../layout/header.php';
?>

<div class="page-header">
  <div>
    <h1 class="page-title">Campus Library &amp; OPAC Catalog</h1>
    <p class="page-subtitle">Search textbooks, check live shelf availability, borrow books for 14 days, and manage returns.</p>
  </div>
</div>

<div class="row g-4">
  <div class="col-lg-7">
    <section class="portal-card h-100">
      <div class="portal-card-header">
        <h2 class="portal-card-title">Search Library Catalog</h2>
      </div>

      <form method="get" class="row g-2 mb-3 align-items-end">
        <div class="col-md-5">
          <label class="form-label-portal small mb-1" for="libSearchQ">Title, Author, or ISBN</label>
          <input type="search" id="libSearchQ" name="q" class="form-control-portal" value="<?= e($q) ?>" placeholder="Algorithms, Cormen, ISBN...">
        </div>
        <div class="col-md-4">
          <label class="form-label-portal small mb-1" for="libCat">Category</label>
          <select id="libCat" name="category" class="form-select-portal">
            <option value="">All Categories</option>
            <?php foreach ($categories as $c): ?>
              <option value="<?= e((string) $c) ?>" <?= $cat === $c ? 'selected' : '' ?>><?= e((string) $c) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-3 d-flex gap-1">
          <button type="submit" class="btn-portal btn-portal-primary w-100" style="min-height:44px;">Search</button>
          <a href="<?= e(app_url('student/library.php')) ?>" class="btn-portal btn-portal-outline" style="min-height:44px;">Reset</a>
        </div>
      </form>

      <?php if (!$books): ?>
        <div class="empty-state">
          <i class="bi bi-book"></i>
          <div>No books match your search</div>
        </div>
      <?php else: ?>
        <div class="portal-table-wrap">
          <table class="portal-table portal-table-responsive">
            <thead><tr><th>Book</th><th>Shelf</th><th>Available</th><th>Action</th></tr></thead>
            <tbody>
              <?php foreach ($books as $bk): ?>
                <?php $avail = (int) $bk['available_copies']; ?>
                <tr>
                  <td data-label="Book">
                    <div class="fw-semibold"><?= e($bk['title']) ?></div>
                    <div class="small text-muted"><?= e($bk['author']) ?> &bull; <?= e($bk['category']) ?></div>
                  </td>
                  <td data-label="Shelf"><span class="small fw-medium"><?= e($bk['shelf_location']) ?></span></td>
                  <td data-label="Available">
                    <span class="status-badge <?= $avail > 0 ? 'badge-success' : 'badge-danger' ?>">
                      <?= $avail ?> / <?= (int) $bk['total_copies'] ?>
                    </span>
                  </td>
                  <td data-label="Action">
                    <button type="button"
                            class="btn-portal btn-portal-primary btn-sm-portal borrow-book-btn"
                            data-id="<?= (int) $bk['id'] ?>"
                            data-title="<?= e($bk['title']) ?>"
                            <?= $avail <= 0 ? 'disabled' : '' ?>>
                      <?= $avail > 0 ? 'Borrow' : 'Out' ?>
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

  <div class="col-lg-5">
    <section class="portal-card h-100">
      <div class="portal-card-header">
        <h2 class="portal-card-title">My Borrowed Books</h2>
      </div>
      <?php if (!$issues): ?>
        <div class="empty-state">
          <i class="bi bi-journal-bookmark"></i>
          <div class="fw-semibold">No books borrowed yet</div>
          <div class="small text-muted">Borrow any available title from the catalog (up to 4 books at a time).</div>
        </div>
      <?php else: ?>
        <div class="d-flex flex-column gap-3">
          <?php foreach ($issues as $iss): ?>
            <div class="p-3 rounded-3 border bg-light">
              <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                <strong class="small"><?= e($iss['title']) ?></strong>
                <span class="status-badge <?= $iss['status'] === 'Returned' ? 'badge-neutral' : ($iss['status'] === 'Overdue' ? 'badge-danger' : 'badge-info') ?>">
                  <?= e($iss['status']) ?>
                </span>
              </div>
              <div class="small text-muted mb-2">
                Issued: <?= e(format_date($iss['issued_at'])) ?> &bull; Due: <strong><?= e(format_date($iss['due_date'])) ?></strong>
              </div>
              <?php if ($iss['status'] !== 'Returned'): ?>
                <button type="button" class="btn-portal btn-portal-outline btn-sm-portal return-book-btn" data-id="<?= (int) $iss['id'] ?>">
                  Return Book
                </button>
              <?php else: ?>
                <div class="small text-muted">Returned <?= e(format_date($iss['returned_at'])) ?></div>
              <?php endif; ?>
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
  $(document).on('click', '.borrow-book-btn', function () {
    var $b = $(this);
    PortalUI.confirmAction({
      title: 'Borrow Library Book',
      message: 'Borrow "' + $b.data('title') + '" for 14 days?',
      confirmText: 'Borrow',
      onConfirm: function () {
        PortalUI.ajaxPost('api/library_action.php', { action: 'borrow', book_id: $b.data('id') }, $b, 'Issuing...')
          .done(function (res) {
            if (res && res.success) {
              PortalUI.showToast(res.message, 'success');
              setTimeout(function () { window.location.reload(); }, 600);
            }
          })
          .fail(function (xhr) {
            var json = xhr.responseJSON || {};
            PortalUI.showToast(json.message || 'Could not borrow book.', 'danger');
          });
      }
    });
  });

  $(document).on('click', '.return-book-btn', function () {
    var $b = $(this);
    PortalUI.ajaxPost('api/library_action.php', { action: 'return', issue_id: $b.data('id') }, $b, 'Returning...')
      .done(function (res) {
        if (res && res.success) {
          PortalUI.showToast(res.message, 'success');
          setTimeout(function () { window.location.reload(); }, 600);
        }
      })
      .fail(function (xhr) {
        var json = xhr.responseJSON || {};
        PortalUI.showToast(json.message || 'Could not return book.', 'danger');
      });
  });
});
</script>
