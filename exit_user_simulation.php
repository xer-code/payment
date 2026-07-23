<?php
require_once 'includes/db_connect.php';

if (isset($_SESSION['is_user_simulation']) && $_SESSION['is_user_simulation'] === true) {
    // Retrieve the staff ID to log back in as admin
    $staff_id = $_SESSION['simulating_staff_id'] ?? null;
    
    // Clear simulation flags
    unset($_SESSION['user_id']);
    unset($_SESSION['is_user_simulation']);
    unset($_SESSION['simulating_staff_id']);
    
    if ($staff_id) {
        $_SESSION['staff_id'] = $staff_id;
        header("Location: admin/users.php");
    } else {
        header("Location: login.php");
    }
} else {
    header("Location: login.php");
}
exit;
?>
