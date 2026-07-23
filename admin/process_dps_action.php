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
    $dps_id = intval($_POST['dps_id'] ?? 0);

    if ($dps_id <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid DPS account target.']);
        exit;
    }

    try {
        // Fetch DPS and Plan Details
        $stmt = $pdo->prepare("SELECT d.*, p.installment_interval 
                               FROM user_dps d 
                               JOIN dps_plans p ON d.plan_id = p.id 
                               WHERE d.id = ?");
        $stmt->execute([$dps_id]);
        $dps = $stmt->fetch();

        if (!$dps) {
            echo json_encode(['status' => 'error', 'message' => 'DPS account not found.']);
            exit;
        }

        if ($dps['status'] !== 'Running' && $dps['status'] !== 'Late') {
            echo json_encode(['status' => 'error', 'message' => 'This DPS account is not active (matured or closed).']);
            exit;
        }

        // Verify if installment is actually due or status is Late
        $is_due = (strtotime($dps['next_installment_date']) <= time()) || ($dps['status'] === 'Late');
        if (!$is_due) {
            echo json_encode(['status' => 'error', 'message' => 'The installment for this DPS is not due yet.']);
            exit;
        }

        $per_installment = floatval($dps['per_installment']);
        $delay_charge = 0.00;

        // Calculate penalty if delayed past delay_charge_days
        $next_date_timestamp = strtotime($dps['next_installment_date']);
        $delay_limit_timestamp = $next_date_timestamp + (intval($dps['delay_charge_days']) * 86400);

        if (time() >= $delay_limit_timestamp) {
            $fixed_charge = floatval($dps['delay_fixed_charge']);
            $percent_charge = floatval($dps['delay_percent_charge']);
            $delay_charge = $fixed_charge + ($per_installment * $percent_charge / 100);
        }

        $total_charge = $per_installment + $delay_charge;

        // Process Transaction
        $pdo->beginTransaction();

        // 1. Lock user and check balance
        $stmt = $pdo->prepare("SELECT balance FROM users WHERE id = ? FOR UPDATE");
        $stmt->execute([$dps['user_id']]);
        $user_balance = floatval($stmt->fetchColumn());

        if ($user_balance < $total_charge) {
            $pdo->rollBack();
            echo json_encode(['status' => 'error', 'message' => 'Insufficient user balance ($' . number_format($user_balance, 2) . ') to cover the installment sum of $' . number_format($total_charge, 2)]);
            exit;
        }

        // 2. Debit User Balance
        $stmt = $pdo->prepare("UPDATE users SET balance = balance - ? WHERE id = ?");
        $stmt->execute([$total_charge, $dps['user_id']]);

        // Get next installment number
        $next_num = intval($dps['given_installments']) + 1;

        // 3. Insert Installment Audit Log
        $stmt = $pdo->prepare("INSERT INTO dps_installments (dps_id, amount, delay_charge, installment_num, paid_at) VALUES (?, ?, ?, ?, NOW())");
        $stmt->execute([$dps_id, $per_installment, $delay_charge, $next_num]);

        // 4. Update DPS Account
        if ($next_num >= intval($dps['total_installments'])) {
            // Matured
            $stmt = $pdo->prepare("UPDATE user_dps SET given_installments = ?, status = 'Matured', matured_at = NOW() WHERE id = ?");
            $stmt->execute([$next_num, $dps_id]);
            $msg = 'Installment #' . $next_num . ' paid! DPS matured. $' . number_format($total_charge, 2) . ' debited from user wallet.';
        } else {
            // Keep running
            $stmt = $pdo->prepare("UPDATE user_dps SET given_installments = ?, status = 'Running', next_installment_date = DATE_ADD(next_installment_date, INTERVAL ? DAY) WHERE id = ?");
            $stmt->execute([$next_num, $dps['installment_interval'], $dps_id]);
            $msg = 'Installment #' . $next_num . ' paid! $' . number_format($total_charge, 2) . ' debited from user wallet. Next payment scheduled.';
        }

        $pdo->commit();
        echo json_encode(['status' => 'success', 'message' => $msg]);
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        echo json_encode(['status' => 'error', 'message' => 'Failed to process installment debit: ' . $e->getMessage()]);
    }
    exit;
}

// 2. View History (GET)
if ($_SERVER['REQUEST_METHOD'] === 'GET' && $action === 'history') {
    $dps_id = intval($_GET['dps_id'] ?? 0);

    if ($dps_id <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid request target.']);
        exit;
    }

    try {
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
