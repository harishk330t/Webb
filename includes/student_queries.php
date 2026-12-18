<?php
declare(strict_types=1);

/**
 * Shared server-side queries for student dashboard, fees, admission, leaves, and profile.
 */

function get_student_fee_summary(PDO $pdo, int $studentId, ?int $courseId): array
{
    $totalFee = 0.00;
    $paidFee  = 0.00;
    $feeBreakdown = null;

    if ($courseId !== null && $courseId > 0) {
        $fStmt = $pdo->prepare(
            'SELECT fs.*, c.code AS course_code, c.name AS course_name
             FROM fee_structures fs
             INNER JOIN courses c ON c.id = fs.course_id
             WHERE fs.course_id = ? LIMIT 1'
        );
        $fStmt->execute([$courseId]);
        $feeBreakdown = $fStmt->fetch() ?: null;
        if ($feeBreakdown) {
            $totalFee = (float) $feeBreakdown['total_fee'];
        }
    }

    $pStmt = $pdo->prepare(
        "SELECT COALESCE(SUM(amount), 0) AS total_paid
         FROM fee_payments
         WHERE student_id = ? AND payment_status = 'Successful'"
    );
    $pStmt->execute([$studentId]);
    $paidFee = round((float) $pStmt->fetchColumn(), 2);

    $sStmt = $pdo->prepare(
        "SELECT COALESCE(SUM(waiver_amount), 0)
         FROM student_scholarships
         WHERE student_id = ? AND status = 'Approved'"
    );
    $sStmt->execute([$studentId]);
    $waiver = round((float) $sStmt->fetchColumn(), 2);

    $netFee = max(0.00, round($totalFee - $waiver, 2));
    $pendingFee = max(0.00, round($netFee - $paidFee, 2));
    $percentPaid = $netFee > 0 ? min(100, (int) round(($paidFee / $netFee) * 100)) : ($totalFee > 0 ? 100 : 0);

    return [
        'total_fee'          => $totalFee,
        'scholarship_waiver' => $waiver,
        'net_fee'            => $netFee,
        'paid_fee'           => $paidFee,
        'pending_fee'        => $pendingFee,
        'percent_paid'       => $percentPaid,
        'fee_structure'      => $feeBreakdown,
    ];
}

function get_student_admission(PDO $pdo, int $studentId): ?array
{
    $stmt = $pdo->prepare(
        "SELECT a.*, c.code AS course_code, c.name AS course_name, d.name AS department_name,
                doc.id AS doc_id, doc.original_name AS doc_name, doc.mime_type AS doc_mime, doc.file_size AS doc_size
         FROM admissions a
         INNER JOIN courses c ON c.id = a.course_id
         INNER JOIN departments d ON d.id = c.department_id
         LEFT JOIN admission_documents doc ON doc.admission_id = a.id AND doc.doc_type = 'Marksheet'
         WHERE a.student_id = ? LIMIT 1"
    );
    $stmt->execute([$studentId]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function get_student_leave_stats(PDO $pdo, int $studentId): array
{
    $stmt = $pdo->prepare(
        "SELECT
            COUNT(*) AS total_leaves,
            SUM(CASE WHEN status = 'Pending' THEN 1 ELSE 0 END) AS pending_leaves,
            SUM(CASE WHEN status = 'Approved' THEN 1 ELSE 0 END) AS approved_leaves
         FROM leave_applications
         WHERE student_id = ?"
    );
    $stmt->execute([$studentId]);
    $row = $stmt->fetch() ?: [];
    return [
        'total_leaves'    => (int) ($row['total_leaves'] ?? 0),
        'pending_leaves'  => (int) ($row['pending_leaves'] ?? 0),
        'approved_leaves' => (int) ($row['approved_leaves'] ?? 0),
    ];
}

function get_student_attendance_summary(PDO $pdo, int $studentId): array
{
    $stmt = $pdo->prepare(
        'SELECT COALESCE(SUM(classes_attended), 0) AS attended,
                COALESCE(SUM(classes_conducted), 0) AS conducted,
                COUNT(*) AS subject_count
         FROM student_attendance
         WHERE student_id = ?'
    );
    $stmt->execute([$studentId]);
    $row = $stmt->fetch() ?: [];
    $attended = (int) ($row['attended'] ?? 0);
    $conducted = (int) ($row['conducted'] ?? 0);
    $pct = $conducted > 0 ? round(($attended / $conducted) * 100, 1) : 0.0;

    return [
        'attended'      => $attended,
        'conducted'     => $conducted,
        'subject_count' => (int) ($row['subject_count'] ?? 0),
        'percentage'    => $pct,
        'eligible'      => $conducted > 0 ? ($pct >= 75.0) : null,
    ];
}

function render_badge_html(string $status): string
{
    $map = [
        'Approved'     => ['badge-success', 'bi-check-circle-fill'],
        'Successful'   => ['badge-success', 'bi-check-circle-fill'],
        'Pending'      => ['badge-warning', 'bi-clock-fill'],
        'Under Review' => ['badge-warning', 'bi-hourglass-split'],
        'Submitted'    => ['badge-info',    'bi-send-check-fill'],
        'Rejected'     => ['badge-danger',  'bi-x-circle-fill'],
        'Failed'       => ['badge-danger',  'bi-x-octagon-fill'],
        'Cancelled'    => ['badge-neutral', 'bi-slash-circle'],
        'Not Applied'  => ['badge-neutral', 'bi-dash-circle'],
    ];
    [$cls, $icon] = $map[$status] ?? ['badge-neutral', 'bi-info-circle'];
    return '<span class="status-badge ' . e($cls) . '"><i class="bi ' . e($icon) . '" aria-hidden="true"></i> ' . e($status) . '</span>';
}
