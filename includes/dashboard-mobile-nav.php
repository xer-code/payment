<?php
$current_page = basename($_SERVER['PHP_SELF']);
$prefix = isset($path_prefix) ? $path_prefix : '';
?>
<!-- User Dashboard Mobile Sticky Bottom Navigation -->
<nav class="lg:hidden fixed bottom-0 left-0 right-0 z-40 bg-white/90 dark:bg-brand-secondary/90 backdrop-blur-md border-t border-slate-100 dark:border-slate-800 transition-colors duration-300 flex justify-around items-center h-16 px-4">
    <a href="<?php echo $prefix; ?>dashboard/index.php" class="flex flex-col items-center justify-center w-12 h-12 text-slate-400 hover:text-brand-emerald transition <?php echo ($current_page === 'index.php' && strpos($_SERVER['PHP_SELF'], 'dashboard') !== false) ? 'text-brand-emerald' : ''; ?>">
        <i class="fa-solid fa-chart-pie text-lg"></i>
        <span class="text-[9px] font-medium mt-1">Overview</span>
    </a>
    
    <a href="<?php echo $prefix; ?>dashboard/withdrawal.php" class="flex flex-col items-center justify-center w-12 h-12 text-slate-400 hover:text-brand-emerald transition <?php echo ($current_page === 'withdrawal.php') ? 'text-brand-emerald' : ''; ?>">
        <i class="fa-solid fa-circle-minus text-lg"></i>
        <span class="text-[9px] font-medium mt-1">Withdraw</span>
    </a>
    
    <a href="<?php echo $prefix; ?>dashboard/cards.php" class="flex flex-col items-center justify-center w-12 h-12 text-slate-400 hover:text-brand-emerald transition <?php echo ($current_page === 'cards.php') ? 'text-brand-emerald text-brand-emerald' : ''; ?>">
        <i class="fa-solid fa-credit-card text-lg"></i>
        <span class="text-[9px] font-medium mt-1">Cards</span>
    </a>
    
    <a href="<?php echo $prefix; ?>dashboard/analytics.php" class="flex flex-col items-center justify-center w-12 h-12 text-slate-400 hover:text-brand-emerald transition <?php echo ($current_page === 'analytics.php') ? 'text-brand-emerald' : ''; ?>">
        <i class="fa-solid fa-chart-line text-lg"></i>
        <span class="text-[9px] font-medium mt-1">Analytics</span>
    </a>
    
    <a href="<?php echo $prefix; ?>dashboard/security.php" class="flex flex-col items-center justify-center w-12 h-12 text-slate-400 hover:text-brand-emerald transition <?php echo ($current_page === 'security.php') ? 'text-brand-emerald' : ''; ?>">
        <i class="fa-solid fa-shield-halved text-lg"></i>
        <span class="text-[9px] font-medium mt-1">Security</span>
    </a>
</nav>
<!-- Buffer for mobile bottom navbar -->
<div class="h-16 lg:hidden"></div>
