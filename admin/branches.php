<?php
require_once '../includes/admin_auth_check.php';
$page_title = "Branch Offices | ApexBank Console";
$path_prefix = "../";
include '../includes/head.php';

// Include DB connection


if (!isset($pdo) || $pdo === null) {
    die("Database connection error in branches.php");
}

// Fetch all branches
$stmt = $pdo->query("SELECT * FROM branches ORDER BY id DESC");
$branches_list = $stmt->fetchAll();

// Fetch all branch staff with assigned branches joined
$stmt = $pdo->query("
    SELECT bs.*, 
           GROUP_CONCAT(b.name SEPARATOR '||') as assigned_branches_list,
           GROUP_CONCAT(b.id SEPARATOR ',') as assigned_branch_ids
    FROM branch_staff bs
    LEFT JOIN branch_staff_assignments bsa ON bs.id = bsa.staff_id
    LEFT JOIN branches b ON bsa.branch_id = b.id
    GROUP BY bs.id
    ORDER BY bs.id DESC
");
$branch_staff_list = $stmt->fetchAll();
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
                    <h1 class="font-display font-extrabold text-xl sm:text-2xl text-white">Branch Office Management</h1>
                    <p class="text-xs text-slate-500">Monitor physical branch nodes, manage locations, and allocate branch managers and account officers.</p>
                </div>
                
                <!-- Tab Switcher & Actions -->
                <div class="flex items-center gap-3 w-full sm:w-auto">
                    <div class="bg-[#0E1626] border border-slate-900 rounded-xl p-1 flex">
                        <button id="tab-btn-branches" class="px-4 py-1.5 rounded-lg text-xs font-semibold transition bg-brand-emerald text-white" onclick="switchTab('branches')">
                            Branches
                        </button>
                        <button id="tab-btn-staff" class="px-4 py-1.5 rounded-lg text-xs font-semibold transition text-slate-400 hover:text-white" onclick="switchTab('staff')">
                            Branch Staff
                        </button>
                    </div>

                    <button id="action-btn-add" class="bg-brand-emerald text-white px-4 py-2 rounded-xl text-xs font-semibold hover:bg-emerald-600 transition glow-btn flex items-center gap-1.5">
                        <i class="fa-solid fa-plus"></i> Add Branch
                    </button>
                </div>
            </div>

            <!-- Tab 1: Branches List -->
            <div id="tab-content-branches" class="space-y-6">
                <div class="bg-[#0E1626] border border-slate-900 rounded-3xl shadow-premium overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead>
                                <tr class="text-[10px] text-slate-500 uppercase tracking-wider bg-[#0c1220] border-b border-slate-900">
                                    <th class="px-6 py-3.5 font-semibold">Branch Title</th>
                                    <th class="px-6 py-3.5 font-semibold">Office Address</th>
                                    <th class="px-6 py-3.5 font-semibold">Routing & SWIFT</th>
                                    <th class="px-6 py-3.5 font-semibold">Contact Info</th>
                                    <th class="px-6 py-3.5 font-semibold text-center">Status</th>
                                    <th class="px-6 py-3.5 font-semibold text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-900/60" id="branch-tbody">
                                <?php if (empty($branches_list)): ?>
                                    <tr>
                                        <td colspan="6" class="px-6 py-8 text-center text-slate-500">No branches configured in the system.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($branches_list as $branch): ?>
                                        <tr class="hover:bg-[#111B2E]/30 transition duration-150 branch-row" id="branch-row-<?php echo $branch['id']; ?>">
                                            <td class="px-6 py-4">
                                                <p class="font-bold text-white"><?php echo htmlspecialchars($branch['name']); ?></p>
                                                <p class="text-[9px] text-slate-550 font-mono">Code: <?php echo htmlspecialchars($branch['code']); ?></p>
                                            </td>
                                            <td class="px-6 py-4 text-slate-400 max-w-xs truncate"><?php echo htmlspecialchars($branch['address']); ?></td>
                                            <td class="px-6 py-4 text-slate-400 font-mono">
                                                <p>RTN: <?php echo htmlspecialchars($branch['routing_number'] ?: 'N/A'); ?></p>
                                                <p class="text-[9px] text-slate-500">SWIFT: <?php echo htmlspecialchars($branch['swift_code'] ?: 'N/A'); ?></p>
                                            </td>
                                            <td class="px-6 py-4 text-slate-400">
                                                <p><?php echo htmlspecialchars($branch['email'] ?: 'No Email'); ?></p>
                                                <p class="text-[9px] text-slate-500">Phone: <?php echo htmlspecialchars($branch['phone'] ?: 'N/A'); ?></p>
                                            </td>
                                            <td class="px-6 py-4 text-center branch-status-cell">
                                                <?php if ($branch['status'] === 'Enabled'): ?>
                                                    <span class="bg-emerald-500/10 text-brand-emerald text-[9px] font-bold px-2 py-0.5 rounded-full">Operational</span>
                                                <?php else: ?>
                                                    <span class="bg-red-500/10 text-red-500 text-[9px] font-bold px-2 py-0.5 rounded-full">Offline</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="px-6 py-4 text-right space-x-1 whitespace-nowrap">
                                                <button class="bg-[#1e293b] hover:bg-slate-800 text-slate-300 hover:text-white px-2.5 py-1 rounded-lg text-[10px] font-semibold transition edit-branch-btn"
                                                        data-id="<?php echo $branch['id']; ?>"
                                                        data-name="<?php echo htmlspecialchars($branch['name']); ?>"
                                                        data-code="<?php echo htmlspecialchars($branch['code']); ?>"
                                                        data-routing="<?php echo htmlspecialchars($branch['routing_number']); ?>"
                                                        data-swift="<?php echo htmlspecialchars($branch['swift_code']); ?>"
                                                        data-phone="<?php echo htmlspecialchars($branch['phone']); ?>"
                                                        data-mobile="<?php echo htmlspecialchars($branch['mobile']); ?>"
                                                        data-email="<?php echo htmlspecialchars($branch['email']); ?>"
                                                        data-fax="<?php echo htmlspecialchars($branch['fax']); ?>"
                                                        data-address="<?php echo htmlspecialchars($branch['address']); ?>"
                                                        data-map="<?php echo htmlspecialchars($branch['map_location']); ?>"
                                                        data-status="<?php echo htmlspecialchars($branch['status']); ?>">
                                                    <i class="fa-solid fa-pen-to-square"></i> Edit
                                                </button>

                                                <?php if ($branch['status'] === 'Enabled'): ?>
                                                    <button class="bg-red-500/20 hover:bg-red-500 text-red-400 hover:text-white px-2.5 py-1 rounded-lg text-[10px] font-semibold transition toggle-branch-btn" 
                                                            data-id="<?php echo $branch['id']; ?>" 
                                                            data-target-status="Disabled">
                                                        Disable
                                                    </button>
                                                <?php else: ?>
                                                    <button class="bg-emerald-500/20 hover:bg-emerald-600 text-brand-emerald hover:text-white px-2.5 py-1 rounded-lg text-[10px] font-semibold transition toggle-branch-btn" 
                                                            data-id="<?php echo $branch['id']; ?>" 
                                                            data-target-status="Enabled">
                                                        Enable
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

            <!-- Tab 2: Branch Staff List -->
            <div id="tab-content-staff" class="hidden space-y-6">
                <div class="bg-[#0E1626] border border-slate-900 rounded-3xl shadow-premium overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead>
                                <tr class="text-[10px] text-slate-500 uppercase tracking-wider bg-[#0c1220] border-b border-slate-900">
                                    <th class="px-6 py-3.5 font-semibold">Staff Name</th>
                                    <th class="px-6 py-3.5 font-semibold">Mobile & Address</th>
                                    <th class="px-6 py-3.5 font-semibold">Designation</th>
                                    <th class="px-6 py-3.5 font-semibold">Assigned Office(s)</th>
                                    <th class="px-6 py-3.5 font-semibold">CV/Resume</th>
                                    <th class="px-6 py-3.5 font-semibold text-center">Status</th>
                                    <th class="px-6 py-3.5 font-semibold text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-900/60" id="staff-tbody">
                                <?php if (empty($branch_staff_list)): ?>
                                    <tr>
                                        <td colspan="7" class="px-6 py-8 text-center text-slate-500">No branch staff registered.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($branch_staff_list as $staff): 
                                        $branches_assigned = $staff['assigned_branches_list'] ? explode('||', $staff['assigned_branches_list']) : [];
                                    ?>
                                        <tr class="hover:bg-[#111B2E]/30 transition duration-150 staff-row" id="staff-row-<?php echo $staff['id']; ?>">
                                            <td class="px-6 py-4 flex items-center gap-3">
                                                <div class="w-8 h-8 rounded-full bg-brand-cyan/10 border border-brand-cyan/20 text-brand-cyan flex items-center justify-center font-bold text-xs uppercase">
                                                    <?php echo substr($staff['name'], 0, 2); ?>
                                                </div>
                                                <div>
                                                    <p class="font-bold text-white"><?php echo htmlspecialchars($staff['name']); ?></p>
                                                    <p class="text-[9px] text-slate-500"><?php echo htmlspecialchars($staff['email']); ?></p>
                                                </div>
                                            </td>
                                            <td class="px-6 py-4 text-slate-400">
                                                <p class="font-mono"><?php echo htmlspecialchars($staff['mobile']); ?></p>
                                                <p class="text-[9px] text-slate-500 max-w-xs truncate"><?php echo htmlspecialchars($staff['address']); ?></p>
                                            </td>
                                            <td class="px-6 py-4 text-slate-400">
                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold <?php echo $staff['designation'] === 'Branch Manager' ? 'bg-purple-500/10 text-purple-400 border border-purple-500/20' : 'bg-blue-500/10 text-blue-400 border border-blue-500/20'; ?>">
                                                    <?php echo htmlspecialchars($staff['designation']); ?>
                                                </span>
                                            </td>
                                            <td class="px-6 py-4">
                                                <div class="flex flex-wrap gap-1">
                                                    <?php if (empty($branches_assigned)): ?>
                                                        <span class="text-slate-500 text-[10px]">Unassigned</span>
                                                    <?php else: ?>
                                                        <?php foreach ($branches_assigned as $b): ?>
                                                            <span class="bg-[#111B2E] text-slate-300 text-[9px] font-bold px-2 py-0.5 rounded border border-slate-800">
                                                                <?php echo htmlspecialchars($b); ?>
                                                            </span>
                                                        <?php endforeach; ?>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                            <td class="px-6 py-4">
                                                <?php if ($staff['resume_path']): ?>
                                                    <a href="<?php echo $path_prefix . htmlspecialchars($staff['resume_path']); ?>" target="_blank" class="text-brand-cyan hover:underline inline-flex items-center gap-1 font-semibold">
                                                        <i class="fa-solid fa-file-pdf"></i> View Resume
                                                    </a>
                                                <?php else: ?>
                                                    <span class="text-slate-500">None</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="px-6 py-4 text-center staff-status-cell">
                                                <?php if ($staff['status'] === 'Active'): ?>
                                                    <span class="bg-emerald-500/10 text-brand-emerald text-[9px] font-bold px-2 py-0.5 rounded-full">Active</span>
                                                <?php else: ?>
                                                    <span class="bg-red-500/10 text-red-500 text-[9px] font-bold px-2 py-0.5 rounded-full">Banned</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="px-6 py-4 text-right space-x-1 whitespace-nowrap">
                                                <button class="bg-[#1e293b] hover:bg-slate-800 text-slate-300 hover:text-white px-2.5 py-1 rounded-lg text-[10px] font-semibold transition edit-staff-btn" 
                                                        data-id="<?php echo $staff['id']; ?>"
                                                        data-name="<?php echo htmlspecialchars($staff['name']); ?>"
                                                        data-mobile="<?php echo htmlspecialchars($staff['mobile']); ?>"
                                                        data-email="<?php echo htmlspecialchars($staff['email']); ?>"
                                                        data-designation="<?php echo htmlspecialchars($staff['designation']); ?>"
                                                        data-address="<?php echo htmlspecialchars($staff['address']); ?>"
                                                        data-status="<?php echo htmlspecialchars($staff['status']); ?>"
                                                        data-branches="<?php echo htmlspecialchars($staff['assigned_branch_ids']); ?>">
                                                    <i class="fa-solid fa-pen-to-square"></i> Edit
                                                </button>

                                                <?php if ($staff['status'] === 'Active'): ?>
                                                    <button class="bg-red-500/20 hover:bg-red-500 text-red-400 hover:text-white px-2.5 py-1 rounded-lg text-[10px] font-semibold transition toggle-staff-status-btn" 
                                                            data-id="<?php echo $staff['id']; ?>" 
                                                            data-target-status="Banned">
                                                        Ban
                                                    </button>
                                                    <button class="bg-purple-500/20 hover:bg-purple-600 text-purple-300 hover:text-white px-2.5 py-1 rounded-lg text-[10px] font-semibold transition simulate-login-btn" 
                                                            data-id="<?php echo $staff['id']; ?>">
                                                        <i class="fa-solid fa-user-secret mr-1"></i> Simulate
                                                    </button>
                                                <?php else: ?>
                                                    <button class="bg-emerald-500/20 hover:bg-emerald-600 text-brand-emerald hover:text-white px-2.5 py-1 rounded-lg text-[10px] font-semibold transition toggle-staff-status-btn" 
                                                            data-id="<?php echo $staff['id']; ?>" 
                                                            data-target-status="Active">
                                                        Unban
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
        </main>
    </div>
</div>

<!-- Add Branch Modal -->
<div id="add-branch-modal" class="hidden fixed inset-0 z-50 bg-black/60 backdrop-blur-sm justify-center items-center p-4 modal-container">
    <div class="bg-white dark:bg-[#0E1626] border border-slate-200 dark:border-slate-800 rounded-3xl w-full max-w-md p-6 shadow-2xl space-y-4 text-slate-800 dark:text-white">
        <div class="flex justify-between items-start">
            <h3 class="font-display font-bold text-sm text-slate-900 dark:text-white">Add New Branch</h3>
            <button class="w-8 h-8 rounded-lg hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-400 flex items-center justify-center modal-close-btn">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        
        <form id="add-branch-form" class="space-y-3 text-xs">
            <input type="hidden" name="action" value="add_branch">
            
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Branch Name *</label>
                    <input type="text" name="name" required placeholder="Tokyo Hub" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 focus:outline-none w-full">
                </div>
                <div>
                    <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Branch Code *</label>
                    <input type="text" name="code" required placeholder="TKY-03" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 focus:outline-none w-full">
                </div>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Routing Number</label>
                    <input type="text" name="routing_number" placeholder="121000248" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 focus:outline-none w-full">
                </div>
                <div>
                    <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">SWIFT Code</label>
                    <input type="text" name="swift_code" placeholder="APEXJPJT" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 focus:outline-none w-full">
                </div>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Phone</label>
                    <input type="text" name="phone" placeholder="+81-3-5555-0100" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 focus:outline-none w-full">
                </div>
                <div>
                    <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Mobile</label>
                    <input type="text" name="mobile" placeholder="+81-80-5555-0101" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 focus:outline-none w-full">
                </div>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Email Address</label>
                    <input type="email" name="email" placeholder="tokyo@apexbank.com" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 focus:outline-none w-full">
                </div>
                <div>
                    <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Fax</label>
                    <input type="text" name="fax" placeholder="+81-3-5555-0102" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 focus:outline-none w-full">
                </div>
            </div>

            <div>
                <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Physical Address *</label>
                <textarea name="address" required placeholder="Shibuya City, Tokyo 150-0002" rows="2" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 focus:outline-none w-full"></textarea>
            </div>

            <div>
                <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Google Map Location URL</label>
                <input type="text" name="map_location" placeholder="https://maps.google.com/?q=..." class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 focus:outline-none w-full">
            </div>

            <button type="submit" class="w-full bg-brand-emerald hover:bg-emerald-600 text-white font-semibold py-2.5 rounded-xl text-xs shadow-md transition flex items-center justify-center gap-1.5">
                <i class="fa-solid fa-save"></i> Submit Branch
            </button>
        </form>
    </div>
</div>

<!-- Edit Branch Modal -->
<div id="edit-branch-modal" class="hidden fixed inset-0 z-50 bg-black/60 backdrop-blur-sm justify-center items-center p-4 modal-container">
    <div class="bg-white dark:bg-[#0E1626] border border-slate-200 dark:border-slate-800 rounded-3xl w-full max-w-md p-6 shadow-2xl space-y-4 text-slate-800 dark:text-white">
        <div class="flex justify-between items-start">
            <h3 class="font-display font-bold text-sm text-slate-900 dark:text-white">Edit Branch details</h3>
            <button class="w-8 h-8 rounded-lg hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-400 flex items-center justify-center modal-close-btn">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        
        <form id="edit-branch-form" class="space-y-3 text-xs">
            <input type="hidden" name="action" value="edit_branch">
            <input type="hidden" name="branch_id" id="edit-branch-id">
            
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Branch Name *</label>
                    <input type="text" name="name" id="edit-branch-name" required class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 focus:outline-none w-full">
                </div>
                <div>
                    <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Branch Code *</label>
                    <input type="text" name="code" id="edit-branch-code" required class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 focus:outline-none w-full">
                </div>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Routing Number</label>
                    <input type="text" name="routing_number" id="edit-branch-routing" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 focus:outline-none w-full">
                </div>
                <div>
                    <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">SWIFT Code</label>
                    <input type="text" name="swift_code" id="edit-branch-swift" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 focus:outline-none w-full">
                </div>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Phone</label>
                    <input type="text" name="phone" id="edit-branch-phone" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 focus:outline-none w-full">
                </div>
                <div>
                    <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Mobile</label>
                    <input type="text" name="mobile" id="edit-branch-mobile" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 focus:outline-none w-full">
                </div>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Email Address</label>
                    <input type="email" name="email" id="edit-branch-email" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 focus:outline-none w-full">
                </div>
                <div>
                    <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Fax</label>
                    <input type="text" name="fax" id="edit-branch-fax" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 focus:outline-none w-full">
                </div>
            </div>

            <div>
                <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Physical Address *</label>
                <textarea name="address" id="edit-branch-address" required rows="2" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 focus:outline-none w-full"></textarea>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Google Map Location URL</label>
                    <input type="text" name="map_location" id="edit-branch-map" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 focus:outline-none w-full">
                </div>
                <div>
                    <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Status</label>
                    <select name="status" id="edit-branch-status" required class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 focus:outline-none w-full font-semibold">
                        <option value="Enabled">Enabled</option>
                        <option value="Disabled">Disabled</option>
                    </select>
                </div>
            </div>

            <button type="submit" class="w-full bg-brand-emerald hover:bg-emerald-600 text-white font-semibold py-2.5 rounded-xl text-xs shadow-md transition flex items-center justify-center gap-1.5">
                <i class="fa-solid fa-save"></i> Save Changes
            </button>
        </form>
    </div>
</div>

<!-- Add Staff Modal -->
<div id="add-staff-modal" class="hidden fixed inset-0 z-50 bg-black/60 backdrop-blur-sm justify-center items-center p-4 modal-container">
    <div class="bg-white dark:bg-[#0E1626] border border-slate-200 dark:border-slate-800 rounded-3xl w-full max-w-md p-6 shadow-2xl space-y-4 text-slate-800 dark:text-white">
        <div class="flex justify-between items-start">
            <h3 class="font-display font-bold text-sm text-slate-900 dark:text-white">Add New Branch Staff</h3>
            <button class="w-8 h-8 rounded-lg hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-400 flex items-center justify-center modal-close-btn">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        
        <form id="add-staff-form" class="space-y-3 text-xs" enctype="multipart/form-data">
            <input type="hidden" name="action" value="add_branch_staff">
            
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Full Name *</label>
                    <input type="text" name="name" required placeholder="John Doe" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 focus:outline-none w-full">
                </div>
                <div>
                    <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Mobile Number *</label>
                    <input type="text" name="mobile" required placeholder="+1-555-0100" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 focus:outline-none w-full">
                </div>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Email Address *</label>
                    <input type="email" name="email" required placeholder="john@apexbank.com" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 focus:outline-none w-full">
                </div>
                <div>
                    <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Password *</label>
                    <input type="password" name="password" required placeholder="••••••••" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 focus:outline-none w-full">
                </div>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Designation *</label>
                    <select name="designation" id="add-staff-designation" required class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 focus:outline-none w-full" onchange="toggleBranchesSelection('add')">
                        <option value="Account Officer">Account Officer</option>
                        <option value="Branch Manager">Branch Manager</option>
                    </select>
                </div>
                <div>
                    <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Upload Resume/CV</label>
                    <input type="file" name="resume" accept=".pdf,.doc,.docx,.txt,.rtf" class="bg-[#070A11] border border-slate-800 text-slate-400 rounded-lg px-3 py-1.5 text-[10px] focus:outline-none w-full">
                </div>
            </div>

            <div>
                <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Assign Office Branch(es) *</label>
                <div class="bg-[#070A11] border border-slate-800 rounded-lg p-3 space-y-2 max-h-32 overflow-y-auto" id="add-staff-branches-container">
                    <?php foreach ($branches_list as $branch): ?>
                        <div class="flex items-center">
                            <input type="checkbox" name="branches[]" value="<?php echo $branch['id']; ?>" id="add-bcheck-<?php echo $branch['id']; ?>" class="w-4 h-4 text-brand-emerald bg-slate-950 border-slate-800 rounded focus:ring-brand-emerald branch-checkbox">
                            <label for="add-bcheck-<?php echo $branch['id']; ?>" class="ml-2 text-slate-300"><?php echo htmlspecialchars($branch['name']); ?> (<?php echo htmlspecialchars($branch['code']); ?>)</label>
                        </div>
                    <?php endforeach; ?>
                </div>
                <p class="text-[9px] text-slate-500 mt-1 italic" id="add-staff-branches-hint">Account Officers can only be assigned to a single branch.</p>
            </div>

            <div>
                <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Residential Address *</label>
                <textarea name="address" required placeholder="San Francisco, CA" rows="2" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 focus:outline-none w-full"></textarea>
            </div>

            <button type="submit" class="w-full bg-brand-emerald hover:bg-emerald-600 text-white font-semibold py-2.5 rounded-xl text-xs shadow-md transition flex items-center justify-center gap-1.5">
                <i class="fa-solid fa-user-plus"></i> Register Staff
            </button>
        </form>
    </div>
</div>

<!-- Edit Staff Modal -->
<div id="edit-staff-modal" class="hidden fixed inset-0 z-50 bg-black/60 backdrop-blur-sm justify-center items-center p-4 modal-container">
    <div class="bg-white dark:bg-[#0E1626] border border-slate-200 dark:border-slate-800 rounded-3xl w-full max-w-md p-6 shadow-2xl space-y-4 text-slate-800 dark:text-white">
        <div class="flex justify-between items-start">
            <h3 class="font-display font-bold text-sm text-slate-900 dark:text-white">Edit Staff Details</h3>
            <button class="w-8 h-8 rounded-lg hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-400 flex items-center justify-center modal-close-btn">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        
        <form id="edit-staff-form" class="space-y-3 text-xs" enctype="multipart/form-data">
            <input type="hidden" name="action" value="edit_branch_staff">
            <input type="hidden" name="staff_id" id="edit-staff-id">
            
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Full Name *</label>
                    <input type="text" name="name" id="edit-staff-name" required class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 focus:outline-none w-full">
                </div>
                <div>
                    <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Mobile Number *</label>
                    <input type="text" name="mobile" id="edit-staff-mobile" required class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 focus:outline-none w-full">
                </div>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Email Address *</label>
                    <input type="email" name="email" id="edit-staff-email" required class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 focus:outline-none w-full">
                </div>
                <div>
                    <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Change Password</label>
                    <input type="password" name="password" placeholder="Leave blank to keep same" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 focus:outline-none w-full">
                </div>
            </div>

            <div class="grid grid-cols-3 gap-4">
                <div>
                    <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Designation *</label>
                    <select name="designation" id="edit-staff-designation" required class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 focus:outline-none w-full" onchange="toggleBranchesSelection('edit')">
                        <option value="Account Officer">Account Officer</option>
                        <option value="Branch Manager">Branch Manager</option>
                    </select>
                </div>
                <div>
                    <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Update Resume/CV</label>
                    <input type="file" name="resume" accept=".pdf,.doc,.docx,.txt,.rtf" class="bg-[#070A11] border border-slate-800 text-slate-400 rounded-lg px-2 py-1.5 text-[10px] focus:outline-none w-full">
                </div>
                <div>
                    <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Status *</label>
                    <select name="status" id="edit-staff-status" required class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 focus:outline-none w-full font-bold">
                        <option value="Active">Active</option>
                        <option value="Banned">Banned</option>
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Assign Office Branch(es) *</label>
                <div class="bg-[#070A11] border border-slate-800 rounded-lg p-3 space-y-2 max-h-32 overflow-y-auto" id="edit-staff-branches-container">
                    <?php foreach ($branches_list as $branch): ?>
                        <div class="flex items-center">
                            <input type="checkbox" name="branches[]" value="<?php echo $branch['id']; ?>" id="edit-bcheck-<?php echo $branch['id']; ?>" class="w-4 h-4 text-brand-emerald bg-slate-950 border-slate-800 rounded focus:ring-brand-emerald branch-checkbox">
                            <label for="edit-bcheck-<?php echo $branch['id']; ?>" class="ml-2 text-slate-300"><?php echo htmlspecialchars($branch['name']); ?> (<?php echo htmlspecialchars($branch['code']); ?>)</label>
                        </div>
                    <?php endforeach; ?>
                </div>
                <p class="text-[9px] text-slate-500 mt-1 italic" id="edit-staff-branches-hint">Account Officers can only be assigned to a single branch.</p>
            </div>

            <div>
                <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Residential Address *</label>
                <textarea name="address" id="edit-staff-address" required rows="2" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 focus:outline-none w-full"></textarea>
            </div>

            <button type="submit" class="w-full bg-brand-emerald hover:bg-emerald-600 text-white font-semibold py-2.5 rounded-xl text-xs shadow-md transition flex items-center justify-center gap-1.5">
                <i class="fa-solid fa-save"></i> Save Staff Profile
            </button>
        </form>
    </div>
</div>

<script>
let activeTab = 'branches';

function switchTab(tab) {
    activeTab = tab;
    if (tab === 'branches') {
        $('#tab-btn-branches').addClass('bg-brand-emerald text-white').removeClass('text-slate-400 hover:text-white');
        $('#tab-btn-staff').removeClass('bg-brand-emerald text-white').addClass('text-slate-400 hover:text-white');
        $('#tab-content-branches').removeClass('hidden');
        $('#tab-content-staff').addClass('hidden');
        $('#action-btn-add').html('<i class="fa-solid fa-plus"></i> Add Branch').off('click').on('click', function() {
            $('#add-branch-modal').removeClass('hidden').addClass('flex');
        });
    } else {
        $('#tab-btn-staff').addClass('bg-brand-emerald text-white').removeClass('text-slate-400 hover:text-white');
        $('#tab-btn-branches').removeClass('bg-brand-emerald text-white').addClass('text-slate-400 hover:text-white');
        $('#tab-content-staff').removeClass('hidden');
        $('#tab-content-branches').addClass('hidden');
        $('#action-btn-add').html('<i class="fa-solid fa-user-plus"></i> Add Staff').off('click').on('click', function() {
            $('#add-staff-modal').removeClass('hidden').addClass('flex');
            toggleBranchesSelection('add');
        });
    }
}

// Function to handle single vs multi-selection of branches based on Designation
function toggleBranchesSelection(mode) {
    const selector = mode === 'add' ? '#add-staff-designation' : '#edit-staff-designation';
    const container = mode === 'add' ? '#add-staff-branches-container' : '#edit-staff-branches-container';
    const hint = mode === 'add' ? '#add-staff-branches-hint' : '#edit-staff-branches-hint';
    
    const designation = $(selector).val();

    // Reset handler
    $(container + ' .branch-checkbox').off('change');

    if (designation === 'Account Officer') {
        $(hint).text('Account Officers can only be assigned to a single branch. Selecting one will uncheck others.');
        
        // Enforce single check in UI
        $(container + ' .branch-checkbox').on('change', function() {
            if ($(this).is(':checked')) {
                $(container + ' .branch-checkbox').not(this).prop('checked', false);
            }
        });

        // If multiple are checked, keep only the first checked
        let checkedBoxes = $(container + ' .branch-checkbox:checked');
        if (checkedBoxes.length > 1) {
            checkedBoxes.slice(1).prop('checked', false);
        }
    } else {
        $(hint).text('Branch Managers can be assigned to multiple branch offices simultaneously.');
    }
}

$(document).ready(function() {
    // Action Button Click
    $('#action-btn-add').on('click', function() {
        $('#add-branch-modal').removeClass('hidden').addClass('flex');
    });

    // Open Edit Branch Modal
    $(document).on('click', '.edit-branch-btn', function() {
        const id = $(this).data('id');
        const name = $(this).data('name');
        const code = $(this).data('code');
        const routing = $(this).data('routing');
        const swift = $(this).data('swift');
        const phone = $(this).data('phone');
        const mobile = $(this).data('mobile');
        const email = $(this).data('email');
        const fax = $(this).data('fax');
        const address = $(this).data('address');
        const map = $(this).data('map');
        const status = $(this).data('status');

        $('#edit-branch-id').val(id);
        $('#edit-branch-name').val(name);
        $('#edit-branch-code').val(code);
        $('#edit-branch-routing').val(routing || '');
        $('#edit-branch-swift').val(swift || '');
        $('#edit-branch-phone').val(phone || '');
        $('#edit-branch-mobile').val(mobile || '');
        $('#edit-branch-email').val(email || '');
        $('#edit-branch-fax').val(fax || '');
        $('#edit-branch-address').val(address);
        $('#edit-branch-map').val(map || '');
        $('#edit-branch-status').val(status);

        $('#edit-branch-modal').removeClass('hidden').addClass('flex');
    });

    // Toggle Branch operational status
    $(document).on('click', '.toggle-branch-btn', function() {
        const branchId = $(this).data('id');
        const targetStatus = $(this).data('target-status');

        $.ajax({
            url: 'save_branch.php',
            type: 'POST',
            data: {
                action: 'toggle_branch_status',
                branch_id: branchId,
                status: targetStatus
            },
            dataType: 'json',
            success: function(res) {
                if (res.status === 'success') {
                    window.showToast('Branch Status Updated', res.message, 'success');
                    setTimeout(() => {
                        window.location.reload();
                    }, 1000);
                } else {
                    window.showToast('Error', res.message, 'danger');
                }
            },
            error: function() {
                window.showToast('Error', 'Failed to communicate with branch endpoint.', 'danger');
            }
        });
    });

    // Open Edit Staff Modal
    $(document).on('click', '.edit-staff-btn', function() {
        const id = $(this).data('id');
        const name = $(this).data('name');
        const mobile = $(this).data('mobile');
        const email = $(this).data('email');
        const designation = $(this).data('designation');
        const address = $(this).data('address');
        const status = $(this).data('status');
        const assignedIdsStr = String($(this).data('branches') || '');

        $('#edit-staff-id').val(id);
        $('#edit-staff-name').val(name);
        $('#edit-staff-mobile').val(mobile);
        $('#edit-staff-email').val(email);
        $('#edit-staff-designation').val(designation);
        $('#edit-staff-address').val(address);
        $('#edit-staff-status').val(status);

        // Reset branch checkboxes
        $('#edit-staff-branches-container .branch-checkbox').prop('checked', false);

        // Check assigned ones
        if (assignedIdsStr) {
            const assignedIds = assignedIdsStr.split(',');
            assignedIds.forEach(bid => {
                $(`#edit-bcheck-${bid}`).prop('checked', true);
            });
        }

        toggleBranchesSelection('edit');
        $('#edit-staff-modal').removeClass('hidden').addClass('flex');
    });

    // Toggle Staff Status (Ban / Unban)
    $(document).on('click', '.toggle-staff-status-btn', function() {
        const staffId = $(this).data('id');
        const targetStatus = $(this).data('target-status');

        $.ajax({
            url: 'save_branch.php',
            type: 'POST',
            data: {
                action: 'toggle_branch_staff_status',
                staff_id: staffId,
                status: targetStatus
            },
            dataType: 'json',
            success: function(res) {
                if (res.status === 'success') {
                    window.showToast('Staff Access Updated', res.message, 'success');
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
            url: 'save_branch.php',
            type: 'POST',
            data: {
                action: 'login_as_branch_staff',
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

    // Submit branch Forms
    $('#add-branch-form, #edit-branch-form').on('submit', function(e) {
        e.preventDefault();
        const form = $(this);
        const submitBtn = form.find('[type="submit"]');
        const originalHtml = submitBtn.html();

        submitBtn.prop('disabled', true).html('<i class="fa-solid fa-spinner animate-spin"></i> Processing...');

        $.ajax({
            url: 'save_branch.php',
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
                window.showToast('Error', 'Failed to communicate with saving endpoint.', 'danger');
            }
        });
    });

    // Submit staff Forms (utilize FormData for Resume uploads!)
    $('#add-staff-form, #edit-staff-form').on('submit', function(e) {
        e.preventDefault();
        const form = $(this);
        const submitBtn = form.find('[type="submit"]');
        const originalHtml = submitBtn.html();

        // Count selected branch checkboxes
        const checkedCount = form.find('.branch-checkbox:checked').length;
        if (checkedCount === 0) {
            window.showToast('Validation Error', 'Please select at least one assigned branch.', 'danger');
            return;
        }

        submitBtn.prop('disabled', true).html('<i class="fa-solid fa-spinner animate-spin"></i> Saving...');

        // Use FormData to support files
        const formData = new FormData(this);

        $.ajax({
            url: 'save_branch.php',
            type: 'POST',
            data: formData,
            processData: false, // tell jQuery not to process data
            contentType: false, // tell jQuery not to set contentType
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

    // Close Modals
    $('.modal-close-btn').on('click', function() {
        $(this).closest('.modal-container').addClass('hidden').removeClass('flex');
    });
});
</script>

<script src="../assets/js/app.js"></script>
</body>
</html>
