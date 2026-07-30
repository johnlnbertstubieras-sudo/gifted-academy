<?php
session_start();
require __DIR__ . '/includes/db.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'errors' => ['Invalid request method.']]);
    exit;
}

$firstName   = trim($_POST['first_name'] ?? '');
$lastName    = trim($_POST['last_name'] ?? '');
$schoolEmail = trim($_POST['school_email'] ?? '');
$password    = (string) ($_POST['password'] ?? '');

$errors = [];
if ($firstName === '') $errors[] = 'First name is required.';
if ($lastName === '')  $errors[] = 'Last name is required.';
if ($schoolEmail === '' || !filter_var($schoolEmail, FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'A valid school email is required.';
}
if (strlen($password) < 8) {
    $errors[] = 'Password must be at least 8 characters.';
}

if (!empty($errors)) {
    echo json_encode(['success' => false, 'errors' => $errors]);
    exit;
}

try {
    $pdo = get_db();

    // NOTE: this assumes a `student_accounts` table with columns:
    // id (PK), student_id (unique varchar), first_name, last_name,
    // school_email (unique varchar), password_hash, created_at.
    // Adjust the table/column names below to match your actual schema
    // if it's named differently.
    $checkEmailStmt = $pdo->prepare("SELECT id FROM student_accounts WHERE school_email = :email LIMIT 1");
    $checkEmailStmt->execute([':email' => $schoolEmail]);
    if ($checkEmailStmt->fetch()) {
        echo json_encode(['success' => false, 'errors' => ['That school email is already registered.']]);
        exit;
    }

    // Student ID format: current year + 4 random digits (e.g. 20268943),
    // matching the example format provided. Retries on collision.
    $studentId = null;
    $checkIdStmt = $pdo->prepare("SELECT id FROM student_accounts WHERE student_id = :sid LIMIT 1");
    for ($attempt = 0; $attempt < 20; $attempt++) {
        $candidate = date('Y') . str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT);
        $checkIdStmt->execute([':sid' => $candidate]);
        if (!$checkIdStmt->fetch()) {
            $studentId = $candidate;
            break;
        }
    }
    if ($studentId === null) {
        throw new Exception('Could not generate a unique student ID.');
    }

    $passwordHash = password_hash($password, PASSWORD_DEFAULT);

    $insertStmt = $pdo->prepare("INSERT INTO student_accounts (
        student_id, first_name, last_name, school_email, password_hash, created_at
    ) VALUES (
        :sid, :fname, :lname, :email, :phash, :created_at
    )");
    $insertStmt->execute([
        ':sid' => $studentId,
        ':fname' => $firstName,
        ':lname' => $lastName,
        ':email' => $schoolEmail,
        ':phash' => $passwordHash,
        ':created_at' => date('Y-m-d H:i:s'),
    ]);

    echo json_encode(['success' => true, 'student_id' => $studentId]);
    exit;

} catch (Exception $e) {
    echo json_encode(['success' => false, 'errors' => ['Something went wrong creating the account. Please try again.']]);
    exit;
}