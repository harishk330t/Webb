<?php
declare(strict_types=1);

/**
 * Shared HTML <head>, Top Navigation Bar, and Shell Opener.
 * Expected variables before include:
 *   $pageTitle (string)
 *   $pageSubtitle (string, optional)
 *   $breadcrumbs (array of ['label' => string, 'url' => ?string])
 *   $activeNav (string)
 *   $portalMode ('student'|'admin'|'public')
 *   $unreadCount (int, optional)
 */

$pageTitle    = $pageTitle ?? COLLEGE_SHORT;
$pageSubtitle = $pageSubtitle ?? '';
$breadcrumbs  = $breadcrumbs ?? [['label' => 'Dashboard', 'url' => null]];
$activeNav    = $activeNav ?? 'dashboard';
$portalMode   = $portalMode ?? 'student';
if (isset($unreadCount)) {
    $unreadCount = (int) $unreadCount;
} elseif ($portalMode !== 'public' && is_logged_in() && current_user_id() !== null) {
    $unreadCount = get_unread_notification_count(get_db(), (int) current_user_id());
} else {
    $unreadCount = 0;
}
$displayName  = (string) ($_SESSION['display_name'] ?? 'Guest User');
$userEmail    = (string) ($_SESSION['email'] ?? '');
$csrf         = function_exists('csrf_token') ? csrf_token() : '';
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($pageTitle) ?> — <?= e(COLLEGE_SHORT) ?></title>
  <meta name="csrf-token" content="<?= e($csrf) ?>">
  <meta name="app-base" content="<?= e(APP_BASE_PATH) ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" crossorigin="anonymous">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet" crossorigin="anonymous">
  <link href="<?= e(app_url('assets/css/tokens.css')) ?>" rel="stylesheet">
  <link href="<?= e(app_url('assets/css/components.css')) ?>" rel="stylesheet">
  <link href="<?= e(app_url('assets/css/print.css')) ?>" rel="stylesheet">
  <script>
    (function(){try{var t=localStorage.getItem('portal_theme');if(t==='dark')document.documentElement.setAttribute('data-theme','dark');}catch(e){}})();
  </script>
</head>
<body>
<a href="#mainContent" class="skip-link">Skip to main content</a>

<noscript>
  <div class="alert alert-warning m-3 rounded-3 border" role="alert">
    <strong>JavaScript is disabled.</strong> Interactive validation, live balance calculation, and seamless AJAX updates require JavaScript to be enabled in your browser.
  </div>
</noscript>

<div class="portal-shell">
  <?php require __DIR__ . '/sidebar.php'; ?>
  <div id="sidebarBackdrop" class="sidebar-backdrop" aria-hidden="true"></div>

  <div class="portal-main-wrapper">
    <header class="portal-topbar no-print">
      <div class="topbar-left">
        <button type="button" id="sidebarToggleBtn" class="btn-portal-icon d-md-none" aria-label="Open navigation menu">
          <i class="bi bi-list fs-4" aria-hidden="true"></i>
        </button>

        <nav aria-label="Breadcrumb">
          <ol class="portal-breadcrumb">
            <li><i class="bi bi-mortarboard-fill text-primary" aria-hidden="true"></i></li>
            <?php foreach ($breadcrumbs as $idx => $crumb): ?>
              <?php if ($idx > 0): ?>
                <li aria-hidden="true">/</li>
              <?php endif; ?>
              <?php if (!empty($crumb['url']) && $idx < count($breadcrumbs) - 1): ?>
                <li><a href="<?= e($crumb['url']) ?>"><?= e($crumb['label']) ?></a></li>
              <?php else: ?>
                <li class="current" aria-current="page"><?= e($crumb['label']) ?></li>
              <?php endif; ?>
            <?php endforeach; ?>
          </ol>
        </nav>
      </div>

      <div class="topbar-right">
        <button type="button" id="themeToggleBtn" class="btn-portal-icon" aria-label="Toggle dark mode" title="Toggle theme">
          <i class="bi bi-moon-stars fs-5" aria-hidden="true"></i>
        </button>
      <?php if ($portalMode !== 'public'): ?>
        <!-- Notification Bell -->
        <div class="portal-dropdown">
          <button type="button"
                  class="btn-portal-icon"
                  data-portal-dropdown="notifDropdownMenu"
                  aria-label="Open notifications"
                  aria-haspopup="true">
            <i class="bi bi-bell fs-5" aria-hidden="true"></i>
            <span id="notifUnreadBadge" class="notif-dot <?= $unreadCount > 0 ? '' : 'd-none' ?>">
              <?= $unreadCount > 99 ? '99+' : $unreadCount ?>
            </span>
          </button>
          <div id="notifDropdownMenu" class="portal-dropdown-menu" role="region" aria-label="Notifications">
            <div class="d-flex align-items-center justify-content-between px-3 py-2 border-bottom bg-light">
              <strong class="small text-dark">Notifications</strong>
              <button type="button" id="markAllReadBtn" class="btn btn-link btn-sm p-0 text-decoration-none small">Mark all read</button>
            </div>
            <div id="notifDropdownList" style="max-height:320px; overflow-y:auto;">
              <div class="p-3 text-center text-muted small">Click bell to load notifications.</div>
            </div>
          </div>
        </div>

        <!-- Profile Dropdown -->
        <div class="portal-dropdown">
          <button type="button"
                  class="btn-portal btn-portal-outline btn-sm-portal"
                  data-portal-dropdown="profileDropdownMenu"
                  aria-haspopup="true">
            <i class="bi bi-person-circle fs-6" aria-hidden="true"></i>
            <span class="d-none d-sm-inline"><?= e($displayName) ?></span>
            <i class="bi bi-chevron-down small" aria-hidden="true"></i>
          </button>
          <div id="profileDropdownMenu" class="portal-dropdown-menu" style="min-width:220px;">
            <div class="px-3 py-2 border-bottom bg-light">
              <div class="fw-semibold small text-dark"><?= e($displayName) ?></div>
              <div class="text-muted" style="font-size:12px;"><?= e($userEmail) ?></div>
            </div>
            <div class="p-2 d-flex flex-column gap-1">
              <?php if ($portalMode === 'student'): ?>
                <a href="<?= e(app_url('student/profile.php')) ?>" class="btn-portal btn-portal-outline btn-sm-portal justify-content-start border-0">
                  <i class="bi bi-person-vcard" aria-hidden="true"></i> My Profile
                </a>
                <a href="<?= e(app_url('student/change_password.php')) ?>" class="btn-portal btn-portal-outline btn-sm-portal justify-content-start border-0">
                  <i class="bi bi-shield-lock" aria-hidden="true"></i> Change Password
                </a>
              <?php elseif ($portalMode === 'teacher'): ?>
                <a href="<?= e(app_url('teacher/dashboard.php')) ?>" class="btn-portal btn-portal-outline btn-sm-portal justify-content-start border-0">
                  <i class="bi bi-easel" aria-hidden="true"></i> Faculty Dashboard
                </a>
                <a href="<?= e(app_url('change_password.php')) ?>" class="btn-portal btn-portal-outline btn-sm-portal justify-content-start border-0">
                  <i class="bi bi-shield-lock" aria-hidden="true"></i> Change Password
                </a>
              <?php elseif ($portalMode === 'management'): ?>
                <a href="<?= e(app_url('management/dashboard.php')) ?>" class="btn-portal btn-portal-outline btn-sm-portal justify-content-start border-0">
                  <i class="bi bi-graph-up-arrow" aria-hidden="true"></i> Executive Overview
                </a>
                <a href="<?= e(app_url('change_password.php')) ?>" class="btn-portal btn-portal-outline btn-sm-portal justify-content-start border-0">
                  <i class="bi bi-shield-lock" aria-hidden="true"></i> Change Password
                </a>
              <?php else: ?>
                <a href="<?= e(app_url('admin/dashboard.php')) ?>" class="btn-portal btn-portal-outline btn-sm-portal justify-content-start border-0">
                  <i class="bi bi-speedometer2" aria-hidden="true"></i> Admin Head Overview
                </a>
                <a href="<?= e(app_url('change_password.php')) ?>" class="btn-portal btn-portal-outline btn-sm-portal justify-content-start border-0">
                  <i class="bi bi-shield-lock" aria-hidden="true"></i> Change Password
                </a>
              <?php endif; ?>
              <form id="logoutForm" method="post" action="<?= e(app_url('logout.php')) ?>" class="m-0">
                <?= csrf_field() ?>
                <button type="submit" id="logoutFormBtn" class="btn-portal btn-portal-outline btn-sm-portal justify-content-start border-0 text-danger w-100">
                  <i class="bi bi-box-arrow-right" aria-hidden="true"></i> Sign Out
                </button>
              </form>
            </div>
          </div>
        </div>
      <?php endif; ?>
      </div>
    </header>

    <main id="mainContent" class="portal-content">
