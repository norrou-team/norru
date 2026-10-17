-- Paiements : MyISAM -> InnoDB (transactions + reprise après crash). Testé sur copie le 12/10/2026 : CHECKSUM identique, ROLLBACK OK.
ALTER TABLE tbl_payment ENGINE=InnoDB;
ALTER TABLE tbl_payment_boutique ENGINE=InnoDB;
