<?php
require_once __DIR__ . '/db_connect.php';

if (!isset($_SESSION['staff_id'])) {
    $is_ajax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') 
               || (strpos(basename($_SERVER['PHP_SELF']), 'save_') === 0);
    
    if ($is_ajax) {
        header('Content-Type: application/json');
        echo json_encode(['status' => 'error', 'message' => 'Unauthorized access. Please log in.']);
    } else {
        header("Location: ../login.php");
    }
    exit;
}

if (isset($pdo) && $pdo !== null) {
    $stmt = $pdo->prepare("SELECT * FROM staff WHERE id = ?");
    $stmt->execute([$_SESSION['staff_id']]);
    $current_staff = $stmt->fetch();

    if (!$current_staff || $current_staff['status'] !== 'Active') {
        session_destroy();
        
        $is_ajax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') 
                   || (strpos(basename($_SERVER['PHP_SELF']), 'save_') === 0);
                   
        if ($is_ajax) {
            header('Content-Type: application/json');
            echo json_encode(['status' => 'error', 'message' => 'Session expired or staff suspended.']);
        } else {
            header("Location: ../login.php");
        }
        exit;
    }
}
?>
