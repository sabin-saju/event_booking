<?php
require 'vendor/autoload.php';
use Razorpay\Api\Api;

$keyId = 'rzp_test_Ubp5458VM3YLw0';    // Replace with your Test Key ID
$keySecret = 'rQIzwCr4Zww8l4GfwQTC0aOy';  // Replace with your Test Secret

try {
    $api = new Api($keyId, $keySecret);
    $orders = $api->order->all(['count' => 1]);
    echo "Authentication successful!";
} catch (\Razorpay\Api\Errors\BadRequestError $e) {
    echo "Authentication failed: " . $e->getMessage();
}
