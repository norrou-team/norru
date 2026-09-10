-- Script SQL pour ajouter les colonnes manquantes si nécessaire
-- Exécuter dans phpMyAdmin

-- Vérifier et ajouter la colonne is_featured si elle n'existe pas
ALTER TABLE tbl_product 
ADD COLUMN IF NOT EXISTS is_featured TINYINT(1) DEFAULT 0 COMMENT 'Produit recommandé (1) ou normal (0)';

-- Vérifier et ajouter la colonne p_total_view si elle n'existe pas
ALTER TABLE tbl_product 
ADD COLUMN IF NOT EXISTS p_total_view INT(11) DEFAULT 0 COMMENT 'Nombre total de vues du produit';

-- Créer des index pour améliorer les performances
ALTER TABLE tbl_product 
ADD INDEX IF NOT EXISTS idx_is_featured (is_featured);

ALTER TABLE tbl_product 
ADD INDEX IF NOT EXISTS idx_total_view (p_total_view);

ALTER TABLE tbl_product 
ADD INDEX IF NOT EXISTS idx_date_publication (date_publication);

-- Marquer quelques produits comme recommandés (exemple)
-- Vous pouvez personnaliser cette requête selon vos besoins
UPDATE tbl_product 
SET is_featured = 1 
WHERE p_is_active = 1 
  AND (offre_speciale = 1 OR p_current_price < 1000)
LIMIT 10;
