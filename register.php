<?php
require_once 'includes/db_connect.php';
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $referral_code = trim($_POST['referral_code'] ?? '');

    if (empty($full_name) || empty($email) || empty($password)) {
        $error = "Please fill in all required fields.";
    } elseif (strlen($password) < 8) {
        $error = "Password must be at least 8 characters long.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } else {
        // Check if email exists
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $error = "Email address is already registered.";
        } else {
            // Process registration
            $names = explode(' ', $full_name, 2);
            $first_name = $names[0];
            $last_name = $names[1] ?? '';
            
            $user_uid = uniqid('usr_');
            $username = explode('@', $email)[0] . rand(100, 999);
            
            $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
            $stmt->execute([$username]);
            if ($stmt->fetch()) {
                $username .= rand(10, 99);
            }

            $account_number = str_pad(rand(0, 9999999999), 10, '0', STR_PAD_LEFT);
            $stmt = $pdo->prepare("SELECT id FROM users WHERE account_number = ?");
            $stmt->execute([$account_number]);
            while ($stmt->fetch()) {
                $account_number = str_pad(rand(0, 9999999999), 10, '0', STR_PAD_LEFT);
                $stmt->execute([$account_number]);
            }

            $hashed_password = password_hash($password, PASSWORD_DEFAULT);

            $stmt = $pdo->prepare("INSERT INTO users (user_uid, first_name, last_name, username, email, password, account_number, referrer_uid) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            if ($stmt->execute([$user_uid, $first_name, $last_name, $username, $email, $hashed_password, $account_number, $referral_code])) {
                $_SESSION['user_id'] = $pdo->lastInsertId();
                header("Location: dashboard/index.php");
                exit;
            } else {
                $error = "An error occurred during registration. Please try again.";
            }
        }
    }
}

$page_title = "Create Free Account | ApexBank";
include 'includes/head.php';
?>

<div class="min-h-screen flex items-center justify-center p-4 grid-bg relative">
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
            <p class="text-xs text-slate-400">Join millions of customers in under 3 minutes.</p>
        </div>

        <!-- Register Card -->
        <div class="bg-white dark:bg-brand-secondary border border-slate-100 dark:border-slate-800 rounded-3xl p-8 shadow-premium">
            <h2 class="font-display font-bold text-lg text-slate-900 dark:text-white mb-6">Create Account</h2>
            
            <?php if ($error): ?>
                <div class="bg-red-50 dark:bg-red-900/20 text-red-600 dark:text-red-400 p-3 rounded-lg text-xs mb-4 border border-red-100 dark:border-red-900/30">
                    <i class="fa-solid fa-circle-exclamation mr-1"></i> <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="register.php" id="register-auth-form" class="space-y-4">
                <div>
                    <label class="block text-xs text-slate-400 mb-1">Full Name</label>
                    <div class="relative flex items-center">
                        <i class="fa-solid fa-user absolute left-3 text-slate-400 text-xs"></i>
                        <input type="text" name="full_name" required placeholder="Sarah Jenkins" class="bg-slate-50 dark:bg-brand-deep border border-slate-200 dark:border-slate-800 text-slate-800 dark:text-slate-200 placeholder-slate-400 rounded-lg pl-9 pr-3 py-2 text-xs focus:outline-none focus:ring-1 focus:ring-brand-emerald w-full" value="<?= htmlspecialchars($_POST['full_name'] ?? '') ?>">
                    </div>
                </div>

                <div>
                    <label class="block text-xs text-slate-400 mb-1">Email Address</label>
                    <div class="relative flex items-center">
                        <i class="fa-solid fa-envelope absolute left-3 text-slate-400 text-xs"></i>
                        <input type="email" name="email" required placeholder="sarah@example.com" class="bg-slate-50 dark:bg-brand-deep border border-slate-200 dark:border-slate-800 text-slate-800 dark:text-slate-200 placeholder-slate-400 rounded-lg pl-9 pr-3 py-2 text-xs focus:outline-none focus:ring-1 focus:ring-brand-emerald w-full" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
                    </div>
                </div>

                <div>
                    <label class="block text-xs text-slate-400 mb-1">Password</label>
                    <div class="relative flex items-center">
                        <i class="fa-solid fa-key absolute left-3 text-slate-400 text-xs"></i>
                        <input type="password" name="password" id="reg-pass" required placeholder="Min. 8 characters" class="bg-slate-50 dark:bg-brand-deep border border-slate-200 dark:border-slate-800 text-slate-800 dark:text-slate-200 placeholder-slate-400 rounded-lg pl-9 pr-3 py-2 text-xs focus:outline-none focus:ring-1 focus:ring-brand-emerald w-full">
                    </div>
                    <!-- Password strength bar indicator -->
                    <div class="mt-2 flex gap-1">
                        <span id="strength-bar-1" class="w-1/3 h-1 bg-slate-200 dark:bg-slate-800 rounded transition-colors duration-200"></span>
                        <span id="strength-bar-2" class="w-1/3 h-1 bg-slate-200 dark:bg-slate-800 rounded transition-colors duration-200"></span>
                        <span id="strength-bar-3" class="w-1/3 h-1 bg-slate-200 dark:bg-slate-800 rounded transition-colors duration-200"></span>
                    </div>
                </div>

                <div>
                    <label class="block text-xs text-slate-400 mb-1">Referral Code (Optional)</label>
                    <div class="relative flex items-center">
                        <i class="fa-solid fa-gift absolute left-3 text-slate-400 text-xs"></i>
                        <input type="text" name="referral_code" placeholder="sarah8824" class="bg-slate-50 dark:bg-brand-deep border border-slate-200 dark:border-slate-800 text-slate-800 dark:text-slate-200 placeholder-slate-400 rounded-lg pl-9 pr-3 py-2 text-xs focus:outline-none focus:ring-1 focus:ring-brand-emerald w-full" value="<?= htmlspecialchars($_POST['referral_code'] ?? $_GET['ref'] ?? '') ?>">
                    </div>
                </div>

                <div class="flex items-start">
                    <input type="checkbox" name="agree_terms" required id="agree-terms" class="mt-0.5 w-4 h-4 text-brand-emerald bg-slate-50 dark:bg-brand-deep border-slate-200 rounded focus:ring-brand-emerald" <?= isset($_POST['agree_terms']) ? 'checked' : '' ?>>
                    <label for="agree-terms" class="ml-2 text-[11px] text-slate-500 dark:text-slate-400">I agree to the Terms of Service, Privacy Policy, and KYC documentation standards.</label>
                </div>

                <button type="submit" id="reg-submit-btn" class="w-full bg-brand-emerald hover:bg-emerald-600 text-white font-semibold py-3 rounded-xl text-xs shadow-lg transition glow-btn">
                    Register Free Wallet
                </button>
            </form>
        </div>

        <p class="text-center text-xs text-slate-500">
            Already have an account? <a href="login.php" class="text-brand-emerald font-semibold hover:underline">Sign In</a>
        </p>
    </div>
</div>

<!-- Password strength calculator -->
<script>
$(document).ready(function() {
    $('#reg-pass').on('input', function() {
        const val = $(this).val();
        const b1 = $('#strength-bar-1');
        const b2 = $('#strength-bar-2');
        const b3 = $('#strength-bar-3');
        
        // Reset
        b1.removeClass('bg-red-500 bg-amber-500 bg-emerald-500').addClass('bg-slate-200 dark:bg-slate-800');
        b2.removeClass('bg-amber-500 bg-emerald-500').addClass('bg-slate-200 dark:bg-slate-800');
        b3.removeClass('bg-emerald-500').addClass('bg-slate-200 dark:bg-slate-800');
        
        if (val.length === 0) return;
        
        if (val.length < 5) {
            b1.removeClass('bg-slate-200 dark:bg-slate-800').addClass('bg-red-500');
        } else if (val.length < 8 || !/\d/.test(val)) {
            b1.removeClass('bg-slate-200 dark:bg-slate-800').addClass('bg-amber-500');
            b2.removeClass('bg-slate-200 dark:bg-slate-800').addClass('bg-amber-500');
        } else {
            b1.removeClass('bg-slate-200 dark:bg-slate-800').addClass('bg-emerald-500');
            b2.removeClass('bg-slate-200 dark:bg-slate-800').addClass('bg-emerald-500');
            b3.removeClass('bg-slate-200 dark:bg-slate-800').addClass('bg-emerald-500');
        }
    });

    $('#register-auth-form').on('submit', function() {
        const btn = $('#reg-submit-btn');
        btn.prop('disabled', true).html('<i class="fa-solid fa-spinner animate-spin mr-2"></i> Registering account...');
    });
});
</script>

<?php include 'includes/footer.php'; ?>
