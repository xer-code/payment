<?php
$page_title = "ApexBank | World-Class Digital Banking";
include 'includes/head.php';
include 'includes/header.php';

// Load dynamic CMS variables
$json_path = 'includes/cms_data.json';
$cms = [];
if (file_exists($json_path)) {
    $cms = json_decode(file_get_contents($json_path), true);
}
?>

<!-- Hero Section -->
<section class="relative overflow-hidden pt-20 pb-28 md:pt-32 md:pb-40 grid-bg">
    <!-- Decorative background glow -->
    <div class="absolute top-1/4 left-1/2 -translate-x-1/2 -translate-y-1/2 w-[500px] h-[500px] bg-gradient-to-tr from-brand-blue/20 to-brand-emerald/20 rounded-full blur-3xl -z-10"></div>
    
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-12 items-center">
            <!-- Text Content -->
            <div class="space-y-6 text-center lg:text-left page-fade-in">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-emerald-500/10 text-brand-emerald border border-brand-emerald/20">
                    <span class="w-1.5 h-1.5 rounded-full bg-brand-emerald animate-pulse"></span>
                    Next-Gen Fintech is Here
                </span>
                
                <h1 class="font-display font-extrabold text-4xl sm:text-5xl lg:text-6xl tracking-tight text-brand-primary dark:text-white leading-[1.1]">
                    <?php 
                    $hero_title = $cms['home']['hero_title'] ?? "The smarter way to manage your money.";
                    echo str_replace('manage', '<span class="gradient-text-emerald">manage</span>', htmlspecialchars($hero_title)); 
                    ?>
                </h1>
                
                <p class="text-base sm:text-lg text-slate-500 dark:text-slate-400 max-w-xl mx-auto lg:mx-0 leading-relaxed">
                    <?php echo htmlspecialchars($cms['home']['hero_desc'] ?? "Say goodbye to traditional banking fees. Spend, send, and save globally with ApexBank's premium tools, custom virtual cards, and high-yield savings logs."); ?>
                </p>
                
                <div class="flex flex-col sm:flex-row justify-center lg:justify-start gap-4">
                    <a href="register.php" class="bg-brand-emerald hover:bg-emerald-600 text-white px-8 py-3.5 rounded-xl font-semibold shadow-lg hover:shadow-xl transition-all text-center glow-btn">
                        <?php echo htmlspecialchars($cms['home']['hero_cta_primary'] ?? "Open Free Account"); ?>
                    </a>
                    <a href="features.php" class="border border-slate-200 dark:border-slate-800 bg-white/50 dark:bg-brand-secondary/50 text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 px-8 py-3.5 rounded-xl font-semibold transition-all text-center">
                        <?php echo htmlspecialchars($cms['home']['hero_cta_secondary'] ?? "Explore Features"); ?>
                    </a>
                </div>
                
                <!-- Trust Badges -->
                <div class="pt-6 border-t border-slate-100 dark:border-slate-800 flex flex-wrap justify-center lg:justify-start items-center gap-6 sm:gap-10">
                    <div>
                        <p class="text-2xl font-bold text-slate-900 dark:text-white">2.5M+</p>
                        <p class="text-xs text-slate-400">Active Clients</p>
                    </div>
                    <div>
                        <p class="text-2xl font-bold text-slate-900 dark:text-white">99.9%</p>
                        <p class="text-xs text-slate-400">Uptime Cluster</p>
                    </div>
                    <div>
                        <p class="text-2xl font-bold text-slate-900 dark:text-white">4.8/5</p>
                        <p class="text-xs text-slate-400"><i class="fa-solid fa-star text-amber-400 mr-1"></i>App Store</p>
                    </div>
                </div>
            </div>

            <!-- Visual Mockup (Interactive Credit Card) -->
            <div class="flex justify-center items-center relative float-animation">
                <!-- Decorative Circle -->
                <div class="absolute w-80 h-80 rounded-full border border-slate-200/50 dark:border-slate-800/50 -z-10 scale-125"></div>
                
                <!-- Premium Virtual Card Design -->
                <div class="w-80 sm:w-96 h-52 sm:h-60 rounded-3xl virtual-card card-dark shadow-2xl p-6 flex flex-col justify-between text-white relative">
                    <div class="flex justify-between items-start">
                        <div>
                            <p class="text-[10px] uppercase tracking-widest text-slate-400">Apex Premium</p>
                            <h3 class="font-display font-semibold text-lg tracking-wider">Sarah Jenkins</h3>
                        </div>
                        <span class="w-10 h-10 rounded-lg bg-white/10 flex items-center justify-center text-lg backdrop-blur-sm border border-white/10">
                            <i class="fa-solid fa-layer-group text-brand-emerald"></i>
                        </span>
                    </div>
                    
                    <div class="space-y-4">
                        <div class="flex items-center gap-3">
                            <span class="w-10 h-7 bg-amber-400/20 rounded-md border border-amber-400/20 flex items-center justify-center">
                                <i class="fa-solid fa-sim-card text-amber-400 text-sm"></i>
                            </span>
                            <span class="font-mono text-base sm:text-lg tracking-[0.2em]">••••  ••••  ••••  8824</span>
                        </div>
                        
                        <div class="flex justify-between items-end">
                            <div>
                                <p class="text-[8px] uppercase tracking-widest text-slate-400">Expires</p>
                                <p class="text-xs font-mono">08/30</p>
                            </div>
                            <div class="flex items-center gap-1">
                                <span class="w-6 h-6 rounded-full bg-red-500/80"></span>
                                <span class="w-6 h-6 rounded-full bg-amber-500/80 -ml-3"></span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Secondary Floating Widget (Real-time Transaction notification simulator) -->
                <div class="absolute -bottom-6 right-0 sm:right-6 bg-white dark:bg-brand-secondary border border-slate-100 dark:border-slate-800 rounded-2xl shadow-premium p-4 max-w-[200px] flex items-center gap-3 animate-bounce">
                    <div class="w-8 h-8 rounded-full bg-emerald-100 dark:bg-emerald-900/30 text-brand-emerald flex items-center justify-center text-xs flex-shrink-0">
                        <i class="fa-solid fa-arrow-down-long"></i>
                    </div>
                    <div>
                        <p class="text-[10px] text-slate-400">Received Pay</p>
                        <p class="text-xs font-bold text-slate-900 dark:text-white">+$2,450.00</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Features Showcase Grid -->
<section class="py-20 bg-slate-50 dark:bg-brand-secondary/30 transition-colors duration-300">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center max-w-3xl mx-auto mb-16 space-y-4">
            <h2 class="font-display font-extrabold text-3xl sm:text-4xl text-brand-primary dark:text-white">
                <?php echo htmlspecialchars($cms['home']['features_section_title'] ?? "Fintech grade tools built for you."); ?>
            </h2>
            <p class="text-slate-500 dark:text-slate-400">
                <?php echo htmlspecialchars($cms['home']['features_section_desc'] ?? "Explore premium products designed to handle digital payments, investment planning, and virtual accounts in a unified interface."); ?>
            </p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
            <!-- Feature 1: Virtual Card -->
            <div class="bg-white dark:bg-brand-secondary p-8 rounded-2xl border border-slate-100 dark:border-slate-800 shadow-premium hover:shadow-premium-hover transition-all duration-300 group hover:-translate-y-1">
                <div class="w-12 h-12 rounded-xl bg-blue-100 dark:bg-blue-900/30 text-brand-blue flex items-center justify-center text-lg mb-6 group-hover:scale-110 transition-transform">
                    <i class="fa-solid fa-credit-card"></i>
                </div>
                <h3 class="font-display font-bold text-lg text-slate-900 dark:text-white mb-3">
                    <?php echo htmlspecialchars($cms['home']['feature_title_1'] ?? "Instant Virtual Cards"); ?>
                </h3>
                <p class="text-sm text-slate-500 dark:text-slate-400 leading-relaxed">
                    <?php echo htmlspecialchars($cms['home']['feature_desc_1'] ?? "Create visa and mastercards instantly. Freeze cards, configure spending limits and change designs on the fly."); ?>
                </p>
            </div>

            <!-- Feature 2: High Yield -->
            <div class="bg-white dark:bg-brand-secondary p-8 rounded-2xl border border-slate-100 dark:border-slate-800 shadow-premium hover:shadow-premium-hover transition-all duration-300 group hover:-translate-y-1">
                <div class="w-12 h-12 rounded-xl bg-emerald-100 dark:bg-emerald-900/30 text-brand-emerald flex items-center justify-center text-lg mb-6 group-hover:scale-110 transition-transform">
                    <i class="fa-solid fa-chart-line"></i>
                </div>
                <h3 class="font-display font-bold text-lg text-slate-900 dark:text-white mb-3">
                    <?php echo htmlspecialchars($cms['home']['feature_title_2'] ?? "DPS & FDR Interest Rates"); ?>
                </h3>
                <p class="text-sm text-slate-500 dark:text-slate-400 leading-relaxed">
                    <?php echo htmlspecialchars($cms['home']['feature_desc_2'] ?? "Grow your funds at standard compounding interest rates up to 8.5%. Calculate monthly yields and check DPS accounts."); ?>
                </p>
            </div>

            <!-- Feature 3: Security -->
            <div class="bg-white dark:bg-brand-secondary p-8 rounded-2xl border border-slate-100 dark:border-slate-800 shadow-premium hover:shadow-premium-hover transition-all duration-300 group hover:-translate-y-1">
                <div class="w-12 h-12 rounded-xl bg-cyan-100 dark:bg-cyan-900/30 text-brand-cyan flex items-center justify-center text-lg mb-6 group-hover:scale-110 transition-transform">
                    <i class="fa-solid fa-user-shield"></i>
                </div>
                <h3 class="font-display font-bold text-lg text-slate-900 dark:text-white mb-3">
                    <?php echo htmlspecialchars($cms['home']['feature_title_3'] ?? "Enterprise-Grade Security"); ?>
                </h3>
                <p class="text-sm text-slate-500 dark:text-slate-400 leading-relaxed">
                    <?php echo htmlspecialchars($cms['home']['feature_desc_3'] ?? "Configure 2FA security, track active sessions, verify login locations, and manage connected devices in real time."); ?>
                </p>
            </div>
        </div>
    </div>
</section>

<!-- Dynamic Testimonials Section -->
<section class="py-20 bg-white dark:bg-brand-deep transition-colors duration-300">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center max-w-2xl mx-auto mb-16">
            <h2 class="font-display font-extrabold text-3xl text-brand-primary dark:text-white">Loved by millions of users.</h2>
            <p class="text-slate-500 dark:text-slate-400 mt-2">See how our customers are optimizing their financial lives.</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
            <!-- Testimonial 1 -->
            <div class="bg-slate-50 dark:bg-brand-secondary p-6 rounded-2xl border border-slate-100 dark:border-slate-800 shadow-sm relative">
                <p class="text-sm text-slate-500 dark:text-slate-400 leading-relaxed italic mb-6">
                    "<?php echo htmlspecialchars($cms['home']['testimonial_1_quote'] ?? "ApexBank virtual cards completely changed my business subscription tracking. Freezing unused trials is just one click away."); ?>"
                </p>
                <div class="flex items-center gap-3">
                    <img src="<?php echo htmlspecialchars($cms['home']['testimonial_1_author_img'] ?? "https://images.unsplash.com/photo-1494790108377-be9c29b29330?q=80&w=150&auto=format&fit=crop"); ?>" class="w-10 h-10 rounded-full object-cover" alt="User">
                    <div>
                        <h4 class="text-xs font-bold text-slate-900 dark:text-white"><?php echo htmlspecialchars($cms['home']['testimonial_1_author'] ?? "Marcus Vance"); ?></h4>
                        <p class="text-[10px] text-slate-400"><?php echo htmlspecialchars($cms['home']['testimonial_1_role'] ?? "Founder, Vance Tech"); ?></p>
                    </div>
                </div>
            </div>

            <!-- Testimonial 2 -->
            <div class="bg-slate-50 dark:bg-brand-secondary p-6 rounded-2xl border border-slate-100 dark:border-slate-800 shadow-sm relative">
                <p class="text-sm text-slate-500 dark:text-slate-400 leading-relaxed italic mb-6">
                    "<?php echo htmlspecialchars($cms['home']['testimonial_2_quote'] ?? "The savings calculator is 100% accurate. My FDR account earns high-yield returns monthly, and checking analytics is super clean."); ?>"
                </p>
                <div class="flex items-center gap-3">
                    <img src="<?php echo htmlspecialchars($cms['home']['testimonial_2_author_img'] ?? "https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?q=80&w=150&auto=format&fit=crop"); ?>" class="w-10 h-10 rounded-full object-cover" alt="User">
                    <div>
                        <h4 class="text-xs font-bold text-slate-900 dark:text-white"><?php echo htmlspecialchars($cms['home']['testimonial_2_author'] ?? "Liam Croft"); ?></h4>
                        <p class="text-[10px] text-slate-400"><?php echo htmlspecialchars($cms['home']['testimonial_2_role'] ?? "Software Architect"); ?></p>
                    </div>
                </div>
            </div>

            <!-- Testimonial 3 -->
            <div class="bg-slate-50 dark:bg-brand-secondary p-6 rounded-2xl border border-slate-100 dark:border-slate-800 shadow-sm relative">
                <p class="text-sm text-slate-500 dark:text-slate-400 leading-relaxed italic mb-6">
                    "<?php echo htmlspecialchars($cms['home']['testimonial_3_quote'] ?? "Clean interface, fast load speeds, light/dark mode switcher works beautifully. The best digital banking UI I have ever seen."); ?>"
                </p>
                <div class="flex items-center gap-3">
                    <img src="<?php echo htmlspecialchars($cms['home']['testimonial_3_author_img'] ?? "https://images.unsplash.com/photo-1544005313-94ddf0286df2?q=80&w=150&auto=format&fit=crop"); ?>" class="w-10 h-10 rounded-full object-cover" alt="User">
                    <div>
                        <h4 class="text-xs font-bold text-slate-900 dark:text-white"><?php echo htmlspecialchars($cms['home']['testimonial_3_author'] ?? "Aria Thorne"); ?></h4>
                        <p class="text-[10px] text-slate-400"><?php echo htmlspecialchars($cms['home']['testimonial_3_role'] ?? "Product Designer"); ?></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Call to Action -->
<section class="py-16 bg-gradient-to-tr from-brand-primary to-slate-900 text-white text-center relative overflow-hidden">
    <div class="absolute inset-0 bg-brand-emerald/10 opacity-30 mix-blend-overlay"></div>
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6 relative">
        <h2 class="font-display font-extrabold text-3xl sm:text-4xl"><?php echo htmlspecialchars($cms['home']['cta_banner_title'] ?? "Ready to upgrade your banking experience?"); ?></h2>
        <p class="text-slate-400 max-w-xl mx-auto text-sm sm:text-base">
            <?php echo htmlspecialchars($cms['home']['cta_banner_desc'] ?? "Join millions of customers worldwide. Setting up an account takes less than 3 minutes with instant online KYC upload."); ?>
        </p>
        <div>
            <a href="register.php" class="bg-brand-emerald hover:bg-emerald-600 text-white font-semibold px-8 py-3.5 rounded-xl inline-block shadow-md hover:shadow-lg transition-all glow-btn">
                <?php echo htmlspecialchars($cms['home']['cta_banner_btn'] ?? "Open Account Today"); ?>
            </a>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>
