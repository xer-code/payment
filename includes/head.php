<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
// Core site config or helper variables
$site_name = "ApexBank";
$theme_mode = isset($_COOKIE['theme']) ? $_COOKIE['theme'] : 'light';
?>
<!DOCTYPE html>
<html lang="en" class="<?php echo $theme_mode === 'dark' ? 'dark' : ''; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? $page_title . " - " . $site_name : $site_name . " | World-Class Digital Banking"; ?></title>
    <meta name="description" content="Experience premium, lightning-fast digital banking with ApexBank. Virtual cards, real-time analytics, high-yield savings, and enterprise security.">
    
    <!-- Google Fonts: Inter & Poppins -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- FontAwesome 6 CDN -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Tailwind Play CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        brand: {
                            deep: '#0B0F19',      // Deep space black/blue
                            primary: '#0F172A',   // Slate 900
                            secondary: '#1E293B', // Slate 800
                            darkbg: '#0F172A',
                            emerald: '#10B981',   // Fintech Emerald
                            blue: '#3B82F6',      // Deep Royal Blue
                            cyan: '#06B6D4',      // Info Cyan
                            lightbg: '#F8FAFC',   // Slate 50
                            darkgray: '#475569',  // Slate 600
                        }
                    },
                    fontFamily: {
                        sans: ['Inter', 'sans-serif'],
                        display: ['Poppins', 'sans-serif'],
                    },
                    boxShadow: {
                        'premium': '0 4px 30px rgba(0, 0, 0, 0.03)',
                        'premium-hover': '0 10px 40px rgba(0, 0, 0, 0.08)',
                        'glass': '0 8px 32px 0 rgba(31, 38, 135, 0.07)',
                        'glass-dark': '0 8px 32px 0 rgba(0, 0, 0, 0.37)',
                    }
                }
            }
        }
    </script>
    
    <!-- ApexCharts CDN -->
    <script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
    
    <!-- jQuery CDN -->
    <script src="https://code.jquery.com/jquery-3.6.4.min.js" integrity="sha256-oP6HI9z1XaZNBrJURtCoUT5SUnxFr8s3BzRl+cbzUq8=" crossorigin="anonymous"></script>
    
    <!-- Custom CSS Style -->
    <link rel="stylesheet" href="<?php echo isset($path_prefix) ? $path_prefix : ''; ?>assets/css/style.css">
</head>
<body class="bg-brand-lightbg dark:bg-brand-deep text-slate-800 dark:text-slate-200 transition-colors duration-300 font-sans flex flex-col min-h-screen">

<?php if (isset($_SESSION['simulated_staff'])): ?>
    <div class="bg-gradient-to-r from-purple-700 via-indigo-700 to-blue-700 text-white px-4 py-2 text-xs flex justify-between items-center z-50 shadow-md">
        <div class="flex items-center gap-2">
            <span class="w-2.5 h-2.5 rounded-full bg-purple-400 animate-pulse"></span>
            <span><strong>Simulation Mode Active:</strong> Logged in as <span class="underline"><?php echo htmlspecialchars($_SESSION['simulated_staff']['name']); ?></span> (<?php echo htmlspecialchars($_SESSION['simulated_staff']['role_name']); ?>)</span>
        </div>
        <button onclick="exitSimulation()" class="bg-white/20 hover:bg-white/30 text-white font-bold px-3 py-1 rounded transition whitespace-nowrap">
            Exit Simulation
        </button>
    </div>
    <script>
    function exitSimulation() {
        $.ajax({
            url: '<?php echo isset($path_prefix) ? $path_prefix : ""; ?>admin/save_staff.php',
            type: 'POST',
            data: { action: 'exit_simulation' },
            dataType: 'json',
            success: function(res) {
                if (res.status === 'success') {
                    window.location.href = '<?php echo isset($path_prefix) ? $path_prefix : ""; ?>admin/staff.php';
                }
            }
        });
    }
    </script>
<?php elseif (isset($_SESSION['simulated_branch_staff'])): ?>
    <div class="bg-gradient-to-r from-purple-700 via-indigo-750 to-indigo-650 text-white px-4 py-2 text-xs flex justify-between items-center z-50 shadow-md">
        <div class="flex items-center gap-2">
            <span class="w-2.5 h-2.5 rounded-full bg-purple-400 animate-pulse"></span>
            <span><strong>Branch Staff Simulation:</strong> Logged in as <span class="underline"><?php echo htmlspecialchars($_SESSION['simulated_branch_staff']['name']); ?></span> (<?php echo htmlspecialchars($_SESSION['simulated_branch_staff']['designation']); ?>)</span>
        </div>
        <button onclick="exitBranchSimulation()" class="bg-white/20 hover:bg-white/30 text-white font-bold px-3 py-1 rounded transition whitespace-nowrap">
            Exit Simulation
        </button>
    </div>
    <script>
    function exitBranchSimulation() {
        $.ajax({
            url: '<?php echo isset($path_prefix) ? $path_prefix : ""; ?>admin/save_branch.php',
            type: 'POST',
            data: { action: 'exit_branch_simulation' },
            dataType: 'json',
            success: function(res) {
                if (res.status === 'success') {
                    window.location.href = '<?php echo isset($path_prefix) ? $path_prefix : ""; ?>admin/branches.php';
                }
            }
        });
    }
    </script>
<?php elseif (isset($_SESSION['is_user_simulation']) && $_SESSION['is_user_simulation'] === true): ?>
    <div class="bg-gradient-to-r from-amber-600 via-orange-600 to-red-650 text-white px-4 py-2 text-xs flex justify-between items-center z-50 shadow-md">
        <div class="flex items-center gap-2">
            <span class="w-2.5 h-2.5 rounded-full bg-amber-400 animate-pulse"></span>
            <span><strong>User Simulation Active:</strong> Simulating customer <span class="underline font-semibold"><?php echo htmlspecialchars(($current_user['first_name'] ?? 'User') . ' ' . ($current_user['last_name'] ?? '')); ?></span></span>
        </div>
        <a href="<?php echo isset($path_prefix) ? $path_prefix : ''; ?>exit_user_simulation.php" class="bg-white/20 hover:bg-white/30 text-white font-bold px-3 py-1 rounded transition whitespace-nowrap">
            Exit Simulation & Return to Admin Panel
        </a>
    </div>
<?php endif; ?>
