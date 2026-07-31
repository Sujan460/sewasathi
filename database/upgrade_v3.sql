-- SewaSathi — Upgrade v3
-- Run ONCE in phpMyAdmin's SQL tab against your EXISTING database.
-- Adds: manual eSewa payment verification, worker subscriptions + commission
-- override, wallet/withdrawals, warranty claims, contact messages.
-- Does not touch existing users/bookings/payments data.

USE sewasathi;

-- ---------------------------------------------------------------
-- Manual eSewa payment verification fields (booking payments)
-- Booking payments now default to 'esewa_manual': customer pays your real
-- eSewa ID via the app/QR, submits a reference number, admin verifies.
-- The old 'esewa' (automated ePay v2) method still exists in the code for
-- whenever you get real merchant API credentials — see README.
-- ---------------------------------------------------------------
ALTER TABLE payments
    MODIFY COLUMN method ENUM('esewa','esewa_manual','cash') NOT NULL DEFAULT 'esewa_manual',
    ADD COLUMN proof_reference   VARCHAR(100) NULL AFTER raw_response,
    ADD COLUMN proof_image       VARCHAR(255) NULL AFTER proof_reference,
    ADD COLUMN verified_by       INT NULL AFTER proof_image,
    ADD COLUMN rejection_reason  VARCHAR(255) NULL AFTER verified_by,
    ADD CONSTRAINT fk_payments_verified_by FOREIGN KEY (verified_by) REFERENCES users(id);

ALTER TABLE membership_payments
    MODIFY COLUMN status ENUM('pending','complete','failed') NOT NULL DEFAULT 'pending',
    ADD COLUMN method            ENUM('esewa','esewa_manual') NOT NULL DEFAULT 'esewa_manual' AFTER amount,
    ADD COLUMN proof_reference   VARCHAR(100) NULL AFTER raw_response,
    ADD COLUMN proof_image       VARCHAR(255) NULL AFTER proof_reference,
    ADD COLUMN verified_by       INT NULL AFTER proof_image,
    ADD COLUMN rejection_reason  VARCHAR(255) NULL AFTER verified_by,
    ADD CONSTRAINT fk_mem_payments_verified_by FOREIGN KEY (verified_by) REFERENCES users(id);

-- ---------------------------------------------------------------
-- Warranty: every completed booking gets a 15-day window to raise a claim.
-- warranty_expires_at is set by api/booking/update_status.php the moment a
-- booking becomes 'completed'.
-- ---------------------------------------------------------------
ALTER TABLE bookings ADD COLUMN warranty_expires_at DATE NULL AFTER status;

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
-- Worker subscription plans (Basic / Premium) — separate from the
-- customer membership plans above. Premium sets commission_override_percent
-- to 0, meaning that worker keeps 100% of every booking instead of the
-- platform's default 10% cut. NULL override = use the platform default.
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
-- Wallet / withdrawals. There's no separate "balance" column on purpose —
-- available balance is always computed live from SUM(payments.worker_payout)
-- minus SUM(withdrawal_requests) so it can never drift out of sync with
-- the actual payment records (see api/wallet/summary.php).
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
-- Expiry notifications: lets the app notify a customer/worker exactly
-- once when their membership/subscription is about to expire, without
-- needing a real cron job (see app/ExpiryNotifier.php). Only needed on
-- user_memberships since worker_subscriptions above already has it as a
-- new table in this same script.
-- ---------------------------------------------------------------
ALTER TABLE user_memberships ADD COLUMN notified_expiring TINYINT(1) NOT NULL DEFAULT 0;
