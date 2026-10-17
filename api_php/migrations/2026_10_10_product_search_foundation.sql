-- =====================================================================================================
-- NOURU — Fondations de la recherche produits (MariaDB 10.4 / XAMPP)
-- Version : 2026_10_10_product_search_foundation
--
-- Objectif
--   1. Index de recherche dédié (nouru_product_search_index) : texte normalisé, FULLTEXT, filtres.
--   2. Synonymes contrôlés (nouru_search_synonyms) et définition des attributs par catégorie.
--   3. File d'indexation FIABLE en réutilisant tbl_ai_jobs (aucune seconde file) :
--        - dédoublonnage (un seul job ouvert par produit et par type),
--        - reprise après échec (run_after),
--        - déclencheurs sur tbl_product : toute écriture (application, site web, admin, scripts)
--          met l'index à jour, sans dépendre d'un hook PHP.
--   4. Élargissement (non destructif) de 3 colonnes texte tronquées en silence à 255 caractères.
--
-- Sécurité
--   - Aucune donnée supprimée, aucune colonne supprimée, aucune table existante recréée.
--   - Sauvegarde obligatoire avant application :
--       mysqldump -uroot --single-transaction --routines --triggers kimrah > kimrah-avant-recherche.sql
--   - Application : php nouru_/app/scripts/apply-search-migration.php   (ou import phpMyAdmin de ce fichier)
--   - Vérification : php nouru_/app/scripts/apply-search-migration.php --check
--   - Retour arrière : voir le fichier 2026_10_10_product_search_foundation.rollback.sql
--
-- Compatibilité : syntaxe « ADD COLUMN IF NOT EXISTS » propre à MariaDB. Sur MySQL 8, retirer « IF NOT EXISTS »
-- après avoir vérifié l'absence des colonnes (le script PHP d'application le fait automatiquement).
-- =====================================================================================================

-- ── 1. Colonnes texte élargies (le mode SQL local n'est pas strict : le texte était coupé à 255) ──────────
ALTER TABLE tbl_product
  MODIFY p_description TEXT NOT NULL,
  MODIFY p_short_description TEXT NOT NULL,
  MODIFY p_feature TEXT NOT NULL;

-- ── 2. File d'indexation : dédoublonnage et reprise ───────────────────────────────────────────────────────
ALTER TABLE tbl_ai_jobs
  ADD COLUMN IF NOT EXISTS dedupe_key VARCHAR(80) NULL AFTER product_id,
  ADD COLUMN IF NOT EXISTS run_after DATETIME NULL AFTER max_attempts;

-- Les jobs ouverts en double (même type, même produit) : on garde le plus récent, les autres sont clos
-- (ils ne sont pas supprimés : leur historique reste lisible).
UPDATE tbl_ai_jobs j
  JOIN (SELECT job_type, product_id, MAX(id) AS keep_id
          FROM tbl_ai_jobs WHERE status IN ('queued','retry','processing')
         GROUP BY job_type, product_id HAVING COUNT(*) > 1) d
    ON d.job_type = j.job_type AND d.product_id = j.product_id AND j.id <> d.keep_id
   SET j.status = 'done', j.finished_at = NOW(), j.last_error = 'superseded_duplicate (migration 2026_10_10)'
 WHERE j.status IN ('queued','retry','processing');

UPDATE tbl_ai_jobs SET dedupe_key = CONCAT(job_type, ':', product_id)
 WHERE status IN ('queued','retry','processing') AND dedupe_key IS NULL;

ALTER TABLE tbl_ai_jobs ADD UNIQUE KEY uq_ai_jobs_dedupe (dedupe_key);
ALTER TABLE tbl_ai_jobs ADD KEY idx_ai_jobs_type_status (job_type, status, run_after);

-- ── 3. Index de recherche ──────────────────────────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS nouru_product_search_index (
  product_id      INT UNSIGNED NOT NULL,
  boutique_id     INT NULL,
  boutique_name   VARCHAR(255) NOT NULL DEFAULT '',
  tcat_id         INT NOT NULL DEFAULT 0,
  mcat_id         INT NOT NULL DEFAULT 0,
  ecat_id         INT NOT NULL DEFAULT 0,
  category_path   VARCHAR(500) NOT NULL DEFAULT '',
  brand           VARCHAR(100) NOT NULL DEFAULT '',
  condition_state ENUM('new','used','refurbished','unknown') NOT NULL DEFAULT 'unknown',
  title           VARCHAR(255) NOT NULL DEFAULT '',
  search_text     MEDIUMTEXT NOT NULL,
  keywords        TEXT NULL,
  language        CHAR(2) NOT NULL DEFAULT 'fr',
  -- Instantané pour filtrer vite : les VRAIES valeurs sont relues dans tbl_product au moment de répondre.
  price_value     DECIMAL(15,2) NOT NULL DEFAULT 0,
  currency        CHAR(3) NOT NULL DEFAULT 'CDF',
  price_usd       DECIMAL(15,2) NOT NULL DEFAULT 0,
  in_stock        TINYINT(1) NOT NULL DEFAULT 0,
  is_public       TINYINT(1) NOT NULL DEFAULT 0,
  boutique_active TINYINT(1) NULL,
  index_version   SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  content_hash    CHAR(40) NOT NULL DEFAULT '',
  status          ENUM('pending','indexed','failed','stale') NOT NULL DEFAULT 'pending',
  attempts        TINYINT UNSIGNED NOT NULL DEFAULT 0,
  error_message   VARCHAR(500) NULL,
  indexed_at      DATETIME NULL,
  created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (product_id),
  KEY idx_psi_public (is_public, in_stock, price_usd),
  KEY idx_psi_shop (boutique_id),
  KEY idx_psi_cat (tcat_id, mcat_id, ecat_id),
  KEY idx_psi_brand (brand),
  KEY idx_psi_status (status, updated_at),
  FULLTEXT KEY ft_psi_text (title, search_text, keywords)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS nouru_search_synonyms (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  term_norm   VARCHAR(80) NOT NULL,
  synonym_norm VARCHAR(80) NOT NULL,
  language    CHAR(2) NOT NULL DEFAULT 'fr',
  active      TINYINT(1) NOT NULL DEFAULT 1,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_synonym (term_norm, synonym_norm),
  KEY idx_syn_synonym (synonym_norm)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO nouru_search_synonyms (term_norm, synonym_norm) VALUES
  ('telephone','portable'),('telephone','smartphone'),('telephone','gsm'),('telephone','tel'),('telephone','mobile'),
  ('ordinateur','laptop'),('ordinateur','pc'),('ordinateur','ordi'),('ordinateur','notebook'),
  ('chaussure','soulier'),('chaussure','basket'),('chaussure','sneakers'),('chaussure','sneaker'),
  ('vetement','habit'),('vetement','tenue'),('vetement','habillement'),
  ('pagne','wax'),('pagne','tissu'),('pagne','kitenge'),
  ('sac','sacoche'),('sac','cartable'),('sac','pochette'),
  ('montre','watch'),
  ('television','tv'),('television','tele'),('television','televiseur'),
  ('ecouteur','casque'),('ecouteur','airpods'),('ecouteur','oreillette'),
  ('voiture','auto'),('voiture','vehicule'),
  ('frigo','refrigerateur'),
  ('creme','lotion'),
  ('parfum','eau de toilette');

-- ── 4. Attributs par catégorie ────────────────────────────────────────────────────────────────────────────
-- Les VALEURS restent dans tbl_product_attributes (déjà utilisée, 100+ lignes) : pas de seconde table de valeurs.
-- Cette table définit les attributs reconnus, leurs alias (noms hétérogènes déjà en base : marque/brand,
-- couleur/color, genre/gender…) et leur portée par catégorie (NULL = toutes les catégories).
CREATE TABLE IF NOT EXISTS nouru_attribute_definitions (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  code           VARCHAR(40) NOT NULL,
  label_fr       VARCHAR(80) NOT NULL,
  data_type      ENUM('text','number','enum','bool') NOT NULL DEFAULT 'text',
  unit           VARCHAR(16) NULL,
  aliases        VARCHAR(255) NOT NULL DEFAULT '',
  scope_key      VARCHAR(40) NOT NULL DEFAULT 'global',
  tcat_id        INT NULL,
  mcat_id        INT NULL,
  ecat_id        INT NULL,
  is_filterable  TINYINT(1) NOT NULL DEFAULT 1,
  is_searchable  TINYINT(1) NOT NULL DEFAULT 1,
  sort_order     SMALLINT NOT NULL DEFAULT 100,
  active         TINYINT(1) NOT NULL DEFAULT 1,
  created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_attr_scope (code, scope_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO nouru_attribute_definitions (code, label_fr, data_type, unit, aliases, sort_order) VALUES
  ('brand','Marque','text',NULL,'marque,brand,marca',10),
  ('color','Couleur','text',NULL,'couleur,color,colour',20),
  ('size','Taille / pointure','text',NULL,'taille,pointure,size',30),
  ('gender','Public','enum',NULL,'genre,gender,sexe,public',40),
  ('material','Matière','text',NULL,'materiau,matiere,material',50),
  ('condition','État','enum',NULL,'etat,condition,etat du produit',60),
  ('model','Modèle','text',NULL,'modele,model,type',70),
  ('ram','Mémoire RAM','number','Go','ram,memoire ram,memoire vive',80),
  ('storage','Stockage','number','Go','stockage,storage,memoire interne,capacite',90),
  ('battery','Batterie','number','mAh','batterie,battery,autonomie',100),
  ('processor','Processeur','text',NULL,'processeur,processor,cpu',110),
  ('dimensions','Dimensions','text',NULL,'dimensions,dimension,taille produit',120),
  ('weight','Poids','number','kg','poids,weight',130);

-- ── 5. Déclencheurs : toute écriture sur un produit met l'index en file (dédoublonnée) ─────────────────────
DELIMITER $$

DROP TRIGGER IF EXISTS trg_ai_jobs_bi$$
CREATE TRIGGER trg_ai_jobs_bi BEFORE INSERT ON tbl_ai_jobs FOR EACH ROW
BEGIN
  IF NEW.dedupe_key IS NULL AND NEW.status IN ('queued','retry','processing') THEN
    SET NEW.dedupe_key = CONCAT(NEW.job_type, ':', NEW.product_id);
  END IF;
END$$

DROP TRIGGER IF EXISTS trg_ai_jobs_bu$$
CREATE TRIGGER trg_ai_jobs_bu BEFORE UPDATE ON tbl_ai_jobs FOR EACH ROW
BEGIN
  IF NEW.status IN ('done','failed') THEN
    SET NEW.dedupe_key = NULL;
  END IF;
END$$

DROP TRIGGER IF EXISTS trg_product_search_ai$$
CREATE TRIGGER trg_product_search_ai AFTER INSERT ON tbl_product FOR EACH ROW
BEGIN
  DECLARE CONTINUE HANDLER FOR SQLEXCEPTION BEGIN END;
  INSERT INTO tbl_ai_jobs (job_type, product_id, payload)
  VALUES ('search_index', NEW.p_id, JSON_OBJECT('event','created','source','trigger'))
  ON DUPLICATE KEY UPDATE updated_at = NOW(), run_after = NULL;
END$$

DROP TRIGGER IF EXISTS trg_product_search_au$$
CREATE TRIGGER trg_product_search_au AFTER UPDATE ON tbl_product FOR EACH ROW
BEGIN
  DECLARE CONTINUE HANDLER FOR SQLEXCEPTION BEGIN END;
  -- Uniquement les colonnes qui comptent pour la recherche (pas les compteurs de vues).
  IF NOT (OLD.p_name <=> NEW.p_name) OR NOT (OLD.sku <=> NEW.sku)
     OR NOT (OLD.p_current_price <=> NEW.p_current_price) OR NOT (OLD.p_old_price <=> NEW.p_old_price)
     OR NOT (OLD.product_currency <=> NEW.product_currency) OR NOT (OLD.p_qty <=> NEW.p_qty)
     OR NOT (OLD.p_featured_photo <=> NEW.p_featured_photo)
     OR NOT (OLD.p_description <=> NEW.p_description) OR NOT (OLD.p_short_description <=> NEW.p_short_description)
     OR NOT (OLD.p_feature <=> NEW.p_feature)
     OR NOT (OLD.p_is_active <=> NEW.p_is_active) OR NOT (OLD.actif <=> NEW.actif)
     OR NOT (OLD.tcat_id <=> NEW.tcat_id) OR NOT (OLD.mcat_id <=> NEW.mcat_id) OR NOT (OLD.ecat_id <=> NEW.ecat_id)
     OR NOT (OLD.nom_boutique <=> NEW.nom_boutique) OR NOT (OLD.p_is_new <=> NEW.p_is_new) THEN
    INSERT INTO tbl_ai_jobs (job_type, product_id, payload)
    VALUES ('search_index', NEW.p_id, JSON_OBJECT('event','updated','source','trigger'))
    ON DUPLICATE KEY UPDATE updated_at = NOW(), run_after = NULL;
  END IF;
END$$

DROP TRIGGER IF EXISTS trg_product_search_ad$$
CREATE TRIGGER trg_product_search_ad AFTER DELETE ON tbl_product FOR EACH ROW
BEGIN
  DECLARE CONTINUE HANDLER FOR SQLEXCEPTION BEGIN END;
  INSERT INTO tbl_ai_jobs (job_type, product_id, payload)
  VALUES ('search_index', OLD.p_id, JSON_OBJECT('event','deleted','source','trigger'))
  ON DUPLICATE KEY UPDATE updated_at = NOW(), run_after = NULL;
END$$

DELIMITER ;
