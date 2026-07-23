<?php
$prefix = isset($path_prefix) ? $path_prefix : '';
?>
<!-- Admin Dashboard Header -->
<header class="sticky top-0 z-20 h-16 bg-[#0B0F19] border-b border-slate-900 transition-colors duration-300 flex items-center justify-between px-4 lg:px-8 text-white">
    <!-- Sidebar Toggle & Brand (Mobile) -->
    <div class="flex items-center gap-3">
        <button id="sidebar-toggle" class="lg:hidden w-10 h-10 border border-slate-800 text-slate-400 rounded-lg flex items-center justify-center hover:bg-slate-800">
            <i class="fa-solid fa-bars-staggered"></i>
        </button>
        <div class="lg:hidden flex items-center gap-2">
            <span class="w-8 h-8 rounded-lg bg-gradient-to-tr from-brand-emerald to-brand-blue flex items-center justify-center text-white font-bold text-sm">
                <i class="fa-solid fa-circle-nodes text-xs"></i>
            </span>
            <span class="font-display font-extrabold text-base tracking-tight text-white">ApexConsole</span>
        </div>
        
        <!-- Server status indicator (Desktop) -->
        <div class="hidden sm:flex items-center gap-2 bg-[#0E1626] border border-slate-800 rounded-full px-3 py-1 text-xs">
            <span class="w-2 h-2 rounded-full bg-emerald-500 animate-ping"></span>
            <span class="text-slate-400">Node Cluster: <span class="text-emerald-500 font-semibold">Operational</span></span>
        </div>
    </div>

    <!-- Header Actions (Theme, notifications, profile) -->
    <div class="flex items-center gap-3">
        <!-- Theme Toggle -->
        <button id="theme-toggle" class="w-9 h-9 rounded-lg border border-slate-800 text-slate-400 hover:text-brand-emerald flex items-center justify-center transition-all duration-200" aria-label="Toggle Theme">
            <i class="fa-solid <?php echo ($theme_mode === 'dark') ? 'fa-sun' : 'fa-moon'; ?>"></i>
        </button>

        <!-- Warning Bell Dropdown -->
        <div class="relative">
            <button id="notification-btn" class="w-9 h-9 rounded-lg border border-slate-800 text-slate-400 hover:text-red-500 flex items-center justify-center transition-all relative">
                <i class="fa-solid fa-triangle-exclamation"></i>
                <span class="absolute top-1 right-1 w-2.5 h-2.5 bg-amber-500 rounded-full ring-2 ring-[#0B0F19]"></span>
            </button>
            
            <!-- Dropdown Menu -->
            <div id="notification-dropdown" class="hidden absolute right-0 mt-2 w-80 bg-[#0F172A] border border-slate-800 rounded-xl shadow-premium z-50 py-2">
                <div class="px-4 py-2 border-b border-slate-800 flex justify-between items-center">
                    <span class="font-semibold text-white text-xs">Security & KYC Alerts</span>
                    <span class="text-[10px] text-amber-500 font-semibold">Action Required</span>
                </div>
                <div class="max-h-64 overflow-y-auto">
                    <a href="<?php echo $prefix; ?>admin/users.php?filter=kyc_pending" class="block px-4 py-3 hover:bg-slate-800/50 border-b border-slate-800/50 transition">
                        <div class="flex gap-3">
                            <div class="w-8 h-8 rounded-full bg-amber-900/30 text-amber-500 flex items-center justify-center flex-shrink-0 text-xs border border-amber-900/30">
                                <i class="fa-solid fa-user-shield"></i>
                            </div>
                            <div>
                                <p class="text-xs text-slate-300"><span class="font-semibold">KYC Verification:</span> 4 profiles pending documentation approval.</p>
                                <p class="text-[10px] text-slate-500 mt-1">10 mins ago</p>
                            </div>
                        </div>
                    </a>
                    <a href="<?php echo $prefix; ?>admin/index.php" class="block px-4 py-3 hover:bg-slate-800/50 border-b border-slate-800/50 transition">
                        <div class="flex gap-3">
                            <div class="w-8 h-8 rounded-full bg-red-950 text-red-400 flex items-center justify-center flex-shrink-0 text-xs border border-red-900/30">
                                <i class="fa-solid fa-shield-halved"></i>
                            </div>
                            <div>
                                <p class="text-xs text-slate-300"><span class="font-semibold">Fraud Trigger:</span> Large withdrawal request ($45,000) flagged for validation.</p>
                                <p class="text-[10px] text-slate-500 mt-1">1 hour ago</p>
                            </div>
                        </div>
                    </a>
                </div>
            </div>
        </div>

        <!-- Admin Profile -->
        <div class="relative">
            <button id="user-profile-btn" class="flex items-center gap-2 focus:outline-none">
                <?php 
                $staff_avatar = !empty($current_staff['avatar']) 
                    ? $prefix . $current_staff['avatar'] 
                    : 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?q=80&w=256&auto=format&fit=crop';
                ?>
                <img src="<?= htmlspecialchars($staff_avatar) ?>" alt="Admin" class="w-9 h-9 rounded-full object-cover border border-slate-800 shadow-sm">
                <i class="fa-solid fa-chevron-down text-[10px] text-slate-500 hidden sm:inline"></i>
            </button>
            
            <div id="user-profile-dropdown" class="hidden absolute right-0 mt-2 w-48 bg-[#0F172A] border border-slate-800 rounded-xl shadow-premium z-50 py-2">
                <div class="px-4 py-2 border-b border-slate-800">
                    <p class="text-xs font-semibold text-white"><?= htmlspecialchars($current_staff['name'] ?? 'Administrator') ?></p>
                    <p class="text-[10px] text-slate-500"><?= htmlspecialchars($current_staff['email'] ?? 'Security Clearance') ?></p>
                </div>
                <a href="<?php echo $prefix; ?>admin/profile.php" class="block px-4 py-2 text-xs text-brand-emerald font-semibold hover:bg-slate-800"><i class="fa-solid fa-user-gear mr-1.5"></i> Edit Profile</a>
                <a href="<?php echo $prefix; ?>admin/settings.php" class="block px-4 py-2 text-xs text-slate-300 hover:bg-slate-800">System Settings</a>
                <a href="<?php echo $prefix; ?>admin/staff-logs.php" class="block px-4 py-2 text-xs text-slate-300 hover:bg-slate-800">Audit Logs</a>
                <hr class="border-slate-800 my-1">
                <a href="<?php echo $prefix; ?>logout.php" class="block px-4 py-2 text-xs text-red-400 hover:bg-slate-800">Log Out Console</a>
            </div>
        </div>
    </div>
</header>
