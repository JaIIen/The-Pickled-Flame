<?php
session_start();
require_once '../db_connect.php';

// check if user admin/staff
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    $_SESSION['error_message'] = "You don't have permission to access this area.";
    header('Location: ../login.php');
    exit;
}

// handle forms
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
     switch ($_POST['action']) {
            case 'create':
               $code = mysqli_real_escape_string($conn, $_POST['code']);
               $discount_type = mysqli_real_escape_string($conn, $_POST['discount_type']);
              $discount_value = floatval($_POST['discount_value']);
              $min_order_value = floatval($_POST['min_order_value']);
              $max_discount = floatval($_POST['max_discount']);
              $start_date = mysqli_real_escape_string($conn, $_POST['start_date']);
              $end_date = mysqli_real_escape_string($conn, $_POST['end_date']);
             $usage_limit = intval($_POST['usage_limit']);
             $is_active = isset($_POST['is_active']) ? 1 : 0;

                $sql = "INSERT INTO promo_codes (code, discount_type, discount_value, min_order_value, max_discount, start_date, end_date, usage_limit, is_active) 
                        VALUES ('$code', '$discount_type', $discount_value, $min_order_value, $max_discount, '$start_date', '$end_date', $usage_limit, $is_active)";
                
                if (mysqli_query($conn, $sql)) {
                    $_SESSION['success_message'] = "Promo code created successfully!";
             } else {
              $_SESSION['error_message'] = "Error creating promo code: " . mysqli_error($conn);
                }
              break;

           case 'update':
            $code_id = intval($_POST['code_id']);
                $code = mysqli_real_escape_string($conn, $_POST['code']);
               $discount_type = mysqli_real_escape_string($conn, $_POST['discount_type']);
                $discount_value = floatval($_POST['discount_value']);
               $min_order_value = floatval($_POST['min_order_value']);
                $max_discount = floatval($_POST['max_discount']);
               $start_date = mysqli_real_escape_string($conn, $_POST['start_date']);
               $end_date = mysqli_real_escape_string($conn, $_POST['end_date']);
                $usage_limit = intval($_POST['usage_limit']);
                $is_active = isset($_POST['is_active']) ? 1 : 0;

                $sql = "UPDATE promo_codes 
                        SET code = '$code', 
                             discount_type = '$discount_type', 
                            discount_value = $discount_value, 
                          min_order_value = $min_order_value, 
                          max_discount = $max_discount, 
                         start_date = '$start_date', 
                            end_date = '$end_date', 
                         usage_limit = $usage_limit, 
                            is_active = $is_active 
                        WHERE code_id = $code_id";
                
                if (mysqli_query($conn, $sql)) {
                         $_SESSION['success_message'] = "Promo code updated successfully!";
                } else {
                         $_SESSION['error_message'] = "Error updating promo code: " . mysqli_error($conn);
                }
             break;

            case 'delete':
          $code_id = intval($_POST['code_id']);
         $sql = "DELETE FROM promo_codes WHERE code_id = $code_id";
                
             if (mysqli_query($conn, $sql)) {
                    $_SESSION['success_message'] = "Promo code deleted successfully!";
            } else {
                $_SESSION['error_message'] = "Error deleting promo code: " . mysqli_error($conn);
              }
              break;
        }
        
     header('Location: promo_codes.php');
        exit;
    }
}

// get all promo codes
$sql = "SELECT * FROM promo_codes ORDER BY created_at DESC";
$result = mysqli_query($conn, $sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Promo Code Management - The Pickled Flame</title>
    <link rel="stylesheet" href="../styles.css">
    <link rel="stylesheet" href="admin-styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>
    <div class="promo-codes-container">
        <div class="dashboard-header">
            <h1>Promo Code Management</h1>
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
                <li><a href="menu.php">Menu Management</a></li>
              <li><a href="reservations.php">Reservations</a></li>
              <li><a href="promo_codes.php" class="active">Promo Codes</a></li>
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

    <div class="promo-codes-header">
            <button class="create-promo-btn" onclick="openCreateModal()">
            <i class="fas fa-plus"></i> Create New Promo Code
            </button>
        </div>

        <div class="promo-codes-list">
            <table class="promo-codes-table">
                <thead>
                    <tr>
                     <th>Code</th>
                        <th>Discount Type</th>
                      <th>Discount Value</th>
                    <th>Min Order</th>
                     <th>Max Discount</th>
                       <th>Start Date</th>
                    <th>End Date</th>
                    <th>Usage Limit</th>
                     <th>Times Used</th>
                       <th>Status</th>
                   <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($promo = mysqli_fetch_assoc($result)): ?>
                        <tr>
                        <td><?php echo htmlspecialchars($promo['code']); ?></td>
                          <td><?php echo ucfirst(htmlspecialchars($promo['discount_type'])); ?></td>
                        <td>
                                <?php 
                                if ($promo['discount_type'] === 'percentage') {
                                    echo $promo['discount_value'] . '%';
                            } else {
                                    echo '£' . number_format($promo['discount_value'], 2);
                                }
                                ?>
                            </td>
                        <td>£<?php echo number_format($promo['min_order_value'], 2); ?></td>
                        <td>£<?php echo number_format($promo['max_discount'], 2); ?></td>
                            <td><?php echo date('Y-m-d', strtotime($promo['start_date'])); ?></td>
                    <td><?php echo date('Y-m-d', strtotime($promo['end_date'])); ?></td>
                           <td><?php echo $promo['usage_limit']; ?></td>
                            <td><?php echo $promo['times_used']; ?></td>
                   <td>
                                <?php
                                $status = 'inactive';
                        if ($promo['is_active']) {
                              if (strtotime($promo['end_date']) < time()) {
                                        $status = 'expired';
                            } else {
                                        $status = 'active';
                                    }
                                }
                         ?>
                                <span class="status-badge status-<?php echo $status; ?>">
                        <?php echo ucfirst($status); ?>
                                </span>
                </td>
                            <td>
                                <button class="action-btn edit-btn" onclick="openEditModal(<?php echo htmlspecialchars(json_encode($promo)); ?>)">
                                    <i class="fas fa-edit"></i> Edit
                        </button>
                                <button class="action-btn delete-btn" onclick="deletePromoCode(<?php echo $promo['code_id']; ?>)">
                           <i class="fas fa-trash"></i> Delete
                      </button>
                     </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

        <!-- create modal-->
        <div id="createModal" class="modal">
            <div class="modal-content">
                <div class="modal-header">
                    <h2>Create New Promo Code</h2>
                    <button class="close-modal" onclick="closeModal('createModal')">&times;</button>
                </div>
                <form action="promo_codes.php" method="POST">
                    <input type="hidden" name="action" value="create">
                    <div class="form-group">
                 <label for="code">Promo Code:</label>
                        <input type="text" id="code" name="code" required>
                    </div>
                    <div class="form-group">
                        <label for="discount_type">Discount Type:</label>
                        <select id="discount_type" name="discount_type" required>
                         <option value="percentage">Percentage</option>
                    <option value="fixed">Fixed Amount</option>
                        </select>
                    </div>
                  <div class="form-group">
           <label for="discount_value">Discount Value:</label>
                        <input type="number" id="discount_value" name="discount_value" step="0.01" min="0" required>
               </div>
                    <div class="form-group">
                        <label for="min_order_value">Minimum Order Value (£):</label>
                <input type="number" id="min_order_value" name="min_order_value" step="0.01" min="0" required>
                    </div>
                    <div class="form-group">
                <label for="max_discount">Maximum Discount (£):</label>
                        <input type="number" id="max_discount" name="max_discount" step="0.01" min="0" required>
            </div>
                    <div class="form-group">
                        <label for="start_date">Start Date:</label>
              <input type="date" id="start_date" name="start_date" required>
                    </div>
             <div class="form-group">
             <label for="end_date">End Date:</label>
                        <input type="date" id="end_date" name="end_date" required>
                    </div>
                    <div class="form-group">
                        <label for="usage_limit">Usage Limit:</label>
                        <input type="number" id="usage_limit" name="usage_limit" min="1" required>
          </div>
                    <div class="form-group">
                        <label>
                            <input type="checkbox" name="is_active" checked>
                 Active
                        </label>
                    </div>
               <div class="form-actions">
           <button type="button" class="btn btn-secondary" onclick="closeModal('createModal')">Cancel</button>
                        <button type="submit" class="btn btn-primary">Create</button>
              </div>
                </form>
            </div>
        </div>

        <!--modal edit -->
        <div id="editModal" class="modal">
            <div class="modal-content">
                <div class="modal-header">
                    <h2>Edit Promo Code</h2>
            <button class="close-modal" onclick="closeModal('editModal')">&times;</button>
                </div>
                <form action="promo_codes.php" method="POST">
                    <input type="hidden" name="action" value="update">
              <input type="hidden" name="code_id" id="edit_code_id">
              <div class="form-group">
                        <label for="edit_code">Promo Code:</label>
                 <input type="text" id="edit_code" name="code" required>
                    </div>
                    <div class="form-group">
                <label for="edit_discount_type">Discount Type:</label>
                        <select id="edit_discount_type" name="discount_type" required>
                     <option value="percentage">Percentage</option>
                            <option value="fixed">Fixed Amount</option>
                        </select>
                    </div>
                    <div class="form-group">
                   <label for="edit_discount_value">Discount Value:</label>
                        <input type="number" id="edit_discount_value" name="discount_value" step="0.01" min="0" required>
                    </div>
            <div class="form-group">
                        <label for="edit_min_order_value">Minimum Order Value (£):</label>
                        <input type="number" id="edit_min_order_value" name="min_order_value" step="0.01" min="0" required>
                    </div>
                    <div class="form-group">
                <label for="edit_max_discount">Maximum Discount (£):</label>
                        <input type="number" id="edit_max_discount" name="max_discount" step="0.01" min="0" required>
             </div>
                    <div class="form-group">
                        <label for="edit_start_date">Start Date:</label>
                <input type="date" id="edit_start_date" name="start_date" required>
                    </div>
                    <div class="form-group">
                        <label for="edit_end_date">End Date:</label>
                        <input type="date" id="edit_end_date" name="end_date" required>
                    </div>
                    <div class="form-group">
                        <label for="edit_usage_limit">Usage Limit:</label>
                        <input type="number" id="edit_usage_limit" name="usage_limit" min="1" required>
             </div>
                    <div class="form-group">
                        <label>
                            <input type="checkbox" name="is_active" id="edit_is_active">
                        Active
                        </label>
             </div>
                    <div class="form-actions">
                        <button type="button" class="btn btn-secondary" onclick="closeModal('editModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Update</button>
                    </div>
                </form>
            </div>
        </div>

        <script>
            function openCreateModal() {
                document.getElementById('createModal').style.display = 'block';
            }

            function openEditModal(promo) {
              document.getElementById('edit_code_id').value = promo.code_id;
              document.getElementById('edit_code').value = promo.code;
              document.getElementById('edit_discount_type').value = promo.discount_type;
              document.getElementById('edit_discount_value').value = promo.discount_value;
            document.getElementById('edit_min_order_value').value = promo.min_order_value;
            document.getElementById('edit_max_discount').value = promo.max_discount;
            document.getElementById('edit_start_date').value = promo.start_date;
      document.getElementById('edit_end_date').value = promo.end_date;
            document.getElementById('edit_usage_limit').value = promo.usage_limit;
            document.getElementById('edit_is_active').checked = promo.is_active == 1;
            document.getElementById('editModal').style.display = 'block';
            }

     function closeModal(modalId) {
         document.getElementById(modalId).style.display = 'none';
     }

        function deletePromoCode(id) {
                if (confirm('Are you sure you want to delete this promo code?')) {
               const form = document.createElement('form');
                    form.method = 'POST';
                    form.action = 'promo_codes.php';
                    
                    const actionInput = document.createElement('input');
                    actionInput.type = 'hidden';
                    actionInput.name = 'action';
                    actionInput.value = 'delete';
              
               const idInput = document.createElement('input');
                    idInput.type = 'hidden';
                 idInput.name = 'code_id';
                    idInput.value = id;
                    
            form.appendChild(actionInput);
                    form.appendChild(idInput);
                    document.body.appendChild(form);
                    form.submit();
                }
            }

            // close modal when clicking outside
            window.onclick = function(event) {
         if (event.target.className === 'modal') {
                    event.target.style.display = 'none';
                }
            }
        </script>
    </div>
</body>
</html> 