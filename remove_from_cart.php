<?php
session_start();
require_once "Database.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

if (!isset($_GET['event_id'])) {
    header("Location: cart.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$event_id = intval($_GET['event_id']);

$db = (new Database())->connect();

// Remove the specific event from cart
$stmt = $db->prepare("DELETE FROM cart WHERE user_id = ? AND event_id = ?");
$stmt->bind_param("ii", $user_id, $event_id);

if ($stmt->execute()) {
    $_SESSION['message'] = "Event removed from cart successfully.";
    $_SESSION['message_type'] = "success";
} else {
    $_SESSION['message'] = "Failed to remove event from cart.";
    $_SESSION['message_type'] = "error";
}

header("Location: cart.php");
exit;
?>