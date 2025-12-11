<?php
session_start();
include 'db_connect.php'; 

$errors = [];
$old_input = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
   
 $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

   
    // cache email to stay logged in
$old_input['email'] = $email;
    $_SESSION['login_old_input'] = $old_input;

    // check login valid
    if (empty($email)) {
        $errors[] = "Email is required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format.";
    }
    if (empty($password)) {
        $errors[] = "Password is required.";
    }

    if (empty($errors)) {
        // fetch user from db
     $sql = "SELECT user_id, name, email, password_hashed, role FROM users WHERE email = ?";
     // prepares the query
        $stmt = mysqli_prepare($conn, $sql);

        if ($stmt) {
            //safely binds the input to the placeholder
      mysqli_stmt_bind_param($stmt, "s", $email); //indicates value is a string
            mysqli_stmt_execute($stmt);
     $result = mysqli_stmt_get_result($stmt);
            $user = mysqli_fetch_assoc($result);
            mysqli_stmt_close($stmt);

            if ($user) {
                // verify pass
                if (password_verify($password, $user['password_hashed'])) {
                    // password match
              session_regenerate_id(true); // regen session id for security

           $_SESSION['user_id'] = $user['user_id'];
                 $_SESSION['user_name'] = $user['name'];
              $_SESSION['user_role'] = $user['role'];

                    unset($_SESSION['login_old_input']); // clear 

            
                         header('Location: menu.php'); 
                    exit;
                } else {
                    // incorrect pass / email
                    $errors[] = "Invalid email or password.";
                }
            } else {
                // no email in db
          $errors[] = "Invalid email or password.";
            }
        } else {
            $errors[] = "Database query preparation failed. Error: " . mysqli_error($conn);
        }
    }

    if (!empty($errors)) {
      $_SESSION['login_errors'] = $errors;
 header('Location: login.php');
        exit;
    }
} else {
  
  
    header('Location: login.php');
    exit;
}

if (isset($conn)) {
    mysqli_close($conn);
}
?>