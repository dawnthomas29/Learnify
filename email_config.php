<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'vendor/autoload.php'; // Composer's autoload file

$mail = new PHPMailer(true); // true enables exceptions

try {
    // Server settings
    $mail->isSMTP();
    $mail->Host = 'smtp.gmail.com';            // SMTP server (use your provider)
    $mail->SMTPAuth = true;
    $mail->Username = 'benoythomas31@gmail.com';  // Your email
    $mail->Password = 'eldm jmwv uojb uoae';     // App password (not Gmail login password!)
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port = 587;

    // Sender info
    $mail->setFrom('benoythomas31@gmail.com', 'Learnify');
    $mail->isHTML(true); // Optional: true if sending HTML emails
} catch (Exception $e) {
    die("Mailer Error: " . $mail->ErrorInfo);
}
