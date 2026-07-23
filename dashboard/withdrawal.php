<?php
require_once '../includes/auth_check.php';

require_once '../includes/mail_helper.php';

// Handle POST request to submit a withdrawal (Stage 1: Generate Code)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'submit_withdrawal') {
    header('Content-Type: application/json');
    $method_id = intval($_POST['method_id'] ?? 0);
    $amount = floatval($_POST['amount'] ?? 0);
    
    if ($method_id <= 0 || $amount <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'Please select a withdrawal method and enter a valid amount.']);
        exit;
    }
    
    // Fetch method
    $stmt = $pdo->prepare("SELECT * FROM withdrawal_methods WHERE id = ? AND status = 'Active'");
    $stmt->execute([$method_id]);
    $method = $stmt->fetch();
    
    if (!$method) {
        echo json_encode(['status' => 'error', 'message' => 'Selected withdrawal method is inactive or not found.']);
        exit;
    }
    
    // Validate limits
    if ($amount < $method['min_limit'] || $amount > $method['max_limit']) {
        echo json_encode(['status' => 'error', 'message' => "Amount must be between " . number_format($method['min_limit'], 2) . " and " . number_format($method['max_limit'], 2) . " {$method['currency']}."]);
        exit;
    }
    
    // Check user balance
    if ($amount > $current_user['balance']) {
        echo json_encode(['status' => 'error', 'message' => 'Insufficient balance to request this withdrawal.']);
        exit;
    }
    
    // Parse form fields
    $form_fields = json_decode($method['form_fields'] ?? '[]', true) ?? [];
    $user_data = [];
    
    foreach ($form_fields as $field) {
        $name = $field['name'];
        $label = $field['label'];
        $required = $field['required'] ?? false;
        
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
    
    // Calculate charges
    $fixed_charge = floatval($method['fixed_charge']);
    $percent_charge = floatval($method['percent_charge']);
    $charge = $fixed_charge + ($amount * $percent_charge / 100);
    $final_amount = $amount - $charge;
    
    if ($final_amount <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'Amount is too low to cover the processing fees.']);
        exit;
    }
    
    // Generate code and save transaction detail in session
    $code = strval(mt_rand(100000, 999999));
    $_SESSION['withdrawal_verification'] = [
        'method_id' => $method_id,
        'amount' => $amount,
        'charge' => $charge,
        'rate' => $method['rate'],
        'final_amount' => $final_amount,
        'currency' => $method['currency'],
        'user_data' => $user_data,
        'code' => $code,
        'expires_at' => time() + 900 // 15 mins
    ];
    
    // Dispatch verification code to user's registered email
    $email_message = "
        <p style='font-size: 14px; margin-bottom: 10px;'>Hello " . htmlspecialchars($current_user['first_name']) . ",</p>
        <p style='font-size: 13px; line-height: 1.5;'>Please use the verification code below to authorize your withdrawal request of <strong>$" . number_format($amount, 2) . "</strong>.</p>
        <div style='background: #0E1626; border: 1px solid #10b981; border-radius: 8px; padding: 15px; margin: 20px 0; text-align: center;'>
            <span style='font-family: monospace; font-size: 24px; font-weight: bold; letter-spacing: 5px; color: #10b981;'>{$code}</span>
        </div>
        <p style='font-size: 11px; color: #6b7280; margin-top: 15px;'>This code is valid for 15 minutes. If you did not request this withdrawal, please secure your account immediately.</p>
    ";
    
    if (sendSystemEmail($current_user['email'], "Authorize Withdrawal Request - ApexBank", $email_message, $current_user['first_name'])) {
        echo json_encode(['status' => 'verify', 'message' => 'A verification code has been sent to your email.', 'amount' => number_format($amount, 2)]);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Failed to send verification email. Please try again.']);
    }
    exit;
}

// Handle POST request to confirm a withdrawal (Stage 2: Verify Code and Save)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'confirm_withdrawal') {
    header('Content-Type: application/json');
    $verify_data = $_SESSION['withdrawal_verification'] ?? null;
    $code = trim($_POST['code'] ?? '');
    
    if (!$verify_data) {
        echo json_encode(['status' => 'error', 'message' => 'No active withdrawal request found. Please start over.']);
        exit;
    }
    
    if (empty($code)) {
        echo json_encode(['status' => 'error', 'message' => 'Please enter the verification code.']);
        exit;
    }
    
    if (time() > $verify_data['expires_at']) {
        echo json_encode(['status' => 'error', 'message' => 'Verification code has expired. Please request a new code.']);
        exit;
    }
    
    if ($code !== $verify_data['code']) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid verification code. Please check and try again.']);
        exit;
    }
    
    // Generate unique TRX-ID
    do {
        $trx_id = 'TRX-' . strtoupper(bin2hex(random_bytes(4)));
        $check = $pdo->prepare("SELECT COUNT(*) FROM withdrawals WHERE trx_id = ?");
        $check->execute([$trx_id]);
    } while ($check->fetchColumn() > 0);
    
    try {
        $pdo->beginTransaction();
        
        // Re-check user balance to prevent double spent race conditions
        $stmt = $pdo->prepare("SELECT balance FROM users WHERE id = ? FOR UPDATE");
        $stmt->execute([$_SESSION['user_id']]);
        $user_balance = floatval($stmt->fetchColumn());
        
        if ($verify_data['amount'] > $user_balance) {
            throw new Exception("Insufficient balance to request this withdrawal.");
        }
        
        // Deduct balance from user
        $stmt = $pdo->prepare("UPDATE users SET balance = balance - ? WHERE id = ?");
        $stmt->execute([$verify_data['amount'], $_SESSION['user_id']]);
        
        // Insert withdrawal request
        $stmt = $pdo->prepare("INSERT INTO withdrawals (trx_id, user_id, method_id, amount, charge, rate, final_amount, currency, symbol, user_data, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, '$', ?, 'Pending')");
        $stmt->execute([
            $trx_id,
            $_SESSION['user_id'],
            $verify_data['method_id'],
            $verify_data['amount'],
            $verify_data['charge'],
            $verify_data['rate'],
            $verify_data['final_amount'],
            $verify_data['currency'],
            json_encode($verify_data['user_data'])
        ]);
        
        $pdo->commit();
        
        // Clear session cache
        unset($_SESSION['withdrawal_verification']);
        
        echo json_encode(['status' => 'success', 'message' => 'Withdrawal request submitted successfully. Balance has been debited.']);
        exit;
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        echo json_encode(['status' => 'error', 'message' => 'Error: ' . $e->getMessage()]);
        exit;
    }
}

// Handle POST request to resend withdrawal code
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'resend_code') {
    header('Content-Type: application/json');
    $verify_data = $_SESSION['withdrawal_verification'] ?? null;
    
    if (!$verify_data) {
        echo json_encode(['status' => 'error', 'message' => 'No active withdrawal request found. Please start over.']);
        exit;
    }
    
    // Generate new code
    $code = strval(mt_rand(100000, 999999));
    $_SESSION['withdrawal_verification']['code'] = $code;
    $_SESSION['withdrawal_verification']['expires_at'] = time() + 900;
    
    $email_message = "
        <p style='font-size: 14px; margin-bottom: 10px;'>Hello " . htmlspecialchars($current_user['first_name']) . ",</p>
        <p style='font-size: 13px; line-height: 1.5;'>Please use the verification code below to authorize your withdrawal request of <strong>$" . number_format($verify_data['amount'], 2) . "</strong>.</p>
        <div style='background: #0E1626; border: 1px solid #10b981; border-radius: 8px; padding: 15px; margin: 20px 0; text-align: center;'>
            <span style='font-family: monospace; font-size: 24px; font-weight: bold; letter-spacing: 5px; color: #10b981;'>{$code}</span>
        </div>
        <p style='font-size: 11px; color: #6b7280; margin-top: 15px;'>This code is valid for 15 minutes.</p>
    ";
    
    if (sendSystemEmail($current_user['email'], "Authorize Withdrawal Request - ApexBank", $email_message, $current_user['first_name'])) {
        echo json_encode(['status' => 'success', 'message' => 'A new verification code has been sent to your email.']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Failed to send verification email.']);
    }
    exit;
}

// Fetch active withdrawal methods
$methods = $pdo->query("SELECT * FROM withdrawal_methods WHERE status='Active' ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);

// Fetch user withdrawals
$stmt = $pdo->prepare("SELECT w.*, m.name as method_name FROM withdrawals w JOIN withdrawal_methods m ON w.method_id = m.id WHERE w.user_id = ? ORDER BY w.id DESC");
$stmt->execute([$_SESSION['user_id']]);
$user_withdrawals = $stmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = "Withdrawal | ApexBank Dashboard";
$path_prefix = "../";
include '../includes/head.php';
?>

<div class="flex min-h-screen bg-brand-lightbg dark:bg-brand-deep">
    <!-- Sidebar -->
    <?php include '../includes/dashboard-sidebar.php'; ?>
    
    <!-- Content Area -->
    <div class="flex-grow lg:pl-64 flex flex-col min-h-screen">
        <!-- Dashboard Header -->
        <?php include '../includes/dashboard-header.php'; ?>
        
        <!-- Page Body -->
        <main class="flex-grow p-4 lg:p-8 space-y-6 page-fade-in text-slate-800 dark:text-slate-200">
            <div class="flex justify-between items-center">
                <div>
                    <h1 class="font-display font-extrabold text-xl sm:text-2xl text-slate-900 dark:text-white flex items-center gap-2">
                        <i class="fa-solid fa-circle-minus text-brand-emerald"></i>
                        <span>Withdraw Funds</span>
                    </h1>
                    <p class="text-xs text-slate-400">Request outbound withdrawals to your external bank accounts, electronic wallets, or crypto cards.</p>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
                <!-- Main Form Section -->
                <div class="lg:col-span-2 bg-white dark:bg-brand-secondary border border-slate-100 dark:border-slate-800 rounded-3xl p-6 sm:p-8 shadow-premium space-y-6">
                    <div class="space-y-4">
                        <h3 class="font-display font-bold text-sm text-slate-900 dark:text-white uppercase tracking-wider">1. Select Withdrawal Method</h3>
                        
                        <?php if (empty($methods)): ?>
                            <div class="p-8 text-center text-slate-500 border border-dashed border-slate-200 dark:border-slate-800 rounded-2xl">
                                <i class="fa-solid fa-ban text-2xl mb-2 block"></i>
                                No active withdrawal methods are configured by administration.
                            </div>
                        <?php else: ?>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <?php foreach ($methods as $m): ?>
                                    <button type="button" class="method-select-btn border border-slate-200 dark:border-slate-800 rounded-2xl p-4 text-left hover:border-brand-emerald bg-slate-50 dark:bg-brand-deep/30 transition flex items-center gap-3 w-full" data-id="<?= $m['id'] ?>">
                                        <div class="w-10 h-10 rounded-xl bg-white/5 flex items-center justify-center flex-shrink-0">
                                            <?php if ($m['logo'] && file_exists('../' . $m['logo'])): ?>
                                                <img src="../<?= htmlspecialchars($m['logo']) ?>" class="w-full h-full object-contain p-1">
                                            <?php else: ?>
                                                <i class="fa-solid fa-money-bill-transfer text-brand-emerald text-lg"></i>
                                            <?php endif; ?>
                                        </div>
                                        <div>
                                            <p class="font-bold text-xs text-slate-900 dark:text-white"><?= htmlspecialchars($m['name']) ?></p>
                                            <p class="text-[9px] text-slate-400 font-mono">Limit: <?= number_format($m['min_limit']) ?> – <?= number_format($m['max_limit']) ?> <?= htmlspecialchars($m['currency']) ?></p>
                                        </div>
                                    </button>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Withdrawal Form Wrapper (hidden until method is selected) -->
                    <div id="withdrawal-form-wrapper" class="hidden border-t border-slate-100 dark:border-slate-800 pt-6 space-y-4">
                        <h3 class="font-display font-bold text-sm text-slate-900 dark:text-white uppercase tracking-wider">2. Configure Amount & Credentials</h3>
                        
                        <!-- Dynamic instructions banner -->
                        <div id="instructions-container" class="hidden p-4 rounded-2xl bg-brand-emerald/10 border border-brand-emerald/20 text-xs text-slate-650 dark:text-slate-300 space-y-2">
                            <h4 class="font-bold text-slate-900 dark:text-white flex items-center gap-1.5"><i class="fa-solid fa-circle-info"></i> Details & Instructions</h4>
                            <div id="method-instructions" class="prose prose-xs dark:prose-invert max-w-none"></div>
                        </div>

                        <!-- Calculations preview box -->
                        <div class="p-4 rounded-2xl bg-slate-50 dark:bg-brand-deep border border-slate-200 dark:border-slate-800 grid grid-cols-2 sm:grid-cols-4 gap-4 text-xs">
                            <div>
                                <p class="text-[9px] text-slate-400 uppercase font-semibold">Min - Max Limit</p>
                                <p class="font-bold text-slate-800 dark:text-white mt-0.5" id="calc-limits">-</p>
                            </div>
                            <div>
                                <p class="text-[9px] text-slate-400 uppercase font-semibold">Processing Fee</p>
                                <p class="font-bold text-slate-800 dark:text-white mt-0.5" id="calc-fees">-</p>
                            </div>
                            <div>
                                <p class="text-[9px] text-slate-400 uppercase font-semibold">Estimated Charge</p>
                                <p class="font-bold text-red-500 mt-0.5" id="calc-total-charge">$0.00</p>
                            </div>
                            <div>
                                <p class="text-[9px] text-slate-400 uppercase font-semibold">Net Receivable</p>
                                <p class="font-bold text-brand-emerald mt-0.5" id="calc-receivable">$0.00</p>
                            </div>
                        </div>

                        <form id="withdrawal-submission-form" class="space-y-4 text-xs">
                            <input type="hidden" name="action" value="submit_withdrawal">
                            <input type="hidden" name="method_id" id="selected-method-id">

                            <div>
                                <label class="block text-[10px] text-slate-400 uppercase tracking-wider font-semibold mb-1">Withdrawal Amount *</label>
                                <input type="number" step="any" min="0.01" name="amount" id="withdrawal-amount-input" required placeholder="0.00" class="bg-slate-50 dark:bg-brand-deep border border-slate-200 dark:border-slate-800 text-slate-800 dark:text-slate-200 placeholder-slate-400 rounded-lg px-3 py-2 text-xs focus:outline-none focus:ring-1 focus:ring-brand-emerald w-full">
                            </div>

                            <!-- Dynamic fields container -->
                            <div id="dynamic-fields-container" class="space-y-4"></div>

                            <button type="submit" class="w-full bg-brand-emerald hover:bg-emerald-650 text-white font-semibold py-3 rounded-xl text-xs shadow-lg transition glow-btn flex items-center justify-center gap-1.5">
                                <i class="fa-solid fa-save"></i> Submit Withdrawal Request
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Side Helper card -->
                <div class="space-y-6">
                    <div class="bg-slate-900 text-white border border-slate-800 rounded-3xl p-6 shadow-2xl space-y-4">
                        <i class="fa-solid fa-shield-halved text-brand-emerald text-3xl"></i>
                        <h3 class="font-display font-bold text-sm">Protected Withdrawals</h3>
                        <p class="text-[11px] text-slate-400 leading-relaxed">
                            For security, funds are locked upon submitting a withdrawal request. Once approved by the compliance team, the transaction will clear immediately.
                        </p>
                    </div>
                </div>
            </div>

            <!-- Withdrawal History Table -->
            <div class="bg-white dark:bg-brand-secondary border border-slate-100 dark:border-slate-800 rounded-3xl shadow-premium overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-855 flex justify-between items-center">
                    <h3 class="font-display font-bold text-sm text-slate-900 dark:text-white">Withdrawal Activity Log</h3>
                </div>
                
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="text-[10px] text-slate-550 uppercase tracking-wider bg-slate-50 dark:bg-brand-deep/30 border-b border-slate-100 dark:border-slate-800">
                                <th class="px-6 py-4 font-semibold">Transaction ID</th>
                                <th class="px-6 py-4 font-semibold">Withdrawal Method</th>
                                <th class="px-6 py-4 font-semibold">Requested Date</th>
                                <th class="px-6 py-4 font-semibold text-center">Status</th>
                                <th class="px-6 py-4 font-semibold text-right">Amount</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-850">
                            <?php if (empty($user_withdrawals)): ?>
                                <tr>
                                    <td colspan="5" class="px-6 py-8 text-center text-slate-500">
                                        <i class="fa-solid fa-folder-open text-lg mb-2 block"></i>
                                        No withdrawal transactions logged yet.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($user_withdrawals as $wth): ?>
                                    <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40 transition">
                                        <td class="px-6 py-4 font-mono font-bold text-slate-900 dark:text-white">
                                            <?= htmlspecialchars($wth['trx_id']) ?>
                                        </td>
                                        <td class="px-6 py-4 font-semibold text-slate-800 dark:text-slate-200">
                                            <?= htmlspecialchars($wth['method_name']) ?>
                                        </td>
                                        <td class="px-6 py-4 text-slate-400 font-mono">
                                            <?= date('M d, Y • h:i A', strtotime($wth['created_at'])) ?>
                                        </td>
                                        <td class="px-6 py-4 text-center">
                                            <?php if ($wth['status'] === 'Approved'): ?>
                                                <span class="bg-emerald-500/10 text-brand-emerald text-[9px] font-bold px-2.5 py-0.5 rounded-full border border-emerald-500/20">Approved</span>
                                            <?php elseif ($wth['status'] === 'Pending'): ?>
                                                <span class="bg-amber-500/10 text-amber-500 text-[9px] font-bold px-2.5 py-0.5 rounded-full border border-amber-500/20">Pending Review</span>
                                            <?php else: ?>
                                                <span class="bg-red-500/10 text-red-500 text-[9px] font-bold px-2.5 py-0.5 rounded-full border border-red-500/20">Rejected</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="px-6 py-4 text-right font-bold text-red-500 font-mono">
                                            -$<?= number_format($wth['amount'], 2) ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
        
        <!-- Mobile Navigation Menu -->
        <?php include '../includes/dashboard-mobile-nav.php'; ?>
    </div>
</div>

<!-- Modal: Withdrawal Verification Code -->
<div id="modal-withdrawal-verify" class="fixed inset-0 z-50 hidden bg-black/60 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-white dark:bg-brand-secondary border border-slate-100 dark:border-slate-800 rounded-3xl w-full max-w-md shadow-2xl flex flex-col p-6 space-y-4">
        <div class="flex items-center justify-between">
            <h3 class="font-display font-bold text-slate-900 dark:text-white text-sm flex items-center gap-2">
                <i class="fa-solid fa-shield-halved text-brand-emerald"></i> Security Verification
            </h3>
            <button type="button" id="close-verify-modal" class="text-slate-400 hover:text-slate-655 dark:hover:text-white"><i class="fa-solid fa-xmark text-lg"></i></button>
        </div>
        
        <p class="text-xs text-slate-550 dark:text-slate-400">
            A 6-digit verification code was sent to your registered email address. Enter the code below to authorize your withdrawal of <strong id="verify-amount-display" class="text-slate-900 dark:text-white"></strong>.
        </p>

        <form id="verify-code-form" class="space-y-4 text-xs">
            <input type="hidden" name="action" value="confirm_withdrawal">
            <div>
                <label class="block text-[10px] text-slate-400 uppercase tracking-wider font-semibold mb-1">6-Digit Verification Code</label>
                <div class="relative flex items-center">
                    <i class="fa-solid fa-shield-halved absolute left-3 text-slate-400 text-xs"></i>
                    <input type="text" name="code" required maxlength="6" placeholder="******" 
                           class="bg-slate-50 dark:bg-brand-deep border border-slate-200 dark:border-slate-800 text-slate-800 dark:text-slate-200 placeholder-slate-400 rounded-lg pl-9 pr-3 py-2 text-xs focus:outline-none focus:ring-1 focus:ring-brand-emerald w-full text-center tracking-widest font-mono text-base font-bold">
                </div>
            </div>

            <div class="flex gap-2">
                <button type="button" id="resend-code-btn" class="w-1/2 bg-slate-100 dark:bg-brand-deep border border-slate-200 dark:border-slate-850 hover:bg-slate-200 text-slate-700 dark:text-slate-350 font-semibold py-2.5 rounded-xl text-xs transition">
                    Resend Code
                </button>
                <button type="submit" class="w-1/2 bg-brand-emerald hover:bg-emerald-650 text-white font-semibold py-2.5 rounded-xl text-xs shadow-lg transition">
                    Confirm & Submit
                </button>
            </div>
        </form>
    </div>
</div>

<script>
// Parse methods JSON safely for JS rendering & calculations
const methods = <?php echo json_encode(array_map(function($m) {
    return [
        'id' => $m['id'],
        'name' => $m['name'],
        'currency' => $m['currency'],
        'min_limit' => floatval($m['min_limit']),
        'max_limit' => floatval($m['max_limit']),
        'fixed_charge' => floatval($m['fixed_charge']),
        'percent_charge' => floatval($m['percent_charge']),
        'instructions' => $m['instructions'] ?? '',
        'form_fields' => json_decode($m['form_fields'] ?? '[]', true) ?? []
    ];
}, $methods)); ?>;

let selectedMethod = null;

$(document).ready(function() {
    $('.method-select-btn').on('click', function() {
        const id = $(this).data('id');
        
        // Highlight selected gateway card
        $('.method-select-btn').removeClass('border-brand-emerald bg-brand-emerald/5').addClass('border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-brand-deep/30');
        $(this).addClass('border-brand-emerald bg-brand-emerald/5').removeClass('border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-brand-deep/30');
        
        selectedMethod = methods.find(m => m.id == id);
        if (!selectedMethod) return;
        
        // Show instruction panel
        if (selectedMethod.instructions.trim()) {
            $('#method-instructions').html(selectedMethod.instructions);
            $('#instructions-container').removeClass('hidden');
        } else {
            $('#instructions-container').addClass('hidden');
        }
        
        // Display limits & calculations
        $('#calc-limits').text(`${selectedMethod.min_limit} - ${selectedMethod.max_limit} ${selectedMethod.currency}`);
        $('#calc-fees').text(`$${selectedMethod.fixed_charge.toFixed(2)} + ${selectedMethod.percent_charge}%`);
        
        // Generate dynamic form fields
        const fieldsContainer = $('#dynamic-fields-container').empty();
        selectedMethod.form_fields.forEach(field => {
            let inputHtml = '';
            const requiredAttr = field.required ? 'required' : '';
            const requiredLabel = field.required ? ' *' : '';
            
            if (field.type === 'textarea') {
                inputHtml = `<textarea name="${field.name}" ${requiredAttr} rows="3" class="bg-slate-50 dark:bg-brand-deep border border-slate-200 dark:border-slate-800 text-slate-800 dark:text-slate-200 placeholder-slate-400 rounded-lg px-3 py-2 text-xs focus:outline-none focus:ring-1 focus:ring-brand-emerald w-full"></textarea>`;
            } else {
                inputHtml = `<input type="${field.type}" name="${field.name}" ${requiredAttr} class="bg-slate-50 dark:bg-brand-deep border border-slate-200 dark:border-slate-800 text-slate-800 dark:text-slate-200 placeholder-slate-400 rounded-lg px-3 py-2 text-xs focus:outline-none focus:ring-1 focus:ring-brand-emerald w-full">`;
            }
            
            fieldsContainer.append(`
                <div>
                    <label class="block text-[10px] text-slate-400 uppercase tracking-wider font-semibold mb-1">${field.label}${requiredLabel}</label>
                    ${inputHtml}
                </div>
            `);
        });
        
        $('#selected-method-id').val(id);
        $('#withdrawal-form-wrapper').removeClass('hidden');
        recalculateWithdrawal();
    });

    // Keyup binding for amount calculations
    $('#withdrawal-amount-input').on('input keyup', recalculateWithdrawal);

    function recalculateWithdrawal() {
        if (!selectedMethod) return;
        const amount = parseFloat($('#withdrawal-amount-input').val()) || 0;
        
        const fixed = selectedMethod.fixed_charge;
        const percent = selectedMethod.percent_charge;
        
        const charge = fixed + (amount * percent / 100);
        let receivable = amount - charge;
        if (receivable < 0) receivable = 0;
        
        $('#calc-total-charge').text(`$${charge.toFixed(2)}`);
        $('#calc-receivable').text(`$${receivable.toFixed(2)}`);
    }

    // Modal behavior
    $('#close-verify-modal').on('click', function() {
        $('#modal-withdrawal-verify').addClass('hidden');
    });

    // Form Submission (Phase 1)
    $('#withdrawal-submission-form').on('submit', function(e) {
        e.preventDefault();
        const form = $(this);
        const btn = form.find('button[type="submit"]');
        const origText = btn.html();
        
        btn.prop('disabled', true).html('<i class="fa-solid fa-spinner animate-spin mr-1.5"></i> Initiating withdrawal...');
        
        $.ajax({
            url: 'withdrawal.php',
            type: 'POST',
            data: form.serialize(),
            dataType: 'json',
            success: function(res) {
                btn.prop('disabled', false).html(origText);
                if (res.status === 'verify') {
                    // Update and show modal
                    $('#verify-amount-display').text('$' + res.amount + ' ' + (selectedMethod ? selectedMethod.currency : ''));
                    $('#verify-code-form')[0].reset();
                    $('#modal-withdrawal-verify').removeClass('hidden');
                    window.showToast('Verification Code Sent', res.message, 'success');
                } else if (res.status === 'success') {
                    window.showToast('Request Logged', res.message, 'success');
                    form[0].reset();
                    $('#withdrawal-form-wrapper').addClass('hidden');
                    $('.method-select-btn').removeClass('border-brand-emerald bg-brand-emerald/5').addClass('border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-brand-deep/30');
                    setTimeout(() => { window.location.reload(); }, 1500);
                } else {
                    window.showToast('Error', res.message, 'danger');
                }
            },
            error: function() {
                btn.prop('disabled', false).html(origText);
                window.showToast('Error', 'Failed to submit withdrawal request.', 'danger');
            }
        });
    });

    // Code Verification Form Submission (Phase 2)
    $('#verify-code-form').on('submit', function(e) {
        e.preventDefault();
        const form = $(this);
        const btn = form.find('button[type="submit"]');
        const origText = btn.html();
        
        btn.prop('disabled', true).html('<i class="fa-solid fa-spinner animate-spin mr-1.5"></i> Verifying...');
        
        $.ajax({
            url: 'withdrawal.php',
            type: 'POST',
            data: form.serialize(),
            dataType: 'json',
            success: function(res) {
                btn.prop('disabled', false).html(origText);
                if (res.status === 'success') {
                    $('#modal-withdrawal-verify').addClass('hidden');
                    window.showToast('Authorized', res.message, 'success');
                    
                    // Reset main form
                    $('#withdrawal-submission-form')[0].reset();
                    $('#withdrawal-form-wrapper').addClass('hidden');
                    $('.method-select-btn').removeClass('border-brand-emerald bg-brand-emerald/5').addClass('border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-brand-deep/30');
                    
                    setTimeout(() => { window.location.reload(); }, 1500);
                } else {
                    window.showToast('Error', res.message, 'danger');
                }
            },
            error: function() {
                btn.prop('disabled', false).html(origText);
                window.showToast('Error', 'Verification request failed.', 'danger');
            }
        });
    });

    // Resend verification code behavior
    $('#resend-code-btn').on('click', function() {
        const btn = $(this);
        const origText = btn.html();
        btn.prop('disabled', true).text('Resending...');
        
        $.ajax({
            url: 'withdrawal.php',
            type: 'POST',
            data: { action: 'resend_code' },
            dataType: 'json',
            success: function(res) {
                btn.prop('disabled', false).html(origText);
                if (res.status === 'success') {
                    window.showToast('Code Sent', res.message, 'success');
                } else {
                    window.showToast('Error', res.message, 'danger');
                }
            },
            error: function() {
                btn.prop('disabled', false).html(origText);
                window.showToast('Error', 'Resend request failed.', 'danger');
            }
        });
    });
});
</script>
<script src="../assets/js/app.js"></script>
</body>
</html>
