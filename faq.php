<?php
$page_title = "Help & FAQ | ApexBank";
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
        <h1 class="font-display font-extrabold text-3xl sm:text-5xl text-brand-primary dark:text-white mb-4"><?php echo htmlspecialchars($cms['faq']['hero_title'] ?? "Frequently Asked Questions"); ?></h1>
        <p class="text-sm sm:text-base text-slate-500 dark:text-slate-400"><?php echo htmlspecialchars($cms['faq']['hero_desc'] ?? "Everything you need to know about our personal accounts, security settings, and transfers."); ?></p>
    </div>
</section>

<!-- Accordion Section -->
<section class="py-16 max-w-3xl mx-auto px-4">
    <div class="space-y-4">
        <!-- Accordion Item 1 -->
        <div class="bg-white dark:bg-brand-secondary rounded-2xl border border-slate-100 dark:border-slate-800 overflow-hidden shadow-sm faq-item">
            <button class="w-full flex justify-between items-center px-6 py-5 text-left focus:outline-none faq-trigger">
                <span class="font-display font-bold text-sm text-slate-900 dark:text-white"><?php echo htmlspecialchars($cms['faq']['faq_q1'] ?? "How do I verify my identity for KYC?"); ?></span>
                <i class="fa-solid fa-chevron-down text-xs text-slate-400 transition-transform duration-300"></i>
            </button>
            <div class="faq-content">
                <div class="px-6 pb-5 text-xs text-slate-500 dark:text-slate-400 leading-relaxed border-t border-slate-50 dark:border-slate-800/50 pt-4">
                    <?php echo nl2br(htmlspecialchars($cms['faq']['faq_a1'] ?? "To satisfy banking regulations, go to your login and complete the profile verification wizard. You will need to upload a valid photo ID (Passport, National ID or Driver's license) and a utility statement or bank extract matching your registered address. Verification usually takes less than 15 minutes.")); ?>
                </div>
            </div>
        </div>

        <!-- Accordion Item 2 -->
        <div class="bg-white dark:bg-brand-secondary rounded-2xl border border-slate-100 dark:border-slate-800 overflow-hidden shadow-sm faq-item">
            <button class="w-full flex justify-between items-center px-6 py-5 text-left focus:outline-none faq-trigger">
                <span class="font-display font-bold text-sm text-slate-900 dark:text-white"><?php echo htmlspecialchars($cms['faq']['faq_q2'] ?? "What are virtual credit cards used for?"); ?></span>
                <i class="fa-solid fa-chevron-down text-xs text-slate-400 transition-transform duration-300"></i>
            </button>
            <div class="faq-content">
                <div class="px-6 pb-5 text-xs text-slate-500 dark:text-slate-400 leading-relaxed border-t border-slate-50 dark:border-slate-800/50 pt-4">
                    <?php echo nl2br(htmlspecialchars($cms['faq']['faq_a2'] ?? "Virtual credit cards are digital-only cards created instantly inside your dashboard. They protect your actual account number from merchant database breaches. You can customize limits for specific merchants (e.g. Netflix subscription) and freeze/terminate them instantly without affecting your physical card.")); ?>
                </div>
            </div>
        </div>

        <!-- Accordion Item 3 -->
        <div class="bg-white dark:bg-brand-secondary rounded-2xl border border-slate-100 dark:border-slate-800 overflow-hidden shadow-sm faq-item">
            <button class="w-full flex justify-between items-center px-6 py-5 text-left focus:outline-none faq-trigger">
                <span class="font-display font-bold text-sm text-slate-900 dark:text-white"><?php echo htmlspecialchars($cms['faq']['faq_q3'] ?? "How do FDR and DPS accounts work?"); ?></span>
                <i class="fa-solid fa-chevron-down text-xs text-slate-400 transition-transform duration-300"></i>
            </button>
            <div class="faq-content">
                <div class="px-6 pb-5 text-xs text-slate-500 dark:text-slate-400 leading-relaxed border-t border-slate-50 dark:border-slate-800/50 pt-4">
                    <?php echo nl2br(htmlspecialchars($cms['faq']['faq_a3'] ?? "FDR (Fixed Deposit Receipt) lets you lock a principal amount for 1-5 years to earn compound interest up to 8.5% paid on maturity. DPS (Deposit Pension Scheme) is a monthly recurring savings log where you deposit a fixed sum monthly and earn compounding yields paid at the end of the selected period.")); ?>
                </div>
            </div>
        </div>

        <!-- Accordion Item 4 -->
        <div class="bg-white dark:bg-brand-secondary rounded-2xl border border-slate-100 dark:border-slate-800 overflow-hidden shadow-sm faq-item">
            <button class="w-full flex justify-between items-center px-6 py-5 text-left focus:outline-none faq-trigger">
                <span class="font-display font-bold text-sm text-slate-900 dark:text-white"><?php echo htmlspecialchars($cms['faq']['faq_q4'] ?? "Are there fees for multi-currency currency conversions?"); ?></span>
                <i class="fa-solid fa-chevron-down text-xs text-slate-400 transition-transform duration-300"></i>
            </button>
            <div class="faq-content">
                <div class="px-6 pb-5 text-xs text-slate-500 dark:text-slate-400 leading-relaxed border-t border-slate-50 dark:border-slate-800/50 pt-4">
                    <?php echo nl2br(htmlspecialchars($cms['faq']['faq_a4'] ?? "ApexBank offers real-time conversions between USD, EUR, and GBP at the mid-market rate. There are no hidden markup margins or processing fees. You see the exact conversion amount before confirming the transaction.")); ?>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Accordion logic jQuery script -->
<script>
$(document).ready(function() {
    $('.faq-trigger').on('click', function() {
        const item = $(this).closest('.faq-item');
        const content = item.find('.faq-content');
        const icon = $(this).find('i');
        
        if (item.hasClass('faq-active')) {
            // Close current
            item.removeClass('faq-active');
            content.css('max-height', '0');
            icon.removeClass('rotate-180');
        } else {
            // Close all others
            $('.faq-item').removeClass('faq-active');
            $('.faq-content').css('max-height', '0');
            $('.faq-trigger i').removeClass('rotate-180');
            
            // Open current
            item.addClass('faq-active');
            content.css('max-height', content[0].scrollHeight + 'px');
            icon.addClass('rotate-180');
        }
    });
});
</script>

<?php include 'includes/footer.php'; ?>
