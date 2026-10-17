-- Retour arrière de 2026_10_15_payment_ids.sql : retire l'AUTO_INCREMENT et la clé primaire.
-- (Les id attribués restent ; pour revenir exactement à l'état précédent, recharger
--  backups/mysql/paiements-avant-ids-2026-10-15.sql.)
ALTER TABLE tbl_payment_boutique MODIFY id INT(11) NOT NULL, DROP PRIMARY KEY;
ALTER TABLE tbl_payment MODIFY id INT(11) NOT NULL, DROP PRIMARY KEY;
