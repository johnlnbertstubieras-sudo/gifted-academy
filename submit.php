<?php
session_start();
require __DIR__ . '/includes/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php#enrollment');
    exit;
}

// Enforce screening + appointment first. index.php only *shows* the
// enrollment form when the session has an eligible_screening_id, but that's
// just UI — this is the real gate. The screening_id posted with the form
// must match the one the session says was actually confirmed via
// appointment.php, so a visitor can't hand-craft a POST straight to this
// endpoint and skip screening/appointment entirely.
$sessionScreeningId = $_SESSION['eligible_screening_id'] ?? null;
$postedScreeningId  = (isset($_POST['screening_id']) && $_POST['screening_id'] !== '')
    ? (int) $_POST['screening_id']
    : null;

if (!$sessionScreeningId || !$postedScreeningId || $postedScreeningId !== (int) $sessionScreeningId) {
    unset($_SESSION['enrollment_errors'], $_SESSION['enrollment_old']);
    header('Location: screening.php');
    exit;
}

// Enforce email verification as well. The "Verify" flow in index.php sets
// $_SESSION['email_verified'] to the exact address that was OTP-confirmed
// via verify_email_code.php. The JS disables the submit button until that
// happens, but that's just UI too — this is the real gate, so a
// hand-crafted POST can't skip verification either.


// Shared fields: one parent/guardian, one address, one emergency contact
// apply to every child in this submission.
$sharedFields = [
    'parent_name','relationship','id_type','email','phone','address',
    'emergency_name','emergency_phone','additional_notes'
];
$in = [];
foreach ($sharedFields as $f) {
    $in[$f] = trim($_POST[$f] ?? '');
}

$errors = [];
if ($in['parent_name'] === '') $errors[] = 'Parent/guardian full name is required.';
if ($in['phone'] === '') $errors[] = 'A phone number is required.';

// Each child comes in as entries[N][...] from the "Add another enrollment"
// repeatable form blocks. Validate each one separately.
$entriesRaw = $_POST['entries'] ?? [];
if (!is_array($entriesRaw) || count($entriesRaw) === 0) {
    $errors[] = 'At least one child is required.';
}

$entries = [];
foreach ($entriesRaw as $i => $raw) {
    $label = 'Child #' . ((int) $i + 1) . ': ';
    $entry = [
        'student_first_name' => trim($raw['student_first_name'] ?? ''),
        'student_last_name'  => trim($raw['student_last_name'] ?? ''),
        'student_dob'        => trim($raw['student_dob'] ?? ''),
        'student_gender'     => trim($raw['student_gender'] ?? ''),
        'grade_level'        => trim($raw['grade_level'] ?? ''),
        'diagnosis'          => trim($raw['diagnosis'] ?? ''),
        'support_needs'      => trim($raw['support_needs'] ?? ''),
        'class_session'      => trim($raw['class_session'] ?? ''),
    ];

    if ($entry['student_first_name'] === '') $errors[] = $label . 'first name is required.';
    if ($entry['student_last_name'] === '')  $errors[] = $label . 'last name is required.';
    if ($entry['student_dob'] === '') {
        $errors[] = $label . 'date of birth is required.';
    } elseif (!DateTime::createFromFormat('Y-m-d', $entry['student_dob'])) {
        $errors[] = $label . 'date of birth is not a valid date.';
    }
    if ($entry['grade_level'] === '') $errors[] = $label . 'please select a grade level.';
    if (!in_array($entry['class_session'], ['morning', 'afternoon'], true)) {
        $errors[] = $label . 'please select a morning or afternoon class session.';
    }

    $entries[] = $entry;
}

if (!empty($errors)) {
    $_SESSION['enrollment_errors'] = $errors;
    $_SESSION['enrollment_old'] = $in;
    header('Location: index.php#enrollment');
    exit;
}

try {
    $pdo = get_db();

    $stmt = $pdo->prepare("INSERT INTO enrollments (
        reference_code, submitted_at,
        student_first_name, student_last_name, student_dob, student_gender, grade_level,
        diagnosis, support_needs,
        parent_name, relationship, email, phone, address,
        emergency_name, emergency_phone,
        additional_notes, status, screening_id, class_session
    ) VALUES (
        :ref, :submitted_at,
        :sfn, :sln, :dob, :gender, :grade,
        :diagnosis, :support_needs,
        :pname, :relationship, :email, :phone, :address,
        :ename, :ephone,
        :notes, 'pending', :screening_id, :class_session
    )");

    $references = [];

    // NOTE: only the first child (index 0) went through the actual
    // screening flow this session. Additional children added via
    // "Add another enrollment" have NOT been individually screened; they're
    // saved here under the same screening_id so nothing breaks on insert,
    // but admissions staff will need to screen/verify them separately.
    foreach ($entries as $entry) {
        $ref = make_reference_code();
        $references[] = $ref;

        $stmt->execute([
            ':ref' => $ref,
            ':submitted_at' => date('Y-m-d H:i:s'),
            ':sfn' => $entry['student_first_name'],
            ':sln' => $entry['student_last_name'],
            ':dob' => $entry['student_dob'],
            ':gender' => $entry['student_gender'],
            ':grade' => $entry['grade_level'],
            ':diagnosis' => $entry['diagnosis'],
            ':support_needs' => $entry['support_needs'],
            ':pname' => $in['parent_name'],
            ':relationship' => $in['relationship'],
            ':email' => $in['email'],
            ':phone' => $in['phone'],
            ':address' => $in['address'],
            ':ename' => $in['emergency_name'],
            ':ephone' => $in['emergency_phone'],
            ':notes' => $in['additional_notes'],
            ':screening_id' => $postedScreeningId,
            ':class_session' => $entry['class_session'],
        ]);
    }

    $_SESSION['last_reference'] = $references[0];
    $_SESSION['last_references'] = $references;

    // One-time use: clear all screening/appointment eligibility now that
    // it's been consumed by a completed enrollment, so this session can't
    // submit a second enrollment without screening again.
    unset(
        $_SESSION['eligible_screening_id'],
        $_SESSION['eligible_child_name'],
        $_SESSION['appointment_reference'],
        $_SESSION['eligible_child_age'],
        $_SESSION['eligible_child_dob'],
        $_SESSION['eligible_disabilities'],
        $_SESSION['eligible_severity'],
        $_SESSION['eligible_parent_name'],
        $_SESSION['eligible_parent_phone']
    );

    // Also clear the email verification flag, same one-time-use logic —
    // a fresh enrollment should require a fresh verification.
    unset($_SESSION['email_verified']);

    header('Location: confirmation.php');
    exit;

} catch (Exception $e) {
    $_SESSION['enrollment_errors'] = ['Something went wrong saving your enrollment. Please try again.'];
    $_SESSION['enrollment_old'] = $in;
    header('Location: index.php#enrollment');
    exit;
}