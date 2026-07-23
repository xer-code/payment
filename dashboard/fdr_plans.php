<?php
require_once '../includes/auth_check.php';
$page_title = "FDR Savings Plans | ApexBank";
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

// Fetch active FDR plans
try {
    $stmt = $pdo->prepare("SELECT * FROM fdr_plans WHERE status = 'Active' ORDER BY min_amount ASC");
    $stmt->execute();
    $plans = $stmt->fetchAll();
} catch (PDOException $e) {
    $plans = [];
}
?>

<div class="flex min-h-screen bg-brand-lightbg dark:bg-brand-deep text-slate-800 dark:text-slate-300">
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
                    <h1 class="font-display font-extrabold text-xl sm:text-2xl text-slate-900 dark:text-white">Fixed Deposit Receipt (FDR) Plans</h1>
                    <p class="text-xs text-slate-400">Lock your assets in high-yielding compound interest structures with guaranteed returns.</p>
                </div>
            </div>

            <!-- Wallet Balance Card -->
            <div class="bg-gradient-to-tr from-brand-emerald to-emerald-600 rounded-3xl p-6 shadow-premium text-white flex justify-between items-center max-w-md">
                <div>
                    <p class="text-xs uppercase tracking-wider opacity-85">Available Balance</p>
                    <p class="text-2xl font-black font-mono mt-1">$<?php echo number_format($current_user['balance'], 2); ?></p>
                </div>
                <div class="w-12 h-12 bg-white/10 rounded-2xl flex items-center justify-center text-xl">
                    <i class="fa-solid fa-vault"></i>
                </div>
            </div>

            <!-- FDR Plans Grid -->
            <?php if (empty($plans)): ?>
                <div class="bg-white dark:bg-brand-secondary border border-slate-100 dark:border-slate-800 rounded-3xl p-8 text-center">
                    <p class="text-slate-400 text-sm">No investment plans are currently available. Please check back later.</p>
                </div>
            <?php else: ?>
                <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-6">
                    <?php foreach ($plans as $plan): 
                        // Estimate number of payouts
                        $payouts_count = max(1, floor($plan['locked_days'] / $plan['installment_interval']));
                    ?>
                        <div class="bg-white dark:bg-brand-secondary border border-slate-100 dark:border-slate-800 rounded-3xl p-6 shadow-premium flex flex-col justify-between space-y-6">
                            
                            <!-- Card Header -->
                            <div>
                                <span class="text-[9px] font-bold text-brand-emerald uppercase bg-emerald-500/10 px-2 py-0.5 rounded-full border border-emerald-500/20">FDR Scheme</span>
                                <h3 class="font-display font-extrabold text-lg text-slate-900 dark:text-white mt-2"><?php echo htmlspecialchars($plan['name']); ?></h3>
                                <p class="text-[10px] text-slate-400 mt-1">Lock Period: <?php echo $plan['locked_days']; ?> Days | Payouts every <?php echo $plan['installment_interval']; ?> Days</p>
                            </div>

                            <!-- Card Rates -->
                            <div class="grid grid-cols-2 gap-4 border-y border-slate-50 dark:border-slate-800/80 py-4 text-xs font-semibold">
                                <div>
                                    <span class="block text-[9px] text-slate-400 uppercase">Interest Rate</span>
                                    <span class="text-base font-black text-brand-emerald font-mono mt-0.5"><?php echo number_format($plan['interest_rate'], 2); ?>%</span>
                                </div>
                                <div>
                                    <span class="block text-[9px] text-slate-400 uppercase">Lending Limits</span>
                                    <span class="text-xs text-slate-800 dark:text-slate-200 font-mono mt-1 block">
                                        $<?php echo number_format($plan['min_amount'], 0); ?> - $<?php echo number_format($plan['max_amount'], 0); ?>
                                    </span>
                                </div>
                            </div>

                            <!-- Card Interactive Yield Estimator -->
                            <div class="bg-slate-55 dark:bg-brand-deep rounded-2xl p-4 space-y-3 text-xs border border-slate-100 dark:border-slate-800/80">
                                <h4 class="font-bold text-[10px] text-slate-900 dark:text-white uppercase tracking-wider flex items-center gap-1.5">
                                    <i class="fa-solid fa-calculator text-brand-emerald"></i> Return Calculator
                                </h4>
                                
                                <div>
                                    <label class="block text-[9px] text-slate-400 uppercase mb-1">Investment Amount ($)</label>
                                    <input type="number" 
                                           class="calc-amount-input w-full bg-white dark:bg-brand-secondary border border-slate-200 dark:border-slate-800 rounded-lg px-2.5 py-1.5 text-xs text-slate-900 dark:text-white font-mono focus:outline-none focus:ring-1 focus:ring-brand-emerald" 
                                           value="<?php echo max($plan['min_amount'], min(1000, $plan['max_amount'])); ?>"
                                           min="<?php echo $plan['min_amount']; ?>" 
                                           max="<?php echo $plan['max_amount']; ?>"
                                           data-rate="<?php echo $plan['interest_rate']; ?>"
                                           data-interval="<?php echo $plan['installment_interval']; ?>"
                                           data-locked="<?php echo $plan['locked_days']; ?>">
                                </div>

                                <div class="space-y-1.5 text-[11px] pt-1">
                                    <div class="flex justify-between">
                                        <span class="text-slate-400">Installment Return:</span>
                                        <span class="font-bold text-slate-900 dark:text-white calc-installment-display font-mono">$0.00</span>
                                    </div>
                                    <div class="flex justify-between">
                                        <span class="text-slate-400">Total Payouts:</span>
                                        <span class="font-bold text-slate-900 dark:text-white font-mono"><?php echo $payouts_count; ?> times</span>
                                    </div>
                                    <hr class="border-slate-100 dark:border-slate-800 my-1">
                                    <div class="flex justify-between font-bold">
                                        <span class="text-slate-900 dark:text-white">Total Profit:</span>
                                        <span class="text-brand-emerald calc-profit-display font-mono">$0.00</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Purchase Action Button -->
                            <button type="button" 
                                    class="w-full bg-brand-emerald hover:bg-emerald-600 text-white font-semibold py-2.5 rounded-xl text-xs shadow-md transition open-invest-modal-btn"
                                    data-id="<?php echo $plan['id']; ?>"
                                    data-name="<?php echo htmlspecialchars($plan['name']); ?>"
                                    data-min="<?php echo $plan['min_amount']; ?>"
                                    data-max="<?php echo $plan['max_amount']; ?>"
                                    data-rate="<?php echo $plan['interest_rate']; ?>"
                                    data-interval="<?php echo $plan['installment_interval']; ?>"
                                    data-locked="<?php echo $plan['locked_days']; ?>">
                                Open Fixed Deposit
                            </button>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </main>
        
        <!-- Mobile Navigation Menu -->
        <?php include '../includes/dashboard-mobile-nav.php'; ?>
    </div>
</div>

<!-- Invest Confirmation Modal -->
<div id="invest-confirm-modal" class="hidden fixed inset-0 z-50 bg-black/60 backdrop-blur-sm justify-center items-center p-4 modal-container">
    <div class="bg-white dark:bg-[#0E1626] border border-slate-200 dark:border-slate-800 rounded-3xl w-full max-w-sm p-6 shadow-2xl space-y-4 text-slate-800 dark:text-white">
        <div class="flex justify-between items-start">
            <h3 class="font-display font-bold text-sm text-slate-900 dark:text-white">Confirm FDR Investment</h3>
            <button class="w-8 h-8 rounded-lg hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-400 flex items-center justify-center modal-close-btn">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        
        <form id="invest-form" class="space-y-4">
            <input type="hidden" name="action" value="invest_fdr">
            <input type="hidden" name="plan_id" id="modal-plan-id">
            
            <div class="bg-slate-50 dark:bg-brand-deep rounded-2xl p-4 space-y-2 text-xs border border-slate-100 dark:border-slate-800/80">
                <div class="flex justify-between">
                    <span class="text-slate-400">Selected Scheme</span>
                    <span id="modal-plan-name" class="font-bold text-slate-900 dark:text-white">Scheme Name</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-400">Interest Rate</span>
                    <span id="modal-interest-rate" class="font-bold text-brand-emerald">7.50%</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-400">Lock-in Period</span>
                    <span id="modal-lock-period" class="font-bold text-slate-900 dark:text-white">365 Days</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-400">Maturity Date</span>
                    <span id="modal-maturity-date" class="font-bold text-slate-900 dark:text-white font-mono">Date</span>
                </div>
            </div>

            <div>
                <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Enter Investment Sum ($)</label>
                <div class="relative flex items-center">
                    <span class="absolute left-3 text-slate-500 font-bold text-xs">$</span>
                    <input type="number" id="modal-invest-amount" name="amount" step="0.01" required class="bg-[#070A11] border border-slate-850 text-white rounded-lg pl-7 pr-3 py-2 text-xs focus:outline-none w-full font-mono font-bold">
                </div>
                <span class="text-[9px] text-slate-500 mt-1 block" id="modal-amount-limits">Limits: $100.00 - $10,000.00</span>
            </div>

            <div class="bg-amber-500/10 border border-amber-500/25 rounded-2xl p-3 text-[10px] text-amber-500 leading-normal">
                <i class="fa-solid fa-triangle-exclamation mr-1"></i>
                By clicking confirm, the investment sum will be debited from your checking balance and locked. Payouts will be credited to your wallet in scheduled intervals.
            </div>

            <button type="submit" class="w-full bg-brand-emerald hover:bg-emerald-600 text-white font-semibold py-2.5 rounded-xl text-xs shadow-md transition flex items-center justify-center gap-1.5">
                <i class="fa-solid fa-circle-check"></i> Confirm & Lock Funds
            </button>
        </form>
    </div>
</div>

<script>
// Live return calculations on keyup/change
function updateCalculator(element) {
    const input = $(element);
    const amount = parseFloat(input.val()) || 0;
    const rate = parseFloat(input.data('rate')) || 0;
    const interval = parseInt(input.data('interval')) || 1;
    const locked = parseInt(input.data('locked')) || 1;
    
    const count = Math.max(1, Math.floor(locked / interval));
    const installmentPayout = amount * (rate / 100);
    const totalProfit = installmentPayout * count;
    
    const card = input.closest('.bg-white, .dark\\:bg-brand-secondary');
    card.find('.calc-installment-display').text('$' + installmentPayout.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2}));
    card.find('.calc-profit-display').text('$' + totalProfit.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2}));
}

$(document).ready(function() {
    // Initial calculation on load
    $('.calc-amount-input').each(function() {
        updateCalculator(this);
    });

    // Binding listener
    $('.calc-amount-input').on('input change', function() {
        updateCalculator(this);
    });

    // Opening invest confirmation modal
    $('.open-invest-modal-btn').on('click', function() {
        const btn = $(this);
        const planId = btn.data('id');
        const name = btn.data('name');
        const minVal = parseFloat(btn.data('min'));
        const maxVal = parseFloat(btn.data('max'));
        const rate = parseFloat(btn.data('rate'));
        const interval = parseInt(btn.data('interval'));
        const locked = parseInt(btn.data('locked'));
        
        // Find matching calc amount in that card
        const card = btn.closest('.bg-white, .dark\\:bg-brand-secondary');
        const currentAmount = card.find('.calc-amount-input').val();
        
        // Populate modal values
        $('#modal-plan-id').val(planId);
        $('#modal-plan-name').text(name);
        $('#modal-interest-rate').text(rate.toFixed(2) + '%');
        $('#modal-lock-period').text(locked + ' Days');
        $('#modal-invest-amount').val(currentAmount).attr('min', minVal).attr('max', maxVal);
        $('#modal-amount-limits').text('Limits: $' + minVal.toLocaleString() + ' - $' + maxVal.toLocaleString());
        
        // Calculate maturity date
        const maturity = new Date();
        maturity.setDate(maturity.getDate() + locked);
        const formattedDate = maturity.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
        $('#modal-maturity-date').text(formattedDate);
        
        $('#invest-confirm-modal').removeClass('hidden').addClass('flex');
    });

    // Submit invest form
    $('#invest-form').on('submit', function(e) {
        e.preventDefault();
        const form = $(this);
        const submitBtn = form.find('[type="submit"]');
        const originalHtml = submitBtn.html();

        submitBtn.prop('disabled', true).html('<i class="fa-solid fa-spinner animate-spin"></i> Locking funds...');

        $.ajax({
            url: 'process_fdr.php',
            type: 'POST',
            data: form.serialize(),
            dataType: 'json',
            success: function(res) {
                submitBtn.prop('disabled', false).html(originalHtml);
                if (res.status === 'success') {
                    window.showToast('FDR Created', res.message, 'success');
                    $('#invest-confirm-modal').addClass('hidden').removeClass('flex');
                    setTimeout(() => {
                        window.location.href = 'fdr_list.php';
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
