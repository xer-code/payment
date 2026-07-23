<?php
require_once '../includes/admin_auth_check.php';
header('Content-Type: application/json');

if (!isset($pdo) || $pdo === null) {
    echo json_encode(['status' => 'error', 'message' => 'Database connection unavailable.']);
    exit;
}

$action = $_POST['action'] ?? $_GET['action'] ?? '';

// 1. Approve Loan (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'approve') {
    $loan_id = intval($_POST['loan_id'] ?? 0);
    $admin_id = $_SESSION['admin_id'] ?? null;

    if ($loan_id <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid loan application ID.']);
        exit;
    }

    try {
        $pdo->beginTransaction();

        // Lock & fetch user_loan and plan details
        $stmt = $pdo->prepare("SELECT l.*, p.installment_interval FROM user_loans l JOIN loan_plans p ON l.plan_id = p.id WHERE l.id = ? FOR UPDATE");
        $stmt->execute([$loan_id]);
        $loan = $stmt->fetch();

        if (!$loan) {
            $pdo->rollBack();
            echo json_encode(['status' => 'error', 'message' => 'Loan application not found.']);
            exit;
        }

        if ($loan['status'] !== 'Pending') {
            $pdo->rollBack();
            echo json_encode(['status' => 'error', 'message' => 'Only pending loan applications can be approved.']);
            exit;
        }

        $amount = floatval($loan['amount']);
        $user_id = intval($loan['user_id']);
        $interval = intval($loan['installment_interval']);

        // Update User Balance
        $stmt = $pdo->prepare("UPDATE users SET balance = balance + ? WHERE id = ?");
        $stmt->execute([$amount, $user_id]);

        // Update user_loan status, approved info, and set next installment date
        $stmt = $pdo->prepare("UPDATE user_loans SET status = 'Running', approved_by = ?, approved_at = NOW(), next_installment_date = DATE_ADD(NOW(), INTERVAL ? DAY) WHERE id = ?");
        $stmt->execute([$admin_id, $interval, $loan_id]);

        $pdo->commit();
        echo json_encode(['status' => 'success', 'message' => 'Loan application approved! $' . number_format($amount, 2) . ' credited to the user checking account.']);
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        echo json_encode(['status' => 'error', 'message' => 'Failed to approve loan: ' . $e->getMessage()]);
    }
    exit;
}

// 2. Reject Loan (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'reject') {
    $loan_id = intval($_POST['loan_id'] ?? 0);
    $admin_id = $_SESSION['admin_id'] ?? null;

    if ($loan_id <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid loan application ID.']);
        exit;
    }

    try {
        $stmt = $pdo->prepare("SELECT status FROM user_loans WHERE id = ?");
        $stmt->execute([$loan_id]);
        $status = $stmt->fetchColumn();

        if (!$status) {
            echo json_encode(['status' => 'error', 'message' => 'Loan application not found.']);
            exit;
        }

        if ($status !== 'Pending') {
            echo json_encode(['status' => 'error', 'message' => 'Only pending loan applications can be rejected.']);
            exit;
        }

        $stmt = $pdo->prepare("UPDATE user_loans SET status = 'Rejected', approved_by = ?, approved_at = NOW() WHERE id = ?");
        $stmt->execute([$admin_id, $loan_id]);

        echo json_encode(['status' => 'success', 'message' => 'Loan application has been rejected.']);
    } catch (Exception $e) {
        echo json_encode(['status' => 'error', 'message' => 'Failed to reject loan: ' . $e->getMessage()]);
    }
    exit;
}

// 3. Manually Pay Installment (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'pay_installment') {
    $loan_id = intval($_POST['loan_id'] ?? 0);

    if ($loan_id <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid loan account ID.']);
        exit;
    }

    try {
        $pdo->beginTransaction();

        // Lock & fetch user_loan and plan details
        $stmt = $pdo->prepare("SELECT l.*, p.installment_interval FROM user_loans l JOIN loan_plans p ON l.plan_id = p.id WHERE l.id = ? FOR UPDATE");
        $stmt->execute([$loan_id]);
        $loan = $stmt->fetch();

        if (!$loan) {
            $pdo->rollBack();
            echo json_encode(['status' => 'error', 'message' => 'Loan account not found.']);
            exit;
        }

        if ($loan['status'] !== 'Running' && $loan['status'] !== 'Late') {
            $pdo->rollBack();
            echo json_encode(['status' => 'error', 'message' => 'This loan account is not active.']);
            exit;
        }

        // Verify if installment is actually due or status is Late
        $is_due = (strtotime($loan['next_installment_date']) <= time()) || ($loan['status'] === 'Late');
        if (!$is_due) {
            $pdo->rollBack();
            echo json_encode(['status' => 'error', 'message' => 'The installment for this loan is not due yet.']);
            exit;
        }

        $per_installment = floatval($loan['per_installment']);
        $delay_charge = 0.00;

        // Calculate penalty if delayed past delay_charge_days
        $next_date_timestamp = strtotime($loan['next_installment_date']);
        $delay_limit_timestamp = $next_date_timestamp + (intval($loan['delay_charge_days']) * 86400);

        if (time() >= $delay_limit_timestamp) {
            $fixed_charge = floatval($loan['delay_fixed_charge']);
            $percent_charge = floatval($loan['delay_percent_charge']);
            $delay_charge = $fixed_charge + ($per_installment * $percent_charge / 100);
        }

        $total_charge = $per_installment + $delay_charge;

        // 1. Lock user and check balance
        $stmt = $pdo->prepare("SELECT balance FROM users WHERE id = ? FOR UPDATE");
        $stmt->execute([$loan['user_id']]);
        $user_balance = floatval($stmt->fetchColumn());

        if ($user_balance < $total_charge) {
            $pdo->rollBack();
            echo json_encode(['status' => 'error', 'message' => 'Insufficient user balance ($' . number_format($user_balance, 2) . ') to cover the installment sum of $' . number_format($total_charge, 2)]);
            exit;
        }

        // 2. Debit User Balance
        $stmt = $pdo->prepare("UPDATE users SET balance = balance - ? WHERE id = ?");
        $stmt->execute([$total_charge, $loan['user_id']]);

        // Get next installment number
        $next_num = intval($loan['given_installments']) + 1;

        // 3. Insert Installment Audit Log
        $stmt = $pdo->prepare("INSERT INTO loan_installments (loan_id, amount, delay_charge, installment_num, paid_at) VALUES (?, ?, ?, ?, NOW())");
        $stmt->execute([$loan_id, $per_installment, $delay_charge, $next_num]);

        // 4. Update Loan Account
        if ($next_num >= intval($loan['total_installments'])) {
            // Paid
            $stmt = $pdo->prepare("UPDATE user_loans SET given_installments = ?, status = 'Paid', next_installment_date = NULL WHERE id = ?");
            $stmt->execute([$next_num, $loan_id]);
            $msg = 'Installment #' . $next_num . ' paid! Loan fully recovered. $' . number_format($total_charge, 2) . ' debited from user wallet.';
        } else {
            // Keep running
            $stmt = $pdo->prepare("UPDATE user_loans SET given_installments = ?, status = 'Running', next_installment_date = DATE_ADD(next_installment_date, INTERVAL ? DAY) WHERE id = ?");
            $stmt->execute([$next_num, $loan['installment_interval'], $loan_id]);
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

// 4. Repayment History Ledger (GET)
if ($_SERVER['REQUEST_METHOD'] === 'GET' && $action === 'history') {
    $loan_id = intval($_GET['loan_id'] ?? 0);

    if ($loan_id <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid loan account ID.']);
        exit;
    }

    try {
        $stmt = $pdo->prepare("SELECT * FROM loan_installments WHERE loan_id = ? ORDER BY installment_num DESC");
        $stmt->execute([$loan_id]);
        $installments = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode(['status' => 'success', 'data' => $installments]);
    } catch (PDOException $e) {
        echo json_encode(['status' => 'error', 'message' => 'Error querying ledger details: ' . $e->getMessage()]);
    }
    exit;
}

// 5. Loan Details & Custom Fields (GET)
if ($_SERVER['REQUEST_METHOD'] === 'GET' && $action === 'details') {
    $loan_id = intval($_GET['loan_id'] ?? 0);

    if ($loan_id <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid loan account ID.']);
        exit;
    }

    try {
        $stmt = $pdo->prepare("
            SELECT l.*,
                   CONCAT(u.first_name, ' ', u.last_name) AS user_name,
                   u.email AS user_email, u.account_number,
                   p.name AS plan_name
            FROM user_loans l
            JOIN users u ON u.id = l.user_id
            JOIN loan_plans p ON p.id = l.plan_id
            WHERE l.id = ?
        ");
        $stmt->execute([$loan_id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            echo json_encode(['status' => 'error', 'message' => 'Loan account not found.']);
            exit;
        }

        // Decode JSON responses
        $row['user_data'] = json_decode($row['user_data'] ?? '[]', true) ?? [];

        echo json_encode(['status' => 'success', 'data' => $row]);
    } catch (PDOException $e) {
        echo json_encode(['status' => 'error', 'message' => 'Error querying loan details: ' . $e->getMessage()]);
    }
    exit;
}

echo json_encode(['status' => 'error', 'message' => 'Unknown or invalid action request.']);
exit;
