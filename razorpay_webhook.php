<?php
require 'Databaseconnection.php';
require 'vendor/autoload.php';

use Razorpay\Api\Api;
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Razorpay credentials
$keyId = 'rzp_test_h00GQeTEU7xI1R';
$keySecret = 'RHHvWF4gYv9KbsqQuiHeC2kw';

$api = new Api($keyId, $keySecret);

// Get raw POST body
$input = file_get_contents('php://input');
$event = json_decode($input, true);

// Log for debugging (optional)
file_put_contents('webhook_log.txt', $input . PHP_EOL, FILE_APPEND);

// Step 1: Only handle 'payment.captured'
if ($event['event'] === 'payment.captured') {
    $payment_id = $event['payload']['payment']['entity']['id'];

    // Step 2: Find payment in dummy_payments
    $stmt = $conn->prepare("SELECT user_id, course_id FROM dummy_payments WHERE transaction_id = ?");
    $stmt->bind_param("s", $payment_id);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows === 0) {
        http_response_code(404);
        exit("Payment not found in DB");
    }

    $stmt->bind_result($user_id, $course_id);
    $stmt->fetch();
    $stmt->close();

    // Step 3: Update payment status to captured
    $update = $conn->prepare("UPDATE dummy_payments SET status = 'captured' WHERE transaction_id = ?");
    $update->bind_param("s", $payment_id);
    $update->execute();
    $update->close();

    // Step 4: Get user email and course name
    $query = $conn->prepare("SELECT u.email, c.course_name FROM users u, courses c WHERE u.user_id = ? AND c.course_id = ?");
    $query->bind_param("ss", $user_id, $course_id);
    $query->execute();
    $query->bind_result($email, $course_name);
    $query->fetch();
    $query->close();

    // Step 5: Send confirmation email
    $mail = new PHPMailer(true);

    try {
        // Email server settings
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'benoythomas31@gmail.com';
        $mail->Password = 'eldm jmwv uojb uoae';  // App password
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;

        // From and To
        $mail->setFrom('benoythomas31@gmail.com', 'Learnify');
        $mail->addAddress($email); // Student email

        // Content
        $mail->isHTML(true);
        $mail->Subject = "Enrollment Confirmed for $course_name";
        $mail->Body = "
            <h3>Payment Successful!</h3>
            <p>You have been successfully enrolled in <strong>$course_name</strong>.</p>
            <p>Transaction ID: <strong>$payment_id</strong></p>
            <p>Thank you for choosing Learnify!</p>
        ";

        $mail->send();
    } catch (Exception $e) {
        // Optional: Log the error
        file_put_contents('mail_error_log.txt', $mail->ErrorInfo . PHP_EOL, FILE_APPEND);
    }

    http_response_code(200);
    echo "Payment processed and email sent.";
} else {
    // Other events can be ignored
    http_response_code(200);
    echo "Ignored event: " . $event['event'];
}
?>
