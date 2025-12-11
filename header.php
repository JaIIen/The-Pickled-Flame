<?php
?>


<header class="navbar">
    <div class="logo">The Pickled Flame</div>
    <nav class="nav-links" id="navLinks">
        <a href="index.php">Home</a>
        <a href="menu.php">Menu</a>
        <a href="reservation.php">Reservations</a> 
        <a href="order_info.php">Pickup/Delivery</a>
    </nav>
    <div class="nav-icons">
        <div class="cart-icon-wrapper">
            <a href="cart_page.php" class="cart-icon-link">
                <i class="fas fa-shopping-cart"></i>
                <span id="cart-item-count">0</span>
            </a>
            <div id="mini-cart-dropdown" class="mini-cart-dropdown">
                <p class="empty-mini-cart">Your cart is empty.</p>
                <div class="mini-cart-items"></div>
                <div class="mini-cart-total" style="display:none;">
                    <strong>Total: £<span id="mini-cart-total-amount">0.00</span></strong>
                </div>
                <a href="cart_page.php" class="mini-cart-view-btn" style="display:none;">View Cart & Checkout</a>
            </div>
        </div>

        <div class="user-icon-area <?php echo isset($_SESSION['user_id']) ? 'logged-in' : ''; ?>">
            <i class="fas fa-user base-user-icon"></i>
            <div class="user-dropdown">
                <?php if (isset($_SESSION['user_id']) && isset($_SESSION['user_name'])): ?>
                    <p class="dropdown-greeting">Hi, <?php echo htmlspecialchars($_SESSION['user_name']); ?>!</p>
                    <?php if (isset($_SESSION['user_role']) && in_array($_SESSION['user_role'], ['admin', 'staff'])): ?>
          
                        <a href="admin/dashboard.php" class="dropdown-link">Admin Dashboard</a>
           
                        <?php endif; ?>
                    <a href="logout.php" id="logout-link-dropdown" class="dropdown-link">Logout</a>
            <?php else: ?>
                    <p class="dropdown-greeting">Welcome, Guest!</p>
                    <a href="login.php" class="dropdown-link">Login</a>
                    <a href="register.php" class="dropdown-link">Register</a>
                <?php endif; ?>
            </div>
        </div>
        <button class="hamburger" onclick="toggleMenu()"><i class="fas fa-bars"></i></button>
    </div>
</header>

<section class="contact-bar">
    <p><i class="fas fa-map-marker-alt"></i>12 Cole Street, Heath, Cardiff, CF24 3PX</p>
    <p><i class="fas fa-phone"></i>02920302972 | <i class="fas fa-envelope"></i>pickled@flamemail.co.uk</p>
    <p><i class="fas fa-clock"></i>Monday - Sunday: 12pm - 10pm</p>
</section>