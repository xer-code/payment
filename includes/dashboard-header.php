<?php
$prefix = isset($path_prefix) ? $path_prefix : '';
?>
<!-- User Dashboard Header -->
<header class="sticky top-0 z-20 h-16 bg-white dark:bg-brand-secondary border-b border-slate-100 dark:border-slate-800 transition-colors duration-300 flex items-center justify-between px-4 lg:px-8">
    <!-- Sidebar Toggle & Brand (Mobile) -->
    <div class="flex items-center gap-3">
        <button id="sidebar-toggle" class="lg:hidden w-10 h-10 border border-slate-200 dark:border-slate-700 text-slate-500 dark:text-slate-400 rounded-lg flex items-center justify-center hover:bg-slate-50 dark:hover:bg-slate-800">
            <i class="fa-solid fa-bars-staggered"></i>
        </button>
        <div class="lg:hidden flex items-center gap-2">
            <span class="w-8 h-8 rounded-lg bg-gradient-to-tr from-brand-blue to-brand-emerald flex items-center justify-center text-white font-bold text-sm">
                <i class="fa-solid fa-layer-group text-xs"></i>
            </span>
            <span class="font-display font-extrabold text-base tracking-tight text-slate-900 dark:text-white">Apex</span>
        </div>
        
        <!-- Search bar (Desktop) -->
        <div class="hidden md:flex items-center relative w-64">
            <i class="fa-solid fa-magnifying-glass absolute left-3 text-slate-400 text-sm"></i>
            <input type="text" placeholder="Search transactions, transfers..." class="bg-slate-50 dark:bg-brand-deep border border-slate-200 dark:border-slate-800 text-slate-800 dark:text-slate-200 placeholder-slate-400 rounded-lg pl-9 pr-4 py-2 text-xs focus:outline-none focus:ring-1 focus:ring-brand-emerald w-full">
        </div>
    </div>

    <!-- Header Actions (Theme, notifications, profile) -->
    <div class="flex items-center gap-3">
        <!-- Live Wallet Balance indicator (Desktop) -->
        <div class="hidden sm:flex flex-col text-right mr-2">
            <p class="text-[10px] text-slate-400 uppercase font-semibold tracking-wider">Available Balance</p>
            <p class="text-sm font-bold text-slate-900 dark:text-white wallet-balance-num">$<?= number_format($current_user['balance'] ?? 0, 2) ?></p>
        </div>

        <!-- Theme Toggle -->
        <button id="theme-toggle" class="w-9 h-9 rounded-lg border border-slate-200 dark:border-slate-800 text-slate-500 dark:text-slate-400 hover:text-brand-blue dark:hover:text-brand-emerald flex items-center justify-center transition-all duration-200" aria-label="Toggle Theme">
            <i class="fa-solid <?php echo ($theme_mode === 'dark') ? 'fa-sun' : 'fa-moon'; ?>"></i>
        </button>

        <!-- Notification Bell Dropdown -->
        <div class="relative">
            <button id="notification-btn" class="w-9 h-9 rounded-lg border border-slate-200 dark:border-slate-800 text-slate-500 dark:text-slate-400 hover:text-brand-blue dark:hover:text-brand-emerald flex items-center justify-center transition-all relative">
                <i class="fa-solid fa-bell"></i>
                <span class="absolute top-1 right-1 w-2.5 h-2.5 bg-red-500 rounded-full ring-2 ring-white dark:ring-brand-secondary"></span>
            </button>
            
            <!-- Dropdown Menu -->
            <div id="notification-dropdown" class="hidden absolute right-0 mt-2 w-80 bg-white dark:bg-brand-secondary border border-slate-100 dark:border-slate-800 rounded-xl shadow-premium z-50 py-2">
                <div class="px-4 py-2 border-b border-slate-100 dark:border-slate-800 flex justify-between items-center">
                    <span class="font-semibold text-slate-900 dark:text-white text-xs">Notifications</span>
                    <button class="text-[10px] text-brand-emerald font-semibold hover:underline">Mark all read</button>
                </div>
                <div class="max-h-64 overflow-y-auto">
                    <a href="#" class="block px-4 py-3 hover:bg-slate-50 dark:hover:bg-slate-800/50 border-b border-slate-100 dark:border-slate-800/50 transition">
                        <div class="flex gap-3">
                            <div class="w-8 h-8 rounded-full bg-emerald-100 dark:bg-emerald-900/30 text-brand-emerald flex items-center justify-center flex-shrink-0 text-xs">
                                <i class="fa-solid fa-money-bill-trend-up"></i>
                            </div>
                            <div>
                                <p class="text-xs text-slate-800 dark:text-slate-200"><span class="font-semibold">Deposit Received:</span> Interest profit payout of $45.20 has arrived.</p>
                                <p class="text-[10px] text-slate-400 mt-1">2 hours ago</p>
                            </div>
                        </div>
                    </a>
                    <a href="#" class="block px-4 py-3 hover:bg-slate-50 dark:hover:bg-slate-800/50 border-b border-slate-100 dark:border-slate-800/50 transition">
                        <div class="flex gap-3">
                            <div class="w-8 h-8 rounded-full bg-blue-100 dark:bg-blue-900/30 text-brand-blue flex items-center justify-center flex-shrink-0 text-xs">
                                <i class="fa-solid fa-credit-card"></i>
                            </div>
                            <div>
                                <p class="text-xs text-slate-800 dark:text-slate-200">Your virtual visa card has been successfully created.</p>
                                <p class="text-[10px] text-slate-400 mt-1">1 day ago</p>
                            </div>
                        </div>
                    </a>
                    <a href="#" class="block px-4 py-3 hover:bg-slate-50 dark:hover:bg-slate-800/50 transition">
                        <div class="flex gap-3">
                            <div class="w-8 h-8 rounded-full bg-amber-100 dark:bg-amber-900/30 text-amber-500 flex items-center justify-center flex-shrink-0 text-xs">
                                <i class="fa-solid fa-shield-halved"></i>
                            </div>
                            <div>
                                <p class="text-xs text-slate-800 dark:text-slate-200">Security alert: New login detected from Chrome on Windows.</p>
                                <p class="text-[10px] text-slate-400 mt-1">2 days ago</p>
                            </div>
                        </div>
                    </a>
                </div>
            </div>
        </div>

        <!-- User Profile Dropdown -->
        <div class="relative">
            <button id="user-profile-btn" class="flex items-center gap-2 focus:outline-none">
                <?php 
                $header_avatar = !empty($current_user['avatar']) 
                    ? $prefix . $current_user['avatar'] 
                    : 'https://images.unsplash.com/photo-1535713875002-d1d0cf377fde?q=80&w=256&auto=format&fit=crop';
                ?>
                <img src="<?= htmlspecialchars($header_avatar) ?>" alt="User" class="w-9 h-9 rounded-full object-cover border border-slate-200 dark:border-slate-700 shadow-sm">
                <i class="fa-solid fa-chevron-down text-[10px] text-slate-450 hidden sm:inline"></i>
            </button>
            
            <div id="user-profile-dropdown" class="hidden absolute right-0 mt-2 w-48 bg-white dark:bg-brand-secondary border border-slate-100 dark:border-slate-800 rounded-xl shadow-premium z-50 py-2">
                <div class="px-4 py-2 border-b border-slate-100 dark:border-slate-800">
                    <p class="text-xs font-semibold text-slate-900 dark:text-white"><?= htmlspecialchars(($current_user['first_name'] ?? '') . ' ' . ($current_user['last_name'] ?? 'User')) ?></p>
                    <p class="text-[10px] text-slate-400">Acc. #<?= htmlspecialchars($current_user['account_number'] ?? 'N/A') ?></p>
                </div>
                <a href="<?php echo $prefix; ?>dashboard/settings.php" class="block px-4 py-2 text-xs text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 font-medium">Account Settings</a>
                <a href="<?php echo $prefix; ?>dashboard/security.php" class="block px-4 py-2 text-xs text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800">Security Settings</a>
                <a href="<?php echo $prefix; ?>dashboard/withdrawal.php" class="block px-4 py-2 text-xs text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800">Withdraw Funds</a>
                <hr class="border-slate-100 dark:border-slate-800 my-1">
                <a href="<?php echo $prefix; ?>logout.php" class="block px-4 py-2 text-xs text-red-500 hover:bg-slate-50 dark:hover:bg-slate-800">Log Out</a>
            </div>
        </div>
    </div>
</header>
