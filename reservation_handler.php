<?php
session_start();
include 'db_connect.php'; 
include 'email_utils.php'; 

ob_start();

header('Content-Type: application/json'); // for ajax actions

// config
define('MAX_CONCURRENT_RESERVATIONS', 5);
$operatingHoursStart = 12;
$operatingHoursEnd = 22;
$slotIncrementMinutes = 15;
$reservationDurationHours = 2;

$action = $_POST['action'] ?? $_GET['action'] ?? '';
$response = ['status' => 'error', 'message' => 'Invalid action specified.']; 

if ($action === 'get_available_slots') {
    $selectedDateStr = $_GET['date'] ?? null;
    $numGuests = (int)($_GET['num_guests'] ?? 1); 
    


    if (empty($selectedDateStr)) {
        $response = ['status' => 'error', 'message' => 'Date not provided.'];
    } elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $selectedDateStr)) {
        $response = ['status' => 'error', 'message' => 'Invalid date format. Please use YYYY-MM-DD.'];
    } else {
        try {
            $selectedDateObj = new DateTime($selectedDateStr);
     
     
            $today = new DateTime('today');
            if ($selectedDateObj < $today) {
                $response = ['status' => 'success', 'slots' => [], 'message' => 'Cannot book for past dates.'];
            } else {
                $availableDisplaySlots = [];
                $startTime = (new DateTime())->setTime($operatingHoursStart, 0);
                $lastPossibleStartTime = (new DateTime())->setTime($operatingHoursEnd - $reservationDurationHours, 0);
                $currentTime = new DateTime();

                while ($startTime <= $lastPossibleStartTime) {
               
               
                    $potentialSlotStartStr = $startTime->format('H:i:s');
                    $slotDateTimeToCheck = new DateTime($selectedDateStr . ' ' . $potentialSlotStartStr);

                    if ($slotDateTimeToCheck <= $currentTime && $selectedDateStr === $currentTime->format('Y-m-d')) {
                        $startTime->add(new DateInterval('PT' . $slotIncrementMinutes . 'M'));
                        continue;
                    }

                    $potentialSlotEndObj = (clone $slotDateTimeToCheck)->add(new DateInterval('PT' . $reservationDurationHours . 'H'));
                    $potentialSlotEndStr = $potentialSlotEndObj->format('H:i:s');

                    // checks for overlapping reservations
                    $sqlOverlap = "SELECT COUNT(reservation_id) as overlapping_count
                                   FROM reservations
                                   WHERE reservation_date = ? AND status = 'booked' AND
                                reservation_time < ? AND
                                         ADDTIME(reservation_time, SEC_TO_TIME(? * 3600)) > ?";
                    $stmtOverlap = mysqli_prepare($conn, $sqlOverlap);
                    if ($stmtOverlap) {
                        $durationSeconds = $reservationDurationHours;
                        mysqli_stmt_bind_param($stmtOverlap, "ssis", $selectedDateStr, $potentialSlotEndStr, $durationSeconds, $potentialSlotStartStr);
                     mysqli_stmt_execute($stmtOverlap);
                        $resultOverlap = mysqli_stmt_get_result($stmtOverlap);
                 
                     $rowOverlap = mysqli_fetch_assoc($resultOverlap);
                        $overlappingCount = (int)$rowOverlap['overlapping_count'];
                              mysqli_stmt_close($stmtOverlap);

                   
                        if ($overlappingCount < MAX_CONCURRENT_RESERVATIONS) {
                            
                            $tablesLeft = MAX_CONCURRENT_RESERVATIONS - $overlappingCount;
                            $availableDisplaySlots[] = ['time' => $potentialSlotStartStr, 'available_tables' => $tablesLeft];
                        }
                    } else {
                        error_log("SQL Error in get_available_slots (overlap check): " . mysqli_error($conn));
                        // error msg
                    }
                    $startTime->add(new DateInterval('PT' . $slotIncrementMinutes . 'M'));
                }
                $response = ['status' => 'success', 'slots' => $availableDisplaySlots];
            }
        } catch (Exception $e) {
            $response = ['status' => 'error', 'message' => 'Invalid date value processing.'];
        }
    }
} elseif ($action === 'make_reservation') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
      $response = ['status' => 'error', 'message' => 'Invalid request method.'];
    } else {
        $userId = $_SESSION['user_id'] ?? null;
        $reservationDateStr = trim($_POST['reservation_date'] ?? '');

        $reservationTimeStr = trim($_POST['reservation_time'] ?? ''); 
      
        $numGuests = (int)($_POST['num_guests'] ?? 0);
        $specialRequests = trim($_POST['special_requests'] ?? '');
        $errors = [];

        if (empty($userId)) {
            $errors[] = "User not logged in. Please log in and try again.";
      
        }
        if (empty($reservationDateStr) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $reservationDateStr)) {
            $errors[] = "Valid reservation date is required.";
        }
        if (empty($reservationTimeStr) || !preg_match('/^\d{2}:\d{2}:\d{2}$/', $reservationTimeStr)) {
            $errors[] = "Valid reservation time is required.";
        }
        if ($numGuests < 1 || $numGuests > 10) {
            $errors[] = "Number of guests must be between 1 and 10.";
        }
        if (!empty($reservationDateStr) && !empty($reservationTimeStr)) {
             try {
                $selectedDateTime = new DateTime($reservationDateStr . ' ' . $reservationTimeStr);
                $now = new DateTime();
         
                if ($selectedDateTime < $now) {
                    $errors[] = "Cannot make a reservation for a past date or time.";
                }
            } catch (Exception $e) {
                $errors[] = "Invalid date or time provided for reservation.";
            }
        }


        if (empty($errors)) {
            $slotDateTimeToCheck = new DateTime($reservationDateStr . ' ' . $reservationTimeStr);
            $potentialSlotEndObj = (clone $slotDateTimeToCheck)->add(new DateInterval('PT' . $reservationDurationHours . 'H'));
            $potentialSlotEndStr = $potentialSlotEndObj->format('H:i:s');
            $potentialSlotStartStr = $slotDateTimeToCheck->format('H:i:s');

            $sqlOverlap = "SELECT COUNT(reservation_id) as overlapping_count
                   FROM reservations
                           WHERE reservation_date = ? AND status = 'booked' AND
                                 reservation_time < ? AND
                                 ADDTIME(reservation_time, SEC_TO_TIME(? * 3600)) > ?";
            $stmtOverlap = mysqli_prepare($conn, $sqlOverlap);
            $isSlotAvailable = false;
            if ($stmtOverlap) {
                $durationHours = $reservationDurationHours; // use hours for multiplication
        
                mysqli_stmt_bind_param($stmtOverlap, "ssis", $reservationDateStr, $potentialSlotEndStr, $durationHours, $potentialSlotStartStr);
           mysqli_stmt_execute($stmtOverlap);
            
            
                $resultOverlap = mysqli_stmt_get_result($stmtOverlap);
                $rowOverlap = mysqli_fetch_assoc($resultOverlap);
                $overlappingCount = (int)$rowOverlap['overlapping_count'];
                mysqli_stmt_close($stmtOverlap);
                if ($overlappingCount < MAX_CONCURRENT_RESERVATIONS) {
                    $isSlotAvailable = true;
                }
            } else {
                 $errors[] = "Database error checking slot availability: " . mysqli_error($conn);
            }

            // insert new reservation into db
            if ($isSlotAvailable && empty($errors)) {
                $sqlInsert = "INSERT INTO reservations (user_id, reservation_date, reservation_time, num_guests, special_requests, status)
                      VALUES (?, ?, ?, ?, ?, 'booked')";
          $stmtInsert = mysqli_prepare($conn, $sqlInsert);
                if ($stmtInsert) {
                    $specialRequestsToDb = !empty($specialRequests) ? $specialRequests : NULL;
              mysqli_stmt_bind_param($stmtInsert, "issis", $userId, $reservationDateStr, $reservationTimeStr, $numGuests, $specialRequestsToDb);
                    if (mysqli_stmt_execute($stmtInsert)) {
                  $reservationId = mysqli_insert_id($conn);
                        // try to send email but dont make it block the reservation success
                   $emailSent = false;
                   try {
                            $emailSent = sendReservationConfirmationEmail($userId, $reservationId, $reservationDateStr, $reservationTimeStr, $numGuests, $specialRequests);
                } catch (Exception $e) {
                    error_log("Exception sending reservation confirmation email: " . $e->getMessage());
                             }
                        
                     $message = "Reservation successfully booked for " . htmlspecialchars(date("D, M j, Y", strtotime($reservationDateStr))) . " at " . htmlspecialchars(date("g:i A", strtotime($reservationTimeStr))) . " for " . htmlspecialchars($numGuests) . " guest(s).";
                        if (!$emailSent) {
                $message .= " (Note: There might have been an issue sending the confirmation email. Please check MailHog or contact support if not received.)";
                            error_log("Failed to send confirmation email for reservation ID: $reservationId");
                   }
                        $response = ['status' => 'success', 'message' => $message, 'reservation_id' => $reservationId];
                    } else {
                        $errors[] = "Failed to book reservation. Database error: " . mysqli_stmt_error($stmtInsert);
                    }
           mysqli_stmt_close($stmtInsert);
                } else {
                     $errors[] = "Database query preparation failed for insert.";
                }
            } elseif (!$isSlotAvailable && empty($errors)) { // only add this error if no other db errors occurred
                     $errors[] = "Sorry, this time slot just became unavailable. Please choose another time.";
            }
        }

        if (!empty($errors)) {
            $response = ['status' => 'error', 'message' => implode("<br>", array_map('htmlspecialchars', $errors))];
    }
    }
} elseif ($action === 'cancel_reservation') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        $response = ['status' => 'error', 'message' => 'Invalid request method.'];
    } else {
        $userId = $_SESSION['user_id'] ?? null;
        $reservationId = (int)($_POST['reservation_id'] ?? 0);

        if (empty($userId)) {
            $response = ['status' => 'error', 'message' => 'User not logged in.'];
        } elseif (empty($reservationId)) {
            $response = ['status' => 'error', 'message' => 'No reservation ID provided.'];
        } else {
            // checking user is in right account

            $checkSql = "SELECT reservation_id FROM reservations WHERE reservation_id = ? AND user_id = ?";
            $checkStmt = mysqli_prepare($conn, $checkSql);
            $canCancel = false;
            if ($checkStmt) {
                mysqli_stmt_bind_param($checkStmt, "ii", $reservationId, $userId);
           mysqli_stmt_execute($checkStmt);
                mysqli_stmt_store_result($checkStmt);
                if (mysqli_stmt_num_rows($checkStmt) > 0) {
                    $canCancel = true;
                } else {
                     $response = ['status' => 'error', 'message' => 'Reservation not found or you do not have permission to cancel it.'];
                }
                mysqli_stmt_close($checkStmt);
            } else {
                $response = ['status' => 'error', 'message' => 'Database error while verifying reservation ownership.'];
            }

            if ($canCancel) {
               
               
                $updateSql = "UPDATE reservations SET status = 'cancelled' WHERE reservation_id = ? AND user_id = ?"; // extra check
                
                $updateStmt = mysqli_prepare($conn, $updateSql);
                if ($updateStmt) {
                 
                    mysqli_stmt_bind_param($updateStmt, "ii", $reservationId, $userId);
                    if (mysqli_stmt_execute($updateStmt)) {
                     
                       
                       
                       $emailSent = false;
                   try {
                       $emailSent = sendReservationCancellationEmail($userId, $reservationId);
                   } catch (Exception $e) {
                       error_log("Exception sending reservation cancellation email: " . $e->getMessage());
                }
                        
                     $message = 'Reservation cancelled successfully.';

                        if (!$emailSent) {
                           $message .= " (Note: There might have been an issue sending the cancellation email.)";
                        
                           error_log("Failed to send cancellation email for reservation ID: $reservationId");
                        }
                 $response = ['status' => 'success', 'message' => $message];
                    } else {
                        $response = ['status' => 'error', 'message' => 'Failed to cancel reservation: ' . mysqli_stmt_error($updateStmt)];
                    }
                    mysqli_stmt_close($updateStmt);
                } else {
                    $response = ['status' => 'error', 'message' => 'Database error while preparing to cancel reservation.'];
                }
            }
        }
    }
} elseif ($action === 'get_user_reservations_html') {
    // returns html 
header('Content-Type: text/html; charset=utf-8');

if (!isset($_SESSION['user_id'])) {
       echo '<p>Please log in to see your reservations.</p>';
    } else {
        $user_id = $_SESSION['user_id'];
        $output = '<h2>Your Upcoming Reservations</h2>';
        $sql = "SELECT * FROM reservations
                WHERE user_id = ?
         
              AND (reservation_date > CURDATE()
                     OR (reservation_date = CURDATE() AND reservation_time >= CURTIME()))
               AND status = 'booked'
                ORDER BY reservation_date ASC, reservation_time ASC";
        $stmt = mysqli_prepare($conn, $sql);
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "i", $user_id);
            mysqli_stmt_execute($stmt);
     $result = mysqli_stmt_get_result($stmt);
       if (mysqli_num_rows($result) > 0) {
                $output .= '<div class="reservations-list">';
    while ($row = mysqli_fetch_assoc($result)) {
                    $date = date("l, F j, Y", strtotime($row['reservation_date']));
            $time = date("g:i A", strtotime($row['reservation_time']));
                $output .= '<div class="reservation-card">';
            $output .= '<div class="reservation-date-time">';
                  $output .= '<span class="reservation-date">' . htmlspecialchars($date) . '</span>';
                $output .= '<span class="reservation-time">' . htmlspecialchars($time) . '</span>';
                    $output .= '</div>';
                 $output .= '<div class="reservation-details">';
             $output .= '<p>Party size: ' . htmlspecialchars($row['num_guests']) . ' guests</p>';
                    if (!empty($row['special_requests'])) {
                        $output .= '<p>Special requests: ' . htmlspecialchars($row['special_requests']) . '</p>';
                    }
                    $output .= '</div>';
                    $output .= '<button class="cancel-reservation-btn" data-id="' . $row['reservation_id'] . '">Cancel</button>';
                    $output .= '</div>'; // closing reservation
                }
                $output .= '</div>'; // closing reservations
            } else {
                $output .= '<p>You have no upcoming reservations.</p>';
            }
            mysqli_stmt_close($stmt);
        } else {
            $output .= '<p>Error retrieving reservations.</p>';
  
            error_log("SQL Error for get_user_reservations_html: " . mysqli_error($conn));
        }
        echo $output;
    }
    if (isset($conn)) mysqli_close($conn);
    exit; 
}



if (isset($conn)) {
    mysqli_close($conn);
}
echo json_encode($response);
exit;

//email functionality
function sendReservationConfirmationEmail($userId, $reservationId, $date, $time, $guests, $specialRequests) {
    global $conn;
 $sqlUser = "SELECT email, name FROM users WHERE user_id = ?";
   
    $stmtUser = mysqli_prepare($conn, $sqlUser);
    if (!$stmtUser) {
        error_log("Confirm Email: Failed to prepare user lookup: " . mysqli_error($conn));
        return false;
    }
    mysqli_stmt_bind_param($stmtUser, "i", $userId);
   

    mysqli_stmt_execute($stmtUser);

    $resultUser = mysqli_stmt_get_result($stmtUser);
    if ($rowUser = mysqli_fetch_assoc($resultUser)) {


        $userEmail = $rowUser['email'];
    
    
        $userName = htmlspecialchars($rowUser['name']);
    } else {
        error_log("Confirm Email: Could not find user ID: $userId");
      mysqli_stmt_close($stmtUser);
     
      return false;
    }
    mysqli_stmt_close($stmtUser);

    $formattedDate = htmlspecialchars(date("l, F j, Y", strtotime($date)));
    
    $formattedTime = htmlspecialchars(date("g:i A", strtotime($time)));
  $confirmationCode = substr(md5($reservationId . $date . $time), 0, 4);

   
   
    $content = "<p>Dear $userName,</p><p>Thank you for your reservation at The Pickled Flame. Details:</p>";
  $content .= "<div class='details'><table class='details-table'>";
    $content .= "<tr><td><strong>Date:</strong></td><td>$formattedDate</td></tr>";
    $content .= "<tr><td><strong>Time:</strong></td><td>$formattedTime</td></tr>";
   
   
$content .= "<tr><td><strong>Party Size:</strong></td><td>" . htmlspecialchars($guests) . " guests</td></tr>";
    if (!empty($specialRequests)) {
        $content .= "<tr><td><strong>Special Requests:</strong></td><td>" . htmlspecialchars($specialRequests) . "</td></tr>";
 }


    
    $content .= "</table></div>";

    $content .= "<div class='confirmation-code'>Confirmation Code: " . htmlspecialchars($confirmationCode) . "</div>";
        $content .= "<p>Please arrive 10 minutes before your reservation. To modify/cancel, visit our website or contact us 24 hours prior.</p>";
    $content .= "<p>We look forward to serving you!<br>The Pickled Flame Team</p>";

    $emailBody = get_email_template('Reservation Confirmation', $content, '#4a6741');
    return send_email($userEmail, "Your Reservation Confirmation - The Pickled Flame", $emailBody);
                    }

    function sendReservationCancellationEmail($userId, $reservationId) {
    global $conn;
    $sqlDetails = "SELECT u.email, u.name, r.reservation_date, r.reservation_time, r.num_guests
            FROM users u
            JOIN reservations r ON u.user_id = r.user_id
            WHERE u.user_id = ? AND r.reservation_id = ?";
    $stmtDetails = mysqli_prepare($conn, $sqlDetails);
    if (!$stmtDetails) {
        error_log("Cancel Email: Failed to prepare details lookup: " . mysqli_error($conn));
        return false;
    

    }
            
    
    mysqli_stmt_bind_param($stmtDetails, "ii", $userId, $reservationId);
    mysqli_stmt_execute($stmtDetails);
    $resultDetails = mysqli_stmt_get_result($stmtDetails);
    if ($rowDetails = mysqli_fetch_assoc($resultDetails)) {
      $userEmail = $rowDetails['email'];
    
      $userName = htmlspecialchars($rowDetails['name']);
        $date = $rowDetails['reservation_date'];
        
        $time = $rowDetails['reservation_time'];
        $guests = $rowDetails['num_guests'];
    } else {


        error_log("Cancel Email: Could not find details for Res ID: $reservationId, User ID: $userId");
        mysqli_stmt_close($stmtDetails);
        return false;
    }
    mysqli_stmt_close($stmtDetails);

    $formattedDate = htmlspecialchars(date("l, F j, Y", strtotime($date)));
    $formattedTime = htmlspecialchars(date("g:i A", strtotime($time)));

 $content = "<p>Dear $userName,</p><p>Your reservation at The Pickled Flame has been cancelled as requested.</p>";
    $content .= "<div class='details'><p>Cancelled reservation details:</p><table class='details-table'>";
 $content .= "<tr><td><strong>Date:</strong></td><td>$formattedDate</td></tr>";
    $content .= "<tr><td><strong>Time:</strong></td><td>$formattedTime</td></tr>";
$content .= "<tr><td><strong>Party Size:</strong></td><td>" . htmlspecialchars($guests) . " guests</td></tr>";
    $content .= "</table></div>";
    $content .= "<p>To make another reservation, please visit our website.</p>";
    $content .= "<p>We hope to welcome you another time!<br>The Pickled Flame Team</p>";

 $emailBody = get_email_template('Reservation Cancellation', $content, '#8B0000'); // change to red for cancellaiton
    return send_email($userEmail, "Reservation Cancellation - The Pickled Flame", $emailBody);
}

?>