<?php
require_once '../includes/admin_auth_check.php';
$path_prefix = "../";


$users = [];
if (isset($pdo) && $pdo !== null) {
    try {
        $db_users = $pdo->query("SELECT * FROM users")->fetchAll();
        $assembled_users = [];
        
        foreach ($db_users as $row) {
            $user_id = $row['id'];
            
            // Fetch KYC submission
            $stmtK = $pdo->prepare("SELECT * FROM kyc_submissions WHERE user_id = ? ORDER BY id DESC LIMIT 1");
            $stmtK->execute([$user_id]);
            $kyc_row = $stmtK->fetch();
            $kyc_data = null;
            if ($kyc_row) {
                $kyc_data = [
                    'document_type' => $kyc_row['document_type'],
                    'document_file' => $kyc_row['document_file'],
                    'upload_date' => $kyc_row['upload_date'],
                    'fields' => json_decode($kyc_row['fields'] ?? '{}', true)
                ];
            }
            
            // Fetch login history
            $stmtH = $pdo->prepare("SELECT logged_at as date, ip_address as ip, browser, location FROM login_histories WHERE user_id = ? ORDER BY id DESC LIMIT 10");
            $stmtH->execute([$user_id]);
            $login_history = $stmtH->fetchAll();
            
            // Fetch notifications
            $stmtN = $pdo->prepare("SELECT created_at as date, type, message FROM notifications WHERE user_id = ? ORDER BY id DESC");
            $stmtN->execute([$user_id]);
            $notifications = $stmtN->fetchAll();
            
            $assembled_users[] = [
                'id' => $row['user_uid'],
                'db_id' => $row['id'],
                'first_name' => $row['first_name'],
                'last_name' => $row['last_name'],
                'username' => $row['username'],
                'email' => $row['email'],
                'mobile' => $row['mobile'],
                'account_number' => $row['account_number'],
                'balance' => floatval($row['balance']),
                'status' => $row['status'],
                'profile_completed' => intval($row['profile_completed']) === 1,
                'email_verified' => intval($row['email_verified']) === 1,
                'mobile_verified' => intval($row['mobile_verified']) === 1,
                'twofa_verified' => intval($row['twofa_verified']) === 1,
                'kyc_verified' => $row['kyc_verified'],
                'avatar' => $row['avatar'],
                'address' => $row['address'],
                'city' => $row['city'],
                'state' => $row['state'],
                'zip' => $row['zip'],
                'country' => $row['country'],
                'referrer' => $row['referrer_uid'],
                'kyc_data' => $kyc_data,
                'login_history' => $login_history,
                'notifications' => $notifications
            ];
        }
        
        if (!empty($assembled_users)) {
            $users = $assembled_users;
        }
    } catch (PDOException $e) {
        // SQL load failed
    }
}

// Get filter query parameter
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';

// Map filter to human readable title
$filter_titles = [
    'profile_incomplete' => 'Profile Incomplete Accounts',
    'profile_completed' => 'Profile Completed Accounts',
    'active' => 'Active Accounts',
    'banned' => 'Banned Accounts',
    'email_unverified' => 'Email Unverified Accounts',
    'mobile_unverified' => 'Mobile Unverified Accounts',
    'kyc_unverified' => 'KYC Unverified Accounts',
    'email_verified' => 'Email Verified Accounts',
    'mobile_verified' => 'Mobile Verified Accounts',
    'kyc_pending' => 'KYC Pending Accounts',
    'all' => 'All User Accounts',
    'send_notification' => 'Send System Broadcast'
];

$page_title = ($filter_titles[$filter] ?? 'Account Management') . " | ApexBank Console";
include '../includes/head.php';

// Filter users list based on selected submenu
$filtered_users = [];
foreach ($users as $user) {
    switch ($filter) {
        case 'profile_incomplete':
            if (!($user['profile_completed'] ?? false)) $filtered_users[] = $user;
            break;
        case 'profile_completed':
            if ($user['profile_completed'] ?? false) $filtered_users[] = $user;
            break;
        case 'active':
            if (($user['status'] ?? 'Active') === 'Active') $filtered_users[] = $user;
            break;
        case 'banned':
            if (($user['status'] ?? '') === 'Banned') $filtered_users[] = $user;
            break;
        case 'email_unverified':
            if (!($user['email_verified'] ?? false)) $filtered_users[] = $user;
            break;
        case 'mobile_unverified':
            if (!($user['mobile_verified'] ?? false)) $filtered_users[] = $user;
            break;
        case 'kyc_unverified':
            if (($user['kyc_verified'] ?? 'Unverified') === 'Unverified') $filtered_users[] = $user;
            break;
        case 'email_verified':
            if ($user['email_verified'] ?? false) $filtered_users[] = $user;
            break;
        case 'mobile_verified':
            if ($user['mobile_verified'] ?? false) $filtered_users[] = $user;
            break;
        case 'kyc_pending':
            if (($user['kyc_verified'] ?? '') === 'Pending') $filtered_users[] = $user;
            break;
        case 'all':
        default:
            $filtered_users[] = $user;
            break;
    }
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
            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
                <div>
                    <h1 class="font-display font-extrabold text-xl sm:text-2xl text-white flex items-center gap-2">
                        <i class="fa-solid fa-users text-brand-emerald"></i>
                        <span><?php echo htmlspecialchars($filter_titles[$filter] ?? 'Account Management'); ?></span>
                    </h1>
                    <p class="text-xs text-slate-500">Categorized member directories, ledger adjustments, KYC validation and messaging center.</p>
                </div>
                
                <?php if ($filter !== 'send_notification'): ?>
                <!-- Quick Stats Badge -->
                <div class="flex gap-2">
                    <span class="bg-[#0E1626] border border-slate-900 rounded-xl px-3 py-1.5 text-xs text-slate-400">
                        Matches: <strong class="text-white font-mono"><?php echo count($filtered_users); ?></strong>
                    </span>
                    <span class="bg-[#0E1626] border border-slate-900 rounded-xl px-3 py-1.5 text-xs text-slate-400">
                        Total System: <strong class="text-white font-mono"><?php echo count($users); ?></strong>
                    </span>
                </div>
                <?php endif; ?>
            </div>

            <?php if ($filter === 'send_notification'): ?>
            <!-- BROADCAST SYSTEM NOTIFICATION INTERFACE -->
            <div class="bg-[#0E1626] border border-slate-900 rounded-3xl p-6 shadow-premium max-w-xl">
                <h3 class="font-display font-bold text-sm text-white border-b border-slate-900 pb-3 mb-4">
                    <i class="fa-solid fa-bullhorn text-brand-blue mr-1.5"></i> Send System Broadcast Notification
                </h3>
                <form id="broadcast-notification-form" class="space-y-4">
                    <input type="hidden" name="action" value="send_broadcast">
                    
                    <div>
                        <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Target Account Group</label>
                        <select name="target" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2.5 text-xs focus:outline-none w-full">
                            <option value="all">All Accounts (<?php echo count($users); ?> users)</option>
                            <option value="active">Active Accounts Only</option>
                            <option value="kyc_unverified">KYC Unverified Accounts Only</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Message Body</label>
                        <textarea name="message" rows="5" required placeholder="Write the notification message to broadcast..." class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full"></textarea>
                        <p class="text-[9px] text-slate-500 mt-1">This notification will immediately be appended to the notifications list for each user in the selected group.</p>
                    </div>

                    <button type="submit" class="w-full bg-brand-emerald hover:bg-emerald-600 text-white font-semibold py-2.5 rounded-xl text-xs shadow-md transition flex items-center justify-center gap-1.5">
                        <i class="fa-solid fa-paper-plane text-[10px]"></i> Dispatch Broadcast Log
                    </button>
                </form>
            </div>

            <?php else: ?>
            <!-- ACCOUNT DIRECTORY GRID / TABLE VIEW -->
            <div class="space-y-4">
                <!-- Search & Filters Bar -->
                <div class="bg-[#0E1626] border border-slate-900 rounded-2xl p-4 shadow-premium flex flex-col sm:flex-row gap-4 items-center justify-between">
                    <div class="relative w-full sm:w-80">
                        <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-slate-500 text-xs"></i>
                        <input type="text" id="user-search" placeholder="Search accounts by name, username, email, phone..." class="bg-[#070A11] border border-slate-800 text-white placeholder-slate-500 rounded-lg pl-9 pr-3 py-2 text-xs focus:outline-none w-full">
                    </div>
                    <div class="flex gap-2 w-full sm:w-auto">
                        <button onclick="window.location.reload()" class="bg-[#070A11] border border-slate-800 text-slate-400 hover:text-white rounded-lg px-3 py-2 text-xs transition flex items-center gap-1.5">
                            <i class="fa-solid fa-rotate"></i> Sync
                        </button>
                    </div>
                </div>

                <!-- Users Table -->
                <div class="bg-[#0E1626] border border-slate-900 rounded-3xl shadow-premium overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead>
                                <tr class="text-[10px] text-slate-500 uppercase tracking-wider bg-[#0c1220] border-b border-slate-900 pb-2">
                                    <th class="px-6 py-4 font-semibold">User Details</th>
                                    <th class="px-6 py-4 font-semibold">Account & Phone</th>
                                    <th class="px-6 py-4 font-semibold font-mono">USD Balance</th>
                                    <th class="px-6 py-4 font-semibold">Verifications</th>
                                    <th class="px-6 py-4 font-semibold">Status</th>
                                    <th class="px-6 py-4 font-semibold text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-900/60" id="users-table-rows">
                                <?php if (empty($filtered_users)): ?>
                                <tr>
                                    <td colspan="6" class="px-6 py-8 text-center text-slate-500">
                                        <i class="fa-solid fa-users-slash text-lg mb-2 block"></i>
                                        No user accounts matching the filter rules were found.
                                    </td>
                                </tr>
                                <?php else: ?>
                                    <?php foreach ($filtered_users as $user): ?>
                                    <tr class="hover:bg-[#111B2E]/30 transition duration-150 user-row" 
                                        data-id="<?php echo htmlspecialchars($user['id']); ?>"
                                        data-name="<?php echo htmlspecialchars(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? '')); ?>"
                                        data-username="<?php echo htmlspecialchars($user['username'] ?? ''); ?>"
                                        data-email="<?php echo htmlspecialchars($user['email'] ?? ''); ?>"
                                        data-phone="<?php echo htmlspecialchars($user['mobile'] ?? ''); ?>">
                                        
                                        <!-- User Details -->
                                        <td class="px-6 py-4 flex items-center gap-3">
                                            <?php 
                                            $user_avatar = !empty($user['avatar']) 
                                                ? '../' . $user['avatar'] 
                                                : 'https://images.unsplash.com/photo-1535713875002-d1d0cf377fde?q=80&w=128&auto=format&fit=crop';
                                            ?>
                                            <img src="<?php echo htmlspecialchars($user_avatar); ?>" class="w-8 h-8 rounded-full object-cover border border-slate-800" alt="Avatar">
                                            <div>
                                                <p class="font-bold text-white flex items-center gap-1.5">
                                                    <span><?php echo htmlspecialchars(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? '')); ?></span>
                                                    <?php if (!($user['profile_completed'] ?? false)): ?>
                                                        <span class="text-[8px] bg-amber-500/10 text-amber-500 px-1 py-0.2 rounded" title="Profile Incomplete">Incomplete</span>
                                                    <?php endif; ?>
                                                </p>
                                                <p class="text-[9px] text-slate-500">@<?php echo htmlspecialchars($user['username'] ?? 'unregistered'); ?> &bull; <?php echo htmlspecialchars($user['email'] ?? ''); ?></p>
                                            </div>
                                        </td>
                                        
                                        <!-- Account Number & Phone -->
                                        <td class="px-6 py-4 text-slate-400">
                                            <p class="font-mono font-bold text-slate-300"><?php echo htmlspecialchars($user['account_number'] ?? 'Not set'); ?></p>
                                            <p class="text-[9px] text-slate-500"><?php echo htmlspecialchars($user['mobile'] ?? 'No phone'); ?></p>
                                        </td>
                                        
                                        <!-- Balance -->
                                        <td class="px-6 py-4 text-white font-mono font-bold text-sm">
                                            $<?php echo number_format($user['balance'] ?? 0, 2); ?>
                                        </td>
                                        
                                        <!-- Verification badges -->
                                        <td class="px-6 py-4 space-y-1">
                                            <div class="flex flex-wrap gap-1">
                                                <!-- Email Verify Badge -->
                                                <?php if ($user['email_verified'] ?? false): ?>
                                                    <span class="bg-emerald-500/10 text-brand-emerald text-[8px] font-bold px-1.5 py-0.5 rounded" title="Email Verified"><i class="fa-solid fa-envelope"></i> Verified</span>
                                                <?php else: ?>
                                                    <span class="bg-red-500/10 text-red-400 text-[8px] font-bold px-1.5 py-0.5 rounded" title="Email Unverified"><i class="fa-solid fa-envelope"></i> Unverified</span>
                                                <?php endif; ?>

                                                <!-- Mobile Verify Badge -->
                                                <?php if ($user['mobile_verified'] ?? false): ?>
                                                    <span class="bg-emerald-500/10 text-brand-emerald text-[8px] font-bold px-1.5 py-0.5 rounded" title="Mobile Verified"><i class="fa-solid fa-phone"></i> Verified</span>
                                                <?php else: ?>
                                                    <span class="bg-red-500/10 text-red-400 text-[8px] font-bold px-1.5 py-0.5 rounded" title="Mobile Unverified"><i class="fa-solid fa-phone"></i> Unverified</span>
                                                <?php endif; ?>
                                            </div>
                                            <div class="flex flex-wrap gap-1">
                                                <!-- KYC Badge -->
                                                <?php 
                                                $kyc = $user['kyc_verified'] ?? 'Unverified';
                                                if ($kyc === 'Verified') {
                                                    echo '<span class="bg-emerald-500/10 text-brand-emerald text-[8px] font-bold px-1.5 py-0.5 rounded" title="KYC Verified"><i class="fa-solid fa-id-card"></i> KYC Verified</span>';
                                                } elseif ($kyc === 'Pending') {
                                                    echo '<span class="bg-amber-500/10 text-amber-500 text-[8px] font-bold px-1.5 py-0.5 rounded" title="KYC Pending"><i class="fa-solid fa-id-card"></i> KYC Pending</span>';
                                                } elseif ($kyc === 'Rejected') {
                                                    echo '<span class="bg-red-500/10 text-red-400 text-[8px] font-bold px-1.5 py-0.5 rounded" title="KYC Rejected"><i class="fa-solid fa-id-card"></i> KYC Rejected</span>';
                                                } else {
                                                    echo '<span class="bg-slate-800 text-slate-400 text-[8px] font-bold px-1.5 py-0.5 rounded" title="KYC Unverified"><i class="fa-solid fa-id-card"></i> KYC Unverified</span>';
                                                }
                                                ?>
                                                
                                                <!-- 2FA Badge -->
                                                <?php if ($user['twofa_verified'] ?? false): ?>
                                                    <span class="bg-indigo-500/10 text-indigo-400 text-[8px] font-bold px-1.5 py-0.5 rounded" title="2FA Active"><i class="fa-solid fa-key"></i> 2FA</span>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        
                                        <!-- Status -->
                                        <td class="px-6 py-4">
                                            <?php if (($user['status'] ?? 'Active') === 'Active'): ?>
                                                <span class="bg-emerald-500/10 text-brand-emerald text-[9px] font-bold px-2 py-0.5 rounded-full">Active</span>
                                            <?php else: ?>
                                                <span class="bg-red-500/10 text-red-500 text-[9px] font-bold px-2 py-0.5 rounded-full">Banned</span>
                                            <?php endif; ?>
                                        </td>
                                        
                                        <!-- Actions -->
                                        <td class="px-6 py-4 text-right">
                                            <button class="bg-[#070A11] border border-slate-850 text-slate-350 hover:bg-slate-800 px-3 py-1.5 rounded-lg text-[10px] font-semibold transition btn-view-user" data-id="<?php echo htmlspecialchars($user['id']); ?>">
                                                <i class="fa-solid fa-gear mr-1"></i> Manage Account
                                            </button>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </main>
    </div>
</div>

<!-- COMPREHENSIVE ADMINISTRATIVE USER DRAWER/MODAL -->
<div id="user-details-modal" class="hidden fixed inset-0 z-50 bg-black/85 backdrop-blur-sm justify-center items-center p-4 modal-container">
    <div class="bg-[#0E1626] border border-slate-800 rounded-3xl w-full max-w-2xl p-6 shadow-2xl flex flex-col max-h-[90vh]">
        
        <!-- Header -->
        <div class="flex justify-between items-start border-b border-slate-900 pb-4 mb-4 flex-shrink-0">
            <div class="flex items-center gap-3">
                <img id="modal-avatar" src="" class="w-12 h-12 rounded-full object-cover border border-slate-800" alt="Avatar">
                <div>
                    <h3 class="font-display font-extrabold text-base text-white flex items-center gap-2">
                        <span id="modal-full-name">User Name</span>
                        <span id="modal-status-badge" class="text-[9px] font-bold px-2 py-0.2 rounded-full">Active</span>
                    </h3>
                    <p class="text-xs text-slate-500 font-mono">Account No: <strong id="modal-account-num" class="text-slate-300">9824-0012</strong> &bull; Username: <span id="modal-username" class="text-slate-400">@username</span></p>
                </div>
            </div>
            <button class="w-8 h-8 rounded-lg hover:bg-slate-850 text-slate-400 flex items-center justify-center modal-close-btn">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <!-- Tab Buttons bar -->
        <div class="flex border-b border-slate-900 gap-4 mb-4 overflow-x-auto pb-1 flex-shrink-0">
            <button class="pb-2 text-xs font-bold text-brand-emerald border-b-2 border-brand-emerald focus:outline-none modal-tab-btn" data-panel="edit">
                <i class="fa-solid fa-user-pen mr-1"></i> Edit Profile
            </button>
            <button class="pb-2 text-xs font-bold text-slate-500 border-b-2 border-transparent hover:text-slate-350 focus:outline-none modal-tab-btn" data-panel="balance">
                <i class="fa-solid fa-wallet mr-1"></i> Adjust Balance
            </button>
            <button class="pb-2 text-xs font-bold text-slate-500 border-b-2 border-transparent hover:text-slate-350 focus:outline-none modal-tab-btn" data-panel="kyc">
                <i class="fa-solid fa-id-card mr-1"></i> Review KYC Data
            </button>
            <button class="pb-2 text-xs font-bold text-slate-500 border-b-2 border-transparent hover:text-slate-350 focus:outline-none modal-tab-btn" data-panel="history">
                <i class="fa-solid fa-clock-rotate-left mr-1"></i> Login History
            </button>
            <button class="pb-2 text-xs font-bold text-slate-500 border-b-2 border-transparent hover:text-slate-350 focus:outline-none modal-tab-btn" data-panel="notifications">
                <i class="fa-solid fa-bell mr-1"></i> Notifications
            </button>
            <button class="pb-2 text-xs font-bold text-slate-500 border-b-2 border-transparent hover:text-slate-350 focus:outline-none modal-tab-btn" data-panel="login-simulation">
                <i class="fa-solid fa-shield mr-1"></i> Session Actions
            </button>
        </div>

        <!-- Modal Body Content Panels (Scrollable) -->
        <div class="flex-grow overflow-y-auto space-y-4 pr-1 text-slate-300">
            
            <!-- PANEL 1: PROFILE INFO EDITOR -->
            <div id="modal-panel-edit" class="modal-panel space-y-4">
                <form id="edit-profile-form" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <input type="hidden" name="action" value="edit_profile">
                    <input type="hidden" name="user_id" id="edit-user-id">
                    
                    <div>
                        <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">First Name</label>
                        <input type="text" name="first_name" id="edit-first-name" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full">
                    </div>
                    <div>
                        <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Last Name</label>
                        <input type="text" name="last_name" id="edit-last-name" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full">
                    </div>
                    <div>
                        <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Email Address</label>
                        <input type="email" name="email" id="edit-email" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full font-mono">
                    </div>
                    <div>
                        <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Mobile Number</label>
                        <input type="text" name="mobile" id="edit-mobile" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full font-mono">
                    </div>
                    <div>
                        <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Country</label>
                        <input type="text" name="country" id="edit-country" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full">
                    </div>
                    <div>
                        <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">State / Region</label>
                        <input type="text" name="state" id="edit-state" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full">
                    </div>
                    <div>
                        <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">City</label>
                        <input type="text" name="city" id="edit-city" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full">
                    </div>
                    <div>
                        <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Zip / Postal Code</label>
                        <input type="text" name="zip" id="edit-zip" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full font-mono">
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Street Address</label>
                        <input type="text" name="address" id="edit-address" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full">
                    </div>
                    
                    <div class="md:col-span-2 border-t border-slate-900 pt-3 space-y-3">
                        <label class="block text-[10px] text-slate-400 uppercase font-semibold">Verification & Security States</label>
                        
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <label class="flex items-center gap-2 bg-[#070A11] border border-slate-850 px-3 py-2 rounded-lg cursor-pointer">
                                <input type="hidden" name="email_verified" value="off">
                                <input type="checkbox" name="email_verified" id="edit-email-verified" value="on" class="w-4 h-4 text-brand-emerald bg-slate-950 border-slate-800 rounded focus:ring-brand-emerald">
                                <span class="text-xs font-semibold text-white">Email Verified</span>
                            </label>
                            
                            <label class="flex items-center gap-2 bg-[#070A11] border border-slate-850 px-3 py-2 rounded-lg cursor-pointer">
                                <input type="hidden" name="mobile_verified" value="off">
                                <input type="checkbox" name="mobile_verified" id="edit-mobile-verified" value="on" class="w-4 h-4 text-brand-emerald bg-slate-950 border-slate-800 rounded focus:ring-brand-emerald">
                                <span class="text-xs font-semibold text-white">Mobile Verified</span>
                            </label>
                            
                            <label class="flex items-center gap-2 bg-[#070A11] border border-slate-850 px-3 py-2 rounded-lg cursor-pointer">
                                <input type="hidden" name="twofa_verified" value="off">
                                <input type="checkbox" name="twofa_verified" id="edit-twofa-verified" value="on" class="w-4 h-4 text-brand-emerald bg-slate-950 border-slate-800 rounded focus:ring-brand-emerald">
                                <span class="text-xs font-semibold text-white">2FA Activated</span>
                            </label>
                        </div>
                    </div>

                    <div class="md:col-span-2">
                        <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">KYC Verification Tier Status</label>
                        <select name="kyc_verified" id="edit-kyc-verified" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full">
                            <option value="Verified">Verified (Full Access)</option>
                            <option value="Unverified">Unverified (Restricted Operations)</option>
                            <option value="Pending">Pending Review (Awaiting Action)</option>
                            <option value="Rejected">Rejected (KYC Denied)</option>
                        </select>
                    </div>

                    <div class="md:col-span-2 mt-2">
                        <button type="submit" class="w-full bg-brand-emerald hover:bg-emerald-600 text-white font-semibold py-2.5 rounded-xl text-xs shadow-md transition">
                            Save Account Information
                        </button>
                    </div>
                </form>
            </div>

            <!-- PANEL 2: BALANCE ADJUSTER -->
            <div id="modal-panel-balance" class="modal-panel space-y-4 hidden">
                <div class="bg-[#070A11] border border-slate-900 rounded-2xl p-4 flex justify-between items-center">
                    <div>
                        <p class="text-[10px] text-slate-500 uppercase font-semibold">Current Ledger Balance</p>
                        <p class="text-2xl font-bold font-mono text-white mt-1" id="modal-current-bal">$0.00</p>
                    </div>
                    <span class="w-10 h-10 rounded-xl bg-brand-emerald/10 flex items-center justify-center text-brand-emerald text-lg">
                        <i class="fa-solid fa-vault"></i>
                    </span>
                </div>

                <form id="adjust-balance-form" class="space-y-4">
                    <input type="hidden" name="action" value="adjust_balance">
                    <input type="hidden" name="user_id" id="adjust-user-id">

                    <div>
                        <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Ledger Operation</label>
                        <select name="operation" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full">
                            <option value="add">Add Balance (+ Credit)</option>
                            <option value="subtract">Subtract Balance (- Debit)</option>
                        </select>
                    </div>
                    
                    <div>
                        <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Amount to Adjust (USD)</label>
                        <input type="number" step="any" required name="amount" placeholder="0.00" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full font-mono">
                    </div>

                    <button type="submit" class="w-full bg-brand-blue hover:bg-blue-600 text-white font-semibold py-2.5 rounded-xl text-xs shadow-md transition">
                        Dispatch Balance Update
                    </button>
                </form>
            </div>

            <!-- PANEL 3: KYC DETAILS & REVIEW -->
            <div id="modal-panel-kyc" class="modal-panel space-y-4 hidden">
                <div id="kyc-submission-content" class="space-y-4">
                    <!-- Dynamic KYC fields filled out will go here -->
                </div>
                
                <div id="kyc-actions-panel" class="hidden flex gap-3 border-t border-slate-900 pt-4">
                    <button id="btn-kyc-approve" class="flex-1 bg-brand-emerald hover:bg-emerald-600 text-white font-semibold py-2.5 rounded-xl text-xs transition">
                        Approve KYC verification
                    </button>
                    <button id="btn-kyc-reject" class="flex-1 bg-red-500/20 hover:bg-red-500 text-red-400 hover:text-white font-semibold py-2.5 rounded-xl text-xs transition">
                        Reject KYC Documents
                    </button>
                </div>
            </div>

            <!-- PANEL 4: LOGIN HISTORY -->
            <div id="modal-panel-history" class="modal-panel hidden">
                <div class="border border-slate-900 rounded-2xl overflow-hidden">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="bg-[#070A11] text-[9px] text-slate-500 uppercase font-semibold border-b border-slate-900">
                                <th class="px-4 py-2.5">Date</th>
                                <th class="px-4 py-2.5">IP Address</th>
                                <th class="px-4 py-2.5 font-mono">Client Details</th>
                                <th class="px-4 py-2.5">Location</th>
                            </tr>
                        </thead>
                        <tbody id="login-history-rows" class="divide-y divide-slate-900/60">
                            <!-- Populated dynamically -->
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- PANEL 5: DIRECT NOTIFICATIONS LOG -->
            <div id="modal-panel-notifications" class="modal-panel space-y-4 hidden">
                <!-- Notifications history -->
                <div class="space-y-2 max-h-48 overflow-y-auto pr-1" id="notification-logs">
                    <!-- Populated dynamically -->
                </div>

                <!-- Send notification form -->
                <form id="direct-notification-form" class="space-y-3 border-t border-slate-900 pt-3">
                    <input type="hidden" name="action" value="send_notification">
                    <input type="hidden" name="user_id" id="notify-user-id">

                    <div>
                        <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Send Direct Message</label>
                        <textarea name="message" rows="2" placeholder="Write a direct alert to this user..." required class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full"></textarea>
                    </div>

                    <button type="submit" class="w-full bg-[#070A11] border border-slate-800 text-white hover:bg-slate-800 py-2 rounded-lg text-[10px] font-semibold transition">
                        Dispatch Notification
                    </button>
                </form>
            </div>

            <!-- PANEL 6: LOGIN SIMULATION / BAN ACTIONS -->
            <div id="modal-panel-login-simulation" class="modal-panel space-y-4 hidden">
                <div class="bg-[#070A11] border border-slate-900 rounded-2xl p-4 space-y-3">
                    <h4 class="text-xs font-bold text-white"><i class="fa-solid fa-mask text-brand-emerald"></i> Customer Session Actions</h4>
                    <p class="text-[10px] text-slate-500">Temporarily log in to this customer's account dashboard to assist with troubleshooting, ledger verification, or configuration errors.</p>
                    <button id="btn-login-simulation" class="w-full bg-brand-emerald hover:bg-emerald-600 text-white font-semibold py-2 rounded-xl text-xs transition">
                        Login as User
                    </button>
                </div>

                <div class="bg-[#070A11] border border-slate-900 rounded-2xl p-4 space-y-3">
                    <h4 class="text-xs font-bold text-white"><i class="fa-solid fa-ban text-red-500"></i> Account Suspension Controls</h4>
                    <p class="text-[10px] text-slate-500">Suspended or banned members will be blocked from logging into the online banking application. Their session tokens will immediately be invalidated.</p>
                    <button id="btn-ban-toggle" class="w-full bg-red-500/10 text-red-400 hover:bg-red-500 hover:text-white font-semibold py-2 rounded-xl text-xs transition border border-red-500/25">
                        Ban Account
                    </button>
                </div>
            </div>

        </div>

    </div>
</div>

<script>
window.userProfiles = <?php echo json_encode($users); ?>;

$(document).ready(function() {
    let activeUserId = '';

    // Search function across table rows
    $('#user-search').on('input', function() {
        const query = $(this).val().toLowerCase();
        $('#users-table-rows .user-row').each(function() {
            const name = $(this).data('name').toLowerCase();
            const username = $(this).data('username').toLowerCase();
            const email = $(this).data('email').toLowerCase();
            const phone = $(this).data('phone').toLowerCase();
            
            if (name.includes(query) || username.includes(query) || email.includes(query) || phone.includes(query)) {
                $(this).show();
            } else {
                $(this).hide();
            }
        });
    });

    // Open User Management details modal
    $('.btn-view-user').on('click', function() {
        const userId = $(this).data('id');
        const user = window.userProfiles.find(u => u.id === userId);
        if (!user) return;

        activeUserId = userId;

        // Reset tab focus to first tab
        $('.modal-tab-btn').removeClass('text-brand-emerald border-brand-emerald').addClass('text-slate-500 border-transparent');
        $('.modal-tab-btn[data-panel="edit"]').addClass('text-brand-emerald border-brand-emerald').removeClass('text-slate-500 border-transparent');
        $('.modal-panel').addClass('hidden');
        $('#modal-panel-edit').removeClass('hidden');

        // Populate header
        $('#modal-avatar').attr('src', user.avatar ? '../' + user.avatar : 'https://images.unsplash.com/photo-1535713875002-d1d0cf377fde?q=80&w=128&auto=format&fit=crop');
        $('#modal-full-name').text(user.first_name + ' ' + user.last_name);
        $('#modal-account-num').text(user.account_number);
        $('#modal-username').text('@' + user.username);
        
        // Status Badge
        const statusBadge = $('#modal-status-badge');
        if (user.status === 'Active') {
            statusBadge.text('Active').removeClass('bg-red-500/10 text-red-500').addClass('bg-emerald-500/10 text-brand-emerald');
            $('#btn-ban-toggle').text('Suspend / Ban Account').removeClass('bg-emerald-500/10 text-brand-emerald border-emerald-500/25').addClass('bg-red-500/10 text-red-400 border-red-500/25');
        } else {
            statusBadge.text('Banned').removeClass('bg-emerald-500/10 text-brand-emerald').addClass('bg-red-500/10 text-red-500');
            $('#btn-ban-toggle').text('Reactivate / Unban Account').removeClass('bg-red-500/10 text-red-400 border-red-500/25').addClass('bg-emerald-500/10 text-brand-emerald border-emerald-500/25');
        }

        // 1. Populate Edit profile form
        $('#edit-user-id').val(user.id);
        $('#edit-first-name').val(user.first_name);
        $('#edit-last-name').val(user.last_name);
        $('#edit-email').val(user.email);
        $('#edit-mobile').val(user.mobile);
        $('#edit-country').val(user.country);
        $('#edit-state').val(user.state);
        $('#edit-city').val(user.city);
        $('#edit-zip').val(user.zip);
        $('#edit-address').val(user.address);
        
        $('#edit-email-verified').prop('checked', user.email_verified);
        $('#edit-mobile-verified').prop('checked', user.mobile_verified);
        $('#edit-twofa-verified').prop('checked', user.twofa_verified);
        $('#edit-kyc-verified').val(user.kyc_verified);

        // 2. Balance Adjuster tab
        $('#adjust-user-id').val(user.id);
        $('#modal-current-bal').text('$' + parseFloat(user.balance).toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2}));

        // 3. Populate KYC Review
        const kycContent = $('#kyc-submission-content');
        const kycActions = $('#kyc-actions-panel');
        kycContent.empty();
        
        if (user.kyc_data) {
            kycContent.append(`
                <div class="bg-[#070A11] border border-slate-900 rounded-2xl p-4 space-y-3">
                    <div class="flex justify-between items-center">
                        <span class="text-xs font-bold text-white uppercase"><i class="fa-solid fa-paperclip mr-1 text-brand-emerald"></i> Submitted Document</span>
                        <span class="text-[9px] text-slate-500">Uploaded: ${user.kyc_data.upload_date}</span>
                    </div>
                    <p class="text-xs text-white font-semibold">${user.kyc_data.document_type}</p>
                    <a href="#" class="inline-flex items-center gap-1.5 text-xs text-brand-emerald hover:underline"><i class="fa-solid fa-arrow-up-right-from-square"></i> Open Attachment (${user.kyc_data.document_file})</a>
                </div>
                <div class="space-y-2">
                    <p class="text-[10px] text-slate-400 uppercase font-semibold">Form Field Answers</p>
                    <div class="grid grid-cols-1 gap-2 bg-[#070A11] border border-slate-900 rounded-2xl p-4">
                        ${Object.entries(user.kyc_data.fields).map(([k, v]) => `
                            <div>
                                <span class="text-[9px] text-slate-500 block">${k}</span>
                                <strong class="text-xs text-white">${v}</strong>
                            </div>
                        `).join('')}
                    </div>
                </div>
            `);
            if (user.kyc_verified === 'Pending') {
                kycActions.removeClass('hidden');
            } else {
                kycActions.addClass('hidden');
                kycContent.append(`
                    <div class="bg-[#070A11] border border-slate-900 rounded-2xl p-4 text-center">
                        <span class="text-xs text-slate-400">Identity verification decision has already been logged. Current status: <strong class="text-white">${user.kyc_verified}</strong></span>
                    </div>
                `);
            }
        } else {
            kycContent.append(`
                <div class="bg-[#070A11] border border-slate-900 rounded-2xl p-6 text-center text-slate-500">
                    <i class="fa-solid fa-folder-open text-lg mb-2 block"></i>
                    This member has not uploaded any KYC identity files to the system yet.
                </div>
            `);
            kycActions.addClass('hidden');
        }

        // 4. Populate Login history
        const historyRows = $('#login-history-rows');
        historyRows.empty();
        if (user.login_history && user.login_history.length > 0) {
            user.login_history.forEach(log => {
                historyRows.append(`
                    <tr class="hover:bg-[#111B2E]/20">
                        <td class="px-4 py-2 text-slate-300 font-mono">${log.date}</td>
                        <td class="px-4 py-2 text-slate-400 font-mono">${log.ip}</td>
                        <td class="px-4 py-2 text-slate-400">${log.browser}</td>
                        <td class="px-4 py-2 text-slate-400">${log.location}</td>
                    </tr>
                `);
            });
        } else {
            historyRows.append(`
                <tr>
                    <td colspan="4" class="px-4 py-4 text-center text-slate-500">No login history recorded.</td>
                </tr>
            `);
        }

        // 5. Populate Notifications Tab
        $('#notify-user-id').val(user.id);
        const notifyLogs = $('#notification-logs');
        notifyLogs.empty();
        if (user.notifications && user.notifications.length > 0) {
            user.notifications.forEach(note => {
                const badge = note.type === 'Broadcast' ? 'bg-brand-blue/10 text-brand-blue' : (note.type === 'Staff' ? 'bg-amber-500/10 text-amber-500' : 'bg-brand-emerald/10 text-brand-emerald');
                notifyLogs.append(`
                    <div class="bg-[#070A11] border border-slate-900 rounded-xl p-3 space-y-1">
                        <div class="flex justify-between items-center">
                            <span class="text-[8px] font-bold px-1.5 py-0.2 rounded ${badge}">${note.type}</span>
                            <span class="text-[9px] text-slate-500 font-mono">${note.date}</span>
                        </div>
                        <p class="text-xs text-white">${note.message}</p>
                    </div>
                `);
            });
        } else {
            notifyLogs.append(`
                <div class="text-center py-4 text-slate-500 text-xs">No notifications dispatched to this user.</div>
            `);
        }

        // Show Modal
        $('#user-details-modal').removeClass('hidden').addClass('flex');
    });

    // Modal Close Trigger
    $('.modal-close-btn').on('click', function() {
        $('#user-details-modal').addClass('hidden').removeClass('flex');
    });

    // Inner Modal Tab switching
    $('.modal-tab-btn').on('click', function() {
        const panel = $(this).data('panel');
        $('.modal-tab-btn').removeClass('text-brand-emerald border-brand-emerald').addClass('text-slate-500 border-transparent');
        $(this).addClass('text-brand-emerald border-brand-emerald').removeClass('text-slate-500 border-transparent');
        
        $('.modal-panel').addClass('hidden');
        $(`#modal-panel-${panel}`).removeClass('hidden');
    });

    // Edit Profile AJAX submission
    $('#edit-profile-form').on('submit', function(e) {
        e.preventDefault();
        const form = $(this);
        const btn = form.find('button[type="submit"]');
        const origText = btn.html();
        
        btn.prop('disabled', true).html('<i class="fa-solid fa-spinner animate-spin mr-1"></i> Saving profile...');
        
        $.ajax({
            url: 'save_user.php',
            type: 'POST',
            data: form.serialize(),
            success: function(response) {
                btn.prop('disabled', false).html(origText);
                if (response.status === 'success') {
                    window.showToast('Profile Updated', 'User account variables modified.', 'success');
                    setTimeout(() => { window.location.reload(); }, 1000);
                } else {
                    window.showToast('Error', response.message, 'danger');
                }
            },
            error: function() {
                btn.prop('disabled', false).html(origText);
                window.showToast('Error', 'Failed to communicate with console backend.', 'danger');
            }
        });
    });

    // Adjust Balance AJAX submission
    $('#adjust-balance-form').on('submit', function(e) {
        e.preventDefault();
        const form = $(this);
        const btn = form.find('button[type="submit"]');
        const origText = btn.html();
        
        btn.prop('disabled', true).html('<i class="fa-solid fa-spinner animate-spin mr-1"></i> Dispatching ledger update...');
        
        $.ajax({
            url: 'save_user.php',
            type: 'POST',
            data: form.serialize(),
            success: function(response) {
                btn.prop('disabled', false).html(origText);
                if (response.status === 'success') {
                    window.showToast('Ledger Modified', 'Wallet balance ledger updated successfully.', 'success');
                    setTimeout(() => { window.location.reload(); }, 1000);
                } else {
                    window.showToast('Error', response.message, 'danger');
                }
            },
            error: function() {
                btn.prop('disabled', false).html(origText);
                window.showToast('Error', 'Failed to reach ledger controller.', 'danger');
            }
        });
    });

    // Direct Notification AJAX submission
    $('#direct-notification-form').on('submit', function(e) {
        e.preventDefault();
        const form = $(this);
        const btn = form.find('button[type="submit"]');
        const origText = btn.html();
        
        btn.prop('disabled', true).html('<i class="fa-solid fa-spinner animate-spin mr-1"></i> Sending...');
        
        $.ajax({
            url: 'save_user.php',
            type: 'POST',
            data: form.serialize(),
            success: function(response) {
                btn.prop('disabled', false).html(origText);
                if (response.status === 'success') {
                    window.showToast('Notification Sent', 'Message appended to user logs.', 'success');
                    form.find('textarea').val('');
                    // Reload details
                    setTimeout(() => { window.location.reload(); }, 1000);
                } else {
                    window.showToast('Error', response.message, 'danger');
                }
            },
            error: function() {
                btn.prop('disabled', false).html(origText);
                window.showToast('Error', 'Failed to submit notification.', 'danger');
            }
        });
    });

    // Broadcast notification form AJAX submission
    $('#broadcast-notification-form').on('submit', function(e) {
        e.preventDefault();
        const form = $(this);
        const btn = form.find('button[type="submit"]');
        const origText = btn.html();
        
        btn.prop('disabled', true).html('<i class="fa-solid fa-spinner animate-spin mr-1.5"></i> Dispatching logs...');
        
        $.ajax({
            url: 'save_user.php',
            type: 'POST',
            data: form.serialize(),
            success: function(response) {
                btn.prop('disabled', false).html(origText);
                if (response.status === 'success') {
                    window.showToast('Broadcast Dispatched', 'Notifications logged to target group successfully.', 'success');
                    form.find('textarea').val('');
                } else {
                    window.showToast('Error', response.message, 'danger');
                }
            },
            error: function() {
                btn.prop('disabled', false).html(origText);
                window.showToast('Error', 'Broadcast delivery failed.', 'danger');
            }
        });
    });

    // KYC Approval button click
    $('#btn-kyc-approve').on('click', function() {
        $.ajax({
            url: 'save_user.php',
            type: 'POST',
            data: { action: 'kyc_status', user_id: activeUserId, status: 'Verified' },
            success: function(response) {
                if (response.status === 'success') {
                    window.showToast('KYC Verified', 'Identity files approved. User status updated.', 'success');
                    setTimeout(() => { window.location.reload(); }, 1000);
                } else {
                    window.showToast('Error', response.message, 'danger');
                }
            }
        });
    });

    // KYC Rejection button click
    $('#btn-kyc-reject').on('click', function() {
        $.ajax({
            url: 'save_user.php',
            type: 'POST',
            data: { action: 'kyc_status', user_id: activeUserId, status: 'Rejected' },
            success: function(response) {
                if (response.status === 'success') {
                    window.showToast('KYC Rejected', 'Rejection log dispatched to client.', 'warning');
                    setTimeout(() => { window.location.reload(); }, 1000);
                } else {
                    window.showToast('Error', response.message, 'danger');
                }
            }
        });
    });

    // Ban / Unban Toggle click
    $('#btn-ban-toggle').on('click', function() {
        $.ajax({
            url: 'save_user.php',
            type: 'POST',
            data: { action: 'ban_toggle', user_id: activeUserId },
            success: function(response) {
                if (response.status === 'success') {
                    window.showToast('Status Toggled', 'Account suspension variables updated.', 'success');
                    setTimeout(() => { window.location.reload(); }, 1000);
                } else {
                    window.showToast('Error', response.message, 'danger');
                }
            }
        });
    });

    // Login simulation button click
    $('#btn-login-simulation').on('click', function() {
        const user = window.userProfiles.find(u => u.id === activeUserId);
        if (!user) return;
        
        const btn = $(this);
        btn.prop('disabled', true).html('<i class="fa-solid fa-spinner animate-spin mr-1"></i> Starting Simulation...');
        
        $.ajax({
            url: 'save_user.php',
            type: 'POST',
            data: { action: 'simulate_login', user_id: activeUserId },
            dataType: 'json',
            success: function(response) {
                btn.prop('disabled', false).html('Login as User');
                if (response.status === 'success') {
                    window.showToast('Session Active', 'Opening member dashboard in a new tab...', 'success');
                    window.open('../dashboard/index.php', '_blank');
                } else {
                    window.showToast('Error', response.message, 'danger');
                }
            },
            error: function() {
                btn.prop('disabled', false).html('Login as User');
                window.showToast('Error', 'Failed to reach simulation controller.', 'danger');
            }
        });
    });
});

</script>

<script src="../assets/js/app.js"></script>
</body>
</html>
