<?php

// db parameters
$dbHost = 'localhost';  
$dbUser = 'root';
$dbPass = '';
$dbName = 'restaurant_db';

// create conn
$conn = mysqli_connect($dbHost, $dbUser, $dbPass);

// check conn
if (!$conn) {
    die("Database Connection Failed: " . mysqli_connect_error());
}

// make db if not exist
$sql = "CREATE DATABASE IF NOT EXISTS $dbName";
if (!mysqli_query($conn, $sql)) {
    die("Error creating database: " . mysqli_error($conn));
}

// select db
if (!mysqli_select_db($conn, $dbName)) {
    die("Error selecting database: " . mysqli_error($conn));
}

mysqli_set_charset($conn, "utf8mb4");

// fallback incase error, grabbed from original database
$tables = [
    "users" => "CREATE TABLE IF NOT EXISTS users (
        user_id INT NOT NULL AUTO_INCREMENT,
     name VARCHAR(255) NOT NULL,
        email VARCHAR(255) NOT NULL UNIQUE,
   password_hashed VARCHAR(255) NOT NULL,
        phone VARCHAR(20),
        role ENUM('admin', 'staff', 'customer') DEFAULT 'customer',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (user_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",
    
    "menu_items" => "CREATE TABLE IF NOT EXISTS menu_items (
        menu_item_id INT NOT NULL AUTO_INCREMENT,
        name VARCHAR(255) NOT NULL,
        description TEXT,
        price DECIMAL(10,2) NOT NULL,
        category VARCHAR(50) NOT NULL,
        image_url VARCHAR(255),
        is_available BOOLEAN DEFAULT TRUE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (menu_item_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",
    
    "orders" => "CREATE TABLE IF NOT EXISTS orders (
        order_id INT NOT NULL AUTO_INCREMENT,
        user_id INT NOT NULL,
        order_type ENUM('pickup','delivery') NOT NULL,
        total_cost DECIMAL(10,2) NOT NULL,
        order_status ENUM('pending','preparing','ready','delivered','collected','cancelled') DEFAULT 'pending',
        payment_status ENUM('pending','paid','refunded') DEFAULT 'pending',
        delivery_method ENUM('pickup','delivery') DEFAULT 'pickup',
        delivery_address TEXT,
     delivery_fee DECIMAL(10,2) DEFAULT 0.00,
        notes TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (order_id),
        FOREIGN KEY (user_id) REFERENCES users(user_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",
    
    "order_items" => "CREATE TABLE IF NOT EXISTS order_items (
        order_item_id INT NOT NULL AUTO_INCREMENT,
        order_id INT NOT NULL,
        menu_item_id INT NOT NULL,

  quantity INT NOT NULL,
        price DECIMAL(10,2) NOT NULL,
        notes TEXT,
        PRIMARY KEY (order_item_id),
        FOREIGN KEY (order_id) REFERENCES orders(order_id),
        FOREIGN KEY (menu_item_id) REFERENCES menu_items(menu_item_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",
    

    "reservations" => "CREATE TABLE IF NOT EXISTS reservations (
        reservation_id INT NOT NULL AUTO_INCREMENT,
        user_id INT NOT NULL,
        reservation_date DATE NOT NULL,
        reservation_time TIME NOT NULL,
        num_guests INT NOT NULL,
        status ENUM('pending','booked','cancelled','completed') DEFAULT 'pending',
      
      
        special_requests TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (reservation_id),
        FOREIGN KEY (user_id) REFERENCES users(user_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci"
];

foreach ($tables as $table_name => $sql) {
    if (!mysqli_query($conn, $sql)) {
        error_log("Error creating $table_name table: " . mysqli_error($conn));
    }
}

?>