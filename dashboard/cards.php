<?php
require_once '../includes/auth_check.php';

$page_title = "Virtual Cards | ApexBank Dashboard";
$path_prefix = "../";
include '../includes/head.php';

if (!isset($pdo) || $pdo === null) {
    die("Database connection error");
}

$user_id = $_SESSION['user_id'];

// Load settings for card config
$json_path = '../includes/settings_data.json';
$settings = file_exists($json_path) ? (json_decode(file_get_contents($json_path), true) ?? []) : [];
$card_cfg = $settings['virtual_cards'] ?? [];
$module_enabled = ($card_cfg['virtual_cards_enabled'] ?? 'on') === 'on';
$max_cards = intval($card_cfg['max_cards_per_user'] ?? 3);
$default_limit = floatval($card_cfg['default_monthly_limit'] ?? 5000);
$issue_fee = floatval($card_cfg['issue_fee'] ?? 0);
$allow_freeze = ($card_cfg['allow_freeze'] ?? 'on') === 'on';
$require_kyc = ($card_cfg['require_kyc'] ?? 'on') === 'on';
$networks = array_map('trim', explode(',', $card_cfg['supported_networks'] ?? 'Visa,Mastercard'));

// Fetch user's cards
$user_cards = [];
try {
    $stmt = $pdo->prepare("SELECT * FROM virtual_cards WHERE user_id = ? ORDER BY id DESC");
    $stmt->execute([$user_id]);
    $user_cards = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $user_cards = [];
}

// Fetch user info
$user = null;
try {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {}

$can_issue_card = count($user_cards) < $max_cards;
$kyc_ok = !$require_kyc || ($user && ($user['kyc_verified'] ?? '') === 'Verified');
?>

<div class="flex min-h-screen bg-brand-lightbg dark:bg-brand-deep">
    <!-- Sidebar -->
    <?php include '../includes/dashboard-sidebar.php'; ?>
    
    <!-- Content Area -->
    <div class="flex-grow lg:pl-64 flex flex-col min-h-screen">
        <!-- Dashboard Header -->
        <?php include '../includes/dashboard-header.php'; ?>
        
        <!-- Page Body -->
        <main class="flex-grow p-4 lg:p-8 space-y-6 page-fade-in">
            <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-4">
                <div>
                    <h1 class="font-display font-extrabold text-xl sm:text-2xl text-slate-900 dark:text-white">Virtual Cards</h1>
                    <p class="text-xs text-slate-400">Design, control, and freeze your digital payment cards.</p>
                </div>
                <?php if ($module_enabled && $can_issue_card && $kyc_ok): ?>
                <button id="btn-create-card" class="bg-brand-emerald text-white px-4 py-2 rounded-xl text-xs font-semibold hover:bg-emerald-600 transition glow-btn flex items-center gap-1.5">
                    <i class="fa-solid fa-plus"></i> Issue New Card
                </button>
                <?php elseif ($module_enabled && !$can_issue_card): ?>
                <span class="bg-slate-100 dark:bg-slate-800 text-slate-500 px-4 py-2 rounded-xl text-xs font-semibold border border-slate-200 dark:border-slate-700">
                    <i class="fa-solid fa-lock mr-1"></i> Card Limit Reached (<?php echo $max_cards; ?> max)
                </span>
                <?php elseif ($module_enabled && !$kyc_ok): ?>
                <a href="kyc.php" class="bg-amber-500 text-white px-4 py-2 rounded-xl text-xs font-semibold hover:bg-amber-600 transition flex items-center gap-1.5">
                    <i class="fa-solid fa-id-card mr-1"></i> Verify Identity to Issue Card
                </a>
                <?php endif; ?>
            </div>

            <?php if (!$module_enabled): ?>
            <!-- Module Disabled Notice -->
            <div class="bg-slate-50 dark:bg-brand-secondary border border-slate-100 dark:border-slate-800 rounded-3xl p-12 flex flex-col items-center text-center gap-4">
                <div class="w-16 h-16 rounded-2xl bg-slate-100 dark:bg-slate-800 flex items-center justify-center">
                    <i class="fa-solid fa-credit-card text-slate-400 text-2xl"></i>
                </div>
                <div>
                    <h3 class="font-display font-bold text-slate-800 dark:text-white text-sm">Virtual Cards Unavailable</h3>
                    <p class="text-xs text-slate-400 mt-1">The virtual card module is currently disabled by your administrator.</p>
                </div>
            </div>
            <?php elseif (empty($user_cards)): ?>
            <!-- No Cards Yet -->
            <div class="bg-white dark:bg-brand-secondary border border-slate-100 dark:border-slate-800 rounded-3xl p-12 flex flex-col items-center text-center gap-4 shadow-premium">
                <div class="relative">
                    <div class="w-24 h-16 rounded-2xl card-dark flex items-center justify-center opacity-60">
                        <i class="fa-solid fa-credit-card text-white/40 text-3xl"></i>
                    </div>
                    <div class="absolute -top-2 -right-2 w-7 h-7 rounded-full bg-brand-emerald flex items-center justify-center border-2 border-white dark:border-brand-secondary">
                        <i class="fa-solid fa-plus text-white text-[10px]"></i>
                    </div>
                </div>
                <div>
                    <h3 class="font-display font-bold text-slate-800 dark:text-white text-sm">No Virtual Cards Yet</h3>
                    <p class="text-xs text-slate-400 mt-1 max-w-xs">Issue your first virtual card to start making secure digital payments worldwide.</p>
                </div>
                <?php if ($can_issue_card && $kyc_ok): ?>
                <button id="btn-create-card-empty" class="bg-brand-emerald text-white px-6 py-2.5 rounded-xl text-xs font-semibold hover:bg-emerald-600 transition shadow-md glow-btn">
                    <i class="fa-solid fa-plus mr-1.5"></i> Issue My First Card
                    <?php if ($issue_fee > 0): ?>
                        <span class="ml-1 opacity-70">(Fee: $<?php echo number_format($issue_fee, 2); ?>)</span>
                    <?php endif; ?>
                </button>
                <?php endif; ?>
            </div>
            <?php else: ?>
            <!-- Cards Grid -->
            <div class="grid grid-cols-1 lg:grid-cols-2 xl:grid-cols-3 gap-6" id="cards-grid">
                <?php foreach ($user_cards as $idx => $card): ?>
                <div class="space-y-4 card-panel" data-card-id="<?php echo $card['id']; ?>">
                    <!-- Visual Card -->
                    <div class="relative">
                        <div class="w-full h-48 rounded-3xl <?php echo htmlspecialchars($card['card_skin'] ?? 'card-dark'); ?> shadow-2xl p-6 flex flex-col justify-between text-white relative overflow-hidden">
                            <?php if ($card['status'] === 'Frozen'): ?>
                            <div class="absolute inset-0 bg-slate-900/80 backdrop-blur-md rounded-3xl flex flex-col items-center justify-center gap-2 z-10">
                                <i class="fa-solid fa-snowflake text-3xl text-blue-400 animate-pulse"></i>
                                <span class="font-bold font-display text-xs tracking-wider uppercase text-slate-200">Frozen</span>
                            </div>
                            <?php endif; ?>

                            <div class="flex justify-between items-start">
                                <div>
                                    <p class="text-[8px] uppercase tracking-widest text-slate-400">Virtual <?php echo htmlspecialchars($card['card_type']); ?></p>
                                    <h3 class="font-display font-semibold text-xs tracking-wider mt-0.5"><?php echo htmlspecialchars($card['card_name']); ?></h3>
                                </div>
                                <span class="w-7 h-7 rounded-lg bg-white/10 flex items-center justify-center text-xs backdrop-blur-sm border border-white/10">
                                    <i class="fa-solid fa-layer-group text-brand-emerald text-[10px]"></i>
                                </span>
                            </div>
                            
                            <div class="space-y-3">
                                <div class="flex items-center gap-2">
                                    <span class="w-8 h-5 bg-amber-400/20 rounded border border-amber-400/20 flex items-center justify-center">
                                        <i class="fa-solid fa-sim-card text-amber-400 text-[10px]"></i>
                                    </span>
                                    <span class="card-num-display font-mono text-sm tracking-[0.18em]">
                                        ••••  ••••  ••••  <?php echo substr($card['card_number'], -4); ?>
                                    </span>
                                </div>
                                <div class="flex justify-between items-end">
                                    <div>
                                        <p class="text-[6px] uppercase tracking-widest text-slate-400">Expires</p>
                                        <p class="text-xs font-mono"><?php echo htmlspecialchars($card['card_expiry']); ?></p>
                                    </div>
                                    <div>
                                        <p class="text-[6px] uppercase tracking-widest text-slate-400">CVV</p>
                                        <p class="card-cvv-display text-xs font-mono">•••</p>
                                    </div>
                                    <div class="flex items-center gap-1">
                                        <span class="w-4 h-4 rounded-full <?php echo $card['card_type'] === 'Visa' ? 'bg-blue-500/80' : 'bg-red-500/80'; ?>"></span>
                                        <span class="w-4 h-4 rounded-full bg-amber-500/80 -ml-2"></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Card Controls -->
                    <div class="bg-white dark:bg-brand-secondary border border-slate-100 dark:border-slate-800 rounded-2xl p-4 space-y-3 shadow-sm">
                        <div class="flex justify-between items-center">
                            <div class="flex items-center gap-2">
                                <span class="text-xs font-bold text-slate-800 dark:text-white"><?php echo htmlspecialchars($card['card_name']); ?></span>
                                <?php if ($card['status'] === 'Active'): ?>
                                <span class="bg-emerald-50 dark:bg-emerald-500/10 text-brand-emerald text-[8px] font-bold px-1.5 py-0.5 rounded-full border border-emerald-200 dark:border-emerald-500/20">Active</span>
                                <?php elseif ($card['status'] === 'Frozen'): ?>
                                <span class="bg-blue-50 dark:bg-blue-500/10 text-blue-500 text-[8px] font-bold px-1.5 py-0.5 rounded-full border border-blue-200 dark:border-blue-500/20">Frozen</span>
                                <?php else: ?>
                                <span class="bg-slate-100 dark:bg-slate-800 text-slate-500 text-[8px] font-bold px-1.5 py-0.5 rounded-full">Inactive</span>
                                <?php endif; ?>
                            </div>
                            <button class="text-slate-400 hover:text-brand-emerald reveal-card-btn" data-card-id="<?php echo $card['id']; ?>" title="Reveal credentials">
                                <i class="fa-solid fa-eye text-xs"></i>
                            </button>
                        </div>

                        <div class="flex gap-2">
                            <?php if ($allow_freeze && $card['status'] === 'Active'): ?>
                            <button class="flex-1 bg-blue-50 dark:bg-blue-500/10 border border-blue-200 dark:border-blue-500/20 text-blue-500 hover:bg-blue-500 hover:text-white py-1.5 rounded-lg text-[10px] font-semibold transition card-action-btn"
                                    data-id="<?php echo $card['id']; ?>" data-action="freeze">
                                <i class="fa-solid fa-snowflake mr-1"></i> Freeze
                            </button>
                            <?php endif; ?>
                            <?php if ($allow_freeze && $card['status'] === 'Frozen'): ?>
                            <button class="flex-1 bg-emerald-50 dark:bg-emerald-500/10 border border-emerald-200 dark:border-emerald-500/20 text-brand-emerald hover:bg-brand-emerald hover:text-white py-1.5 rounded-lg text-[10px] font-semibold transition card-action-btn"
                                    data-id="<?php echo $card['id']; ?>" data-action="unfreeze">
                                <i class="fa-solid fa-check mr-1"></i> Unfreeze
                            </button>
                            <?php endif; ?>
                            <div class="flex-1 bg-slate-50 dark:bg-brand-deep border border-slate-100 dark:border-slate-800 rounded-lg px-2 py-1.5 flex items-center justify-between">
                                <span class="text-[9px] text-slate-400">Limit/mo.</span>
                                <span class="text-[10px] text-slate-800 dark:text-white font-bold font-mono">$<?php echo number_format($card['monthly_limit'], 0); ?></span>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </main>
        
        <!-- Mobile Navigation Menu -->
        <?php include '../includes/dashboard-mobile-nav.php'; ?>
    </div>
</div>

<!-- Credential Reveal Modal -->
<div id="reveal-credentials-modal" class="hidden fixed inset-0 z-50 bg-black/70 backdrop-blur-sm justify-center items-center p-4 modal-container">
    <div class="bg-white dark:bg-brand-secondary border border-slate-100 dark:border-slate-800 rounded-3xl w-full max-w-sm shadow-2xl overflow-hidden">

        <!-- Modal Header -->
        <div class="flex justify-between items-center px-6 pt-5 pb-3">
            <div>
                <h3 class="font-display font-bold text-sm text-slate-900 dark:text-white">Card Credentials</h3>
                <p class="text-[9px] text-slate-400 mt-0.5">Keep these details private. Do not share your CVV.</p>
            </div>
            <button class="w-8 h-8 rounded-lg hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-400 flex items-center justify-center modal-close-btn">
                <i class="fa-solid fa-xmark text-xs"></i>
            </button>
        </div>

        <!-- Card Visual Preview -->
        <div class="px-6 pb-4">
            <div id="reveal-card-visual" class="w-full h-40 rounded-2xl card-dark shadow-xl p-5 flex flex-col justify-between text-white relative overflow-hidden">
                <div class="flex justify-between items-start">
                    <div>
                        <p class="text-[7px] uppercase tracking-widest text-slate-400" id="reveal-card-type-label">Virtual Card</p>
                        <p class="font-semibold text-xs tracking-wider mt-0.5" id="reveal-card-name-label">—</p>
                    </div>
                    <span class="w-6 h-6 rounded-lg bg-white/10 flex items-center justify-center backdrop-blur-sm border border-white/10">
                        <i class="fa-solid fa-layer-group text-brand-emerald text-[9px]"></i>
                    </span>
                </div>
                <div class="space-y-2">
                    <div class="flex items-center gap-2">
                        <span class="w-7 h-4 bg-amber-400/20 rounded border border-amber-400/20 flex items-center justify-center">
                            <i class="fa-solid fa-sim-card text-amber-400 text-[9px]"></i>
                        </span>
                        <span id="reveal-card-number" class="font-mono text-xs sm:text-sm tracking-[0.18em]">•••• •••• •••• ••••</span>
                    </div>
                    <div class="flex justify-between items-end">
                        <div>
                            <p class="text-[6px] uppercase tracking-widest text-slate-400">Expires</p>
                            <p class="text-xs font-mono" id="reveal-card-expiry">MM/YY</p>
                        </div>
                        <div>
                            <p class="text-[6px] uppercase tracking-widest text-slate-400">CVV</p>
                            <p class="text-xs font-mono" id="reveal-card-cvv">•••</p>
                        </div>
                        <div class="flex items-center gap-1">
                            <span class="w-4 h-4 rounded-full bg-red-500/80"></span>
                            <span class="w-4 h-4 rounded-full bg-amber-500/80 -ml-2"></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Copy Buttons Grid -->
        <div class="grid grid-cols-3 gap-2 px-6 pb-5">
            <button id="copy-card-number-btn" class="flex flex-col items-center gap-1 bg-slate-50 dark:bg-brand-deep hover:bg-slate-100 dark:hover:bg-slate-800 border border-slate-100 dark:border-slate-800 rounded-xl p-3 transition group" title="Copy card number">
                <i class="fa-regular fa-copy text-slate-400 group-hover:text-brand-emerald text-sm transition"></i>
                <span class="text-[9px] text-slate-400 font-semibold">Card No.</span>
            </button>
            <button id="copy-card-cvv-btn" class="flex flex-col items-center gap-1 bg-slate-50 dark:bg-brand-deep hover:bg-slate-100 dark:hover:bg-slate-800 border border-slate-100 dark:border-slate-800 rounded-xl p-3 transition group" title="Copy CVV">
                <i class="fa-regular fa-copy text-slate-400 group-hover:text-brand-emerald text-sm transition"></i>
                <span class="text-[9px] text-slate-400 font-semibold">CVV</span>
            </button>
            <button id="copy-card-expiry-btn" class="flex flex-col items-center gap-1 bg-slate-50 dark:bg-brand-deep hover:bg-slate-100 dark:hover:bg-slate-800 border border-slate-100 dark:border-slate-800 rounded-xl p-3 transition group" title="Copy expiry">
                <i class="fa-regular fa-copy text-slate-400 group-hover:text-brand-emerald text-sm transition"></i>
                <span class="text-[9px] text-slate-400 font-semibold">Expiry</span>
            </button>
        </div>

        <!-- Security Notice -->
        <div class="bg-amber-50 dark:bg-amber-500/10 border-t border-amber-100 dark:border-amber-500/20 px-6 py-3 flex items-center gap-2">
            <i class="fa-solid fa-shield-halved text-amber-500 text-sm flex-shrink-0"></i>
            <p class="text-[9px] text-amber-700 dark:text-amber-400 leading-relaxed">
                Never share your CVV or full card number with anyone, including bank staff.
            </p>
        </div>
    </div>
</div>

<!-- Issue Card Modal -->
<div id="create-card-modal" class="hidden fixed inset-0 z-50 bg-black/60 backdrop-blur-sm justify-center items-center p-4 modal-container">
    <div class="bg-white dark:bg-brand-secondary border border-slate-100 dark:border-slate-800 rounded-3xl w-full max-w-sm p-6 shadow-2xl space-y-4">
        <div class="flex justify-between items-start">
            <div>
                <h3 class="font-display font-bold text-sm text-slate-900 dark:text-white">Issue Virtual Card</h3>
                <p class="text-[9px] text-slate-400 mt-0.5">Your new card will be instantly activated.</p>
            </div>
            <button class="w-8 h-8 rounded-lg hover:bg-slate-50 dark:hover:bg-slate-800 text-slate-400 flex items-center justify-center modal-close-btn">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        
        <?php if ($issue_fee > 0): ?>
        <div class="bg-amber-50 dark:bg-amber-500/10 border border-amber-200 dark:border-amber-500/20 rounded-xl p-3 flex items-center gap-2">
            <i class="fa-solid fa-circle-exclamation text-amber-500 text-sm"></i>
            <p class="text-[10px] text-amber-700 dark:text-amber-400 font-semibold">
                A one-time issue fee of <strong>$<?php echo number_format($issue_fee, 2); ?></strong> will be deducted from your balance.
            </p>
        </div>
        <?php endif; ?>
        
        <form id="issue-card-form" class="space-y-4">
            <input type="hidden" name="action" value="issue_card">
            
            <div>
                <label class="block text-xs text-slate-400 mb-1">Card Holder Name</label>
                <input type="text" name="card_name" required
                       value="<?php echo htmlspecialchars(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? '')); ?>"
                       class="bg-slate-50 dark:bg-brand-deep border border-slate-200 dark:border-slate-800 text-slate-800 dark:text-slate-200 rounded-lg px-3 py-2 text-xs focus:outline-none focus:ring-1 focus:ring-brand-emerald w-full">
            </div>
            <div>
                <label class="block text-xs text-slate-400 mb-1">Select Network</label>
                <select name="card_type" required class="bg-slate-50 dark:bg-brand-deep border border-slate-200 dark:border-slate-800 text-slate-800 dark:text-slate-200 rounded-lg px-3 py-2 text-xs focus:outline-none focus:ring-1 focus:ring-brand-emerald w-full">
                    <?php foreach ($networks as $net): ?>
                    <option value="<?php echo htmlspecialchars($net); ?>"><?php echo htmlspecialchars($net); ?> Network</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-xs text-slate-400 mb-1">Monthly Spending Limit ($)</label>
                <input type="number" name="monthly_limit" min="100" max="<?php echo $default_limit; ?>" step="100" value="<?php echo $default_limit; ?>"
                       class="bg-slate-50 dark:bg-brand-deep border border-slate-200 dark:border-slate-800 text-slate-800 dark:text-slate-200 rounded-lg px-3 py-2 text-xs focus:outline-none focus:ring-1 focus:ring-brand-emerald w-full font-mono">
                <p class="text-[9px] text-slate-400 mt-1">Maximum: $<?php echo number_format($default_limit, 0); ?> per month</p>
            </div>
            
            <button type="submit" id="issue-card-btn" class="w-full bg-brand-emerald hover:bg-emerald-600 text-white font-semibold py-2.5 rounded-xl text-xs shadow-md transition">
                <i class="fa-solid fa-credit-card mr-1.5"></i> Generate My Card
            </button>
        </form>
    </div>
</div>

<script>
$(document).ready(function() {
    // Open Issue Card modal
    $('#btn-create-card, #btn-create-card-empty').on('click', function() {
        $('#create-card-modal').removeClass('hidden').addClass('flex');
    });

    // Close modals
    $(document).on('click', '.modal-close-btn', function() {
        $(this).closest('[id$="-modal"]').addClass('hidden').removeClass('flex');
    });

    // Issue card form submit
    $('#issue-card-form').on('submit', function(e) {
        e.preventDefault();
        const btn = $('#issue-card-btn');
        btn.prop('disabled', true).html('<i class="fa-solid fa-spinner animate-spin mr-1"></i> Generating...');
        
        $.ajax({
            url: 'process_card.php',
            type: 'POST',
            data: $(this).serialize(),
            dataType: 'json',
            success: function(res) {
                btn.prop('disabled', false).html('<i class="fa-solid fa-credit-card mr-1.5"></i> Generate My Card');
                if (res.status === 'success') {
                    window.showToast('Card Issued!', res.message, 'success');
                    $('#create-card-modal').addClass('hidden').removeClass('flex');
                    setTimeout(() => location.reload(), 1500);
                } else {
                    window.showToast('Issue Failed', res.message, 'danger');
                }
            },
            error: function() {
                btn.prop('disabled', false).html('<i class="fa-solid fa-credit-card mr-1.5"></i> Generate My Card');
                window.showToast('Error', 'Unable to reach server.', 'danger');
            }
        });
    });

    // Freeze / Unfreeze card
    $(document).on('click', '.card-action-btn', function() {
        const btn = $(this);
        const id = btn.data('id');
        const action = btn.data('action');
        const originalHtml = btn.html();
        btn.prop('disabled', true).html('<i class="fa-solid fa-spinner animate-spin"></i>');
        
        $.ajax({
            url: 'process_card.php',
            type: 'POST',
            data: { action: action, card_id: id },
            dataType: 'json',
            success: function(res) {
                btn.prop('disabled', false).html(originalHtml);
                if (res.status === 'success') {
                    window.showToast('Card Updated', res.message, 'success');
                    setTimeout(() => location.reload(), 1200);
                } else {
                    window.showToast('Error', res.message, 'danger');
                }
            },
            error: function() {
                btn.prop('disabled', false).html(originalHtml);
                window.showToast('Error', 'Failed to update card.', 'danger');
            }
        });
    });

    // Reveal card credentials — AJAX fetch into modal
    $(document).on('click', '.reveal-card-btn', function() {
        const btn = $(this);
        const cardId = btn.data('card-id');

        // Show loading state on button
        const origHtml = btn.html();
        btn.prop('disabled', true).html('<i class="fa-solid fa-spinner animate-spin text-xs"></i>');

        $.ajax({
            url: 'process_card.php',
            type: 'POST',
            data: { action: 'get_credentials', card_id: cardId },
            dataType: 'json',
            success: function(res) {
                btn.prop('disabled', false).html(origHtml);

                if (res.status !== 'success') {
                    window.showToast('Error', res.message, 'danger');
                    return;
                }

                // Populate modal card visual
                const skins = ['card-dark','card-gold','card-emerald','card-purple','card-ocean'];
                $('#reveal-card-visual').removeClass(skins.join(' ')).addClass(res.card_skin || 'card-dark');
                $('#reveal-card-type-label').text('Virtual ' + res.card_type);
                $('#reveal-card-name-label').text(res.card_name);
                $('#reveal-card-number').text(res.card_number);
                $('#reveal-card-expiry').text(res.card_expiry);
                $('#reveal-card-cvv').text(res.card_cvv);

                // Store raw values for copy buttons
                $('#copy-card-number-btn').data('copy', res.card_number.replace(/\s/g, ''));
                $('#copy-card-cvv-btn').data('copy', res.card_cvv);
                $('#copy-card-expiry-btn').data('copy', res.card_expiry);

                // Open modal
                $('#reveal-credentials-modal').removeClass('hidden').addClass('flex');
                window.showToast('Credentials Loaded', 'Your card details are displayed below. Keep them safe.', 'warning');
            },
            error: function() {
                btn.prop('disabled', false).html(origHtml);
                window.showToast('Error', 'Could not fetch card credentials. Please try again.', 'danger');
            }
        });
    });

    // Copy to clipboard helper
    function copyToClipboard(text, label) {
        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(text).then(function() {
                window.showToast('Copied!', label + ' copied to clipboard.', 'success');
            });
        } else {
            // Fallback for HTTP
            const el = document.createElement('textarea');
            el.value = text;
            document.body.appendChild(el);
            el.select();
            document.execCommand('copy');
            document.body.removeChild(el);
            window.showToast('Copied!', label + ' copied to clipboard.', 'success');
        }
    }

    $('#copy-card-number-btn').on('click', function() {
        copyToClipboard($(this).data('copy'), 'Card number');
    });
    $('#copy-card-cvv-btn').on('click', function() {
        copyToClipboard($(this).data('copy'), 'CVV');
    });
    $('#copy-card-expiry-btn').on('click', function() {
        copyToClipboard($(this).data('copy'), 'Expiry date');
    });
});
</script>

<script src="../assets/js/app.js"></script>
</body>
</html>
