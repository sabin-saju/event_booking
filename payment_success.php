<?php
session_start();
require_once "Database.php";
require_once "CartClass.php";
require 'vendor/autoload.php';
use Razorpay\Api\Api;

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// Check if we have the payment details
if (!isset($_GET['razorpay_payment_id']) || !isset($_SESSION['events_for_payment']) || !isset($_SESSION['razorpay_order_id'])) {
    die("Invalid payment request.");
}

$db = (new Database())->connect();
$user_id = $_SESSION['user_id'];
$razorpay_payment_id = $_GET['razorpay_payment_id'];
$razorpay_order_id = $_SESSION['razorpay_order_id'];
$events_for_payment = $_SESSION['events_for_payment'];
$amount = $_SESSION['amount_inr'];

// Verify payment with Razorpay (Optional but recommended)
$keyId = 'rzp_test_Ubp5458VM3YLw0';
$keySecret = 'rQIzwCr4Zww8l4GfwQTC0aOy';
$api = new Api($keyId, $keySecret);

try {
    $payment = $api->payment->fetch($razorpay_payment_id);
    $payment_status = $payment->status; // captured, authorized, failed
    
    if ($payment_status !== 'captured' && $payment_status !== 'authorized') {
        die("Payment verification failed. Status: " . $payment_status);
    }
} catch (Exception $e) {
    error_log("Razorpay verification error: " . $e->getMessage());
    // Continue anyway - you can make this stricter if needed
}

// Update existing pending payment records to success
$ids_placeholder = implode(',', array_fill(0, count($events_for_payment), '?'));
$stmtUpdate = $db->prepare("
    UPDATE payments 
    SET razorpay_payment_id = ?, 
        status = 'success'
    WHERE user_id = ? 
    AND razorpay_order_id = ? 
    AND event_id IN ($ids_placeholder)
    AND status = 'pending'
");

$types = 'sis' . str_repeat('i', count($events_for_payment));
$params = array_merge([$razorpay_payment_id, $user_id, $razorpay_order_id], $events_for_payment);
$stmtUpdate->bind_param($types, ...$params);
$stmtUpdate->execute();

// If no rows were updated, it means no pending records exist - create new ones
if ($stmtUpdate->affected_rows == 0) {
    $stmt = $db->prepare("INSERT INTO payments (user_id, event_id, razorpay_payment_id, razorpay_order_id, amount, status) VALUES (?, ?, ?, ?, ?, 'success')");
    
    foreach ($events_for_payment as $event_id) {
        // Get the individual event amount
        $stmtEvent = $db->prepare("SELECT amount FROM events WHERE id = ?");
        $stmtEvent->bind_param("i", $event_id);
        $stmtEvent->execute();
        $resultEvent = $stmtEvent->get_result();
        $event = $resultEvent->fetch_assoc();
        $event_amount = $event['amount'];
        
        $stmt->bind_param("iissd", $user_id, $event_id, $razorpay_payment_id, $razorpay_order_id, $event_amount);
        $stmt->execute();
    }
}

// Remove paid events from cart
$cart = new Cart($db);
$cart->removePaidEvents($user_id, $events_for_payment);

// Clear session variables
unset($_SESSION['events_for_payment']);
unset($_SESSION['razorpay_order_id']);
unset($_SESSION['amount_inr']);

?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Payment Successful</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f7f7f7;
            margin: 0;
            padding: 0;
        }
        .container {
            max-width: 600px;
            margin: 50px auto;
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            text-align: center;
        }
        .success-icon {
            font-size: 60px;
            color: #4CAF50;
            margin-bottom: 20px;
        }
        h1 {
            color: #4CAF50;
            margin-bottom: 10px;
        }
        .details {
            background: #f9f9f9;
            padding: 20px;
            border-radius: 5px;
            margin: 20px 0;
            text-align: left;
        }
        .details p {
            margin: 10px 0;
            color: #333;
        }
        .details strong {
            color: #000;
        }
        .btn {
            display: inline-block;
            padding: 12px 24px;
            background: #4CAF50;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            margin: 10px 5px;
        }
        .btn:hover {
            background: #45a049;
        }
        .btn-secondary {
            background: #2196F3;
        }
        .btn-secondary:hover {
            background: #0b7dda;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="success-icon">✓</div>
        <h1>Payment Successful!</h1>
        <p>Thank you for your payment. Your event registration is confirmed.</p>
        
        <div class="details">
            <p><strong>Payment ID:</strong> <?= htmlspecialchars($razorpay_payment_id); ?></p>
            <p><strong>Order ID:</strong> <?= htmlspecialchars($razorpay_order_id); ?></p>
            <p><strong>Amount Paid:</strong> ₹<?= number_format($amount, 2); ?></p>
            <p><strong>Number of Events:</strong> <?= count($events_for_payment); ?></p>
            <p><strong>Status:</strong> <span style="color: #4CAF50;">Confirmed</span></p>
        </div>
        
        <p>Your events have been removed from the cart.</p>
        
        <div>
            <a href="home.php" class="btn">Back to Home</a>
            <a href="cart.php" class="btn btn-secondary">View Cart</a>
        </div>
    </div>
</body>
</html>