/* ==========================================================================
   Reusable UI Interactions (jQuery): Toasts, Modals, Tabs, Drawers, Dropdowns
   ========================================================================== */

window.PortalUI = (function ($) {
  'use strict';

  function escapeHtml(str) {
    if (str === null || str === undefined) return '';
    return String(str)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function getCsrfToken() {
    return $('meta[name="csrf-token"]').attr('content') || '';
  }

  function getBasePath() {
    return $('meta[name="app-base"]').attr('content') || '';
  }

  function apiUrl(path) {
    var base = getBasePath().replace(/\/$/, '');
    return base + '/' + String(path).replace(/^\//, '');
  }

  /* Toast Notification (top-right, auto-dismiss 4s, aria-live) */
  function showToast(message, type) {
    type = type || 'info';
    var icons = {
      success: 'bi-check-circle-fill text-success',
      danger: 'bi-exclamation-octagon-fill text-danger',
      warning: 'bi-exclamation-triangle-fill text-warning',
      info: 'bi-info-circle-fill text-primary'
    };
    var iconCls = icons[type] || icons.info;

    var $stack = $('#portalToastStack');
    if (!$stack.length) {
      $stack = $('<div id="portalToastStack" class="toast-stack" aria-live="polite" aria-atomic="true"></div>').appendTo('body');
    }

    var $toast = $(
      '<div class="portal-toast toast-' + escapeHtml(type) + '" role="status">' +
        '<i class="bi ' + iconCls + ' mt-1" aria-hidden="true"></i>' +
        '<div class="small fw-medium text-dark"></div>' +
        '<button type="button" class="portal-toast-close" aria-label="Dismiss notification">&times;</button>' +
      '</div>'
    );
    $toast.find('div').text(message);

    $stack.append($toast);

    var timer = setTimeout(function () {
      $toast.fadeOut(180, function () { $(this).remove(); });
    }, 4000);

    $toast.find('.portal-toast-close').on('click', function () {
      clearTimeout(timer);
      $toast.remove();
    });
  }

  /* Confirmation Modal (Bootstrap 5 Modal wrapper with callback) */
  var confirmCallback = null;
  function confirmAction(opts) {
    var $modalEl = $('#portalConfirmModal');
    if (!$modalEl.length) return;

    $('#portalConfirmTitle').text(opts.title || 'Confirm Action');
    $('#portalConfirmBody').text(opts.message || 'Are you sure you want to proceed?');
    var $okBtn = $('#portalConfirmOkBtn');
    $okBtn
      .text(opts.confirmText || 'Confirm')
      .removeClass('btn-portal-primary btn-portal-danger btn-portal-teal')
      .addClass(opts.confirmClass || 'btn-portal-primary');

    confirmCallback = typeof opts.onConfirm === 'function' ? opts.onConfirm : null;

    var modal = bootstrap.Modal.getOrCreateInstance($modalEl[0]);
    modal.show();
  }

  /* Set Loading State on Submit Buttons */
  function setButtonLoading($btn, isLoading, loadingText) {
    if (!$btn || !$btn.length) return;
    if (isLoading) {
      if (!$btn.data('orig-html')) {
        $btn.data('orig-html', $btn.html());
      }
      $btn.prop('disabled', true).html(
        '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>' +
        escapeHtml(loadingText || 'Processing...')
      );
    } else {
      var orig = $btn.data('orig-html');
      if (orig) {
        $btn.html(orig);
      }
      $btn.prop('disabled', false);
    }
  }

  /* Status Badge Builder (Icon + Text) */
  function renderStatusBadge(status) {
    var map = {
      'Approved':     { cls: 'badge-success', icon: 'bi-check-circle-fill' },
      'Successful':   { cls: 'badge-success', icon: 'bi-check-circle-fill' },
      'Pending':      { cls: 'badge-warning', icon: 'bi-clock-fill' },
      'Under Review': { cls: 'badge-warning', icon: 'bi-hourglass-split' },
      'Submitted':    { cls: 'badge-info',    icon: 'bi-send-check-fill' },
      'Rejected':     { cls: 'badge-danger',  icon: 'bi-x-circle-fill' },
      'Failed':       { cls: 'badge-danger',  icon: 'bi-x-octagon-fill' },
      'Cancelled':    { cls: 'badge-neutral', icon: 'bi-slash-circle' },
      'Not Applied':  { cls: 'badge-neutral', icon: 'bi-dash-circle' }
    };
    var cfg = map[status] || { cls: 'badge-neutral', icon: 'bi-info-circle' };
    return '<span class="status-badge ' + cfg.cls + '"><i class="bi ' + cfg.icon + '" aria-hidden="true"></i> ' + escapeHtml(status) + '</span>';
  }

  function formatInr(val) {
    var num = parseFloat(val || 0);
    if (isNaN(num)) num = 0;
    var sign = num < 0 ? '-' : '';
    num = Math.abs(num);
    var parts = num.toFixed(2).split('.');
    var intPart = parts[0];
    if (intPart.length > 3) {
      var lastThree = intPart.slice(-3);
      var rest = intPart.slice(0, -3).replace(/\B(?=(\d{2})+(?!\d))/g, ',');
      intPart = rest + ',' + lastThree;
    }
    return sign + 'Rs. ' + intPart + '.' + parts[1];
  }

  /* Safe AJAX Helper with CSRF Header & Session Expiry Handling */
  function ajaxPost(endpoint, payload, $btn, loadingLabel) {
    if ($btn) setButtonLoading($btn, true, loadingLabel);
    var isFormData = typeof FormData !== 'undefined' && payload instanceof FormData;
    var ajaxOpts = {
      url: apiUrl(endpoint),
      method: 'POST',
      data: payload,
      dataType: 'json',
      headers: {
        'X-CSRF-Token': getCsrfToken(),
        'X-Requested-With': 'XMLHttpRequest'
      }
    };
    if (isFormData) {
      ajaxOpts.processData = false;
      ajaxOpts.contentType = false;
    }
    return $.ajax(ajaxOpts).fail(function (xhr) {
      if (xhr.status === 401 && xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.redirect) {
        showToast(xhr.responseJSON.message || 'Session expired. Redirecting...', 'warning');
        setTimeout(function () {
          window.location.href = xhr.responseJSON.data.redirect;
        }, 1200);
      }
    }).always(function () {
      if ($btn) setButtonLoading($btn, false);
    });
  }

  /* Load Notification Bell List */
  function loadNotifications() {
    var $list = $('#notifDropdownList');
    if (!$list.length) return;
    $list.html('<div class="p-3 text-center text-muted small"><span class="spinner-border spinner-border-sm me-1"></span>Loading...</div>');

    $.ajax({
      url: apiUrl('api/notifications.php'),
      method: 'GET',
      dataType: 'json',
      headers: { 'X-Requested-With': 'XMLHttpRequest' }
    }).done(function (res) {
      if (!res || !res.success) {
        $list.html('<div class="p-3 text-muted small">Unable to load notifications.</div>');
        return;
      }
      var items = (res.data && res.data.items) || [];
      var unread = (res.data && res.data.unread_count) || 0;
      var $badge = $('#notifUnreadBadge');
      if (unread > 0) {
        $badge.text(unread > 99 ? '99+' : unread).removeClass('d-none');
      } else {
        $badge.addClass('d-none');
      }

      if (!items.length) {
        $list.html('<div class="p-3 text-center text-muted small">No notifications yet.</div>');
        return;
      }

      var html = '';
      items.forEach(function (n) {
        var bg = n.is_read ? '' : 'background:#F0F9FF;';
        html +=
          '<div class="p-3 border-bottom" style="' + bg + '">' +
            '<div class="d-flex justify-content-between align-items-start gap-2">' +
              '<strong class="small text-dark">' + escapeHtml(n.title) + '</strong>' +
              '<span class="text-muted" style="font-size:11px;">' + escapeHtml(n.created_at_fmt) + '</span>' +
            '</div>' +
            '<div class="small text-muted mt-1">' + escapeHtml(n.message) + '</div>' +
          '</div>';
      });
      $list.html(html);
    }).fail(function () {
      $list.html('<div class="p-3 text-danger small">Could not fetch notifications.</div>');
    });
  }

  /* Global Event Bindings */
  $(function () {
    // Confirm Modal OK action
    $('#portalConfirmOkBtn').on('click', function () {
      var $modalEl = $('#portalConfirmModal');
      var modal = bootstrap.Modal.getInstance($modalEl[0]);
      if (modal) modal.hide();
      if (typeof confirmCallback === 'function') {
        var fn = confirmCallback;
        confirmCallback = null;
        fn();
      }
    });

    // Mobile Sidebar Drawer Toggle
    $('#sidebarToggleBtn').on('click', function () {
      $('#portalSidebar').toggleClass('open');
      $('#sidebarBackdrop').toggleClass('show');
    });

    $('#sidebarBackdrop').on('click', function () {
      $('#portalSidebar').removeClass('open');
      $('#sidebarBackdrop').removeClass('show');
    });

    // Dropdown toggles
    $(document).on('click', '[data-portal-dropdown]', function (e) {
      e.stopPropagation();
      var targetId = $(this).data('portal-dropdown');
      var $menu = $('#' + targetId);
      var wasOpen = $menu.hasClass('show');
      $('.portal-dropdown-menu').removeClass('show');
      if (!wasOpen) {
        $menu.addClass('show');
        if (targetId === 'notifDropdownMenu') {
          loadNotifications();
        }
      }
    });

    $(document).on('click', function (e) {
      if (!$(e.target).closest('.portal-dropdown').length) {
        $('.portal-dropdown-menu').removeClass('show');
      }
    });

    // Mark all notifications read
    $('#markAllReadBtn').on('click', function (e) {
      e.preventDefault();
      e.stopPropagation();
      ajaxPost('api/notifications.php', { action: 'mark_all_read' }).done(function (res) {
        if (res && res.success) {
          $('#notifUnreadBadge').addClass('d-none');
          loadNotifications();
        }
      });
    });

    // Password show/hide toggles
    $(document).on('click', '.password-toggle-btn', function () {
      var $input = $(this).siblings('input');
      var $icon = $(this).find('i');
      if ($input.attr('type') === 'password') {
        $input.attr('type', 'text');
        $icon.removeClass('bi-eye').addClass('bi-eye-slash');
        $(this).attr('aria-label', 'Hide password');
      } else {
        $input.attr('type', 'password');
        $icon.removeClass('bi-eye-slash').addClass('bi-eye');
        $(this).attr('aria-label', 'Show password');
      }
    });

    // Generic declarative tabs (used in styleguide & status)
    $(document).on('click', '[data-tab-group] .portal-tab-btn', function () {
      var $btn = $(this);
      var group = $btn.closest('[data-tab-group]').data('tab-group');
      var target = $btn.data('tab-target');
      $btn.closest('[data-tab-group]').find('.portal-tab-btn').removeClass('active').attr('aria-selected', 'false');
      $btn.addClass('active').attr('aria-selected', 'true');
      $('[data-tab-panel-group="' + group + '"]').addClass('d-none');
      $('#' + target).removeClass('d-none');
    });

    // Dark mode toggle with localStorage persistence
    function syncThemeIcon() {
      var isDark = document.documentElement.getAttribute('data-theme') === 'dark';
      var $icon = $('#themeToggleBtn i');
      if ($icon.length) {
        $icon.toggleClass('bi-moon-stars', !isDark).toggleClass('bi-sun-fill', isDark);
      }
    }
    syncThemeIcon();
    $('#themeToggleBtn').on('click', function () {
      var isDark = document.documentElement.getAttribute('data-theme') === 'dark';
      if (isDark) {
        document.documentElement.removeAttribute('data-theme');
        try { localStorage.setItem('portal_theme', 'light'); } catch (e) {}
      } else {
        document.documentElement.setAttribute('data-theme', 'dark');
        try { localStorage.setItem('portal_theme', 'dark'); } catch (e) {}
      }
      syncThemeIcon();
    });

    // Logout button confirmation when unsaved edits exist
    $('#logoutFormBtn').on('click', function (e) {
      if (window.PortalDirtyForm) {
        e.preventDefault();
        confirmAction({
          title: 'Unsaved Changes',
          message: 'You have unsaved changes on this page. Do you want to log out anyway?',
          confirmText: 'Log out',
          confirmClass: 'btn-portal-danger',
          onConfirm: function () {
            $('#logoutForm').trigger('submit');
          }
        });
      }
    });
  });

  return {
    escapeHtml: escapeHtml,
    showToast: showToast,
    confirmAction: confirmAction,
    setButtonLoading: setButtonLoading,
    renderStatusBadge: renderStatusBadge,
    formatInr: formatInr,
    ajaxPost: ajaxPost,
    apiUrl: apiUrl,
    getCsrfToken: getCsrfToken
  };
})(jQuery);
