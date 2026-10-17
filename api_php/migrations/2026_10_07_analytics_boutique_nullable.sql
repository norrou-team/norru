-- 2026-10-07 : tbl_analytics_events.boutique_id était NOT NULL alors que le code de suivi (ajax_track_event.php)
-- accepte les événements sans boutique (favoris, recherche…). Chaque événement sans boutique échouait en erreur 1048.
ALTER TABLE tbl_analytics_events MODIFY boutique_id INT(11) NULL;
