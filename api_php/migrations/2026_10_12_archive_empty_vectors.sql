-- Archivage des structures vectorielles vides (0 ligne, aucun code ne les lit ni ne les écrit - vérifié le 12/10/2026).
-- Renommées, pas supprimées : retour arrière immédiat avec le fichier .rollback.sql.
RENAME TABLE product_embeddings TO archive_20261012_product_embeddings;
RENAME TABLE tbl_image_search_features TO archive_20261012_tbl_image_search_features;
