-- NOURU checkout delivery and MaxiCash metadata.
-- Additive and safe to run more than once on MariaDB/MySQL versions supporting IF NOT EXISTS.

ALTER TABLE tbl_customer
    ADD COLUMN IF NOT EXISTS delivery_province VARCHAR(160) NULL AFTER delivery_country;

ALTER TABLE tbl_shipping_rules
    ADD COLUMN IF NOT EXISTS province_name VARCHAR(160) NULL AFTER country_id,
    ADD COLUMN IF NOT EXISTS quartier_name VARCHAR(160) NULL AFTER commune_id,
    ADD COLUMN IF NOT EXISTS pickup_point VARCHAR(255) NULL AFTER quartier_name,
    ADD COLUMN IF NOT EXISTS estimated_days_min INT NULL AFTER pickup_point,
    ADD COLUMN IF NOT EXISTS estimated_days_max INT NULL AFTER estimated_days_min;

ALTER TABLE tbl_payment
    ADD COLUMN IF NOT EXISTS currency VARCHAR(10) NOT NULL DEFAULT 'CDF' AFTER paid_amount,
    ADD COLUMN IF NOT EXISTS shipping_amount DECIMAL(16,2) NOT NULL DEFAULT 0 AFTER currency,
    ADD COLUMN IF NOT EXISTS shipping_address TEXT NULL AFTER shipping_amount,
    ADD COLUMN IF NOT EXISTS shipping_country VARCHAR(160) NULL AFTER shipping_address,
    ADD COLUMN IF NOT EXISTS shipping_province VARCHAR(160) NULL AFTER shipping_country,
    ADD COLUMN IF NOT EXISTS shipping_city VARCHAR(160) NULL AFTER shipping_province,
    ADD COLUMN IF NOT EXISTS shipping_commune VARCHAR(160) NULL AFTER shipping_city,
    ADD COLUMN IF NOT EXISTS shipping_quartier VARCHAR(160) NULL AFTER shipping_commune,
    ADD COLUMN IF NOT EXISTS pickup_point VARCHAR(255) NULL AFTER shipping_quartier,
    ADD COLUMN IF NOT EXISTS order_summary_json LONGTEXT NULL AFTER pickup_point;

ALTER TABLE tbl_payment_boutique
    ADD COLUMN IF NOT EXISTS boutique_id INT NULL AFTER id,
    ADD COLUMN IF NOT EXISTS order_id VARCHAR(64) NULL AFTER payment_id,
    ADD COLUMN IF NOT EXISTS currency VARCHAR(10) NOT NULL DEFAULT 'CDF' AFTER paid_amount,
    ADD COLUMN IF NOT EXISTS shipping_amount DECIMAL(16,2) NOT NULL DEFAULT 0 AFTER currency,
    ADD COLUMN IF NOT EXISTS shipping_address TEXT NULL AFTER shipping_amount,
    ADD COLUMN IF NOT EXISTS shipping_country VARCHAR(160) NULL AFTER shipping_address,
    ADD COLUMN IF NOT EXISTS shipping_province VARCHAR(160) NULL AFTER shipping_country,
    ADD COLUMN IF NOT EXISTS shipping_city VARCHAR(160) NULL AFTER shipping_province,
    ADD COLUMN IF NOT EXISTS shipping_commune VARCHAR(160) NULL AFTER shipping_city,
    ADD COLUMN IF NOT EXISTS shipping_quartier VARCHAR(160) NULL AFTER shipping_commune,
    ADD COLUMN IF NOT EXISTS pickup_point VARCHAR(255) NULL AFTER shipping_quartier;

ALTER TABLE nouru_payment_intents
    ADD COLUMN IF NOT EXISTS checkout_snapshot_json LONGTEXT NULL AFTER response_json;