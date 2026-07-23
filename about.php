<?php
$page_title = "About Us | ApexBank";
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
            <?php echo htmlspecialchars($cms['about']['hero_title'] ?? "Our Vision for Future Banking"); ?>
        </h1>
        <p class="text-sm sm:text-base text-slate-500 dark:text-slate-400">
            <?php echo htmlspecialchars($cms['about']['hero_desc'] ?? "Founded in 2024, ApexBank is bridging the gap between traditional reliability and next-generation fintech speed."); ?>
        </p>
    </div>
</section>

<!-- Content Block -->
<section class="py-16 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="grid grid-cols-1 md:grid-cols-2 gap-12 items-center">
        <div class="space-y-6">
            <h2 class="font-display font-extrabold text-2xl sm:text-3xl text-brand-primary dark:text-white"><?php echo htmlspecialchars($cms['about']['vision_title'] ?? "Reimagining digital assets and fiat integrations."); ?></h2>
            <p class="text-sm text-slate-500 dark:text-slate-400 leading-relaxed">
                <?php echo htmlspecialchars($cms['about']['vision_desc_1'] ?? "At ApexBank, we believe digital finance should be open, frictionless, and secure. We built a platform designed to let you customize virtual cards, invest in high-yielding deposits (DPS & FDR), and apply for credit lines through simple digital applications."); ?>
            </p>
            <p class="text-sm text-slate-500 dark:text-slate-400 leading-relaxed">
                <?php echo htmlspecialchars($cms['about']['vision_desc_2'] ?? "Our technology stack runs on decentralized cloud nodes that guarantee 99.9% uptime, while implementing advanced 2FA, biometric authentication safeguards, and real-time fraud alerts."); ?>
            </p>
        </div>
        <div>
            <!-- Visual grid -->
            <div class="grid grid-cols-2 gap-4">
                <div class="p-6 bg-white dark:bg-brand-secondary rounded-2xl border border-slate-100 dark:border-slate-800 shadow-premium text-center">
                    <p class="text-3xl font-extrabold text-brand-emerald">
                        <?php echo htmlspecialchars($cms['about']['milestone_year'] ?? "2024"); ?>
                    </p>
                    <p class="text-[10px] text-slate-400 uppercase tracking-widest mt-1">Founded</p>
                </div>
                <div class="p-6 bg-white dark:bg-brand-secondary rounded-2xl border border-slate-100 dark:border-slate-800 shadow-premium text-center">
                    <p class="text-3xl font-extrabold text-brand-blue">
                        <?php echo htmlspecialchars($cms['about']['milestone_volume'] ?? "$50B+"); ?>
                    </p>
                    <p class="text-[10px] text-slate-400 uppercase tracking-widest mt-1">Transacted</p>
                </div>
                <div class="p-6 bg-white dark:bg-brand-secondary rounded-2xl border border-slate-100 dark:border-slate-800 shadow-premium text-center">
                    <p class="text-3xl font-extrabold text-brand-cyan">
                        <?php echo htmlspecialchars($cms['about']['milestone_countries'] ?? "150+"); ?>
                    </p>
                    <p class="text-[10px] text-slate-400 uppercase tracking-widest mt-1">Countries Supported</p>
                </div>
                <div class="p-6 bg-white dark:bg-brand-secondary rounded-2xl border border-slate-100 dark:border-slate-800 shadow-premium text-center">
                    <p class="text-3xl font-extrabold text-amber-500">
                        <?php echo htmlspecialchars($cms['about']['milestone_users'] ?? "2.5M"); ?>
                    </p>
                    <p class="text-[10px] text-slate-400 uppercase tracking-widest mt-1">Users Globally</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Executive Board / Team -->
<section class="py-16 bg-slate-50 dark:bg-brand-secondary/30 transition-colors duration-300">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center max-w-2xl mx-auto mb-12">
            <h2 class="font-display font-extrabold text-2xl sm:text-3xl text-brand-primary dark:text-white"><?php echo htmlspecialchars($cms['about']['team_title'] ?? "Meet Our Leaders"); ?></h2>
            <p class="text-slate-500 dark:text-slate-400 text-xs sm:text-sm mt-2"><?php echo htmlspecialchars($cms['about']['team_desc'] ?? "The security, engineering, and financial experts building the future of payments."); ?></p>
        </div>
        
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-8">
            <!-- Member 1 -->
            <div class="bg-white dark:bg-brand-secondary rounded-2xl border border-slate-100 dark:border-slate-800 p-6 text-center shadow-sm">
                <img src="<?php echo htmlspecialchars($cms['about']['team_member_1_img'] ?? "https://images.unsplash.com/photo-1534528741775-53994a69daeb?q=80&w=256&auto=format&fit=crop"); ?>" class="w-20 h-20 rounded-full mx-auto object-cover mb-4" alt="Team Member">
                <h3 class="font-display font-bold text-base text-slate-900 dark:text-white"><?php echo htmlspecialchars($cms['about']['team_member_1_name'] ?? "Sarah Jenkins"); ?></h3>
                <p class="text-[10px] text-brand-emerald uppercase tracking-wider font-semibold mb-2"><?php echo htmlspecialchars($cms['about']['team_member_1_role'] ?? "CEO & Founder"); ?></p>
                <p class="text-xs text-slate-500 dark:text-slate-400"><?php echo htmlspecialchars($cms['about']['team_member_1_desc'] ?? "Former VP of Payments at Stripe with 15+ years experience in retail finance."); ?></p>
            </div>
            <!-- Member 2 -->
            <div class="bg-white dark:bg-brand-secondary rounded-2xl border border-slate-100 dark:border-slate-800 p-6 text-center shadow-sm">
                <img src="<?php echo htmlspecialchars($cms['about']['team_member_2_img'] ?? "https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?q=80&w=256&auto=format&fit=crop"); ?>" class="w-20 h-20 rounded-full mx-auto object-cover mb-4" alt="Team Member">
                <h3 class="font-display font-bold text-base text-slate-900 dark:text-white"><?php echo htmlspecialchars($cms['about']['team_member_2_name'] ?? "David Mercer"); ?></h3>
                <p class="text-[10px] text-brand-blue uppercase tracking-wider font-semibold mb-2"><?php echo htmlspecialchars($cms['about']['team_member_2_role'] ?? "Chief Information Security Officer"); ?></p>
                <p class="text-xs text-slate-500 dark:text-slate-400"><?php echo htmlspecialchars($cms['about']['team_member_2_desc'] ?? "Ex-NSA Cybersecurity analyst protecting digital assets infrastructure."); ?></p>
            </div>
            <!-- Member 3 -->
            <div class="bg-white dark:bg-brand-secondary rounded-2xl border border-slate-100 dark:border-slate-800 p-6 text-center shadow-sm">
                <img src="<?php echo htmlspecialchars($cms['about']['team_member_3_img'] ?? "https://images.unsplash.com/photo-1500648767791-00dcc994a43e?q=80&w=256&auto=format&fit=crop"); ?>" class="w-20 h-20 rounded-full mx-auto object-cover mb-4" alt="Team Member">
                <h3 class="font-display font-bold text-base text-slate-900 dark:text-white"><?php echo htmlspecialchars($cms['about']['team_member_3_name'] ?? "James Chen"); ?></h3>
                <p class="text-[10px] text-brand-cyan uppercase tracking-wider font-semibold mb-2"><?php echo htmlspecialchars($cms['about']['team_member_3_role'] ?? "Lead Blockchain & API Architect"); ?></p>
                <p class="text-xs text-slate-500 dark:text-slate-400"><?php echo htmlspecialchars($cms['about']['team_member_3_desc'] ?? "Engineered microservices and banking APIs handling 100k requests/sec."); ?></p>
            </div>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>
