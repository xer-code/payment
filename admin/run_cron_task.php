<?php
require_once '../includes/admin_auth_check.php';
header('Content-Type: application/json');

if (!isset($pdo) || $pdo === null) {
    echo json_encode(['status' => 'error', 'message' => 'Database connection unavailable.']);
    exit;
}

$task = $_POST['task'] ?? '';

if (empty($task)) {
    echo json_encode(['status' => 'error', 'message' => 'Automation task identifier is missing.']);
    exit;
}

// 1. FDR Payouts Task
if ($task === 'fdr') {
    try {
        // Fetch all Running FDRs where next_installment_date is past or now
        $stmt = $pdo->query("SELECT f.*, p.installment_interval 
                             FROM user_fdrs f 
                             JOIN fdr_plans p ON f.plan_id = p.id 
                             WHERE f.status = 'Running' AND f.next_installment_date <= NOW()");
        $due_fdrs = $stmt->fetchAll();

        if (empty($due_fdrs)) {
            echo json_encode(['status' => 'success', 'message' => 'FDR yield check complete. No interest installments are currently due.']);
            exit;
        }

        $processed_count = 0;
        $total_disbursed = 0.0;

        foreach ($due_fdrs as $fdr) {
            $fdr_id = $fdr['id'];
            $user_id = $fdr['user_id'];
            $amount = floatval($fdr['amount']);
            $rate = floatval($fdr['interest_rate']);
            $interval = intval($fdr['installment_interval']);
            
            // Calculate payout sum
            $payout = $amount * ($rate / 100);

            try {
                $pdo->beginTransaction();

                // Get next installment number
                $num_stmt = $pdo->prepare("SELECT IFNULL(MAX(installment_num), 0) + 1 FROM fdr_installments WHERE fdr_id = ?");
                $num_stmt->execute([$fdr_id]);
                $next_num = intval($num_stmt->fetchColumn());

                // 1. Credit wallet
                $credit_stmt = $pdo->prepare("UPDATE users SET balance = balance + ? WHERE id = ?");
                $credit_stmt->execute([$payout, $user_id]);

                // 2. Insert installment log
                $log_stmt = $pdo->prepare("INSERT INTO fdr_installments (fdr_id, amount, installment_num, paid_at) VALUES (?, ?, ?, NOW())");
                $log_stmt->execute([$fdr_id, $payout, $next_num]);

                // 3. Increment installment date
                $date_stmt = $pdo->prepare("UPDATE user_fdrs SET next_installment_date = DATE_ADD(next_installment_date, INTERVAL ? DAY) WHERE id = ?");
                $date_stmt->execute([$interval, $fdr_id]);

                $pdo->commit();

                $processed_count++;
                $total_disbursed += $payout;
            } catch (Exception $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                // Log/handle error silently for individual FDR to prevent stopping the whole loop
            }
        }

        echo json_encode([
            'status' => 'success',
            'message' => 'FDR Scheduler processed ' . $processed_count . ' installment(s), disbursing $' . number_format($total_disbursed, 2) . ' total yield.'
        ]);
    } catch (PDOException $e) {
        echo json_encode(['status' => 'error', 'message' => 'Database execution failure: ' . $e->getMessage()]);
    }
    exit;
}

// 2. Loan Payments Task
if ($task === 'loan') {
    try {
        // Fetch all Running or Late loans where next_installment_date is due
        $stmt = $pdo->query("SELECT l.*, p.installment_interval 
                             FROM user_loans l 
                             JOIN loan_plans p ON l.plan_id = p.id 
                             WHERE (l.status = 'Running' OR l.status = 'Late') AND l.next_installment_date <= NOW()");
        $due_loans = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (empty($due_loans)) {
            echo json_encode(['status' => 'success', 'message' => 'Loan auto-debit sweep complete. No loan installments are currently due.']);
            exit;
        }

        $processed_count = 0;
        $failed_count = 0;
        $total_debited = 0.0;

        foreach ($due_loans as $loan) {
            $loan_id = $loan['id'];
            $user_id = $loan['user_id'];
            $per_installment = floatval($loan['per_installment']);
            $interval = intval($loan['installment_interval']);
            
            // Calculate delay penalty if any
            $delay_charge = 0.00;
            $next_date_ts = strtotime($loan['next_installment_date']);
            $limit_ts = $next_date_ts + (intval($loan['delay_charge_days']) * 86400);

            if (time() >= $limit_ts) {
                $fixed_charge = floatval($loan['delay_fixed_charge']);
                $percent_charge = floatval($loan['delay_percent_charge']);
                $delay_charge = $fixed_charge + ($per_installment * $percent_charge / 100);
            }

            $total_charge = $per_installment + $delay_charge;

            try {
                $pdo->beginTransaction();

                // Get user wallet balance with lock
                $bal_stmt = $pdo->prepare("SELECT balance FROM users WHERE id = ? FOR UPDATE");
                $bal_stmt->execute([$user_id]);
                $user_balance = floatval($bal_stmt->fetchColumn());

                if ($user_balance >= $total_charge) {
                    // 1. Debit checking balance
                    $debit_stmt = $pdo->prepare("UPDATE users SET balance = balance - ? WHERE id = ?");
                    $debit_stmt->execute([$total_charge, $user_id]);

                    // Get next installment number
                    $next_num = intval($loan['given_installments']) + 1;

                    // 2. Insert installment log
                    $log_stmt = $pdo->prepare("INSERT INTO loan_installments (loan_id, amount, delay_charge, installment_num, paid_at) VALUES (?, ?, ?, ?, NOW())");
                    $log_stmt->execute([$loan_id, $per_installment, $delay_charge, $next_num]);

                    // 3. Update Loan status / schedule
                    if ($next_num >= intval($loan['total_installments'])) {
                        // Fully Paid
                        $up_stmt = $pdo->prepare("UPDATE user_loans SET given_installments = ?, status = 'Paid', next_installment_date = NULL WHERE id = ?");
                        $up_stmt->execute([$next_num, $loan_id]);
                    } else {
                        // Keep running
                        $up_stmt = $pdo->prepare("UPDATE user_loans SET given_installments = ?, status = 'Running', next_installment_date = DATE_ADD(next_installment_date, INTERVAL ? DAY) WHERE id = ?");
                        $up_stmt->execute([$next_num, $interval, $loan_id]);
                    }

                    $pdo->commit();
                    $processed_count++;
                    $total_debited += $total_charge;
                } else {
                    $pdo->rollBack();
                    // Balance is insufficient, flag/update status to Late
                    $late_stmt = $pdo->prepare("UPDATE user_loans SET status = 'Late' WHERE id = ?");
                    $late_stmt->execute([$loan_id]);
                    $failed_count++;
                }
            } catch (Exception $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $failed_count++;
            }
        }

        echo json_encode([
            'status' => 'success',
            'message' => 'Loan Scheduler auto-debited ' . $processed_count . ' account(s) totaling $' . number_format($total_debited, 2) . '. ' . $failed_count . ' account(s) failed or marked Late due to low balance.'
        ]);
    } catch (PDOException $e) {
        echo json_encode(['status' => 'error', 'message' => 'Database execution failure: ' . $e->getMessage()]);
    }
    exit;
}

// 3. DPS Savings Autopay Task
if ($task === 'dps') {
    try {
        // Fetch all Running or Late DPS accounts where next_installment_date is due
        $stmt = $pdo->query("SELECT d.*, p.installment_interval 
                             FROM user_dps d 
                             JOIN dps_plans p ON d.plan_id = p.id 
                             WHERE (d.status = 'Running' OR d.status = 'Late') AND d.next_installment_date <= NOW()");
        $due_dps = $stmt->fetchAll();

        if (empty($due_dps)) {
            echo json_encode(['status' => 'success', 'message' => 'DPS auto-debit sweep complete. No pension installments are currently due.']);
            exit;
        }

        $processed_count = 0;
        $failed_count = 0;
        $total_debited = 0.0;

        foreach ($due_dps as $dps) {
            $dps_id = $dps['id'];
            $user_id = $dps['user_id'];
            $per_installment = floatval($dps['per_installment']);
            $interval = intval($dps['installment_interval']);
            
            // Calculate delay penalty if any
            $delay_charge = 0.00;
            $next_date_ts = strtotime($dps['next_installment_date']);
            $limit_ts = $next_date_ts + (intval($dps['delay_charge_days']) * 86400);

            if (time() >= $limit_ts) {
                $fixed_charge = floatval($dps['delay_fixed_charge']);
                $percent_charge = floatval($dps['delay_percent_charge']);
                $delay_charge = $fixed_charge + ($per_installment * $percent_charge / 100);
            }

            $total_charge = $per_installment + $delay_charge;

            try {
                $pdo->beginTransaction();

                // Get user wallet balance with lock
                $bal_stmt = $pdo->prepare("SELECT balance FROM users WHERE id = ? FOR UPDATE");
                $bal_stmt->execute([$user_id]);
                $user_balance = floatval($bal_stmt->fetchColumn());

                if ($user_balance >= $total_charge) {
                    // 1. Debit checking balance
                    $debit_stmt = $pdo->prepare("UPDATE users SET balance = balance - ? WHERE id = ?");
                    $debit_stmt->execute([$total_charge, $user_id]);

                    // Get next installment number
                    $next_num = intval($dps['given_installments']) + 1;

                    // 2. Insert installment log
                    $log_stmt = $pdo->prepare("INSERT INTO dps_installments (dps_id, amount, delay_charge, installment_num, paid_at) VALUES (?, ?, ?, ?, NOW())");
                    $log_stmt->execute([$dps_id, $per_installment, $delay_charge, $next_num]);

                    // 3. Update DPS status / schedule
                    if ($next_num >= intval($dps['total_installments'])) {
                        // Matured
                        $up_stmt = $pdo->prepare("UPDATE user_dps SET given_installments = ?, status = 'Matured', matured_at = NOW() WHERE id = ?");
                        $up_stmt->execute([$next_num, $dps_id]);
                    } else {
                        // Keep running
                        $up_stmt = $pdo->prepare("UPDATE user_dps SET given_installments = ?, status = 'Running', next_installment_date = DATE_ADD(next_installment_date, INTERVAL ? DAY) WHERE id = ?");
                        $up_stmt->execute([$next_num, $interval, $dps_id]);
                    }

                    $pdo->commit();
                    $processed_count++;
                    $total_debited += $total_charge;
                } else {
                    $pdo->rollBack();
                    // Balance is insufficient, flag/update status to Late
                    $late_stmt = $pdo->prepare("UPDATE user_dps SET status = 'Late' WHERE id = ?");
                    $late_stmt->execute([$dps_id]);
                    $failed_count++;
                }
            } catch (Exception $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $failed_count++;
            }
        }

        echo json_encode([
            'status' => 'success',
            'message' => 'DPS Scheduler auto-debited ' . $processed_count . ' account(s) totaling $' . number_format($total_debited, 2) . '. ' . $failed_count . ' account(s) failed or marked Late due to low balance.'
        ]);
    } catch (PDOException $e) {
        echo json_encode(['status' => 'error', 'message' => 'Database execution failure: ' . $e->getMessage()]);
    }
    exit;
}

echo json_encode(['status' => 'error', 'message' => 'Specified automation task is not recognized.']);
exit;
?>
