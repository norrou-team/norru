-- =====================================================================
--  type_boutique_categories_seed.sql
--  Pivot : chaque type_boutique → racines de catégories autorisées.
--  L'arbre descendant suit automatiquement (parent_id).
-- =====================================================================

SET FOREIGN_KEY_CHECKS = 0;
TRUNCATE TABLE type_boutique_categories;
SET FOREIGN_KEY_CHECKS = 1;

INSERT INTO type_boutique_categories (type_boutique_id, category_id) VALUES
-- 1. Mode & Habillement -> Mode + Chaussures/Sacs + Luxe (option)
 (1, 1), (1, 2), (1, 3),

-- 2. Chaussures, Sacs & Accessoires -> Chaussures/Sacs + Mode
 (2, 2), (2, 1),

-- 3. Luxe & Premium -> Luxe + Mode + Chaussures/Sacs + Beauté (parfums niche)
 (3, 3), (3, 1), (3, 2), (3, 4),

-- 4. Beauté, Santé & Bien-être -> Beauté/Santé
 (4, 4),

-- 5. High-Tech & Électronique -> High-Tech
 (5, 5),

-- 6. Maison, Mobilier & Cuisine -> Maison + Bricolage (équipements maison)
 (6, 6), (6, 7),

-- 7. Bricolage & Équipements -> Bricolage + Maison
 (7, 7), (7, 6),

-- 8. Sport & Fitness -> Sport
 (8, 8),

-- 9. Loisirs, Culture & Création -> Loisirs
 (9, 9),

-- 10. Alimentation & Produits Gourmets -> Alimentation
 (10, 10),

-- 11. Enfants & Jouets -> Enfants + Mode (rayon enfant)
 (11, 11), (11, 1),

-- 12. Automobile & Accessoires -> Automobile
 (12, 12),

-- 13. Animaux & Accessoires -> Animaux
 (13, 13),

-- 14. Éco-responsable & Durable -> Éco + Mode + Maison + Beauté (transversal)
 (14, 14), (14, 1), (14, 6), (14, 4),

-- 15. Fournitures & Bureau -> Bureau
 (15, 15),

-- 16. Boutique Généraliste -> TOUTES les racines (1..15)
 (16, 1), (16, 2), (16, 3), (16, 4), (16, 5),
 (16, 6), (16, 7), (16, 8), (16, 9), (16, 10),
 (16, 11), (16, 12), (16, 13), (16, 14), (16, 15);
