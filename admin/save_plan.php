<?php
require_once '../includes/admin_auth_check.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method.']);
    exit;
}

if (!isset($pdo) || $pdo === null) {
    echo json_encode(['status' => 'error', 'message' => 'Database connection unavailable.']);
    exit;
}

$action = isset($_POST['action']) ? $_POST['action'] : '';

// 1. Add FDR Plan
if ($action === 'add_fdr_plan') {
    $name = trim($_POST['name'] ?? '');
    $interest_rate = floatval($_POST['interest_rate'] ?? 0);
    $installment_interval = intval($_POST['installment_interval'] ?? 0);
    $locked_days = intval($_POST['locked_days'] ?? 0);
    $min_amount = floatval($_POST['min_amount'] ?? 0);
    $max_amount = floatval($_POST['max_amount'] ?? 0);

    if (empty($name)) {
        echo json_encode(['status' => 'error', 'message' => 'The plan name is required.']);
        exit;
    }
    if ($interest_rate <= 0 || $interest_rate > 100) {
        echo json_encode(['status' => 'error', 'message' => 'Interest rate must be between 0.01% and 100%.']);
        exit;
    }
    if ($installment_interval <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'Installment interval must be at least 1 day.']);
        exit;
    }
    if ($locked_days <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'Locked days must be at least 1 day.']);
        exit;
    }
    if ($min_amount <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'Minimum investment amount must be greater than zero.']);
        exit;
    }
    if ($max_amount < $min_amount) {
        echo json_encode(['status' => 'error', 'message' => 'Maximum investment amount cannot be less than the minimum investment amount.']);
        exit;
    }

    try {
        $stmt = $pdo->prepare("INSERT INTO fdr_plans (name, interest_rate, installment_interval, locked_days, min_amount, max_amount, status) VALUES (?, ?, ?, ?, ?, ?, 'Active')");
        $stmt->execute([$name, $interest_rate, $installment_interval, $locked_days, $min_amount, $max_amount]);
        echo json_encode(['status' => 'success', 'message' => 'FDR plan created successfully!']);
    } catch (PDOException $e) {
        echo json_encode(['status' => 'error', 'message' => 'Failed to save plan: ' . $e->getMessage()]);
    }
    exit;
}

// 2. Toggle Plan Status
if ($action === 'toggle_plan_status') {
    $plan_id = intval($_POST['plan_id'] ?? 0);
    $status = $_POST['status'] ?? '';

    if ($plan_id <= 0 || !in_array($status, ['Active', 'Inactive'])) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid parameters provided.']);
        exit;
    }

    try {
        $stmt = $pdo->prepare("UPDATE fdr_plans SET status = ? WHERE id = ?");
        $stmt->execute([$status, $plan_id]);
        echo json_encode(['status' => 'success', 'message' => 'Plan status updated to ' . $status . '!']);
    } catch (PDOException $e) {
        echo json_encode(['status' => 'error', 'message' => 'Failed to update plan status: ' . $e->getMessage()]);
    }
    exit;
}

// 3. Add DPS Plan
if ($action === 'add_dps_plan') {
    $name = trim($_POST['name'] ?? '');
    $installment_interval = intval($_POST['installment_interval'] ?? 0);
    $total_installment = intval($_POST['total_installment'] ?? 0);
    $per_installment = floatval($_POST['per_installment'] ?? 0);
    $interest_rate = floatval($_POST['interest_rate'] ?? 0);
    $delay_charge_days = intval($_POST['delay_charge_days'] ?? 0);
    $delay_fixed_charge = floatval($_POST['delay_fixed_charge'] ?? 0);
    $delay_percent_charge = floatval($_POST['delay_percent_charge'] ?? 0);

    if (empty($name)) {
        echo json_encode(['status' => 'error', 'message' => 'The plan name is required.']);
        exit;
    }
    if ($installment_interval <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'Installment interval must be at least 1 day.']);
        exit;
    }
    if ($total_installment <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'Total installments must be at least 1.']);
        exit;
    }
    if ($per_installment <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'Amount per installment must be greater than zero.']);
        exit;
    }
    if ($interest_rate < 0 || $interest_rate > 100) {
        echo json_encode(['status' => 'error', 'message' => 'Interest rate must be between 0% and 100%.']);
        exit;
    }
    if ($delay_charge_days < 0) {
        echo json_encode(['status' => 'error', 'message' => 'Delay limit days cannot be negative.']);
        exit;
    }
    if ($delay_fixed_charge < 0) {
        echo json_encode(['status' => 'error', 'message' => 'Fixed charge for delay cannot be negative.']);
        exit;
    }
    if ($delay_percent_charge < 0 || $delay_percent_charge > 100) {
        echo json_encode(['status' => 'error', 'message' => 'Percentage delay charge must be between 0% and 100%.']);
        exit;
    }

    try {
        $stmt = $pdo->prepare("INSERT INTO dps_plans (name, installment_interval, total_installment, per_installment, interest_rate, delay_charge_days, delay_fixed_charge, delay_percent_charge, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'Active')");
        $stmt->execute([$name, $installment_interval, $total_installment, $per_installment, $interest_rate, $delay_charge_days, $delay_fixed_charge, $delay_percent_charge]);
        echo json_encode(['status' => 'success', 'message' => 'DPS plan created successfully!']);
    } catch (PDOException $e) {
        echo json_encode(['status' => 'error', 'message' => 'Failed to save plan: ' . $e->getMessage()]);
    }
    exit;
}

// 4. Toggle DPS Plan Status
if ($action === 'toggle_dps_status') {
    $plan_id = intval($_POST['plan_id'] ?? 0);
    $status = $_POST['status'] ?? '';

    if ($plan_id <= 0 || !in_array($status, ['Active', 'Inactive'])) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid parameters provided.']);
        exit;
    }

    try {
        $stmt = $pdo->prepare("UPDATE dps_plans SET status = ? WHERE id = ?");
        $stmt->execute([$status, $plan_id]);
        echo json_encode(['status' => 'success', 'message' => 'DPS plan status updated to ' . $status . '!']);
    } catch (PDOException $e) {
        echo json_encode(['status' => 'error', 'message' => 'Failed to update plan status: ' . $e->getMessage()]);
    }
    exit;
}

// 5. Add Loan Plan
if ($action === 'add_loan_plan') {
    $name = trim($_POST['name'] ?? '');
    $min_amount = floatval($_POST['min_amount'] ?? 0);
    $max_amount = floatval($_POST['max_amount'] ?? 0);
    $per_installment = floatval($_POST['per_installment'] ?? 0);
    $installment_interval = intval($_POST['installment_interval'] ?? 0);
    $total_installment = intval($_POST['total_installment'] ?? 0);
    $instructions = trim($_POST['instructions'] ?? '');
    $delay_charge_days = intval($_POST['delay_charge_days'] ?? 0);
    $delay_fixed_charge = floatval($_POST['delay_fixed_charge'] ?? 0);
    $delay_percent_charge = floatval($_POST['delay_percent_charge'] ?? 0);
    $form_fields = trim($_POST['form_fields'] ?? '[]');

    if (empty($name)) {
        echo json_encode(['status' => 'error', 'message' => 'The plan name is required.']);
        exit;
    }
    if ($min_amount <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'Minimum loan amount must be greater than zero.']);
        exit;
    }
    if ($max_amount < $min_amount) {
        echo json_encode(['status' => 'error', 'message' => 'Maximum loan amount cannot be less than the minimum.']);
        exit;
    }
    if ($per_installment <= 0 || $per_installment > 100) {
        echo json_encode(['status' => 'error', 'message' => 'Installment percentage must be between 0.01% and 100%.']);
        exit;
    }
    if ($installment_interval <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'Installment interval must be at least 1 day.']);
        exit;
    }
    if ($total_installment <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'Total installments must be at least 1.']);
        exit;
    }
    if ($delay_charge_days < 0) {
        echo json_encode(['status' => 'error', 'message' => 'Delay limit days cannot be negative.']);
        exit;
    }
    if ($delay_fixed_charge < 0) {
        echo json_encode(['status' => 'error', 'message' => 'Fixed delay charge cannot be negative.']);
        exit;
    }
    if ($delay_percent_charge < 0 || $delay_percent_charge > 100) {
        echo json_encode(['status' => 'error', 'message' => 'Percentage delay charge must be between 0% and 100%.']);
        exit;
    }
    
    // Verify JSON structure of fields
    $fields_arr = json_decode($form_fields, true);
    if (!is_array($fields_arr)) {
        $form_fields = '[]';
    }

    try {
        $stmt = $pdo->prepare("INSERT INTO loan_plans (name, min_amount, max_amount, per_installment, installment_interval, total_installment, instructions, delay_charge_days, delay_fixed_charge, delay_percent_charge, form_fields, status) 
                               VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Active')");
        $stmt->execute([
            $name,
            $min_amount,
            $max_amount,
            $per_installment,
            $installment_interval,
            $total_installment,
            $instructions,
            $delay_charge_days,
            $delay_fixed_charge,
            $delay_percent_charge,
            $form_fields
        ]);
        echo json_encode(['status' => 'success', 'message' => 'Loan plan created successfully!']);
    } catch (PDOException $e) {
        echo json_encode(['status' => 'error', 'message' => 'Failed to save loan plan: ' . $e->getMessage()]);
    }
    exit;
}

// 6. Toggle Loan Plan Status
if ($action === 'toggle_loan_status') {
    $plan_id = intval($_POST['plan_id'] ?? 0);
    $status = $_POST['status'] ?? '';

    if ($plan_id <= 0 || !in_array($status, ['Active', 'Inactive'])) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid parameters provided.']);
        exit;
    }

    try {
        $stmt = $pdo->prepare("UPDATE loan_plans SET status = ? WHERE id = ?");
        $stmt->execute([$status, $plan_id]);
        echo json_encode(['status' => 'success', 'message' => 'Loan plan status updated to ' . $status . '!']);
    } catch (PDOException $e) {
        echo json_encode(['status' => 'error', 'message' => 'Failed to update plan status: ' . $e->getMessage()]);
    }
    exit;
}

echo json_encode(['status' => 'error', 'message' => 'Invalid action request.']);
exit;
?>
