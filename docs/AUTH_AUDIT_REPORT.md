# NOURU - Audit et durcissement authentification

Date: 2026-06-05

## Cause de "Network Request Failed"

La cause principale etait la configuration des URLs API en developpement:

- `.env` contient `EXPO_PUBLIC_API_BASE_URL=https://api.kimrah.com`.
- En mode Expo dev, cette URL de production etait tentee avant les URLs LAN/XAMPP.
- Depuis un telephone, `localhost` et `127.0.0.1` pointent vers le telephone, pas vers le PC.
- Si la prod HTTPS n'est pas joignable, si le certificat est absent/invalide, ou si XAMPP n'est pas accessible sur le LAN, React Native renvoie souvent seulement `Network Request Failed`.
- Les headers CORS n'autorisaient pas encore `Authorization`, `X-Device-Id`, `X-Device-Name`.

Correctif applique:

- En developpement, les URLs LAN/Metro/XAMPP passent maintenant avant la production.
- Les logs dev affichent les URLs tentees quand une requete echoue.
- L'API accepte maintenant les headers d'authentification et d'appareil.

## Fichiers modifies

- `src/config/api.ts`: ordre des candidats API corrige pour Expo dev.
- `src/api/http.ts`: diagnostics reseau, headers JWT/device, debug attempts.
- `src/auth/AuthContext.tsx`: access token, refresh token, refresh automatique, OTP e-mail, logout appareil.
- `src/screens/AuthScreenVisual.tsx`: methode de connexion `E-mail OTP`.
- `api_php/api_mobile_auth.php`: backend auth unifie et durci.

## Backend ajoute

Endpoints/actions dans `api_mobile_auth.php`:

- `email_login`: connexion par e-mail ou telephone + mot de passe.
- `request_email_otp`: envoi OTP e-mail passwordless.
- `verify_email_otp`: verification OTP e-mail, creation/fusion compte.
- `request_phone_otp`: OTP SMS avec rate-limit.
- `verify_phone_otp`: verification telephone, creation/fusion compte.
- `refresh_token`: rotation access/refresh token.
- `logout_device`: revocation de l'appareil courant.
- `logout_all`: revocation de tous les appareils du compte.
- `social_login`: Google/Facebook/Apple compatible avec fusion par identite/e-mail/telephone.

## Tables creees ou completees

- `nouru_auth_identities`: liaison provider OAuth/OTP/e-mail/telephone.
- `nouru_phone_otps`: codes OTP SMS.
- `nouru_email_otps`: codes OTP e-mail passwordless.
- `nouru_email_verifications`: verification e-mail classique.
- `nouru_login_history`: historique legacy compatible.
- `tbl_user_sessions`: sessions multi-appareils avec refresh token hash.
- `tbl_auth_logs`: logs login/logout/refresh/echecs.

Colonnes ajoutees si absentes dans `tbl_customer`:

- `email_verified`
- `phone_verified`
- `auth_methods`
- `last_login_at`

## Securite atteinte

Deja applique:

- Access token JWT 15 minutes.
- Refresh token JWT 30 jours.
- Rotation du refresh token.
- Stockage backend par hash SHA-256, pas en clair.
- Blacklist de tokens revoques via `tbl_token_blacklist`, avec architecture Redis-ready via le service Node optionnel.
- Revocation appareil.
- Revocation globale.
- Rate limiting par IP, appareil et compte sur e-mail login et OTP.
- Historique des evenements auth.
- Compatibilite anciens mots de passe MD5 avec rehash automatique.
- Fusion de compte par identite provider, e-mail ou telephone.
- Reponses JSON homogenes.
- Appareils connectes visibles dans le profil client avec revocation d'une session distante.
- JWT centralise cote mobile: les appels API peuvent recevoir automatiquement `Authorization`, `X-Session-Id` et device headers.
- OTP e-mail/SMS non expose: le code n'est plus renvoye dans la reponse API, ni affiche dans l'app.
- Renvoi OTP limite par delai de 60 secondes et expiration 10 minutes.
- Popup OTP professionnelle avec verification et renvoi temporise.
- OAuth officiel: suppression des profils sociaux factices de dev, verification email Google, bouton Apple branche via `EXPO_PUBLIC_APPLE_CLIENT_ID`.
- Double verification backend pour actions sensibles via `request_sensitive_otp` et `verify_sensitive_otp`.

Encore a configurer en production:

- `NOURU_JWT_SECRET` fort et unique sur le serveur.
- HTTPS valide sur l'API publique.
- Webhook e-mail `NOURU_EMAIL_WEBHOOK_URL`.
- Webhook SMS `NOURU_SMS_WEBHOOK_URL`.
- Identifiants Google/Facebook/Apple reels.
- Firebase `google-services.json` + SHA-1/SHA-256.
- Politique CORS restreinte au domaine/app de production.
- Rate limiting serveur global via Nginx/Apache/Cloudflare.

## Frontend ajoute

- Stockage securise `session_id`, user, `jwt`, `refresh_token`.
- Refresh automatique au demarrage via `refresh_token`.
- Fallback legacy via action `session`.
- Connexion e-mail + mot de passe.
- Connexion telephone OTP.
- Connexion e-mail OTP passwordless.
- Logout qui revoque l'appareil cote API.
- Diagnostics reseau visibles en mode dev.

## Tests effectues

- `php -l api_php/api_mobile_auth.php`: OK.
- `npm run typecheck`: OK.
- `npm run test:auth`: script automatise ajoute pour inscription -> refresh -> logout device -> refresh revoque. Il necessite Apache/XAMPP actif ou `NOURU_TEST_API_BASE_URL` vers une API joignable.

Service optionnel ajoute:

- `nouru_/auth-service`: service Node/Express de migration progressive, non branche par defaut.
- Commandes depuis l'app: `npm run auth:install` et `npm run auth:start`.
- Branchement mobile optionnel via `EXPO_PUBLIC_AUTH_SERVICE_BASE_URL`.
- Support JWT, sessions MySQL, blacklist Redis si `REDIS_URL` existe, fallback MySQL sinon.

Tests a faire sur appareils reels:

- Scanner QR Expo sur Android avec le PC et le telephone sur le meme Wi-Fi.
- Verifier que l'URL LAN affichee par Metro est joignable depuis le telephone.
- Tester inscription client.
- Tester inscription fournisseur + creation boutique.
- Tester connexion e-mail/mot de passe.
- Tester connexion telephone OTP avec webhook SMS.
- Tester connexion e-mail OTP avec webhook e-mail.
- Tester refresh token apres expiration access token.
- Tester logout appareil.
- Tester OAuth Google/Facebook avec vrais Client IDs.
- Tester Firebase/Auth/FCM sur dev build EAS.

## Recommandations futures

- Ajouter un vrai service Node/Express auth uniquement si le backend PHP doit etre remplace progressivement.
- Ajouter blacklist Redis pour tokens revoques a tres grande echelle.
- Ajouter detection brute force par device + IP + compte.
- Ajouter tableau "appareils connectes" dans le profil.
- Activer biometrie seulement dans dev build/EAS ou Expo Go compatible, avec fallback propre.
- Centraliser les appels API proteges pour envoyer automatiquement le JWT.
- Ajouter tests API automatises pour auth et refresh token.
