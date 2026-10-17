-- Qualité des fiches dans l'index (aucune donnée vendeur modifiée) :
--   quality_score : 0 à 100 (photo réellement présente 40, prix plausible 25, nom descriptif 20, description 15)
--   quality_flags : problèmes détectés (photo_absente, photo_introuvable, prix_suspect, nom_non_descriptif, sans_description, sans_categorie)
-- Les fiches complètes passent devant à pertinence égale ; le rapport scripts/catalog-quality-report.php liste les corrections à faire.
ALTER TABLE nouru_product_search_index
  ADD COLUMN quality_score TINYINT UNSIGNED NOT NULL DEFAULT 0 AFTER published_at,
  ADD COLUMN quality_flags VARCHAR(160) NOT NULL DEFAULT '' AFTER quality_score;
