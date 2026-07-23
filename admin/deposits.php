<?php
require_once '../includes/admin_auth_check.php';
$page_title = "Deposit Management | ApexBank Console";
$path_prefix = "../";
include '../includes/head.php';


// Filter
$filter       = $_GET['status'] ?? 'Pending';
$valid_filters = ['Pending','Approved','Successful','Rejected','all'];
if (!in_array($filter, $valid_filters)) $filter = 'Pending';

// Counts per status
$counts = [];
foreach (['Pending','Approved','Successful','Rejected'] as $s) {
    $counts[$s] = (int)$pdo->query("SELECT COUNT(*) FROM deposits WHERE status='$s'")->fetchColumn();
}
$counts['all'] = (int)$pdo->query("SELECT COUNT(*) FROM deposits")->fetchColumn();

// Statistics
$pending_vol  = (float)$pdo->query("SELECT COALESCE(SUM(amount),0)      FROM deposits WHERE status='Pending'")->fetchColumn();
$monthly_vol  = (float)$pdo->query("SELECT COALESCE(SUM(final_amount),0) FROM deposits WHERE status IN('Approved','Successful') AND MONTH(created_at)=MONTH(CURDATE()) AND YEAR(created_at)=YEAR(CURDATE())")->fetchColumn();
$total_credit = (float)$pdo->query("SELECT COALESCE(SUM(final_amount),0) FROM deposits WHERE status IN('Approved','Successful')")->fetchColumn();

// Fetch deposits
$where = $filter !== 'all' ? "WHERE d.status = " . $pdo->quote($filter) : "";
$deposits = $pdo->query("
    SELECT d.*,
           CONCAT(u.first_name,' ',u.last_name) AS user_name,
           u.email AS user_email, u.account_number,
           g.name AS gateway_name, g.slug AS gateway_slug, g.type AS gateway_type
    FROM deposits d
    JOIN users u ON u.id = d.user_id
    JOIN payment_gateways g ON g.id = d.gateway_id
    $where
    ORDER BY d.created_at DESC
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
                        <i class="fa-solid fa-vault text-brand-emerald text-lg"></i> Deposit Management
                    </h1>
                    <p class="text-xs text-slate-500 mt-0.5">Review, approve, and reject user deposit requests across all channels.</p>
                </div>
                <a href="gateways.php" class="flex items-center gap-2 bg-[#0E1626] border border-slate-800 hover:border-brand-emerald text-slate-300 hover:text-white px-4 py-2 rounded-xl text-xs font-semibold transition">
                    <i class="fa-solid fa-credit-card text-brand-emerald"></i> Payment Gateways
                </a>
            </div>

            <!-- Stats -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-[#0E1626] border border-amber-500/20 rounded-2xl p-4 shadow-premium">
                    <p class="text-[9px] text-amber-400 uppercase tracking-widest font-semibold">Pending</p>
                    <p class="text-2xl font-bold font-display text-amber-400 mt-1"><?php echo $counts['Pending']; ?></p>
                    <p class="text-[10px] text-slate-500 mt-0.5">$<?php echo number_format($pending_vol,2); ?> queued</p>
                </div>
                <div class="bg-[#0E1626] border border-brand-emerald/20 rounded-2xl p-4 shadow-premium">
                    <p class="text-[9px] text-brand-emerald uppercase tracking-widest font-semibold">Approved</p>
                    <p class="text-2xl font-bold font-display text-brand-emerald mt-1"><?php echo $counts['Approved']; ?></p>
                    <p class="text-[10px] text-slate-500 mt-0.5">Manual verifications</p>
                </div>
                <div class="bg-[#0E1626] border border-blue-500/20 rounded-2xl p-4 shadow-premium">
                    <p class="text-[9px] text-blue-400 uppercase tracking-widest font-semibold">Successful</p>
                    <p class="text-2xl font-bold font-display text-blue-400 mt-1"><?php echo $counts['Successful']; ?></p>
                    <p class="text-[10px] text-slate-500 mt-0.5">Auto-cleared</p>
                </div>
                <div class="bg-[#0E1626] border border-red-500/20 rounded-2xl p-4 shadow-premium">
                    <p class="text-[9px] text-red-400 uppercase tracking-widest font-semibold">Rejected</p>
                    <p class="text-2xl font-bold font-display text-red-400 mt-1"><?php echo $counts['Rejected']; ?></p>
                    <p class="text-[10px] text-slate-500 mt-0.5">Failed / denied</p>
                </div>
            </div>

            <!-- Monthly volume banner -->
            <div class="bg-gradient-to-r from-brand-emerald/10 via-transparent to-brand-blue/10 border border-brand-emerald/20 rounded-2xl p-5 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3">
                <div>
                    <p class="text-[10px] text-slate-500 uppercase tracking-widest font-semibold">Monthly Credited Volume</p>
                    <p class="text-3xl font-bold font-display font-mono text-white mt-1">$<?php echo number_format($monthly_vol,2); ?></p>
                    <p class="text-[10px] text-slate-500"><?php echo date('F Y'); ?> · Approved + Successful only</p>
                </div>
                <div class="text-right hidden sm:block">
                    <p class="text-[10px] text-slate-500 uppercase tracking-wider">All-Time Total Credit</p>
                    <p class="text-lg font-bold font-mono text-brand-emerald">$<?php echo number_format($total_credit,2); ?></p>
                </div>
            </div>

            <!-- Status Filter Tabs -->
            <div class="flex flex-wrap gap-2">
                <?php
                $tab_cfg = [
                    'Pending'    => ['Pending Review', 'amber'],
                    'Approved'   => ['Approved',       'emerald'],
                    'Successful' => ['Successful',     'blue'],
                    'Rejected'   => ['Rejected',       'red'],
                    'all'        => ['All Deposits',   'slate'],
                ];
                $color_active = [
                    'amber'   => 'bg-amber-500 text-white border-amber-500',
                    'emerald' => 'bg-brand-emerald text-white border-brand-emerald',
                    'blue'    => 'bg-blue-500 text-white border-blue-500',
                    'red'     => 'bg-red-500 text-white border-red-500',
                    'slate'   => 'bg-slate-600 text-white border-slate-600',
                ];
                $color_idle = [
                    'amber'   => 'bg-amber-500/10 text-amber-400 border-amber-500/20 hover:border-amber-400',
                    'emerald' => 'bg-emerald-500/10 text-brand-emerald border-emerald-500/20 hover:border-brand-emerald',
                    'blue'    => 'bg-blue-500/10 text-blue-400 border-blue-500/20 hover:border-blue-400',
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

            <!-- Deposits Table -->
            <div class="bg-[#0E1626] border border-slate-900 rounded-3xl shadow-premium overflow-hidden">
                <?php if (empty($deposits)): ?>
                <div class="text-center py-24">
                    <i class="fa-solid fa-inbox text-5xl text-slate-800 mb-4 block"></i>
                    <p class="text-sm font-semibold text-slate-500">No <?php echo $filter === 'all' ? '' : strtolower($filter); ?> deposits found</p>
                    <p class="text-xs text-slate-600 mt-1">Nothing to display for the selected filter.</p>
                </div>
                <?php else: ?>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="text-[10px] text-slate-500 uppercase tracking-wider bg-[#0c1220] border-b border-slate-900">
                                <th class="px-5 py-3.5 font-semibold">Transaction</th>
                                <th class="px-5 py-3.5 font-semibold">Depositor</th>
                                <th class="px-5 py-3.5 font-semibold">Gateway</th>
                                <th class="px-5 py-3.5 font-semibold font-mono">Amount</th>
                                <th class="px-5 py-3.5 font-semibold font-mono">Net Credit</th>
                                <th class="px-5 py-3.5 font-semibold">Date</th>
                                <th class="px-5 py-3.5 font-semibold">Status</th>
                                <th class="px-5 py-3.5 font-semibold text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-900/60">
                            <?php
                            $status_badge = [
                                'Pending'    => 'bg-amber-500/10 text-amber-400',
                                'Approved'   => 'bg-emerald-500/10 text-brand-emerald',
                                'Successful' => 'bg-blue-500/10 text-blue-400',
                                'Rejected'   => 'bg-red-500/10 text-red-400',
                            ];
                            foreach ($deposits as $dep):
                                $badge   = $status_badge[$dep['status']] ?? 'bg-slate-800 text-slate-400';
                                $initial = strtoupper(substr($dep['user_name'], 0, 1));
                                $gd      = json_decode($dep['gateway_data'] ?? '{}', true);
                                $ud      = json_decode($dep['user_data']    ?? '{}', true);
                                $ref     = $gd['charge_id'] ?? $ud['ref_number'] ?? $ud['check_number'] ?? null;
                            ?>
                            <tr class="hover:bg-[#111B2E]/30 transition duration-150 deposit-row" data-id="<?php echo $dep['id']; ?>">
                                <td class="px-5 py-4">
                                    <p class="font-mono font-semibold text-white text-[10px]"><?php echo htmlspecialchars($dep['trx_id']); ?></p>
                                    <p class="text-[9px] text-slate-600 mt-0.5 capitalize"><?php echo $dep['gateway_type']; ?></p>
                                    <?php if ($ref): ?><p class="text-[9px] text-slate-600 font-mono truncate max-w-[120px]"><?php echo htmlspecialchars($ref); ?></p><?php endif; ?>
                                </td>
                                <td class="px-5 py-4">
                                    <div class="flex items-center gap-2.5">
                                        <div class="w-8 h-8 rounded-full bg-gradient-to-tr from-brand-emerald to-brand-blue flex items-center justify-center text-white font-bold text-xs flex-shrink-0">
                                            <?php echo $initial; ?>
                                        </div>
                                        <div>
                                            <p class="font-bold text-white leading-tight"><?php echo htmlspecialchars($dep['user_name']); ?></p>
                                            <p class="text-[9px] text-slate-500"><?php echo htmlspecialchars($dep['user_email']); ?></p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-5 py-4">
                                    <p class="font-semibold text-slate-200"><?php echo htmlspecialchars($dep['gateway_name']); ?></p>
                                    <p class="text-[9px] text-slate-600"><?php echo $dep['currency']; ?></p>
                                </td>
                                <td class="px-5 py-4 font-mono font-bold text-white">
                                    <?php echo $dep['symbol']; ?><?php echo number_format($dep['amount'],2); ?>
                                    <?php if ($dep['charge'] > 0): ?>
                                    <br><span class="text-[9px] text-red-400 font-normal">-<?php echo $dep['symbol']; ?><?php echo number_format($dep['charge'],2); ?> fee</span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-5 py-4 font-mono font-bold text-brand-emerald">
                                    <?php echo $dep['symbol']; ?><?php echo number_format($dep['final_amount'],2); ?>
                                </td>
                                <td class="px-5 py-4 text-slate-500">
                                    <p><?php echo date('M d, Y', strtotime($dep['created_at'])); ?></p>
                                    <p class="text-[9px] text-slate-600"><?php echo date('H:i', strtotime($dep['created_at'])); ?></p>
                                </td>
                                <td class="px-5 py-4">
                                    <span class="<?php echo $badge; ?> text-[9px] font-bold px-2 py-0.5 rounded-full"><?php echo $dep['status']; ?></span>
                                </td>
                                <td class="px-5 py-4 text-right">
                                    <button class="btn-view-deposit text-[10px] font-semibold bg-[#070A11] border border-slate-800 text-slate-300 hover:text-white hover:border-slate-600 px-2.5 py-1.5 rounded-lg transition"
                                        data-id="<?php echo $dep['id']; ?>">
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
     MODAL: Deposit Detail
════════════════════════════════ -->
<div id="modal-deposit" class="fixed inset-0 z-50 hidden bg-black/60 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-[#0E1626] border border-slate-800 rounded-3xl w-full max-w-lg shadow-2xl flex flex-col max-h-[90vh]">
        <div class="flex items-center justify-between px-6 py-4 border-b border-slate-900 flex-shrink-0">
            <h3 class="font-display font-bold text-white text-sm flex items-center gap-2">
                <i class="fa-solid fa-receipt text-brand-emerald"></i> Deposit Detail
            </h3>
            <button id="close-deposit-modal" class="text-slate-400 hover:text-white"><i class="fa-solid fa-xmark text-lg"></i></button>
        </div>
        <div id="deposit-detail-body" class="overflow-y-auto p-6 space-y-4 flex-grow"></div>
        <div id="deposit-modal-actions" class="px-6 pb-6 flex gap-3 hidden flex-shrink-0">
            <button id="modal-approve-btn" class="flex-1 bg-brand-emerald hover:bg-emerald-600 text-white font-semibold py-2.5 rounded-xl text-xs transition">
                <i class="fa-solid fa-check mr-1"></i> Approve & Credit Wallet
            </button>
            <button id="modal-reject-btn" class="flex-1 bg-red-500/20 hover:bg-red-500 text-red-400 hover:text-white font-semibold py-2.5 rounded-xl text-xs transition">
                <i class="fa-solid fa-xmark mr-1"></i> Reject
            </button>
        </div>
    </div>
</div>

<!-- ════════════════════════════════
     MODAL: Admin Feedback
════════════════════════════════ -->
<div id="modal-action" class="fixed inset-0 z-[60] hidden bg-black/70 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-[#0E1626] border border-slate-800 rounded-3xl w-full max-w-sm shadow-2xl p-6 space-y-4">
        <h3 id="action-title" class="font-bold text-white text-sm"></h3>
        <input type="hidden" id="action-id">
        <input type="hidden" id="action-type">
        <div>
            <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Admin Note / Reason (optional)</label>
            <textarea id="action-feedback" rows="3" class="w-full bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none focus:border-brand-emerald resize-none" placeholder="Add a note or reason…"></textarea>
        </div>
        <div class="flex gap-3">
            <button id="confirm-action-btn" class="flex-1 font-semibold py-2.5 rounded-xl text-xs transition text-white">Confirm</button>
            <button id="cancel-action-btn" class="flex-1 bg-slate-800 hover:bg-slate-700 text-slate-300 font-semibold py-2.5 rounded-xl text-xs transition">Cancel</button>
        </div>
    </div>
</div>

<script>
const DEPOSITS = <?php echo json_encode($deposits); ?>;

const STATUS_BADGE = {
    Pending:    'bg-amber-500/10 text-amber-400',
    Approved:   'bg-emerald-500/10 text-brand-emerald',
    Successful: 'bg-blue-500/10 text-blue-400',
    Rejected:   'bg-red-500/10 text-red-400',
};

$(document).ready(function() {

    // ── View Deposit Detail ───────────────────────────────────────
    $(document).on('click', '.btn-view-deposit', function() {
        const id  = parseInt($(this).data('id'));
        const dep = DEPOSITS.find(d => d.id == id);
        if (!dep) return;

        const gd  = dep.gateway_data  ? JSON.parse(dep.gateway_data)  : {};
        const ud  = dep.user_data     ? JSON.parse(dep.user_data)     : {};
        const all = {...gd, ...ud};

        let refRows = Object.entries(all).map(([k,v]) =>
            `<div class="flex justify-between py-1">
                <span class="text-slate-500 capitalize">${k.replace(/_/g,' ')}</span>
                <span class="text-white font-mono font-semibold text-[10px]">${v}</span>
            </div>`
        ).join('');

        const sc = STATUS_BADGE[dep.status] || 'bg-slate-800 text-slate-400';
        const feedbackBlock = dep.admin_feedback
            ? `<div class="bg-amber-500/5 border border-amber-500/20 rounded-xl p-3 text-xs text-amber-300 italic">"${dep.admin_feedback}"</div>`
            : '';

        $('#deposit-detail-body').html(`
            <div class="flex items-center gap-3">
                <div class="w-12 h-12 rounded-full bg-gradient-to-tr from-brand-emerald to-brand-blue flex items-center justify-center text-white font-bold text-xl flex-shrink-0">
                    ${dep.user_name.charAt(0)}
                </div>
                <div class="flex-1">
                    <p class="font-bold text-white">${dep.user_name}</p>
                    <p class="text-xs text-slate-500">${dep.user_email}</p>
                    <p class="text-[10px] text-slate-600 font-mono">Acc: ${dep.account_number}</p>
                </div>
                <span class="${sc} text-[9px] font-bold px-2 py-0.5 rounded-full">${dep.status}</span>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div class="bg-[#070A11] rounded-xl p-3">
                    <p class="text-[9px] text-slate-500 uppercase">Trx ID</p>
                    <p class="text-[10px] font-mono text-white font-bold mt-0.5 break-all">${dep.trx_id}</p>
                </div>
                <div class="bg-[#070A11] rounded-xl p-3">
                    <p class="text-[9px] text-slate-500 uppercase">Gateway</p>
                    <p class="text-xs text-white font-bold mt-0.5">${dep.gateway_name}</p>
                    <p class="text-[9px] text-slate-600 capitalize">${dep.gateway_type}</p>
                </div>
                <div class="bg-[#070A11] rounded-xl p-3">
                    <p class="text-[9px] text-slate-500 uppercase">Gross Amount</p>
                    <p class="text-sm font-mono text-white font-bold mt-0.5">${dep.symbol}${parseFloat(dep.amount).toFixed(2)} ${dep.currency}</p>
                </div>
                <div class="bg-[#070A11] rounded-xl p-3">
                    <p class="text-[9px] text-slate-500 uppercase">Fee / Charge</p>
                    <p class="text-sm font-mono text-red-400 font-bold mt-0.5">-${dep.symbol}${parseFloat(dep.charge).toFixed(2)}</p>
                </div>
                <div class="col-span-2 bg-brand-emerald/10 border border-brand-emerald/20 rounded-xl p-3">
                    <p class="text-[9px] text-brand-emerald uppercase">Net Credit to Wallet</p>
                    <p class="text-xl font-mono text-brand-emerald font-bold mt-0.5">${dep.symbol}${parseFloat(dep.final_amount).toFixed(2)} ${dep.currency}</p>
                </div>
            </div>

            ${refRows ? `<div class="bg-[#070A11] rounded-xl p-3 space-y-1 text-[10px] border border-slate-900">${refRows}</div>` : ''}
            <p class="text-[10px] text-slate-600 text-right">Initiated: ${dep.created_at}</p>
            ${feedbackBlock}
        `);

        if (dep.status === 'Pending') {
            $('#deposit-modal-actions').removeClass('hidden').addClass('flex');
            $('#modal-approve-btn').data('id', dep.id);
            $('#modal-reject-btn').data('id', dep.id);
        } else {
            $('#deposit-modal-actions').addClass('hidden').removeClass('flex');
        }
        $('#modal-deposit').removeClass('hidden');
    });

    $('#close-deposit-modal').on('click', () => $('#modal-deposit').addClass('hidden'));
    $('#modal-deposit').on('click', function(e) { if($(e.target).is(this)) $(this).addClass('hidden'); });

    // ── Open action confirmation ──────────────────────────────────
    function openAction(id, type) {
        $('#action-id').val(id);
        $('#action-type').val(type);
        $('#action-feedback').val('');
        if (type === 'approve') {
            $('#action-title').html('<i class="fa-solid fa-check text-brand-emerald mr-1"></i> Approve Deposit');
            $('#confirm-action-btn').attr('class','flex-1 bg-brand-emerald hover:bg-emerald-600 text-white font-semibold py-2.5 rounded-xl text-xs transition');
        } else {
            $('#action-title').html('<i class="fa-solid fa-xmark text-red-400 mr-1"></i> Reject Deposit');
            $('#confirm-action-btn').attr('class','flex-1 bg-red-500 hover:bg-red-600 text-white font-semibold py-2.5 rounded-xl text-xs transition');
        }
        $('#modal-action').removeClass('hidden');
    }

    $('#modal-approve-btn').on('click', function() { openAction($(this).data('id'), 'approve'); });
    $('#modal-reject-btn').on('click',  function() { openAction($(this).data('id'), 'reject'); });
    $('#cancel-action-btn').on('click', () => $('#modal-action').addClass('hidden'));

    // ── Confirm ───────────────────────────────────────────────────
    $('#confirm-action-btn').on('click', function() {
        const id       = $('#action-id').val();
        const type     = $('#action-type').val();
        const feedback = $('#action-feedback').val();
        const act      = type === 'approve' ? 'approve_deposit' : 'reject_deposit';
        const $btn     = $(this).prop('disabled', true).text('Processing…');

        $.post('save_deposit.php', { action: act, id, feedback }, function(res) {
            if (res.success) {
                window.showToast(
                    type === 'approve' ? 'Deposit Approved' : 'Deposit Rejected',
                    res.message,
                    type === 'approve' ? 'success' : 'warning'
                );
                $('#modal-action').addClass('hidden');
                $('#modal-deposit').addClass('hidden');
                // Update table row visually without full reload
                const sc = STATUS_BADGE[res.new_status];
                const $row = $(`.deposit-row[data-id="${id}"]`);
                $row.find('td:nth-child(7)').html(`<span class="${sc} text-[9px] font-bold px-2 py-0.5 rounded-full">${res.new_status}</span>`);
                // Refresh after brief delay to update counts
                setTimeout(() => location.reload(), 1800);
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
