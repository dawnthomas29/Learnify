<?php
session_start();
require 'Databaseconnection.php';

header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'User not logged in']);
    exit();
}

// Razorpay configuration
$razorpay_key_secret = 'RHHvWF4gYv9KbsqQuiHeC2kw'; // Replace with your actual secret

// Get POST data
$razorpay_payment_id = $_POST['razorpay_payment_id'] ?? '';
$razorpay_order_id = $_POST['razorpay_order_id'] ?? '';
$razorpay_signature = $_POST['razorpay_signature'] ?? '';
$course_id = $_POST['course_id'] ?? '';
$user_id = $_POST['user_id'] ?? '';
$amount = $_POST['amount'] ?? '';

// Validate required fields
if (empty($razorpay_payment_id) || empty($razorpay_order_id) || empty($razorpay_signature) || 
    empty($course_id) || empty($user_id) || empty($amount)) {
    echo json_encode(['success' => false, 'message' => 'Missing required fields']);
    exit();
}

// Verify signature
$generated_signature = hash_hmac('sha256', $razorpay_order_id . '|' . $razorpay_payment_id, $razorpay_key_secret);

if (!hash_equals($generated_signature, $razorpay_signature)) {
    echo json_encode(['success' => false, 'message' => 'Invalid signature']);
    exit();
}

try {
    // Start transaction
    $conn->begin_transaction();

    // Check if payment already exists
    $payment_check = $conn->prepare("SELECT payment_id FROM payments WHERE razorpay_payment_id = ?");
    $payment_check->bind_param("s", $razorpay_payment_id);
    $payment_check->execute();
    $existing_payment = $payment_check->get_result();

    if ($existing_payment->num_rows > 0) {
        echo json_encode(['success' => false, 'message' => 'Payment already processed']);
        exit();
    }

    // Insert payment record
    $payment_stmt = $conn->prepare("
        INSERT INTO payments (user_id, course_id, amount, razorpay_payment_id, razorpay_order_id, 
                             razorpay_signature, payment_status, created_at) 
        VALUES (?, ?, ?, ?, ?, ?, 'completed', NOW())
    ");
    $payment_stmt->bind_param("isdssss", $user_id, $course_id, $amount, $razorpay_payment_id, 
                             $razorpay_order_id, $razorpay_signature);
    $payment_stmt->execute();
    $payment_id = $conn->insert_id;

    // Insert course purchase record
    $purchase_stmt = $conn->prepare("
        INSERT INTO course_purchases (user_id, course_id, payment_id, purchase_date, status) 
        VALUES (?, ?, ?, NOW(), 'active')
    ");
    $purchase_stmt->bind_param("isi", $user_id, $course_id, $payment_id);
    $purchase_stmt->execute();

    
    // Commit transaction
    $conn->commit();

    echo json_encode([
        'success' => true, 
        'message' => 'Payment verified and course enrolled successfully',
        'payment_id' => $payment_id
    ]);

} catch (Exception $e) {
    // Rollback transaction
    $conn->rollback();
    
    error_log("Payment verification error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error occurred']);
}

$conn->close();
?>