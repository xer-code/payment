<?php
require_once '../includes/admin_auth_check.php';
/**
 * save_withdrawal.php — ApexBank Withdrawal & Method Management AJAX Controller
 */
header('Content-Type: application/json');



function resp($ok, $msg, $data = []) {
    echo json_encode(array_merge(['success' => $ok, 'message' => $msg], $data));
    exit;
}

// Ensure withdrawal logo upload dir exists
$logo_dir = __DIR__ . '/../assets/images/withdrawals/';
if (!is_dir($logo_dir)) mkdir($logo_dir, 0755, true);

$action = $_POST['action'] ?? $_GET['action'] ?? '';

// ═══════════════════════════════════════════════
//  WITHDRAWAL METHOD ACTIONS
// ═══════════════════════════════════════════════

if ($action === 'save_method') {
    $id             = intval($_POST['id'] ?? 0);
    $name           = trim($_POST['name'] ?? '');
    $currency       = strtoupper(trim($_POST['currency'] ?? ''));
    $rate           = floatval($_POST['rate'] ?? 1.000000);
    $min_limit      = floatval($_POST['min_limit'] ?? 1.0000);
    $max_limit      = floatval($_POST['max_limit'] ?? 10000.0000);
    $fixed_charge   = floatval($_POST['fixed_charge'] ?? 0.0000);
    $percent_charge = floatval($_POST['percent_charge'] ?? 0.0000);
    $instructions   = trim($_POST['instructions'] ?? '');
    $form_fields    = trim($_POST['form_fields'] ?? '[]');
    $status         = $_POST['status'] ?? 'Active';

    if (!$name) resp(false, 'Method name is required.');
    if (!$currency) resp(false, 'Currency is required.');
    if ($min_limit < 0 || $max_limit < 0) resp(false, 'Limits must be positive values.');
    if ($min_limit > $max_limit) resp(false, 'Minimum limit cannot be greater than Maximum limit.');
    if ($fixed_charge < 0 || $percent_charge < 0) resp(false, 'Charges must be positive values.');
    if ($rate <= 0) resp(false, 'Exchange rate must be greater than 0.');

    // Validate form_fields JSON
    if (!json_decode($form_fields)) $form_fields = '[]';

    // Handle logo upload
    $logo_val = null;
    if (!empty($_FILES['logo']['name'])) {
        $ext = strtolower(pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg','jpeg','png','webp','svg'])) {
            resp(false, 'Invalid logo format. Use JPG, PNG, WEBP, or SVG.');
        }
        $slug = $id ? $pdo->query("SELECT slug FROM withdrawal_methods WHERE id=$id")->fetchColumn() : 'withdraw_' . time();
        if (!$slug) {
            $slug = strtolower(preg_replace('/[^a-z0-9]+/', '_', $name)) . '_' . time();
        }
        $filename = $slug . '.' . $ext;
        if (move_uploaded_file($_FILES['logo']['tmp_name'], $logo_dir . $filename)) {
            $logo_val = 'assets/images/withdrawals/' . $filename;
        } else {
            resp(false, 'Failed to save logo file.');
        }
    }

    if ($id) {
        if ($logo_val) {
            $pdo->prepare("UPDATE withdrawal_methods SET name=?, currency=?, rate=?, min_limit=?, max_limit=?, fixed_charge=?, percent_charge=?, instructions=?, form_fields=?, status=?, logo=?, updated_at=NOW() WHERE id=?")
                ->execute([$name, $currency, $rate, $min_limit, $max_limit, $fixed_charge, $percent_charge, $instructions, $form_fields, $status, $logo_val, $id]);
        } else {
            $pdo->prepare("UPDATE withdrawal_methods SET name=?, currency=?, rate=?, min_limit=?, max_limit=?, fixed_charge=?, percent_charge=?, instructions=?, form_fields=?, status=?, updated_at=NOW() WHERE id=?")
                ->execute([$name, $currency, $rate, $min_limit, $max_limit, $fixed_charge, $percent_charge, $instructions, $form_fields, $status, $id]);
        }
        resp(true, "Withdrawal method '$name' updated.");
    } else {
        $slug = strtolower(preg_replace('/[^a-z0-9]+/', '_', $name)) . '_' . time();
        $pdo->prepare("INSERT INTO withdrawal_methods (name, slug, logo, currency, rate, min_limit, max_limit, fixed_charge, percent_charge, instructions, form_fields, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)")
            ->execute([$name, $slug, $logo_val, $currency, $rate, $min_limit, $max_limit, $fixed_charge, $percent_charge, $instructions, $form_fields, $status]);
        resp(true, "Withdrawal method '$name' created.", ['id' => $pdo->lastInsertId()]);
    }
}

if ($action === 'delete_method') {
    $id = intval($_POST['id'] ?? 0);
    if (!$id) resp(false, 'Invalid ID.');
    $count = $pdo->prepare("SELECT COUNT(*) FROM withdrawals WHERE method_id=?");
    $count->execute([$id]);
    if ($count->fetchColumn() > 0) {
        resp(false, 'Cannot delete: this method has associated withdrawal requests.');
    }
    $pdo->prepare("DELETE FROM withdrawal_methods WHERE id=?")->execute([$id]);
    resp(true, 'Withdrawal method deleted.');
}

if ($action === 'toggle_method') {
    $id = intval($_POST['id'] ?? 0);
    $current = $_POST['current'] ?? 'Active';
    $new_status = ($current === 'Active') ? 'Inactive' : 'Active';
    if (!$id) resp(false, 'Invalid ID.');
    $pdo->prepare("UPDATE withdrawal_methods SET status=?, updated_at=NOW() WHERE id=?")->execute([$new_status, $id]);
    resp(true, "Withdrawal method status set to '$new_status'.", ['new_status' => $new_status]);
}

// ═══════════════════════════════════════════════
//  WITHDRAWAL QUEUE ACTIONS
// ═══════════════════════════════════════════════

if ($action === 'approve_withdrawal') {
    $id       = intval($_POST['id'] ?? 0);
    $feedback = trim($_POST['feedback'] ?? 'Withdrawal approved.');
    if (!$id) resp(false, 'Invalid withdrawal ID.');

    $w = $pdo->prepare("SELECT * FROM withdrawals WHERE id=?");
    $w->execute([$id]);
    $withdrawal = $w->fetch(PDO::FETCH_ASSOC);
    if (!$withdrawal) resp(false, 'Withdrawal request not found.');
    if ($withdrawal['status'] !== 'Pending') resp(false, 'Only pending withdrawals can be approved.');

    // Update status to Approved. Funds are already deducted upon user request creation.
    $pdo->prepare("UPDATE withdrawals SET status='Approved', admin_feedback=?, approved_at=NOW() WHERE id=?")
        ->execute([$feedback, $id]);

    resp(true, "Withdrawal request approved successfully.", ['new_status' => 'Approved']);
}

if ($action === 'reject_withdrawal') {
    $id       = intval($_POST['id'] ?? 0);
    $feedback = trim($_POST['feedback'] ?? 'Withdrawal rejected by administrator.');
    if (!$id) resp(false, 'Invalid withdrawal ID.');

    $w = $pdo->prepare("SELECT * FROM withdrawals WHERE id=?");
    $w->execute([$id]);
    $withdrawal = $w->fetch(PDO::FETCH_ASSOC);
    if (!$withdrawal) resp(false, 'Withdrawal request not found.');
    if ($withdrawal['status'] !== 'Pending') resp(false, 'Only pending withdrawals can be rejected.');

    $pdo->beginTransaction();
    try {
        // Refund the user wallet (adding back the base requested amount)
        $pdo->prepare("UPDATE users SET balance = balance + ? WHERE id=?")
            ->execute([$withdrawal['amount'], $withdrawal['user_id']]);

        // Update status to Rejected
        $pdo->prepare("UPDATE withdrawals SET status='Rejected', admin_feedback=?, approved_at=NOW() WHERE id=?")
            ->execute([$feedback, $id]);

        $pdo->commit();
        resp(true, "Withdrawal rejected and refund of \${$withdrawal['amount']} credited back to user balance.", ['new_status' => 'Rejected']);
    } catch (Exception $e) {
        $pdo->rollBack();
        resp(false, 'Database transaction failed: ' . $e->getMessage());
    }
}

if ($action === 'get_withdrawal') {
    $id = intval($_GET['id'] ?? 0);
    if (!$id) resp(false, 'Invalid ID.');
    $stmt = $pdo->prepare("
        SELECT w.*,
               CONCAT(u.first_name,' ',u.last_name) AS user_name,
               u.email AS user_email, u.account_number, u.balance AS user_balance,
               m.name AS method_name, m.logo AS method_logo
        FROM withdrawals w
        JOIN users u ON u.id = w.user_id
        JOIN withdrawal_methods m ON m.id = w.method_id
        WHERE w.id = ?
    ");
    $stmt->execute([$id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) resp(false, 'Withdrawal not found.');
    resp(true, 'ok', ['withdrawal' => $row]);
}

resp(false, 'Unknown action.');
