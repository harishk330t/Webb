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
$pendingFee = (float) $feeSummary['pending_fee'];
$halfPending = $pendingFee > 0 ? round($pendingFee / 2, 2) : 0.00;

$histStmt = $pdo->prepare(
    'SELECT id, transaction_id, receipt_no, amount, payment_method, payment_status, balance_after, paid_at
     FROM fee_payments
     WHERE student_id = ?
     ORDER BY paid_at DESC
     LIMIT 8'
);
$histStmt->execute([$studentId]);
$payments = $histStmt->fetchAll();

$pageTitle = 'Fee Payment';
$activeNav = 'fees';
$portalMode = 'student';
$breadcrumbs = [
    ['label' => 'Dashboard', 'url' => app_url('student/dashboard.php')],
    ['label' => 'Fee Payment', 'url' => null],
];
require __DIR__ . '/../layout/header.php';
?>

<div class="page-header">
  <div>
    <h1 class="page-title">Fee Payment &amp; Receipts</h1>
    <p class="page-subtitle">View your live fee ledger, make a simulated installment payment, and download official PDF receipts.</p>
  </div>
  <a href="<?= e(app_url('student/status.php?tab=payments')) ?>" class="btn-portal btn-portal-outline">
    <i class="bi bi-receipt-cutoff"></i> Full Payment History
  </a>
</div>

<?php if ($courseId === null || !$feeSummary['fee_structure']): ?>
  <div class="portal-card">
    <div class="empty-state">
      <i class="bi bi-journal-x"></i>
      <h2 class="fs-5 mb-1">Course Not Assigned Yet</h2>
      <p class="small text-muted mb-3">Submit your admission application to select a course and activate your fee structure.</p>
      <a href="<?= e(app_url('student/admission.php')) ?>" class="btn-portal btn-portal-primary">Go to Admission Form</a>
    </div>
  </div>
<?php else: ?>
  <?php $fs = $feeSummary['fee_structure']; ?>
  <div class="row g-4 mb-4">
    <!-- Left Column: Fee Summary Card -->
    <div class="col-lg-5">
      <section class="portal-card h-100" aria-label="Course Fee Summary">
        <div class="portal-card-header">
          <div>
            <h2 class="portal-card-title">Fee Summary</h2>
            <div class="small text-muted"><?= e($fs['course_name']) ?> (<?= e($fs['course_code']) ?>)</div>
          </div>
          <span class="status-badge badge-info"><i class="bi bi-calendar3"></i> <?= e($fs['academic_year']) ?></span>
        </div>

        <div class="d-flex flex-column gap-2 small pb-3 mb-3 border-bottom">
          <div class="d-flex justify-content-between"><span class="text-muted">Tuition Fee</span><span class="fw-medium"><?= e(format_inr($fs['tuition_fee'])) ?></span></div>
          <div class="d-flex justify-content-between"><span class="text-muted">Examination Fee</span><span class="fw-medium"><?= e(format_inr($fs['exam_fee'])) ?></span></div>
          <div class="d-flex justify-content-between"><span class="text-muted">Library Fee</span><span class="fw-medium"><?= e(format_inr($fs['library_fee'])) ?></span></div>
          <div class="d-flex justify-content-between"><span class="text-muted">Laboratory &amp; Tech Fee</span><span class="fw-medium"><?= e(format_inr($fs['lab_fee'])) ?></span></div>
        </div>

        <div class="d-flex flex-column gap-2 mb-3">
          <div class="d-flex justify-content-between">
            <span class="text-muted">Total Annual Fee</span>
            <strong id="feeSummaryTotal"><?= e(format_inr($feeSummary['total_fee'])) ?></strong>
          </div>
          <?php if ($feeSummary['scholarship_waiver'] > 0): ?>
          <div class="d-flex justify-content-between">
            <span class="text-muted">Scholarship Waiver</span>
            <strong class="text-info">&minus; <?= e(format_inr($feeSummary['scholarship_waiver'])) ?></strong>
          </div>
          <?php endif; ?>
          <div class="d-flex justify-content-between">
            <span class="text-muted">Total Paid (Successful)</span>
            <strong id="feeSummaryPaid" class="text-success"><?= e(format_inr($feeSummary['paid_fee'])) ?></strong>
          </div>
          <div class="d-flex justify-content-between fs-6 pt-2 border-top">
            <span class="fw-semibold text-dark">Pending Balance</span>
            <strong id="feeSummaryPending" class="text-warning"><?= e(format_inr($pendingFee)) ?></strong>
          </div>
        </div>

        <div class="d-flex justify-content-between small mb-1">
          <span class="text-muted">Settlement Progress</span>
          <strong id="feeSummaryPct"><?= $feeSummary['percent_paid'] ?>%</strong>
        </div>
        <div class="progress-track">
          <div id="feeSummaryBar" class="progress-fill" style="width: <?= $feeSummary['percent_paid'] ?>%;"></div>
        </div>
      </section>
    </div>

    <!-- Right Column: Payment Form -->
    <div class="col-lg-7">
      <section class="portal-card h-100" aria-label="Make a Fee Payment">
        <div class="portal-card-header">
          <h2 class="portal-card-title">Make a Payment</h2>
          <span class="status-badge badge-neutral"><i class="bi bi-shield-check"></i> Simulated — no real money</span>
        </div>

        <!-- Inline Success Panel after payment -->
        <div id="paySuccessBanner" class="alert alert-success border d-none mb-4" role="status">
          <div class="fw-semibold mb-1"><i class="bi bi-check-circle-fill me-1"></i> <span id="paySuccessTitle">Payment Recorded</span></div>
          <div class="small mb-3">
            Transaction ID: <strong id="paySuccessTxn"></strong> &bull;
            Receipt No: <strong id="paySuccessRcpt"></strong>
          </div>
          <div class="d-flex flex-wrap gap-2">
            <a id="payDownloadPdfLink" href="#" class="btn-portal btn-portal-primary btn-sm-portal">
              <i class="bi bi-file-earmark-pdf"></i> Download PDF Receipt
            </a>
            <a id="payViewReceiptLink" href="#" class="btn-portal btn-portal-outline btn-sm-portal">
              <i class="bi bi-eye"></i> View / Print Receipt
            </a>
          </div>
        </div>

        <?php if ($pendingFee <= 0): ?>
          <div class="empty-state">
            <i class="bi bi-patch-check-fill text-success"></i>
            <h3 class="fs-5 mb-1">All Fees Paid!</h3>
            <p class="small text-muted mb-0">You have zero pending balance for <?= e($fs['academic_year']) ?>. Download any receipt from the table below.</p>
          </div>
        <?php else: ?>
          <div id="paySummaryError" class="form-error-summary" role="alert"></div>

          <form id="feePaymentForm" novalidate>
            <?= csrf_field() ?>

            <div class="form-group-portal">
              <label class="form-label-portal" for="payAmount">Payment Amount (INR) <span class="required-star">*</span></label>
              <div class="d-flex flex-wrap gap-2 mb-2">
                <button type="button" class="chip-btn" data-quick-amount="<?= e(number_format($pendingFee, 2, '.', '')) ?>">
                  Pay full pending (<?= e(format_inr($pendingFee)) ?>)
                </button>
                <button type="button" class="chip-btn" data-quick-amount="<?= e(number_format($halfPending, 2, '.', '')) ?>">
                  Pay 50% (<?= e(format_inr($halfPending)) ?>)
                </button>
              </div>
              <input type="number"
                     step="0.01"
                     min="1"
                     max="<?= e(number_format($pendingFee, 2, '.', '')) ?>"
                     id="payAmount"
                     name="amount"
                     class="form-control-portal"
                     value="<?= e(number_format($pendingFee, 2, '.', '')) ?>"
                     data-rules="required"
                     data-label="Payment amount"
                     required>
              <div id="payAmount_error" class="field-error"></div>
              <div class="mt-2 p-2 px-3 rounded-2 bg-light border d-flex justify-content-between align-items-center small">
                <span class="text-muted">Remaining balance after this payment:</span>
                <strong id="liveRemainingBalance" class="text-dark"><?= e(format_inr(0)) ?></strong>
              </div>
            </div>

            <div class="form-group-portal">
              <span class="form-label-portal">Select Payment Method <span class="required-star">*</span> <span class="text-muted fw-normal">(Simulated — no card/PIN collected)</span></span>
              <div class="method-grid">
                <?php
                $methods = [
                    ['value' => 'UPI',         'icon' => 'bi-qr-code-scan',    'sub' => 'Instant UPI ID / QR'],
                    ['value' => 'Debit Card',  'icon' => 'bi-credit-card',     'sub' => 'RuPay / Visa / MC'],
                    ['value' => 'Credit Card', 'icon' => 'bi-credit-card-2-back','sub' => 'Simulated Card Auth'],
                    ['value' => 'Net Banking', 'icon' => 'bi-bank',            'sub' => 'All Major Banks'],
                ];
                foreach ($methods as $idx => $m): ?>
                  <label class="method-card <?= $idx === 0 ? 'selected' : '' ?>">
                    <input type="radio" name="payment_method" value="<?= e($m['value']) ?>" <?= $idx === 0 ? 'checked' : '' ?>>
                    <i class="bi <?= e($m['icon']) ?> fs-4 text-primary" aria-hidden="true"></i>
                    <div>
                      <div class="fw-semibold small text-dark"><?= e($m['value']) ?></div>
                      <div class="text-muted" style="font-size:11px;"><?= e($m['sub']) ?></div>
                    </div>
                  </label>
                <?php endforeach; ?>
              </div>
            </div>

            <div class="row g-3">
              <div class="col-md-6">
                <div class="form-group-portal mb-0">
                  <label class="form-label-portal" for="paySimOutcome">Gateway Outcome (Demo Mode)</label>
                  <select id="paySimOutcome" name="simulated_outcome" class="form-select-portal">
                    <option value="Successful" selected>Successful (Reduces pending fee)</option>
                    <option value="Pending">Pending (For verification demo)</option>
                    <option value="Failed">Failed (Does not reduce fee)</option>
                  </select>
                </div>
              </div>
              <div class="col-md-6">
                <div class="form-group-portal mb-0">
                  <label class="form-label-portal" for="payRemarks">Remarks (Optional)</label>
                  <input type="text" id="payRemarks" name="remarks" maxlength="250" class="form-control-portal" placeholder="e.g., Semester 1 installment">
                </div>
              </div>
            </div>

            <button type="submit" id="paySubmitBtn" class="btn-portal btn-portal-primary w-100 mt-4">
              <i class="bi bi-lock-fill"></i> Review &amp; Pay Now
            </button>
          </form>
        <?php endif; ?>
      </section>
    </div>
  </div>
<?php endif; ?>

<!-- Payment History Table -->
<section class="portal-card">
  <div class="portal-card-header">
    <h2 class="portal-card-title">Recent Transactions</h2>
  </div>
  <div id="feeHistoryContainer">
    <?php if (!$payments): ?>
      <div class="empty-state">
        <i class="bi bi-receipt"></i>
        <div class="fw-semibold">No transactions recorded yet</div>
        <div class="small text-muted">Your simulated fee payment history will appear here immediately after submission.</div>
      </div>
    <?php else: ?>
      <div class="portal-table-wrap">
        <table class="portal-table portal-table-responsive">
          <thead>
            <tr>
              <th scope="col">Receipt No.</th>
              <th scope="col">Transaction ID</th>
              <th scope="col">Date</th>
              <th scope="col">Method</th>
              <th scope="col">Amount</th>
              <th scope="col">Status</th>
              <th scope="col">Action</th>
            </tr>
          </thead>
          <tbody id="feeHistoryTbody">
            <?php foreach ($payments as $p): ?>
              <tr>
                <td data-label="Receipt No."><span class="fw-semibold"><?= e($p['receipt_no']) ?></span></td>
                <td data-label="Transaction ID"><span class="small text-muted"><?= e($p['transaction_id']) ?></span></td>
                <td data-label="Date"><?= e(format_datetime($p['paid_at'])) ?></td>
                <td data-label="Method"><?= e($p['payment_method']) ?></td>
                <td data-label="Amount" class="fw-semibold"><?= e(format_inr($p['amount'])) ?></td>
                <td data-label="Status"><?= render_badge_html($p['payment_status']) ?></td>
                <td data-label="Action">
                  <div class="d-flex gap-1 justify-content-end">
                    <a href="<?= e(app_url('student/receipt.php?id=' . (int) $p['id'])) ?>" class="btn-portal btn-portal-outline btn-sm-portal">View</a>
                    <a href="<?= e(app_url('student/receipt.php?id=' . (int) $p['id'] . '&format=pdf')) ?>" class="btn-portal btn-portal-primary btn-sm-portal">PDF</a>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</section>

<?php require __DIR__ . '/../layout/footer.php'; ?>
<script>
$(function () {
  var pendingFee = <?= json_encode($pendingFee) ?>;
  var $amountInput = $('#payAmount');
  var $liveRem = $('#liveRemainingBalance');
  var formEl = document.getElementById('feePaymentForm');
  var summaryEl = document.getElementById('paySummaryError');

  if (!formEl) return;

  function updateRemaining() {
    var val = parseFloat($amountInput.val());
    if (isNaN(val) || val < 0) {
      $liveRem.text(PortalUI.formatInr(pendingFee)).removeClass('text-danger text-success').addClass('text-dark');
      return;
    }
    var rem = pendingFee - val;
    if (val <= 0) {
      PortalValidators.setFieldError($amountInput[0], 'Amount must be greater than Rs. 0.00.');
      $liveRem.text(PortalUI.formatInr(pendingFee));
    } else if (val > pendingFee) {
      PortalValidators.setFieldError($amountInput[0], 'Amount cannot exceed pending fee (' + PortalUI.formatInr(pendingFee) + ').');
      $liveRem.text('Exceeds balance').addClass('text-danger').removeClass('text-success text-dark');
    } else {
      PortalValidators.setFieldError($amountInput[0], '');
      $liveRem.text(PortalUI.formatInr(rem)).removeClass('text-danger').addClass(rem === 0 ? 'text-success' : 'text-dark');
    }
  }

  $amountInput.on('input blur', updateRemaining);
  updateRemaining();

  $('.chip-btn[data-quick-amount]').on('click', function () {
    $('.chip-btn').removeClass('active');
    $(this).addClass('active');
    $amountInput.val($(this).data('quick-amount')).trigger('input');
  });

  $('.method-card input[type="radio"]').on('change', function () {
    $('.method-card').removeClass('selected');
    $(this).closest('.method-card').addClass('selected');
  });

  $('#feePaymentForm').on('submit', function (e) {
    e.preventDefault();
    var amt = parseFloat($amountInput.val());
    if (isNaN(amt) || amt <= 0 || amt > pendingFee) {
      updateRemaining();
      $amountInput.trigger('focus');
      return;
    }

    var method = $('input[name="payment_method"]:checked').val() || 'UPI';
    var outcome = $('#paySimOutcome').val() || 'Successful';
    var $btn = $('#paySubmitBtn');

    PortalUI.confirmAction({
      title: 'Confirm Simulated Fee Payment',
      message: 'Proceed with simulated ' + method + ' payment of ' + PortalUI.formatInr(amt) + ' (Demo status: ' + outcome + ')? No real money is charged.',
      confirmText: 'Confirm Payment',
      confirmClass: 'btn-portal-primary',
      onConfirm: function () {
        $(summaryEl).removeClass('show').empty();
        PortalUI.ajaxPost('api/payment_submit.php', $('#feePaymentForm').serialize(), $btn, 'Processing...')
          .done(function (res) {
            if (res && res.success && res.data) {
              var p = res.data.payment;
              var fs = res.data.fee_summary;

              PortalUI.showToast(res.message, p.payment_status === 'Successful' ? 'success' : 'warning');

              $('#paySuccessTitle').text('Payment ' + p.payment_status + ' — ' + p.amount_fmt);
              $('#paySuccessTxn').text(p.transaction_id);
              $('#paySuccessRcpt').text(p.receipt_no);
              $('#payDownloadPdfLink').attr('href', p.pdf_url);
              $('#payViewReceiptLink').attr('href', p.receipt_url);
              $('#paySuccessBanner').removeClass('d-none');

              // Update fee summary card live
              pendingFee = parseFloat(fs.pending_fee);
              $('#feeSummaryPaid').text(PortalUI.formatInr(fs.paid_fee));
              $('#feeSummaryPending').text(PortalUI.formatInr(fs.pending_fee));
              $('#feeSummaryPct').text(fs.percent_paid + '%');
              $('#feeSummaryBar').css('width', fs.percent_paid + '%');

              if (pendingFee <= 0) {
                setTimeout(function () { window.location.reload(); }, 1800);
              } else {
                $amountInput.attr('max', pendingFee.toFixed(2)).val(pendingFee.toFixed(2));
                updateRemaining();
                // Prepend new row to transaction table if present
                if ($('#feeHistoryTbody').length) {
                  var esc = PortalUI.escapeHtml;
                  var rowHtml =
                    '<tr>' +
                      '<td data-label="Receipt No."><span class="fw-semibold">' + esc(p.receipt_no) + '</span></td>' +
                      '<td data-label="Transaction ID"><span class="small text-muted">' + esc(p.transaction_id) + '</span></td>' +
                      '<td data-label="Date">Just now</td>' +
                      '<td data-label="Method">' + esc(p.payment_method) + '</td>' +
                      '<td data-label="Amount" class="fw-semibold">' + esc(p.amount_fmt) + '</td>' +
                      '<td data-label="Status">' + PortalUI.renderStatusBadge(p.payment_status) + '</td>' +
                      '<td data-label="Action"><div class="d-flex gap-1 justify-content-end">' +
                        '<a href="' + esc(p.receipt_url) + '" class="btn-portal btn-portal-outline btn-sm-portal">View</a>' +
                        '<a href="' + esc(p.pdf_url) + '" class="btn-portal btn-portal-primary btn-sm-portal">PDF</a>' +
                      '</div></td>' +
                    '</tr>';
                  $('#feeHistoryTbody').prepend(rowHtml);
                } else {
                  setTimeout(function () { window.location.reload(); }, 1500);
                }
              }
            }
          })
          .fail(function (xhr) {
            var json = xhr.responseJSON || {};
            PortalValidators.showServerErrors(formEl, json.data && json.data.errors, summaryEl, json.message || 'Payment failed.');
            PortalUI.showToast(json.message || 'Payment could not be completed.', 'danger');
          });
      }
    });
  });
});
</script>
