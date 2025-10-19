<?php
session_start();
require_once "Database.php";
require 'vendor/autoload.php';
use Razorpay\Api\Api;

if (!isset($_SESSION['user_id'])) header("Location: login.php");

$db = (new Database())->connect();
$user_id = $_SESSION['user_id'];

if(!isset($_POST['event_ids']) || empty($_POST['event_ids'])){
    die("No events selected for payment.");
}

$event_ids = $_POST['event_ids'];

// Fetch selected events to calculate total and get event details
$ids_placeholder = implode(',', array_fill(0, count($event_ids), '?'));
$stmt = $db->prepare("SELECT id, event_name, amount FROM events WHERE id IN ($ids_placeholder)");
$stmt->bind_param(str_repeat('i', count($event_ids)), ...$event_ids);
$stmt->execute();
$result = $stmt->get_result();

$total_amount = 0;
$events_for_payment = [];
$event_details = [];
while($row = $result->fetch_assoc()){
    $total_amount += $row['amount'];
    $events_for_payment[] = $row['id'];
    $event_details[] = $row;
}

if($total_amount == 0){
    die("Invalid payment amount.");
}

// Convert to paise
$total_amount_paise = $total_amount * 100;

// Razorpay keys
$keyId = 'rzp_test_Ubp5458VM3YLw0';
$keySecret = 'rQIzwCr4Zww8l4GfwQTC0aOy';
$api = new Api($keyId, $keySecret);

// Create order
$orderData = [
    'receipt' => 'rcpt_'.time(),
    'amount' => $total_amount_paise,
    'currency' => 'INR',
    'payment_capture' => 1
];

try {
    $razorpayOrder = $api->order->create($orderData);
    $order_id = $razorpayOrder->id;
} catch (\Razorpay\Api\Errors\BadRequestError $e) {
    die("Razorpay Authentication failed. Check your API keys.");
}

// Save the order info in session for later use
$_SESSION['events_for_payment'] = $events_for_payment;
$_SESSION['razorpay_order_id'] = $order_id;
$_SESSION['amount_inr'] = $total_amount;

// Insert pending payment records (will be updated to success after payment)
$stmtPayment = $db->prepare("INSERT INTO payments (user_id, event_id, razorpay_order_id, amount, status) VALUES (?, ?, ?, ?, 'pending')");
foreach ($events_for_payment as $event_id) {
    // Get individual event amount
    $stmtEvent = $db->prepare("SELECT amount FROM events WHERE id = ?");
    $stmtEvent->bind_param("i", $event_id);
    $stmtEvent->execute();
    $resultEvent = $stmtEvent->get_result();
    $eventData = $resultEvent->fetch_assoc();
    $event_amount = $eventData['amount'];
    
    $stmtPayment->bind_param("iisd", $user_id, $event_id, $order_id, $event_amount);
    $stmtPayment->execute();
}

// Get user details for prefill
$stmtUser = $db->prepare("SELECT name, email FROM users WHERE id = ?");
$stmtUser->bind_param("i", $user_id);
$stmtUser->execute();
$resultUser = $stmtUser->get_result();
$user = $resultUser->fetch_assoc();
$user_name = $user['name'] ?? 'User';
$user_email = $user['email'] ?? 'user@example.com';

?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Pay for Events</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f7f7f7;
            margin: 0;
            padding: 0;
        }
        header {
            background: #4CAF50;
            color: white;
            padding: 20px;
            text-align: center;
        }
        .container {
            max-width: 700px;
            margin: 30px auto;
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        h2 {
            color: #333;
            margin-bottom: 20px;
        }
        .event-list {
            background: #f9f9f9;
            padding: 15px;
            border-radius: 5px;
            margin: 20px 0;
        }
        .event-item {
            padding: 10px 0;
            border-bottom: 1px solid #ddd;
        }
        .event-item:last-child {
            border-bottom: none;
        }
        .event-name {
            font-weight: bold;
            color: #333;
        }
        .event-amount {
            color: #4CAF50;
            float: right;
        }
        .total-section {
            background: #4CAF50;
            color: white;
            padding: 15px;
            border-radius: 5px;
            margin: 20px 0;
            text-align: center;
        }
        .total-amount {
            font-size: 24px;
            font-weight: bold;
        }
        #rzp-button {
            width: 100%;
            padding: 15px;
            background: #2196F3;
            color: white;
            border: none;
            border-radius: 5px;
            font-size: 18px;
            font-weight: bold;
            cursor: pointer;
            transition: background 0.3s;
        }
        #rzp-button:hover {
            background: #0b7dda;
        }
        .info-text {
            text-align: center;
            color: #666;
            margin-top: 15px;
            font-size: 14px;
        }
        .back-link {
            display: block;
            text-align: center;
            margin-top: 20px;
            color: #4CAF50;
            text-decoration: none;
        }
        .back-link:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>

<header>
    <h1>Complete Your Payment</h1>
</header>

<div class="container">
    <h2>Payment Summary</h2>
    
    <div class="event-list">
        <h3>Selected Events (<?= count($event_details); ?>)</h3>
        <?php foreach($event_details as $event): ?>
        <div class="event-item">
            <span class="event-name"><?= htmlspecialchars($event['event_name']); ?></span>
            <span class="event-amount">₹<?= number_format($event['amount'], 2); ?></span>
            <div style="clear:both;"></div>
        </div>
        <?php endforeach; ?>
    </div>

    <div class="total-section">
        <div>Total Amount</div>
        <div class="total-amount">₹<?= number_format($total_amount, 2); ?></div>
    </div>

    <button id="rzp-button">Pay ₹<?= number_format($total_amount, 2); ?> with Razorpay</button>
    
    <p class="info-text">🔒 Secure payment powered by Razorpay</p>
    
    <a href="cart.php" class="back-link">← Back to Cart</a>
</div>

<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
<script>
    var options = {
        "key": "<?= $keyId ?>",
        "amount": "<?= $total_amount_paise ?>",
        "currency": "INR",
        "name": "Event Booking",
        "description": "Event Payment",
        "order_id": "<?= $order_id ?>",
        "handler": function (response){
            // Redirect to success page after payment
            window.location.href = "payment_success.php?razorpay_payment_id=" + response.razorpay_payment_id;
        },
        "prefill": {
            "name": "<?= htmlspecialchars($user_name); ?>",
            "email": "<?= htmlspecialchars($user_email); ?>"
        },
        "theme": {
            "color": "#4CAF50"
        }
    };
    var rzp1 = new Razorpay(options);
    document.getElementById('rzp-button').onclick = function(e){
        rzp1.open();
        e.preventDefault();
    }
</script>

</body>
</html>