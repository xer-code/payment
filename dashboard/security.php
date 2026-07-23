<?php
require_once '../includes/auth_check.php';

$page_title = "Security Center | ApexBank Dashboard";
$path_prefix = "../";
include '../includes/head.php';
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
            <div class="flex justify-between items-center">
                <div>
                    <h1 class="font-display font-extrabold text-xl sm:text-2xl text-slate-900 dark:text-white">Security Center</h1>
                    <p class="text-xs text-slate-400">Configure multi-factor tokens, passwords, and audit connected devices.</p>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
                
                <!-- Security Settings Block -->
                <div class="lg:col-span-2 space-y-6">
                    
                    <!-- 2FA Settings Card -->
                    <div class="bg-white dark:bg-brand-secondary border border-slate-100 dark:border-slate-800 rounded-3xl p-6 shadow-premium space-y-5">
                        <div class="flex justify-between items-center">
                            <div>
                                <h3 class="font-display font-bold text-sm text-slate-900 dark:text-white">Dual-Factor Authenticator (2FA)</h3>
                                <p class="text-[10px] text-slate-400">Request code credentials on transactions exceeding $100.</p>
                            </div>
                            <label class="relative inline-flex items-center cursor-pointer">
                                <input type="checkbox" id="two-factor-toggle" class="sr-only peer">
                                <div class="w-9 h-5 bg-slate-300 dark:bg-slate-700 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-brand-emerald"></div>
                            </label>
                        </div>
                        
                        <div id="two-factor-setup-info" class="hidden bg-slate-50 dark:bg-brand-deep rounded-2xl p-4 border border-slate-100 dark:border-slate-800/85 space-y-3">
                            <p class="text-[10px] text-slate-400 font-semibold uppercase tracking-widest">Setup Configuration</p>
                            <div class="flex items-center gap-3">
                                <span class="bg-white p-2 rounded-lg border border-slate-200"><i class="fa-solid fa-qrcode text-3xl text-slate-850"></i></span>
                                <div class="text-xs">
                                    <p class="text-slate-900 dark:text-white font-bold">Manual Key Code</p>
                                    <p class="font-mono text-brand-emerald select-all">APEX-8824-SAFE</p>
                                </div>
                            </div>
                            <p class="text-[10px] text-slate-400 leading-relaxed">
                                Scan the QR code or enter the manual key inside your authenticator app (Google Authenticator/Authy).
                            </p>
                        </div>
                    </div>

                    <!-- Active Device Sessions -->
                    <div class="bg-white dark:bg-brand-secondary border border-slate-100 dark:border-slate-800 rounded-3xl p-6 shadow-premium space-y-4">
                        <div class="flex justify-between items-center">
                            <h3 class="font-display font-bold text-sm text-slate-900 dark:text-white">Active Device Logs</h3>
                            <button id="btn-logout-all" class="text-xs text-red-500 font-semibold hover:underline">Logout All Others</button>
                        </div>
                        
                        <div class="space-y-4 divide-y divide-slate-50 dark:divide-slate-800/50">
                            <!-- Device 1 -->
                            <div class="flex justify-between items-center pt-2">
                                <div class="flex gap-3">
                                    <span class="w-8 h-8 rounded-lg bg-blue-100 dark:bg-blue-900/30 text-brand-blue flex items-center justify-center text-xs flex-shrink-0"><i class="fa-solid fa-desktop"></i></span>
                                    <div>
                                        <p class="text-xs font-bold text-slate-900 dark:text-white">Chrome on Windows (Current)</p>
                                        <p class="text-[10px] text-slate-405">IP Address: 198.162.0.24 • San Francisco, USA</p>
                                    </div>
                                </div>
                                <span class="bg-emerald-500/10 text-brand-emerald text-[9px] font-bold px-2 py-0.5 rounded-full">Active</span>
                            </div>
                            <!-- Device 2 -->
                            <div class="flex justify-between items-center pt-4" id="device-mobile-row">
                                <div class="flex gap-3">
                                    <span class="w-8 h-8 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-500 flex items-center justify-center text-xs flex-shrink-0"><i class="fa-solid fa-mobile-screen"></i></span>
                                    <div>
                                        <p class="text-xs font-bold text-slate-900 dark:text-white">Safari on Apple iPhone 14</p>
                                        <p class="text-[10px] text-slate-405">IP Address: 72.88.102.4 • New York, USA</p>
                                    </div>
                                </div>
                                <button class="text-[10px] text-red-400 font-semibold hover:underline revoke-session-btn">Revoke</button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Side center notifications -->
                <div class="space-y-6">
                    <div class="bg-white dark:bg-brand-secondary border border-slate-100 dark:border-slate-800 rounded-3xl p-6 shadow-premium space-y-4">
                        <h3 class="font-display font-bold text-sm text-slate-900 dark:text-white">Security Alerts Log</h3>
                        
                        <div class="space-y-3">
                            <div class="flex items-start gap-2.5 text-[11px]">
                                <i class="fa-solid fa-circle-info text-brand-blue mt-0.5"></i>
                                <div>
                                    <p class="text-slate-850 dark:text-slate-300 font-semibold">2FA status changed</p>
                                    <p class="text-[9px] text-slate-400">May 24, 2026 • 05:00 PM</p>
                                </div>
                            </div>
                            <div class="flex items-start gap-2.5 text-[11px]">
                                <i class="fa-solid fa-circle-check text-brand-emerald mt-0.5"></i>
                                <div>
                                    <p class="text-slate-850 dark:text-slate-300 font-semibold">Password updated successfully</p>
                                    <p class="text-[9px] text-slate-400">May 10, 2026 • 02:30 PM</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
        
        <!-- Mobile Navigation Menu -->
        <?php include '../includes/dashboard-mobile-nav.php'; ?>
    </div>
</div>

<!-- 2FA and Revoke bindings -->
<script>
$(document).ready(function() {
    $('#two-factor-toggle').on('change', function() {
        if ($(this).is(':checked')) {
            $('#two-factor-setup-info').removeClass('hidden');
            window.showToast('2FA Activated', 'Please scan the code to link your authenticator app.', 'success');
        } else {
            $('#two-factor-setup-info').addClass('hidden');
            window.showToast('2FA Deactivated', 'Security thresholds lowered.', 'warning');
        }
    });

    $('.revoke-session-btn').on('click', function() {
        $('#device-mobile-row').remove();
        window.showToast('Session Revoked', 'Mobile browser session closed successfully.', 'success');
    });

    $('#btn-logout-all').on('click', function() {
        $('#device-mobile-row').remove();
        window.showToast('All Sessions Closed', 'All active sessions except current browser revoked.', 'success');
    });
});
</script>

<script src="../assets/js/app.js"></script>
</body>
</html>
