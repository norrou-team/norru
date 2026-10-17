-- Messages en utf8mb4 (17/10/2026) — à appliquer avec l'accord du propriétaire.
--
-- tbl_messages et tbl_conversations sont en latin1 : tout caractère hors latin1 envoyé dans le chat
-- (emoji 😀, « ⟦ », caractères non latins) est enregistré comme « ? » et perdu. La conversion est sans perte
-- (latin1 → utf8mb4) ; les messages déjà abîmés restent tels quels. Tables petites (≈ 115 messages, 31 conversations).
-- Sauvegarde préalable : backups/mysql/messages-avant-utf8mb4-2026-10-17.sql
-- Retour arrière : recharger cette sauvegarde (reconvertir en latin1 perdrait les emojis enregistrés entre-temps).

ALTER TABLE tbl_messages CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE tbl_conversations CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
