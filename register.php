<?php
session_start(); 

//if user already logged in redirect
if (isset($_SESSION['user_id'])) {
    header('Location: index.php'); 
    exit;
}

$errors = $_SESSION['register_errors'] ?? [];
$old_input = $_SESSION['register_old_input'] ?? [];
unset($_SESSION['register_errors']); 
unset($_SESSION['register_old_input']); 
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Register - The Pickled Flame</title>
    <link rel="stylesheet" href="styles.css"/>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:ital,wght@0,100..900;1,100..900&display=swap" rel="stylesheet">

</head>
<body>
    <?php include 'header.php';  ?>

    <main class="auth-container">
        <h1>Create Your Account</h1>

        <?php if (!empty($errors)): ?>
            <div class="error-messages">
                <?php foreach ($errors as $error): ?>
                    <p class="error-message"><?php echo htmlspecialchars($error); ?></p>
                <?php endforeach; ?>
           
           
            </div>
        <?php endif; ?>

        <?php if (isset($_SESSION['register_success'])): ?>
            <p class="success-message"><?php echo htmlspecialchars($_SESSION['register_success']); ?></p>
            <?php unset($_SESSION['register_success']); ?>
            <p class="auth-link"><a href="login.php">Proceed to Login</a></p>
        <?php else: ?>
            <form action="register_handler.php" method="POST">
                <div class="form-group">
                    <label for="name">Full Name:</label>
    
                    <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($old_input['name'] ?? ''); ?>" required>
                </div>
                <div class="form-group">
          <label for="email">Email:</label>
                    <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($old_input['email'] ?? ''); ?>" required>
                </div>
          
                <div class="form-group">
          <label for="phone">Phone Number (Optional):</label>
          
          
                    <input type="tel" id="phone" name="phone" value="<?php echo htmlspecialchars($old_input['phone'] ?? ''); ?>">
              </div>
                <div class="form-group">
                    <label for="password">Password:</label>
           <input type="password" id="password" name="password" required>
                </div>
                <div class="form-group">
            <label for="confirm_password">Confirm Password:</label>
                    <input type="password" id="confirm_password" name="confirm_password" required>
                </div>
                <button type="submit" class="btn-submit">Register</button>
            </form>
            <p class="auth-link">Already have an account? <a href="login.php">Login here</a></p>
        <?php endif; ?>
    </main>

    <script>
        
        function toggleMenu() {
            const nav = document.getElementById('navLinks');
            if(nav) nav.classList.toggle('active');
        }
        </script>
        
    </script>
</body>
</html>