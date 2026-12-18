<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
start_secure_session();

$pageTitle = 'UI Component Style Guide';
$portalMode = 'public';
$activeNav = 'dashboard';
$breadcrumbs = [
    ['label' => 'Style Guide', 'url' => null],
];
require __DIR__ . '/layout/header.php';
?>

<div class="page-header">
  <div>
    <h1 class="page-title">Portal Design System &amp; Component Style Guide</h1>
    <p class="page-subtitle">Visual verification of every token, control, status badge, stepper, and UI state used across the portal.</p>
  </div>
  <div class="d-flex gap-2">
    <a href="<?= e(app_url('login.php')) ?>" class="btn-portal btn-portal-outline">Student Login</a>
    <a href="<?= e(app_url('admin/login.php')) ?>" class="btn-portal btn-portal-secondary">Admin Login</a>
  </div>
</div>

<!-- 1. Stat Cards & Badges -->
<div class="row g-3 mb-4">
  <div class="col-12 col-sm-6 col-lg-3">
    <div class="stat-card">
      <div class="stat-icon stat-icon-royal"><i class="bi bi-mortarboard-fill"></i></div>
      <div>
        <div class="stat-label">Admission Status</div>
        <div class="stat-value">Approved</div>
        <div class="stat-meta">APP-2026-00001</div>
      </div>
    </div>
  </div>
  <div class="col-12 col-sm-6 col-lg-3">
    <div class="stat-card">
      <div class="stat-icon stat-icon-navy"><i class="bi bi-receipt"></i></div>
      <div>
        <div class="stat-label">Total Course Fee</div>
        <div class="stat-value"><?= e(format_inr(125000)) ?></div>
        <div class="stat-meta">Academic Year <?= e(CURRENT_ACADEMIC_YEAR) ?></div>
      </div>
    </div>
  </div>
  <div class="col-12 col-sm-6 col-lg-3">
    <div class="stat-card">
      <div class="stat-icon stat-icon-success"><i class="bi bi-check2-circle"></i></div>
      <div>
        <div class="stat-label">Paid Fee</div>
        <div class="stat-value"><?= e(format_inr(87500)) ?></div>
        <div class="stat-meta">70% completed</div>
      </div>
    </div>
  </div>
  <div class="col-12 col-sm-6 col-lg-3">
    <div class="stat-card">
      <div class="stat-icon stat-icon-warning"><i class="bi bi-hourglass-split"></i></div>
      <div>
        <div class="stat-label">Pending Balance</div>
        <div class="stat-value"><?= e(format_inr(37500)) ?></div>
        <div class="stat-meta">2 installments paid</div>
      </div>
    </div>
  </div>
</div>

<!-- 2. Buttons & Badges -->
<div class="portal-card mb-4">
  <div class="portal-card-header">
    <h2 class="portal-card-title">Buttons &amp; Status Badges (Icon + Text)</h2>
  </div>
  <div class="d-flex flex-wrap gap-2 mb-4">
    <button type="button" class="btn-portal btn-portal-primary" onclick="PortalUI.showToast('Primary action triggered!', 'success')">Primary Button</button>
    <button type="button" class="btn-portal btn-portal-secondary" onclick="PortalUI.showToast('Info toast message', 'info')">Secondary Navy</button>
    <button type="button" class="btn-portal btn-portal-teal">Teal Accent</button>
    <button type="button" class="btn-portal btn-portal-outline">Outline</button>
    <button type="button" class="btn-portal btn-portal-danger" onclick="PortalUI.confirmAction({title:'Confirm Action', message:'Demo confirmation modal with focus trap and Esc key support.', confirmText:'Proceed', confirmClass:'btn-portal-danger'})">Open Confirm Modal</button>
    <button type="button" class="btn-portal btn-portal-primary" disabled>Disabled</button>
  </div>
  <div class="d-flex flex-wrap gap-2">
    <span class="status-badge badge-success"><i class="bi bi-check-circle-fill"></i> Approved</span>
    <span class="status-badge badge-warning"><i class="bi bi-clock-fill"></i> Pending</span>
    <span class="status-badge badge-info"><i class="bi bi-send-check-fill"></i> Submitted</span>
    <span class="status-badge badge-danger"><i class="bi bi-x-circle-fill"></i> Rejected</span>
    <span class="status-badge badge-neutral"><i class="bi bi-slash-circle"></i> Cancelled</span>
  </div>
</div>

<!-- 3. Stepper & Progress -->
<div class="portal-card mb-4">
  <div class="portal-card-header">
    <h2 class="portal-card-title">4-Step Progress Tracker &amp; Fee Bar</h2>
  </div>
  <div class="portal-stepper">
    <div class="stepper-item done"><span class="stepper-num"><i class="bi bi-check"></i></span><span class="small fw-semibold">Submitted</span></div>
    <div class="stepper-item done"><span class="stepper-num"><i class="bi bi-check"></i></span><span class="small fw-semibold">Under Review</span></div>
    <div class="stepper-item active"><span class="stepper-num">3</span><span class="small fw-semibold">Approval</span></div>
    <div class="stepper-item"><span class="stepper-num">4</span><span class="small fw-semibold">Enrolled</span></div>
  </div>
  <div class="d-flex justify-content-between small mb-1">
    <span class="fw-medium">Fee Payment Completion</span>
    <span class="fw-semibold text-primary">70%</span>
  </div>
  <div class="progress-track"><div class="progress-fill" style="width: 70%;"></div></div>
</div>

<!-- 4. Tabs, Form Controls & States -->
<div class="portal-card mb-4">
  <div class="portal-tabs" data-tab-group="sg" role="tablist">
    <button type="button" class="portal-tab-btn active" data-tab-target="sgForms" role="tab" aria-selected="true">Form Controls</button>
    <button type="button" class="portal-tab-btn" data-tab-target="sgTable" role="tab" aria-selected="false">Responsive Table</button>
    <button type="button" class="portal-tab-btn" data-tab-target="sgStates" role="tab" aria-selected="false">UI States</button>
  </div>

  <div id="sgForms" data-tab-panel-group="sg">
    <div class="row g-3">
      <div class="col-md-6">
        <div class="form-group-portal">
          <label class="form-label-portal" for="sgEmail">Email Address <span class="required-star">*</span></label>
          <input type="email" id="sgEmail" class="form-control-portal" placeholder="student@domain.com">
          <span class="form-help">Used for login and receipt delivery.</span>
        </div>
      </div>
      <div class="col-md-6">
        <div class="form-group-portal">
          <label class="form-label-portal" for="sgLocked">Register Number <i class="bi bi-lock-fill text-muted" title="Managed by administration"></i></label>
          <input type="text" id="sgLocked" class="form-control-portal form-control-locked" value="VIT2026CSE001" readonly>
          <span class="form-help">Managed by administration.</span>
        </div>
      </div>
    </div>
  </div>

  <div id="sgTable" data-tab-panel-group="sg" class="d-none">
    <div class="portal-table-wrap">
      <table class="portal-table portal-table-responsive">
        <thead>
          <tr>
            <th scope="col">Reference</th>
            <th scope="col">Date</th>
            <th scope="col">Amount</th>
            <th scope="col">Status</th>
          </tr>
        </thead>
        <tbody>
          <tr>
            <td data-label="Reference">RCPT-2026-00001</td>
            <td data-label="Date">06 Aug 2026</td>
            <td data-label="Amount"><?= e(format_inr(62500)) ?></td>
            <td data-label="Status"><span class="status-badge badge-success"><i class="bi bi-check-circle-fill"></i> Successful</span></td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>

  <div id="sgStates" data-tab-panel-group="sg" class="d-none">
    <div class="row g-3">
      <div class="col-md-4">
        <div class="portal-card">
          <div class="skeleton-box mb-2" style="width:60%;"></div>
          <div class="skeleton-box mb-2" style="width:90%;"></div>
          <div class="skeleton-box" style="width:40%;"></div>
        </div>
      </div>
      <div class="col-md-4">
        <div class="empty-state">
          <i class="bi bi-inbox"></i>
          <div class="fw-semibold">No records yet</div>
          <div class="small text-muted mb-2">Start by submitting an application.</div>
          <button type="button" class="btn-portal btn-portal-primary btn-sm-portal">Take Action</button>
        </div>
      </div>
      <div class="col-md-4">
        <div class="error-state">
          <i class="bi bi-exclamation-triangle"></i>
          <div class="fw-semibold">Could not load data</div>
          <div class="small text-muted mb-2">Please check your connection and retry.</div>
          <button type="button" class="btn-portal btn-portal-outline btn-sm-portal">Retry</button>
        </div>
      </div>
    </div>
  </div>
</div>

<?php require __DIR__ . '/layout/footer.php'; ?>
