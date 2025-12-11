<?php
session_start();
require_once 'vendor/autoload.php';
require_once 'config/stripe_config.php';

// intialise stripe
\Stripe\Stripe::setApiKey(STRIPE_SECRET_KEY);

// check if user is logged in
if (!isset($_SESSION['user_id'])) {
    $_SESSION['return_to'] = 'checkout_for_launch.php';
  header('Location: login.php?redirect=checkout');
    exit;
}

// check if cart is empty
if (!isset($_SESSION['cart']) || empty($_SESSION['cart'])) {
 header('Location: cart_page.php');
    exit;
}

// calc order total
$cartItems = [];
$subtotal = 0;
foreach ($_SESSION['cart'] as $item) {
    $cartItems[] = $item;
    $subtotal += $item['price'] * $item['quantity'];
}

$deliveryFee = $_SESSION['order_info']['delivery_fee'] ?? 0;
$grandTotal = $subtotal + $deliveryFee;

// handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // create a payment intent
        $paymentIntent = \Stripe\PaymentIntent::create([
            'amount' => $grandTotal * 100, // convert to pennies
        'currency' => 'gbp',
             'payment_method_types' => ['card'],
                 'metadata' => [
                'user_id' => $_SESSION['user_id'],
                'order_type' => $_SESSION['order_info']['delivery_method'] ?? 'pickup'
            ]
        ]);

        // return the client secret to  ui
        echo json_encode(['clientSecret' => $paymentIntent->client_secret]);
        exit;
    } catch (Exception $e) {
           http_response_code(500);
        echo json_encode(['error' => $e->getMessage()]);
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Secure Checkout</title>
    <script src="https://js.stripe.com/v3/"></script>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <main class="checkout-container">
        <div class="checkout-content">
            <h1>Secure Checkout</h1>
            
            <!-- order sum -->
            <div class="order-summary">
                <h2>Order Summary</h2>
                <div class="summary-items">
             <?php foreach ($cartItems as $item): ?>
                        <div class="summary-item">
                            <span><?php echo htmlspecialchars($item['name']); ?> x <?php echo $item['quantity']; ?></span>
                    <span>$<?php echo number_format($item['price'] * $item['quantity'], 2); ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="summary-total">
                    <div class="subtotal">
                        <span>Subtotal:</span>
                        <span>$<?php echo number_format($subtotal, 2); ?></span>
                    </div>
               <div class="delivery-fee">
                        <span>Delivery Fee:</span>
                        <span>$<?php echo number_format($deliveryFee, 2); ?></span>
            </div>
                    <div class="grand-total">
                <span>Total:</span>
                        <span>$<?php echo number_format($grandTotal, 2); ?></span>
                    </div>
                </div>
            </div>

            <!-- payment form -->
            <div class="payment-section">
                <h2>Payment Information</h2>
              <form id="payment-form">
                    <div id="payment-element">
                        <!-- stripe elements -->
                 </div>
                    <button id="submit-payment" class="btn-submit">
                        <span id="button-text">Pay Now</span>
                        <div id="spinner" class="spinner hidden"></div>
                    </button>
                    <div id="payment-message" class="hidden"></div>
                </form>
            </div>
        </div>
    </main>

    <script>
        // intialise stripe
     const stripe = Stripe('<?php echo STRIPE_PUBLISHABLE_KEY; ?>');
        const elements = stripe.elements();

        // create payment element
        const paymentElement = elements.create('payment');
        paymentElement.mount('#payment-element');

        // Handle form submission
        const form = document.getElementById('payment-form');
        const submitButton = document.getElementById('submit-payment');

        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            submitButton.disabled = true;
            submitButton.querySelector('#spinner').classList.remove('hidden');
            submitButton.querySelector('#button-text').classList.add('hidden');

            try {
                // create payment intent
                const response = await fetch('checkout_for_launch.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    }
                });

                const data = await response.json();

                if (data.error) {
                    throw new Error(data.error);
                }

                // confirm the payment
                const { error } = await stripe.confirmPayment({
                    elements,
                    clientSecret: data.clientSecret,
                 confirmParams: {
                        return_url: `${window.location.origin}/order_confirmation.php`,
                    }
                });

                if (error) {
                    throw error;
                }

            } catch (error) {
                const messageDiv = document.getElementById('payment-message');
                messageDiv.textContent = error.message;
               messageDiv.classList.remove('hidden');
                submitButton.disabled = false;
              submitButton.querySelector('#spinner').classList.add('hidden');
                submitButton.querySelector('#button-text').classList.remove('hidden');
            }
        });
    </script>

    <style>
        .spinner {
            width: 20px;
            height: 20px;
            border: 3px solid #f3f3f3;
         border-top: 3px solid #3498db;
            border-radius: 50%;
           animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        .hidden {
          display: none;
        }

        #payment-message {
            color: rgb(105, 115, 134);
            text-align: center;
            font-size: 16px;
          line-height: 20px;
            padding-top: 12px;
        }

        #payment-element {
            margin-bottom: 24px;
        }

        #submit-payment {
            background: #5469d4;
            color: #ffffff;
            border-radius: 4px;
            border: 0;
        padding: 12px 16px;
            font-size: 16px;
               font-weight: 600;
         cursor: pointer;
            display: block;
            width: 100%;
            transition: all 0.2s ease;
   }

        #submit-payment:hover {
            filter: brightness(1.1);
        }

        #submit-payment:disabled {
     opacity: 0.5;
            cursor: default;
        }
    </style>
</body>
</html> 