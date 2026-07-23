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
if (($settings['config']['fdr_module'] ?? 'off') !== 'on') {
    echo json_encode(['status' => 'error', 'message' => 'FDR Module is currently disabled.']);
    exit;
}

$action = $_POST['action'] ?? $_GET['action'] ?? '';

// 1. Invest FDR (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'invest_fdr') {
    $plan_id = intval($_POST['plan_id'] ?? 0);
    $amount = floatval($_POST['amount'] ?? 0);
    $user_id = $_SESSION['user_id'];

    if ($plan_id <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid savings plan selection.']);
        exit;
    }

    // Fetch Plan Details
    $stmt = $pdo->prepare("SELECT * FROM fdr_plans WHERE id = ? AND status = 'Active'");
    $stmt->execute([$plan_id]);
    $plan = $stmt->fetch();

    if (!$plan) {
        echo json_encode(['status' => 'error', 'message' => 'Selected FDR plan is not available or inactive.']);
        exit;
    }

    // Validate Investment Limits
    if ($amount < $plan['min_amount']) {
        echo json_encode(['status' => 'error', 'message' => 'Minimum investment for this plan is $' . number_format($plan['min_amount'], 2)]);
        exit;
    }
    if ($amount > $plan['max_amount']) {
        echo json_encode(['status' => 'error', 'message' => 'Maximum investment for this plan is $' . number_format($plan['max_amount'], 2)]);
        exit;
    }

    try {
        $pdo->beginTransaction();

        // Check user wallet balance with locks
        $stmt = $pdo->prepare("SELECT balance FROM users WHERE id = ? FOR UPDATE");
        $stmt->execute([$user_id]);
        $user_balance = floatval($stmt->fetchColumn());

        if ($user_balance < $amount) {
            $pdo->rollBack();
            echo json_encode(['status' => 'error', 'message' => 'Insufficient checking account balance to open this FDR.']);
            exit;
        }

        // Generate Unique FDR UID
        $unique = false;
        $fdr_uid = '';
        while (!$unique) {
            $fdr_uid = 'FDR-' . mt_rand(100000, 999999);
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM user_fdrs WHERE fdr_uid = ?");
            $stmt->execute([$fdr_uid]);
            if (intval($stmt->fetchColumn()) === 0) {
                $unique = true;
            }
        }

        // Deduct Wallet Balance
        $stmt = $pdo->prepare("UPDATE users SET balance = balance - ? WHERE id = ?");
        $stmt->execute([$amount, $user_id]);

        // Calculate Dates
        // locked_until: NOW() + locked_days
        // next_installment_date: NOW() + installment_interval
        $stmt = $pdo->prepare("INSERT INTO user_fdrs (fdr_uid, user_id, plan_id, amount, interest_rate, locked_until, next_installment_date, status) VALUES (?, ?, ?, ?, ?, DATE_ADD(NOW(), INTERVAL ? DAY), DATE_ADD(NOW(), INTERVAL ? DAY), 'Running')");
        $stmt->execute([
            $fdr_uid,
            $user_id,
            $plan_id,
            $amount,
            $plan['interest_rate'],
            $plan['locked_days'],
            $plan['installment_interval']
        ]);

        $pdo->commit();
        echo json_encode(['status' => 'success', 'message' => 'Fixed Deposit account opened! $' . number_format($amount, 2) . ' locked.']);
    } catch (Exception $e) {
        $pdo->rollBack();
        echo json_encode(['status' => 'error', 'message' => 'Failed to process FDR: ' . $e->getMessage()]);
    }
    exit;
}

// 2. Close Matured FDR (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'close_fdr') {
    $fdr_id = intval($_POST['fdr_id'] ?? 0);
    $user_id = $_SESSION['user_id'];

    if ($fdr_id <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid Fixed Deposit account selected.']);
        exit;
    }

    // Fetch FDR Details
    $stmt = $pdo->prepare("SELECT * FROM user_fdrs WHERE id = ? AND user_id = ?");
    $stmt->execute([$fdr_id, $user_id]);
    $fdr = $stmt->fetch();

    if (!$fdr) {
        echo json_encode(['status' => 'error', 'message' => 'Fixed Deposit account not found.']);
        exit;
    }

    if ($fdr['status'] !== 'Running') {
        echo json_encode(['status' => 'error', 'message' => 'This Fixed Deposit is already closed.']);
        exit;
    }

    // Verify lock maturity
    if (strtotime($fdr['locked_until']) > time()) {
        echo json_encode(['status' => 'error', 'message' => 'This Fixed Deposit has not reached its maturity date yet. Funds are locked.']);
        exit;
    }

    try {
        $pdo->beginTransaction();

        // Refund Principal Amount
        $stmt = $pdo->prepare("UPDATE users SET balance = balance + ? WHERE id = ?");
        $stmt->execute([$fdr['amount'], $user_id]);

        // Update FDR Status to Closed
        $stmt = $pdo->prepare("UPDATE user_fdrs SET status = 'Closed' WHERE id = ?");
        $stmt->execute([$fdr_id]);

        $pdo->commit();
        echo json_encode(['status' => 'success', 'message' => 'Fixed Deposit successfully closed. $' . number_format($fdr['amount'], 2) . ' released to balance!']);
    } catch (Exception $e) {
        $pdo->rollBack();
        echo json_encode(['status' => 'error', 'message' => 'Failed to close FDR: ' . $e->getMessage()]);
    }
    exit;
}

// 3. View Payout History (GET)
if ($_SERVER['REQUEST_METHOD'] === 'GET' && $action === 'history') {
    $fdr_id = intval($_GET['fdr_id'] ?? 0);
    $user_id = $_SESSION['user_id'];

    if ($fdr_id <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid request target.']);
        exit;
    }

    try {
        // Authenticate FDR ownership
        $stmt = $pdo->prepare("SELECT id FROM user_fdrs WHERE id = ? AND user_id = ?");
        $stmt->execute([$fdr_id, $user_id]);
        if (!$stmt->fetch()) {
            echo json_encode(['status' => 'error', 'message' => 'Unauthorized access to FDR details.']);
            exit;
        }

        // Fetch Installments
        $stmt = $pdo->prepare("SELECT * FROM fdr_installments WHERE fdr_id = ? ORDER BY installment_num DESC");
        $stmt->execute([$fdr_id]);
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
