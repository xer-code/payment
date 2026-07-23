<?php
require_once '../includes/admin_auth_check.php';
header('Content-Type: application/json');

if (!isset($pdo) || $pdo === null) {
    echo json_encode(['status' => 'error', 'message' => 'Database connection unavailable.']);
    exit;
}

$action = $_POST['action'] ?? $_GET['action'] ?? '';

// 1. Manually Pay Installment (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'pay_installment') {
    $fdr_id = intval($_POST['fdr_id'] ?? 0);

    if ($fdr_id <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid Fixed Deposit account target.']);
        exit;
    }

    try {
        // Fetch FDR and Plan Details
        $stmt = $pdo->prepare("SELECT f.*, p.installment_interval 
                               FROM user_fdrs f 
                               JOIN fdr_plans p ON f.plan_id = p.id 
                               WHERE f.id = ?");
        $stmt->execute([$fdr_id]);
        $fdr = $stmt->fetch();

        if (!$fdr) {
            echo json_encode(['status' => 'error', 'message' => 'Fixed Deposit account not found.']);
            exit;
        }

        if ($fdr['status'] !== 'Running') {
            echo json_encode(['status' => 'error', 'message' => 'This Fixed Deposit account is closed.']);
            exit;
        }

        // Verify if installment is actually due
        if (strtotime($fdr['next_installment_date']) > time()) {
            echo json_encode(['status' => 'error', 'message' => 'The installment for this Fixed Deposit is not due yet.']);
            exit;
        }

        // Calculate Payout Amount
        $payout = floatval($fdr['amount']) * (floatval($fdr['interest_rate']) / 100);

        // Fetch Next Installment Number
        $stmt = $pdo->prepare("SELECT IFNULL(MAX(installment_num), 0) + 1 FROM fdr_installments WHERE fdr_id = ?");
        $stmt->execute([$fdr_id]);
        $next_num = intval($stmt->fetchColumn());

        // Process Transaction
        $pdo->beginTransaction();

        // 1. Credit User Balance
        $stmt = $pdo->prepare("UPDATE users SET balance = balance + ? WHERE id = ?");
        $stmt->execute([$payout, $fdr['user_id']]);

        // 2. Insert Payout Audit Log
        $stmt = $pdo->prepare("INSERT INTO fdr_installments (fdr_id, amount, installment_num, paid_at) VALUES (?, ?, ?, NOW())");
        $stmt->execute([$fdr_id, $payout, $next_num]);

        // 3. Advance Next Installment Date by Interval
        $stmt = $pdo->prepare("UPDATE user_fdrs SET next_installment_date = DATE_ADD(next_installment_date, INTERVAL ? DAY) WHERE id = ?");
        $stmt->execute([$fdr['installment_interval'], $fdr_id]);

        $pdo->commit();
        echo json_encode(['status' => 'success', 'message' => 'Installment #' . $next_num . ' paid! $' . number_format($payout, 2) . ' credited to customer wallet.']);
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        echo json_encode(['status' => 'error', 'message' => 'Failed to process installment: ' . $e->getMessage()]);
    }
    exit;
}

// 2. View History (GET)
if ($_SERVER['REQUEST_METHOD'] === 'GET' && $action === 'history') {
    $fdr_id = intval($_GET['fdr_id'] ?? 0);

    if ($fdr_id <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid request target.']);
        exit;
    }

    try {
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
