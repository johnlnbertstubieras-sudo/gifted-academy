<?php

require __DIR__ . '/../vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

function sendVerificationEmail(string $toEmail, string $code): bool
{
    $mail = new PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'TheGiftedAcademy@gmail.com';
        $mail->Password   = 'the-app-password-you-generated';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;

        $mail->setFrom('youremail@gmail.com', 'SIATO');
        $mail->addAddress($toEmail);

        $mail->isHTML(true);
        $mail->Subject = 'Your verification code';
        $mail->Body    = "Your verification code is: <b>{$code}</b><br>This code expires in 10 minutes.";
        $mail->AltBody = "Your verification code is: {$code}. This code expires in 10 minutes.";

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log('Mailer Error: ' . $mail->ErrorInfo);
        return false;
    }
}