-- Migration: add active column to tbl_live_product_variants
-- Run in MySQL/MariaDB client:
-- ALTER TABLE tbl_live_product_variants ADD COLUMN `active` TINYINT(1) NOT NULL DEFAULT 1 AFTER `price_live`;

/*
Example:

USE your_database_name;
ALTER TABLE tbl_live_product_variants
  ADD COLUMN `active` TINYINT(1) NOT NULL DEFAULT 1 AFTER `price_live`;

*/
