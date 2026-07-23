<?php
require_once '../includes/admin_auth_check.php';
/**
 * save_deposit.php — ApexBank Deposit & Gateway Management AJAX Controller
 */
header('Content-Type: application/json');



function resp($ok, $msg, $data = []) {
    echo json_encode(array_merge(['success' => $ok, 'message' => $msg], $data));
    exit;
}

// Ensure gateway logo upload dir exists
$logo_dir = __DIR__ . '/../assets/images/gateways/';
if (!is_dir($logo_dir)) mkdir($logo_dir, 0755, true);

$action = $_POST['action'] ?? $_GET['action'] ?? '';

// ═══════════════════════════════════════════════
//  AUTOMATIC GATEWAY ACTIONS
// ═══════════════════════════════════════════════

if ($action === 'save_gateway') {
    $id     = intval($_POST['id'] ?? 0);
    $status = $_POST['status'] ?? 'Inactive';
    if (!$id) resp(false, 'Invalid gateway ID.');

    // Build credentials JSON from posted fields
    $creds = [];
    foreach ($_POST as $k => $v) {
        if (str_starts_with($k, 'cred_')) {
            $creds[substr($k, 5)] = trim($v);
        }
    }

    // Handle logo upload
    $logo_sql = '';
    $logo_params = [];
    if (!empty($_FILES['logo']['name'])) {
        $ext  = strtolower(pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg','jpeg','png','webp','svg'];
        if (!in_array($ext, $allowed)) resp(false, 'Invalid logo format. Use JPG, PNG, WEBP, or SVG.');
        $gw = $pdo->query("SELECT slug FROM payment_gateways WHERE id = $id")->fetch(PDO::FETCH_ASSOC);
        $filename = $gw['slug'] . '.' . $ext;
        if (!move_uploaded_file($_FILES['logo']['tmp_name'], $logo_dir . $filename)) {
            resp(false, 'Failed to upload logo.');
        }
        $logo_sql = ', logo = ?';
        $logo_params = ['assets/images/gateways/' . $filename];
    }

    $params = array_merge([$status, json_encode($creds)], $logo_params, [$id]);
    $pdo->prepare("UPDATE payment_gateways SET status=?, credentials=? $logo_sql, updated_at=NOW() WHERE id=?")->execute($params);
    resp(true, 'Gateway configuration saved successfully.');
}

if ($action === 'toggle_gateway') {
    $id         = intval($_POST['id'] ?? 0);
    $new_status = ($_POST['current'] ?? 'Active') === 'Active' ? 'Inactive' : 'Active';
    if (!$id) resp(false, 'Invalid ID.');
    $pdo->prepare("UPDATE payment_gateways SET status=?, updated_at=NOW() WHERE id=?")->execute([$new_status, $id]);
    resp(true, "Gateway " . ($new_status === 'Active' ? 'enabled' : 'disabled') . ".", ['new_status' => $new_status]);
}

// ═══════════════════════════════════════════════
//  GATEWAY CURRENCY ACTIONS
// ═══════════════════════════════════════════════

if ($action === 'save_currency') {
    $id             = intval($_POST['id'] ?? 0);   // 0 = add new
    $gateway_id     = intval($_POST['gateway_id'] ?? 0);
    $name           = trim($_POST['name'] ?? '');
    $currency_code  = strtoupper(trim($_POST['currency_code'] ?? ''));
    $symbol         = trim($_POST['symbol'] ?? '$');
    $min_amount     = floatval($_POST['min_amount'] ?? 1);
    $max_amount     = floatval($_POST['max_amount'] ?? 10000);
    $fixed_charge   = floatval($_POST['fixed_charge'] ?? 0);
    $percent_charge = floatval($_POST['percent_charge'] ?? 0);
    $rate           = floatval($_POST['rate'] ?? 1);

    if (!$name || !$currency_code || !$gateway_id) resp(false, 'Name, currency code, and gateway are required.');

    if ($id) {
        $pdo->prepare("UPDATE gateway_currencies SET name=?, currency_code=?, symbol=?, min_amount=?, max_amount=?, fixed_charge=?, percent_charge=?, rate=? WHERE id=?")
            ->execute([$name, $currency_code, $symbol, $min_amount, $max_amount, $fixed_charge, $percent_charge, $rate, $id]);
        resp(true, 'Currency updated.', ['id' => $id]);
    } else {
        $pdo->prepare("INSERT INTO gateway_currencies (gateway_id, name, currency_code, symbol, min_amount, max_amount, fixed_charge, percent_charge, rate) VALUES (?,?,?,?,?,?,?,?,?)")
            ->execute([$gateway_id, $name, $currency_code, $symbol, $min_amount, $max_amount, $fixed_charge, $percent_charge, $rate]);
        resp(true, 'Currency added.', ['id' => $pdo->lastInsertId()]);
    }
}

if ($action === 'delete_currency') {
    $id = intval($_POST['id'] ?? 0);
    if (!$id) resp(false, 'Invalid ID.');
    $pdo->prepare("DELETE FROM gateway_currencies WHERE id=?")->execute([$id]);
    resp(true, 'Currency removed.');
}

if ($action === 'list_currencies') {
    $gid  = intval($_GET['gateway_id'] ?? 0);
    $rows = $pdo->prepare("SELECT * FROM gateway_currencies WHERE gateway_id=? ORDER BY id ASC");
    $rows->execute([$gid]);
    resp(true, 'ok', ['currencies' => $rows->fetchAll(PDO::FETCH_ASSOC)]);
}

// ═══════════════════════════════════════════════
//  MANUAL GATEWAY ACTIONS
// ═══════════════════════════════════════════════

if ($action === 'save_manual_gateway') {
    $id           = intval($_POST['id'] ?? 0);
    $name         = trim($_POST['name'] ?? '');
    $instructions = trim($_POST['instructions'] ?? '');
    $form_fields  = trim($_POST['form_fields'] ?? '[]');
    $status       = $_POST['status'] ?? 'Active';

    if (!$name) resp(false, 'Gateway name is required.');

    // Validate form_fields JSON
    if (!json_decode($form_fields)) $form_fields = '[]';

    // Handle logo upload
    $logo_val = null;
    if (!empty($_FILES['logo']['name'])) {
        $ext = strtolower(pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg','jpeg','png','webp','svg'])) resp(false, 'Invalid logo format.');
        $slug = $id ? $pdo->query("SELECT slug FROM payment_gateways WHERE id=$id")->fetchColumn() : 'manual_' . time();
        $filename = $slug . '.' . $ext;
        move_uploaded_file($_FILES['logo']['tmp_name'], $logo_dir . $filename);
        $logo_val = 'assets/images/gateways/' . $filename;
    }

    if ($id) {
        if ($logo_val) {
            $pdo->prepare("UPDATE payment_gateways SET name=?, instructions=?, form_fields=?, status=?, logo=?, updated_at=NOW() WHERE id=?")
                ->execute([$name, $instructions, $form_fields, $status, $logo_val, $id]);
        } else {
            $pdo->prepare("UPDATE payment_gateways SET name=?, instructions=?, form_fields=?, status=?, updated_at=NOW() WHERE id=?")
                ->execute([$name, $instructions, $form_fields, $status, $id]);
        }
        resp(true, "Manual gateway '$name' updated.");
    } else {
        $slug = strtolower(preg_replace('/[^a-z0-9]+/', '_', $name)) . '_' . time();
        $pdo->prepare("INSERT INTO payment_gateways (name, slug, type, instructions, form_fields, status, logo, sort_order) VALUES (?, ?, 'manual', ?, ?, ?, ?, 99)")
            ->execute([$name, $slug, $instructions, $form_fields, $status, $logo_val]);
        resp(true, "Manual gateway '$name' created.", ['id' => $pdo->lastInsertId()]);
    }
}

if ($action === 'delete_manual_gateway') {
    $id = intval($_POST['id'] ?? 0);
    if (!$id) resp(false, 'Invalid ID.');
    $count = $pdo->prepare("SELECT COUNT(*) FROM deposits WHERE gateway_id=?");
    $count->execute([$id]);
    if ($count->fetchColumn() > 0) resp(false, 'Cannot delete: gateway has associated deposit records.');
    $pdo->prepare("DELETE FROM payment_gateways WHERE id=? AND type='manual'")->execute([$id]);
    resp(true, 'Manual gateway deleted.');
}

// ═══════════════════════════════════════════════
//  DEPOSIT ACTIONS
// ═══════════════════════════════════════════════

if ($action === 'approve_deposit') {
    $id       = intval($_POST['id'] ?? 0);
    $feedback = trim($_POST['feedback'] ?? 'Deposit approved and wallet credited.');
    if (!$id) resp(false, 'Invalid deposit ID.');

    $dep = $pdo->prepare("SELECT * FROM deposits WHERE id=?");
    $dep->execute([$id]);
    $deposit = $dep->fetch(PDO::FETCH_ASSOC);
    if (!$deposit) resp(false, 'Deposit not found.');
    if ($deposit['status'] !== 'Pending') resp(false, 'Only pending deposits can be approved.');

    // Credit user wallet
    $pdo->prepare("UPDATE users SET balance = balance + ? WHERE id=?")->execute([$deposit['final_amount'], $deposit['user_id']]);
    // Update deposit status
    $pdo->prepare("UPDATE deposits SET status='Approved', admin_feedback=?, approved_at=NOW() WHERE id=?")->execute([$feedback, $id]);

    resp(true, "Deposit approved. \${$deposit['final_amount']} credited to wallet.", ['new_status' => 'Approved']);
}

if ($action === 'reject_deposit') {
    $id       = intval($_POST['id'] ?? 0);
    $feedback = trim($_POST['feedback'] ?? 'Deposit rejected by administrator.');
    if (!$id) resp(false, 'Invalid deposit ID.');

    $dep = $pdo->prepare("SELECT * FROM deposits WHERE id=?");
    $dep->execute([$id]);
    $deposit = $dep->fetch(PDO::FETCH_ASSOC);
    if (!$deposit) resp(false, 'Deposit not found.');
    if ($deposit['status'] !== 'Pending') resp(false, 'Only pending deposits can be rejected.');

    $pdo->prepare("UPDATE deposits SET status='Rejected', admin_feedback=?, approved_at=NOW() WHERE id=?")->execute([$feedback, $id]);
    resp(true, 'Deposit rejected.', ['new_status' => 'Rejected']);
}

if ($action === 'get_deposit') {
    $id = intval($_GET['id'] ?? 0);
    if (!$id) resp(false, 'Invalid ID.');
    $stmt = $pdo->prepare("
        SELECT d.*,
               CONCAT(u.first_name,' ',u.last_name) AS user_name,
               u.email AS user_email, u.account_number,
               g.name AS gateway_name, g.type AS gateway_type, g.slug AS gateway_slug,
               gc.name AS currency_name
        FROM deposits d
        JOIN users u ON u.id = d.user_id
        JOIN payment_gateways g ON g.id = d.gateway_id
        LEFT JOIN gateway_currencies gc ON gc.id = d.gateway_currency_id
        WHERE d.id = ?
    ");
    $stmt->execute([$id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) resp(false, 'Deposit not found.');
    resp(true, 'ok', ['deposit' => $row]);
}

resp(false, 'Unknown action.');
