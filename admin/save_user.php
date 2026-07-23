<?php
require_once '../includes/admin_auth_check.php';
header('Content-Type: application/json');



$action = $_POST['action'] ?? '';
$userId = $_POST['user_id'] ?? '';

if (empty($action)) {
    echo json_encode(['status' => 'error', 'message' => 'Action parameter is missing.']);
    exit;
}

if (!$pdo) {
    echo json_encode(['status' => 'error', 'message' => 'Database connection failed.']);
    exit;
}

try {
    switch ($action) {
        case 'edit_profile':
            $has_required = !empty($_POST['username'] ?? '') && 
                            !empty($_POST['country'] ?? '') && 
                            !empty($_POST['mobile'] ?? '') && 
                            !empty($_POST['address'] ?? '') && 
                            !empty($_POST['city'] ?? '');
            
            $stmt = $pdo->prepare("UPDATE users SET 
                first_name = ?, last_name = ?, email = ?, mobile = ?, city = ?, state = ?, zip = ?, country = ?, address = ?,
                email_verified = ?, mobile_verified = ?, twofa_verified = ?, kyc_verified = ?, profile_completed = ?
            WHERE user_uid = ?");
            $stmt->execute([
                $_POST['first_name'] ?? '',
                $_POST['last_name'] ?? '',
                $_POST['email'] ?? '',
                $_POST['mobile'] ?? '',
                $_POST['city'] ?? '',
                $_POST['state'] ?? '',
                $_POST['zip'] ?? '',
                $_POST['country'] ?? '',
                $_POST['address'] ?? '',
                ($_POST['email_verified'] ?? 'off') === 'on' ? 1 : 0,
                ($_POST['mobile_verified'] ?? 'off') === 'on' ? 1 : 0,
                ($_POST['twofa_verified'] ?? 'off') === 'on' ? 1 : 0,
                $_POST['kyc_verified'] ?? 'Unverified',
                $has_required ? 1 : 0,
                $userId
            ]);
            echo json_encode(['status' => 'success', 'message' => 'Profile updated successfully.']);
            break;

        case 'adjust_balance':
            $operation = $_POST['operation'] ?? 'add';
            $amount = floatval($_POST['amount'] ?? 0);
            if ($amount <= 0) {
                echo json_encode(['status' => 'error', 'message' => 'Please enter a positive amount.']);
                exit;
            }
            
            // Fetch current balance from DB
            $stmtBal = $pdo->prepare("SELECT balance FROM users WHERE user_uid = ?");
            $stmtBal->execute([$userId]);
            $cur_bal = floatval($stmtBal->fetchColumn() ?? 0);

            if ($operation === 'add') {
                $new_bal = $cur_bal + $amount;
                $msg = "Credited $" . number_format($amount, 2) . " to account.";
            } else {
                if ($cur_bal < $amount) {
                    echo json_encode(['status' => 'error', 'message' => 'Insufficient funds for debit operation.']);
                    exit;
                }
                $new_bal = $cur_bal - $amount;
                $msg = "Debited $" . number_format($amount, 2) . " from account.";
            }

            $stmt = $pdo->prepare("UPDATE users SET balance = ? WHERE user_uid = ?");
            $stmt->execute([$new_bal, $userId]);

            // Log notification
            $stmtN = $pdo->prepare("INSERT INTO notifications (user_id, type, message) VALUES ((SELECT id FROM users WHERE user_uid = ?), 'System', ?)");
            $stmtN->execute([$userId, $msg]);
            echo json_encode(['status' => 'success', 'message' => $msg]);
            break;

        case 'ban_toggle':
            $stmt = $pdo->prepare("UPDATE users SET status = IF(status = 'Banned', 'Active', 'Banned') WHERE user_uid = ?");
            $stmt->execute([$userId]);
            echo json_encode(['status' => 'success', 'message' => 'User status toggled.']);
            break;

        case 'kyc_status':
            $status = $_POST['status'] ?? 'Unverified';
            $stmt = $pdo->prepare("UPDATE users SET kyc_verified = ? WHERE user_uid = ?");
            $stmt->execute([$status, $userId]);

            // Update KYC submissions status
            $stmtK = $pdo->prepare("UPDATE kyc_submissions SET status = ? WHERE user_id = (SELECT id FROM users WHERE user_uid = ?)");
            $stmtK->execute([
                ($status === 'Verified') ? 'Verified' : (($status === 'Rejected') ? 'Rejected' : 'Pending'),
                $userId
            ]);

            // Log notification
            $stmtN = $pdo->prepare("INSERT INTO notifications (user_id, type, message) VALUES ((SELECT id FROM users WHERE user_uid = ?), 'System', ?)");
            $stmtN->execute([$userId, "Your KYC identity review status has been set to: " . $status . "."]);
            echo json_encode(['status' => 'success', 'message' => 'KYC status updated.']);
            break;

        case 'send_notification':
            $msg = $_POST['message'] ?? '';
            if (empty($msg)) {
                echo json_encode(['status' => 'error', 'message' => 'Notification content cannot be empty.']);
                exit;
            }
            $stmtN = $pdo->prepare("INSERT INTO notifications (user_id, type, message) VALUES ((SELECT id FROM users WHERE user_uid = ?), 'Staff', ?)");
            $stmtN->execute([$userId, $msg]);
            echo json_encode(['status' => 'success', 'message' => 'Notification sent successfully.']);
            break;

        case 'send_broadcast':
            $msg = $_POST['message'] ?? '';
            $target = $_POST['target'] ?? 'all';
            if (empty($msg)) {
                echo json_encode(['status' => 'error', 'message' => 'Notification content cannot be empty.']);
                exit;
            }

            if ($target === 'all') {
                $stmtN = $pdo->prepare("INSERT INTO notifications (user_id, type, message) SELECT id, 'Broadcast', ? FROM users");
                $stmtN->execute([$msg]);
            } elseif ($target === 'active') {
                $stmtN = $pdo->prepare("INSERT INTO notifications (user_id, type, message) SELECT id, 'Broadcast', ? FROM users WHERE status = 'Active'");
                $stmtN->execute([$msg]);
            } elseif ($target === 'kyc_unverified') {
                $stmtN = $pdo->prepare("INSERT INTO notifications (user_id, type, message) SELECT id, 'Broadcast', ? FROM users WHERE kyc_verified = 'Unverified'");
                $stmtN->execute([$msg]);
            }
            echo json_encode(['status' => 'success', 'message' => 'Broadcast sent successfully.']);
            break;

        case 'create_account_officer':
            $first = $_POST['first_name'] ?? '';
            $last = $_POST['last_name'] ?? '';
            $email = $_POST['email'] ?? '';
            $password = $_POST['password'] ?? 'Pass123!';
            $referrer_acc = $_POST['referrer_account'] ?? '';

            if (empty($first) || empty($last) || empty($email)) {
                echo json_encode(['status' => 'error', 'message' => 'Required registration fields missing.']);
                exit;
            }

            $acc_num = rand(1000, 9999) . '-' . rand(1000, 9999);
            $new_id = strtolower($first) . rand(10, 99);

            $referrer_uid = null;
            $referrer_db_id = null;
            if (!empty($referrer_acc)) {
                $stmtRef = $pdo->prepare("SELECT id, user_uid FROM users WHERE account_number = ? LIMIT 1");
                $stmtRef->execute([$referrer_acc]);
                $ref_row = $stmtRef->fetch();
                if ($ref_row) {
                    $referrer_uid = $ref_row['user_uid'];
                    $referrer_db_id = $ref_row['id'];
                } else {
                    echo json_encode(['status' => 'error', 'message' => 'Specified referrer account number not found.']);
                    exit;
                }
            }

            $stmt = $pdo->prepare("INSERT INTO users (
                user_uid, first_name, last_name, username, email, password, mobile, 
                account_number, balance, status, profile_completed, email_verified, 
                mobile_verified, twofa_verified, kyc_verified, avatar, address, 
                city, state, zip, country, referrer_uid
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            
            $default_pw = password_hash($password, PASSWORD_BCRYPT);
            $stmt->execute([
                $new_id, $first, $last, $new_id, $email, $default_pw, '',
                $acc_num, 0.00, 'Active', 0, 1, 0, 0, 'Unverified',
                'https://images.unsplash.com/photo-1535713875002-d1d0cf377fde?q=80&w=128&auto=format&fit=crop',
                '', '', '', '', '', $referrer_uid
            ]);

            $new_db_id = $pdo->lastInsertId();

            // Log system notification
            $stmtN = $pdo->prepare("INSERT INTO notifications (user_id, type, message) VALUES (?, 'System', 'Account successfully created from Branch Staff Panel.')");
            $stmtN->execute([$new_db_id]);

            // Log in referrer's notification if linked
            if ($referrer_db_id) {
                $stmtRefN = $pdo->prepare("INSERT INTO notifications (user_id, type, message) VALUES (?, 'System', 'A referee registered via branch setup. Linked to your account.')");
                $stmtRefN->execute([$referrer_db_id]);
            }
            echo json_encode(['status' => 'success', 'message' => 'Account successfully created.']);
            break;
        case 'simulate_login':
            if (!isset($_SESSION['staff_id'])) {
                echo json_encode(['status' => 'error', 'message' => 'Unauthorized action. Only staff can simulate customer sessions.']);
                exit;
            }
            $stmt = $pdo->prepare("SELECT id, first_name, last_name FROM users WHERE user_uid = ?");
            $stmt->execute([$userId]);
            $target_user = $stmt->fetch();
            if (!$target_user) {
                echo json_encode(['status' => 'error', 'message' => 'Target customer account not found.']);
                exit;
            }
            $_SESSION['user_id'] = $target_user['id'];
            $_SESSION['simulating_staff_id'] = $_SESSION['staff_id'];
            $_SESSION['is_user_simulation'] = true;
            echo json_encode(['status' => 'success', 'message' => 'Simulation session active. Redirecting...']);
            break;

        default:
            echo json_encode(['status' => 'error', 'message' => 'Invalid action.']);
            break;
    }
} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
}
exit;
