<?php
require_once 'includes/db_connect.php';

$current_user = null;
if (isset($_SESSION['user_id'])) {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $current_user = $stmt->fetch();
}

$page_title = "Referral Program | ApexBank";
include 'includes/head.php';
include 'includes/header.php';

// Load dynamic CMS variables
$json_path = 'includes/cms_data.json';
$cms = [];
if (file_exists($json_path)) {
    $cms = json_decode(file_get_contents($json_path), true);
}

// Generate unique referral url if user is logged in
$referral_url = "https://apexbank.com/invite/sarah8824";
if ($current_user) {
    $http_host = $_SERVER['HTTP_HOST'];
    $is_secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || $_SERVER['SERVER_PORT'] == 443;
    $protocol = $is_secure ? 'https://' : 'http://';
    $script_dir = dirname($_SERVER['SCRIPT_NAME']);
    if ($script_dir === '/' || $script_dir === '\\') {
        $script_dir = '';
    }
    $referral_url = $protocol . $http_host . $script_dir . '/register.php?ref=' . urlencode($current_user['username']);
}
?>

<!-- Content wrapper -->
<section class="py-16 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid-bg">
    <div class="max-w-3xl mx-auto text-center space-y-6 page-fade-in">
        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-emerald-500/10 text-brand-emerald border border-brand-emerald/20">
            <i class="fa-solid fa-gift"></i> Share & Earn
        </span>
        <h1 class="font-display font-extrabold text-3xl sm:text-5xl text-brand-primary dark:text-white leading-tight">
            <?php echo htmlspecialchars($cms['referral']['hero_title'] ?? "Refer Friends. Earn $20."); ?>
        </h1>
        <p class="text-sm sm:text-base text-slate-500 dark:text-slate-400 max-w-xl mx-auto leading-relaxed">
            <?php echo htmlspecialchars($cms['referral']['hero_desc'] ?? "Invite your friends to open an account with ApexBank. Once they complete KYC and deposit a minimum of $50, you both get a $20 bonus."); ?>
        </p>
        
        <!-- Invite Clipboard copy box -->
        <div class="bg-white dark:bg-brand-secondary border border-slate-100 dark:border-slate-800 rounded-2xl p-6 shadow-premium max-w-lg mx-auto">
            <label class="block text-left text-xs text-slate-400 mb-2 uppercase font-semibold">Your Unique Invitation Link</label>
            <div class="flex gap-2">
                <input type="text" id="referral-url" readonly value="<?= htmlspecialchars($referral_url) ?>" class="bg-slate-50 dark:bg-brand-deep border border-slate-200 dark:border-slate-800 text-slate-800 dark:text-slate-200 placeholder-slate-400 rounded-lg px-3 py-2 text-xs focus:outline-none w-full font-mono">
                <button id="copy-referral-btn" class="bg-brand-emerald hover:bg-emerald-600 text-white px-4 py-2 rounded-lg text-xs font-semibold flex items-center gap-1.5 transition-colors">
                    <i class="fa-solid fa-copy"></i> Copy
                </button>
            </div>
            <p class="text-[10px] text-slate-400 mt-2 text-left">Unlimited referrals allowed. Terms and conditions apply.</p>
        </div>
        
        <!-- How it works steps -->
        <div class="pt-16 border-t border-slate-100 dark:border-slate-800">
            <h2 class="font-display font-bold text-xl text-slate-900 dark:text-white mb-8">How it works</h2>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-8">
                <div class="space-y-3">
                    <span class="w-8 h-8 rounded-full bg-blue-100 dark:bg-blue-900/30 text-brand-blue flex items-center justify-center font-bold text-xs mx-auto">1</span>
                    <h3 class="font-display font-bold text-sm text-slate-950 dark:text-white"><?php echo htmlspecialchars($cms['referral']['step_1_title'] ?? "Share Link"); ?></h3>
                    <p class="text-xs text-slate-400"><?php echo htmlspecialchars($cms['referral']['step_1_desc'] ?? "Copy your link and send it to your colleagues, family, or social audience."); ?></p>
                </div>
                <div class="space-y-3">
                    <span class="w-8 h-8 rounded-full bg-emerald-100 dark:bg-emerald-900/30 text-brand-emerald flex items-center justify-center font-bold text-xs mx-auto">2</span>
                    <h3 class="font-display font-bold text-sm text-slate-950 dark:text-white"><?php echo htmlspecialchars($cms['referral']['step_2_title'] ?? "Complete KYC"); ?></h3>
                    <p class="text-xs text-slate-400"><?php echo htmlspecialchars($cms['referral']['step_2_desc'] ?? "Your friend joins using the referral url, uploads documents, and gets verified."); ?></p>
                </div>
                <div class="space-y-3">
                    <span class="w-8 h-8 rounded-full bg-cyan-100 dark:bg-cyan-900/30 text-brand-cyan flex items-center justify-center font-bold text-xs mx-auto">3</span>
                    <h3 class="font-display font-bold text-sm text-slate-950 dark:text-white"><?php echo htmlspecialchars($cms['referral']['step_3_title'] ?? "Collect $20 Cash"); ?></h3>
                    <p class="text-xs text-slate-400"><?php echo htmlspecialchars($cms['referral']['step_3_desc'] ?? "Once your friend funds $50 into their wallet, both balances receive credit."); ?></p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Clipboard javascript handler -->
<script>
$(document).ready(function() {
    $('#copy-referral-btn').on('click', function() {
        const copyText = document.getElementById("referral-url");
        copyText.select();
        copyText.setSelectionRange(0, 99999); // for mobile
        navigator.clipboard.writeText(copyText.value);
        
        window.showToast('Copied to Clipboard', 'Referral URL successfully copied. Share it now!', 'success');
    });
});
</script>

<?php include 'includes/footer.php'; ?>
