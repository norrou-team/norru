-- Index de performance (16/10/2026) — à appliquer avec l'accord du propriétaire.
--
-- Les jointures et filtres les plus fréquents n'ont pas d'index : boutique d'un produit (nom_boutique),
-- lignes d'une commande (payment_id), commandes d'une boutique, notifications et messages d'un utilisateur,
-- photos d'un produit, abonnés d'une boutique. Aujourd'hui les tables sont petites (≤ 2 400 lignes) et le gain
-- est faible ; à quelques milliers de commandes / messages, ces requêtes passeraient d'un parcours complet
-- de table à une lecture directe. Aucune donnée n'est modifiée ; retour arrière : 2026_10_16_performance_indexes.rollback.sql

ALTER TABLE tbl_product ADD INDEX idx_perf_product_shop (nom_boutique);
ALTER TABLE tbl_boutiques ADD INDEX idx_perf_shop_name (nom_boutique), ADD INDEX idx_perf_shop_owner (id_proprietaire);
ALTER TABLE tbl_order ADD INDEX idx_perf_order_payment (payment_id), ADD INDEX idx_perf_order_product (product_id);
ALTER TABLE tbl_payment ADD INDEX idx_perf_payment_id (payment_id), ADD INDEX idx_perf_payment_customer (customer_id, payment_date);
ALTER TABLE tbl_payment_boutique ADD INDEX idx_perf_pb_payment (payment_id), ADD INDEX idx_perf_pb_shop_date (boutique_id, payment_date), ADD INDEX idx_perf_pb_shopname (nom_boutique);
ALTER TABLE follow ADD INDEX idx_perf_follow_following (id_following), ADD INDEX idx_perf_follow_follower (id_follower);
ALTER TABLE notification ADD INDEX idx_perf_notif_follower (id_follower, vues), ADD INDEX idx_perf_notif_shop (id_boutique);
ALTER TABLE tbl_messages ADD INDEX idx_perf_msg_receiver (receiver_id, vus), ADD INDEX idx_perf_msg_conv (conv_id);
ALTER TABLE tbl_product_photo ADD INDEX idx_perf_photo_product (p_id);
ALTER TABLE tbl_coupons ADD INDEX idx_perf_coupon_shop (boutique_id, status);
ALTER TABLE tbl_analytics_events ADD INDEX idx_perf_ae_shop_created (boutique_id, created_at);
