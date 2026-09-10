-- =====================================================================
-- TABLE : type_boutique  (version refondue : 16 catégories)
-- =====================================================================

DROP TABLE IF EXISTS `type_boutique`;

CREATE TABLE `type_boutique` (
  `id`                  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `type_boutique_nom`   VARCHAR(150) NOT NULL,
  `date_creation`       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `date_modification`   DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_type_boutique_nom` (`type_boutique_nom`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- DONNÉES : 16 types de boutiques
-- =====================================================================

INSERT INTO `type_boutique` (`id`, `type_boutique_nom`, `date_creation`, `date_modification`) VALUES
(1,  'Mode & Habillement',                    NOW(), NULL),
(2,  'Chaussures, Sacs & Accessoires',        NOW(), NULL),
(3,  'Luxe & Premium',                        NOW(), NULL),
(4,  'Beauté, Santé & Bien-être',             NOW(), NULL),
(5,  'High-Tech & Électronique',              NOW(), NULL),
(6,  'Maison, Mobilier & Cuisine',            NOW(), NULL),
(7,  'Bricolage & Équipements',               NOW(), NULL),
(8,  'Sport & Fitness',                       NOW(), NULL),
(9,  'Loisirs, Culture & Création',           NOW(), NULL),
(10, 'Alimentation & Produits Gourmets',      NOW(), NULL),
(11, 'Enfants & Jouets',                      NOW(), NULL),
(12, 'Automobile & Accessoires',              NOW(), NULL),
(13, 'Animaux & Accessoires',                 NOW(), NULL),
(14, 'Éco-responsable & Durable',             NOW(), NULL),
(15, 'Fournitures & Bureau',                  NOW(), NULL),
(16, 'Boutique Généraliste',                  NOW(), NULL);

COMMIT;
