<?php
require_once '../includes/admin_auth_check.php';
$page_title = "System Audit Logs | ApexBank Console";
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
                    <h1 class="font-display font-extrabold text-xl sm:text-2xl text-white">System Audit & Staff Logs</h1>
                    <p class="text-xs text-slate-500">Track administrator session logs, database migrations, and office node metrics.</p>
                </div>
            </div>

            <!-- Page Layout Columns -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
                
                <!-- Audit Logs List -->
                <div class="lg:col-span-2 bg-[#0E1626] border border-slate-900 rounded-3xl p-6 shadow-premium space-y-4">
                    <h3 class="font-display font-bold text-sm text-white">Staff Activity Feed</h3>
                    
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead>
                                <tr class="text-[10px] text-slate-500 uppercase tracking-wider border-b border-slate-900 pb-2">
                                    <th class="pb-3 font-semibold">User / Staff</th>
                                    <th class="pb-3 font-semibold">Action Performed</th>
                                    <th class="pb-3 font-semibold">Target Object</th>
                                    <th class="pb-3 font-semibold text-right">Timestamp</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-900/60">
                                <tr>
                                    <td class="py-3">
                                        <p class="font-bold text-white">David Mercer</p>
                                        <p class="text-[9px] text-slate-500">Security Clearance Lv. 4</p>
                                    </td>
                                    <td class="py-3 text-slate-400 font-semibold">Approved KYC identity</td>
                                    <td class="py-3 text-brand-emerald">Liam Croft (license_liam.pdf)</td>
                                    <td class="py-3 text-right text-slate-500 font-mono">May 24, 2026 • 05:40 PM</td>
                                </tr>
                                <tr>
                                    <td class="py-3">
                                        <p class="font-bold text-white">Sarah Jenkins</p>
                                        <p class="text-[9px] text-slate-500">Director / CEO</p>
                                    </td>
                                    <td class="py-3 text-slate-400 font-semibold">Updated Homepage CMS heading</td>
                                    <td class="py-3 text-brand-blue">Home Content Variable</td>
                                    <td class="py-3 text-right text-slate-500 font-mono">May 24, 2026 • 05:10 PM</td>
                                </tr>
                                <tr>
                                    <td class="py-3">
                                        <p class="font-bold text-white">System Automator</p>
                                        <p class="text-[9px] text-slate-500">Node Daemon</p>
                                    </td>
                                    <td class="py-3 text-slate-400 font-semibold">Triggered suspicious block limit</td>
                                    <td class="py-3 text-red-400">Sarah Jenkins Withdrawal ($45k)</td>
                                    <td class="py-3 text-right text-slate-500 font-mono">May 24, 2026 • 04:30 PM</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Office Nodes Stats -->
                <div class="bg-[#0E1626] border border-slate-900 rounded-3xl p-6 shadow-premium space-y-4">
                    <h3 class="font-display font-bold text-sm text-white">Branch Node Volumes</h3>
                    
                    <div class="space-y-4">
                        <div class="flex justify-between items-center text-xs">
                            <div>
                                <p class="font-bold text-white">San Francisco HQ</p>
                                <p class="text-[9px] text-slate-550">Node ID: SF-CLUSTER-1</p>
                            </div>
                            <span class="font-mono text-slate-400 font-semibold">$340K / hr</span>
                        </div>
                        <div class="flex justify-between items-center text-xs">
                            <div>
                                <p class="font-bold text-white">London Office</p>
                                <p class="text-[9px] text-slate-550">Node ID: LDN-CLUSTER-3</p>
                            </div>
                            <span class="font-mono text-slate-400 font-semibold">£180K / hr</span>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<script src="../assets/js/app.js"></script>
</body>
</html>
