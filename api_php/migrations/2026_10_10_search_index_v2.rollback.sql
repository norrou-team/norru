-- Retour arrière de 2026_10_10_search_index_v2.sql (déclencheurs des tables liées + synonymes ajoutés).
DROP TRIGGER IF EXISTS trg_psize_search_ai;
DROP TRIGGER IF EXISTS trg_psize_search_ad;
DROP TRIGGER IF EXISTS trg_pcolor_search_ai;
DROP TRIGGER IF EXISTS trg_pcolor_search_ad;
DROP TRIGGER IF EXISTS trg_pattr_search_ai;
DROP TRIGGER IF EXISTS trg_pattr_search_au;
DROP TRIGGER IF EXISTS trg_pattr_search_ad;
DROP TRIGGER IF EXISTS trg_paimeta_search_ai;
DROP TRIGGER IF EXISTS trg_paimeta_search_au;
DROP TRIGGER IF EXISTS trg_tcat_search_au;
DROP TRIGGER IF EXISTS trg_mcat_search_au;
DROP TRIGGER IF EXISTS trg_ecat_search_au;
DELETE FROM nouru_search_synonyms WHERE (term_norm, synonym_norm) IN (
  ('ordinateur','informatique'),('batterie','autonomie'),('batterie','powerbank'),('chemise','shirt'),('chemise','tshirt'),('chemise','blouse'),
  ('beaute','cosmetique'),('beaute','maquillage'),('blanc','blanche'),('blanc','white'),('blanc','ivoire'),('noir','noire'),('noir','black'),
  ('rouge','red'),('rouge','bordeaux'),('bleu','bleue'),('bleu','blue'),('bleu','marine'),('vert','verte'),('vert','green'),('jaune','yellow'),
  ('jaune','dore'),('homme','masculin'),('homme','men'),('femme','feminin'),('femme','women'),('enfant','kids'),('enfant','bebe'),('enfant','baby'));
DELETE FROM nouru_search_synonyms WHERE bidirectional = 0;
ALTER TABLE nouru_search_synonyms DROP COLUMN bidirectional;
