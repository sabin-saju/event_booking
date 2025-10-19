<?php
session_start();
require_once "Database.php";
require_once "CartClass.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

$db = (new Database())->connect();
$cart = new Cart($db);

// Clear the entire cart for the user
if ($cart->clearCart($user_id)) {
    $_SESSION['message'] = "Cart cleared successfully.";
    $_SESSION['message_type'] = "success";
} else {
    $_SESSION['message'] = "Failed to clear cart.";
    $_SESSION['message_type'] = "error";
}

header("Location: cart.php");
exit;
?>