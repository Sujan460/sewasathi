-- SewaSathi — add CV upload for professionals
-- Run ONCE in phpMyAdmin's SQL tab against your existing database.
-- Fresh installs already have this in schema.sql — no need to run this too.

USE sewasathi;

ALTER TABLE workers ADD COLUMN cv_document VARCHAR(255) NULL AFTER citizenship_doc;
