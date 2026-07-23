<?php
$page_title = "Fintech Insights Blog | ApexBank";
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
        <h1 class="font-display font-extrabold text-3xl sm:text-5xl text-brand-primary dark:text-white mb-4"><?php echo htmlspecialchars($cms['blog']['hero_title'] ?? "ApexBank Insights"); ?></h1>
        <p class="text-sm sm:text-base text-slate-500 dark:text-slate-400"><?php echo htmlspecialchars($cms['blog']['hero_desc'] ?? "Read about the latest security parameters, virtual cards, and compounding interest yields."); ?></p>
    </div>
</section>

<!-- Blog Cards List -->
<section class="py-16 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
        <!-- Post 1 -->
        <article class="bg-white dark:bg-brand-secondary rounded-2xl border border-slate-100 dark:border-slate-800 overflow-hidden shadow-sm hover:shadow-premium hover:-translate-y-1 transition duration-300">
            <img src="<?php echo htmlspecialchars($cms['blog']['post_0_image'] ?? "https://images.unsplash.com/photo-1559526324-4b87b5e36e44?q=80&w=600&auto=format&fit=crop"); ?>" class="w-full h-48 object-cover" alt="Fintech Post">
            <div class="p-6 space-y-3">
                <span class="text-[9px] font-bold text-brand-emerald bg-emerald-500/10 px-2 py-0.5 rounded-full uppercase"><?php echo htmlspecialchars($cms['blog']['post_0_category'] ?? "Security"); ?></span>
                <h3 class="font-display font-bold text-sm text-slate-900 dark:text-white hover:text-brand-emerald transition-colors">
                    <a href="blog-single.php?id=0"><?php echo htmlspecialchars($cms['blog']['post_0_title'] ?? "Securing multi-currency digital wallets against bots"); ?></a>
                </h3>
                <p class="text-xs text-slate-500 dark:text-slate-400 line-clamp-3">
                    <?php echo htmlspecialchars($cms['blog']['post_0_desc'] ?? "Reviewing custom algorithms and biometric logins we deploy to protect user funds against malicious login loops."); ?>
                </p>
                <div class="pt-4 border-t border-slate-50 dark:border-slate-800/50 flex justify-between items-center text-[10px] text-slate-400">
                    <span><?php echo htmlspecialchars($cms['blog']['post_0_date'] ?? "May 24, 2026"); ?></span>
                    <span><?php echo htmlspecialchars($cms['blog']['post_0_read_time'] ?? "5 min read"); ?></span>
                </div>
            </div>
        </article>

        <!-- Post 2 -->
        <article class="bg-white dark:bg-brand-secondary rounded-2xl border border-slate-100 dark:border-slate-800 overflow-hidden shadow-sm hover:shadow-premium hover:-translate-y-1 transition duration-300">
            <img src="<?php echo htmlspecialchars($cms['blog']['post_1_image'] ?? "https://images.unsplash.com/photo-1589758438368-0ad531db3366?q=80&w=600&auto=format&fit=crop"); ?>" class="w-full h-48 object-cover" alt="Fintech Post">
            <div class="p-6 space-y-3">
                <span class="text-[9px] font-bold text-brand-blue bg-blue-500/10 px-2 py-0.5 rounded-full uppercase"><?php echo htmlspecialchars($cms['blog']['post_1_category'] ?? "Virtual Cards"); ?></span>
                <h3 class="font-display font-bold text-sm text-slate-900 dark:text-white hover:text-brand-emerald transition-colors">
                    <a href="blog-single.php?id=1"><?php echo htmlspecialchars($cms['blog']['post_1_title'] ?? "The future of custom virtual credit card limits"); ?></a>
                </h3>
                <p class="text-xs text-slate-500 dark:text-slate-400 line-clamp-3">
                    <?php echo htmlspecialchars($cms['blog']['post_1_desc'] ?? "Discover how virtual cards prevent credentials theft and allow users to configure sandbox thresholds for online shopping."); ?>
                </p>
                <div class="pt-4 border-t border-slate-50 dark:border-slate-800/50 flex justify-between items-center text-[10px] text-slate-400">
                    <span><?php echo htmlspecialchars($cms['blog']['post_1_date'] ?? "May 20, 2026"); ?></span>
                    <span><?php echo htmlspecialchars($cms['blog']['post_1_read_time'] ?? "3 min read"); ?></span>
                </div>
            </div>
        </article>

        <!-- Post 3 -->
        <article class="bg-white dark:bg-brand-secondary rounded-2xl border border-slate-100 dark:border-slate-800 overflow-hidden shadow-sm hover:shadow-premium hover:-translate-y-1 transition duration-300">
            <img src="<?php echo htmlspecialchars($cms['blog']['post_2_image'] ?? "https://images.unsplash.com/photo-1616077168079-7e09a677fb2c?q=80&w=600&auto=format&fit=crop"); ?>" class="w-full h-48 object-cover" alt="Fintech Post">
            <div class="p-6 space-y-3">
                <span class="text-[9px] font-bold text-purple-500 bg-purple-500/10 px-2 py-0.5 rounded-full uppercase"><?php echo htmlspecialchars($cms['blog']['post_2_category'] ?? "FDR & DPS"); ?></span>
                <h3 class="font-display font-bold text-sm text-slate-900 dark:text-white hover:text-brand-emerald transition-colors">
                    <a href="blog-single.php?id=2"><?php echo htmlspecialchars($cms['blog']['post_2_title'] ?? "How DPS yields protect assets against inflation"); ?></a>
                </h3>
                <p class="text-xs text-slate-500 dark:text-slate-400 line-clamp-3">
                    <?php echo htmlspecialchars($cms['blog']['post_2_desc'] ?? "A deep dive into locked compounding fixed rate instruments vs daily floating saving rates in modern banks."); ?>
                </p>
                <div class="pt-4 border-t border-slate-50 dark:border-slate-800/50 flex justify-between items-center text-[10px] text-slate-400">
                    <span><?php echo htmlspecialchars($cms['blog']['post_2_date'] ?? "May 15, 2026"); ?></span>
                    <span><?php echo htmlspecialchars($cms['blog']['post_2_read_time'] ?? "7 min read"); ?></span>
                </div>
            </div>
        </article>
    </div>
</section>

<?php include 'includes/footer.php'; ?>
