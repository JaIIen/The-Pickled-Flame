<?php
session_start();
include 'db_connect.php';


header('Content-Type: application/json');

// check user logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode([
        'status' => 'error',
        'message' => 'You must be logged in to place an order.'
    ]);
    exit;
}



// check cart is empty
if (!isset($_SESSION['cart']) || empty($_SESSION['cart'])) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Your cart is empty. Cannot process an empty order.'
    ]);
    exit;
}

// get action
$action = $_POST['action'] ?? '';
if ($action !== 'process_order') {
    echo json_encode([
        'status' => 'error',
        'message' => 'Invalid action specified.'
    ]);
    exit;
}

// get order details
$cart = $_SESSION['cart'];
$orderInfo = $_SESSION['order_info'] ?? [];
$deliveryMethod = $orderInfo['delivery_method'] ?? 'pickup';
$deliveryAddress = $orderInfo['delivery_address'] ?? '';
$deliveryFee = (float)($orderInfo['delivery_fee'] ?? 0.00);
$notes = $orderInfo['notes'] ?? '';

// get payment method
$paymentMethod = $_POST['payment_method'] ?? 'credit_card';

// calc order total
$subtotal = 0;
foreach ($cart as $item) {
    $subtotal += $item['price'] * $item['quantity'];
}
$totalCost = $subtotal + $deliveryFee;

// get user id from session
$userId = $_SESSION['user_id'];

// check if a promo code was applied
$appliedPromo = $_SESSION['applied_promo'] ?? null;
if ($appliedPromo) {
    // take the discount from the total cost
    $totalCost -= $appliedPromo['discount'];
}

// check the orders table structure to debug
try {
    // func to check if a table exists
    function tableExists($conn, $tableName) {
        $result = mysqli_query($conn, "SHOW TABLES LIKE '$tableName'");
        return mysqli_num_rows($result) > 0;
    }
    
    // check and create tables if they don't exist
    if (!tableExists($conn, 'orders')) {
        error_log("Orders table doesn't exist. Creating it now...");
        $createOrdersTable = "CREATE TABLE orders (
         order_id int(11) NOT NULL AUTO_INCREMENT,
            user_id int(11) NOT NULL,
            order_type enum('pickup','delivery') NOT NULL,
            total_cost decimal(10,2) NOT NULL,
            order_status enum('pending','preparing','ready','delivered','cancelled') DEFAULT 'pending',
            payment_status enum('pending','paid','refunded') DEFAULT 'pending',
            created_at timestamp NOT NULL DEFAULT current_timestamp(),
            updated_at timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
         fulfilled_at timestamp NULL DEFAULT NULL,
            delivery_method enum('pickup','delivery') DEFAULT 'pickup',
         delivery_address text DEFAULT NULL,
            delivery_fee decimal(10,2) DEFAULT 0.00,
            notes text DEFAULT NULL,
         PRIMARY KEY (order_id),
            KEY user_id (user_id)
          ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;";
        
        if (!mysqli_query($conn, $createOrdersTable)) {
            error_log("Error creating orders table: " . mysqli_error($conn));
            throw new Exception("Error creating orders table: " . mysqli_error($conn));
        }
    }
    
    if (!tableExists($conn, 'payments')) {
        error_log("Payments table doesn't exist. Creating it now...");
        $createPaymentsTable = "CREATE TABLE payments (
            payment_id int(11) NOT NULL AUTO_INCREMENT,

         order_id int(11) NOT NULL,
            user_id int(11) NOT NULL,
            payment_method varchar(50) NOT NULL,
                    payment_total decimal(10,2) NOT NULL,
            transaction_id varchar(255) DEFAULT NULL,
          status enum('pending','completed','failed') DEFAULT 'pending',
            paid_at timestamp NULL DEFAULT NULL,
            PRIMARY KEY (payment_id),
            UNIQUE KEY transaction_id (transaction_id),
            KEY order_id (order_id),
            KEY user_id (user_id)
          ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;";
        
        if (!mysqli_query($conn, $createPaymentsTable)) {
            error_log("Error creating payments table: " . mysqli_error($conn));
                      throw new Exception("Error creating payments table: " . mysqli_error($conn));
        }
    }
    
    $tableCheckQuery = "DESCRIBE orders";
    $tableResult = mysqli_query($conn, $tableCheckQuery);
    if (!$tableResult) {
        error_log("Error checking orders table: " . mysqli_error($conn));
    } else {
        error_log("Orders table structure:");
        while ($row = mysqli_fetch_assoc($tableResult)) {
            error_log("Field: " . $row['Field'] . ", Type: " . $row['Type'] . ", Null: " . $row['Null'] . ", Key: " . $row['Key'] . ", Default: " . $row['Default']);
        }
    }
    
    $tableCheckQuery = "DESCRIBE payments";
    $tableResult = mysqli_query($conn, $tableCheckQuery);
    if (!$tableResult) {
        error_log("Error checking payments table: " . mysqli_error($conn));
  } else {
        error_log("Payments table structure:");
        while ($row = mysqli_fetch_assoc($tableResult)) {
            error_log("Field: " . $row['Field'] . ", Type: " . $row['Type'] . ", Null: " . $row['Null'] . ", Key: " . $row['Key'] . ", Default: " . $row['Default']);
        }
    }
} catch (Exception $e) {
    error_log("Exception checking table structure: " . $e->getMessage());
}

try {
    // check if foreign key constraints exist for orders table
    $checkOrdersFKQuery = "SELECT * FROM information_schema.TABLE_CONSTRAINTS 
                          WHERE CONSTRAINT_TYPE = 'FOREIGN KEY' 
                          AND TABLE_NAME = 'orders' 
                          AND CONSTRAINT_NAME LIKE '%user_id%'";
    $ordersFkResult = mysqli_query($conn, $checkOrdersFKQuery);
    

    if (mysqli_num_rows($ordersFkResult) > 0) {
        error_log("Foreign key constraint exists for user_id in orders table. Checking if user exists...");
        
        $checkUserQuery = "SELECT user_id FROM users WHERE user_id = ?";
        $checkUserStmt = mysqli_prepare($conn, $checkUserQuery);
        
        if ($checkUserStmt) {
           mysqli_stmt_bind_param($checkUserStmt, "i", $userId);
            mysqli_stmt_execute($checkUserStmt);
    
        $userResult = mysqli_stmt_get_result($checkUserStmt);
            
            if (mysqli_num_rows($userResult) == 0) {
                error_log("User ID $userId does not exist in users table. This will cause a foreign key constraint error.");
                
                
                echo json_encode([
                    'status' => 'error',
                    'message' => 'User account issue. Please try logging out and logging back in.'
             ]);
                exit;
            }
            
            mysqli_stmt_close($checkUserStmt);
        }
    }
    
    // transaction
    mysqli_begin_transaction($conn);
    
    // debug
    error_log("Processing order, User ID: $userId, Delivery Method: $deliveryMethod, Total Cost: $totalCost");
    
    // valid delivery method
 if (!in_array($deliveryMethod, ['pickup', 'delivery'])) {
        echo json_encode([
            'status' => 'error',
            'message' => 'Invalid delivery method specified.'
        ]);
        exit;
    }

    // insert into orders table
    $orderQuery = "INSERT INTO orders (user_id, order_type, total_cost, order_status, payment_status, 
                    delivery_method, delivery_address, delivery_fee, notes) 
                  VALUES (?, ?, ?, 'pending', 'pending', ?, ?, ?, ?)";
    
    error_log("Order query: $orderQuery");
 
    $stmt = mysqli_prepare($conn, $orderQuery);
    if (!$stmt) {
        error_log("Prepare error: " . mysqli_error($conn));
        throw new Exception("Error preparing order statement: " . mysqli_error($conn));
    }
    
    try {
        // debug log before binding
        error_log("About to bind parameters - userId: $userId, deliveryMethod: $deliveryMethod, totalCost: $totalCost, deliveryAddress: $deliveryAddress, deliveryFee: $deliveryFee, notes: $notes");
        
        mysqli_stmt_bind_param(
            $stmt, 
            "isdssds", 
           $userId,         
            $deliveryMethod,  
    
            $totalCost,      
            $deliveryMethod,  

            $deliveryAddress, 
            $deliveryFee,     
            $notes            
        );
        
        // debug
  
        error_log("Parameters bound successfully");
    } catch (Exception $e) {
        error_log("Bind param error: " . $e->getMessage());
        error_log("Parameters: userId=$userId, deliveryMethod=$deliveryMethod, totalCost=$totalCost, deliveryAddress=$deliveryAddress, deliveryFee=$deliveryFee, notes=$notes");
        throw new Exception("Error binding parameters: " . $e->getMessage());
    }
    
    error_log("Executing order statement with parameters: UserID=$userId, DeliveryMethod=$deliveryMethod, TotalCost=$totalCost, DeliveryAddress=$deliveryAddress, DeliveryFee=$deliveryFee, Notes=$notes");
    
    $orderResult = mysqli_stmt_execute($stmt);
    if (!$orderResult) {
      error_log("Execute error: " . mysqli_stmt_error($stmt));
        throw new Exception("Error saving order: " . mysqli_stmt_error($stmt));
    }
    
    // order id get
    $orderId = mysqli_insert_id($conn);
    error_log("Order created with ID: $orderId");
    
    // debug
    error_log("Cart contents: " . json_encode($cart));
    
    // sql insett order items
    error_log("Inserting order items for order ID: $orderId");
    foreach ($cart as $item) {
        // debug
     error_log("Processing cart item: " . json_encode($item));
        
        // get item id
        $itemId = isset($item['item_id']) ? $item['item_id'] : $item['id'];
        
        // isnert into table
      $sqlOrderItem = "INSERT INTO order_items (order_id, item_id, quantity, price) VALUES (?, ?, ?, ?)";
        $stmtOrderItem = mysqli_prepare($conn, $sqlOrderItem);
        if ($stmtOrderItem) {
            mysqli_stmt_bind_param($stmtOrderItem, "iiid", $orderId, $itemId, $item['quantity'], $item['price']);
            if (!mysqli_stmt_execute($stmtOrderItem)) {
                
                error_log("Error inserting order item: " . mysqli_stmt_error($stmtOrderItem));
                throw new Exception("Error saving order items: " . mysqli_stmt_error($stmtOrderItem));
            }
            mysqli_stmt_close($stmtOrderItem);
        }
        
        // get menu items
        $sqlItem = "SELECT name FROM menu_items WHERE item_id = ?";
        $stmtItem = mysqli_prepare($conn, $sqlItem);
        if ($stmtItem) {

            mysqli_stmt_bind_param($stmtItem, "i", $itemId);
          mysqli_stmt_execute($stmtItem);
            $resultItem = mysqli_stmt_get_result($stmtItem);
            if ($rowItem = mysqli_fetch_assoc($resultItem)) {
             $itemDetails[] = [
                    'name' => $rowItem['name'],
                    'quantity' => $item['quantity'],
                    'price' => $item['price']
                ];
                error_log("Added item to email: " . $rowItem['name'] . " x" . $item['quantity']);
            } else {
                error_log("Could not find menu item with ID: " . $itemId);
            }
         mysqli_stmt_close($stmtItem);
        }
    }
    
   
    // order confirmation email
    $emailSent = false;
    try {
        $emailSent = sendOrderConfirmationEmail($userId, $orderId, $cart, $deliveryMethod, $deliveryAddress, $totalCost, $deliveryFee);
    } catch (Exception $e) {
        error_log("Exception sending order confirmation email: " . $e->getMessage());
    }
    
    // create transaction id
   
    $transactionId = 'SIMULATED_TRANS_' . time() . '_' . mt_rand(1000, 9999);
    error_log("Generated transaction ID: $transactionId for payment method: $paymentMethod");
    
    // insert into table payemnts
    $paymentQuery = "INSERT INTO payments (order_id, user_id, payment_method, payment_total, transaction_id, status, paid_at) 
                    VALUES (?, ?, ?, ?, ?, 'completed', NOW())";
    
    error_log("Payment query: $paymentQuery");
   
    
    $paymentStmt = mysqli_prepare($conn, $paymentQuery);
    if (!$paymentStmt) {
        error_log("Payment prepare error: " . mysqli_error($conn));
        
        if (strpos(mysqli_error($conn), 'foreign key constraint') !== false) {
            error_log("Foreign key constraint detected. Checking if foreign keys are set up...");
            
            $checkFKQuery = "SELECT * FROM information_schema.TABLE_CONSTRAINTS 
                            WHERE CONSTRAINT_TYPE = 'FOREIGN KEY' 
                            AND TABLE_NAME = 'payments' 
                            AND CONSTRAINT_NAME LIKE '%order_id%'";
   
   $fkResult = mysqli_query($conn, $checkFKQuery);
            
            if (mysqli_num_rows($fkResult) > 0) {
                error_log("Foreign key constraint exists. This might be causing the issue.");
                
                $safePaymentMethod = mysqli_real_escape_string($conn, $paymentMethod);
                $safeTransactionId = mysqli_real_escape_string($conn, $transactionId);
                
                $directInsertQuery = "INSERT INTO payments (order_id, user_id, payment_method, payment_total, transaction_id, status, paid_at) 
                                     VALUES ($orderId, $userId, '$safePaymentMethod', $totalCost, '$safeTransactionId', 'completed', NOW())";
                
                error_log("Trying direct insert: $directInsertQuery");
   
                if (!mysqli_query($conn, $directInsertQuery)) {
                    throw new Exception("Error saving payment with direct insertion: " . mysqli_error($conn));
                } else {
                    error_log("Direct payment insertion successful");
                    goto update_order;
                }
            }
        }
   
        
        throw new Exception("Error preparing payment statement: " . mysqli_error($conn));
    }
    
    try {
        mysqli_stmt_bind_param(
            $paymentStmt, 
            "iisds", 
   
            $orderId, 
            $userId, 
            $paymentMethod, 
            $totalCost, 
            $transactionId
        );
  
    } catch (Exception $e) {
        error_log("Payment bind param error: " . $e->getMessage());
        error_log("Payment parameters: orderId=$orderId, userId=$userId, paymentMethod=$paymentMethod, totalCost=$totalCost, transactionId=$transactionId");
        throw new Exception("Error binding payment parameters: " . $e->getMessage());
    }
    
    error_log("Executing payment with parameters: OrderID=$orderId, UserID=$userId, PaymentMethod=$paymentMethod, Total=$totalCost, TransactionID=$transactionId");
  
    
    $paymentResult = mysqli_stmt_execute($paymentStmt);
    if (!$paymentResult) {
        error_log("Payment execute error: " . mysqli_stmt_error($paymentStmt));
        throw new Exception("Error saving payment: " . mysqli_stmt_error($paymentStmt));
    }
    
    error_log("Payment record created successfully");
    
    update_order:
    // update order statements
   
    $updateQuery = "UPDATE orders SET order_status = 'preparing', payment_status = 'paid' WHERE order_id = ?";
    $updateStmt = mysqli_prepare($conn, $updateQuery);
    if (!$updateStmt) {
        throw new Exception("Error preparing update statement: " . mysqli_error($conn));
    }
    
    mysqli_stmt_bind_param($updateStmt, "i", $orderId);
    $updateResult = mysqli_stmt_execute($updateStmt);
   
    if (!$updateResult) {
        throw new Exception("Error updating order status: " . mysqli_error($conn));
    }
    
    mysqli_commit($conn);
    
    // add promo code uses
    if ($appliedPromo) {
        $updatePromoQuery = "UPDATE promo_codes SET times_used = times_used + 1 WHERE code_id = ?";
            $updatePromoStmt = mysqli_prepare($conn, $updatePromoQuery);
        if ($updatePromoStmt) {
            mysqli_stmt_bind_param($updatePromoStmt, "i", $appliedPromo['promo_id']);
            mysqli_stmt_execute($updatePromoStmt);
            mysqli_stmt_close($updatePromoStmt);
        }
    }

    // orderr id store
    $_SESSION['last_order_id'] = $orderId;
    
  // clear cart
    $_SESSION['cart'] = [];
 $_SESSION['order_info'] = [];
    $_SESSION['applied_promo'] = null; // Clear the applied promo code
    
  
    // return
    echo json_encode([
        'status' => 'success',
        'message' => 'Order processed successfully!',
        'order_id' => $orderId
    ]);
    
} catch (Exception $e) {
   
    mysqli_rollback($conn);
  
   
   
    echo json_encode([
        'status' => 'error',
        'message' => 'Order processing failed: ' . $e->getMessage()
    ]);
}

// close db conn
if (isset($conn)) {
 mysqli_close($conn);
}
exit;

// send email func
function sendOrderConfirmationEmail($userId, $orderId, $cart, $deliveryMethod, $deliveryAddress, $totalCost, $deliveryFee) {
    global $conn;
 include_once 'email_utils.php'; 

   
   
    // get user details
    $sqlUser = "SELECT email, name FROM users WHERE user_id = ?";
    $stmtUser = mysqli_prepare($conn, $sqlUser);
    if (!$stmtUser) {
        error_log("Order Confirm Email: Failed to prepare user lookup: " . mysqli_error($conn));
        return false;
  
    }
    
    mysqli_stmt_bind_param($stmtUser, "i", $userId);
    mysqli_stmt_execute($stmtUser);
    $resultUser = mysqli_stmt_get_result($stmtUser);
  
    

    if ($rowUser = mysqli_fetch_assoc($resultUser)) {
      $userEmail = $rowUser['email'];
 
 
        $userName = htmlspecialchars($rowUser['name']);
    } else {
        error_log("Order Confirm Email: Could not find user ID: $userId");
        mysqli_stmt_close($stmtUser);
        return false;
    }
    mysqli_stmt_close($stmtUser);

    // get menu items 
    $itemDetails = [];
    foreach ($cart as $item) {
        // debugs
        error_log("Processing cart item for email: " . json_encode($item));
        
      // get item id
        $itemId = isset($item['item_id']) ? $item['item_id'] : $item['id'];
        
        $sqlItem = "SELECT name FROM menu_items WHERE item_id = ?";
        $stmtItem = mysqli_prepare($conn, $sqlItem);
        if ($stmtItem) {
            mysqli_stmt_bind_param($stmtItem, "i", $itemId);
            mysqli_stmt_execute($stmtItem);
            $resultItem = mysqli_stmt_get_result($stmtItem);
           if ($rowItem = mysqli_fetch_assoc($resultItem)) {
                $itemDetails[] = [
                    'name' => $rowItem['name'],
                    'quantity' => $item['quantity'],
                    'price' => $item['price']
               ];
                error_log("Added item to email: " . $rowItem['name'] . " x" . $item['quantity']);
            } else {
                error_log("Could not find menu item with ID: " . $itemId);
            }
            mysqli_stmt_close($stmtItem);
        }
    }

    // email html
 $content = "<p>Dear $userName,</p>";
    $content .= "<p>Thank you for your order at The Pickled Flame. Here are your order details:</p>";
    
    $content .= "<div class='details'><table class='details-table'>";
 $content .= "<tr><th>Order ID</th><td>#" . htmlspecialchars($orderId) . "</td></tr>";
    $content .= "<tr><th>Order Type</th><td>" . htmlspecialchars(ucfirst($deliveryMethod)) . "</td></tr>";
    
    if ($deliveryMethod === 'delivery') {
        $content .= "<tr><th>Delivery Address</th><td>" . htmlspecialchars($deliveryAddress) . "</td></tr>";
    }
    
    $content .= "</table></div>";
    
    // order items
 $content .= "<h3>Order Items:</h3>";
 $content .= "<table class='details-table' style='width: 100%;'>";
    $content .= "<tr><th>Item</th><th>Quantity</th><th>Price</th><th>Total</th></tr>";
    
    foreach ($itemDetails as $item) {
        $itemTotal = $item['quantity'] * $item['price'];
        $content .= "<tr>";
    $content .= "<td>" . htmlspecialchars($item['name']) . "</td>";
    $content .= "<td>" . htmlspecialchars($item['quantity']) . "</td>";
   
   
    $content .= "<td>£" . number_format($item['price'], 2) . "</td>";
        $content .= "<td>£" . number_format($itemTotal, 2) . "</td>";
        $content .= "</tr>";
    }
    
    // order totals
    $content .= "<tr><td colspan='3' style='text-align: right;'><strong>Subtotal:</strong></td>";
    $content .= "<td>£" . number_format($totalCost - $deliveryFee, 2) . "</td></tr>";
    
    if ($deliveryMethod === 'delivery') {
  
  
        $content .= "<tr><td colspan='3' style='text-align: right;'><strong>Delivery Fee:</strong></td>";
        $content .= "<td>£" . number_format($deliveryFee, 2) . "</td></tr>";
    }
    
    $content .= "<tr><td colspan='3' style='text-align: right;'><strong>Total:</strong></td>";
    $content .= "<td>£" . number_format($totalCost, 2) . "</td></tr>";

    $content .= "</table>";


    if ($deliveryMethod === 'pickup') {

        $content .= "<p><strong>Pickup Instructions:</strong><br>";
        $content .= "Please collect your order from our restaurant at:<br>";
   $content .= "The Pickled Flame<br>";
        $content .= "12 Cole Street<br>";
             $content .= "CF24 3PX<br>";
        $content .= "Your order will be ready for collection in approximately 30-45 minutes.</p>";
    } else {
        $content .= "<p><strong>Delivery Information:</strong><br>";
        $content .= "Your order will be delivered to:<br>";
        $content .= htmlspecialchars($deliveryAddress) . "<br>";
        $content .= "Estimated delivery time: 45-60 minutes</p>";
    }

  
    $content .= "<p>If you have any questions about your order, please contact us at 02920302972.</p>";
    $content .= "<p>Thank you for choosing The Pickled Flame!</p>";

    // send email
    $emailBody = get_email_template('Order Confirmation', $content, '#4a6741');
    return send_email($userEmail, "Your Order Confirmation - The Pickled Flame #$orderId", $emailBody);
} 