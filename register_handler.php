<?php
session_start();
include 'db_connect.php'; 

$errors = [];
$old_input = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // get form data
  $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? ''); // optional
 $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    // get old inpuit

    $old_input = ['name' => $name, 'email' => $email, 'phone' => $phone];
    $_SESSION['register_old_input'] = $old_input;


    // confirm entries are valid
    if (empty($name)) {
        $errors[] = "Full Name is required.";
    }
    if (empty($email)) {
        $errors[] = "Email is required.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
     $errors[] = "Invalid email format.";
    }


    if (empty($password)) {
        $errors[] = "Password is required.";


    } elseif (strlen($password) < 8) { 
     $errors[] = "Password must be at least 8 characters long.";
    }
    if ($password !== $confirm_password) {
        $errors[] = "Passwords do not match.";
    }
    if (!empty($phone) && !preg_match('/^[0-9\s\-\+\(\)]{7,20}$/', $phone)) { // validate phone no.
        $errors[] = "Invalid phone number format.";

    }



    // check if email is already used in db
    if (empty($errors)) {
        $stmt = mysqli_prepare($conn, "SELECT user_id FROM users WHERE email = ?");
     mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);

        mysqli_stmt_store_result($stmt); 


        if (mysqli_stmt_num_rows($stmt) > 0) {
            $errors[] = "An account with this email already exists. Please <a href='login.php'>login</a>.";
        }
        mysqli_stmt_close($stmt);
    }

    // process registration
    if (empty($errors)) {
        // hash the password for security


        $password_hashed = password_hash($password, PASSWORD_DEFAULT);
       $role = 'customer'; 

        // sql query to add user into db
        $sql = "INSERT INTO users (name, email, password_hashed, phone, role) VALUES (?, ?, ?, ?, ?)";
   $stmt = mysqli_prepare($conn, $sql);

        if ($stmt) {

            mysqli_stmt_bind_param($stmt, "sssss", $name, $email, $password_hashed, $phone_to_db, $role);
            $phone_to_db = !empty($phone) ? $phone : NULL;

            if (mysqli_stmt_execute($stmt)) {
                // if reg sucessful
             $_SESSION['register_success'] = "Registration successful! You can now log in.";
                unset($_SESSION['register_old_input']); // 

                header('Location: register.php'); // send back to register page and show success message
                exit;
            } else {
                // db error
         $errors[] = "Registration failed due to a server error. Please try again later. Error: " . mysqli_stmt_error($stmt);
            }
            mysqli_stmt_close($stmt);
        } else {
            $errors[] = "Database query preparation failed. Error: " . mysqli_error($conn);
        }
    }


    if (!empty($errors)) {
        $_SESSION['register_errors'] = $errors;
     header('Location: register.php');
        exit;
    }

} else {


    header('Location: register.php');
    exit;
}

mysqli_close($conn);
?>