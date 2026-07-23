<?php
require_once '../includes/admin_auth_check.php';
$page_title = "Notification Settings | ApexBank Console";
$path_prefix = "../";
include '../includes/head.php';


// Helper to get notifications settings
function getNotiSetting($pdo, $key, $default = '') {
    $stmt = $pdo->prepare("SELECT setting_value FROM settings WHERE category = 'notifications' AND setting_key = ?");
    $stmt->execute([$key]);
    return $stmt->fetchColumn() ?: $default;
}

$from_name       = getNotiSetting($pdo, 'mail_from_name', 'ApexBank Operations');
$from_email      = getNotiSetting($pdo, 'mail_from_email', 'no-reply@apexbank.com');
$global_template = getNotiSetting($pdo, 'mail_global_template', '');
$mail_driver     = getNotiSetting($pdo, 'mail_driver', 'php_mail');

$smtp_host       = getNotiSetting($pdo, 'smtp_host', 'smtp.mailtrap.io');
$smtp_port       = getNotiSetting($pdo, 'smtp_port', '2525');
$smtp_username   = getNotiSetting($pdo, 'smtp_username', 'smtp_user_demo');
$smtp_encryption = getNotiSetting($pdo, 'smtp_encryption', 'tls');

$sendgrid_key    = getNotiSetting($pdo, 'sendgrid_api_key', '');
$mailjet_key     = getNotiSetting($pdo, 'mailjet_api_key', '');
$mailjet_secret  = getNotiSetting($pdo, 'mailjet_api_secret', '');

// Fetch all templates
$templates = $pdo->query("SELECT * FROM notification_templates ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);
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
                        <i class="fa-solid fa-bullhorn text-brand-emerald text-lg"></i> Notification Settings
                    </h1>
                    <p class="text-xs text-slate-500 mt-0.5">Configure global email layouts, deliverability servers, and custom templates.</p>
                </div>
            </div>

            <!-- Tabs selector -->
            <div class="flex gap-1 bg-[#0E1626] border border-slate-900 rounded-xl p-1 w-fit">
                <button class="nav-tab active-tab px-5 py-1.5 rounded-lg text-xs font-semibold transition" data-tab="global">
                    <i class="fa-solid fa-envelope-open-text mr-1"></i> Global Template
                </button>
                <button class="nav-tab px-5 py-1.5 rounded-lg text-xs font-semibold transition" data-tab="driver">
                    <i class="fa-solid fa-paper-plane mr-1"></i> Email Setting
                </button>
                <button class="nav-tab px-5 py-1.5 rounded-lg text-xs font-semibold transition" data-tab="templates">
                    <i class="fa-solid fa-list mr-1"></i> Notification Templates
                </button>
            </div>

            <!-- ── TAB 1: GLOBAL TEMPLATE ── -->
            <div id="tab-global" class="space-y-6">
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                    <form id="form-global-template" class="lg:col-span-2 bg-[#0E1626] border border-slate-900 rounded-3xl p-6 shadow-premium space-y-4">
                        <input type="hidden" name="action" value="save_global_template">
                        <h3 class="font-display font-bold text-sm text-white border-b border-slate-900 pb-2">Global Email Template</h3>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Email Sent From - Name *</label>
                                <input type="text" name="mail_from_name" required value="<?php echo htmlspecialchars($from_name); ?>" class="w-full bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none focus:border-brand-emerald" placeholder="e.g. ApexBank Operations">
                            </div>
                            <div>
                                <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Email Sent From - Email *</label>
                                <input type="email" name="mail_from_email" required value="<?php echo htmlspecialchars($from_email); ?>" class="w-full bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none focus:border-brand-emerald font-mono" placeholder="e.g. no-reply@apexbank.com">
                            </div>
                        </div>

                        <div>
                            <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Email Body HTML Wrapper *</label>
                            <textarea name="mail_global_template" rows="12" required class="w-full bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none focus:border-brand-emerald font-mono resize-y" placeholder="Use HTML wrapping with {{message}} tag..."><?php echo htmlspecialchars($global_template); ?></textarea>
                            <p class="text-[9px] text-slate-600 mt-1">Must contain the <code>{{message}}</code> tag where the specific event message will be injected.</p>
                        </div>

                        <button type="submit" class="w-full bg-brand-emerald hover:bg-emerald-600 text-white font-semibold py-2.5 rounded-xl text-xs shadow transition">
                            <i class="fa-solid fa-floppy-disk mr-1"></i> Save Global Template
                        </button>
                    </form>

                    <!-- Shortcodes card -->
                    <div class="bg-[#0E1626] border border-slate-900 rounded-3xl p-6 shadow-premium space-y-4">
                        <h3 class="font-display font-bold text-sm text-white border-b border-slate-900 pb-2">Global Short Codes</h3>
                        <p class="text-xs text-slate-500">You can use these placeholders inside your global layout to dynamically inject system details.</p>
                        
                        <div class="space-y-3 pt-2">
                            <div class="bg-[#070A11] p-3 rounded-xl border border-slate-900/60">
                                <code class="text-brand-emerald font-semibold text-xs font-mono">{{message}}</code>
                                <p class="text-[10px] text-slate-500 mt-0.5">The main content of the triggered notification.</p>
                            </div>
                            <div class="bg-[#070A11] p-3 rounded-xl border border-slate-900/60">
                                <code class="text-brand-emerald font-semibold text-xs font-mono">{{user_name}}</code>
                                <p class="text-[10px] text-slate-500 mt-0.5">The recipient's full name.</p>
                            </div>
                            <div class="bg-[#070A11] p-3 rounded-xl border border-slate-900/60">
                                <code class="text-brand-emerald font-semibold text-xs font-mono">{{site_title}}</code>
                                <p class="text-[10px] text-slate-500 mt-0.5">The name of the site (loaded from General Settings).</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ── TAB 2: EMAIL DELIVERY DRIVER ── -->
            <div id="tab-driver" class="hidden">
                <form id="form-email-setting" class="max-w-3xl bg-[#0E1626] border border-slate-900 rounded-3xl p-6 shadow-premium space-y-6">
                    <input type="hidden" name="action" value="save_email_setting">
                    
                    <div>
                        <h3 class="font-display font-bold text-sm text-white border-b border-slate-900 pb-2">Email Setting</h3>
                        <p class="text-xs text-slate-500 mt-1">Select the mail driver to send notifications from the platform.</p>
                    </div>

                    <!-- Driver Cards Selector -->
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                        <label class="driver-card flex flex-col items-center justify-center p-4 bg-[#070A11] border border-slate-900 rounded-2xl cursor-pointer hover:border-brand-emerald/45 transition">
                            <input type="radio" name="mail_driver" value="php_mail" <?php echo $mail_driver === 'php_mail' ? 'checked' : ''; ?> class="hidden driver-radio">
                            <i class="fa-solid fa-code text-lg text-slate-600 mb-2 driver-icon"></i>
                            <span class="text-xs font-bold text-slate-400 font-display">PHP Mail</span>
                        </label>
                        <label class="driver-card flex flex-col items-center justify-center p-4 bg-[#070A11] border border-slate-900 rounded-2xl cursor-pointer hover:border-brand-emerald/45 transition">
                            <input type="radio" name="mail_driver" value="smtp" <?php echo $mail_driver === 'smtp' ? 'checked' : ''; ?> class="hidden driver-radio">
                            <i class="fa-solid fa-server text-lg text-slate-600 mb-2 driver-icon"></i>
                            <span class="text-xs font-bold text-slate-400 font-display">SMTP Server</span>
                        </label>
                        <label class="driver-card flex flex-col items-center justify-center p-4 bg-[#070A11] border border-slate-900 rounded-2xl cursor-pointer hover:border-brand-emerald/45 transition">
                            <input type="radio" name="mail_driver" value="sendgrid" <?php echo $mail_driver === 'sendgrid' ? 'checked' : ''; ?> class="hidden driver-radio">
                            <i class="fa-solid fa-circle-nodes text-lg text-slate-600 mb-2 driver-icon"></i>
                            <span class="text-xs font-bold text-slate-400 font-display">SendGrid</span>
                        </label>
                        <label class="driver-card flex flex-col items-center justify-center p-4 bg-[#070A11] border border-slate-900 rounded-2xl cursor-pointer hover:border-brand-emerald/45 transition">
                            <input type="radio" name="mail_driver" value="mailjet" <?php echo $mail_driver === 'mailjet' ? 'checked' : ''; ?> class="hidden driver-radio">
                            <i class="fa-solid fa-paper-plane text-lg text-slate-600 mb-2 driver-icon"></i>
                            <span class="text-xs font-bold text-slate-400 font-display">Mailjet</span>
                        </label>
                    </div>

                    <!-- SMTP inputs -->
                    <div id="driver-smtp-fields" class="driver-fields hidden space-y-4 pt-2 border-t border-slate-900">
                        <p class="text-xs font-bold text-white uppercase tracking-wider font-display">SMTP Configurations</p>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">SMTP Host Address *</label>
                                <input type="text" name="smtp_host" value="<?php echo htmlspecialchars($smtp_host); ?>" class="w-full bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none focus:border-brand-emerald font-mono" placeholder="smtp.domain.com">
                            </div>
                            <div>
                                <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">SMTP Port *</label>
                                <input type="text" name="smtp_port" value="<?php echo htmlspecialchars($smtp_port); ?>" class="w-full bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none focus:border-brand-emerald font-mono" placeholder="587">
                            </div>
                            <div>
                                <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">SMTP Username *</label>
                                <input type="text" name="smtp_username" value="<?php echo htmlspecialchars($smtp_username); ?>" class="w-full bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none focus:border-brand-emerald font-mono" placeholder="user@domain.com">
                            </div>
                            <div>
                                <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">SMTP Password</label>
                                <input type="password" name="smtp_password" class="w-full bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none focus:border-brand-emerald font-mono" placeholder="••••••••••••">
                                <p class="text-[8px] text-slate-600 mt-1">Leave blank to keep current password.</p>
                            </div>
                            <div>
                                <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Encryption</label>
                                <select name="smtp_encryption" class="w-full bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none focus:border-brand-emerald">
                                    <option value="none" <?php echo $smtp_encryption === 'none' ? 'selected' : ''; ?>>None (Standard)</option>
                                    <option value="ssl" <?php echo $smtp_encryption === 'ssl' ? 'selected' : ''; ?>>SSL</option>
                                    <option value="tls" <?php echo $smtp_encryption === 'tls' ? 'selected' : ''; ?>>TLS</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- SendGrid inputs -->
                    <div id="driver-sendgrid-fields" class="driver-fields hidden space-y-4 pt-2 border-t border-slate-900">
                        <p class="text-xs font-bold text-white uppercase tracking-wider font-display">SendGrid API Configs</p>
                        <div>
                            <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">SendGrid API Key</label>
                            <input type="password" name="sendgrid_api_key" class="w-full bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none focus:border-brand-emerald font-mono" placeholder="<?php echo $sendgrid_key ? '••••••••••••••••••••' : 'Enter SG API Key'; ?>">
                            <?php if ($sendgrid_key): ?><p class="text-[8px] text-emerald-500/80 mt-1">API Key is configured. Leave empty to keep.</p><?php endif; ?>
                        </div>
                    </div>

                    <!-- Mailjet inputs -->
                    <div id="driver-mailjet-fields" class="driver-fields hidden space-y-4 pt-2 border-t border-slate-900">
                        <p class="text-xs font-bold text-white uppercase tracking-wider font-display">Mailjet Configurations</p>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Mailjet API Key *</label>
                                <input type="text" name="mailjet_api_key" value="<?php echo htmlspecialchars($mailjet_key); ?>" class="w-full bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none focus:border-brand-emerald font-mono" placeholder="Enter API Key">
                            </div>
                            <div>
                                <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Mailjet Secret API Key</label>
                                <input type="password" name="mailjet_api_secret" class="w-full bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none focus:border-brand-emerald font-mono" placeholder="<?php echo $mailjet_secret ? '••••••••••••••••••••' : 'Enter Secret Key'; ?>">
                                <?php if ($mailjet_secret): ?><p class="text-[8px] text-emerald-500/80 mt-1">API Secret configured. Leave empty to keep.</p><?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="w-full bg-brand-emerald hover:bg-emerald-600 text-white font-semibold py-2.5 rounded-xl text-xs shadow transition">
                        <i class="fa-solid fa-floppy-disk mr-1"></i> Save Email Setting
                    </button>
                </form>
            </div>

            <!-- ── TAB 3: NOTIFICATION TEMPLATES ── -->
            <div id="tab-templates" class="hidden">
                <div class="bg-[#0E1626] border border-slate-900 rounded-3xl shadow-premium overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead>
                                <tr class="text-[10px] text-slate-500 uppercase tracking-wider bg-[#0c1220] border-b border-slate-900">
                                    <th class="px-5 py-3.5 font-semibold">Event Name</th>
                                    <th class="px-5 py-3.5 font-semibold">Email Subject</th>
                                    <th class="px-5 py-3.5 font-semibold text-center">Channels</th>
                                    <th class="px-5 py-3.5 font-semibold text-right">Action</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-900/60">
                                <?php foreach ($templates as $t):
                                    $email_act = $t['email_status'] === 'Active';
                                    $sms_act   = $t['sms_status'] === 'Active';
                                    $push_act  = $t['push_status'] === 'Active';
                                ?>
                                <tr class="hover:bg-[#111B2E]/30 transition duration-150">
                                    <td class="px-5 py-4">
                                        <p class="font-bold text-white text-xs"><?php echo htmlspecialchars($t['name']); ?></p>
                                        <p class="text-[9px] text-slate-600 font-mono mt-0.5"><?php echo htmlspecialchars($t['template_key']); ?></p>
                                    </td>
                                    <td class="px-5 py-4 text-slate-400">
                                        <?php echo htmlspecialchars($t['subject']); ?>
                                    </td>
                                    <td class="px-5 py-4 text-center">
                                        <div class="flex items-center justify-center gap-1.5">
                                            <span class="text-[8px] font-bold px-1.5 py-0.5 rounded <?php echo $email_act ? 'bg-emerald-500/10 text-brand-emerald border border-brand-emerald/10' : 'bg-slate-800 text-slate-500'; ?>">Email</span>
                                            <span class="text-[8px] font-bold px-1.5 py-0.5 rounded <?php echo $sms_act ? 'bg-blue-500/10 text-brand-blue border border-brand-blue/10' : 'bg-slate-800 text-slate-500'; ?>">SMS</span>
                                            <span class="text-[8px] font-bold px-1.5 py-0.5 rounded <?php echo $push_act ? 'bg-amber-500/10 text-amber-400 border border-amber-500/10' : 'bg-slate-800 text-slate-500'; ?>">Push</span>
                                        </div>
                                    </td>
                                    <td class="px-5 py-4 text-right">
                                        <button class="btn-edit-template text-[10px] font-semibold bg-[#070A11] border border-slate-800 text-slate-350 hover:text-white hover:border-slate-600 px-3 py-1.5 rounded-lg transition"
                                            data-id="<?php echo $t['id']; ?>">
                                            <i class="fa-solid fa-sliders mr-1"></i> Edit Template
                                        </button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </main>
    </div>
</div>

<!-- ════════════════════════════════
     MODAL: Customize Event Template
     ════════════════════════════════ -->
<div id="modal-template" class="fixed inset-0 z-50 hidden bg-black/60 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-[#0E1626] border border-slate-800 rounded-3xl w-full max-w-2xl shadow-2xl flex flex-col max-h-[92vh]">
        <div class="flex items-center justify-between px-6 py-4 border-b border-slate-900 flex-shrink-0">
            <h3 class="font-display font-bold text-white text-sm flex items-center gap-2">
                <i class="fa-solid fa-sliders text-brand-emerald"></i> Configure Event Notification Template
            </h3>
            <button id="close-modal" class="text-slate-400 hover:text-white"><i class="fa-solid fa-xmark text-lg"></i></button>
        </div>
        
        <form id="form-template" class="overflow-hidden flex flex-col flex-grow">
            <input type="hidden" name="action" value="save_notification_template">
            <input type="hidden" name="id" id="template-id">

            <!-- Sub-tabs within modal -->
            <div class="flex gap-1 px-6 pt-4 border-b border-slate-900 pb-2 bg-[#0E1626] flex-shrink-0">
                <button type="button" class="modal-sub-tab active-sub-tab px-4 py-1.5 rounded-lg text-xs font-semibold" data-sub="email">
                    <i class="fa-solid fa-envelope mr-1"></i> Email Config
                </button>
                <button type="button" class="modal-sub-tab px-4 py-1.5 rounded-lg text-xs font-semibold" data-sub="sms">
                    <i class="fa-solid fa-message mr-1"></i> SMS Config
                </button>
                <button type="button" class="modal-sub-tab px-4 py-1.5 rounded-lg text-xs font-semibold" data-sub="push">
                    <i class="fa-solid fa-bell mr-1"></i> Push Config
                </button>
            </div>

            <!-- Tab Contents -->
            <div class="overflow-y-auto p-6 space-y-4 flex-grow">
                <!-- Shortcodes references -->
                <div class="bg-[#070A11] border border-slate-900 rounded-2xl p-4">
                    <p class="text-[9px] text-slate-500 uppercase tracking-widest font-semibold font-display mb-2">Available Dynamic Shortcodes</p>
                    <div id="modal-shortcodes-list" class="flex flex-wrap gap-1.5"></div>
                </div>

                <!-- SUB TAB: Email -->
                <div id="sub-email" class="modal-sub-content space-y-4">
                    <div class="flex justify-between items-center bg-[#070A11] border border-slate-900 rounded-xl px-4 py-3">
                        <div>
                            <p class="text-xs font-bold text-white">Email Channel Dispatch</p>
                            <p class="text-[10px] text-slate-500 mt-0.5">Send transaction email notifications to members.</p>
                        </div>
                        <select name="email_status" id="template-email-status" class="bg-[#0e1626] border border-slate-800 text-white rounded-lg px-2.5 py-1 text-xs focus:outline-none focus:border-brand-emerald">
                            <option value="Active">Active</option>
                            <option value="Inactive">Inactive</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Email Subject *</label>
                        <input type="text" name="subject" id="template-subject" required class="w-full bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none focus:border-brand-emerald" placeholder="Email subject">
                    </div>
                    <div>
                        <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Email Body HTML *</label>
                        <textarea name="email_body" id="template-email-body" rows="8" required class="w-full bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none focus:border-brand-emerald font-mono resize-y" placeholder="Email template message..."></textarea>
                    </div>
                </div>

                <!-- SUB TAB: SMS -->
                <div id="sub-sms" class="modal-sub-content hidden space-y-4">
                    <div class="flex justify-between items-center bg-[#070A11] border border-slate-900 rounded-xl px-4 py-3">
                        <div>
                            <p class="text-xs font-bold text-white">SMS Channel Dispatch</p>
                            <p class="text-[10px] text-slate-500 mt-0.5">Send direct text alert messages to the user's mobile number.</p>
                        </div>
                        <select name="sms_status" id="template-sms-status" class="bg-[#0e1626] border border-slate-800 text-white rounded-lg px-2.5 py-1 text-xs focus:outline-none focus:border-brand-emerald">
                            <option value="Active">Active</option>
                            <option value="Inactive">Inactive</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">SMS Body Text</label>
                        <textarea name="sms_body" id="template-sms-body" rows="6" class="w-full bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none focus:border-brand-emerald resize-y" placeholder="Enter SMS text alert message..."></textarea>
                    </div>
                </div>

                <!-- SUB TAB: Push -->
                <div id="sub-push" class="modal-sub-content hidden space-y-4">
                    <div class="flex justify-between items-center bg-[#070A11] border border-slate-900 rounded-xl px-4 py-3">
                        <div>
                            <p class="text-xs font-bold text-white">Push Alert Dispatch</p>
                            <p class="text-[10px] text-slate-500 mt-0.5">Display push notification banners in the client dashboard.</p>
                        </div>
                        <select name="push_status" id="template-push-status" class="bg-[#0e1626] border border-slate-800 text-white rounded-lg px-2.5 py-1 text-xs focus:outline-none focus:border-brand-emerald">
                            <option value="Active">Active</option>
                            <option value="Inactive">Inactive</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Push Message Alert</label>
                        <textarea name="push_message" id="template-push-body" rows="6" class="w-full bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none focus:border-brand-emerald resize-y" placeholder="Enter push notification banner text..."></textarea>
                    </div>
                </div>
            </div>

            <!-- Footer actions -->
            <div class="px-6 pb-6 border-t border-slate-900 pt-4 bg-[#0E1626] flex-shrink-0">
                <button type="submit" class="w-full bg-brand-emerald hover:bg-emerald-600 text-white font-semibold py-2.5 rounded-xl text-xs shadow transition">
                    <i class="fa-solid fa-floppy-disk mr-1"></i> Save Template Configuration
                </button>
            </div>
        </form>
    </div>
</div>

<style>
.active-tab { background:#10b981; color:#fff; }
.nav-tab:not(.active-tab) { color:#94a3b8; }
.nav-tab:not(.active-tab):hover { color:#fff; }

.active-sub-tab { background:#10b981; color:#fff; }
.modal-sub-tab:not(.active-sub-tab) { color:#94a3b8; }
.modal-sub-tab:not(.active-sub-tab):hover { color:#fff; }

/* Dynamic driver card styles */
.driver-card-active {
    border-color: #10b981 !important;
}
.driver-card-active .driver-icon {
    color: #10b981 !important;
}
.driver-card-active span {
    color: #fff !important;
}
</style>

<script>
$(document).ready(function() {

    // ── Primary Workspace Tabs ───────────────────────────────────
    $('.nav-tab').on('click', function() {
        const tab = $(this).data('tab');
        $('.nav-tab').removeClass('active-tab');
        $(this).addClass('active-tab');
        $('#tab-global, #tab-driver, #tab-templates').addClass('hidden');
        $('#tab-' + tab).removeClass('hidden');
    });

    // ── Email Driver Card Selectors ──────────────────────────────
    function updateDriverUI() {
        $('.driver-card').removeClass('driver-card-active');
        const checked = $('input[name="mail_driver"]:checked');
        checked.closest('.driver-card').addClass('driver-card-active');

        const driver = checked.val();
        $('.driver-fields').addClass('hidden');
        $(`#driver-${driver}-fields`).removeClass('hidden');
    }
    $('.driver-radio').on('change', updateDriverUI);
    updateDriverUI(); // run once on boot

    // ── Submit Global Email Template ─────────────────────────────
    $('#form-global-template').on('submit', function(e) {
        e.preventDefault();
        const btn = $(this).find('button[type=submit]').prop('disabled', true).text('Saving…');
        $.post('save_notifications.php', $(this).serialize(), function(res) {
            if (res.success) {
                window.showToast('Template Saved', res.message, 'success');
            } else {
                window.showToast('Error', res.message, 'error');
            }
            btn.prop('disabled', false).html('<i class="fa-solid fa-floppy-disk mr-1"></i> Save Global Template');
        }, 'json');
    });

    // ── Submit Email Delivery Settings ───────────────────────────
    $('#form-email-setting').on('submit', function(e) {
        e.preventDefault();
        const btn = $(this).find('button[type=submit]').prop('disabled', true).text('Saving…');
        $.post('save_notifications.php', $(this).serialize(), function(res) {
            if (res.success) {
                window.showToast('Settings Saved', res.message, 'success');
            } else {
                window.showToast('Error', res.message, 'error');
            }
            btn.prop('disabled', false).html('<i class="fa-solid fa-floppy-disk mr-1"></i> Save Email Setting');
        }, 'json');
    });

    // ── Modal sub tabs ───────────────────────────────────────────
    $('.modal-sub-tab').on('click', function() {
        const sub = $(this).data('sub');
        $('.modal-sub-tab').removeClass('active-sub-tab');
        $(this).addClass('active-sub-tab');
        $('.modal-sub-content').addClass('hidden');
        $('#sub-' + sub).removeClass('hidden');
    });

    // ── Edit notification templates triggers ──────────────────────
    $(document).on('click', '.btn-edit-template', function() {
        const id = $(this).data('id');
        $.get('save_notifications.php', { action: 'get_template', id }, function(res) {
            if (res.success) {
                const t = res.template;
                
                $('#template-id').val(t.id);
                $('#template-subject').val(t.subject);
                $('#template-email-body').val(t.email_body);
                $('#template-sms-body').val(t.sms_body);
                $('#template-push-body').val(t.push_message);

                $('#template-email-status').val(t.email_status);
                $('#template-sms-status').val(t.sms_status);
                $('#template-push-status').val(t.push_status);

                // Populate shortcodes badges
                const $codes = $('#modal-shortcodes-list').empty();
                if (t.shortcodes && t.shortcodes.length) {
                    t.shortcodes.forEach(c => {
                        $codes.append(`<span class="bg-[#0e1626] border border-slate-900 text-brand-emerald font-semibold font-mono text-[10px] px-2 py-0.5 rounded cursor-pointer btn-copy-shortcode" title="Click to insert" data-code="{{${c}}}">{{${c}}}</span>`);
                    });
                } else {
                    $codes.html('<span class="text-[9px] text-slate-500">No specific shortcodes for this event.</span>');
                }

                // Reset to email sub tab inside modal
                $('.modal-sub-tab').removeClass('active-sub-tab');
                $('.modal-sub-tab[data-sub="email"]').addClass('active-sub-tab');
                $('.modal-sub-content').addClass('hidden');
                $('#sub-email').removeClass('hidden');

                $('#modal-template').removeClass('hidden');
            } else {
                window.showToast('Error', res.message, 'error');
            }
        }, 'json');
    });

    $('#close-modal').on('click', () => $('#modal-template').addClass('hidden'));
    $('#modal-template').on('click', function(e) { if($(e.target).is(this)) $(this).addClass('hidden'); });

    // Click to copy shortcode behavior
    $(document).on('click', '.btn-copy-shortcode', function() {
        const code = $(this).data('code');
        
        // Copy to clipboard
        navigator.clipboard.writeText(code).then(() => {
            window.showToast('Copied to Clipboard', `Copied "${code}" to insert.`, 'info');
        });
    });

    // ── Save Specific Notification Template ───────────────────────
    $('#form-template').on('submit', function(e) {
        e.preventDefault();
        const btn = $(this).find('button[type=submit]').prop('disabled', true).text('Saving…');
        $.post('save_notifications.php', $(this).serialize(), function(res) {
            if (res.success) {
                window.showToast('Template Updated', res.message, 'success');
                $('#modal-template').addClass('hidden');
                setTimeout(() => location.reload(), 1200);
            } else {
                window.showToast('Error', res.message, 'error');
            }
            btn.prop('disabled', false).html('<i class="fa-solid fa-floppy-disk mr-1"></i> Save Template Configuration');
        }, 'json');
    });

});
</script>

<script src="../assets/js/app.js"></script>
</body>
</html>
