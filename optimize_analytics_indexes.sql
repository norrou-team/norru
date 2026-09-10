-- Script SQL pour optimiser les performances des requêtes de produits récemment consultés
-- À exécuter une seule fois sur la base de données

-- Index pour les requêtes d'utilisateurs connectés
CREATE INDEX IF NOT EXISTS idx_analytics_user_views 
ON tbl_analytics_events(cust_id, event_type, created_at, product_id);

-- Index pour les requêtes de visiteurs (session_id)
CREATE INDEX IF NOT EXISTS idx_analytics_session_views 
ON tbl_analytics_events(session_id, event_type, created_at, product_id);

-- Index pour les requêtes de visiteurs (ip_address)
CREATE INDEX IF NOT EXISTS idx_analytics_ip_views 
ON tbl_analytics_events(ip_address, event_type, created_at, product_id);

-- Index composite pour le nettoyage des vieux événements
CREATE INDEX IF NOT EXISTS idx_analytics_cleanup 
ON tbl_analytics_events(created_at);

-- Index sur product_id pour les jointures
CREATE INDEX IF NOT EXISTS idx_analytics_product 
ON tbl_analytics_events(product_id);

-- Optimiser la table après création des index
OPTIMIZE TABLE tbl_analytics_events;

-- Vérifier les index créés
SHOW INDEX FROM tbl_analytics_events;
