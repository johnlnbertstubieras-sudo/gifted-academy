<?php
session_start();
header('Content-Type: application/json');

$email = trim($_POST['email'] ?? '');
$code  = trim($_POST['code'] ?? '');

if (empty($_SESSION['email_otp']) || empty($_SESSION['email_otp_email']) || empty($_SESSION['email_otp_expires'])) {
    echo json_encode(['success' => false, 'message' => 'No verification code was sent. Please request one first.']);
    exit;
}
if ($_SESSION['email_otp_email'] !== $email) {
    echo json_encode(['success' => false, 'message' => 'Email does not match the one a code was sent to.']);
    exit;
}
if (time() > $_SESSION['email_otp_expires']) {
    echo json_encode(['success' => false, 'message' => 'This code has expired. Please request a new one.']);
    exit;
}

$_SESSION['email_otp_attempts'] = ($_SESSION['email_otp_attempts'] ?? 0) + 1;
if ($_SESSION['email_otp_attempts'] > 5) {
    echo json_encode(['success' => false, 'message' => 'Too many attempts. Please request a new code.']);
    exit;
}
if (!password_verify($code, $_SESSION['email_otp'])) {
    echo json_encode(['success' => false, 'message' => 'Incorrect code. Please try again.']);
    exit;
}

$_SESSION['email_verified'] = $email;
unset($_SESSION['email_otp'], $_SESSION['email_otp_expires'], $_SESSION['email_otp_attempts']);

echo json_encode(['success' => true, 'message' => 'Email verified!']);