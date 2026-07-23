<?php
require_once 'includes/db_connect.php';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($email) || empty($password)) {
        $error = "Please enter both email and password.";
    } else {
        $stmt = $pdo->prepare("SELECT id, password, status FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        
        if ($user) {
            if ($user['status'] !== 'Active') {
                $error = "Your account is currently " . strtolower($user['status']) . ". Please contact support.";
            } elseif (password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                header("Location: dashboard/index.php");
                exit;
            } else {
                $error = "Invalid email or password.";
            }
        } else {
            // Check staff table
            $stmt = $pdo->prepare("SELECT id, password, status, role_id FROM staff WHERE email = ?");
            $stmt->execute([$email]);
            $staff = $stmt->fetch();
            
            if ($staff && password_verify($password, $staff['password'])) {
                 if ($staff['status'] !== 'Active') {
                     $error = "Your staff account is suspended.";
                 } else {
                     $_SESSION['staff_id'] = $staff['id'];
                     $_SESSION['role_id'] = $staff['role_id'];
                     header("Location: admin/index.php");
                     exit;
                 }
            } else {
                $error = "Invalid email or password.";
            }
        }
    }
}

$page_title = "Secure Login | ApexBank";
include 'includes/head.php';
?>

<div class="min-h-screen flex items-center justify-center p-4 grid-bg relative">
    <!-- Glow effects -->
    <div class="absolute top-1/3 left-1/3 w-64 h-64 bg-brand-emerald/10 rounded-full blur-3xl -z-10"></div>
    <div class="absolute bottom-1/3 right-1/3 w-64 h-64 bg-brand-blue/10 rounded-full blur-3xl -z-10"></div>

    <div class="w-full max-w-md space-y-6">
        <!-- Logo -->
        <div class="text-center">
            <a href="index.php" class="inline-flex items-center gap-2 mb-2">
                <span class="w-10 h-10 rounded-xl bg-gradient-to-tr from-brand-blue to-brand-emerald flex items-center justify-center text-white font-bold text-xl shadow-md">
                    <i class="fa-solid fa-layer-group"></i>
                </span>
                <span class="font-display font-extrabold text-2xl tracking-tight text-brand-primary dark:text-white">
                    Apex<span class="text-brand-emerald">Bank</span>
                </span>
            </a>
            <p class="text-xs text-slate-400">Access your digital wallet and premium assets.</p>
        </div>

        <!-- Login Card -->
        <div class="bg-white dark:bg-brand-secondary border border-slate-100 dark:border-slate-800 rounded-3xl p-8 shadow-premium relative">
            <h2 class="font-display font-bold text-lg text-slate-900 dark:text-white mb-6">Sign In</h2>
            
            <?php if ($error): ?>
                <div class="bg-red-50 dark:bg-red-900/20 text-red-600 dark:text-red-400 p-3 rounded-lg text-xs mb-4 border border-red-100 dark:border-red-900/30">
                    <i class="fa-solid fa-circle-exclamation mr-1"></i> <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="login.php" id="login-auth-form" class="space-y-4">
                <div>
                    <label class="block text-xs text-slate-400 mb-1">Email Address</label>
                    <div class="relative flex items-center">
                        <i class="fa-solid fa-envelope absolute left-3 text-slate-400 text-xs"></i>
                        <input type="email" name="email" id="auth-email" required placeholder="name@domain.com" class="bg-slate-50 dark:bg-brand-deep border border-slate-200 dark:border-slate-800 text-slate-800 dark:text-slate-200 placeholder-slate-400 rounded-lg pl-9 pr-3 py-2 text-xs focus:outline-none focus:ring-1 focus:ring-brand-emerald w-full" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
                    </div>
                </div>

                <div>
                    <div class="flex justify-between items-center mb-1">
                        <label class="block text-xs text-slate-400">Password</label>
                    </div>
                    <div class="relative flex items-center">
                        <i class="fa-solid fa-key absolute left-3 text-slate-400 text-xs"></i>
                        <input type="password" name="password" id="auth-pass" required placeholder="••••••••" class="bg-slate-50 dark:bg-brand-deep border border-slate-200 dark:border-slate-800 text-slate-800 dark:text-slate-200 placeholder-slate-400 rounded-lg pl-9 pr-3 py-2 text-xs focus:outline-none focus:ring-1 focus:ring-brand-emerald w-full">
                    </div>
                    <div class="flex justify-end mt-1.5">
                        <a href="forgot-password.php" class="text-[10px] text-brand-emerald hover:underline font-semibold">Forgot Password?</a>
                    </div>
                </div>

                <div class="flex items-center">
                    <input type="checkbox" id="remember-me" class="w-4 h-4 text-brand-emerald bg-slate-50 dark:bg-brand-deep border-slate-200 rounded focus:ring-brand-emerald">
                    <label for="remember-me" class="ml-2 text-xs text-slate-500 dark:text-slate-400">Keep me logged in on this browser</label>
                </div>

                <button type="submit" id="auth-submit-btn" class="w-full bg-brand-emerald hover:bg-emerald-600 text-white font-semibold py-3 rounded-xl text-xs shadow-lg transition glow-btn">
                    Authorize Security Panel
                </button>
            </form>

        </div>

        <p class="text-center text-xs text-slate-500">
            Don't have an account? <a href="register.php" class="text-brand-emerald font-semibold hover:underline">Create account</a>
        </p>
    </div>
</div>

<!-- JS Controller for Auth redirects -->
<script>
$(document).ready(function() {

    $('#login-auth-form').on('submit', function() {
        const btn = $('#auth-submit-btn');
        btn.prop('disabled', true).html('<i class="fa-solid fa-spinner animate-spin mr-2"></i> Authorizing credentials...');
    });
});
</script>

<?php include 'includes/footer.php'; ?>
