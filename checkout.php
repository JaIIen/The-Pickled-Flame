<?php
session_start();
include 'db_connect.php';
include 'header.php';

// check if user logged in
if (!isset($_SESSION['user_id'])) {
    // send to login page if not logged in
    $_SESSION['return_to'] = 'checkout.php';
    header('Location: login.php?redirect=checkout');
    exit;
}

// check if cart isnt empty
if (!isset($_SESSION['cart']) || empty($_SESSION['cart'])) {
    // go back if is empty
    header('Location: cart_page.php');
    exit;
}

// delivery info
$orderInfo = $_SESSION['order_info'] ?? [];
$deliveryMethod = $orderInfo['delivery_method'] ?? 'pickup';
$deliveryAddress = $orderInfo['delivery_address'] ?? '';
$deliveryFee = $orderInfo['delivery_fee'] ?? 0;

// cart total calc
$cartItems = [];
$subtotal = 0;
foreach ($_SESSION['cart'] as $item) {
    $cartItems[] = $item;
    $subtotal += $item['price'] * $item['quantity'];
}

// calcucate grand total 
$grandTotal = $subtotal + $deliveryFee;

// paypal handler
if ($paymentMethod === 'paypal') {
    require_once 'services/paypal/PayPalService.php';
    
    // intialise PayPal service
    $paypalService = new PayPalService();

    // get cart items
    $cart = $_SESSION['cart'] ?? [];
    $total = 0;

    foreach ($cart as $item) {
        $total += $item['price'] * $item['quantity'];
    }

    // paypal order ceeate
    $orderData = [
        'total' => $total,
        'items' => $cart
    ];

    $order = $paypalService->createOrder($orderData);

    if (!$order) {
        // paypal error handling
        $error = $paypalService->getLastError();
        exit('Error creating PayPal order: ' . $error);
    }

   
    $_SESSION['paypal_order_id'] = $order['id'];

    $approvalUrl = '';
    foreach ($order['links'] as $link) {
        if ($link['rel'] === 'approve') {
            $approvalUrl = $link['href'];
            break;
        }
    }

    if (!$approvalUrl) {
        exit('Error: Could not find PayPal approval URL');
    }

    // redirect to paypal
    header('Location: ' . $approvalUrl);
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Checkout - The Pickled Flame</title>
    <link rel="stylesheet" href="styles.css"/>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
     <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:ital,wght@0,100..900;1,100..900&display=swap" rel="stylesheet">
</head>
<body>
    <main class="checkout-page-content">
        <h1>Checkout</h1>
        
        <div class="checkout-container">
            <div class="order-summary">
                <h2>Order Summary</h2>
                <div class="order-items">
                    <?php foreach ($cartItems as $item): ?>
                        <div class="order-item">
                            <span class="item-name"><?php echo htmlspecialchars($item['name']); ?></span>
                    <span class="item-quantity">x<?php echo $item['quantity']; ?></span>
                       <span class="item-price">£<?php echo number_format($item['price'] * $item['quantity'], 2); ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <div class="order-totals">
                    <div class="total-line">
                  <span>Subtotal:</span>
                        <span>£<?php echo number_format($subtotal, 2); ?></span>
             </div>
                    <?php if ($deliveryMethod === 'delivery'): ?>
                    <div class="total-line">
                        <span>Delivery Fee:</span>
              <span>£<?php echo number_format($deliveryFee, 2); ?></span>
                    </div>
                    <?php endif; ?>
                    <div class="total-line grand-total">
                        <span>Grand Total:</span>
                        <span>£<?php echo number_format($grandTotal, 2); ?></span>
             </div>
     </div>
                
            <div class="delivery-info">
                    <h3>Delivery Information</h3>
            <p><strong>Method:</strong> <?php echo ucfirst($deliveryMethod); ?></p>
                    <?php if ($deliveryMethod === 'delivery'): ?>
               <p><strong>Address:</strong> <?php echo nl2br(htmlspecialchars($deliveryAddress)); ?></p>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="payment-section">
                <h2>Payment Information</h2>
                
          <div class="payment-methods">
                    <h3>Select Payment Method</h3>
                    <div class="payment-options">
                     <label class="payment-option">
                            <input type="radio" name="payment-method" value="credit-card" id="credit-card-option" checked>
                            <span class="option-label"><i class="fas fa-credit-card"></i> Credit/Debit Card</span>
                        </label>
                        <label class="payment-option">
                     <input type="radio" name="payment-method" value="paypal" id="paypal-option">
                     <span class="option-label"><i class="fab fa-paypal"></i> PayPal</span>
                 </label>
                        <label class="payment-option">
                            <input type="radio" name="payment-method" value="apple-pay" id="apple-pay-option">
                            <span class="option-label"><i class="fab fa-apple-pay"></i> Apple Pay</span>
                 </label>
                    </div>
                </div>
                
          <div id="credit-card-form" class="payment-form">
                    <div class="form-group">
                        <label for="card-number">Card Number</label>
                        <input type="text" id="card-number" placeholder="1234 5678 9012 3456" maxlength="19">
              </div>
       
              <div class="form-row">
                     <div class="form-group half">
                            <label for="card-expiry">Expiry Date</label>
                    <input type="text" id="card-expiry" placeholder="MM/YY" maxlength="5">
                        </div>
                        <div class="form-group half">
                            <label for="card-cvv">CVV</label>
                    
                            <input type="text" id="card-cvv" placeholder="123" maxlength="3">
                        </div>
                    </div>
                    
                    <div class="form-group">
                  <label for="card-name">Name on Card</label>
                        <input type="text" id="card-name" placeholder="John Smith">
                    </div>
                </div>
                
                <div id="paypal-form" class="payment-form" style="display: none;">
                    <p class="api-info">
            
                    <i class="fab fa-paypal"></i> You will be redirected to PayPal to complete your payment securely.
                    </p>
                    <div class="paypal-button-container">
                        <button class="paypal-button" disabled>
                            <span class="paypal-button-text">PayPal</span>
                </button>
                    </div>
                </div>
                
         <div id="apple-pay-form" class="payment-form" style="display: none;">
                    <p class="api-info">
                        <i class="fab fa-apple-pay"></i> Click the Apple Pay button to complete your payment.
                    </p>
                    <div class="apple-pay-button-container">
                        <button class="apple-pay-button" disabled>
                            <span class="apple-pay-button-text">Apple Pay</span>
                        </button>
                    </div>
                </div>
                
                <button class="btn-submit" id="complete-payment-btn">Complete Order</button>
        <a href="cart_page.php" class="back-to-cart">Back to Cart</a>
            </div>
        </div>
    </main>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // selector for payment 
            const creditCardOption = document.getElementById('credit-card-option');
            const paypalOption = document.getElementById('paypal-option');
            const applePayOption = document.getElementById('apple-pay-option');
            
            const creditCardForm = document.getElementById('credit-card-form');
            const paypalForm = document.getElementById('paypal-form');
            const applePayForm = document.getElementById('apple-pay-form');
            
            // toggle payment forms
            function togglePaymentForms() {
                if (creditCardOption.checked) {
                    creditCardForm.style.display = 'block';
            
                    paypalForm.style.display = 'none';
               applePayForm.style.display = 'none';
                } else if (paypalOption.checked) {
               creditCardForm.style.display = 'none';
                    paypalForm.style.display = 'block';
                    applePayForm.style.display = 'none';
                } else if (applePayOption.checked) {
                    creditCardForm.style.display = 'none';
               paypalForm.style.display = 'none';
                    applePayForm.style.display = 'block';
                }
            }
            
            // event listeners for paymnents
            creditCardOption.addEventListener('change', togglePaymentForms);
            paypalOption.addEventListener('change', togglePaymentForms);
            applePayOption.addEventListener('change', togglePaymentForms);
            
            // card no. format
            const cardNumberInput = document.getElementById('card-number');
            if (cardNumberInput) {
                cardNumberInput.addEventListener('input', function(e) {
                    // remove any non-digit characters
                    let value = this.value.replace(/\D/g, '');
                    
                    // spaces between 4 nos
                    if (value.length > 0) {
                        value = value.match(/.{1,4}/g).join(' ');
                    }
                    

                    this.value = value;
                });
            }
            
            // expiry date
            const cardExpiryInput = document.getElementById('card-expiry');
            if (cardExpiryInput) {
                cardExpiryInput.addEventListener('input', function(e) {
                    let value = this.value.replace(/\D/g, '');
                    
                    if (value.length > 2) {
                        value = value.substring(0, 2) + '/' + value.substring(2, 4);
                    }
                    


                    this.value = value;
                         });
            }
            
            // form validation
            function validateCreditCardForm() {
                const cardNumber = document.getElementById('card-number').value.replace(/\s/g, '');
                const cardExpiry = document.getElementById('card-expiry').value;
                const cardCVV = document.getElementById('card-cvv').value;
                const cardName = document.getElementById('card-name').value;
                
                // validation (demo))
        if (cardNumber.length < 16) {
                    alert('Please enter a valid card number');
          return false;
              }
                
                if (!cardExpiry.match(/^\d{2}\/\d{2}$/)) {
              alert('Please enter a valid expiry date (MM/YY)');
                    return false;
                }
                
                if (cardCVV.length < 3) {
                    alert('Please enter a valid CVV');
               return false;
                }
                
                if (cardName.trim() === '') {
                    alert('Please enter the name on the card');
                    return false;
                }
                
                return true;
            }
            
            // complete order button
            const completeOrderBtn = document.getElementById('complete-payment-btn');
            if (completeOrderBtn) {
                completeOrderBtn.addEventListener('click', function(e) {
                    e.preventDefault();
                    
                    // validate based on selected payment method
                    let isValid = true;
                    let paymentMethod = '';
                    
                    if (creditCardOption.checked) {
                        isValid = validateCreditCardForm();
                 paymentMethod = 'credit_card';
                    } else if (paypalOption.checked) {
                        paymentMethod = 'paypal';
                        // simulate paypal validation
                  alert('In a real implementation, you would be redirected to PayPal for secure payment processing.');
                    } else if (applePayOption.checked) {
                        paymentMethod = 'apple_pay';
                        // simulate Apple Pay validation
                        alert('In a real implementation, this would trigger Apple Pay.');
                    }
                    
                    if (isValid) {
                        completeOrderBtn.textContent = 'Processing...';
                        completeOrderBtn.disabled = true;
                        
                        //simulate payment
                        setTimeout(function() {
                            // process order
                            const formData = new FormData();
                            formData.append('action', 'process_order');
                            formData.append('payment_method', paymentMethod);
                            
                            // submit orderr to db
                            fetch('order_handler.php', {
                                method: 'POST',
                                body: formData
                       })
                            .then(response => {
                                if (!response.ok) {
                                    console.error(`HTTP error! Status: ${response.status}`);
                                    return response.text().then(text => {
                             throw new Error(`HTTP error! Status: ${response.status}, Body: ${text}`);
                                    });
                                }
                       return response.json();
                                   })
                      .then(data => {
                                console.log("Order processing response:", data);
                                if (data.status === 'success') {
                             // send to order confirmation
                              window.location.href = 'order_confirmation.php?order_id=' + data.order_id;
                                } else {
                                    console.error("Error from server:", data);
                         alert('Error processing order: ' + data.message);
                                    completeOrderBtn.textContent = 'Complete Order';
                        completeOrderBtn.disabled = false;
                                }
                            })
                            .catch(error => {
                          console.error('Error processing order:', error);
               alert('Could not process your order. Please try again. Error details: ' + error.message);
                           completeOrderBtn.textContent = 'Complete Order';
                                completeOrderBtn.disabled = false;
                            });
                        }, 2000); // delay for processing
                    }
                });
            }
        });
    </script>
</body>
</html> 