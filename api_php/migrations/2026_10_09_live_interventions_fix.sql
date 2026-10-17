-- Interventions vidéo : un invité par (live, demandeur) et contrôle caméra / micro par le vendeur.
-- Cause du « server error » : l'ancien index unique (live_id, user_id) ignorait requester_user_id,
-- donc deux demandes sur le même live se heurtaient (« Duplicate entry '38-0' »).
UPDATE nouru_live_interventions SET requester_user_id = user_id WHERE requester_user_id = 0 AND user_id > 0;
UPDATE nouru_live_interventions SET user_id = requester_user_id WHERE requester_user_id > 0;
DELETE a FROM nouru_live_interventions a JOIN nouru_live_interventions b
  ON a.live_id = b.live_id AND a.requester_user_id = b.requester_user_id AND a.id < b.id;
ALTER TABLE nouru_live_interventions
  DROP INDEX uniq_live_intervention_user,
  ADD UNIQUE KEY uniq_live_intervention_requester (live_id, requester_user_id),
  MODIFY user_id INT NOT NULL DEFAULT 0,
  ADD COLUMN IF NOT EXISTS cam_allowed TINYINT(1) NOT NULL DEFAULT 1,
  ADD COLUMN IF NOT EXISTS mic_allowed TINYINT(1) NOT NULL DEFAULT 1;
-- Retour arrière : ALTER TABLE nouru_live_interventions DROP INDEX uniq_live_intervention_requester,
--   ADD UNIQUE KEY uniq_live_intervention_user (live_id, user_id), DROP COLUMN cam_allowed, DROP COLUMN mic_allowed;
