<?php
session_start();
require_once 'services/paypal/PayPalService.php';
require_once 'db_connect.php';

// init
$paypalService = new PayPalService();

// get the order id
$orderId = $_GET['token'] ?? null;

if (!$orderId) {


    exit('Error: No order ID provided');
}

// get the payment
$capture = $paypalService->captureOrder($orderId);


if (!$capture) {
    $error = $paypalService->getLastError();
//error handling to be added
    exit('Error capturing payment: ' . $error);
}


// clear the cart
$_SESSION['cart'] = [];

// send to order confirmation page
header('Location: order_confirmation.php?order_id=' . $orderId);
exit; 