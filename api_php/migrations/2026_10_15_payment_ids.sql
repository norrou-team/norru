-- Identifiants uniques pour les commandes (15/10/2026).
--
-- tbl_payment et tbl_payment_boutique n'avaient ni clé primaire ni AUTO_INCREMENT : chaque nouvelle ligne
-- recevait id = 0. Toute mise à jour « WHERE id = ? » (tableau de bord vendeur, pages admin historiques)
-- modifiait alors TOUTES les lignes à 0 d'un coup : 72 commandes s'étaient retrouvées « Prête au retrait »,
-- y compris des livraisons à domicile et des commandes non payées.
--
-- Les lignes existantes gardent leur id ; celles à 0 reçoivent un id unique (ordre chronologique).
-- Sauvegarde préalable : backups/mysql/paiements-avant-ids-2026-10-15.sql
-- Retour arrière : 2026_10_15_payment_ids.rollback.sql

SET @n := (SELECT COALESCE(MAX(id), 0) FROM tbl_payment_boutique);
UPDATE tbl_payment_boutique SET id = (@n := @n + 1) WHERE id = 0 ORDER BY payment_date, payment_id, nom_boutique;
ALTER TABLE tbl_payment_boutique ADD PRIMARY KEY (id), MODIFY id INT(11) NOT NULL AUTO_INCREMENT;

SET @n := (SELECT COALESCE(MAX(id), 0) FROM tbl_payment);
UPDATE tbl_payment SET id = (@n := @n + 1) WHERE id = 0 ORDER BY payment_date, payment_id;
ALTER TABLE tbl_payment ADD PRIMARY KEY (id), MODIFY id INT(11) NOT NULL AUTO_INCREMENT;
