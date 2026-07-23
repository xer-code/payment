<?php
$page_title = "KYC Information | ApexBank";
include 'includes/head.php';
include 'includes/header.php';
?>

<!-- Header Banner -->
<section class="py-16 bg-slate-50 dark:bg-brand-secondary/30 text-center border-b border-slate-100 dark:border-slate-800 transition-colors duration-300">
    <div class="max-w-4xl mx-auto px-4">
        <h1 class="font-display font-extrabold text-3xl sm:text-5xl text-brand-primary dark:text-white mb-4">Know Your Customer (KYC) Guidance</h1>
        <p class="text-sm sm:text-base text-slate-500 dark:text-slate-400">Learn what identity documentation is required to verify your wallet and start sending transactions.</p>
    </div>
</section>

<!-- Guidance Checklist -->
<section class="py-16 max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="grid grid-cols-1 md:grid-cols-2 gap-12">
        <!-- Requirements -->
        <div class="space-y-6">
            <h2 class="font-display font-bold text-lg text-slate-900 dark:text-white">Why is verification mandatory?</h2>
            <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">
                As a regulated financial institution, ApexBank is required by law (AML and CTF policies) to verify the identity of every member. This safeguards customer accounts from identity theft and fraud.
            </p>
            
            <div class="space-y-4 pt-4">
                <div class="flex items-start gap-3">
                    <span class="w-6 h-6 rounded-full bg-emerald-100 dark:bg-emerald-900/30 text-brand-emerald flex items-center justify-center text-xs flex-shrink-0"><i class="fa-solid fa-1"></i></span>
                    <div>
                        <h4 class="text-xs font-bold text-slate-900 dark:text-white">Government Photo Identification</h4>
                        <p class="text-[11px] text-slate-400">Provide a clear copy of your Passport, National Registration Card, or Driver's license.</p>
                    </div>
                </div>
                <div class="flex items-start gap-3">
                    <span class="w-6 h-6 rounded-full bg-emerald-100 dark:bg-emerald-900/30 text-brand-emerald flex items-center justify-center text-xs flex-shrink-0"><i class="fa-solid fa-2"></i></span>
                    <div>
                        <h4 class="text-xs font-bold text-slate-900 dark:text-white">Address Validation</h4>
                        <p class="text-[11px] text-slate-400">Utility statements, landlines bills, or official credit statement statements dated within 90 days.</p>
                    </div>
                </div>
                <div class="flex items-start gap-3">
                    <span class="w-6 h-6 rounded-full bg-emerald-100 dark:bg-emerald-900/30 text-brand-emerald flex items-center justify-center text-xs flex-shrink-0"><i class="fa-solid fa-3"></i></span>
                    <div>
                        <h4 class="text-xs font-bold text-slate-900 dark:text-white">Liveness Selfie Verification</h4>
                        <p class="text-[11px] text-slate-400">Capture a quick live face-turn video inside the registration app to match document photo records.</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Levels and Limits -->
        <div class="bg-white dark:bg-brand-secondary border border-slate-100 dark:border-slate-800 rounded-3xl p-8 shadow-premium">
            <h3 class="font-display font-bold text-base text-slate-900 dark:text-white mb-6">Account Verification Tiers</h3>
            
            <div class="space-y-6">
                <!-- Tier 1 -->
                <div class="border-b border-slate-100 dark:border-slate-800/80 pb-4">
                    <div class="flex justify-between items-center mb-1">
                        <span class="font-bold text-xs text-slate-900 dark:text-white">Level 1 (Basic Info)</span>
                        <span class="bg-blue-500/10 text-brand-blue text-[9px] font-bold px-2 py-0.5 rounded-full">Instant</span>
                    </div>
                    <p class="text-[10px] text-slate-400">Submit email and phone parameters. Limit: $2,000 maximum wallet balance. Inbound deposits only.</p>
                </div>
                <!-- Tier 2 -->
                <div class="border-b border-slate-100 dark:border-slate-800/80 pb-4">
                    <div class="flex justify-between items-center mb-1">
                        <span class="font-bold text-xs text-slate-900 dark:text-white">Level 2 (Document verified)</span>
                        <span class="bg-emerald-500/10 text-brand-emerald text-[9px] font-bold px-2 py-0.5 rounded-full">Recommended</span>
                    </div>
                    <p class="text-[10px] text-slate-400">Provide Government ID scan and Selfie. Limit: $100,000 monthly transactions. Unlocks virtual cards.</p>
                </div>
                <!-- Tier 3 -->
                <div>
                    <div class="flex justify-between items-center mb-1">
                        <span class="font-bold text-xs text-slate-900 dark:text-white">Level 3 (Address verified)</span>
                        <span class="bg-brand-blue text-white text-[9px] font-bold px-2 py-0.5 rounded-full">Unlimited</span>
                    </div>
                    <p class="text-[10px] text-slate-400">Provide proof of address statement. Limit: Unlimited wallet operations. Required for FDR accounts.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>
