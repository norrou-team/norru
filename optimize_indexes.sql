-- Optimisation des index pour améliorer les performances du filtrage
-- Exécuter ce script une seule fois pour créer les index

-- Index sur tbl_product pour optimiser les requêtes de filtrage
ALTER TABLE tbl_product 
ADD INDEX idx_boutique_active (nom_boutique, p_is_active),
ADD INDEX idx_categorie (tcat_id),
ADD INDEX idx_offre (offre_speciale),
ADD INDEX idx_name_search (p_name(50)),
ADD INDEX idx_price (p_current_price),
ADD INDEX idx_date_pub (date_publication),
ADD INDEX idx_end_date (end_date);

-- Index sur tbl_rating pour optimiser les jointures
ALTER TABLE tbl_rating
ADD INDEX idx_product_rating (p_id, rating);

-- Index sur tbl_boutiques
ALTER TABLE tbl_boutiques
ADD INDEX idx_nom_boutique (nom_boutique(50));

-- Vérifier les index créés
SHOW INDEX FROM tbl_product;
SHOW INDEX FROM tbl_rating;
SHOW INDEX FROM tbl_boutiques;
