<?php
require_once '../includes/admin_auth_check.php';
$page_title = "System Settings | ApexBank Console";
$path_prefix = "../";
include '../includes/head.php';

// Read current settings data (with DB fallback)
$json_path = '../includes/settings_data.json';
$settings = [];
if (file_exists($json_path)) {
    $settings = json_decode(file_get_contents($json_path), true);
}
if (!is_array($settings)) {
    $settings = [];
}


if (isset($pdo) && $pdo !== null) {
    try {
        $db_settings = $pdo->query("SELECT category, setting_key, setting_value FROM settings")->fetchAll();
        foreach ($db_settings as $row) {
            $cat = $row['category'];
            $key = $row['setting_key'];
            $val = $row['setting_value'];
            if (($val !== null) && (strpos($val, '[') === 0 || strpos($val, '{') === 0)) {
                $decoded = json_decode($val, true);
                if (is_array($decoded)) {
                    $val = $decoded;
                }
            }
            $settings[$cat][$key] = $val;
        }
    } catch (PDOException $e) {
        // Fall back to JSON settings loaded above
    }
}
if (!is_array($settings)) {
    $settings = [];
}

// Parse KYC fields
$kyc_fields = [];
if (isset($settings['kyc_form'])) {
    foreach ($settings['kyc_form'] as $key => $val) {
        if (preg_match('/field_(\d+)_(name|type|required)/', $key, $matches)) {
            $idx = intval($matches[1]);
            $prop = $matches[2];
            $kyc_fields[$idx][$prop] = $val;
        }
    }
}
ksort($kyc_fields);
?>

<div class="flex min-h-screen bg-[#070A11]">
    <!-- Admin Sidebar -->
    <?php include '../includes/admin-sidebar.php'; ?>
    
    <!-- Content Area -->
    <div class="flex-grow lg:pl-64 flex flex-col min-h-screen text-slate-350 bg-[#070A11]">
        <!-- Admin Header -->
        <?php include '../includes/admin-header.php'; ?>
        
        <!-- Page Body -->
        <main class="flex-grow p-4 lg:p-8 space-y-6 page-fade-in bg-[#070A11] flex flex-col lg:flex-row gap-6">
            
            <!-- Left Panel: Settings Categories -->
            <div class="w-full lg:w-64 bg-[#0E1626] border border-slate-900 rounded-3xl p-4 flex-shrink-0">
                <h3 class="font-display font-bold text-xs text-white uppercase tracking-wider mb-4 px-2">Settings Menu</h3>
                <nav class="space-y-1" id="settings-pages-nav">
                    <button class="w-full text-left px-3 py-2 rounded-xl text-xs font-semibold bg-brand-emerald text-white transition flex items-center gap-2 settings-tab-btn" data-tab="general">
                        <i class="fa-solid fa-sliders w-4"></i> General Settings
                    </button>
                    <button class="w-full text-left px-3 py-2 rounded-xl text-xs font-semibold hover:bg-slate-800 text-slate-400 hover:text-slate-200 transition flex items-center gap-2 settings-tab-btn" data-tab="config">
                        <i class="fa-solid fa-toggle-on w-4"></i> System Configuration
                    </button>
                    <button class="w-full text-left px-3 py-2 rounded-xl text-xs font-semibold hover:bg-slate-800 text-slate-400 hover:text-slate-200 transition flex items-center gap-2 settings-tab-btn" data-tab="logo">
                        <i class="fa-solid fa-image w-4"></i> Logo & Favicon
                    </button>
                    <button class="w-full text-left px-3 py-2 rounded-xl text-xs font-semibold hover:bg-slate-800 text-slate-400 hover:text-slate-200 transition flex items-center gap-2 settings-tab-btn" data-tab="social">
                        <i class="fa-solid fa-share-nodes w-4"></i> Social Logins
                    </button>
                    <button class="w-full text-left px-3 py-2 rounded-xl text-xs font-semibold hover:bg-slate-800 text-slate-400 hover:text-slate-200 transition flex items-center gap-2 settings-tab-btn" data-tab="kyc">
                        <i class="fa-solid fa-id-card w-4"></i> KYC Settings
                    </button>
                    <button class="w-full text-left px-3 py-2 rounded-xl text-xs font-semibold hover:bg-slate-800 text-slate-400 hover:text-slate-200 transition flex items-center gap-2 settings-tab-btn" data-tab="referral">
                        <i class="fa-solid fa-diagram-project w-4"></i> Referral Settings
                    </button>
                    <button class="w-full text-left px-3 py-2 rounded-xl text-xs font-semibold hover:bg-slate-800 text-slate-400 hover:text-slate-200 transition flex items-center gap-2 settings-tab-btn" data-tab="virtual_cards">
                        <i class="fa-solid fa-credit-card w-4"></i> Virtual Card Config
                    </button>
                    <a href="withdrawal-methods.php" class="w-full text-left px-3 py-2 rounded-xl text-xs font-semibold hover:bg-slate-800 text-slate-400 hover:text-slate-200 transition flex items-center gap-2">
                        <i class="fa-solid fa-money-bill-transfer w-4"></i> Manage Withdrawal Methods
                    </a>
                    <a href="notifications.php" class="w-full text-left px-3 py-2 rounded-xl text-xs font-semibold hover:bg-slate-800 text-slate-400 hover:text-slate-200 transition flex items-center gap-2">
                        <i class="fa-solid fa-bullhorn w-4"></i> Manage Notification Settings
                    </a>
                    <a href="plans.php" class="w-full text-left px-3 py-2 rounded-xl text-xs font-semibold hover:bg-slate-800 text-slate-400 hover:text-slate-200 transition flex items-center gap-2">
                        <i class="fa-solid fa-layer-group w-4"></i> Manage Plans
                    </a>
                </nav>
            </div>

            <!-- Right Panel: Settings Editors -->
            <div class="flex-grow bg-[#0E1626] border border-slate-900 rounded-3xl p-6 shadow-premium overflow-y-auto max-h-[85vh]">
                
                <!-- Tab 1: General Settings -->
                <form id="form-settings-general" class="settings-editor-form space-y-4">
                    <input type="hidden" name="page" value="general">
                    <h3 class="font-display font-bold text-sm text-white border-b border-slate-900 pb-2">General Settings</h3>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Site Title</label>
                            <input type="text" name="site_title" value="<?php echo htmlspecialchars($settings['general']['site_title'] ?? 'ApexBank'); ?>" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full">
                        </div>
                        <div>
                            <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Default Timezone</label>
                            <select name="timezone" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full">
                                <option value="GMT" <?php echo ($settings['general']['timezone'] ?? '') === 'GMT' ? 'selected' : ''; ?>>GMT (UTC+00:00)</option>
                                <option value="EST" <?php echo ($settings['general']['timezone'] ?? '') === 'EST' ? 'selected' : ''; ?>>EST (UTC-05:00)</option>
                                <option value="PST" <?php echo ($settings['general']['timezone'] ?? '') === 'PST' ? 'selected' : ''; ?>>PST (UTC-08:00)</option>
                                <option value="CET" <?php echo ($settings['general']['timezone'] ?? '') === 'CET' ? 'selected' : ''; ?>>CET (UTC+01:00)</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Default Currency Code</label>
                            <input type="text" name="currency" value="<?php echo htmlspecialchars($settings['general']['currency'] ?? 'USD'); ?>" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full font-semibold">
                        </div>
                        <div>
                            <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Currency Symbol</label>
                            <input type="text" name="currency_symbol" value="<?php echo htmlspecialchars($settings['general']['currency_symbol'] ?? '$'); ?>" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full font-semibold">
                        </div>
                        <div>
                            <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Site Base Color</label>
                            <div class="flex gap-2">
                                <input type="color" name="base_color" value="<?php echo htmlspecialchars($settings['general']['base_color'] ?? '#10B981'); ?>" class="bg-[#070A11] border border-slate-800 rounded-lg w-10 h-8 p-1 cursor-pointer">
                                <input type="text" value="<?php echo htmlspecialchars($settings['general']['base_color'] ?? '#10B981'); ?>" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full font-mono">
                            </div>
                        </div>
                        <div>
                            <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Site Secondary Color</label>
                            <div class="flex gap-2">
                                <input type="color" name="secondary_color" value="<?php echo htmlspecialchars($settings['general']['secondary_color'] ?? '#070A11'); ?>" class="bg-[#070A11] border border-slate-800 rounded-lg w-10 h-8 p-1 cursor-pointer">
                                <input type="text" value="<?php echo htmlspecialchars($settings['general']['secondary_color'] ?? '#070A11'); ?>" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full font-mono">
                            </div>
                        </div>
                        <div>
                            <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Records per page display</label>
                            <input type="number" name="per_page" value="<?php echo htmlspecialchars($settings['general']['per_page'] ?? '15'); ?>" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full">
                        </div>
                        <div>
                            <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Currency showing format</label>
                            <select name="currency_format" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full">
                                <option value="both" <?php echo ($settings['general']['currency_format'] ?? '') === 'both' ? 'selected' : ''; ?>>Currency Text & Symbol Both (e.g. USD $100)</option>
                                <option value="text" <?php echo ($settings['general']['currency_format'] ?? '') === 'text' ? 'selected' : ''; ?>>Currency Text Only (e.g. USD 100)</option>
                                <option value="symbol" <?php echo ($settings['general']['currency_format'] ?? '') === 'symbol' ? 'selected' : ''; ?>>Currency Symbol Only (e.g. $100)</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Account Number Prefix</label>
                            <input type="text" name="account_prefix" value="<?php echo htmlspecialchars($settings['general']['account_prefix'] ?? 'APEX'); ?>" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full font-semibold">
                        </div>
                        <div>
                            <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Account Number Length (Excl. Prefix)</label>
                            <input type="number" name="account_length" value="<?php echo htmlspecialchars($settings['general']['account_length'] ?? '10'); ?>" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full font-mono">
                        </div>
                        <div>
                            <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">OTP Expiration time (Seconds)</label>
                            <input type="number" name="otp_expiration" value="<?php echo htmlspecialchars($settings['general']['otp_expiration'] ?? '120'); ?>" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full font-mono">
                        </div>
                        <div>
                            <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">User Idle Session timeout (Minutes)</label>
                            <input type="number" name="idle_time" value="<?php echo htmlspecialchars($settings['general']['idle_time'] ?? '15'); ?>" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full font-mono">
                        </div>
                    </div>

                    <button type="submit" class="bg-brand-emerald text-white px-5 py-2.5 rounded-xl text-xs font-semibold hover:bg-emerald-600 transition shadow-md w-full">Save General Settings</button>
                </form>

                <!-- Tab 2: System Configuration -->
                <form id="form-settings-config" class="settings-editor-form space-y-4 hidden">
                    <input type="hidden" name="page" value="config">
                    <h3 class="font-display font-bold text-sm text-white border-b border-slate-900 pb-2">System Configuration Toggles</h3>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <!-- Toggle 1: Force SSL -->
                        <div class="flex justify-between items-center bg-[#070A11] border border-slate-900 rounded-2xl p-4">
                            <div>
                                <p class="text-xs font-bold text-white">Force SSL</p>
                                <p class="text-[9px] text-slate-500">Enforces HTTPS redirection protocol platform-wide.</p>
                            </div>
                            <label class="relative inline-flex items-center cursor-pointer">
                                <input type="checkbox" name="force_ssl" <?php echo ($settings['config']['force_ssl'] ?? 'off') === 'on' ? 'checked' : ''; ?> class="sr-only peer">
                                <div class="w-9 h-5 bg-slate-800 rounded-full peer peer-checked:after:translate-x-full after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-brand-emerald"></div>
                            </label>
                        </div>

                        <!-- Toggle 2: OTP Via Email -->
                        <div class="flex justify-between items-center bg-[#070A11] border border-slate-900 rounded-2xl p-4">
                            <div>
                                <p class="text-xs font-bold text-white">OTP Via Email</p>
                                <p class="text-[9px] text-slate-500">Send dynamic validation codes to user primary email.</p>
                            </div>
                            <label class="relative inline-flex items-center cursor-pointer">
                                <input type="checkbox" name="otp_email" <?php echo ($settings['config']['otp_email'] ?? 'off') === 'on' ? 'checked' : ''; ?> class="sr-only peer">
                                <div class="w-9 h-5 bg-slate-800 rounded-full peer peer-checked:after:translate-x-full after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-brand-emerald"></div>
                            </label>
                        </div>

                        <!-- Toggle 3: OTP Via SMS -->
                        <div class="flex justify-between items-center bg-[#070A11] border border-slate-900 rounded-2xl p-4">
                            <div>
                                <p class="text-xs font-bold text-white">OTP Via SMS</p>
                                <p class="text-[9px] text-slate-500">Deliver SMS validation codes using gateway nodes.</p>
                            </div>
                            <label class="relative inline-flex items-center cursor-pointer">
                                <input type="checkbox" name="otp_sms" <?php echo ($settings['config']['otp_sms'] ?? 'off') === 'on' ? 'checked' : ''; ?> class="sr-only peer">
                                <div class="w-9 h-5 bg-slate-800 rounded-full peer peer-checked:after:translate-x-full after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-brand-emerald"></div>
                            </label>
                        </div>

                        <!-- Toggle 4: Auto Logout Idle Users -->
                        <div class="flex justify-between items-center bg-[#070A11] border border-slate-900 rounded-2xl p-4">
                            <div>
                                <p class="text-xs font-bold text-white">Auto Logout Idle Users</p>
                                <p class="text-[9px] text-slate-500">Log out standard sessions automatically upon timeout duration.</p>
                            </div>
                            <label class="relative inline-flex items-center cursor-pointer">
                                <input type="checkbox" name="auto_logout" <?php echo ($settings['config']['auto_logout'] ?? 'off') === 'on' ? 'checked' : ''; ?> class="sr-only peer">
                                <div class="w-9 h-5 bg-slate-800 rounded-full peer peer-checked:after:translate-x-full after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-brand-emerald"></div>
                            </label>
                        </div>

                        <!-- Toggle 5: Maintenance Mode -->
                        <div class="flex justify-between items-center bg-[#070A11] border border-slate-900 rounded-2xl p-4">
                            <div>
                                <p class="text-xs font-bold text-white">System Maintenance Mode</p>
                                <p class="text-[9px] text-slate-500">Block public landing pages access with offline status indicators.</p>
                            </div>
                            <label class="relative inline-flex items-center cursor-pointer">
                                <input type="checkbox" name="maintenance_mode" <?php echo ($settings['config']['maintenance_mode'] ?? 'off') === 'on' ? 'checked' : ''; ?> class="sr-only peer">
                                <div class="w-9 h-5 bg-slate-800 rounded-full peer peer-checked:after:translate-x-full after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-brand-emerald"></div>
                            </label>
                        </div>

                        <!-- Toggle 6: Fraud Prevention -->
                        <div class="flex justify-between items-center bg-[#070A11] border border-slate-900 rounded-2xl p-4">
                            <div>
                                <p class="text-xs font-bold text-white">Fraud Prevention Rules</p>
                                <p class="text-[9px] text-slate-500">Enforce dynamic transaction security thresholds on transfers.</p>
                            </div>
                            <label class="relative inline-flex items-center cursor-pointer">
                                <input type="checkbox" name="fraud_prevention" <?php echo ($settings['config']['fraud_prevention'] ?? 'off') === 'on' ? 'checked' : ''; ?> class="sr-only peer">
                                <div class="w-9 h-5 bg-slate-800 rounded-full peer peer-checked:after:translate-x-full after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-brand-emerald"></div>
                            </label>
                        </div>

                        <!-- Toggle 7: Email Notifications -->
                        <div class="flex justify-between items-center bg-[#070A11] border border-slate-900 rounded-2xl p-4">
                            <div>
                                <p class="text-xs font-bold text-white">Enable Email Notifications</p>
                                <p class="text-[9px] text-slate-500">Send dynamic automated emails for account ledger logs.</p>
                            </div>
                            <label class="relative inline-flex items-center cursor-pointer">
                                <input type="checkbox" name="email_notifications" <?php echo ($settings['config']['email_notifications'] ?? 'off') === 'on' ? 'checked' : ''; ?> class="sr-only peer">
                                <div class="w-9 h-5 bg-slate-800 rounded-full peer peer-checked:after:translate-x-full after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-brand-emerald"></div>
                            </label>
                        </div>

                        <!-- Toggle 8: SMS Notifications -->
                        <div class="flex justify-between items-center bg-[#070A11] border border-slate-900 rounded-2xl p-4">
                            <div>
                                <p class="text-xs font-bold text-white">Enable SMS Notifications</p>
                                <p class="text-[9px] text-slate-500">Deliver SMS confirmations to user registered mobile numbers.</p>
                            </div>
                            <label class="relative inline-flex items-center cursor-pointer">
                                <input type="checkbox" name="sms_notifications" <?php echo ($settings['config']['sms_notifications'] ?? 'off') === 'on' ? 'checked' : ''; ?> class="sr-only peer">
                                <div class="w-9 h-5 bg-slate-800 rounded-full peer peer-checked:after:translate-x-full after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-brand-emerald"></div>
                            </label>
                        </div>

                        <!-- Toggle 9: Online Registration -->
                        <div class="flex justify-between items-center bg-[#070A11] border border-slate-900 rounded-2xl p-4">
                            <div>
                                <p class="text-xs font-bold text-white">Online User Registration</p>
                                <p class="text-[9px] text-slate-500">Allows visitors to sign up and register new member wallets via the public website.</p>
                            </div>
                            <label class="relative inline-flex items-center cursor-pointer">
                                <input type="checkbox" name="online_reg" <?php echo ($settings['config']['online_reg'] ?? 'off') === 'on' ? 'checked' : ''; ?> class="sr-only peer">
                                <div class="w-9 h-5 bg-slate-800 rounded-full peer peer-checked:after:translate-x-full after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-brand-emerald"></div>
                            </label>
                        </div>

                        <!-- Toggle 10: Branch Registration -->
                        <div class="flex justify-between items-center bg-[#070A11] border border-slate-900 rounded-2xl p-4">
                            <div>
                                <p class="text-xs font-bold text-white">Branch User Registration</p>
                                <p class="text-[9px] text-slate-500">Enables account officers to register and open new user accounts directly from branch panels.</p>
                            </div>
                            <label class="relative inline-flex items-center cursor-pointer">
                                <input type="checkbox" name="branch_reg" <?php echo ($settings['config']['branch_reg'] ?? 'off') === 'on' ? 'checked' : ''; ?> class="sr-only peer">
                                <div class="w-9 h-5 bg-slate-800 rounded-full peer peer-checked:after:translate-x-full after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-brand-emerald"></div>
                            </label>
                        </div>

                        <!-- Toggle 11: Force Secure Password -->
                        <div class="flex justify-between items-center bg-[#070A11] border border-slate-900 rounded-2xl p-4">
                            <div>
                                <p class="text-xs font-bold text-white">Force Secure Password</p>
                                <p class="text-[9px] text-slate-500">Enforces strict high-entropy password requirements during account registration.</p>
                            </div>
                            <label class="relative inline-flex items-center cursor-pointer">
                                <input type="checkbox" name="secure_password" <?php echo ($settings['config']['secure_password'] ?? 'off') === 'on' ? 'checked' : ''; ?> class="sr-only peer">
                                <div class="w-9 h-5 bg-slate-800 rounded-full peer peer-checked:after:translate-x-full after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-brand-emerald"></div>
                            </label>
                        </div>

                        <!-- Toggle 12: KYC Verification Module -->
                        <div class="flex justify-between items-center bg-[#070A11] border border-slate-900 rounded-2xl p-4">
                            <div>
                                <p class="text-xs font-bold text-white">KYC Verification Module</p>
                                <p class="text-[9px] text-slate-500">Requires users to submit KYC verification before accessing transactions. If disabled, users are verified by default.</p>
                            </div>
                            <label class="relative inline-flex items-center cursor-pointer">
                                <input type="checkbox" name="kyc_verification" <?php echo ($settings['config']['kyc_verification'] ?? 'off') === 'on' ? 'checked' : ''; ?> class="sr-only peer">
                                <div class="w-9 h-5 bg-slate-800 rounded-full peer peer-checked:after:translate-x-full after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-brand-emerald"></div>
                            </label>
                        </div>

                        <!-- Toggle 13: System Referral Module -->
                        <div class="flex justify-between items-center bg-[#070A11] border border-slate-900 rounded-2xl p-4">
                            <div>
                                <p class="text-xs font-bold text-white">System Referral Module</p>
                                <p class="text-[9px] text-slate-500">Activates commission disbursements and bonus tracking for user referral programs.</p>
                            </div>
                            <label class="relative inline-flex items-center cursor-pointer">
                                <input type="checkbox" name="system_referral" <?php echo ($settings['config']['system_referral'] ?? 'off') === 'on' ? 'checked' : ''; ?> class="sr-only peer">
                                <div class="w-9 h-5 bg-slate-800 rounded-full peer peer-checked:after:translate-x-full after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-brand-emerald"></div>
                            </label>
                        </div>

                        <!-- Toggle 14: FDR Module -->
                        <div class="flex justify-between items-center bg-[#070A11] border border-slate-900 rounded-2xl p-4">
                            <div>
                                <p class="text-xs font-bold text-white">FDR Module</p>
                                <p class="text-[9px] text-slate-500">Enables Fixed Deposit Receipt savings plans, allowing users to invest and receive installment returns.</p>
                            </div>
                            <label class="relative inline-flex items-center cursor-pointer">
                                <input type="checkbox" name="fdr_module" <?php echo ($settings['config']['fdr_module'] ?? 'off') === 'on' ? 'checked' : ''; ?> class="sr-only peer">
                                <div class="w-9 h-5 bg-slate-800 rounded-full peer peer-checked:after:translate-x-full after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-brand-emerald"></div>
                            </label>
                        </div>

                        <!-- Toggle 15: DPS Module -->
                        <div class="flex justify-between items-center bg-[#070A11] border border-slate-900 rounded-2xl p-4">
                            <div>
                                <p class="text-xs font-bold text-white">DPS Module</p>
                                <p class="text-[9px] text-slate-500">Enables Deposit Pension Scheme savings plans, allowing users to create periodic installment accounts.</p>
                            </div>
                            <label class="relative inline-flex items-center cursor-pointer">
                                <input type="checkbox" name="dps_module" <?php echo ($settings['config']['dps_module'] ?? 'off') === 'on' ? 'checked' : ''; ?> class="sr-only peer">
                                <div class="w-9 h-5 bg-slate-800 rounded-full peer peer-checked:after:translate-x-full after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-brand-emerald"></div>
                            </label>
                        </div>

                        <!-- Toggle 16: Loan Module -->
                        <div class="flex justify-between items-center bg-[#070A11] border border-slate-900 rounded-2xl p-4">
                            <div>
                                <p class="text-xs font-bold text-white">Loan Module</p>
                                <p class="text-[9px] text-slate-500">Enables borrowing credit limits and repayment installment accounts for banking users.</p>
                            </div>
                            <label class="relative inline-flex items-center cursor-pointer">
                                <input type="checkbox" name="loan_module" <?php echo ($settings['config']['loan_module'] ?? 'off') === 'on' ? 'checked' : ''; ?> class="sr-only peer">
                                <div class="w-9 h-5 bg-slate-800 rounded-full peer peer-checked:after:translate-x-full after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-brand-emerald"></div>
                            </label>
                        </div>

                    </div>

                    <button type="submit" class="bg-brand-emerald text-white px-5 py-2.5 rounded-xl text-xs font-semibold hover:bg-emerald-600 transition shadow-md w-full">Save Configuration</button>
                </form>

                <!-- Tab: Virtual Card Configuration -->
                <form id="form-settings-virtual_cards" class="settings-editor-form space-y-6 hidden">
                    <input type="hidden" name="page" value="virtual_cards">
                    <h3 class="font-display font-bold text-sm text-white border-b border-slate-900 pb-2">Virtual Card Configuration</h3>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">

                        <!-- Toggle: Enable Virtual Cards -->
                        <div class="flex justify-between items-center bg-[#070A11] border border-slate-900 rounded-2xl p-4 md:col-span-2">
                            <div>
                                <p class="text-xs font-bold text-white">Enable Virtual Cards Module</p>
                                <p class="text-[9px] text-slate-500">Allows users to issue and manage digital virtual debit/credit cards from their dashboard.</p>
                            </div>
                            <label class="relative inline-flex items-center cursor-pointer">
                                <input type="checkbox" name="virtual_cards_enabled" <?php echo ($settings['virtual_cards']['virtual_cards_enabled'] ?? 'on') === 'on' ? 'checked' : ''; ?> class="sr-only peer">
                                <div class="w-9 h-5 bg-slate-800 rounded-full peer peer-checked:after:translate-x-full after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-brand-emerald"></div>
                            </label>
                        </div>

                        <!-- Default Monthly Limit -->
                        <div class="bg-[#070A11] border border-slate-900 rounded-2xl p-4">
                            <label class="block text-[10px] text-slate-400 mb-2 uppercase font-semibold">Default Monthly Spending Limit ($)</label>
                            <p class="text-[9px] text-slate-600 mb-2">The default maximum a card can spend per month when first issued.</p>
                            <div class="relative">
                                <span class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-500 text-xs font-bold">$</span>
                                <input type="number" name="default_monthly_limit" min="0" step="100" value="<?php echo htmlspecialchars($settings['virtual_cards']['default_monthly_limit'] ?? '5000'); ?>" class="bg-[#0E1626] border border-slate-800 text-white rounded-lg pl-6 pr-3 py-2 text-xs focus:outline-none w-full font-mono">
                            </div>
                        </div>

                        <!-- Max Cards Per User -->
                        <div class="bg-[#070A11] border border-slate-900 rounded-2xl p-4">
                            <label class="block text-[10px] text-slate-400 mb-2 uppercase font-semibold">Max Cards Per User</label>
                            <p class="text-[9px] text-slate-600 mb-2">The maximum number of virtual cards a single user can hold simultaneously.</p>
                            <input type="number" name="max_cards_per_user" min="1" max="10" value="<?php echo htmlspecialchars($settings['virtual_cards']['max_cards_per_user'] ?? '3'); ?>" class="bg-[#0E1626] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full font-mono">
                        </div>

                        <!-- Card Issue Fee -->
                        <div class="bg-[#070A11] border border-slate-900 rounded-2xl p-4">
                            <label class="block text-[10px] text-slate-400 mb-2 uppercase font-semibold">Card Issue Fee ($)</label>
                            <p class="text-[9px] text-slate-600 mb-2">The one-time fee deducted from user wallet when a new virtual card is issued. Set to 0 for free issuance.</p>
                            <div class="relative">
                                <span class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-500 text-xs font-bold">$</span>
                                <input type="number" name="issue_fee" min="0" step="0.01" value="<?php echo htmlspecialchars($settings['virtual_cards']['issue_fee'] ?? '0'); ?>" class="bg-[#0E1626] border border-slate-800 text-white rounded-lg pl-6 pr-3 py-2 text-xs focus:outline-none w-full font-mono">
                            </div>
                        </div>

                        <!-- Supported Networks -->
                        <div class="bg-[#070A11] border border-slate-900 rounded-2xl p-4">
                            <label class="block text-[10px] text-slate-400 mb-2 uppercase font-semibold">Supported Card Networks</label>
                            <p class="text-[9px] text-slate-600 mb-2">Comma-separated list of networks available to users (e.g. Visa,Mastercard).</p>
                            <input type="text" name="supported_networks" value="<?php echo htmlspecialchars($settings['virtual_cards']['supported_networks'] ?? 'Visa,Mastercard'); ?>" class="bg-[#0E1626] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full font-mono">
                        </div>

                        <!-- Toggle: Allow Freeze -->
                        <div class="flex justify-between items-center bg-[#070A11] border border-slate-900 rounded-2xl p-4">
                            <div>
                                <p class="text-xs font-bold text-white">Allow Card Freeze by User</p>
                                <p class="text-[9px] text-slate-500">Lets users temporarily freeze their own virtual cards to halt all transactions.</p>
                            </div>
                            <label class="relative inline-flex items-center cursor-pointer">
                                <input type="checkbox" name="allow_freeze" <?php echo ($settings['virtual_cards']['allow_freeze'] ?? 'on') === 'on' ? 'checked' : ''; ?> class="sr-only peer">
                                <div class="w-9 h-5 bg-slate-800 rounded-full peer peer-checked:after:translate-x-full after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-brand-emerald"></div>
                            </label>
                        </div>

                        <!-- Toggle: Require KYC -->
                        <div class="flex justify-between items-center bg-[#070A11] border border-slate-900 rounded-2xl p-4">
                            <div>
                                <p class="text-xs font-bold text-white">Require KYC to Issue Card</p>
                                <p class="text-[9px] text-slate-500">Users must pass identity verification before they can issue a virtual card.</p>
                            </div>
                            <label class="relative inline-flex items-center cursor-pointer">
                                <input type="checkbox" name="require_kyc" <?php echo ($settings['virtual_cards']['require_kyc'] ?? 'on') === 'on' ? 'checked' : ''; ?> class="sr-only peer">
                                <div class="w-9 h-5 bg-slate-800 rounded-full peer peer-checked:after:translate-x-full after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-brand-emerald"></div>
                            </label>
                        </div>

                    </div>

                    <!-- Information Panel -->
                    <div class="bg-brand-blue/5 border border-brand-blue/20 rounded-2xl p-4 flex gap-3">
                        <i class="fa-solid fa-circle-info text-brand-blue mt-0.5 flex-shrink-0"></i>
                        <div>
                            <p class="text-xs font-bold text-white">Virtual Card Module Notes</p>
                            <ul class="mt-1 space-y-1 text-[9px] text-slate-400 list-disc list-inside">
                                <li>Card credentials (number, CVV) are stored securely and only shown to users after explicit reveal requests.</li>
                                <li>Admin can view full credentials from the <strong class="text-white">Manage Cards</strong> panel for support purposes.</li>
                                <li>Frozen cards can be unfrozen by the user at any time (if enabled). Inactive cards can only be reactivated by admin.</li>
                                <li>The issue fee is deducted immediately from the user's wallet balance at card creation time.</li>
                            </ul>
                        </div>
                    </div>

                    <button type="submit" class="bg-brand-emerald text-white px-5 py-2.5 rounded-xl text-xs font-semibold hover:bg-emerald-600 transition shadow-md w-full">Save Virtual Card Settings</button>
                </form>

                <!-- Tab 3: Logo & Favicon -->
                <form id="form-settings-logo" class="settings-editor-form space-y-4 hidden">
                    <input type="hidden" name="page" value="logo">
                    <h3 class="font-display font-bold text-sm text-white border-b border-slate-900 pb-2">Branding Assets Management</h3>
                    
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                        <!-- Box 1: White Background Logo -->
                        <div class="bg-[#070A11] border border-slate-900 rounded-2xl p-4 flex flex-col justify-between space-y-3">
                            <div>
                                <h4 class="text-xs font-bold text-white">Logo for White Background</h4>
                                <p class="text-[9px] text-slate-500">Displayed in email newsletters and light themes.</p>
                            </div>
                            <div class="h-20 bg-slate-100 rounded-lg flex items-center justify-center border border-slate-200">
                                <span class="font-display font-black text-slate-900 text-lg">Apex<span class="text-emerald-500">Bank</span></span>
                            </div>
                            <div>
                                <input type="file" id="logo-light" class="hidden">
                                <button type="button" onclick="$('#logo-light').click()" class="w-full bg-[#0E1626] border border-slate-800 hover:bg-slate-800/80 text-white rounded-lg py-2 text-xs font-semibold transition">Upload Logo</button>
                            </div>
                        </div>

                        <!-- Box 2: Dark Background Logo -->
                        <div class="bg-[#070A11] border border-slate-900 rounded-2xl p-4 flex flex-col justify-between space-y-3">
                            <div>
                                <h4 class="text-xs font-bold text-white">Logo for Dark Background</h4>
                                <p class="text-[9px] text-slate-500">Used inside admin consoles and user dashboard views.</p>
                            </div>
                            <div class="h-20 bg-slate-950 rounded-lg flex items-center justify-center border border-slate-900">
                                <span class="font-display font-black text-white text-lg">Apex<span class="text-emerald-500">Bank</span></span>
                            </div>
                            <div>
                                <input type="file" id="logo-dark" class="hidden">
                                <button type="button" onclick="$('#logo-dark').click()" class="w-full bg-[#0E1626] border border-slate-800 hover:bg-slate-800/80 text-white rounded-lg py-2 text-xs font-semibold transition">Upload Logo</button>
                            </div>
                        </div>

                        <!-- Box 3: Favicon -->
                        <div class="bg-[#070A11] border border-slate-900 rounded-2xl p-4 flex flex-col justify-between space-y-3">
                            <div>
                                <h4 class="text-xs font-bold text-white">Platform Favicon</h4>
                                <p class="text-[9px] text-slate-500">Displayed inside user browser tabs. Preferred format: .png/.ico</p>
                            </div>
                            <div class="h-20 bg-[#0E1626] rounded-lg flex items-center justify-center border border-slate-900">
                                <span class="w-8 h-8 rounded-lg bg-gradient-to-tr from-brand-emerald to-brand-blue flex items-center justify-center text-white text-sm font-bold shadow-md">
                                    <i class="fa-solid fa-circle-nodes"></i>
                                </span>
                            </div>
                            <div>
                                <input type="file" id="favicon-upload" class="hidden">
                                <button type="button" onclick="$('#favicon-upload').click()" class="w-full bg-[#0E1626] border border-slate-800 hover:bg-slate-800/80 text-white rounded-lg py-2 text-xs font-semibold transition">Upload Favicon</button>
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="bg-brand-emerald text-white px-5 py-2.5 rounded-xl text-xs font-semibold hover:bg-emerald-600 transition shadow-md w-full">Update Logo & Favicon</button>
                </form>

                <!-- Tab 4: Social Login Settings -->
                <form id="form-settings-social" class="settings-editor-form space-y-6 hidden">
                    <input type="hidden" name="page" value="social">
                    
                    <div class="flex justify-between items-center border-b border-slate-900 pb-2">
                        <h3 class="font-display font-bold text-sm text-white">Social Login Configurations</h3>
                        <button type="button" id="btn-social-help" class="bg-[#070A11] border border-slate-800 hover:bg-slate-800 text-slate-400 hover:text-white px-3 py-1.5 rounded-lg text-[10px] font-semibold transition">
                            <i class="fa-solid fa-circle-info mr-1"></i> Help & Guides
                        </button>
                    </div>

                    <div class="space-y-4">
                        <!-- Google Settings -->
                        <div class="bg-[#070A11] border border-slate-900 rounded-2xl p-4 space-y-4">
                            <div class="flex justify-between items-center border-b border-slate-900/60 pb-2">
                                <span class="text-xs font-bold text-white flex items-center gap-2"><i class="fa-brands fa-google text-red-500"></i> Google Authentication</span>
                                <label class="relative inline-flex items-center cursor-pointer">
                                    <input type="checkbox" name="google_status" <?php echo ($settings['social']['google_status'] ?? 'off') === 'on' ? 'checked' : ''; ?> class="sr-only peer">
                                    <div class="w-9 h-5 bg-slate-800 rounded-full peer peer-checked:after:translate-x-full after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-brand-emerald"></div>
                                </label>
                            </div>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Client ID</label>
                                    <input type="text" name="google_client_id" value="<?php echo htmlspecialchars($settings['social']['google_client_id'] ?? ''); ?>" placeholder="Client ID string..." class="bg-[#0E1626] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full font-mono">
                                </div>
                                <div>
                                    <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Client Secret</label>
                                    <input type="password" name="google_client_secret" value="<?php echo htmlspecialchars($settings['social']['google_client_secret'] ?? ''); ?>" placeholder="Client Secret key..." class="bg-[#0E1626] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full font-mono">
                                </div>
                            </div>
                        </div>

                        <!-- Facebook Settings -->
                        <div class="bg-[#070A11] border border-slate-900 rounded-2xl p-4 space-y-4">
                            <div class="flex justify-between items-center border-b border-slate-900/60 pb-2">
                                <span class="text-xs font-bold text-white flex items-center gap-2"><i class="fa-brands fa-facebook text-blue-500"></i> Facebook OAuth Login</span>
                                <label class="relative inline-flex items-center cursor-pointer">
                                    <input type="checkbox" name="facebook_status" <?php echo ($settings['social']['facebook_status'] ?? 'off') === 'on' ? 'checked' : ''; ?> class="sr-only peer">
                                    <div class="w-9 h-5 bg-slate-800 rounded-full peer peer-checked:after:translate-x-full after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-brand-emerald"></div>
                                </label>
                            </div>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">App ID</label>
                                    <input type="text" name="facebook_app_id" value="<?php echo htmlspecialchars($settings['social']['facebook_app_id'] ?? ''); ?>" placeholder="App ID string..." class="bg-[#0E1626] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full font-mono">
                                </div>
                                <div>
                                    <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">App Secret</label>
                                    <input type="password" name="facebook_app_secret" value="<?php echo htmlspecialchars($settings['social']['facebook_app_secret'] ?? ''); ?>" placeholder="App Secret key..." class="bg-[#0E1626] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full font-mono">
                                </div>
                            </div>
                        </div>

                        <!-- LinkedIn Settings -->
                        <div class="bg-[#070A11] border border-slate-900 rounded-2xl p-4 space-y-4">
                            <div class="flex justify-between items-center border-b border-slate-900/60 pb-2">
                                <span class="text-xs font-bold text-white flex items-center gap-2"><i class="fa-brands fa-linkedin text-indigo-500"></i> LinkedIn Login Gateway</span>
                                <label class="relative inline-flex items-center cursor-pointer">
                                    <input type="checkbox" name="linkedin_status" <?php echo ($settings['social']['linkedin_status'] ?? 'off') === 'on' ? 'checked' : ''; ?> class="sr-only peer">
                                    <div class="w-9 h-5 bg-slate-800 rounded-full peer peer-checked:after:translate-x-full after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-brand-emerald"></div>
                                </label>
                            </div>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Client ID</label>
                                    <input type="text" name="linkedin_client_id" value="<?php echo htmlspecialchars($settings['social']['linkedin_client_id'] ?? ''); ?>" placeholder="Client ID string..." class="bg-[#0E1626] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full font-mono">
                                </div>
                                <div>
                                    <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Client Secret</label>
                                    <input type="password" name="linkedin_client_secret" value="<?php echo htmlspecialchars($settings['social']['linkedin_client_secret'] ?? ''); ?>" placeholder="Client Secret key..." class="bg-[#0E1626] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full font-mono">
                                </div>
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="bg-brand-emerald text-white px-5 py-2.5 rounded-xl text-xs font-semibold hover:bg-emerald-600 transition shadow-md w-full">Save Social Settings</button>
                </form>

                <!-- Tab 5: KYC Form Builder -->
                <form id="form-settings-kyc" class="settings-editor-form space-y-4 hidden">
                    <input type="hidden" name="page" value="kyc_form">
                    
                    <div class="flex justify-between items-center border-b border-slate-900 pb-2">
                        <div>
                            <h3 class="font-display font-bold text-sm text-white">Know Your Customer (KYC) Form Builder</h3>
                            <p class="text-[10px] text-slate-500">Configure client questionnaire and document requirements.</p>
                        </div>
                        <button type="button" id="btn-add-kyc-field" class="bg-brand-emerald text-white px-3 py-1.5 rounded-lg text-[10px] font-semibold transition hover:bg-emerald-600 flex items-center gap-1">
                            <i class="fa-solid fa-plus text-[8px]"></i> Add Field
                        </button>
                    </div>

                    <!-- KYC Fields Container -->
                    <div class="space-y-3" id="kyc-builder-fields-container">
                        <!-- Loaded Dynamically in JS -->
                    </div>

                    <button type="submit" class="bg-brand-emerald text-white px-5 py-2.5 rounded-xl text-xs font-semibold hover:bg-emerald-600 transition shadow-md w-full">Save KYC Form Config</button>
                </form>

                <!-- Tab 6: Referral Settings -->
                <form id="form-settings-referral" class="settings-editor-form space-y-4 hidden">
                    <input type="hidden" name="page" value="referral_config">
                    <h3 class="font-display font-bold text-sm text-white border-b border-slate-900 pb-2">Referral Program & Commission Settings</h3>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Commission Count</label>
                            <input type="number" name="commission_count" value="<?php echo htmlspecialchars($settings['referral_config']['commission_count'] ?? '3'); ?>" placeholder="Max commission payouts per user..." class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full font-mono">
                            <p class="text-[9px] text-slate-500 mt-1">Limitation on the number of times a referrer receives a commission from a single referee's repeated deposits.</p>
                        </div>
                        <div>
                            <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Number of Referral Levels</label>
                            <input type="number" id="referral-levels-count" name="levels_count" value="<?php echo htmlspecialchars($settings['referral_config']['levels_count'] ?? '3'); ?>" min="1" max="10" placeholder="Number of levels..." class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full font-mono">
                            <p class="text-[9px] text-slate-500 mt-1">Defines how many steps deep in the referral network the commission payouts will travel.</p>
                        </div>
                    </div>

                    <!-- Dynamic Levels Commission Percentage Fields -->
                    <div class="border-t border-slate-900 pt-4 space-y-3">
                        <h4 class="text-xs font-bold text-white uppercase"><i class="fa-solid fa-percent text-brand-emerald mr-1 text-[10px]"></i> Commission Percentages by Level</h4>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4" id="referral-levels-container">
                            <!-- Populated Dynamically in JS -->
                        </div>
                    </div>

                    <button type="submit" class="bg-brand-emerald text-white px-5 py-2.5 rounded-xl text-xs font-semibold hover:bg-emerald-600 transition shadow-md w-full">Save Referral Settings</button>
                </form>

            </div>
        </main>
    </div>
</div>

<!-- HELP MODALS / DIALOGS -->
<!-- Social Auth Help Dialog -->
<div id="social-help-modal" class="hidden fixed inset-0 z-50 bg-black/80 backdrop-blur-sm justify-center items-center p-4 modal-container">
    <div class="bg-[#0E1626] border border-slate-800 rounded-3xl w-full max-w-md p-6 shadow-2xl space-y-4 text-slate-350">
        <div class="flex justify-between items-start border-b border-slate-900 pb-3">
            <h3 class="font-display font-bold text-sm text-white"><i class="fa-solid fa-circle-question text-brand-blue mr-1.5"></i> Social API Setup Instructions</h3>
            <button class="w-7 h-7 rounded-lg hover:bg-slate-800 text-slate-400 flex items-center justify-center modal-close-btn">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        
        <div class="space-y-3 text-xs leading-relaxed max-h-80 overflow-y-auto pr-1">
            <div>
                <strong class="text-white block mb-1">Google OAuth Integration:</strong>
                <ol class="list-decimal pl-4 space-y-1 text-slate-400">
                    <li>Open <a href="https://console.cloud.google.com" target="_blank" class="text-brand-emerald hover:underline">Google Cloud Console</a>.</li>
                    <li>Create/Select your project, go to APIs & Services > OAuth Consent Screen.</li>
                    <li>Go to Credentials, create OAuth Client ID.</li>
                    <li>Configure Authorized Redirect URIs as: <code class="bg-[#070A11] px-1 py-0.2 rounded font-mono text-[10px]">https://yourdomain.com/login/google/callback</code>.</li>
                </ol>
            </div>
            <div>
                <strong class="text-white block mb-1">Facebook Login Integration:</strong>
                <ol class="list-decimal pl-4 space-y-1 text-slate-400">
                    <li>Go to <a href="https://developers.facebook.com" target="_blank" class="text-brand-emerald hover:underline">Meta for Developers</a>.</li>
                    <li>Create an app, set up Facebook Login product.</li>
                    <li>Configure client OAuth redirect settings with your callback URL.</li>
                </ol>
            </div>
            <div>
                <strong class="text-white block mb-1">LinkedIn Gateway Setup:</strong>
                <ol class="list-decimal pl-4 space-y-1 text-slate-400">
                    <li>Open <a href="https://developer.linkedin.com" target="_blank" class="text-brand-emerald hover:underline">LinkedIn Developer Portal</a>.</li>
                    <li>Create an application, associate your company page.</li>
                    <li>Request "Sign In with LinkedIn" product access and paste client credentials.</li>
                </ol>
            </div>
        </div>
        <button class="w-full bg-brand-emerald hover:bg-emerald-600 text-white font-semibold py-2 rounded-xl text-xs transition modal-close-btn">
            Close Guideline Panel
        </button>
    </div>
</div>

<script>
window.referralConfig = <?php echo json_encode($settings['referral_config'] ?? []); ?>;
window.kycFieldsRaw = <?php echo json_encode($kyc_fields); ?>;

$(document).ready(function() {
    // Navigation Tabs
    $('.settings-tab-btn').on('click', function() {
        const tab = $(this).data('tab');
        
        // Buttons active style toggle
        $('.settings-tab-btn').removeClass('bg-brand-emerald text-white').addClass('text-slate-400 hover:bg-slate-800 hover:text-slate-200');
        $(this).addClass('bg-brand-emerald text-white').removeClass('text-slate-400 hover:bg-slate-800 hover:text-slate-200');
        
        // Forms toggle
        $('.settings-editor-form').addClass('hidden');
        $(`#form-settings-${tab}`).removeClass('hidden');
    });

    // Handle AJAX submitting for settings forms
    $('.settings-editor-form').on('submit', function(e) {
        e.preventDefault();
        const form = $(this);
        const submitBtn = form.find('[type="submit"]');
        const originalHtml = submitBtn.html();
        
        submitBtn.prop('disabled', true).html('<i class="fa-solid fa-spinner animate-spin mr-1"></i> Syncing console...');
        
        $.ajax({
            url: 'save_settings.php',
            type: 'POST',
            data: form.serialize(),
            success: function(response) {
                submitBtn.prop('disabled', false).html(originalHtml);
                if (response.status === 'success') {
                    window.showToast('Settings Saved', response.message, 'success');
                    // If saving referral configs, update local caches
                    if (form.attr('id') === 'form-settings-referral') {
                        const count = parseInt($('#referral-levels-count').val()) || 0;
                        for (let i = 1; i <= count; i++) {
                            const name = `level_${i}_percent`;
                            window.referralConfig[name] = form.find(`[name="${name}"]`).val();
                        }
                    }
                } else {
                    window.showToast('Save Failed', response.message, 'danger');
                }
            },
            error: function() {
                submitBtn.prop('disabled', false).html(originalHtml);
                window.showToast('API Error', 'Failed to communicate with settings controller.', 'danger');
            }
        });
    });

    // 1. Social Help dialog triggers
    $('#btn-social-help').on('click', function() {
        $('#social-help-modal').removeClass('hidden').addClass('flex');
    });
    $('.modal-close-btn').on('click', function() {
        $('.modal-container').addClass('hidden').removeClass('flex');
    });

    // 2. Dynamic Referral Levels render
    function renderReferralLevels(count) {
        const container = $('#referral-levels-container');
        container.empty();
        if (count < 1) return;
        
        for (let i = 1; i <= count; i++) {
            const key = `level_${i}_percent`;
            const val = window.referralConfig[key] || '0';
            container.append(`
                <div class="bg-[#070A11] border border-slate-900 rounded-2xl p-4">
                    <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Level ${i} Commission</label>
                    <div class="relative flex items-center">
                        <input type="number" name="${key}" value="${val}" min="0" max="100" step="any" required placeholder="0" class="bg-[#0E1626] border border-slate-800 text-white rounded-lg pl-3 pr-8 py-2 text-xs focus:outline-none w-full font-mono">
                        <span class="absolute right-3 text-slate-500 text-xs font-semibold">%</span>
                    </div>
                </div>
            `);
        }
    }
    
    // Initial referral render
    renderReferralLevels(parseInt($('#referral-levels-count').val()) || 3);
    
    // Change listener on levels count
    $('#referral-levels-count').on('input change', function() {
        const val = parseInt($(this).val()) || 0;
        renderReferralLevels(val);
    });

    // 3. Dynamic KYC Form Builder
    let kycMaxIndex = 0;
    
    function renderKycFieldRow(index, name, type, required) {
        const container = $('#kyc-builder-fields-container');
        const reqChecked = required === 'on' ? 'checked' : '';
        
        const rowHtml = `
            <div class="grid grid-cols-1 md:grid-cols-12 gap-3 bg-[#070A11] border border-slate-900 rounded-2xl p-4 items-center kyc-field-row" data-index="${index}">
                <!-- Input Name -->
                <div class="md:col-span-5">
                    <label class="block text-[9px] text-slate-500 mb-1 uppercase font-semibold">Field Name</label>
                    <input type="text" name="field_${index}_name" value="${name}" required placeholder="Field label (e.g. Passport Proof)" class="bg-[#0E1626] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full font-semibold">
                </div>
                
                <!-- Type Selection -->
                <div class="md:col-span-3">
                    <label class="block text-[9px] text-slate-500 mb-1 uppercase font-semibold">Input Type</label>
                    <select name="field_${index}_type" class="bg-[#0E1626] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full">
                        <option value="text" ${type === 'text' ? 'selected' : ''}>Short Text</option>
                        <option value="textarea" ${type === 'textarea' ? 'selected' : ''}>Text Area</option>
                        <option value="date" ${type === 'date' ? 'selected' : ''}>Date Input</option>
                        <option value="file" ${type === 'file' ? 'selected' : ''}>Document Upload (File)</option>
                    </select>
                </div>
                
                <!-- Required Checkbox -->
                <div class="md:col-span-2 flex items-center justify-start md:justify-center pt-3 md:pt-0">
                    <label class="flex items-center gap-2 cursor-pointer mt-3">
                        <input type="hidden" name="field_${index}_required" value="off">
                        <input type="checkbox" name="field_${index}_required" value="on" ${reqChecked} class="w-4 h-4 text-brand-emerald bg-slate-950 border-slate-800 rounded focus:ring-brand-emerald">
                        <span class="text-xs font-semibold text-white">Required</span>
                    </label>
                </div>

                <!-- Delete Action -->
                <div class="md:col-span-2 flex items-center justify-end mt-3 md:mt-0">
                    <button type="button" class="w-full md:w-auto bg-red-500/10 hover:bg-red-500 text-red-400 hover:text-white px-3 py-2 rounded-lg text-xs font-semibold transition border border-red-500/25 flex items-center justify-center gap-1 btn-delete-kyc-row">
                        <i class="fa-solid fa-trash-can text-[10px]"></i> Delete
                    </button>
                </div>
            </div>
        `;
        container.append(rowHtml);
        if (index > kycMaxIndex) kycMaxIndex = index;
    }

    // Populate initial KYC fields
    Object.entries(window.kycFieldsRaw).forEach(([idx, f]) => {
        renderKycFieldRow(parseInt(idx), f.name || '', f.type || 'text', f.required || 'off');
    });

    // Add KYC field row click
    $('#btn-add-kyc-field').on('click', function() {
        kycMaxIndex++;
        renderKycFieldRow(kycMaxIndex, '', 'text', 'off');
    });

    // Delete KYC field row click
    $(document).on('click', '.btn-delete-kyc-row', function() {
        $(this).closest('.kyc-field-row').remove();
    });
});
</script>

<script src="../assets/js/app.js"></script>
</body>
</html>
