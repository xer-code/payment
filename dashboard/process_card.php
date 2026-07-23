<?php
include '../includes/auth_check.php';
header('Content-Type: application/json');

if (!isset($pdo) || $pdo === null) {
    echo json_encode(['status' => 'error', 'message' => 'Database connection unavailable.']);
    exit;
}

$user_id = $_SESSION['user_id'];
$action = $_POST['action'] ?? $_GET['action'] ?? '';

// Load card config from settings
$json_path = '../includes/settings_data.json';
$settings = file_exists($json_path) ? (json_decode(file_get_contents($json_path), true) ?? []) : [];
$card_cfg = $settings['virtual_cards'] ?? [];
$module_enabled = ($card_cfg['virtual_cards_enabled'] ?? 'on') === 'on';
$max_cards = intval($card_cfg['max_cards_per_user'] ?? 3);
$default_limit = floatval($card_cfg['default_monthly_limit'] ?? 5000);
$issue_fee = floatval($card_cfg['issue_fee'] ?? 0);
$allow_freeze = ($card_cfg['allow_freeze'] ?? 'on') === 'on';
$require_kyc = ($card_cfg['require_kyc'] ?? 'on') === 'on';
$networks = array_map('trim', explode(',', $card_cfg['supported_networks'] ?? 'Visa,Mastercard'));

if (!$module_enabled) {
    echo json_encode(['status' => 'error', 'message' => 'Virtual card module is currently disabled.']);
    exit;
}

// 1. Issue a new card
if ($action === 'issue_card' && $_SERVER['REQUEST_METHOD'] === 'POST') {

    // KYC check
    if ($require_kyc) {
        $kyc_stmt = $pdo->prepare("SELECT kyc_verified FROM users WHERE id = ?");
        $kyc_stmt->execute([$user_id]);
        $kyc_status = $kyc_stmt->fetchColumn();
        if ($kyc_status !== 'Verified') {
            echo json_encode(['status' => 'error', 'message' => 'KYC verification is required before issuing a virtual card.']);
            exit;
        }
    }

    // Max cards check
    $count_stmt = $pdo->prepare("SELECT COUNT(*) FROM virtual_cards WHERE user_id = ?");
    $count_stmt->execute([$user_id]);
    if ((int)$count_stmt->fetchColumn() >= $max_cards) {
        echo json_encode(['status' => 'error', 'message' => "You have reached the maximum of $max_cards cards allowed per account."]);
        exit;
    }

    $card_name    = trim($_POST['card_name'] ?? '');
    $card_type    = in_array($_POST['card_type'] ?? '', $networks) ? trim($_POST['card_type']) : $networks[0];
    $monthly_limit = floatval($_POST['monthly_limit'] ?? $default_limit);
    $monthly_limit = min($monthly_limit, $default_limit);
    $monthly_limit = max($monthly_limit, 100);

    if (empty($card_name)) {
        echo json_encode(['status' => 'error', 'message' => 'Card holder name is required.']);
        exit;
    }

    // Balance check for issue fee
    if ($issue_fee > 0) {
        $bal_stmt = $pdo->prepare("SELECT balance FROM users WHERE id = ?");
        $bal_stmt->execute([$user_id]);
        $balance = floatval($bal_stmt->fetchColumn());
        if ($balance < $issue_fee) {
            echo json_encode(['status' => 'error', 'message' => "Insufficient balance. Card issue fee is \$$issue_fee."]);
            exit;
        }
    }

    // Generate secure card credentials
    $raw_number = str_pad(mt_rand(4000, 4999), 4, '0', STR_PAD_LEFT); // Visa-like prefix
    for ($i = 0; $i < 3; $i++) {
        $raw_number .= str_pad(mt_rand(0, 9999), 4, '0', STR_PAD_LEFT);
    }
    $expiry_month = str_pad(mt_rand(1, 12), 2, '0', STR_PAD_LEFT);
    $expiry_year  = date('y', strtotime('+4 years'));
    $card_expiry  = $expiry_month . '/' . $expiry_year;
    $card_cvv     = str_pad(mt_rand(0, 999), 3, '0', STR_PAD_LEFT);
    $uid          = 'VC-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 8));

    try {
        $pdo->beginTransaction();

        if ($issue_fee > 0) {
            $pdo->prepare("UPDATE users SET balance = balance - ? WHERE id = ? AND balance >= ?")->execute([$issue_fee, $user_id, $issue_fee]);
        }

        $pdo->prepare(
            "INSERT INTO virtual_cards (card_uid, user_id, card_name, card_number, card_expiry, card_cvv, card_type, monthly_limit, issue_fee, card_skin, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'card-dark', 'Active')"
        )->execute([$uid, $user_id, $card_name, $raw_number, $card_expiry, $card_cvv, $card_type, $monthly_limit, $issue_fee]);

        $pdo->commit();
        echo json_encode(['status' => 'success', 'message' => "Virtual {$card_type} card issued successfully! Card UID: $uid"]);
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        echo json_encode(['status' => 'error', 'message' => 'Failed to issue card. Please try again.']);
    }
    exit;
}

// 2. Freeze a card
if ($action === 'freeze' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$allow_freeze) {
        echo json_encode(['status' => 'error', 'message' => 'Card freeze is not currently allowed.']);
        exit;
    }
    $id = intval($_POST['card_id'] ?? 0);
    try {
        $stmt = $pdo->prepare("UPDATE virtual_cards SET status = 'Frozen' WHERE id = ? AND user_id = ? AND status = 'Active'");
        $stmt->execute([$id, $user_id]);
        if ($stmt->rowCount() > 0) {
            echo json_encode(['status' => 'success', 'message' => 'Card frozen. All transactions on this card are now paused.']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Unable to freeze card. It may already be frozen or inactive.']);
        }
    } catch (PDOException $e) {
        echo json_encode(['status' => 'error', 'message' => 'Failed to freeze card.']);
    }
    exit;
}

// 3. Unfreeze a card
if ($action === 'unfreeze' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$allow_freeze) {
        echo json_encode(['status' => 'error', 'message' => 'Card management is restricted.']);
        exit;
    }
    $id = intval($_POST['card_id'] ?? 0);
    try {
        $stmt = $pdo->prepare("UPDATE virtual_cards SET status = 'Active' WHERE id = ? AND user_id = ? AND status = 'Frozen'");
        $stmt->execute([$id, $user_id]);
        if ($stmt->rowCount() > 0) {
            echo json_encode(['status' => 'success', 'message' => 'Card unfrozen. It is now active for use.']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Unable to unfreeze card. Check its current status.']);
        }
    } catch (PDOException $e) {
        echo json_encode(['status' => 'error', 'message' => 'Failed to unfreeze card.']);
    }
    exit;
}

// 4. Get card credentials (for reveal modal)
if ($action === 'get_credentials' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = intval($_POST['card_id'] ?? 0);
    if ($id <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid card ID.']);
        exit;
    }
    try {
        $stmt = $pdo->prepare(
            "SELECT card_number, card_cvv, card_expiry, card_name, card_type, card_skin, status
             FROM virtual_cards
             WHERE id = ? AND user_id = ?"
        );
        $stmt->execute([$id, $user_id]);
        $card = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$card) {
            echo json_encode(['status' => 'error', 'message' => 'Card not found or access denied.']);
            exit;
        }

        // Format card number as groups of 4
        $num = $card['card_number'];
        $formatted = implode('  ', str_split($num, 4));

        echo json_encode([
            'status'      => 'success',
            'card_number' => $formatted,
            'card_cvv'    => $card['card_cvv'],
            'card_expiry' => $card['card_expiry'],
            'card_name'   => $card['card_name'],
            'card_type'   => $card['card_type'],
            'card_skin'   => $card['card_skin'] ?? 'card-dark',
            'card_status' => $card['status'],
        ]);
    } catch (PDOException $e) {
        echo json_encode(['status' => 'error', 'message' => 'Failed to retrieve credentials.']);
    }
    exit;
}

echo json_encode(['status' => 'error', 'message' => 'Invalid or unsupported action.']);
exit;

