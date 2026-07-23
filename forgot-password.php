<?php
require_once 'includes/db_connect.php';
require_once 'includes/mail_helper.php';

$error = '';
$success = '';
$step = 1;

// Ensure password_resets table exists dynamically
if (isset($pdo) && $pdo !== null) {
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS password_resets (
            id INT AUTO_INCREMENT PRIMARY KEY,
            email VARCHAR(100) NOT NULL,
            code VARCHAR(10) NOT NULL,
            is_staff TINYINT(1) DEFAULT 0,
            expires_at DATETIME NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            KEY idx_reset_email (email),
            KEY idx_reset_code (code)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
    } catch (Exception $e) {
        error_log("Failed to create password_resets table: " . $e->getMessage());
    }
}

// Restart action
if (isset($_GET['action']) && $_GET['action'] === 'restart') {
    unset($_SESSION['reset_email']);
    unset($_SESSION['reset_is_staff']);
    unset($_SESSION['reset_code_verified']);
    header("Location: forgot-password.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'verify_email') {
        $email = trim($_POST['email'] ?? '');
        if (empty($email)) {
            $error = "Please enter your email address.";
        } else {
            // Check if email exists in users table
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch();
            $is_staff = false;
            
            if (!$user) {
                // Check staff table
                $stmt = $pdo->prepare("SELECT id FROM staff WHERE email = ?");
                $stmt->execute([$email]);
                $staff = $stmt->fetch();
                if ($staff) {
                    $is_staff = true;
                }
            }
            
            if ($user || $staff) {
                // Generate a secure 6-digit numeric verification code
                $code = strval(mt_rand(100000, 999999));
                $expires_at = date('Y-m-d H:i:s', time() + 900); // Code valid for 15 minutes
                
                // Clear any existing reset codes for this email
                $del_stmt = $pdo->prepare("DELETE FROM password_resets WHERE email = ?");
                $del_stmt->execute([$email]);
                
                // Save new reset code
                $ins_stmt = $pdo->prepare("INSERT INTO password_resets (email, code, is_staff, expires_at) VALUES (?, ?, ?, ?)");
                $ins_stmt->execute([$email, $code, $is_staff ? 1 : 0, $expires_at]);
                
                // Prepare email message body
                $email_message = "
                    <p style='font-size: 14px; margin-bottom: 10px;'>Hello,</p>
                    <p style='font-size: 13px; line-height: 1.5;'>We received a request to reset the password for your account linked with this email address. Please use the verification code below to authorize the password recovery.</p>
                    <div style='background: #0E1626; border: 1px solid #10b981; border-radius: 8px; padding: 15px; margin: 20px 0; text-align: center;'>
                        <span style='font-family: monospace; font-size: 24px; font-weight: bold; letter-spacing: 5px; color: #10b981;'>{$code}</span>
                    </div>
                    <p style='font-size: 11px; color: #6b7280; margin-top: 15px;'>This code is valid for 15 minutes. If you did not initiate this request, you can safely ignore this email.</p>
                ";
                
                // Dispatch reset email
                if (sendSystemEmail($email, "Password Reset Code - ApexBank", $email_message)) {
                    $_SESSION['reset_email'] = $email;
                    $_SESSION['reset_is_staff'] = $is_staff;
                    $_SESSION['reset_code_verified'] = false;
                    $step = 2;
                    $success = "A verification reset code has been sent to your email address.";
                } else {
                    $error = "Failed to send verification email. Please contact support.";
                }
            } else {
                $error = "No account found with that email address.";
            }
        }
    } elseif ($action === 'verify_code') {
        $email = $_SESSION['reset_email'] ?? '';
        $code = trim($_POST['code'] ?? '');
        
        if (empty($email)) {
            $error = "Session expired. Please start over.";
            $step = 1;
        } elseif (empty($code)) {
            $error = "Please enter the verification code.";
            $step = 2;
        } else {
            // Verify code against DB
            $stmt = $pdo->prepare("SELECT * FROM password_resets WHERE email = ? AND code = ? AND expires_at > NOW()");
            $stmt->execute([$email, $code]);
            $reset_record = $stmt->fetch();
            
            if ($reset_record) {
                $_SESSION['reset_code_verified'] = true;
                $step = 3;
                $success = "Code verified. Please set your new password.";
            } else {
                // Check if code was wrong or expired
                $stmt = $pdo->prepare("SELECT id FROM password_resets WHERE email = ? AND code = ?");
                $stmt->execute([$email, $code]);
                if ($stmt->fetch()) {
                    $error = "The verification code has expired. Please start over.";
                } else {
                    $error = "Invalid verification code. Please check and try again.";
                }
                $step = 2;
            }
        }
    } elseif ($action === 'reset_password') {
        $email = $_SESSION['reset_email'] ?? '';
        $code_verified = $_SESSION['reset_code_verified'] ?? false;
        $password = $_POST['password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        
        if (empty($email) || !$code_verified) {
            $error = "Session expired or unauthorized request. Please start over.";
            unset($_SESSION['reset_email']);
            unset($_SESSION['reset_is_staff']);
            unset($_SESSION['reset_code_verified']);
            $step = 1;
        } elseif (empty($password) || empty($confirm_password)) {
            $error = "Please fill in all password fields.";
            $step = 3;
        } elseif (strlen($password) < 8) {
            $error = "Password must be at least 8 characters long.";
            $step = 3;
        } elseif ($password !== $confirm_password) {
            $error = "Passwords do not match.";
            $step = 3;
        } else {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $is_staff = $_SESSION['reset_is_staff'] ?? false;
            
            if ($is_staff) {
                $stmt = $pdo->prepare("UPDATE staff SET password = ? WHERE email = ?");
            } else {
                $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE email = ?");
            }
            
            if ($stmt->execute([$hashed_password, $email])) {
                // Delete consumed reset codes
                $del_stmt = $pdo->prepare("DELETE FROM password_resets WHERE email = ?");
                $del_stmt->execute([$email]);
                
                $success = "Password updated successfully. You can now log in.";
                unset($_SESSION['reset_email']);
                unset($_SESSION['reset_is_staff']);
                unset($_SESSION['reset_code_verified']);
                $step = 4; // Success state
            } else {
                $error = "Failed to update password. Please try again.";
                $step = 3;
            }
        }
    }
} else {
    // On fresh load, check session state to maintain step
    if (isset($_SESSION['reset_email'])) {
        if (isset($_SESSION['reset_code_verified']) && $_SESSION['reset_code_verified'] === true) {
            $step = 3;
        } else {
            $step = 2;
        }
    } else {
        $step = 1;
    }
}

$page_title = "Reset Password | ApexBank";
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
            <p class="text-xs text-slate-400">Recover and secure your premium account.</p>
        </div>

        <!-- Forgot Password Card -->
        <div class="bg-white dark:bg-brand-secondary border border-slate-100 dark:border-slate-800 rounded-3xl p-8 shadow-premium relative page-fade-in">
            <h2 class="font-display font-bold text-lg text-slate-900 dark:text-white mb-6">
                <?= $step === 1 ? 'Recover Password' : ($step === 2 ? 'Verify Reset Code' : ($step === 3 ? 'Set New Password' : 'Password Reset')) ?>
            </h2>
            
            <?php if ($error): ?>
                <div class="bg-red-50 dark:bg-red-900/20 text-red-600 dark:text-red-400 p-3 rounded-lg text-xs mb-4 border border-red-100 dark:border-red-900/30">
                    <i class="fa-solid fa-circle-exclamation mr-1"></i> <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="bg-emerald-50 dark:bg-emerald-900/20 text-brand-emerald p-3 rounded-lg text-xs mb-4 border border-emerald-100 dark:border-emerald-900/30">
                    <i class="fa-solid fa-circle-check mr-1"></i> <?= htmlspecialchars($success) ?>
                </div>
            <?php endif; ?>

            <?php if ($step === 1): ?>
                <!-- Step 1: Request Email -->
                <form method="POST" action="forgot-password.php" class="space-y-4">
                    <input type="hidden" name="action" value="verify_email">
                    <div>
                        <label class="block text-xs text-slate-400 mb-1">Email Address</label>
                        <div class="relative flex items-center">
                            <i class="fa-solid fa-envelope absolute left-3 text-slate-400 text-xs"></i>
                            <input type="email" name="email" required placeholder="name@domain.com" 
                                   class="bg-slate-50 dark:bg-brand-deep border border-slate-200 dark:border-slate-800 text-slate-800 dark:text-slate-200 placeholder-slate-400 rounded-lg pl-9 pr-3 py-2 text-xs focus:outline-none focus:ring-1 focus:ring-brand-emerald w-full"
                                   value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
                        </div>
                        <p class="text-[10px] text-slate-400 mt-2">Enter the email registered on your account to verify identity.</p>
                    </div>

                    <button type="submit" class="w-full bg-brand-emerald hover:bg-emerald-600 text-white font-semibold py-3 rounded-xl text-xs shadow-lg transition glow-btn">
                        Verify Account Email
                    </button>
                </form>
            <?php elseif ($step === 2): ?>
                <!-- Step 2: Verification Code -->
                <form method="POST" action="forgot-password.php" class="space-y-4">
                    <input type="hidden" name="action" value="verify_code">
                    
                    <div class="bg-slate-50 dark:bg-brand-deep border border-slate-100 dark:border-slate-800 rounded-xl p-3 mb-2 flex items-center gap-2">
                        <i class="fa-solid fa-envelope text-brand-emerald"></i>
                        <div class="text-[10px] text-slate-500">
                            Sent code to: <strong class="text-slate-700 dark:text-slate-300"><?= htmlspecialchars($_SESSION['reset_email'] ?? '') ?></strong>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs text-slate-400 mb-1">6-Digit Verification Code</label>
                        <div class="relative flex items-center">
                            <i class="fa-solid fa-shield-halved absolute left-3 text-slate-400 text-xs"></i>
                            <input type="text" name="code" required maxlength="6" placeholder="******" 
                                   class="bg-slate-50 dark:bg-brand-deep border border-slate-200 dark:border-slate-800 text-slate-800 dark:text-slate-200 placeholder-slate-400 rounded-lg pl-9 pr-3 py-2 text-xs focus:outline-none focus:ring-1 focus:ring-brand-emerald w-full text-center tracking-widest font-mono text-base font-bold">
                        </div>
                        <div class="flex justify-between items-center mt-2">
                            <p class="text-[10px] text-slate-400">Enter the code received in your inbox.</p>
                            <a href="forgot-password.php?action=restart" class="text-[10px] text-brand-emerald font-semibold hover:underline">
                                <i class="fa-solid fa-arrow-rotate-left mr-0.5"></i> Restart
                            </a>
                        </div>
                    </div>

                    <button type="submit" class="w-full bg-brand-emerald hover:bg-emerald-600 text-white font-semibold py-3 rounded-xl text-xs shadow-lg transition glow-btn">
                        Verify Code
                    </button>
                </form>
            <?php elseif ($step === 3): ?>
                <!-- Step 3: Input New Password -->
                <form method="POST" action="forgot-password.php" class="space-y-4">
                    <input type="hidden" name="action" value="reset_password">
                    
                    <div class="bg-slate-50 dark:bg-brand-deep border border-slate-100 dark:border-slate-800 rounded-xl p-3 mb-2 flex items-center gap-2">
                        <i class="fa-solid fa-circle-check text-brand-emerald"></i>
                        <div class="text-[10px] text-slate-500">
                            Verified Email: <strong class="text-slate-700 dark:text-slate-300"><?= htmlspecialchars($_SESSION['reset_email'] ?? '') ?></strong>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs text-slate-400 mb-1">New Password</label>
                        <div class="relative flex items-center">
                            <i class="fa-solid fa-key absolute left-3 text-slate-400 text-xs"></i>
                            <input type="password" name="password" id="reset-pass" required placeholder="Min. 8 characters" 
                                   class="bg-slate-50 dark:bg-brand-deep border border-slate-200 dark:border-slate-800 text-slate-800 dark:text-slate-200 placeholder-slate-400 rounded-lg pl-9 pr-3 py-2 text-xs focus:outline-none focus:ring-1 focus:ring-brand-emerald w-full">
                        </div>
                        <!-- Password strength bar indicator -->
                        <div class="mt-2 flex gap-1">
                            <span id="strength-bar-1" class="w-1/3 h-1 bg-slate-200 dark:bg-slate-800 rounded transition-colors duration-200"></span>
                            <span id="strength-bar-2" class="w-1/3 h-1 bg-slate-200 dark:bg-slate-800 rounded transition-colors duration-200"></span>
                            <span id="strength-bar-3" class="w-1/3 h-1 bg-slate-200 dark:bg-slate-800 rounded transition-colors duration-200"></span>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs text-slate-400 mb-1">Confirm New Password</label>
                        <div class="relative flex items-center">
                            <i class="fa-solid fa-key absolute left-3 text-slate-400 text-xs"></i>
                            <input type="password" name="confirm_password" required placeholder="Confirm New Password" 
                                   class="bg-slate-50 dark:bg-brand-deep border border-slate-200 dark:border-slate-800 text-slate-800 dark:text-slate-200 placeholder-slate-400 rounded-lg pl-9 pr-3 py-2 text-xs focus:outline-none focus:ring-1 focus:ring-brand-emerald w-full">
                        </div>
                    </div>

                    <button type="submit" class="w-full bg-brand-emerald hover:bg-emerald-600 text-white font-semibold py-3 rounded-xl text-xs shadow-lg transition glow-btn">
                        Set New Password & Save
                    </button>
                </form>
                
                <script>
                $(document).ready(function() {
                    $('#reset-pass').on('input', function() {
                        const val = $(this).val();
                        const b1 = $('#strength-bar-1');
                        const b2 = $('#strength-bar-2');
                        const b3 = $('#strength-bar-3');
                        
                        // Reset classes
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
                });
                </script>
            <?php elseif ($step === 4): ?>
                <!-- Step 4: Success message and login link -->
                <div class="space-y-4 text-center">
                    <div class="w-12 h-12 rounded-full bg-emerald-500/10 text-brand-emerald flex items-center justify-center text-xl mx-auto mb-2">
                        <i class="fa-solid fa-check"></i>
                    </div>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Your password was updated. For your security, any previous active sessions have been invalidated.</p>
                    <a href="login.php" class="block w-full bg-brand-emerald hover:bg-emerald-600 text-white font-semibold py-3 rounded-xl text-xs shadow-lg transition glow-btn text-center">
                        Back to Login
                    </a>
                </div>
            <?php endif; ?>

        </div>

        <p class="text-center text-xs text-slate-500">
            Remembered password? <a href="login.php" class="text-brand-emerald font-semibold hover:underline">Sign In</a>
        </p>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
