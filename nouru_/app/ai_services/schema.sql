-- =====================================================================
-- NOURU AI SERVICES - SCHEMA SQL
-- =====================================================================
-- Tables nécessaires au pipeline IA déclenché à la publication produit :
--   1. tbl_product_embeddings   (vecteurs CLIP texte + image)
--   2. tbl_product_ai_metadata  (couleur, type, style, tags auto)
--   3. tbl_system_events        (journal système backend)
--   4. tbl_ai_jobs              (file d'attente pour traitement async)
--
-- Compatible MySQL 5.7+ / MariaDB 10.3+.
-- Exécuter via phpMyAdmin ou :
--   mysql -u root kimrah < schema.sql
-- =====================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ---------------------------------------------------------------------
-- 1) tbl_product_embeddings
-- ---------------------------------------------------------------------
-- Embeddings vectoriels du produit. Stockés en JSON (portable MySQL).
-- Pour MySQL 8 / vector search natif, un index séparé peut être ajouté.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `tbl_product_embeddings` (
  `id`              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `product_id`      INT UNSIGNED NOT NULL,
  `text_embedding`  MEDIUMTEXT NULL COMMENT 'JSON float[] dimension = embedding_dim',
  `image_embedding` MEDIUMTEXT NULL COMMENT 'JSON float[] dimension = embedding_dim',
  `embedding_dim`   SMALLINT UNSIGNED NOT NULL DEFAULT 512,
  `model_name`      VARCHAR(128) NOT NULL DEFAULT 'clip-ViT-B-32',
  `text_norm`       FLOAT NULL COMMENT 'Norme L2 du vecteur texte',
  `image_norm`      FLOAT NULL COMMENT 'Norme L2 du vecteur image',
  `source_image`    VARCHAR(512) NULL,
  `status`          ENUM('pending','processing','ready','failed') NOT NULL DEFAULT 'pending',
  `error_message`   TEXT NULL,
  `created_at`      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_product_model` (`product_id`, `model_name`),
  KEY `idx_status` (`status`),
  KEY `idx_updated_at` (`updated_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 2) tbl_product_ai_metadata
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `tbl_product_ai_metadata` (
  `id`                  BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `product_id`          INT UNSIGNED NOT NULL,
  `dominant_color`      VARCHAR(32) NULL  COMMENT 'Nom couleur (noir, rouge, ...)',
  `dominant_color_hex`  VARCHAR(7)  NULL  COMMENT 'Ex : #1A2B3C',
  `palette`             VARCHAR(255) NULL COMMENT 'Top 3 couleurs hex séparées par |',
  `product_type`        VARCHAR(64) NULL  COMMENT 'chaussure, vêtement, électronique...',
  `style`               VARCHAR(64) NULL  COMMENT 'sport, luxe, casual, business...',
  `gender_target`       ENUM('homme','femme','enfant','unisexe','inconnu') NOT NULL DEFAULT 'inconnu',
  `auto_tags`           TEXT NULL         COMMENT 'JSON array de tags intelligents',
  `brand_detected`      VARCHAR(64) NULL,
  `quality_score`       TINYINT UNSIGNED NULL COMMENT '0-100 score de complétude IA',
  `nsfw_flag`           TINYINT(1) NOT NULL DEFAULT 0,
  `language_detected`   VARCHAR(8) NULL,
  `created_at`          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_product` (`product_id`),
  KEY `idx_color` (`dominant_color`),
  KEY `idx_type`  (`product_type`),
  KEY `idx_style` (`style`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 3) tbl_system_events  (journal système backend)
-- ---------------------------------------------------------------------
-- Important : ne contient QUE des événements système (pas d'analytique
-- utilisateur). tbl_analytics_events reste séparée.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `tbl_system_events` (
  `id`           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `event_type`   VARCHAR(64) NOT NULL COMMENT 'product_created, embedding_generated, indexing_done, ai_failed...',
  `product_id`   INT UNSIGNED NULL,
  `boutique_id`  INT UNSIGNED NULL,
  `status`       ENUM('success','warning','error','info') NOT NULL DEFAULT 'info',
  `message`      VARCHAR(512) NULL,
  `details`      JSON NULL,
  `duration_ms`  INT UNSIGNED NULL,
  `source`       VARCHAR(64) NOT NULL DEFAULT 'backend',
  `created_at`   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_event_type` (`event_type`),
  KEY `idx_product`    (`product_id`),
  KEY `idx_boutique`   (`boutique_id`),
  KEY `idx_status`     (`status`),
  KEY `idx_created`    (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 4) tbl_ai_jobs  (file d'attente, traitement asynchrone fiable)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `tbl_ai_jobs` (
  `id`            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `job_type`      VARCHAR(32) NOT NULL DEFAULT 'product_index'
                  COMMENT 'product_index | reindex | metadata_only',
  `product_id`    INT UNSIGNED NOT NULL,
  `payload`       JSON NULL,
  `status`        ENUM('queued','processing','done','failed','retry') NOT NULL DEFAULT 'queued',
  `attempts`      TINYINT UNSIGNED NOT NULL DEFAULT 0,
  `max_attempts`  TINYINT UNSIGNED NOT NULL DEFAULT 3,
  `last_error`    TEXT NULL,
  `worker_id`     VARCHAR(64) NULL,
  `started_at`    DATETIME NULL,
  `finished_at`   DATETIME NULL,
  `created_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_status_created` (`status`, `created_at`),
  KEY `idx_product` (`product_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
-- =====================================================================
-- FIN DU SCHEMA
-- =====================================================================
