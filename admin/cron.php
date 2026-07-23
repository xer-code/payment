<?php
require_once '../includes/admin_auth_check.php';
$page_title = "Cron Job Management | ApexBank Console";
$path_prefix = "../";
include '../includes/head.php';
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
                    <h1 class="font-display font-extrabold text-xl sm:text-2xl text-white">Cron Job Scheduler</h1>
                    <p class="text-xs text-slate-500">Track recurring automation processes, trigger ledger auto-debits, and audit server crons.</p>
                </div>
            </div>

            <!-- Crons table logs -->
            <div class="bg-[#0E1626] border border-slate-900 rounded-3xl shadow-premium overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="text-[10px] text-slate-500 uppercase tracking-wider bg-[#0c1220] border-b border-slate-900 pb-2">
                                <th class="px-6 py-3.5 font-semibold">Cron Task</th>
                                <th class="px-6 py-3.5 font-semibold">Cron Expression</th>
                                <th class="px-6 py-3.5 font-semibold">Last Execution</th>
                                <th class="px-6 py-3.5 font-semibold">Next Execution</th>
                                <th class="px-6 py-3.5 font-semibold">Status</th>
                                <th class="px-6 py-3.5 font-semibold text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-900/60" id="cron-tbody">
                            <!-- Cron 1 -->
                            <tr class="hover:bg-[#111B2E]/30 transition duration-150 cron-row" id="cron-row-1">
                                <td class="px-6 py-4">
                                    <p class="font-bold text-white">FDR Yield Pension payout</p>
                                    <p class="text-[9px] text-slate-500">Compounds locked deposits interest</p>
                                </td>
                                <td class="px-6 py-4 text-slate-400 font-mono">0 0 * * * (Daily)</td>
                                <td class="px-6 py-4 text-slate-400 font-mono last-exec-cell">May 24, 2026 • 12:00 AM</td>
                                <td class="px-6 py-4 text-slate-500 font-mono">May 25, 2026 • 12:00 AM</td>
                                <td class="px-6 py-4">
                                    <span class="bg-emerald-500/10 text-brand-emerald text-[9px] font-bold px-2 py-0.5 rounded-full">Active</span>
                                </td>
                                <td class="px-6 py-4 text-right">
                                    <button class="bg-[#0c1220] border border-slate-800 text-brand-emerald hover:bg-brand-emerald hover:text-white px-2.5 py-1.5 rounded-lg font-semibold transition run-cron-btn" data-id="1" data-task="FDR Interest payout">Run Now</button>
                                </td>
                            </tr>
                            
                            <!-- Cron 2 -->
                            <tr class="hover:bg-[#111B2E]/30 transition duration-150 cron-row" id="cron-row-2">
                                <td class="px-6 py-4">
                                    <p class="font-bold text-white">Loan Auto Debit Installment</p>
                                    <p class="text-[9px] text-slate-500">Debits checking balance for monthly payments</p>
                                </td>
                                <td class="px-6 py-4 text-slate-400 font-mono">0 0 1 * * (Monthly)</td>
                                <td class="px-6 py-4 text-slate-400 font-mono last-exec-cell">May 01, 2026 • 12:00 AM</td>
                                <td class="px-6 py-4 text-slate-500 font-mono">Jun 01, 2026 • 12:00 AM</td>
                                <td class="px-6 py-4">
                                    <span class="bg-emerald-500/10 text-brand-emerald text-[9px] font-bold px-2 py-0.5 rounded-full">Active</span>
                                </td>
                                <td class="px-6 py-4 text-right">
                                    <button class="bg-[#0c1220] border border-slate-800 text-brand-emerald hover:bg-brand-emerald hover:text-white px-2.5 py-1.5 rounded-lg font-semibold transition run-cron-btn" data-id="2" data-task="Loan Debit Process">Run Now</button>
                                </td>
                            </tr>

                            <!-- Cron 3 -->
                            <tr class="hover:bg-[#111B2E]/30 transition duration-150 cron-row" id="cron-row-3">
                                <td class="px-6 py-4">
                                    <p class="font-bold text-white">Database Cluster Cloud Backup</p>
                                    <p class="text-[9px] text-slate-500">Dumps vault files to external S3 buckets</p>
                                </td>
                                <td class="px-6 py-4 text-slate-400 font-mono">0 12 * * * (Daily)</td>
                                <td class="px-6 py-4 text-slate-400 font-mono last-exec-cell">May 24, 2026 • 12:00 PM</td>
                                <td class="px-6 py-4 text-slate-500 font-mono">May 25, 2026 • 12:00 PM</td>
                                <td class="px-6 py-4">
                                    <span class="bg-emerald-500/10 text-brand-emerald text-[9px] font-bold px-2 py-0.5 rounded-full">Active</span>
                                </td>
                                <td class="px-6 py-4 text-right">
                                    <button class="bg-[#0c1220] border border-slate-800 text-brand-emerald hover:bg-brand-emerald hover:text-white px-2.5 py-1.5 rounded-lg font-semibold transition run-cron-btn" data-id="3" data-task="Cloud Backup Sync">Run Now</button>
                                </td>
                            </tr>

                            <!-- Cron 4 -->
                            <tr class="hover:bg-[#111B2E]/30 transition duration-150 cron-row" id="cron-row-4">
                                <td class="px-6 py-4">
                                    <p class="font-bold text-white">DPS Savings Autopay & Penalty Sweep</p>
                                    <p class="text-[9px] text-slate-500">Processes periodic installment debits and applies delay charge penalty fees</p>
                                </td>
                                <td class="px-6 py-4 text-slate-400 font-mono">*/15 * * * * (Every 15 min)</td>
                                <td class="px-6 py-4 text-slate-400 font-mono last-exec-cell">May 25, 2026 • 09:00 AM</td>
                                <td class="px-6 py-4 text-slate-500 font-mono">May 25, 2026 • 09:15 AM</td>
                                <td class="px-6 py-4">
                                    <span class="bg-emerald-500/10 text-brand-emerald text-[9px] font-bold px-2 py-0.5 rounded-full">Active</span>
                                </td>
                                <td class="px-6 py-4 text-right">
                                    <button class="bg-[#0c1220] border border-slate-800 text-brand-emerald hover:bg-brand-emerald hover:text-white px-2.5 py-1.5 rounded-lg font-semibold transition run-cron-btn" data-id="4" data-task="DPS Auto-debit Check">Run Now</button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>
</div>

<!-- Cron scheduler scripts -->
<script>
$(document).ready(function() {
    $('.run-cron-btn').on('click', function() {
        const btn = $(this);
        const originalHtml = btn.html();
        const taskName = btn.data('task');
        const taskId = parseInt(btn.data('id'));
        const row = btn.closest('.cron-row');
        
        btn.prop('disabled', true).html('<i class="fa-solid fa-spinner animate-spin"></i>');
        
        let taskCode = 'loan';
        if (taskId === 1) {
            taskCode = 'fdr';
        } else if (taskId === 4) {
            taskCode = 'dps';
        }
        
        $.ajax({
            url: 'run_cron_task.php',
            type: 'POST',
            data: { task: taskCode },
            dataType: 'json',
            success: function(res) {
                btn.prop('disabled', false).html(originalHtml);
                if (res.status === 'success') {
                    // Update last execution time
                    const now = new Date();
                    const formatted = now.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' }) + ' • ' + now.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' });
                    row.find('.last-exec-cell').text(formatted);
                    
                    window.showToast('Cron Triggered', res.message, 'success');
                } else {
                    window.showToast('Cron Failed', res.message, 'danger');
                }
            },
            error: function() {
                btn.prop('disabled', false).html(originalHtml);
                window.showToast('API Error', 'Failed to communicate with cron execution node.', 'danger');
            }
        });
    });
});
</script>

<script src="../assets/js/app.js"></script>
</body>
</html>
