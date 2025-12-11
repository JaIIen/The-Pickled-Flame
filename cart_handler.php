<?php
session_start();
include 'db_connect.php'; 

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

header('Content-Type: application/json');
$action = $_POST['action'] ?? $_GET['action'] ?? '';
$response = ['status' => 'error', 'message' => 'Unknown error.'];

// helper func for cart total calc
function calculateCartTotals() {
    $totalItems = 0;
    $grandTotal = 0;
    foreach ($_SESSION['cart'] as $item) {
        $totalItems += $item['quantity'];
        $grandTotal += $item['price'] * $item['quantity'];
    }
    return ['total_items' => $totalItems, 'grand_total' => number_format($grandTotal, 2)];
}

switch ($action) {
    case 'add':
    $itemId = (int)($_POST['item_id'] ?? 0);
    if ($itemId > 0) {
            $stmt = $conn->prepare("SELECT name, price FROM menu_items WHERE item_id = ? AND is_available = 1");
        if ($stmt) {
                $stmt->bind_param("i", $itemId);
                $stmt->execute();
                $result = $stmt->get_result();
                if ($dbItem = $result->fetch_assoc()) {
              if (isset($_SESSION['cart'][$itemId])) {
                    $_SESSION['cart'][$itemId]['quantity']++;
                    } else {
                    $_SESSION['cart'][$itemId] = [
                            'id' => $itemId,
                            'name' => $dbItem['name'],
                            'price' => $dbItem['price'],
                            'quantity' => 1
                        ];
                    }
                    $totals = calculateCartTotals();
                    $response = [
                        'status' => 'success',
                        'message' => $dbItem['name'] . ' added to cart.',
                        'item_count' => $totals['total_items'],
                    'grand_total' => $totals['grand_total']
                    ];
                } else {
                    $response = ['status' => 'error', 'message' => 'Item not found or not available.'];
                }
                $stmt->close();
            } else {
                $response = ['status' => 'error', 'message' => 'Database query error.'];
            }
        } else {
            $response = ['status' => 'error', 'message' => 'Invalid item ID.'];
        }
        break;

    case 'get_cart_data':
        $cartItems = [];
        $totals = calculateCartTotals();
    foreach ($_SESSION['cart'] as $item) {
            $cartItems[] = [
                'name' => $item['name'],
            'quantity' => $item['quantity'],
                'price' => $item['price'],
                'subtotal' => number_format($item['price'] * $item['quantity'], 2)
            ];
    }
        $response = [
            'status' => 'success',
         'item_count' => $totals['total_items'],
            'items' => $cartItems,
            'grand_total' => $totals['grand_total']
        ];
        break;

    case 'remove_item':
    $itemId = (int)($_POST['item_id'] ?? 0);
    if ($itemId > 0 && isset($_SESSION['cart'][$itemId])) {
        unset($_SESSION['cart'][$itemId]);
            $totals = calculateCartTotals();
            $response = [
                'status' => 'success',
                'message' => 'Item removed from cart.',
           'item_count' => $totals['total_items'],
                'grand_total' => $totals['grand_total']
            ];
    } else {
            $response = ['status' => 'error', 'message' => 'Item not found in cart.'];
    }
        break;

    case 'update_quantity':
    $itemId = (int)($_POST['item_id'] ?? 0);
        $quantity = (int)($_POST['quantity'] ?? 0);

    if ($itemId > 0 && isset($_SESSION['cart'][$itemId])) {
        if ($quantity > 0) {
            $_SESSION['cart'][$itemId]['quantity'] = $quantity;
                $totals = calculateCartTotals();
         $response = [
                    'status' => 'success',
                    'message' => 'Quantity updated.',
                    'item_count' => $totals['total_items'],
               'grand_total' => $totals['grand_total']
                ];
            } else {
            unset($_SESSION['cart'][$itemId]);
                $totals = calculateCartTotals();
                $response = [
               'status' => 'success',
                    'message' => 'Item removed due to zero quantity.',
                    'item_count' => $totals['total_items'],
                    'grand_total' => $totals['grand_total']
                ];
            }
        } else {
            $response = ['status' => 'error', 'message' => 'Item not found in cart.'];
        }
        break;

    case 'validate_promo':
        if (!isset($_POST['promo_code'])) {
       $response = ['status' => 'error', 'message' => 'No promo code provided'];
            break;
        }
        
        $promoCode = trim($_POST['promo_code']);
        $totals = calculateCartTotals();
       $cartTotal = (float)str_replace(',', '', $totals['grand_total']);
        
     $stmt = $conn->prepare("SELECT * FROM promo_codes WHERE code = ? AND is_active = TRUE AND start_date <= CURDATE() AND end_date >= CURDATE() AND (usage_limit IS NULL OR times_used < usage_limit)");
        if (!$stmt) {
            $response = ['status' => 'error', 'message' => 'Database error'];
            break;
        }
        
        $stmt->bind_param("s", $promoCode);
        $stmt->execute();
    $result = $stmt->get_result();
    
       if ($result->num_rows === 0) {
            $response = ['status' => 'error', 'message' => 'Invalid or expired promo code'];
            break;
        }
        
        $promo = $result->fetch_assoc();
        
        if ($cartTotal < $promo['min_order_value']) {
            $response = ['status' => 'error', 'message' => 'Minimum order value not met'];
            break;
  }
        
        $discount = 0;
        if ($promo['discount_type'] === 'percentage') {
            $discount = $cartTotal * ($promo['discount_value'] / 100);
            if ($promo['max_discount'] !== null) {
              $discount = min($discount, $promo['max_discount']);
        }


    } else {
            $discount = $promo['discount_value'];
        }

        
        $_SESSION['applied_promo'] = [
            'code' => $promoCode,
            'discount' => $discount,
            'promo_id' => $promo['code_id']
        ];
        
        $response = [
       'status' => 'success',
      'discount' => $discount,
            'message' => 'Promo code applied successfully'
        ];
        break;

    case 'save_delivery_info':
    $deliveryMethod = $_POST['delivery_method'] ?? 'pickup';
    
    $notes = $_POST['notes'] ?? '';
    
if (!isset($_SESSION['order_info'])) {
        $_SESSION['order_info'] = [];
   
   
    }
    
    $_SESSION['order_info']['delivery_method'] = $deliveryMethod;
        $_SESSION['order_info']['notes'] = $notes;
    
    if ($deliveryMethod === 'delivery') {
        $deliveryAddress = $_POST['delivery_address'] ?? '';
    
    
        if (empty($deliveryAddress)) {
            $response = ['status' => 'error', 'message' => 'Delivery address is required for delivery orders.'];
                break;
            }
            $_SESSION['order_info']['delivery_address'] = $deliveryAddress;
            $_SESSION['order_info']['delivery_fee'] = 4.00;
    } else {
        $_SESSION['order_info']['delivery_address'] = '';
        $_SESSION['order_info']['delivery_fee'] = 0;
    }

    
    $response = ['status' => 'success', 'message' => 'Delivery information saved.'];
        break;

    default:
    $response = ['status' => 'error', 'message' => 'Invalid action specified.'];
}

echo json_encode($response);
exit;
?>