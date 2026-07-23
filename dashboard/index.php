<?php
require_once '../includes/auth_check.php';

// Fetch recent deposits and withdrawals for this user (max 5)
$stmt = $pdo->prepare("
    (SELECT 'Deposit' AS type, trx_id, amount, status, created_at, gateway_id AS method_id FROM deposits WHERE user_id = ?)
    UNION ALL
    (SELECT 'Withdrawal' AS type, trx_id, amount, status, created_at, method_id FROM withdrawals WHERE user_id = ?)
    ORDER BY created_at DESC LIMIT 5
");
$stmt->execute([$_SESSION['user_id'], $_SESSION['user_id']]);
$recent_activities = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Map method names
$gateways_map = [];
$methods_map = [];

foreach ($pdo->query("SELECT id, name FROM payment_gateways")->fetchAll(PDO::FETCH_ASSOC) as $g) {
    $gateways_map[$g['id']] = $g['name'];
}
foreach ($pdo->query("SELECT id, name FROM withdrawal_methods")->fetchAll(PDO::FETCH_ASSOC) as $m) {
    $methods_map[$m['id']] = $m['name'];
}

// Fetch weekly outflows (past 7 days withdrawals) for the sparkline chart
$weekly_outflows = [];
$weekly_days = [];
for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $weekly_days[] = date('D', strtotime("-$i days"));
    
    $stmt = $pdo->prepare("SELECT SUM(amount) FROM withdrawals WHERE user_id = ? AND DATE(created_at) = ?");
    $stmt->execute([$_SESSION['user_id'], $date]);
    $weekly_outflows[] = floatval($stmt->fetchColumn() ?? 0);
}

// Fallback to minimal data if all days are 0, to keep chart active
if (array_sum($weekly_outflows) == 0) {
    $weekly_outflows = [0, 0, 0, 0, 0, 0, 0];
}

$page_title = "Overview | ApexBank Dashboard";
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
            <!-- Alert bar / Banner -->
            <div class="bg-gradient-to-r from-brand-emerald to-emerald-600 rounded-2xl p-4 text-white flex flex-col sm:flex-row justify-between items-center gap-4 shadow-md">
                <div class="flex items-center gap-3">
                    <span class="w-9 h-9 rounded-full bg-white/20 flex items-center justify-center text-sm"><i class="fa-solid fa-gift"></i></span>
                    <div>
                        <p class="text-xs font-bold font-display">Refer friends and earn cash!</p>
                        <p class="text-[10px] text-emerald-100">Get $20 instantly when your friend uploads KYC and deposits $50.</p>
                    </div>
                </div>
                <?php
                $http_host = $_SERVER['HTTP_HOST'];
                $is_secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || $_SERVER['SERVER_PORT'] == 443;
                $protocol = $is_secure ? 'https://' : 'http://';
                $script_dir = dirname($_SERVER['SCRIPT_NAME']);
                $root_dir = str_replace('/dashboard', '', $script_dir);
                if ($root_dir === '/' || $root_dir === '\\') {
                    $root_dir = '';
                }
                $referral_url = $protocol . $http_host . $root_dir . '/register.php?ref=' . urlencode($current_user['username']);
                ?>
                <button id="copy-referral-link-btn" data-url="<?= htmlspecialchars($referral_url) ?>" class="bg-white text-brand-emerald text-[11px] font-bold px-4 py-2 rounded-lg hover:bg-slate-50 transition whitespace-nowrap shadow-sm flex items-center gap-1.5">
                    <i class="fa-solid fa-copy"></i> Copy Invite Link
                </button>
            </div>

            <!-- Dashboard Columns -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Col 1 & 2: Wallet & Recent Activity -->
                <div class="lg:col-span-2 space-y-6">
                    <!-- Balance Cards Grid -->
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <!-- USD Card -->
                        <div class="bg-white dark:bg-brand-secondary border border-slate-100 dark:border-slate-800 rounded-2xl p-5 shadow-premium flex flex-col justify-between h-36">
                            <div class="flex justify-between items-center">
                                <span class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">USD Account</span>
                                <span class="w-6 h-6 rounded-full bg-blue-100 dark:bg-blue-900/30 text-brand-blue flex items-center justify-center text-[10px]"><i class="fa-solid fa-dollar-sign"></i></span>
                            </div>
                            <div>
                                <p class="text-2xl font-extrabold font-display text-slate-900 dark:text-white wallet-balance-num">$<?= number_format($current_user['balance'], 2) ?></p>
                                <p class="text-[9px] text-slate-400 mt-1">Acc: <?= htmlspecialchars($current_user['account_number']) ?></p>
                            </div>
                        </div>

                        <!-- EUR Card -->
                        <div class="bg-white dark:bg-brand-secondary border border-slate-100 dark:border-slate-800 rounded-2xl p-5 shadow-premium flex flex-col justify-center items-center h-36">
                            <span class="w-8 h-8 rounded-full bg-slate-100 dark:bg-slate-800 text-slate-400 flex items-center justify-center text-xs mb-2"><i class="fa-solid fa-plus"></i></span>
                            <p class="text-xs font-semibold text-slate-500">Open EUR Account</p>
                        </div>

                        <!-- GBP Card -->
                        <div class="bg-white dark:bg-brand-secondary border border-slate-100 dark:border-slate-800 rounded-2xl p-5 shadow-premium flex flex-col justify-center items-center h-36">
                            <span class="w-8 h-8 rounded-full bg-slate-100 dark:bg-slate-800 text-slate-400 flex items-center justify-center text-xs mb-2"><i class="fa-solid fa-plus"></i></span>
                            <p class="text-xs font-semibold text-slate-500">Open GBP Account</p>
                        </div>
                    </div>

                    <!-- Recent Activity -->
                    <div class="bg-white dark:bg-brand-secondary border border-slate-100 dark:border-slate-800 rounded-2xl p-6 shadow-premium space-y-4">
                        <div class="flex justify-between items-center">
                            <h3 class="font-display font-bold text-sm text-slate-900 dark:text-white">Recent Activity</h3>
                            <div class="flex gap-2 text-xs font-semibold">
                                <a href="deposit.php" class="text-brand-emerald hover:underline">Deposit Funds</a>
                                <span class="text-slate-350 dark:text-slate-700">&bull;</span>
                                <a href="withdrawal.php" class="text-brand-emerald hover:underline">Withdraw Funds</a>
                            </div>
                        </div>
                        
                        <div class="overflow-x-auto">
                            <table class="w-full text-left border-collapse text-xs">
                                <thead>
                                    <tr class="text-[10px] text-slate-400 uppercase tracking-wider border-b border-slate-100 dark:border-slate-800 pb-2">
                                        <th class="pb-3 font-semibold">Type</th>
                                        <th class="pb-3 font-semibold">Method</th>
                                        <th class="pb-3 font-semibold">Date</th>
                                        <th class="pb-3 font-semibold text-center">Status</th>
                                        <th class="pb-3 font-semibold text-right">Amount</th>
                                    </tr>
                                </thead>
                                <tbody id="transactions-tbody" class="divide-y divide-slate-100 dark:divide-slate-850">
                                    <?php if (empty($recent_activities)): ?>
                                        <tr>
                                            <td colspan="5" class="py-6 text-center text-slate-500">No recent deposits or withdrawals found.</td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($recent_activities as $act): 
                                            $is_deposit = ($act['type'] === 'Deposit');
                                            $method_name = $is_deposit 
                                                ? ($gateways_map[$act['method_id']] ?? 'Deposit Gateway') 
                                                : ($methods_map[$act['method_id']] ?? 'Withdrawal Method');
                                        ?>
                                            <tr class="hover:bg-slate-55/40 dark:hover:bg-slate-800/20 transition">
                                                <td class="py-3.5 font-semibold flex items-center gap-2">
                                                    <span class="w-6 h-6 rounded-full flex items-center justify-center text-[10px] <?= $is_deposit ? 'bg-emerald-500/10 text-brand-emerald' : 'bg-red-500/10 text-red-500' ?>">
                                                        <i class="fa-solid <?= $is_deposit ? 'fa-wallet' : 'fa-circle-minus' ?>"></i>
                                                    </span>
                                                    <span class="text-slate-900 dark:text-white"><?= htmlspecialchars($act['type']) ?></span>
                                                </td>
                                                <td class="py-3.5 text-slate-600 dark:text-slate-400 font-medium"><?= htmlspecialchars($method_name) ?></td>
                                                <td class="py-3.5 text-slate-400 font-mono"><?= date('M d, Y', strtotime($act['created_at'])) ?></td>
                                                <td class="py-3.5 text-center">
                                                    <?php if ($act['status'] === 'Approved' || $act['status'] === 'Successful'): ?>
                                                        <span class="text-[8px] bg-emerald-500/10 text-brand-emerald px-1.5 py-0.5 rounded font-bold border border-emerald-500/20">Success</span>
                                                    <?php elseif ($act['status'] === 'Pending'): ?>
                                                        <span class="text-[8px] bg-amber-500/10 text-amber-500 px-1.5 py-0.5 rounded font-bold border border-amber-500/20 font-mono">Pending</span>
                                                    <?php else: ?>
                                                        <span class="text-[8px] bg-red-500/10 text-red-500 px-1.5 py-0.5 rounded font-bold border border-red-500/20">Rejected</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="py-3.5 text-right font-bold font-mono <?= $is_deposit ? 'text-brand-emerald' : 'text-red-500' ?>">
                                                    <?= $is_deposit ? '+' : '-' ?>$<?= number_format($act['amount'], 2) ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Col 3: Side cards / outflow charts -->
                <div class="space-y-6">
                    <!-- Virtual Card preview widget -->
                    <div class="bg-white dark:bg-brand-secondary border border-slate-100 dark:border-slate-800 rounded-2xl p-6 shadow-premium space-y-4">
                        <div class="flex justify-between items-center">
                            <h3 class="font-display font-bold text-sm text-slate-900 dark:text-white">Active Cards</h3>
                            <a href="cards.php" class="text-xs text-brand-emerald font-semibold hover:underline font-semibold">Manage</a>
                        </div>
                        
                        <!-- Premium card widget -->
                        <div class="w-full h-44 rounded-2xl virtual-card card-dark shadow-md p-5 flex flex-col justify-between text-white relative">
                            <div class="flex justify-between items-start">
                                <div>
                                    <p class="text-[8px] uppercase tracking-widest text-slate-400">Apex Premium</p>
                                    <h4 class="font-display font-semibold text-xs tracking-wider"><?= htmlspecialchars($current_user['first_name'] . ' ' . $current_user['last_name']) ?></h4>
                                </div>
                                <span class="text-xs font-bold text-brand-emerald">VISA</span>
                            </div>
                            
                            <div class="space-y-2">
                                <span class="font-mono text-sm tracking-wider">••••  ••••  ••••  <?= substr($current_user['account_number'], -4) ?></span>
                                <div class="flex justify-between items-end text-[9px]">
                                    <div>
                                        <p class="text-[6px] uppercase text-slate-400">Expires</p>
                                        <p class="font-mono">08/30</p>
                                    </div>
                                    <div class="flex gap-1">
                                        <span class="w-4 h-4 rounded-full bg-red-500/80"></span>
                                        <span class="w-4 h-4 rounded-full bg-amber-500/80 -ml-2"></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Spending Analytics Small Chart (Weekly Outflows) -->
                    <div class="bg-white dark:bg-brand-secondary border border-slate-100 dark:border-slate-800 rounded-2xl p-6 shadow-premium space-y-4">
                        <div class="flex justify-between items-center">
                            <h3 class="font-display font-bold text-sm text-slate-900 dark:text-white">Weekly Outflows</h3>
                            <a href="analytics.php" class="text-xs text-brand-emerald font-semibold hover:underline font-semibold"><i class="fa-solid fa-arrow-trend-up"></i></a>
                        </div>
                        <div id="weekly-overview-chart" class="w-full h-32"></div>
                    </div>

                    <!-- Wealth summary counts -->
                    <div class="bg-white dark:bg-brand-secondary border border-slate-100 dark:border-slate-800 rounded-2xl p-6 shadow-premium space-y-4">
                        <h3 class="font-display font-bold text-sm text-slate-900 dark:text-white">Investments & Debt</h3>
                        <div class="space-y-3">
                            <div class="flex justify-between items-center text-xs">
                                <div class="flex items-center gap-2">
                                    <span class="w-6 h-6 rounded-lg bg-emerald-100 dark:bg-emerald-900/30 text-brand-emerald flex items-center justify-center text-[10px]"><i class="fa-solid fa-piggy-bank"></i></span>
                                    <span class="text-slate-500 dark:text-slate-400">Active FDR</span>
                                </div>
                                <span class="font-bold text-slate-900 dark:text-white">$0.00</span>
                            </div>
                            <div class="flex justify-between items-center text-xs">
                                <div class="flex items-center gap-2">
                                    <span class="w-6 h-6 rounded-lg bg-blue-100 dark:bg-blue-900/30 text-brand-blue flex items-center justify-center text-[10px]"><i class="fa-solid fa-clock-rotate-left"></i></span>
                                    <span class="text-slate-500 dark:text-slate-400">DPS Savings</span>
                                </div>
                                <span class="font-bold text-slate-900 dark:text-white">$0.00 / mo</span>
                            </div>
                            <div class="flex justify-between items-center text-xs">
                                <div class="flex items-center gap-2">
                                    <span class="w-6 h-6 rounded-lg bg-red-100 dark:bg-red-900/30 text-red-500 flex items-center justify-center text-[10px]"><i class="fa-solid fa-building-columns"></i></span>
                                    <span class="text-slate-500 dark:text-slate-400">Mortgage Balance</span>
                                </div>
                                <span class="font-bold text-slate-500">$0.00</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
        
        <!-- Mobile Navigation Menu -->
        <?php include '../includes/dashboard-mobile-nav.php'; ?>
    </div>
</div>

<!-- Chart Script -->
<script>
$(document).ready(function() {
    const isDark = $('html').hasClass('dark');
    const chartColor = isDark ? '#10B981' : '#3B82F6';
    
    const options = {
        series: [{
            name: 'Outflow',
            data: <?php echo json_encode($weekly_outflows); ?>
        }],
        chart: {
            type: 'area',
            height: 140,
            toolbar: { show: false },
            sparkline: { enabled: true }
        },
        stroke: {
            curve: 'smooth',
            width: 2
        },
        fill: {
            type: 'gradient',
            gradient: {
                shadeIntensity: 1,
                opacityFrom: 0.3,
                opacityTo: 0.05,
                stops: [0, 90, 100]
            }
        },
        xaxis: {
            categories: <?php echo json_encode($weekly_days); ?>
        },
        colors: [chartColor],
        tooltip: {
            theme: isDark ? 'dark' : 'light',
            fixed: { enabled: false },
            x: { show: true },
            y: {
                formatter: function(val) {
                    return '$' + val.toFixed(2);
                }
            },
            marker: { show: false }
        }
    };

    const chart = new ApexCharts(document.querySelector("#weekly-overview-chart"), options);
    chart.render();

    // Copy Invite Link to Clipboard
    $('#copy-referral-link-btn').on('click', function() {
        const url = $(this).data('url');
        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(url).then(function() {
                window.showToast('Copied to Clipboard', 'Referral URL successfully copied. Share it now!', 'success');
            }).catch(function() {
                fallbackCopyText(url);
            });
        } else {
            fallbackCopyText(url);
        }
    });

    function fallbackCopyText(text) {
        const el = document.createElement('textarea');
        el.value = text;
        document.body.appendChild(el);
        el.select();
        document.execCommand('copy');
        document.body.removeChild(el);
        window.showToast('Copied to Clipboard', 'Referral URL successfully copied. Share it now!', 'success');
    }
});
</script>

<script src="../assets/js/app.js"></script>
</body>
</html>
