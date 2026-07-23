<?php
require_once '../includes/admin_auth_check.php';
$status_filter = $_GET['status'] ?? 'all';
$label = match($status_filter) {
    'Active'   => 'Active',
    'Inactive' => 'Inactive',
    default    => 'All',
};
$page_title = "$label Virtual Cards | ApexBank Console";
$path_prefix = "../";
include '../includes/head.php';

if (!isset($pdo) || $pdo === null) {
    die("Database connection error");
}

// Fetch cards based on status filter
try {
    if (in_array($status_filter, ['Active', 'Inactive', 'Frozen'])) {
        $stmt = $pdo->prepare(
            "SELECT c.*, u.first_name, u.last_name, u.email, u.avatar, u.account_number
             FROM virtual_cards c
             JOIN users u ON c.user_id = u.id
             WHERE c.status = ?
             ORDER BY c.id DESC"
        );
        $stmt->execute([$status_filter]);
    } else {
        $stmt = $pdo->prepare(
            "SELECT c.*, u.first_name, u.last_name, u.email, u.avatar, u.account_number
             FROM virtual_cards c
             JOIN users u ON c.user_id = u.id
             ORDER BY c.id DESC"
        );
        $stmt->execute();
    }
    $cards = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $cards = [];
}

// Stats
try {
    $total     = $pdo->query("SELECT COUNT(*) FROM virtual_cards")->fetchColumn();
    $active    = $pdo->query("SELECT COUNT(*) FROM virtual_cards WHERE status = 'Active'")->fetchColumn();
    $inactive  = $pdo->query("SELECT COUNT(*) FROM virtual_cards WHERE status = 'Inactive'")->fetchColumn();
    $frozen    = $pdo->query("SELECT COUNT(*) FROM virtual_cards WHERE status = 'Frozen'")->fetchColumn();
} catch (PDOException $e) {
    $total = $active = $inactive = $frozen = 0;
}
?>

<div class="flex min-h-screen bg-[#070A11]">
    <?php include '../includes/admin-sidebar.php'; ?>

    <div class="flex-grow lg:pl-64 flex flex-col min-h-screen text-slate-350 bg-[#070A11]">
        <?php include '../includes/admin-header.php'; ?>

        <main class="flex-grow p-4 lg:p-8 space-y-6 page-fade-in bg-[#070A11]">

            <!-- Page Header -->
            <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-4">
                <div>
                    <h1 class="font-display font-extrabold text-xl sm:text-2xl text-white"><?php echo $label; ?> Virtual Cards</h1>
                    <p class="text-xs text-slate-500">Review, toggle, and manage all issued digital cards across the platform.</p>
                </div>
            </div>

            <!-- Stats Row -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                <?php
                $stats = [
                    ['label' => 'Total Issued',    'value' => $total,    'color' => 'text-white',         'bg' => 'bg-[#0E1626]', 'icon' => 'fa-credit-card'],
                    ['label' => 'Active Cards',    'value' => $active,   'color' => 'text-brand-emerald', 'bg' => 'bg-[#0E1626]', 'icon' => 'fa-circle-check'],
                    ['label' => 'Inactive Cards',  'value' => $inactive, 'color' => 'text-slate-400',     'bg' => 'bg-[#0E1626]', 'icon' => 'fa-circle-xmark'],
                    ['label' => 'Frozen Cards',    'value' => $frozen,   'color' => 'text-blue-400',      'bg' => 'bg-[#0E1626]', 'icon' => 'fa-snowflake'],
                ];
                foreach ($stats as $s): ?>
                <div class="<?php echo $s['bg']; ?> border border-slate-900 rounded-2xl p-4 flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-slate-900 flex items-center justify-center flex-shrink-0">
                        <i class="fa-solid <?php echo $s['icon']; ?> <?php echo $s['color']; ?> text-sm"></i>
                    </div>
                    <div>
                        <p class="text-[10px] text-slate-500 uppercase font-semibold"><?php echo $s['label']; ?></p>
                        <p class="font-display font-extrabold text-lg <?php echo $s['color']; ?>"><?php echo number_format($s['value']); ?></p>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Cards Table -->
            <div class="bg-[#0E1626] border border-slate-900 rounded-3xl shadow-premium overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="text-[10px] text-slate-500 uppercase tracking-wider bg-[#0c1220] border-b border-slate-900">
                                <th class="px-6 py-3.5 font-semibold">Cardholder</th>
                                <th class="px-6 py-3.5 font-semibold">Card UID / Type</th>
                                <th class="px-6 py-3.5 font-semibold">Card Number</th>
                                <th class="px-6 py-3.5 font-semibold font-mono">Expiry</th>
                                <th class="px-6 py-3.5 font-semibold font-mono">Monthly Limit</th>
                                <th class="px-6 py-3.5 font-semibold">Status</th>
                                <th class="px-6 py-3.5 font-semibold text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-900/60" id="cards-tbody">
                            <?php if (empty($cards)): ?>
                                <tr>
                                    <td colspan="7" class="px-6 py-12 text-center">
                                        <div class="flex flex-col items-center gap-3">
                                            <div class="w-14 h-14 rounded-2xl bg-slate-900 flex items-center justify-center">
                                                <i class="fa-solid fa-credit-card text-slate-600 text-2xl"></i>
                                            </div>
                                            <p class="text-slate-500 text-sm font-semibold">No virtual cards found</p>
                                            <p class="text-slate-600 text-xs">Cards issued by users will appear here.</p>
                                        </div>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($cards as $card): ?>
                                    <tr class="hover:bg-[#111B2E]/30 transition duration-150 card-row" id="card-row-<?php echo $card['id']; ?>">
                                        <!-- Cardholder -->
                                        <td class="px-6 py-4">
                                            <div class="flex items-center gap-3">
                                                <?php if ($card['avatar']): ?>
                                                    <img src="<?php echo $path_prefix . 'assets/uploads/' . htmlspecialchars($card['avatar']); ?>" class="w-8 h-8 rounded-full object-cover flex-shrink-0" alt="Avatar">
                                                <?php else: ?>
                                                    <div class="w-8 h-8 rounded-full bg-brand-emerald/10 border border-brand-emerald/20 text-brand-emerald flex items-center justify-center font-bold text-xs uppercase flex-shrink-0">
                                                        <?php echo substr($card['first_name'], 0, 1) . substr($card['last_name'], 0, 1); ?>
                                                    </div>
                                                <?php endif; ?>
                                                <div>
                                                    <p class="font-bold text-white"><?php echo htmlspecialchars($card['first_name'] . ' ' . $card['last_name']); ?></p>
                                                    <p class="text-[9px] text-slate-500"><?php echo htmlspecialchars($card['email']); ?></p>
                                                </div>
                                            </div>
                                        </td>
                                        <!-- Card UID / Type -->
                                        <td class="px-6 py-4">
                                            <p class="font-semibold text-slate-300"><?php echo htmlspecialchars($card['card_name']); ?></p>
                                            <div class="flex items-center gap-1.5 mt-0.5">
                                                <p class="text-[9px] text-slate-500 font-mono"><?php echo htmlspecialchars($card['card_uid']); ?></p>
                                                <span class="text-[8px] px-1.5 py-0.5 rounded font-bold uppercase <?php echo $card['card_type'] === 'Visa' ? 'bg-blue-500/10 text-brand-blue' : 'bg-red-500/10 text-red-400'; ?>">
                                                    <?php echo htmlspecialchars($card['card_type']); ?>
                                                </span>
                                            </div>
                                        </td>
                                        <!-- Card Number (masked) -->
                                        <td class="px-6 py-4 font-mono text-slate-300">
                                            ••••&nbsp;&nbsp;••••&nbsp;&nbsp;••••&nbsp;&nbsp;<?php echo substr($card['card_number'], -4); ?>
                                        </td>
                                        <!-- Expiry -->
                                        <td class="px-6 py-4 font-mono text-slate-400">
                                            <?php echo htmlspecialchars($card['card_expiry']); ?>
                                        </td>
                                        <!-- Monthly Limit -->
                                        <td class="px-6 py-4 font-mono font-bold text-white">
                                            $<?php echo number_format($card['monthly_limit'], 2); ?>
                                        </td>
                                        <!-- Status -->
                                        <td class="px-6 py-4">
                                            <?php if ($card['status'] === 'Active'): ?>
                                                <span class="bg-emerald-500/10 text-brand-emerald text-[9px] font-bold px-2 py-0.5 rounded-full border border-emerald-500/20">Active</span>
                                            <?php elseif ($card['status'] === 'Frozen'): ?>
                                                <span class="bg-blue-500/10 text-blue-400 text-[9px] font-bold px-2 py-0.5 rounded-full border border-blue-500/20">Frozen</span>
                                            <?php else: ?>
                                                <span class="bg-slate-800 text-slate-400 text-[9px] font-bold px-2 py-0.5 rounded-full border border-slate-700">Inactive</span>
                                            <?php endif; ?>
                                        </td>
                                        <!-- Actions -->
                                        <td class="px-6 py-4 text-right space-x-1.5 whitespace-nowrap">
                                            <button type="button"
                                                    class="bg-slate-800 hover:bg-slate-700 text-slate-300 hover:text-white px-2.5 py-1 rounded-lg text-[10px] font-semibold transition view-card-btn"
                                                    data-id="<?php echo $card['id']; ?>">
                                                Details
                                            </button>
                                            <?php if ($card['status'] !== 'Active'): ?>
                                            <button type="button"
                                                    class="bg-brand-emerald hover:bg-emerald-600 text-white px-2.5 py-1 rounded-lg text-[10px] font-semibold transition toggle-card-btn"
                                                    data-id="<?php echo $card['id']; ?>"
                                                    data-action="activate">
                                                Activate
                                            </button>
                                            <?php endif; ?>
                                            <?php if ($card['status'] === 'Active'): ?>
                                            <button type="button"
                                                    class="bg-red-500/15 hover:bg-red-500 text-red-400 hover:text-white px-2.5 py-1 rounded-lg text-[10px] font-semibold transition toggle-card-btn"
                                                    data-id="<?php echo $card['id']; ?>"
                                                    data-action="deactivate">
                                                Deactivate
                                            </button>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>
</div>

<!-- Card Details Modal -->
<div id="card-details-modal" class="hidden fixed inset-0 z-50 bg-black/80 backdrop-blur-sm justify-center items-center p-4 modal-container text-slate-355">
    <div class="bg-[#0E1626] border border-slate-800 rounded-3xl w-full max-w-lg p-6 shadow-2xl space-y-5">
        <div class="flex justify-between items-start">
            <div>
                <h3 class="font-display font-bold text-sm text-white">Virtual Card Details</h3>
                <p class="text-[9px] text-slate-500 font-mono mt-0.5" id="details-card-uid">ID: VC-XXXXXX</p>
            </div>
            <button class="w-8 h-8 rounded-lg hover:bg-slate-800 text-slate-400 flex items-center justify-center modal-close-btn">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <!-- Visual Card Preview -->
        <div class="flex justify-center py-4 bg-[#070A11] rounded-2xl border border-slate-900">
            <div id="modal-card-preview" class="w-72 h-44 rounded-2xl card-dark shadow-2xl p-5 flex flex-col justify-between text-white relative overflow-hidden">
                <div class="flex justify-between items-start">
                    <div>
                        <p class="text-[8px] uppercase tracking-widest text-slate-400">Virtual Card</p>
                        <h3 class="font-semibold text-xs tracking-wider mt-0.5" id="modal-card-name">—</h3>
                    </div>
                    <span class="w-7 h-7 rounded-lg bg-white/10 flex items-center justify-center text-xs backdrop-blur-sm border border-white/10">
                        <i class="fa-solid fa-layer-group text-brand-emerald text-[10px]"></i>
                    </span>
                </div>
                <div class="space-y-2">
                    <div class="flex items-center gap-2">
                        <span class="w-8 h-5 bg-amber-400/20 rounded border border-amber-400/20 flex items-center justify-center">
                            <i class="fa-solid fa-sim-card text-amber-400 text-[10px]"></i>
                        </span>
                        <span id="modal-card-number" class="font-mono text-sm tracking-[0.18em]">•••• •••• •••• ••••</span>
                    </div>
                    <div class="flex justify-between items-end">
                        <div>
                            <p class="text-[6px] uppercase tracking-widest text-slate-400">Expires</p>
                            <p class="text-xs font-mono" id="modal-card-expiry">MM/YY</p>
                        </div>
                        <div>
                            <p class="text-[6px] uppercase tracking-widest text-slate-400">CVV</p>
                            <p class="text-xs font-mono" id="modal-card-cvv">•••</p>
                        </div>
                        <div class="flex items-center gap-1">
                            <span class="w-4 h-4 rounded-full bg-red-500/80"></span>
                            <span class="w-4 h-4 rounded-full bg-amber-500/80 -ml-2"></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Info Grid -->
        <div class="grid grid-cols-2 gap-3">
            <div class="bg-[#070A11] p-3 rounded-2xl border border-slate-900">
                <p class="text-[9px] text-slate-500 uppercase font-semibold">Cardholder</p>
                <p class="text-xs text-white font-bold mt-1" id="modal-user-name">—</p>
                <p class="text-[9px] text-slate-400 font-mono" id="modal-user-acct">—</p>
            </div>
            <div class="bg-[#070A11] p-3 rounded-2xl border border-slate-900">
                <p class="text-[9px] text-slate-500 uppercase font-semibold">Card Info</p>
                <p class="text-xs font-bold mt-1" id="modal-card-type-label">—</p>
                <p class="text-[9px] text-slate-400" id="modal-card-status-label">—</p>
            </div>
            <div class="bg-[#070A11] p-3 rounded-2xl border border-slate-900">
                <p class="text-[9px] text-slate-500 uppercase font-semibold">Monthly Limit</p>
                <p class="text-xs text-brand-emerald font-bold font-mono mt-1" id="modal-card-limit">—</p>
            </div>
            <div class="bg-[#070A11] p-3 rounded-2xl border border-slate-900">
                <p class="text-[9px] text-slate-500 uppercase font-semibold">Issue Date</p>
                <p class="text-xs text-slate-300 font-mono mt-1" id="modal-card-issued">—</p>
            </div>
        </div>

        <!-- Reveal Credentials Toggle -->
        <div class="flex items-center justify-between bg-[#070A11] border border-slate-900 rounded-2xl p-3">
            <div>
                <p class="text-xs text-white font-bold">Reveal Full Credentials</p>
                <p class="text-[9px] text-slate-500">Show full card number and CVV for support purposes.</p>
            </div>
            <button id="modal-reveal-btn" class="text-brand-emerald text-sm">
                <i class="fa-solid fa-eye"></i>
            </button>
        </div>

        <button class="w-full bg-[#0c1220] border border-slate-800 text-slate-350 hover:text-white font-semibold py-2 rounded-xl text-xs transition modal-close-btn">
            Close Panel
        </button>
    </div>
</div>

<script>
$(document).ready(function() {

    // View Card Details
    $(document).on('click', '.view-card-btn', function() {
        const id = $(this).data('id');
        $('#card-details-modal').removeClass('hidden').addClass('flex');

        $.ajax({
            url: 'save_card.php',
            type: 'GET',
            data: { action: 'get_card', id: id },
            dataType: 'json',
            success: function(res) {
                if (res.status !== 'success') {
                    window.showToast('Error', res.message, 'danger');
                    return;
                }
                const c = res.card;
                $('#details-card-uid').text('ID: ' + c.card_uid);
                $('#modal-card-name').text(c.card_name);
                $('#modal-card-number').text('•••• •••• •••• ' + c.card_number.slice(-4));
                $('#modal-card-expiry').text(c.card_expiry);
                $('#modal-card-cvv').text('•••');
                $('#modal-user-name').text(c.user_name);
                $('#modal-user-acct').text('Acct: ' + c.account_number);
                $('#modal-card-type-label').text(c.card_type).removeClass('text-brand-blue text-red-400').addClass(c.card_type === 'Visa' ? 'text-brand-blue' : 'text-red-400');
                $('#modal-card-status-label').text('Status: ' + c.status).removeClass('text-brand-emerald text-blue-400 text-slate-400').addClass(c.status === 'Active' ? 'text-brand-emerald' : c.status === 'Frozen' ? 'text-blue-400' : 'text-slate-400');
                $('#modal-card-limit').text('$' + parseFloat(c.monthly_limit).toLocaleString('en-US', {minimumFractionDigits:2}));
                $('#modal-card-issued').text(new Date(c.created_at).toLocaleDateString('en-US', {month:'short', day:'numeric', year:'numeric'}));

                // Apply card skin
                const skins = ['card-dark','card-gold','card-emerald','card-purple','card-ocean'];
                $('#modal-card-preview').removeClass(skins.join(' ')).addClass(c.card_skin || 'card-dark');

                // Store full creds for reveal
                $('#modal-reveal-btn').data('number', c.card_number).data('cvv', c.card_cvv).data('revealed', false);
                $('#modal-reveal-btn').html('<i class="fa-solid fa-eye"></i>');
            },
            error: function() {
                window.showToast('Error', 'Failed to retrieve card details.', 'danger');
            }
        });
    });

    // Reveal credentials toggle
    $(document).on('click', '#modal-reveal-btn', function() {
        const btn = $(this);
        const revealed = btn.data('revealed');
        if (!revealed) {
            $('#modal-card-number').text(btn.data('number').replace(/(\d{4})/g, '$1 ').trim());
            $('#modal-card-cvv').text(btn.data('cvv'));
            btn.data('revealed', true).html('<i class="fa-solid fa-eye-slash"></i>');
            window.showToast('Credentials Revealed', 'Sensitive card data is now visible on screen.', 'warning');
        } else {
            const num = btn.data('number');
            $('#modal-card-number').text('•••• •••• •••• ' + num.slice(-4));
            $('#modal-card-cvv').text('•••');
            btn.data('revealed', false).html('<i class="fa-solid fa-eye"></i>');
        }
    });

    // Toggle Card Status
    $(document).on('click', '.toggle-card-btn', function() {
        const btn = $(this);
        const id = btn.data('id');
        const action = btn.data('action');
        const label = action === 'activate' ? 'activate' : 'deactivate';

        if (!confirm('Are you sure you want to ' + label + ' this card?')) return;

        const originalHtml = btn.html();
        btn.prop('disabled', true).html('<i class="fa-solid fa-spinner animate-spin"></i>');

        $.ajax({
            url: 'save_card.php',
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
                window.showToast('Error', 'Communication failure.', 'danger');
            }
        });
    });

    // Close Modals
    $(document).on('click', '.modal-close-btn', function() {
        $(this).closest('.modal-container').addClass('hidden').removeClass('flex');
    });
});
</script>

<script src="../assets/js/app.js"></script>
</body>
</html>
