<?php
session_start();
require_once '../db_connect.php';
require_once 'admin_functions.php';

// check if user admin/staff
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['user_role'], ['admin', 'staff'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (!$data) {

        echo json_encode(['status' => 'error', 'message' => 'Invalid data format']);
        exit;
    }

    // handle remove item action separately
    if (isset($data['action']) && $data['action'] === 'remove_item') {
        if (!isset($data['order_id']) || !isset($data['item_name'])) {
            echo json_encode(['status' => 'error', 'message' => 'Missing required fields for removing item']);
            exit;
        }

  $order_id = intval($data['order_id']);
        $item_name = mysqli_real_escape_string($conn, $data['item_name']);

        // get the item_id from menu_items
        $get_item_sql = "SELECT item_id FROM menu_items WHERE name = ?";
   $get_item_stmt = mysqli_prepare($conn, $get_item_sql);
        mysqli_stmt_bind_param($get_item_stmt, "s", $item_name);
     
        mysqli_stmt_execute($get_item_stmt);
        $item_result = mysqli_stmt_get_result($get_item_stmt);
        $item = mysqli_fetch_assoc($item_result);

        if (!$item) {
            echo json_encode(['status' => 'error', 'message' => 'Item not found']);
            exit;
        }

        // delete the order item
        $delete_sql = "DELETE FROM order_items WHERE order_id = ? AND item_id = ?";
        $delete_stmt = mysqli_prepare($conn, $delete_sql);
        mysqli_stmt_bind_param($delete_stmt, "ii", $order_id, $item['item_id']);


        if (mysqli_stmt_execute($delete_stmt)) {
            // log the action
            $action = "Removed item '{$item_name}' from order #{$order_id}";
       
         log_admin_action($conn, $_SESSION['user_id'], $action);
            echo json_encode(['status' => 'success']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Error removing item: ' . mysqli_error($conn)]);
        }
        exit;
    }

    // regular order update validation
$required_fields = ['order_id', 'status', 'payment_status', 'delivery_method', 'delivery_address', 'delivery_fee', 'notes'];
    foreach ($required_fields as $field) {
              if (!isset($data[$field])) {
            echo json_encode(['status' => 'error', 'message' => "Missing required field: $field"]);
            exit;
        }
    }

    $order_id = intval($data['order_id']);
    
    // validate status values
  $valid_statuses = ['pending', 'preparing', 'ready', 'delivered', 'collected', 'cancelled'];
    $valid_payment_statuses = ['pending', 'paid', 'refunded'];
  $valid_delivery_methods = ['pickup', 'delivery'];

    if (!in_array($data['status'], $valid_statuses)) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid order status']);
        exit;
  }
    if (!in_array($data['payment_status'], $valid_payment_statuses)) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid payment status']);
        exit;
  }
 if (!in_array($data['delivery_method'], $valid_delivery_methods)) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid delivery method']);
        exit;
    }

  $status = mysqli_real_escape_string($conn, $data['status']);
    $payment_status = mysqli_real_escape_string($conn, $data['payment_status']);
    $delivery_method = mysqli_real_escape_string($conn, $data['delivery_method']);
    $delivery_address = mysqli_real_escape_string($conn, $data['delivery_address']);
    $delivery_fee = floatval($data['delivery_fee']);
    $notes = mysqli_real_escape_string($conn, $data['notes']);

    // order details for logging
    $get_order_sql = "SELECT o.*, u.name as customer_name 
                    FROM orders o 
            
                          LEFT JOIN users u ON o.user_id = u.user_id 
                      WHERE o.order_id = ?";
 $get_order_stmt = mysqli_prepare($conn, $get_order_sql);
    mysqli_stmt_bind_param($get_order_stmt, "i", $order_id);
    mysqli_stmt_execute($get_order_stmt);
 $order = mysqli_fetch_assoc(mysqli_stmt_get_result($get_order_stmt));

    if (!$order) {
   echo json_encode(['status' => 'error', 'message' => 'Order not found']);
        exit;
  
  
    }

    // update order
    $sql = "UPDATE orders SET 
              order_status = ?, 
            payment_status = ?, 
             delivery_method = ?, 
            delivery_address = ?, 
  
            delivery_fee = ?, 
         notes = ? 
            WHERE order_id = ?";
    
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "ssssdsi", 
        $status, 
        $payment_status, 
        $delivery_method, 
       $delivery_address, 
        $delivery_fee, 
       $notes, 
        $order_id
    );

    if (mysqli_stmt_execute($stmt)) {
        // log action
        $action = "Updated order #{$order_id} for {$order['customer_name']}: ";
        $changes = [];
        
        if ($order['order_status'] !== $status) {
            $changes[] = "status to {$status}";
        }
    if ($order['payment_status'] !== $payment_status) {
            $changes[] = "payment to {$payment_status}";
        }
    if ($order['delivery_method'] !== $delivery_method) {
            $changes[] = "delivery method to {$delivery_method}";
      }
        if ($order['delivery_fee'] != $delivery_fee) {

           $changes[] = "delivery fee to £{$delivery_fee}";
        }
        if ($order['delivery_address'] !== $delivery_address) {
    $changes[] = "delivery address";
        }
        if ($order['notes'] !== $notes) {
            $changes[] = "notes";
        }
       
        if (!empty($changes)) {
     $action .= "Changed " . implode(", ", $changes);
            log_admin_action($conn, $_SESSION['user_id'], $action);
        }

 echo json_encode(['status' => 'success']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Error updating order: ' . mysqli_error($conn)]);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method']);
}
?> 