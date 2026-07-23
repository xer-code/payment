<?php
$page_title = "Mobile Application | ApexBank";
include 'includes/head.php';
include 'includes/header.php';

// Load dynamic CMS variables
$json_path = 'includes/cms_data.json';
$cms = [];
if (file_exists($json_path)) {
    $cms = json_decode(file_get_contents($json_path), true);
}
?>

<!-- Content wrapper -->
<section class="py-16 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid-bg">
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-12 items-center">
        <div class="space-y-6 page-fade-in">
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-brand-blue/10 text-brand-blue border border-brand-blue/20">
                <i class="fa-solid fa-mobile-screen"></i> Mobile App Showcase
            </span>
            <h1 class="font-display font-extrabold text-3xl sm:text-5xl text-brand-primary dark:text-white leading-tight">
                <?php echo htmlspecialchars($cms['mobile_app']['hero_title'] ?? "Banking at your fingertips. Anywhere, anytime."); ?>
            </h1>
            <p class="text-sm text-slate-500 dark:text-slate-400 leading-relaxed">
                <?php echo htmlspecialchars($cms['mobile_app']['hero_desc'] ?? "Download the ApexBank mobile app to send payments, manage virtual card limits, scan paper checks, and receive transaction alerts in real time. Optimized for iOS and Android."); ?>
            </p>
            
            <div class="flex flex-col sm:flex-row gap-4 items-center sm:items-start">
                <a href="#" class="flex items-center gap-3 bg-slate-900 hover:bg-black text-white px-5 py-3 rounded-xl border border-slate-800 transition shadow-md w-48 justify-center">
                    <i class="fa-brands fa-apple text-2xl"></i>
                    <div class="text-left">
                        <p class="text-[9px] uppercase text-slate-400">Download on the</p>
                        <p class="text-xs font-bold font-display">App Store</p>
                    </div>
                </a>
                <a href="#" class="flex items-center gap-3 bg-slate-900 hover:bg-black text-white px-5 py-3 rounded-xl border border-slate-800 transition shadow-md w-48 justify-center">
                    <i class="fa-brands fa-google-play text-xl"></i>
                    <div class="text-left">
                        <p class="text-[9px] uppercase text-slate-400">Get it on</p>
                        <p class="text-xs font-bold font-display">Google Play</p>
                    </div>
                </a>
            </div>
        </div>
        
        <!-- App mockup graphics -->
        <div class="flex justify-center relative">
            <div class="w-64 h-[500px] bg-slate-900 rounded-[40px] border-[12px] border-slate-800 shadow-2xl overflow-hidden relative flex flex-col justify-between p-4 text-white">
                <!-- Phone notch -->
                <div class="absolute top-0 left-1/2 -translate-x-1/2 w-32 h-5 bg-slate-800 rounded-b-2xl z-20"></div>
                
                <!-- Mock Phone Screen Dashboard -->
                <div class="space-y-4 pt-6">
                    <div class="flex justify-between items-center text-xs">
                        <span class="text-slate-400 font-semibold">ApexBank</span>
                        <i class="fa-solid fa-wifi text-slate-400"></i>
                    </div>
                    
                    <div class="bg-slate-800/80 rounded-2xl p-4 border border-slate-700/50">
                        <p class="text-[8px] text-slate-400 uppercase tracking-widest">Available Balance</p>
                        <p class="text-xl font-bold font-display text-white">$12,450.80</p>
                    </div>
                </div>
                
                <!-- Bottom mobile nav mockup -->
                <div class="bg-slate-850 rounded-full py-2 px-4 flex justify-between text-xs text-slate-400">
                    <i class="fa-solid fa-house text-brand-emerald"></i>
                    <i class="fa-solid fa-arrow-right-arrow-left"></i>
                    <i class="fa-solid fa-credit-card"></i>
                    <i class="fa-solid fa-user"></i>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>
