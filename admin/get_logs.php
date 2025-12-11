
<?php
session_start();
require_once '../db_connect.php';
//for admin logs
// check if user staff or admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    echo json_encode(['error' => 'Unauthorised']);
    exit;
}

// get filter parameters
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-d', strtotime('-7 days'));
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');
$admin_filter = isset($_GET['admin']) ? intval($_GET['admin']) : 0;
$search_query = isset($_GET['search']) ? trim(mysqli_real_escape_string($conn, $_GET['search'])) : '';

// pge settings
$records_per_page = 20;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $records_per_page;

// sql query w/ filters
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

// get total records for pges
$total_records_sql = $sql;
$total_records = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM ($total_records_sql) as filtered"))['count'];
$total_pages = ceil($total_records / $records_per_page);

// ordering limit
$sql .= " ORDER BY al.created_at DESC LIMIT ? OFFSET ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "ii", $records_per_page, $offset);
mysqli_stmt_execute($stmt);
$logs = mysqli_stmt_get_result($stmt);
?>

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
                        <span class="user-role role-<?php echo $log['user_role']; ?>">
                            <?php echo ucfirst($log['user_role']); ?>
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