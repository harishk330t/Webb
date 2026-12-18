<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/validators.php';

require_student();

$pdo = get_db();
$studentId = (int) current_student_id();

$tab    = clean_input($_GET['tab'] ?? 'admission');
$q      = clean_input($_GET['q'] ?? '');
$status = clean_input($_GET['status'] ?? '');
$sort   = clean_input($_GET['sort'] ?? '');
$dir    = strtolower(clean_input($_GET['dir'] ?? 'desc')) === 'asc' ? 'ASC' : 'DESC';
$page   = max(1, (int) ($_GET['page'] ?? 1));
$limit  = 10;
$offset = ($page - 1) * $limit;

if (!in_array($tab, ['admission', 'payments', 'leaves'], true)) {
    $tab = 'admission';
}

try {
    if ($tab === 'admission') {
        $sortMap = [
            'application_no' => 'a.application_no',
            'course_name'    => 'c.name',
            'status'         => 'a.status',
            'created_at'     => 'a.created_at',
        ];
        $orderCol = $sortMap[$sort] ?? 'a.created_at';

        $where = ['a.student_id = ?'];
        $params = [$studentId];
        if ($status !== '') {
            $where[] = 'a.status = ?';
            $params[] = $status;
        }
        if ($q !== '') {
            $where[] = '(a.application_no LIKE ? OR c.name LIKE ? OR a.full_name LIKE ?)';
            $like = '%' . $q . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }
        $whereSql = implode(' AND ', $where);

        $cntStmt = $pdo->prepare("SELECT COUNT(*) FROM admissions a INNER JOIN courses c ON c.id = a.course_id WHERE $whereSql");
        $cntStmt->execute($params);
        $total = (int) $cntStmt->fetchColumn();

        $sql = "SELECT a.*, c.name AS course_name, c.code AS course_code, d.name AS department_name
                FROM admissions a
                INNER JOIN courses c ON c.id = a.course_id
                INNER JOIN departments d ON d.id = c.department_id
                WHERE $whereSql
                ORDER BY $orderCol $dir
                LIMIT $limit OFFSET $offset";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        foreach ($rows as &$r) {
            $r['created_at_fmt'] = format_date($r['created_at']);
            $r['dob_fmt'] = format_date($r['dob']);
            $r['reviewed_at_fmt'] = format_datetime($r['reviewed_at']);
        }
    } elseif ($tab === 'payments') {
        $sortMap = [
            'receipt_no'     => 'fp.receipt_no',
            'amount'         => 'fp.amount',
            'payment_method' => 'fp.payment_method',
            'payment_status' => 'fp.payment_status',
            'paid_at'        => 'fp.paid_at',
        ];
        $orderCol = $sortMap[$sort] ?? 'fp.paid_at';

        $where = ['fp.student_id = ?'];
        $params = [$studentId];
        if ($status !== '') {
            $where[] = 'fp.payment_status = ?';
            $params[] = $status;
        }
        if ($q !== '') {
            $where[] = '(fp.receipt_no LIKE ? OR fp.transaction_id LIKE ? OR fp.payment_method LIKE ?)';
            $like = '%' . $q . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }
        $whereSql = implode(' AND ', $where);

        $cntStmt = $pdo->prepare("SELECT COUNT(*) FROM fee_payments fp WHERE $whereSql");
        $cntStmt->execute($params);
        $total = (int) $cntStmt->fetchColumn();

        $sql = "SELECT fp.*, c.name AS course_name, c.code AS course_code
                FROM fee_payments fp
                INNER JOIN courses c ON c.id = fp.course_id
                WHERE $whereSql
                ORDER BY $orderCol $dir
                LIMIT $limit OFFSET $offset";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        foreach ($rows as &$r) {
            $r['amount_fmt'] = format_inr($r['amount']);
            $r['balance_after_fmt'] = format_inr($r['balance_after']);
            $r['paid_at_fmt'] = format_datetime($r['paid_at']);
            $r['receipt_url'] = app_url('student/receipt.php?id=' . (int) $r['id']);
            $r['pdf_url'] = app_url('student/receipt.php?id=' . (int) $r['id'] . '&format=pdf');
        }
    } else {
        $sortMap = [
            'leave_ref_no' => 'la.leave_ref_no',
            'leave_type'   => 'la.leave_type',
            'start_date'   => 'la.start_date',
            'total_days'   => 'la.total_days',
            'status'       => 'la.status',
            'created_at'   => 'la.created_at',
        ];
        $orderCol = $sortMap[$sort] ?? 'la.created_at';

        $where = ['la.student_id = ?'];
        $params = [$studentId];
        if ($status !== '') {
            $where[] = 'la.status = ?';
            $params[] = $status;
        }
        if ($q !== '') {
            $where[] = '(la.leave_ref_no LIKE ? OR la.leave_type LIKE ? OR la.reason LIKE ?)';
            $like = '%' . $q . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }
        $whereSql = implode(' AND ', $where);

        $cntStmt = $pdo->prepare("SELECT COUNT(*) FROM leave_applications la WHERE $whereSql");
        $cntStmt->execute($params);
        $total = (int) $cntStmt->fetchColumn();

        $sql = "SELECT la.*
                FROM leave_applications la
                WHERE $whereSql
                ORDER BY $orderCol $dir
                LIMIT $limit OFFSET $offset";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        foreach ($rows as &$r) {
            $r['start_date_fmt'] = format_date($r['start_date']);
            $r['end_date_fmt'] = format_date($r['end_date']);
            $r['created_at_fmt'] = format_date($r['created_at']);
        }
    }

    json_response(true, 'Records fetched.', [
        'tab'         => $tab,
        'items'       => $rows,
        'total'       => $total,
        'page'        => $page,
        'per_page'    => $limit,
        'total_pages' => max(1, (int) ceil($total / $limit)),
    ]);
} catch (Throwable $ex) {
    app_log('ERROR', 'Status list API failed: ' . $ex->getMessage());
    json_response(false, 'Unable to load records right now. Please retry.', [], 500);
}
