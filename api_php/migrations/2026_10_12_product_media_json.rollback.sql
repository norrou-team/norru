UPDATE tbl_product SET p_condition = p_media_json WHERE p_media_json IS NOT NULL AND p_condition = '';
ALTER TABLE tbl_product DROP COLUMN p_media_json;
