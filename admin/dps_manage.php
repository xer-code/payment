<?php
require_once '../includes/admin_auth_check.php';
$status_filter = $_GET['status'] ?? 'Running';
$page_title = ucfirst($status_filter) . " Deposit Pensions | ApexBank Console";
$path_prefix = "../";
include '../includes/head.php';

if (!isset($pdo) || $pdo === null) {
    die("Database connection error");
}

// Fetch DPS records based on status filter
try {
    if (in_array($status_filter, ['Running', 'Late', 'Matured', 'Closed'])) {
        $query = "SELECT d.*, u.first_name, u.last_name, u.email, u.avatar, p.name as plan_name, p.installment_interval 
                  FROM user_dps d 
                  JOIN users u ON d.user_id = u.id 
                  JOIN dps_plans p ON d.plan_id = p.id 
                  WHERE d.status = ? 
                  ORDER BY d.id DESC";
        $stmt = $pdo->prepare($query);
        $stmt->execute([$status_filter]);
    } else {
        // all
        $query = "SELECT d.*, u.first_name, u.last_name, u.email, u.avatar, p.name as plan_name, p.installment_interval 
                  FROM user_dps d 
                  JOIN users u ON d.user_id = u.id 
                  JOIN dps_plans p ON d.plan_id = p.id 
                  ORDER BY d.id DESC";
        $stmt = $pdo->prepare($query);
        $stmt->execute();
    }
    $dps_records = $stmt->fetchAll();
} catch (PDOException $e) {
    $dps_records = [];
}
?>

<div class="flex min-h-screen bg-[#070A11]">
    <!-- Admin Sidebar -->
    <?php include '../includes/admin-sidebar.php'; ?>
    
    <!-- Content Area -->
    <div class="flex-grow lg:pl-64 flex flex-col min-h-screen text-slate-350 bg-[#070A11]">
        <!-- Admin Header -->
        <?php include '../includes/admin-header.php'; ?>
        
        <!-- Page Body -->
        <main class="flex-grow p-4 lg:p-8 space-y-6 page-fade-in bg-[#070A11]">
            <div class="flex justify-between items-center">
                <div>
                    <h1 class="font-display font-extrabold text-xl sm:text-2xl text-white"><?php echo htmlspecialchars($status_filter === 'all' ? 'All' : $status_filter); ?> DPS Registry</h1>
                    <p class="text-xs text-slate-500">Monitor periodic user savings schedules, calculate delayed payment penalties, and execute manual debits.</p>
                </div>
            </div>

            <!-- DPS Logs Table -->
            <div class="bg-[#0E1626] border border-slate-900 rounded-3xl shadow-premium overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="text-[10px] text-slate-550 uppercase tracking-wider bg-[#0c1220] border-b border-slate-900">
                                <th class="px-6 py-3.5 font-semibold">User Customer</th>
                                <th class="px-6 py-3.5 font-semibold">DPS UID / Plan</th>
                                <th class="px-6 py-3.5 font-semibold font-mono">Installment</th>
                                <th class="px-6 py-3.5 font-semibold text-center">Progress</th>
                                <th class="px-6 py-3.5 font-semibold">Next Installment</th>
                                <th class="px-6 py-3.5 font-semibold font-mono">Saved Balance</th>
                                <th class="px-6 py-3.5 font-semibold">Status</th>
                                <th class="px-6 py-3.5 font-semibold text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-900/60" id="dps-tbody">
                            <?php if (empty($dps_records)): ?>
                                <tr>
                                    <td colspan="8" class="px-6 py-8 text-center text-slate-500">No DPS savings accounts match the selected queue criteria.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($dps_records as $row): 
                                    $is_running = ($row['status'] === 'Running' || $row['status'] === 'Late');
                                    $is_due = ($is_running && (strtotime($row['next_installment_date']) <= time() || $row['status'] === 'Late'));
                                    $saved_bal = floatval($row['given_installments']) * floatval($row['per_installment']);
                                    
                                    // Calculate delay charge if any
                                    $delay_charge = 0.00;
                                    $is_delayed_past_limit = false;
                                    if ($is_running) {
                                        $next_date_ts = strtotime($row['next_installment_date']);
                                        $limit_ts = $next_date_ts + (intval($row['delay_charge_days']) * 86400);
                                        if (time() >= $limit_ts) {
                                            $is_delayed_past_limit = true;
                                            $delay_charge = floatval($row['delay_fixed_charge']) + (floatval($row['per_installment']) * floatval($row['delay_percent_charge']) / 100);
                                        }
                                    }
                                ?>
                                    <tr class="hover:bg-[#111B2E]/30 transition duration-150 dps-row" id="dps-row-<?php echo $row['id']; ?>">
                                        <!-- User details -->
                                        <td class="px-6 py-4 flex items-center gap-3">
                                            <?php if ($row['avatar']): ?>
                                                <img src="<?php echo $path_prefix . 'assets/uploads/' . htmlspecialchars($row['avatar']); ?>" class="w-8 h-8 rounded-full object-cover" alt="User">
                                            <?php else: ?>
                                                <div class="w-8 h-8 rounded-full bg-brand-blue/10 border border-brand-blue/20 text-brand-blue flex items-center justify-center font-bold text-xs uppercase">
                                                    <?php echo substr($row['first_name'], 0, 1) . substr($row['last_name'], 0, 1); ?>
                                                </div>
                                            <?php endif; ?>
                                            <div>
                                                <p class="font-bold text-white"><?php echo htmlspecialchars($row['first_name'] . ' ' . $row['last_name']); ?></p>
                                                <p class="text-[9px] text-slate-500"><?php echo htmlspecialchars($row['email']); ?></p>
                                            </div>
                                        </td>
                                        <!-- Plan details -->
                                        <td class="px-6 py-4">
                                            <p class="font-semibold text-slate-300"><?php echo htmlspecialchars($row['plan_name']); ?></p>
                                            <p class="text-[9px] text-slate-500 font-mono"><?php echo htmlspecialchars($row['dps_uid']); ?></p>
                                        </td>
                                        <!-- Per installment -->
                                        <td class="px-6 py-4 font-mono font-bold text-white">
                                            $<?php echo number_format($row['per_installment'], 2); ?>
                                        </td>
                                        <!-- Progress -->
                                        <td class="px-6 py-4 text-center font-mono font-semibold text-slate-300">
                                            <?php echo $row['given_installments']; ?> / <?php echo $row['total_installments']; ?>
                                        </td>
                                        <!-- Next installment date -->
                                        <td class="px-6 py-4 text-slate-400 font-mono">
                                            <?php echo $is_running ? date('M d, Y', strtotime($row['next_installment_date'])) : '—'; ?>
                                            <?php if ($is_due): ?>
                                                <span class="block text-[8px] text-red-400 font-bold uppercase mt-0.5 tracking-wider">
                                                    Due<?php echo $is_delayed_past_limit ? ' (Overdue Penalty)' : ''; ?>
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <!-- Saved balance -->
                                        <td class="px-6 py-4 font-mono font-bold text-brand-blue">
                                            $<?php echo number_format($saved_bal, 2); ?>
                                        </td>
                                        <!-- Status -->
                                        <td class="px-6 py-4">
                                            <?php if ($row['status'] === 'Running'): ?>
                                                <span class="bg-emerald-500/10 text-brand-emerald text-[9px] font-bold px-2 py-0.5 rounded-full border border-emerald-500/20">Running</span>
                                            <?php elseif ($row['status'] === 'Late'): ?>
                                                <span class="bg-red-500/10 text-red-400 text-[9px] font-bold px-2 py-0.5 rounded-full border border-red-500/20">Late</span>
                                            <?php elseif ($row['status'] === 'Matured'): ?>
                                                <span class="bg-blue-500/10 text-brand-blue text-[9px] font-bold px-2 py-0.5 rounded-full border border-brand-blue/20">Matured</span>
                                            <?php else: ?>
                                                <span class="bg-slate-800 text-slate-400 text-[9px] font-bold px-2 py-0.5 rounded-full border border-slate-700">Closed</span>
                                            <?php endif; ?>
                                        </td>
                                        <!-- Actions -->
                                        <td class="px-6 py-4 text-right space-x-1.5 whitespace-nowrap">
                                            <button type="button" 
                                                    class="bg-brand-blue/10 hover:bg-brand-blue text-brand-blue hover:text-white px-2.5 py-1 rounded-lg text-[10px] font-semibold transition view-history-btn"
                                                    data-id="<?php echo $row['id']; ?>"
                                                    data-uid="<?php echo $row['dps_uid']; ?>">
                                                History
                                            </button>
                                            
                                            <?php if ($is_due): ?>
                                                <button type="button" 
                                                        class="bg-brand-emerald hover:bg-emerald-600 text-white px-2.5 py-1 rounded-lg text-[10px] font-semibold transition pay-due-btn"
                                                        data-id="<?php echo $row['id']; ?>"
                                                        data-uid="<?php echo $row['dps_uid']; ?>"
                                                        data-installment="<?php echo $row['per_installment']; ?>"
                                                        data-penalty="<?php echo $delay_charge; ?>">
                                                    Pay Due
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

<!-- Installment History Modal -->
<div id="history-modal" class="hidden fixed inset-0 z-50 bg-black/80 backdrop-blur-sm justify-center items-center p-4 modal-container text-slate-355">
    <div class="bg-[#0E1626] border border-slate-800 rounded-3xl w-full max-w-md p-6 shadow-2xl space-y-4">
        <div class="flex justify-between items-start">
            <div>
                <h3 class="font-display font-bold text-sm text-white">DPS Payout & Payment Ledger</h3>
                <p class="text-[9px] text-slate-500 font-mono mt-0.5" id="history-dps-uid">ID: DPS-XXXXXX</p>
            </div>
            <button class="w-8 h-8 rounded-lg hover:bg-slate-800 text-slate-400 flex items-center justify-center modal-close-btn">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        
        <!-- Installments Table -->
        <div class="max-h-60 overflow-y-auto border border-slate-900 rounded-2xl">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="text-[9px] text-slate-500 uppercase tracking-wider bg-[#0c1220] border-b border-slate-900">
                        <th class="px-4 py-2 font-semibold">No.</th>
                        <th class="px-4 py-2 font-semibold">Amount Paid</th>
                        <th class="px-4 py-2 font-semibold text-center">Late Penalty</th>
                        <th class="px-4 py-2 font-semibold text-right">Date Paid</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-900/60" id="history-tbody">
                    <!-- Loaded dynamically via AJAX -->
                </tbody>
            </table>
        </div>
        
        <button class="w-full bg-[#0c1220] border border-slate-800 text-slate-350 hover:text-white font-semibold py-2 rounded-xl text-xs transition modal-close-btn">
            Close History Details
        </button>
    </div>
</div>

<script>
$(document).ready(function() {
    // View Installment History via AJAX
    $('.view-history-btn').on('click', function() {
        const id = $(this).data('id');
        const uid = $(this).data('uid');
        $('#history-dps-uid').text('ID: ' + uid);
        
        const tbody = $('#history-tbody');
        tbody.html('<tr><td colspan="4" class="px-4 py-6 text-center text-slate-500"><i class="fa-solid fa-spinner animate-spin mr-1"></i> Loading payouts...</td></tr>');
        
        $('#history-modal').removeClass('hidden').addClass('flex');

        $.ajax({
            url: 'process_dps_action.php',
            type: 'GET',
            data: { action: 'history', dps_id: id },
            dataType: 'json',
            success: function(res) {
                if (res.status === 'success') {
                    tbody.empty();
                    if (res.data.length === 0) {
                        tbody.append('<tr><td colspan="4" class="px-4 py-6 text-center text-slate-500">No installments paid yet.</td></tr>');
                    } else {
                        res.data.forEach((row, index) => {
                            const date = new Date(row.paid_at);
                            const formattedDate = date.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' }) + ' ' + date.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' });
                            const penaltyVal = parseFloat(row.delay_charge);
                            const penaltyCell = penaltyVal > 0 ? `<span class="text-red-500 font-bold font-mono">+$${penaltyVal.toFixed(2)}</span>` : '<span class="text-slate-500">—</span>';
                            tbody.append(`
                                <tr class="hover:bg-[#111B2E]/20 transition-colors">
                                    <td class="px-4 py-2.5 font-bold font-mono text-slate-500">#${row.installment_num}</td>
                                    <td class="px-4 py-2.5 text-white font-bold font-mono">$${parseFloat(row.amount).toFixed(2)}</td>
                                    <td class="px-4 py-2.5 text-center font-mono">${penaltyCell}</td>
                                    <td class="px-4 py-2.5 text-right font-mono text-slate-500 text-[10px]">${formattedDate}</td>
                                </tr>
                            `);
                        });
                    }
                } else {
                    window.showToast('Error', res.message, 'danger');
                    $('#history-modal').addClass('hidden').removeClass('flex');
                }
            },
            error: function() {
                window.showToast('Error', 'Failed to retrieve installment history.', 'danger');
                $('#history-modal').addClass('hidden').removeClass('flex');
            }
        });
    });

    // Pay Due Installment
    $('.pay-due-btn').on('click', function() {
        const btn = $(this);
        const id = btn.data('id');
        const uid = btn.data('uid');
        const installment = parseFloat(btn.data('installment'));
        const penalty = parseFloat(btn.data('penalty')) || 0;
        const total = installment + penalty;

        let confirmMsg = 'Are you sure you want to manually execute the installment debit of $' + installment.toFixed(2);
        if (penalty > 0) {
            confirmMsg += ' + $' + penalty.toFixed(2) + ' delay penalty (Total: $' + total.toFixed(2) + ')';
        }
        confirmMsg += ' from the user wallet for DPS ' + uid + '?';

        if (!confirm(confirmMsg)) {
            return;
        }

        const originalText = btn.html();
        btn.prop('disabled', true).html('<i class="fa-solid fa-spinner animate-spin"></i>');

        $.ajax({
            url: 'process_dps_action.php',
            type: 'POST',
            data: { action: 'pay_installment', dps_id: id },
            dataType: 'json',
            success: function(res) {
                btn.prop('disabled', false).html(originalText);
                if (res.status === 'success') {
                    window.showToast('Installment Debited', res.message, 'success');
                    setTimeout(() => {
                        window.location.reload();
                    }, 1200);
                } else {
                    window.showToast('Error', res.message, 'danger');
                }
            },
            error: function() {
                btn.prop('disabled', false).html(originalText);
                window.showToast('Error', 'Communication failure with processing controller.', 'danger');
            }
        });
    });

    // Close Modals
    $('.modal-close-btn').on('click', function() {
        $(this).closest('.modal-container').addClass('hidden').removeClass('flex');
    });
});
</script>

<script src="../assets/js/app.js"></script>
</body>
</html>
