<?php
session_start();
include 'db_connect.php';
include 'header.php';

// check if order valid in db
$orderId = isset($_GET['order_id']) ? (int)$_GET['order_id'] : ($_SESSION['last_order_id'] ?? 0);

if ($orderId <= 0) {
    header('Location: index.php');
    exit;
}

// check user is loggedi n
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// order details from db
$order = null;
$orderItems = [];

$stmt = mysqli_prepare($conn, 
    "SELECT o.order_id, o.total_cost, o.order_status, o.payment_status, 
            o.delivery_method, o.delivery_address, o.delivery_fee, o.created_at,
            p.payment_method, p.transaction_id, p.status as payment_status
     FROM orders o
     LEFT JOIN payments p ON o.order_id = p.order_id
     WHERE o.order_id = ? AND o.user_id = ?");

if ($stmt) {
    mysqli_stmt_bind_param($stmt, "ii", $orderId, $_SESSION['user_id']);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $order = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);
}

// check order is for current user
if (!$order) {
    header('Location: index.php');
    exit;
}

// format for payment method
$paymentMethodDisplay = 'Credit/Debit Card';
if ($order['payment_method'] === 'paypal') {
    $paymentMethodDisplay = 'PayPal';
} elseif ($order['payment_method'] === 'apple_pay') {
    $paymentMethodDisplay = 'Apple Pay';
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Order Confirmation - The Pickled Flame</title>
    <link rel="stylesheet" href="styles.css"/>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:ital,wght@0,100..900;1,100..900&display=swap" rel="stylesheet">
</head>
<body>
    <main class="checkout-page-content">
        <div class="order-confirmation">
            <i class="fas fa-check-circle"></i>
            <h2>Order Successfully Placed!</h2>
            <p>Thank you for your order. We've received your payment and are preparing your food.</p>
            <div class="order-number">Order #<?php echo $orderId; ?></div>
            <p>A confirmation email has been sent to your registered email address.</p>
        </div>
        
    
        <div class="order-details">
            <h2>Order Details</h2>
            
            <div class="order-info-section">
                <div class="info-group">
         
                
                <span class="info-label">Order Date:</span>
                    <span class="info-value"><?php echo date('F j, Y, g:i a', strtotime($order['created_at'])); ?></span>
        </div>
                
                <div class="info-group">
                    <span class="info-label">Order Status:</span>
            <span class="info-value status-<?php echo strtolower($order['order_status']); ?>"><?php echo ucfirst($order['order_status']); ?></span>
                </div>
             
     <div class="info-group">
                    <span class="info-label">Payment Method:</span>
             <span class="info-value"><?php echo $paymentMethodDisplay; ?></span>
  
            </div>
                
                <div class="info-group">
             <span class="info-label">Payment Status:</span>
                <span class="info-value status-<?php echo strtolower($order['payment_status']); ?>"><?php echo ucfirst($order['payment_status']); ?></span>
                </div>
                
    <div class="info-group">
             <span class="info-label">Delivery Method:</span>
  
             <span class="info-value"><?php echo ucfirst($order['delivery_method']); ?></span>
                </div>
                
                <?php if ($order['delivery_method'] === 'delivery'): ?>
         <div class="info-group">
                    <span class="info-label">Delivery Address:</span>
             <span class="info-value"><?php echo nl2br(htmlspecialchars($order['delivery_address'])); ?></span>
                </div>
         <?php endif; ?>
            </div>
            
     <div class="order-totals-section">
                <div class="total-line">
              <span>Subtotal:</span>
                    <span>£<?php echo number_format($order['total_cost'] - $order['delivery_fee'], 2); ?></span>
          </div>
                
                <?php if ($order['delivery_fee'] > 0): ?>
                <div class="total-line">
               <span>Delivery Fee:</span>
                    <span>£<?php echo number_format($order['delivery_fee'], 2); ?></span>
                </div>
           <?php endif; ?>
                
         <div class="total-line grand-total">
               <span>Total:</span>
             <span>£<?php echo number_format($order['total_cost'], 2); ?></span>
                </div>
            </div>
            
            <div class="order-actions">
                <a href="menu.php" class="action-button">Return to Menu</a>
       </div>
        </div>
    </main>
    
    <script>
        let currentStep = 1;
      const statusSteps = ['pending', 'preparing', 'ready', 'delivered'];
    
        
        function simulateStatusUpdate() {
            console.log("Order tracking simulation is running...");
        }
        
        document.addEventListener('DOMContentLoaded', function() {
        });
    </script>
</body>
</html> 