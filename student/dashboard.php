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

$courseId = $student['course_id'] !== null ? (int) $student['course_id'] : null;
$feeSummary = get_student_fee_summary($pdo, $studentId, $courseId);
$admission  = get_student_admission($pdo, $studentId);
$leaveStats = get_student_leave_stats($pdo, $studentId);
$attSummary = get_student_attendance_summary($pdo, $studentId);

$todayName = date('l');
$todayClasses = [];
if ($courseId !== null) {
    $tcStmt = $pdo->prepare(
        'SELECT subject_code, subject_name, start_time, end_time, room_no, faculty_name
         FROM course_timetable
         WHERE course_id = ? AND day_of_week = ?
         ORDER BY start_time ASC'
    );
    $tcStmt->execute([$courseId, $todayName]);
    $todayClasses = $tcStmt->fetchAll();
}

$payStmt = $pdo->prepare(
    'SELECT id, transaction_id, receipt_no, amount, payment_method, payment_status, paid_at
     FROM fee_payments
     WHERE student_id = ?
     ORDER BY paid_at DESC
     LIMIT 5'
);
$payStmt->execute([$studentId]);
$recentPayments = $payStmt->fetchAll();

$lvStmt = $pdo->prepare(
    'SELECT id, leave_ref_no, leave_type, start_date, end_date, total_days, status
     FROM leave_applications
     WHERE student_id = ?
     ORDER BY created_at DESC
     LIMIT 5'
);
$lvStmt->execute([$studentId]);
$recentLeaves = $lvStmt->fetchAll();

// 4-step admission tracker state
$admStatus = (string) $student['admission_status'];
$step1 = in_array($admStatus, ['Submitted', 'Under Review', 'Approved', 'Rejected'], true) ? 'done' : 'active';
$step2 = in_array($admStatus, ['Under Review', 'Approved', 'Rejected'], true) ? ($admStatus === 'Under Review' ? 'active' : 'done') : ($admStatus === 'Submitted' ? 'active' : '');
$step3 = $admStatus === 'Approved' ? 'done' : ($admStatus === 'Rejected' ? 'rejected' : '');
$step4 = $admStatus === 'Approved' ? 'done' : '';

$pageTitle = 'Student Dashboard';
$activeNav = 'dashboard';
$portalMode = 'student';
$breadcrumbs = [
    ['label' => 'Student Portal', 'url' => null],
    ['label' => 'Dashboard', 'url' => null],
];
require __DIR__ . '/../layout/header.php';
?>

<?php if (isset($_GET['welcome'])): ?>
  <div class="alert alert-success border d-flex align-items-center gap-2 mb-4" role="status">
    <i class="bi bi-check-circle-fill fs-5"></i>
    <div>Account created successfully! Complete your <strong>Admission Form</strong> to apply for a course.</div>
  </div>
<?php endif; ?>

<div class="page-header">
  <div>
    <h1 class="page-title">Welcome back, <?= e($student['first_name']) ?>!</h1>
    <p class="page-subtitle">
      <?php if (!empty($student['register_no'])): ?>
        Register No: <strong><?= e($student['register_no']) ?></strong> &bull; <?= e($student['course_name'] ?? 'Course Assigned') ?>
      <?php elseif (!empty($student['course_name'])): ?>
        Applied Course: <strong><?= e($student['course_name']) ?></strong> &bull; Register No. assigned upon approval
      <?php else: ?>
        Track your admission progress, fee balance, and leave applications in one place.
      <?php endif; ?>
    </p>
  </div>
  <div class="d-flex flex-wrap gap-2">
    <?php if ($admStatus === 'Not Applied'): ?>
      <a href="<?= e(app_url('student/admission.php')) ?>" class="btn-portal btn-portal-primary">
        <i class="bi bi-file-earmark-plus"></i> Apply for Admission
      </a>
    <?php elseif ($admStatus === 'Approved' && !empty($student['register_no'])): ?>
      <a href="<?= e(app_url('student/id_card.php')) ?>" class="btn-portal btn-portal-primary">
        <i class="bi bi-person-vcard"></i> Digital ID Card
      </a>
    <?php endif; ?>
    <a href="<?= e(app_url('student/fees.php')) ?>" class="btn-portal btn-portal-teal">
      <i class="bi bi-credit-card-2-front"></i> Pay Fees
    </a>
  </div>
</div>

<!-- 4-Step Admission Tracker -->
<section class="portal-card mb-4" aria-label="Admission Status Tracker">
  <div class="portal-card-header">
    <div>
      <h2 class="portal-card-title">Admission Progress</h2>
      <div class="small text-muted">
        <?= $admission ? 'Application No: ' . e($admission['application_no']) . ' (' . e($admission['course_name']) . ')' : 'No admission application submitted yet' ?>
      </div>
    </div>
    <div><?= render_badge_html($admStatus) ?></div>
  </div>

  <div class="portal-stepper mb-2">
    <div class="stepper-item <?= e($step1) ?>">
      <span class="stepper-num"><?= $step1 === 'done' ? '<i class="bi bi-check"></i>' : '1' ?></span>
      <div>
        <div class="small fw-semibold">Submitted</div>
        <div style="font-size:11px;"><?= $admission ? e(format_date($admission['created_at'])) : 'Pending form' ?></div>
      </div>
    </div>
    <div class="stepper-item <?= e($step2) ?>">
      <span class="stepper-num"><?= $step2 === 'done' ? '<i class="bi bi-check"></i>' : '2' ?></span>
      <div>
        <div class="small fw-semibold">Under Review</div>
        <div style="font-size:11px;">Document verification</div>
      </div>
    </div>
    <div class="stepper-item <?= e($step3) ?>">
      <span class="stepper-num">
        <?php if ($step3 === 'done'): ?>
          <i class="bi bi-check"></i>
        <?php elseif ($step3 === 'rejected'): ?>
          <i class="bi bi-x"></i>
        <?php else: ?>
          3
        <?php endif; ?>
      </span>
      <div>
        <div class="small fw-semibold"><?= $admStatus === 'Rejected' ? 'Rejected' : 'Approved' ?></div>
        <div style="font-size:11px;"><?= $admission && $admission['reviewed_at'] ? e(format_date($admission['reviewed_at'])) : 'Awaiting decision' ?></div>
      </div>
    </div>
    <div class="stepper-item <?= e($step4) ?>">
      <span class="stepper-num"><?= $step4 === 'done' ? '<i class="bi bi-check"></i>' : '4' ?></span>
      <div>
        <div class="small fw-semibold">Enrolled</div>
        <div style="font-size:11px;"><?= !empty($student['register_no']) ? e($student['register_no']) : 'Reg. No. pending' ?></div>
      </div>
    </div>
  </div>
</section>

<!-- KPI Stat Cards -->
<section class="row g-3 mb-4" aria-label="Student Summary Metrics">
  <div class="col-12 col-sm-6 col-xl-2">
    <div class="stat-card">
      <div class="stat-icon stat-icon-royal"><i class="bi bi-mortarboard-fill"></i></div>
      <div>
        <div class="stat-label">Admission</div>
        <div class="stat-value" style="font-size:1rem;"><?= e($admStatus) ?></div>
        <div class="stat-meta"><?= $admission ? e($admission['application_no']) : 'Not submitted' ?></div>
      </div>
    </div>
  </div>
  <div class="col-12 col-sm-6 col-xl-2">
    <div class="stat-card">
      <div class="stat-icon stat-icon-navy"><i class="bi bi-wallet2"></i></div>
      <div>
        <div class="stat-label">Total Fee</div>
        <div class="stat-value" style="font-size:1rem;"><?= e(format_inr($feeSummary['total_fee'])) ?></div>
        <div class="stat-meta"><?= e($student['course_code'] ?? 'No course') ?></div>
      </div>
    </div>
  </div>
  <div class="col-12 col-sm-6 col-xl-2">
    <div class="stat-card">
      <div class="stat-icon stat-icon-success"><i class="bi bi-check2-circle"></i></div>
      <div>
        <div class="stat-label">Paid Fee</div>
        <div class="stat-value" style="font-size:1rem;"><?= e(format_inr($feeSummary['paid_fee'])) ?></div>
        <div class="stat-meta"><?= $feeSummary['percent_paid'] ?>% settled</div>
      </div>
    </div>
  </div>
  <div class="col-12 col-sm-6 col-xl-2">
    <div class="stat-card">
      <div class="stat-icon stat-icon-warning"><i class="bi bi-hourglass-split"></i></div>
      <div>
        <div class="stat-label">Pending Fee</div>
        <div class="stat-value" style="font-size:1rem;"><?= e(format_inr($feeSummary['pending_fee'])) ?></div>
        <div class="stat-meta">Due <?= e(CURRENT_ACADEMIC_YEAR) ?></div>
      </div>
    </div>
  </div>
  <div class="col-12 col-sm-6 col-xl-2">
    <div class="stat-card">
      <div class="stat-icon stat-icon-teal"><i class="bi bi-calendar2-check"></i></div>
      <div>
        <div class="stat-label">Total Leaves</div>
        <div class="stat-value" style="font-size:1rem;"><?= $leaveStats['total_leaves'] ?></div>
        <div class="stat-meta"><?= $leaveStats['approved_leaves'] ?> approved</div>
      </div>
    </div>
  </div>
  <div class="col-12 col-sm-6 col-xl-2">
    <div class="stat-card">
      <div class="stat-icon stat-icon-danger"><i class="bi bi-clock-history"></i></div>
      <div>
        <div class="stat-label">Pending Leaves</div>
        <div class="stat-value" style="font-size:1rem;"><?= $leaveStats['pending_leaves'] ?></div>
        <div class="stat-meta">Awaiting review</div>
      </div>
    </div>
  </div>
</section>

<!-- Fee Progress Bar -->
<section class="portal-card mb-4">
  <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
    <div>
      <h2 class="portal-card-title">Fee Payment Progress</h2>
      <div class="small text-muted">
        Paid <?= e(format_inr($feeSummary['paid_fee'])) ?> out of <?= e(format_inr($feeSummary['total_fee'])) ?>
      </div>
    </div>
    <span class="fw-semibold text-primary"><?= $feeSummary['percent_paid'] ?>% Paid</span>
  </div>
  <div class="progress-track" role="progressbar" aria-valuenow="<?= $feeSummary['percent_paid'] ?>" aria-valuemin="0" aria-valuemax="100">
    <div class="progress-fill" style="width: <?= $feeSummary['percent_paid'] ?>%;"></div>
  </div>
</section>

<!-- Mini-Tables: Recent Payments & Recent Leaves -->
<div class="row g-4">
  <div class="col-lg-6">
    <section class="portal-card h-100">
      <div class="portal-card-header">
        <h2 class="portal-card-title">Recent Fee Payments</h2>
        <a href="<?= e(app_url('student/status.php?tab=payments')) ?>" class="small fw-semibold">View all</a>
      </div>
      <?php if (!$recentPayments): ?>
        <div class="empty-state">
          <i class="bi bi-receipt"></i>
          <div class="fw-semibold">No payments yet</div>
          <p class="small text-muted mb-3">Once your course fee is assigned, you can pay in installments or full.</p>
          <a href="<?= e(app_url('student/fees.php')) ?>" class="btn-portal btn-portal-primary btn-sm-portal">Make your first payment</a>
        </div>
      <?php else: ?>
        <div class="portal-table-wrap">
          <table class="portal-table portal-table-responsive">
            <thead>
              <tr>
                <th scope="col">Receipt</th>
                <th scope="col">Date</th>
                <th scope="col">Amount</th>
                <th scope="col">Status</th>
                <th scope="col">Action</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($recentPayments as $pay): ?>
                <tr>
                  <td data-label="Receipt"><span class="fw-semibold"><?= e($pay['receipt_no']) ?></span></td>
                  <td data-label="Date"><?= e(format_date($pay['paid_at'])) ?></td>
                  <td data-label="Amount"><?= e(format_inr($pay['amount'])) ?></td>
                  <td data-label="Status"><?= render_badge_html($pay['payment_status']) ?></td>
                  <td data-label="Action">
                    <a href="<?= e(app_url('student/receipt.php?id=' . (int) $pay['id'])) ?>" class="btn-portal btn-portal-outline btn-sm-portal">Receipt</a>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </section>
  </div>

  <div class="col-lg-6">
    <section class="portal-card h-100">
      <div class="portal-card-header">
        <h2 class="portal-card-title">Recent Leave Requests</h2>
        <a href="<?= e(app_url('student/leave.php')) ?>" class="small fw-semibold">Manage leaves</a>
      </div>
      <?php if (!$recentLeaves): ?>
        <div class="empty-state">
          <i class="bi bi-calendar2-x"></i>
          <div class="fw-semibold">No leave requests yet</div>
          <p class="small text-muted mb-3">Need time off for medical or academic reasons? Submit a request online.</p>
          <a href="<?= e(app_url('student/leave.php')) ?>" class="btn-portal btn-portal-outline btn-sm-portal">Apply for Leave</a>
        </div>
      <?php else: ?>
        <div class="portal-table-wrap">
          <table class="portal-table portal-table-responsive">
            <thead>
              <tr>
                <th scope="col">Ref No.</th>
                <th scope="col">Type</th>
                <th scope="col">Dates</th>
                <th scope="col">Status</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($recentLeaves as $lv): ?>
                <tr>
                  <td data-label="Ref No."><span class="fw-semibold"><?= e($lv['leave_ref_no']) ?></span></td>
                  <td data-label="Type"><?= e($lv['leave_type']) ?></td>
                  <td data-label="Dates"><?= e(format_date($lv['start_date'])) ?> &ndash; <?= e(format_date($lv['end_date'])) ?> (<?= (int) $lv['total_days'] ?>d)</td>
                  <td data-label="Status"><?= render_badge_html($lv['status']) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </section>
  </div>
</div>

<!-- Attendance & Today's Classes Snapshot -->
<section class="portal-card mt-4" aria-label="Attendance and Today Schedule">
  <div class="portal-card-header">
    <div>
      <h2 class="portal-card-title">Attendance &amp; <?= e($todayName) ?> Schedule</h2>
      <div class="small text-muted">
        <?php if ($attSummary['conducted'] > 0): ?>
          Overall Attendance: <strong><?= number_format($attSummary['percentage'], 1) ?>%</strong>
          (<?= $attSummary['attended'] ?> / <?= $attSummary['conducted'] ?> classes across <?= $attSummary['subject_count'] ?> subjects)
        <?php else: ?>
          Attendance records will appear once classes are logged for your program.
        <?php endif; ?>
      </div>
    </div>
    <a href="<?= e(app_url('student/academics.php')) ?>" class="btn-portal btn-portal-outline btn-sm-portal">
      <i class="bi bi-journal-check"></i> Full Attendance &amp; Timetable
    </a>
  </div>

  <?php if (!$todayClasses): ?>
    <div class="small text-muted">No classes scheduled for <?= e($todayName) ?>. Check your full weekly timetable on the Academics page.</div>
  <?php else: ?>
    <div class="row g-2">
      <?php foreach ($todayClasses as $tc): ?>
        <div class="col-md-6 col-lg-4">
          <div class="p-3 rounded-3 border bg-light h-100">
            <div class="d-flex justify-content-between align-items-center mb-1">
              <strong class="small"><?= e($tc['subject_code']) ?></strong>
              <span class="status-badge badge-info"><?= e(substr($tc['start_time'], 0, 5)) ?> - <?= e(substr($tc['end_time'], 0, 5)) ?></span>
            </div>
            <div class="small fw-medium text-dark"><?= e($tc['subject_name']) ?></div>
            <div class="text-muted" style="font-size:12px;"><?= e($tc['faculty_name']) ?> &bull; Room <?= e($tc['room_no']) ?></div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>

<?php require __DIR__ . '/../layout/footer.php'; ?>
