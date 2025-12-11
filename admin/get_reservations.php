<?php
session_start();
require_once '../db_connect.php';

// check if user staff/admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    http_response_code(403);
    exit('Unauthorized');
}

// get filter parameters
$date_filter = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';

// grt reservations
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

// Get time slots data
$time_slots = [
                '12:00' => 0, '12:30' => 0, '13:00' => 0, '13:30' => 0,
                '14:00' => 0, '14:30' => 0, '15:00' => 0, '15:30' => 0,
                '16:00' => 0, '16:30' => 0, '17:00' => 0, '17:30' => 0,
                '18:00' => 0, '18:30' => 0, '19:00' => 0, '19:30' => 0,
                '20:00' => 0, '20:30' => 0, '21:00' => 0, '21:30' => 0
            ];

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
?>

<!-- time slots -->
<div class="time-slots">
    <?php foreach ($time_slots as $time => $guests): 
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
    <?php endforeach; ?>
        </div>

<!-- list for reservations -->
<div class="reservation-list">
    <?php if (mysqli_num_rows($result) > 0): 
        while ($reservation = mysqli_fetch_assoc($result)): ?>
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
             <?php endwhile;
                else: ?>
                    <p class="no-results">No reservations found for this date.</p>
                <?php endif; ?>
            </div> 