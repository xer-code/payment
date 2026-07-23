<?php
// Automatic Database Setup & Data Import Seeder

$db_host = 'localhost';
$db_user = 'root';
$db_pass = '';
$db_name = 'apexbank';

try {
    // 1. Connect to MySQL service
    $pdo = new PDO("mysql:host=$db_host;charset=utf8mb4", $db_user, $db_pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);
    echo "Connected to database host successfully.\n";

    // 2. Create database
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$db_name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;");
    echo "Database `$db_name` initialized/verified.\n";

    // 3. Select database
    $pdo->exec("USE `$db_name`;");

    // 4. Import schema structure from migration.sql
    $sql_file = __DIR__ . '/migration.sql';
    if (!file_exists($sql_file)) {
        throw new Exception("Migration DDL script 'migration.sql' not found.");
    }
    
    $sql = file_get_contents($sql_file);
    // Split queries by semicolon to execute one-by-one safely
    $queries = explode(';', $sql);
    foreach ($queries as $query) {
        $query = trim($query);
        if (!empty($query)) {
            $pdo->exec($query);
        }
    }
    echo "DDL Migration Schema imported successfully. All tables instantiated.\n";

    // 5. Seed Settings values from settings_data.json
    $settings_json_file = __DIR__ . '/../includes/settings_data.json';
    if (file_exists($settings_json_file)) {
        $settings_data = json_decode(file_get_contents($settings_json_file), true);
        if (is_array($settings_data)) {
            $pdo->exec("TRUNCATE TABLE settings;");
            foreach ($settings_data as $category => $pairs) {
                foreach ($pairs as $key => $val) {
                    // Check if value is array (for referral configs or forms, cast to string/JSON)
                    $string_val = is_array($val) ? json_encode($val) : strval($val);
                    $stmt = $pdo->prepare("INSERT INTO settings (category, setting_key, setting_value) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE setting_value = ?");
                    $stmt->execute([$category, $key, $string_val, $string_val]);
                }
            }
            echo "Settings table successfully seeded from settings_data.json.\n";
            
            // Seed additional global email settings
            $email_defaults = [
                'mail_from_name'       => 'ApexBank Operations',
                'mail_from_email'      => 'no-reply@apexbank.com',
                'mail_global_template' => "<div style=\"font-family: sans-serif; padding: 25px; background: #070A11; color: #d1d5db; min-height: 100%;\">\n    <h2 style=\"color: #10b981; margin-top: 0;\">ApexBank Operations</h2>\n    <hr style=\"border: none; border-top: 1px solid #111B2E; margin: 15px 0;\" />\n    <div style=\"margin: 20px 0; line-height: 1.6; font-size: 13px;\">\n        {{message}}\n    </div>\n    <hr style=\"border: none; border-top: 1px solid #111B2E; margin: 20px 0;\" />\n    <p style=\"font-size: 10px; color: #6b7280; margin-bottom: 0;\">This is an automated operational system email. Please do not reply directly to this mail.</p>\n</div>",
                'mail_driver'          => 'php_mail',
                'smtp_host'            => 'smtp.mailtrap.io',
                'smtp_port'            => '2525',
                'smtp_username'        => 'smtp_user_demo',
                'smtp_password'        => 'smtp_pass_demo',
                'smtp_encryption'      => 'tls',
                'sendgrid_api_key'     => 'SG.demoKey123',
                'mailjet_api_key'      => 'mailjet_key_demo',
                'mailjet_api_secret'   => 'mailjet_secret_demo'
            ];
            foreach ($email_defaults as $key => $val) {
                $stmt = $pdo->prepare("INSERT INTO settings (category, setting_key, setting_value) VALUES ('notifications', ?, ?) ON DUPLICATE KEY UPDATE setting_value = ?");
                $stmt->execute([$key, $val, $val]);
            }
            echo "Default notification settings injected into settings table.\n";
        }
    }

    // 6. Seed Users, KYC submissions, histories and notifications from users_data.json
    $users_json_file = __DIR__ . '/../includes/users_data.json';
    if (file_exists($users_json_file)) {
        $users_data = json_decode(file_get_contents($users_json_file), true);
        if (is_array($users_data)) {
            // Disable foreign checks temporarily to truncate safely
            $pdo->exec("SET FOREIGN_KEY_CHECKS = 0;");
            $pdo->exec("TRUNCATE TABLE kyc_submissions;");
            $pdo->exec("TRUNCATE TABLE login_histories;");
            $pdo->exec("TRUNCATE TABLE notifications;");
            $pdo->exec("TRUNCATE TABLE users;");
            $pdo->exec("SET FOREIGN_KEY_CHECKS = 1;");

            $default_password = password_hash('Pass123!', PASSWORD_BCRYPT);

            foreach ($users_data as $user) {
                $stmt = $pdo->prepare("INSERT INTO users (
                    user_uid, first_name, last_name, username, email, password, mobile, 
                    account_number, balance, status, profile_completed, email_verified, 
                    mobile_verified, twofa_verified, kyc_verified, avatar, address, 
                    city, state, zip, country, referrer_uid
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                
                $stmt->execute([
                    $user['id'],
                    $user['first_name'] ?? '',
                    $user['last_name'] ?? '',
                    $user['username'] ?? '',
                    $user['email'] ?? '',
                    $default_password,
                    $user['mobile'] ?? '',
                    $user['account_number'] ?? '',
                    $user['balance'] ?? 0.00,
                    $user['status'] ?? 'Active',
                    ($user['profile_completed'] ?? false) ? 1 : 0,
                    ($user['email_verified'] ?? false) ? 1 : 0,
                    ($user['mobile_verified'] ?? false) ? 1 : 0,
                    ($user['twofa_verified'] ?? false) ? 1 : 0,
                    $user['kyc_verified'] ?? 'Unverified',
                    $user['avatar'] ?? null,
                    $user['address'] ?? '',
                    $user['city'] ?? '',
                    $user['state'] ?? '',
                    $user['zip'] ?? '',
                    $user['country'] ?? '',
                    $user['referrer'] ?? null
                ]);

                $user_id = $pdo->lastInsertId();

                // KYC Submissions seeding
                if (!empty($user['kyc_data'])) {
                    $k = $user['kyc_data'];
                    $stmtK = $pdo->prepare("INSERT INTO kyc_submissions (user_id, document_type, document_file, upload_date, fields, status) VALUES (?, ?, ?, ?, ?, ?)");
                    $stmtK->execute([
                        $user_id,
                        $k['document_type'] ?? '',
                        $k['document_file'] ?? '',
                        $k['upload_date'] ?? date('Y-m-d'),
                        json_encode($k['fields'] ?? []),
                        ($user['kyc_verified'] === 'Verified') ? 'Verified' : (($user['kyc_verified'] === 'Rejected') ? 'Rejected' : 'Pending')
                    ]);
                }

                // Login History seeding
                if (!empty($user['login_history'])) {
                    foreach ($user['login_history'] as $log) {
                        $stmtH = $pdo->prepare("INSERT INTO login_histories (user_id, logged_at, ip_address, browser, location) VALUES (?, ?, ?, ?, ?)");
                        $stmtH->execute([
                            $user_id,
                            $log['date'] ?? date('Y-m-d H:i:s'),
                            $log['ip'] ?? '127.0.0.1',
                            $log['browser'] ?? 'Unknown',
                            $log['location'] ?? 'Unknown'
                        ]);
                    }
                }

                // Notifications seeding
                if (!empty($user['notifications'])) {
                    foreach ($user['notifications'] as $note) {
                        $stmtN = $pdo->prepare("INSERT INTO notifications (user_id, type, message, created_at) VALUES (?, ?, ?, ?)");
                        $stmtN->execute([
                            $user_id,
                            $note['type'] ?? 'System',
                            $note['message'] ?? '',
                            $note['date'] ?? date('Y-m-d H:i:s')
                        ]);
                    }
                }
            }
            echo "Users, KYC submissions, login history, and notifications tables seeded from users_data.json.\n";
        }
    }

    // 7. Seed default Roles and Staff
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 0;");
    $pdo->exec("TRUNCATE TABLE staff;");
    $pdo->exec("TRUNCATE TABLE roles;");
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 1;");

    // Seed Roles
    $roles = [
        [
            'name' => 'Super Administrator',
            'permissions' => json_encode(["Manage Accounts", "Deposits", "Withdrawals", "FDR", "DPS", "Loans", "Support Tickets", "Branch Offices", "Frontend CMS", "Gateways & Settings", "Admin Staff"]),
            'clearance_level' => 5
        ],
        [
            'name' => 'Security Analyst',
            'permissions' => json_encode(["Manage Accounts", "Deposits", "Withdrawals", "Loans", "Admin Staff"]),
            'clearance_level' => 4
        ],
        [
            'name' => 'Support Agent',
            'permissions' => json_encode(["Manage Accounts", "Support Tickets"]),
            'clearance_level' => 2
        ]
    ];

    $role_ids = [];
    foreach ($roles as $r) {
        $stmtR = $pdo->prepare("INSERT INTO roles (name, permissions, clearance_level) VALUES (?, ?, ?)");
        $stmtR->execute([$r['name'], $r['permissions'], $r['clearance_level']]);
        $role_ids[$r['name']] = $pdo->lastInsertId();
    }
    echo "Roles table successfully seeded.\n";

    // Seed Staff
    $staff_members = [
        [
            'name' => 'David Mercer',
            'username' => 'david',
            'email' => 'david@apexbank.com',
            'password' => password_hash('Pass123!', PASSWORD_BCRYPT),
            'role_name' => 'Security Analyst',
            'branch' => 'San Francisco HQ',
            'status' => 'Active'
        ],
        [
            'name' => 'Chloe Adams',
            'username' => 'chloe',
            'email' => 'chloe@apexbank.com',
            'password' => password_hash('Pass123!', PASSWORD_BCRYPT),
            'role_name' => 'Support Agent',
            'branch' => 'London Office',
            'status' => 'Active'
        ],
        [
            'name' => 'Admin User',
            'username' => 'admin',
            'email' => 'admin@apexbank.com',
            'password' => password_hash('adminpassword', PASSWORD_BCRYPT),
            'role_name' => 'Super Administrator',
            'branch' => 'San Francisco HQ',
            'status' => 'Active'
        ]
    ];

    foreach ($staff_members as $s) {
        $role_id = $role_ids[$s['role_name']] ?? null;
        if ($role_id) {
            $stmtS = $pdo->prepare("INSERT INTO staff (name, username, email, password, role_id, branch, status) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmtS->execute([
                $s['name'],
                $s['username'],
                $s['email'],
                $s['password'],
                $role_id,
                $s['branch'],
                $s['status']
            ]);
        }
    }
    echo "Staff table successfully seeded.\n";

    // 8. Seed default Branches, Branch Staff and Assignments
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 0;");
    $pdo->exec("TRUNCATE TABLE branch_staff_assignments;");
    $pdo->exec("TRUNCATE TABLE branch_staff;");
    $pdo->exec("TRUNCATE TABLE branches;");
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 1;");

    // Seed Branches
    $branches = [
        [
            'name' => 'San Francisco HQ',
            'code' => 'SF-01',
            'routing_number' => '121000248',
            'swift_code' => 'APEXUS33',
            'phone' => '+1-415-555-0199',
            'mobile' => '+1-415-555-0198',
            'email' => 'sf@apexbank.com',
            'fax' => '+1-415-555-0197',
            'address' => '100 Pine Street, CA 94111',
            'map_location' => 'https://maps.google.com/?q=100+Pine+Street+San+Francisco',
            'status' => 'Enabled'
        ],
        [
            'name' => 'London Office',
            'code' => 'LDN-02',
            'routing_number' => '200000212',
            'swift_code' => 'APEXGB2L',
            'phone' => '+44-20-7946-0192',
            'mobile' => '+44-20-7946-0191',
            'email' => 'london@apexbank.com',
            'fax' => '+44-20-7946-0190',
            'address' => '30 St Mary Axe, London EC3A',
            'map_location' => 'https://maps.google.com/?q=30+St+Mary+Axe+London',
            'status' => 'Enabled'
        ]
    ];

    $branch_ids = [];
    foreach ($branches as $b) {
        $stmtB = $pdo->prepare("INSERT INTO branches (name, code, routing_number, swift_code, phone, mobile, email, fax, address, map_location, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmtB->execute([
            $b['name'], $b['code'], $b['routing_number'], $b['swift_code'], $b['phone'], $b['mobile'], $b['email'], $b['fax'], $b['address'], $b['map_location'], $b['status']
        ]);
        $branch_ids[$b['name']] = $pdo->lastInsertId();
    }
    echo "Branches table successfully seeded.\n";

    // Seed Branch Staff
    $branch_staff = [
        [
            'name' => 'David Mercer',
            'mobile' => '+1-415-555-0100',
            'email' => 'david.manager@apexbank.com',
            'password' => password_hash('Pass123!', PASSWORD_BCRYPT),
            'designation' => 'Branch Manager',
            'address' => 'San Francisco, CA',
            'status' => 'Active',
            'branches' => ['San Francisco HQ', 'London Office']
        ],
        [
            'name' => 'Chloe Adams',
            'mobile' => '+44-20-7946-0100',
            'email' => 'chloe.officer@apexbank.com',
            'password' => password_hash('Pass123!', PASSWORD_BCRYPT),
            'designation' => 'Account Officer',
            'address' => 'London, UK',
            'status' => 'Active',
            'branches' => ['London Office']
        ]
    ];

    foreach ($branch_staff as $s) {
        $stmtBS = $pdo->prepare("INSERT INTO branch_staff (name, mobile, email, password, designation, address, status) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmtBS->execute([
            $s['name'], $s['mobile'], $s['email'], $s['password'], $s['designation'], $s['address'], $s['status']
        ]);
        $staff_id = $pdo->lastInsertId();

        // Assign branches
        foreach ($s['branches'] as $bname) {
            $bid = $branch_ids[$bname] ?? null;
            if ($bid) {
                $stmtA = $pdo->prepare("INSERT INTO branch_staff_assignments (staff_id, branch_id) VALUES (?, ?)");
                $stmtA->execute([$staff_id, $bid]);
            }
        }
    }
    echo "Branch staff and assignments successfully seeded.\n";

    // 9. Seed Payment Gateways
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 0;");
    $pdo->exec("TRUNCATE TABLE deposits;");
    $pdo->exec("TRUNCATE TABLE gateway_currencies;");
    $pdo->exec("TRUNCATE TABLE payment_gateways;");
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 1;");

    // Helper: define credential schemas for automatic gateways
    $cs = fn($fields) => json_encode(array_map(fn($f) => ['label' => $f[0], 'key' => $f[1], 'type' => $f[2] ?? 'text'], $fields));

    $auto_gateways = [
        ['Stripe',           'stripe',          $cs([['Publishable Key','publishable_key'],['Secret Key','secret_key','password'],['Webhook Secret','webhook_secret','password']]), 1],
        ['PayPal',           'paypal',           $cs([['Client ID','client_id'],['Client Secret','client_secret','password'],['Mode','mode','select:sandbox,live']]), 2],
        ['Razorpay',         'razorpay',         $cs([['Key ID','key_id'],['Key Secret','key_secret','password']]), 3],
        ['Flutterwave',      'flutterwave',      $cs([['Public Key','public_key'],['Secret Key','secret_key','password'],['Encryption Key','encryption_key','password']]), 4],
        ['Paystack',         'paystack',         $cs([['Public Key','public_key'],['Secret Key','secret_key','password']]), 5],
        ['Coinbase Commerce','coinbase_commerce', $cs([['API Key','api_key','password'],['Webhook Secret','webhook_secret','password']]), 6],
        ['CoinPayments',     'coinpayments',     $cs([['Public Key','public_key'],['Private Key','private_key','password'],['Merchant ID','merchant_id']]), 7],
        ['Skrill',           'skrill',           $cs([['Merchant Email','merchant_email'],['API Password','api_password','password'],['Secret Word','secret_word','password']]), 8],
        ['Neteller',         'neteller',         $cs([['App ID','app_id'],['App Secret','app_secret','password']]), 9],
        ['Mollie',           'mollie',           $cs([['API Key','api_key','password']]), 10],
        ['Square',           'square',           $cs([['Access Token','access_token','password'],['Application ID','app_id'],['Location ID','location_id']]), 11],
        ['Braintree',        'braintree',        $cs([['Merchant ID','merchant_id'],['Public Key','public_key'],['Private Key','private_key','password']]), 12],
        ['2Checkout',        'twocheckout',      $cs([['Seller ID','seller_id'],['Secret Key','secret_key','password'],['Private Key','private_key','password']]), 13],
        ['Adyen',            'adyen',            $cs([['API Key','api_key','password'],['Merchant Account','merchant_account'],['Client Key','client_key']]), 14],
        ['Authorize.Net',    'authorize_net',    $cs([['API Login ID','api_login_id'],['Transaction Key','transaction_key','password'],['Signature Key','signature_key','password']]), 15],
        ['Amazon Pay',       'amazon_pay',       $cs([['Seller ID','seller_id'],['MWS Access Key','mws_access_key'],['MWS Secret Key','mws_secret_key','password']]), 16],
        ['WePay',            'wepay',            $cs([['Account ID','account_id'],['Access Token','access_token','password']]), 17],
        ['Checkout.com',     'checkout_com',     $cs([['Public Key','public_key'],['Secret Key','secret_key','password']]), 18],
        ['Worldpay',         'worldpay',         $cs([['Client Key','client_key'],['Service Key','service_key','password'],['Merchant Code','merchant_code']]), 19],
        ['Klarna',           'klarna',           $cs([['Username','username'],['Password','password','password'],['Region','region','select:eu,na,oc']]), 20],
        ['Paytm',            'paytm',            $cs([['MID','mid'],['Merchant Key','merchant_key','password'],['Website','website']]), 21],
        ['PagSeguro',        'pagseguro',        $cs([['Email','email'],['Token','token','password']]), 22],
        ['dLocal',           'dlocal',           $cs([['X-Login','x_login'],['X-Trans-Key','x_trans_key','password'],['Secret Key','secret_key','password']]), 23],
        ['Airwallex',        'airwallex',        $cs([['Client ID','client_id'],['API Key','api_key','password']]), 24],
        ['Paysafe',          'paysafe',          $cs([['Account ID','account_id'],['API Key','api_key','password']]), 25],
        ['iDEAL / Mollie',   'ideal',            $cs([['API Key','api_key','password'],['Bank ID','bank_id']]), 26],
        ['SOFORT',           'sofort',           $cs([['Customer ID','customer_id'],['API Key','api_key','password'],['Project ID','project_id']]), 27],
        ['SEPA Direct Debit','sepa',             $cs([['IBAN','iban'],['BIC','bic'],['Creditor ID','creditor_id']]), 28],
        ['Mercado Pago',     'mercado_pago',     $cs([['Public Key','public_key'],['Access Token','access_token','password']]), 29],
        ['AliPay',           'alipay',           $cs([['App ID','app_id'],['Private Key','private_key','password'],['AliPay Public Key','alipay_public_key']]), 30],
        ['WeChat Pay',       'wechat_pay',       $cs([['App ID','app_id'],['MCH ID','mch_id'],['API Key','api_key','password'],['Certificate','cert_path']]), 31],
        ['GrabPay',          'grabpay',          $cs([['Partner ID','partner_id'],['Partner Secret','partner_secret','password'],['Merchant ID','merchant_id']]), 32],
        ['Boleto Bancário',  'boleto',           $cs([['Merchant ID','merchant_id'],['Token','token','password'],['Workspace ID','workspace_id']]), 33],
    ];

    $gw_ids = [];
    foreach ($auto_gateways as [$name, $slug, $schema, $order]) {
        $st = $pdo->prepare("INSERT INTO payment_gateways (name, slug, type, credential_schema, status, sort_order) VALUES (?, ?, 'automatic', ?, 'Inactive', ?)");
        $st->execute([$name, $slug, $schema, $order]);
        $gw_ids[$slug] = $pdo->lastInsertId();
    }

    // Manual gateways
    $manual_gateways = [
        [
            'name'         => 'Bank Wire Transfer',
            'slug'         => 'bank_wire',
            'instructions' => '<p>Please transfer your funds to the bank account below. After completing the transfer, submit your transaction reference and upload a screenshot or PDF of the bank confirmation.</p><ul><li><strong>Bank:</strong> JPMorgan Chase</li><li><strong>Account Name:</strong> ApexBank LLC</li><li><strong>Account Number:</strong> 000123456789</li><li><strong>Routing Number:</strong> 021000021</li><li><strong>SWIFT/BIC:</strong> CHASUS33</li></ul><p>Allow 1–3 business days for processing.</p>',
            'form_fields'  => json_encode([
                ['label' => 'Transaction Reference', 'name' => 'ref_number',    'type' => 'text',   'required' => true],
                ['label' => 'Sending Bank Name',     'name' => 'sender_bank',   'type' => 'text',   'required' => false],
                ['label' => 'Payment Receipt',       'name' => 'receipt',       'type' => 'file',   'required' => true],
            ]),
            'sort_order' => 1,
        ],
        [
            'name'         => "Cashier's Check / Money Order",
            'slug'         => 'check_deposit',
            'instructions' => "<p>Make the check or money order payable to <strong>ApexBank LLC</strong> and mail it to:</p><address>100 Pine Street, San Francisco, CA 94111</address><p>Upload a scan of the front and back of your check. Allow 3–5 business days for clearance.</p>",
            'form_fields'  => json_encode([
                ['label' => 'Check Number',    'name' => 'check_number', 'type' => 'text', 'required' => true],
                ['label' => 'Check Front Scan','name' => 'check_front',  'type' => 'file', 'required' => true],
                ['label' => 'Check Back Scan', 'name' => 'check_back',   'type' => 'file', 'required' => false],
            ]),
            'sort_order' => 2,
        ],
    ];

    foreach ($manual_gateways as $mg) {
        $st = $pdo->prepare("INSERT INTO payment_gateways (name, slug, type, instructions, form_fields, status, sort_order) VALUES (?, ?, 'manual', ?, ?, 'Active', ?)");
        $st->execute([$mg['name'], $mg['slug'], $mg['instructions'], $mg['form_fields'], $mg['sort_order']]);
        $gw_ids[$mg['slug']] = $pdo->lastInsertId();
    }
    echo "Payment gateways seeded (33 automatic + 2 manual).\n";

    // Seed default currency for Stripe
    if (!empty($gw_ids['stripe'])) {
        $stC = $pdo->prepare("INSERT INTO gateway_currencies (gateway_id, name, currency_code, symbol, min_amount, max_amount, fixed_charge, percent_charge, rate) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stC->execute([$gw_ids['stripe'], 'Stripe USD', 'USD', '$', 10.00, 50000.00, 0.30, 2.90, 1.000000]);
        $stC->execute([$gw_ids['stripe'], 'Stripe EUR', 'EUR', '€', 10.00, 50000.00, 0.25, 2.90, 1.080000]);
        $stripe_curr_id = $pdo->lastInsertId() - 1;
    }

    // Seed sample deposits
    $first_user = $pdo->query("SELECT id FROM users LIMIT 1")->fetch(PDO::FETCH_ASSOC);
    if ($first_user && !empty($gw_ids['stripe']) && !empty($gw_ids['bank_wire'])) {
        $uid = $first_user['id'];
        $sid = $gw_ids['stripe'];
        $wid = $gw_ids['bank_wire'];
        $cid = $gw_ids['check_deposit'];

        $rows = [
            ['TRX-'.strtoupper(substr(md5('s1'),0,8)), $uid, $sid, null, 'automatic', 250.00, 7.55, 1.0, 242.45, 'USD', '$', null, json_encode(['charge_id'=>'ch_3NxKAT2']), null, null, 'Successful', null],
            ['TRX-'.strtoupper(substr(md5('s2'),0,8)), $uid, $wid, null, 'manual',   2500.00, 15.00, 1.0, 2485.00,'USD', '$', null, null, json_encode(['ref_number'=>'WR-881024']), null, 'Pending', null],
            ['TRX-'.strtoupper(substr(md5('s3'),0,8)), $uid, $cid, null, 'manual',    500.00, 5.00,  1.0,  495.00, 'USD', '$', null, null, json_encode(['check_number'=>'4491']), null, 'Approved', 'Verified and credited.'],
            ['TRX-'.strtoupper(substr(md5('s4'),0,8)), $uid, $wid, null, 'manual',   1200.00, 15.00, 1.0, 1185.00,'USD', '$', null, null, json_encode(['ref_number'=>'WR-662039']), null, 'Rejected', 'Reference number mismatch.'],
            ['TRX-'.strtoupper(substr(md5('s5'),0,8)), $uid, $sid, null, 'automatic',  80.00, 2.62,  1.0,   77.38, 'USD', '$', null, json_encode(['charge_id'=>'ch_4Ax1ZL3']), null, null, 'Successful', null],
        ];
        $stD = $pdo->prepare("INSERT INTO deposits (trx_id,user_id,gateway_id,gateway_currency_id,gateway_type,amount,charge,rate,final_amount,currency,symbol,receipt,gateway_data,user_data,note,status,admin_feedback) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
        foreach ($rows as $r) $stD->execute($r);
        echo "Sample deposits seeded.\n";
    }

    // 10. Seed Withdrawal Methods & Sample Withdrawals
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 0;");
    $pdo->exec("TRUNCATE TABLE withdrawals;");
    $pdo->exec("TRUNCATE TABLE withdrawal_methods;");
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 1;");

    $withdrawal_methods = [
        [
            'name'           => 'Bank Transfer',
            'slug'           => 'bank_transfer',
            'logo'           => 'assets/images/withdrawals/bank_transfer.png',
            'currency'       => 'USD',
            'rate'           => 1.000000,
            'min_limit'      => 100.0000,
            'max_limit'      => 25000.0000,
            'fixed_charge'   => 5.0000,
            'percent_charge' => 1.5000,
            'instructions'   => '<p>Specify your bank details. Transfer will clear in 2-3 business days.</p>',
            'form_fields'    => json_encode([
                ['label' => 'Bank Name',           'name' => 'bank_name',      'type' => 'text',     'required' => true],
                ['label' => 'Account Number',       'name' => 'account_no',     'type' => 'text',     'required' => true],
                ['label' => 'Routing Number',      'name' => 'routing_no',     'type' => 'text',     'required' => true],
                ['label' => 'Account Holder Name',  'name' => 'holder_name',    'type' => 'text',     'required' => true]
            ]),
            'status'         => 'Active'
        ],
        [
            'name'           => 'USDT (TRC-20)',
            'slug'           => 'usdt_trc20',
            'logo'           => 'assets/images/withdrawals/usdt_trc20.png',
            'currency'       => 'USDT',
            'rate'           => 1.000000,
            'min_limit'      => 20.0000,
            'max_limit'      => 10000.0000,
            'fixed_charge'   => 1.0000,
            'percent_charge' => 0.0000,
            'instructions'   => '<p>Enter your USDT TRC-20 wallet address. Transfers are processed within 24 hours.</p>',
            'form_fields'    => json_encode([
                ['label' => 'USDT Wallet Address TRC-20', 'name' => 'wallet_address', 'type' => 'text', 'required' => true]
            ]),
            'status'         => 'Active'
        ]
    ];

    $wm_ids = [];
    foreach ($withdrawal_methods as $wm) {
        $stWM = $pdo->prepare("INSERT INTO withdrawal_methods (name, slug, logo, currency, rate, min_limit, max_limit, fixed_charge, percent_charge, instructions, form_fields, status) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)");
        $stWM->execute([
            $wm['name'], $wm['slug'], $wm['logo'], $wm['currency'], $wm['rate'], $wm['min_limit'], $wm['max_limit'], $wm['fixed_charge'], $wm['percent_charge'], $wm['instructions'], $wm['form_fields'], $wm['status']
        ]);
        $wm_ids[$wm['slug']] = $pdo->lastInsertId();
    }
    echo "Withdrawal methods seeded.\n";

    if ($first_user && !empty($wm_ids['bank_transfer']) && !empty($wm_ids['usdt_trc20'])) {
        $uid = $first_user['id'];
        $bt_id = $wm_ids['bank_transfer'];
        $usdt_id = $wm_ids['usdt_trc20'];

        $w_rows = [
            ['WTH-'.strtoupper(substr(md5('w1'),0,8)), $uid, $bt_id, 1000.00, 20.00, 1.0, 980.00, 'USD', '$', json_encode(['bank_name'=>'Chase Bank','account_no'=>'123456789','routing_no'=>'021000021','holder_name'=>'John Doe']), 'Urgent transfer', 'Pending', null],
            ['WTH-'.strtoupper(substr(md5('w2'),0,8)), $uid, $bt_id, 500.00, 12.50, 1.0, 487.50, 'USD', '$', json_encode(['bank_name'=>'Bank of America','account_no'=>'987654321','routing_no'=>'121000248','holder_name'=>'John Doe']), null, 'Approved', 'Cleared successfully.'],
            ['WTH-'.strtoupper(substr(md5('w3'),0,8)), $uid, $usdt_id, 300.00, 1.00, 1.0, 299.00, 'USDT', '₮', json_encode(['wallet_address'=>'TY2N...92X1']), 'Crypto cashout', 'Pending', null],
            ['WTH-'.strtoupper(substr(md5('w4'),0,8)), $uid, $usdt_id, 1500.00, 1.00, 1.0, 1499.00, 'USDT', '₮', json_encode(['wallet_address'=>'TY2N...92X1']), 'Monthly savings payout', 'Rejected', 'Suspicious wallet activity.'],
        ];

        $stW = $pdo->prepare("INSERT INTO withdrawals (trx_id, user_id, method_id, amount, charge, rate, final_amount, currency, symbol, user_data, note, status, admin_feedback) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)");
        foreach ($w_rows as $wr) {
            $stW->execute($wr);
        }
        echo "Sample withdrawals seeded.\n";
    }

    // 11. Seed Notification Templates
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 0;");
    $pdo->exec("TRUNCATE TABLE notification_templates;");
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 1;");

    $default_templates = [
        [
            'name'         => 'Account Opened Alert',
            'template_key' => 'account_opened',
            'subject'      => 'Welcome to ApexBank!',
            'email_body'   => '<p>Dear {{user_name}},</p><p>Welcome to ApexBank. Your digital banking account has been successfully set up.</p><p>Your account number is: <strong>{{account_number}}</strong>.</p>',
            'sms_body'     => 'Welcome to ApexBank! Your account {{account_number}} has been opened successfully.',
            'push_message' => 'Welcome to ApexBank! Your account has been opened successfully.',
            'shortcodes'   => json_encode(['user_name', 'account_number'])
        ],
        [
            'name'         => 'Balance Added Alert',
            'template_key' => 'balance_added',
            'subject'      => 'Wallet Balance Credited',
            'email_body'   => '<p>Dear {{user_name}},</p><p>An amount of <strong>{{amount}}</strong> has been credited to your wallet balance.</p><p>Your current wallet balance is: <strong>{{new_balance}}</strong>.</p>',
            'sms_body'     => 'ApexBank Alert: {{amount}} credited to your wallet. Current balance: {{new_balance}}.',
            'push_message' => 'Wallet Credited: {{amount}} has been added to your wallet.',
            'shortcodes'   => json_encode(['user_name', 'amount', 'new_balance'])
        ],
        [
            'name'         => 'Balance Subtracted Alert',
            'template_key' => 'balance_subtracted',
            'subject'      => 'Wallet Balance Debited',
            'email_body'   => '<p>Dear {{user_name}},</p><p>An amount of <strong>{{amount}}</strong> has been debited from your wallet balance.</p><p>Your current wallet balance is: <strong>{{new_balance}}</strong>.</p>',
            'sms_body'     => 'ApexBank Alert: {{amount}} debited from your wallet. Current balance: {{new_balance}}.',
            'push_message' => 'Wallet Debited: {{amount}} has been debited from your wallet.',
            'shortcodes'   => json_encode(['user_name', 'amount', 'new_balance'])
        ],
        [
            'name'         => 'Deposit Request Approved',
            'template_key' => 'deposit_approved',
            'subject'      => 'Deposit Approved & Credited',
            'email_body'   => '<p>Dear {{user_name}},</p><p>Your manual deposit request of <strong>{{amount}}</strong> (Trx ID: <strong>{{trx_id}}</strong>) has been approved and credited to your wallet.</p>',
            'sms_body'     => 'ApexBank Deposit: Deposit of {{amount}} (Trx {{trx_id}}) has been approved.',
            'push_message' => 'Deposit Approved: Payout of {{amount}} has been credited.',
            'shortcodes'   => json_encode(['user_name', 'trx_id', 'amount'])
        ],
        [
            'name'         => 'Deposit Request Rejected',
            'template_key' => 'deposit_rejected',
            'subject'      => 'Deposit Request Rejected',
            'email_body'   => '<p>Dear {{user_name}},</p><p>Your manual deposit request of <strong>{{amount}}</strong> (Trx ID: <strong>{{trx_id}}</strong>) has been rejected.</p><p>Reason: <em>{{reason}}</em></p>',
            'sms_body'     => 'ApexBank Alert: Deposit request {{trx_id}} of {{amount}} was rejected. Reason: {{reason}}',
            'push_message' => 'Deposit Rejected: Your deposit request {{trx_id}} was rejected.',
            'shortcodes'   => json_encode(['user_name', 'trx_id', 'amount', 'reason'])
        ],
        [
            'name'         => 'Withdrawal Request Approved',
            'template_key' => 'withdrawal_approved',
            'subject'      => 'Withdrawal Approved & Released',
            'email_body'   => '<p>Dear {{user_name}},</p><p>Your withdrawal cashout request of <strong>{{amount}}</strong> (Trx ID: <strong>{{trx_id}}</strong>) has been approved and released.</p>',
            'sms_body'     => 'ApexBank Cashout: Withdrawal of {{amount}} (Trx {{trx_id}}) has been processed and approved.',
            'push_message' => 'Withdrawal Approved: Payout of {{amount}} has been released.',
            'shortcodes'   => json_encode(['user_name', 'trx_id', 'amount'])
        ],
        [
            'name'         => 'Withdrawal Request Rejected',
            'template_key' => 'withdrawal_rejected',
            'subject'      => 'Withdrawal Request Rejected',
            'email_body'   => '<p>Dear {{user_name}},</p><p>Your withdrawal cashout request of <strong>{{amount}}</strong> (Trx ID: <strong>{{trx_id}}</strong>) has been rejected. The funds have been refunded to your wallet balance.</p><p>Reason: <em>{{reason}}</em></p>',
            'sms_body'     => 'ApexBank Alert: Withdrawal {{trx_id}} of {{amount}} was rejected. Reason: {{reason}}',
            'push_message' => 'Withdrawal Rejected: Payout of {{amount}} was rejected and refunded.',
            'shortcodes'   => json_encode(['user_name', 'trx_id', 'amount', 'reason'])
        ],
        [
            'name'         => 'KYC Verification Approved',
            'template_key' => 'kyc_verified',
            'subject'      => 'KYC Identity Verified',
            'email_body'   => '<p>Dear {{user_name}},</p><p>We are pleased to inform you that your identity documentation has been successfully reviewed and verified.</p><p>Your profile is now verified.</p>',
            'sms_body'     => 'ApexBank KYC: Your identity verification was successfully approved.',
            'push_message' => 'KYC Approved: Your profile is now verified.',
            'shortcodes'   => json_encode(['user_name'])
        ]
    ];

    foreach ($default_templates as $t) {
        $stT = $pdo->prepare("INSERT INTO notification_templates (name, template_key, subject, email_body, sms_body, push_message, shortcodes) VALUES (?,?,?,?,?,?,?)");
        $stT->execute([
            $t['name'], $t['template_key'], $t['subject'], $t['email_body'], $t['sms_body'], $t['push_message'], $t['shortcodes']
        ]);
    }
    echo "Notification templates successfully seeded.\n";

    echo "Migration Complete! Database fully populated.\n";

} catch (Exception $e) {
    die("Migration failed: " . $e->getMessage() . "\n");
}
