<?php
$page_title = "Security Center | ApexBank";
include 'includes/head.php';
include 'includes/header.php';
?>

<!-- Header Banner -->
<section class="py-16 bg-slate-50 dark:bg-brand-secondary/30 text-center border-b border-slate-100 dark:border-slate-800 transition-colors duration-300">
    <div class="max-w-4xl mx-auto px-4">
        <h1 class="font-display font-extrabold text-3xl sm:text-5xl text-brand-primary dark:text-white mb-4">Enterprise-Grade Security</h1>
        <p class="text-sm sm:text-base text-slate-500 dark:text-slate-400">Your funds and credentials are protected by the most advanced security protocols in retail fintech.</p>
    </div>
</section>

<!-- Policy Content -->
<section class="py-16 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="grid grid-cols-1 md:grid-cols-2 gap-12 items-center mb-16">
        <div class="space-y-6">
            <h2 class="font-display font-bold text-xl text-slate-900 dark:text-white">How we shield your deposits</h2>
            <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">
                We design security parameters into every element of our network, ensuring that transaction execution is protected against automated bots, and unauthorized devices.
            </p>
            
            <div class="space-y-4">
                <div class="flex gap-3">
                    <span class="w-10 h-10 rounded-xl bg-blue-100 dark:bg-blue-900/30 text-brand-blue flex items-center justify-center flex-shrink-0 text-sm"><i class="fa-solid fa-lock"></i></span>
                    <div>
                        <h4 class="text-xs font-bold text-slate-900 dark:text-white">AES-256 Database Encryption</h4>
                        <p class="text-[11px] text-slate-400">All client parameters and transaction feeds are encrypted at rest and in transit.</p>
                    </div>
                </div>
                <div class="flex gap-3">
                    <span class="w-10 h-10 rounded-xl bg-emerald-100 dark:bg-emerald-900/30 text-brand-emerald flex items-center justify-center flex-shrink-0 text-sm"><i class="fa-solid fa-fingerprint"></i></span>
                    <div>
                        <h4 class="text-xs font-bold text-slate-900 dark:text-white">Biometric Login & 2FA Tokens</h4>
                        <p class="text-[11px] text-slate-400">Mandatory TOTP triggers during payment routing or virtual card creation.</p>
                    </div>
                </div>
                <div class="flex gap-3">
                    <span class="w-10 h-10 rounded-xl bg-cyan-100 dark:bg-cyan-900/30 text-brand-cyan flex items-center justify-center flex-shrink-0 text-sm"><i class="fa-solid fa-vault"></i></span>
                    <div>
                        <h4 class="text-xs font-bold text-slate-900 dark:text-white">FDIC Depositor Insurance</h4>
                        <p class="text-[11px] text-slate-400">Individual customer deposits are insured up to $250,000 through partner banks.</p>
                    </div>
                </div>
            </div>
        </div>
        <div class="bg-white dark:bg-brand-secondary border border-slate-100 dark:border-slate-800 rounded-3xl p-8 shadow-premium text-center">
            <i class="fa-solid fa-shield-halved text-6xl text-brand-emerald mb-6 animate-pulse"></i>
            <h3 class="font-display font-bold text-base text-slate-900 dark:text-white mb-2">Connected Device Auditing</h3>
            <p class="text-xs text-slate-500 dark:text-slate-400 max-w-sm mx-auto mb-6">
                Keep track of active browser sessions, check login IP locations, and force logout unrecognized connections instantly inside the security dashboard.
            </p>
            <a href="login.php" class="bg-brand-emerald text-white font-semibold text-xs px-6 py-3 rounded-xl inline-block hover:bg-emerald-600 transition glow-btn">Configure Security</a>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>
