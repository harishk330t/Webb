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

$stmt = $pdo->prepare('SELECT * FROM student_results WHERE student_id = ? ORDER BY semester ASC, subject_code ASC');
$stmt->execute([$studentId]);
$results = $stmt->fetchAll();

$totalCredits = 0;
$weightedPoints = 0.0;
$passedCount = 0;

foreach ($results as $r) {
    $cred = (int) $r['credits'];
    $gp   = (float) $r['grade_point'];
    $totalCredits += $cred;
    $weightedPoints += ($cred * $gp);
    if ($r['result_status'] === 'Pass') {
        $passedCount++;
    }
}
$sgpa = $totalCredits > 0 ? round($weightedPoints / $totalCredits, 2) : 0.00;

$pageTitle = 'Exam Results & GPA';
$activeNav = 'results';
$portalMode = 'student';
$breadcrumbs = [
    ['label' => 'Dashboard', 'url' => app_url('student/dashboard.php')],
    ['label' => 'Exam Results & GPA', 'url' => null],
];
require __DIR__ . '/../layout/header.php';
?>

<div class="page-header no-print">
  <div>
    <h1 class="page-title">Examination Results &amp; Grade Card</h1>
    <p class="page-subtitle">Semester-wise marks breakdown, credit summary, and calculated SGPA / CGPA.</p>
  </div>
  <?php if ($results): ?>
    <button type="button" onclick="window.print()" class="btn-portal btn-portal-outline">
      <i class="bi bi-printer"></i> Print Grade Card
    </button>
  <?php endif; ?>
</div>

<?php if (!$results): ?>
  <section class="portal-card">
    <div class="empty-state">
      <i class="bi bi-award"></i>
      <div class="fw-semibold">No Exam Results Published Yet</div>
      <div class="small text-muted">Provisional semester grades and SGPA will appear here once published by the Controller of Examinations.</div>
    </div>
  </section>
<?php else: ?>
  <section class="row g-3 mb-4">
    <div class="col-12 col-sm-6 col-lg-4">
      <div class="stat-card">
        <div class="stat-icon stat-icon-royal"><i class="bi bi-award-fill"></i></div>
        <div>
          <div class="stat-label">Calculated SGPA</div>
          <div class="stat-value"><?= number_format($sgpa, 2) ?> / 10</div>
          <div class="stat-meta"><?= e($student['register_no'] ?: 'Provisional') ?></div>
        </div>
      </div>
    </div>
    <div class="col-12 col-sm-6 col-lg-4">
      <div class="stat-card">
        <div class="stat-icon stat-icon-navy"><i class="bi bi-layers-fill"></i></div>
        <div>
          <div class="stat-label">Total Credits</div>
          <div class="stat-value"><?= $totalCredits ?></div>
          <div class="stat-meta"><?= count($results) ?> subjects evaluated</div>
        </div>
      </div>
    </div>
    <div class="col-12 col-sm-12 col-lg-4">
      <div class="stat-card">
        <div class="stat-icon stat-icon-success"><i class="bi bi-check2-all"></i></div>
        <div>
          <div class="stat-label">Subjects Cleared</div>
          <div class="stat-value"><?= $passedCount ?> / <?= count($results) ?></div>
          <div class="stat-meta"><?= $passedCount === count($results) ? 'All subjects passed' : 'Check reappear subjects' ?></div>
        </div>
      </div>
    </div>
  </section>

  <section class="portal-card">
    <div class="portal-card-header">
      <div>
        <h2 class="portal-card-title">Provisional Grade Sheet &mdash; Semester 1</h2>
        <div class="small text-muted"><?= e(trim($student['first_name'] . ' ' . $student['last_name'])) ?> &bull; <?= e($student['course_name'] ?? '') ?></div>
      </div>
      <span class="status-badge badge-success">SGPA: <?= number_format($sgpa, 2) ?></span>
    </div>
    <div class="portal-table-wrap">
      <table class="portal-table portal-table-responsive">
        <thead>
          <tr>
            <th>Subject</th>
            <th>Credits</th>
            <th>Internal (40)</th>
            <th>External (60)</th>
            <th>Total (100)</th>
            <th>Grade</th>
            <th>Result</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($results as $r): ?>
            <tr>
              <td data-label="Subject">
                <strong><?= e($r['subject_code']) ?></strong>
                <div class="small text-muted"><?= e($r['subject_name']) ?></div>
              </td>
              <td data-label="Credits"><?= (int) $r['credits'] ?></td>
              <td data-label="Internal"><?= e(number_format((float) $r['internal_marks'], 1)) ?></td>
              <td data-label="External"><?= e(number_format((float) $r['external_marks'], 1)) ?></td>
              <td data-label="Total"><strong><?= e(number_format((float) $r['total_marks'], 1)) ?></strong></td>
              <td data-label="Grade">
                <span class="status-badge badge-info"><?= e($r['grade']) ?> (<?= e(number_format((float) $r['grade_point'], 1)) ?>)</span>
              </td>
              <td data-label="Result">
                <span class="status-badge <?= $r['result_status'] === 'Pass' ? 'badge-success' : 'badge-danger' ?>">
                  <?= e($r['result_status']) ?>
                </span>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>
<?php endif; ?>

<?php require __DIR__ . '/../layout/footer.php'; ?>
