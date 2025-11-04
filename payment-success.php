<?php 
session_start(); 
require 'Databaseconnection.php';  
require 'vendor/autoload.php'; // PHPMailer

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$payment_id = $_GET['payment_id'] ?? '';  
$course_id = $_GET['course_id'] ?? ''; 
$user_id = $_SESSION['user_id'] ?? '';  

if (!$payment_id || !$course_id || !$user_id) {     
    die("Invalid payment details."); 
}  
// Get user email and course name
$stmt3 = $conn->prepare("SELECT u.email, c.course_name, c.price FROM users u, courses c WHERE u.user_id = ? AND c.course_id = ?");
$stmt3->bind_param("ss", $user_id, $course_id);
$stmt3->execute();
$stmt3->bind_result($email, $course_name, $price);
$stmt3->fetch();
$stmt3->close();

// Assign the fetched price to $amount, defaulting to 0.0 if not set
$amount = $price !== null ? $price : 0.0;
// Insert dummy payment record 
$stmt = $conn->prepare("INSERT INTO dummy_payments (user_id, course_id, transaction_id, amount, status) VALUES (?, ?, ?, ?, 'success')"); 

// Assuming $amount is a floating-point number
$stmt->bind_param("sssd", $user_id, $course_id, $payment_id, $amount);

$stmt->execute(); 
$stmt->close();  

// Optionally enroll the user 
$stmt2 = $conn->prepare("INSERT IGNORE INTO enrollments (user_id, course_id) VALUES (?, ?)"); 
$stmt2->bind_param("ss", $user_id, $course_id); 
$stmt2->execute(); 
$stmt2->close();  


// Email status
$email_status = '';

if (!empty($email)) {
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'benoythomas31@gmail.com';
        $mail->Password = 'eldm jmwv uojb uoae'; // App Password
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;

        $mail->setFrom('benoythomas31@gmail.com', 'Learnify');
        $mail->addAddress($email);

        $mail->isHTML(true);
        $mail->Subject = "Enrollment Confirmed for $course_name";
        $mail->Body = "
    <div style='font-family: Arial, sans-serif; max-width: 600px; margin: auto; background: #f9f9f9; padding: 20px; border-radius: 8px; border: 1px solid #ddd;'>
        <div style='text-align: center; padding-bottom: 20px;'>
            <img src='https://yourdomain.com/logo.png' alt='Learnify Logo' style='max-width: 120px;'>
        </div>
        <h2 style='color: #2c3e50;'>🎉 Payment Successful!</h2>
        <p style='font-size: 16px; color: #333;'>Dear Learner,</p>
        <p style='font-size: 16px; color: #333;'>
            You have been successfully enrolled in the course <strong style='color: #2c3e50;'>$course_name</strong>.
        </p>
        <p style='font-size: 16px; color: #333;'>
            <strong>Transaction ID:</strong> <span style='color: #27ae60;'>$payment_id</span>
        </p>
        <div style='margin: 30px 0; text-align: center;'>
            <a href='https://yourdomain.com/dashboard' style='background-color: #27ae60; color: white; padding: 12px 25px; border-radius: 6px; text-decoration: none; font-size: 16px;'>Go to My Courses</a>
        </div>
        <hr style='border: none; border-top: 1px solid #eee; margin: 30px 0;'>
        <p style='font-size: 14px; color: #888;'>Thank you for choosing <strong>Learnify</strong>! We wish you a great learning experience. 🚀</p>
        <p style='font-size: 13px; color: #aaa;'>If you have any questions, feel free to contact us at <a href='mailto:support@learnify.com'>support@learnify.com</a>.</p>
    </div>
    ";


        $mail->send();
        $email_status = "Email sent to <strong>$email</strong> successfully!";
        file_put_contents('mail_log.txt', "Email sent to $email\n", FILE_APPEND);
    } catch (Exception $e) {
        $email_status = "Failed to send email. Error: " . $mail->ErrorInfo;
        file_put_contents('mail_error_log.txt', $mail->ErrorInfo . PHP_EOL, FILE_APPEND);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Success - Learnify</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            position: relative;
            overflow-x: hidden;
        }

        body::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="grain" width="100" height="100" patternUnits="userSpaceOnUse"><circle cx="20" cy="20" r="1" fill="white" opacity="0.1"/><circle cx="80" cy="40" r="1" fill="white" opacity="0.1"/><circle cx="40" cy="80" r="1" fill="white" opacity="0.1"/></pattern></defs><rect width="100" height="100" fill="url(%23grain)"/></svg>') repeat;
            pointer-events: none;
        }

        .success-container {
            position: relative;
            z-index: 1;
            max-width: 550px;
            width: 100%;
        }

        .success-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 24px;
            padding: 48px 40px;
            box-shadow: 0 32px 64px rgba(0, 0, 0, 0.1), 0 0 0 1px rgba(255, 255, 255, 0.1);
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .success-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #10b981, #34d399, #6ee7b7);
            border-radius: 24px 24px 0 0;
        }

        .success-icon {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, #10b981, #059669);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 32px;
            position: relative;
            animation: successPulse 2s infinite;
        }

        .success-icon i {
            font-size: 36px;
            color: white;
        }

        .success-icon::after {
            content: '';
            position: absolute;
            width: 100%;
            height: 100%;
            border: 3px solid #10b981;
            border-radius: 50%;
            opacity: 0;
            animation: ripple 2s infinite;
        }

        @keyframes successPulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.05); }
        }

        @keyframes ripple {
            0% { transform: scale(1); opacity: 0.8; }
            100% { transform: scale(1.3); opacity: 0; }
        }

        .success-title {
            font-size: 32px;
            font-weight: 700;
            color: #1f2937;
            margin-bottom: 16px;
            line-height: 1.2;
        }

        .success-subtitle {
            font-size: 18px;
            color: #6b7280;
            margin-bottom: 32px;
            line-height: 1.5;
        }

        .course-info {
            background: linear-gradient(135deg, #f8fafc, #f1f5f9);
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            padding: 24px;
            margin-bottom: 32px;
            text-align: left;
        }

        .course-name {
            font-size: 20px;
            font-weight: 600;
            color: #1e293b;
            margin-bottom: 12px;
            display: flex;
            align-items: center;
        }

        .course-name i {
            margin-right: 12px;
            color: #3b82f6;
        }

        .transaction-info {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 16px 0;
            border-top: 1px solid #e2e8f0;
        }

        .transaction-label {
            font-size: 14px;
            font-weight: 500;
            color: #64748b;
            display: flex;
            align-items: center;
        }

        .transaction-label i {
            margin-right: 8px;
        }

        .transaction-id {
            font-size: 14px;
            font-weight: 600;
            color: #059669;
            font-family: 'Monaco', 'Menlo', monospace;
            background: #ecfdf5;
            padding: 4px 8px;
            border-radius: 6px;
        }

        .email-status {
            background: #ecfdf5;
            border: 1px solid #bbf7d0;
            border-radius: 12px;
            padding: 16px;
            margin-bottom: 32px;
            font-size: 15px;
            color: #059669;
            display: flex;
            align-items: center;
        }

        .email-status i {
            margin-right: 10px;
            font-size: 18px;
        }

        .email-error {
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #dc2626;
        }

        .action-buttons {
            display: flex;
            gap: 16px;
            justify-content: center;
            flex-wrap: wrap;
        }

        .btn-primary-custom {
            background: linear-gradient(135deg, #3b82f6, #1d4ed8);
            border: none;
            border-radius: 12px;
            padding: 14px 28px;
            font-size: 16px;
            font-weight: 600;
            color: white;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            transition: all 0.3s ease;
            box-shadow: 0 4px 14px rgba(59, 130, 246, 0.3);
        }

        .btn-primary-custom:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(59, 130, 246, 0.4);
            color: white;
        }

        .btn-secondary-custom {
            background: transparent;
            border: 2px solid #e5e7eb;
            border-radius: 12px;
            padding: 12px 24px;
            font-size: 16px;
            font-weight: 500;
            color: #6b7280;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            transition: all 0.3s ease;
        }

        .btn-secondary-custom:hover {
            border-color: #3b82f6;
            color: #3b82f6;
            transform: translateY(-1px);
        }

        .btn-primary-custom i,
        .btn-secondary-custom i {
            margin-right: 8px;
        }

        .decorative-elements {
            position: absolute;
            top: -50px;
            right: -50px;
            width: 100px;
            height: 100px;
            background: linear-gradient(135deg, rgba(59, 130, 246, 0.1), rgba(16, 185, 129, 0.1));
            border-radius: 50%;
            z-index: -1;
        }

        .decorative-elements::after {
            content: '';
            position: absolute;
            bottom: -80px;
            left: -80px;
            width: 120px;
            height: 120px;
            background: linear-gradient(135deg, rgba(16, 185, 129, 0.1), rgba(59, 130, 246, 0.1));
            border-radius: 50%;
        }

        @media (max-width: 576px) {
            .success-card {
                padding: 32px 24px;
                border-radius: 20px;
            }
            
            .success-title {
                font-size: 26px;
            }
            
            .success-subtitle {
                font-size: 16px;
            }
            
            .action-buttons {
                flex-direction: column;
            }
            
            .btn-primary-custom,
            .btn-secondary-custom {
                width: 100%;
                justify-content: center;
            }
            
            .transaction-info {
                flex-direction: column;
                gap: 8px;
                align-items: flex-start;
            }
        }

        .fade-in {
            animation: fadeInUp 0.8s ease-out;
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
    </style>
</head>
<body>
    <div class="success-container fade-in">
        <div class="success-card">
            <div class="decorative-elements"></div>
            
            <div class="success-icon">
                <i class="fas fa-check"></i>
            </div>
            
            <h1 class="success-title">Payment Successful!</h1>
            <p class="success-subtitle">Congratulations! Your enrollment has been confirmed and you're all set to start learning.</p>
            
            <div class="course-info">
                <div class="course-name">
                    <i class="fas fa-graduation-cap"></i>
                    <?= htmlspecialchars($course_name) ?>
                </div>
                <div class="transaction-info">
                    <div class="transaction-label">
                        <i class="fas fa-receipt"></i>
                        Transaction ID
                    </div>
                    <div class="transaction-id"><?= htmlspecialchars($payment_id) ?></div>
                </div>
            </div>
            
            <?php if ($email_status): ?>
                <div class="email-status <?= strpos($email_status, 'Failed') !== false ? 'email-error' : '' ?>">
                    <i class="<?= strpos($email_status, 'Failed') !== false ? 'fas fa-exclamation-triangle' : 'fas fa-envelope-check' ?>"></i>
                    <?= $email_status ?>
                </div>
            <?php endif; ?>

            <div class="action-buttons">
                <a href="Homepage.php" class="btn-primary-custom">
                    <i class="fas fa-home"></i>
                    Go to Home
                </a>
                <a href="student_dashboard.php" class="btn-secondary-custom">
                    <i class="fas fa-book-open"></i>
                    My Courses
                </a>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Add some interactive effects
        document.addEventListener('DOMContentLoaded', function() {
            // Animate the success icon
            const successIcon = document.querySelector('.success-icon');
            setTimeout(() => {
                successIcon.style.transform = 'scale(1.1)';
                setTimeout(() => {
                    successIcon.style.transform = 'scale(1)';
                }, 200);
            }, 500);

            // Add hover effect to transaction ID
            const transactionId = document.querySelector('.transaction-id');
            if (transactionId) {
                transactionId.addEventListener('click', function() {
                    navigator.clipboard.writeText(this.textContent);
                    const originalText = this.textContent;
                    this.textContent = 'Copied!';
                    setTimeout(() => {
                        this.textContent = originalText;
                    }, 1000);
                });
                
                transactionId.style.cursor = 'pointer';
                transactionId.title = 'Click to copy transaction ID';
            }
        });
    </script>
</body>
</html>