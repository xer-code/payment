<?php
require_once '../includes/admin_auth_check.php';
header('Content-Type: application/json');

if (!isset($pdo) || $pdo === null) {
    echo json_encode(['status' => 'error', 'message' => 'Database connection unavailable.']);
    exit;
}

$action = $_POST['action'] ?? $_GET['action'] ?? '';

// 1. Get card details (GET)
if ($action === 'get_card' && $_SERVER['REQUEST_METHOD'] === 'GET') {
    $id = intval($_GET['id'] ?? 0);
    if ($id <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid card ID.']);
        exit;
    }
    try {
        $stmt = $pdo->prepare(
            "SELECT c.*, CONCAT(u.first_name,' ',u.last_name) AS user_name, u.email, u.account_number
             FROM virtual_cards c
             JOIN users u ON u.id = c.user_id
             WHERE c.id = ?"
        );
        $stmt->execute([$id]);
        $card = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$card) {
            echo json_encode(['status' => 'error', 'message' => 'Card not found.']);
            exit;
        }
        echo json_encode(['status' => 'success', 'card' => $card]);
    } catch (PDOException $e) {
        echo json_encode(['status' => 'error', 'message' => 'Failed to retrieve card: ' . $e->getMessage()]);
    }
    exit;
}

// 2. Activate card (POST)
if ($action === 'activate' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = intval($_POST['card_id'] ?? 0);
    if ($id <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid card ID.']);
        exit;
    }
    try {
        $stmt = $pdo->prepare("UPDATE virtual_cards SET status = 'Active' WHERE id = ?");
        $stmt->execute([$id]);
        echo json_encode(['status' => 'success', 'message' => 'Card has been activated successfully.']);
    } catch (PDOException $e) {
        echo json_encode(['status' => 'error', 'message' => 'Failed to activate card: ' . $e->getMessage()]);
    }
    exit;
}

// 3. Deactivate card (POST)
if ($action === 'deactivate' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = intval($_POST['card_id'] ?? 0);
    if ($id <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid card ID.']);
        exit;
    }
    try {
        $stmt = $pdo->prepare("UPDATE virtual_cards SET status = 'Inactive' WHERE id = ?");
        $stmt->execute([$id]);
        echo json_encode(['status' => 'success', 'message' => 'Card has been deactivated successfully.']);
    } catch (PDOException $e) {
        echo json_encode(['status' => 'error', 'message' => 'Failed to deactivate card: ' . $e->getMessage()]);
    }
    exit;
}

// 4. Freeze card (POST)
if ($action === 'freeze' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = intval($_POST['card_id'] ?? 0);
    if ($id <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid card ID.']);
        exit;
    }
    try {
        $stmt = $pdo->prepare("UPDATE virtual_cards SET status = 'Frozen' WHERE id = ?");
        $stmt->execute([$id]);
        echo json_encode(['status' => 'success', 'message' => 'Card has been frozen.']);
    } catch (PDOException $e) {
        echo json_encode(['status' => 'error', 'message' => 'Failed to freeze card: ' . $e->getMessage()]);
    }
    exit;
}

// 5. Issue card for a user (POST) — called from admin issuing panel
if ($action === 'issue_card' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id      = intval($_POST['user_id'] ?? 0);
    $card_type    = in_array($_POST['card_type'] ?? '', ['Visa', 'Mastercard']) ? $_POST['card_type'] : 'Visa';
    $monthly_limit = floatval($_POST['monthly_limit'] ?? 0);
    $card_name    = trim($_POST['card_name'] ?? '');

    if ($user_id <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid user target.']);
        exit;
    }

    // Read card config for issue fee etc.
    $json_path = '../includes/settings_data.json';
    $settings = file_exists($json_path) ? (json_decode(file_get_contents($json_path), true) ?? []) : [];
    $card_cfg = $settings['virtual_cards'] ?? [];
    $issue_fee = floatval($card_cfg['issue_fee'] ?? 0);
    $default_limit = floatval($card_cfg['default_monthly_limit'] ?? 5000);

    if ($monthly_limit <= 0) {
        $monthly_limit = $default_limit;
    }

    // Generate card credentials
    $card_number = '';
    for ($i = 0; $i < 4; $i++) {
        $card_number .= str_pad(mt_rand(0, 9999), 4, '0', STR_PAD_LEFT);
        if ($i < 3) $card_number .= ' ';
    }
    $card_number_clean = str_replace(' ', '', $card_number);

    $expiry_month = str_pad(mt_rand(1, 12), 2, '0', STR_PAD_LEFT);
    $expiry_year  = date('y', strtotime('+4 years'));
    $card_expiry  = $expiry_month . '/' . $expiry_year;
    $card_cvv     = str_pad(mt_rand(0, 999), 3, '0', STR_PAD_LEFT);

    // Unique UID
    $uid = 'VC-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 8));

    // Fetch user name for card_name default
    if (empty($card_name)) {
        $u = $pdo->prepare("SELECT CONCAT(first_name, ' ', last_name) as name FROM users WHERE id = ?");
        $u->execute([$user_id]);
        $card_name = $u->fetchColumn() ?: 'Account Holder';
    }

    try {
        $pdo->beginTransaction();

        // Deduct issue fee if applicable
        if ($issue_fee > 0) {
            $bal = floatval($pdo->prepare("SELECT balance FROM users WHERE id = ? FOR UPDATE")->execute([$user_id]) && $pdo->query("SELECT balance FROM users WHERE id = $user_id")->fetchColumn());
            // Simplified — just deduct directly
            $pdo->prepare("UPDATE users SET balance = balance - ? WHERE id = ?")->execute([$issue_fee, $user_id]);
        }

        $stmt = $pdo->prepare(
            "INSERT INTO virtual_cards (card_uid, user_id, card_name, card_number, card_expiry, card_cvv, card_type, monthly_limit, issue_fee, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'Active')"
        );
        $stmt->execute([$uid, $user_id, $card_name, $card_number_clean, $card_expiry, $card_cvv, $card_type, $monthly_limit, $issue_fee]);

        $pdo->commit();
        echo json_encode(['status' => 'success', 'message' => "Virtual card issued successfully! UID: $uid"]);
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        echo json_encode(['status' => 'error', 'message' => 'Failed to issue card: ' . $e->getMessage()]);
    }
    exit;
}

echo json_encode(['status' => 'error', 'message' => 'Unknown or invalid action.']);
exit;
