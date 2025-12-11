<?php
// THIS FILE IS JUST FOR DEBUGGING FOR TABLES IN DB
session_start();
include 'db_connect.php';

function tableExists($conn, $tableName) {
    $result = mysqli_query($conn, "SHOW TABLES LIKE '$tableName'");
    return mysqli_num_rows($result) > 0;
}

$isAdmin = isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
$isDevelopment = true; 

if (!$isAdmin && !$isDevelopment) {
    echo "Access denied";
    exit;
}

header('Content-Type: text/plain');
echo "Database Table Check Results:\n\n";

if (tableExists($conn, 'orders')) {
    echo "Orders table exists\n";
    
    $result = mysqli_query($conn, "DESCRIBE orders");
    if ($result) {
        $columns = [];
        while ($row = mysqli_fetch_assoc($result)) {
            $columns[] = $row['Field'];
        }
        
        echo "Columns in orders table: " . implode(", ", $columns) . "\n";
        
        $requiredColumns = ['order_id', 'user_id', 'order_type', 'total_cost', 'order_status', 
                           'payment_status', 'delivery_method', 'delivery_address', 'delivery_fee'];
        $missingColumns = array_diff($requiredColumns, $columns);
        
        if (empty($missingColumns)) {
            echo "all required columns exist in orders table\n";
        } else {
            echo "missing columns in orders table: " . implode(", ", $missingColumns) . "\n";
            echo "SQL to add missing columns:\n";
            foreach ($missingColumns as $column) {
                switch ($column) {
                    case 'order_id':
                        echo "ALTER TABLE orders ADD order_id INT NOT NULL AUTO_INCREMENT PRIMARY KEY;\n";
                   break;
                      case 'user_id':
                     echo "ALTER TABLE orders ADD user_id INT NOT NULL;\n";
                        break;
                    case 'order_type':
               echo "ALTER TABLE orders ADD order_type ENUM('pickup','delivery') NOT NULL;\n";
                        break;
                    case 'total_cost':
                        echo "ALTER TABLE orders ADD total_cost DECIMAL(10,2) NOT NULL;\n";
                break;
                    case 'order_status':
                        echo "ALTER TABLE orders ADD order_status ENUM('pending','preparing','ready','delivered','cancelled') DEFAULT 'pending';\n";
              break;
                    case 'payment_status':
                  echo "ALTER TABLE orders ADD payment_status ENUM('pending','paid','refunded') DEFAULT 'pending';\n";
                        break;
                    case 'delivery_method':
                 echo "ALTER TABLE orders ADD delivery_method ENUM('pickup','delivery') DEFAULT 'pickup';\n";
                        break;
             case 'delivery_address':
                        echo "ALTER TABLE orders ADD delivery_address TEXT DEFAULT NULL;\n";
                        break;
                 case 'delivery_fee':
                        echo "ALTER TABLE orders ADD delivery_fee DECIMAL(10,2) DEFAULT 0.00;\n";
                        break;
        }
            }
        }
    } else {
        echo "Could not get columns for orders table: " . mysqli_error($conn) . "\n";
    }
} else {
    echo "Orders table does not exist\n";
    echo "SQL to create orders table:\n";
    echo "CREATE TABLE orders (
  order_id int(11) NOT NULL AUTO_INCREMENT,
  user_id int(11) NOT NULL,
  order_type enum('pickup','delivery') NOT NULL,
  total_cost decimal(10,2) NOT NULL,
  order_status enum('pending','preparing','ready','delivered','cancelled') DEFAULT 'pending',
  payment_status enum('pending','paid','refunded') DEFAULT 'pending',
  created_at timestamp NOT NULL DEFAULT current_timestamp(),
  updated_at timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  fulfilled_at timestamp NULL DEFAULT NULL,
  delivery_method enum('pickup','delivery') DEFAULT 'pickup',
  delivery_address text DEFAULT NULL,
  delivery_fee decimal(10,2) DEFAULT 0.00,
  PRIMARY KEY (order_id),
  KEY user_id (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;\n";
}

echo "\n";

if (tableExists($conn, 'payments')) {
    echo "payments table exists\n";
    
    $result = mysqli_query($conn, "DESCRIBE payments");
    if ($result) {
        $columns = [];
        while ($row = mysqli_fetch_assoc($result)) {
            $columns[] = $row['Field'];
        }
        
        echo "Columns in payments table: " . implode(", ", $columns) . "\n";
        
        $requiredColumns = ['payment_id', 'order_id', 'user_id', 'payment_method', 
                           'payment_total', 'transaction_id', 'status', 'paid_at'];
        $missingColumns = array_diff($requiredColumns, $columns);
        
        if (empty($missingColumns)) {
            echo "all required columns exist in payments table\n";
        } else {
            echo "missing columns in payments table: " . implode(", ", $missingColumns) . "\n";
            echo "SQL to add missing columns:\n";
            foreach ($missingColumns as $column) {
                switch ($column) {
                    case 'payment_id':
                        echo "ALTER TABLE payments ADD payment_id INT NOT NULL AUTO_INCREMENT PRIMARY KEY;\n";
                        break;
                    case 'order_id':
                   echo "ALTER TABLE payments ADD order_id INT NOT NULL;\n";
                        break;
                    case 'user_id':
                        echo "ALTER TABLE payments ADD user_id INT NOT NULL;\n";
                 break;
                    case 'payment_method':
                        echo "ALTER TABLE payments ADD payment_method VARCHAR(50) NOT NULL;\n";
                        break;
         case 'payment_total':
                        echo "ALTER TABLE payments ADD payment_total DECIMAL(10,2) NOT NULL;\n";
                        break;
                    case 'transaction_id':
                   echo "ALTER TABLE payments ADD transaction_id VARCHAR(255) DEFAULT NULL;\n";
                        break;
                    case 'status':
                        echo "ALTER TABLE payments ADD status ENUM('pending','completed','failed') DEFAULT 'pending';\n";
       break;
                    case 'paid_at':
                        echo "ALTER TABLE payments ADD paid_at TIMESTAMP NULL DEFAULT NULL;\n";
              break;
                                      }
        }
        }
    } else {
        echo "could not get columns for payments table: " . mysqli_error($conn) . "\n";
    }
} else {
    echo "payments table does not exist\n";
    echo "SQL to create payments table:\n";
    echo "CREATE TABLE payments (
  payment_id int(11) NOT NULL AUTO_INCREMENT,
  order_id int(11) NOT NULL,
  user_id int(11) NOT NULL,
  payment_method varchar(50) NOT NULL,
  payment_total decimal(10,2) NOT NULL,
  transaction_id varchar(255) DEFAULT NULL,
  status enum('pending','completed','failed') DEFAULT 'pending',
  paid_at timestamp NULL DEFAULT NULL,
  PRIMARY KEY (payment_id),
  UNIQUE KEY transaction_id (transaction_id),
  KEY order_id (order_id),
  KEY user_id (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;\n";
}

echo "\n";
echo "Database connection test: ";
if ($conn) {
    echo "connected successfully to database\n";
} else {
    echo "failed to connect to database\n";
}


//close conn
if (isset($conn)) {
    mysqli_close($conn);
}
?> 