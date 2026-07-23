<?php
require_once '../includes/admin_auth_check.php';
$page_title = "Withdrawal Management | ApexBank Console";
$path_prefix = "../";
include '../includes/head.php';


// Filter
$filter = $_GET['status'] ?? 'Pending';
$valid_filters = ['Pending','Approved','Rejected','all'];
if (!in_array($filter, $valid_filters)) $filter = 'Pending';

// Counts per status
$counts = [];
foreach (['Pending','Approved','Rejected'] as $s) {
    $counts[$s] = (int)$pdo->query("SELECT COUNT(*) FROM withdrawals WHERE status='$s'")->fetchColumn();
}
$counts['all'] = (int)$pdo->query("SELECT COUNT(*) FROM withdrawals")->fetchColumn();

// Statistics
$pending_vol  = (float)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM withdrawals WHERE status='Pending'")->fetchColumn();
$monthly_vol  = (float)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM withdrawals WHERE status='Approved' AND MONTH(created_at)=MONTH(CURDATE()) AND YEAR(created_at)=YEAR(CURDATE())")->fetchColumn();
$total_outflow = (float)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM withdrawals WHERE status='Approved'")->fetchColumn();

// Fetch withdrawals
$where = $filter !== 'all' ? "WHERE w.status = " . $pdo->quote($filter) : "";
$withdrawals = $pdo->query("
    SELECT w.*,
           CONCAT(u.first_name,' ',u.last_name) AS user_name,
           u.email AS user_email, u.account_number, u.balance AS user_balance,
           m.name AS method_name, m.logo AS method_logo
    FROM withdrawals w
    JOIN users u ON u.id = w.user_id
    JOIN withdrawal_methods m ON m.id = w.method_id
    $where
    ORDER BY w.created_at DESC
    LIMIT 100
")->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="flex min-h-screen bg-[#070A11]">
    <?php include '../includes/admin-sidebar.php'; ?>
    <div class="flex-grow lg:pl-64 flex flex-col min-h-screen bg-[#070A11]">
        <?php include '../includes/admin-header.php'; ?>

        <main class="flex-grow p-4 lg:p-8 space-y-6 page-fade-in">

            <!-- Header -->
            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3">
                <div>
                    <h1 class="font-display font-extrabold text-xl sm:text-2xl text-white flex items-center gap-2">
                        <i class="fa-solid fa-money-bill-transfer text-brand-emerald text-lg"></i> Withdrawal Management
                    </h1>
                    <p class="text-xs text-slate-500 mt-0.5">Process pending user cashout requests and verify destination parameters.</p>
                </div>
                <a href="withdrawal-methods.php" class="flex items-center gap-2 bg-[#0E1626] border border-slate-800 hover:border-brand-emerald text-slate-300 hover:text-white px-4 py-2 rounded-xl text-xs font-semibold transition">
                    <i class="fa-solid fa-wallet text-brand-emerald"></i> Withdrawal Methods
                </a>
            </div>

            <!-- Stats -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="bg-[#0E1626] border border-amber-500/20 rounded-2xl p-4 shadow-premium">
                    <p class="text-[9px] text-amber-400 uppercase tracking-widest font-semibold">Pending Cashouts</p>
                    <p class="text-2xl font-bold font-display text-amber-400 mt-1"><?php echo $counts['Pending']; ?></p>
                    <p class="text-[10px] text-slate-550 mt-0.5">$<?php echo number_format($pending_vol, 2); ?> in queue</p>
                </div>
                <div class="bg-[#0E1626] border border-brand-emerald/20 rounded-2xl p-4 shadow-premium">
                    <p class="text-[9px] text-brand-emerald uppercase tracking-widest font-semibold">Approved Cashouts</p>
                    <p class="text-2xl font-bold font-display text-brand-emerald mt-1"><?php echo $counts['Approved']; ?></p>
                    <p class="text-[10px] text-slate-550 mt-0.5">Released funds</p>
                </div>
                <div class="bg-[#0E1626] border border-red-500/20 rounded-2xl p-4 shadow-premium">
                    <p class="text-[9px] text-red-400 uppercase tracking-widest font-semibold">Rejected Cashouts</p>
                    <p class="text-2xl font-bold font-display text-red-400 mt-1"><?php echo $counts['Rejected']; ?></p>
                    <p class="text-[10px] text-slate-550 mt-0.5">Refunded to wallets</p>
                </div>
            </div>

            <!-- Outflow Banner -->
            <div class="bg-gradient-to-r from-red-500/10 via-transparent to-brand-emerald/10 border border-slate-900 rounded-2xl p-5 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 shadow-premium">
                <div>
                    <p class="text-[10px] text-slate-500 uppercase tracking-widest font-semibold">Monthly Outflow Volume</p>
                    <p class="text-3xl font-bold font-display font-mono text-white mt-1">$<?php echo number_format($monthly_vol, 2); ?></p>
                    <p class="text-[10px] text-slate-500"><?php echo date('F Y'); ?> · Approved cashouts only</p>
                </div>
                <div class="text-right hidden sm:block">
                    <p class="text-[10px] text-slate-500 uppercase tracking-wider">All-Time Total Outflow</p>
                    <p class="text-lg font-bold font-mono text-brand-emerald">$<?php echo number_format($total_outflow, 2); ?></p>
                </div>
            </div>

            <!-- Tabs -->
            <div class="flex flex-wrap gap-2">
                <?php
                $tab_cfg = [
                    'Pending'  => ['Pending Review', 'amber'],
                    'Approved' => ['Approved',       'emerald'],
                    'Rejected' => ['Rejected',       'red'],
                    'all'      => ['All Withdrawals', 'slate'],
                ];
                $color_active = [
                    'amber'   => 'bg-amber-500 text-white border-amber-500',
                    'emerald' => 'bg-brand-emerald text-white border-brand-emerald',
                    'red'     => 'bg-red-500 text-white border-red-500',
                    'slate'   => 'bg-slate-600 text-white border-slate-600',
                ];
                $color_idle = [
                    'amber'   => 'bg-amber-500/10 text-amber-400 border-amber-500/20 hover:border-amber-400',
                    'emerald' => 'bg-emerald-500/10 text-brand-emerald border-emerald-500/20 hover:border-brand-emerald',
                    'red'     => 'bg-red-500/10 text-red-400 border-red-500/20 hover:border-red-400',
                    'slate'   => 'bg-slate-800/50 text-slate-400 border-slate-800 hover:border-slate-600',
                ];
                foreach ($tab_cfg as $key => [$label, $color]):
                    $active = $filter === $key;
                    $cls    = $active ? $color_active[$color] : $color_idle[$color];
                ?>
                <a href="?status=<?php echo $key; ?>" class="flex items-center gap-1.5 px-3 py-1.5 rounded-xl border text-[10px] font-semibold transition <?php echo $cls; ?>">
                    <?php echo $label; ?>
                    <span class="<?php echo $active ? 'bg-white/20' : 'bg-current/10'; ?> px-1.5 py-0.5 rounded-full text-[9px]"><?php echo $counts[$key]; ?></span>
                </a>
                <?php endforeach; ?>
            </div>

            <!-- Table -->
            <div class="bg-[#0E1626] border border-slate-900 rounded-3xl shadow-premium overflow-hidden">
                <?php if (empty($withdrawals)): ?>
                <div class="text-center py-24">
                    <i class="fa-solid fa-inbox text-5xl text-slate-800 mb-4 block"></i>
                    <p class="text-sm font-semibold text-slate-500 font-display">No <?php echo $filter === 'all' ? '' : strtolower($filter); ?> withdrawals found</p>
                    <p class="text-xs text-slate-600 mt-1">There are no transactions matching the filter criteria.</p>
                </div>
                <?php else: ?>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="text-[10px] text-slate-500 uppercase tracking-wider bg-[#0c1220] border-b border-slate-900">
                                <th class="px-5 py-3.5 font-semibold">Transaction</th>
                                <th class="px-5 py-3.5 font-semibold">User</th>
                                <th class="px-5 py-3.5 font-semibold">Method</th>
                                <th class="px-5 py-3.5 font-semibold font-mono">Amount</th>
                                <th class="px-5 py-3.5 font-semibold font-mono">Payout Net</th>
                                <th class="px-5 py-3.5 font-semibold">Date</th>
                                <th class="px-5 py-3.5 font-semibold">Status</th>
                                <th class="px-5 py-3.5 font-semibold text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-900/60">
                            <?php
                            $status_badge = [
                                'Pending'  => 'bg-amber-500/10 text-amber-400',
                                'Approved' => 'bg-emerald-500/10 text-brand-emerald',
                                'Rejected' => 'bg-red-500/10 text-red-400',
                            ];
                            foreach ($withdrawals as $wth):
                                $badge = $status_badge[$wth['status']] ?? 'bg-slate-800 text-slate-400';
                                $initial = strtoupper(substr($wth['user_name'], 0, 1));
                            ?>
                            <tr class="hover:bg-[#111B2E]/30 transition duration-150 withdrawal-row" data-id="<?php echo $wth['id']; ?>">
                                <td class="px-5 py-4">
                                    <p class="font-mono font-semibold text-white text-[10px]"><?php echo htmlspecialchars($wth['trx_id']); ?></p>
                                    <p class="text-[9px] text-slate-650 mt-0.5">Manual payout</p>
                                </td>
                                <td class="px-5 py-4">
                                    <div class="flex items-center gap-2.5">
                                        <div class="w-8 h-8 rounded-full bg-gradient-to-tr from-brand-emerald to-brand-blue flex items-center justify-center text-white font-bold text-xs flex-shrink-0">
                                            <?php echo $initial; ?>
                                        </div>
                                        <div>
                                            <p class="font-bold text-white leading-tight"><?php echo htmlspecialchars($wth['user_name']); ?></p>
                                            <p class="text-[9px] text-slate-500"><?php echo htmlspecialchars($wth['user_email']); ?></p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-5 py-4">
                                    <p class="font-semibold text-slate-200"><?php echo htmlspecialchars($wth['method_name']); ?></p>
                                    <p class="text-[9px] text-slate-600 font-mono"><?php echo htmlspecialchars($wth['currency']); ?></p>
                                </td>
                                <td class="px-5 py-4 font-mono font-bold text-white">
                                    $<?php echo number_format($wth['amount'], 2); ?>
                                    <?php if ($wth['charge'] > 0): ?>
                                    <br><span class="text-[9px] text-red-450 font-normal">-$<?php echo number_format($wth['charge'], 2); ?> fee</span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-5 py-4 font-mono font-bold text-red-400">
                                    <?php echo $wth['symbol']; ?><?php echo number_format($wth['final_amount'], 2); ?>
                                </td>
                                <td class="px-5 py-4 text-slate-500">
                                    <p><?php echo date('M d, Y', strtotime($wth['created_at'])); ?></p>
                                    <p class="text-[9px] text-slate-600"><?php echo date('H:i', strtotime($wth['created_at'])); ?></p>
                                </td>
                                <td class="px-5 py-4">
                                    <span class="<?php echo $badge; ?> text-[9px] font-bold px-2 py-0.5 rounded-full"><?php echo $wth['status']; ?></span>
                                </td>
                                <td class="px-5 py-4 text-right">
                                    <button class="btn-view-withdrawal text-[10px] font-semibold bg-[#070A11] border border-slate-800 text-slate-350 hover:text-white hover:border-slate-600 px-2.5 py-1.5 rounded-lg transition"
                                        data-id="<?php echo $wth['id']; ?>">
                                        <i class="fa-solid fa-eye mr-1"></i>Details
                                    </button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>

        </main>
    </div>
</div>

<!-- ════════════════════════════════
     MODAL: Withdrawal Detail
     ════════════════════════════════ -->
<div id="modal-withdrawal" class="fixed inset-0 z-50 hidden bg-black/60 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-[#0E1626] border border-slate-800 rounded-3xl w-full max-w-lg shadow-2xl flex flex-col max-h-[90vh]">
        <div class="flex items-center justify-between px-6 py-4 border-b border-slate-900 flex-shrink-0">
            <h3 class="font-display font-bold text-white text-sm flex items-center gap-2">
                <i class="fa-solid fa-receipt text-brand-emerald"></i> Withdrawal Request Detail
            </h3>
            <button id="close-withdrawal-modal" class="text-slate-400 hover:text-white"><i class="fa-solid fa-xmark text-lg"></i></button>
        </div>
        <div id="withdrawal-detail-body" class="overflow-y-auto p-6 space-y-4 flex-grow"></div>
        <div id="withdrawal-modal-actions" class="px-6 pb-6 flex gap-3 hidden flex-shrink-0">
            <button id="modal-approve-btn" class="flex-1 bg-brand-emerald hover:bg-emerald-600 text-white font-semibold py-2.5 rounded-xl text-xs transition">
                <i class="fa-solid fa-check mr-1"></i> Approve & Release Payout
            </button>
            <button id="modal-reject-btn" class="flex-1 bg-red-500/20 hover:bg-red-500 text-red-400 hover:text-white font-semibold py-2.5 rounded-xl text-xs transition">
                <i class="fa-solid fa-xmark mr-1"></i> Reject & Refund Wallet
            </button>
        </div>
    </div>
</div>

<!-- ════════════════════════════════
     MODAL: Admin Confirmation Dialog
     ════════════════════════════════ -->
<div id="modal-action" class="fixed inset-0 z-[60] hidden bg-black/70 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-[#0E1626] border border-slate-800 rounded-3xl w-full max-w-sm shadow-2xl p-6 space-y-4">
        <h3 id="action-title" class="font-bold text-white text-sm"></h3>
        <input type="hidden" id="action-id">
        <input type="hidden" id="action-type">
        <div>
            <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Admin Note / Reason (shown to user)</label>
            <textarea id="action-feedback" rows="3" class="w-full bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none focus:border-brand-emerald resize-none" placeholder="Provide note or processing details…"></textarea>
        </div>
        <div class="flex gap-3">
            <button id="confirm-action-btn" class="flex-1 font-semibold py-2.5 rounded-xl text-xs transition text-white">Confirm</button>
            <button id="cancel-action-btn" class="flex-1 bg-slate-850 hover:bg-slate-800 text-slate-300 font-semibold py-2.5 rounded-xl text-xs transition">Cancel</button>
        </div>
    </div>
</div>

<script>
const WITHDRAWALS = <?php echo json_encode($withdrawals); ?>;

const STATUS_BADGE = {
    Pending:  'bg-amber-500/10 text-amber-400',
    Approved: 'bg-emerald-500/10 text-brand-emerald',
    Rejected: 'bg-red-500/10 text-red-400',
};

$(document).ready(function() {

    // ── View Detail ────────────────────────────────────────────────
    $(document).on('click', '.btn-view-withdrawal', function() {
        const id  = parseInt($(this).data('id'));
        const wth = WITHDRAWALS.find(w => w.id == id);
        if (!wth) return;

        let ud = {};
        try { ud = wth.user_data ? JSON.parse(wth.user_data) : {}; } catch(e) { ud = {}; }

        let userFieldsRows = Object.entries(ud).map(([k, v]) => {
            const label = (typeof v === 'object' && v !== null && v.label) ? v.label : k.replace(/_/g, ' ');
            const displayVal = (typeof v === 'object' && v !== null) ? v.value : v;
            
            if (displayVal && displayVal.startsWith && (displayVal.startsWith('assets/') || displayVal.includes('/uploads/'))) {
                return `<div class="flex flex-col py-1.5 border-b border-slate-900/50">
                    <span class="text-slate-500 text-[10px] capitalize">${label}</span>
                    <a href="../${displayVal}" target="_blank" class="text-brand-emerald font-semibold text-xs mt-1 hover:underline flex items-center gap-1"><i class="fa-solid fa-file-arrow-down"></i> View Uploaded File</a>
                </div>`;
            }
            return `<div class="flex justify-between py-1 border-b border-slate-900/40">
                <span class="text-slate-500 capitalize text-[10px]">${label}</span>
                <span class="text-white font-semibold text-[11px] font-mono">${displayVal}</span>
            </div>`;
        }).join('');

        const scBadge = STATUS_BADGE[wth.status] || 'bg-slate-800 text-slate-400';
        const feedback = wth.admin_feedback
            ? `<div class="bg-amber-500/5 border border-amber-500/20 rounded-xl p-3 text-xs text-amber-300 italic">"${wth.admin_feedback}"</div>`
            : '';

        $('#withdrawal-detail-body').html(`
            <div class="flex items-center gap-3">
                <div class="w-12 h-12 rounded-full bg-gradient-to-tr from-brand-emerald to-brand-blue flex items-center justify-center text-white font-bold text-xl flex-shrink-0">
                    ${wth.user_name.charAt(0)}
                </div>
                <div class="flex-grow">
                    <p class="font-bold text-white text-sm">${wth.user_name}</p>
                    <p class="text-xs text-slate-500">${wth.user_email}</p>
                    <p class="text-[10px] text-slate-650 font-mono">Acc: ${wth.account_number} · Wallet Balance: $${parseFloat(wth.user_balance).toFixed(2)}</p>
                </div>
                <span class="${scBadge} text-[9px] font-bold px-2 py-0.5 rounded-full">${wth.status}</span>
            </div>

            <div class="grid grid-cols-2 gap-3 pt-2">
                <div class="bg-[#070A11] rounded-xl p-3 border border-slate-900/40">
                    <p class="text-[9px] text-slate-600 uppercase font-semibold">Trx ID</p>
                    <p class="text-[10px] font-mono text-white font-bold mt-0.5 break-all">${wth.trx_id}</p>
                </div>
                <div class="bg-[#070A11] rounded-xl p-3 border border-slate-900/40">
                    <p class="text-[9px] text-slate-600 uppercase font-semibold">Method</p>
                    <p class="text-xs text-white font-bold mt-0.5">${wth.method_name}</p>
                </div>
                <div class="bg-[#070A11] rounded-xl p-3 border border-slate-900/40">
                    <p class="text-[9px] text-slate-600 uppercase font-semibold">Requested Gross</p>
                    <p class="text-sm font-mono text-white font-bold mt-0.5">$${parseFloat(wth.amount).toFixed(2)}</p>
                </div>
                <div class="bg-[#070A11] rounded-xl p-3 border border-slate-900/40">
                    <p class="text-[9px] text-slate-600 uppercase font-semibold">Charge Fee</p>
                    <p class="text-sm font-mono text-red-400 font-bold mt-0.5">-$${parseFloat(wth.charge).toFixed(2)}</p>
                </div>
                <div class="col-span-2 bg-red-500/10 border border-red-500/20 rounded-xl p-3">
                    <p class="text-[9px] text-red-400 uppercase font-semibold">Payout (Destination Currency)</p>
                    <p class="text-xl font-mono text-red-400 font-bold mt-0.5">${wth.symbol}${parseFloat(wth.final_amount).toFixed(2)} ${wth.currency}</p>
                </div>
            </div>

            ${userFieldsRows ? `<div class="bg-[#070A11] rounded-xl p-3 space-y-1.5 border border-slate-900/60">${userFieldsRows}</div>` : ''}
            
            ${wth.note ? `<div class="bg-[#070A11] p-3 rounded-xl border border-slate-900/40 text-[10px]"><span class="text-slate-600 block mb-0.5">User Note</span><span class="text-slate-350">${wth.note}</span></div>` : ''}
            
            <p class="text-[10px] text-slate-600 text-right">Requested: ${wth.created_at}</p>
            ${feedback}
        `);

        if (wth.status === 'Pending') {
            $('#withdrawal-modal-actions').removeClass('hidden').addClass('flex');
            $('#modal-approve-btn').data('id', wth.id);
            $('#modal-reject-btn').data('id', wth.id);
        } else {
            $('#withdrawal-modal-actions').addClass('hidden').removeClass('flex');
        }
        $('#modal-withdrawal').removeClass('hidden');
    });

    $('#close-withdrawal-modal').on('click', () => $('#modal-withdrawal').addClass('hidden'));
    $('#modal-withdrawal').on('click', function(e) { if($(e.target).is(this)) $(this).addClass('hidden'); });

    // ── Actions modal triggers ────────────────────────────────────
    function openAction(id, type) {
        $('#action-id').val(id);
        $('#action-type').val(type);
        $('#action-feedback').val('');
        if (type === 'approve') {
            $('#action-title').html('<i class="fa-solid fa-check text-brand-emerald mr-1"></i> Approve Payout');
            $('#confirm-action-btn').attr('class','flex-1 bg-brand-emerald hover:bg-emerald-600 text-white font-semibold py-2.5 rounded-xl text-xs transition');
        } else {
            $('#action-title').html('<i class="fa-solid fa-xmark text-red-400 mr-1"></i> Reject & Refund');
            $('#confirm-action-btn').attr('class','flex-1 bg-red-500 hover:bg-red-600 text-white font-semibold py-2.5 rounded-xl text-xs transition');
        }
        $('#modal-action').removeClass('hidden');
    }

    $('#modal-approve-btn').on('click', function() { openAction($(this).data('id'), 'approve'); });
    $('#modal-reject-btn').on('click',  function() { openAction($(this).data('id'), 'reject'); });
    $('#cancel-action-btn').on('click', () => $('#modal-action').addClass('hidden'));

    // ── Confirm action submit ──────────────────────────────────────
    $('#confirm-action-btn').on('click', function() {
        const id       = $('#action-id').val();
        const type     = $('#action-type').val();
        const feedback = $('#action-feedback').val();
        const act      = type === 'approve' ? 'approve_withdrawal' : 'reject_withdrawal';
        const $btn     = $(this).prop('disabled', true).text('Processing…');

        $.post('save_withdrawal.php', { action: act, id, feedback }, function(res) {
            if (res.success) {
                window.showToast(
                    type === 'approve' ? 'Withdrawal Approved' : 'Withdrawal Rejected',
                    res.message,
                    type === 'approve' ? 'success' : 'warning'
                );
                $('#modal-action').addClass('hidden');
                $('#modal-withdrawal').addClass('hidden');
                setTimeout(() => location.reload(), 1500);
            } else {
                window.showToast('Error', res.message, 'error');
            }
            $btn.prop('disabled', false).text('Confirm');
        }, 'json');
    });

});
</script>
<script src="../assets/js/app.js"></script>
</body>
</html>
