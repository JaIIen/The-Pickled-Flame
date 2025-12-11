<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require_once '../db_connect.php';

// database connection debug
if (!$conn) {
    die("conn failed: " . mysqli_connect_error());
}

// check if tables show
$check_tables_sql = "SHOW TABLES LIKE 'orders'";
$tables_result = mysqli_query($conn, $check_tables_sql);
if (!$tables_result || mysqli_num_rows($tables_result) === 0) {
    die("orders table err");
}

// check if user is staff/admin 
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['user_role'], ['admin', 'staff'])) {
    $_SESSION['error_message'] = "You don't have permission to access this area.";
    header('Location: ../login.php');
    exit;
}

$isAdmin = $_SESSION['user_role'] === 'admin';

// get filter parameters
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$date_filter = isset($_GET['date']) ? $_GET['date'] : '';

// build sql query
$sql = "SELECT o.*, u.name as customer_name, u.email as customer_email, u.phone as customer_phone
         FROM orders o 
        LEFT JOIN users u ON o.user_id = u.user_id 
        WHERE 1=1";

if ($status_filter) {
    $sql .= " AND o.order_status = '" . mysqli_real_escape_string($conn, $status_filter) . "'";
}
if ($date_filter) {
 $sql .= " AND DATE(o.created_at) = '" . mysqli_real_escape_string($conn, $date_filter) . "'";
}

$sql .= " ORDER BY o.created_at DESC";

// debug logs
error_log("Orders Query: " . $sql);
$result = mysqli_query($conn, $sql);

if (!$result) {
    $error_message = "Error fetching orders: " . mysqli_error($conn);
    error_log($error_message);
    echo '<div class="message error">' . htmlspecialchars($error_message) . '</div>';
    die($error_message);
} else {
    $num_rows = mysqli_num_rows($result);
    error_log("Number of orders found: " . $num_rows);
    if ($num_rows === 0) {
        echo '<div class="message info">No orders found matching the selected criteria.</div>';
    }
}

// debug table structure
$tables_sql = "SHOW TABLES";
$tables_result = mysqli_query($conn, $tables_sql);
error_log("Available tables:");
while ($table = mysqli_fetch_array($tables_result)) {
    error_log($table[0]);
}

// debug orders table structure
$structure_sql = "DESCRIBE orders";
$structure_result = mysqli_query($conn, $structure_sql);
if ($structure_result) {
    error_log("Orders table structure:");
    while ($row = mysqli_fetch_assoc($structure_result)) {
        error_log("Field: " . $row['Field'] . ", Type: " . $row['Type']);
    }
} else {
    error_log("Error getting orders table structure: " . mysqli_error($conn));
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Management - The Pickled Flame</title>
    <link rel="stylesheet" href="../styles.css">
    <link rel="stylesheet" href="admin-styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>
    <div class="orders-container">
        <div class="dashboard-header">
            <h1>Order Management</h1>
            <div class="user-menu">
         <div class="user-info">
              <i class="fas fa-user-circle"></i>
              <span><?php echo htmlspecialchars($_SESSION['user_name']); ?></span>
                </div>
                <a href="../logout.php" class="btn btn-primary">Logout</a>
            </div>
        </div>

        <nav class="dashboard-nav">
            <ul>
        <li><a href="dashboard.php">Overview</a></li>
                <li><a href="orders.php" class="active">Orders</a></li>
                <?php if ($isAdmin): ?>
             <li><a href="menu.php">Menu Management</a></li>
                    <li><a href="reservations.php">Reservations</a></li>
             <li><a href="promo_codes.php">Promo Codes</a></li>
                    <li><a href="reports.php">Reports</a></li>
             <li><a href="logs.php">Admin Logs</a></li>
                <?php endif; ?>
            </ul>
        </nav>

        <?php if (isset($_SESSION['success_message'])): ?>
            <div class="message success">
                <?php 
         echo $_SESSION['success_message'];
         unset($_SESSION['success_message']);
                ?>
            </div>
        <?php endif; ?>

        <?php if (isset($_SESSION['error_message'])): ?>
            <div class="message error">
                <?php 
            echo $_SESSION['error_message'];
        unset($_SESSION['error_message']);
                ?>
            </div>
        <?php endif; ?>

        <div class="filters">
            <div class="filter-group">
              <label for="start_date">Start Date:</label>
              <input type="date" id="start_date" name="start_date" value="<?php echo date('Y-m-d', strtotime('-7 days')); ?>">
            </div>
            <div class="filter-group">
                <label for="end_date">End Date:</label>
                <input type="date" id="end_date" name="end_date" value="<?php echo date('Y-m-d'); ?>">
            </div>
            <div class="filter-group">
               <label for="status_filter">Status:</label>
              <select id="status_filter" name="status" onchange="applyFilters()">
              <option value="">All Statuses</option>
                   <option value="pending">Pending</option>
              <option value="preparing">Preparing</option>
             <option value="ready">Ready</option>
               <option value="delivered">Delivered</option>
                    <option value="collected">Collected</option>
               <option value="cancelled">Cancelled</option>
                </select>
 </div>
            <div class="filter-group">
                <label for="search_filter">Search:</label>
                <input type="text" id="search_filter" placeholder="Search orders..." onkeyup="handleSearch()">
       </div>
     </div>

        <div id="loading" style="display: none; text-align: center; padding: 20px;">
            <i class="fas fa-spinner fa-spin"></i> Loading orders...
        </div>

        <div class="orders-list">
            <table>
                <thead>
                    <tr>
                     <th>Order ID</th>
                     <th>Customer</th>
                       <th>Items</th>
                     <th>Delivery Info</th>
                     <th>Payment</th>
                     <th>Status</th>
                     <th>Notes</th>
                         <th>Time</th>
                      <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="orders-table-body">
                    <!-- orders go here -->
                </tbody>
            </table>
        </div>

        <script>
            let searchTimeout;
            let isAutoUpdate = false;
         let isEditing = false; // flag for when editing
            
            function handleSearch() {
                const searchInput = document.getElementById('search_filter');
                
                // clear timeout
    
            if (searchTimeout) {
                    clearTimeout(searchTimeout);
                }
                
                // loading
               document.getElementById('loading').style.display = 'block';
                isAutoUpdate = false;
                
                // timeout for search
                searchTimeout = setTimeout(() => {
                    fetchOrders(1); // reset to first pge
             }, 500); s
            }
            
            function applyFilters() {
                // lpoding
                document.getElementById('loading').style.display = 'block';
                isAutoUpdate = false;
                fetchOrders(1); // reset to first pge
            }
            
            function changePage(newPage) {
                //  loading 
                document.getElementById('loading').style.display = 'block';
                isAutoUpdate = false;
                fetchOrders(newPage);
            }
            
            // func to fetch orders from orders table
            function fetchOrders(page) {
                // dont update orders if editing
                if (isEditing) return;
                
                const startDate = document.getElementById('start_date').value;
                 const endDate = document.getElementById('end_date').value;
                  const status = document.getElementById('status_filter').value;
            const search = document.getElementById('search_filter').value.trim();
                
                // loading for only non autoupdate
            if (!isAutoUpdate) {
                    document.getElementById('loading').style.display = 'block';
             }
                
                // fetch orders
                 fetch(`get_orders.php?page=${page}&start_date=${startDate}&end_date=${endDate}&status=${status}&search=${encodeURIComponent(search)}`)
                    .then(response => response.text())
                 .then(html => {
                        document.getElementById('orders-table-body').innerHTML = html;
                         document.getElementById('loading').style.display = 'none';
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        document.getElementById('loading').style.display = 'none';
                    });
            }

            // ajax update every 5 secs
            setInterval(() => {
                if (!isEditing) { // only update if not editing
                    isAutoUpdate = true;
                    fetchOrders(1);
                     }
                        }, 5000);

            // update on page visible
            document.addEventListener('visibilitychange', function() {
                if (document.visibilityState === 'visible' && !isEditing) {
                     isAutoUpdate = true;
                     fetchOrders(1);
                      }   
            });

            // load in originally
            document.addEventListener('DOMContentLoaded', function() {
                isAutoUpdate = true;
                fetchOrders(1);
            });

            // editing func for orders
            function editOrder(orderId) {
                const row = document.querySelector(`tr[data-order-id="${orderId}"]`);
                 if (!row) return;

                isEditing = true;

                // get current values
                 const status = row.querySelector('.status-badge').textContent.trim().toLowerCase();
                const paymentStatus = row.querySelector('.status-badge.status-paid, .status-badge.status-pending, .status-badge.status-refunded').textContent.trim().toLowerCase();
                const deliveryMethod = row.querySelector('.delivery-info strong').textContent.trim().toLowerCase();
                 const deliveryAddress = row.querySelector('.delivery-info small')?.textContent.trim() || '';
                const notes = row.querySelector('.order-notes')?.textContent.trim() || '';

                // update with edits
                const itemsCell = row.querySelector('td:nth-child(3) .view-mode');
                 const items = itemsCell.querySelectorAll('.order-item');
                let itemsHtml = '';
                items.forEach(item => {
                    const itemText = item.textContent.trim();
                      const match = itemText.match(/(\d+)x\s+(.+?)\s+\(£([\d.]+)\)/);
                    if (match) {
                        const [_, quantity, name, price] = match;
                        itemsHtml += `
                              <div class="order-item-edit">
                                     <input type="number" class="item-quantity" value="${quantity}" min="1" style="width: 60px;">
                                <span class="item-name">${name}</span>
                                <span class="item-price">£${price}</span>
                                <button class="remove-item-btn" onclick="removeOrderItem(${orderId}, '${name}')">×</button>
                    </div>
                        `;
                    }
                });
                itemsCell.innerHTML = itemsHtml;

                // replace status with dropdown
                const statusCell = row.querySelector('td:nth-child(6) .view-mode');
                statusCell.innerHTML = `
                    <select class="order-status-edit">
                        <option value="pending" ${status === 'pending' ? 'selected' : ''}>Pending</option>
                          <option value="preparing" ${status === 'preparing' ? 'selected' : ''}>Preparing</option>
                              <option value="ready" ${status === 'ready' ? 'selected' : ''}>Ready</option>
                        <option value="delivered" ${status === 'delivered' ? 'selected' : ''}>Delivered</option>
                          <option value="collected" ${status === 'collected' ? 'selected' : ''}>Collected</option>
                        <option value="cancelled" ${status === 'cancelled' ? 'selected' : ''}>Cancelled</option>
                        </select>
                `;

                // replace payment status with dropdown
                const paymentCell = row.querySelector('td:nth-child(5) .view-mode');
                paymentCell.innerHTML = `
                    <select class="payment-status-edit">
                        <option value="pending" ${paymentStatus === 'pending' ? 'selected' : ''}>Pending</option>
                        <option value="paid" ${paymentStatus === 'paid' ? 'selected' : ''}>Paid</option>
                        <option value="refunded" ${paymentStatus === 'refunded' ? 'selected' : ''}>Refunded</option>
                    </select>
                `;

                // replace delivery info
                const deliveryCell = row.querySelector('td:nth-child(4) .view-mode');
                deliveryCell.innerHTML = `
                    <select class="delivery-method-edit">
                        <option value="pickup" ${deliveryMethod === 'pickup' ? 'selected' : ''}>Pickup</option>
                        <option value="delivery" ${deliveryMethod === 'delivery' ? 'selected' : ''}>Delivery</option>
                      </select>
                    <textarea class="delivery-address-edit" style="margin-top: 5px; width: 100%;">${deliveryAddress}</textarea>
                `;

                // replace notes
                const notesCell = row.querySelector('td:nth-child(7) .view-mode');
                  notesCell.innerHTML = `
                    <textarea class="notes-edit" style="width: 100%; min-height: 60px;">${notes}</textarea>
                `;

                // change edit button to update/cancel
                const actionCell = row.querySelector('td:last-child');
                 actionCell.innerHTML = `
                       <button class="btn btn-primary" onclick="updateOrder(${orderId})">Update</button>
                    <button class="btn btn-secondary" onclick="cancelEdit(${orderId})">Cancel</button>
                `;
            }

         function cancelEdit(orderId) {
                  isEditing = false;
                fetchOrders(1); // reload to og view
            }

     async function removeOrderItem(orderId, itemName) {
                 if (!confirm(`Are you sure you want to remove ${itemName} from this order?`)) {
                    return;
                }

                try {
                    const response = await fetch('update_order.php', {
                         method: 'POST',
                        headers: {
                                 'Content-Type': 'application/json',
                        },
                                body: JSON.stringify({
                            action: 'remove_item',
                            order_id: orderId,
                            item_name: itemName
                        })
                    });

                    const data = await response.json();
                    if (data.status === 'success') {
                        // Refresh the order view
                        isEditing = false;
                        fetchOrders(1);
                    } else {
                                alert('Error removing item: ' + data.message);
                        }
                } catch (error) {
                    console.error('Error:', error);
                          alert('Error removing item. Please try again.');
             }
      }

      async function updateOrder(orderId) {
                  const row = document.querySelector(`tr[data-order-id="${orderId}"]`);
                if (!row) return;

                const status = row.querySelector('.order-status-edit').value;
                      const paymentStatus = row.querySelector('.payment-status-edit').value;
                const deliveryMethod = row.querySelector('.delivery-method-edit').value;
                   const deliveryAddress = row.querySelector('.delivery-address-edit').value;
                const notes = row.querySelector('.notes-edit').value;
                const deliveryFee = deliveryMethod === 'delivery' ? 4.00 : 0.00;

                try {
                              const response = await fetch('update_order.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            },
                        body: JSON.stringify({
                            order_id: orderId,
                                  status: status,
                          payment_status: paymentStatus,
                      delivery_method: deliveryMethod,
                         delivery_address: deliveryAddress,
                        delivery_fee: deliveryFee,
                        notes: notes
                 })
                    });

          const data = await response.json();
                    if (data.status === 'success') {
                        isEditing = false;
                        fetchOrders(1); // reload for updated info
                    } else {
                      alert('Error updating order: ' + data.message);
                    }
                } catch (error) {
                    console.error('Error:', error);
                         alert('Error updating order. Please try again.');
                      }
            }
        </script>
    </div>
</body>
</html> 