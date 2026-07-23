<?php
require_once '../includes/auth_check.php';
header('Content-Type: application/json');

if (!isset($pdo) || $pdo === null) {
    echo json_encode(['status' => 'error', 'message' => 'Database connection unavailable.']);
    exit;
}

// Read settings configuration
$json_path = '../includes/settings_data.json';
$settings = [];
if (file_exists($json_path)) {
    $settings = json_decode(file_get_contents($json_path), true);
}
if (($settings['config']['dps_module'] ?? 'off') !== 'on') {
    echo json_encode(['status' => 'error', 'message' => 'DPS Module is currently disabled.']);
    exit;
}

$action = $_POST['action'] ?? $_GET['action'] ?? '';

// 1. Apply DPS (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'apply_dps') {
    $plan_id = intval($_POST['plan_id'] ?? 0);
    $user_id = $_SESSION['user_id'];

    if ($plan_id <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid pension plan selection.']);
        exit;
    }

    // Fetch Plan Details
    $stmt = $pdo->prepare("SELECT * FROM dps_plans WHERE id = ? AND status = 'Active'");
    $stmt->execute([$plan_id]);
    $plan = $stmt->fetch();

    if (!$plan) {
        echo json_encode(['status' => 'error', 'message' => 'Selected DPS plan is not available or inactive.']);
        exit;
    }

    $amount = floatval($plan['per_installment']);

    try {
        $pdo->beginTransaction();

        // Check user wallet balance with locks
        $stmt = $pdo->prepare("SELECT balance FROM users WHERE id = ? FOR UPDATE");
        $stmt->execute([$user_id]);
        $user_balance = floatval($stmt->fetchColumn());

        if ($user_balance < $amount) {
            $pdo->rollBack();
            echo json_encode(['status' => 'error', 'message' => 'Insufficient checking account balance for the first installment of $' . number_format($amount, 2)]);
            exit;
        }

        // Generate Unique DPS UID
        $unique = false;
        $dps_uid = '';
        while (!$unique) {
            $dps_uid = 'DPS-' . mt_rand(100000, 999999);
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM user_dps WHERE dps_uid = ?");
            $stmt->execute([$dps_uid]);
            if (intval($stmt->fetchColumn()) === 0) {
                $unique = true;
            }
        }

        // Deduct Wallet Balance
        $stmt = $pdo->prepare("UPDATE users SET balance = balance - ? WHERE id = ?");
        $stmt->execute([$amount, $user_id]);

        // Status check: if total installment is 1 (unlikely but check), it matures instantly
        $status = 'Running';
        $matured_at = null;
        if (intval($plan['total_installment']) === 1) {
            $status = 'Matured';
            $matured_at = date('Y-m-d H:i:s');
        }

        // Insert into user_dps
        // next_installment_date is set to DATE_ADD(NOW(), INTERVAL plan['installment_interval'] DAY)
        $stmt = $pdo->prepare("INSERT INTO user_dps (dps_uid, user_id, plan_id, per_installment, interest_rate, total_installments, given_installments, delay_charge_days, delay_fixed_charge, delay_percent_charge, next_installment_date, matured_at, status) 
                               VALUES (?, ?, ?, ?, ?, ?, 1, ?, ?, ?, DATE_ADD(NOW(), INTERVAL ? DAY), ?, ?)");
        $stmt->execute([
            $dps_uid,
            $user_id,
            $plan_id,
            $amount,
            $plan['interest_rate'],
            $plan['total_installment'],
            $plan['delay_charge_days'],
            $plan['delay_fixed_charge'],
            $plan['delay_percent_charge'],
            $plan['installment_interval'],
            $matured_at,
            $status
        ]);

        $dps_id = $pdo->lastInsertId();

        // Log installment history
        $stmt = $pdo->prepare("INSERT INTO dps_installments (dps_id, amount, delay_charge, installment_num) VALUES (?, ?, 0.00, 1)");
        $stmt->execute([$dps_id, $amount]);

        $pdo->commit();
        echo json_encode(['status' => 'success', 'message' => 'Deposit Pension Scheme initialized! First installment of $' . number_format($amount, 2) . ' debited.']);
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        echo json_encode(['status' => 'error', 'message' => 'Failed to apply for DPS: ' . $e->getMessage()]);
    }
    exit;
}

// 2. Close Matured DPS (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'close_dps') {
    $dps_id = intval($_POST['dps_id'] ?? 0);
    $user_id = $_SESSION['user_id'];

    if ($dps_id <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid DPS account selected.']);
        exit;
    }

    // Fetch DPS Details
    $stmt = $pdo->prepare("SELECT * FROM user_dps WHERE id = ? AND user_id = ?");
    $stmt->execute([$dps_id, $user_id]);
    $dps = $stmt->fetch();

    if (!$dps) {
        echo json_encode(['status' => 'error', 'message' => 'DPS account not found.']);
        exit;
    }

    if ($dps['status'] !== 'Matured') {
        echo json_encode(['status' => 'error', 'message' => 'This DPS account is not matured or already closed.']);
        exit;
    }

    // Payout Refund: (total_installments * per_installment) + interest yield
    $total_principal = $dps['total_installments'] * $dps['per_installment'];
    $interest = $total_principal * ($dps['interest_rate'] / 100);
    $refund_sum = $total_principal + $interest;

    try {
        $pdo->beginTransaction();

        // Refund to user checking balance
        $stmt = $pdo->prepare("UPDATE users SET balance = balance + ? WHERE id = ?");
        $stmt->execute([$refund_sum, $user_id]);

        // Update status to Closed
        $stmt = $pdo->prepare("UPDATE user_dps SET status = 'Closed' WHERE id = ?");
        $stmt->execute([$dps_id]);

        $pdo->commit();
        echo json_encode(['status' => 'success', 'message' => 'Pension matured account successfully closed. $' . number_format($refund_sum, 2) . ' released to checking balance!']);
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        echo json_encode(['status' => 'error', 'message' => 'Failed to close matured DPS: ' . $e->getMessage()]);
    }
    exit;
}

// 3. View Payout History (GET)
if ($_SERVER['REQUEST_METHOD'] === 'GET' && $action === 'history') {
    $dps_id = intval($_GET['dps_id'] ?? 0);
    $user_id = $_SESSION['user_id'];

    if ($dps_id <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid request target.']);
        exit;
    }

    try {
        // Authenticate DPS ownership
        $stmt = $pdo->prepare("SELECT id FROM user_dps WHERE id = ? AND user_id = ?");
        $stmt->execute([$dps_id, $user_id]);
        if (!$stmt->fetch()) {
            echo json_encode(['status' => 'error', 'message' => 'Unauthorized access to DPS details.']);
            exit;
        }

        // Fetch Installments
        $stmt = $pdo->prepare("SELECT * FROM dps_installments WHERE dps_id = ? ORDER BY installment_num DESC");
        $stmt->execute([$dps_id]);
        $installments = $stmt->fetchAll();

        echo json_encode(['status' => 'success', 'data' => $installments]);
    } catch (PDOException $e) {
        echo json_encode(['status' => 'error', 'message' => 'Error querying ledger details: ' . $e->getMessage()]);
    }
    exit;
}

echo json_encode(['status' => 'error', 'message' => 'Invalid action request.']);
exit;
?>
