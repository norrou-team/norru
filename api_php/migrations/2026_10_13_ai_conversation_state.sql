-- Nourú IA : conversations identifiées par une clé fournie par l'app (« Nouvelle conversation » repart de zéro)
-- et état du dialogue (dernière recherche, critères, produits montrés) pour comprendre « moins cher », « en rouge »…
ALTER TABLE nouru_ai_conversations
  ADD COLUMN client_key VARCHAR(64) NULL AFTER session_key,
  ADD COLUMN state LONGTEXT NULL AFTER title,
  ADD KEY idx_ai_conv_client (session_key, client_key);
ALTER TABLE nouru_ai_conversations ADD KEY idx_ai_conv_clientkey (client_key);
