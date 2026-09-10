-- Sample seed data for tbl_live_events (messages in French)
-- Adjust live_id / cust_id / product_id as needed for your environment

INSERT INTO `tbl_live_events` (`live_id`, `cust_id`, `event_type`, `event_action`, `product_id`, `payload`, `created_at`) VALUES
(101, 12, 'reaction', 'like', NULL, '{"text":"Jean Dupont a aimé ce live ❤️"}', NOW()),
(101, 34, 'activity', 'share', NULL, '{"text":"Marie a partagé ce live via WhatsApp","platform":"whatsapp"}', NOW()),
(101, 45, 'activity', 'share', NULL, '{"text":"Paul a partagé ce live via Facebook","platform":"facebook"}', NOW()),
(101, 12, 'activity', 'add_to_cart', 555, '{"text":"Jean Dupont a ajouté Produit X au panier","product_name":"Produit X"}', NOW()),
(101, 12, 'activity', 'buy', 555, '{"text":"Jean Dupont a acheté Produit X","product_name":"Produit X","qty":1}', NOW()),
(101, NULL, 'activity', 'low_stock', 556, '{"text":"Produit Y bientôt épuisé (2 restant)","stock":2,"product_name":"Produit Y"}', NOW()),
(102, 22, 'reaction', 'fire', NULL, '{"text":"Lucie a réagi 🔥"}', NOW()),
(102, 23, 'reaction', 'laugh', NULL, '{"text":"Ahmed a réagi 😂"}', NOW());

-- End of seed
