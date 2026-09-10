-- Add per-side archive flags to tbl_conversations.
-- archived_by_cust=1 hides the conversation from the customer's "Toutes" list (shows in "Archivées").
-- archived_by_vendor=1 hides it from the vendor side likewise.
ALTER TABLE tbl_conversations
    ADD COLUMN IF NOT EXISTS archived_by_cust   TINYINT(1) NOT NULL DEFAULT 0,
    ADD COLUMN IF NOT EXISTS archived_by_vendor TINYINT(1) NOT NULL DEFAULT 0;
