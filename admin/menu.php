<?php
session_start();
require_once '../db_connect.php';
require_once 'admin_functions.php';

// check if user is admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
 $_SESSION['error_message'] = "You don't have permission to access this area.";
    header('Location: ../login.php');
    exit;
}

// handling form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        // debug log
        error_log("POST data received: " . print_r($_POST, true));
        
        switch ($_POST['action']) {
            case 'add':
             $name = mysqli_real_escape_string($conn, $_POST['name']);
             $description = mysqli_real_escape_string($conn, $_POST['description']);
         $price = floatval($_POST['price']);
             $category = mysqli_real_escape_string($conn, $_POST['category']);
             $is_available = isset($_POST['is_available']) ? 1 : 0;
             $is_vegetarian = isset($_POST['is_vegetarian']) ? 1 : 0;
             $is_vegan = isset($_POST['is_vegan']) ? 1 : 0;
            $is_alcoholic = isset($_POST['is_alcoholic']) ? 1 : 0;
                $image_url = mysqli_real_escape_string($conn, $_POST['image_url']);
                
                // debug logs
                error_log("Processed data for insert: " . print_r([
                    'name' => $name,
                 'description' => $description,
                 'price' => $price,
             'category' => $category,
                 'is_available' => $is_available,
                 'is_vegetarian' => $is_vegetarian,
                'is_vegan' => $is_vegan,
                    'is_alcoholic' => $is_alcoholic,
        'image_url' => $image_url
         ], true));
                
                $sql = "INSERT INTO menu_items (name, description, price, category, is_available, is_vegetarian, is_vegan, is_alcoholic, image_url) 
                                                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
                 $stmt = mysqli_prepare($conn, $sql);
                
                if (!$stmt) {
                  error_log("Prepare failed: " . mysqli_error($conn));
                 $_SESSION['error_message'] = "Error preparing statement: " . mysqli_error($conn);
                } else {
                    mysqli_stmt_bind_param($stmt, "ssdsiiiss", $name, $description, $price, $category, $is_available, 
                                         $is_vegetarian, $is_vegan, $is_alcoholic, $image_url);
                    
                    if (mysqli_stmt_execute($stmt)) {
                     $item_id = mysqli_insert_id($conn);
                    log_admin_action($conn, $_SESSION['user_id'], "Added new menu item: " . $name);
                        $_SESSION['success_message'] = "Menu item added successfully.";
                    } else {
                  error_log("Execute failed: " . mysqli_stmt_error($stmt));
                        $_SESSION['error_message'] = "Error adding menu item: " . mysqli_stmt_error($stmt);
                    }
                }
                break;

            case 'update':
                $item_id = intval($_POST['item_id']);
                  $name = mysqli_real_escape_string($conn, $_POST['name']);
                  $description = mysqli_real_escape_string($conn, $_POST['description']);
                $price = floatval($_POST['price']);
                      $category = mysqli_real_escape_string($conn, $_POST['category']);
                  $is_available = isset($_POST['is_available']) ? 1 : 0;
                $is_vegetarian = isset($_POST['is_vegetarian']) ? 1 : 0;
                $is_vegan = isset($_POST['is_vegan']) ? 1 : 0;
                  $is_alcoholic = isset($_POST['is_alcoholic']) ? 1 : 0;
                $image_url = mysqli_real_escape_string($conn, $_POST['image_url']);

                // get current item details (for comparison)
                $get_current_sql = "SELECT * FROM menu_items WHERE item_id = ?";
                    $get_current_stmt = mysqli_prepare($conn, $get_current_sql);
                mysqli_stmt_bind_param($get_current_stmt, "i", $item_id);
              mysqli_stmt_execute($get_current_stmt);
             $current_item = mysqli_fetch_assoc(mysqli_stmt_get_result($get_current_stmt));
                
                $sql = "UPDATE menu_items 
                        SET name = ?, description = ?, price = ?, category = ?, is_available = ?, 
                            is_vegetarian = ?, is_vegan = ?, is_alcoholic = ?, image_url = ? 
                        WHERE item_id = ?";
                 $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, "ssdsiiissi", $name, $description, $price, $category, $is_available, 
                                     $is_vegetarian, $is_vegan, $is_alcoholic, $image_url, $item_id);
                
                if (mysqli_stmt_execute($stmt)) {
                    // log changes
                    $changes = [];
                    
                     if ($current_item['name'] !== $name) {
                        $changes[] = "name from '{$current_item['name']}' to '{$name}'";
                    }
             if ($current_item['description'] !== $description) {
                        $changes[] = "description";
                    }
             if ($current_item['price'] != $price) {
                        $changes[] = "price from £{$current_item['price']} to £{$price}";
                    }
                 if ($current_item['category'] !== $category) {
                 $changes[] = "category from '{$current_item['category']}' to '{$category}'";
                    }
                 if ($current_item['is_available'] != $is_available) {
                        $changes[] = "availability to " . ($is_available ? "available" : "unavailable");
                    }
                 if ($current_item['is_vegetarian'] != $is_vegetarian) {
                        $changes[] = "vegetarian status to " . ($is_vegetarian ? "vegetarian" : "non-vegetarian");
                 }
                    if ($current_item['is_vegan'] != $is_vegan) {
                  $changes[] = "vegan status to " . ($is_vegan ? "vegan" : "non-vegan");
                    }
                 if ($current_item['is_alcoholic'] != $is_alcoholic) {
                     $changes[] = "alcoholic status to " . ($is_alcoholic ? "alcoholic" : "non-alcoholic");
                    }
                 if ($current_item['image_url'] !== $image_url) {
                        $changes[] = "image";
                }

                 if (!empty($changes)) {
                        log_admin_action($conn, $_SESSION['user_id'], 
                            "Updated menu item '{$name}': Changed " . implode(", ", $changes));
                    }
                   
                  $_SESSION['success_message'] = "Menu item updated successfully.";
                } else {
                    $_SESSION['error_message'] = "Error updating menu item.";
                }
                break;

     case 'delete':
             $item_id = intval($_POST['item_id']);
                
                // Get item name before deletion for logging
                $get_name_sql = "SELECT name FROM menu_items WHERE item_id = ?";
              $get_name_stmt = mysqli_prepare($conn, $get_name_sql);
             mysqli_stmt_bind_param($get_name_stmt, "i", $item_id);
             mysqli_stmt_execute($get_name_stmt);
                $item_name = mysqli_fetch_assoc(mysqli_stmt_get_result($get_name_stmt))['name'];
                
                // Check if the item is used in any orders
             $check_sql = "SELECT COUNT(*) as count FROM order_items WHERE item_id = ?";
                $check_stmt = mysqli_prepare($conn, $check_sql);
             mysqli_stmt_bind_param($check_stmt, "i", $item_id);
             mysqli_stmt_execute($check_stmt);
                 $result = mysqli_stmt_get_result($check_stmt);
                $count = mysqli_fetch_assoc($result)['count'];
                
                if ($count > 0) {
                    $_SESSION['error_message'] = "Cannot delete item as it is referenced in orders. Consider marking it as unavailable instead.";
                } else {
                    $sql = "DELETE FROM menu_items WHERE item_id = ?";
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, "i", $item_id);
                    
                    if (mysqli_stmt_execute($stmt)) {
                        log_admin_action($conn, $_SESSION['user_id'], "Deleted menu item: " . $item_name);
                    $_SESSION['success_message'] = "Menu item deleted successfully.";
                    } else {
                       $_SESSION['error_message'] = "Error deleting menu item.";
                    }
                }
              break;
        }
        
        header('Location: menu.php');
        exit;
    }
}

// get filter parameters
$category_filter = isset($_GET['category']) ? $_GET['category'] : '';

// get all menu items inc filter
$sql = "SELECT * FROM menu_items";
if ($category_filter) {
    $sql .= " WHERE category = '" . mysqli_real_escape_string($conn, $category_filter) . "'";
}
$sql .= " ORDER BY category, name";
$result = mysqli_query($conn, $sql);

// get categories
$categories_sql = "SELECT DISTINCT category FROM menu_items ORDER BY category";
$categories_result = mysqli_query($conn, $categories_sql);
$categories = [];
while ($row = mysqli_fetch_assoc($categories_result)) {
    $categories[] = $row['category'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Menu Management - The Pickled Flame</title>
    <link rel="stylesheet" href="../styles.css">
    <link rel="stylesheet" href="admin-styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>
    <div class="menu-container">
        <div class="dashboard-header">
            <h1>Menu Management</h1>
            <div class="user-menu">
                <div class="user-info">
                    <i class="fas fa-user-circle"></i>
                    <span><?php echo htmlspecialchars($_SESSION['user_name']); ?></span>
                </div>
                <a href="../logout.php" class="btn btn-primary">Logout</a>
            </div>
        </div>

        <nav class="dashboard-nav">
            <ul>
                <li><a href="dashboard.php">Overview</a></li>
            <li><a href="orders.php">Orders</a></li>
                <li><a href="menu.php" class="active">Menu Management</a></li>
               <li><a href="reservations.php">Reservations</a></li>
              <li><a href="promo_codes.php">Promo Codes</a></li>
              <li><a href="reports.php">Reports</a></li>
              <li><a href="logs.php">Admin Logs</a></li>
            </ul>
        </nav>

        <?php if (isset($_SESSION['success_message'])): ?>
            <div class="message success">
                <?php 
              echo $_SESSION['success_message'];
              unset($_SESSION['success_message']);
                ?>
            </div>
        <?php endif; ?>

        <?php if (isset($_SESSION['error_message'])): ?>
            <div class="message error">
            <?php 
           echo $_SESSION['error_message'];
           unset($_SESSION['error_message']);
                ?>
            </div>
        <?php endif; ?>

        <button class="btn btn-primary" onclick="showAddItemForm()">Add New Item</button>

        <div class="filters" style="margin: 20px 0;">
            <select id="category_filter" onchange="filterMenu()">
             <option value="">All Categories</option>
                <?php foreach ($categories as $category): ?>
                <option value="<?php echo htmlspecialchars($category); ?>" 
                       <?php echo $category_filter === $category ? 'selected' : ''; ?>>
                       <?php echo htmlspecialchars($category); ?>
                    </option>
                <?php endforeach; ?>
            </select>
  </div>

        <div class="menu-grid">
            <?php while ($item = mysqli_fetch_assoc($result)): ?>
                <div class="menu-item">
                    <h3><?php echo htmlspecialchars($item['name']); ?></h3>
                  <p class="description"><?php echo htmlspecialchars($item['description']); ?></p>
            <p class="price">£<?php echo number_format($item['price'], 2); ?></p>
                  <p class="category"><?php echo htmlspecialchars($item['category']); ?></p>
                  <p class="availability <?php echo $item['is_available'] ? 'available' : 'unavailable'; ?>">
              <?php echo $item['is_available'] ? 'Available' : 'Unavailable'; ?>
                    </p>
         <div class="actions">
                        <button class="btn btn-primary" onclick="showEditItemForm(<?php 
                            echo htmlspecialchars(json_encode([
                            'id' => $item['item_id'],
                                'name' => $item['name'],
                            'description' => $item['description'],
                                'price' => $item['price'],
                              'category' => $item['category'],
                                'is_available' => $item['is_available'],
                              'is_vegetarian' => $item['is_vegetarian'],
                                'is_vegan' => $item['is_vegan'],
                                'is_alcoholic' => $item['is_alcoholic'],
                                'image_url' => $item['image_url']
                            ])); 
                        ?>)">Edit</button>
                        <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this item?')">
                            <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="item_id" value="<?php echo $item['item_id']; ?>">
                            <button type="submit" class="btn btn-danger">Delete</button>
                        </form>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
    </div>

    <!-- item modal -->
    <div id="addItemModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="hideAddItemForm()">&times;</span>
            <h2>Add New Menu Item</h2>
            <form method="POST" class="add-item-form">
                <input type="hidden" name="action" value="add">
                <div class="form-group">
                    <label for="name">Name</label>
                 <input type="text" id="name" name="name" required>
                </div>
                <div class="form-group">
                    <label for="description">Description</label>
                    <textarea id="description" name="description" required></textarea>
                </div>
                <div class="form-group">
                    <label for="price">Price (£)</label>
                  <input type="number" id="price" name="price" step="0.01" min="0" required>
                </div>
                <div class="form-group">
                    <label for="category">Category</label>
                   <select id="category" name="category" required>
                        <?php foreach ($categories as $category): ?>
                           <option value="<?php echo htmlspecialchars($category); ?>">
                                <?php echo htmlspecialchars($category); ?>
                          </option>
                        <?php endforeach; ?>
                      <option value="new">+ Add New Category</option>
                    </select>
             </div>
                <div id="newCategoryGroup" class="form-group" style="display: none;">
                    <label for="newCategory">New Category Name</label>
                    <input type="text" id="newCategory" name="newCategory">
                </div>
              <div class="form-group">
                    <label>
                        <input type="checkbox" name="is_available" checked>
                        Available
                  </label>
                </div>
                <div class="form-group">
                   <label>
                        <input type="checkbox" name="is_vegetarian">
                        Vegetarian
                    </label>
                </div>
                <div class="form-group">
                  <label>
                        <input type="checkbox" name="is_vegan">
                        Vegan
                 </label>
                </div>
                <div class="form-group">
                    <label>
                        <input type="checkbox" name="is_alcoholic">
                        Alcoholic
                    </label>
             </div>
                <div class="form-group">
                 <label for="image_url">Image Path</label>
                 <input type="text" id="image_url" name="image_url" placeholder="images/menu/item-name.jpg">
            </div>
               <button type="submit" class="btn btn-primary">Add Item</button>
         </form>
        </div>
    </div>

    <!-- edit item modal -->
    <div id="editItemModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="hideEditItemForm()">&times;</span>
            <h2>Edit Menu Item</h2>
            <form method="POST" class="add-item-form">
             <input type="hidden" name="action" value="update">
                <input type="hidden" name="item_id" id="edit_item_id">
              <div class="form-group">
                    <label for="edit_name">Name</label>
                    <input type="text" id="edit_name" name="name" required>
                </div>
                <div class="form-group">
                    <label for="edit_description">Description</label>
                    <textarea id="edit_description" name="description" required></textarea>
                </div>
                <div class="form-group">
                    <label for="edit_price">Price (£)</label>
                    <input type="number" id="edit_price" name="price" step="0.01" min="0" required>
                </div>
              <div class="form-group">
                    <label for="edit_category">Category</label>
                    <select id="edit_category" name="category" required>
                        <?php foreach ($categories as $category): ?>
                 <option value="<?php echo htmlspecialchars($category); ?>">
                                <?php echo htmlspecialchars($category); ?>
                            </option>
                        <?php endforeach; ?>
                        <option value="new">+ Add New Category</option>
                    </select>
          </div>
                <div id="editNewCategoryGroup" class="form-group" style="display: none;">
                    <label for="editNewCategory">New Category Name</label>
              <input type="text" id="editNewCategory" name="newCategory">
                </div>
                <div class="form-group">
                    <label>
                        <input type="checkbox" name="is_available" id="edit_is_available">
                        Available
                </label>
                </div>
                <div class="form-group">
               <label>
                        <input type="checkbox" name="is_vegetarian" id="edit_is_vegetarian">
                        Vegetarian
              </label>
                </div>
                <div class="form-group">
                    <label>
                        <input type="checkbox" name="is_vegan" id="edit_is_vegan">
                        Vegan
                    </label>
                </div>
                <div class="form-group">
                    <label>
                  <input type="checkbox" name="is_alcoholic" id="edit_is_alcoholic">
                        Alcoholic
                    </label>
                </div>
                <div class="form-group">
                    <label for="edit_image_url">Image Path</label>
               <input type="text" id="edit_image_url" name="image_url" placeholder="images/menu/item-name.jpg">
                </div>
                <button type="submit" class="btn btn-primary">Update Item</button>
            </form>
        </div>
    </div>

    <script>
        function showAddItemForm() {
            document.getElementById('addItemModal').style.display = 'block';
 }

        function hideAddItemForm() {
          document.getElementById('addItemModal').style.display = 'none';
      }

        function showEditItemForm(item) {
            document.getElementById('edit_item_id').value = item.id;
         document.getElementById('edit_name').value = item.name;
             document.getElementById('edit_description').value = item.description;
      document.getElementById('edit_price').value = item.price;
             document.getElementById('edit_category').value = item.category;
     document.getElementById('edit_is_available').checked = item.is_available;
         document.getElementById('edit_is_vegetarian').checked = item.is_vegetarian;
              document.getElementById('edit_is_vegan').checked = item.is_vegan;
    document.getElementById('edit_is_alcoholic').checked = item.is_alcoholic;
            document.getElementById('edit_image_url').value = item.image_url;
                  document.getElementById('editItemModal').style.display = 'block';
        }

        function hideEditItemForm() {
       document.getElementById('editItemModal').style.display = 'none';
        }

        // handle new category 
        document.getElementById('category').addEventListener('change', function() {
            document.getElementById('newCategoryGroup').style.display = 
         this.value === 'new' ? 'block' : 'none';
        });

        document.getElementById('edit_category').addEventListener('change', function() {
          document.getElementById('editNewCategoryGroup').style.display = 
         this.value === 'new' ? 'block' : 'none';
        });

        // close modals when clicking outside
        window.onclick = function(event) {
            if (event.target.className === 'modal') {
                event.target.style.display = 'none';
            }
        }

        function filterMenu() {
        const category = document.getElementById('category_filter').value;
        window.location.href = `menu.php?category=${encodeURIComponent(category)}`;
        }
    </script>
</body>
</html> 