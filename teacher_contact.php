<?php
session_start();

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require '../vendor/autoload.php';
require '../Databaseconnection.php';

// Check login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$user_email = '';
$user_name = '';

// Fetch user details
$stmt = $conn->prepare("SELECT name, email FROM users WHERE user_id = ?");
$stmt->bind_param("s", $user_id);
$stmt->execute();
$stmt->bind_result($user_name, $user_email);
$stmt->fetch();
$stmt->close();

$successMsg = $errorMsg = "";

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['send'])) {
    $subject = trim($_POST['subject']);
    $message = trim($_POST['message']);

    // Admin email
    $adminEmail = "benoythomas31@gmail.com";

    try {
        // 1. Send message to admin
        $mail = new PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'benoythomas31@gmail.com'; // your Gmail
        $mail->Password = 'zwaq pofh qlfw kkns'; // Gmail app password
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;

        $mail->setFrom('benoythomas31@gmail.com', 'Learnify Contact');
        $mail->addAddress($adminEmail);
        $mail->addReplyTo($user_email, $user_name);

        $mail->isHTML(true);
        $mail->Subject = "Contact Form from $user_name: $subject";
        $mail->Body = "
            <h3>New Contact Form Submission</h3>
            <p><b>User ID:</b> $user_id</p>
            <p><b>Name:</b> $user_name</p>
            <p><b>Email:</b> $user_email</p>
            <p><b>Message:</b><br>$message</p>
        ";

        $mail->send();

        // 2. Send auto acknowledgment to user
        $ack = new PHPMailer(true);
        $ack->isSMTP();
        $ack->Host = 'smtp.gmail.com';
        $ack->SMTPAuth = true;
        $ack->Username = 'benoythomas31@gmail.com';
        $ack->Password = 'zwaq pofh qlfw kkns';
        $ack->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $ack->Port = 587;

        $ack->setFrom('benoythomas31@gmail.com', 'Learnify Support');
        $ack->addAddress($user_email, $user_name);

        $ack->isHTML(true);
        $ack->Subject = "Thanks for contacting Learnify!";
        $ack->Body = "
            <p>Hello <b>$user_name</b>,</p>
            <p>Thank you for reaching out to us. We received your message and our team will get back to you soon.</p>
            <p>– Learnify Support Team</p>
        ";

        $ack->send();

        $successMsg = "Your message has been sent successfully!";
    } catch (Exception $e) {
        $errorMsg = "Mailer Error: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Us - Learnify</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }

        .container {
            max-width:600px;
            margin: 0 auto;
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
            overflow: hidden;
            margin-top: 30px;
        }

        .header {
            background: linear-gradient(180deg, var(--sidebar-bg-start) 0%, var(--sidebar-bg-end) 100%);
            padding: 40px;
            text-align: center;
            height: 220px;
            color: white;
        }

        .header h2 {
            font-size: 2.5rem;
            margin-bottom: 10px;
            font-weight: 700;
        }

        .header p {
            font-size: 1.1rem;
            opacity: 0.9;
        }

        .header i {
            font-size: 3rem;
            margin-bottom: 20px;
            opacity: 0.8;
        }

        .form-container {
            padding: 40px;
        }

        .message-box {
            padding: 20px;
            border-radius: 15px;
            margin-bottom: 30px;
            text-align: center;
            font-weight: 500;
            animation: slideInBounce 0.8s ease-out;
            position: relative;
            overflow: hidden;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
        }

        .message-box::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            animation: shine 2s ease-in-out;
        }

        .success-message {
            background: linear-gradient(135deg, #56ab2f 0%, #a8e6cf 100%);
            color: white;
            border: none;
            border-left: 5px solid #2d5016;
        }

        .success-message i {
            font-size: 1.5rem;
            margin-right: 10px;
            animation: pulse 2s infinite;
        }

        .error-message {
            background: linear-gradient(135deg, #ff416c 0%, #ff4b2b 100%);
            color: white;
            border: none;
            border-left: 5px solid #cc1e3f;
        }

        .error-message i {
            font-size: 1.5rem;
            margin-right: 10px;
            animation: shake 0.5s ease-in-out;
        }

        .message-text {
            font-size: 1.1rem;
            display: inline-block;
            margin-left: 5px;
        }

        .form-group {
            margin-bottom: 25px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #333;
            font-size: 0.95rem;
        }

        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 15px;
            border: 2px solid #e1e5e9;
            border-radius: 10px;
            font-size: 1rem;
            transition: all 0.3s ease;
            font-family: inherit;
        }

        .form-group input:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #4facfe;
            box-shadow: 0 0 0 3px rgba(79, 172, 254, 0.1);
            transform: translateY(-2px);
        }

        .form-group input[readonly] {
            background: #f8f9fa;
            color: #6c757d;
            cursor: not-allowed;
        }

        .form-group textarea {
            resize: vertical;
            min-height: 120px;
        }

        .submit-btn {
            background: linear-gradient(180deg, var(--sidebar-bg-start) 0%, var(--sidebar-bg-end) 100%);
            color: white;
            padding: 15px 40px;
            border: none;
            border-radius: 50px;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            width: 100%;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .submit-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(79, 172, 254, 0.4);
        }

        .submit-btn:active {
            transform: translateY(-1px);
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .contact-info {
            background: #f8f9fa;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 30px;
            text-align: center;
        }

        .contact-info h3 {
            color: #333;
            margin-bottom: 20px;
            font-size: 1.3rem;
        }

        .contact-info p {
            color: #666;
            margin-bottom: 10px;
            font-size: 0.95rem;
        }

        .contact-info i {
            color: #4facfe;
            margin-right: 10px;
            width: 20px;
        }

        @keyframes slideInBounce {
            0% {
                opacity: 0;
                transform: translateY(-30px) scale(0.9);
            }
            50% {
                opacity: 1;
                transform: translateY(5px) scale(1.02);
            }
            100% {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        @keyframes shine {
            0% {
                left: -100%;
            }
            100% {
                left: 100%;
            }
        }

        @keyframes pulse {
            0%, 100% {
                transform: scale(1);
            }
            50% {
                transform: scale(1.1);
            }
        }

        @keyframes shake {
            0%, 100% {
                transform: translateX(0);
            }
            25% {
                transform: translateX(-5px);
            }
            75% {
                transform: translateX(5px);
            }
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @media (max-width: 768px) {
            .container {
                margin-top: 20px;
                border-radius: 15px;
            }

            .header {
                padding: 30px 20px;
            }

            .header h2 {
                font-size: 2rem;
            }

            .form-container {
                padding: 30px 20px;
            }

            .form-row {
                grid-template-columns: 1fr;
                gap: 0;
            }
        }

        .input-icon {
            position: relative;
        }

        .input-icon i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #999;
        }

        .input-icon input,
        .input-icon textarea {
            padding-left: 45px;
        }
    </style>
</head>
<body>
    <?php include 'teacher_sidebar.php'; ?>
    
    <div class="container">
        <div class="header">
            <i class="fas fa-envelope"></i>
            <h2>Get In Touch</h2>
            <p>We'd love to hear from you. Send us a message and we'll respond as soon as possible.</p>
        </div>

        <div class="form-container">
            <?php if ($successMsg): ?>
                <div class="message-box success-message">
                    <i class="fas fa-check-circle"></i>
                    <span class="message-text">
                        <strong>Success!</strong><br>
                        <?= $successMsg ?><br>
                        <small>✓ Message sent to admin </small>
                    </span>
                </div>
            <?php elseif ($errorMsg): ?>
                <div class="message-box error-message">
                    <i class="fas fa-exclamation-triangle"></i>
                    <span class="message-text">
                        <strong>Oops! Something went wrong</strong><br>
                        <?= $errorMsg ?><br>
                        <small>Please try again or contact support if the issue persists</small>
                    </span>
                </div>
            <?php endif; ?>


            <form method="POST">
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-user"></i> Full Name</label>
                        <div class="input-icon">
                            <i class="fas fa-user"></i>
                            <input type="text" value="<?= htmlspecialchars($user_name) ?>" readonly>
                        </div>
                    </div>

                    <div class="form-group">
                        <label><i class="fas fa-envelope"></i> Email Address</label>
                        <div class="input-icon">
                            <i class="fas fa-envelope"></i>
                            <input type="email" value="<?= htmlspecialchars($user_email) ?>" readonly>
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <label><i class="fas fa-tag"></i> Subject</label>
                    <div class="input-icon">
                        <i class="fas fa-tag"></i>
                        <input type="text" name="subject" placeholder="What's this about?" required>
                    </div>
                </div>

                <div class="form-group">
                    <label><i class="fas fa-comment"></i> Message</label>
                    <div class="input-icon">
                        <i></i>
                        <textarea name="message" placeholder="Tell us how we can help you..." required></textarea>
                    </div>
                </div>

                <button type="submit" name="send" class="submit-btn">
                    <i class="fas fa-paper-plane"></i> Send Message
                </button>
            </form>
        </div>
    </div>
</body>
</html>
        