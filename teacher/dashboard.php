<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/student_queries.php';

require_teacher();

$pdo = get_db();
$teacherId = (int) current_teacher_id();
$userId = (int) current_user_id();

$tStmt = $pdo->prepare(
    'SELECT t.*, d.name AS department_name, d.code AS department_code
     FROM teachers t
     INNER JOIN departments d ON d.id = t.department_id
     WHERE t.id = ? LIMIT 1'
);
$tStmt->execute([$teacherId]);
$teacher = $tStmt->fetch();

$nStmt = $pdo->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0');
$nStmt->execute([$userId]);
$unreadCount = (int) $nStmt->fetchColumn();

$subjStmt = $pdo->prepare(
    'SELECT ts.*, c.code AS course_code, c.name AS course_name
     FROM teacher_subjects ts
     INNER JOIN courses c ON c.id = ts.course_id
     WHERE ts.teacher_id = ?
     ORDER BY c.code ASC, ts.subject_code ASC'
);
$subjStmt->execute([$teacherId]);
$subjects = $subjStmt->fetchAll();

$subjectCodes = array_values(array_unique(array_column($subjects, 'subject_code')));
$courseIds    = array_values(array_unique(array_map('intval', array_column($subjects, 'course_id'))));

$enrolledStudents = 0;
if ($courseIds) {
    $in = implode(',', array_fill(0, count($courseIds), '?'));
    $cStmt = $pdo->prepare("SELECT COUNT(*) FROM students WHERE course_id IN ($in)");
    $cStmt->execute($courseIds);
    $enrolledStudents = (int) $cStmt->fetchColumn();
}

$pendingSubsStmt = $pdo->prepare(
    'SELECT COUNT(*)
     FROM assignment_submissions sub
     INNER JOIN assignments a ON a.id = sub.assignment_id
     WHERE a.teacher_id = ? AND sub.marks_awarded IS NULL'
);
$pendingSubsStmt->execute([$teacherId]);
$pendingToGrade = (int) $pendingSubsStmt->fetchColumn();

$asgCntStmt = $pdo->prepare('SELECT COUNT(*) FROM assignments WHERE teacher_id = ?');
$asgCntStmt->execute([$teacherId]);
$totalAssignments = (int) $asgCntStmt->fetchColumn();

$todayName = date('l');
$todayClasses = [];
if ($subjectCodes && $courseIds) {
    $cIn = implode(',', array_fill(0, count($courseIds), '?'));
    $sIn = implode(',', array_fill(0, count($subjectCodes), '?'));
    $ttStmt = $pdo->prepare(
        "SELECT ct.*, c.code AS course_code
         FROM course_timetable ct
         INNER JOIN courses c ON c.id = ct.course_id
         WHERE ct.day_of_week = ? AND ct.course_id IN ($cIn) AND ct.subject_code IN ($sIn)
         ORDER BY ct.start_time ASC"
    );
    $ttStmt->execute(array_merge([$todayName], $courseIds, $subjectCodes));
    $todayClasses = $ttStmt->fetchAll();
}

$recentSubStmt = $pdo->prepare(
    'SELECT sub.*, a.title AS assignment_title, a.subject_code, a.max_marks, s.first_name, s.last_name, s.register_no
     FROM assignment_submissions sub
     INNER JOIN assignments a ON a.id = sub.assignment_id
     INNER JOIN students s ON s.id = sub.student_id
     WHERE a.teacher_id = ?
     ORDER BY sub.submitted_at DESC LIMIT 5'
);
$recentSubStmt->execute([$teacherId]);
$recentSubmissions = $recentSubStmt->fetchAll();

$pageTitle = 'Faculty Dashboard';
$activeNav = 'teacher_dashboard';
$portalMode = 'teacher';
$breadcrumbs = [
    ['label' => 'Teacher Portal', 'url' => null],
    ['label' => 'Dashboard', 'url' => null],
];
require __DIR__ . '/../layout/header.php';
?>

<div class="page-header">
  <div>
    <h1 class="page-title">Welcome, <?= e($teacher['full_name'] ?? 'Faculty') ?></h1>
    <p class="page-subtitle">
      <?= e($teacher['employee_code'] ?? '') ?> &bull; <?= e($teacher['designation'] ?? '') ?> &bull; <?= e($teacher['department_name'] ?? '') ?>
    </p>
  </div>
  <div class="d-flex flex-wrap gap-2">
    <a href="<?= e(app_url('teacher/attendance.php')) ?>" class="btn-portal btn-portal-primary">
      <i class="bi bi-check2-square"></i> Mark Attendance
    </a>
    <a href="<?= e(app_url('teacher/assignments.php')) ?>" class="btn-portal btn-portal-outline">
      <i class="bi bi-journal-text"></i> Assignments
    </a>
  </div>
</div>

<section class="row g-3 mb-4">
  <div class="col-12 col-sm-6 col-lg-3">
    <div class="stat-card">
      <div class="stat-icon stat-icon-navy"><i class="bi bi-journal-bookmark-fill"></i></div>
      <div>
        <div class="stat-label">Assigned Subjects</div>
        <div class="stat-value"><?= count($subjects) ?></div>
        <div class="stat-meta"><?= e($teacher['department_code'] ?? '') ?> Department</div>
      </div>
    </div>
  </div>
  <div class="col-12 col-sm-6 col-lg-3">
    <div class="stat-card">
      <div class="stat-icon stat-icon-teal"><i class="bi bi-people-fill"></i></div>
      <div>
        <div class="stat-label">Course Students</div>
        <div class="stat-value"><?= $enrolledStudents ?></div>
        <div class="stat-meta">Across assigned courses</div>
      </div>
    </div>
  </div>
  <div class="col-12 col-sm-6 col-lg-3">
    <div class="stat-card">
      <div class="stat-icon stat-icon-royal"><i class="bi bi-file-earmark-check"></i></div>
      <div>
        <div class="stat-label">Assignments</div>
        <div class="stat-value"><?= $totalAssignments ?></div>
        <div class="stat-meta">Active coursework</div>
      </div>
    </div>
  </div>
  <div class="col-12 col-sm-6 col-lg-3">
    <div class="stat-card">
      <div class="stat-icon stat-icon-warning"><i class="bi bi-hourglass-split"></i></div>
      <div>
        <div class="stat-label">Pending Grading</div>
        <div class="stat-value"><?= $pendingToGrade ?></div>
        <div class="stat-meta">Submissions awaiting marks</div>
      </div>
    </div>
  </div>
</section>

<div class="row g-4">
  <div class="col-lg-6">
    <section class="portal-card h-100">
      <div class="portal-card-header">
        <h2 class="portal-card-title">My Assigned Subjects</h2>
        <a href="<?= e(app_url('teacher/attendance.php')) ?>" class="small fw-semibold">Take attendance</a>
      </div>
      <?php if (!$subjects): ?>
        <div class="empty-state">
          <i class="bi bi-journal-x"></i>
          <div>No subjects assigned yet. Contact the Admin Head.</div>
        </div>
      <?php else: ?>
        <div class="portal-table-wrap">
          <table class="portal-table portal-table-responsive">
            <thead><tr><th>Subject</th><th>Course</th><th>Sem</th></tr></thead>
            <tbody>
              <?php foreach ($subjects as $s): ?>
                <tr>
                  <td data-label="Subject">
                    <strong><?= e($s['subject_code']) ?></strong>
                    <div class="small text-muted"><?= e($s['subject_name']) ?></div>
                  </td>
                  <td data-label="Course"><?= e($s['course_code']) ?></td>
                  <td data-label="Sem">Sem <?= (int) $s['semester'] ?></td>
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
        <h2 class="portal-card-title"><?= e($todayName) ?> Teaching Schedule</h2>
        <a href="<?= e(app_url('teacher/timetable.php')) ?>" class="small fw-semibold">Full schedule</a>
      </div>
      <?php if (!$todayClasses): ?>
        <div class="empty-state">
          <i class="bi bi-calendar2-week"></i>
          <div class="fw-semibold">No classes scheduled today</div>
          <div class="small text-muted">Check your full weekly timetable for other days.</div>
        </div>
      <?php else: ?>
        <div class="d-flex flex-column gap-2">
          <?php foreach ($todayClasses as $tc): ?>
            <div class="p-3 rounded-3 border bg-light d-flex justify-content-between align-items-center flex-wrap gap-2">
              <div>
                <div class="fw-semibold small"><?= e($tc['subject_code']) ?> &mdash; <?= e($tc['subject_name']) ?></div>
                <div class="text-muted" style="font-size:12px;"><?= e($tc['course_code']) ?> &bull; Room <?= e($tc['room_no']) ?></div>
              </div>
              <span class="status-badge badge-info"><?= e(substr($tc['start_time'], 0, 5)) ?> - <?= e(substr($tc['end_time'], 0, 5)) ?></span>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>
  </div>
</div>

<section class="portal-card mt-4">
  <div class="portal-card-header">
    <h2 class="portal-card-title">Recent Student Submissions</h2>
    <a href="<?= e(app_url('teacher/assignments.php')) ?>" class="small fw-semibold">Grade submissions</a>
  </div>
  <?php if (!$recentSubmissions): ?>
    <div class="small text-muted">No student submissions yet.</div>
  <?php else: ?>
    <div class="portal-table-wrap">
      <table class="portal-table portal-table-responsive">
        <thead><tr><th>Student</th><th>Assignment</th><th>Submitted</th><th>Grade</th></tr></thead>
        <tbody>
          <?php foreach ($recentSubmissions as $sub): ?>
            <tr>
              <td data-label="Student">
                <div class="fw-semibold"><?= e(trim($sub['first_name'] . ' ' . $sub['last_name'])) ?></div>
                <div class="small text-muted"><?= e($sub['register_no'] ?: 'Pending') ?></div>
              </td>
              <td data-label="Assignment">
                <strong><?= e($sub['subject_code']) ?></strong> &bull; <?= e($sub['assignment_title']) ?>
              </td>
              <td data-label="Submitted" class="small text-muted"><?= e(format_datetime($sub['submitted_at'])) ?></td>
              <td data-label="Grade">
                <?php if ($sub['marks_awarded'] !== null): ?>
                  <span class="status-badge badge-success"><?= e((string) $sub['marks_awarded']) ?> / <?= (int) $sub['max_marks'] ?></span>
                <?php else: ?>
                  <span class="status-badge badge-warning">Pending</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<?php require __DIR__ . '/../layout/footer.php'; ?>
