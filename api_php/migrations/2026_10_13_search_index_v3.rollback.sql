ALTER TABLE nouru_product_search_index DROP KEY idx_psi_city, DROP COLUMN display_title, DROP COLUMN city, DROP COLUMN has_image, DROP COLUMN published_at;
-- Déclencheur boutique : retour à la version du 12/10/2026 (statut et nom seulement).
SOURCE 2026_10_12_shop_validation_visibility.sql;
