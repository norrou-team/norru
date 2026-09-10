-- NOURU - upgrade messagerie canonique et affiliation par boutique/produit.
-- Migration additive: aucune table historique n'est supprimee.

-- Une conversation commerce est unique pour un client et une boutique.
-- Les API fusionnent les doublons historiques avant de creer cet index.
ALTER TABLE tbl_conversations
  ADD UNIQUE KEY IF NOT EXISTS uniq_customer_boutique (cust_id, boutique_id);

ALTER TABLE nouru_affiliate_product_rates
  ADD COLUMN IF NOT EXISTS commission_type ENUM('percent','fixed') NOT NULL DEFAULT 'percent' AFTER product_id,
  ADD COLUMN IF NOT EXISTS standard_commission DECIMAL(18,2) NOT NULL DEFAULT 5.00 AFTER commission_type,
  ADD COLUMN IF NOT EXISTS ambassador_commission DECIMAL(18,2) NOT NULL DEFAULT 10.00 AFTER standard_commission,
  ADD COLUMN IF NOT EXISTS allow_affiliate_coupons TINYINT(1) NOT NULL DEFAULT 1 AFTER ambassador_commission,
  ADD COLUMN IF NOT EXISTS allow_ambassador_coupons TINYINT(1) NOT NULL DEFAULT 1 AFTER allow_affiliate_coupons;

ALTER TABLE nouru_affiliate_shop_memberships
  ADD COLUMN IF NOT EXISTS custom_commission_rate DECIMAL(18,2) NULL AFTER commission_rate;

ALTER TABLE nouru_affiliate_commissions
  ADD COLUMN IF NOT EXISTS commission_type ENUM('percent','fixed') NOT NULL DEFAULT 'percent' AFTER source,
  ADD COLUMN IF NOT EXISTS commission_value DECIMAL(18,2) NOT NULL DEFAULT 0 AFTER commission_type;

-- Compatibilite avec les taux deja enregistres avant cette migration.
UPDATE nouru_affiliate_product_rates
SET standard_commission = commission_rate
WHERE standard_commission = 5.00 AND commission_rate <> 5.00;

CREATE TABLE IF NOT EXISTS nouru_affiliate_promoted_products (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  affiliate_cust_id INT NOT NULL,
  boutique_id INT NOT NULL,
  product_id INT NOT NULL,
  share_count BIGINT UNSIGNED NOT NULL DEFAULT 1,
  first_shared_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  last_shared_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_affiliate_promoted_product (affiliate_cust_id, product_id),
  KEY idx_promoted_shop_affiliate (boutique_id, affiliate_cust_id),
  KEY idx_promoted_product_activity (product_id, last_shared_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Les produits existants restent partageables apres la migration.
-- Les nouveaux produits pourront etre actives/desactives explicitement par le fournisseur.
INSERT IGNORE INTO nouru_affiliate_product_rates
  (boutique_id, product_id, commission_type, standard_commission, ambassador_commission, allow_affiliate_coupons, allow_ambassador_coupons, commission_rate, active)
SELECT b.id, p.p_id, 'percent', 5.00, 10.00, 1, 1, 5.00, 1
FROM tbl_product p
JOIN tbl_boutiques b ON b.nom_boutique = p.nom_boutique
WHERE b.id > 0 AND p.p_id > 0;
