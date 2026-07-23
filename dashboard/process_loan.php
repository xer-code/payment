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
if (($settings['config']['loan_module'] ?? 'off') !== 'on') {
    echo json_encode(['status' => 'error', 'message' => 'Loan Module is currently disabled.']);
    exit;
}

$action = $_POST['action'] ?? $_GET['action'] ?? '';

// 1. Apply Loan (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'apply_loan') {
    $plan_id = intval($_POST['plan_id'] ?? 0);
    $amount = floatval($_POST['amount'] ?? 0);
    $user_id = $_SESSION['user_id'];

    if ($plan_id <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid credit plan selection.']);
        exit;
    }

    // Fetch Plan Details
    $stmt = $pdo->prepare("SELECT * FROM loan_plans WHERE id = ? AND status = 'Active'");
    $stmt->execute([$plan_id]);
    $plan = $stmt->fetch();

    if (!$plan) {
        echo json_encode(['status' => 'error', 'message' => 'Selected credit plan is not available or inactive.']);
        exit;
    }

    // Validate limits
    if ($amount < $plan['min_amount'] || $amount > $plan['max_amount']) {
        echo json_encode(['status' => 'error', 'message' => 'Amount must be between $' . number_format($plan['min_amount'], 2) . ' and $' . number_format($plan['max_amount'], 2)]);
        exit;
    }

    // Parse and validate custom form fields
    $form_fields = json_decode($plan['form_fields'] ?? '[]', true) ?? [];
    $user_data = [];

    foreach ($form_fields as $field) {
        $name = $field['name'];
        $label = $field['label'];
        $required = $field['required'] ?? false;

        if ($field['type'] === 'file') {
            if (isset($_FILES[$name]) && $_FILES[$name]['error'] === UPLOAD_ERR_OK) {
                $file_tmp = $_FILES[$name]['tmp_name'];
                $file_name = time() . '_' . basename($_FILES[$name]['name']);
                $upload_dir = '../assets/uploads/';
                if (!file_exists($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }
                $upload_path = $upload_dir . $file_name;
                if (move_uploaded_file($file_tmp, $upload_path)) {
                    $user_data[$name] = [
                        'label' => $label,
                        'value' => 'assets/uploads/' . $file_name,
                        'type' => 'file'
                    ];
                } else {
                    echo json_encode(['status' => 'error', 'message' => "Failed to upload collateral file for field '{$label}'."]);
                    exit;
                }
            } else {
                if ($required) {
                    echo json_encode(['status' => 'error', 'message' => "The requirements file '{$label}' is required."]);
                    exit;
                }
            }
        } else {
            $val = trim($_POST[$name] ?? '');
            if (empty($val) && $required) {
                echo json_encode(['status' => 'error', 'message' => "The field '{$label}' is required."]);
                exit;
            }
            $user_data[$name] = [
                'label' => $label,
                'value' => $val,
                'type' => $field['type']
            ];
        }
    }

    // Generate unique loan UID
    $unique = false;
    $loan_uid = '';
    while (!$unique) {
        $loan_uid = 'LN-' . mt_rand(100000, 999999);
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM user_loans WHERE loan_uid = ?");
        $stmt->execute([$loan_uid]);
        if (intval($stmt->fetchColumn()) === 0) {
            $unique = true;
        }
    }

    // Compute flat per_installment amount based on percentage
    $per_installment_pct = floatval($plan['per_installment']);
    $per_installment_flat = $amount * ($per_installment_pct / 100);

    try {
        $stmt = $pdo->prepare("INSERT INTO user_loans (loan_uid, user_id, plan_id, amount, per_installment, total_installments, given_installments, delay_charge_days, delay_fixed_charge, delay_percent_charge, next_installment_date, user_data, status) 
                               VALUES (?, ?, ?, ?, ?, ?, 0, ?, ?, ?, NULL, ?, 'Pending')");
        $stmt->execute([
            $loan_uid,
            $user_id,
            $plan_id,
            $amount,
            $per_installment_flat,
            $plan['total_installment'],
            $plan['delay_charge_days'],
            $plan['delay_fixed_charge'],
            $plan['delay_percent_charge'],
            json_encode($user_data)
        ]);

        echo json_encode(['status' => 'success', 'message' => 'Credit application submitted successfully! Pending administrator review.']);
    } catch (PDOException $e) {
        echo json_encode(['status' => 'error', 'message' => 'Failed to log loan request: ' . $e->getMessage()]);
    }
    exit;
}

// 2. Repayments History (GET)
if ($_SERVER['REQUEST_METHOD'] === 'GET' && $action === 'history') {
    $loan_id = intval($_GET['loan_id'] ?? 0);
    $user_id = $_SESSION['user_id'];

    if ($loan_id <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid request target.']);
        exit;
    }

    try {
        // Authenticate ownership
        $stmt = $pdo->prepare("SELECT id FROM user_loans WHERE id = ? AND user_id = ?");
        $stmt->execute([$loan_id, $user_id]);
        if (!$stmt->fetch()) {
            echo json_encode(['status' => 'error', 'message' => 'Unauthorized access to loan details.']);
            exit;
        }

        // Fetch logs
        $stmt = $pdo->prepare("SELECT * FROM loan_installments WHERE loan_id = ? ORDER BY installment_num DESC");
        $stmt->execute([$loan_id]);
        $installments = $stmt->fetchAll();

        echo json_encode(['status' => 'success', 'data' => $installments]);
    } catch (PDOException $e) {
        echo json_encode(['status' => 'error', 'message' => 'Failed to query repayment ledger: ' . $e->getMessage()]);
    }
    exit;
}

echo json_encode(['status' => 'error', 'message' => 'Invalid action request.']);
exit;
?>
