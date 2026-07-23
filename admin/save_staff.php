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
        case 'add_staff':
            $name = trim($_POST['name'] ?? '');
            $username = trim($_POST['username'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $password = $_POST['password'] ?? '';
            $role_id = intval($_POST['role_id'] ?? 0);
            $branch = trim($_POST['branch'] ?? '');

            if (empty($name) || empty($username) || empty($email) || empty($password) || empty($role_id)) {
                echo json_encode(['status' => 'error', 'message' => 'All fields except branch are required.']);
                exit;
            }

            // Check if username or email already exists
            $stmt = $pdo->prepare("SELECT id FROM staff WHERE username = ? OR email = ?");
            $stmt->execute([$username, $email]);
            if ($stmt->fetch()) {
                echo json_encode(['status' => 'error', 'message' => 'Username or Email is already registered.']);
                exit;
            }

            // Hash password
            $hashed_password = password_hash($password, PASSWORD_BCRYPT);

            // Insert staff
            $stmt = $pdo->prepare("INSERT INTO staff (name, username, email, password, role_id, branch, status) VALUES (?, ?, ?, ?, ?, ?, 'Active')");
            $stmt->execute([$name, $username, $email, $hashed_password, $role_id, $branch]);

            echo json_encode(['status' => 'success', 'message' => 'Staff member created successfully.']);
            break;

        case 'edit_staff':
            $staff_id = intval($_POST['staff_id'] ?? 0);
            $name = trim($_POST['name'] ?? '');
            $username = trim($_POST['username'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $role_id = intval($_POST['role_id'] ?? 0);
            $branch = trim($_POST['branch'] ?? '');
            $status = trim($_POST['status'] ?? 'Active');
            $password = $_POST['password'] ?? '';

            if (empty($staff_id) || empty($name) || empty($username) || empty($email) || empty($role_id)) {
                echo json_encode(['status' => 'error', 'message' => 'All fields except branch and password are required.']);
                exit;
            }

            // Check if username or email is already taken by another user
            $stmt = $pdo->prepare("SELECT id FROM staff WHERE (username = ? OR email = ?) AND id != ?");
            $stmt->execute([$username, $email, $staff_id]);
            if ($stmt->fetch()) {
                echo json_encode(['status' => 'error', 'message' => 'Username or Email is already taken.']);
                exit;
            }

            if (!empty($password)) {
                $hashed_password = password_hash($password, PASSWORD_BCRYPT);
                $stmt = $pdo->prepare("UPDATE staff SET name = ?, username = ?, email = ?, password = ?, role_id = ?, branch = ?, status = ? WHERE id = ?");
                $stmt->execute([$name, $username, $email, $hashed_password, $role_id, $branch, $status, $staff_id]);
            } else {
                $stmt = $pdo->prepare("UPDATE staff SET name = ?, username = ?, email = ?, role_id = ?, branch = ?, status = ? WHERE id = ?");
                $stmt->execute([$name, $username, $email, $role_id, $branch, $status, $staff_id]);
            }

            echo json_encode(['status' => 'success', 'message' => 'Staff profile updated successfully.']);
            break;

        case 'toggle_staff_status':
            $staff_id = intval($_POST['staff_id'] ?? 0);
            $status = trim($_POST['status'] ?? '');

            if (empty($staff_id) || !in_array($status, ['Active', 'Suspended'])) {
                echo json_encode(['status' => 'error', 'message' => 'Invalid staff status parameters.']);
                exit;
            }

            $stmt = $pdo->prepare("UPDATE staff SET status = ? WHERE id = ?");
            $stmt->execute([$status, $staff_id]);

            echo json_encode([
                'status' => 'success',
                'message' => 'Staff status updated to ' . $status . '.',
                'new_status' => $status
            ]);
            break;

        case 'login_as_staff':
            $staff_id = intval($_POST['staff_id'] ?? 0);
            if (empty($staff_id)) {
                echo json_encode(['status' => 'error', 'message' => 'Staff ID is required.']);
                exit;
            }

            // Retrieve staff member info along with role
            $stmt = $pdo->prepare("SELECT s.*, r.name as role_name, r.permissions FROM staff s JOIN roles r ON s.role_id = r.id WHERE s.id = ?");
            $stmt->execute([$staff_id]);
            $staff = $stmt->fetch();

            if (!$staff) {
                echo json_encode(['status' => 'error', 'message' => 'Staff member not found.']);
                exit;
            }

            if ($staff['status'] === 'Suspended') {
                echo json_encode(['status' => 'error', 'message' => 'Cannot simulate login for a suspended staff member.']);
                exit;
            }

            // Log simulation session
            $_SESSION['simulated_staff'] = [
                'id' => $staff['id'],
                'name' => $staff['name'],
                'username' => $staff['username'],
                'email' => $staff['email'],
                'role_name' => $staff['role_name'],
                'branch' => $staff['branch'],
                'permissions' => json_decode($staff['permissions'], true)
            ];

            echo json_encode([
                'status' => 'success',
                'message' => 'Simulation active. Logged in as ' . $staff['name'] . '.',
                'redirect' => '../dashboard/index.php'
            ]);
            break;

        case 'exit_simulation':
            unset($_SESSION['simulated_staff']);
            echo json_encode(['status' => 'success', 'message' => 'Exited simulation mode.']);
            break;

        case 'add_role':
            $name = trim($_POST['name'] ?? '');
            $clearance_level = intval($_POST['clearance_level'] ?? 1);

            if (empty($name)) {
                echo json_encode(['status' => 'error', 'message' => 'Role name designation is required.']);
                exit;
            }

            // Check if role name already exists
            $stmt = $pdo->prepare("SELECT id FROM roles WHERE name = ?");
            $stmt->execute([$name]);
            if ($stmt->fetch()) {
                echo json_encode(['status' => 'error', 'message' => 'Role designation already exists.']);
                exit;
            }

            // Insert new role
            $default_permissions = json_encode([]);
            $stmt = $pdo->prepare("INSERT INTO roles (name, permissions, clearance_level) VALUES (?, ?, ?)");
            $stmt->execute([$name, $default_permissions, $clearance_level]);

            echo json_encode([
                'status' => 'success',
                'message' => 'Role tier created successfully. Define permissions matrix next.'
            ]);
            break;

        case 'save_role_permissions':
            $role_id = intval($_POST['role_id'] ?? 0);
            $permissions = $_POST['permissions'] ?? [];

            if (empty($role_id)) {
                echo json_encode(['status' => 'error', 'message' => 'Role identifier is required.']);
                exit;
            }

            // Encode permissions as JSON array
            $permissions_json = json_encode(array_values($permissions));

            $stmt = $pdo->prepare("UPDATE roles SET permissions = ? WHERE id = ?");
            $stmt->execute([$permissions_json, $role_id]);

            echo json_encode(['status' => 'success', 'message' => 'Role permissions matrix synchronized.']);
            break;

        default:
            echo json_encode(['status' => 'error', 'message' => 'Unsupported action requested.']);
            break;
    }
} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
}
exit;
