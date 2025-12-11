<?php
session_start();
require_once '../db_connect.php';

// check if user admin/staff
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['user_role'], ['admin', 'staff'])) {
    $_SESSION['error_message'] = "You don't have permission to access this area.";
    header('Location: ../login.php');
    exit;
}

$isAdmin = $_SESSION['user_role'] === 'admin';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - The Pickled Flame</title>
    <link rel="stylesheet" href="../styles.css">
    <link rel="stylesheet" href="admin-styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>
    <div class="dashboard-container">
        <div class="dashboard-header">
            <h1>Dashboard</h1>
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
                <li><a href="dashboard.php" class="active">Overview</a></li>
                <li><a href="orders.php">Orders</a></li>
                <?php if ($isAdmin): ?>
                    <li><a href="menu.php">Menu Management</a></li>
                    <li><a href="reservations.php">Reservations</a></li>
                    <li><a href="promo_codes.php">Promo Codes</a></li>
                    <li><a href="reports.php">Reports</a></li>
                    <li><a href="logs.php">Admin Logs</a></li>
                <?php endif; ?>
            </ul>
        </nav>

        <div class="grid">
            <?php
            
            // get current dates orders
            $sql = "SELECT COUNT(*) as count FROM orders WHERE DATE(created_at) = CURDATE()";
            $result = mysqli_query($conn, $sql);
            $ordersToday = mysqli_fetch_assoc($result)['count'];
            ?>
            <div class="card">
                <h3>Orders Today</h3>
                <div class="value"><?php echo $ordersToday; ?></div>
            </div>

            <?php
            // pending orders
            $sql = "SELECT COUNT(*) as count FROM orders WHERE order_status = 'pending'";
            $result = mysqli_query($conn, $sql);
            $pendingOrders = mysqli_fetch_assoc($result)['count'];
            ?>
            <div class="card">
                <h3>Pending Orders</h3>
                <div class="value"><?php echo $pendingOrders; ?></div>
            </div>

            <?php if ($isAdmin): ?>
                <?php

                // total revenue today
                $sql = "SELECT SUM(total_cost) as total FROM orders WHERE DATE(created_at) = CURDATE() AND payment_status = 'paid'";
                $result = mysqli_query($conn, $sql);
                $revenueToday = mysqli_fetch_assoc($result)['total'] ?? 0;
                ?>
                <div class="card">
                    <h3>Revenue Today</h3>
                    <div class="value">£<?php echo number_format($revenueToday, 2); ?></div>
                </div>

                <?php

                // active reservations
                $sql = "SELECT COUNT(*) as count FROM reservations WHERE status = 'booked' AND reservation_date >= CURDATE()";
                $result = mysqli_query($conn, $sql);
                $activeReservations = mysqli_fetch_assoc($result)['count'];
                ?>
                <div class="card">
                    <h3>Active Reservations</h3>
                    <div class="value"><?php echo $activeReservations; ?></div>
                </div>
            <?php endif; ?>
        </div>

        <div class="card recent-activity">
            <h2>Recent Activity</h2>
            <?php

            // recent orders
            $recent_orders_sql = "SELECT o.*, u.name as customer_name 
                    FROM orders o 
                                LEFT JOIN users u ON o.user_id = u.user_id 
                                ORDER BY o.created_at DESC LIMIT 5";
            $recent_orders = mysqli_query($conn, $recent_orders_sql);

            while ($order = mysqli_fetch_assoc($recent_orders)):
                // debug 
                error_log("Order created_at: " . $order['created_at']);
                $time_ago = time_elapsed_string($order['created_at']);
                error_log("Time ago result: " . $time_ago);
            ?>
                <div class="activity-item">
                    <div class="activity-icon">
                        <i class="fas fa-shopping-bag"></i>
                    </div>
                    <div class="activity-content">
                        <h4>New Order #<?php echo $order['order_id']; ?></h4>
                        <p>
                            <?php echo htmlspecialchars($order['customer_name']); ?> placed an order
                            <span class="status-badge status-<?php echo $order['order_status']; ?>">
                                <?php echo ucfirst($order['order_status']); ?>
                            </span>
                        </p>
                    </div>
                    <div class="activity-time">
                        <?php echo $time_ago; ?>
                    </div>
                </div>
            <?php endwhile; ?>

            <?php if ($isAdmin): ?>
                <?php
                // Get recent reservations
                $recent_reservations_sql = "SELECT r.*, u.name as customer_name 
                                          FROM reservations r 
                                          LEFT JOIN users u ON r.user_id = u.user_id 
                                          ORDER BY r.created_at DESC LIMIT 5";
                $recent_reservations = mysqli_query($conn, $recent_reservations_sql);

                while ($reservation = mysqli_fetch_assoc($recent_reservations)):
                    $time_ago = time_elapsed_string($reservation['created_at']);
                ?>
                    <div class="activity-item">
                        <div class="activity-icon">
                            <i class="fas fa-calendar-alt"></i>
                        </div>
                        <div class="activity-content">
                            <h4>New Reservation #<?php echo $reservation['reservation_id']; ?></h4>
                            <p>
                                <?php echo htmlspecialchars($reservation['customer_name']); ?> booked for 
                                <?php echo $reservation['num_guests']; ?> people on 
                                <?php echo date('F j, Y', strtotime($reservation['reservation_date'])); ?> at
                                <?php echo date('g:i A', strtotime($reservation['reservation_time'])); ?>
                                <span class="status-badge status-<?php echo $reservation['status']; ?>">
                                    <?php echo ucfirst($reservation['status']); ?>
                                </span>
                            </p>
                        </div>
                        <div class="activity-time">
                            <?php echo $time_ago; ?>
                        </div>
                    </div>
                        <?php endwhile; ?>
            <?php endif; ?>
        </div>
    </div>

    <script>
    </script>
</body>
</html> 

<?php
function time_elapsed_string($datetime, $full = false) {
    $now = new DateTime();
    $ago = new DateTime($datetime);
    
    // total seconds difference
    $total_seconds = $now->getTimestamp() - $ago->getTimestamp();
    
    // times less than 1 hour 
    if ($total_seconds < 3600) {
        return "less than 1 hour ago";
    }
    
    // else everything else, show date and time
    return date('M j, g:i A', strtotime($datetime));
} 