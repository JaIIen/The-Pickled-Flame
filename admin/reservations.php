<?php
session_start();
require_once '../db_connect.php';
require_once 'admin_functions.php';

// check if user admin/staff
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    $_SESSION['error_message'] = "You don't have permission to access this area.";
    header('Location: ../login.php');
    exit;
}

// handler for reservation status
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && isset($_POST['reservation_id'])) {
    $reservation_id = intval($_POST['reservation_id']);
    $action = $_POST['action'];
    
    if ($action === 'cancel') {
        $status = 'cancelled';
    
        // get reservation details for logging
        $get_details_sql = "SELECT r.*, u.name as customer_name 
                          FROM reservations r 
                          JOIN users u ON r.user_id = u.user_id 
                          WHERE r.reservation_id = ?";
        $get_details_stmt = mysqli_prepare($conn, $get_details_sql);
        mysqli_stmt_bind_param($get_details_stmt, "i", $reservation_id);
      mysqli_stmt_execute($get_details_stmt);
        $reservation = mysqli_fetch_assoc(mysqli_stmt_get_result($get_details_stmt));
    
    $sql = "UPDATE reservations SET status = ? WHERE reservation_id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "si", $status, $reservation_id);
    
    if (mysqli_stmt_execute($stmt)) {
            log_admin_action($conn, $_SESSION['user_id'], 
                "Cancelled reservation #{$reservation_id} for {$reservation['customer_name']} on " . 
               date('F j, Y', strtotime($reservation['reservation_date'])) . " at " . 
              date('g:i A', strtotime($reservation['reservation_time'])));
            $_SESSION['success_message'] = "Reservation cancelled successfully.";
        } else {
            $_SESSION['error_message'] = "Error cancelling reservation.";
        }
    } else {
        $_SESSION['error_message'] = "Invalid action.";
    }
    
    header('Location: reservations.php');
    exit;
}

// get filter parameters
        $date_filter = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';

// build sql query  
$sql = "SELECT r.*, u.name as customer_name, u.email, u.phone 
              FROM reservations r 
        JOIN users u ON r.user_id = u.user_id 
        WHERE 1=1";

if ($date_filter) {
    $sql .= " AND DATE(r.reservation_date) = '" . mysqli_real_escape_string($conn, $date_filter) . "'";
}
if ($status_filter) {
    $sql .= " AND r.status = '" . mysqli_real_escape_string($conn, $status_filter) . "'";
}

$sql .= " ORDER BY r.reservation_date ASC, r.reservation_time ASC";
$result = mysqli_query($conn, $sql);

// time slots and get table capacity
$time_slots = [
    '12:00', '12:30', '13:00', '13:30', '14:00', '14:30',
    '17:00', '17:30', '18:00', '18:30', '19:00', '19:30',
    '20:00', '20:30', '21:00'
];
$max_tables = 8; // max number of tables available
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reservation Management - The Pickled Flame</title>
    <link rel="stylesheet" href="../styles.css">
    <link rel="stylesheet" href="admin-styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>
    <div class="reservations-container">
        <div class="dashboard-header">
            <h1>Reservation Management</h1>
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
                <li><a href="reservations.php" class="active">Reservations</a></li>
              <li><a href="promo_codes.php">Promo Codes</a></li>
                <li><a href="reports.php">Reports</a></li>
             <li><a href="logs.php">Admin Logs</a></li>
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
            <div class="date-navigation">
                <button onclick="changeDate(-1)" title="Previous Day">
                    <i class="fas fa-chevron-left"></i>
                </button>
           <input type="date" id="date_filter" name="date" value="<?php echo $date_filter; ?>" onchange="filterReservations()">
           <button onclick="changeDate(1)" title="Next Day">
                    <i class="fas fa-chevron-right"></i>
                </button>
            </div>
            <select id="status_filter" onchange="filterReservations()">
                <option value="">All Statuses</option>
           <option value="booked" <?php echo $status_filter === 'booked' ? 'selected' : ''; ?>>Booked</option>
                <option value="cancelled" <?php echo $status_filter === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
            </select>
        </div>

        <div class="card">
        <h2>Time Slot Overview - <?php echo date('l, F j, Y', strtotime($date_filter)); ?></h2>
            <div class="time-slots">
                <?php
                $time_slots = [
                    '12:00' => 0, '12:30' => 0, '13:00' => 0, '13:30' => 0,
                    '14:00' => 0, '14:30' => 0, '15:00' => 0, '15:30' => 0,
                '16:00' => 0, '16:30' => 0, '17:00' => 0, '17:30' => 0,
                    '18:00' => 0, '18:30' => 0, '19:00' => 0, '19:30' => 0,
                    '20:00' => 0, '20:30' => 0, '21:00' => 0, '21:30' => 0
                ];

                // coutn reservations for each time slot
                $slot_sql = "SELECT TIME_FORMAT(reservation_time, '%H:%i') as time_slot, 
                            COUNT(*) as count, SUM(num_guests) as total_guests
                        FROM reservations 
                            WHERE DATE(reservation_date) = ? 
                            AND status NOT IN ('cancelled', 'no-show')
                            GROUP BY time_slot";
                
                $slot_stmt = mysqli_prepare($conn, $slot_sql);
                mysqli_stmt_bind_param($slot_stmt, "s", $date_filter);
                mysqli_stmt_execute($slot_stmt);
                $slot_result = mysqli_stmt_get_result($slot_stmt);

                while ($row = mysqli_fetch_assoc($slot_result)) {
                    if (isset($time_slots[$row['time_slot']])) {
                  $time_slots[$row['time_slot']] = $row['total_guests'];
                    }
                }

                foreach ($time_slots as $time => $guests) {
                    $tables_needed = ceil($guests / 4); 
                       $tables_remaining = 5 - $tables_needed; 
                    $status = $tables_remaining <= 0 ? 'full' : ($tables_remaining <= 2 ? 'limited' : 'available');
                       $remaining = 40 - $guests;
            ?>
                    <div class="time-slot <?php echo $status; ?>">
                        <h3><?php echo $time; ?></h3>
                        <p>Guests: <?php echo $guests; ?>/40</p>
                        <p>Tables: <?php echo $tables_needed; ?>/5 (<?php echo $tables_remaining; ?> available)</p>
                               <p>Seats: <?php echo $remaining; ?> available</p>
                    </div>
                    <?php
                }
                ?>
                 </div>
        </div>

        <div class="card">
            <h2>Reservations</h2>
            <div class="reservation-list">
                <?php
                     $sql = "SELECT r.*, u.name as customer_name, u.email, u.phone 
                        FROM reservations r
                                LEFT JOIN users u ON r.user_id = u.user_id
                        WHERE DATE(r.reservation_date) = ?";
                
                if ($status_filter) {
                    $sql .= " AND r.status = ?";
                }
                
                $sql .= " ORDER BY r.reservation_time";

                $stmt = mysqli_prepare($conn, $sql);
                        if ($status_filter) {
                    mysqli_stmt_bind_param($stmt, "ss", $date_filter, $status_filter);
                } else {
                    mysqli_stmt_bind_param($stmt, "s", $date_filter);
                }
                
                mysqli_stmt_execute($stmt);
                        $result = mysqli_stmt_get_result($stmt);
                
                if (mysqli_num_rows($result) > 0):
                    while ($reservation = mysqli_fetch_assoc($result)):
                ?>
                    <div class="reservation-card">
                        <div class="header">
                            <h3>
                                        Reservation #<?php echo $reservation['reservation_id']; ?>
                            <span class="status-badge status-<?php echo $reservation['status']; ?>">
                                <?php echo ucfirst($reservation['status']); ?>
                            </span>
                            </h3>
                            <div class="actions">
                            <?php if ($reservation['status'] === 'booked'): ?>
                                <form method="POST" style="display: inline;">
                                        <input type="hidden" name="action" value="cancel">
                                            <input type="hidden" name="reservation_id" value="<?php echo $reservation['reservation_id']; ?>">
                                    <button type="submit" class="btn btn-danger" onclick="return confirm('Are you sure you want to cancel this reservation?')">Cancel</button>
                                </form>
                            <?php endif; ?>
                            </div>
                                </div>
                        <div class="details">
                            <div>
                                <p><strong>Customer:</strong> <?php echo htmlspecialchars($reservation['customer_name']); ?></p>
                                            <p><strong>Email:</strong> <?php echo htmlspecialchars($reservation['email']); ?></p>
                                <p><strong>Phone:</strong> <?php echo htmlspecialchars($reservation['phone']); ?></p>
                            </div>
                            <div>
                                <p><strong>Date:</strong> <?php echo date('F j, Y', strtotime($reservation['reservation_date'])); ?></p>
                                       <p><strong>Time:</strong> <?php echo date('g:i A', strtotime($reservation['reservation_time'])); ?></p>
                                <p><strong>Party Size:</strong> <?php echo $reservation['num_guests']; ?> people</p>
                                 </div>
                            <div>
                                <p><strong>Special Requests:</strong></p>
                                <p><?php echo nl2br(htmlspecialchars($reservation['special_requests'] ?: 'None')); ?></p>
                            </div>
                              </div>
                    </div>
                <?php 
                    endwhile;
                     else:
                ?>
                    <p class="no-results">No reservations found for this date.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        function changeDate(days) {
             const dateInput = document.getElementById('date_filter');
             const currentDate = new Date(dateInput.value);
            currentDate.setDate(currentDate.getDate() + days);
            dateInput.value = currentDate.toISOString().split('T')[0];
            filterReservations();
        }

        function filterReservations() {
            const date = document.getElementById('date_filter').value;
            const status = document.getElementById('status_filter').value;
                 window.location.href = `reservations.php?date=${date}&status=${status}`;
        }

        // func for form submissions
        function handleFormSubmit(event) {
            event.preventDefault();
            const form = event.target;
            const formData = new FormData(form);

            fetch('reservations.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.text())
            .then(() => {
                // update content
                updateReservations();
            })
            .catch(error => console.error('Error:', error));
        }

        // fetch n update reservations
        function updateReservations() {
            const date = document.getElementById('date_filter').value;
            const status = document.getElementById('status_filter').value;
            
            fetch(`get_reservations.php?date=${date}&status=${status}`)
                .then(response => response.text())
                .then(html => {
                    const parser = new DOMParser();
                    const doc = parser.parseFromString(html, 'text/html');
                    
                    // update time slots
                    const newTimeSlots = doc.querySelector('.time-slots');
                         const currentTimeSlots = document.querySelector('.time-slots');
                           if (currentTimeSlots && newTimeSlots) {
                        currentTimeSlots.innerHTML = newTimeSlots.innerHTML;
                    }

                    // update reservations list
                    const newReservations = doc.querySelector('.reservation-list');
                       const currentReservations = document.querySelector('.reservation-list');
                    if (currentReservations && newReservations) {
                        currentReservations.innerHTML = newReservations.innerHTML;
                        
                        // event listeners for the new forms
                               const forms = currentReservations.querySelectorAll('form');
                        forms.forEach(form => {
                            form.addEventListener('submit', handleFormSubmit);
                           });
                    }
                })
                        .catch(error => console.error('Error updating reservations:', error));
        }

        // update on 30 secs
            setInterval(updateReservations, 30000);

        document.addEventListener('visibilitychange', function() {
            if (document.visibilityState === 'visible') {
                updateReservations();
            }
        });

        document.addEventListener('DOMContentLoaded', function() {
            const forms = document.querySelectorAll('form');
            forms.forEach(form => {
                            form.addEventListener('submit', handleFormSubmit);
            });
        });
    </script>
</body>
</html> 