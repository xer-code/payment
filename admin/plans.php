<?php
require_once '../includes/admin_auth_check.php';
$page_title = "Manage Plans | ApexBank Console";
$path_prefix = "../";
include '../includes/head.php';

if (!isset($pdo) || $pdo === null) {
    die("Database connection error in plans.php");
}

// Fetch FDR Plans from database
try {
    $stmt = $pdo->query("SELECT * FROM fdr_plans ORDER BY id DESC");
    $fdr_plans = $stmt->fetchAll();
} catch (PDOException $e) {
    $fdr_plans = [];
}

// Fetch DPS Plans from database
try {
    $stmt = $pdo->query("SELECT * FROM dps_plans ORDER BY id DESC");
    $dps_plans = $stmt->fetchAll();
} catch (PDOException $e) {
    $dps_plans = [];
}

// Fetch Loan Plans from database
try {
    $stmt = $pdo->query("SELECT * FROM loan_plans ORDER BY id DESC");
    $loan_plans = $stmt->fetchAll();
} catch (PDOException $e) {
    $loan_plans = [];
}
?>

<div class="flex min-h-screen bg-[#070A11]">
    <!-- Admin Sidebar -->
    <?php include '../includes/admin-sidebar.php'; ?>
    
    <!-- Content Area -->
    <div class="flex-grow lg:pl-64 flex flex-col min-h-screen text-slate-350 bg-[#070A11]">
        <!-- Admin Header -->
        <?php include '../includes/admin-header.php'; ?>
        
        <!-- Page Body -->
        <main class="flex-grow p-4 lg:p-8 space-y-6 page-fade-in bg-[#070A11]">
            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
                <div>
                    <h1 class="font-display font-extrabold text-xl sm:text-2xl text-white">Investment & Savings Plans</h1>
                    <p class="text-xs text-slate-500">Configure Fixed Deposit plans, DPS options, and credit lending criteria.</p>
                </div>
                
                <!-- Tab Switches & Action Buttons -->
                <div class="flex items-center gap-3 w-full sm:w-auto">
                    <div class="bg-[#0E1626] border border-slate-900 rounded-xl p-1 flex">
                        <button id="tab-btn-fdr" class="px-4 py-1.5 rounded-lg text-xs font-semibold transition bg-brand-emerald text-white" onclick="switchTab('fdr')">
                            FDR Plans
                        </button>
                        <button id="tab-btn-dps" class="px-4 py-1.5 rounded-lg text-xs font-semibold transition text-slate-400 hover:text-white" onclick="switchTab('dps')">
                            DPS Plans
                        </button>
                        <button id="tab-btn-loans" class="px-4 py-1.5 rounded-lg text-xs font-semibold transition text-slate-400 hover:text-white" onclick="switchTab('loans')">
                            Loan Plans
                        </button>
                    </div>

                    <button id="add-plan-btn" class="bg-brand-emerald text-white px-4 py-2 rounded-xl text-xs font-semibold hover:bg-emerald-600 transition glow-btn flex items-center gap-1.5">
                        <i class="fa-solid fa-plus"></i> Add Plan
                    </button>
                </div>
            </div>

            <!-- Tab Content: FDR Plans (Live) -->
            <div id="tab-content-fdr" class="space-y-6">
                <div class="bg-[#0E1626] border border-slate-900 rounded-3xl shadow-premium overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead>
                                <tr class="text-[10px] text-slate-500 uppercase tracking-wider bg-[#0c1220] border-b border-slate-900">
                                    <th class="px-6 py-3.5 font-semibold">Plan Name</th>
                                    <th class="px-6 py-3.5 font-semibold">Interest Rate</th>
                                    <th class="px-6 py-3.5 font-semibold">Payout Interval</th>
                                    <th class="px-6 py-3.5 font-semibold">Lock Period</th>
                                    <th class="px-6 py-3.5 font-semibold">Amount Range</th>
                                    <th class="px-6 py-3.5 font-semibold">Status</th>
                                    <th class="px-6 py-3.5 font-semibold text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-900/60" id="fdr-tbody">
                                <?php if (empty($fdr_plans)): ?>
                                    <tr>
                                        <td colspan="7" class="px-6 py-8 text-center text-slate-500">No FDR plans defined. Click "Add Plan" to create one.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($fdr_plans as $plan): ?>
                                        <tr class="hover:bg-[#111B2E]/30 transition duration-150" id="plan-row-<?php echo $plan['id']; ?>">
                                            <td class="px-6 py-4 font-bold text-white"><?php echo htmlspecialchars($plan['name']); ?></td>
                                            <td class="px-6 py-4 text-brand-emerald font-bold font-mono"><?php echo number_format($plan['interest_rate'], 2); ?>%</td>
                                            <td class="px-6 py-4 text-slate-400 font-semibold"><?php echo $plan['installment_interval']; ?> Days</td>
                                            <td class="px-6 py-4 text-slate-400 font-semibold"><?php echo $plan['locked_days']; ?> Days</td>
                                            <td class="px-6 py-4 text-slate-400 font-mono">
                                                $<?php echo number_format($plan['min_amount'], 2); ?> - $<?php echo number_format($plan['max_amount'], 2); ?>
                                            </td>
                                            <td class="px-6 py-4">
                                                <?php if ($plan['status'] === 'Active'): ?>
                                                    <span class="bg-emerald-500/10 text-brand-emerald text-[9px] font-bold px-2 py-0.5 rounded-full">Active</span>
                                                <?php else: ?>
                                                    <span class="bg-red-500/10 text-red-500 text-[9px] font-bold px-2 py-0.5 rounded-full">Inactive</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="px-6 py-4 text-right space-x-1 whitespace-nowrap">
                                                <button class="bg-[#1e293b] hover:bg-slate-800 text-slate-300 hover:text-white px-2.5 py-1 rounded-lg text-[10px] font-semibold transition toggle-plan-status-btn" 
                                                        data-id="<?php echo $plan['id']; ?>" 
                                                        data-status="<?php echo $plan['status']; ?>">
                                                    Toggle Status
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Tab Content: DPS Plans (Live) -->
            <div id="tab-content-dps" class="hidden space-y-6">
                <div class="bg-[#0E1626] border border-slate-900 rounded-3xl shadow-premium overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead>
                                <tr class="text-[10px] text-slate-500 uppercase tracking-wider bg-[#0c1220] border-b border-slate-900">
                                    <th class="px-6 py-3.5 font-semibold">Plan Name</th>
                                    <th class="px-6 py-3.5 font-semibold">Installment Info</th>
                                    <th class="px-6 py-3.5 font-semibold">Interest Rate</th>
                                    <th class="px-6 py-3.5 font-semibold">Overdue Penalty (Delay)</th>
                                    <th class="px-6 py-3.5 font-semibold">Status</th>
                                    <th class="px-6 py-3.5 font-semibold text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-900/60" id="dps-tbody">
                                <?php if (empty($dps_plans)): ?>
                                    <tr>
                                        <td colspan="6" class="px-6 py-8 text-center text-slate-500">No DPS plans defined. Click "Add Plan" to create one.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($dps_plans as $plan): ?>
                                        <tr class="hover:bg-[#111B2E]/30 transition duration-150" id="dps-plan-row-<?php echo $plan['id']; ?>">
                                            <td class="px-6 py-4 font-bold text-white"><?php echo htmlspecialchars($plan['name']); ?></td>
                                            <td class="px-6 py-4 text-slate-400 font-semibold">
                                                $<?php echo number_format($plan['per_installment'], 2); ?> every <?php echo $plan['installment_interval']; ?> Days <br>
                                                <span class="text-[9px] text-slate-500">Total: <?php echo $plan['total_installment']; ?> installments ($<?php echo number_format($plan['per_installment'] * $plan['total_installment'], 2); ?> principal)</span>
                                            </td>
                                            <td class="px-6 py-4 text-brand-emerald font-bold font-mono"><?php echo number_format($plan['interest_rate'], 2); ?>%</td>
                                            <td class="px-6 py-4 text-slate-400">
                                                After <?php echo $plan['delay_charge_days']; ?> Days: <br>
                                                <span class="text-[9px] text-red-400 font-mono">+$<?php echo number_format($plan['delay_fixed_charge'], 2); ?> + <?php echo number_format($plan['delay_percent_charge'], 2); ?>%</span>
                                            </td>
                                            <td class="px-6 py-4">
                                                <?php if ($plan['status'] === 'Active'): ?>
                                                    <span class="bg-emerald-500/10 text-brand-emerald text-[9px] font-bold px-2 py-0.5 rounded-full">Active</span>
                                                <?php else: ?>
                                                    <span class="bg-red-500/10 text-red-500 text-[9px] font-bold px-2 py-0.5 rounded-full">Inactive</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="px-6 py-4 text-right space-x-1 whitespace-nowrap">
                                                <button class="bg-[#1e293b] hover:bg-slate-800 text-slate-300 hover:text-white px-2.5 py-1 rounded-lg text-[10px] font-semibold transition toggle-dps-plan-status-btn" 
                                                        data-id="<?php echo $plan['id']; ?>" 
                                                        data-status="<?php echo $plan['status']; ?>">
                                                    Toggle Status
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Tab Content: Loan Plans (Live) -->
            <div id="tab-content-loans" class="hidden space-y-6">
                <div class="bg-[#0E1626] border border-slate-900 rounded-3xl shadow-premium overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead>
                                <tr class="text-[10px] text-slate-500 uppercase tracking-wider bg-[#0c1220] border-b border-slate-900">
                                    <th class="px-6 py-3.5 font-semibold">Plan Name</th>
                                    <th class="px-6 py-3.5 font-semibold">Installment Info</th>
                                    <th class="px-6 py-3.5 font-semibold">Lending Range</th>
                                    <th class="px-6 py-3.5 font-semibold">Overdue Penalty (Delay)</th>
                                    <th class="px-6 py-3.5 font-semibold">Status</th>
                                    <th class="px-6 py-3.5 font-semibold text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-900/60" id="loans-tbody">
                                <?php if (empty($loan_plans)): ?>
                                    <tr>
                                        <td colspan="6" class="px-6 py-8 text-center text-slate-500">No loan plans defined. Click "Add Plan" to create one.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($loan_plans as $plan): 
                                        $fields = json_decode($plan['form_fields'] ?? '[]', true) ?? [];
                                    ?>
                                        <tr class="hover:bg-[#111B2E]/30 transition duration-150" id="loan-plan-row-<?php echo $plan['id']; ?>">
                                            <td class="px-6 py-4 font-bold text-white"><?php echo htmlspecialchars($plan['name']); ?></td>
                                            <td class="px-6 py-4 text-slate-400 font-semibold">
                                                <?php echo number_format($plan['per_installment'], 2); ?>% of Loan every <?php echo $plan['installment_interval']; ?> Days <br>
                                                <span class="text-[9px] text-slate-500">Total: <?php echo $plan['total_installment']; ?> installments (<?php echo number_format($plan['per_installment'] * $plan['total_installment'], 2); ?>% total repayment)</span>
                                            </td>
                                            <td class="px-6 py-4 text-slate-400 font-mono">
                                                $<?php echo number_format($plan['min_amount'], 2); ?> - $<?php echo number_format($plan['max_amount'], 2); ?>
                                            </td>
                                            <td class="px-6 py-4 text-slate-400 font-semibold">
                                                After <?php echo $plan['delay_charge_days']; ?> Days: <br>
                                                <span class="text-[9px] text-red-400 font-mono">+$<?php echo number_format($plan['delay_fixed_charge'], 2); ?> + <?php echo number_format($plan['delay_percent_charge'], 2); ?>%</span>
                                            </td>
                                            <td class="px-6 py-4">
                                                <?php if ($plan['status'] === 'Active'): ?>
                                                    <span class="bg-emerald-500/10 text-brand-emerald text-[9px] font-bold px-2 py-0.5 rounded-full">Active</span>
                                                <?php else: ?>
                                                    <span class="bg-red-500/10 text-red-500 text-[9px] font-bold px-2 py-0.5 rounded-full">Inactive</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="px-6 py-4 text-right space-x-1 whitespace-nowrap">
                                                <button class="bg-[#1e293b] hover:bg-slate-800 text-slate-300 hover:text-white px-2.5 py-1 rounded-lg text-[10px] font-semibold transition toggle-loan-plan-status-btn" 
                                                        data-id="<?php echo $plan['id']; ?>" 
                                                        data-status="<?php echo $plan['status']; ?>">
                                                    Toggle Status
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<!-- Add FDR Plan Modal -->
<div id="add-plan-modal" class="hidden fixed inset-0 z-50 bg-black/60 backdrop-blur-sm justify-center items-center p-4 modal-container">
    <div class="bg-white dark:bg-[#0E1626] border border-slate-200 dark:border-slate-800 rounded-3xl w-full max-w-md p-6 shadow-2xl space-y-4 text-slate-800 dark:text-white">
        <div class="flex justify-between items-start">
            <h3 class="font-display font-bold text-sm text-slate-900 dark:text-white">Create Fixed Deposit (FDR) Plan</h3>
            <button class="w-8 h-8 rounded-lg hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-400 flex items-center justify-center modal-close-btn">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        
        <form id="add-plan-form" class="space-y-4">
            <input type="hidden" name="action" value="add_fdr_plan">
            
            <div>
                <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Plan Name</label>
                <input type="text" name="name" required placeholder="e.g. Standard Savings Premium" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full font-semibold">
            </div>
            
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Interest Rate (%)</label>
                    <input type="number" name="interest_rate" min="0" max="100" step="0.01" required placeholder="7.50" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full font-mono">
                </div>
                <div>
                    <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Payout Interval (In Days)</label>
                    <input type="number" name="installment_interval" min="1" required placeholder="30" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full font-mono">
                </div>
            </div>
            
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Locked Days (In Days)</label>
                    <input type="number" name="locked_days" min="1" required placeholder="365" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full font-mono">
                </div>
                <div>
                    <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Min Investment Amount ($)</label>
                    <input type="number" name="min_amount" min="1" step="0.01" required placeholder="100.00" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full font-mono">
                </div>
            </div>

            <div>
                <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Max Investment Amount ($)</label>
                <input type="number" name="max_amount" min="1" step="0.01" required placeholder="10000.00" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full font-mono">
            </div>

            <button type="submit" class="w-full bg-brand-emerald hover:bg-emerald-600 text-white font-semibold py-2.5 rounded-xl text-xs shadow-md transition flex items-center justify-center gap-1.5">
                <i class="fa-solid fa-save"></i> Save FDR Plan
            </button>
        </form>
    </div>
</div>

<!-- Add DPS Plan Modal -->
<div id="add-dps-modal" class="hidden fixed inset-0 z-50 bg-black/60 backdrop-blur-sm justify-center items-center p-4 modal-container">
    <div class="bg-white dark:bg-[#0E1626] border border-slate-200 dark:border-slate-800 rounded-3xl w-full max-w-md p-6 shadow-2xl space-y-4 text-slate-800 dark:text-white">
        <div class="flex justify-between items-start">
            <h3 class="font-display font-bold text-sm text-slate-900 dark:text-white">Create Deposit Pension (DPS) Plan</h3>
            <button class="w-8 h-8 rounded-lg hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-400 flex items-center justify-center modal-close-btn">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        
        <form id="add-dps-form" class="space-y-4">
            <input type="hidden" name="action" value="add_dps_plan">
            
            <div>
                <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Plan Name</label>
                <input type="text" name="name" required placeholder="e.g. Silver Nest Pension" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full font-semibold">
            </div>
            
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Installment Interval (Days)</label>
                    <input type="number" name="installment_interval" min="1" required placeholder="30" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full font-mono">
                </div>
                <div>
                    <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Total Installments</label>
                    <input type="number" name="total_installment" min="1" required placeholder="12" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full font-mono">
                </div>
            </div>
            
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Per Installment ($)</label>
                    <input type="number" name="per_installment" min="1" step="0.01" required placeholder="100.00" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full font-mono">
                </div>
                <div>
                    <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Interest Rate (%)</label>
                    <input type="number" name="interest_rate" min="0" max="100" step="0.01" required placeholder="6.50" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full font-mono">
                </div>
            </div>

            <div class="border-t border-slate-900 pt-3 space-y-3">
                <h4 class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Delay Penalty Settings</h4>
                
                <div class="grid grid-cols-3 gap-3">
                    <div>
                        <label class="block text-[9px] text-slate-500 mb-1 uppercase font-semibold">Delay Limit (Days)</label>
                        <input type="number" name="delay_charge_days" min="0" required placeholder="5" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-2.5 py-2 text-xs focus:outline-none w-full font-mono">
                    </div>
                    <div>
                        <label class="block text-[9px] text-slate-500 mb-1 uppercase font-semibold">Fixed Charge ($)</label>
                        <input type="number" name="delay_fixed_charge" min="0" step="0.01" required placeholder="5.00" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-2.5 py-2 text-xs focus:outline-none w-full font-mono">
                    </div>
                    <div>
                        <label class="block text-[9px] text-slate-500 mb-1 uppercase font-semibold">Percent Charge (%)</label>
                        <input type="number" name="delay_percent_charge" min="0" max="100" step="0.01" required placeholder="2.00" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-2.5 py-2 text-xs focus:outline-none w-full font-mono">
                    </div>
                </div>
            </div>

            <button type="submit" class="w-full bg-brand-emerald text-white font-semibold py-2.5 rounded-xl text-xs shadow-md transition flex items-center justify-center gap-1.5">
                <i class="fa-solid fa-save"></i> Save DPS Plan
            </button>
        </form>
    </div>
</div>

<!-- Add Loan Plan Modal -->
<div id="add-loan-modal" class="hidden fixed inset-0 z-50 bg-black/60 backdrop-blur-sm justify-center items-center p-4 modal-container">
    <div class="bg-white dark:bg-[#0E1626] border border-slate-200 dark:border-slate-800 rounded-3xl w-full max-w-xl shadow-2xl flex flex-col max-h-[92vh] text-slate-800 dark:text-white">
        <div class="flex items-center justify-between px-6 py-4 border-b border-slate-200 dark:border-slate-900 flex-shrink-0">
            <h3 class="font-display font-bold text-sm text-slate-900 dark:text-white">Create Loan Plan</h3>
            <button class="w-8 h-8 rounded-lg hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-400 flex items-center justify-center modal-close-btn">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        
        <form id="add-loan-form" class="overflow-y-auto p-6 space-y-4 flex-grow">
            <input type="hidden" name="action" value="add_loan_plan">
            
            <div>
                <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Plan Name</label>
                <input type="text" name="name" required placeholder="e.g. Personal Credit Standard" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full font-semibold">
            </div>
            
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Minimum Amount ($)</label>
                    <input type="number" name="min_amount" min="1" step="0.01" required placeholder="1000.00" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full font-mono">
                </div>
                <div>
                    <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Maximum Amount ($)</label>
                    <input type="number" name="max_amount" min="1" step="0.01" required placeholder="10000.00" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full font-mono">
                </div>
            </div>
            
            <div class="grid grid-cols-3 gap-3">
                <div>
                    <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Per Installment (%)</label>
                    <input type="number" name="per_installment" min="0.01" max="100" step="0.01" required placeholder="5.00" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full font-mono">
                </div>
                <div>
                    <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Interval (Days)</label>
                    <input type="number" name="installment_interval" min="1" required placeholder="30" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full font-mono">
                </div>
                <div>
                    <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Total Installments</label>
                    <input type="number" name="total_installment" min="1" required placeholder="24" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full font-mono">
                </div>
            </div>

            <div>
                <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Application Instructions</label>
                <textarea name="instructions" rows="3" class="w-full bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none resize-y" placeholder="Collateral guidelines, verification timelines, requirements details..."></textarea>
            </div>

            <div class="border-t border-slate-900 pt-3 space-y-3">
                <h4 class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Delay Penalty Settings</h4>
                
                <div class="grid grid-cols-3 gap-3">
                    <div>
                        <label class="block text-[9px] text-slate-500 mb-1 uppercase font-semibold">Delay Limit (Days)</label>
                        <input type="number" name="delay_charge_days" min="0" required placeholder="5" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-2.5 py-2 text-xs focus:outline-none w-full font-mono">
                    </div>
                    <div>
                        <label class="block text-[9px] text-slate-500 mb-1 uppercase font-semibold">Fixed Charge ($)</label>
                        <input type="number" name="delay_fixed_charge" min="0" step="0.01" required placeholder="10.00" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-2.5 py-2 text-xs focus:outline-none w-full font-mono">
                    </div>
                    <div>
                        <label class="block text-[9px] text-slate-500 mb-1 uppercase font-semibold">Percent Charge (%)</label>
                        <input type="number" name="delay_percent_charge" min="0" max="100" step="0.01" required placeholder="2.00" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-2.5 py-2 text-xs focus:outline-none w-full font-mono">
                    </div>
                </div>
            </div>

            <!-- Dynamic Form Builder for Loans -->
            <div>
                <div class="flex items-center justify-between border-t border-slate-900 pt-4 mb-3">
                    <div>
                        <p class="text-xs font-semibold text-white">Dynamic User Input Form</p>
                        <p class="text-[10px] text-slate-550">Configure custom input fields for loan applicant details.</p>
                    </div>
                    <button type="button" id="add-loan-field-btn" class="text-[10px] text-brand-emerald border border-brand-emerald/30 hover:bg-brand-emerald hover:text-white px-3 py-1.5 rounded-lg transition font-semibold">
                        <i class="fa-solid fa-plus mr-1"></i> Add Form Field
                    </button>
                </div>
                <div id="loan-field-list" class="space-y-2"></div>
                <input type="hidden" name="form_fields" id="loan-fields-json" value="[]">
            </div>

            <button type="submit" class="w-full bg-brand-emerald text-white font-semibold py-2.5 rounded-xl text-xs shadow-md transition flex items-center justify-center gap-1.5 mt-4">
                <i class="fa-solid fa-save"></i> Save Loan Plan
            </button>
        </form>
    </div>
</div>

<script>
let activeTab = 'fdr';

function switchTab(tab) {
    activeTab = tab;
    // Update button states
    ['fdr', 'dps', 'loans'].forEach(t => {
        if (t === tab) {
            $(`#tab-btn-${t}`).addClass('bg-brand-emerald text-white').removeClass('text-slate-400 hover:text-white');
            $(`#tab-content-${t}`).removeClass('hidden');
        } else {
            $(`#tab-btn-${t}`).removeClass('bg-brand-emerald text-white').addClass('text-slate-400 hover:text-white');
            $(`#tab-content-${t}`).addClass('hidden');
        }
    });
    
    // Action button is always visible now for all three tabs
    $('#add-plan-btn').removeClass('hidden');
}

$(document).ready(function() {
    // Open Modals based on active tab
    $('#add-plan-btn').on('click', function() {
        if (activeTab === 'fdr') {
            $('#add-plan-modal').removeClass('hidden').addClass('flex');
        } else if (activeTab === 'dps') {
            $('#add-dps-modal').removeClass('hidden').addClass('flex');
        } else if (activeTab === 'loans') {
            openLoanModal();
        }
    });

    // Handle FDR form submit
    $('#add-plan-form').on('submit', function(e) {
        e.preventDefault();
        submitForm($(this), '#add-plan-modal');
    });

    // Handle DPS form submit
    $('#add-dps-form').on('submit', function(e) {
        e.preventDefault();
        submitForm($(this), '#add-dps-modal');
    });

    // Handle Loan form submit
    $('#add-loan-form').on('submit', function(e) {
        e.preventDefault();
        syncLoanFieldsJson();
        submitForm($(this), '#add-loan-modal');
    });

    function submitForm(form, modalId) {
        const submitBtn = form.find('[type="submit"]');
        const originalHtml = submitBtn.html();

        submitBtn.prop('disabled', true).html('<i class="fa-solid fa-spinner animate-spin"></i> Saving...');

        $.ajax({
            url: 'save_plan.php',
            type: 'POST',
            data: form.serialize(),
            dataType: 'json',
            success: function(res) {
                submitBtn.prop('disabled', false).html(originalHtml);
                if (res.status === 'success') {
                    window.showToast('Success', res.message, 'success');
                    $(modalId).addClass('hidden').removeClass('flex');
                    form[0].reset();
                    setTimeout(() => {
                        window.location.reload();
                    }, 1000);
                } else {
                    window.showToast('Validation Error', res.message, 'danger');
                }
            },
            error: function() {
                submitBtn.prop('disabled', false).html(originalHtml);
                window.showToast('Error', 'Communication failure with saving controller.', 'danger');
            }
        });
    }

    // Toggle FDR Plan Status
    $(document).on('click', '.toggle-plan-status-btn', function() {
        const planId = $(this).data('id');
        const currentStatus = $(this).data('status');
        const targetStatus = currentStatus === 'Active' ? 'Inactive' : 'Active';
        toggleStatus(planId, targetStatus, 'toggle_plan_status');
    });

    // Toggle DPS Plan Status
    $(document).on('click', '.toggle-dps-plan-status-btn', function() {
        const planId = $(this).data('id');
        const currentStatus = $(this).data('status');
        const targetStatus = currentStatus === 'Active' ? 'Inactive' : 'Active';
        toggleStatus(planId, targetStatus, 'toggle_dps_status');
    });

    // Toggle Loan Plan Status
    $(document).on('click', '.toggle-loan-plan-status-btn', function() {
        const planId = $(this).data('id');
        const currentStatus = $(this).data('status');
        const targetStatus = currentStatus === 'Active' ? 'Inactive' : 'Active';
        toggleStatus(planId, targetStatus, 'toggle_loan_status');
    });

    function toggleStatus(planId, targetStatus, actionName) {
        $.ajax({
            url: 'save_plan.php',
            type: 'POST',
            data: {
                action: actionName,
                plan_id: planId,
                status: targetStatus
            },
            dataType: 'json',
            success: function(res) {
                if (res.status === 'success') {
                    window.showToast('Status Updated', res.message, 'success');
                    setTimeout(() => {
                        window.location.reload();
                    }, 1000);
                } else {
                    window.showToast('Error', res.message, 'danger');
                }
            },
            error: function() {
                window.showToast('Error', 'Failed to toggle status.', 'danger');
            }
        });
    }

    // ── Loan Dynamic Form Builder ─────────────────────────
    function openLoanModal() {
        $('#add-loan-form')[0].reset();
        $('#loan-field-list').empty();
        $('#loan-fields-json').val('[]');
        $('#add-loan-modal').removeClass('hidden').addClass('flex');
    }

    function appendLoanFieldRow(f = {}, $container = null) {
        if (!$container) $container = $('#loan-field-list');
        const uid = 'ff_' + Date.now() + '_' + Math.random().toString(36).substr(2,4);
        const types = ['text','textarea','number','email','file','select'];
        $container.append(`
            <div class="flex gap-2 items-center bg-[#070A11] border border-slate-800 rounded-xl px-3 py-2 loan-ff-row" data-uid="${uid}">
                <i class="fa-solid fa-grip-lines text-slate-650 cursor-move flex-shrink-0 text-xs"></i>
                <input type="text" placeholder="Field Label (e.g. Collateral Details)" value="${f.label||''}" class="flex-1 bg-transparent text-white text-xs focus:outline-none loan-ff-label" data-uid="${uid}">
                <select class="bg-[#0E1626] border border-slate-800 text-slate-350 rounded-lg px-2 py-1 text-[10px] loan-ff-type" data-uid="${uid}">
                    ${types.map(t => `<option value="${t}" ${f.type===t?'selected':''}>${t.charAt(0).toUpperCase()+t.slice(1)}</option>`).join('')}
                </select>
                <label class="flex items-center gap-1 text-[10px] text-slate-400 cursor-pointer flex-shrink-0">
                    <input type="checkbox" class="loan-ff-required" data-uid="${uid}" ${f.required?'checked':''}> Required
                </label>
                <button type="button" class="text-red-400 hover:text-red-300 flex-shrink-0 text-xs remove-loan-ff-btn" data-uid="${uid}"><i class="fa-solid fa-xmark"></i></button>
            </div>
        `);
        syncLoanFieldsJson();
    }

    $('#add-loan-field-btn').on('click', () => appendLoanFieldRow());
    $(document).on('input change', '.loan-ff-label, .loan-ff-type, .loan-ff-required', syncLoanFieldsJson);
    $(document).on('click', '.remove-loan-ff-btn', function() {
        $(`[data-uid="${$(this).data('uid')}"].loan-ff-row`).remove();
        syncLoanFieldsJson();
    });

    function syncLoanFieldsJson() {
        const fields = [];
        $('.loan-ff-row').each(function() {
            const uid = $(this).data('uid');
            const labelVal = $(`.loan-ff-label[data-uid="${uid}"]`).val() || '';
            if (labelVal.trim()) {
                fields.push({
                    label:    labelVal,
                    name:     labelVal.toLowerCase().replace(/\s+/g,'_').replace(/[^a-z0-9_]/g,''),
                    type:     $(`.loan-ff-type[data-uid="${uid}"]`).val(),
                    required: $(`.loan-ff-required[data-uid="${uid}"]`).is(':checked')
                });
            }
        });
        $('#loan-fields-json').val(JSON.stringify(fields));
    }

    // Close Modals
    $('.modal-close-btn').on('click', function() {
        $(this).closest('.modal-container').addClass('hidden').removeClass('flex');
    });
});
</script>

<script src="../assets/js/app.js"></script>
</body>
</html>
