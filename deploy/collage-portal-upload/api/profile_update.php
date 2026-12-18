<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/validators.php';

require_student();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(false, 'Method not allowed.', [], 405);
}
verify_csrf_or_fail();

// Reject attempts to tamper with administration-managed fields
$forbiddenKeys = ['register_no', 'course_id', 'admission_status', 'email', 'total_fee', 'student_id'];
foreach ($forbiddenKeys as $fk) {
    if (array_key_exists($fk, $_POST)) {
        json_response(false, 'Attempted update of administration-managed field (' . $fk . ') is not permitted.', [], 403);
    }
}

$pdo = get_db();
$studentId = (int) current_student_id();

$mobile         = clean_input($_POST['mobile'] ?? '');
$guardianMobile = clean_input($_POST['guardian_mobile'] ?? '');
$addressLine    = clean_input($_POST['address_line'] ?? '');
$city           = clean_input($_POST['city'] ?? '');
$state          = clean_input($_POST['state'] ?? '');
$pinCode        = clean_input($_POST['pin_code'] ?? '');

$errors = [];
if ($err = validate_mobile_in($mobile, 'Mobile number')) $errors['mobile'] = $err;
if ($guardianMobile !== '' && ($err = validate_mobile_in($guardianMobile, 'Guardian mobile number'))) {
    $errors['guardian_mobile'] = $err;
}
if ($err = validate_required($addressLine, 'Address line', 5, 255)) $errors['address_line'] = $err;
if ($err = validate_required($city, 'City', 2, 100)) $errors['city'] = $err;
if ($err = validate_required($state, 'State', 2, 100)) $errors['state'] = $err;
if ($err = validate_pin_in($pinCode)) $errors['pin_code'] = $err;

if ($errors) {
    json_response(false, 'Please correct the profile fields below.', ['errors' => $errors], 422);
}

try {
    $stmt = $pdo->prepare(
        'UPDATE student_profiles
         SET mobile = ?, guardian_mobile = ?, address_line = ?, city = ?, state = ?, pin_code = ?
         WHERE student_id = ?'
    );
    $stmt->execute([$mobile, $guardianMobile, $addressLine, $city, $state, $pinCode, $studentId]);

    json_response(true, 'Contact details updated successfully.', [
        'profile' => [
            'mobile'          => $mobile,
            'guardian_mobile' => $guardianMobile,
            'address_line'    => $addressLine,
            'city'            => $city,
            'state'           => $state,
            'pin_code'        => $pinCode,
        ],
    ]);
} catch (Throwable $ex) {
    app_log('ERROR', 'Profile update failed: ' . $ex->getMessage());
    json_response(false, 'Unable to update profile right now. Please try again.', [], 500);
}
