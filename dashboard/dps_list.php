<?php
require_once '../includes/auth_check.php';
$page_title = "My Deposit Pensions | ApexBank";
$path_prefix = "../";
include '../includes/head.php';

if (!isset($pdo) || $pdo === null) {
    die("Database connection error");
}

// Check if DPS module is enabled
$json_path = '../includes/settings_data.json';
$settings = [];
if (file_exists($json_path)) {
    $settings = json_decode(file_get_contents($json_path), true);
}
if (($settings['config']['dps_module'] ?? 'off') !== 'on') {
    header("Location: index.php");
    exit;
}

// Fetch user's DPS list
try {
    $stmt = $pdo->prepare("SELECT d.*, p.name as plan_name, p.installment_interval 
                           FROM user_dps d 
                           JOIN dps_plans p ON d.plan_id = p.id 
                           WHERE d.user_id = ? 
                           ORDER BY d.id DESC");
    $stmt->execute([$_SESSION['user_id']]);
    $dps_list = $stmt->fetchAll();
} catch (PDOException $e) {
    $dps_list = [];
}
?>

<div class="flex min-h-screen bg-brand-lightbg dark:bg-brand-deep text-slate-800 dark:text-slate-350">
    <!-- Sidebar -->
    <?php include '../includes/dashboard-sidebar.php'; ?>
    
    <!-- Content Area -->
    <div class="flex-grow lg:pl-64 flex flex-col min-h-screen">
        <!-- Dashboard Header -->
        <?php include '../includes/dashboard-header.php'; ?>
        
        <!-- Page Body -->
        <main class="flex-grow p-4 lg:p-8 space-y-6 page-fade-in">
            <div class="flex justify-between items-center">
                <div>
                    <h1 class="font-display font-extrabold text-xl sm:text-2xl text-slate-900 dark:text-white">My Deposit Pension Schemes (DPS)</h1>
                    <p class="text-xs text-slate-400">Monitor installment schedules, audit payments, and close matured accounts.</p>
                </div>
            </div>

            <!-- DPS Logs Table -->
            <div class="bg-white dark:bg-brand-secondary border border-slate-100 dark:border-slate-800 rounded-3xl p-6 shadow-premium space-y-4">
                <h3 class="font-display font-bold text-sm text-slate-900 dark:text-white">Active & Matured Accounts</h3>
                
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="text-[10px] text-slate-400 uppercase tracking-wider border-b border-slate-100 dark:border-slate-800 pb-3">
                                <th class="pb-3 font-semibold">DPS ID / Plan</th>
                                <th class="pb-3 font-semibold">Installment Amount</th>
                                <th class="pb-3 font-semibold text-center">Paid Progress</th>
                                <th class="pb-3 font-semibold">Next Installment</th>
                                <th class="pb-3 font-semibold">Total Saved</th>
                                <th class="pb-3 font-semibold">Status</th>
                                <th class="pb-3 font-semibold text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-50 dark:divide-slate-850" id="dps-logs-tbody">
                            <?php if (empty($dps_list)): ?>
                                <tr>
                                    <td colspan="7" class="py-8 text-center text-slate-400">You have no active DPS accounts.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($dps_list as $row): 
                                    $is_running = ($row['status'] === 'Running' || $row['status'] === 'Late');
                                    $is_matured = ($row['status'] === 'Matured');
                                    $current_saved = $row['given_installments'] * $row['per_installment'];
                                ?>
                                    <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/20 transition-colors">
                                        <td class="py-4">
                                            <p class="font-bold text-slate-900 dark:text-white"><?php echo htmlspecialchars($row['plan_name']); ?></p>
                                            <p class="text-[9px] text-slate-400 font-mono"><?php echo htmlspecialchars($row['dps_uid']); ?></p>
                                        </td>
                                        <td class="py-4 text-slate-700 dark:text-slate-200 font-mono">
                                            $<?php echo number_format($row['per_installment'], 2); ?>
                                        </td>
                                        <td class="py-4 text-center font-bold text-slate-900 dark:text-white font-mono">
                                            <?php echo $row['given_installments']; ?> / <?php echo $row['total_installments']; ?>
                                        </td>
                                        <td class="py-4 text-slate-500 dark:text-slate-400 font-mono">
                                            <?php echo $is_running ? date('M d, Y', strtotime($row['next_installment_date'])) : '—'; ?>
                                        </td>
                                        <td class="py-4 text-slate-700 dark:text-slate-200 font-mono font-bold">
                                            $<?php echo number_format($current_saved, 2); ?>
                                        </td>
                                        <td class="py-4">
                                            <?php if ($row['status'] === 'Running'): ?>
                                                <span class="bg-emerald-500/10 text-brand-emerald text-[9px] font-bold px-2 py-0.5 rounded-full border border-emerald-500/20">Running</span>
                                            <?php elseif ($row['status'] === 'Late'): ?>
                                                <span class="bg-red-500/10 text-red-400 text-[9px] font-bold px-2 py-0.5 rounded-full border border-red-500/20">Late</span>
                                            <?php elseif ($row['status'] === 'Matured'): ?>
                                                <span class="bg-blue-500/10 text-brand-blue text-[9px] font-bold px-2 py-0.5 rounded-full border border-brand-blue/20">Matured</span>
                                            <?php else: ?>
                                                <span class="bg-slate-200 dark:bg-slate-850 text-slate-500 dark:text-slate-400 text-[9px] font-bold px-2 py-0.5 rounded-full">Closed</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="py-4 text-right space-x-1.5 whitespace-nowrap">
                                            <button type="button" 
                                                    class="bg-brand-blue/10 hover:bg-brand-blue text-brand-blue hover:text-white px-2.5 py-1 rounded text-[10px] font-semibold transition view-history-btn"
                                                    data-id="<?php echo $row['id']; ?>"
                                                    data-uid="<?php echo $row['dps_uid']; ?>">
                                                History
                                            </button>
                                            
                                            <?php if ($is_matured): ?>
                                                <?php
                                                    $total_deposit = $row['per_installment'] * $row['total_installments'];
                                                    $interest = $total_deposit * ($row['interest_rate'] / 100);
                                                    $matured_total = $total_deposit + $interest;
                                                ?>
                                                <button type="button" 
                                                        class="bg-brand-emerald hover:bg-emerald-600 text-white px-2.5 py-1 rounded text-[10px] font-semibold transition close-dps-btn"
                                                        data-id="<?php echo $row['id']; ?>"
                                                        data-uid="<?php echo $row['dps_uid']; ?>"
                                                        data-amount="<?php echo $matured_total; ?>">
                                                    Close DPS
                                                </button>
                                            <?php endif; ?>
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

<!-- Installment History Modal -->
<div id="history-modal" class="hidden fixed inset-0 z-50 bg-black/60 backdrop-blur-sm justify-center items-center p-4 modal-container text-slate-800 dark:text-white">
    <div class="bg-white dark:bg-[#0E1626] border border-slate-200 dark:border-slate-800 rounded-3xl w-full max-w-md p-6 shadow-2xl space-y-4">
        <div class="flex justify-between items-start">
            <div>
                <h3 class="font-display font-bold text-sm text-slate-900 dark:text-white">DPS Payout & Payment Ledger</h3>
                <p class="text-[9px] text-slate-400 font-mono mt-0.5" id="history-dps-uid">ID: DPS-XXXXXX</p>
            </div>
            <button class="w-8 h-8 rounded-lg hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-400 flex items-center justify-center modal-close-btn">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        
        <!-- Installments Table -->
        <div class="max-h-60 overflow-y-auto border border-slate-100 dark:border-slate-800/80 rounded-2xl">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="text-[9px] text-slate-400 uppercase tracking-wider bg-slate-50 dark:bg-brand-deep/60 border-b border-slate-100 dark:border-slate-800">
                        <th class="px-4 py-2 font-semibold">No.</th>
                        <th class="px-4 py-2 font-semibold">Amount Paid</th>
                        <th class="px-4 py-2 font-semibold text-center">Late Penalty</th>
                        <th class="px-4 py-2 font-semibold text-right">Date Paid</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50 dark:divide-slate-850" id="history-tbody">
                    <!-- Loaded dynamically via AJAX -->
                </tbody>
            </table>
        </div>
        
        <button class="w-full bg-[#0c1220] border border-slate-800 text-slate-400 hover:text-white font-semibold py-2 rounded-xl text-xs transition modal-close-btn">
            Close History Details
        </button>
    </div>
</div>

<!-- Close DPS Confirmation Modal -->
<div id="close-confirm-modal" class="hidden fixed inset-0 z-50 bg-black/60 backdrop-blur-sm justify-center items-center p-4 modal-container text-slate-800 dark:text-white">
    <div class="bg-white dark:bg-[#0E1626] border border-slate-200 dark:border-slate-800 rounded-3xl w-full max-w-sm p-6 shadow-2xl space-y-4">
        <div class="flex justify-between items-start">
            <h3 class="font-display font-bold text-sm text-slate-900 dark:text-white">Confirm DPS Closure</h3>
            <button class="w-8 h-8 rounded-lg hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-400 flex items-center justify-center modal-close-btn">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        
        <form id="close-dps-form" class="space-y-4">
            <input type="hidden" name="action" value="close_dps">
            <input type="hidden" name="dps_id" id="close-modal-dps-id">
            
            <div class="bg-slate-50 dark:bg-brand-deep rounded-2xl p-4 text-xs space-y-2 border border-slate-100 dark:border-slate-800/80">
                <div class="flex justify-between">
                    <span class="text-slate-400">DPS Account ID</span>
                    <span id="close-modal-dps-uid" class="font-bold font-mono text-slate-900 dark:text-white">DPS-XXXXXX</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-400">Maturity Refund Payout</span>
                    <span id="close-modal-dps-amount" class="font-bold text-brand-emerald font-mono">$0.00</span>
                </div>
            </div>

            <div class="bg-emerald-500/10 border border-emerald-500/25 rounded-2xl p-3 text-[10px] text-brand-emerald leading-normal">
                <i class="fa-solid fa-circle-info mr-1"></i>
                This DPS account has completed all scheduled installments. Confirming closure will release the matured sum of <strong id="close-modal-dps-strong-amount">$0.00</strong> (including interest yield) back into your primary wallet balance.
            </div>

            <button type="submit" class="w-full bg-brand-emerald hover:bg-emerald-600 text-white font-semibold py-2.5 rounded-xl text-xs shadow-md transition flex items-center justify-center gap-1.5">
                <i class="fa-solid fa-unlock-keyhole"></i> Release Matured Pension
            </button>
        </form>
    </div>
</div>

<script>
$(document).ready(function() {
    // View Payment History via AJAX
    $('.view-history-btn').on('click', function() {
        const id = $(this).data('id');
        const uid = $(this).data('uid');
        $('#history-dps-uid').text('ID: ' + uid);
        
        const tbody = $('#history-tbody');
        tbody.html('<tr><td colspan="4" class="px-4 py-6 text-center text-slate-500"><i class="fa-solid fa-spinner animate-spin mr-1"></i> Loading payouts...</td></tr>');
        
        $('#history-modal').removeClass('hidden').addClass('flex');

        $.ajax({
            url: 'process_dps.php',
            type: 'GET',
            data: { action: 'history', dps_id: id },
            dataType: 'json',
            success: function(res) {
                if (res.status === 'success') {
                    tbody.empty();
                    if (res.data.length === 0) {
                        tbody.append('<tr><td colspan="4" class="px-4 py-6 text-center text-slate-500">No installments paid yet.</td></tr>');
                    } else {
                        res.data.forEach((row, index) => {
                            const date = new Date(row.paid_at);
                            const formattedDate = date.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' }) + ' ' + date.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' });
                            const penaltyVal = parseFloat(row.delay_charge);
                            const penaltyCell = penaltyVal > 0 ? `<span class="text-red-500 font-bold font-mono">+$${penaltyVal.toFixed(2)}</span>` : '<span class="text-slate-400">—</span>';
                            
                            tbody.append(`
                                <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/10 transition-colors">
                                    <td class="px-4 py-2.5 font-bold font-mono text-slate-400">#${row.installment_num}</td>
                                    <td class="px-4 py-2.5 text-slate-900 dark:text-white font-bold font-mono">$${parseFloat(row.amount).toFixed(2)}</td>
                                    <td class="px-4 py-2.5 text-center font-mono">${penaltyCell}</td>
                                    <td class="px-4 py-2.5 text-right font-mono text-slate-500 dark:text-slate-400 text-[10px]">${formattedDate}</td>
                                </tr>
                            `);
                        });
                    }
                } else {
                    window.showToast('Error', res.message, 'danger');
                    $('#history-modal').addClass('hidden').removeClass('flex');
                }
            },
            error: function() {
                window.showToast('Error', 'Failed to retrieve installment history.', 'danger');
                $('#history-modal').addClass('hidden').removeClass('flex');
            }
        });
    });

    // Close Matured DPS Modal Open
    $('.close-dps-btn').on('click', function() {
        const id = $(this).data('id');
        const uid = $(this).data('uid');
        const amount = parseFloat($(this).data('amount'));

        $('#close-modal-dps-id').val(id);
        $('#close-modal-dps-uid').text(uid);
        $('#close-modal-dps-amount').text('$' + amount.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2}));
        $('#close-modal-dps-strong-amount').text('$' + amount.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2}));

        $('#close-confirm-modal').removeClass('hidden').addClass('flex');
    });

    // Submit close DPS form
    $('#close-dps-form').on('submit', function(e) {
        e.preventDefault();
        const form = $(this);
        const submitBtn = form.find('[type="submit"]');
        const originalHtml = submitBtn.html();

        submitBtn.prop('disabled', true).html('<i class="fa-solid fa-spinner animate-spin"></i> Processing payout...');

        $.ajax({
            url: 'process_dps.php',
            type: 'POST',
            data: form.serialize(),
            dataType: 'json',
            success: function(res) {
                submitBtn.prop('disabled', false).html(originalHtml);
                if (res.status === 'success') {
                    window.showToast('DPS Closed', res.message, 'success');
                    $('#close-confirm-modal').addClass('hidden').removeClass('flex');
                    setTimeout(() => {
                        window.location.reload();
                    }, 1200);
                } else {
                    window.showToast('Error', res.message, 'danger');
                }
            },
            error: function() {
                submitBtn.prop('disabled', false).html(originalHtml);
                window.showToast('Error', 'Communication failure with server.', 'danger');
            }
        });
    });

    // Close Modals
    $('.modal-close-btn').on('click', function() {
        $(this).closest('.modal-container').addClass('hidden').removeClass('flex');
    });
});
</script>

<script src="../assets/js/app.js"></script>
</body>
</html>
