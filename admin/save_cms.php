<?php
require_once '../includes/admin_auth_check.php';
// PHP CMS save handler
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method.']);
    exit;
}

$page = isset($_POST['page']) ? $_POST['page'] : '';
if (empty($page)) {
    echo json_encode(['status' => 'error', 'message' => 'Page target identifier missing.']);
    exit;
}

$json_path = '../includes/cms_data.json';
if (!file_exists($json_path)) {
    echo json_encode(['status' => 'error', 'message' => 'Centralized CMS data file not found.']);
    exit;
}

$current_data = json_decode(file_get_contents($json_path), true);
if (!is_array($current_data)) {
    $current_data = [];
}

// Update all fields belonging to this page
if (isset($current_data[$page])) {
    foreach ($_POST as $key => $value) {
        if ($key !== 'page') {
            $current_data[$page][$key] = $value;
        }
    }
} else {
    $current_data[$page] = [];
    foreach ($_POST as $key => $value) {
        if ($key !== 'page') {
            $current_data[$page][$key] = $value;
        }
    }
}

// Write back
$result = file_put_contents($json_path, json_encode($current_data, JSON_PRETTY_PRINT));

if ($result !== false) {
    echo json_encode(['status' => 'success', 'message' => 'CMS variables successfully deployed to front-end page!']);
} else {
    echo json_encode(['status' => 'error', 'message' => 'Failed to write variables to storage file. Check permissions.']);
}
exit;
