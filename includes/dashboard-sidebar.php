<?php
$current_page = basename($_SERVER['PHP_SELF']);
$prefix = isset($path_prefix) ? $path_prefix : '';
?>
<!-- User Dashboard Sidebar Panel -->
<aside id="sidebar-panel" class="fixed inset-y-0 left-0 z-30 w-64 bg-slate-900 text-slate-300 border-r border-slate-800 transition-transform duration-300 transform -translate-x-full lg:translate-x-0 flex flex-col justify-between">
    <div class="overflow-y-auto flex-grow min-h-0">
        <!-- Sidebar Logo -->
        <div class="h-16 flex items-center justify-between px-6 border-b border-slate-800">
            <a href="<?php echo $prefix; ?>dashboard/index.php" class="flex items-center gap-2">
                <span class="w-8 h-8 rounded-lg bg-gradient-to-tr from-brand-blue to-brand-emerald flex items-center justify-center text-white font-bold text-base">
                    <i class="fa-solid fa-layer-group"></i>
                </span>
                <span class="font-display font-extrabold text-lg tracking-tight text-white">
                    Apex<span class="text-brand-emerald">Bank</span>
                </span>
            </a>
            <!-- Mobile Close Button -->
            <button id="sidebar-close" class="lg:hidden w-8 h-8 text-slate-400 hover:text-white flex items-center justify-center">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <!-- Sidebar Navigation -->
        <nav class="p-4 space-y-1.5">
            <p class="text-slate-500 font-semibold text-[10px] uppercase tracking-widest px-3 mb-2">Core Services</p>
            
            <a href="<?php echo $prefix; ?>dashboard/index.php" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors <?php echo ($current_page === 'index.php' && strpos($_SERVER['PHP_SELF'], 'dashboard') !== false) ? 'bg-brand-emerald text-white shadow-md' : 'hover:bg-slate-800 text-slate-400 hover:text-white'; ?>">
                <i class="fa-solid fa-chart-pie w-5"></i>
                <span>Overview</span>
            </a>
            
            <a href="<?php echo $prefix; ?>dashboard/deposit.php" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors <?php echo ($current_page === 'deposit.php') ? 'bg-brand-emerald text-white shadow-md' : 'hover:bg-slate-800 text-slate-400 hover:text-white'; ?>">
                <i class="fa-solid fa-wallet w-5"></i>
                <span>Deposit Funds</span>
            </a>
            
            <a href="<?php echo $prefix; ?>dashboard/withdrawal.php" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors <?php echo ($current_page === 'withdrawal.php') ? 'bg-brand-emerald text-white shadow-md' : 'hover:bg-slate-800 text-slate-400 hover:text-white'; ?>">
                <i class="fa-solid fa-circle-minus w-5"></i>
                <span>Withdraw Funds</span>
            </a>
            
            <a href="<?php echo $prefix; ?>dashboard/cards.php" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors <?php echo ($current_page === 'cards.php') ? 'bg-brand-emerald text-white shadow-md' : 'hover:bg-slate-800 text-slate-400 hover:text-white'; ?>">
                <i class="fa-solid fa-credit-card w-5"></i>
                <span>Virtual Cards</span>
            </a>

            <p class="text-slate-500 font-semibold text-[10px] uppercase tracking-widest px-3 mt-6 mb-2">Grow Wealth</p>
            
            <?php
            if (!isset($settings)) {
                $json_path = $prefix . 'includes/settings_data.json';
                $settings = [];
                if (file_exists($json_path)) {
                    $settings = json_decode(file_get_contents($json_path), true);
                }
            }
            $fdr_enabled = (($settings['config']['fdr_module'] ?? 'off') === 'on');
            $dps_enabled = (($settings['config']['dps_module'] ?? 'off') === 'on');

            if ($fdr_enabled): 
                $is_fdr_active = ($current_page === 'fdr_plans.php' || $current_page === 'fdr_list.php');
            ?>
                <!-- Collapsible FDR Dropdown -->
                <div class="space-y-1">
                    <button id="btn-fdr-dropdown" class="w-full flex items-center justify-between px-3 py-2.5 rounded-lg text-sm font-medium transition-colors <?php echo $is_fdr_active ? 'bg-[#0E1626] text-white border border-slate-800' : 'hover:bg-slate-800 text-slate-400 hover:text-white'; ?>">
                        <span class="flex items-center gap-3">
                            <i class="fa-solid fa-sack-dollar w-5"></i>
                            <span>FDR Savings</span>
                        </span>
                        <i class="fa-solid fa-chevron-down text-[10px] transition-transform duration-200 <?php echo $is_fdr_active ? 'rotate-180 text-brand-emerald' : ''; ?>" id="arrow-fdr-dropdown"></i>
                    </button>
                    <div id="dropdown-fdr-menu" class="<?php echo $is_fdr_active ? 'block' : 'hidden'; ?> pl-6 space-y-0.5 border-l border-slate-800 ml-5 mt-1">
                        <a href="<?php echo $prefix; ?>dashboard/fdr_plans.php" class="block py-1.5 px-3 text-xs transition-colors <?php echo $current_page === 'fdr_plans.php' ? 'text-brand-emerald font-bold' : 'text-slate-400 hover:text-slate-200'; ?>">FDR Plans</a>
                        <a href="<?php echo $prefix; ?>dashboard/fdr_list.php" class="block py-1.5 px-3 text-xs transition-colors <?php echo $current_page === 'fdr_list.php' ? 'text-brand-emerald font-bold' : 'text-slate-400 hover:text-slate-200'; ?>">FDR List</a>
                    </div>
                </div>
            <?php endif; ?>

            <?php if ($dps_enabled): 
                $is_dps_active = ($current_page === 'dps_plans.php' || $current_page === 'dps_list.php');
            ?>
                <!-- Collapsible DPS Dropdown -->
                <div class="space-y-1 pt-1">
                    <button id="btn-dps-dropdown" class="w-full flex items-center justify-between px-3 py-2.5 rounded-lg text-sm font-medium transition-colors <?php echo $is_dps_active ? 'bg-[#0E1626] text-white border border-slate-800' : 'hover:bg-slate-800 text-slate-400 hover:text-white'; ?>">
                        <span class="flex items-center gap-3">
                            <i class="fa-solid fa-piggy-bank w-5"></i>
                            <span>DPS Savings</span>
                        </span>
                        <i class="fa-solid fa-chevron-down text-[10px] transition-transform duration-200 <?php echo $is_dps_active ? 'rotate-180 text-brand-emerald' : ''; ?>" id="arrow-dps-dropdown"></i>
                    </button>
                    <div id="dropdown-dps-menu" class="<?php echo $is_dps_active ? 'block' : 'hidden'; ?> pl-6 space-y-0.5 border-l border-slate-800 ml-5 mt-1">
                        <a href="<?php echo $prefix; ?>dashboard/dps_plans.php" class="block py-1.5 px-3 text-xs transition-colors <?php echo $current_page === 'dps_plans.php' ? 'text-brand-emerald font-bold' : 'text-slate-400 hover:text-slate-200'; ?>">DPS Plans</a>
                        <a href="<?php echo $prefix; ?>dashboard/dps_list.php" class="block py-1.5 px-3 text-xs transition-colors <?php echo $current_page === 'dps_list.php' ? 'text-brand-emerald font-bold' : 'text-slate-400 hover:text-slate-200'; ?>">DPS List</a>
                    </div>
                </div>
            <?php endif; ?>

            <?php if (!$fdr_enabled && !$dps_enabled): ?>
                <a href="<?php echo $prefix; ?>dashboard/savings.php" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors <?php echo ($current_page === 'savings.php' && strpos($_SERVER['PHP_SELF'], 'dashboard') !== false) ? 'bg-brand-emerald text-white shadow-md' : 'hover:bg-slate-800 text-slate-400 hover:text-white'; ?>">
                    <i class="fa-solid fa-sack-dollar w-5"></i>
                    <span>FDR & DPS Savings</span>
                </a>
            <?php endif; ?>
            
            <?php
            $loans_enabled = (($settings['config']['loan_module'] ?? 'off') === 'on');
            if ($loans_enabled): 
                $is_loans_active = ($current_page === 'loan_plans.php' || $current_page === 'loans.php');
            ?>
                <!-- Collapsible Loans Dropdown -->
                <div class="space-y-1 pt-1">
                    <button id="btn-loans-dropdown" class="w-full flex items-center justify-between px-3 py-2.5 rounded-lg text-sm font-medium transition-colors <?php echo $is_loans_active ? 'bg-[#0E1626] text-white border border-slate-800' : 'hover:bg-slate-800 text-slate-400 hover:text-white'; ?>">
                        <span class="flex items-center gap-3">
                            <i class="fa-solid fa-hand-holding-dollar w-5"></i>
                            <span>Loans Portal</span>
                        </span>
                        <i class="fa-solid fa-chevron-down text-[10px] transition-transform duration-200 <?php echo $is_loans_active ? 'rotate-180 text-brand-emerald' : ''; ?>" id="arrow-loans-dropdown"></i>
                    </button>
                    <div id="dropdown-loans-menu" class="<?php echo $is_loans_active ? 'block' : 'hidden'; ?> pl-6 space-y-0.5 border-l border-slate-800 ml-5 mt-1">
                        <a href="<?php echo $prefix; ?>dashboard/loan_plans.php" class="block py-1.5 px-3 text-xs transition-colors <?php echo $current_page === 'loan_plans.php' ? 'text-brand-emerald font-bold' : 'text-slate-400 hover:text-slate-200'; ?>">Loan Plans</a>
                        <a href="<?php echo $prefix; ?>dashboard/loans.php" class="block py-1.5 px-3 text-xs transition-colors <?php echo $current_page === 'loans.php' ? 'text-brand-emerald font-bold' : 'text-slate-400 hover:text-slate-200'; ?>">My Loans</a>
                    </div>
                </div>
            <?php else: ?>
                <a href="<?php echo $prefix; ?>dashboard/loans.php" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors <?php echo ($current_page === 'loans.php') ? 'bg-brand-emerald text-white shadow-md' : 'hover:bg-slate-800 text-slate-400 hover:text-white'; ?>">
                    <i class="fa-solid fa-hand-holding-dollar w-5"></i>
                    <span>Loans Portal</span>
                </a>
            <?php endif; ?>
            
            <a href="<?php echo $prefix; ?>dashboard/loans.php" class="hidden"></a>
            
            <a href="<?php echo $prefix; ?>dashboard/analytics.php" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors <?php echo ($current_page === 'analytics.php') ? 'bg-brand-emerald text-white shadow-md' : 'hover:bg-slate-800 text-slate-400 hover:text-white'; ?>">
                <i class="fa-solid fa-chart-line w-5"></i>
                <span>Analytics</span>
            </a>

            <p class="text-slate-500 font-semibold text-[10px] uppercase tracking-widest px-3 mt-6 mb-2">Account Management</p>
            
            <a href="<?php echo $prefix; ?>dashboard/security.php" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors <?php echo ($current_page === 'security.php') ? 'bg-brand-emerald text-white shadow-md' : 'hover:bg-slate-800 text-slate-400 hover:text-white'; ?>">
                <i class="fa-solid fa-shield-halved w-5"></i>
                <span>Security Center</span>
            </a>
            
            <a href="<?php echo $prefix; ?>dashboard/settings.php" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors <?php echo ($current_page === 'settings.php') ? 'bg-brand-emerald text-white shadow-md' : 'hover:bg-slate-800 text-slate-400 hover:text-white'; ?>">
                <i class="fa-solid fa-user-gear w-5"></i>
                <span>Settings</span>
            </a>
            
            <a href="<?php echo $prefix; ?>dashboard/tickets.php" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors <?php echo ($current_page === 'tickets.php') ? 'bg-brand-emerald text-white shadow-md' : 'hover:bg-slate-800 text-slate-400 hover:text-white'; ?>">
                <i class="fa-solid fa-headset w-5"></i>
                <span>Support Tickets</span>
            </a>
        </nav>
    </div>

    <!-- Sidebar footer info -->
    <div class="p-4 border-t border-slate-800">
        <a href="<?php echo $prefix; ?>logout.php" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium text-slate-400 hover:bg-slate-800 hover:text-white transition-colors">
            <i class="fa-solid fa-door-open w-5 text-red-400"></i>
            <span>Log Out</span>
        </a>
    </div>
</aside>

<script>
$(document).ready(function() {
    $('#btn-fdr-dropdown').on('click', function(e) {
        e.preventDefault();
        $('#dropdown-fdr-menu').slideToggle(200);
        $('#arrow-fdr-dropdown').toggleClass('rotate-180');
    });
    $('#btn-dps-dropdown').on('click', function(e) {
        e.preventDefault();
        $('#dropdown-dps-menu').slideToggle(200);
        $('#arrow-dps-dropdown').toggleClass('rotate-180');
    });
    $('#btn-loans-dropdown').on('click', function(e) {
        e.preventDefault();
        $('#dropdown-loans-menu').slideToggle(200);
        $('#arrow-loans-dropdown').toggleClass('rotate-180');
    });
});
</script>
