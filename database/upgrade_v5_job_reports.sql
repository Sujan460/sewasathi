-- SewaSathi — add job completion reports
-- Run ONCE in phpMyAdmin's SQL tab against your existing database.
-- Fresh installs already have this in schema.sql — no need to run this too.

USE sewasathi;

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
