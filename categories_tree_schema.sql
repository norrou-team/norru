-- =====================================================================
-- ARCHITECTURE : Type Boutique → Catégories (arbre infini) → Produits
-- =====================================================================

-- 1) Arbre de catégories (profondeur infinie via parent_id auto-référence)
CREATE TABLE IF NOT EXISTS `categories` (
  `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `parent_id`    INT UNSIGNED NULL,
  `nom`          VARCHAR(150) NOT NULL,
  `slug`         VARCHAR(180) NOT NULL,
  `niveau`       TINYINT UNSIGNED NOT NULL DEFAULT 0, -- 0 = racine (Mode), 1 = Homme, 2 = Hauts, 3 = T-shirts...
  `is_leaf`      TINYINT(1) NOT NULL DEFAULT 0,       -- 1 si on peut y rattacher un produit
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

-- 2) Pivot : quelles catégories (généralement racines) sont autorisées par TYPE de boutique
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

-- 3) (Optionnel mais recommandé) Pivot : la boutique choisit un sous-ensemble parmi celles autorisées
CREATE TABLE IF NOT EXISTS `boutique_categories` (
  `boutique_id`  INT UNSIGNED NOT NULL,
  `category_id`  INT UNSIGNED NOT NULL,
  `actif`        TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`boutique_id`, `category_id`),
  KEY `idx_bc_cat` (`category_id`),
  CONSTRAINT `fk_bc_boutique` FOREIGN KEY (`boutique_id`)
    REFERENCES `boutique`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_bc_cat` FOREIGN KEY (`category_id`)
    REFERENCES `categories`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4) Produits — UNE seule catégorie feuille
--    (si la table `produit` existe déjà, garde uniquement les ALTER plus bas)
-- ALTER TABLE `produit`
--   ADD COLUMN `category_id` INT UNSIGNED NOT NULL AFTER `boutique_id`,
--   ADD KEY `idx_produit_cat` (`category_id`),
--   ADD CONSTRAINT `fk_produit_cat` FOREIGN KEY (`category_id`)
--     REFERENCES `categories`(`id`) ON DELETE RESTRICT;
