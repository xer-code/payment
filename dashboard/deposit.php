<?php
require_once '../includes/auth_check.php';

// Handle POST request to submit a deposit
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'submit_deposit') {
    header('Content-Type: application/json');
    $gateway_id = intval($_POST['gateway_id'] ?? 0);
    $amount = floatval($_POST['amount'] ?? 0);
    
    if ($gateway_id <= 0 || $amount <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'Please select a deposit method and enter a valid amount.']);
        exit;
    }
    
    // Fetch gateway
    $stmt = $pdo->prepare("SELECT * FROM payment_gateways WHERE id = ? AND status = 'Active'");
    $stmt->execute([$gateway_id]);
    $gateway = $stmt->fetch();
    
    if (!$gateway) {
        echo json_encode(['status' => 'error', 'message' => 'Selected deposit method is inactive or not found.']);
        exit;
    }
    
    // Parse form fields
    $form_fields = json_decode($gateway['form_fields'] ?? '[]', true) ?? [];
    $user_data = [];
    $receipt_path = null;
    
    // Handle uploads directory
    $upload_dir = '../assets/uploads/receipts/';
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }
    
    foreach ($form_fields as $field) {
        $name = $field['name'];
        $label = $field['label'];
        $required = $field['required'] ?? false;
        
        if ($field['type'] === 'file') {
            if (empty($_FILES[$name]['name'])) {
                if ($required) {
                    echo json_encode(['status' => 'error', 'message' => "The field '{$label}' is required."]);
                    exit;
                }
            } else {
                $ext = strtolower(pathinfo($_FILES[$name]['name'], PATHINFO_EXTENSION));
                if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'pdf'])) {
                    echo json_encode(['status' => 'error', 'message' => "Invalid file format for '{$label}'. Allowed: JPG, PNG, WEBP, PDF."]);
                    exit;
                }
                
                $filename = 'receipt_' . time() . '_' . rand(1000, 9999) . '.' . $ext;
                if (move_uploaded_file($_FILES[$name]['tmp_name'], $upload_dir . $filename)) {
                    $receipt_path = 'assets/uploads/receipts/' . $filename;
                    $user_data[$name] = [
                        'label' => $label,
                        'value' => $receipt_path,
                        'type' => 'file'
                    ];
                } else {
                    echo json_encode(['status' => 'error', 'message' => "Failed to upload file for '{$label}'."]);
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
    
    $charge = 0;
    $final_amount = $amount;
    
    // Generate unique TRX-ID
    do {
        $trx_id = 'TRX-' . strtoupper(bin2hex(random_bytes(4)));
        $check = $pdo->prepare("SELECT COUNT(*) FROM deposits WHERE trx_id = ?");
        $check->execute([$trx_id]);
    } while ($check->fetchColumn() > 0);
    
    try {
        $stmt = $pdo->prepare("INSERT INTO deposits (trx_id, user_id, gateway_id, gateway_type, amount, charge, rate, final_amount, currency, symbol, receipt, user_data, status) VALUES (?, ?, ?, ?, ?, ?, 1.0, ?, 'USD', '$', ?, ?, 'Pending')");
        $stmt->execute([
            $trx_id,
            $_SESSION['user_id'],
            $gateway['id'],
            $gateway['type'],
            $amount,
            $charge,
            $final_amount,
            $receipt_path,
            json_encode($user_data)
        ]);
        
        echo json_encode(['status' => 'success', 'message' => 'Deposit request submitted successfully. It will clear once reviewed by admin.']);
        exit;
    } catch (Exception $e) {
        echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
        exit;
    }
}

// Fetch active gateways
$gateways = $pdo->query("SELECT * FROM payment_gateways WHERE status='Active' ORDER BY sort_order ASC")->fetchAll(PDO::FETCH_ASSOC);

// Fetch user deposits
$stmt = $pdo->prepare("SELECT d.*, g.name as gateway_name, g.logo as gateway_logo FROM deposits d JOIN payment_gateways g ON d.gateway_id = g.id WHERE d.user_id = ? ORDER BY d.id DESC");
$stmt->execute([$_SESSION['user_id']]);
$user_deposits = $stmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = "Deposits | ApexBank Dashboard";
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
                        <i class="fa-solid fa-wallet text-brand-emerald"></i>
                        <span>Deposit Funds</span>
                    </h1>
                    <p class="text-xs text-slate-400">Add capital to your USD account balance using manual or automatic payment channels.</p>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
                <!-- Main Form Section -->
                <div class="lg:col-span-2 bg-white dark:bg-brand-secondary border border-slate-100 dark:border-slate-800 rounded-3xl p-6 sm:p-8 shadow-premium space-y-6">
                    <div class="space-y-4">
                        <h3 class="font-display font-bold text-sm text-slate-900 dark:text-white uppercase tracking-wider">1. Select Deposit Method</h3>
                        
                        <?php if (empty($gateways)): ?>
                            <div class="p-8 text-center text-slate-500 border border-dashed border-slate-200 dark:border-slate-800 rounded-2xl">
                                <i class="fa-solid fa-ban text-2xl mb-2 block"></i>
                                No active deposit methods are configured by administration.
                            </div>
                        <?php else: ?>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <?php foreach ($gateways as $gw): ?>
                                    <button type="button" class="gateway-select-btn border border-slate-200 dark:border-slate-800 rounded-2xl p-4 text-left hover:border-brand-emerald bg-slate-50 dark:bg-brand-deep/30 transition flex items-center gap-3 w-full" data-id="<?= $gw['id'] ?>">
                                        <div class="w-10 h-10 rounded-xl bg-white/5 flex items-center justify-center flex-shrink-0">
                                            <?php if ($gw['logo'] && file_exists('../' . $gw['logo'])): ?>
                                                <img src="../<?= htmlspecialchars($gw['logo']) ?>" class="w-full h-full object-contain p-1">
                                            <?php else: ?>
                                                <i class="fa-solid fa-university text-brand-emerald text-lg"></i>
                                            <?php endif; ?>
                                        </div>
                                        <div>
                                            <p class="font-bold text-xs text-slate-900 dark:text-white"><?= htmlspecialchars($gw['name']) ?></p>
                                            <p class="text-[9px] text-slate-400 capitalize"><?= htmlspecialchars($gw['type']) ?> Clearing</p>
                                        </div>
                                    </button>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Deposit Form Wrapper (hidden until method is selected) -->
                    <div id="deposit-form-wrapper" class="hidden border-t border-slate-100 dark:border-slate-800 pt-6 space-y-4">
                        <h3 class="font-display font-bold text-sm text-slate-900 dark:text-white uppercase tracking-wider">2. Fill Payment Details</h3>
                        
                        <!-- Dynamic instructions banner -->
                        <div id="instructions-container" class="hidden p-4 rounded-2xl bg-brand-emerald/10 border border-brand-emerald/20 text-xs text-slate-650 dark:text-slate-300 space-y-2">
                            <h4 class="font-bold text-slate-900 dark:text-white flex items-center gap-1.5"><i class="fa-solid fa-circle-info"></i> Instructions</h4>
                            <div id="deposit-instructions" class="prose prose-xs dark:prose-invert max-w-none"></div>
                        </div>

                        <form id="deposit-submission-form" enctype="multipart/form-data" class="space-y-4 text-xs">
                            <input type="hidden" name="action" value="submit_deposit">
                            <input type="hidden" name="gateway_id" id="selected-gateway-id">

                            <div>
                                <label class="block text-[10px] text-slate-400 uppercase tracking-wider font-semibold mb-1">Amount to Deposit (USD) *</label>
                                <input type="number" step="any" min="0.01" name="amount" required placeholder="e.g. 500.00" class="bg-slate-50 dark:bg-brand-deep border border-slate-200 dark:border-slate-800 text-slate-800 dark:text-slate-200 placeholder-slate-400 rounded-lg px-3 py-2 text-xs focus:outline-none focus:ring-1 focus:ring-brand-emerald w-full">
                            </div>

                            <!-- Dynamic fields container -->
                            <div id="dynamic-fields-container" class="space-y-4"></div>

                            <button type="submit" class="w-full bg-brand-emerald hover:bg-emerald-650 text-white font-semibold py-3 rounded-xl text-xs shadow-lg transition glow-btn flex items-center justify-center gap-1.5">
                                <i class="fa-solid fa-save"></i> Submit Deposit Receipt
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Side Helper card -->
                <div class="space-y-6">
                    <div class="bg-slate-900 text-white border border-slate-800 rounded-3xl p-6 shadow-2xl space-y-4">
                        <i class="fa-solid fa-shield-halved text-brand-emerald text-3xl"></i>
                        <h3 class="font-display font-bold text-sm">Secure Deposits</h3>
                        <p class="text-[11px] text-slate-400 leading-relaxed">
                            ApexBank handles all deposits using end-to-end security validations. Manual transfers are verified and credited within 1-3 business days.
                        </p>
                    </div>
                </div>
            </div>

            <!-- Deposit History Table -->
            <div class="bg-white dark:bg-brand-secondary border border-slate-100 dark:border-slate-800 rounded-3xl shadow-premium overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-850 flex justify-between items-center">
                    <h3 class="font-display font-bold text-sm text-slate-900 dark:text-white">Deposit Activity Log</h3>
                </div>
                
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="text-[10px] text-slate-550 uppercase tracking-wider bg-slate-50 dark:bg-brand-deep/30 border-b border-slate-100 dark:border-slate-800">
                                <th class="px-6 py-4 font-semibold">Transaction ID</th>
                                <th class="px-6 py-4 font-semibold">Gateway Method</th>
                                <th class="px-6 py-4 font-semibold">Submitted Date</th>
                                <th class="px-6 py-4 font-semibold text-center">Status</th>
                                <th class="px-6 py-4 font-semibold text-right">Amount</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-850">
                            <?php if (empty($user_deposits)): ?>
                                <tr>
                                    <td colspan="5" class="px-6 py-8 text-center text-slate-500">
                                        <i class="fa-solid fa-folder-open text-lg mb-2 block"></i>
                                        No deposit transactions logged yet.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($user_deposits as $dep): ?>
                                    <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40 transition">
                                        <td class="px-6 py-4 font-mono font-bold text-slate-900 dark:text-white">
                                            <?= htmlspecialchars($dep['trx_id']) ?>
                                        </td>
                                        <td class="px-6 py-4 font-semibold text-slate-800 dark:text-slate-200">
                                            <?= htmlspecialchars($dep['gateway_name']) ?>
                                        </td>
                                        <td class="px-6 py-4 text-slate-400 font-mono">
                                            <?= date('M d, Y • h:i A', strtotime($dep['created_at'])) ?>
                                        </td>
                                        <td class="px-6 py-4 text-center">
                                            <?php if ($dep['status'] === 'Approved' || $dep['status'] === 'Successful'): ?>
                                                <span class="bg-emerald-500/10 text-brand-emerald text-[9px] font-bold px-2.5 py-0.5 rounded-full border border-emerald-500/20">Approved</span>
                                            <?php elseif ($dep['status'] === 'Pending'): ?>
                                                <span class="bg-amber-500/10 text-amber-500 text-[9px] font-bold px-2.5 py-0.5 rounded-full border border-amber-500/20">Pending Review</span>
                                            <?php else: ?>
                                                <span class="bg-red-500/10 text-red-500 text-[9px] font-bold px-2.5 py-0.5 rounded-full border border-red-500/20">Rejected</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="px-6 py-4 text-right font-bold text-brand-emerald font-mono">
                                            +$<?= number_format($dep['amount'], 2) ?>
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

<script>
// Parse gateways JSON safely for JS rendering
const gateways = <?php echo json_encode(array_map(function($gw) {
    return [
        'id' => $gw['id'],
        'name' => $gw['name'],
        'instructions' => $gw['instructions'] ?? '',
        'form_fields' => json_decode($gw['form_fields'] ?? '[]', true) ?? []
    ];
}, $gateways)); ?>;

$(document).ready(function() {
    $('.gateway-select-btn').on('click', function() {
        const id = $(this).data('id');
        
        // Highlight selected gateway card
        $('.gateway-select-btn').removeClass('border-brand-emerald bg-brand-emerald/5').addClass('border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-brand-deep/30');
        $(this).addClass('border-brand-emerald bg-brand-emerald/5').removeClass('border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-brand-deep/30');
        
        const gw = gateways.find(g => g.id == id);
        if (!gw) return;
        
        // Show instruction panel
        if (gw.instructions.trim()) {
            $('#deposit-instructions').html(gw.instructions);
            $('#instructions-container').removeClass('hidden');
        } else {
            $('#instructions-container').addClass('hidden');
        }
        
        // Generate dynamic form fields
        const fieldsContainer = $('#dynamic-fields-container').empty();
        gw.form_fields.forEach(field => {
            let inputHtml = '';
            const requiredAttr = field.required ? 'required' : '';
            const requiredLabel = field.required ? ' *' : '';
            
            if (field.type === 'textarea') {
                inputHtml = `<textarea name="${field.name}" ${requiredAttr} rows="3" class="bg-slate-50 dark:bg-brand-deep border border-slate-200 dark:border-slate-800 text-slate-800 dark:text-slate-200 placeholder-slate-400 rounded-lg px-3 py-2 text-xs focus:outline-none focus:ring-1 focus:ring-brand-emerald w-full"></textarea>`;
            } else if (field.type === 'file') {
                inputHtml = `<input type="file" name="${field.name}" ${requiredAttr} class="bg-slate-50 dark:bg-brand-deep border border-slate-200 dark:border-slate-800 text-slate-450 rounded-lg px-3 py-1.5 text-xs focus:outline-none focus:ring-1 focus:ring-brand-emerald w-full">`;
            } else {
                inputHtml = `<input type="${field.type}" name="${field.name}" ${requiredAttr} class="bg-slate-50 dark:bg-brand-deep border border-slate-200 dark:border-slate-800 text-slate-800 dark:text-slate-200 placeholder-slate-450 rounded-lg px-3 py-2 text-xs focus:outline-none focus:ring-1 focus:ring-brand-emerald w-full">`;
            }
            
            fieldsContainer.append(`
                <div>
                    <label class="block text-[10px] text-slate-400 uppercase tracking-wider font-semibold mb-1">${field.label}${requiredLabel}</label>
                    ${inputHtml}
                </div>
            `);
        });
        
        $('#selected-gateway-id').val(id);
        $('#deposit-form-wrapper').removeClass('hidden');
    });

    // Form Submission
    $('#deposit-submission-form').on('submit', function(e) {
        e.preventDefault();
        const form = $(this);
        const btn = form.find('button[type="submit"]');
        const origText = btn.html();
        
        btn.prop('disabled', true).html('<i class="fa-solid fa-spinner animate-spin mr-1.5"></i> Registering deposit...');
        
        const formData = new FormData(this);
        
        $.ajax({
            url: 'deposit.php',
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            dataType: 'json',
            success: function(res) {
                btn.prop('disabled', false).html(origText);
                if (res.status === 'success') {
                    window.showToast('Request Logged', res.message, 'success');
                    form[0].reset();
                    $('#deposit-form-wrapper').addClass('hidden');
                    $('.gateway-select-btn').removeClass('border-brand-emerald bg-brand-emerald/5').addClass('border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-brand-deep/30');
                    setTimeout(() => { window.location.reload(); }, 1500);
                } else {
                    window.showToast('Error', res.message, 'danger');
                }
            },
            error: function() {
                btn.prop('disabled', false).html(origText);
                window.showToast('Error', 'Failed to submit deposit request.', 'danger');
            }
        });
    });
});
</script>
<script src="../assets/js/app.js"></script>
</body>
</html>
