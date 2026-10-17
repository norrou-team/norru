-- Nettoyage du journal des recherches : lignes générées par les évaluations et tests automatiques (10–12/10/2026).
-- Signature : aucun client connecté, une session différente pour CHAQUE requête (appels HTTP sans cookie),
-- dans la période des campagnes de test. Conservées : les frappes humaines progressives (12/10 23:28–23:31, 13/10).
-- Sauvegarde : backups/mysql/nouru_search_queries-avant-nettoyage-2026-10-13.sql
CREATE TEMPORARY TABLE tmp_single_sessions AS
  SELECT session_key FROM nouru_search_queries GROUP BY session_key HAVING COUNT(*) = 1;
DELETE q FROM nouru_search_queries q
  JOIN tmp_single_sessions s ON s.session_key = q.session_key
 WHERE q.cust_id IS NULL
   AND q.created_at >= '2026-10-10 00:00:00' AND q.created_at < '2026-10-13 00:00:00'
   AND NOT (q.created_at BETWEEN '2026-10-12 23:28:00' AND '2026-10-12 23:31:00');
SELECT ROW_COUNT() AS lignes_supprimees;
