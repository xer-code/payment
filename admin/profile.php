<?php
require_once '../includes/admin_auth_check.php';

// Handle POST request to update profile details
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_profile') {
    header('Content-Type: application/json');
    
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    
    if (empty($name) || empty($email)) {
        echo json_encode(['status' => 'error', 'message' => 'Name and email are required fields.']);
        exit;
    }
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['status' => 'error', 'message' => 'Please enter a valid email address.']);
        exit;
    }

    // Check email uniqueness in staff table (excluding current user)
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM staff WHERE email = ? AND id != ?");
    $stmt->execute([$email, $_SESSION['staff_id']]);
    if ($stmt->fetchColumn() > 0) {
        echo json_encode(['status' => 'error', 'message' => 'The email address is already registered by another staff member.']);
        exit;
    }
    
    // Handle Avatar upload
    $avatar_path = $current_staff['avatar'];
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
        
        $filename = 'avatar_staff_' . $_SESSION['staff_id'] . '_' . time() . '.' . $ext;
        if (move_uploaded_file($_FILES['avatar']['tmp_name'], $avatar_dir . $filename)) {
            // Delete old avatar file if it exists and is local
            if (!empty($current_staff['avatar']) && file_exists('../' . $current_staff['avatar'])) {
                @unlink('../' . $current_staff['avatar']);
            }
            $avatar_path = 'assets/uploads/avatars/' . $filename;
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Failed to save profile picture upload.']);
            exit;
        }
    }
    
    try {
        $stmt = $pdo->prepare("UPDATE staff SET name = ?, email = ?, avatar = ? WHERE id = ?");
        $stmt->execute([$name, $email, $avatar_path, $_SESSION['staff_id']]);
        
        echo json_encode(['status' => 'success', 'message' => 'Admin profile updated successfully!']);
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
    if (!password_verify($current_password, $current_staff['password'])) {
        echo json_encode(['status' => 'error', 'message' => 'Current password entered is incorrect.']);
        exit;
    }
    
    // Hash and update
    $hashed_password = password_hash($new_password, PASSWORD_BCRYPT);
    
    try {
        $stmt = $pdo->prepare("UPDATE staff SET password = ? WHERE id = ?");
        $stmt->execute([$hashed_password, $_SESSION['staff_id']]);
        
        echo json_encode(['status' => 'success', 'message' => 'Password updated successfully!']);
        exit;
    } catch (Exception $e) {
        echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
        exit;
    }
}

$page_title = "Admin Settings | ApexBank Console";
$path_prefix = "../";
include '../includes/head.php';

// Prepare avatar URL
$avatar_url = !empty($current_staff['avatar']) 
    ? $path_prefix . $current_staff['avatar'] 
    : 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?q=80&w=256&auto=format&fit=crop';
?>

<div class="flex min-h-screen bg-[#070A11]">
    <!-- Admin Sidebar -->
    <?php include '../includes/admin-sidebar.php'; ?>
    
    <!-- Content Area -->
    <div class="flex-grow lg:pl-64 flex flex-col min-h-screen text-slate-350 bg-[#070A11]">
        <!-- Admin Header -->
        <?php include '../includes/admin-header.php'; ?>
        
        <!-- Page Body -->
        <main class="flex-grow p-4 lg:p-8 space-y-6 page-fade-in bg-[#070A11]">
            <div class="flex justify-between items-center">
                <div>
                    <h1 class="font-display font-extrabold text-xl sm:text-2xl text-white flex items-center gap-2">
                        <i class="fa-solid fa-user-shield text-brand-emerald"></i>
                        <span>Edit Administrator Profile</span>
                    </h1>
                    <p class="text-xs text-slate-500">Edit clearance identity details, primary email address, and security passwords.</p>
                </div>
            </div>

            <!-- Tab switch control -->
            <div class="flex border-b border-slate-900 gap-4 flex-shrink-0">
                <button id="tab-profile" class="pb-3 text-xs font-bold text-brand-emerald border-b-2 border-brand-emerald focus:outline-none setting-tab-btn">Profile Settings</button>
                <button id="tab-security" class="pb-3 text-xs font-bold text-slate-500 border-b-2 border-transparent hover:text-slate-300 focus:outline-none setting-tab-btn">Change Password</button>
            </div>

            <!-- Profile Settings Tab Panel -->
            <div id="panel-profile" class="setting-tab-panel">
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
                    
                    <!-- Left: Profile Details Display Card -->
                    <div class="bg-[#0E1626] border border-slate-900 rounded-3xl p-6 shadow-premium text-center space-y-6">
                        <div class="space-y-3">
                            <div class="relative w-28 h-28 mx-auto rounded-full overflow-hidden border-2 border-brand-emerald shadow-md bg-[#070A11]">
                                <img src="<?= htmlspecialchars($avatar_url) ?>" class="w-full h-full object-cover" id="display-profile-pic" alt="Avatar">
                            </div>
                            
                            <div>
                                <h3 class="font-display font-extrabold text-base text-white"><?= htmlspecialchars($current_staff['name']) ?></h3>
                                <p class="text-[10px] text-slate-500 font-mono mt-0.5">Clearance: Level 4 Analyst</p>
                            </div>
                        </div>

                        <div class="border-t border-slate-900 pt-4 text-left space-y-3 text-xs">
                            <div class="flex justify-between items-center py-1">
                                <span class="text-slate-550 font-semibold uppercase text-[9px]">Username</span>
                                <span class="font-bold text-white">@<?= htmlspecialchars($current_staff['username']) ?></span>
                            </div>
                            <div class="flex justify-between items-center py-1">
                                <span class="text-slate-550 font-semibold uppercase text-[9px]">Email Address</span>
                                <span class="font-bold text-white"><?= htmlspecialchars($current_staff['email']) ?></span>
                            </div>
                            <div class="flex justify-between items-center py-1">
                                <span class="text-slate-550 font-semibold uppercase text-[9px]">Branch Office</span>
                                <span class="font-bold text-white"><?= htmlspecialchars($current_staff['branch'] ?? 'SF HQ') ?></span>
                            </div>
                        </div>
                    </div>

                    <!-- Right: Edit details form -->
                    <div class="lg:col-span-2 bg-[#0E1626] border border-slate-900 rounded-3xl p-6 sm:p-8 shadow-premium">
                        <form id="profile-edit-form" enctype="multipart/form-data" class="space-y-4 text-xs">
                            <input type="hidden" name="action" value="update_profile">

                            <div>
                                <label class="block text-[10px] text-slate-400 uppercase tracking-wider font-semibold mb-1">Full Name *</label>
                                <input type="text" name="name" required value="<?= htmlspecialchars($current_staff['name']) ?>" class="bg-[#070A11] border border-slate-800 text-white placeholder-slate-500 rounded-lg px-3 py-2 text-xs focus:outline-none focus:border-brand-emerald w-full">
                            </div>

                            <div>
                                <label class="block text-[10px] text-slate-400 uppercase tracking-wider font-semibold mb-1">Email Address *</label>
                                <input type="email" name="email" required value="<?= htmlspecialchars($current_staff['email']) ?>" class="bg-[#070A11] border border-slate-800 text-white placeholder-slate-500 rounded-lg px-3 py-2 text-xs focus:outline-none focus:border-brand-emerald w-full">
                            </div>

                            <div class="pt-2">
                                <label class="block text-[10px] text-slate-400 uppercase tracking-wider font-semibold mb-1">Update Profile Picture</label>
                                <input type="file" name="avatar" accept="image/*" class="bg-[#070A11] border border-slate-800 text-slate-500 rounded-lg px-3 py-1.5 text-xs focus:outline-none w-full">
                            </div>

                            <button type="submit" class="w-full bg-brand-emerald hover:bg-emerald-600 text-white font-semibold py-3 rounded-xl text-xs shadow-lg transition flex items-center justify-center gap-1.5">
                                <i class="fa-solid fa-floppy-disk"></i> Save Profile Details
                            </button>
                        </form>
                    </div>

                </div>
            </div>

            <!-- Change Password Tab Panel -->
            <div id="panel-security" class="setting-tab-panel hidden">
                <div class="max-w-md mx-auto bg-[#0E1626] border border-slate-900 rounded-3xl p-6 sm:p-8 shadow-premium space-y-4">
                    <h2 class="font-display font-bold text-sm text-white uppercase tracking-wider">Update Account Password</h2>
                    
                    <form id="password-edit-form" class="space-y-4 text-xs">
                        <input type="hidden" name="action" value="update_password">

                        <div>
                            <label class="block text-[10px] text-slate-400 uppercase tracking-wider font-semibold mb-1">Current Password *</label>
                            <input type="password" name="current_password" required placeholder="••••••••" class="bg-[#070A11] border border-slate-800 text-white placeholder-slate-500 rounded-lg px-3 py-2 text-xs focus:outline-none focus:border-brand-emerald w-full">
                        </div>

                        <div>
                            <label class="block text-[10px] text-slate-400 uppercase tracking-wider font-semibold mb-1">New Password *</label>
                            <input type="password" name="new_password" required placeholder="Min 6 characters" class="bg-[#070A11] border border-slate-800 text-white placeholder-slate-500 rounded-lg px-3 py-2 text-xs focus:outline-none focus:border-brand-emerald w-full">
                        </div>

                        <div>
                            <label class="block text-[10px] text-slate-400 uppercase tracking-wider font-semibold mb-1">Confirm New Password *</label>
                            <input type="password" name="confirm_password" required placeholder="••••••••" class="bg-[#070A11] border border-slate-800 text-white placeholder-slate-500 rounded-lg px-3 py-2 text-xs focus:outline-none focus:border-brand-emerald w-full">
                        </div>

                        <button type="submit" class="w-full bg-brand-emerald hover:bg-emerald-650 text-white font-semibold py-3 rounded-xl text-xs shadow-lg transition flex items-center justify-center gap-1.5">
                            <i class="fa-solid fa-key"></i> Update Password
                        </button>
                    </form>
                </div>
            </div>
        </main>
    </div>
</div>

<script>
$(document).ready(function() {
    // Tab switching
    $('.setting-tab-btn').on('click', function() {
        const tabId = $(this).attr('id').replace('tab-', '');
        
        // Tab buttons styles
        $('.setting-tab-btn').removeClass('text-brand-emerald border-brand-emerald').addClass('text-slate-500 border-transparent');
        $(this).addClass('text-brand-emerald border-brand-emerald').removeClass('text-slate-500 border-transparent');
        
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
            url: 'profile.php',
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
            url: 'profile.php',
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
