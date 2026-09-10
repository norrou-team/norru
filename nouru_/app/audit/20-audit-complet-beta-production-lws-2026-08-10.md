# Audit complet NOURU - beta, production et deploiement LWS

Date: 10 aout 2026  
Projet: `C:\xampp\htdocs\00\htdocs\EVANTO\KIMRAH\nouru_\app`  
Reference operationnelle LWS: [`../../guide_100_pourcent_nouru.md`](../../guide_100_pourcent_nouru.md)

---

## 1. Verdict executif

L'application NOURU est avancee cote produit, mais elle n'est pas encore prete pour une beta fermee publique ni pour une mise en production stores. Le code couvre deja une grande partie des parcours metier, y compris auth, panier, commandes, paiements, live, wallet et dashboards vendeur. En revanche, la chaine de release et la preuve de production restent insuffisantes.

### Score reel au 10 aout 2026

| Axe | Niveau estime | Commentaire |
|---|---:|---|
| Surface fonctionnelle codee | **~82 %** | Le produit existe reellement, ce n'est plus un prototype UI. |
| Preparation beta fermee | **~55 %** | Possible apres fermeture des P0 infra, paiements, push et monitoring. |
| Preparation production reelle | **~40 %** | Trop de prerequis externes et de preuves manquantes. |
| Gate production automatique | **39 %** | **9 controles valides / 23** via `php scripts/validate-production-stack.php`. |
| Paiement code applicatif | **~70 %** | MaxiCash et Flutterwave sont integres dans le code. |
| Paiement certifie production | **~35 %** | Les secrets, webhooks publics et preuves E2E ne sont pas completes. |
| Deploiement cible LWS | **~45 %** | Realisable, mais pas sur un simple mutualise seul. |

### Decision actuelle

- **Alpha interne locale / LAN**: possible.
- **Beta fermee externe**: **NO-GO** en l'etat.
- **Production Android/iOS**: **NO-GO** en l'etat.

Le pourcentage a retenir si la question est "combien manque-t-il avant une vraie production ?" est donc: **environ 40 % pret production**.

---

## 2. Controles verifies aujourd'hui

Cet audit ne reprend pas seulement les anciens rapports. Les points suivants ont ete re-verifies aujourd'hui dans le depot.

### Verifications relancees

1. Lecture des fichiers de pilotage: `package.json`, `app.json`, `eas.json`, `.env.example`, `.env.production.example`, `App.tsx`.
2. Verification du validateur interne: `php scripts/validate-production-stack.php`.
3. Verification TypeScript: `npm run typecheck`.
4. Tentative de verification du parcours e-commerce: `npm run test:e2e-commerce`.
5. Inspection ciblee des flux paiements, legal, auth, monitoring, push et deployment.

### Constat factuel issu des controles

- Le validateur de production retourne **14 echecs** et donc **9 succes sur 23**.
- `npm run typecheck` n'a affiche **aucune erreur TypeScript** dans la sortie capturee.
- `npm run test:e2e-commerce` existe, mais la commande n'a pas fourni de sortie exploitable aujourd'hui: le parcours checkout n'est donc **pas prouve** par cet audit.
- Le dossier app contient `android/`, mais **aucun dossier `ios/` n'apparait dans la racine de l'app**.
- `eas.json` contient encore des placeholders iOS App Store Connect.
- `app.json` declare `expo-notifications`, mais **ne declare pas** `googleServicesFile` Android/iOS.
- Aucune integration Sentry n'a ete trouvee dans `src/`.
- Les ecrans legaux existent, mais les conditions d'utilisation se presentent elles-memes comme un **resume a valider par un juriste**.

---

## 3. Ce que le projet fait deja bien

L'app n'est pas vide. Elle est deja structurellement avancee.

### Fonctionnalites presentes et branchees

- Authentification multi-parcours: login, inscription, OTP e-mail, OTP telephone, reset password, social login, biometrie.
- Navigation multi-roles client / fournisseur / admin.
- Catalogue, fiches produits, recherche, favoris, panier et commandes.
- Paiements multi-modes dans l'app: `maxicash`, `flutterwave`, `wallet`, `points`, `cod`.
- Wallet et affiliation.
- Temps reel Socket.IO et Live commerce.
- Internationalisation et theming.
- Backend PHP riche avec endpoints mobile, commerce, live, vendor, auth et paiement.

### Ce qui est solide sur le flux paiement cote code

Le niveau de code paiement est plus avance que le niveau de preuve production.

- `src/screens/CartScreen.tsx` supporte plusieurs providers de paiement cote app.
- `api_php/api_payment_gateway.php` implemente:
  - verification des signatures Flutterwave et MaxiCash,
  - enregistrement d'evenements webhook,
  - protection contre la relecture via evenements webhook idempotents,
  - synchronisation des statuts de paiement,
  - finalisation ou rollback de ressources checkout selon le statut.
- `scripts/e2e-product-cart-payment.js` existe pour automatiser un test produit -> panier -> commande -> intention de paiement.

Conclusion: **le flux paiement est bien pense cote serveur**, mais **pas encore certifie en condition de production publique**.

---

## 4. Blocages critiques avant beta et production

### 4.1 Gate production automatique en echec

Le script `scripts/validate-production-stack.php` remonte les blocages suivants.

#### Variables d'environnement manquantes ou invalides

1. `FLW_SECRET_KEY`
2. `FLW_SECRET_HASH`
3. `LIVEKIT_WS_URL`
4. `LIVEKIT_API_KEY`
5. `LIVEKIT_API_SECRET`
6. `EXPO_PUBLIC_API_BASE_URL`
7. `EXPO_PUBLIC_DEV_API_BASE_URL`
8. `SENTRY_DSN`

#### Fichiers natifs / stores manquants

1. `google-services.json`
2. `google-services-key.json`
3. `GoogleService-Info.plist`

#### Configuration release incomplete

1. Placeholders iOS encore presents dans `eas.json`
2. URL API HTTPS de production non validee

#### Dette serveur encore bloquante

Le validateur signale encore du DDL runtime dans 8 fichiers PHP:

- `ajax_get_profile.php`
- `ajax_live_share.php`
- `ajax_update_profile.php`
- `api_ai_assistant.php`
- `api_live_commerce.php`
- `api_mobile_auth.php`
- `api_vendor_admin_mobile.php`
- `api_vendor_coupon_mobile.php`

Tant que ces mutations de schema restent dans des endpoints runtime, le projet n'est pas production-grade.

### 4.2 Monitoring absent

Le repo prepare `SENTRY_DSN` dans les exemples d'env et dans le validateur, mais **aucune integration Sentry n'a ete trouvee dans `src/`**. Cela veut dire:

- pas de capture crash mobile prouvee,
- pas d'observabilite release,
- pas de signal d'erreur production centralise.

### 4.3 Push natif non boucle

Le plugin `expo-notifications` est bien declare dans `app.json`, mais l'audit ne retrouve pas:

- les fichiers Firebase natifs,
- la declaration `googleServicesFile` Android,
- la declaration `googleServicesFile` iOS.

Conclusion: **la logique push existe cote projet, mais la release native n'est pas fermee**.

### 4.4 Release iOS insuffisamment prete

- `eas.json` contient encore `your-apple-id@example.com`, `YOUR_APP_STORE_CONNECT_APP_ID`, `YOUR_TEAM_ID`.
- Le dossier `ios/` n'est pas visible dans la racine de l'app.

Conclusion: **l'axe iOS est tres en retard par rapport a l'axe Android**.

### 4.5 Conformite legale non finalisee

Les ecrans existent, mais le texte des conditions d'utilisation indique explicitement qu'il doit etre valide juridiquement avant publication officielle.

Conclusion: **presence d'ecrans legaux != conformite legale terminee**.

### 4.6 Paiements non encore certifies en environnement public

Points positifs:

- MaxiCash est integre.
- Flutterwave est integre cote code.
- La verification serveur et les webhooks sont prevus.

Mais les blocages restant sont lourds:

- `FLW_SECRET_KEY` et `FLW_SECRET_HASH` absents.
- Pas de preuve de parcours complet de paiement sur domaine HTTPS public.
- Pas de preuve exploitable aujourd'hui sur `npm run test:e2e-commerce`.
- Pas de preuve de certification sandbox -> webhook signe -> statut final -> rollback.

Conclusion: **le paiement est code, mais pas encore clos en qualification release**.

---

## 5. Score par domaine

| Domaine | Score estime | Statut |
|---|---:|---|
| Authentification | **85 %** | Cote code, c'est l'un des modules les plus avances. |
| Catalogue / produit | **88 %** | Parcours riches et deja tres developpes. |
| Panier / checkout | **72 %** | Bon niveau fonctionnel, mais preuve E2E insuffisante. |
| Paiement | **65 %** | Code fort, certification prod inachevee. |
| Wallet / affiliation | **70 %** | Present et deja branche. |
| Temps reel / chat | **70 %** | Bonne base, deployment runtime restant a fermer. |
| Live commerce | **55 %** | Depend encore de LiveKit et de vrais builds appareils. |
| Push notifications | **35 %** | Plugin present, integration release incomplete. |
| Monitoring / observabilite | **20 %** | Sentry non active. |
| Release Android | **55 %** | En avance sur iOS mais encore non certifiee. |
| Release iOS | **30 %** | Credentials et chaine native incomplete. |
| Hebergement LWS cible | **45 %** | Faisable avec mutualise + VPS, pas avec mutualise seul. |

---

## 6. Architecture de production recommandee sur LWS

Le point le plus important de cet audit est celui-ci: **NOURU ne doit pas etre pense comme une simple app PHP hebergee sur un seul mutualise**.

Le projet combine en realite 4 briques runtime:

1. **Application mobile Expo / EAS**
2. **API PHP + MySQL**
3. **Service Node.js** pour auth et/ou realtime Socket.IO
4. **Service Python IA** pour certaines fonctions IA

### Verdict hebergement LWS

- **LWS mutualise seul**: insuffisant pour couvrir proprement Node auth, Socket.IO realtime et Python IA.
- **Architecture LWS recommandee**:
  - **LWS mutualise ou cPanel Pro** pour PHP/MySQL public,
  - **LWS VPS** pour Node.js, Socket.IO, auth-service, et eventuellement AI service si vous gardez ce runtime en production.

### Topologie recommandeee

| Service | Cible recommandee | Raison |
|---|---|---|
| `api.nouru.com` | LWS mutualise / cPanel Pro | PHP + MySQL + callbacks web classiques |
| `auth.nouru.com` | LWS VPS | service auth Node externe au mobile |
| `ws.nouru.com` | LWS VPS | Socket.IO / realtime |
| `ai.nouru.com` | LWS VPS ou serveur dedie IA | Python n'est pas un bon fit sur mutualise classique |
| LiveKit | Cloud tiers | deja pense comme service externe |

Conclusion: **le bon plan LWS n'est pas un seul hebergement, mais un couple mutualise + VPS**.

---

## 7. Ordre reel a suivre pour aller en beta puis production

L'ordre compte. Si vous faites ces etapes dans le desordre, vous allez perdre du temps.

### Phase A - fermer les P0 techniques

1. Stabiliser la base de donnees: backup, restauration testee, application de toutes les migrations.
2. Retirer le DDL runtime des 8 endpoints encore signales.
3. Fixer les URLs publiques de production et de preprod en HTTPS.
4. Injecter tous les secrets manquants: Flutterwave, LiveKit, Sentry, API base URLs.
5. Finaliser les credentials stores et Firebase.

**Gate de sortie Phase A:** le validateur production doit passer de **9/23** a **au moins 20/23**.

### Phase B - fermer la preuve commerce / paiement

1. Rejouer le parcours produit -> panier -> livraison -> commande -> intention de paiement.
2. Tester MaxiCash sandbox: succes, annulation, webhook signe, doublon webhook.
3. Tester Flutterwave sandbox: succes, echec, montant incoherent, hash invalide.
4. Prouver les rollbacks stock / coupon / commission sur echec.
5. Archiver les preuves de test.

**Gate de sortie Phase B:** le checkout doit etre **prouve**, pas juste code.

### Phase C - fermer la release mobile

1. Ajouter `google-services.json` et `GoogleService-Info.plist`.
2. Declarer les `googleServicesFile` dans `app.json`.
3. Remplacer les placeholders Apple dans `eas.json`.
4. Lancer un build preview Android.
5. Lancer un build preview iOS.
6. Verifier push, deeplinks, auth sociale et biometrie sur appareils reels.

**Gate de sortie Phase C:** une build preview installable doit passer les parcours critiques sur appareil reel.

### Phase D - fermer l'exploitation

1. Activer Sentry.
2. Activer health checks runtime.
3. Tester sauvegarde + restauration MySQL.
4. Activer cron jobs production.
5. Verifier CORS, TLS, origins realtime, firewalls, webhooks.

**Gate de sortie Phase D:** l'app doit etre observable et restaurable.

### Phase E - beta fermee

1. Publier en `preview` / internal track.
2. Ouvrir a 10-30 testeurs reels.
3. Suivre crashs, paiements, auth, push, live, messages.
4. Corriger tous les P0/P1.

**Gate de sortie Phase E:** zero blocage critique sur parcours argent / connexion / notifications / live.

### Phase F - production

1. Build EAS production Android.
2. Build EAS production iOS.
3. Soumission Play Console et TestFlight / App Store Connect.
4. Publication progressive.
5. Hypercare 72 h.

---

## 8. Etapes detaillees de deploiement sur LWS

### 8.1 Partie PHP / MySQL sur LWS mutualise

1. Creer l'hebergement LWS avec PHP 8.2+ et MySQL.
2. Creer la base MySQL de production.
3. Importer la base depuis une sauvegarde propre.
4. Deployer le dossier PHP/API necessaire.
5. Configurer le domaine `api.nouru.com`.
6. Activer TLS/SSL.
7. Configurer les variables serveur hors Git.
8. Lancer les migrations versionnees.
9. Verifier `health.php` depuis l'exterieur.
10. Configurer les cron jobs:
   - expiration commandes,
   - sauvegarde MySQL,
   - taches de maintenance si necessaire.

### 8.2 Partie Node.js sur LWS VPS

1. Provisionner le VPS.
2. Installer Node.js LTS.
3. Installer Nginx.
4. Installer PM2.
5. Deployer `auth-service` s'il reste necessaire.
6. Deployer `realtime/socket-server.js`.
7. Configurer `auth.nouru.com` et `ws.nouru.com`.
8. Activer TLS via reverse proxy.
9. Configurer redemarrage automatique et logs.
10. Verifier les health checks et la reconnection mobile.

### 8.3 Partie IA Python sur LWS VPS ou serveur dedie

1. Decider si l'IA reste active au lancement v1.
2. Si oui, deployer `ai_services` sur VPS ou serveur adapte.
3. Isoler les secrets IA et limites de cout.
4. Ajouter timeouts, quotas et fallback degrade.

### 8.4 Partie EAS / Stores

1. Renseigner `google-services-key.json` pour Android submit.
2. Renseigner les identifiants App Store Connect dans `eas.json` ou via secrets EAS.
3. Configurer les secrets Expo/EAS.
4. Produire une build `preview`.
5. Produire une build `production`.
6. Soumettre d'abord en track interne.

### 8.5 Partie paiements publics

1. Configurer les URLs publiques de callback et webhook.
2. Verifier que les signatures webhook sont strictement controlees.
3. Tester les callbacks depuis les prestataires reels ou sandbox publique.
4. Verifier que **le montant autoritaire vient du serveur**, jamais du client.
5. Verifier l'idempotence webhook.

---

## 9. Ce qui doit etre termine avant une beta fermee

### Obligatoire avant beta fermee

- Toutes les variables critiques du validateur doivent etre renseignees.
- Firebase et Apple/Google release doivent etre configures.
- Le checkout doit etre prouve en sandbox.
- Sentry doit etre actif.
- Le legal doit etre relu et valide.
- Les 8 fichiers avec DDL runtime doivent etre migres.

### Obligatoire avant production publique

- Tous les controles du validateur doivent etre verts.
- Les paiements doivent etre certifies sur domaine public HTTPS.
- Les sauvegardes et restaurations doivent etre testees.
- Les builds Android et iOS doivent etre validees sur appareils reels.
- Les webhooks doivent etre signes, idempotents et traces.
- Le support production et l'hypercare doivent etre prepares.

---

## 10. Plan concret recommande

### Option beta rapide et serieuse

Si vous voulez la voie la plus rapide sans bricolage:

1. Fermer d'abord le gate production automatique.
2. Basculer sur architecture LWS **mutualise + VPS**.
3. Certifier MaxiCash en sandbox puis HTTPS public.
4. Configurer Flutterwave ou le desactiver explicitement pour la beta.
5. Finir Firebase + push + Sentry.
6. Ouvrir une beta fermee Android en premier.
7. Ajouter iOS seulement quand la chaine Apple est fermee.

### Estimation delai realiste

Avec acces immediat aux comptes externes:

- **Beta fermee Android**: **2 a 4 semaines**
- **Beta fermee Android + iOS**: **3 a 6 semaines**
- **Production commerciale complete**: **5 a 8 semaines**

Sans acces rapide aux comptes marchands, Firebase, Apple et LiveKit, ces delais glissent automatiquement.

---

## 11. Conclusion finale

NOURU est **avance cote produit**, mais **pas encore ferme cote exploitation et release**.

La bonne lecture du projet aujourd'hui est la suivante:

- **le produit code existe deja a environ 82 %**, 
- **la beta fermee serieuse est a environ 55 %**, 
- **la production reelle est a environ 40 %**.

Le principal risque n'est plus "est-ce qu'il y a assez d'ecrans ?". Le principal risque est maintenant: **secrets, services externes, preuve checkout/paiement, release native, monitoring et architecture d'hebergement**.

Si vous suivez l'ordre recommande dans ce document, la trajectoire la plus rationnelle est:

1. fermer les P0 infra et paiement,
2. prouver le checkout en sandbox/public,
3. valider Android beta,
4. ajouter iOS,
5. seulement ensuite ouvrir la production.
