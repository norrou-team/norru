-- 2026-10-07 : la colonne favories.id n'était pas AUTO_INCREMENT.
-- Conséquence : seul le premier favori (id 0) pouvait être enregistré, les suivants échouaient en silence.
-- Une copie de sécurité est conservée dans favories_backup_20261007.
CREATE TABLE IF NOT EXISTS favories_backup_20261007 AS SELECT * FROM favories;
ALTER TABLE favories MODIFY id INT(11) NOT NULL AUTO_INCREMENT;
ALTER TABLE favories ADD INDEX IF NOT EXISTS idx_fav_client_product (id_client, id_produit);
