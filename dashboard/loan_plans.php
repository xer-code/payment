<?php
require_once '../includes/auth_check.php';
$page_title = "Loan Plans | ApexBank";
$path_prefix = "../";
include '../includes/head.php';

if (!isset($pdo) || $pdo === null) {
    die("Database connection error");
}

// Check if Loan module is enabled
$json_path = '../includes/settings_data.json';
$settings = [];
if (file_exists($json_path)) {
    $settings = json_decode(file_get_contents($json_path), true);
}
if (($settings['config']['loan_module'] ?? 'off') !== 'on') {
    header("Location: index.php");
    exit;
}

// Fetch active Loan plans
try {
    $stmt = $pdo->prepare("SELECT * FROM loan_plans WHERE status = 'Active' ORDER BY min_amount ASC");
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
                    <h1 class="font-display font-extrabold text-xl sm:text-2xl text-slate-900 dark:text-white">Apply for a Loan</h1>
                    <p class="text-xs text-slate-400">Select a dynamic lending scheme, calculate repayment schedules, and request credit funds.</p>
                </div>
            </div>

            <!-- Loan Plans Grid -->
            <?php if (empty($plans)): ?>
                <div class="bg-white dark:bg-brand-secondary border border-slate-100 dark:border-slate-800 rounded-3xl p-8 text-center">
                    <p class="text-slate-400 text-sm">No loan plans are currently available. Please check back later.</p>
                </div>
            <?php else: ?>
                <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-6">
                    <?php foreach ($plans as $plan): 
                        $fields = json_decode($plan['form_fields'] ?? '[]', true) ?? [];
                    ?>
                        <div class="bg-white dark:bg-brand-secondary border border-slate-100 dark:border-slate-800 rounded-3xl p-6 shadow-premium flex flex-col justify-between space-y-6">
                            
                            <!-- Card Header -->
                            <div>
                                <span class="text-[9px] font-bold text-brand-emerald uppercase bg-emerald-500/10 px-2 py-0.5 rounded-full border border-emerald-500/20">Credit Scheme</span>
                                <h3 class="font-display font-extrabold text-lg text-slate-900 dark:text-white mt-2"><?php echo htmlspecialchars($plan['name']); ?></h3>
                                <p class="text-[10px] text-slate-400 mt-1">Repayments every <?php echo $plan['installment_interval']; ?> Days | <?php echo $plan['total_installment']; ?> Total Payments</p>
                            </div>

                            <!-- Card Rates -->
                            <div class="grid grid-cols-2 gap-4 border-y border-slate-50 dark:border-slate-800/80 py-4 text-xs font-semibold">
                                <div>
                                    <span class="block text-[9px] text-slate-400 uppercase">Limit Range</span>
                                    <span class="text-xs font-black text-slate-900 dark:text-white font-mono mt-0.5">
                                        $<?php echo number_format($plan['min_amount']); ?> – $<?php echo number_format($plan['max_amount']); ?>
                                    </span>
                                </div>
                                <div>
                                    <span class="block text-[9px] text-slate-400 uppercase">Installment Size</span>
                                    <span class="text-base font-black text-brand-emerald font-mono mt-0.5"><?php echo number_format($plan['per_installment'], 2); ?>%</span>
                                </div>
                            </div>

                            <!-- Plan Yield Details -->
                            <div class="bg-slate-55 dark:bg-brand-deep rounded-2xl p-4 space-y-2 text-xs border border-slate-100 dark:border-slate-800/80">
                                <h4 class="font-bold text-[10px] text-slate-900 dark:text-white uppercase tracking-wider flex items-center gap-1.5 mb-1">
                                    <i class="fa-solid fa-calculator text-brand-emerald"></i> Repayment Estimator
                                </h4>
                                
                                <div>
                                    <label class="block text-[9px] text-slate-400 uppercase font-semibold mb-1">Calculate for Borrowed Sum ($):</label>
                                    <input type="number" 
                                           class="w-full bg-slate-50 dark:bg-brand-secondary border border-slate-200 dark:border-slate-850 rounded-lg px-2.5 py-1 text-slate-800 dark:text-white text-xs focus:outline-none calc-amount-input font-mono"
                                           data-min="<?php echo $plan['min_amount']; ?>"
                                           data-max="<?php echo $plan['max_amount']; ?>"
                                           data-pct="<?php echo $plan['per_installment']; ?>"
                                           data-installments="<?php echo $plan['total_installment']; ?>"
                                           value="<?php echo $plan['min_amount']; ?>">
                                </div>

                                <div class="flex justify-between pt-2">
                                    <span class="text-slate-400">Installment Size:</span>
                                    <span class="font-bold text-slate-950 dark:text-white font-mono calc-installment-val">$0.00</span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-slate-400">Total Interest Yield:</span>
                                    <span class="font-bold text-red-500 font-mono calc-interest-val">$0.00</span>
                                </div>
                                <hr class="border-slate-100 dark:border-slate-800 my-1">
                                <div class="flex justify-between font-bold">
                                    <span class="text-slate-950 dark:text-white">Estimated Repay Total:</span>
                                    <span class="text-brand-blue font-mono calc-total-val">$0.00</span>
                                </div>
                            </div>

                            <!-- Penalty Policies -->
                            <div class="text-[9px] text-slate-400 leading-normal border-t border-slate-100 dark:border-slate-850 pt-3">
                                <p><strong class="text-red-400"><i class="fa-solid fa-triangle-exclamation"></i> Delay penalty:</strong> Overdue payments past <?php echo $plan['delay_charge_days']; ?> days incur late fees of <strong>$<?php echo number_format($plan['delay_fixed_charge'], 2); ?> + <?php echo number_format($plan['delay_percent_charge'], 2); ?>%</strong>.</p>
                            </div>

                            <!-- Purchase Action Button -->
                            <button type="button" 
                                    class="w-full bg-brand-emerald hover:bg-emerald-600 text-white font-semibold py-2.5 rounded-xl text-xs shadow-md transition open-apply-modal-btn"
                                    data-id="<?php echo $plan['id']; ?>"
                                    data-name="<?php echo htmlspecialchars($plan['name']); ?>"
                                    data-min="<?php echo $plan['min_amount']; ?>"
                                    data-max="<?php echo $plan['max_amount']; ?>"
                                    data-instructions="<?php echo htmlspecialchars($plan['instructions']); ?>"
                                    data-fields='<?php echo htmlspecialchars($plan['form_fields'] ?? '[]'); ?>'>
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
    <div class="bg-white dark:bg-[#0E1626] border border-slate-200 dark:border-slate-800 rounded-3xl w-full max-w-md p-6 shadow-2xl flex flex-col max-h-[92vh] text-slate-800 dark:text-white">
        <div class="flex justify-between items-start flex-shrink-0 mb-4">
            <h3 class="font-display font-bold text-sm text-slate-900 dark:text-white">Submit Loan Application</h3>
            <button class="w-8 h-8 rounded-lg hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-400 flex items-center justify-center modal-close-btn">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        
        <form id="apply-form" class="overflow-y-auto pr-1 space-y-4 flex-grow text-xs" enctype="multipart/form-data">
            <input type="hidden" name="action" value="apply_loan">
            <input type="hidden" name="plan_id" id="modal-plan-id">
            
            <div class="bg-slate-50 dark:bg-brand-deep rounded-2xl p-4 space-y-1.5 border border-slate-100 dark:border-slate-800/80">
                <div class="flex justify-between">
                    <span class="text-slate-400">Credit Scheme</span>
                    <span id="modal-plan-name" class="font-bold text-slate-900 dark:text-white">Scheme Name</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-400">Lending Bounds</span>
                    <span id="modal-limits" class="font-bold text-slate-900 dark:text-white font-mono">$0 - $0</span>
                </div>
            </div>

            <!-- Instructions banner -->
            <div id="instructions-box" class="hidden bg-brand-emerald/10 border border-brand-emerald/20 rounded-2xl p-3 leading-normal text-slate-650 dark:text-slate-350">
                <i class="fa-solid fa-circle-info mr-1 text-brand-emerald"></i>
                <span id="modal-instructions-text">Instructions here...</span>
            </div>

            <!-- Requested Amount -->
            <div>
                <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Requested Loan Amount ($) *</label>
                <input type="number" step="0.01" name="amount" id="modal-amount-input" required class="bg-slate-50 dark:bg-brand-deep border border-slate-200 dark:border-slate-800 text-slate-800 dark:text-slate-200 placeholder-slate-400 rounded-lg px-3 py-2 focus:outline-none focus:ring-1 focus:ring-brand-emerald w-full font-mono font-bold">
            </div>

            <!-- Dynamic requirements fields container -->
            <div id="dynamic-fields-container" class="space-y-4"></div>

            <button type="submit" class="w-full bg-brand-emerald hover:bg-emerald-600 text-white font-semibold py-2.5 rounded-xl text-xs shadow-md transition flex items-center justify-center gap-1.5 mt-4">
                <i class="fa-solid fa-paper-plane"></i> Submit Request
            </button>
        </form>
    </div>
</div>

<script>
$(document).ready(function() {
    // Recalculate calculator values
    function updateCalculators() {
        $('.calc-amount-input').each(function() {
            const input = $(this);
            const card = input.closest('div');
            
            const amount = parseFloat(input.val()) || 0;
            const pct = parseFloat(input.data('pct'));
            const installments = parseInt(input.data('installments'));
            
            const installmentVal = amount * (pct / 100);
            const totalRepay = installmentVal * installments;
            const interestVal = Math.max(0, totalRepay - amount);
            
            input.closest('.bg-white, .dark\\:bg-brand-secondary').find('.calc-installment-val').text('$' + installmentVal.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2}));
            input.closest('.bg-white, .dark\\:bg-brand-secondary').find('.calc-interest-val').text('+$' + interestVal.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2}));
            input.closest('.bg-white, .dark\\:bg-brand-secondary').find('.calc-total-val').text('$' + totalRepay.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2}));
        });
    }
    
    updateCalculators();
    $('.calc-amount-input').on('input keyup change', updateCalculators);

    // Open apply confirmation modal
    $('.open-apply-modal-btn').on('click', function() {
        const btn = $(this);
        const planId = btn.data('id');
        const name = btn.data('name');
        const minVal = parseFloat(btn.data('min'));
        const maxVal = parseFloat(btn.data('max'));
        const instructions = btn.data('instructions');
        
        let fields = [];
        try {
            fields = btn.data('fields');
            if (typeof fields === 'string') fields = JSON.parse(fields);
        } catch(e) {
            fields = [];
        }
        
        // Populate modal values
        $('#modal-plan-id').val(planId);
        $('#modal-plan-name').text(name);
        $('#modal-limits').text('$' + minVal.toLocaleString() + ' – $' + maxVal.toLocaleString());
        $('#modal-amount-input').val(minVal).attr('min', minVal).attr('max', maxVal);
        
        // Show instructions if defined
        if (instructions && instructions.trim()) {
            $('#modal-instructions-text').text(instructions);
            $('#instructions-box').removeClass('hidden');
        } else {
            $('#instructions-box').addClass('hidden');
        }
        
        // Build dynamic fields
        const fieldsContainer = $('#dynamic-fields-container').empty();
        fields.forEach(field => {
            let inputHtml = '';
            const requiredAttr = field.required ? 'required' : '';
            const requiredLabel = field.required ? ' *' : '';
            
            if (field.type === 'textarea') {
                inputHtml = `<textarea name="${field.name}" ${requiredAttr} rows="3" class="w-full bg-slate-50 dark:bg-brand-deep border border-slate-200 dark:border-slate-800 text-slate-800 dark:text-slate-200 placeholder-slate-400 rounded-lg px-3 py-2 focus:outline-none"></textarea>`;
            } else if (field.type === 'select') {
                inputHtml = `<select name="${field.name}" ${requiredAttr} class="w-full bg-slate-50 dark:bg-brand-deep border border-slate-200 dark:border-slate-800 text-slate-800 dark:text-slate-200 rounded-lg px-3 py-2 focus:outline-none"></select>`;
            } else {
                inputHtml = `<input type="${field.type}" name="${field.name}" ${requiredAttr} class="w-full bg-slate-50 dark:bg-brand-deep border border-slate-200 dark:border-slate-800 text-slate-800 dark:text-slate-200 placeholder-slate-400 rounded-lg px-3 py-2 focus:outline-none">`;
            }
            
            fieldsContainer.append(`
                <div>
                    <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">${field.label}${requiredLabel}</label>
                    ${inputHtml}
                </div>
            `);
        });
        
        $('#apply-confirm-modal').removeClass('hidden').addClass('flex');
    });

    // Submit apply form using FormData (to support files upload)
    $('#apply-form').on('submit', function(e) {
        e.preventDefault();
        const form = $(this);
        const submitBtn = form.find('[type="submit"]');
        const originalHtml = submitBtn.html();

        submitBtn.prop('disabled', true).html('<i class="fa-solid fa-spinner animate-spin"></i> Submitting application...');

        const fd = new FormData(this);

        $.ajax({
            url: 'process_loan.php',
            type: 'POST',
            data: fd,
            processData: false,
            contentType: false,
            dataType: 'json',
            success: function(res) {
                submitBtn.prop('disabled', false).html(originalHtml);
                if (res.status === 'success') {
                    window.showToast('Loan Requested', res.message, 'success');
                    $('#apply-confirm-modal').addClass('hidden').removeClass('flex');
                    setTimeout(() => {
                        window.location.href = 'loans.php';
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
