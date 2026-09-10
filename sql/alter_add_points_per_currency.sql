-- Migration: add points_per_currency to tbl_loyalty_programs
-- Run this against your database to add the missing column used by LoyaltyManager

ALTER TABLE `tbl_loyalty_programs`
  ADD COLUMN `points_per_currency` DECIMAL(10,4) NOT NULL DEFAULT 0.01 AFTER `is_active`;

-- Optional: set per-boutique values if you have specific rates
-- UPDATE tbl_loyalty_programs SET points_per_currency = 0.01 WHERE points_per_currency IS NULL;

-- Check that the column exists:
-- SELECT COLUMN_NAME, COLUMN_TYPE FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_NAME = 'tbl_loyalty_programs' AND COLUMN_NAME = 'points_per_currency' LIMIT 1;
