<?php
$page_title = "Fintech Features | ApexBank";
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
            <?php echo htmlspecialchars($cms['features']['hero_title'] ?? "Engineered for modern money"); ?>
        </h1>
        <p class="text-sm sm:text-base text-slate-500 dark:text-slate-400">
            <?php echo htmlspecialchars($cms['features']['hero_desc'] ?? "Everything you expect from an elite digital bank. Take control of your assets."); ?>
        </p>
    </div>
</section>

<!-- Features List Grid -->
<section class="py-16 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
        <!-- Card 1 -->
        <div class="bg-white dark:bg-brand-secondary rounded-2xl border border-slate-100 dark:border-slate-800 p-8 shadow-premium hover:shadow-premium-hover transition hover:-translate-y-1">
            <div class="w-10 h-10 rounded-xl bg-blue-100 dark:bg-blue-900/30 text-brand-blue flex items-center justify-center text-base mb-6">
                <i class="fa-solid fa-credit-card"></i>
            </div>
            <h3 class="font-display font-bold text-base text-slate-900 dark:text-white mb-3">
                <?php echo htmlspecialchars($cms['features']['card_1_title'] ?? "Custom Virtual Cards"); ?>
            </h3>
            <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">
                <?php echo htmlspecialchars($cms['features']['card_1_desc'] ?? "Design custom card skins, set spending rules, freeze/unfreeze instantly, and configure security permissions on Visa/Mastercard models."); ?>
            </p>
        </div>
        <!-- Card 2 -->
        <div class="bg-white dark:bg-brand-secondary rounded-2xl border border-slate-100 dark:border-slate-800 p-8 shadow-premium hover:shadow-premium-hover transition hover:-translate-y-1">
            <div class="w-10 h-10 rounded-xl bg-emerald-100 dark:bg-emerald-900/30 text-brand-emerald flex items-center justify-center text-base mb-6">
                <i class="fa-solid fa-calculator"></i>
            </div>
            <h3 class="font-display font-bold text-base text-slate-900 dark:text-white mb-3">
                <?php echo htmlspecialchars($cms['features']['card_2_title'] ?? "DPS & FDR Calculators"); ?>
            </h3>
            <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">
                <?php echo htmlspecialchars($cms['features']['card_2_desc'] ?? "Calculate interest yields for Fixed Deposits (FDR) and Deposit Pension Schemes (DPS) dynamically based on interest rates up to 8.5%."); ?>
            </p>
        </div>
        <!-- Card 3 -->
        <div class="bg-white dark:bg-brand-secondary rounded-2xl border border-slate-100 dark:border-slate-800 p-8 shadow-premium hover:shadow-premium-hover transition hover:-translate-y-1">
            <div class="w-10 h-10 rounded-xl bg-red-100 dark:bg-red-900/30 text-red-500 flex items-center justify-center text-base mb-6">
                <i class="fa-solid fa-shield-halved"></i>
            </div>
            <h3 class="font-display font-bold text-base text-slate-900 dark:text-white mb-3">
                <?php echo htmlspecialchars($cms['features']['card_3_title'] ?? "2FA Security wizard"); ?>
            </h3>
            <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">
                <?php echo htmlspecialchars($cms['features']['card_3_desc'] ?? "Add absolute protection to your savings. Link Authenticator Apps (Google/Authy) and review real-time device logs."); ?>
            </p>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>
