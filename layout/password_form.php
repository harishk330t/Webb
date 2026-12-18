<?php
declare(strict_types=1);
?>
<div class="page-header">
  <div>
    <h1 class="page-title">Change Account Password</h1>
    <p class="page-subtitle">Choose a strong password with at least 8 characters including letters and numbers.</p>
  </div>
</div>

<div class="portal-card" style="max-width:540px;">
  <div id="pwSummaryError" class="form-error-summary" role="alert"></div>

  <form id="changePasswordForm" novalidate>
    <?= csrf_field() ?>

    <div class="form-group-portal">
      <label class="form-label-portal" for="curPw">Current Password <span class="required-star">*</span></label>
      <div class="password-wrap">
        <input type="password" id="curPw" name="current_password" class="form-control-portal"
               autocomplete="current-password" data-rules="required" data-label="Current password" required>
        <button type="button" class="password-toggle-btn" aria-label="Show password"><i class="bi bi-eye"></i></button>
      </div>
      <div id="curPw_error" class="field-error"></div>
    </div>

    <div class="form-group-portal">
      <label class="form-label-portal" for="newPw">New Password <span class="required-star">*</span></label>
      <div class="password-wrap">
        <input type="password" id="newPw" name="new_password" class="form-control-portal"
               autocomplete="new-password" data-rules="password" data-label="New password" required>
        <button type="button" class="password-toggle-btn" aria-label="Show password"><i class="bi bi-eye"></i></button>
      </div>
      <div id="newPw_error" class="field-error"></div>
    </div>

    <div class="form-group-portal">
      <label class="form-label-portal" for="cnfPw">Confirm New Password <span class="required-star">*</span></label>
      <div class="password-wrap">
        <input type="password" id="cnfPw" name="confirm_password" class="form-control-portal"
               autocomplete="new-password" data-rules="required|match:newPw" data-label="Confirm new password" required>
        <button type="button" class="password-toggle-btn" aria-label="Show password"><i class="bi bi-eye"></i></button>
      </div>
      <div id="cnfPw_error" class="field-error"></div>
    </div>

    <button type="submit" id="savePwBtn" class="btn-portal btn-portal-primary">
      <i class="bi bi-shield-check"></i> Update Password
    </button>
  </form>
</div>

<?php require __DIR__ . '/footer.php'; ?>
<script>
$(function () {
  var formEl = document.getElementById('changePasswordForm');
  var summaryEl = document.getElementById('pwSummaryError');
  PortalValidators.attachValidation(formEl);

  $('#changePasswordForm').on('submit', function (e) {
    e.preventDefault();
    if (!PortalValidators.validateContainer(formEl, summaryEl)) return;

    var $btn = $('#savePwBtn');
    PortalUI.ajaxPost('api/password_update.php', $(this).serialize(), $btn, 'Updating...')
      .done(function (res) {
        if (res && res.success) {
          formEl.reset();
          PortalUI.showToast(res.message, 'success');
        }
      })
      .fail(function (xhr) {
        var json = xhr.responseJSON || {};
        PortalValidators.showServerErrors(formEl, json.data && json.data.errors, summaryEl, json.message || 'Password update failed.');
      });
  });
});
</script>
