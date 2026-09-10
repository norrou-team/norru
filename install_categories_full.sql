-- =====================================================================
--  install_categories_full.sql
--  Script TOUT-EN-UN à exécuter une seule fois.
--  Ordre : 1) type_boutique  2) categories  3) pivots  4) seeds
-- =====================================================================

-- ---------------------------------------------------------------------
-- 0) Pré-requis : la table `type_boutique` doit exister.
--    (Si elle n'existe pas encore, importe d'abord type_boutique_v2.sql)
-- ---------------------------------------------------------------------

-- ---------------------------------------------------------------------
-- 1) Table CATEGORIES (arbre infini via parent_id)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `categories` (
  `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `parent_id`    INT UNSIGNED NULL,
  `nom`          VARCHAR(150) NOT NULL,
  `slug`         VARCHAR(180) NOT NULL,
  `niveau`       TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `is_leaf`      TINYINT(1) NOT NULL DEFAULT 0,
  `ordre`        INT NOT NULL DEFAULT 0,
  `actif`        TINYINT(1) NOT NULL DEFAULT 1,
  `image`        VARCHAR(255) NULL,
  `date_creation`     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `date_modification` DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_slug_parent` (`parent_id`, `slug`),
  KEY `idx_parent` (`parent_id`),
  KEY `idx_leaf`   (`is_leaf`),
  CONSTRAINT `fk_categories_parent`
    FOREIGN KEY (`parent_id`) REFERENCES `categories`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 2) Pivot TYPE_BOUTIQUE_CATEGORIES (type → racines autorisées)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `type_boutique_categories` (
  `type_boutique_id` INT UNSIGNED NOT NULL,
  `category_id`      INT UNSIGNED NOT NULL,
  PRIMARY KEY (`type_boutique_id`, `category_id`),
  KEY `idx_tbc_cat` (`category_id`),
  CONSTRAINT `fk_tbc_type` FOREIGN KEY (`type_boutique_id`)
    REFERENCES `type_boutique`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_tbc_cat`  FOREIGN KEY (`category_id`)
    REFERENCES `categories`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 3) Vidage avant insertion (idempotent)
-- ---------------------------------------------------------------------
SET FOREIGN_KEY_CHECKS = 0;
TRUNCATE TABLE `type_boutique_categories`;
TRUNCATE TABLE `categories`;
SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------
-- 4) SEED des CATÉGORIES (importer ensuite categories_seed.sql,
--    OU coller son contenu ici à la place de cette ligne)
-- ---------------------------------------------------------------------
SOURCE categories_seed.sql;

-- ---------------------------------------------------------------------
-- 5) SEED du pivot type_boutique_categories
-- ---------------------------------------------------------------------
SOURCE type_boutique_categories_seed.sql;
