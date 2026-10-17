-- Retour arrière de 2026_10_10_product_search_foundation.sql
-- ATTENTION : supprime l'index de recherche, les synonymes et les définitions d'attributs créés par la migration
-- (ils se reconstruisent : php nouru_/app/scripts/search-index-rebuild.php). Les produits, photos et attributs
-- existants ne sont pas touchés. Les colonnes élargies de tbl_product ne sont PAS remises à 255 (cela couperait du texte).
DROP TRIGGER IF EXISTS trg_product_search_ai;
DROP TRIGGER IF EXISTS trg_product_search_au;
DROP TRIGGER IF EXISTS trg_product_search_ad;
DROP TRIGGER IF EXISTS trg_ai_jobs_bi;
DROP TRIGGER IF EXISTS trg_ai_jobs_bu;
ALTER TABLE tbl_ai_jobs DROP INDEX uq_ai_jobs_dedupe;
ALTER TABLE tbl_ai_jobs DROP INDEX idx_ai_jobs_type_status;
ALTER TABLE tbl_ai_jobs DROP COLUMN dedupe_key, DROP COLUMN run_after;
DROP TABLE IF EXISTS nouru_product_search_index;
DROP TABLE IF EXISTS nouru_search_synonyms;
DROP TABLE IF EXISTS nouru_attribute_definitions;
-- Les jobs 'search_index' restent dans tbl_ai_jobs (historique) ; pour les retirer :
-- DELETE FROM tbl_ai_jobs WHERE job_type = 'search_index';
