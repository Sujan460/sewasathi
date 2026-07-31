-- SewaSathi — Full Schema (v3)
-- Import into phpMyAdmin. Creates database `sewasathi` and all tables.
-- If you already have a v1/v2 database with data in it, use
-- database/upgrade_v3.sql instead — this file is for FRESH installs only.

CREATE DATABASE IF NOT EXISTS sewasathi CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE sewasathi;

-- ---------------------------------------------------------------
-- Users (customers, workers, admin all live here; role separates them)
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    name          VARCHAR(100)  NOT NULL,
    email         VARCHAR(150)  NOT NULL UNIQUE,
    phone         VARCHAR(20)   NULL,
    password_hash VARCHAR(255)  NOT NULL,
    role          ENUM('customer','worker','admin') NOT NULL DEFAULT 'customer',
    status        ENUM('pending','active','suspended') NOT NULL DEFAULT 'pending',
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------------
-- OTP verification (email verification + password reset)
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS otp_verifications (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    user_id     INT NOT NULL,
    otp_code    VARCHAR(6) NOT NULL,
    purpose     ENUM('registration','password_reset') NOT NULL DEFAULT 'registration',
    expires_at  DATETIME NOT NULL,
    verified    TINYINT(1) NOT NULL DEFAULT 0,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------
-- Service categories (Electrician, Plumber, ...)
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS service_categories (
    id       INT AUTO_INCREMENT PRIMARY KEY,
    name     VARCHAR(80) NOT NULL UNIQUE,
    icon     VARCHAR(10) DEFAULT '🔧',
    status   ENUM('active','inactive') NOT NULL DEFAULT 'active'
) ENGINE=InnoDB;

INSERT INTO service_categories (name, icon) VALUES
    ('Electrician', '⚡'), ('Plumber', '🚿'), ('Carpenter', '🪚'),
    ('Painter', '🖌️'), ('Cleaner', '🧹'), ('Mechanic', '🔧'),
    ('Appliance Repair', '🔌')
ON DUPLICATE KEY UPDATE name = VALUES(name);

-- ---------------------------------------------------------------
-- Worker profile (extends a user with role='worker')
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS workers (
    id                  INT AUTO_INCREMENT PRIMARY KEY,
    user_id             INT NOT NULL UNIQUE,
    profession          VARCHAR(100) NOT NULL,
    experience_years    TINYINT UNSIGNED DEFAULT 0,
    hourly_rate         DECIMAL(10,2) NOT NULL DEFAULT 0,
    bio                 TEXT NULL,
    service_area        VARCHAR(150) NULL,
    citizenship_doc     VARCHAR(255) NULL,
    cv_document         VARCHAR(255) NULL,
    profile_photo       VARCHAR(255) NULL,
    verification_status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
    rejection_reason    VARCHAR(255) NULL,
    is_available        TINYINT(1) NOT NULL DEFAULT 1,
    rating_avg          DECIMAL(3,2) NOT NULL DEFAULT 0,
    rating_count        INT NOT NULL DEFAULT 0,
    created_at          TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Which categories a worker offers (many-to-many)
CREATE TABLE IF NOT EXISTS worker_services (
    worker_id   INT NOT NULL,
    category_id INT NOT NULL,
    PRIMARY KEY (worker_id, category_id),
    FOREIGN KEY (worker_id) REFERENCES workers(id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES service_categories(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------
-- Bookings
-- warranty_expires_at is set when a booking becomes 'completed' (15 days
-- from that point — see api/booking/update_status.php).
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS bookings (
    id                   INT AUTO_INCREMENT PRIMARY KEY,
    customer_id          INT NOT NULL,
    worker_id            INT NOT NULL,
    category_id          INT NOT NULL,
    description          TEXT NULL,
    address              VARCHAR(255) NOT NULL,
    booking_date         DATE NOT NULL,
    booking_time         TIME NOT NULL,
    amount               DECIMAL(10,2) NOT NULL DEFAULT 0,
    status               ENUM('pending','accepted','rejected','on_the_way','in_progress','completed','cancelled')
                         NOT NULL DEFAULT 'pending',
    warranty_expires_at  DATE NULL,
    created_at           TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at           TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES users(id)        ON DELETE CASCADE,
    FOREIGN KEY (worker_id)   REFERENCES workers(id)       ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES service_categories(id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------
-- Job completion reports — filled out by the worker when marking a
-- booking completed. A transparency record (what was done, cost
-- breakdown) visible to the customer and admin. Deliberately kept
-- separate from bookings.amount (the actual payment amount) — this is
-- a report, not a payment instruction.
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS job_reports (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    booking_id     INT NOT NULL UNIQUE,
    worker_id      INT NOT NULL,
    work_done      TEXT NOT NULL,
    changes_made   TEXT NULL,
    labour_cost    DECIMAL(10,2) NOT NULL DEFAULT 0,
    material_cost  DECIMAL(10,2) NOT NULL DEFAULT 0,
    total_charge   DECIMAL(10,2) NOT NULL DEFAULT 0,
    created_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE,
    FOREIGN KEY (worker_id)  REFERENCES workers(id)  ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------
-- Payments
-- Default method is 'esewa_manual': customer pays the platform's real
-- eSewa ID/QR directly in their own eSewa app, then submits a reference
-- number here for an admin to verify. 'esewa' (automated ePay v2, signed
-- API request) is kept in the codebase for when real merchant credentials
-- are available — see README. commission_rate/platform_commission/
-- worker_payout implement the platform's cut of every completed booking.
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS payments (
    id                    INT AUTO_INCREMENT PRIMARY KEY,
    booking_id            INT NOT NULL,
    transaction_uuid      VARCHAR(64) NOT NULL UNIQUE,
    amount                DECIMAL(10,2) NOT NULL,
    commission_rate       DECIMAL(5,2)  NOT NULL DEFAULT 10.00,
    platform_commission   DECIMAL(10,2) NOT NULL DEFAULT 0,
    worker_payout         DECIMAL(10,2) NOT NULL DEFAULT 0,
    method                ENUM('esewa','esewa_manual','cash') NOT NULL DEFAULT 'esewa_manual',
    esewa_ref_id          VARCHAR(64) NULL,
    status                ENUM('pending','complete','failed') NOT NULL DEFAULT 'pending',
    raw_response          TEXT NULL,
    proof_reference       VARCHAR(100) NULL,
    proof_image           VARCHAR(255) NULL,
    verified_by           INT NULL,
    rejection_reason      VARCHAR(255) NULL,
    created_at            TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    paid_at               TIMESTAMP NULL,
    FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE,
    FOREIGN KEY (verified_by) REFERENCES users(id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------
-- Warranty claims (15-day window after a booking completes)
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS warranty_claims (
    id                 INT AUTO_INCREMENT PRIMARY KEY,
    booking_id         INT NOT NULL,
    customer_id        INT NOT NULL,
    worker_id          INT NOT NULL,
    issue_description  TEXT NOT NULL,
    status             ENUM('open','resolved','rejected') NOT NULL DEFAULT 'open',
    admin_note         VARCHAR(255) NULL,
    created_at         TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    resolved_at        TIMESTAMP NULL,
    FOREIGN KEY (booking_id)  REFERENCES bookings(id) ON DELETE CASCADE,
    FOREIGN KEY (customer_id) REFERENCES users(id)    ON DELETE CASCADE,
    FOREIGN KEY (worker_id)   REFERENCES workers(id)  ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------
-- Reviews
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS reviews (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    booking_id  INT NOT NULL UNIQUE,
    worker_id   INT NOT NULL,
    customer_id INT NOT NULL,
    rating      TINYINT UNSIGNED NOT NULL,
    comment     TEXT NULL,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (booking_id)  REFERENCES bookings(id) ON DELETE CASCADE,
    FOREIGN KEY (worker_id)   REFERENCES workers(id)  ON DELETE CASCADE,
    FOREIGN KEY (customer_id) REFERENCES users(id)    ON DELETE CASCADE,
    CONSTRAINT chk_rating CHECK (rating BETWEEN 1 AND 5)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------
-- Customer membership plans (Free / Premium)
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS membership_plans (
    id                INT AUTO_INCREMENT PRIMARY KEY,
    name              VARCHAR(50) NOT NULL,
    price             DECIMAL(10,2) NOT NULL,
    duration_days     INT NOT NULL DEFAULT 30,
    discount_percent  TINYINT UNSIGNED NOT NULL DEFAULT 0,
    perks             VARCHAR(255) NULL,
    status            ENUM('active','inactive') NOT NULL DEFAULT 'active'
) ENGINE=InnoDB;

INSERT INTO membership_plans (name, price, duration_days, discount_percent, perks) VALUES
    ('Free',    0,   36500, 0,  'Standard booking, pay per service'),
    ('Premium', 499, 30,    10, '10% off every booking, priority support')
ON DUPLICATE KEY UPDATE name = VALUES(name);

CREATE TABLE IF NOT EXISTS user_memberships (
    id                INT AUTO_INCREMENT PRIMARY KEY,
    user_id           INT NOT NULL,
    plan_id           INT NOT NULL,
    status            ENUM('active','expired') NOT NULL DEFAULT 'active',
    started_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    expires_at        DATETIME NOT NULL,
    notified_expiring TINYINT(1) NOT NULL DEFAULT 0,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (plan_id) REFERENCES membership_plans(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS membership_payments (
    id                INT AUTO_INCREMENT PRIMARY KEY,
    user_id           INT NOT NULL,
    plan_id           INT NOT NULL,
    transaction_uuid  VARCHAR(64) NOT NULL UNIQUE,
    amount            DECIMAL(10,2) NOT NULL,
    method            ENUM('esewa','esewa_manual') NOT NULL DEFAULT 'esewa_manual',
    status            ENUM('pending','complete','failed') NOT NULL DEFAULT 'pending',
    esewa_ref_id      VARCHAR(64) NULL,
    raw_response      TEXT NULL,
    proof_reference   VARCHAR(100) NULL,
    proof_image       VARCHAR(255) NULL,
    verified_by       INT NULL,
    rejection_reason  VARCHAR(255) NULL,
    created_at        TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    paid_at           TIMESTAMP NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (plan_id) REFERENCES membership_plans(id),
    FOREIGN KEY (verified_by) REFERENCES users(id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------
-- Worker subscription plans (Basic / Premium — separate from customer
-- membership above). Premium sets commission_override_percent=0, meaning
-- that worker keeps 100% instead of the platform's default 10% cut.
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS worker_subscription_plans (
    id                          INT AUTO_INCREMENT PRIMARY KEY,
    name                        VARCHAR(50) NOT NULL,
    price                       DECIMAL(10,2) NOT NULL,
    duration_days               INT NOT NULL DEFAULT 30,
    commission_override_percent DECIMAL(5,2) NULL,
    perks                       VARCHAR(255) NULL,
    status                      ENUM('active','inactive') NOT NULL DEFAULT 'active'
) ENGINE=InnoDB;

INSERT INTO worker_subscription_plans (name, price, duration_days, commission_override_percent, perks) VALUES
    ('Free',    0,   36500, NULL, 'Standard listing, 10% platform commission applies'),
    ('Basic',   200, 30,    NULL, 'Higher search ranking, verified badge boost, more service listings, promotional features'),
    ('Premium', 900, 30,    0,    'Everything in Basic, plus 0% commission — you keep 100% of every booking')
ON DUPLICATE KEY UPDATE name = VALUES(name);

CREATE TABLE IF NOT EXISTS worker_subscriptions (
    id                INT AUTO_INCREMENT PRIMARY KEY,
    worker_id         INT NOT NULL,
    plan_id           INT NOT NULL,
    status            ENUM('active','expired') NOT NULL DEFAULT 'active',
    started_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    expires_at        DATETIME NOT NULL,
    notified_expiring TINYINT(1) NOT NULL DEFAULT 0,
    FOREIGN KEY (worker_id) REFERENCES workers(id) ON DELETE CASCADE,
    FOREIGN KEY (plan_id)   REFERENCES worker_subscription_plans(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS worker_subscription_payments (
    id                INT AUTO_INCREMENT PRIMARY KEY,
    worker_id         INT NOT NULL,
    plan_id           INT NOT NULL,
    transaction_uuid  VARCHAR(64) NOT NULL UNIQUE,
    amount            DECIMAL(10,2) NOT NULL,
    method            ENUM('esewa','esewa_manual') NOT NULL DEFAULT 'esewa_manual',
    status            ENUM('pending','complete','failed') NOT NULL DEFAULT 'pending',
    proof_reference   VARCHAR(100) NULL,
    proof_image       VARCHAR(255) NULL,
    verified_by       INT NULL,
    rejection_reason  VARCHAR(255) NULL,
    created_at        TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    paid_at           TIMESTAMP NULL,
    FOREIGN KEY (worker_id) REFERENCES workers(id) ON DELETE CASCADE,
    FOREIGN KEY (plan_id)   REFERENCES worker_subscription_plans(id),
    FOREIGN KEY (verified_by) REFERENCES users(id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------
-- Wallet / withdrawals — there's no stored "balance" column on purpose.
-- Available balance is always computed live from
-- SUM(payments.worker_payout) minus SUM(withdrawal_requests), so it can
-- never drift out of sync with the underlying payment records
-- (see api/wallet/summary.php).
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS withdrawal_requests (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    worker_id        INT NOT NULL,
    amount           DECIMAL(10,2) NOT NULL,
    method           ENUM('esewa','bank') NOT NULL DEFAULT 'esewa',
    account_details  VARCHAR(255) NOT NULL,
    status           ENUM('pending','approved','rejected','paid') NOT NULL DEFAULT 'pending',
    admin_note       VARCHAR(255) NULL,
    requested_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    processed_at     TIMESTAMP NULL,
    FOREIGN KEY (worker_id) REFERENCES workers(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------
-- Contact Us submissions
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS contact_messages (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    name       VARCHAR(100) NOT NULL,
    email      VARCHAR(150) NOT NULL,
    subject    VARCHAR(150) NOT NULL,
    message    TEXT NOT NULL,
    status     ENUM('new','read','resolved') NOT NULL DEFAULT 'new',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------------
-- Notifications
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS notifications (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    user_id    INT NOT NULL,
    title      VARCHAR(150) NOT NULL,
    message    VARCHAR(255) NOT NULL,
    is_read    TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------
-- Seed one admin account so you can log in immediately.
-- Email: admin@sewasathi.com   Password: Admin@123
-- (hash below is password_hash('Admin@123', PASSWORD_BCRYPT))
-- ---------------------------------------------------------------
INSERT INTO users (name, email, password_hash, role, status)
VALUES ('SewaSathi Admin', 'admin@sewasathi.com',
        '$2y$10$F3uymWNrLrvhNt4o1uX2zeUdDrjTFR60fs9xT7PCeZgFSvnSvWpNu',
        'admin', 'active')
ON DUPLICATE KEY UPDATE email = VALUES(email);
