# 🏦 ApexBank - Banking & Financial Management Platform

ApexBank is a modern, feature-rich Online Banking, Microfinance, and Financial Management Platform built with PHP, MySQL, and Tailwind CSS. It offers an end-to-end banking solution for users and administrators, complete with savings schemes, fixed deposits, loan management, virtual debit card issuance, multi-gateway deposits, manual/automatic withdrawals, KYC verification, and full administration controls.

---

## 🚀 Key Features

### 👤 User Portal & Banking Dashboard (`/dashboard`)
- **Account Dashboard**: Overview of account balance, account number, recent transactions, and account security status.
- **Deposit System**: Flexible money deposit supporting automatic & manual payment gateways (Stripe, PayPal, Bank Transfer, Crypto) with proof-of-receipt uploads.
- **Withdrawal Engine**: Multi-currency withdrawal requests with configurable minimum/maximum limits and processing fees.
- **Fixed Deposit Receipts (FDR)**: Investment plans with automated compound interest payouts and maturity tracking.
- **Deposit Pension Scheme (DPS)**: Term savings plans featuring periodic installment debits and automated late-fee penalty handling.
- **Loan Management**: Multi-tier loan application system with customizable forms, installment payment schedules, and delay fee charges.
- **Virtual Debit Cards**: Issue virtual Visa, Mastercard, or Verve cards with monthly spending limits, issue fees, and instant freeze/unfreeze controls.
- **Money Transfers**: Fast internal account-to-account funds transfers.
- **KYC & Security**: Identity verification portal with document upload workflows, 2FA security toggles, and detailed login session history audit.
- **Support Ticketing**: Interactive helpdesk ticket system with priority levels and direct communication with banking staff.
- **Referral Program**: Multi-tier affiliate referral commission tracking system.

---

### 🛡️ Administration Console (`/admin`)
- **Executive Dashboard**: Real-time financial metrics, deposit/withdrawal summaries, active user stats, and system performance overview.
- **User Management**: View, manage, edit user accounts, adjust balances, ban/unban members, and audit KYC document submissions.
- **Staff & Role Management**: Granular Role-Based Access Control (RBAC) with custom permissions, branch officer assignments, and staff activity logs.
- **Branch Management**: System to manage physical bank branches, routing numbers, SWIFT codes, branch staff, and regional office profiles.
- **Financial Scheme Builders**:
  - **FDR Plans**: Configure interest rates, locked durations, and payout intervals.
  - **DPS Plans**: Setup total installment terms, per-installment amounts, and delay penalties.
  - **Loan Plans**: Set min/max loan limits, dynamic application fields, installment calculations, and late charges.
- **Gateway & Payment Manager**: Configure automatic and manual deposit gateways and withdrawal methods with custom credentials and input forms.
- **Transaction Processing**: Review, approve, or reject pending deposit receipts, withdrawal applications, and loan requests.
- **Cron Automation Scheduler**: Command center to monitor and manually trigger recurring background jobs (FDR interest payouts, DPS installment sweeps, loan auto-debiting, and cloud database backups).
- **CMS & System Customization**: Complete control over site branding, theme colors, landing page content, localization, email notification templates, and system settings.

---

## 🛠️ Tech Stack & Requirements

### Tech Stack
- **Backend Core**: PHP 8.x (Native PDO, Session Management, Object-Oriented Patterns)
- **Database**: MySQL 5.7+ / MariaDB 10.4+ (InnoDB, Foreign Key Constraints, Transactions)
- **Frontend**: HTML5, Tailwind CSS, JavaScript, jQuery, FontAwesome Icons
- **Email & Automation**: PHPMailer / Native Mail Helper, Cron Job Engine

### Server Prerequisites
- **Web Server**: Apache 2.4+ / Nginx (XAMPP, Laragon, or Linux LEMP/LAMP stack)
- **PHP Extensions Required**: `pdo_mysql`, `curl`, `mbstring`, `json`, `openssl`, `fileinfo`

---

## 📁 Directory Structure

```gfm
payment/
├── admin/                     # Administrator Console & Management Modules
│   ├── branches.php           # Branch management & officer assignments
│   ├── cards.php              # Global virtual card administration
│   ├── cms.php                # Content management system page editor
│   ├── cron.php               # Background automation task manager
│   ├── deposits.php           # Deposit transaction reviews & approvals
│   ├── dps_manage.php         # DPS scheme administration
│   ├── fdrs.php               # Fixed Deposit Receipt management
│   ├── gateways.php           # Payment gateway configuration
│   ├── index.php              # Admin dashboard overview
│   ├── loans.php              # Loan application review & approvals
│   ├── notifications.php      # System notification template manager
│   ├── plans.php              # FDR, DPS & Loan plan scheme builder
│   ├── settings.php           # System & security configuration
│   ├── staff.php              # Staff members & RBAC roles management
│   ├── users.php              # User accounts directory & audit
│   └── withdrawals.php        # Withdrawal request management
├── assets/                    # Static UI Assets (CSS, JS, Images, Fonts)
├── dashboard/                 # User Account Portal & Financial Services
│   ├── analytics.php          # User transaction analytics & reports
│   ├── cards.php              # Virtual debit card request & controls
│   ├── deposit.php            # Deposit funds via payment gateways
│   ├── dps_list.php           # Active DPS savings subscriptions
│   ├── dps_plans.php          # Available DPS investment options
│   ├── fdr_list.php           # Active FDR deposits
│   ├── fdr_plans.php          # Fixed deposit plans list
│   ├── index.php              # Main user account summary dashboard
│   ├── loan_plans.php         # Available loan schemes
│   ├── loans.php              # Active user loans & repayment tracking
│   ├── savings.php            # Savings overview & targets
│   ├── security.php           # 2FA setup, password changes & login history
│   ├── settings.php           # User profile & contact preferences
│   ├── ticket.php             # Support ticket view & chat thread
│   ├── tickets.php            # Support tickets list & submission
│   └── withdrawal.php        # Withdrawal request submission
├── database/                  # Schema & Migration Files
│   ├── migrate.php            # Web-based database migration utility
│   └── migration.sql          # Complete DDL SQL schema
├── includes/                  # Global Layouts, Helpers & Configuration
│   ├── admin-header.php       # Admin top navigation header
│   ├── admin-sidebar.php      # Admin sidebar navigation
│   ├── admin_auth_check.php   # Admin session authentication middleware
│   ├── auth_check.php         # User authentication check middleware
│   ├── cms_data.json          # Default landing page CMS text content
│   ├── dashboard-header.php   # User portal header
│   ├── dashboard-sidebar.php  # User portal sidebar navigation
│   ├── db_connect.php         # PDO Database Connection Handler
│   ├── footer.php             # Public pages footer
│   ├── head.php               # HTML head meta tags & asset imports
│   ├── header.php             # Public navbar header
│   ├── mail_helper.php        # Mail dispatch helper utility
│   └── settings_data.json     # Default system configuration parameters
├── about.php                  # Company information page
├── blog.php                   # News & banking updates
├── contact.php                # Contact us form
├── faq.php                    # Frequently Asked Questions
├── features.php               # Platform features showcase
├── forgot-password.php        # Password recovery page
├── index.php                  # Main public landing page
├── kyc-info.php               # KYC compliance guidelines page
├── login.php                  # Portal login page
├── register.php               # Account registration page
├── referral.php               # Affiliate referral portal
├── security-info.php          # Banking security information
├── services.php               # Overview of banking services
├── ticket.php                 # Guest support ticket system
└── README.md                  # Project documentation
```

---

## ⚡ Quick Setup & Installation

### 1. Clone or Extract Project
Place the project repository inside your local web server's root folder:
- **XAMPP**: `C:\xampp\htdocs\payment\`
- **Laragon**: `C:\laragon\www\payment\`

### 2. Configure Database Connection
1. Open your MySQL manager (e.g. phpMyAdmin, HeidiSQL, or MySQL CLI).
2. Create a new database named `apexbank`:
   ```sql
   CREATE DATABASE apexbank CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```
3. Update database credentials in [`includes/db_connect.php`](file:///c:/Users/rexag/Desktop/xampp8.2/htdocs/payment/includes/db_connect.php):
   ```php
   $db_host = 'localhost';
   $db_user = 'root';
   $db_pass = ''; // your MySQL password
   $db_name = 'apexbank';
   ```

### 3. Run Database Migrations
Choose one of the following methods to populate the database tables:
- **Option A (Browser Migration Utility)**:
  Navigate to `http://localhost/payment/database/migrate.php` in your browser to automatically execute the migration schema.
- **Option B (Direct Import)**:
  Import the SQL file [`database/migration.sql`](file:///c:/Users/rexag/Desktop/xampp8.2/htdocs/payment/database/migration.sql) directly into your `apexbank` database.

---

## ⚙️ Cron Job Setup (Automation)

To automate yield payouts, interest calculation, DPS installment auto-debits, and loan late fees, set up a server cron job or task scheduler targeting the cron runner scripts:

```bash
# FDR Interest Payouts & Pension Yields (Daily at Midnight)
0 0 * * * php /path/to/payment/admin/run_cron_task.php task=fdr

# DPS Autopay & Penalty Sweeps (Every 15 minutes)
*/15 * * * * php /path/to/payment/admin/run_cron_task.php task=dps

# Loan Auto-Debit & Installment Processing (Monthly on the 1st)
0 0 1 * * php /path/to/payment/admin/run_cron_task.php task=loan
```

*Note: You can also manually trigger cron tasks at any time from the **Cron Job Scheduler** in the Admin Console (`/admin/cron.php`).*

---

## 🔒 Security Best Practices

- Change default administrator credentials immediately after setup.
- Enable **Force SSL** and **2FA Authentication** in system settings (`/admin/settings.php`).
- Ensure sensitive file permissions are restricted on production web servers.
- Configure SMTP settings in [`includes/mail_helper.php`](file:///c:/Users/rexag/Desktop/xampp8.2/htdocs/payment/includes/mail_helper.php) for password reset emails and OTP delivery.

---

## 📄 License & Attribution

ApexBank is developed for financial institution simulation, microfinance operations, and banking management. All rights reserved.
