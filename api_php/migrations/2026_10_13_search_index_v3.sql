-- Index de recherche v3 : données utiles à l'autocomplétion et au classement.
--   display_title : titre d'origine (accents conservés) pour afficher les suggestions proprement
--   city          : ville de la boutique (tbl_boutiques.ville, sinon ville du propriétaire)
--   has_image     : le produit a une photo principale (un produit sans photo est moins mis en avant)
--   published_at  : date de publication (fraîcheur)
ALTER TABLE nouru_product_search_index
  ADD COLUMN display_title VARCHAR(255) NOT NULL DEFAULT '' AFTER title,
  ADD COLUMN city VARCHAR(120) NOT NULL DEFAULT '' AFTER boutique_name,
  ADD COLUMN has_image TINYINT(1) NOT NULL DEFAULT 0 AFTER in_stock,
  ADD COLUMN published_at DATETIME NULL AFTER has_image,
  ADD KEY idx_psi_city (city);

-- La ville d'une boutique fait partie de l'index : un changement de ville réindexe ses produits.
DROP TRIGGER IF EXISTS trg_boutique_search_au;
DELIMITER //
CREATE TRIGGER trg_boutique_search_au AFTER UPDATE ON tbl_boutiques FOR EACH ROW
BEGIN
  DECLARE CONTINUE HANDLER FOR SQLEXCEPTION BEGIN END;
  IF NOT (OLD.actif <=> NEW.actif) OR NOT (OLD.nom_boutique <=> NEW.nom_boutique) OR NOT (OLD.ville <=> NEW.ville) THEN
    INSERT INTO tbl_ai_jobs (job_type, product_id, payload)
      SELECT 'search_index', p.p_id, JSON_OBJECT('event','boutique','source','trigger')
        FROM tbl_product p WHERE p.nom_boutique IN (NEW.nom_boutique, OLD.nom_boutique)
    ON DUPLICATE KEY UPDATE updated_at = NOW(), run_after = NULL;
  END IF;
END//
DELIMITER ;
