-- Retour arrière de 2026_10_16_performance_indexes.sql (retire uniquement les index ajoutés).
ALTER TABLE tbl_product DROP INDEX idx_perf_product_shop;
ALTER TABLE tbl_boutiques DROP INDEX idx_perf_shop_name, DROP INDEX idx_perf_shop_owner;
ALTER TABLE tbl_order DROP INDEX idx_perf_order_payment, DROP INDEX idx_perf_order_product;
ALTER TABLE tbl_payment DROP INDEX idx_perf_payment_id, DROP INDEX idx_perf_payment_customer;
ALTER TABLE tbl_payment_boutique DROP INDEX idx_perf_pb_payment, DROP INDEX idx_perf_pb_shop_date, DROP INDEX idx_perf_pb_shopname;
ALTER TABLE follow DROP INDEX idx_perf_follow_following, DROP INDEX idx_perf_follow_follower;
ALTER TABLE notification DROP INDEX idx_perf_notif_follower, DROP INDEX idx_perf_notif_shop;
ALTER TABLE tbl_messages DROP INDEX idx_perf_msg_receiver, DROP INDEX idx_perf_msg_conv;
ALTER TABLE tbl_product_photo DROP INDEX idx_perf_photo_product;
ALTER TABLE tbl_coupons DROP INDEX idx_perf_coupon_shop;
ALTER TABLE tbl_analytics_events DROP INDEX idx_perf_ae_shop_created;
