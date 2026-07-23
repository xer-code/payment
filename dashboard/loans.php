<?php
require_once '../includes/auth_check.php';
$page_title = "My Credit & Loans | ApexBank";
$path_prefix = "../";
include '../includes/head.php';

if (!isset($pdo) || $pdo === null) {
    die("Database connection error");
}

// Check if Loan module is enabled
$json_path = '../includes/settings_data.json';
$settings = [];
if (file_exists($json_path)) {
    $settings = json_decode(file_get_contents($json_path), true);
}
if (($settings['config']['loan_module'] ?? 'off') !== 'on') {
    header("Location: index.php");
    exit;
}

// Fetch user's loan list
try {
    $stmt = $pdo->prepare("SELECT l.*, p.name as plan_name, p.installment_interval 
                           FROM user_loans l 
                           JOIN loan_plans p ON l.plan_id = p.id 
                           WHERE l.user_id = ? 
                           ORDER BY l.id DESC");
    $stmt->execute([$_SESSION['user_id']]);
    $loans = $stmt->fetchAll();
} catch (PDOException $e) {
    $loans = [];
}
?>

<div class="flex min-h-screen bg-brand-lightbg dark:bg-brand-deep text-slate-800 dark:text-slate-350">
    <!-- Sidebar -->
    <?php include '../includes/dashboard-sidebar.php'; ?>
    
    <!-- Content Area -->
    <div class="flex-grow lg:pl-64 flex flex-col min-h-screen">
        <!-- Dashboard Header -->
        <?php include '../includes/dashboard-header.php'; ?>
        
        <!-- Page Body -->
        <main class="flex-grow p-4 lg:p-8 space-y-6 page-fade-in">
            <div class="flex justify-between items-center">
                <div>
                    <h1 class="font-display font-extrabold text-xl sm:text-2xl text-slate-900 dark:text-white">My Active Credit & Loans</h1>
                    <p class="text-xs text-slate-400">Monitor outstanding liabilities, track repayment counters, and audit installments history.</p>
                </div>
                <a href="loan_plans.php" class="bg-brand-emerald text-white px-4 py-2 rounded-xl text-xs font-semibold hover:bg-emerald-600 transition shadow flex items-center gap-1.5">
                    <i class="fa-solid fa-hand-holding-dollar"></i> Apply for Loan
                </a>
            </div>

            <!-- Loans Registry Table -->
            <div class="bg-white dark:bg-brand-secondary border border-slate-100 dark:border-slate-800 rounded-3xl p-6 shadow-premium space-y-4">
                <h3 class="font-display font-bold text-sm text-slate-900 dark:text-white">Active, Pending, & Paid Accounts</h3>
                
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="text-[10px] text-slate-400 uppercase tracking-wider border-b border-slate-100 dark:border-slate-800 pb-3">
                                <th class="pb-3 font-semibold font-mono">Loan ID / Plan</th>
                                <th class="pb-3 font-semibold">Borrowed Principal</th>
                                <th class="pb-3 font-semibold font-mono">Installment Sum</th>
                                <th class="pb-3 font-semibold text-center">Paid Progress</th>
                                <th class="pb-3 font-semibold">Remaining Debt</th>
                                <th class="pb-3 font-semibold">Next Due Date</th>
                                <th class="pb-3 font-semibold">Status</th>
                                <th class="pb-3 font-semibold text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-50 dark:divide-slate-850">
                            <?php if (empty($loans)): ?>
                                <tr>
                                    <td colspan="8" class="py-8 text-center text-slate-400">You have no loan accounts registered.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($loans as $row): 
                                    $is_running = ($row['status'] === 'Running' || $row['status'] === 'Late');
                                    $remaining_installments = intval($row['total_installments']) - intval($row['given_installments']);
                                    $remaining_debt = $remaining_installments * floatval($row['per_installment']);
                                ?>
                                    <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/20 transition-colors">
                                        <td class="py-4">
                                            <p class="font-bold text-slate-900 dark:text-white"><?php echo htmlspecialchars($row['plan_name']); ?></p>
                                            <p class="text-[9px] text-slate-400 font-mono"><?php echo htmlspecialchars($row['loan_uid']); ?></p>
                                        </td>
                                        <td class="py-4 text-slate-700 dark:text-slate-200 font-mono font-bold">
                                            $<?php echo number_format($row['amount'], 2); ?>
                                        </td>
                                        <td class="py-4 text-slate-650 dark:text-slate-350 font-mono">
                                            $<?php echo number_format($row['per_installment'], 2); ?>
                                        </td>
                                        <td class="py-4 text-center font-bold text-slate-900 dark:text-white font-mono">
                                            <?php echo $row['given_installments']; ?> / <?php echo $row['total_installments']; ?>
                                        </td>
                                        <td class="py-4 text-red-500 font-bold font-mono">
                                            <?php echo $row['status'] === 'Pending' || $row['status'] === 'Rejected' ? '—' : '$' . number_format($remaining_debt, 2); ?>
                                        </td>
                                        <td class="py-4 text-slate-500 dark:text-slate-400 font-mono">
                                            <?php echo $is_running ? date('M d, Y', strtotime($row['next_installment_date'])) : '—'; ?>
                                        </td>
                                        <td class="py-4">
                                            <?php if ($row['status'] === 'Pending'): ?>
                                                <span class="bg-amber-500/10 text-amber-500 text-[9px] font-bold px-2 py-0.5 rounded-full border border-amber-500/20">Pending Approval</span>
                                            <?php elseif ($row['status'] === 'Running'): ?>
                                                <span class="bg-emerald-500/10 text-brand-emerald text-[9px] font-bold px-2 py-0.5 rounded-full border border-emerald-500/20">Running</span>
                                            <?php elseif ($row['status'] === 'Late'): ?>
                                                <span class="bg-red-500/10 text-red-400 text-[9px] font-bold px-2 py-0.5 rounded-full border border-red-500/20">Overdue / Late</span>
                                            <?php elseif ($row['status'] === 'Paid'): ?>
                                                <span class="bg-blue-500/10 text-brand-blue text-[9px] font-bold px-2 py-0.5 rounded-full border border-brand-blue/20">Paid</span>
                                            <?php else: ?>
                                                <span class="bg-slate-200 dark:bg-slate-850 text-slate-500 dark:text-slate-400 text-[9px] font-bold px-2 py-0.5 rounded-full border border-slate-700">Rejected</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="py-4 text-right space-x-1 whitespace-nowrap">
                                            <button type="button" 
                                                    class="bg-slate-100 dark:bg-brand-deep hover:bg-slate-200 dark:hover:bg-slate-800 text-slate-650 dark:text-slate-300 px-2 py-1 rounded text-[10px] font-semibold transition view-details-btn"
                                                    data-uid="<?php echo $row['loan_uid']; ?>"
                                                    data-answers='<?php echo htmlspecialchars($row['user_data'] ?? '[]'); ?>'>
                                                Details
                                            </button>
                                            
                                            <?php if ($row['status'] !== 'Pending' && $row['status'] !== 'Rejected'): ?>
                                                <button type="button" 
                                                        class="bg-brand-blue/10 hover:bg-brand-blue text-brand-blue hover:text-white px-2 py-1 rounded text-[10px] font-semibold transition view-history-btn"
                                                        data-id="<?php echo $row['id']; ?>"
                                                        data-uid="<?php echo $row['loan_uid']; ?>">
                                                    History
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
        
        <!-- Mobile Navigation Menu -->
        <?php include '../includes/dashboard-mobile-nav.php'; ?>
    </div>
</div>

<!-- Installment History Modal -->
<div id="history-modal" class="hidden fixed inset-0 z-50 bg-black/60 backdrop-blur-sm justify-center items-center p-4 modal-container text-slate-800 dark:text-white">
    <div class="bg-white dark:bg-[#0E1626] border border-slate-200 dark:border-slate-800 rounded-3xl w-full max-w-md p-6 shadow-2xl space-y-4">
        <div class="flex justify-between items-start">
            <div>
                <h3 class="font-display font-bold text-sm text-slate-900 dark:text-white">Loan Repayment History</h3>
                <p class="text-[9px] text-slate-400 font-mono mt-0.5" id="history-loan-uid">ID: LN-XXXXXX</p>
            </div>
            <button class="w-8 h-8 rounded-lg hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-400 flex items-center justify-center modal-close-btn">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        
        <div class="max-h-60 overflow-y-auto border border-slate-100 dark:border-slate-800/80 rounded-2xl">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="text-[9px] text-slate-400 uppercase tracking-wider bg-slate-50 dark:bg-brand-deep/60 border-b border-slate-100 dark:border-slate-800">
                        <th class="px-4 py-2 font-semibold">No.</th>
                        <th class="px-4 py-2 font-semibold">Repaid Sum</th>
                        <th class="px-4 py-2 font-semibold text-center">Delay Charge</th>
                        <th class="px-4 py-2 font-semibold text-right">Date Paid</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50 dark:divide-slate-850" id="history-tbody">
                    <!-- Loaded dynamically via AJAX -->
                </tbody>
            </table>
        </div>
        
        <button class="w-full bg-[#0c1220] border border-slate-800 text-slate-400 hover:text-white font-semibold py-2 rounded-xl text-xs transition modal-close-btn">
            Close History Details
        </button>
    </div>
</div>

<!-- Details Modal -->
<div id="details-modal" class="hidden fixed inset-0 z-50 bg-black/60 backdrop-blur-sm justify-center items-center p-4 modal-container text-slate-800 dark:text-white">
    <div class="bg-white dark:bg-[#0E1626] border border-slate-200 dark:border-slate-800 rounded-3xl w-full max-w-md p-6 shadow-2xl space-y-4">
        <div class="flex justify-between items-start">
            <div>
                <h3 class="font-display font-bold text-sm text-slate-900 dark:text-white">Loan Application Form Answers</h3>
                <p class="text-[9px] text-slate-400 font-mono mt-0.5" id="details-loan-uid">ID: LN-XXXXXX</p>
            </div>
            <button class="w-8 h-8 rounded-lg hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-400 flex items-center justify-center modal-close-btn">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        
        <div class="max-h-60 overflow-y-auto space-y-4 pr-1 text-xs" id="details-answers-list">
            <!-- Loaded dynamically from row data -->
        </div>
        
        <button class="w-full bg-[#0c1220] border border-slate-800 text-slate-400 hover:text-white font-semibold py-2 rounded-xl text-xs transition modal-close-btn">
            Close Application Details
        </button>
    </div>
</div>

<script>
$(document).ready(function() {
    // View Repayment History via AJAX
    $('.view-history-btn').on('click', function() {
        const id = $(this).data('id');
        const uid = $(this).data('uid');
        $('#history-loan-uid').text('ID: ' + uid);
        
        const tbody = $('#history-tbody');
        tbody.html('<tr><td colspan="4" class="px-4 py-6 text-center text-slate-500"><i class="fa-solid fa-spinner animate-spin mr-1"></i> Loading records...</td></tr>');
        
        $('#history-modal').removeClass('hidden').addClass('flex');

        $.ajax({
            url: 'process_loan.php',
            type: 'GET',
            data: { action: 'history', loan_id: id },
            dataType: 'json',
            success: function(res) {
                if (res.status === 'success') {
                    tbody.empty();
                    if (res.data.length === 0) {
                        tbody.append('<tr><td colspan="4" class="px-4 py-6 text-center text-slate-500">No installments repaid yet.</td></tr>');
                    } else {
                        res.data.forEach((row) => {
                            const date = new Date(row.paid_at);
                            const formattedDate = date.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' }) + ' ' + date.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' });
                            const penaltyVal = parseFloat(row.delay_charge);
                            const penaltyCell = penaltyVal > 0 ? `<span class="text-red-500 font-bold font-mono">+$${penaltyVal.toFixed(2)}</span>` : '<span class="text-slate-400">—</span>';
                            
                            tbody.append(`
                                <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/10 transition-colors">
                                    <td class="px-4 py-2.5 font-bold font-mono text-slate-400">#${row.installment_num}</td>
                                    <td class="px-4 py-2.5 text-slate-900 dark:text-white font-bold font-mono">$${parseFloat(row.amount).toFixed(2)}</td>
                                    <td class="px-4 py-2.5 text-center font-mono">${penaltyCell}</td>
                                    <td class="px-4 py-2.5 text-right font-mono text-slate-550 dark:text-slate-400 text-[10px]">${formattedDate}</td>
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
                window.showToast('Error', 'Failed to retrieve repayment history.', 'danger');
                $('#history-modal').addClass('hidden').removeClass('flex');
            }
        });
    });

    // View Details Modal
    $('.view-details-btn').on('click', function() {
        const uid = $(this).data('uid');
        $('#details-loan-uid').text('ID: ' + uid);
        
        let answers = $(this).data('answers');
        if (typeof answers === 'string') {
            try {
                answers = JSON.parse(answers);
            } catch(e) {
                answers = {};
            }
        }
        
        const list = $('#details-answers-list').empty();
        const keys = Object.keys(answers);
        
        if (keys.length === 0) {
            list.append('<p class="text-slate-500 text-center py-4">No custom fields were required for this application.</p>');
        } else {
            keys.forEach(key => {
                const item = answers[key];
                let displayVal = item.value;
                if (item.type === 'file') {
                    displayVal = `<a href="../${item.value}" target="_blank" class="text-brand-blue font-bold hover:underline flex items-center gap-1.5"><i class="fa-solid fa-file-arrow-down text-sm"></i> Download / View Attachment</a>`;
                }
                list.append(`
                    <div class="bg-slate-50 dark:bg-brand-deep p-3.5 rounded-2xl border border-slate-100 dark:border-slate-800">
                        <span class="block text-[9px] uppercase text-slate-400 font-bold mb-1">${item.label}</span>
                        <div class="text-slate-900 dark:text-white">${displayVal}</div>
                    </div>
                `);
            });
        }
        
        $('#details-modal').removeClass('hidden').addClass('flex');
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
