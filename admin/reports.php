<?php
session_start();
require_once '../db_connect.php';

// check if user admin / staff
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    $_SESSION['error_message'] = "You don't have permission to access this area.";
    header('Location: ../login.php');
    exit;
}

// get date range from request or default to last 30 days
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-d', strtotime('-30 days'));
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');

// get popular dishes
$popular_dishes_sql = "SELECT mi.name, COUNT(oi.item_id) as order_count, SUM(oi.quantity) as total_quantity
FROM order_items oi
                      JOIN menu_items mi ON oi.item_id = mi.item_id
JOIN orders o ON oi.order_id = o.order_id
              WHERE o.created_at BETWEEN ? AND ?
                      GROUP BY mi.item_id
ORDER BY total_quantity DESC
LIMIT 10";
$stmt = mysqli_prepare($conn, $popular_dishes_sql);
mysqli_stmt_bind_param($stmt, "ss", $start_date, $end_date);
mysqli_stmt_execute($stmt);
$popular_dishes = mysqli_stmt_get_result($stmt);

// get peak reservation times with table data
$peak_times_sql = "SELECT 
    HOUR(reservation_time) as hour,
    COUNT(*) as reservation_count,
    SUM(num_guests) as total_guests
  FROM reservations
    WHERE reservation_date BETWEEN ? AND ?
 GROUP BY HOUR(reservation_time)
    ORDER BY hour";
$stmt = mysqli_prepare($conn, $peak_times_sql);
mysqli_stmt_bind_param($stmt, "ss", $start_date, $end_date);
mysqli_stmt_execute($stmt);
$peak_times = mysqli_stmt_get_result($stmt);

// get daily sales
$daily_sales_sql = "SELECT DATE(created_at) as date, SUM(total_cost) as total
FROM orders
                    WHERE created_at BETWEEN ? AND ?
GROUP BY DATE(created_at)
ORDER BY date";
$stmt = mysqli_prepare($conn, $daily_sales_sql);
mysqli_stmt_bind_param($stmt, "ss", $start_date, $end_date);
mysqli_stmt_execute($stmt);
$daily_sales = mysqli_stmt_get_result($stmt);

// get delivery vs pickup stats
$delivery_stats_sql = "SELECT delivery_method, COUNT(*) as count
                  FROM orders
                      WHERE created_at BETWEEN ? AND ?
                      GROUP BY delivery_method";
$stmt = mysqli_prepare($conn, $delivery_stats_sql);
mysqli_stmt_bind_param($stmt, "ss", $start_date, $end_date);
mysqli_stmt_execute($stmt);
$delivery_stats = mysqli_stmt_get_result($stmt);

// get total revenue
$revenue_sql = "SELECT SUM(total_cost) as total_revenue
FROM orders
                WHERE created_at BETWEEN ? AND ?";
$stmt = mysqli_prepare($conn, $revenue_sql);
mysqli_stmt_bind_param($stmt, "ss", $start_date, $end_date);
mysqli_stmt_execute($stmt);
$total_revenue = mysqli_fetch_assoc($stmt->get_result())['total_revenue'];

// get total tables for percentage calculation
$total_tables = 8; 
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - The Pickled Flame</title>
    <link rel="stylesheet" href="../styles.css">
    <link rel="stylesheet" href="admin-styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <div class="reports-container">
        <div class="dashboard-header">
            <h1>Reports & Analytics</h1>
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
             <li><a href="orders.php">Orders</a></li>
                <li><a href="menu.php">Menu Management</a></li>
           <li><a href="reservations.php">Reservations</a></li>
                <li><a href="promo_codes.php">Promo Codes</a></li>
        <li><a href="reports.php" class="active">Reports</a></li>
                <li><a href="logs.php">Admin Logs</a></li>
            </ul>
        </nav>

        <div class="date-filter">
            <form method="GET" action="reports.php">
                <label>
                    Start Date:
                    <input type="date" name="start_date" value="<?php echo $start_date; ?>">
                </label>
          <label>
                    End Date:
                    <input type="date" name="end_date" value="<?php echo $end_date; ?>">
                </label>
                <button type="submit" class="btn btn-primary">Update Reports</button>
            </form>
        </div>

        <div class="stats-grid">
            <div class="stat-card">
                <h3>Total Revenue</h3>
                <div class="value">£<?php echo number_format($total_revenue, 2); ?></div>
            </div>
    <?php
            $delivery_count = 0;
            $pickup_count = 0;
            while ($stat = mysqli_fetch_assoc($delivery_stats)) {
                if ($stat['delivery_method'] === 'delivery') {
                    $delivery_count = $stat['count'];
                } else {
      $pickup_count = $stat['count'];
          }
            }
            ?>
            <div class="stat-card">
                <h3>Delivery Orders</h3>
                <div class="value"><?php echo $delivery_count; ?></div>
            </div>
            <div class="stat-card">
                <h3>Pickup Orders</h3>
                <div class="value"><?php echo $pickup_count; ?></div>
            </div>
        </div>

        <div class="report-section">
            <h2>Popular Dishes</h2>
            <div class="chart-container">
                <canvas id="popularDishesChart"></canvas>
            </div>
            <div class="popular-items">
                <?php while ($dish = mysqli_fetch_assoc($popular_dishes)): ?>
                    <div class="popular-item">
                        <div class="name"><?php echo htmlspecialchars($dish['name']); ?></div>
                        <div class="count"><?php echo $dish['total_quantity']; ?> orders</div>
                    </div>
                <?php endwhile; ?>
            </div>
        </div>

        <div class="report-section">
            <h2>Peak Reservation Times</h2>
            <div class="chart-container">
                <canvas id="peakTimesChart"></canvas>
            </div>
            </div>
            
        <div class="report-section">
            <h2>Table & Seat Utilisation</h2>
            <div class="chart-container">
                <canvas id="tableUtilizationChart"></canvas>
            </div>
            <div class="utilization-stats" style="text-align: center; margin-top: 15px;">
                <?php
                $total_guests = 0;
                $total_reservations = 0;
                $max_guests_per_hour = 0;
                $busiest_hour = '';
                $total_tables_needed = 0;
                
                mysqli_data_seek($peak_times, 0);
                while ($time = mysqli_fetch_assoc($peak_times)) {
                    $total_guests += $time['total_guests'];
                    $total_reservations += $time['reservation_count'];
                    $tables_needed = ceil($time['total_guests'] / 4); // Assuming 4 guests per table
                    $total_tables_needed += $tables_needed;
                    
                    if ($time['total_guests'] > $max_guests_per_hour) {
                        $max_guests_per_hour = $time['total_guests'];
                        $busiest_hour = sprintf('%02d:00', $time['hour']);
                    }
                }
                
                $avg_guests_per_reservation = $total_reservations > 0 ? round($total_guests / $total_reservations, 1) : 0;
                $avg_tables_per_hour = $total_reservations > 0 ? round($total_tables_needed / $total_reservations, 1) : 0;
                ?>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-top: 20px;">
                    <div class="stat-box">
                        <h3>Average Party Size</h3>
                        <p class="stat-value"><?php echo $avg_guests_per_reservation; ?> guests</p>
                    </div>
             <div class="stat-box">
                        <h3>Average Tables/Hour</h3>
                        <p class="stat-value"><?php echo $avg_tables_per_hour; ?> tables</p>
                            </div>
                    <div class="stat-box">
                 <h3>Busiest Hour</h3>
                        <p class="stat-value"><?php echo $busiest_hour; ?></p>
                        <p class="stat-subtext"><?php echo $max_guests_per_hour; ?> guests</p>
                    </div>
                    <div class="stat-box">
                 <h3>Total Tables Available</h3>
                        <p class="stat-value"><?php echo $total_tables; ?> tables</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="report-section">
            <h2>Daily Sales Trend</h2>

            <div class="chart-container">
                <canvas id="salesTrendChart"></canvas>
            </div>
                        </div>

        <div class="report-section">
            <h2>Delivery vs Pickup Ratio</h2>
        <div class="chart-container">
                <canvas id="deliveryDistributionChart"></canvas>
            </div>
            <div class="distribution-stats" style="text-align: center; margin-top: 15px;">
                <?php
                $total_orders = $delivery_count + $pickup_count;
                $delivery_percentage = $total_orders > 0 ? round(($delivery_count / $total_orders) * 100, 1) : 0;
                $pickup_percentage = $total_orders > 0 ? round(($pickup_count / $total_orders) * 100, 1) : 0;
                ?>
                <div style="display: flex; justify-content: center; gap: 30px;">
                    <div>
                        <strong>Delivery:</strong> <?php echo $delivery_percentage; ?>%
                    </div>
            <div>
                        <strong>Pickup:</strong> <?php echo $pickup_percentage; ?>%
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // popular dishes chart
        const popularDishesCtx = document.getElementById('popularDishesChart').getContext('2d');
        new Chart(popularDishesCtx, {
            type: 'bar',
            data: {
            labels: <?php 
                    mysqli_data_seek($popular_dishes, 0);
                    $labels = [];
              $data = [];
            while ($dish = mysqli_fetch_assoc($popular_dishes)) {
                        $labels[] = $dish['name'];
                   $data[] = $dish['total_quantity'];
         }
                    echo json_encode($labels);
                ?>,
                datasets: [{
                    label: 'Number of Orders',
                    data: <?php echo json_encode($data); ?>,
                   backgroundColor: 'rgba(54, 162, 235, 0.5)',
             borderColor: 'rgba(54, 162, 235, 1)',
                    borderWidth: 1
                }]
            },
    options: {
                responsive: true,
                maintainAspectRatio: false,
             scales: {
                 y: {
                        beginAtZero: true
         }
                }
            }
        });

        // peak times chart
        const peakTimesCtx = document.getElementById('peakTimesChart').getContext('2d');
        new Chart(peakTimesCtx, {
            type: 'line',
            data: {
                labels: <?php 
                    mysqli_data_seek($peak_times, 0);
                    $hours = [];
                    $counts = [];
                    $reservation_data = [];
                    
                    // intialise all hours with 0 counts
             for ($hour = 12; $hour <= 20; $hour++) {
                        $reservation_data[$hour] = [
                            'count' => 0,
                            'guests' => 0
                        ];
                    }
                    
                    // fill in actual reservation counts
                    while ($time = mysqli_fetch_assoc($peak_times)) {
                        $reservation_data[$time['hour']] = [
                            'count' => $time['reservation_count'],
                     'guests' => $time['total_guests']
                        ];
                    }
                    
                    // arrays for chart
                    foreach ($reservation_data as $hour => $data) {
                        $hours[] = sprintf('%02d:00', $hour);
                        $counts[] = $data['count'];
            }
                    
                    echo json_encode($hours);
                ?>,
                datasets: [{
                    label: 'Number of Reservations',
                    data: <?php echo json_encode($counts); ?>,
                    fill: false,
                    borderColor: 'rgba(75, 192, 192, 1)',
                    tension: 0.1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
        scales: {
                    y: {
                        beginAtZero: true,
                        title: {
                            display: true,
                            text: 'Number of Reservations'
                        }
                    },
           x: {
                        title: {
                            display: true,
                 text: 'Time of Day'
                        }
                    }
                },
                plugins: {
                    tooltip: {
                        callbacks: {
                            title: function(context) {
                                return 'Time: ' + context[0].label;
                            },
                            label: function(context) {
                                const hour = parseInt(context[0].label);
                                const data = <?php echo json_encode($reservation_data); ?>[hour];
                                return [
                                    'Reservations: ' + data.count,
                                    'Total Guests: ' + data.guests
                                ];
                     }
                        }
                    }
                }
            }
        });

        // table utilised chart
        const tableUtilizationCtx = document.getElementById('tableUtilizationChart').getContext('2d');
        new Chart(tableUtilizationCtx, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode($hours); ?>,
                datasets: [{
                    label: 'Total Guests',
                    data: <?php 
                        $guest_data = [];
                        foreach ($reservation_data as $data) {
                            $guest_data[] = $data['guests'];
                        }
                        echo json_encode($guest_data);
               ?>,
                    backgroundColor: 'rgba(75, 192, 192, 0.5)',
                    borderColor: 'rgba(75, 192, 192, 1)',
                    borderWidth: 1,
                    yAxisID: 'y'
                }, {
                    label: 'Tables Needed',
                    data: <?php 
                        $table_data = [];
                        foreach ($reservation_data as $data) {
                            $table_data[] = ceil($data['guests'] / 4); // phps ceil
                        }
                        echo json_encode($table_data);
                    ?>,
                    backgroundColor: 'rgba(255, 159, 64, 0.5)',
                    borderColor: 'rgba(255, 159, 64, 1)',
                    borderWidth: 1,
                    yAxisID: 'y1'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        position: 'left',
                        title: {
                            display: true,
                            text: 'Total Guests'
                        }
                    },
                    y1: {
                  beginAtZero: true,
                        position: 'right',
                        title: {
                            display: true,
                            text: 'Tables Needed'
                        },
                        grid: {
                            drawOnChartArea: false
                        }
                    },
                    x: {
                        title: {
                            display: true,
                            text: 'Time of Day'
                        }
                    }
                },
                plugins: {
                    tooltip: {
                        callbacks: {
                            title: function(context) {
                                return 'Time: ' + context[0].label;
                            },
                            label: function(context) {
                                const hour = parseInt(context[0].label);
                                const data = <?php echo json_encode($reservation_data); ?>[hour];
                                if (context.dataset.label === 'Tables Needed') {
                                    const tables = Math.ceil(data.guests / 4);
                                    const percentage = Math.round((tables / <?php echo $total_tables; ?>) * 100);
                                    return `Tables: ${tables} (${percentage}% of capacity)`;
                                } else {
                                    return `Guests: ${data.guests}`;
                                }
                            }
                        }
                    }
                }
            }
        });

        // sales trends chart
        const salesTrendCtx = document.getElementById('salesTrendChart').getContext('2d');
        new Chart(salesTrendCtx, {
            type: 'line',
            data: {
                labels: <?php 
                    mysqli_data_seek($daily_sales, 0);
                    $dates = [];
                    $sales = [];
                    while ($sale = mysqli_fetch_assoc($daily_sales)) {
                        $dates[] = $sale['date'];
                        $sales[] = $sale['total'];
                    }
                    echo json_encode($dates);
                ?>,
                datasets: [{
                    label: 'Daily Sales (£)',
                    data: <?php echo json_encode($sales); ?>,
                    fill: false,
                    borderColor: 'rgba(153, 102, 255, 1)',
                    tension: 0.1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });

        // delivery chart
        const deliveryDistributionCtx = document.getElementById('deliveryDistributionChart').getContext('2d');
        new Chart(deliveryDistributionCtx, {
            type: 'pie',
            data: {
                labels: ['Delivery', 'Pickup'],
                datasets: [{
               data: [<?php echo $delivery_count; ?>, <?php echo $pickup_count; ?>],
                    backgroundColor: [
                        'rgba(255, 99, 132, 0.5)',
                        'rgba(54, 162, 235, 0.5)'
                    ],
                    borderColor: [
                        'rgba(255, 99, 132, 1)',
                        'rgba(54, 162, 235, 1)'
                    ],
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    tooltip: {
                        callbacks: {
        
                            label: function(context) {
                                const label = context.label || '';
                         const value = context.raw || 0;
                                const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                const percentage = Math.round((value / total) * 100);
                                return `${label}: ${value} (${percentage}%)`;
                            }
                        }
                    }
                }
            }
        });
    </script>
</body>
</html> 