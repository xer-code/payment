<?php
require_once '../includes/auth_check.php';

// Handle POST request to update profile details
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_profile') {
    header('Content-Type: application/json');
    
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $mobile = trim($_POST['mobile'] ?? '');
    $country = trim($_POST['country'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $state = trim($_POST['state'] ?? '');
    $zip = trim($_POST['zip'] ?? '');
    
    if (empty($first_name) || empty($last_name)) {
        echo json_encode(['status' => 'error', 'message' => 'First name and last name are required fields.']);
        exit;
    }
    
    // Handle Avatar upload
    $avatar_path = $current_user['avatar'];
    if (!empty($_FILES['avatar']['name'])) {
        $ext = strtolower(pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'webp'];
        
        if (!in_array($ext, $allowed)) {
            echo json_encode(['status' => 'error', 'message' => 'Invalid image format. Allowed formats: JPG, PNG, WEBP.']);
            exit;
        }
        
        $avatar_dir = '../assets/uploads/avatars/';
        if (!is_dir($avatar_dir)) {
            mkdir($avatar_dir, 0755, true);
        }
        
        $filename = 'avatar_' . $_SESSION['user_id'] . '_' . time() . '.' . $ext;
        if (move_uploaded_file($_FILES['avatar']['tmp_name'], $avatar_dir . $filename)) {
            // Delete old avatar file if it exists and is local
            if (!empty($current_user['avatar']) && file_exists('../' . $current_user['avatar'])) {
                @unlink('../' . $current_user['avatar']);
            }
            $avatar_path = 'assets/uploads/avatars/' . $filename;
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Failed to save profile picture upload.']);
            exit;
        }
    }
    
    try {
        $stmt = $pdo->prepare("UPDATE users SET first_name = ?, last_name = ?, mobile = ?, country = ?, address = ?, city = ?, state = ?, zip = ?, avatar = ? WHERE id = ?");
        $stmt->execute([$first_name, $last_name, $mobile, $country, $address, $city, $state, $zip, $avatar_path, $_SESSION['user_id']]);
        
        echo json_encode(['status' => 'success', 'message' => 'Profile updated successfully!']);
        exit;
    } catch (Exception $e) {
        echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
        exit;
    }
}

// Handle POST request to change password
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_password') {
    header('Content-Type: application/json');
    
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
        echo json_encode(['status' => 'error', 'message' => 'All password fields are required.']);
        exit;
    }
    
    if ($new_password !== $confirm_password) {
        echo json_encode(['status' => 'error', 'message' => 'New password and confirm password do not match.']);
        exit;
    }
    
    if (strlen($new_password) < 6) {
        echo json_encode(['status' => 'error', 'message' => 'New password must be at least 6 characters long.']);
        exit;
    }
    
    // Check current password
    if (!password_verify($current_password, $current_user['password'])) {
        echo json_encode(['status' => 'error', 'message' => 'Current password entered is incorrect.']);
        exit;
    }
    
    // Hash and update
    $hashed_password = password_hash($new_password, PASSWORD_BCRYPT);
    
    try {
        $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
        $stmt->execute([$hashed_password, $_SESSION['user_id']]);
        
        echo json_encode(['status' => 'success', 'message' => 'Password updated successfully!']);
        exit;
    } catch (Exception $e) {
        echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
        exit;
    }
}

$page_title = "Account Settings | ApexBank Dashboard";
$path_prefix = "../";
include '../includes/head.php';

// Prepare avatar URL
$avatar_url = !empty($current_user['avatar']) 
    ? $path_prefix . $current_user['avatar'] 
    : 'https://images.unsplash.com/photo-1535713875002-d1d0cf377fde?q=80&w=256&auto=format&fit=crop';
?>

<div class="flex min-h-screen bg-brand-lightbg dark:bg-brand-deep">
    <!-- Sidebar -->
    <?php include '../includes/dashboard-sidebar.php'; ?>
    
    <!-- Content Area -->
    <div class="flex-grow lg:pl-64 flex flex-col min-h-screen">
        <!-- Dashboard Header -->
        <?php include '../includes/dashboard-header.php'; ?>
        
        <!-- Page Body -->
        <main class="flex-grow p-4 lg:p-8 space-y-6 page-fade-in text-slate-800 dark:text-slate-200">
            <div class="flex justify-between items-center">
                <div>
                    <h1 class="font-display font-extrabold text-xl sm:text-2xl text-slate-900 dark:text-white flex items-center gap-2">
                        <i class="fa-solid fa-user-gear text-brand-emerald"></i>
                        <span>Settings Center</span>
                    </h1>
                    <p class="text-xs text-slate-400">Manage your profile, personal details, contact address, and login credentials.</p>
                </div>
            </div>

            <!-- Tab switch control -->
            <div class="flex border-b border-slate-100 dark:border-slate-800 gap-4 flex-shrink-0">
                <button id="tab-profile" class="pb-3 text-xs font-bold text-brand-emerald border-b-2 border-brand-emerald focus:outline-none setting-tab-btn">Profile Settings</button>
                <button id="tab-security" class="pb-3 text-xs font-bold text-slate-400 border-b-2 border-transparent hover:text-slate-600 focus:outline-none setting-tab-btn">Change Password</button>
            </div>

            <!-- Profile Settings Tab Panel -->
            <div id="panel-profile" class="setting-tab-panel">
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
                    
                    <!-- Left: Profile Details Display Card -->
                    <div class="bg-white dark:bg-brand-secondary border border-slate-100 dark:border-slate-800 rounded-3xl p-6 shadow-premium text-center space-y-6">
                        <div class="space-y-3">
                            <div class="relative w-28 h-28 mx-auto rounded-full overflow-hidden border-2 border-brand-emerald shadow-md bg-slate-50 dark:bg-brand-deep">
                                <img src="<?= htmlspecialchars($avatar_url) ?>" class="w-full h-full object-cover" id="display-profile-pic" alt="Avatar">
                            </div>
                            
                            <div>
                                <h3 class="font-display font-extrabold text-base text-slate-900 dark:text-white"><?= htmlspecialchars($current_user['first_name'] . ' ' . $current_user['last_name']) ?></h3>
                                <p class="text-[10px] text-slate-400 font-mono mt-0.5">Acc #<?= htmlspecialchars($current_user['account_number']) ?></p>
                            </div>
                        </div>

                        <div class="border-t border-slate-100 dark:border-slate-800 pt-4 text-left space-y-3 text-xs">
                            <div class="flex justify-between items-center py-1">
                                <span class="text-slate-400 font-semibold uppercase text-[9px]">Username</span>
                                <span class="font-bold text-slate-900 dark:text-white">@<?= htmlspecialchars($current_user['username']) ?></span>
                            </div>
                            <div class="flex justify-between items-center py-1">
                                <span class="text-slate-400 font-semibold uppercase text-[9px]">Email Address</span>
                                <span class="font-bold text-slate-900 dark:text-white"><?= htmlspecialchars($current_user['email']) ?></span>
                            </div>
                            <div class="flex justify-between items-center py-1">
                                <span class="text-slate-400 font-semibold uppercase text-[9px]">Country</span>
                                <span class="font-bold text-slate-900 dark:text-white"><?= htmlspecialchars($current_user['country'] ?? 'Not Specified') ?></span>
                            </div>
                        </div>
                    </div>

                    <!-- Right: Edit details form -->
                    <div class="lg:col-span-2 bg-white dark:bg-brand-secondary border border-slate-100 dark:border-slate-800 rounded-3xl p-6 sm:p-8 shadow-premium">
                        <form id="profile-edit-form" enctype="multipart/form-data" class="space-y-4 text-xs">
                            <input type="hidden" name="action" value="update_profile">

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-[10px] text-slate-400 uppercase tracking-wider font-semibold mb-1">First Name *</label>
                                    <input type="text" name="first_name" required value="<?= htmlspecialchars($current_user['first_name']) ?>" class="bg-slate-50 dark:bg-brand-deep border border-slate-200 dark:border-slate-800 text-slate-800 dark:text-slate-200 placeholder-slate-400 rounded-lg px-3 py-2 text-xs focus:outline-none focus:ring-1 focus:ring-brand-emerald w-full">
                                </div>
                                <div>
                                    <label class="block text-[10px] text-slate-400 uppercase tracking-wider font-semibold mb-1">Last Name *</label>
                                    <input type="text" name="last_name" required value="<?= htmlspecialchars($current_user['last_name']) ?>" class="bg-slate-50 dark:bg-brand-deep border border-slate-200 dark:border-slate-800 text-slate-800 dark:text-slate-200 placeholder-slate-400 rounded-lg px-3 py-2 text-xs focus:outline-none focus:ring-1 focus:ring-brand-emerald w-full">
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-[10px] text-slate-400 uppercase tracking-wider font-semibold mb-1">Mobile / Phone</label>
                                    <input type="text" name="mobile" value="<?= htmlspecialchars($current_user['mobile'] ?? '') ?>" class="bg-slate-50 dark:bg-brand-deep border border-slate-200 dark:border-slate-800 text-slate-800 dark:text-slate-200 placeholder-slate-400 rounded-lg px-3 py-2 text-xs focus:outline-none focus:ring-1 focus:ring-brand-emerald w-full">
                                </div>
                                <div>
                                    <label class="block text-[10px] text-slate-400 uppercase tracking-wider font-semibold mb-1">Country</label>
                                    <input type="text" name="country" value="<?= htmlspecialchars($current_user['country'] ?? '') ?>" placeholder="e.g. United States" class="bg-slate-50 dark:bg-brand-deep border border-slate-200 dark:border-slate-800 text-slate-800 dark:text-slate-200 placeholder-slate-400 rounded-lg px-3 py-2 text-xs focus:outline-none focus:ring-1 focus:ring-brand-emerald w-full">
                                </div>
                            </div>

                            <div class="border-t border-slate-100 dark:border-slate-800 pt-4">
                                <label class="block text-[10px] text-slate-400 uppercase tracking-wider font-semibold mb-3">Residential Address Details</label>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-4">
                                    <div class="sm:col-span-2">
                                        <label class="block text-[10px] text-slate-400 uppercase tracking-wider font-semibold mb-1">Street Address</label>
                                        <input type="text" name="address" value="<?= htmlspecialchars($current_user['address'] ?? '') ?>" class="bg-slate-50 dark:bg-brand-deep border border-slate-200 dark:border-slate-800 text-slate-800 dark:text-slate-200 placeholder-slate-400 rounded-lg px-3 py-2 text-xs focus:outline-none focus:ring-1 focus:ring-brand-emerald w-full">
                                    </div>
                                    <div>
                                        <label class="block text-[10px] text-slate-400 uppercase tracking-wider font-semibold mb-1">City</label>
                                        <input type="text" name="city" value="<?= htmlspecialchars($current_user['city'] ?? '') ?>" class="bg-slate-50 dark:bg-brand-deep border border-slate-200 dark:border-slate-800 text-slate-800 dark:text-slate-200 placeholder-slate-400 rounded-lg px-3 py-2 text-xs focus:outline-none focus:ring-1 focus:ring-brand-emerald w-full">
                                    </div>
                                    <div>
                                        <label class="block text-[10px] text-slate-400 uppercase tracking-wider font-semibold mb-1">State / Province</label>
                                        <input type="text" name="state" value="<?= htmlspecialchars($current_user['state'] ?? '') ?>" class="bg-slate-50 dark:bg-brand-deep border border-slate-200 dark:border-slate-800 text-slate-800 dark:text-slate-200 placeholder-slate-400 rounded-lg px-3 py-2 text-xs focus:outline-none focus:ring-1 focus:ring-brand-emerald w-full">
                                    </div>
                                    <div>
                                        <label class="block text-[10px] text-slate-400 uppercase tracking-wider font-semibold mb-1">Zip / Postal Code</label>
                                        <input type="text" name="zip" value="<?= htmlspecialchars($current_user['zip'] ?? '') ?>" class="bg-slate-50 dark:bg-brand-deep border border-slate-200 dark:border-slate-800 text-slate-800 dark:text-slate-200 placeholder-slate-400 rounded-lg px-3 py-2 text-xs focus:outline-none focus:ring-1 focus:ring-brand-emerald w-full font-mono">
                                    </div>
                                </div>
                            </div>

                            <div class="border-t border-slate-100 dark:border-slate-800 pt-4">
                                <label class="block text-[10px] text-slate-400 uppercase tracking-wider font-semibold mb-1">Change Profile Photo</label>
                                <input type="file" name="avatar" accept="image/*" class="bg-slate-50 dark:bg-brand-deep border border-slate-200 dark:border-slate-800 text-slate-400 rounded-lg px-3 py-1.5 text-xs focus:outline-none focus:ring-1 focus:ring-brand-emerald w-full">
                            </div>

                            <button type="submit" class="w-full bg-brand-emerald hover:bg-emerald-650 text-white font-semibold py-3 rounded-xl text-xs shadow-lg transition glow-btn flex items-center justify-center gap-1.5">
                                <i class="fa-solid fa-floppy-disk"></i> Save Profile Details
                            </button>
                        </form>
                    </div>

                </div>
            </div>

            <!-- Change Password Tab Panel -->
            <div id="panel-security" class="setting-tab-panel hidden">
                <div class="max-w-md mx-auto bg-white dark:bg-brand-secondary border border-slate-100 dark:border-slate-800 rounded-3xl p-6 sm:p-8 shadow-premium space-y-4">
                    <h2 class="font-display font-bold text-sm text-slate-900 dark:text-white uppercase tracking-wider">Update Account Password</h2>
                    
                    <form id="password-edit-form" class="space-y-4 text-xs">
                        <input type="hidden" name="action" value="update_password">

                        <div>
                            <label class="block text-[10px] text-slate-400 uppercase tracking-wider font-semibold mb-1">Current Password *</label>
                            <input type="password" name="current_password" required placeholder="••••••••" class="bg-slate-50 dark:bg-brand-deep border border-slate-200 dark:border-slate-800 text-slate-800 dark:text-slate-200 placeholder-slate-400 rounded-lg px-3 py-2 text-xs focus:outline-none focus:ring-1 focus:ring-brand-emerald w-full">
                        </div>

                        <div>
                            <label class="block text-[10px] text-slate-400 uppercase tracking-wider font-semibold mb-1">New Password *</label>
                            <input type="password" name="new_password" required placeholder="Min 6 characters" class="bg-slate-50 dark:bg-brand-deep border border-slate-200 dark:border-slate-800 text-slate-800 dark:text-slate-200 placeholder-slate-400 rounded-lg px-3 py-2 text-xs focus:outline-none focus:ring-1 focus:ring-brand-emerald w-full">
                        </div>

                        <div>
                            <label class="block text-[10px] text-slate-400 uppercase tracking-wider font-semibold mb-1">Confirm New Password *</label>
                            <input type="password" name="confirm_password" required placeholder="••••••••" class="bg-slate-50 dark:bg-brand-deep border border-slate-200 dark:border-slate-800 text-slate-800 dark:text-slate-200 placeholder-slate-400 rounded-lg px-3 py-2 text-xs focus:outline-none focus:ring-1 focus:ring-brand-emerald w-full">
                        </div>

                        <button type="submit" class="w-full bg-brand-emerald hover:bg-emerald-650 text-white font-semibold py-3 rounded-xl text-xs shadow-lg transition glow-btn flex items-center justify-center gap-1.5">
                            <i class="fa-solid fa-key"></i> Update Password
                        </button>
                    </form>
                </div>
            </div>
        </main>
        
        <!-- Mobile Navigation Menu -->
        <?php include '../includes/dashboard-mobile-nav.php'; ?>
    </div>
</div>

<script>
$(document).ready(function() {
    // Tab switching
    $('.setting-tab-btn').on('click', function() {
        const tabId = $(this).attr('id').replace('tab-', '');
        
        // Tab buttons styles
        $('.setting-tab-btn').removeClass('text-brand-emerald border-brand-emerald').addClass('text-slate-400 border-transparent');
        $(this).addClass('text-brand-emerald border-brand-emerald').removeClass('text-slate-400 border-transparent');
        
        // Tab panels display
        $('.setting-tab-panel').addClass('hidden');
        $('#panel-' + tabId).removeClass('hidden');
    });

    // Profile Details Update Submission
    $('#profile-edit-form').on('submit', function(e) {
        e.preventDefault();
        const form = $(this);
        const btn = form.find('button[type="submit"]');
        const origText = btn.html();
        
        btn.prop('disabled', true).html('<i class="fa-solid fa-spinner animate-spin mr-1.5"></i> Updating profile...');
        
        const formData = new FormData(this);
        
        $.ajax({
            url: 'settings.php',
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            dataType: 'json',
            success: function(res) {
                btn.prop('disabled', false).html(origText);
                if (res.status === 'success') {
                    window.showToast('Profile Saved', res.message, 'success');
                    setTimeout(() => { window.location.reload(); }, 1200);
                } else {
                    window.showToast('Error', res.message, 'danger');
                }
            },
            error: function() {
                btn.prop('disabled', false).html(origText);
                window.showToast('Error', 'Failed to save profile updates.', 'danger');
            }
        });
    });

    // Password Update Submission
    $('#password-edit-form').on('submit', function(e) {
        e.preventDefault();
        const form = $(this);
        const btn = form.find('button[type="submit"]');
        const origText = btn.html();
        
        btn.prop('disabled', true).html('<i class="fa-solid fa-spinner animate-spin mr-1.5"></i> Securing credentials...');
        
        $.ajax({
            url: 'settings.php',
            type: 'POST',
            data: form.serialize(),
            dataType: 'json',
            success: function(res) {
                btn.prop('disabled', false).html(origText);
                if (res.status === 'success') {
                    window.showToast('Password Updated', res.message, 'success');
                    form[0].reset();
                } else {
                    window.showToast('Error', res.message, 'danger');
                }
            },
            error: function() {
                btn.prop('disabled', false).html(origText);
                window.showToast('Error', 'Failed to update credentials.', 'danger');
            }
        });
    });
});
</script>
<script src="../assets/js/app.js"></script>
</body>
</html>
