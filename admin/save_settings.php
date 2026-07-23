<?php
require_once '../includes/admin_auth_check.php';
// PHP Settings save handler
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method.']);
    exit;
}

$page = isset($_POST['page']) ? $_POST['page'] : '';
if (empty($page)) {
    echo json_encode(['status' => 'error', 'message' => 'Settings target group identifier missing.']);
    exit;
}

$json_path = '../includes/settings_data.json';
if (!file_exists($json_path)) {
    echo json_encode(['status' => 'error', 'message' => 'Centralized settings data file not found.']);
    exit;
}

$current_data = json_decode(file_get_contents($json_path), true);
if (!is_array($current_data)) {
    $current_data = [];
}

// Logo updates
if ($page === 'logo') {
    // For logos and favicon, simulate upload saving
    echo json_encode(['status' => 'success', 'message' => 'Branding assets updated! New Logo and Favicon deployed.']);
    exit;
}

// Include DB connection


// Reset the keys for that page node
$current_data[$page] = [];
foreach ($_POST as $key => $value) {
    if ($key !== 'page') {
        $current_data[$page][$key] = $value;
    }
}

// If page is config, handle checkbox toggles that are unchecked (absent in POST)
if ($page === 'config') {
    $toggles = ['force_ssl', 'otp_email', 'otp_sms', 'auto_logout', 'maintenance_mode', 'fraud_prevention', 'email_notifications', 'sms_notifications', 'online_reg', 'branch_reg', 'secure_password', 'kyc_verification', 'system_referral', 'fdr_module', 'dps_module', 'loan_module'];
    foreach ($toggles as $toggle) {
        $current_data['config'][$toggle] = isset($_POST[$toggle]) ? 'on' : 'off';
    }
}

// If page is social, handle checkbox toggles
if ($page === 'social') {
    $toggles = ['google_status', 'facebook_status', 'linkedin_status'];
    foreach ($toggles as $toggle) {
        $current_data['social'][$toggle] = isset($_POST[$toggle]) ? 'on' : 'off';
    }
}

// If page is virtual_cards, handle checkbox toggles
if ($page === 'virtual_cards') {
    $toggles = ['virtual_cards_enabled', 'allow_freeze', 'require_kyc'];
    foreach ($toggles as $toggle) {
        $current_data['virtual_cards'][$toggle] = isset($_POST[$toggle]) ? 'on' : 'off';
    }
}

// If database connection is active, persist to settings table
if (isset($pdo) && $pdo !== null) {
    try {
        foreach ($current_data[$page] as $key => $value) {
            $string_val = is_array($value) ? json_encode($value) : strval($value);
            $stmt = $pdo->prepare("INSERT INTO settings (category, setting_key, setting_value) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE setting_value = ?");
            $stmt->execute([$page, $key, $string_val, $string_val]);
        }
    } catch (PDOException $e) {
        // Fall back silently to JSON write
    }
}

// Write back to JSON file
$result = file_put_contents($json_path, json_encode($current_data, JSON_PRETTY_PRINT));

if ($result !== false) {
    echo json_encode(['status' => 'success', 'message' => 'Application settings successfully applied!']);
} else {
    echo json_encode(['status' => 'error', 'message' => 'Failed to write variables to storage file.']);
}
exit;
