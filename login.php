<?php
session_start(); 

if (isset($_SESSION['user_id'])) {
    header('Location: index.php'); 
    exit;
}

$errors = $_SESSION['login_errors'] ?? [];
$old_input = $_SESSION['login_old_input'] ?? []; // refill email if login pass fails
unset($_SESSION['login_errors']);
unset($_SESSION['login_old_input']);

// registration success msg
$register_success_message = $_SESSION['register_success'] ?? null;
unset($_SESSION['register_success']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Login - The Pickled Flame</title>
    <link rel="stylesheet" href="styles.css"/> <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:ital,wght@0,100..900;1,100..900&display=swap" rel="stylesheet">
    </head>
<body>
    <?php include 'header.php'; ?>

    <main class="auth-container">
        <h1>Login to Your Account</h1>

   <?php if ($register_success_message): ?>
    <p class="success-message"><?php echo htmlspecialchars($register_success_message); ?></p>
   <?php endif; ?>

        <?php if (!empty($errors)): ?>
            <div class="error-messages">
                <?php foreach ($errors as $error): ?>
            <p class="error-message"><?php echo htmlspecialchars($error); ?></p>
        <?php endforeach; ?>
            </div>
        <?php endif; ?>

     <form action="login_handler.php" method="POST">
            <div class="form-group">
                <label for="email">Email:</label>
         <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($old_input['email'] ?? ''); ?>" required>
      </div>
            <div class="form-group">
                <label for="password">Password:</label>
   <input type="password" id="password" name="password" required>
            </div>
   <button type="submit" class="btn-submit">Login</button>
        </form>
        <p class="auth-link">Don't have an account? <a href="register.php">Register here</a></p>
    </main>

    <script>
        // hamburger toggle
        function toggleMenu() {
            const nav = document.getElementById('navLinks');
            if(nav) nav.classList.toggle('active');
        }

        
        //shared cart on js 
        const cartItemCountElement = document.getElementById('cart-item-count');
       const miniCartDropdown = document.getElementById('mini-cart-dropdown');
       const miniCartTotalAmountElement = document.getElementById('mini-cart-total-amount');
        let miniCartItemsContainer, emptyMiniCartMessage, miniCartTotalElement, miniCartViewBtn;

        function updateCartIcon(count) {
            if (cartItemCountElement) cartItemCountElement.textContent = count;
   }
   async function updateCartView() {
            if (!miniCartDropdown && cartItemCountElement) { 
                 try {
                    const response = await fetch('cart_handler.php?action=get_cart_data');
                    if (response.ok) {

                        const data = await response.json();
                   if (data.status === 'success') updateCartIcon(data.item_count);
                    }
           } catch(e) { console.error("Error fetching cart count for icon only on login page:", e); }
                return;
      }
            if(!miniCartDropdown) return; // exit if no dropdown
       
             try {
                const response = await fetch('cart_handler.php?action=get_cart_data');
                if (!response.ok) throw new Error(`HTTP error! status: ${response.status}`);
        const data = await response.json();
        if (data.status === 'success') {
                    updateCartIcon(data.item_count);
        }
            } catch (error) {
        console.error('Fetch error for cart data on login page:', error);
     }
        }
        document.addEventListener('DOMContentLoaded', updateCartView);
    </script>
</body>
</html>