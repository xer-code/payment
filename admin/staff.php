<?php
require_once '../includes/admin_auth_check.php';
$page_title = "Admin Staff Management | ApexBank Console";
$path_prefix = "../";
include '../includes/head.php';

// Include DB connection


if (!isset($pdo) || $pdo === null) {
    die("Database connection error in staff.php");
}

// Fetch all staff
$stmt = $pdo->query("SELECT s.*, r.name as role_name FROM staff s JOIN roles r ON s.role_id = r.id ORDER BY s.id DESC");
$staff_list = $stmt->fetchAll();

// Fetch all roles with staff count
$stmt = $pdo->query("SELECT r.*, (SELECT COUNT(*) FROM staff s WHERE s.role_id = r.id) as staff_count FROM roles r ORDER BY r.clearance_level DESC, r.id ASC");
$roles_list = $stmt->fetchAll();

// Map roles for Javascript usage
$roles_js = [];
foreach ($roles_list as $role) {
    $roles_js[$role['id']] = [
        'id' => $role['id'],
        'name' => $role['name'],
        'clearance_level' => $role['clearance_level'],
        'permissions' => json_decode($role['permissions'], true) ?? []
    ];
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
                    <h1 class="font-display font-extrabold text-xl sm:text-2xl text-white">Admin Staff Management</h1>
                    <p class="text-xs text-slate-500">Oversee internal staff accounts, configure role access tiers, and sync permissions matrix.</p>
                </div>
                
                <!-- Tab Switches & Action Buttons -->
                <div class="flex items-center gap-3 w-full sm:w-auto">
                    <div class="bg-[#0E1626] border border-slate-900 rounded-xl p-1 flex">
                        <button id="tab-btn-staff" class="px-4 py-1.5 rounded-lg text-xs font-semibold transition bg-brand-emerald text-white" onclick="switchTab('staff')">
                            Staff Directory
                        </button>
                        <button id="tab-btn-roles" class="px-4 py-1.5 rounded-lg text-xs font-semibold transition text-slate-400 hover:text-white" onclick="switchTab('roles')">
                            Roles & Matrix
                        </button>
                    </div>

                    <button id="action-btn-add" class="bg-brand-emerald text-white px-4 py-2 rounded-xl text-xs font-semibold hover:bg-emerald-600 transition glow-btn flex items-center gap-1.5">
                        <i class="fa-solid fa-plus"></i> Add Staff
                    </button>
                </div>
            </div>

            <!-- Tab 1: Staff Directory -->
            <div id="tab-content-staff" class="space-y-6">
                <div class="bg-[#0E1626] border border-slate-900 rounded-3xl shadow-premium overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead>
                                <tr class="text-[10px] text-slate-500 uppercase tracking-wider bg-[#0c1220] border-b border-slate-900">
                                    <th class="px-6 py-3.5 font-semibold">Staff Name</th>
                                    <th class="px-6 py-3.5 font-semibold">Username</th>
                                    <th class="px-6 py-3.5 font-semibold">Role</th>
                                    <th class="px-6 py-3.5 font-semibold">Office Branch</th>
                                    <th class="px-6 py-3.5 font-semibold">Status</th>
                                    <th class="px-6 py-3.5 font-semibold text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-900/60" id="staff-tbody">
                                <?php if (empty($staff_list)): ?>
                                    <tr>
                                        <td colspan="6" class="px-6 py-8 text-center text-slate-500">No staff members registered in the system.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($staff_list as $staff): ?>
                                        <tr class="hover:bg-[#111B2E]/30 transition duration-150 staff-row" id="staff-row-<?php echo $staff['id']; ?>">
                                            <td class="px-6 py-4 flex items-center gap-3">
                                                <!-- Dynamic Gravatar or generic initials -->
                                                <div class="w-8 h-8 rounded-full bg-brand-blue/10 border border-brand-blue/20 text-brand-blue flex items-center justify-center font-bold text-xs uppercase">
                                                    <?php echo substr($staff['name'], 0, 2); ?>
                                                </div>
                                                <div>
                                                    <p class="font-bold text-white"><?php echo htmlspecialchars($staff['name']); ?></p>
                                                    <p class="text-[9px] text-slate-500"><?php echo htmlspecialchars($staff['email']); ?></p>
                                                </div>
                                            </td>
                                            <td class="px-6 py-4 text-slate-400 font-mono"><?php echo htmlspecialchars($staff['username']); ?></td>
                                            <td class="px-6 py-4 text-slate-400 font-semibold">
                                                <span class="px-2 py-0.5 rounded-full bg-slate-950/40 text-slate-300 border border-slate-900/80">
                                                    <?php echo htmlspecialchars($staff['role_name']); ?>
                                                </span>
                                            </td>
                                            <td class="px-6 py-4 text-slate-400"><?php echo htmlspecialchars($staff['branch'] ?: 'Remote'); ?></td>
                                            <td class="px-6 py-4 staff-status-cell">
                                                <?php if ($staff['status'] === 'Active'): ?>
                                                    <span class="bg-emerald-500/10 text-brand-emerald text-[9px] font-bold px-2 py-0.5 rounded-full">Active</span>
                                                <?php else: ?>
                                                    <span class="bg-red-500/10 text-red-500 text-[9px] font-bold px-2 py-0.5 rounded-full">Suspended</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="px-6 py-4 text-right space-x-1 whitespace-nowrap">
                                                <button class="bg-[#1e293b] hover:bg-slate-800 text-slate-300 hover:text-white px-2.5 py-1 rounded-lg text-[10px] font-semibold transition edit-staff-btn" 
                                                        data-id="<?php echo $staff['id']; ?>"
                                                        data-name="<?php echo htmlspecialchars($staff['name']); ?>"
                                                        data-username="<?php echo htmlspecialchars($staff['username']); ?>"
                                                        data-email="<?php echo htmlspecialchars($staff['email']); ?>"
                                                        data-role-id="<?php echo $staff['role_id']; ?>"
                                                        data-branch="<?php echo htmlspecialchars($staff['branch']); ?>"
                                                        data-status="<?php echo htmlspecialchars($staff['status']); ?>">
                                                    <i class="fa-solid fa-pen-to-square"></i> Edit
                                                </button>

                                                <?php if ($staff['status'] === 'Active'): ?>
                                                    <button class="bg-red-500/20 hover:bg-red-500 text-red-400 hover:text-white px-2.5 py-1 rounded-lg text-[10px] font-semibold transition toggle-status-btn" 
                                                            data-id="<?php echo $staff['id']; ?>" 
                                                            data-target-status="Suspended">
                                                        Suspend
                                                    </button>
                                                    <button class="bg-purple-500/20 hover:bg-purple-600 text-purple-300 hover:text-white px-2.5 py-1 rounded-lg text-[10px] font-semibold transition simulate-login-btn" 
                                                            data-id="<?php echo $staff['id']; ?>">
                                                        <i class="fa-solid fa-user-secret mr-1"></i> Simulate
                                                    </button>
                                                <?php else: ?>
                                                    <button class="bg-emerald-500/20 hover:bg-emerald-600 text-brand-emerald hover:text-white px-2.5 py-1 rounded-lg text-[10px] font-semibold transition toggle-status-btn" 
                                                            data-id="<?php echo $staff['id']; ?>" 
                                                            data-target-status="Active">
                                                        Re-activate
                                                    </button>
                                                    <button class="bg-purple-500/10 text-purple-500/40 px-2.5 py-1 rounded-lg text-[10px] font-semibold cursor-not-allowed" disabled>
                                                        <i class="fa-solid fa-user-secret mr-1"></i> Simulate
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
            </div>

            <!-- Tab 2: Roles Matrix -->
            <div id="tab-content-roles" class="hidden grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
                
                <!-- Roles list -->
                <div class="lg:col-span-1 bg-[#0E1626] border border-slate-900 rounded-3xl p-6 shadow-premium space-y-4">
                    <h3 class="font-display font-bold text-sm text-white">Administrative Tiers</h3>
                    
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead>
                                <tr class="text-[10px] text-slate-500 uppercase tracking-wider border-b border-slate-900 pb-2">
                                    <th class="pb-3 font-semibold">Role Name</th>
                                    <th class="pb-3 font-semibold text-center">Clearance</th>
                                    <th class="pb-3 font-semibold text-center">Staff</th>
                                    <th class="pb-3 font-semibold text-right">Action</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-900/60" id="role-tbody">
                                <?php foreach ($roles_list as $role): ?>
                                    <tr class="hover:bg-[#111B2E]/30 transition duration-150 role-row" id="role-row-<?php echo $role['id']; ?>">
                                        <td class="py-4 font-bold text-white"><?php echo htmlspecialchars($role['name']); ?></td>
                                        <td class="py-4 text-center text-slate-400 font-mono">Lvl <?php echo $role['clearance_level']; ?></td>
                                        <td class="py-4 text-center text-white font-semibold"><?php echo $role['staff_count']; ?></td>
                                        <td class="py-4 text-right">
                                            <button class="text-brand-blue hover:underline font-semibold edit-permissions-btn" data-role-id="<?php echo $role['id']; ?>">Map Matrix</button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Matrix checklist editor -->
                <div class="lg:col-span-2 bg-[#0E1626] border border-slate-900 rounded-3xl p-6 shadow-premium space-y-4">
                    <h3 class="font-display font-bold text-sm text-white flex items-center gap-1.5">
                        <i class="fa-solid fa-user-lock text-brand-emerald"></i> Permissions Matrix
                    </h3>
                    
                    <form id="matrix-form" class="space-y-4">
                        <input type="hidden" name="action" value="save_role_permissions">
                        <input type="hidden" name="role_id" id="matrix-role-id" value="<?php echo !empty($roles_list) ? $roles_list[0]['id'] : ''; ?>">
                        
                        <div>
                            <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Active Role Target</label>
                            <input type="text" id="matrix-active-role" readonly value="<?php echo !empty($roles_list) ? htmlspecialchars($roles_list[0]['name']) : 'No Roles Defined'; ?>" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full font-semibold">
                        </div>
                        
                        <div class="space-y-3.5 text-xs">
                            <label class="block text-[10px] text-slate-500 uppercase tracking-widest font-semibold">Assigned Capabilities</label>
                            
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <?php
                                $modules = [
                                    'Manage Accounts' => 'View, Edit, Ban, and Approve User Registrations',
                                    'Deposits' => 'Review and Approve Inbound Wire / Deposit Queue',
                                    'Withdrawals' => 'Validate and Clear Outbound Funds / Wires Queue',
                                    'FDR' => 'Manage Fixed Deposit Receipts Configurations',
                                    'DPS' => 'Configure and Monitor Pension Savings Plans',
                                    'Loans' => 'Assess Risk and Disburse Requested Lending Capital',
                                    'Support Tickets' => 'Resolve Inbound Inquiries and Support Tickets',
                                    'Branch Offices' => 'Modify Branch Locations and Parameters',
                                    'Frontend CMS' => 'Adjust Public Bank Content & Copy Modules',
                                    'Gateways & Settings' => 'Access General configurations, Gateways, Cron, Languages',
                                    'Admin Staff' => 'Modify Internal Administrator Accounts & View Audit Logs'
                                ];
                                $count = 0;
                                foreach ($modules as $key => $desc):
                                    $count++;
                                ?>
                                    <div class="flex items-start gap-2 bg-[#0c1220]/45 p-3 rounded-xl border border-slate-900/60 hover:border-slate-800 transition">
                                        <input type="checkbox" name="permissions[]" value="<?php echo $key; ?>" id="perm-<?php echo $count; ?>" class="w-4 h-4 text-brand-emerald bg-slate-950 border-slate-800 rounded focus:ring-brand-emerald mt-0.5">
                                        <label for="perm-<?php echo $count; ?>" class="text-slate-300 select-none">
                                            <span class="block font-bold text-white"><?php echo $key; ?></span>
                                            <span class="text-[10px] text-slate-500"><?php echo $desc; ?></span>
                                        </label>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <button type="submit" class="w-full bg-brand-emerald hover:bg-emerald-600 text-white font-semibold py-2.5 rounded-xl text-xs shadow-md transition flex items-center justify-center gap-1.5">
                            <i class="fa-solid fa-sync"></i> Sync Permission Grid
                        </button>
                    </form>
                </div>
            </div>
        </main>
    </div>
</div>

<!-- Invite Staff Modal -->
<div id="add-staff-modal" class="hidden fixed inset-0 z-50 bg-black/60 backdrop-blur-sm justify-center items-center p-4 modal-container">
    <div class="bg-white dark:bg-[#0E1626] border border-slate-200 dark:border-slate-800 rounded-3xl w-full max-w-md p-6 shadow-2xl space-y-4 text-slate-800 dark:text-white">
        <div class="flex justify-between items-start">
            <h3 class="font-display font-bold text-sm text-slate-900 dark:text-white">Register Co-admin / Staff</h3>
            <button class="w-8 h-8 rounded-lg hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-400 flex items-center justify-center modal-close-btn">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        
        <form id="add-staff-form" class="space-y-4">
            <input type="hidden" name="action" value="add_staff">
            
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Full Name</label>
                    <input type="text" name="name" required placeholder="John Doe" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full">
                </div>
                <div>
                    <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Username</label>
                    <input type="text" name="username" required placeholder="johndoe" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full">
                </div>
            </div>
            
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Email Address</label>
                    <input type="email" name="email" required placeholder="john@apexbank.com" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full">
                </div>
                <div>
                    <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Password</label>
                    <input type="password" name="password" required placeholder="••••••••" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full">
                </div>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Staff Role</label>
                    <select name="role_id" required class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full">
                        <?php foreach ($roles_list as $role): ?>
                            <option value="<?php echo $role['id']; ?>"><?php echo htmlspecialchars($role['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Office Branch</label>
                    <select name="branch" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full">
                        <option value="San Francisco HQ">San Francisco HQ</option>
                        <option value="London Office">London Office</option>
                        <option value="Tokyo Hub">Tokyo Hub</option>
                        <option value="Remote">Remote Operations</option>
                    </select>
                </div>
            </div>

            <button type="submit" class="w-full bg-brand-emerald hover:bg-emerald-600 text-white font-semibold py-2.5 rounded-xl text-xs shadow-md transition flex items-center justify-center gap-1.5">
                <i class="fa-solid fa-user-plus"></i> Save Staff Member
            </button>
        </form>
    </div>
</div>

<!-- Edit Staff Modal -->
<div id="edit-staff-modal" class="hidden fixed inset-0 z-50 bg-black/60 backdrop-blur-sm justify-center items-center p-4 modal-container">
    <div class="bg-white dark:bg-[#0E1626] border border-slate-200 dark:border-slate-800 rounded-3xl w-full max-w-md p-6 shadow-2xl space-y-4 text-slate-800 dark:text-white">
        <div class="flex justify-between items-start">
            <h3 class="font-display font-bold text-sm text-slate-900 dark:text-white">Edit Staff details</h3>
            <button class="w-8 h-8 rounded-lg hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-400 flex items-center justify-center modal-close-btn">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        
        <form id="edit-staff-form" class="space-y-4">
            <input type="hidden" name="action" value="edit_staff">
            <input type="hidden" name="staff_id" id="edit-staff-id">
            
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Full Name</label>
                    <input type="text" name="name" id="edit-staff-name" required placeholder="John Doe" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full">
                </div>
                <div>
                    <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Username</label>
                    <input type="text" name="username" id="edit-staff-username" required placeholder="johndoe" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full">
                </div>
            </div>
            
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Email Address</label>
                    <input type="email" name="email" id="edit-staff-email" required placeholder="john@apexbank.com" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full">
                </div>
                <div>
                    <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Update Password</label>
                    <input type="password" name="password" placeholder="Leave blank to keep same" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full">
                </div>
            </div>

            <div class="grid grid-cols-3 gap-4">
                <div>
                    <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Staff Role</label>
                    <select name="role_id" id="edit-staff-role-id" required class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full">
                        <?php foreach ($roles_list as $role): ?>
                            <option value="<?php echo $role['id']; ?>"><?php echo htmlspecialchars($role['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Office Branch</label>
                    <select name="branch" id="edit-staff-branch" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full">
                        <option value="San Francisco HQ">San Francisco HQ</option>
                        <option value="London Office">London Office</option>
                        <option value="Tokyo Hub">Tokyo Hub</option>
                        <option value="Remote">Remote Operations</option>
                    </select>
                </div>
                <div>
                    <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Status</label>
                    <select name="status" id="edit-staff-status" required class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full font-bold">
                        <option value="Active">Active</option>
                        <option value="Suspended">Suspended</option>
                    </select>
                </div>
            </div>

            <button type="submit" class="w-full bg-brand-emerald hover:bg-emerald-600 text-white font-semibold py-2.5 rounded-xl text-xs shadow-md transition flex items-center justify-center gap-1.5">
                <i class="fa-solid fa-save"></i> Save Profile Details
            </button>
        </form>
    </div>
</div>

<!-- Add Role Modal -->
<div id="add-role-modal" class="hidden fixed inset-0 z-50 bg-black/60 backdrop-blur-sm justify-center items-center p-4 modal-container">
    <div class="bg-white dark:bg-[#0E1626] border border-slate-200 dark:border-slate-800 rounded-3xl w-full max-w-sm p-6 shadow-2xl space-y-4 text-slate-800 dark:text-white">
        <div class="flex justify-between items-start">
            <h3 class="font-display font-bold text-sm text-slate-900 dark:text-white">Create Security Role</h3>
            <button class="w-8 h-8 rounded-lg hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-400 flex items-center justify-center modal-close-btn">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        
        <form id="add-role-form" class="space-y-4">
            <input type="hidden" name="action" value="add_role">
            <div>
                <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Role Designation Name</label>
                <input type="text" name="name" required placeholder="Auditor" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full">
            </div>
            
            <div>
                <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Clearance level (1-5)</label>
                <input type="number" name="clearance_level" min="1" max="5" required placeholder="3" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full font-mono">
            </div>

            <button type="submit" class="w-full bg-brand-emerald hover:bg-emerald-600 text-white font-semibold py-2.5 rounded-xl text-xs shadow-md transition">
                Register Role Tier
            </button>
        </form>
    </div>
</div>

<script>
// Expose roles list to JavaScript
const rolesData = <?php echo json_encode($roles_js); ?>;
let activeTab = 'staff';

function switchTab(tab) {
    activeTab = tab;
    if (tab === 'staff') {
        $('#tab-btn-staff').addClass('bg-brand-emerald text-white').removeClass('text-slate-400 hover:text-white');
        $('#tab-btn-roles').removeClass('bg-brand-emerald text-white').addClass('text-slate-400 hover:text-white');
        $('#tab-content-staff').removeClass('hidden');
        $('#tab-content-roles').addClass('hidden');
        $('#action-btn-add').html('<i class="fa-solid fa-plus"></i> Add Staff').off('click').on('click', function() {
            $('#add-staff-modal').removeClass('hidden').addClass('flex');
        });
    } else {
        $('#tab-btn-roles').addClass('bg-brand-emerald text-white').removeClass('text-slate-400 hover:text-white');
        $('#tab-btn-staff').removeClass('bg-brand-emerald text-white').addClass('text-slate-400 hover:text-white');
        $('#tab-content-roles').removeClass('hidden');
        $('#tab-content-staff').addClass('hidden');
        $('#action-btn-add').html('<i class="fa-solid fa-plus"></i> Add Role').off('click').on('click', function() {
            $('#add-role-modal').removeClass('hidden').addClass('flex');
        });

        // Initialize permission matrix checkboxes for the first role
        const firstRoleId = $('#matrix-role-id').val();
        if (firstRoleId) {
            loadRolePermissions(firstRoleId);
        }
    }
}

function loadRolePermissions(roleId) {
    const role = rolesData[roleId];
    if (!role) return;

    $('#matrix-role-id').val(role.id);
    $('#matrix-active-role').val(role.name);

    // Uncheck all first
    $('#matrix-form input[type="checkbox"]').prop('checked', false);

    // Check matching ones
    if (role.permissions && Array.isArray(role.permissions)) {
        role.permissions.forEach(perm => {
            $(`#matrix-form input[type="checkbox"][value="${perm}"]`).prop('checked', true);
        });
    }
}

$(document).ready(function() {
    // Action button initially bound to Add Staff modal
    $('#action-btn-add').on('click', function() {
        $('#add-staff-modal').removeClass('hidden').addClass('flex');
    });

    // Map Matrix Button Click Handler
    $(document).on('click', '.edit-permissions-btn', function() {
        const roleId = $(this).data('role-id');
        loadRolePermissions(roleId);
        window.showToast('Matrix Loaded', 'Displaying capabilities checklist for ' + rolesData[roleId].name + '.', 'info');
    });

    // Open Edit Staff Modal
    $(document).on('click', '.edit-staff-btn', function() {
        const id = $(this).data('id');
        const name = $(this).data('name');
        const username = $(this).data('username');
        const email = $(this).data('email');
        const roleId = $(this).data('role-id');
        const branch = $(this).data('branch');
        const status = $(this).data('status');

        $('#edit-staff-id').val(id);
        $('#edit-staff-name').val(name);
        $('#edit-staff-username').val(username);
        $('#edit-staff-email').val(email);
        $('#edit-staff-role-id').val(roleId);
        $('#edit-staff-branch').val(branch || 'Remote');
        $('#edit-staff-status').val(status);

        $('#edit-staff-modal').removeClass('hidden').addClass('flex');
    });

    // Toggle Staff Status (Suspend / Reactivate)
    $(document).on('click', '.toggle-status-btn', function() {
        const staffId = $(this).data('id');
        const targetStatus = $(this).data('target-status');

        $.ajax({
            url: 'save_staff.php',
            type: 'POST',
            data: {
                action: 'toggle_staff_status',
                staff_id: staffId,
                status: targetStatus
            },
            dataType: 'json',
            success: function(res) {
                if (res.status === 'success') {
                    window.showToast('Status Updated', res.message, 'success');
                    setTimeout(() => {
                        window.location.reload();
                    }, 1000);
                } else {
                    window.showToast('Error', res.message, 'danger');
                }
            },
            error: function() {
                window.showToast('Error', 'Communication failure with saving endpoint.', 'danger');
            }
        });
    });

    // Simulate Staff Login
    $(document).on('click', '.simulate-login-btn', function() {
        const staffId = $(this).data('id');

        $.ajax({
            url: 'save_staff.php',
            type: 'POST',
            data: {
                action: 'login_as_staff',
                staff_id: staffId
            },
            dataType: 'json',
            success: function(res) {
                if (res.status === 'success') {
                    window.showToast('Simulation Started', res.message, 'success');
                    setTimeout(() => {
                        window.location.href = res.redirect;
                    }, 1200);
                } else {
                    window.showToast('Error', res.message, 'danger');
                }
            },
            error: function() {
                window.showToast('Error', 'Failed to initiate simulated session.', 'danger');
            }
        });
    });

    // Forms Submission via Ajax
    $('#add-staff-form, #edit-staff-form, #add-role-form, #matrix-form').on('submit', function(e) {
        e.preventDefault();
        const form = $(this);
        const submitBtn = form.find('[type="submit"]');
        const originalHtml = submitBtn.html();

        submitBtn.prop('disabled', true).html('<i class="fa-solid fa-spinner animate-spin"></i> Processing...');

        $.ajax({
            url: 'save_staff.php',
            type: 'POST',
            data: form.serialize(),
            dataType: 'json',
            success: function(res) {
                submitBtn.prop('disabled', false).html(originalHtml);
                if (res.status === 'success') {
                    window.showToast('Success', res.message, 'success');
                    form.closest('.modal-container').addClass('hidden').removeClass('flex');
                    form[0].reset();
                    setTimeout(() => {
                        window.location.reload();
                    }, 1000);
                } else {
                    window.showToast('Validation Error', res.message, 'danger');
                }
            },
            error: function() {
                submitBtn.prop('disabled', false).html(originalHtml);
                window.showToast('Error', 'Communication failure with saving endpoint.', 'danger');
            }
        });
    });

    // Close Modals on Cross click
    $('.modal-close-btn').on('click', function() {
        $(this).closest('.modal-container').addClass('hidden').removeClass('flex');
    });
});
</script>

<script src="../assets/js/app.js"></script>
</body>
</html>
