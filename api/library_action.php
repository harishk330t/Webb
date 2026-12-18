<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/validators.php';

start_secure_session();
if (!is_logged_in()) {
    json_response(false, 'Authentication required.', ['redirect' => app_url('login.php')], 401);
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(false, 'Method not allowed.', [], 405);
}
verify_csrf_or_fail();

$pdo = get_db();
$role = current_user_role();
$action = clean_input($_POST['action'] ?? '');

if ($action === 'borrow') {
    if ($role !== 'student' || current_student_id() === null) {
        json_response(false, 'Student login required.', [], 403);
    }
    $studentId = (int) current_student_id();
    $userId    = (int) current_user_id();
    $bookId    = (int) ($_POST['book_id'] ?? 0);
    if ($bookId <= 0) {
        json_response(false, 'Invalid book selected.', [], 400);
    }

    try {
        $pdo->beginTransaction();

        $bStmt = $pdo->prepare('SELECT * FROM library_books WHERE id = ? LIMIT 1 FOR UPDATE');
        $bStmt->execute([$bookId]);
        $book = $bStmt->fetch();

        if (!$book) {
            $pdo->rollBack();
            json_response(false, 'Book not found in catalog.', [], 404);
        }
        if ((int) $book['available_copies'] <= 0) {
            $pdo->rollBack();
            json_response(false, 'No copies currently available for this title.', [], 409);
        }

        $dupStmt = $pdo->prepare("SELECT id FROM library_issues WHERE book_id = ? AND student_id = ? AND status IN ('Issued', 'Overdue') LIMIT 1");
        $dupStmt->execute([$bookId, $studentId]);
        if ($dupStmt->fetch()) {
            $pdo->rollBack();
            json_response(false, 'You already have an active copy of this book borrowed.', [], 409);
        }

        $cntStmt = $pdo->prepare("SELECT COUNT(*) FROM library_issues WHERE student_id = ? AND status IN ('Issued', 'Overdue')");
        $cntStmt->execute([$studentId]);
        if ((int) $cntStmt->fetchColumn() >= 4) {
            $pdo->rollBack();
            json_response(false, 'Maximum borrowing limit (4 books) reached. Return a book first.', [], 422);
        }

        $dueDate = date('Y-m-d', strtotime('+14 days'));
        $pdo->prepare('UPDATE library_books SET available_copies = available_copies - 1 WHERE id = ?')->execute([$bookId]);
        $pdo->prepare("INSERT INTO library_issues (book_id, student_id, issued_at, due_date, status) VALUES (?, ?, CURDATE(), ?, 'Issued')")
            ->execute([$bookId, $studentId, $dueDate]);
        $issueId = (int) $pdo->lastInsertId();

        add_notification($pdo, $userId, 'Library Book Issued', "Borrowed \"{$book['title']}\". Due date: " . format_date($dueDate) . '.', 'info', 'student/library.php');

        $pdo->commit();
        json_response(true, "Borrowed \"{$book['title']}\" (Due " . format_date($dueDate) . ').', ['issue_id' => $issueId], 201);
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        app_log('ERROR', 'Library borrow failed: ' . $ex->getMessage());
        json_response(false, 'Unable to borrow book.', [], 500);
    }
}

if ($action === 'return' || $action === 'admin_return') {
    $issueId = (int) ($_POST['issue_id'] ?? 0);
    if ($issueId <= 0) {
        json_response(false, 'Invalid issue ID.', [], 400);
    }

    try {
        $pdo->beginTransaction();
        $sql = "SELECT li.*, lb.title FROM library_issues li INNER JOIN library_books lb ON lb.id = li.book_id WHERE li.id = ?";
        $params = [$issueId];
        if ($action === 'return') {
            if ($role !== 'student' || current_student_id() === null) {
                $pdo->rollBack();
                json_response(false, 'Student login required.', [], 403);
            }
            $sql .= ' AND li.student_id = ?';
            $params[] = (int) current_student_id();
        } elseif ($role !== 'admin') {
            $pdo->rollBack();
            json_response(false, 'Admin login required.', [], 403);
        }

        $stmt = $pdo->prepare($sql . ' LIMIT 1 FOR UPDATE');
        $stmt->execute($params);
        $issue = $stmt->fetch();

        if (!$issue || $issue['status'] === 'Returned') {
            $pdo->rollBack();
            json_response(false, 'Active borrowed record not found.', [], 404);
        }

        $dueTs = strtotime((string) $issue['due_date']);
        $todayTs = strtotime(date('Y-m-d'));
        $overdueDays = $todayTs > $dueTs ? (int) floor(($todayTs - $dueTs) / 86400) : 0;
        $fine = round($overdueDays * 5.00, 2);

        $pdo->prepare("UPDATE library_issues SET status = 'Returned', returned_at = CURDATE(), fine_amount = ? WHERE id = ?")
            ->execute([$fine, $issueId]);
        $pdo->prepare('UPDATE library_books SET available_copies = LEAST(total_copies, available_copies + 1) WHERE id = ?')
            ->execute([(int) $issue['book_id']]);

        if ($role === 'admin') {
            record_admin_audit($pdo, (int) current_admin_id(), 'LIBRARY_RETURN', 'library_issue', $issueId, "Marked \"{$issue['title']}\" returned");
        }

        $pdo->commit();
        json_response(true, "Returned \"{$issue['title']}\"" . ($fine > 0 ? ' (Late fine: ' . format_inr($fine) . ')' : '.'), ['fine' => $fine]);
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        app_log('ERROR', 'Library return failed: ' . $ex->getMessage());
        json_response(false, 'Unable to process book return.', [], 500);
    }
}

if ($action === 'add_book') {
    if ($role !== 'admin') {
        json_response(false, 'Administrator login required.', [], 403);
    }
    $isbn   = clean_input($_POST['isbn'] ?? '');
    $title  = clean_input($_POST['title'] ?? '');
    $author = clean_input($_POST['author'] ?? '');
    $cat    = clean_input($_POST['category'] ?? '');
    $copies = (int) ($_POST['total_copies'] ?? 1);
    $shelf  = strtoupper(clean_input($_POST['shelf_location'] ?? 'SEC-A1'));

    $errors = [];
    if ($err = validate_required($isbn, 'ISBN', 4, 30)) $errors['isbn'] = $err;
    if ($err = validate_required($title, 'Book title', 2, 180)) $errors['title'] = $err;
    if ($err = validate_required($author, 'Author', 2, 120)) $errors['author'] = $err;
    if ($err = validate_required($cat, 'Category', 2, 60)) $errors['category'] = $err;
    if ($copies < 1 || $copies > 200) $errors['total_copies'] = 'Copies must be between 1 and 200.';

    if ($errors) {
        json_response(false, 'Please correct the highlighted book fields.', ['errors' => $errors], 422);
    }

    try {
        $chk = $pdo->prepare('SELECT id FROM library_books WHERE isbn = ? LIMIT 1');
        $chk->execute([$isbn]);
        if ($chk->fetch()) {
            json_response(false, 'A book with this ISBN already exists in the catalog.', ['errors' => ['isbn' => 'Duplicate ISBN.']], 409);
        }

        $ins = $pdo->prepare(
            'INSERT INTO library_books (isbn, title, author, category, total_copies, available_copies, shelf_location)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $ins->execute([$isbn, $title, $author, $cat, $copies, $copies, $shelf !== '' ? $shelf : 'SEC-A1']);
        $bookId = (int) $pdo->lastInsertId();

        record_admin_audit($pdo, (int) current_admin_id(), 'LIBRARY_BOOK_ADDED', 'library_book', $bookId, "Added book: $title ($copies copies)");
        json_response(true, "Added \"$title\" to library catalog.", ['book_id' => $bookId], 201);
    } catch (Throwable $ex) {
        app_log('ERROR', 'Library add book failed: ' . $ex->getMessage());
        json_response(false, 'Unable to add book to catalog.', [], 500);
    }
}

json_response(false, 'Unsupported library action.', [], 400);
