<?php
session_start();
require_once '../db_connect.php';
require_once 'admin_functions.php';

// check user if staff/admin
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['user_role'], ['admin', 'staff'])) {
    http_response_code(403);
    exit('Unauthorized');
}

// get filter parameters
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-d', strtotime('-7 days'));
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$search_query = isset($_GET['search']) ? trim(mysqli_real_escape_string($conn, $_GET['search'])) : '';

// sql query with filters
$sql = "SELECT o.*, u.name as customer_name, u.email, u.phone 
        FROM orders o 
        LEFT JOIN users u ON o.user_id = u.user_id 
        WHERE 1=1";

if ($start_date && $end_date) {
    $sql .= " AND DATE(o.created_at) BETWEEN '" . mysqli_real_escape_string($conn, $start_date) . "' 
              AND '" . mysqli_real_escape_string($conn, $end_date) . "'";
}
if ($status_filter) {
    $sql .= " AND o.order_status = '" . mysqli_real_escape_string($conn, $status_filter) . "'";
}
if ($search_query) {
    $search_terms = explode(' ', $search_query);
    $search_conditions = [];
    foreach ($search_terms as $term) {
        if (!empty($term)) {
            $search_conditions[] = "o.order_id LIKE '%" . $term . "%' 
                                  OR u.name LIKE '%" . $term . "%' 
                                  OR o.delivery_address LIKE '%" . $term . "%'";
        }
    }
    if (!empty($search_conditions)) {
        $sql .= " AND (" . implode(' OR ', $search_conditions) . ")";
    }
}

$sql .= " ORDER BY o.created_at DESC";
$result = mysqli_query($conn, $sql);

if ($result) {
    while ($order = mysqli_fetch_assoc($result)) {
        // getter for order items
        $items_sql = "SELECT oi.quantity, oi.price, mi.name 
                 FROM order_items oi 
                     LEFT JOIN menu_items mi ON oi.item_id = mi.item_id 
          WHERE oi.order_id = " . intval($order['order_id']);
        $items_result = mysqli_query($conn, $items_sql);
     ?>
    <tr data-order-id="<?php echo $order['order_id']; ?>" class="order-row">
            <td>#<?php echo $order['order_id']; ?></td>
            <td class="customer-info">
         <?php if ($order['customer_name']): ?>
                    <strong><?php echo htmlspecialchars($order['customer_name']); ?></strong><br>
            <small><?php echo htmlspecialchars($order['email']); ?></small>
     <?php if ($order['phone']): ?>
                        <br><small>📞 <?php echo htmlspecialchars($order['phone']); ?></small>
                    <?php endif; ?>
                <?php else: ?>
                    <em>Customer not found</em>
                <?php endif; ?>
            </td>
        <td class="items-info">
                <div class="view-mode">
                <?php
                if ($items_result && mysqli_num_rows($items_result) > 0) {
                    while ($item = mysqli_fetch_assoc($items_result)) {
                        echo '<div class="order-item">';
             echo htmlspecialchars($item['quantity'] . 'x ' . $item['name']) . 
                             ' (£' . number_format($item['price'], 2) . ')';
                      echo '</div>';
                    }
                } else {
                    echo '<em>No items found</em>';
                }
                ?>
                </div>
            </td>
            <td class="delivery-info">
                <div class="view-mode">
                    <strong><?php echo ucfirst($order['delivery_method']); ?></strong>
             <?php if ($order['delivery_method'] === 'delivery'): ?>
                        <br>
                        <small><?php echo nl2br(htmlspecialchars($order['delivery_address'])); ?></small>
                        <?php if ($order['delivery_fee'] > 0): ?>
                            <br><small>Fee: £<?php echo number_format($order['delivery_fee'], 2); ?></small>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </td>
            <td>
                <div class="view-mode">
                    <strong>£<?php echo number_format($order['total_cost'], 2); ?></strong><br>
            <span class="status-badge status-<?php echo $order['payment_status']; ?>">
                        <?php echo ucfirst($order['payment_status']); ?>
                    </span>
                </div>
        </td>
                  <td>
                <div class="view-mode">
                    <span class="status-badge status-<?php echo $order['order_status']; ?>">
                        <?php echo ucfirst($order['order_status']); ?>
                    </span>
                </div>
            </td>
            <td>
         <div class="view-mode">
                    <?php if (!empty($order['notes'])): ?>
                        <div class="order-notes">
                            <?php echo nl2br(htmlspecialchars($order['notes'])); ?>
                        </div>
                    <?php else: ?>
                        <em>No notes</em>
                    <?php endif; ?>
                </div>
            </td>
            <td>
                            Created: <?php echo date('Y-m-d H:i', strtotime($order['created_at'])); ?>
                            <?php if ($order['updated_at'] !== $order['created_at']): ?>
                                <br><small>Updated: <?php echo date('Y-m-d H:i', strtotime($order['updated_at'])); ?></small>
                            <?php endif; ?>
            </td>
            <td>
                <button class="btn btn-primary" onclick="editOrder(<?php echo $order['order_id']; ?>)">Edit</button>
                                </td>
                            </tr>
                            <?php
                        }
                } else {
                    echo '<tr><td colspan="9" class="no-orders">No orders found</td></tr>';
                }
                ?> 