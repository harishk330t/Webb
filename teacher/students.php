<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/student_queries.php';

require_teacher();

$pdo       = get_db();
$teacherId = (int) current_teacher_id();

$allocStmt = $pdo->prepare(
    'SELECT ts.*, c.code AS course_code, c.name AS course_name
     FROM teacher_subjects ts
     INNER JOIN courses c ON c.id = ts.course_id
     WHERE ts.teacher_id = ?
     ORDER BY c.code ASC, ts.subject_code ASC'
);
$allocStmt->execute([$teacherId]);
$allocations = $allocStmt->fetchAll();

$courseIds = array_values(array_unique(array_map('intval', array_column($allocations, 'course_id'))));
$selectedCourseId = (int) ($_GET['course_id'] ?? 0);
if ($selectedCourseId > 0 && !in_array($selectedCourseId, $courseIds, true)) {
    $selectedCourseId = 0;
}

$filterCourses = $selectedCourseId > 0 ? [$selectedCourseId] : $courseIds;
$students = [];
$shortageAlerts = 0;

if ($filterCourses) {
    $in = implode(',', array_fill(0, count($filterCourses), '?'));
    $stmt = $pdo->prepare(
        "SELECT s.id, s.register_no, s.first_name, s.last_name, s.admission_status,
                c.code AS course_code, c.name AS course_name,
                u.email,
                COALESCE((SELECT SUM(sa.classes_attended) FROM student_attendance sa WHERE sa.student_id = s.id), 0) AS att_present,
                COALESCE((SELECT SUM(sa.classes_conducted) FROM student_attendance sa WHERE sa.student_id = s.id), 0) AS att_total,
                COALESCE((SELECT ROUND(AVG(sr.total_marks), 1) FROM student_results sr WHERE sr.student_id = s.id), 0) AS avg_marks
         FROM students s
         INNER JOIN users u ON u.id = s.user_id
         INNER JOIN courses c ON c.id = s.course_id
         WHERE s.course_id IN ($in)
         ORDER BY c.code ASC, s.first_name ASC, s.last_name ASC"
    );
    $stmt->execute($filterCourses);
    $students = $stmt->fetchAll();

    foreach ($students as $st) {
        $cond = (int) $st['att_total'];
        if ($cond > 0 && (((float) $st['att_present'] / $cond) * 100) < 75.0) {
            $shortageAlerts++;
        }
    }
}

$pageTitle = 'My Students & Progress';
$activeNav = 'teacher_students';
$portalMode = 'teacher';
$breadcrumbs = [
    ['label' => 'Teacher Portal', 'url' => app_url('teacher/dashboard.php')],
    ['label' => 'My Students', 'url' => null],
];
require __DIR__ . '/../layout/header.php';
?>

<div class="page-header">
  <div>
    <h1 class="page-title">My Students &amp; Academic Progress</h1>
    <p class="page-subtitle">Monitor attendance health, average exam scores, and status for students enrolled in your assigned courses.</p>
  </div>
  <div class="d-flex flex-wrap gap-2">
    <a href="<?= e(app_url('teacher/attendance.php')) ?>" class="btn-portal btn-portal-primary">
      <i class="bi bi-check2-square"></i> Mark Attendance
    </a>
    <a href="<?= e(app_url('teacher/results.php')) ?>" class="btn-portal btn-portal-outline">
      <i class="bi bi-award"></i> Enter Marks
    </a>
  </div>
</div>

<section class="row g-3 mb-4">
  <div class="col-12 col-sm-6">
    <div class="stat-card">
      <div class="stat-icon stat-icon-royal"><i class="bi bi-people-fill"></i></div>
      <div>
        <div class="stat-label">Students in Roster</div>
        <div class="stat-value"><?= count($students) ?></div>
        <div class="stat-meta">Across <?= count($filterCourses) ?> assigned course(s)</div>
      </div>
    </div>
  </div>
  <div class="col-12 col-sm-6">
    <div class="stat-card">
      <div class="stat-icon stat-icon-warning"><i class="bi bi-exclamation-triangle"></i></div>
      <div>
        <div class="stat-label">Attendance Shortage (&lt;75%)</div>
        <div class="stat-value"><?= $shortageAlerts ?></div>
        <div class="stat-meta">Students needing mentoring</div>
      </div>
    </div>
  </div>
</section>

<section class="portal-card">
  <div class="portal-card-header">
    <h2 class="portal-card-title">Enrolled Student Roster</h2>
    <?php if (count($courseIds) > 0): ?>
      <form method="get" class="d-flex gap-2">
        <select name="course_id" class="form-select-portal" style="min-width:190px;" onchange="this.form.submit()">
          <option value="0">All Assigned Courses</option>
          <?php
            $seenCourses = [];
            foreach ($allocations as $al):
              $cid = (int) $al['course_id'];
              if (isset($seenCourses[$cid])) continue;
              $seenCourses[$cid] = true;
          ?>
            <option value="<?= $cid ?>" <?= $selectedCourseId === $cid ? 'selected' : '' ?>>
              <?= e($al['course_code']) ?> &mdash; <?= e($al['course_name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </form>
    <?php endif; ?>
  </div>

  <?php if (!$students): ?>
    <div class="empty-state">
      <i class="bi bi-people"></i>
      <div class="fw-semibold">No Enrolled Students Found</div>
      <div class="small text-muted">Students assigned to your teaching courses will appear here.</div>
    </div>
  <?php else: ?>
    <div class="portal-table-wrap">
      <table class="portal-table portal-table-responsive">
        <thead>
          <tr>
            <th>Student</th>
            <th>Register No. &amp; Course</th>
            <th>Overall Attendance</th>
            <th>Avg Score</th>
            <th>Admission</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($students as $st): ?>
            <?php
              $attP = (int) $st['att_present'];
              $attT = (int) $st['att_total'];
              $attPct = $attT > 0 ? round(($attP / $attT) * 100, 1) : 0.0;
              $avgMarks = (float) $st['avg_marks'];
            ?>
            <tr>
              <td data-label="Student">
                <div class="fw-semibold"><?= e(trim($st['first_name'] . ' ' . $st['last_name'])) ?></div>
                <div class="small text-muted"><?= e($st['email']) ?></div>
              </td>
              <td data-label="Register No. &amp; Course">
                <strong><?= e($st['register_no'] ?: 'Pending') ?></strong>
                <div class="small text-muted"><?= e($st['course_code']) ?></div>
              </td>
              <td data-label="Overall Attendance">
                <?php if ($attT > 0): ?>
                  <span class="status-badge <?= $attPct >= 75 ? 'badge-success' : 'badge-warning' ?>">
                    <?= number_format($attPct, 1) ?>% (<?= $attP ?>/<?= $attT ?>)
                  </span>
                <?php else: ?>
                  <span class="small text-muted">Not logged</span>
                <?php endif; ?>
              </td>
              <td data-label="Avg Score">
                <?= $avgMarks > 0 ? number_format($avgMarks, 1) . ' / 100' : '<span class="small text-muted">—</span>' ?>
              </td>
              <td data-label="Admission"><?= render_badge_html($st['admission_status']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<?php require __DIR__ . '/../layout/footer.php'; ?>
