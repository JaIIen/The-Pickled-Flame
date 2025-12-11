<?php
function log_admin_action($conn, $admin_id, $action) {
    $sql = "INSERT INTO admin_logs (admin_id, action_taken) VALUES (?, ?)";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "is", $admin_id, $action);
    return mysqli_stmt_execute($stmt);
}
?> 