<!-- Public Header Navigation -->
<header class="sticky top-0 z-40 w-full bg-white/75 dark:bg-brand-deep/75 backdrop-blur-md border-b border-slate-100 dark:border-slate-800 transition-colors duration-300">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between h-16">
            <!-- Logo Section -->
            <div class="flex items-center">
                <a href="<?php echo isset($path_prefix) ? $path_prefix : ''; ?>index.php" class="flex items-center gap-2">
                    <span class="w-10 h-10 rounded-xl bg-gradient-to-tr from-brand-blue to-brand-emerald flex items-center justify-center text-white font-bold text-xl shadow-md">
                        <i class="fa-solid fa-layer-group"></i>
                    </span>
                    <span class="font-display font-extrabold text-2xl tracking-tight text-brand-primary dark:text-white">
                        Apex<span class="text-brand-emerald">Bank</span>
                    </span>
                </a>
            </div>

            <!-- Navigation Links (Desktop) -->
            <nav class="hidden md:flex items-center gap-8 font-medium text-slate-600 dark:text-slate-300">
                <a href="<?php echo isset($path_prefix) ? $path_prefix : ''; ?>index.php" class="hover:text-brand-emerald transition-colors duration-150 text-sm">Home</a>
                <a href="<?php echo isset($path_prefix) ? $path_prefix : ''; ?>about.php" class="hover:text-brand-emerald transition-colors duration-150 text-sm">About</a>
                <a href="<?php echo isset($path_prefix) ? $path_prefix : ''; ?>services.php" class="hover:text-brand-emerald transition-colors duration-150 text-sm">Services</a>
                <a href="<?php echo isset($path_prefix) ? $path_prefix : ''; ?>features.php" class="hover:text-brand-emerald transition-colors duration-150 text-sm">Features</a>
                <a href="<?php echo isset($path_prefix) ? $path_prefix : ''; ?>pricing.php" class="hover:text-brand-emerald transition-colors duration-150 text-sm">Pricing</a>
                <a href="<?php echo isset($path_prefix) ? $path_prefix : ''; ?>faq.php" class="hover:text-brand-emerald transition-colors duration-150 text-sm">FAQ</a>
                <a href="<?php echo isset($path_prefix) ? $path_prefix : ''; ?>contact.php" class="hover:text-brand-emerald transition-colors duration-150 text-sm">Support</a>
            </nav>

            <!-- Action buttons & Theme (Desktop) -->
            <div class="hidden md:flex items-center gap-4">
                <!-- Theme Toggle -->
                <button id="theme-toggle" class="w-10 h-10 rounded-lg bg-slate-50 dark:bg-brand-secondary border border-slate-200 dark:border-slate-800 text-slate-500 dark:text-slate-400 hover:text-brand-blue dark:hover:text-brand-emerald flex items-center justify-center transition-all duration-200" aria-label="Toggle Theme">
                    <i class="fa-solid <?php echo ($theme_mode === 'dark') ? 'fa-sun' : 'fa-moon'; ?>"></i>
                </button>
                
                <a href="<?php echo isset($path_prefix) ? $path_prefix : ''; ?>login.php" class="text-slate-600 dark:text-slate-300 font-medium hover:text-brand-emerald transition-colors text-sm">Sign In</a>
                <a href="<?php echo isset($path_prefix) ? $path_prefix : ''; ?>register.php" class="bg-brand-primary dark:bg-brand-emerald hover:bg-slate-800 dark:hover:bg-emerald-600 text-white px-5 py-2.5 rounded-lg text-sm font-medium shadow-premium transition-all duration-200">
                    Get Started
                </a>
            </div>

            <!-- Hamburger Button (Mobile) -->
            <div class="flex items-center md:hidden gap-3">
                <button id="theme-toggle" class="w-10 h-10 rounded-lg bg-slate-50 dark:bg-brand-secondary border border-slate-200 dark:border-slate-800 text-slate-500 dark:text-slate-400 flex items-center justify-center" aria-label="Toggle Theme">
                    <i class="fa-solid <?php echo ($theme_mode === 'dark') ? 'fa-sun' : 'fa-moon'; ?>"></i>
                </button>
                
                <button id="mobile-menu-btn" class="w-10 h-10 rounded-lg border border-slate-200 dark:border-slate-800 text-slate-500 dark:text-slate-400 flex items-center justify-center hover:bg-slate-50 dark:hover:bg-slate-800 transition-all">
                    <i class="fa-solid fa-bars"></i>
                </button>
            </div>
        </div>
    </div>

    <!-- Mobile Dropdown Nav Menu -->
    <div id="mobile-nav-menu" class="hidden border-b border-slate-100 dark:border-slate-800 bg-white dark:bg-brand-deep md:hidden transition-colors duration-300">
        <div class="px-4 pt-2 pb-4 space-y-1">
            <a href="<?php echo isset($path_prefix) ? $path_prefix : ''; ?>index.php" class="block px-3 py-2 rounded-md text-base font-medium text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-brand-secondary">Home</a>
            <a href="<?php echo isset($path_prefix) ? $path_prefix : ''; ?>about.php" class="block px-3 py-2 rounded-md text-base font-medium text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-brand-secondary">About</a>
            <a href="<?php echo isset($path_prefix) ? $path_prefix : ''; ?>services.php" class="block px-3 py-2 rounded-md text-base font-medium text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-brand-secondary">Services</a>
            <a href="<?php echo isset($path_prefix) ? $path_prefix : ''; ?>features.php" class="block px-3 py-2 rounded-md text-base font-medium text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-brand-secondary">Features</a>
            <a href="<?php echo isset($path_prefix) ? $path_prefix : ''; ?>pricing.php" class="block px-3 py-2 rounded-md text-base font-medium text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-brand-secondary">Pricing</a>
            <a href="<?php echo isset($path_prefix) ? $path_prefix : ''; ?>faq.php" class="block px-3 py-2 rounded-md text-base font-medium text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-brand-secondary">FAQ</a>
            <a href="<?php echo isset($path_prefix) ? $path_prefix : ''; ?>contact.php" class="block px-3 py-2 rounded-md text-base font-medium text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-brand-secondary">Support</a>
            <hr class="border-slate-100 dark:border-slate-800 my-2">
            <div class="grid grid-cols-2 gap-3 pt-2">
                <a href="<?php echo isset($path_prefix) ? $path_prefix : ''; ?>login.php" class="w-full text-center py-2.5 rounded-lg border border-slate-200 dark:border-slate-800 text-slate-700 dark:text-slate-200 font-medium text-sm">Sign In</a>
                <a href="<?php echo isset($path_prefix) ? $path_prefix : ''; ?>register.php" class="w-full text-center py-2.5 rounded-lg bg-brand-emerald text-white font-medium text-sm">Get Started</a>
            </div>
        </div>
    </div>
</header>
