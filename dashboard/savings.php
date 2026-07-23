<?php
require_once '../includes/auth_check.php';

$page_title = "FDR & DPS Savings | ApexBank Dashboard";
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
        <main class="flex-grow p-4 lg:p-8 space-y-6 page-fade-in">
            <div class="flex justify-between items-center">
                <div>
                    <h1 class="font-display font-extrabold text-xl sm:text-2xl text-slate-900 dark:text-white">FDR & DPS Savings Logs</h1>
                    <p class="text-xs text-slate-400">Lock your assets in high-yielding compound interest structures.</p>
                </div>
            </div>

            <!-- Page Columns -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
                
                <!-- Active Savings Logs -->
                <div class="lg:col-span-2 bg-white dark:bg-brand-secondary border border-slate-100 dark:border-slate-800 rounded-3xl p-6 shadow-premium space-y-4">
                    <h3 class="font-display font-bold text-sm text-slate-900 dark:text-white">Active Savings Instruments</h3>
                    
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead>
                                <tr class="text-[10px] text-slate-400 uppercase tracking-wider border-b border-slate-100 dark:border-slate-800 pb-2">
                                    <th class="pb-3 font-semibold">Scheme / ID</th>
                                    <th class="pb-3 font-semibold">Principal</th>
                                    <th class="pb-3 font-semibold">Interest Rate</th>
                                    <th class="pb-3 font-semibold">Maturity Date</th>
                                    <th class="pb-3 font-semibold text-right">Yield Balance</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-50 dark:divide-slate-850">
                                <tr>
                                    <td class="py-3">
                                        <p class="font-bold text-slate-900 dark:text-white">Fixed Deposit Receipt (FDR)</p>
                                        <p class="text-[9px] text-slate-400">ID: FDR-881024</p>
                                    </td>
                                    <td class="py-3 text-slate-600 dark:text-slate-350 font-mono">$5,000.00</td>
                                    <td class="py-3 text-brand-emerald font-semibold">7.5%</td>
                                    <td class="py-3 text-slate-400">May 24, 2028</td>
                                    <td class="py-3 text-right font-bold text-slate-900 dark:text-white">$5,750.00</td>
                                </tr>
                                <tr>
                                    <td class="py-3">
                                        <p class="font-bold text-slate-900 dark:text-white">Monthly Pension Scheme (DPS)</p>
                                        <p class="text-[9px] text-slate-400">ID: DPS-203819</p>
                                    </td>
                                    <td class="py-3 text-slate-600 dark:text-slate-350 font-mono">$200.00 / mo</td>
                                    <td class="py-3 text-brand-emerald font-semibold">6.5%</td>
                                    <td class="py-3 text-slate-400">Dec 15, 2029</td>
                                    <td class="py-3 text-right font-bold text-slate-900 dark:text-white">$1,450.80</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Savings Calculator Card -->
                <div class="bg-white dark:bg-brand-secondary border border-slate-100 dark:border-slate-800 rounded-3xl p-6 shadow-premium space-y-4">
                    <h3 class="font-display font-bold text-sm text-slate-900 dark:text-white flex items-center gap-1.5">
                        <i class="fa-solid fa-calculator text-brand-emerald"></i> Yield Estimator
                    </h3>
                    
                    <form class="ajax-form space-y-4 shadow-sm" data-success-msg="Savings instrument application successfully submitted!">
                        <!-- Scheme type -->
                        <div>
                            <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Savings Class</label>
                            <select id="savings-type" required class="bg-slate-50 dark:bg-brand-deep border border-slate-200 dark:border-slate-800 text-slate-800 dark:text-slate-200 rounded-lg px-3 py-2 text-xs focus:outline-none w-full">
                                <option value="FDR">Fixed Deposit (FDR) - Lump Sum</option>
                                <option value="DPS">Pension Scheme (DPS) - Monthly Deposit</option>
                            </select>
                        </div>
                        
                        <!-- Principal -->
                        <div>
                            <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Principal / Installment ($)</label>
                            <input type="number" id="savings-amount" min="100" value="1000" required class="bg-slate-50 dark:bg-brand-deep border border-slate-200 dark:border-slate-800 text-slate-800 dark:text-slate-200 rounded-lg px-3 py-2 text-xs focus:outline-none w-full">
                        </div>

                        <!-- Term -->
                        <div>
                            <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Duration Period (Years)</label>
                            <select id="savings-years" required class="bg-slate-50 dark:bg-brand-deep border border-slate-200 dark:border-slate-800 text-slate-800 dark:text-slate-200 rounded-lg px-3 py-2 text-xs focus:outline-none w-full">
                                <option value="1">1 Year</option>
                                <option value="3" selected>3 Years</option>
                                <option value="5">5 Years</option>
                            </select>
                        </div>

                        <!-- Results -->
                        <div class="bg-slate-50 dark:bg-brand-deep rounded-xl p-4 space-y-2 text-xs border border-slate-100 dark:border-slate-800/80">
                            <div class="flex justify-between">
                                <span class="text-slate-400">Interest Rate</span>
                                <span id="calc-rate-display" class="font-bold text-slate-900 dark:text-white">7.5%</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-slate-400">Total Interest Earned</span>
                                <span id="calc-interest-display" class="font-bold text-brand-emerald">$242.30</span>
                            </div>
                            <hr class="border-slate-200 dark:border-slate-800 my-1">
                            <div class="flex justify-between font-bold text-sm">
                                <span class="text-slate-900 dark:text-white">Total Payout</span>
                                <span id="calc-total-display" class="text-brand-blue">$1,242.30</span>
                            </div>
                        </div>

                        <button type="submit" id="savings-calc-btn" class="w-full bg-brand-emerald hover:bg-emerald-600 text-white font-semibold py-2.5 rounded-xl text-xs shadow-md transition">
                            Apply Scheme
                        </button>
                    </form>
                </div>
            </div>
        </main>
        
        <!-- Mobile Navigation Menu -->
        <?php include '../includes/dashboard-mobile-nav.php'; ?>
    </div>
</div>

<script src="../assets/js/app.js"></script>
</body>
</html>
