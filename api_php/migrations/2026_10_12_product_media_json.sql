-- p_condition contenait, pour les produits publiés depuis l'app mobile, un JSON technique (galerie, tailles,
-- couleurs, gros) affiché tel quel comme « État / Garantie » sur le web. Ce JSON passe dans p_media_json ;
-- p_condition redevient le texte libre de garantie. Lecteurs : p_media_json puis repli sur p_condition.
ALTER TABLE tbl_product ADD COLUMN p_media_json LONGTEXT NULL AFTER p_condition;
UPDATE tbl_product SET p_media_json = p_condition, p_condition = ''
 WHERE p_media_json IS NULL AND p_condition LIKE '{%' AND JSON_VALID(p_condition);
