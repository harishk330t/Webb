<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/validators.php';

require_student();

$pdo = get_db();
$ctx = fetch_student_context($pdo, (int) current_student_id(), (int) current_user_id());
$unreadCount = $ctx['unread_count'];

$initialTab = clean_input($_GET['tab'] ?? 'admission');
if (!in_array($initialTab, ['admission', 'payments', 'leaves'], true)) {
    $initialTab = 'admission';
}

$pageTitle = 'Application Status';
$activeNav = 'status';
$portalMode = 'student';
$breadcrumbs = [
    ['label' => 'Dashboard', 'url' => app_url('student/dashboard.php')],
    ['label' => 'Application Status', 'url' => null],
];
require __DIR__ . '/../layout/header.php';
?>

<div class="page-header">
  <div>
    <h1 class="page-title">Application &amp; Request Tracker</h1>
    <p class="page-subtitle">Search, filter, sort, and inspect every admission application, fee receipt, and leave request.</p>
  </div>
</div>

<section class="portal-card">
  <!-- Tabs -->
  <div class="portal-tabs" role="tablist" aria-label="Status Categories">
    <button type="button" class="portal-tab-btn status-tab-btn <?= $initialTab === 'admission' ? 'active' : '' ?>" data-tab="admission" role="tab">
      <i class="bi bi-file-earmark-text"></i> Admission
    </button>
    <button type="button" class="portal-tab-btn status-tab-btn <?= $initialTab === 'payments' ? 'active' : '' ?>" data-tab="payments" role="tab">
      <i class="bi bi-receipt"></i> Payments
    </button>
    <button type="button" class="portal-tab-btn status-tab-btn <?= $initialTab === 'leaves' ? 'active' : '' ?>" data-tab="leaves" role="tab">
      <i class="bi bi-calendar2-check"></i> Leaves
    </button>
  </div>

  <!-- Filter & Search Bar -->
  <div class="row g-2 mb-4 align-items-end">
    <div class="col-md-5">
      <label class="form-label-portal small mb-1" for="statusSearchInput">Search Records</label>
      <input type="search" id="statusSearchInput" class="form-control-portal" placeholder="Search by reference no., course, method, or reason...">
    </div>
    <div class="col-md-4">
      <label class="form-label-portal small mb-1" for="statusFilterSelect">Filter by Status</label>
      <select id="statusFilterSelect" class="form-select-portal">
        <option value="">All Statuses</option>
      </select>
    </div>
    <div class="col-md-3 d-flex gap-2">
      <button type="button" id="statusResetBtn" class="btn-portal btn-portal-outline w-100" style="min-height:44px;">
        <i class="bi bi-arrow-counterclockwise"></i> Reset
      </button>
    </div>
  </div>

  <!-- Dynamic Content Region -->
  <div id="statusTableRegion" aria-live="polite"></div>

  <!-- Pagination -->
  <div id="statusPagination" class="portal-pagination d-none">
    <div id="statusPageInfo" class="small text-muted"></div>
    <div class="d-flex gap-2">
      <button type="button" id="statusPrevPage" class="btn-portal btn-portal-outline btn-sm-portal">Previous</button>
      <button type="button" id="statusNextPage" class="btn-portal btn-portal-outline btn-sm-portal">Next</button>
    </div>
  </div>
</section>

<!-- Detail View Modal -->
<div class="modal fade" id="statusDetailModal" tabindex="-1" aria-labelledby="statusDetailTitle" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content border-0 shadow-lg" style="border-radius:12px;">
      <div class="modal-header border-bottom">
        <h2 class="modal-title fs-6 fw-semibold" id="statusDetailTitle">Record Details</h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close modal"></button>
      </div>
      <div class="modal-body" id="statusDetailBody"></div>
      <div class="modal-footer border-top">
        <button type="button" class="btn-portal btn-portal-outline" data-bs-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
<script>
$(function () {
  var state = {
    tab: <?= json_encode($initialTab) ?>,
    q: '',
    status: '',
    sort: '',
    dir: 'desc',
    page: 1,
    items: []
  };

  var statusOptions = {
    admission: ['Submitted', 'Under Review', 'Approved', 'Rejected'],
    payments: ['Successful', 'Pending', 'Failed'],
    leaves: ['Pending', 'Approved', 'Rejected', 'Cancelled']
  };

  function populateStatusFilter() {
    var $sel = $('#statusFilterSelect');
    $sel.empty().append('<option value="">All Statuses</option>');
    (statusOptions[state.tab] || []).forEach(function (st) {
      $sel.append($('<option></option>').val(st).text(st));
    });
    $sel.val(state.status);
  }

  function renderSkeleton() {
    var html = '<div class="p-3">';
    for (var i = 0; i < 4; i++) {
      html += '<div class="skeleton-box mb-3" style="height:22px; width:' + (95 - i * 8) + '%;"></div>';
    }
    html += '</div>';
    $('#statusTableRegion').html(html);
    $('#statusPagination').addClass('d-none');
  }

  function renderEmpty() {
    var ctaMap = {
      admission: { text: 'Apply for Admission', url: PortalUI.apiUrl('student/admission.php') },
      payments:  { text: 'Make a Fee Payment',  url: PortalUI.apiUrl('student/fees.php') },
      leaves:    { text: 'Apply for Leave',     url: PortalUI.apiUrl('student/leave.php') }
    };
    var cta = ctaMap[state.tab];
    $('#statusTableRegion').html(
      '<div class="empty-state">' +
        '<i class="bi bi-inbox"></i>' +
        '<div class="fw-semibold">No matching records found</div>' +
        '<p class="small text-muted mb-3">Try clearing your search filter or create a new request.</p>' +
        '<a href="' + PortalUI.escapeHtml(cta.url) + '" class="btn-portal btn-portal-primary btn-sm-portal">' + PortalUI.escapeHtml(cta.text) + '</a>' +
      '</div>'
    );
    $('#statusPagination').addClass('d-none');
  }

  function renderError(msg) {
    $('#statusTableRegion').html(
      '<div class="error-state">' +
        '<i class="bi bi-exclamation-triangle"></i>' +
        '<div class="fw-semibold">Unable to load records</div>' +
        '<p class="small text-muted mb-3">' + PortalUI.escapeHtml(msg) + '</p>' +
        '<button type="button" id="statusRetryBtn" class="btn-portal btn-portal-outline btn-sm-portal">Retry</button>' +
      '</div>'
    );
    $('#statusPagination').addClass('d-none');
  }

  function thSort(col, label) {
    var arrow = '';
    if (state.sort === col) {
      arrow = state.dir === 'asc' ? ' <i class="bi bi-caret-up-fill"></i>' : ' <i class="bi bi-caret-down-fill"></i>';
    }
    return '<th scope="col" class="sortable" data-sort="' + col + '">' + PortalUI.escapeHtml(label) + arrow + '</th>';
  }

  function renderTable(data) {
    var items = data.items || [];
    state.items = items;
    if (!items.length) {
      renderEmpty();
      return;
    }

    var esc = PortalUI.escapeHtml;
    var html = '<div class="portal-table-wrap"><table class="portal-table portal-table-responsive"><thead><tr>';

    if (state.tab === 'admission') {
      html += thSort('application_no', 'Application No.') +
              thSort('course_name', 'Course') +
              thSort('created_at', 'Submitted On') +
              thSort('status', 'Status') +
              '<th scope="col">Action</th>';
      html += '</tr></thead><tbody>';
      items.forEach(function (r, idx) {
        html += '<tr>' +
          '<td data-label="Application No."><span class="fw-semibold">' + esc(r.application_no) + '</span></td>' +
          '<td data-label="Course">' + esc(r.course_name) + ' (' + esc(r.course_code) + ')</td>' +
          '<td data-label="Submitted On">' + esc(r.created_at_fmt) + '</td>' +
          '<td data-label="Status">' + PortalUI.renderStatusBadge(r.status) + '</td>' +
          '<td data-label="Action"><button type="button" class="btn-portal btn-portal-outline btn-sm-portal view-detail-btn" data-idx="' + idx + '">View Summary</button></td>' +
          '</tr>';
      });
    } else if (state.tab === 'payments') {
      html += thSort('receipt_no', 'Receipt No.') +
              '<th>Transaction ID</th>' +
              thSort('paid_at', 'Date') +
              thSort('payment_method', 'Method') +
              thSort('amount', 'Amount') +
              thSort('payment_status', 'Status') +
              '<th scope="col">Action</th>';
      html += '</tr></thead><tbody>';
      items.forEach(function (r) {
        html += '<tr>' +
          '<td data-label="Receipt No."><span class="fw-semibold">' + esc(r.receipt_no) + '</span></td>' +
          '<td data-label="Transaction ID"><span class="small text-muted">' + esc(r.transaction_id) + '</span></td>' +
          '<td data-label="Date">' + esc(r.paid_at_fmt) + '</td>' +
          '<td data-label="Method">' + esc(r.payment_method) + '</td>' +
          '<td data-label="Amount" class="fw-semibold">' + esc(r.amount_fmt) + '</td>' +
          '<td data-label="Status">' + PortalUI.renderStatusBadge(r.payment_status) + '</td>' +
          '<td data-label="Action"><div class="d-flex gap-1 justify-content-end">' +
            '<a href="' + esc(r.receipt_url) + '" class="btn-portal btn-portal-outline btn-sm-portal">View</a>' +
            '<a href="' + esc(r.pdf_url) + '" class="btn-portal btn-portal-primary btn-sm-portal">PDF</a>' +
          '</div></td>' +
          '</tr>';
      });
    } else {
      html += thSort('leave_ref_no', 'Leave Ref') +
              thSort('leave_type', 'Type') +
              thSort('start_date', 'Start Date') +
              thSort('total_days', 'Days') +
              thSort('status', 'Status') +
              '<th scope="col">Action</th>';
      html += '</tr></thead><tbody>';
      items.forEach(function (r, idx) {
        html += '<tr>' +
          '<td data-label="Leave Ref"><span class="fw-semibold">' + esc(r.leave_ref_no) + '</span></td>' +
          '<td data-label="Type">' + esc(r.leave_type) + '</td>' +
          '<td data-label="Start Date">' + esc(r.start_date_fmt) + ' to ' + esc(r.end_date_fmt) + '</td>' +
          '<td data-label="Days">' + esc(r.total_days) + 'd</td>' +
          '<td data-label="Status">' + PortalUI.renderStatusBadge(r.status) + '</td>' +
          '<td data-label="Action"><button type="button" class="btn-portal btn-portal-outline btn-sm-portal view-detail-btn" data-idx="' + idx + '">View Details</button></td>' +
          '</tr>';
      });
    }

    html += '</tbody></table></div>';
    $('#statusTableRegion').html(html);

    $('#statusPageInfo').text('Page ' + data.page + ' of ' + data.total_pages + ' (' + data.total + ' total)');
    $('#statusPrevPage').prop('disabled', data.page <= 1);
    $('#statusNextPage').prop('disabled', data.page >= data.total_pages);
    $('#statusPagination').removeClass('d-none');
  }

  function loadRecords() {
    renderSkeleton();
    $.ajax({
      url: PortalUI.apiUrl('api/status_list.php'),
      method: 'GET',
      dataType: 'json',
      headers: { 'X-Requested-With': 'XMLHttpRequest' },
      data: {
        tab: state.tab,
        q: state.q,
        status: state.status,
        sort: state.sort,
        dir: state.dir,
        page: state.page
      }
    }).done(function (res) {
      if (res && res.success) {
        renderTable(res.data);
      } else {
        renderError((res && res.message) || 'Unexpected response.');
      }
    }).fail(function (xhr) {
      if (xhr.status === 401 && xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.redirect) {
        window.location.href = xhr.responseJSON.data.redirect;
        return;
      }
      renderError('Could not reach server. Please try again.');
    });
  }

  $('.status-tab-btn').on('click', function () {
    $('.status-tab-btn').removeClass('active');
    $(this).addClass('active');
    state.tab = $(this).data('tab');
    state.status = '';
    state.sort = '';
    state.dir = 'desc';
    state.page = 1;
    populateStatusFilter();
    loadRecords();
  });

  var searchTimer = null;
  $('#statusSearchInput').on('input', function () {
    clearTimeout(searchTimer);
    var val = $(this).val();
    searchTimer = setTimeout(function () {
      state.q = val;
      state.page = 1;
      loadRecords();
    }, 260);
  });

  $('#statusFilterSelect').on('change', function () {
    state.status = $(this).val();
    state.page = 1;
    loadRecords();
  });

  $('#statusResetBtn').on('click', function () {
    state.q = '';
    state.status = '';
    state.sort = '';
    state.dir = 'desc';
    state.page = 1;
    $('#statusSearchInput').val('');
    populateStatusFilter();
    loadRecords();
  });

  $(document).on('click', '#statusTableRegion th.sortable', function () {
    var col = $(this).data('sort');
    if (state.sort === col) {
      state.dir = state.dir === 'asc' ? 'desc' : 'asc';
    } else {
      state.sort = col;
      state.dir = 'asc';
    }
    loadRecords();
  });

  $('#statusPrevPage').on('click', function () {
    if (state.page > 1) { state.page--; loadRecords(); }
  });
  $('#statusNextPage').on('click', function () {
    state.page++; loadRecords();
  });

  $(document).on('click', '#statusRetryBtn', loadRecords);

  $(document).on('click', '.view-detail-btn', function () {
    var item = state.items[parseInt($(this).data('idx'), 10)];
    if (!item) return;

    var esc = PortalUI.escapeHtml;
    var body = '';
    if (state.tab === 'admission') {
      $('#statusDetailTitle').text('Admission Application — ' + item.application_no);
      body =
        '<div class="row g-3 small">' +
          '<div class="col-md-6"><span class="text-muted d-block">Applicant</span><strong>' + esc(item.full_name) + '</strong></div>' +
          '<div class="col-md-6"><span class="text-muted d-block">Status</span>' + PortalUI.renderStatusBadge(item.status) + '</div>' +
          '<div class="col-md-6"><span class="text-muted d-block">Course</span><strong>' + esc(item.course_name) + ' (' + esc(item.course_code) + ')</strong></div>' +
          '<div class="col-md-6"><span class="text-muted d-block">Preferred Mode of Study</span><strong>' + esc(item.study_mode || 'Full-Time') + '</strong></div>' +
          '<div class="col-md-6"><span class="text-muted d-block">Department</span><strong>' + esc(item.department_name) + '</strong></div>' +
          '<div class="col-md-6"><span class="text-muted d-block">Guardian</span><strong>' + esc(item.guardian_name) + ' (' + esc(item.guardian_mobile) + ')</strong></div>' +
          '<div class="col-md-6"><span class="text-muted d-block">Qualification</span><strong>' + esc(item.previous_qualification) + ' — ' + esc(item.percentage) + '%</strong></div>' +
          '<div class="col-12"><span class="text-muted d-block">Address</span><strong>' + esc(item.address_summary) + '</strong></div>' +
          '<div class="col-12"><span class="text-muted d-block">Admin Remarks</span><strong>' + esc(item.admin_remarks || 'No remarks yet.') + '</strong></div>' +
        '</div>';
    } else {
      $('#statusDetailTitle').text('Leave Request — ' + item.leave_ref_no);
      body =
        '<div class="row g-3 small">' +
          '<div class="col-md-6"><span class="text-muted d-block">Leave Type</span><strong>' + esc(item.leave_type) + '</strong></div>' +
          '<div class="col-md-6"><span class="text-muted d-block">Status</span>' + PortalUI.renderStatusBadge(item.status) + '</div>' +
          '<div class="col-md-6"><span class="text-muted d-block">Period</span><strong>' + esc(item.start_date_fmt) + ' to ' + esc(item.end_date_fmt) + ' (' + esc(item.total_days) + ' days)</strong></div>' +
          '<div class="col-md-6"><span class="text-muted d-block">Submitted On</span><strong>' + esc(item.created_at_fmt) + '</strong></div>' +
          '<div class="col-12"><span class="text-muted d-block">Reason</span><div class="p-2 rounded bg-light border mt-1">' + esc(item.reason) + '</div></div>' +
          '<div class="col-12"><span class="text-muted d-block">Admin Remarks</span><strong>' + esc(item.admin_remarks || 'Awaiting review.') + '</strong></div>' +
        '</div>';
    }

    $('#statusDetailBody').html(body);
    bootstrap.Modal.getOrCreateInstance(document.getElementById('statusDetailModal')).show();
  });

  populateStatusFilter();
  loadRecords();
});
</script>
