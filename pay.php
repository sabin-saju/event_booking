<?php
session_start();
require_once "Database.php";
require_once "Cart.php";

if (!isset($_SESSION['user_id'])) header("Location: login.php");

$db = (new Database())->connect();
$cart = new Cart($db);

$cart->clearCart($_SESSION['user_id']);
?>
<!DOCTYPE html>
<html>
<head><title>Payment</title></head>
<body>
<h2>Payment Page</h2>
<p>✅ Payment successful! Your events are booked.</p>
<a href="home.php">Back to Home</a>
</body>
</html>
