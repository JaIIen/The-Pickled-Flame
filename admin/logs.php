<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require_once '../db_connect.php';

// check if user admin/staff
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    $_SESSION['error_message'] = "You don't have permission to access this area.";
    header('Location: ../login.php');
    exit;
}

// get filter parameters
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-d', strtotime('-7 days'));
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');
$admin_filter = isset($_GET['admin']) ? intval($_GET['admin']) : 0;
$search_query = isset($_GET['search']) ? trim(mysqli_real_escape_string($conn, $_GET['search'])) : '';

// pges
$records_per_page = 20;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $records_per_page;

// sql query build
$sql = "SELECT al.*, u.name as admin_name, u.role 
        FROM admin_logs al 
        LEFT JOIN users u ON al.admin_id = u.user_id 
        WHERE 1=1";

if ($start_date && $end_date) {
         $sql .= " AND DATE(al.created_at) BETWEEN '" . mysqli_real_escape_string($conn, $start_date) . "' 
              AND '" . mysqli_real_escape_string($conn, $end_date) . "'";
}
if ($admin_filter) {
       $sql .= " AND al.admin_id = " . $admin_filter;
}
if ($search_query) {
    $search_terms = explode(' ', $search_query);
 $search_conditions = [];
            foreach ($search_terms as $term) {
                if (!empty($term)) {
                    $search_conditions[] = "al.action_taken LIKE '%" . $term . "%'";
                }
    }
     if (!empty($search_conditions)) {
     $sql .= " AND (" . implode(' OR ', $search_conditions) . ")";
    }
}

// get records fpr pges
$total_records_sql = $sql;
$total_records = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM ($total_records_sql) as filtered"))['count'];
$total_pages = ceil($total_records / $records_per_page);

// order limit
$sql .= " ORDER BY al.created_at DESC LIMIT ? OFFSET ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "ii", $records_per_page, $offset);
mysqli_stmt_execute($stmt);
$logs = mysqli_stmt_get_result($stmt);

// get all admins and staff for dropdown filter
$users_sql = "SELECT DISTINCT u.user_id, u.name, u.role 
      FROM admin_logs al 
     JOIN users u ON al.admin_id = u.user_id 
      ORDER BY u.role DESC, u.name";
$users_result = mysqli_query($conn, $users_sql);
    $users = [];
while ($user = mysqli_fetch_assoc($users_result)) {
    $users[] = $user;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Logs - The Pickled Flame</title>
<link rel="stylesheet" href="../styles.css">
<link rel="stylesheet" href="admin-styles.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>
    <div class="logs-container">
        <div class="dashboard-header">
            <h1>Admin Logs</h1>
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
                <li><a href="promo_codes.php">Promo Codes</a></li>
                <li><a href="reports.php">Reports</a></li>
                <li><a href="logs.php" class="active">Admin Logs</a></li>
            </ul>
        </nav>

        <div class="filters">
            <div class="filter-group">
                <label>Date Range:</label>
                <div class="date-range">
                    <input type="date" id="start_date" name="start_date" 
                           value="<?php echo $start_date; ?>" onchange="applyFilters()">
                    <span>to</span>
                    <input type="date" id="end_date" name="end_date" 
                           value="<?php echo $end_date; ?>" onchange="applyFilters()">
                </div>
            </div>
            <div class="filter-group">
                <label for="admin_filter">User:</label>
                <select id="admin_filter" name="admin" onchange="applyFilters()">
                    <option value="0">All Users</option>
                    <?php foreach ($users as $user): ?>
                        <option value="<?php echo $user['user_id']; ?>" 
              <?php echo $admin_filter === $user['user_id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($user['name']); ?> 
                            (<?php echo ucfirst($user['role']); ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
                    </div>
            <div class="filter-group">
                <label for="search_filter">Search:</label>
                <input type="search" id="search_filter" name="search" 
                     value="<?php echo htmlspecialchars($search_query); ?>" 
                 placeholder="Search actions..."
                oninput="handleSearch()">
                    </div>
        </div>

<div id="loading">
    <i class="fas fa-spinner fa-spin"></i> Loading...
  </div>

 <div id="logs-content">
            <div class="table-container">
         <table class="logs-table">
         <thead>
                        <tr>
                     <th>User</th>
                      <th>Action</th>
                     <th>Timestamp</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($log = mysqli_fetch_assoc($logs)): ?>
                            <tr>
                                <td>
                              <?php echo htmlspecialchars($log['admin_name']); ?>
                              <span class="user-role role-<?php echo $log['role']; ?>">
                           <?php echo ucfirst($log['role']); ?>
                              </span>
                                </td>
                                <td><?php 
                                    if ($search_query) {
                               echo preg_replace(
                                  '/(' . preg_quote($search_query, '/') . ')/i',
                                  '<span class="search-highlight">$1</span>',
                                   htmlspecialchars($log['action_taken'])
                                        );
                                    } else {
                             echo htmlspecialchars($log['action_taken']);
                                    }
                 ?></td>
                <td><?php echo date('F j, Y g:i A', strtotime($log['created_at'])); ?></td>
             </tr>
             <?php endwhile; ?>
                    </tbody>
                </table>

                <?php if ($total_pages > 1): ?>
                    <div class="pagination">
                        <?php if ($page > 1): ?>
                            <a href="#" onclick="changePage(<?php echo $page - 1; ?>)">&laquo; Previous</a>
                        <?php endif; ?>
                        
                        <span class="page-info">Page <?php echo $page; ?> of <?php echo $total_pages; ?></span>
                        
                        <?php if ($page < $total_pages): ?>
                            <a href="#" onclick="changePage(<?php echo $page + 1; ?>)">Next &raquo;</a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        let searchTimeout;
        
        function handleSearch() {
            const searchInput = document.getElementById('search_filter');
            
            // clear any timeout
            if (searchTimeout) {
                clearTimeout(searchTimeout);
            }
            
            // loading indicator
            document.getElementById('loading').style.display = 'block';
            
            // timeout for search input
            searchTimeout = setTimeout(() => {
                fetchLogs(1); // reset to first page on new search
            }, 500); // increased time to 500ms
        }
        
        function applyFilters() {
            fetchLogs(1); // reset to first page when filters change
        }
        
        function changePage(newPage) {
            fetchLogs(newPage);
        }
        
        function fetchLogs(page) {
        const startDate = document.getElementById('start_date').value;
         const endDate = document.getElementById('end_date').value;
           const admin = document.getElementById('admin_filter').value;
         const search = document.getElementById('search_filter').value.trim();
            
            document.getElementById('loading').style.display = 'block';
            
            // fetch  logs
            fetch(`get_logs.php?page=${page}&start_date=${startDate}&end_date=${endDate}&admin=${admin}&search=${encodeURIComponent(search)}`)
              .then(response => response.text())
              .then(html => {
                     document.getElementById('logs-content').innerHTML = html;
                    document.getElementById('loading').style.display = 'none';
                })
                  .catch(error => {
                    console.error('Error:', error);
                   document.getElementById('loading').style.display = 'none';
                });
        }
    </script>
</body>
</html> 