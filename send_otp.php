<?php
   session_start();
   header('Content-Type: application/json');
   require __DIR__ . '/includes/mailer.php';

   $email = trim($_POST['email'] ?? '');

   if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
       echo json_encode(['success' => false, 'message' => 'Please enter a valid email address.']);
       exit;
   }

   if (isset($_SESSION['email_otp_sent_at']) && (time() - $_SESSION['email_otp_sent_at']) < 30) {
       echo json_encode(['success' => false, 'message' => 'Please wait before requesting another code.']);
       exit;
   }

   $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

   $_SESSION['email_otp']          = password_hash($code, PASSWORD_DEFAULT);
   $_SESSION['email_otp_email']    = $email;
   $_SESSION['email_otp_expires']  = time() + 600;
   $_SESSION['email_otp_sent_at']  = time();
   $_SESSION['email_otp_attempts'] = 0;
   unset($_SESSION['email_verified']);

   $sent = sendVerificationEmail($email, $code);

   echo json_encode($sent
       ? ['success' => true, 'message' => 'Verification code sent. Check your inbox.']
       : ['success' => false, 'message' => 'Could not send email right now. Please try again.']
   );