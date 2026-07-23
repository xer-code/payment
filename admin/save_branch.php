<?php
require_once '../includes/admin_auth_check.php';
header('Content-Type: application/json');

if (session_status() === PHP_SESSION_NONE) {
    
}

// Include DB connection


if (!isset($pdo) || $pdo === null) {
    echo json_encode(['status' => 'error', 'message' => 'Database connection is offline.']);
    exit;
}

$action = isset($_POST['action']) ? $_POST['action'] : '';

if (empty($action)) {
    echo json_encode(['status' => 'error', 'message' => 'Action parameter is missing.']);
    exit;
}

try {
    switch ($action) {
        case 'add_branch':
            $name = trim($_POST['name'] ?? '');
            $code = trim($_POST['code'] ?? '');
            $routing_number = trim($_POST['routing_number'] ?? '');
            $swift_code = trim($_POST['swift_code'] ?? '');
            $phone = trim($_POST['phone'] ?? '');
            $mobile = trim($_POST['mobile'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $fax = trim($_POST['fax'] ?? '');
            $address = trim($_POST['address'] ?? '');
            $map_location = trim($_POST['map_location'] ?? '');
            $status = trim($_POST['status'] ?? 'Enabled');

            if (empty($name) || empty($code) || empty($address)) {
                echo json_encode(['status' => 'error', 'message' => 'Branch Name, Code, and Address are required.']);
                exit;
            }

            // Check if code already exists
            $stmt = $pdo->prepare("SELECT id FROM branches WHERE code = ?");
            $stmt->execute([$code]);
            if ($stmt->fetch()) {
                echo json_encode(['status' => 'error', 'message' => 'Branch Code is already registered.']);
                exit;
            }

            $stmt = $pdo->prepare("INSERT INTO branches (name, code, routing_number, swift_code, phone, mobile, email, fax, address, map_location, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$name, $code, $routing_number, $swift_code, $phone, $mobile, $email, $fax, $address, $map_location, $status]);

            echo json_encode(['status' => 'success', 'message' => 'Branch office created successfully.']);
            break;

        case 'edit_branch':
            $branch_id = intval($_POST['branch_id'] ?? 0);
            $name = trim($_POST['name'] ?? '');
            $code = trim($_POST['code'] ?? '');
            $routing_number = trim($_POST['routing_number'] ?? '');
            $swift_code = trim($_POST['swift_code'] ?? '');
            $phone = trim($_POST['phone'] ?? '');
            $mobile = trim($_POST['mobile'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $fax = trim($_POST['fax'] ?? '');
            $address = trim($_POST['address'] ?? '');
            $map_location = trim($_POST['map_location'] ?? '');
            $status = trim($_POST['status'] ?? 'Enabled');

            if (empty($branch_id) || empty($name) || empty($code) || empty($address)) {
                echo json_encode(['status' => 'error', 'message' => 'Branch ID, Name, Code, and Address are required.']);
                exit;
            }

            // Check if code taken by another branch
            $stmt = $pdo->prepare("SELECT id FROM branches WHERE code = ? AND id != ?");
            $stmt->execute([$code, $branch_id]);
            if ($stmt->fetch()) {
                echo json_encode(['status' => 'error', 'message' => 'Branch Code is already assigned to another branch.']);
                exit;
            }

            $stmt = $pdo->prepare("UPDATE branches SET name = ?, code = ?, routing_number = ?, swift_code = ?, phone = ?, mobile = ?, email = ?, fax = ?, address = ?, map_location = ?, status = ? WHERE id = ?");
            $stmt->execute([$name, $code, $routing_number, $swift_code, $phone, $mobile, $email, $fax, $address, $map_location, $status, $branch_id]);

            echo json_encode(['status' => 'success', 'message' => 'Branch details updated successfully.']);
            break;

        case 'toggle_branch_status':
            $branch_id = intval($_POST['branch_id'] ?? 0);
            $status = trim($_POST['status'] ?? '');

            if (empty($branch_id) || !in_array($status, ['Enabled', 'Disabled'])) {
                echo json_encode(['status' => 'error', 'message' => 'Invalid branch status parameter.']);
                exit;
            }

            $stmt = $pdo->prepare("UPDATE branches SET status = ? WHERE id = ?");
            $stmt->execute([$status, $branch_id]);

            echo json_encode([
                'status' => 'success',
                'message' => 'Branch status set to ' . $status . '.',
                'new_status' => $status
            ]);
            break;

        case 'add_branch_staff':
            $name = trim($_POST['name'] ?? '');
            $mobile = trim($_POST['mobile'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $password = $_POST['password'] ?? '';
            $designation = trim($_POST['designation'] ?? '');
            $address = trim($_POST['address'] ?? '');
            $branches_posted = $_POST['branches'] ?? []; // Array of branch IDs

            if (empty($name) || empty($mobile) || empty($email) || empty($password) || empty($designation) || empty($address)) {
                echo json_encode(['status' => 'error', 'message' => 'Name, Mobile, Email, Password, Designation, and Address are required.']);
                exit;
            }

            // Check if email already registered
            $stmt = $pdo->prepare("SELECT id FROM branch_staff WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                echo json_encode(['status' => 'error', 'message' => 'Email address is already registered.']);
                exit;
            }

            // Apply constraints:
            // Account Officer can only be assigned to ONE branch
            if ($designation === 'Account Officer' && count($branches_posted) !== 1) {
                echo json_encode(['status' => 'error', 'message' => 'An Account Officer must be assigned to exactly ONE branch.']);
                exit;
            }

            // Branch Manager must be assigned to AT LEAST ONE branch
            if ($designation === 'Branch Manager' && count($branches_posted) === 0) {
                echo json_encode(['status' => 'error', 'message' => 'A Branch Manager must be assigned to at least ONE branch.']);
                exit;
            }

            // Handle optional Resume/CV upload
            $resume_path = null;
            if (isset($_FILES['resume']) && $_FILES['resume']['error'] === UPLOAD_ERR_OK) {
                $fileTmpPath = $_FILES['resume']['tmp_name'];
                $fileName = $_FILES['resume']['name'];
                $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

                $allowedExtensions = ['pdf', 'doc', 'docx', 'txt', 'rtf'];
                if (in_array($fileExtension, $allowedExtensions)) {
                    $uploadDir = '../assets/uploads/resumes/';
                    if (!is_dir($uploadDir)) {
                        mkdir($uploadDir, 0755, true);
                    }
                    $newFileName = md5(time() . $fileName) . '.' . $fileExtension;
                    $dest_path = $uploadDir . $newFileName;

                    if (move_uploaded_file($fileTmpPath, $dest_path)) {
                        $resume_path = 'assets/uploads/resumes/' . $newFileName;
                    }
                } else {
                    echo json_encode(['status' => 'error', 'message' => 'Invalid CV extension. Allowed: PDF, DOC, DOCX, TXT, RTF.']);
                    exit;
                }
            }

            $hashed_password = password_hash($password, PASSWORD_BCRYPT);

            $stmt = $pdo->prepare("INSERT INTO branch_staff (name, mobile, email, password, resume_path, designation, address, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'Active')");
            $stmt->execute([$name, $mobile, $email, $hashed_password, $resume_path, $designation, $address]);
            $staff_id = $pdo->lastInsertId();

            // Insert assignments
            foreach ($branches_posted as $branch_id) {
                $stmtA = $pdo->prepare("INSERT INTO branch_staff_assignments (staff_id, branch_id) VALUES (?, ?)");
                $stmtA->execute([$staff_id, intval($branch_id)]);
            }

            echo json_encode(['status' => 'success', 'message' => 'Branch staff member created successfully.']);
            break;

        case 'edit_branch_staff':
            $staff_id = intval($_POST['staff_id'] ?? 0);
            $name = trim($_POST['name'] ?? '');
            $mobile = trim($_POST['mobile'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $password = $_POST['password'] ?? '';
            $designation = trim($_POST['designation'] ?? '');
            $address = trim($_POST['address'] ?? '');
            $status = trim($_POST['status'] ?? 'Active');
            $branches_posted = $_POST['branches'] ?? [];

            if (empty($staff_id) || empty($name) || empty($mobile) || empty($email) || empty($designation) || empty($address)) {
                echo json_encode(['status' => 'error', 'message' => 'All fields except password and resume are required.']);
                exit;
            }

            // Check if email taken by another staff member
            $stmt = $pdo->prepare("SELECT id FROM branch_staff WHERE email = ? AND id != ?");
            $stmt->execute([$email, $staff_id]);
            if ($stmt->fetch()) {
                echo json_encode(['status' => 'error', 'message' => 'Email is already assigned to another staff member.']);
                exit;
            }

            // Apply constraints:
            if ($designation === 'Account Officer' && count($branches_posted) !== 1) {
                echo json_encode(['status' => 'error', 'message' => 'An Account Officer must be assigned to exactly ONE branch.']);
                exit;
            }
            if ($designation === 'Branch Manager' && count($branches_posted) === 0) {
                echo json_encode(['status' => 'error', 'message' => 'A Branch Manager must be assigned to at least ONE branch.']);
                exit;
            }

            // Get current staff to keep resume if no new one uploaded
            $stmt = $pdo->prepare("SELECT resume_path FROM branch_staff WHERE id = ?");
            $stmt->execute([$staff_id]);
            $current_staff = $stmt->fetch();
            $resume_path = $current_staff['resume_path'] ?? null;

            // Handle optional Resume/CV upload
            if (isset($_FILES['resume']) && $_FILES['resume']['error'] === UPLOAD_ERR_OK) {
                $fileTmpPath = $_FILES['resume']['tmp_name'];
                $fileName = $_FILES['resume']['name'];
                $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

                $allowedExtensions = ['pdf', 'doc', 'docx', 'txt', 'rtf'];
                if (in_array($fileExtension, $allowedExtensions)) {
                    $uploadDir = '../assets/uploads/resumes/';
                    if (!is_dir($uploadDir)) {
                        mkdir($uploadDir, 0755, true);
                    }
                    $newFileName = md5(time() . $fileName) . '.' . $fileExtension;
                    $dest_path = $uploadDir . $newFileName;

                    if (move_uploaded_file($fileTmpPath, $dest_path)) {
                        // Delete old resume file if exists
                        if ($resume_path && file_exists('../' . $resume_path)) {
                            @unlink('../' . $resume_path);
                        }
                        $resume_path = 'assets/uploads/resumes/' . $newFileName;
                    }
                } else {
                    echo json_encode(['status' => 'error', 'message' => 'Invalid CV extension. Allowed: PDF, DOC, DOCX, TXT, RTF.']);
                    exit;
                }
            }

            if (!empty($password)) {
                $hashed_password = password_hash($password, PASSWORD_BCRYPT);
                $stmt = $pdo->prepare("UPDATE branch_staff SET name = ?, mobile = ?, email = ?, password = ?, resume_path = ?, designation = ?, address = ?, status = ? WHERE id = ?");
                $stmt->execute([$name, $mobile, $email, $hashed_password, $resume_path, $designation, $address, $status, $staff_id]);
            } else {
                $stmt = $pdo->prepare("UPDATE branch_staff SET name = ?, mobile = ?, email = ?, resume_path = ?, designation = ?, address = ?, status = ? WHERE id = ?");
                $stmt->execute([$name, $mobile, $email, $resume_path, $designation, $address, $status, $staff_id]);
            }

            // Sync assignments
            $stmt = $pdo->prepare("DELETE FROM branch_staff_assignments WHERE staff_id = ?");
            $stmt->execute([$staff_id]);

            foreach ($branches_posted as $branch_id) {
                $stmtA = $pdo->prepare("INSERT INTO branch_staff_assignments (staff_id, branch_id) VALUES (?, ?)");
                $stmtA->execute([$staff_id, intval($branch_id)]);
            }

            echo json_encode(['status' => 'success', 'message' => 'Branch staff profile updated successfully.']);
            break;

        case 'toggle_branch_staff_status':
            $staff_id = intval($_POST['staff_id'] ?? 0);
            $status = trim($_POST['status'] ?? '');

            if (empty($staff_id) || !in_array($status, ['Active', 'Banned'])) {
                echo json_encode(['status' => 'error', 'message' => 'Invalid staff status parameter.']);
                exit;
            }

            $stmt = $pdo->prepare("UPDATE branch_staff SET status = ? WHERE id = ?");
            $stmt->execute([$status, $staff_id]);

            echo json_encode([
                'status' => 'success',
                'message' => 'Branch staff status set to ' . $status . '.',
                'new_status' => $status
            ]);
            break;

        case 'login_as_branch_staff':
            $staff_id = intval($_POST['staff_id'] ?? 0);
            if (empty($staff_id)) {
                echo json_encode(['status' => 'error', 'message' => 'Branch Staff ID is required.']);
                exit;
            }

            $stmt = $pdo->prepare("SELECT * FROM branch_staff WHERE id = ?");
            $stmt->execute([$staff_id]);
            $staff = $stmt->fetch();

            if (!$staff) {
                echo json_encode(['status' => 'error', 'message' => 'Branch staff member not found.']);
                exit;
            }

            if ($staff['status'] === 'Banned') {
                echo json_encode(['status' => 'error', 'message' => 'Cannot simulate login for a banned branch staff member.']);
                exit;
            }

            $_SESSION['simulated_branch_staff'] = [
                'id' => $staff['id'],
                'name' => $staff['name'],
                'email' => $staff['email'],
                'designation' => $staff['designation']
            ];

            echo json_encode([
                'status' => 'success',
                'message' => 'Simulation active. Logged in as ' . $staff['name'] . ' (' . $staff['designation'] . ').',
                'redirect' => '../dashboard/index.php'
            ]);
            break;

        case 'exit_branch_simulation':
            unset($_SESSION['simulated_branch_staff']);
            echo json_encode(['status' => 'success', 'message' => 'Exited simulation mode.']);
            break;

        default:
            echo json_encode(['status' => 'error', 'message' => 'Unsupported action requested.']);
            break;
    }
} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
}
exit;
