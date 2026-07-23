<?php
$page_title = "Our Services | ApexBank";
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
            <?php echo htmlspecialchars($cms['services']['hero_title'] ?? "Complete Banking Solutions"); ?>
        </h1>
        <p class="text-sm sm:text-base text-slate-500 dark:text-slate-400">
            <?php echo htmlspecialchars($cms['services']['hero_desc'] ?? "Everything you need to send, spend, save, and grow your wealth globally."); ?>
        </p>
    </div>
</section>

<!-- Main Services Showcase -->
<section class="py-16 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-12 items-center mb-16">
        <div>
            <span class="text-xs font-semibold text-brand-emerald uppercase tracking-widest block mb-2">Personal Accounts</span>
            <h2 class="font-display font-extrabold text-2xl sm:text-3xl text-brand-primary dark:text-white mb-4">
                <?php echo htmlspecialchars($cms['services']['personal_title'] ?? "Banking made for daily lifestyles."); ?>
            </h2>
            <p class="text-sm text-slate-500 dark:text-slate-400 leading-relaxed mb-6">
                <?php echo htmlspecialchars($cms['services']['personal_desc'] ?? "ApexBank personal accounts give you instant domestic routing details, direct deposits, and zero maintenance fees. Connect your Apple Pay or Google Pay to custom virtual cards."); ?>
            </p>
            <ul class="space-y-3 text-sm text-slate-600 dark:text-slate-300">
                <li class="flex items-center gap-2"><i class="fa-solid fa-check text-brand-emerald"></i> <?php echo htmlspecialchars($cms['services']['personal_feat_1'] ?? "Free IBAN and Routing parameters"); ?></li>
                <li class="flex items-center gap-2"><i class="fa-solid fa-check text-brand-emerald"></i> <?php echo htmlspecialchars($cms['services']['personal_feat_2'] ?? "Integrated foreign currency conversion"); ?></li>
                <li class="flex items-center gap-2"><i class="fa-solid fa-check text-brand-emerald"></i> <?php echo htmlspecialchars($cms['services']['personal_feat_3'] ?? "0% ATM transaction fees worldwide"); ?></li>
            </ul>
        </div>
        <div class="bg-white dark:bg-brand-secondary rounded-2xl border border-slate-100 dark:border-slate-800 p-8 shadow-premium relative">
            <h3 class="font-display font-bold text-slate-900 dark:text-white mb-4 flex items-center gap-2">
                <i class="fa-solid fa-coins text-brand-emerald"></i> Exchange Rates Simulator
            </h3>
            
            <div class="space-y-4">
                <div>
                    <label class="block text-xs text-slate-400 mb-1">You Sell</label>
                    <div class="flex gap-2">
                        <input type="number" id="convert-sell" value="1000" class="bg-slate-50 dark:bg-brand-deep border border-slate-200 dark:border-slate-800 text-slate-800 dark:text-slate-200 rounded-lg px-3 py-2 text-sm focus:outline-none w-full">
                        <select id="convert-sell-currency" class="bg-slate-50 dark:bg-brand-deep border border-slate-200 dark:border-slate-800 text-slate-800 dark:text-slate-200 rounded-lg px-3 py-2 text-sm focus:outline-none">
                            <option value="USD">USD</option>
                            <option value="EUR">EUR</option>
                            <option value="GBP">GBP</option>
                        </select>
                    </div>
                </div>

                <div class="flex justify-center my-2 text-brand-emerald cursor-pointer" id="swap-convert">
                    <i class="fa-solid fa-arrow-down-up-across-line text-lg"></i>
                </div>

                <div>
                    <label class="block text-xs text-slate-400 mb-1">You Receive</label>
                    <div class="flex gap-2">
                        <input type="number" id="convert-receive" readonly value="920.50" class="bg-slate-100 dark:bg-brand-deep border border-slate-200 dark:border-slate-800 text-slate-800 dark:text-slate-200 rounded-lg px-3 py-2 text-sm focus:outline-none w-full">
                        <select id="convert-receive-currency" class="bg-slate-50 dark:bg-brand-deep border border-slate-200 dark:border-slate-800 text-slate-800 dark:text-slate-200 rounded-lg px-3 py-2 text-sm focus:outline-none">
                            <option value="EUR">EUR</option>
                            <option value="USD">USD</option>
                            <option value="GBP">GBP</option>
                        </select>
                    </div>
                </div>

                <p class="text-[10px] text-slate-400">1 USD = 0.9205 EUR. Guaranteed rates for 15s. No hidden margins.</p>
                <a href="register.php" class="block w-full text-center bg-brand-emerald text-white font-semibold py-2.5 rounded-lg text-xs hover:bg-emerald-600 transition-colors">Start Transfer</a>
            </div>
        </div>
    </div>

    <!-- Business Section -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-12 items-center">
        <div class="order-2 lg:order-1 bg-white dark:bg-brand-secondary rounded-2xl border border-slate-100 dark:border-slate-800 p-8 shadow-premium">
            <h3 class="font-display font-bold text-slate-900 dark:text-white mb-6">Payment Gateway APIs</h3>
            <!-- Code snippet representation -->
            <pre class="bg-slate-950 text-slate-300 p-4 rounded-xl text-xs overflow-x-auto font-mono border border-slate-800/80">
<code><span class="text-emerald-500">const</span> stripe = <span class="text-blue-400">require</span>(<span class="text-amber-300">'@apexbank/core'</span>);

<span class="text-emerald-500">const</span> payment = <span class="text-blue-400">await</span> stripe.charges.create({
  amount: <span class="text-emerald-500">4500</span>, <span class="text-slate-500">// $45.00</span>
  currency: <span class="text-amber-300">'usd'</span>,
  source: <span class="text-amber-300">'tok_visa_premium'</span>,
  description: <span class="text-amber-300">'Subscription checkout'</span>
});</code></pre>
            <p class="text-[10px] text-slate-400 mt-3">Supports JSON payloads, webhook events, and client SDKs in Node, PHP, Python, and Go.</p>
        </div>
        <div class="order-1 lg:order-2 space-y-6">
            <span class="text-xs font-semibold text-brand-blue uppercase tracking-widest block mb-2">Corporate Solutions</span>
            <h2 class="font-display font-extrabold text-2xl sm:text-3xl text-brand-primary dark:text-white mb-4"><?php echo htmlspecialchars($cms['services']['corporate_title'] ?? "Enterprise payment APIs."); ?></h2>
            <p class="text-sm text-slate-500 dark:text-slate-400 leading-relaxed mb-6">
                <?php echo htmlspecialchars($cms['services']['corporate_desc'] ?? "Integrate ApexBank APIs directly into your mobile app or online store. Accept global cards, track multi-currency balances, issue vendor payouts, and automate employee expenses."); ?>
            </p>
            <ul class="space-y-3 text-sm text-slate-600 dark:text-slate-300">
                <li class="flex items-center gap-2"><i class="fa-solid fa-check text-brand-blue"></i> <?php echo htmlspecialchars($cms['services']['corporate_feat_1'] ?? "High-volume webhook handlers"); ?></li>
                <li class="flex items-center gap-2"><i class="fa-solid fa-check text-brand-blue"></i> <?php echo htmlspecialchars($cms['services']['corporate_feat_2'] ?? "Detailed sandboxed testing environment"); ?></li>
                <li class="flex items-center gap-2"><i class="fa-solid fa-check text-brand-blue"></i> <?php echo htmlspecialchars($cms['services']['corporate_feat_3'] ?? "Custom developer dashboard controls"); ?></li>
            </ul>
        </div>
    </div>
</section>

<!-- Exchange rates calculator interactive binding script -->
<script>
$(document).ready(function() {
    function runConversion() {
        const amt = parseFloat($('#convert-sell').val()) || 0;
        const from = $('#convert-sell-currency').val();
        const to = $('#convert-receive-currency').val();
        
        let rate = 1.0;
        if (from === 'USD' && to === 'EUR') rate = 0.92;
        else if (from === 'USD' && to === 'GBP') rate = 0.79;
        else if (from === 'EUR' && to === 'USD') rate = 1.09;
        else if (from === 'EUR' && to === 'GBP') rate = 0.86;
        else if (from === 'GBP' && to === 'USD') rate = 1.27;
        else if (from === 'GBP' && to === 'EUR') rate = 1.16;
        
        $('#convert-receive').val((amt * rate).toFixed(2));
    }
    
    $('#convert-sell, #convert-sell-currency, #convert-receive-currency').on('input change', runConversion);
    
    $('#swap-convert').on('click', function() {
        const from = $('#convert-sell-currency').val();
        const to = $('#convert-receive-currency').val();
        const sellAmt = $('#convert-sell').val();
        const receiveAmt = $('#convert-receive').val();
        
        $('#convert-sell-currency').val(to);
        $('#convert-receive-currency').val(from);
        $('#convert-sell').val(receiveAmt);
        
        runConversion();
    });
});
</script>

<?php include 'includes/footer.php'; ?>
