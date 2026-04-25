<?php
require 'includes/config.php';
require 'includes/mailer.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\SMTP;

$mail = new PHPMailer(true);

try {
    $mail->SMTPDebug = SMTP::DEBUG_SERVER; 
    $mail->isSMTP();
    $mail->Host       = $db_settings['smtp_host'] ?? 'smtp.gmail.com';
    $mail->SMTPAuth   = true;
    $mail->Username   = $db_settings['smtp_username'] ?? '';
    $mail->Password   = $db_settings['smtp_password'] ?? '';
    $mail->SMTPSecure = ($db_settings['smtp_encryption'] ?? 'tls') === 'ssl' ? PHPMailer::ENCRYPTION_SMTPS : PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port       = $db_settings['smtp_port'] ?? 587;

    $mail->setFrom($mail->Username, 'Daily Groc Test');
    $mail->addAddress('uddinaslam420@gmail.com');
    $mail->Subject = 'Test SMTP Connection';
    $mail->Body    = 'Testing local XAMPP delivery';

    $mail->send();
    echo "SUCCESS\n";
} catch (Exception $e) {
    echo "ERROR: {$mail->ErrorInfo}\n";
}
