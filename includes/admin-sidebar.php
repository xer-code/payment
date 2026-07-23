<?php
$current_page = basename($_SERVER['PHP_SELF']);
$prefix = isset($path_prefix) ? $path_prefix : '';
?>
<!-- Admin Sidebar Panel -->
<aside id="sidebar-panel" class="fixed inset-y-0 left-0 z-30 w-64 bg-[#090D16] text-slate-350 border-r border-slate-900 transition-transform duration-300 transform -translate-x-full lg:translate-x-0 flex flex-col justify-between overflow-y-auto">
    <div>
        <!-- Sidebar Logo -->
        <div class="h-16 flex items-center justify-between px-6 border-b border-slate-900 bg-[#070A11]">
            <a href="<?php echo $prefix; ?>admin/index.php" class="flex items-center gap-2">
                <span class="w-8 h-8 rounded-lg bg-gradient-to-tr from-brand-emerald to-brand-blue flex items-center justify-center text-white font-bold text-base">
                    <i class="fa-solid fa-circle-nodes"></i>
                </span>
                <span class="font-display font-extrabold text-lg tracking-tight text-white">
                    Apex<span class="text-brand-emerald">Console</span>
                </span>
            </a>
            <!-- Mobile Close Button -->
            <button id="sidebar-close" class="lg:hidden w-8 h-8 text-slate-400 hover:text-white flex items-center justify-center">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <!-- Sidebar Navigation -->
        <nav class="p-4 space-y-1">
            <!-- GROUP 1: CORE CONSOLE -->
            <p class="text-slate-500 font-semibold text-[9px] uppercase tracking-widest px-3 mb-1 mt-2">Core Registry</p>
            
            <a href="<?php echo $prefix; ?>admin/index.php" class="flex items-center gap-3 px-3 py-2 rounded-lg text-xs font-medium transition-colors <?php echo ($current_page === 'index.php' && strpos($_SERVER['PHP_SELF'], 'admin') !== false) ? 'bg-brand-emerald text-white shadow-md' : 'hover:bg-slate-800 text-slate-400 hover:text-white'; ?>">
                <i class="fa-solid fa-chart-line w-4"></i>
                <span>Console Overview</span>
            </a>
            
            <!-- Collapsible Dropdown: Manage Accounts -->
            <?php 
            $is_users_page = ($current_page === 'users.php');
            $active_filter = isset($_GET['filter']) ? $_GET['filter'] : '';
            ?>
            <div class="space-y-1">
                <a href="<?php echo $prefix; ?>admin/users.php?filter=all" id="btn-manage-accounts" class="w-full flex items-center justify-between px-3 py-2 rounded-lg text-xs font-medium transition-colors <?php echo $is_users_page ? 'bg-[#0E1626] text-white border border-slate-850' : 'hover:bg-slate-800 text-slate-400 hover:text-white'; ?>">
                    <span class="flex items-center gap-3">
                        <i class="fa-solid fa-users w-4"></i>
                        <span>Manage Accounts</span>
                    </span>
                    <i class="fa-solid fa-chevron-down text-[10px] transition-transform duration-200 <?php echo $is_users_page ? 'rotate-180 text-brand-emerald' : ''; ?>" id="arrow-manage-accounts"></i>
                </a>
                <div id="dropdown-manage-accounts" class="<?php echo $is_users_page ? 'block' : 'hidden'; ?> pl-6 space-y-0.5 border-l border-slate-900 ml-5 mt-1">
                    <?php
                    $submenus = [
                        'profile_incomplete' => 'Profile Incomplete',
                        'profile_completed' => 'Profile Completed',
                        'active' => 'Active',
                        'banned' => 'Banned',
                        'email_unverified' => 'Email Unverified',
                        'mobile_unverified' => 'Mobile Unverified',
                        'kyc_unverified' => 'KYC Unverified',
                        'email_verified' => 'Email Verified',
                        'mobile_verified' => 'Mobile Verified',
                        'kyc_pending' => 'KYC Pending',
                        'all' => 'All Accounts',
                        'send_notification' => 'Send Notification'
                    ];
                    foreach ($submenus as $key => $label) {
                        $is_active = ($is_users_page && $active_filter === $key);
                        $href = $prefix . "admin/users.php?filter=" . $key;
                        $class = $is_active ? 'text-brand-emerald font-bold' : 'text-slate-500 hover:text-slate-300';
                        echo '<a href="'.$href.'" class="block py-1 px-3 text-[10px] transition-colors '.$class.'">'.$label.'</a>';
                    }
                    ?>
                </div>
            </div>

            <a href="<?php echo $prefix; ?>admin/staff.php" class="flex items-center gap-3 px-3 py-2 rounded-lg text-xs font-medium transition-colors <?php echo ($current_page === 'staff.php') ? 'bg-brand-emerald text-white shadow-md' : 'hover:bg-slate-800 text-slate-400 hover:text-white'; ?>">
                <i class="fa-solid fa-user-shield w-4"></i>
                <span>Admin Staff</span>
            </a>

            <a href="<?php echo $prefix; ?>admin/branches.php" class="flex items-center gap-3 px-3 py-2 rounded-lg text-xs font-medium transition-colors <?php echo ($current_page === 'branches.php') ? 'bg-brand-emerald text-white shadow-md' : 'hover:bg-slate-800 text-slate-400 hover:text-white'; ?>">
                <i class="fa-solid fa-building-columns w-4"></i>
                <span>Branch Offices</span>
            </a>

            <!-- GROUP 2: FINANCIAL STREAMS -->
            <p class="text-slate-500 font-semibold text-[9px] uppercase tracking-widest px-3 mb-1 mt-4">Financial Streams</p>


            <!-- Collapsible Dropdown: Deposit Management -->
            <?php
            $is_deposits_page = ($current_page === 'deposits.php');
            $dep_filter = isset($_GET['status']) ? $_GET['status'] : '';
            ?>
            <div class="space-y-1">
                <a href="<?php echo $prefix; ?>admin/deposits.php?status=Pending" id="btn-deposits" class="w-full flex items-center justify-between px-3 py-2 rounded-lg text-xs font-medium transition-colors <?php echo $is_deposits_page ? 'bg-[#0E1626] text-white border border-slate-850' : 'hover:bg-slate-800 text-slate-400 hover:text-white'; ?>">
                    <span class="flex items-center gap-3">
                        <i class="fa-solid fa-vault w-4"></i>
                        <span>Deposit Management</span>
                    </span>
                    <i class="fa-solid fa-chevron-down text-[10px] transition-transform duration-200 <?php echo $is_deposits_page ? 'rotate-180 text-brand-emerald' : ''; ?>" id="arrow-deposits"></i>
                </a>
                <div id="dropdown-deposits" class="<?php echo $is_deposits_page ? 'block' : 'hidden'; ?> pl-6 space-y-0.5 border-l border-slate-900 ml-5 mt-1">
                    <?php
                    $dep_submenus = [
                        'Pending'    => 'Pending Deposits',
                        'Approved'   => 'Approved Deposits',
                        'Successful' => 'Successful Deposits',
                        'Rejected'   => 'Rejected Deposits',
                        'all'        => 'All Deposits',
                    ];
                    foreach ($dep_submenus as $key => $label) {
                        $is_active = ($is_deposits_page && $dep_filter === $key);
                        $href  = $prefix . 'admin/deposits.php?status=' . $key;
                        $class = $is_active ? 'text-brand-emerald font-bold' : 'text-slate-500 hover:text-slate-300';
                        echo '<a href="'.$href.'" class="block py-1 px-3 text-[10px] transition-colors '.$class.'">'.$label.'</a>';
                    }
                    ?>
                </div>
            </div>

            <!-- Collapsible Dropdown: Withdrawal Management -->
            <?php
            $is_withdrawals_page = ($current_page === 'withdrawals.php' || $current_page === 'withdrawal-methods.php');
            $wth_filter = isset($_GET['status']) ? $_GET['status'] : '';
            ?>
            <div class="space-y-1">
                <a href="<?php echo $prefix; ?>admin/withdrawals.php?status=Pending" id="btn-withdrawals" class="w-full flex items-center justify-between px-3 py-2 rounded-lg text-xs font-medium transition-colors <?php echo $is_withdrawals_page ? 'bg-[#0E1626] text-white border border-slate-850' : 'hover:bg-slate-800 text-slate-400 hover:text-white'; ?>">
                    <span class="flex items-center gap-3">
                        <i class="fa-solid fa-money-bill-transfer w-4"></i>
                        <span>Withdrawal Management</span>
                    </span>
                    <i class="fa-solid fa-chevron-down text-[10px] transition-transform duration-200 <?php echo $is_withdrawals_page ? 'rotate-180 text-brand-emerald' : ''; ?>" id="arrow-withdrawals"></i>
                </a>
                <div id="dropdown-withdrawals" class="<?php echo $is_withdrawals_page ? 'block' : 'hidden'; ?> pl-6 space-y-0.5 border-l border-slate-900 ml-5 mt-1">
                    <?php
                    $wth_submenus = [
                        'Pending'  => 'Pending Cashouts',
                        'Approved' => 'Approved Cashouts',
                        'Rejected' => 'Rejected Cashouts',
                        'all'      => 'All Cashouts',
                    ];
                    foreach ($wth_submenus as $key => $label) {
                        $is_active = ($current_page === 'withdrawals.php' && $wth_filter === $key);
                        $href  = $prefix . 'admin/withdrawals.php?status=' . $key;
                        $class = $is_active ? 'text-brand-emerald font-bold' : 'text-slate-500 hover:text-slate-300';
                        echo '<a href="'.$href.'" class="block py-1 px-3 text-[10px] transition-colors '.$class.'">'.$label.'</a>';
                    }
                    $is_methods_active = ($current_page === 'withdrawal-methods.php');
                    $methods_class = $is_methods_active ? 'text-brand-emerald font-bold' : 'text-slate-500 hover:text-slate-300';
                    echo '<a href="'.$prefix.'admin/withdrawal-methods.php" class="block py-1 px-3 text-[10px] transition-colors '.$methods_class.'">Withdrawal Methods</a>';
                    ?>
                </div>
            </div>
            
            <!-- Collapsible Dropdown: Loan Management -->
            <?php
            $is_loans_page = ($current_page === 'loans.php');
            $loan_filter = isset($_GET['status']) ? $_GET['status'] : '';
            ?>
            <div class="space-y-1">
                <a href="<?php echo $prefix; ?>admin/loans.php?status=Pending" id="btn-loans-manage" class="w-full flex items-center justify-between px-3 py-2 rounded-lg text-xs font-medium transition-colors <?php echo $is_loans_page ? 'bg-[#0E1626] text-white border border-slate-850' : 'hover:bg-slate-800 text-slate-400 hover:text-white'; ?>">
                    <span class="flex items-center gap-3">
                        <i class="fa-solid fa-file-invoice-dollar w-4"></i>
                        <span>Loan Management</span>
                    </span>
                    <i class="fa-solid fa-chevron-down text-[10px] transition-transform duration-200 <?php echo $is_loans_page ? 'rotate-180 text-brand-emerald' : ''; ?>" id="arrow-loans-manage"></i>
                </a>
                <div id="dropdown-loans-manage" class="<?php echo $is_loans_page ? 'block' : 'hidden'; ?> pl-6 space-y-0.5 border-l border-slate-900 ml-5 mt-1">
                    <?php
                    $loan_submenus = [
                        'Pending'  => 'Pending Loans',
                        'Running'  => 'Running Loans',
                        'Late'     => 'Late Installment',
                        'Paid'     => 'Paid Loans',
                        'Rejected' => 'Rejected Loans',
                        'all'      => 'All Loans',
                    ];
                    foreach ($loan_submenus as $key => $label) {
                        $is_active = ($is_loans_page && $loan_filter === $key);
                        $href  = $prefix . 'admin/loans.php?status=' . $key;
                        $class = $is_active ? 'text-brand-emerald font-bold' : 'text-slate-500 hover:text-slate-300';
                        echo '<a href="'.$href.'" class="block py-1 px-3 text-[10px] transition-colors '.$class.'">'.$label.'</a>';
                    }
                    ?>
                </div>
            </div>

            <!-- Collapsible Dropdown: FDR Management -->
            <?php
            $is_fdrs_page = ($current_page === 'fdrs.php');
            $fdr_filter = isset($_GET['status']) ? $_GET['status'] : '';
            ?>
            <div class="space-y-1">
                <a href="<?php echo $prefix; ?>admin/fdrs.php?status=Running" id="btn-fdrs" class="w-full flex items-center justify-between px-3 py-2 rounded-lg text-xs font-medium transition-colors <?php echo $is_fdrs_page ? 'bg-[#0E1626] text-white border border-slate-850' : 'hover:bg-slate-800 text-slate-400 hover:text-white'; ?>">
                    <span class="flex items-center gap-3">
                        <i class="fa-solid fa-sack-dollar w-4"></i>
                        <span>FDR Management</span>
                    </span>
                    <i class="fa-solid fa-chevron-down text-[10px] transition-transform duration-200 <?php echo $is_fdrs_page ? 'rotate-180 text-brand-emerald' : ''; ?>" id="arrow-fdrs"></i>
                </a>
                <div id="dropdown-fdrs" class="<?php echo $is_fdrs_page ? 'block' : 'hidden'; ?> pl-6 space-y-0.5 border-l border-slate-900 ml-5 mt-1">
                    <?php
                    $fdr_submenus = [
                        'Running' => 'Running FDR',
                        'Due'     => 'Due FDR',
                        'Closed'  => 'Closed FDR',
                        'all'     => 'All FDR',
                    ];
                    foreach ($fdr_submenus as $key => $label) {
                        $is_active = ($is_fdrs_page && $fdr_filter === $key);
                        $href  = $prefix . 'admin/fdrs.php?status=' . $key;
                        $class = $is_active ? 'text-brand-emerald font-bold' : 'text-slate-500 hover:text-slate-300';
                        echo '<a href="'.$href.'" class="block py-1 px-3 text-[10px] transition-colors '.$class.'">'.$label.'</a>';
                    }
                    ?>
                </div>
            </div>

            <!-- Collapsible Dropdown: DPS Management -->
            <?php
            $is_dps_manage_page = ($current_page === 'dps_manage.php');
            $dps_filter = isset($_GET['status']) ? $_GET['status'] : '';
            ?>
            <div class="space-y-1">
                <a href="<?php echo $prefix; ?>admin/dps_manage.php?status=Running" id="btn-dps-manage" class="w-full flex items-center justify-between px-3 py-2 rounded-lg text-xs font-medium transition-colors <?php echo $is_dps_manage_page ? 'bg-[#0E1626] text-white border border-slate-850' : 'hover:bg-slate-800 text-slate-400 hover:text-white'; ?>">
                    <span class="flex items-center gap-3">
                        <i class="fa-solid fa-piggy-bank w-4"></i>
                        <span>DPS Management</span>
                    </span>
                    <i class="fa-solid fa-chevron-down text-[10px] transition-transform duration-200 <?php echo $is_dps_manage_page ? 'rotate-180 text-brand-emerald' : ''; ?>" id="arrow-dps-manage"></i>
                </a>
                <div id="dropdown-dps-manage" class="<?php echo $is_dps_manage_page ? 'block' : 'hidden'; ?> pl-6 space-y-0.5 border-l border-slate-900 ml-5 mt-1">
                    <?php
                    $dps_submenus = [
                        'Running' => 'Running DPS',
                        'Late'    => 'Late Installment',
                        'Matured' => 'Matured DPS',
                        'Closed'  => 'Closed DPS',
                        'all'     => 'All DPS',
                    ];
                    foreach ($dps_submenus as $key => $label) {
                        $is_active = ($is_dps_manage_page && $dps_filter === $key);
                        $href  = $prefix . 'admin/dps_manage.php?status=' . $key;
                        $class = $is_active ? 'text-brand-emerald font-bold' : 'text-slate-500 hover:text-slate-300';
                        echo '<a href="'.$href.'" class="block py-1 px-3 text-[10px] transition-colors '.$class.'">'.$label.'</a>';
                    }
                    ?>
                </div>
            </div>

            <!-- Collapsible Dropdown: Manage Cards -->
            <?php
            $is_cards_page = ($current_page === 'cards.php');
            $card_filter = isset($_GET['status']) ? $_GET['status'] : '';
            ?>
            <div class="space-y-1">
                <a href="<?php echo $prefix; ?>admin/cards.php?status=all" id="btn-cards-manage" class="w-full flex items-center justify-between px-3 py-2 rounded-lg text-xs font-medium transition-colors <?php echo $is_cards_page ? 'bg-[#0E1626] text-white border border-slate-850' : 'hover:bg-slate-800 text-slate-400 hover:text-white'; ?>">
                    <span class="flex items-center gap-3">
                        <i class="fa-solid fa-credit-card w-4"></i>
                        <span>Manage Cards</span>
                    </span>
                    <i class="fa-solid fa-chevron-down text-[10px] transition-transform duration-200 <?php echo $is_cards_page ? 'rotate-180 text-brand-emerald' : ''; ?>" id="arrow-cards-manage"></i>
                </a>
                <div id="dropdown-cards-manage" class="<?php echo $is_cards_page ? 'block' : 'hidden'; ?> pl-6 space-y-0.5 border-l border-slate-900 ml-5 mt-1">
                    <?php
                    $card_submenus = [
                        'all'      => 'All Cards',
                        'Active'   => 'Active Cards',
                        'Inactive' => 'Inactive Cards',
                    ];
                    foreach ($card_submenus as $key => $label) {
                        $is_active = ($is_cards_page && $card_filter === $key);
                        $href  = $prefix . 'admin/cards.php?status=' . $key;
                        $class = $is_active ? 'text-brand-emerald font-bold' : 'text-slate-500 hover:text-slate-300';
                        echo '<a href="'.$href.'" class="block py-1 px-3 text-[10px] transition-colors '.$class.'">'.$label.'</a>';
                    }
                    ?>
                </div>
            </div>

            <!-- GROUP 3: ENGAGEMENT -->
            <p class="text-slate-500 font-semibold text-[9px] uppercase tracking-widest px-3 mb-1 mt-4">Engagement Desk</p>
            
            <a href="<?php echo $prefix; ?>admin/tickets.php" class="flex items-center gap-3 px-3 py-2 rounded-lg text-xs font-medium transition-colors <?php echo ($current_page === 'tickets.php') ? 'bg-brand-emerald text-white shadow-md' : 'hover:bg-slate-800 text-slate-400 hover:text-white'; ?>">
                <i class="fa-solid fa-headset w-4"></i>
                <span class="flex-grow">Support Tickets</span>
                <span class="bg-red-500 text-white text-[9px] font-bold px-1.5 py-0.5 rounded-full">2</span>
            </a>

            <a href="<?php echo $prefix; ?>admin/notifications.php" class="flex items-center gap-3 px-3 py-2 rounded-lg text-xs font-medium transition-colors <?php echo ($current_page === 'notifications.php') ? 'bg-brand-emerald text-white shadow-md' : 'hover:bg-slate-800 text-slate-400 hover:text-white'; ?>">
                <i class="fa-solid fa-bullhorn w-4"></i>
                <span>Notification Templates</span>
            </a>

            <!-- GROUP 4: CONTROL ROOM -->
            <p class="text-slate-500 font-semibold text-[9px] uppercase tracking-widest px-3 mb-1 mt-4">Control Room</p>

            <a href="<?php echo $prefix; ?>admin/languages.php" class="flex items-center gap-3 px-3 py-2 rounded-lg text-xs font-medium transition-colors <?php echo ($current_page === 'languages.php') ? 'bg-brand-emerald text-white shadow-md' : 'hover:bg-slate-800 text-slate-400 hover:text-white'; ?>">
                <i class="fa-solid fa-language w-4"></i>
                <span>Language Settings</span>
            </a>

            <a href="<?php echo $prefix; ?>admin/gateways.php" class="flex items-center gap-3 px-3 py-2 rounded-lg text-xs font-medium transition-colors <?php echo ($current_page === 'gateways.php') ? 'bg-brand-emerald text-white shadow-md' : 'hover:bg-slate-800 text-slate-400 hover:text-white'; ?>">
                <i class="fa-solid fa-credit-card w-4"></i>
                <span>Payment Gateways</span>
            </a>

            <a href="<?php echo $prefix; ?>admin/cron.php" class="flex items-center gap-3 px-3 py-2 rounded-lg text-xs font-medium transition-colors <?php echo ($current_page === 'cron.php') ? 'bg-brand-emerald text-white shadow-md' : 'hover:bg-slate-800 text-slate-400 hover:text-white'; ?>">
                <i class="fa-solid fa-stopwatch w-4"></i>
                <span>Cron Job Scheduler</span>
            </a>

            <a href="<?php echo $prefix; ?>admin/cms.php" class="flex items-center gap-3 px-3 py-2 rounded-lg text-xs font-medium transition-colors <?php echo ($current_page === 'cms.php') ? 'bg-brand-emerald text-white shadow-md' : 'hover:bg-slate-800 text-slate-400 hover:text-white'; ?>">
                <i class="fa-solid fa-window-restore w-4"></i>
                <span>Frontend CMS</span>
            </a>
            
            <a href="<?php echo $prefix; ?>admin/settings.php" class="flex items-center gap-3 px-3 py-2 rounded-lg text-xs font-medium transition-colors <?php echo ($current_page === 'settings.php') ? 'bg-brand-emerald text-white shadow-md' : 'hover:bg-slate-800 text-slate-400 hover:text-white'; ?>">
                <i class="fa-solid fa-gear w-4"></i>
                <span>Settings</span>
            </a>
            
            <a href="<?php echo $prefix; ?>admin/staff-logs.php" class="flex items-center gap-3 px-3 py-2 rounded-lg text-xs font-medium transition-colors <?php echo ($current_page === 'staff-logs.php') ? 'bg-brand-emerald text-white shadow-md' : 'hover:bg-slate-800 text-slate-400 hover:text-white'; ?>">
                <i class="fa-solid fa-clock-rotate-left w-4"></i>
                <span>System Audit Logs</span>
            </a>
        </nav>
    </div>

</aside>

<script>
$(document).ready(function() {
    $('#btn-manage-accounts').on('click', function(e) {
        if (window.location.pathname.indexOf('users.php') !== -1) {
            e.preventDefault();
            $('#dropdown-manage-accounts').slideToggle(200);
            $('#arrow-manage-accounts').toggleClass('rotate-180');
        }
    });
    $('#btn-deposits').on('click', function(e) {
        if (window.location.pathname.indexOf('deposits.php') !== -1) {
            e.preventDefault();
            $('#dropdown-deposits').slideToggle(200);
            $('#arrow-deposits').toggleClass('rotate-180');
        }
    });
    $('#btn-withdrawals').on('click', function(e) {
        if (window.location.pathname.indexOf('withdrawals.php') !== -1 || window.location.pathname.indexOf('withdrawal-methods.php') !== -1) {
            e.preventDefault();
            $('#dropdown-withdrawals').slideToggle(200);
            $('#arrow-withdrawals').toggleClass('rotate-180');
        }
    });
    $('#btn-fdrs').on('click', function(e) {
        if (window.location.pathname.indexOf('fdrs.php') !== -1) {
            e.preventDefault();
            $('#dropdown-fdrs').slideToggle(200);
            $('#arrow-fdrs').toggleClass('rotate-180');
        }
    });
    $('#btn-dps-manage').on('click', function(e) {
        if (window.location.pathname.indexOf('dps_manage.php') !== -1) {
            e.preventDefault();
            $('#dropdown-dps-manage').slideToggle(200);
            $('#arrow-dps-manage').toggleClass('rotate-180');
        }
    });
    $('#btn-loans-manage').on('click', function(e) {
        if (window.location.pathname.indexOf('loans.php') !== -1) {
            e.preventDefault();
            $('#dropdown-loans-manage').slideToggle(200);
            $('#arrow-loans-manage').toggleClass('rotate-180');
        }
    });
    $('#btn-cards-manage').on('click', function(e) {
        if (window.location.pathname.indexOf('cards.php') !== -1) {
            e.preventDefault();
            $('#dropdown-cards-manage').slideToggle(200);
            $('#arrow-cards-manage').toggleClass('rotate-180');
        }
    });
});
</script>

