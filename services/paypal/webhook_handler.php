<?php
// paypal webhook handler
// this file handles incoming webhook notifications from paypal

require_once __DIR__ . '/../../vendor/autoload.php';
require_once __DIR__ . '/../../config/paypal_config.php';
require_once __DIR__ . '/PayPalService.php';

// get the raw post data
$rawData = file_get_contents('php://input');
$headers = getallheaders();

// verify webhook signature
$webhookId = PAYPAL_WEBHOOK_ID;
$event = json_decode($rawData, true);

if (!$event) {
    http_response_code(400);
    exit('Invalid webhook data');
}

// log the webhook event
if (PAYPAL_LOG_ENABLED) {
    $logEntry = date('Y-m-d H:i:s') . " | Webhook received | " . $rawData . "\n";
    file_put_contents(PAYPAL_LOG_FILE, $logEntry, FILE_APPEND);
}

// process different event types
switch ($event['event_type']) {
    case 'PAYMENT.CAPTURE.COMPLETED':
        // payment was successfully captured
        $orderId = $event['resource']['id'];
    $status = $event['resource']['status'];
                
        break;
        
    case 'PAYMENT.CAPTURE.DENIED':
        // payment was denied
        $orderId = $event['resource']['id'];
        
    // update order status in database
     // todo: implement database update
        
        break;
        
    case 'PAYMENT.CAPTURE.REFUNDED':
     // payment was refunded
        $orderId = $event['resource']['id'];
        
     // update order status in database
        // todo: implement database update
        
        break;
        
    default:
        // log unhandled event types
        if (PAYPAL_LOG_ENABLED) {
            $logEntry = date('Y-m-d H:i:s') . " | Unhandled event type: " . $event['event_type'] . "\n";
           file_put_contents(PAYPAL_LOG_FILE, $logEntry, FILE_APPEND);
        }
        break;
}

// return 200 to acknowledge receipt
http_response_code(200);
exit('Webhook processed successfully'); 