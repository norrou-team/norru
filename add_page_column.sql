-- Ajouter la colonne 'page' à la table tbl_analytics_events si elle n'existe pas
ALTER TABLE tbl_analytics_events 
ADD COLUMN IF NOT EXISTS page VARCHAR(50) NULL AFTER event_type;

-- Créer un index pour améliorer les performances des requêtes
CREATE INDEX IF NOT EXISTS idx_session_event_boutique ON tbl_analytics_events(session_id, event_type, boutique_id);

-- Afficher la structure de la table pour vérification
DESCRIBE tbl_analytics_events;
