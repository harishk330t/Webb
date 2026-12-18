<?php
declare(strict_types=1);
?>
    </main>

    <footer class="portal-footer no-print">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
        <span>&copy; <?= date('Y') ?> <?= e(COLLEGE_NAME) ?>. All rights reserved.</span>
        <span><?= e(COLLEGE_EMAIL) ?> &bull; <?= e(COLLEGE_PHONE) ?></span>
      </div>
    </footer>
  </div>
</div>

<?php if (($portalMode ?? 'student') === 'student'): ?>
<!-- Mobile Bottom Navigation Bar (4 primary destinations, >=44px tap targets) -->
<nav class="mobile-bottom-nav no-print" aria-label="Quick Mobile Navigation">
  <a href="<?= e(app_url('student/dashboard.php')) ?>" class="mobile-bottom-link <?= ($activeNav ?? '') === 'dashboard' ? 'active' : '' ?>">
    <i class="bi bi-grid-1x2-fill" aria-hidden="true"></i>
    <span>Dashboard</span>
  </a>
  <a href="<?= e(app_url('student/fees.php')) ?>" class="mobile-bottom-link <?= ($activeNav ?? '') === 'fees' ? 'active' : '' ?>">
    <i class="bi bi-credit-card-2-front" aria-hidden="true"></i>
    <span>Fee</span>
  </a>
  <a href="<?= e(app_url('student/leave.php')) ?>" class="mobile-bottom-link <?= ($activeNav ?? '') === 'leave' ? 'active' : '' ?>">
    <i class="bi bi-calendar2-check" aria-hidden="true"></i>
    <span>Leave</span>
  </a>
  <a href="<?= e(app_url('student/status.php')) ?>" class="mobile-bottom-link <?= ($activeNav ?? '') === 'status' ? 'active' : '' ?>">
    <i class="bi bi-clipboard2-pulse" aria-hidden="true"></i>
    <span>Status</span>
  </a>
</nav>
<?php endif; ?>

<!-- Global Accessible Confirmation Modal -->
<div class="modal fade" id="portalConfirmModal" tabindex="-1" aria-labelledby="portalConfirmTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow-lg" style="border-radius:12px;">
      <div class="modal-header border-bottom">
        <h2 class="modal-title fs-6 fw-semibold" id="portalConfirmTitle">Confirm Action</h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close modal"></button>
      </div>
      <div class="modal-body text-secondary" id="portalConfirmBody">Are you sure you want to proceed?</div>
      <div class="modal-footer border-top">
        <button type="button" class="btn-portal btn-portal-outline" data-bs-dismiss="modal">Cancel</button>
        <button type="button" class="btn-portal btn-portal-primary" id="portalConfirmOkBtn">Confirm</button>
      </div>
    </div>
  </div>
</div>

<!-- Toast Notification Container -->
<div id="portalToastStack" class="toast-stack no-print" aria-live="polite" aria-atomic="true"></div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js" crossorigin="anonymous"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
<script src="<?= e(app_url('assets/js/ui.js')) ?>"></script>
<script src="<?= e(app_url('assets/js/validators.js')) ?>"></script>
<?php if (!empty($pageScript)): ?>
<script src="<?= e(app_url($pageScript)) ?>"></script>
<?php endif; ?>
</body>
</html>
