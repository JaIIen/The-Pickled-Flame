<?php
// paypal payment service
// this class demonstrates the integration pattern for paypals rest api
// in a real implementation, this would use paypal's php sdk:
// https://github.com/paypal/PayPal-PHP-SDK
// current implementation is a sandbox

require_once __DIR__ . '/../../vendor/autoload.php';
require_once __DIR__ . '/../../config/paypal_config.php';

use PayPalCheckoutSdk\Core\PayPalHttpClient;
use PayPalCheckoutSdk\Core\SandboxEnvironment;
use PayPalCheckoutSdk\Core\ProductionEnvironment;
use PayPalCheckoutSdk\Orders\OrdersCreateRequest;
use PayPalCheckoutSdk\Orders\OrdersCaptureRequest;

class PayPalService {
    private $client;
    private $lastError;

    public function __construct() {
        $environment = PAYPAL_ENVIRONMENT === 'sandbox' 
            ? new SandboxEnvironment(PAYPAL_CLIENT_ID, PAYPAL_CLIENT_SECRET)
            : new ProductionEnvironment(PAYPAL_CLIENT_ID, PAYPAL_CLIENT_SECRET);
        
        $this->client = new PayPalHttpClient($environment);
    }

    // create a paypal order for checkout
    public function createOrder($orderData) {
        try {
            $request = new OrdersCreateRequest();
            $request->prefer('return=representation');
            
            $request->body = [
                'intent' => 'CAPTURE',
                'purchase_units' => [[
                    'amount' => [
                 'currency_code' => PAYPAL_CURRENCY,
                        'value' => number_format($orderData['total'], 2, '.', '')
                    ],
                    'description' => 'Order from The Pickled Flame'
                ]],
                'application_context' => [
                    'return_url' => PAYPAL_SUCCESS_URL,
                    'cancel_url' => PAYPAL_CANCEL_URL
           ]
            ];

            $response = $this->client->execute($request);
            
            if ($response->statusCode === 201) {
                $order = $response->result;
                return [
                    'id' => $order->id,
                    'status' => $order->status,
                    'links' => $order->links
                ];
        }

            return false;
        } catch (Exception $e) {
            $this->lastError = $e->getMessage();
            $this->logPayPalAction('Error creating order', ['error' => $e->getMessage()]);
    return false;
        }
    }

    // capture a previously approved paypal order
    public function captureOrder($orderId) {
        try {
            $request = new OrdersCaptureRequest($orderId);
            $response = $this->client->execute($request);
            
            if ($response->statusCode === 201) {
                $order = $response->result;
                return [
            'id' => $order->id,
                    'status' => $order->status,
                    'purchase_units' => $order->purchase_units
                ];
            }

            return false;
        } catch (Exception $e) {
            $this->lastError = $e->getMessage();
            $this->logPayPalAction('Error capturing order', ['error' => $e->getMessage()]);
            return false;
        }
    }

    // get the last error message
    public function getLastError() {
        return $this->lastError;
    }

    // log paypal actions
    private function logPayPalAction($action, $data) {
        if (!PAYPAL_LOG_ENABLED) {
            return;
        }
     $logEntry = date('Y-m-d H:i:s') . " | {$action} | " . json_encode($data) . "\n";
        file_put_contents(PAYPAL_LOG_FILE, $logEntry, FILE_APPEND);
    }
} 