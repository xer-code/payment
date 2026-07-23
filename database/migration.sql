-- DDL Migration Schema for ApexBank

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS ticket_replies;
DROP TABLE IF EXISTS tickets;
DROP TABLE IF EXISTS notification_templates;
DROP TABLE IF EXISTS withdrawals;
DROP TABLE IF EXISTS withdrawal_methods;
DROP TABLE IF EXISTS deposits;
DROP TABLE IF EXISTS gateway_currencies;
DROP TABLE IF EXISTS payment_gateways;
DROP TABLE IF EXISTS branch_staff_assignments;
DROP TABLE IF EXISTS branch_staff;
DROP TABLE IF EXISTS branches;
DROP TABLE IF EXISTS staff;
DROP TABLE IF EXISTS roles;
DROP TABLE IF EXISTS notifications;
DROP TABLE IF EXISTS login_histories;
DROP TABLE IF EXISTS kyc_submissions;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS settings;
DROP TABLE IF EXISTS password_resets;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE IF NOT EXISTS settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category VARCHAR(50) NOT NULL,
    setting_key VARCHAR(100) UNIQUE NOT NULL,
    setting_value TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_uid VARCHAR(50) UNIQUE NOT NULL,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    mobile VARCHAR(50) NULL,
    account_number VARCHAR(50) UNIQUE NOT NULL,
    balance DECIMAL(15, 2) DEFAULT 0.00,
    status ENUM('Active', 'Banned') DEFAULT 'Active',
    profile_completed TINYINT(1) DEFAULT 0,
    email_verified TINYINT(1) DEFAULT 0,
    mobile_verified TINYINT(1) DEFAULT 0,
    twofa_verified TINYINT(1) DEFAULT 0,
    kyc_verified ENUM('Verified', 'Unverified', 'Pending', 'Rejected') DEFAULT 'Unverified',
    avatar VARCHAR(255) NULL,
    address VARCHAR(255) NULL,
    city VARCHAR(100) NULL,
    state VARCHAR(100) NULL,
    zip VARCHAR(20) NULL,
    country VARCHAR(100) NULL,
    referrer_uid VARCHAR(50) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS kyc_submissions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    document_type VARCHAR(100) NOT NULL,
    document_file VARCHAR(255) NOT NULL,
    upload_date DATE NOT NULL,
    fields TEXT NULL, -- JSON formatted fields
    status ENUM('Pending', 'Verified', 'Rejected') DEFAULT 'Pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS login_histories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    logged_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    ip_address VARCHAR(45) NOT NULL,
    browser VARCHAR(150) NOT NULL,
    location VARCHAR(100) NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    type VARCHAR(50) NOT NULL,
    message TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    read_at TIMESTAMP NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS roles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) UNIQUE NOT NULL,
    permissions TEXT NOT NULL, -- JSON array of capabilities e.g. ["Manage Accounts", "Deposits", "Withdrawals"]
    clearance_level INT DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS staff (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    avatar VARCHAR(255) NULL,
    password VARCHAR(255) NOT NULL,
    role_id INT NOT NULL,
    status ENUM('Active', 'Suspended') DEFAULT 'Active',
    branch VARCHAR(100) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS branches (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    code VARCHAR(50) UNIQUE NOT NULL,
    routing_number VARCHAR(50) NULL,
    swift_code VARCHAR(50) NULL,
    phone VARCHAR(20) NULL,
    mobile VARCHAR(20) NULL,
    email VARCHAR(100) NULL,
    fax VARCHAR(20) NULL,
    address TEXT NOT NULL,
    map_location TEXT NULL,
    status ENUM('Enabled', 'Disabled') DEFAULT 'Enabled',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS branch_staff (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    mobile VARCHAR(20) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    resume_path VARCHAR(255) NULL,
    designation ENUM('Account Officer', 'Branch Manager') NOT NULL,
    address TEXT NOT NULL,
    status ENUM('Active', 'Banned') DEFAULT 'Active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS branch_staff_assignments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    staff_id INT NOT NULL,
    branch_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_staff_branch (staff_id, branch_id),
    FOREIGN KEY (staff_id) REFERENCES branch_staff(id) ON DELETE CASCADE,
    FOREIGN KEY (branch_id) REFERENCES branches(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Payment Gateways (Automatic & Manual)
CREATE TABLE IF NOT EXISTS payment_gateways (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(100) UNIQUE NOT NULL,
    type ENUM('automatic','manual') NOT NULL DEFAULT 'automatic',
    logo VARCHAR(255) NULL,
    credential_schema TEXT NULL,   -- JSON [{label,key,type}] defines the credential form
    credentials TEXT NULL,         -- JSON stored credential values
    instructions TEXT NULL,        -- Manual gateway: user-facing HTML instructions
    form_fields TEXT NULL,         -- Manual gateway: JSON dynamic form field definitions
    status ENUM('Active','Inactive') DEFAULT 'Inactive',
    sort_order INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Per-currency configs for each gateway
CREATE TABLE IF NOT EXISTS gateway_currencies (
    id INT AUTO_INCREMENT PRIMARY KEY,
    gateway_id INT NOT NULL,
    name VARCHAR(100) NOT NULL,
    currency_code VARCHAR(20) NOT NULL,
    symbol VARCHAR(10) DEFAULT '$',
    min_amount DECIMAL(15,4) DEFAULT 1.00,
    max_amount DECIMAL(15,4) DEFAULT 10000.00,
    fixed_charge DECIMAL(10,4) DEFAULT 0.00,
    percent_charge DECIMAL(6,4) DEFAULT 0.00,
    rate DECIMAL(15,6) DEFAULT 1.000000,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (gateway_id) REFERENCES payment_gateways(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- User deposit transactions
CREATE TABLE IF NOT EXISTS deposits (
    id INT AUTO_INCREMENT PRIMARY KEY,
    trx_id VARCHAR(50) UNIQUE NOT NULL,
    user_id INT NOT NULL,
    gateway_id INT NOT NULL,
    gateway_currency_id INT NULL,
    gateway_type ENUM('automatic','manual') NOT NULL,
    amount DECIMAL(15,4) NOT NULL,
    charge DECIMAL(10,4) DEFAULT 0.00,
    rate DECIMAL(15,6) DEFAULT 1.000000,
    final_amount DECIMAL(15,4) NOT NULL,
    currency VARCHAR(20) DEFAULT 'USD',
    symbol VARCHAR(10) DEFAULT '$',
    receipt VARCHAR(255) NULL,
    gateway_data TEXT NULL,
    user_data TEXT NULL,
    note TEXT NULL,
    status ENUM('Pending','Approved','Successful','Rejected') DEFAULT 'Pending',
    admin_feedback TEXT NULL,
    approved_by INT NULL,
    approved_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (gateway_id) REFERENCES payment_gateways(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Manual Withdrawal Methods
CREATE TABLE IF NOT EXISTS withdrawal_methods (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(100) UNIQUE NOT NULL,
    logo VARCHAR(255) NULL,
    currency VARCHAR(20) NOT NULL,
    rate DECIMAL(15, 6) DEFAULT 1.000000,
    min_limit DECIMAL(15, 4) DEFAULT 1.0000,
    max_limit DECIMAL(15, 4) DEFAULT 10000.0000,
    fixed_charge DECIMAL(10, 4) DEFAULT 0.0000,
    percent_charge DECIMAL(6, 4) DEFAULT 0.0000,
    instructions TEXT NULL,
    form_fields TEXT NULL, -- JSON array of dynamic fields
    status ENUM('Active','Inactive') DEFAULT 'Active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- User Withdrawal Requests
CREATE TABLE IF NOT EXISTS withdrawals (
    id INT AUTO_INCREMENT PRIMARY KEY,
    trx_id VARCHAR(50) UNIQUE NOT NULL,
    user_id INT NOT NULL,
    method_id INT NOT NULL,
    amount DECIMAL(15,4) NOT NULL,
    charge DECIMAL(10,4) DEFAULT 0.0000,
    rate DECIMAL(15,6) DEFAULT 1.000000,
    final_amount DECIMAL(15,4) NOT NULL,
    currency VARCHAR(20) DEFAULT 'USD',
    symbol VARCHAR(10) DEFAULT '$',
    user_data TEXT NULL, -- JSON representation of form responses
    note TEXT NULL,
    status ENUM('Pending','Approved','Rejected') DEFAULT 'Pending',
    admin_feedback TEXT NULL,
    approved_by INT NULL,
    approved_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (method_id) REFERENCES withdrawal_methods(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Notification Templates
CREATE TABLE IF NOT EXISTS notification_templates (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    template_key VARCHAR(100) UNIQUE NOT NULL,
    subject VARCHAR(255) NOT NULL,
    email_body TEXT NOT NULL,
    sms_body TEXT NOT NULL,
    push_message TEXT NOT NULL,
    email_status ENUM('Active','Inactive') DEFAULT 'Active',
    sms_status ENUM('Active','Inactive') DEFAULT 'Active',
    push_status ENUM('Active','Inactive') DEFAULT 'Active',
    shortcodes TEXT NULL, -- JSON array of strings
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS tickets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ticket_uid VARCHAR(50) UNIQUE NOT NULL,
    user_id INT NULL,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL,
    subject VARCHAR(255) NOT NULL,
    priority ENUM('Low', 'Medium', 'High') DEFAULT 'Low',
    status ENUM('Open', 'Closed', 'Pending') DEFAULT 'Open',
    guest_token VARCHAR(100) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS ticket_replies (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ticket_id INT NOT NULL,
    sender_type ENUM('User', 'Staff') NOT NULL,
    sender_id INT NULL, -- references users.id or staff.id
    message TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (ticket_id) REFERENCES tickets(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Fixed Deposit Receipt (FDR) Tables
CREATE TABLE IF NOT EXISTS fdr_plans (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    interest_rate DECIMAL(5, 2) NOT NULL,
    installment_interval INT NOT NULL, -- In Days
    locked_days INT NOT NULL, -- In Days
    min_amount DECIMAL(15, 2) NOT NULL,
    max_amount DECIMAL(15, 2) NOT NULL,
    status ENUM('Active', 'Inactive') DEFAULT 'Active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS user_fdrs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    fdr_uid VARCHAR(50) UNIQUE NOT NULL,
    user_id INT NOT NULL,
    plan_id INT NOT NULL,
    amount DECIMAL(15, 2) NOT NULL,
    interest_rate DECIMAL(5, 2) NOT NULL,
    locked_until DATETIME NOT NULL,
    next_installment_date DATETIME NOT NULL,
    status ENUM('Running', 'Closed') DEFAULT 'Running',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (plan_id) REFERENCES fdr_plans(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS fdr_installments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    fdr_id INT NOT NULL,
    amount DECIMAL(15, 2) NOT NULL,
    installment_num INT NOT NULL,
    paid_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (fdr_id) REFERENCES user_fdrs(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Deposit Pension Scheme (DPS) Tables
CREATE TABLE IF NOT EXISTS dps_plans (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    installment_interval INT NOT NULL, -- In Days
    total_installment INT NOT NULL,
    per_installment DECIMAL(15, 2) NOT NULL,
    interest_rate DECIMAL(5, 2) NOT NULL,
    delay_charge_days INT NOT NULL,
    delay_fixed_charge DECIMAL(15, 2) NOT NULL,
    delay_percent_charge DECIMAL(5, 2) NOT NULL,
    status ENUM('Active', 'Inactive') DEFAULT 'Active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS user_dps (
    id INT AUTO_INCREMENT PRIMARY KEY,
    dps_uid VARCHAR(50) UNIQUE NOT NULL,
    user_id INT NOT NULL,
    plan_id INT NOT NULL,
    per_installment DECIMAL(15, 2) NOT NULL,
    interest_rate DECIMAL(5, 2) NOT NULL,
    total_installments INT NOT NULL,
    given_installments INT DEFAULT 0,
    delay_charge_days INT NOT NULL,
    delay_fixed_charge DECIMAL(15, 2) NOT NULL,
    delay_percent_charge DECIMAL(5, 2) NOT NULL,
    next_installment_date DATETIME NOT NULL,
    matured_at DATETIME NULL,
    status ENUM('Running', 'Late', 'Matured', 'Closed') DEFAULT 'Running',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (plan_id) REFERENCES dps_plans(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS dps_installments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    dps_id INT NOT NULL,
    amount DECIMAL(15, 2) NOT NULL,
    delay_charge DECIMAL(15, 2) DEFAULT 0.00,
    installment_num INT NOT NULL,
    paid_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (dps_id) REFERENCES user_dps(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Loan Management Module Tables
CREATE TABLE IF NOT EXISTS loan_plans (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    min_amount DECIMAL(15, 2) NOT NULL,
    max_amount DECIMAL(15, 2) NOT NULL,
    per_installment DECIMAL(5, 2) NOT NULL, -- Percentage of loan amount
    installment_interval INT NOT NULL, -- In Days
    total_installment INT NOT NULL,
    instructions TEXT NULL,
    delay_charge_days INT NOT NULL,
    delay_fixed_charge DECIMAL(15, 2) NOT NULL,
    delay_percent_charge DECIMAL(5, 2) NOT NULL,
    form_fields TEXT NULL, -- JSON array of dynamic fields
    status ENUM('Active', 'Inactive') DEFAULT 'Active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS user_loans (
    id INT AUTO_INCREMENT PRIMARY KEY,
    loan_uid VARCHAR(50) UNIQUE NOT NULL,
    user_id INT NOT NULL,
    plan_id INT NOT NULL,
    amount DECIMAL(15, 2) NOT NULL,
    per_installment DECIMAL(15, 2) NOT NULL, -- Calculated flat amount per installment
    total_installments INT NOT NULL,
    given_installments INT DEFAULT 0,
    delay_charge_days INT NOT NULL,
    delay_fixed_charge DECIMAL(15, 2) NOT NULL,
    delay_percent_charge DECIMAL(5, 2) NOT NULL,
    next_installment_date DATETIME NULL, -- Populated upon approval
    user_data TEXT NULL, -- JSON formatted responses to form fields
    status ENUM('Pending', 'Running', 'Late', 'Paid', 'Rejected') DEFAULT 'Pending',
    approved_by INT NULL,
    approved_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (plan_id) REFERENCES loan_plans(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS loan_installments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    loan_id INT NOT NULL,
    amount DECIMAL(15, 2) NOT NULL,
    delay_charge DECIMAL(15, 2) DEFAULT 0.00,
    installment_num INT NOT NULL,
    paid_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (loan_id) REFERENCES user_loans(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS password_resets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(100) NOT NULL,
    code VARCHAR(10) NOT NULL,
    is_staff TINYINT(1) DEFAULT 0,
    expires_at DATETIME NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY idx_reset_email (email),
    KEY idx_reset_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
