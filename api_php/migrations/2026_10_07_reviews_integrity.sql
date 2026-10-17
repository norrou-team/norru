-- 2026-10-07 : intégrité des avis
-- tbl_rating.rt_id n'avait ni clé primaire ni AUTO_INCREMENT : chaque nouvel avis recevait rt_id = 0,
-- ce qui rendait impossibles les votes, modifications et suppressions ciblées.
-- Règle métier : un seul avis par client et par produit (modifiable, supprimable).

CREATE TABLE IF NOT EXISTS tbl_rating_backup_20261007 AS SELECT * FROM tbl_rating;
CREATE TABLE IF NOT EXISTS tbl_rating_votes_backup_20261007 AS SELECT * FROM tbl_rating_votes;

-- 1. Renuméroter les avis à 0
SET @n := (SELECT COALESCE(MAX(rt_id), 0) FROM tbl_rating);
UPDATE tbl_rating SET rt_id = (@n := @n + 1) WHERE rt_id = 0 ORDER BY date_post;

-- 2. Un seul avis par client/produit : on garde le plus récent
DELETE r1 FROM tbl_rating r1
JOIN tbl_rating r2 ON r1.p_id = r2.p_id AND r1.cust_id = r2.cust_id AND r1.rt_id < r2.rt_id;

-- 3. Clés et médias
ALTER TABLE tbl_rating
  MODIFY rt_id INT(11) NOT NULL,
  ADD PRIMARY KEY (rt_id);
ALTER TABLE tbl_rating MODIFY rt_id INT(11) NOT NULL AUTO_INCREMENT;
ALTER TABLE tbl_rating MODIFY images TEXT NOT NULL DEFAULT '';
ALTER TABLE tbl_rating ADD UNIQUE KEY uq_rating_product_customer (p_id, cust_id);

-- 4. Votes : un vote par client et par avis
DELETE v1 FROM tbl_rating_votes v1
JOIN tbl_rating_votes v2 ON v1.rt_id = v2.rt_id AND v1.cust_id = v2.cust_id AND v1.vote_id < v2.vote_id;
ALTER TABLE tbl_rating_votes
  MODIFY vote_id INT(11) NOT NULL,
  ADD PRIMARY KEY (vote_id);
ALTER TABLE tbl_rating_votes MODIFY vote_id INT(11) NOT NULL AUTO_INCREMENT;
ALTER TABLE tbl_rating_votes ADD UNIQUE KEY uq_vote_review_customer (rt_id, cust_id);
