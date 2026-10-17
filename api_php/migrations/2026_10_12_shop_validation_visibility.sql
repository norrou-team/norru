-- Boutique en attente de validation (tbl_boutiques.actif = 0) : ses produits sortent du catalogue public.
-- Quand le statut (ou le nom) d'une boutique change, ses produits sont remis dans la file d'indexation
-- pour que nouru_product_search_index.is_public suive immédiatement.
DROP TRIGGER IF EXISTS trg_boutique_search_au;
DELIMITER //
CREATE TRIGGER trg_boutique_search_au AFTER UPDATE ON tbl_boutiques FOR EACH ROW
BEGIN
  DECLARE CONTINUE HANDLER FOR SQLEXCEPTION BEGIN END;
  IF NOT (OLD.actif <=> NEW.actif) OR NOT (OLD.nom_boutique <=> NEW.nom_boutique) THEN
    INSERT INTO tbl_ai_jobs (job_type, product_id, payload)
      SELECT 'search_index', p.p_id, JSON_OBJECT('event','boutique','source','trigger')
        FROM tbl_product p WHERE p.nom_boutique IN (NEW.nom_boutique, OLD.nom_boutique)
    ON DUPLICATE KEY UPDATE updated_at = NOW(), run_after = NULL;
  END IF;
END//
DELIMITER ;
