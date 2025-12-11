<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    $_SESSION['redirect_url'] = $_SERVER['REQUEST_URI']; 
    $_SESSION['redirect_message'] = "Please log in to make or view reservations.";
    header('Location: login.php');
    exit;
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Make a Reservation - The Pickled Flame</title>
    <link rel="stylesheet" href="styles.css"/>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:ital,wght@0,100..900;1,100..900&display=swap" rel="stylesheet">
    <style>

        /*styles to prioritise, buggy if in css file*/
        .time-slot-wrapper {
            border: 1px solid #ddd;
            border-radius: 4px;
            overflow: hidden;
        }
        
        .time-slots-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px 15px;
            background-color: #f9f9f9;
            cursor: pointer;
        }
        

        .toggle-btn {
            background: none;
      
      
            border: none;
            font-size: 16px;
            cursor: pointer;
            transition: transform 0.3s ease;
        }

        
        .time-slots-container {
            max-height: 300px;
            overflow-y: auto;
            transition: max-height 0.3s ease;
            padding: 10px 15px;
        }
        
        .time-slots-container.collapsed {
            max-height: 0;
            padding: 0;
            overflow: hidden;
            border-top: none;
            visibility: hidden;
        }
        

        .time-slots-container label {
            display: block;
            margin-bottom: 8px;
            padding: 8px;
            border-radius: 4px;
            cursor: pointer;
        }
        
        .time-slots-container label:hover {
            background-color: #f0f0f0;
        }
    
        

        .time-slots-container label.selected {
            background-color: #e6f7ff;
            border: 1px solid #91d5ff;
        }
    </style>
</head>
<body>

    <?php include 'header.php'; ?>

    <main class="reservation-container">
    
    
    <h1>Make a Reservation</h1>

        <?php if(isset($_SESSION['reservation_message'])): ?>
            <div class="message <?php echo (isset($_SESSION['reservation_error']) && $_SESSION['reservation_error']) ? 'error-message' : 'success-message'; ?>">
                <?php 
                    echo $_SESSION['reservation_message']; 
                    unset($_SESSION['reservation_message']);
                   unset($_SESSION['reservation_error']);
         
     
                ?>
            </div>
        <?php endif; ?>

        <form id="reservation-form" action="reservation_handler.php" method="POST">
         
        
        <input type="hidden" name="action" value="make_reservation">

            <div class="form-group">
                <label for="reservation_date">Select Date:</label>
                <input type="date" id="reservation_date" name="reservation_date" required>
            </div>

         
         
            <div class="form-group">
                <label for="num_guests">Number of Guests (1-10):</label>
                <input type="number" id="num_guests" name="num_guests" min="1" max="10" value="2" required>
            </div>

            <div class="form-group">
       
       
            <label>Available Time Slots:</label>
                <div class="time-slot-wrapper">
                    <div id="time-slots-header" class="time-slots-header">
                        <span id="selected-time-display">Select a time</span>
                        <button type="button" id="toggle-time-slots" class="toggle-btn">
                            <i class="fas fa-chevron-down"></i>
                        </button>
                    </div>
                    <div id="time-slots-container" class="time-slots-container collapsed">
                        <p class="select-date-message">Please select a date to see available times.</p>
                    </div>
                </div>
            </div>

            <div class="form-group">
                <label for="special_requests">Special Requests (Optional):</label>
         <textarea id="special_requests" name="special_requests" rows="3" placeholder="e.g., high chair, allergies, quiet table"></textarea>
            </div>

            <button type="submit" id="submit-reservation-btn" class="btn-submit-reservation" disabled>Book Reservation</button>
        </form>
        
        <div id="user-reservations-section" style="margin-top: 40px;">
             <h2>Your Upcoming Reservations</h2>
       
       
       <?php
             include 'db_connect.php'; // db conn
             
             // get user id
             $user_id = $_SESSION['user_id'];
             
             // query for upcoming reservations for user id
             $sql = "SELECT * FROM reservations 
                    WHERE user_id = ? 
            AND (reservation_date > CURDATE() 
                         OR (reservation_date = CURDATE() AND reservation_time >= CURTIME()))
                    AND status = 'booked'
                    ORDER BY reservation_date ASC, reservation_time ASC";
             
             $stmt = mysqli_prepare($conn, $sql);
        
        
             mysqli_stmt_bind_param($stmt, "i", $user_id);
             mysqli_stmt_execute($stmt);
     
     
             $result = mysqli_stmt_get_result($stmt);
             
             if (mysqli_num_rows($result) > 0) {
                 echo '<div class="reservations-list">';
                 while ($row = mysqli_fetch_assoc($result)) {
                     // format the date and time for display
                     $date = date("l, F j, Y", strtotime($row['reservation_date']));
                     $time = date("g:i A", strtotime($row['reservation_time']));
                     
                     echo '<div class="reservation-card">';
          
          
                     echo '<div class="reservation-date-time">';
                     echo '<span class="reservation-date">' . htmlspecialchars($date) . '</span>';
                     echo '<span class="reservation-time">' . htmlspecialchars($time) . '</span>';
                     echo '</div>';
                     echo '<div class="reservation-details">';
                     echo '<p>Party size: ' . htmlspecialchars($row['num_guests']) . ' guests</p>';
          
          
                     if (!empty($row['special_requests'])) {
                         echo '<p>Special requests: ' . htmlspecialchars($row['special_requests']) . '</p>';
                     }
                     echo '</div>';
                     // cancel button, with confirmation for previous reservation
                     echo '<button class="cancel-reservation-btn" data-id="' . $row['reservation_id'] . '">Cancel</button>';
                     echo '</div>';
                 }
                 echo '</div>';
             } else {
                 echo '<p>You have no upcoming reservations.</p>';
             }
         
             

             // close the statement and conn
             mysqli_stmt_close($stmt);
             mysqli_close($conn);
             ?>
        </div>

        <style>
            /* styles to prioritise, buggy if in css file */
            .reservations-list {
                margin-top: 20px;
            }
            
            .reservation-card {
                border: 1px solid #ddd;
                border-radius: 4px;
                padding: 15px;
                margin-bottom: 15px;
     
     
                display: flex;
                justify-content: space-between;
                align-items: center;
                background-color: #f9f9f9;
            }
            
            .reservation-date-time {
                display: flex;
                flex-direction: column;
                min-width: 180px;
            }
            
            .reservation-date {
                font-weight: bold;
                font-size: 1.1em;
            }
            
            .reservation-time {
                color: #666;
            }
            
            .reservation-details {
     
                flex-grow: 1;
                padding: 0 20px;
            }
            
            .reservation-details p {
                margin: 5px 0;
            }
            
            .cancel-reservation-btn {
                background-color: #ff4d4f;
                color: white;
                border: none;
                padding: 8px 16px;
          
          
                border-radius: 4px;
                cursor: pointer;
                transition: background-color 0.3s;
            }
            
            .cancel-reservation-btn:hover {
       
       
                background-color: #ff1f1f;
            }
        </style>
    </main>

<script>
        // hamburger menu
        function toggleMenu() {
       
       
            const nav = document.getElementById('navLinks');
            if(nav) nav.classList.toggle('active');
        }

        // mini cart
        const cartItemCountElement = document.getElementById('cart-item-count');
       
       
        const miniCartDropdown = document.getElementById('mini-cart-dropdown');
        const miniCartTotalAmountElement = document.getElementById('mini-cart-total-amount');
        let miniCartItemsContainer, emptyMiniCartMessage, miniCartTotalElement, miniCartViewBtn;

        function updateCartIcon(count) {
            if (cartItemCountElement) cartItemCountElement.textContent = count;
        }

        async function updateCartView() {
            
            console.log("updateCartView called on reservation_page.php (original)");
            if (!miniCartDropdown) {
        
        
                if (cartItemCountElement) {
                     try {
                        const response = await fetch('cart_handler.php?action=get_cart_data');
            
            
                        if (response.ok) {
                            const data = await response.json();
                            if (data.status === 'success') updateCartIcon(data.item_count);
                        }
                     } catch(e) { console.error("Error fetching cart count for icon only:", e); }
                }
                return;
            }
        
        
        
            miniCartItemsContainer = miniCartDropdown.querySelector('.mini-cart-items');
            emptyMiniCartMessage = miniCartDropdown.querySelector('.empty-mini-cart');
        
        
            miniCartTotalElement = miniCartDropdown.querySelector('.mini-cart-total');
            miniCartViewBtn = miniCartDropdown.querySelector('.mini-cart-view-btn');

            if (!miniCartItemsContainer || !emptyMiniCartMessage || !miniCartTotalElement || !miniCartTotalAmountElement || !miniCartViewBtn) {
                console.error("One or more essential child elements of the mini-cart dropdown were not found (original).");
                if (emptyMiniCartMessage) {
                     emptyMiniCartMessage.textContent = 'Error displaying cart contents.';
        
                     emptyMiniCartMessage.style.display = 'block';
                }
                if (miniCartTotalElement) miniCartTotalElement.style.display = 'none';
         
         
                if (miniCartViewBtn) miniCartViewBtn.style.display = 'none';
           
           
                return;
            }
            try {
                const response = await fetch('cart_handler.php?action=get_cart_data');
                if (!response.ok) throw new Error(`HTTP error! status: ${response.status}`);
                const data = await response.json();
            
                if (data.status === 'success') {
                    updateCartIcon(data.item_count);
                    miniCartItemsContainer.innerHTML = '';
            
                    if (data.item_count > 0 && data.items) {
                        emptyMiniCartMessage.style.display = 'none';
                        miniCartTotalElement.style.display = 'block';
                        miniCartViewBtn.style.display = 'block';
                     data.items.forEach(item => {
                            const itemDiv = document.createElement('div');
                            itemDiv.classList.add('mini-cart-item');
                            itemDiv.innerHTML = `<span class="item-name" title="${item.name}">${item.name}</span><span class="item-qty">Qty: ${item.quantity}</span><span class="item-price">£${item.subtotal}</span>`;
                            miniCartItemsContainer.appendChild(itemDiv);
                        });
                        if(miniCartTotalAmountElement) miniCartTotalAmountElement.textContent = data.grand_total;
                    } else {
                        emptyMiniCartMessage.style.display = 'block';
                        miniCartTotalElement.style.display = 'none';
                        miniCartViewBtn.style.display = 'none';
                        if(miniCartTotalAmountElement) miniCartTotalAmountElement.textContent = '0.00';
                    }
                } else {
                    console.error('Error in updateCartView (data.status not success - original):', data.message);
        
                 emptyMiniCartMessage.textContent = 'Could not load cart.';
                    emptyMiniCartMessage.style.display = 'block';
                    miniCartTotalElement.style.display = 'none';
                    miniCartViewBtn.style.display = 'none';
                }
            } catch (error) {
                console.error('Catch block error in updateCartView (original):', error);
                if(emptyMiniCartMessage) {
                    emptyMiniCartMessage.textContent = 'Error loading cart data.';
    
                    emptyMiniCartMessage.style.display = 'block';
                }
                if(miniCartTotalElement) miniCartTotalElement.style.display = 'none';
                if(miniCartViewBtn) miniCartViewBtn.style.display = 'none';
            }
        }


        // ajax logic for reservation 
        const dateInput = document.getElementById('reservation_date');
        const guestsInput = document.getElementById('num_guests');
        const timeSlotsContainer = document.getElementById('time-slots-container');
       
    const submitReservationBtn = document.getElementById('submit-reservation-btn');
        const reservationForm = document.getElementById('reservation-form');
        const userReservationsSection = document.getElementById('user-reservations-section');

        function displayPageMessage(message, isError = false) {
            let messageDiv = document.querySelector('main.reservation-container > .message');
        
            const sessionMessagePHPFlag = "<?php echo isset($_SESSION['reservation_message']) ? 'session_msg_present' : ''; ?>";

            if (!messageDiv || (messageDiv.innerHTML.includes(sessionMessagePHPFlag) && sessionMessagePHPFlag)) {
    
    
                const existingSessionMessage = document.querySelector('main.reservation-container > .message');
                if (existingSessionMessage && existingSessionMessage.innerHTML.includes(sessionMessagePHPFlag) && sessionMessagePHPFlag) {
                    existingSessionMessage.remove(); 
           }
                messageDiv = document.createElement('div');
                const h1Element = document.querySelector('main.reservation-container > h1');
                if (h1Element && h1Element.nextSibling) {
                    h1Element.parentNode.insertBefore(messageDiv, h1Element.nextSibling);
                } else if (h1Element) {
                     h1Element.parentNode.appendChild(messageDiv);
                } else {
                    const mainContainer = document.querySelector('main.reservation-container');
                    if(mainContainer) mainContainer.prepend(messageDiv);
                }
            }
            messageDiv.innerHTML = message;
            messageDiv.className = isError ? 'message error-message' : 'message success-message';
           messageDiv.style.display = 'block';
            messageDiv.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }

        document.addEventListener('DOMContentLoaded', () => {
      if (typeof updateCartView === "function") updateCartView(); 

            const logoutLink = document.getElementById('logout-link-dropdown');
            if(logoutLink) {
          logoutLink.addEventListener('click', function(e){
                    e.preventDefault();
                    if(confirm('Are you sure you want to logout?')) window.location.href = 'logout.php';
                });
            }

            if (dateInput) {
                const today = new Date();
    
                const yyyy = today.getFullYear();
                const mm = String(today.getMonth() + 1).padStart(2, '0');
          
          
                const dd = String(today.getDate()).padStart(2, '0');
                dateInput.min = `${yyyy}-${mm}-${dd}`;
                if (!dateInput.value && submitReservationBtn) {
                    submitReservationBtn.disabled = true;
                }
            }

      async function fetchAvailableSlots() {
                const selectedDate = dateInput.value;
          const numGuests = guestsInput.value;
                const selectedTimeDisplay = document.getElementById('selected-time-display');

                if (!selectedDate) {
                    timeSlotsContainer.innerHTML = '<p class="select-date-message">Please select a date to see available times.</p>';
          
          
                    if(submitReservationBtn) submitReservationBtn.disabled = true;
              if(selectedTimeDisplay) selectedTimeDisplay.textContent = 'Select a time';
                    return;
                }



                if(submitReservationBtn) submitReservationBtn.disabled = true;
                timeSlotsContainer.innerHTML = '<p class="loading-message">Loading available times...</p>';
                if(selectedTimeDisplay) selectedTimeDisplay.textContent = 'Loading...';

                const iconElement = document.querySelector('#toggle-time-slots .fas');
                if (timeSlotsContainer.classList.contains('collapsed')) {
                    timeSlotsContainer.classList.remove('collapsed');
                   if(iconElement){ iconElement.classList.remove('fa-chevron-down'); iconElement.classList.add('fa-chevron-up');}
                }

                try {
                    const response = await fetch(`reservation_handler.php?action=get_available_slots&date=${selectedDate}&num_guests=${numGuests}`);
                 if (!response.ok) throw new Error(`HTTP error! Status: ${response.status}`);
                    const data = await response.json();
                    timeSlotsContainer.innerHTML = '';

                    if (data.status === 'success' && data.slots && data.slots.length > 0) {
                        if(selectedTimeDisplay) selectedTimeDisplay.textContent = 'Select a time';
                        data.slots.forEach((slot) => {
        
        
                            const radioButtonId = `slot-${slot.time.replace(/:/g, '')}`;
                            const label = document.createElement('label');
                            label.setAttribute('for', radioButtonId);

                            const radioButton = document.createElement('input');
                  
                  
                            radioButton.type = 'radio';
                            radioButton.name = 'reservation_time';
                    
                        radioButton.value = slot.time;
                            radioButton.id = radioButtonId;
                            radioButton.required = true;
                            radioButton.addEventListener('change', () => {
                                if(submitReservationBtn) submitReservationBtn.disabled = false;
                            const timeParts = slot.time.split(':');
                    
                    
                                const hours = parseInt(timeParts[0], 10);
                                const minutes = timeParts[1];
                        const ampm = hours >= 12 ? 'PM' : 'AM';
                                const displayHours = hours % 12 || 12;
                                if(selectedTimeDisplay) selectedTimeDisplay.textContent = `${displayHours}:${minutes} ${ampm}`;

                                document.querySelectorAll('.time-slots-container label').forEach(el => el.classList.remove('selected'));
                                label.classList.add('selected');
                                setTimeout(() => {
                                    if (!timeSlotsContainer.classList.contains('collapsed')) toggleTimeSlots();
                                }, 300);
                            });
            
            
                            label.appendChild(radioButton);
                    const timeParts = slot.time.split(':');
                            const hours = parseInt(timeParts[0], 10);
                            const minutes = timeParts[1];
         
         
         
                            const ampm = hours >= 12 ? 'PM' : 'AM';
                            const displayHours = hours % 12 || 12;
                            label.appendChild(document.createTextNode(` ${displayHours}:${minutes} ${ampm} (${slot.available_tables} tables left)`));
                            timeSlotsContainer.appendChild(label);
                        });
                    } else if (data.slots && data.slots.length === 0) {
                        timeSlotsContainer.innerHTML = '<p class="no-slots-message">Sorry, no slots available for this date or party size.</p>';
                        if(selectedTimeDisplay) selectedTimeDisplay.textContent = 'No slots';
                    } else {
                        timeSlotsContainer.innerHTML = `<p class="error-fetch-message">Error: ${data.message || 'Could not fetch time slots.'}</p>`;
                        if(selectedTimeDisplay) selectedTimeDisplay.textContent = 'Error';
         
         
                    }
                } catch (error) {
                    console.error('Error fetching time slots:', error);
                    timeSlotsContainer.innerHTML = '<p class="error-fetch-message">Could not connect to fetch time slots. Please try again.</p>';
                    if(selectedTimeDisplay) selectedTimeDisplay.textContent = 'Connection Error';
                }
            }

            function toggleTimeSlots() {
                const icon = document.querySelector('#toggle-time-slots .fas');
         
         
                if (timeSlotsContainer.classList.contains('collapsed')) {
                    timeSlotsContainer.classList.remove('collapsed');
                    if(icon) { icon.classList.remove('fa-chevron-down'); icon.classList.add('fa-chevron-up'); }
                } else {
                    timeSlotsContainer.classList.add('collapsed');
                    if(icon) { icon.classList.remove('fa-chevron-up'); icon.classList.add('fa-chevron-down'); }
                }
            }

            if (dateInput) dateInput.addEventListener('change', () => {
                if(document.getElementById('selected-time-display')) document.getElementById('selected-time-display').textContent = 'Select a time';
                if (submitReservationBtn) submitReservationBtn.disabled = true;
                fetchAvailableSlots();
            });
            if (guestsInput) guestsInput.addEventListener('change', () => {
         
         
                if(document.getElementById('selected-time-display')) document.getElementById('selected-time-display').textContent = 'Select a time';
                if (submitReservationBtn) submitReservationBtn.disabled = true;
                fetchAvailableSlots();
            });

            const timeSlotsHeader = document.getElementById('time-slots-header');
            if(timeSlotsHeader) timeSlotsHeader.addEventListener('click', toggleTimeSlots);

            if (dateInput && dateInput.value) fetchAvailableSlots();


         
         
            if (reservationForm) {
                reservationForm.addEventListener('submit', async function(e) {
                    e.preventDefault();
                    let jsonData = {}; // fetch and store data in here

                    if(submitReservationBtn) {
                        submitReservationBtn.disabled = true;
                        submitReservationBtn.textContent = 'Booking...';
                    }

                    const formData = new FormData(this);

                    try {
                        const response = await fetch('reservation_handler.php', {
                            method: 'POST',
                            body: formData
                        });
                        
         
         
                        // check resposne
                        if (!response.ok) {
                            displayPageMessage('Server error: ' + response.status, true);
                            if(submitReservationBtn) submitReservationBtn.disabled = false;
          
                          return;
                        }
                        
                        try {
                            jsonData = await response.json();
                            
                            if (jsonData.status === 'success') {
                                displayPageMessage(jsonData.message, false);
                                this.reset();
                                if(document.getElementById('selected-time-display')) document.getElementById('selected-time-display').textContent = 'Select a time';
                                timeSlotsContainer.innerHTML = '<p class="select-date-message">Please select a date to see available times.</p>';
                                if (!timeSlotsContainer.classList.contains('collapsed')) {
                                    toggleTimeSlots();
                                }
                                if(submitReservationBtn) submitReservationBtn.disabled = true;
                                refreshUserReservations();
                            } else {
          
          
                                displayPageMessage(jsonData.message || 'An unknown error occurred while booking.', true);
                                if(submitReservationBtn) submitReservationBtn.disabled = false;
                            }
                        } catch (jsonError) {
                      
                            console.error('JSON parsing error:', jsonError);
                          
                            refreshUserReservations();
                          
                            displayPageMessage('Your reservation might have been processed, but there was an issue with the server response. Please check your upcoming reservations.', false);
                        }
                    } catch (error) {
                        console.error('Reservation submission error:', error);
                        displayPageMessage('Could not submit reservation. Please check your connection and try again.', true);
                        if(submitReservationBtn) submitReservationBtn.disabled = false;
                    } finally {
                        if(submitReservationBtn && submitReservationBtn.textContent === 'Booking...'){
                             submitReservationBtn.textContent = 'Book Reservation';
                        }
                        const anyTimeSelected = document.querySelector('input[name="reservation_time"]:checked');
          
          
                        if (submitReservationBtn && !anyTimeSelected) {
                            submitReservationBtn.disabled = true;
                        } else if (submitReservationBtn && jsonData && jsonData.status !== 'success') {
                            submitReservationBtn.disabled = false;
                        } else if (submitReservationBtn && !jsonData) { //json data error catch
          
          
                            submitReservationBtn.disabled = false;
                        }
                    }
                });
            }

            async function refreshUserReservations() {
                if (!userReservationsSection) return;
                try {
                    const response = await fetch('reservation_handler.php?action=get_user_reservations_html');
                    if (response.ok) {
                        const html = await response.text();
        
        
                        userReservationsSection.innerHTML = html;
                        attachCancelButtonListeners();
                    } else {
            
            
                        userReservationsSection.innerHTML = "<h2>Your Upcoming Reservations</h2><p>Could not refresh your reservations at this time.</p>";
                    }
                } catch (error) {
                    console.error("Error refreshing user reservations:", error);
                    userReservationsSection.innerHTML = "<h2>Your Upcoming Reservations</h2><p>Error loading your reservations.</p>";
                }
            }

            function attachCancelButtonListeners() {
                if (!userReservationsSection) return;
                const cancelButtons = userReservationsSection.querySelectorAll('.cancel-reservation-btn');
              
               
                cancelButtons.forEach(button => {
                    if (button.dataset.listenerAttached === 'true') return;
                    button.dataset.listenerAttached = 'true';

                    button.addEventListener('click', async function() {
                        const reservationId = this.getAttribute('data-id');
                   
                   
                        if (confirm('Are you sure you want to cancel this reservation?')) {
                        try {
                                const fetchResponse = await fetch('reservation_handler.php', {
                               method: 'POST',
                                    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                                    body: `action=cancel_reservation&reservation_id=${reservationId}`
                                });
                                const data = await fetchResponse.json();
                                if (data.status === 'success') {
                                    displayPageMessage(data.message, false);
                                    refreshUserReservations();
                                } else {
                                    displayPageMessage(data.message || 'Failed to cancel reservation.', true);
                                }
                            } catch (error) {
                                console.error('Error cancelling reservation:', error);
                                displayPageMessage('An error occurred while cancelling. Please try again.', true);
                            }
                        }
                    });
                });
            }
            attachCancelButtonListeners();
        });
    </script>
</body>
</html>
</body>
</html>