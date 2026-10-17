# Live Commerce NOURU — audit, architecture et procédures

Dernière mise à jour : 9 octobre 2026. Ce document décrit ce qui existe réellement, les défauts confirmés puis corrigés, ce qui reste à faire et comment déployer / tester.

## 1. Architecture

| Couche | Rôle | Fichiers principaux |
|---|---|---|
| Média temps réel | Diffusion audio/vidéo, invités à l'écran | LiveKit Cloud (jamais Socket.IO pour la vidéo) |
| Jetons LiveKit | Droits de chaque participant (spectateur, vendeur, invité) | `livekit/token-service.php` |
| Contrôle des participants | Couper la caméra/micro d'un invité, fermer une salle | `livekit/_admin_api.php` (API d'administration, clés côté serveur uniquement) |
| Webhook LiveKit | Fin de salle (signature obligatoire) | `livekit/webhook-handler.php` |
| Règles métier | Live, produits, commentaires, modération, bilan | `nouru_/app/api_php/api_live_commerce.php`, `_live_pro.php` |
| Commande et paiement | Panier central, réservation de stock, paiement | `add_to_cart_ajax.php`, `api_mobile_orders.php`, `_commerce_finance.php`, `api_payment_gateway.php` |
| Application client | Pager vertical type TikTok, chat, produits, panier | `src/screens/LiveScreen.tsx`, `src/modules/live/*` |
| Application vendeur | Préparation, studio, invités, modération, bilan | `src/screens/dashboard/StartLiveScreen.tsx`, `src/screens/VendorLiveScreen.tsx` |

Le mobile ne reçoit que des jetons de session générés par le serveur. `LIVEKIT_API_SECRET` ne quitte jamais le serveur.

Deux modes (choix dans « Mode du live ») :
- **Classique** : seul le vendeur diffuse. Peu de ressources serveur.
- **Interactif** : jusqu'à 3 invités acceptés par le vendeur apparaissent à l'écran. Chaque invité publie une piste vidéo et audio : prévoir plus de bande passante et de ressources LiveKit.

## 2. Défauts confirmés et corrigés

### Critiques
| # | Défaut | Cause | Correction |
|---|---|---|---|
| C1 | N'importe qui pouvait terminer un live ou fausser les spectateurs | `webhook-handler.php` n'avait aucune vérification de signature | Signature JWT HS256 + empreinte SHA-256 du corps obligatoires ; plus de comptage de spectateurs par webhook |
| C2 | Ventes fictives, stock débité sans paiement | `purchase_live_product` acceptait un prix du téléphone et ne créait aucune commande | Action fermée (HTTP 410) |
| C3 | Prix choisi par le client | `create_live_checkout` utilisait `value` envoyé par l'application | Action fermée (HTTP 410) : le live passe par le panier central |
| C4 | Chiffre d'affaires falsifiable | `track_event` acceptait `purchase` avec une valeur libre | Type `purchase` refusé ; commandes et CA calculés depuis les vraies commandes |
| C5 | « Server error » dès la 2e demande d'intervention | Ancien index unique `(live_id, user_id)` alors que le code écrit `requester_user_id` | Migration + une seule ligne par spectateur et par live |

### Élevés
| # | Défaut | Correction |
|---|---|---|
| H1 | Compteur de spectateurs gonflable (clé de session envoyée par le téléphone) et jamais décrémenté à la sortie | Clé choisie par le serveur (`u<id>` ou session), action `viewer_leave`, pic enregistré |
| H2 | Réglages « commentaires / réactions » enregistrés mais non appliqués | Appliqués côté serveur (le vendeur et les modérateurs écrivent toujours) |
| H3 | Prix affiché au live ≠ prix facturé | Le prix du live est mémorisé à l'ajout au panier puis revalidé par le serveur à la commande (live encore en direct, produit présent dans le live) |
| H4 | Stock du live parfois supérieur au stock réel | Stock affiché aux spectateurs = minimum entre stock du live et stock boutique |
| H5 | Aucune modération déléguée, pas de signalement | Modérateurs désignés (max 5), exclusion / réintégration, commentaire épinglé, signalement (3 signalements masquent le message) |
| H6 | Jetons LiveKit délivrés pour un live terminé, sans limite | Refus si le live n'est pas en direct, 40 jetons/min/session |
| H7 | Live jamais fermé si le vendeur disparaît ; salle LiveKit laissée ouverte | Signal vendeur toutes les 20 s, fermeture automatique après 4 min sans signal, `DeleteRoom` à la fin |
| H8 | Réactions et événements sans limite de cadence | Limites par session |
| H9 | `@livekit/react-native-webrtc` non déclaré dans `package.json` | Déclaré (`^144.1.2`) |
| H10 | Un live terminé pouvait être relancé | Refus (`live_already_ended`) |

## 3. Règle d'attribution des ventes

> Une commande est attribuée au live quand le client a ajouté le produit au panier depuis le live pendant sa diffusion et l'a commandé avant la fin du live ; son prix est alors celui du live, vérifié par le serveur.

Le rattachement est enregistré dans `tbl_order.live_id` et `tbl_payment_boutique.live_id / source = 'live'`. Le bilan distingue : commandes **créées**, **payées (confirmées)**, **en attente** et **échouées / expirées**. Le chiffre d'affaires ne compte que les paiements confirmés, par devise.

## 4. Changements de base de données

Fichiers : `nouru_/app/api_php/migrations/2026_10_09_live_interventions_fix.sql` (manuel) et création automatique par `lp_ensure_schema()` à la première requête de l'API live.

- `nouru_live_interventions` : index unique `(live_id, requester_user_id)`, colonnes `cam_allowed`, `mic_allowed`.
- `nouru_live_events` : `last_vendor_ping`, `peak_viewers`, `pinned_comment_id`, `end_reason`.
- `tbl_order` : `live_id`. Index sur `tbl_order.live_id` et `tbl_payment_boutique.live_id`.
- Nouvelles tables : `nouru_live_moderators`, `nouru_live_comment_reports`.
- Retour arrière de la migration d'interventions : voir le commentaire en fin de fichier SQL. **Sauvegarder la base avant toute migration en production.**

## 5. Fonctionnalités opérationnelles (testées côté serveur)

- Diffusion LiveKit, jetons par rôle, invités avec droits caméra/micro modifiables en direct par le vendeur.
- Spectateurs : compteur honnête, message « X a rejoint le live », chat paginé, anti-spam, signalement, chat masquable.
- Vendeur : épingler un produit, modération (supprimer, exclure, épingler un commentaire, modérateurs), préparation avec test caméra / micro / connexion, bilan de fin de live réel.
- Vente : ajout au panier depuis le live, prix du live appliqué par le serveur, commande par le système central, réservation de stock atomique.

## 6. Incomplet ou non vérifié

- **Aucun test sur appareil réel n'a été exécuté** par l'auteur de ce document : réception vidéo/audio multi-spectateurs, caméra d'invité, reconnexion après coupure Wi-Fi/4G, comportement avec un réseau instable. À faire avec un development build.
- Pas de tests automatisés TypeScript (seulement `tsc`) ; les tests automatisés couvrent l'API et la base.
- Pause du live : non implémentée.
- Les 3 invités maximum et les limites de modérateurs sont des choix de départ à ajuster selon la charge LiveKit.
- Le prix du live affiché dans le panier d'une session ouverte avant la fin du live reste celui du live jusqu'au paiement, où le prix catalogue est de nouveau appliqué si le live est terminé (le récapitulatif de paiement montre le montant exact).
- Passerelle de paiement : signatures de webhooks et table d'événements dédupliqués (`INSERT IGNORE`) déjà en place ; relue superficiellement, non rejouée en conditions réelles. `NOURU_ALLOW_UNSIGNED_MAXICASH_WEBHOOKS` doit être **absent / différent de 1** en production.
- `ajax_live_admin.php`, `ajax_live_like.php`, `ajax_live_share.php` : endpoints historiques non utilisés par l'application actuelle ; à supprimer ou à auditer avant exposition publique.

## 7. Tests

```bash
# Windows / XAMPP (Apache et MySQL démarrés)
php nouru_/app/api_php/tests/live_pro_test.php
# ou vers un autre serveur :
php nouru_/app/api_php/tests/live_pro_test.php https://api.example.com/chemin
```

Dernier résultat (9 octobre 2026, base locale) : **54 réussis, 0 échoué**. Couverture : compteur de spectateurs, commentaires (ouverts/fermés, anti-spam, pagination), modérateurs et droits, signalement, ventes fermées, prix du live dans le panier, commande réelle rattachée au live, course à 6 acheteurs pour le dernier exemplaire (un seul réservé), invités vidéo, jetons LiveKit, webhook non signé, bilan, fermeture automatique.

Le test crée un live `TEST_LIVE_PRO`, restaure le stock du produit utilisé et nettoie ses données.

## 8. Configuration serveur requise

- Variables : `LIVEKIT_WS_URL`, `LIVEKIT_API_KEY`, `LIVEKIT_API_SECRET` (fichier `.env` du serveur, jamais dans l'application).
- Webhook LiveKit : URL `https://<domaine>/livekit/webhook-handler.php` configurée dans le tableau de bord LiveKit (la signature est vérifiée avec la même clé API).
- Extension PHP `curl` activée (appels d'administration LiveKit).
- Planification conseillée : `php scripts/cron-release-expired-orders.php` toutes les 5 minutes (libération des réservations expirées).

## 9. Compilation

Expo Go **ne** supporte **pas** la diffusion native. Utiliser un development build :

```bash
cd nouru_/app
npm install
npx expo prebuild --clean        # génère android/ et ios/ avec @livekit/react-native-expo-plugin
npx expo run:android             # development build sur appareil Android
# ou build cloud
eas build --profile development --platform android
```

Production : `eas build --profile production --platform android|ios`. Après toute modification de dépendances natives, refaire un build (le JS seul ne suffit pas).

## 10. Risques restants et recommandations

1. Valider sur 3 téléphones Android réels (vendeur + 2 spectateurs + 1 invité) avant l'ouverture au public.
2. Surveiller la consommation LiveKit en mode interactif ; prévoir un plafond de lives simultanés.
3. Ajouter une alerte (e-mail/WhatsApp) quand `end_reason = 'vendor_lost'` devient fréquent : signe de réseaux vendeurs instables.
4. Mettre en place des sauvegardes MySQL quotidiennes avant chaque migration.
5. Ajouter des tests d'interface (Detox / Maestro) pour le pager de lives et le paiement dans le live.
