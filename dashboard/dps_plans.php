<?php
require_once '../includes/auth_check.php';
$page_title = "DPS Savings Plans | ApexBank";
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

// Fetch active DPS plans
try {
    $stmt = $pdo->prepare("SELECT * FROM dps_plans WHERE status = 'Active' ORDER BY per_installment ASC");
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
                    <h1 class="font-display font-extrabold text-xl sm:text-2xl text-slate-900 dark:text-white">Deposit Pension Scheme (DPS) Plans</h1>
                    <p class="text-xs text-slate-400">Build long-term wealth by making periodic installment savings with guaranteed interest returns.</p>
                </div>
            </div>

            <!-- Wallet Balance Card -->
            <div class="bg-gradient-to-tr from-brand-emerald to-emerald-600 rounded-3xl p-6 shadow-premium text-white flex justify-between items-center max-w-md">
                <div>
                    <p class="text-xs uppercase tracking-wider opacity-85">Available Balance</p>
                    <p class="text-2xl font-black font-mono mt-1">$<?php echo number_format($current_user['balance'], 2); ?></p>
                </div>
                <div class="w-12 h-12 bg-white/10 rounded-2xl flex items-center justify-center text-xl">
                    <i class="fa-solid fa-piggy-bank"></i>
                </div>
            </div>

            <!-- DPS Plans Grid -->
            <?php if (empty($plans)): ?>
                <div class="bg-white dark:bg-brand-secondary border border-slate-100 dark:border-slate-800 rounded-3xl p-8 text-center">
                    <p class="text-slate-400 text-sm">No DPS plans are currently available. Please check back later.</p>
                </div>
            <?php else: ?>
                <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-6">
                    <?php foreach ($plans as $plan): 
                        $total_deposit = $plan['per_installment'] * $plan['total_installment'];
                        $interest_payout = $total_deposit * ($plan['interest_rate'] / 100);
                        $maturity_amount = $total_deposit + $interest_payout;
                    ?>
                        <div class="bg-white dark:bg-brand-secondary border border-slate-100 dark:border-slate-800 rounded-3xl p-6 shadow-premium flex flex-col justify-between space-y-6">
                            
                            <!-- Card Header -->
                            <div>
                                <span class="text-[9px] font-bold text-brand-emerald uppercase bg-emerald-500/10 px-2 py-0.5 rounded-full border border-emerald-500/20">DPS Pension</span>
                                <h3 class="font-display font-extrabold text-lg text-slate-900 dark:text-white mt-2"><?php echo htmlspecialchars($plan['name']); ?></h3>
                                <p class="text-[10px] text-slate-400 mt-1">Deducted every <?php echo $plan['installment_interval']; ?> Days | <?php echo $plan['total_installment']; ?> Total Payments</p>
                            </div>

                            <!-- Card Rates -->
                            <div class="grid grid-cols-2 gap-4 border-y border-slate-50 dark:border-slate-800/80 py-4 text-xs font-semibold">
                                <div>
                                    <span class="block text-[9px] text-slate-400 uppercase">Per Installment</span>
                                    <span class="text-base font-black text-slate-900 dark:text-white font-mono mt-0.5">$<?php echo number_format($plan['per_installment'], 2); ?></span>
                                </div>
                                <div>
                                    <span class="block text-[9px] text-slate-400 uppercase">Interest Rate</span>
                                    <span class="text-base font-black text-brand-emerald font-mono mt-0.5"><?php echo number_format($plan['interest_rate'], 2); ?>%</span>
                                </div>
                            </div>

                            <!-- Plan Yield Details -->
                            <div class="bg-slate-55 dark:bg-brand-deep rounded-2xl p-4 space-y-2 text-xs border border-slate-100 dark:border-slate-800/80">
                                <h4 class="font-bold text-[10px] text-slate-900 dark:text-white uppercase tracking-wider flex items-center gap-1.5 mb-1">
                                    <i class="fa-solid fa-chart-line text-brand-emerald"></i> Maturity Projections
                                </h4>
                                
                                <div class="flex justify-between">
                                    <span class="text-slate-400">Total Principal Deposit:</span>
                                    <span class="font-bold text-slate-950 dark:text-white font-mono">$<?php echo number_format($total_deposit, 2); ?></span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-slate-400">Interest Earned:</span>
                                    <span class="font-bold text-brand-emerald font-mono">+$<?php echo number_format($interest_payout, 2); ?></span>
                                </div>
                                <hr class="border-slate-100 dark:border-slate-800 my-1">
                                <div class="flex justify-between font-bold">
                                    <span class="text-slate-950 dark:text-white">Estimated Maturity Value:</span>
                                    <span class="text-brand-blue font-mono">$<?php echo number_format($maturity_amount, 2); ?></span>
                                </div>
                            </div>

                            <!-- Penalty Policies -->
                            <div class="text-[9px] text-slate-400 leading-normal border-t border-slate-100 dark:border-slate-850 pt-3">
                                <p><strong class="text-red-400"><i class="fa-solid fa-triangle-exclamation"></i> Delay penalty:</strong> If payment is delayed past <?php echo $plan['delay_charge_days']; ?> days, a late fee of <strong>$<?php echo number_format($plan['delay_fixed_charge'], 2); ?> + <?php echo number_format($plan['delay_percent_charge'], 2); ?>%</strong> will apply.</p>
                            </div>

                            <!-- Purchase Action Button -->
                            <button type="button" 
                                    class="w-full bg-brand-emerald hover:bg-emerald-600 text-white font-semibold py-2.5 rounded-xl text-xs shadow-md transition open-apply-modal-btn"
                                    data-id="<?php echo $plan['id']; ?>"
                                    data-name="<?php echo htmlspecialchars($plan['name']); ?>"
                                    data-installment="<?php echo $plan['per_installment']; ?>"
                                    data-total-count="<?php echo $plan['total_installment']; ?>"
                                    data-rate="<?php echo $plan['interest_rate']; ?>"
                                    data-interval="<?php echo $plan['installment_interval']; ?>"
                                    data-maturity="<?php echo $maturity_amount; ?>">
                                Apply Now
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

<!-- Apply Confirmation Modal -->
<div id="apply-confirm-modal" class="hidden fixed inset-0 z-50 bg-black/60 backdrop-blur-sm justify-center items-center p-4 modal-container">
    <div class="bg-white dark:bg-[#0E1626] border border-slate-200 dark:border-slate-800 rounded-3xl w-full max-w-sm p-6 shadow-2xl space-y-4 text-slate-800 dark:text-white">
        <div class="flex justify-between items-start">
            <h3 class="font-display font-bold text-sm text-slate-900 dark:text-white">Confirm DPS Application</h3>
            <button class="w-8 h-8 rounded-lg hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-400 flex items-center justify-center modal-close-btn">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        
        <form id="apply-form" class="space-y-4">
            <input type="hidden" name="action" value="apply_dps">
            <input type="hidden" name="plan_id" id="modal-plan-id">
            
            <div class="bg-slate-50 dark:bg-brand-deep rounded-2xl p-4 space-y-2 text-xs border border-slate-100 dark:border-slate-800/80">
                <div class="flex justify-between">
                    <span class="text-slate-400">Pension Scheme</span>
                    <span id="modal-plan-name" class="font-bold text-slate-900 dark:text-white">Scheme Name</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-400">Installment Sum</span>
                    <span id="modal-installment" class="font-bold text-slate-900 dark:text-white font-mono">$0.00</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-400">Total Installments</span>
                    <span id="modal-total-count" class="font-bold text-slate-900 dark:text-white">0 Payments</span>
                </div>
                <div class="flex justify-between border-t border-slate-100 dark:border-slate-800 pt-1 font-semibold">
                    <span class="text-slate-900 dark:text-white">Est. Maturity Payout</span>
                    <span id="modal-maturity" class="text-brand-blue font-mono">$0.00</span>
                </div>
            </div>

            <div class="bg-amber-500/10 border border-amber-500/25 rounded-2xl p-3 text-[10px] text-amber-500 leading-normal">
                <i class="fa-solid fa-circle-info mr-1"></i>
                The first installment of <strong id="modal-first-installment-strong">$0.00</strong> will be deducted instantly from your balance. Future installments will auto-debit every <span id="modal-interval-days">30</span> days.
            </div>

            <button type="submit" class="w-full bg-brand-emerald hover:bg-emerald-600 text-white font-semibold py-2.5 rounded-xl text-xs shadow-md transition flex items-center justify-center gap-1.5">
                <i class="fa-solid fa-check"></i> Authorize & Open DPS
            </button>
        </form>
    </div>
</div>

<script>
$(document).ready(function() {
    // Open apply confirmation modal
    $('.open-apply-modal-btn').on('click', function() {
        const btn = $(this);
        const planId = btn.data('id');
        const name = btn.data('name');
        const installment = parseFloat(btn.data('installment'));
        const count = parseInt(btn.data('total-count'));
        const interval = parseInt(btn.data('interval'));
        const maturity = parseFloat(btn.data('maturity'));
        
        // Populate modal values
        $('#modal-plan-id').val(planId);
        $('#modal-plan-name').text(name);
        $('#modal-installment').text('$' + installment.toFixed(2));
        $('#modal-total-count').text(count + ' payments');
        $('#modal-maturity').text('$' + maturity.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2}));
        $('#modal-first-installment-strong').text('$' + installment.toFixed(2));
        $('#modal-interval-days').text(interval);
        
        $('#apply-confirm-modal').removeClass('hidden').addClass('flex');
    });

    // Submit apply form
    $('#apply-form').on('submit', function(e) {
        e.preventDefault();
        const form = $(this);
        const submitBtn = form.find('[type="submit"]');
        const originalHtml = submitBtn.html();

        submitBtn.prop('disabled', true).html('<i class="fa-solid fa-spinner animate-spin"></i> Initializing...');

        $.ajax({
            url: 'process_dps.php',
            type: 'POST',
            data: form.serialize(),
            dataType: 'json',
            success: function(res) {
                submitBtn.prop('disabled', false).html(originalHtml);
                if (res.status === 'success') {
                    window.showToast('DPS Created', res.message, 'success');
                    $('#apply-confirm-modal').addClass('hidden').removeClass('flex');
                    setTimeout(() => {
                        window.location.href = 'dps_list.php';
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
