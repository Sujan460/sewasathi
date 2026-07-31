-- SewaSathi — Upgrade v2: Commission + Membership
-- Run this ONCE in phpMyAdmin (SQL tab, with `sewasathi` selected) against
-- your EXISTING database. It only adds new tables/columns — it does not
-- touch your existing users, bookings, or payments.

USE sewasathi;

-- ---------------------------------------------------------------
-- Commission: extend payments with a platform cut + worker payout.
-- Existing rows get commission_rate=10.00 as the default, then a quick
-- backfill computes their split so old test payments aren't left at zero.
-- ---------------------------------------------------------------
ALTER TABLE payments
    ADD COLUMN commission_rate    DECIMAL(5,2)  NOT NULL DEFAULT 10.00 AFTER amount,
    ADD COLUMN platform_commission DECIMAL(10,2) NOT NULL DEFAULT 0    AFTER commission_rate,
    ADD COLUMN worker_payout       DECIMAL(10,2) NOT NULL DEFAULT 0    AFTER platform_commission;

UPDATE payments
SET platform_commission = ROUND(amount * commission_rate / 100, 2),
    worker_payout        = amount - ROUND(amount * commission_rate / 100, 2)
WHERE status = 'complete';

-- ---------------------------------------------------------------
-- Membership plans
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

-- ---------------------------------------------------------------
-- Which membership a customer currently has
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS user_memberships (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    user_id     INT NOT NULL,
    plan_id     INT NOT NULL,
    status      ENUM('active','expired') NOT NULL DEFAULT 'active',
    started_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    expires_at  DATETIME NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (plan_id) REFERENCES membership_plans(id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------
-- Membership payments (separate from booking payments — same eSewa
-- pattern, kept in its own table so the already-working booking payment
-- flow isn't touched)
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS membership_payments (
    id                INT AUTO_INCREMENT PRIMARY KEY,
    user_id           INT NOT NULL,
    plan_id           INT NOT NULL,
    transaction_uuid  VARCHAR(64) NOT NULL UNIQUE,
    amount            DECIMAL(10,2) NOT NULL,
    status            ENUM('pending','complete','failed') NOT NULL DEFAULT 'pending',
    esewa_ref_id      VARCHAR(64) NULL,
    raw_response      TEXT NULL,
    created_at        TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    paid_at           TIMESTAMP NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (plan_id) REFERENCES membership_plans(id)
) ENGINE=InnoDB;
