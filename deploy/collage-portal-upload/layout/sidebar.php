<?php
declare(strict_types=1);

/**
 * Responsive Sidebar Navigation (Desktop 260px, Tablet 76px icon rail, Mobile drawer)
 * Role-specific navigation for Student, Teacher, Management, and Admin Head.
 */

$studentGroups = [
    'Overview' => [
        ['id' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'bi-grid-1x2-fill', 'url' => app_url('student/dashboard.php')],
    ],
    'Academics' => [
        ['id' => 'academics',   'label' => 'Attendance & Class', 'icon' => 'bi-journal-check',  'url' => app_url('student/academics.php')],
        ['id' => 'assignments', 'label' => 'Assignments',        'icon' => 'bi-file-earmark-code','url' => app_url('student/assignments.php')],
        ['id' => 'calendar',    'label' => 'Academic Calendar',  'icon' => 'bi-calendar-event', 'url' => app_url('student/calendar.php')],
        ['id' => 'results',     'label' => 'Exam Results & GPA', 'icon' => 'bi-award',          'url' => app_url('student/results.php')],
        ['id' => 'library',     'label' => 'Campus Library',     'icon' => 'bi-book',           'url' => app_url('student/library.php')],
    ],
    'Admissions & Fees' => [
        ['id' => 'admission', 'label' => 'Admission Form',     'icon' => 'bi-file-earmark-plus',   'url' => app_url('student/admission.php')],
        ['id' => 'fees',      'label' => 'Fee Payment',        'icon' => 'bi-credit-card-2-front', 'url' => app_url('student/fees.php')],
        ['id' => 'status',    'label' => 'Application Status', 'icon' => 'bi-clipboard2-pulse',    'url' => app_url('student/status.php')],
    ],
    'Campus & Support' => [
        ['id' => 'leave',    'label' => 'Leave Application', 'icon' => 'bi-calendar2-check', 'url' => app_url('student/leave.php')],
        ['id' => 'id_card',  'label' => 'Digital ID Card',   'icon' => 'bi-person-vcard',    'url' => app_url('student/id_card.php')],
        ['id' => 'notices',  'label' => 'Notice Board',      'icon' => 'bi-megaphone',       'url' => app_url('student/notices.php')],
        ['id' => 'helpdesk', 'label' => 'Helpdesk',          'icon' => 'bi-life-preserver',  'url' => app_url('student/helpdesk.php')],
    ],
    'Account' => [
        ['id' => 'profile',  'label' => 'My Profile',      'icon' => 'bi-person-badge', 'url' => app_url('student/profile.php')],
        ['id' => 'password', 'label' => 'Change Password', 'icon' => 'bi-shield-lock',  'url' => app_url('student/change_password.php')],
    ],
];

$teacherGroups = [
    'Overview' => [
        ['id' => 'teacher_dashboard', 'label' => 'Faculty Dashboard', 'icon' => 'bi-easel', 'url' => app_url('teacher/dashboard.php')],
    ],
    'Teaching & Grading' => [
        ['id' => 'teacher_attendance',  'label' => 'Mark Attendance',  'icon' => 'bi-check2-square', 'url' => app_url('teacher/attendance.php')],
        ['id' => 'teacher_assignments', 'label' => 'Assignments',      'icon' => 'bi-journal-text',  'url' => app_url('teacher/assignments.php')],
        ['id' => 'teacher_results',     'label' => 'Marks & Grading',  'icon' => 'bi-award',         'url' => app_url('teacher/results.php')],
        ['id' => 'teacher_timetable',   'label' => 'Schedule & Events','icon' => 'bi-calendar3',     'url' => app_url('teacher/timetable.php')],
    ],
    'Students & Notices' => [
        ['id' => 'teacher_students', 'label' => 'My Students',    'icon' => 'bi-people',         'url' => app_url('teacher/students.php')],
        ['id' => 'teacher_leaves',   'label' => 'Student Leaves', 'icon' => 'bi-calendar2-check', 'url' => app_url('teacher/leaves.php')],
        ['id' => 'teacher_notices',  'label' => 'Notice Board',   'icon' => 'bi-megaphone',       'url' => app_url('teacher/notices.php')],
    ],
    'Account & Payroll' => [
        ['id' => 'teacher_payouts', 'label' => 'Salary & Payslips', 'icon' => 'bi-wallet2',     'url' => app_url('teacher/payouts.php')],
        ['id' => 'password',        'label' => 'Change Password',   'icon' => 'bi-shield-lock', 'url' => app_url('change_password.php')],
    ],
];

$managementGroups = [
    'Executive' => [
        ['id' => 'mgmt_dashboard', 'label' => 'Executive Overview', 'icon' => 'bi-graph-up-arrow', 'url' => app_url('management/dashboard.php')],
    ],
    'Finance & Payroll' => [
        ['id' => 'mgmt_finance',      'label' => 'Financial Analytics',    'icon' => 'bi-cash-coin',      'url' => app_url('management/finance.php')],
        ['id' => 'mgmt_payroll',      'label' => 'Teacher Payroll',        'icon' => 'bi-wallet2',        'url' => app_url('management/payroll.php')],
        ['id' => 'mgmt_scholarships', 'label' => 'Scholarships & Waivers', 'icon' => 'bi-award',          'url' => app_url('management/scholarships.php')],
        ['id' => 'mgmt_expenses',     'label' => 'Expenses & Budgets',     'icon' => 'bi-receipt-cutoff', 'url' => app_url('management/expenses.php')],
    ],
    'Policy & Oversight' => [
        ['id' => 'mgmt_courses',    'label' => 'Fee & Intake Policy',  'icon' => 'bi-journal-bookmark', 'url' => app_url('management/courses.php')],
        ['id' => 'mgmt_admissions', 'label' => 'Intake & Seats',       'icon' => 'bi-bar-chart',        'url' => app_url('management/admissions.php')],
        ['id' => 'mgmt_attendance', 'label' => 'Attendance Oversight', 'icon' => 'bi-eye',              'url' => app_url('management/attendance.php')],
    ],
    'Governance' => [
        ['id' => 'mgmt_notices', 'label' => 'Executive Circulars', 'icon' => 'bi-megaphone',    'url' => app_url('management/notices.php')],
        ['id' => 'mgmt_audit',   'label' => 'Governance Audit',    'icon' => 'bi-shield-check', 'url' => app_url('management/audit.php')],
    ],
    'Account' => [
        ['id' => 'password', 'label' => 'Change Password', 'icon' => 'bi-shield-lock', 'url' => app_url('change_password.php')],
    ],
];

$adminGroups = [
    'Overview' => [
        ['id' => 'admin_dashboard', 'label' => 'Admin Head Overview', 'icon' => 'bi-speedometer2', 'url' => app_url('admin/dashboard.php')],
    ],
    'Admissions & Finance' => [
        ['id' => 'admin_admissions', 'label' => 'Admissions',     'icon' => 'bi-person-check',     'url' => app_url('admin/admissions.php')],
        ['id' => 'admin_payments',   'label' => 'Fee Payments',   'icon' => 'bi-cash-stack',       'url' => app_url('admin/payments.php')],
        ['id' => 'admin_courses',    'label' => 'Courses & Fees', 'icon' => 'bi-journal-bookmark', 'url' => app_url('admin/courses.php')],
        ['id' => 'admin_students',   'label' => 'Students',       'icon' => 'bi-people',           'url' => app_url('admin/students.php')],
    ],
    'Academic Control' => [
        ['id' => 'admin_academics', 'label' => 'Attendance & Class', 'icon' => 'bi-calendar3',      'url' => app_url('admin/academics.php')],
        ['id' => 'admin_calendar',  'label' => 'Academic Calendar',  'icon' => 'bi-calendar-event', 'url' => app_url('admin/calendar.php')],
        ['id' => 'admin_results',   'label' => 'Exam Results',       'icon' => 'bi-award',          'url' => app_url('admin/results.php')],
        ['id' => 'admin_library',   'label' => 'Campus Library',     'icon' => 'bi-book',           'url' => app_url('admin/library.php')],
    ],
    'Staff & Governance' => [
        ['id' => 'admin_staff',    'label' => 'Staff & Roles',  'icon' => 'bi-person-workspace','url' => app_url('admin/staff.php')],
        ['id' => 'admin_leaves',   'label' => 'Leave Requests', 'icon' => 'bi-calendar-range',  'url' => app_url('admin/leaves.php')],
        ['id' => 'admin_notices',  'label' => 'Notice Board',   'icon' => 'bi-megaphone',       'url' => app_url('admin/notices.php')],
        ['id' => 'admin_helpdesk', 'label' => 'Helpdesk Queue', 'icon' => 'bi-life-preserver',  'url' => app_url('admin/helpdesk.php')],
        ['id' => 'admin_audit',    'label' => 'Audit Logs',     'icon' => 'bi-shield-check',    'url' => app_url('admin/audit_logs.php')],
    ],
    'Account' => [
        ['id' => 'password', 'label' => 'Change Password', 'icon' => 'bi-shield-lock', 'url' => app_url('change_password.php')],
    ],
];

$navGroups = match ($portalMode) {
    'admin'      => $adminGroups,
    'teacher'    => $teacherGroups,
    'management' => $managementGroups,
    default      => $studentGroups,
};
$portalLabel = match ($portalMode) {
    'admin'      => 'Admin Head Portal',
    'teacher'    => 'Faculty Portal',
    'management' => 'Management Portal',
    default      => 'Student Portal',
};
?>
<aside id="portalSidebar" class="portal-sidebar no-print" aria-label="Primary Navigation">
  <div class="sidebar-brand">
    <img src="<?= e(app_url('assets/img/logo.svg')) ?>" alt="<?= e(COLLEGE_SHORT) ?> Logo">
    <div class="sidebar-brand-text">
      <div class="sidebar-brand-title"><?= e(COLLEGE_SHORT) ?></div>
      <div class="sidebar-brand-sub"><?= e($portalLabel) ?></div>
    </div>
  </div>

  <nav class="sidebar-nav">
    <?php foreach ($navGroups as $groupLabel => $links): ?>
      <div class="sidebar-section-label"><?= e($groupLabel) ?></div>
      <?php foreach ($links as $item): ?>
        <a href="<?= e($item['url']) ?>"
           class="sidebar-link <?= $activeNav === $item['id'] ? 'active' : '' ?>"
           title="<?= e($item['label']) ?>">
          <i class="bi <?= e($item['icon']) ?>" aria-hidden="true"></i>
          <span class="sidebar-label"><?= e($item['label']) ?></span>
        </a>
      <?php endforeach; ?>
    <?php endforeach; ?>
  </nav>

  <div class="sidebar-footer">
    <div class="fw-semibold text-white-50"><?= e(COLLEGE_NAME) ?></div>
    <div>Academic Year <?= e(CURRENT_ACADEMIC_YEAR) ?></div>
  </div>
</aside>
<script>
  (function () {
    var nav = document.querySelector('#portalSidebar .sidebar-nav');
    if (!nav) return;
    var key = 'portal_sidebar_scroll_' + <?= json_encode($portalMode) ?>;
    try {
      var saved = sessionStorage.getItem(key);
      if (saved !== null) {
        nav.scrollTop = parseInt(saved, 10) || 0;
      }
      var activeLink = nav.querySelector('.sidebar-link.active');
      if (activeLink) {
        var navRect = nav.getBoundingClientRect();
        var linkRect = activeLink.getBoundingClientRect();
        if (linkRect.top < navRect.top || linkRect.bottom > navRect.bottom) {
          activeLink.scrollIntoView({ block: 'nearest' });
        }
      }
      nav.addEventListener('scroll', function () {
        try { sessionStorage.setItem(key, String(nav.scrollTop)); } catch (e) {}
      }, { passive: true });
      nav.addEventListener('click', function (e) {
        if (e.target && e.target.closest('.sidebar-link')) {
          try { sessionStorage.setItem(key, String(nav.scrollTop)); } catch (err) {}
        }
      });
    } catch (e) {}
  })();
</script>
