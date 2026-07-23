<?php
$page_title = "Pricing Tiers | ApexBank";
include 'includes/head.php';
include 'includes/header.php';

// Load dynamic CMS variables
$json_path = 'includes/cms_data.json';
$cms = [];
if (file_exists($json_path)) {
    $cms = json_decode(file_get_contents($json_path), true);
}
?>

<!-- Header Banner -->
<section class="py-16 bg-slate-50 dark:bg-brand-secondary/30 text-center border-b border-slate-100 dark:border-slate-800 transition-colors duration-300">
    <div class="max-w-4xl mx-auto px-4">
        <h1 class="font-display font-extrabold text-3xl sm:text-5xl text-brand-primary dark:text-white mb-4">
            <?php echo htmlspecialchars($cms['pricing']['hero_title'] ?? "Pricing plans for everyone"); ?>
        </h1>
        <p class="text-sm sm:text-base text-slate-500 dark:text-slate-400">
            <?php echo htmlspecialchars($cms['pricing']['hero_desc'] ?? "Choose a package that fits your spending habits and financial goals."); ?>
        </p>
        
        <!-- Toggle switch -->
        <div class="mt-8 flex justify-center items-center gap-4">
            <span class="text-sm font-semibold text-slate-600 dark:text-slate-350">Monthly</span>
            <button id="pricing-toggle-btn" class="w-14 h-8 bg-brand-emerald rounded-full p-1 transition-all duration-300 relative focus:outline-none">
                <span id="pricing-toggle-dot" class="w-6 h-6 bg-white rounded-full block transition-transform duration-300 transform translate-x-0"></span>
            </button>
            <span class="text-sm font-semibold text-slate-600 dark:text-slate-350 flex items-center gap-1.5">
                Yearly 
                <span class="bg-emerald-500/10 text-brand-emerald text-[10px] px-2 py-0.5 rounded-full font-bold">Save 20%</span>
            </span>
        </div>
    </div>
</section>

<!-- Pricing Cards Grid -->
<section class="py-16 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="grid grid-cols-1 md:grid-cols-3 gap-8 items-stretch">
        <!-- Tier 1: Standard -->
        <div class="bg-white dark:bg-brand-secondary rounded-2xl border border-slate-100 dark:border-slate-800 p-8 shadow-premium flex flex-col justify-between hover:shadow-premium-hover transition">
            <div>
                <h3 class="font-display font-bold text-lg text-slate-900 dark:text-white mb-2"><?php echo htmlspecialchars($cms['pricing']['plan_1_title'] ?? "Standard"); ?></h3>
                <p class="text-xs text-slate-400 mb-6"><?php echo htmlspecialchars($cms['pricing']['plan_1_desc'] ?? "Perfect for basic daily transactions."); ?></p>
                <div class="mb-6">
                    <span class="font-display font-extrabold text-4xl text-slate-950 dark:text-white"><?php echo htmlspecialchars($cms['pricing']['plan_1_price'] ?? "$0"); ?></span>
                    <span class="text-slate-400 text-xs">/ month</span>
                </div>
                <hr class="border-slate-100 dark:border-slate-800 my-6">
                <ul class="space-y-3.5 text-xs text-slate-600 dark:text-slate-300">
                    <li class="flex items-center gap-2"><i class="fa-solid fa-check text-brand-emerald"></i> <?php echo htmlspecialchars($cms['pricing']['plan_1_feat_1'] ?? "1 Free Physical Debit Card"); ?></li>
                    <li class="flex items-center gap-2"><i class="fa-solid fa-check text-brand-emerald"></i> <?php echo htmlspecialchars($cms['pricing']['plan_1_feat_2'] ?? "2 Virtual Cards"); ?></li>
                    <li class="flex items-center gap-2"><i class="fa-solid fa-check text-brand-emerald"></i> <?php echo htmlspecialchars($cms['pricing']['plan_1_feat_3'] ?? "Standard savings rates (4.5%)"); ?></li>
                    <li class="flex items-center gap-2 text-slate-400 line-through"><i class="fa-solid fa-xmark"></i> <?php echo htmlspecialchars($cms['pricing']['plan_1_feat_4'] ?? "Dedicated Account Executive"); ?></li>
                    <li class="flex items-center gap-2 text-slate-400 line-through"><i class="fa-solid fa-xmark"></i> <?php echo htmlspecialchars($cms['pricing']['plan_1_feat_5'] ?? "Airport lounge access pass"); ?></li>
                </ul>
            </div>
            <div class="mt-8">
                <a href="register.php" class="block w-full text-center py-3 border border-slate-200 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-800 rounded-xl text-xs font-semibold text-slate-700 dark:text-slate-200 transition">Get Started</a>
            </div>
        </div>

        <!-- Tier 2: Premium (Featured) -->
        <div class="bg-slate-900 text-white rounded-3xl border border-slate-800 p-8 shadow-2xl flex flex-col justify-between relative transform lg:-translate-y-2">
            <span class="absolute -top-3 left-1/2 -translate-x-1/2 bg-brand-emerald text-white text-[10px] font-bold px-3 py-1 rounded-full uppercase tracking-wider">Most Popular</span>
            <div>
                <h3 class="font-display font-bold text-lg mb-2"><?php echo htmlspecialchars($cms['pricing']['plan_2_title'] ?? "Premium"); ?></h3>
                <p class="text-xs text-slate-400 mb-6"><?php echo htmlspecialchars($cms['pricing']['plan_2_desc'] ?? "Accelerate savings and global limits."); ?></p>
                <div class="mb-6">
                    <span class="font-display font-extrabold text-4xl text-white" id="premium-price"><?php echo htmlspecialchars($cms['pricing']['plan_2_price'] ?? "$9.99"); ?></span>
                    <span class="text-slate-400 text-xs">/ month</span>
                </div>
                <hr class="border-slate-850 my-6">
                <ul class="space-y-3.5 text-xs text-slate-300">
                    <li class="flex items-center gap-2"><i class="fa-solid fa-check text-brand-emerald"></i> <?php echo htmlspecialchars($cms['pricing']['plan_2_feat_1'] ?? "Custom Premium Card designs"); ?></li>
                    <li class="flex items-center gap-2"><i class="fa-solid fa-check text-brand-emerald"></i> <?php echo htmlspecialchars($cms['pricing']['plan_2_feat_2'] ?? "Unlimited Virtual Cards"); ?></li>
                    <li class="flex items-center gap-2"><i class="fa-solid fa-check text-brand-emerald"></i> <?php echo htmlspecialchars($cms['pricing']['plan_2_feat_3'] ?? "Advanced Savings interest rates (6.5%)"); ?></li>
                    <li class="flex items-center gap-2"><i class="fa-solid fa-check text-brand-emerald"></i> <?php echo htmlspecialchars($cms['pricing']['plan_2_feat_4'] ?? "Live chat priority support"); ?></li>
                    <li class="flex items-center gap-2 text-slate-400 line-through"><i class="fa-solid fa-xmark"></i> <?php echo htmlspecialchars($cms['pricing']['plan_2_feat_5'] ?? "Airport lounge access pass"); ?></li>
                </ul>
            </div>
            <div class="mt-8">
                <a href="register.php" class="block w-full text-center py-3 bg-brand-emerald hover:bg-emerald-600 rounded-xl text-xs font-semibold text-white shadow-lg transition glow-btn">Upgrade Premium</a>
            </div>
        </div>

        <!-- Tier 3: Ultimate -->
        <div class="bg-white dark:bg-brand-secondary rounded-2xl border border-slate-100 dark:border-slate-800 p-8 shadow-premium flex flex-col justify-between hover:shadow-premium-hover transition">
            <div>
                <h3 class="font-display font-bold text-lg text-slate-900 dark:text-white mb-2"><?php echo htmlspecialchars($cms['pricing']['plan_3_title'] ?? "Ultimate"); ?></h3>
                <p class="text-xs text-slate-400 mb-6"><?php echo htmlspecialchars($cms['pricing']['plan_3_desc'] ?? "Designed for global high-net-worth clients."); ?></p>
                <div class="mb-6">
                    <span class="font-display font-extrabold text-4xl text-slate-950 dark:text-white" id="ultimate-price"><?php echo htmlspecialchars($cms['pricing']['plan_3_price'] ?? "$24.99"); ?></span>
                    <span class="text-slate-400 text-xs">/ month</span>
                </div>
                <hr class="border-slate-100 dark:border-slate-800 my-6">
                <ul class="space-y-3.5 text-xs text-slate-600 dark:text-slate-300">
                    <li class="flex items-center gap-2"><i class="fa-solid fa-check text-brand-emerald"></i> <?php echo htmlspecialchars($cms['pricing']['plan_3_feat_1'] ?? "Solid metal customized card"); ?></li>
                    <li class="flex items-center gap-2"><i class="fa-solid fa-check text-brand-emerald"></i> <?php echo htmlspecialchars($cms['pricing']['plan_3_feat_2'] ?? "Unlimited Virtual Cards"); ?></li>
                    <li class="flex items-center gap-2"><i class="fa-solid fa-check text-brand-emerald"></i> <?php echo htmlspecialchars($cms['pricing']['plan_3_feat_3'] ?? "Maximum High-yield interest rates (8.5%)"); ?></li>
                    <li class="flex items-center gap-2"><i class="fa-solid fa-check text-brand-emerald"></i> <?php echo htmlspecialchars($cms['pricing']['plan_3_feat_4'] ?? "Dedicated Account Executive"); ?></li>
                    <li class="flex items-center gap-2"><i class="fa-solid fa-check text-brand-emerald"></i> <?php echo htmlspecialchars($cms['pricing']['plan_3_feat_5'] ?? "Free Airport Lounge Access"); ?></li>
                </ul>
            </div>
            <div class="mt-8">
                <a href="register.php" class="block w-full text-center py-3 border border-slate-200 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-800 rounded-xl text-xs font-semibold text-slate-700 dark:text-slate-200 transition">Get Ultimate</a>
            </div>
        </div>
    </div>
</section>

<!-- Dynamic billing calculation scripts -->
<script>
$(document).ready(function() {
    let billingCycle = 'monthly';
    
    const premiumMonthly = '<?php echo htmlspecialchars($cms["pricing"]["plan_2_price"] ?? "$9.99"); ?>';
    const premiumYearly = '<?php echo htmlspecialchars($cms["pricing"]["plan_2_price_yearly"] ?? "$7.99"); ?>';
    const ultimateMonthly = '<?php echo htmlspecialchars($cms["pricing"]["plan_3_price"] ?? "$24.99"); ?>';
    const ultimateYearly = '<?php echo htmlspecialchars($cms["pricing"]["plan_3_price_yearly"] ?? "$19.99"); ?>';
    
    $('#pricing-toggle-btn').on('click', function() {
        const dot = $('#pricing-toggle-dot');
        if (billingCycle === 'monthly') {
            billingCycle = 'yearly';
            dot.removeClass('translate-x-0').addClass('translate-x-6');
            $('#premium-price').text(premiumYearly);
            $('#ultimate-price').text(ultimateYearly);
            window.showToast('Annual Pricing Active', 'You are now viewing discounted yearly billing plans.', 'info');
        } else {
            billingCycle = 'monthly';
            dot.removeClass('translate-x-6').addClass('translate-x-0');
            $('#premium-price').text(premiumMonthly);
            $('#ultimate-price').text(ultimateMonthly);
        }
    });
});
</script>

<?php include 'includes/footer.php'; ?>
