CREATE DATABASE IF NOT EXISTS hagbad_maamul
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE hagbad_maamul;

-- HAGBAD-MAAMUL COMPLETE MVP DATABASE
-- Includes Admin/Accountant accounts and separate Member Login accounts.
-- Import into phpMyAdmin after backing up any existing database with this name.

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS audit_logs;
DROP TABLE IF EXISTS settings;
DROP TABLE IF EXISTS notifications;
DROP TABLE IF EXISTS reminders;
DROP TABLE IF EXISTS payouts;
DROP TABLE IF EXISTS payout_schedules;
DROP TABLE IF EXISTS contributions;
DROP TABLE IF EXISTS payment_periods;
DROP TABLE IF EXISTS hagbad_members;
DROP TABLE IF EXISTS member_accounts;
DROP TABLE IF EXISTS members;
DROP TABLE IF EXISTS hagbads;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

-- 1. Admin, manager and accountant accounts
CREATE TABLE users (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(150) NOT NULL,
    username VARCHAR(80) NOT NULL UNIQUE,
    email VARCHAR(190) NULL UNIQUE,
    phone VARCHAR(30) NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('super_admin','admin','manager','accountant') NOT NULL DEFAULT 'admin',
    status ENUM('active','inactive','locked') NOT NULL DEFAULT 'active',
    last_login_at DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 2. Hagbad / Ayuuto groups
CREATE TABLE hagbads (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    description TEXT NULL,
    contribution_amount DECIMAL(12,2) NOT NULL,
    currency CHAR(3) NOT NULL DEFAULT 'USD',
    frequency ENUM('weekly','biweekly','monthly','custom') NOT NULL DEFAULT 'monthly',
    custom_frequency_days SMALLINT UNSIGNED NULL,
    start_date DATE NOT NULL,
    expected_end_date DATE NULL,
    payout_method ENUM('fixed_order','random','admin_assigned') NOT NULL DEFAULT 'fixed_order',
    late_fee DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    status ENUM('draft','active','paused','completed','cancelled') NOT NULL DEFAULT 'draft',
    created_by BIGINT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_hagbads_creator FOREIGN KEY (created_by) REFERENCES users(id),
    CHECK (contribution_amount > 0),
    CHECK (late_fee >= 0)
) ENGINE=InnoDB;

-- 3. Member personal information
CREATE TABLE members (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    member_code VARCHAR(30) NOT NULL UNIQUE,
    full_name VARCHAR(150) NOT NULL,
    phone VARCHAR(30) NOT NULL,
    email VARCHAR(190) NULL,
    address VARCHAR(255) NULL,
    emergency_contact_name VARCHAR(150) NULL,
    emergency_contact_phone VARCHAR(30) NULL,
    notes TEXT NULL,
    status ENUM('active','inactive','blocked') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_members_name (full_name),
    INDEX idx_members_phone (phone)
) ENGINE=InnoDB;

-- 4. Separate login account for each member
CREATE TABLE member_accounts (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    member_id BIGINT UNSIGNED NOT NULL UNIQUE,
    username VARCHAR(80) NOT NULL UNIQUE,
    email VARCHAR(190) NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    status ENUM('active','inactive','locked') NOT NULL DEFAULT 'active',
    last_login_at DATETIME NULL,
    password_changed_at DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_member_account_member FOREIGN KEY (member_id) REFERENCES members(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 5. Member participation in a specific Hagbad and their turn number
CREATE TABLE hagbad_members (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    hagbad_id BIGINT UNSIGNED NOT NULL,
    member_id BIGINT UNSIGNED NOT NULL,
    turn_number INT UNSIGNED NOT NULL,
    joined_at DATE NOT NULL,
    agreed_contribution DECIMAL(12,2) NOT NULL,
    status ENUM('active','withdrawn','completed','suspended') NOT NULL DEFAULT 'active',
    notes TEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_hagbad_member (hagbad_id, member_id),
    UNIQUE KEY uq_hagbad_turn (hagbad_id, turn_number),
    INDEX idx_hm_member (member_id),
    CONSTRAINT fk_hm_hagbad FOREIGN KEY (hagbad_id) REFERENCES hagbads(id),
    CONSTRAINT fk_hm_member FOREIGN KEY (member_id) REFERENCES members(id),
    CHECK (turn_number > 0),
    CHECK (agreed_contribution > 0)
) ENGINE=InnoDB;

-- 6. Payment cycles / periods
CREATE TABLE payment_periods (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    hagbad_id BIGINT UNSIGNED NOT NULL,
    period_number INT UNSIGNED NOT NULL,
    period_name VARCHAR(100) NULL,
    start_date DATE NOT NULL,
    due_date DATE NOT NULL,
    status ENUM('upcoming','open','closed') NOT NULL DEFAULT 'upcoming',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_period_number (hagbad_id, period_number),
    INDEX idx_period_due (due_date, status),
    CONSTRAINT fk_period_hagbad FOREIGN KEY (hagbad_id) REFERENCES hagbads(id),
    CHECK (due_date >= start_date)
) ENGINE=InnoDB;

-- 7. Contributions: supports multiple/partial payments in one period
CREATE TABLE contributions (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    hagbad_member_id BIGINT UNSIGNED NOT NULL,
    payment_period_id BIGINT UNSIGNED NOT NULL,
    amount DECIMAL(12,2) NOT NULL,
    payment_date DATETIME NOT NULL,
    payment_method ENUM('cash','mobile_money','bank_transfer','other') NOT NULL DEFAULT 'cash',
    transaction_reference VARCHAR(120) NULL,
    receipt_number VARCHAR(50) NOT NULL UNIQUE,
    received_by BIGINT UNSIGNED NOT NULL,
    status ENUM('pending','confirmed','reversed') NOT NULL DEFAULT 'confirmed',
    notes TEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_contribution_period (payment_period_id, status),
    INDEX idx_contribution_member (hagbad_member_id, payment_date),
    CONSTRAINT fk_contrib_hm FOREIGN KEY (hagbad_member_id) REFERENCES hagbad_members(id),
    CONSTRAINT fk_contrib_period FOREIGN KEY (payment_period_id) REFERENCES payment_periods(id),
    CONSTRAINT fk_contrib_receiver FOREIGN KEY (received_by) REFERENCES users(id),
    CHECK (amount > 0)
) ENGINE=InnoDB;

-- 8. Payout order and planned payout dates
CREATE TABLE payout_schedules (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    hagbad_id BIGINT UNSIGNED NOT NULL,
    payment_period_id BIGINT UNSIGNED NOT NULL,
    hagbad_member_id BIGINT UNSIGNED NOT NULL,
    payout_turn INT UNSIGNED NOT NULL,
    scheduled_date DATE NOT NULL,
    expected_amount DECIMAL(12,2) NOT NULL,
    status ENUM('scheduled','ready','paid','postponed','cancelled') NOT NULL DEFAULT 'scheduled',
    notes TEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_payout_period_turn (payment_period_id, payout_turn),
    UNIQUE KEY uq_payout_period_member (payment_period_id, hagbad_member_id),
    INDEX idx_payout_queue (hagbad_id, scheduled_date, status),
    CONSTRAINT fk_ps_hagbad FOREIGN KEY (hagbad_id) REFERENCES hagbads(id),
    CONSTRAINT fk_ps_period FOREIGN KEY (payment_period_id) REFERENCES payment_periods(id),
    CONSTRAINT fk_ps_member FOREIGN KEY (hagbad_member_id) REFERENCES hagbad_members(id),
    CHECK (payout_turn > 0),
    CHECK (expected_amount >= 0)
) ENGINE=InnoDB;

-- 9. Actual payout transactions
CREATE TABLE payouts (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    payout_schedule_id BIGINT UNSIGNED NOT NULL UNIQUE,
    amount DECIMAL(12,2) NOT NULL,
    payout_date DATETIME NOT NULL,
    payment_method ENUM('cash','mobile_money','bank_transfer','other') NOT NULL DEFAULT 'cash',
    transaction_reference VARCHAR(120) NULL,
    receipt_number VARCHAR(50) NOT NULL UNIQUE,
    paid_by BIGINT UNSIGNED NOT NULL,
    confirmed_by BIGINT UNSIGNED NULL,
    status ENUM('pending','confirmed','reversed') NOT NULL DEFAULT 'confirmed',
    notes TEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_payout_schedule FOREIGN KEY (payout_schedule_id) REFERENCES payout_schedules(id),
    CONSTRAINT fk_payout_paid_by FOREIGN KEY (paid_by) REFERENCES users(id),
    CONSTRAINT fk_payout_confirmed_by FOREIGN KEY (confirmed_by) REFERENCES users(id),
    CHECK (amount >= 0)
) ENGINE=InnoDB;

-- 10. Reminders
CREATE TABLE reminders (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    hagbad_id BIGINT UNSIGNED NOT NULL,
    hagbad_member_id BIGINT UNSIGNED NULL,
    payment_period_id BIGINT UNSIGNED NULL,
    payout_schedule_id BIGINT UNSIGNED NULL,
    reminder_type ENUM('payment_due','payment_overdue','payout_upcoming','general') NOT NULL,
    channel ENUM('system','sms','whatsapp','email') NOT NULL DEFAULT 'system',
    message TEXT NOT NULL,
    scheduled_at DATETIME NOT NULL,
    sent_at DATETIME NULL,
    status ENUM('scheduled','sent','failed','cancelled') NOT NULL DEFAULT 'scheduled',
    created_by BIGINT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_reminder_due (status, scheduled_at),
    CONSTRAINT fk_reminder_hagbad FOREIGN KEY (hagbad_id) REFERENCES hagbads(id),
    CONSTRAINT fk_reminder_member FOREIGN KEY (hagbad_member_id) REFERENCES hagbad_members(id),
    CONSTRAINT fk_reminder_period FOREIGN KEY (payment_period_id) REFERENCES payment_periods(id),
    CONSTRAINT fk_reminder_schedule FOREIGN KEY (payout_schedule_id) REFERENCES payout_schedules(id),
    CONSTRAINT fk_reminder_creator FOREIGN KEY (created_by) REFERENCES users(id)
) ENGINE=InnoDB;

-- 11. Admin and member notifications
CREATE TABLE notifications (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NULL,
    member_id BIGINT UNSIGNED NULL,
    title VARCHAR(180) NOT NULL,
    message TEXT NOT NULL,
    notification_type ENUM('info','success','warning','payment','payout','system') NOT NULL DEFAULT 'info',
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    read_at DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_notification_user_read (user_id, is_read, created_at),
    INDEX idx_notification_member_read (member_id, is_read, created_at),
    CONSTRAINT fk_notification_user FOREIGN KEY (user_id) REFERENCES users(id),
    CONSTRAINT fk_notification_member FOREIGN KEY (member_id) REFERENCES members(id)
) ENGINE=InnoDB;

-- 12. Audit log
CREATE TABLE audit_logs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NULL,
    action VARCHAR(100) NOT NULL,
    entity_type VARCHAR(80) NOT NULL,
    entity_id BIGINT UNSIGNED NULL,
    old_values JSON NULL,
    new_values JSON NULL,
    ip_address VARCHAR(45) NULL,
    user_agent VARCHAR(255) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_audit_entity (entity_type, entity_id),
    INDEX idx_audit_user_date (user_id, created_at),
    CONSTRAINT fk_audit_user FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB;

-- 13. System settings
CREATE TABLE settings (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) NOT NULL UNIQUE,
    setting_value TEXT NULL,
    description VARCHAR(255) NULL,
    updated_by BIGINT UNSIGNED NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_settings_user FOREIGN KEY (updated_by) REFERENCES users(id)
) ENGINE=InnoDB;

INSERT INTO settings (setting_key, setting_value, description) VALUES
('app_name', 'Hagbad-Maamul', 'System name'),
('default_currency', 'USD', 'Default currency'),
('timezone', 'Africa/Mogadishu', 'Application timezone'),
('receipt_prefix', 'HGB', 'Receipt prefix'),
('reminders_enabled', '1', 'Enable reminder system');
