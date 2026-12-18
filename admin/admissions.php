<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/validators.php';
require_once __DIR__ . '/../includes/student_queries.php';

require_admin();

$pdo = get_db();
$filterStatus = clean_input($_GET['status'] ?? '');
$search = clean_input($_GET['q'] ?? '');

$where = ['1=1'];
$params = [];
if (in_array($filterStatus, ['Submitted', 'Under Review', 'Approved', 'Rejected'], true)) {
    $where[] = 'a.status = ?';
    $params[] = $filterStatus;
}
if ($search !== '') {
    $where[] = '(a.application_no LIKE ? OR a.full_name LIKE ? OR a.email LIKE ?)';
    $like = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

$sql = "SELECT a.*, c.name AS course_name, c.code AS course_code, s.register_no,
               doc.id AS doc_id, doc.original_name AS doc_name
        FROM admissions a
        INNER JOIN courses c ON c.id = a.course_id
        INNER JOIN students s ON s.id = a.student_id
        LEFT JOIN admission_documents doc ON doc.admission_id = a.id AND doc.doc_type = 'Marksheet'
        WHERE " . implode(' AND ', $where) . '
        ORDER BY a.created_at DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$admissions = $stmt->fetchAll();

$pageTitle = 'Manage Admissions';
$activeNav = 'admin_admissions';
$portalMode = 'admin';
$breadcrumbs = [
    ['label' => 'Admin Panel', 'url' => app_url('admin/dashboard.php')],
    ['label' => 'Admissions', 'url' => null],
];
require __DIR__ . '/../layout/header.php';
?>

<div class="page-header">
  <div>
    <h1 class="page-title">Admission Applications</h1>
    <p class="page-subtitle">Review applicant records, move applications under review, approve (auto-generates Register No.), or reject.</p>
  </div>
  <a href="<?= e(app_url('api/admin_export.php?type=admissions')) ?>" class="btn-portal btn-portal-outline">
    <i class="bi bi-download"></i> Export CSV
  </a>
</div>

<section class="portal-card">
  <form method="get" class="row g-2 mb-4 align-items-end">
    <div class="col-md-5">
      <label class="form-label-portal small mb-1" for="admFilterQ">Search Applicant / Application No.</label>
      <input type="search" id="admFilterQ" name="q" class="form-control-portal" value="<?= e($search) ?>" placeholder="APP-2026-... or student name">
    </div>
    <div class="col-md-4">
      <label class="form-label-portal small mb-1" for="admFilterStatus">Status</label>
      <select id="admFilterStatus" name="status" class="form-select-portal">
        <option value="">All Statuses</option>
        <?php foreach (['Submitted', 'Under Review', 'Approved', 'Rejected'] as $st): ?>
          <option value="<?= e($st) ?>" <?= $filterStatus === $st ? 'selected' : '' ?>><?= e($st) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-3 d-flex gap-2">
      <button type="submit" class="btn-portal btn-portal-primary w-100" style="min-height:44px;">Filter</button>
      <a href="<?= e(app_url('admin/admissions.php')) ?>" class="btn-portal btn-portal-outline" style="min-height:44px;">Reset</a>
    </div>
  </form>

  <?php if (!$admissions): ?>
    <div class="empty-state">
      <i class="bi bi-person-check"></i>
      <div class="fw-semibold">No matching admission applications</div>
      <div class="small text-muted">Try adjusting your search or status filter.</div>
    </div>
  <?php else: ?>
    <div class="portal-table-wrap">
      <table class="portal-table portal-table-responsive">
        <thead>
          <tr>
            <th>Application No.</th>
            <th>Applicant</th>
            <th>Course</th>
            <th>Score</th>
            <th>Register No.</th>
            <th>Status</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($admissions as $a): ?>
            <tr data-adm-row="<?= (int) $a['id'] ?>">
              <td data-label="Application No.">
                <strong><?= e($a['application_no']) ?></strong>
                <div class="small text-muted"><?= e(format_date($a['created_at'])) ?></div>
              </td>
              <td data-label="Applicant">
                <div><?= e($a['full_name']) ?></div>
                <div class="small text-muted"><?= e($a['email']) ?> &bull; <?= e($a['mobile']) ?></div>
              </td>
              <td data-label="Course"><?= e($a['course_code']) ?></td>
              <td data-label="Score"><?= e((string) $a['percentage']) ?>%</td>
              <td data-label="Register No." class="adm-reg-cell"><?= e($a['register_no'] ?: '—') ?></td>
              <td data-label="Status" class="adm-status-cell"><?= render_badge_html($a['status']) ?></td>
              <td data-label="Action">
                <button type="button"
                        class="btn-portal btn-portal-primary btn-sm-portal open-adm-review"
                        data-id="<?= (int) $a['id'] ?>"
                        data-appno="<?= e($a['application_no']) ?>"
                        data-name="<?= e($a['full_name']) ?>"
                        data-course="<?= e($a['course_name']) ?> (<?= e($a['study_mode'] ?? 'Full-Time') ?>)"
                        data-qual="<?= e($a['previous_qualification'] . ' (' . $a['board_university'] . ' - ' . $a['percentage'] . '%)') ?>"
                        data-address="<?= e($a['address_summary']) ?>"
                        data-status="<?= e($a['status']) ?>"
                        data-remarks="<?= e($a['admin_remarks'] ?? '') ?>"
                        data-doc-url="<?= !empty($a['doc_id']) ? e(app_url('api/document_download.php?id=' . (int) $a['doc_id'])) : '' ?>"
                        data-doc-name="<?= e($a['doc_name'] ?? '') ?>">
                  Review
                </button>
                <?php if (!empty($a['doc_id'])): ?>
                  <a href="<?= e(app_url('api/document_download.php?id=' . (int) $a['doc_id'])) ?>"
                     target="_blank" rel="noopener"
                     class="btn-portal btn-portal-outline btn-sm-portal ms-1"
                     title="View uploaded marksheet">
                    <i class="bi bi-paperclip"></i>
                  </a>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<!-- Admin Admission Review Modal -->
<div class="modal fade" id="adminAdmModal" tabindex="-1" aria-labelledby="adminAdmModalTitle" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content border-0 shadow-lg" style="border-radius:12px;">
      <div class="modal-header border-bottom">
        <h2 class="modal-title fs-6 fw-semibold" id="adminAdmModalTitle">Review Admission</h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <form id="adminAdmActionForm">
        <div class="modal-body">
          <input type="hidden" name="admission_id" id="revAdmId">
          <div class="row g-2 p-3 rounded bg-light border small mb-3">
            <div class="col-md-6"><span class="text-muted d-block">Applicant</span><strong id="revAdmName"></strong></div>
            <div class="col-md-6"><span class="text-muted d-block">Program</span><strong id="revAdmCourse"></strong></div>
            <div class="col-md-6"><span class="text-muted d-block">Qualification</span><strong id="revAdmQual"></strong></div>
            <div class="col-md-6"><span class="text-muted d-block">Address</span><strong id="revAdmAddr"></strong></div>
            <div class="col-12 d-none" id="revAdmDocWrap">
              <span class="text-muted d-block mb-1">Uploaded Marksheet</span>
              <a id="revAdmDocLink" href="#" target="_blank" rel="noopener" class="btn-portal btn-portal-outline btn-sm-portal">
                <i class="bi bi-file-earmark-pdf"></i> <span id="revAdmDocName">View Marksheet</span>
              </a>
            </div>
          </div>

          <div class="form-group-portal">
            <label class="form-label-portal" for="revAdmStatus">Decision Status <span class="required-star">*</span></label>
            <select id="revAdmStatus" name="status" class="form-select-portal" required>
              <option value="Under Review">Under Review</option>
              <option value="Approved">Approved (Assigns Register No.)</option>
              <option value="Rejected">Rejected</option>
            </select>
          </div>
          <div class="form-group-portal mb-0">
            <label class="form-label-portal" for="revAdmRemarks">Admin Remarks</label>
            <textarea id="revAdmRemarks" name="admin_remarks" class="form-control-portal" placeholder="Required if rejecting; optional notes if approving..."></textarea>
          </div>
        </div>
        <div class="modal-footer border-top">
          <button type="button" class="btn-portal btn-portal-outline" data-bs-dismiss="modal">Close</button>
          <button type="submit" id="revAdmSaveBtn" class="btn-portal btn-portal-primary">Save Decision</button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
<script>
$(function () {
  var modalEl = document.getElementById('adminAdmModal');

  $(document).on('click', '.open-adm-review', function () {
    var $b = $(this);
    $('#revAdmId').val($b.data('id'));
    $('#adminAdmModalTitle').text('Review Application — ' + $b.data('appno'));
    $('#revAdmName').text($b.data('name'));
    $('#revAdmCourse').text($b.data('course'));
    $('#revAdmQual').text($b.data('qual'));
    $('#revAdmAddr').text($b.data('address'));
    var curStatus = $b.data('status');
    $('#revAdmStatus').val(curStatus === 'Submitted' ? 'Under Review' : curStatus);
    $('#revAdmRemarks').val($b.data('remarks'));
    var docUrl = $b.data('doc-url');
    if (docUrl) {
      $('#revAdmDocLink').attr('href', docUrl);
      $('#revAdmDocName').text($b.data('doc-name') || 'View Marksheet');
      $('#revAdmDocWrap').removeClass('d-none');
    } else {
      $('#revAdmDocWrap').addClass('d-none');
    }
    bootstrap.Modal.getOrCreateInstance(modalEl).show();
  });

  $('#adminAdmActionForm').on('submit', function (e) {
    e.preventDefault();
    var $btn = $('#revAdmSaveBtn');
    var id = $('#revAdmId').val();
    PortalUI.ajaxPost('api/admin_admission_action.php', $(this).serialize(), $btn, 'Saving...')
      .done(function (res) {
        if (res && res.success) {
          bootstrap.Modal.getInstance(modalEl).hide();
          PortalUI.showToast(res.message, 'success');
          var $row = $('tr[data-adm-row="' + id + '"]');
          $row.find('.adm-status-cell').html(PortalUI.renderStatusBadge(res.data.status));
          $row.find('.open-adm-review')
            .data('status', res.data.status)
            .data('remarks', $('#revAdmRemarks').val());
          if (res.data.register_no) {
            $row.find('.adm-reg-cell').text(res.data.register_no);
          }
        }
      })
      .fail(function (xhr) {
        var json = xhr.responseJSON || {};
        PortalUI.showToast(json.message || 'Could not update admission.', 'danger');
      });
  });
});
</script>
