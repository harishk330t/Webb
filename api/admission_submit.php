<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/validators.php';
require_once __DIR__ . '/../includes/student_queries.php';

require_student();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(false, 'Method not allowed.', [], 405);
}
verify_csrf_or_fail();

$pdo = get_db();
$studentId = (int) current_student_id();
$userId = (int) current_user_id();

$fullName       = clean_input($_POST['full_name'] ?? '');
$email          = strtolower(clean_input($_POST['email'] ?? ''));
$mobile         = clean_input($_POST['mobile'] ?? '');
$dob            = clean_input($_POST['dob'] ?? '');
$gender         = clean_input($_POST['gender'] ?? '');
$guardianName   = clean_input($_POST['guardian_name'] ?? '');
$guardianMobile = clean_input($_POST['guardian_mobile'] ?? '');
$addressLine    = clean_input($_POST['address_line'] ?? '');
$city           = clean_input($_POST['city'] ?? '');
$state          = clean_input($_POST['state'] ?? '');
$pinCode        = clean_input($_POST['pin_code'] ?? '');
$prevQual       = clean_input($_POST['previous_qualification'] ?? '');
$boardUniv      = clean_input($_POST['board_university'] ?? '');
$percentageRaw  = clean_input($_POST['percentage'] ?? '');
$courseId       = (int) ($_POST['course_id'] ?? 0);
$studyMode      = clean_input($_POST['study_mode'] ?? '');

$errors = [];
if ($err = validate_required($fullName, 'Full name', 2, 160)) $errors['full_name'] = $err;
if ($err = validate_email_addr($email)) $errors['email'] = $err;
if ($err = validate_mobile_in($mobile, 'Mobile number')) $errors['mobile'] = $err;
if ($err = validate_date_iso($dob, 'Date of birth')) {
    $errors['dob'] = $err;
} else {
    $dobDate = new DateTimeImmutable($dob);
    $today = new DateTimeImmutable('today');
    $age = $dobDate->diff($today)->y;
    if ($dobDate >= $today || $age < 15 || $age > 60) {
        $errors['dob'] = 'Applicant age must be between 15 and 60 years.';
    }
}
if ($err = validate_enum_value($gender, ['Male', 'Female', 'Other', 'Prefer not to say'], 'gender')) {
    $errors['gender'] = $err;
}
if ($err = validate_required($guardianName, 'Guardian name', 2, 120)) $errors['guardian_name'] = $err;
if ($err = validate_mobile_in($guardianMobile, 'Guardian mobile number')) $errors['guardian_mobile'] = $err;
if ($err = validate_required($addressLine, 'Address line', 5, 255)) $errors['address_line'] = $err;
if ($err = validate_required($city, 'City', 2, 100)) $errors['city'] = $err;
if ($err = validate_required($state, 'State', 2, 100)) $errors['state'] = $err;
if ($err = validate_pin_in($pinCode)) $errors['pin_code'] = $err;
if ($err = validate_required($prevQual, 'Previous qualification', 2, 120)) $errors['previous_qualification'] = $err;
if ($err = validate_required($boardUniv, 'Board / University', 2, 120)) $errors['board_university'] = $err;

if ($percentageRaw === '' || !is_numeric($percentageRaw)) {
    $errors['percentage'] = 'Enter a valid percentage between 35.00 and 100.00.';
} else {
    $pct = round((float) $percentageRaw, 2);
    if ($pct < 35.0 || $pct > 100.0) {
        $errors['percentage'] = 'Percentage must be between 35.00 and 100.00.';
    }
}

if ($courseId <= 0) {
    $errors['course_id'] = 'Please select a course.';
}
if ($err = validate_enum_value($studyMode, ['Full-Time', 'Part-Time', 'Online / Hybrid'], 'preferred mode of study')) {
    $errors['study_mode'] = $err;
}

// Optional Marksheet / Academic Proof upload validation
$uploadedDoc = null;
if (isset($_FILES['marksheet']) && (int) $_FILES['marksheet']['error'] !== UPLOAD_ERR_NO_FILE) {
    $file = $_FILES['marksheet'];
    if ((int) $file['error'] !== UPLOAD_ERR_OK) {
        $errors['marksheet'] = 'File upload failed. Please choose a valid PDF, JPG, or PNG file under 2 MB.';
    } elseif ((int) $file['size'] <= 0 || (int) $file['size'] > 2 * 1024 * 1024) {
        $errors['marksheet'] = 'Marksheet file must be between 1 KB and 2 MB.';
    } else {
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $detectedMime = (string) $finfo->file((string) $file['tmp_name']);
        $mimeExtMap = [
            'application/pdf' => 'pdf',
            'image/jpeg'      => 'jpg',
            'image/png'       => 'png',
        ];
        if (!isset($mimeExtMap[$detectedMime])) {
            $errors['marksheet'] = 'Only PDF, JPG, or PNG marksheet files are permitted.';
        } else {
            $origName = basename((string) ($file['name'] ?? 'marksheet.' . $mimeExtMap[$detectedMime]));
            $origName = preg_replace('/[^\w.\- ]+/', '_', $origName) ?: ('marksheet.' . $mimeExtMap[$detectedMime]);
            $uploadedDoc = [
                'tmp_name'      => (string) $file['tmp_name'],
                'original_name' => substr($origName, 0, 200),
                'mime_type'     => $detectedMime,
                'ext'           => $mimeExtMap[$detectedMime],
                'file_size'     => (int) $file['size'],
            ];
        }
    }
}

if ($errors) {
    json_response(false, 'Please correct the highlighted fields and try again.', ['errors' => $errors], 422);
}

try {
    $pdo->beginTransaction();

    // Lock student row to prevent concurrent duplicate submissions
    $lockStmt = $pdo->prepare('SELECT id FROM students WHERE id = ? FOR UPDATE');
    $lockStmt->execute([$studentId]);

    $dupStmt = $pdo->prepare('SELECT id, application_no FROM admissions WHERE student_id = ? OR email = ? LIMIT 1');
    $dupStmt->execute([$studentId, $email]);
    $existing = $dupStmt->fetch();
    if ($existing) {
        $pdo->rollBack();
        json_response(
            false,
            'An active admission application (' . $existing['application_no'] . ') already exists for your account or email.',
            ['errors' => ['email' => 'An admission application already exists for this email or student account.']],
            409
        );
    }

    // Verify selected course is active
    $cStmt = $pdo->prepare('SELECT id, name, code FROM courses WHERE id = ? AND is_active = 1 LIMIT 1');
    $cStmt->execute([$courseId]);
    $course = $cStmt->fetch();
    if (!$course) {
        $pdo->rollBack();
        json_response(false, 'Selected course is not currently open for admissions.', ['errors' => ['course_id' => 'Select an active course.']], 422);
    }

    // Generate APP-YYYY-00001
    $year = date('Y');
    $seqStmt = $pdo->prepare("SELECT COUNT(*) FROM admissions WHERE application_no LIKE ?");
    $seqStmt->execute(["APP-$year-%"]);
    $nextNum = (int) $seqStmt->fetchColumn() + 1;
    do {
        $appNo = sprintf('APP-%s-%05d', $year, $nextNum);
        $chk = $pdo->prepare('SELECT id FROM admissions WHERE application_no = ? LIMIT 1');
        $chk->execute([$appNo]);
        $exists = $chk->fetch();
        if ($exists) {
            $nextNum++;
        }
    } while ($exists);

    $addressSummary = sprintf('%s, %s, %s - %s', $addressLine, $city, $state, $pinCode);

    $insStmt = $pdo->prepare(
        "INSERT INTO admissions
         (student_id, course_id, application_no, academic_year, full_name, email, mobile, dob, gender,
          guardian_name, guardian_mobile, address_summary, previous_qualification, board_university, percentage, study_mode, status)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Submitted')"
    );
    $insStmt->execute([
        $studentId,
        $courseId,
        $appNo,
        CURRENT_ACADEMIC_YEAR,
        $fullName,
        $email,
        $mobile,
        $dob,
        $gender,
        $guardianName,
        $guardianMobile,
        $addressSummary,
        $prevQual,
        $boardUniv,
        number_format((float) $percentageRaw, 2, '.', ''),
        $studyMode,
    ]);
    $admissionId = (int) $pdo->lastInsertId();

    $savedFilePath = null;
    if ($uploadedDoc !== null) {
        $uploadDir = APP_ROOT . '/uploads/admissions';
        if (!is_dir($uploadDir)) {
            @mkdir($uploadDir, 0755, true);
        }
        $storedName = bin2hex(random_bytes(16)) . '.' . $uploadedDoc['ext'];
        $destPath = $uploadDir . '/' . $storedName;
        if (!move_uploaded_file($uploadedDoc['tmp_name'], $destPath)) {
            throw new RuntimeException('Failed to store uploaded marksheet.');
        }
        $savedFilePath = $destPath;

        $docStmt = $pdo->prepare(
            "INSERT INTO admission_documents (admission_id, student_id, doc_type, original_name, stored_name, mime_type, file_size)
             VALUES (?, ?, 'Marksheet', ?, ?, ?, ?)"
        );
        $docStmt->execute([
            $admissionId,
            $studentId,
            $uploadedDoc['original_name'],
            $storedName,
            $uploadedDoc['mime_type'],
            $uploadedDoc['file_size'],
        ]);
    }

    // Sync student status & profile record
    $pdo->prepare("UPDATE students SET course_id = ?, admission_status = 'Submitted' WHERE id = ?")
        ->execute([$courseId, $studentId]);

    $pdo->prepare(
        'UPDATE student_profiles
         SET dob = ?, gender = ?, mobile = ?, guardian_name = ?, guardian_mobile = ?,
             address_line = ?, city = ?, state = ?, pin_code = ?,
             previous_school = ?, board_university = ?, percentage = ?
         WHERE student_id = ?'
    )->execute([
        $dob, $gender, $mobile, $guardianName, $guardianMobile,
        $addressLine, $city, $state, $pinCode,
        $prevQual, $boardUniv, number_format((float) $percentageRaw, 2, '.', ''),
        $studentId,
    ]);

    add_notification(
        $pdo,
        $userId,
        'Admission Application Submitted',
        "Application $appNo for {$course['name']} has been submitted and is awaiting review.",
        'info',
        'student/status.php'
    );

    $pdo->commit();

    // Retrieve fresh summary directly from DB
    $summary = get_student_admission($pdo, $studentId);
    $summary['created_at_fmt'] = format_date($summary['created_at'] ?? '');
    $summary['dob_fmt'] = format_date($summary['dob'] ?? '');
    $summary['doc_url'] = !empty($summary['doc_id']) ? app_url('api/document_download.php?id=' . (int) $summary['doc_id']) : '';

    json_response(true, "Admission application $appNo submitted successfully.", ['admission' => $summary], 201);
} catch (Throwable $ex) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    if (!empty($savedFilePath) && is_file($savedFilePath)) {
        @unlink($savedFilePath);
    }
    app_log('ERROR', 'Admission submit failed: ' . $ex->getMessage());
    json_response(false, 'Unable to submit admission application right now. Please try again.', [], 500);
}
