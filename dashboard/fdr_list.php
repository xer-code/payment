<?php
require_once '../includes/auth_check.php';
$page_title = "My Fixed Deposits | ApexBank";
$path_prefix = "../";
include '../includes/head.php';

if (!isset($pdo) || $pdo === null) {
    die("Database connection error");
}

// Check if FDR module is enabled. If not, redirect to dashboard.
$json_path = '../includes/settings_data.json';
$settings = [];
if (file_exists($json_path)) {
    $settings = json_decode(file_get_contents($json_path), true);
}
if (($settings['config']['fdr_module'] ?? 'off') !== 'on') {
    header("Location: index.php");
    exit;
}

// Fetch user's FDR list
try {
    $stmt = $pdo->prepare("SELECT f.*, p.name as plan_name, p.installment_interval, p.locked_days 
                           FROM user_fdrs f 
                           JOIN fdr_plans p ON f.plan_id = p.id 
                           WHERE f.user_id = ? 
                           ORDER BY f.id DESC");
    $stmt->execute([$_SESSION['user_id']]);
    $fdrs = $stmt->fetchAll();
} catch (PDOException $e) {
    $fdrs = [];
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
                    <h1 class="font-display font-extrabold text-xl sm:text-2xl text-slate-900 dark:text-white">My Fixed Deposits (FDR)</h1>
                    <p class="text-xs text-slate-400">Monitor active savings, view payouts, and close matured receipts.</p>
                </div>
            </div>

            <!-- FDR Logs Table -->
            <div class="bg-white dark:bg-brand-secondary border border-slate-100 dark:border-slate-800 rounded-3xl p-6 shadow-premium space-y-4">
                <h3 class="font-display font-bold text-sm text-slate-900 dark:text-white">Active & Closed Accounts</h3>
                
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="text-[10px] text-slate-400 uppercase tracking-wider border-b border-slate-100 dark:border-slate-800 pb-3">
                                <th class="pb-3 font-semibold">FDR ID / Scheme</th>
                                <th class="pb-3 font-semibold">Principal Sum</th>
                                <th class="pb-3 font-semibold">Locked Rate</th>
                                <th class="pb-3 font-semibold">Locked Until</th>
                                <th class="pb-3 font-semibold">Next Installment</th>
                                <th class="pb-3 font-semibold">Status</th>
                                <th class="pb-3 font-semibold text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-50 dark:divide-slate-850" id="fdr-logs-tbody">
                            <?php if (empty($fdrs)): ?>
                                <tr>
                                    <td colspan="7" class="py-8 text-center text-slate-400">You have no FDR investment accounts yet.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($fdrs as $row): 
                                    $is_running = ($row['status'] === 'Running');
                                    $is_matured = ($is_running && strtotime($row['locked_until']) <= time());
                                ?>
                                    <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/20 transition-colors">
                                        <td class="py-4">
                                            <p class="font-bold text-slate-900 dark:text-white"><?php echo htmlspecialchars($row['plan_name']); ?></p>
                                            <p class="text-[9px] text-slate-400 font-mono"><?php echo htmlspecialchars($row['fdr_uid']); ?></p>
                                        </td>
                                        <td class="py-4 text-slate-700 dark:text-slate-200 font-mono font-bold">
                                            $<?php echo number_format($row['amount'], 2); ?>
                                        </td>
                                        <td class="py-4 text-brand-emerald font-semibold font-mono">
                                            <?php echo number_format($row['interest_rate'], 2); ?>%
                                        </td>
                                        <td class="py-4 text-slate-500 dark:text-slate-400 font-mono">
                                            <?php echo date('M d, Y', strtotime($row['locked_until'])); ?>
                                            <?php if ($is_matured): ?>
                                                <span class="block text-[8px] text-brand-emerald font-bold uppercase tracking-wider mt-0.5">Matured</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="py-4 text-slate-500 dark:text-slate-400 font-mono">
                                            <?php echo $is_running ? date('M d, Y', strtotime($row['next_installment_date'])) : '—'; ?>
                                        </td>
                                        <td class="py-4">
                                            <?php if ($row['status'] === 'Running'): ?>
                                                <span class="bg-emerald-500/10 text-brand-emerald text-[9px] font-bold px-2 py-0.5 rounded-full border border-emerald-500/20">Running</span>
                                            <?php else: ?>
                                                <span class="bg-slate-200 dark:bg-slate-850 text-slate-500 dark:text-slate-400 text-[9px] font-bold px-2 py-0.5 rounded-full">Closed</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="py-4 text-right space-x-1.5 whitespace-nowrap">
                                            <button type="button" 
                                                    class="bg-brand-blue/10 hover:bg-brand-blue text-brand-blue hover:text-white px-2.5 py-1 rounded text-[10px] font-semibold transition view-history-btn"
                                                    data-id="<?php echo $row['id']; ?>"
                                                    data-uid="<?php echo $row['fdr_uid']; ?>">
                                                History
                                            </button>
                                            
                                            <?php if ($is_matured): ?>
                                                <button type="button" 
                                                        class="bg-brand-emerald hover:bg-emerald-600 text-white px-2.5 py-1 rounded text-[10px] font-semibold transition close-fdr-btn"
                                                        data-id="<?php echo $row['id']; ?>"
                                                        data-uid="<?php echo $row['fdr_uid']; ?>"
                                                        data-amount="<?php echo $row['amount']; ?>">
                                                    Close FDR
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

<!-- Installment Payout History Modal -->
<div id="history-modal" class="hidden fixed inset-0 z-50 bg-black/60 backdrop-blur-sm justify-center items-center p-4 modal-container">
    <div class="bg-white dark:bg-[#0E1626] border border-slate-200 dark:border-slate-800 rounded-3xl w-full max-w-md p-6 shadow-2xl space-y-4 text-slate-800 dark:text-white">
        <div class="flex justify-between items-start">
            <div>
                <h3 class="font-display font-bold text-sm text-slate-900 dark:text-white">FDR Installment Payouts</h3>
                <p class="text-[9px] text-slate-400 font-mono mt-0.5" id="history-fdr-uid">ID: FDR-XXXXXX</p>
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
                        <th class="px-4 py-2 font-semibold">Amount Received</th>
                        <th class="px-4 py-2 font-semibold text-right">Date Paid</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50 dark:divide-slate-850" id="history-tbody">
                    <!-- Loaded dynamically via AJAX -->
                </tbody>
            </table>
        </div>
        
        <button class="w-full bg-[#0c1220] border border-slate-800 text-slate-350 hover:text-white font-semibold py-2 rounded-xl text-xs transition modal-close-btn">
            Close History Details
        </button>
    </div>
</div>

<!-- Close FDR Confirmation Modal -->
<div id="close-confirm-modal" class="hidden fixed inset-0 z-50 bg-black/60 backdrop-blur-sm justify-center items-center p-4 modal-container">
    <div class="bg-white dark:bg-[#0E1626] border border-slate-200 dark:border-slate-800 rounded-3xl w-full max-w-sm p-6 shadow-2xl space-y-4 text-slate-800 dark:text-white">
        <div class="flex justify-between items-start">
            <h3 class="font-display font-bold text-sm text-slate-900 dark:text-white">Confirm Account Closure</h3>
            <button class="w-8 h-8 rounded-lg hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-400 flex items-center justify-center modal-close-btn">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        
        <form id="close-fdr-form" class="space-y-4">
            <input type="hidden" name="action" value="close_fdr">
            <input type="hidden" name="fdr_id" id="close-modal-fdr-id">
            
            <div class="bg-slate-50 dark:bg-brand-deep rounded-2xl p-4 text-xs space-y-2 border border-slate-100 dark:border-slate-800/80">
                <div class="flex justify-between">
                    <span class="text-slate-400">Deposit Account ID</span>
                    <span id="close-modal-fdr-uid" class="font-bold font-mono text-slate-900 dark:text-white">FDR-XXXXXX</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-400">Locked Principal Payout</span>
                    <span id="close-modal-fdr-amount" class="font-bold text-brand-emerald font-mono">$0.00</span>
                </div>
            </div>

            <div class="bg-emerald-500/10 border border-emerald-500/25 rounded-2xl p-3 text-[10px] text-brand-emerald leading-normal">
                <i class="fa-solid fa-circle-info mr-1"></i>
                This FDR has reached maturity. Confirming closure will release the locked principal amount of <strong id="close-modal-fdr-strong-amount">$0.00</strong> immediately back into your primary wallet balance.
            </div>

            <button type="submit" class="w-full bg-brand-emerald hover:bg-emerald-600 text-white font-semibold py-2.5 rounded-xl text-xs shadow-md transition flex items-center justify-center gap-1.5">
                <i class="fa-solid fa-unlock-keyhole"></i> Release & Refund Principal
            </button>
        </form>
    </div>
</div>

<script>
$(document).ready(function() {
    // View Payout History via AJAX
    $('.view-history-btn').on('click', function() {
        const id = $(this).data('id');
        const uid = $(this).data('uid');
        $('#history-fdr-uid').text('ID: ' + uid);
        
        const tbody = $('#history-tbody');
        tbody.html('<tr><td colspan="3" class="px-4 py-6 text-center text-slate-500"><i class="fa-solid fa-spinner animate-spin mr-1"></i> Loading payouts...</td></tr>');
        
        $('#history-modal').removeClass('hidden').addClass('flex');

        $.ajax({
            url: 'process_fdr.php',
            type: 'GET',
            data: { action: 'history', fdr_id: id },
            dataType: 'json',
            success: function(res) {
                if (res.status === 'success') {
                    tbody.empty();
                    if (res.data.length === 0) {
                        tbody.append('<tr><td colspan="3" class="px-4 py-6 text-center text-slate-500">No installments paid yet.</td></tr>');
                    } else {
                        res.data.forEach((row, index) => {
                            const date = new Date(row.paid_at);
                            const formattedDate = date.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' }) + ' ' + date.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' });
                            tbody.append(`
                                <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/10 transition-colors">
                                    <td class="px-4 py-2.5 font-bold font-mono text-slate-400">#${row.installment_num}</td>
                                    <td class="px-4 py-2.5 text-brand-emerald font-bold font-mono">+$${parseFloat(row.amount).toFixed(2)}</td>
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
                window.showToast('Error', 'Failed to retrieve payout history.', 'danger');
                $('#history-modal').addClass('hidden').removeClass('flex');
            }
        });
    });

    // Close Matured FDR Modal Open
    $('.close-fdr-btn').on('click', function() {
        const id = $(this).data('id');
        const uid = $(this).data('uid');
        const amount = parseFloat($(this).data('amount'));

        $('#close-modal-fdr-id').val(id);
        $('#close-modal-fdr-uid').text(uid);
        $('#close-modal-fdr-amount').text('$' + amount.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2}));
        $('#close-modal-fdr-strong-amount').text('$' + amount.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2}));

        $('#close-confirm-modal').removeClass('hidden').addClass('flex');
    });

    // Submit close FDR form
    $('#close-fdr-form').on('submit', function(e) {
        e.preventDefault();
        const form = $(this);
        const submitBtn = form.find('[type="submit"]');
        const originalHtml = submitBtn.html();

        submitBtn.prop('disabled', true).html('<i class="fa-solid fa-spinner animate-spin"></i> Processing closure...');

        $.ajax({
            url: 'process_fdr.php',
            type: 'POST',
            data: form.serialize(),
            dataType: 'json',
            success: function(res) {
                submitBtn.prop('disabled', false).html(originalHtml);
                if (res.status === 'success') {
                    window.showToast('FDR Closed', res.message, 'success');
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
