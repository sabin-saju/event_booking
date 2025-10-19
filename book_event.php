<?php
session_start();
require_once "Database.php";
require_once "CartClass.php";

if (!isset($_SESSION['user_id'])) header("Location: login.php");

$db = (new Database())->connect();
$cart = new Cart($db);

$event_id = (int)$_GET['id'];
$cart->addToCart($_SESSION['user_id'], $event_id);

// Redirect back to home with success message
header("Location: home.php?added=1");
exit;
?>
