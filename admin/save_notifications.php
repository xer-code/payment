<?php
require_once '../includes/admin_auth_check.php';
/**
 * save_notifications.php — AJAX Controller for Notification Settings & Templates
 */
header('Content-Type: application/json');



function resp($ok, $msg, $data = []) {
    echo json_encode(array_merge(['success' => $ok, 'message' => $msg], $data));
    exit;
}

$action = $_POST['action'] ?? $_GET['action'] ?? '';

if (!$action) {
    resp(false, 'No action specified.');
}

// Helper to save setting
function saveSetting($pdo, $key, $value) {
    $stmt = $pdo->prepare("INSERT INTO settings (category, setting_key, setting_value) VALUES ('notifications', ?, ?) ON DUPLICATE KEY UPDATE setting_value = ?");
    $stmt->execute([$key, $value, $value]);
}

// ── 1. Save Global Email Template ────────────────────────────────
if ($action === 'save_global_template') {
    $from_name  = trim($_POST['mail_from_name'] ?? '');
    $from_email = trim($_POST['mail_from_email'] ?? '');
    $body       = trim($_POST['mail_global_template'] ?? '');

    if (!$from_name || !$from_email) {
        resp(false, 'Sender Name and Sender Email are required.');
    }
    if (!filter_var($from_email, FILTER_VALIDATE_EMAIL)) {
        resp(false, 'Please provide a valid sender email address.');
    }

    try {
        saveSetting($pdo, 'mail_from_name', $from_name);
        saveSetting($pdo, 'mail_from_email', $from_email);
        saveSetting($pdo, 'mail_global_template', $body);
        resp(true, 'Global email template settings saved successfully.');
    } catch (Exception $e) {
        resp(false, 'Failed to save settings: ' . $e->getMessage());
    }
}

// ── 2. Save Email Delivery Setting ──────────────────────────────
if ($action === 'save_email_setting') {
    $driver = $_POST['mail_driver'] ?? 'php_mail';
    $valid_drivers = ['php_mail', 'smtp', 'sendgrid', 'mailjet'];
    if (!in_array($driver, $valid_drivers)) {
        resp(false, 'Invalid email driver selected.');
    }

    try {
        saveSetting($pdo, 'mail_driver', $driver);

        if ($driver === 'smtp') {
            saveSetting($pdo, 'smtp_host', trim($_POST['smtp_host'] ?? ''));
            saveSetting($pdo, 'smtp_port', trim($_POST['smtp_port'] ?? ''));
            saveSetting($pdo, 'smtp_username', trim($_POST['smtp_username'] ?? ''));
            if (!empty($_POST['smtp_password'])) {
                saveSetting($pdo, 'smtp_password', trim($_POST['smtp_password']));
            }
            saveSetting($pdo, 'smtp_encryption', $_POST['smtp_encryption'] ?? 'tls');
        } elseif ($driver === 'sendgrid') {
            if (!empty($_POST['sendgrid_api_key'])) {
                saveSetting($pdo, 'sendgrid_api_key', trim($_POST['sendgrid_api_key']));
            }
        } elseif ($driver === 'mailjet') {
            saveSetting($pdo, 'mailjet_api_key', trim($_POST['mailjet_api_key'] ?? ''));
            if (!empty($_POST['mailjet_api_secret'])) {
                saveSetting($pdo, 'mailjet_api_secret', trim($_POST['mailjet_api_secret']));
            }
        }

        resp(true, 'Email delivery settings updated successfully.');
    } catch (Exception $e) {
        resp(false, 'Failed to save delivery settings: ' . $e->getMessage());
    }
}

// ── 3. Save Notification Template ────────────────────────────────
if ($action === 'save_notification_template') {
    $id           = intval($_POST['id'] ?? 0);
    $subject      = trim($_POST['subject'] ?? '');
    $email_body   = trim($_POST['email_body'] ?? '');
    $sms_body     = trim($_POST['sms_body'] ?? '');
    $push_message = trim($_POST['push_message'] ?? '');

    $email_status = $_POST['email_status'] ?? 'Active';
    $sms_status   = $_POST['sms_status'] ?? 'Active';
    $push_status  = $_POST['push_status'] ?? 'Active';

    if (!$id) {
        resp(false, 'Invalid notification template ID.');
    }
    if (!$subject) {
        resp(false, 'Email Subject is required.');
    }
    if (!$email_body) {
        resp(false, 'Email template body is required.');
    }

    try {
        $stmt = $pdo->prepare("UPDATE notification_templates SET 
            subject = ?, 
            email_body = ?, 
            sms_body = ?, 
            push_message = ?, 
            email_status = ?, 
            sms_status = ?, 
            push_status = ? 
            WHERE id = ?");
        $stmt->execute([
            $subject, 
            $email_body, 
            $sms_body, 
            $push_message, 
            $email_status, 
            $sms_status, 
            $push_status, 
            $id
        ]);
        resp(true, 'Notification template updated successfully.');
    } catch (Exception $e) {
        resp(false, 'Failed to update template: ' . $e->getMessage());
    }
}

// ── 4. Get Notification Template details (for AJAX) ─────────────
if ($action === 'get_template') {
    $id = intval($_GET['id'] ?? 0);
    if (!$id) {
        resp(false, 'Invalid template ID.');
    }

    try {
        $stmt = $pdo->prepare("SELECT * FROM notification_templates WHERE id = ?");
        $stmt->execute([$id]);
        $template = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$template) {
            resp(false, 'Template not found.');
        }

        // Parse shortcodes JSON
        $template['shortcodes'] = json_decode($template['shortcodes'] ?? '[]', true);

        resp(true, 'ok', ['template' => $template]);
    } catch (Exception $e) {
        resp(false, 'Database error: ' . $e->getMessage());
    }
}

resp(false, 'Unknown action requested.');
