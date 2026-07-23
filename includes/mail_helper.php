<?php
/**
 * mail_helper.php
 * central utility for sending system email notifications.
 * supports php_mail, smtp (socket implementation), sendgrid, and mailjet drivers.
 */

require_once __DIR__ . '/db_connect.php';

/**
 * helper to load notification configurations
 */
if (!function_exists('getMailSetting')) {
    function getMailSetting($pdo, $key, $default = '') {
        try {
            $stmt = $pdo->prepare("SELECT setting_value FROM settings WHERE category = 'notifications' AND setting_key = ?");
            $stmt->execute([$key]);
            return $stmt->fetchColumn() ?: $default;
        } catch (Exception $e) {
            return $default;
        }
    }
}

/**
 * unified mail sender
 * 
 * @param string $to recipient email address
 * @param string $subject email subject
 * @param string $messageBody main html content or text content
 * @param string $userName recipient name for templates
 * @return bool true on success, false on failure
 */
function sendSystemEmail($to, $subject, $messageBody, $userName = 'User') {
    global $pdo;

    if (!isset($pdo) || $pdo === null) {
        error_log("Email dispatch failed: Database connection is unavailable.");
        return false;
    }

    // 1. Fetch mail configurations
    $from_name       = getMailSetting($pdo, 'mail_from_name', 'ApexBank Operations');
    $from_email      = getMailSetting($pdo, 'mail_from_email', 'no-reply@apexbank.com');
    $global_template = getMailSetting($pdo, 'mail_global_template', '');
    $mail_driver     = getMailSetting($pdo, 'mail_driver', 'php_mail');

    // 2. Wrap message inside global wrapper template
    if (!empty($global_template)) {
        $wrapped_body = str_replace(
            ['{{message}}', '{{user_name}}', '{{site_title}}'],
            [$messageBody, htmlspecialchars($userName), 'ApexBank'],
            $global_template
        );
    } else {
        $wrapped_body = $messageBody;
    }

    // Always write to local log file for development debugging
    $log_dir = __DIR__ . '/../scratch';
    if (is_dir($log_dir)) {
        $log_file = $log_dir . '/mail.log';
        $log_entry = "[" . date('Y-m-d H:i:s') . "] TO: $to | SUBJECT: $subject\nBODY:\n$wrapped_body\n----------------------------------------\n";
        @file_put_contents($log_file, $log_entry, FILE_APPEND);
    }

    // 3. Dispatch using configured driver
    switch ($mail_driver) {
        case 'smtp':
            $host = getMailSetting($pdo, 'smtp_host', 'smtp.mailtrap.io');
            $port = intval(getMailSetting($pdo, 'smtp_port', '2525'));
            $username = getMailSetting($pdo, 'smtp_username', '');
            $password = getMailSetting($pdo, 'smtp_password', '');
            $encryption = getMailSetting($pdo, 'smtp_encryption', 'tls');
            return sendSmtpMail($host, $port, $username, $password, $encryption, $from_email, $from_name, $to, $subject, $wrapped_body);

        case 'sendgrid':
            $api_key = getMailSetting($pdo, 'sendgrid_api_key', '');
            return sendSendGridMail($api_key, $from_email, $from_name, $to, $subject, $wrapped_body);

        case 'mailjet':
            $api_key = getMailSetting($pdo, 'mailjet_api_key', '');
            $api_secret = getMailSetting($pdo, 'mailjet_api_secret', '');
            return sendMailjetMail($api_key, $api_secret, $from_email, $from_name, $to, $subject, $wrapped_body);

        case 'php_mail':
        default:
            $headers = "MIME-Version: 1.0\r\n";
            $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
            $headers .= "From: " . mb_encode_mimeheader($from_name) . " <" . $from_email . ">\r\n";
            $headers .= "Reply-To: " . $from_email . "\r\n";
            $headers .= "X-Mailer: PHP/" . phpversion();
            $sent = @mail($to, $subject, $wrapped_body, $headers);
            if (!$sent && isset($_SERVER['SERVER_NAME']) && ($_SERVER['SERVER_NAME'] === 'localhost' || $_SERVER['SERVER_NAME'] === '127.0.0.1')) {
                return true;
            }
            return $sent;
    }
}

/**
 * pure PHP socket-based SMTP client
 */
function sendSmtpMail($host, $port, $username, $password, $encryption, $from_email, $from_name, $to, $subject, $body) {
    $timeout = 10;
    $socket_host = $host;
    
    if (strtolower($encryption) === 'ssl') {
        $socket_host = 'ssl://' . $host;
    }

    $socket = @fsockopen($socket_host, $port, $errno, $errstr, $timeout);
    if (!$socket) {
        error_log("SMTP connection failed to $socket_host:$port: $errstr ($errno)");
        return false;
    }

    // Read greeting response
    $greeting = fgets($socket, 512);

    $smtpCmd = function($cmd, $expected_code) use ($socket) {
        fputs($socket, $cmd . "\r\n");
        $resp = '';
        while ($str = fgets($socket, 512)) {
            $resp .= $str;
            if (substr($str, 3, 1) === ' ') {
                break;
            }
        }
        $code = intval(substr($resp, 0, 3));
        if ($code !== $expected_code) {
            error_log("SMTP error for '$cmd': $resp");
            return false;
        }
        return true;
    };

    $helo_host = isset($_SERVER['SERVER_NAME']) && !empty($_SERVER['SERVER_NAME']) ? $_SERVER['SERVER_NAME'] : 'localhost';

    if (!$smtpCmd("EHLO " . $helo_host, 250)) {
        if (!$smtpCmd("HELO " . $helo_host, 250)) {
            fclose($socket);
            return false;
        }
    }

    // STARTTLS Upgrade
    if (strtolower($encryption) === 'tls') {
        if (!$smtpCmd("STARTTLS", 220)) {
            fclose($socket);
            return false;
        }
        if (!stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
            error_log("SMTP TLS handshake failed.");
            fclose($socket);
            return false;
        }
        if (!$smtpCmd("EHLO " . $helo_host, 250)) {
            fclose($socket);
            return false;
        }
    }

    // Authenticate
    if (!empty($username) && !empty($password)) {
        if (!$smtpCmd("AUTH LOGIN", 334)) {
            fclose($socket);
            return false;
        }
        if (!$smtpCmd(base64_encode($username), 334)) {
            fclose($socket);
            return false;
        }
        if (!$smtpCmd(base64_encode($password), 235)) {
            fclose($socket);
            return false;
        }
    }

    // Mail Flow
    if (!$smtpCmd("MAIL FROM:<$from_email>", 250)) {
        fclose($socket);
        return false;
    }
    if (!$smtpCmd("RCPT TO:<$to>", 250)) {
        fclose($socket);
        return false;
    }
    if (!$smtpCmd("DATA", 354)) {
        fclose($socket);
        return false;
    }

    // Build Headers
    $headers = "MIME-Version: 1.0\r\n";
    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
    $headers .= "From: " . mb_encode_mimeheader($from_name) . " <" . $from_email . ">\r\n";
    $headers .= "To: <" . $to . ">\r\n";
    $headers .= "Subject: " . mb_encode_mimeheader($subject) . "\r\n";
    $headers .= "Date: " . date('r') . "\r\n";
    $headers .= "Message-ID: <" . md5(uniqid(microtime(), true)) . "@" . $helo_host . ">\r\n";
    $headers .= "\r\n";

    // dot normalization
    $normalized_body = str_replace("\r\n", "\n", $body);
    $normalized_body = str_replace("\r", "\n", $normalized_body);
    $normalized_body = str_replace("\n", "\r\n", $normalized_body);
    $normalized_body = str_replace("\r\n.", "\r\n..", $normalized_body);

    fputs($socket, $headers . $normalized_body . "\r\n.\r\n");
    $data_resp = fgets($socket, 512);
    $data_code = intval(substr($data_resp, 0, 3));
    
    if ($data_code !== 250) {
        error_log("SMTP message transmission failed: $data_resp");
        fclose($socket);
        return false;
    }

    fputs($socket, "QUIT\r\n");
    fclose($socket);
    return true;
}

/**
 * SendGrid Web API Sender
 */
function sendSendGridMail($api_key, $from_email, $from_name, $to, $subject, $body) {
    if (empty($api_key)) {
        error_log("SendGrid dispatch failed: API Key is missing.");
        return false;
    }
    $url = 'https://api.sendgrid.com/v3/mail/send';
    $data = [
        'personalizations' => [
            [
                'to' => [['email' => $to]]
            ]
        ],
        'from' => [
            'email' => $from_email,
            'name' => $from_name
        ],
        'subject' => $subject,
        'content' => [
            [
                'type' => 'text/html',
                'value' => $body
            ]
        ]
    ];

    $options = [
        'http' => [
            'header'  => "Content-Type: application/json\r\n" .
                         "Authorization: Bearer " . $api_key . "\r\n",
            'method'  => 'POST',
            'content' => json_encode($data),
            'ignore_errors' => true
        ]
    ];

    $context  = stream_context_create($options);
    $result = @file_get_contents($url, false, $context);
    
    if ($result === false) {
        error_log("SendGrid HTTP request failed.");
        return false;
    }

    if (isset($http_response_header)) {
        list($version, $status_code, $msg) = explode(' ', $http_response_header[0], 3);
        if (intval($status_code) >= 200 && intval($status_code) < 300) {
            return true;
        }
        error_log("SendGrid API error ($status_code): " . $result);
    }
    return false;
}

/**
 * Mailjet Web API Sender
 */
function sendMailjetMail($api_key, $api_secret, $from_email, $from_name, $to, $subject, $body) {
    if (empty($api_key) || empty($api_secret)) {
        error_log("Mailjet dispatch failed: Credentials are missing.");
        return false;
    }
    $url = 'https://api.mailjet.com/v3.1/send';
    $data = [
        'Messages' => [
            [
                'From' => [
                    'Email' => $from_email,
                    'Name' => $from_name
                ],
                'To' => [
                    [
                        'Email' => $to,
                        'Name' => 'User'
                    ]
                ],
                'Subject' => $subject,
                'HTMLPart' => $body
            ]
        ]
    ];

    $auth = base64_encode($api_key . ':' . $api_secret);
    $options = [
        'http' => [
            'header'  => "Content-Type: application/json\r\n" .
                         "Authorization: Basic " . $auth . "\r\n",
            'method'  => 'POST',
            'content' => json_encode($data),
            'ignore_errors' => true
        ]
    ];

    $context  = stream_context_create($options);
    $result = @file_get_contents($url, false, $context);
    
    if ($result === false) {
        error_log("Mailjet HTTP request failed.");
        return false;
    }

    if (isset($http_response_header)) {
        list($version, $status_code, $msg) = explode(' ', $http_response_header[0], 3);
        if (intval($status_code) >= 200 && intval($status_code) < 300) {
            return true;
        }
        error_log("Mailjet API error ($status_code): " . $result);
    }
    return false;
}
