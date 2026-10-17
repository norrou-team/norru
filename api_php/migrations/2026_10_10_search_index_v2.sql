-- =====================================================================================================
-- NOURU — Index de recherche v2 (après 2026_10_10_product_search_foundation)
--
-- Défaut corrigé : l'index n'était recalculé que lorsque tbl_product changeait. Une modification de tailles,
-- couleurs, attributs, métadonnées IA ou du NOM d'une catégorie (qui font partie du texte recherché) laissait
-- l'index périmé. Ces déclencheurs mettent le produit concerné en file, avec le même dédoublonnage.
-- Ils n'écrivent QUE dans tbl_ai_jobs (aucune récursion possible) et ignorent toute erreur (CONTINUE HANDLER) :
-- une opération commerciale n'est jamais bloquée par la recherche.
--
-- Données de référence : synonymes de l'ancien moteur (codés en dur dans api_smart_search.php) recopiés dans
-- nouru_search_synonyms pour que l'index en profite. Aucune donnée produit modifiée.
-- Retour arrière : 2026_10_10_search_index_v2.rollback.sql
-- =====================================================================================================

INSERT IGNORE INTO nouru_search_synonyms (term_norm, synonym_norm) VALUES
  ('ordinateur','informatique'),
  ('batterie','autonomie'),('batterie','powerbank'),
  ('chemise','shirt'),('chemise','tshirt'),('chemise','blouse'),
  ('beaute','cosmetique'),('beaute','maquillage'),
  ('blanc','blanche'),('blanc','white'),('blanc','ivoire'),
  ('noir','noire'),('noir','black'),
  ('rouge','red'),('rouge','bordeaux'),
  ('bleu','bleue'),('bleu','blue'),('bleu','marine'),
  ('vert','verte'),('vert','green'),
  ('jaune','yellow'),('jaune','dore'),
  ('homme','masculin'),('homme','men'),
  ('femme','feminin'),('femme','women'),
  ('enfant','kids'),('enfant','bebe'),('enfant','baby');

-- Synonymes à sens unique : « téléphone » doit trouver les iPhone, mais « iphone » ne doit pas renvoyer tous les téléphones.
ALTER TABLE nouru_search_synonyms ADD COLUMN IF NOT EXISTS bidirectional TINYINT(1) NOT NULL DEFAULT 1;
INSERT IGNORE INTO nouru_search_synonyms (term_norm, synonym_norm, bidirectional) VALUES
  ('telephone','iphone',0),('telephone','samsung',0),('telephone','galaxy',0),('telephone','tecno',0),('telephone','infinix',0),
  ('telephone','itel',0),('telephone','xiaomi',0),('telephone','redmi',0),('telephone','huawei',0),('telephone','nokia',0),
  ('portable','iphone',0),('portable','samsung',0),('portable','tecno',0),('portable','infinix',0),
  ('ordinateur','lenovo',0),('ordinateur','thinkpad',0),('ordinateur','macbook',0),('ordinateur','hp',0),('ordinateur','dell',0),
  ('montre','smartwatch',0),('montre','amazfit',0);

DELIMITER $$

-- ── Tailles / couleurs / attributs ───────────────────────────────────────────────────────────────────────
DROP TRIGGER IF EXISTS trg_psize_search_ai$$
CREATE TRIGGER trg_psize_search_ai AFTER INSERT ON tbl_product_size FOR EACH ROW
BEGIN
  DECLARE CONTINUE HANDLER FOR SQLEXCEPTION BEGIN END;
  INSERT INTO tbl_ai_jobs (job_type, product_id, payload) VALUES ('search_index', NEW.p_id, JSON_OBJECT('event','sizes','source','trigger'))
  ON DUPLICATE KEY UPDATE updated_at = NOW(), run_after = NULL;
END$$
DROP TRIGGER IF EXISTS trg_psize_search_ad$$
CREATE TRIGGER trg_psize_search_ad AFTER DELETE ON tbl_product_size FOR EACH ROW
BEGIN
  DECLARE CONTINUE HANDLER FOR SQLEXCEPTION BEGIN END;
  INSERT INTO tbl_ai_jobs (job_type, product_id, payload) VALUES ('search_index', OLD.p_id, JSON_OBJECT('event','sizes','source','trigger'))
  ON DUPLICATE KEY UPDATE updated_at = NOW(), run_after = NULL;
END$$

DROP TRIGGER IF EXISTS trg_pcolor_search_ai$$
CREATE TRIGGER trg_pcolor_search_ai AFTER INSERT ON tbl_product_color FOR EACH ROW
BEGIN
  DECLARE CONTINUE HANDLER FOR SQLEXCEPTION BEGIN END;
  INSERT INTO tbl_ai_jobs (job_type, product_id, payload) VALUES ('search_index', NEW.p_id, JSON_OBJECT('event','colors','source','trigger'))
  ON DUPLICATE KEY UPDATE updated_at = NOW(), run_after = NULL;
END$$
DROP TRIGGER IF EXISTS trg_pcolor_search_ad$$
CREATE TRIGGER trg_pcolor_search_ad AFTER DELETE ON tbl_product_color FOR EACH ROW
BEGIN
  DECLARE CONTINUE HANDLER FOR SQLEXCEPTION BEGIN END;
  INSERT INTO tbl_ai_jobs (job_type, product_id, payload) VALUES ('search_index', OLD.p_id, JSON_OBJECT('event','colors','source','trigger'))
  ON DUPLICATE KEY UPDATE updated_at = NOW(), run_after = NULL;
END$$

DROP TRIGGER IF EXISTS trg_pattr_search_ai$$
CREATE TRIGGER trg_pattr_search_ai AFTER INSERT ON tbl_product_attributes FOR EACH ROW
BEGIN
  DECLARE CONTINUE HANDLER FOR SQLEXCEPTION BEGIN END;
  INSERT INTO tbl_ai_jobs (job_type, product_id, payload) VALUES ('search_index', NEW.p_id, JSON_OBJECT('event','attributes','source','trigger'))
  ON DUPLICATE KEY UPDATE updated_at = NOW(), run_after = NULL;
END$$
DROP TRIGGER IF EXISTS trg_pattr_search_au$$
CREATE TRIGGER trg_pattr_search_au AFTER UPDATE ON tbl_product_attributes FOR EACH ROW
BEGIN
  DECLARE CONTINUE HANDLER FOR SQLEXCEPTION BEGIN END;
  IF NOT (OLD.attr_name <=> NEW.attr_name) OR NOT (OLD.attr_value <=> NEW.attr_value) OR NOT (OLD.p_id <=> NEW.p_id) THEN
    INSERT INTO tbl_ai_jobs (job_type, product_id, payload) VALUES ('search_index', NEW.p_id, JSON_OBJECT('event','attributes','source','trigger'))
    ON DUPLICATE KEY UPDATE updated_at = NOW(), run_after = NULL;
  END IF;
END$$
DROP TRIGGER IF EXISTS trg_pattr_search_ad$$
CREATE TRIGGER trg_pattr_search_ad AFTER DELETE ON tbl_product_attributes FOR EACH ROW
BEGIN
  DECLARE CONTINUE HANDLER FOR SQLEXCEPTION BEGIN END;
  INSERT INTO tbl_ai_jobs (job_type, product_id, payload) VALUES ('search_index', OLD.p_id, JSON_OBJECT('event','attributes','source','trigger'))
  ON DUPLICATE KEY UPDATE updated_at = NOW(), run_after = NULL;
END$$

-- ── Métadonnées IA (marque détectée, type, style) ──────────────────────────────────────────────────────────
DROP TRIGGER IF EXISTS trg_paimeta_search_ai$$
CREATE TRIGGER trg_paimeta_search_ai AFTER INSERT ON tbl_product_ai_metadata FOR EACH ROW
BEGIN
  DECLARE CONTINUE HANDLER FOR SQLEXCEPTION BEGIN END;
  INSERT INTO tbl_ai_jobs (job_type, product_id, payload) VALUES ('search_index', NEW.product_id, JSON_OBJECT('event','ai_metadata','source','trigger'))
  ON DUPLICATE KEY UPDATE updated_at = NOW(), run_after = NULL;
END$$
DROP TRIGGER IF EXISTS trg_paimeta_search_au$$
CREATE TRIGGER trg_paimeta_search_au AFTER UPDATE ON tbl_product_ai_metadata FOR EACH ROW
BEGIN
  DECLARE CONTINUE HANDLER FOR SQLEXCEPTION BEGIN END;
  IF NOT (OLD.brand_detected <=> NEW.brand_detected) OR NOT (OLD.product_type <=> NEW.product_type)
     OR NOT (OLD.style <=> NEW.style) OR NOT (OLD.auto_tags <=> NEW.auto_tags) OR NOT (OLD.gender_target <=> NEW.gender_target) THEN
    INSERT INTO tbl_ai_jobs (job_type, product_id, payload) VALUES ('search_index', NEW.product_id, JSON_OBJECT('event','ai_metadata','source','trigger'))
    ON DUPLICATE KEY UPDATE updated_at = NOW(), run_after = NULL;
  END IF;
END$$

-- ── Renommage d'une catégorie : tous ses produits sont remis en file (une ligne par produit) ───────────────
DROP TRIGGER IF EXISTS trg_tcat_search_au$$
CREATE TRIGGER trg_tcat_search_au AFTER UPDATE ON tbl_top_category FOR EACH ROW
BEGIN
  DECLARE CONTINUE HANDLER FOR SQLEXCEPTION BEGIN END;
  IF NOT (OLD.tcat_name <=> NEW.tcat_name) THEN
    INSERT INTO tbl_ai_jobs (job_type, product_id, payload)
      SELECT 'search_index', p.p_id, JSON_OBJECT('event','category','source','trigger') FROM tbl_product p WHERE p.tcat_id = NEW.tcat_id
    ON DUPLICATE KEY UPDATE updated_at = NOW(), run_after = NULL;
  END IF;
END$$
DROP TRIGGER IF EXISTS trg_mcat_search_au$$
CREATE TRIGGER trg_mcat_search_au AFTER UPDATE ON tbl_mid_category FOR EACH ROW
BEGIN
  DECLARE CONTINUE HANDLER FOR SQLEXCEPTION BEGIN END;
  IF NOT (OLD.mcat_name <=> NEW.mcat_name) THEN
    INSERT INTO tbl_ai_jobs (job_type, product_id, payload)
      SELECT 'search_index', p.p_id, JSON_OBJECT('event','category','source','trigger') FROM tbl_product p WHERE p.mcat_id = NEW.mcat_id
    ON DUPLICATE KEY UPDATE updated_at = NOW(), run_after = NULL;
  END IF;
END$$
DROP TRIGGER IF EXISTS trg_ecat_search_au$$
CREATE TRIGGER trg_ecat_search_au AFTER UPDATE ON tbl_end_category FOR EACH ROW
BEGIN
  DECLARE CONTINUE HANDLER FOR SQLEXCEPTION BEGIN END;
  IF NOT (OLD.ecat_name <=> NEW.ecat_name) THEN
    INSERT INTO tbl_ai_jobs (job_type, product_id, payload)
      SELECT 'search_index', p.p_id, JSON_OBJECT('event','category','source','trigger') FROM tbl_product p WHERE p.ecat_id = NEW.ecat_id
    ON DUPLICATE KEY UPDATE updated_at = NOW(), run_after = NULL;
  END IF;
END$$

DELIMITER ;
