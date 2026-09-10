# Plan A-Z restant pour rendre NOURU 100% fonctionnelle jusqu'au deploiement

Date de reference: 2026-08-12
Perimetre: application mobile Expo/React Native, backend PHP/MySQL, realtime Node, LiveKit, paiements, push, soumission stores, beta et production.

## 1. Etat reel au moment de ce document

### 1.1 Ce qui est deja ferme dans le depot

- Flux base de donnees en place: backup, restauration testee, orchestrateur de migrations Phase A.
- DDL runtime retire des endpoints signales par le validateur.
- URLs publiques HTTPS de base corrigees dans la configuration mobile et les exemples d'env.
- Support d'injection securisee des fichiers Firebase / store credentials prepare via script.
- Validation TypeScript OK.

### 1.2 Resultat actuel du gate production

Commande de reference:

```powershell
php scripts/validate-production-stack.php
```

Etat courant: echec avec 9 bloqueurs restants.

Bloqueurs exacts encore ouverts:

1. `FLW_SECRET_KEY`
2. `FLW_SECRET_HASH`
3. `LIVEKIT_WS_URL`
4. `LIVEKIT_API_KEY`
5. `LIVEKIT_API_SECRET`
6. `google-services.json`
7. `google-services-key.json`
8. `GoogleService-Info.plist`
9. `SENTRY_DSN`

### 1.3 Attention securite immediate

Le fichier local `.env` contient deja des secrets. Avant toute mise en circulation plus large:

1. Rotater tous les secrets exposes localement si l'un d'eux a deja ete partage ou committe.
2. Garder les vrais secrets hors Git, dans EAS secrets, variables serveur, coffre-fort DevOps ou CI/CD.
3. Ne jamais stocker les fichiers Firebase ou les cles App Store Connect en clair dans le depot.

## 2. Objectif de sortie 100%

L'application ne doit etre consideree comme 100% fonctionnelle et deployable que si les conditions suivantes sont toutes vraies:

1. `php scripts/validate-production-stack.php` retourne `success: true`.
2. `npm run typecheck` passe.
3. Android preview et Android production build passent.
4. iOS preview et iOS production build passent.
5. Push Android et iOS sont verifies sur appareils reels.
6. Paiements MaxiCash et Flutterwave sont prouves de bout en bout.
7. LiveKit fonctionne avec un vrai endpoint public et des credentials valides.
8. Sentry recoit des evenements de crash/test en preview et en production.
9. Sauvegarde et restauration MySQL sont prouvees.
10. La beta fermee n'a plus de blocage critique sur argent, connexion, notifications, live ou chat.

## 3. Ordre obligatoire a partir de maintenant

L'ordre ci-dessous est volontaire. Il faut le suivre sans sauter les gates.

### Phase 1 - Fermer les 9 bloqueurs techniques restants

#### 1.1 Injecter les secrets serveur et mobiles manquants

Variables a fournir maintenant:

```text
FLW_SECRET_KEY
FLW_SECRET_HASH
LIVEKIT_WS_URL
LIVEKIT_API_KEY
LIVEKIT_API_SECRET
SENTRY_DSN
EXPO_PUBLIC_SENTRY_DSN
```

Action:

1. Definir ces variables dans l'environnement de preprod.
2. Definir les memes variables dans l'environnement de production.
3. Definir les variables Expo/EAS pour les builds `preview` et `production`.

Preuve attendue:

1. `php scripts/validate-production-stack.php` ne remonte plus `FLW_*`, `LIVEKIT_*` ni `SENTRY_DSN`.

#### 1.2 Fournir les artefacts Firebase et stores hors Git

Artefacts a fournir:

```text
google-services.json
google-services-key.json
GoogleService-Info.plist
asc-api-key.p8
```

Variables d'injection supportees par le depot:

```text
GOOGLE_SERVICES_JSON_BASE64
GOOGLE_SERVICE_ACCOUNT_JSON_BASE64
GOOGLE_SERVICE_INFO_PLIST_BASE64
EXPO_ASC_API_KEY_P8_BASE64
EXPO_ASC_API_KEY_ID
EXPO_ASC_API_KEY_ISSUER_ID
EXPO_APPLE_ID
```

Commande utile:

```powershell
node scripts/materialize-secret-files.js
```

Preuve attendue:

1. Le script materialise les fichiers sans les committer.
2. `php scripts/validate-production-stack.php` ne remonte plus les fichiers manquants.

#### 1.3 Gate de sortie Phase 1

Commande:

```powershell
php scripts/validate-production-stack.php
```

Attendu: gate totalement vert ou uniquement reste d'integration applicative Sentry si le DSN est fourni mais pas encore branche.

### Phase 2 - Brancher Sentry reellement dans l'application

Etat actuel:

- Le DSN est prevu dans l'environnement.
- L'integration SDK Sentry dans l'app n'est pas encore prouvee dans le code.

Travail a faire:

1. Installer le SDK Sentry compatible Expo SDK 54.
2. Initialiser Sentry au point d'entree de l'application.
3. Brancher `SENTRY_DSN` ou `EXPO_PUBLIC_SENTRY_DSN`.
4. Capturer au minimum:
   - erreurs JS globales,
   - erreurs React,
   - erreurs reseau critiques,
   - release/build info.
5. Ajouter un test de verification en preview.

Preuve attendue:

1. Un evenement de test apparait dans Sentry depuis une build preview.
2. Un crash volontaire controle apparait dans Sentry.

### Phase 3 - Verifier l'infrastructure publique complete

#### 3.1 API PHP / MySQL

1. Deployer l'API sur le domaine public HTTPS.
2. Importer une base propre.
3. Executer:

```powershell
php scripts/apply-phase-a-migrations.php
```

4. Verifier `health.php` depuis l'exterieur.
5. Configurer les cron jobs de production.

Scripts utiles:

```powershell
php scripts/backup-mysql.php
php scripts/restore-mysql.php --file=CHEMIN_DUMP.sql --database=kimrah_restore_test --drop-existing
php scripts/apply-phase-a-migrations.php
```

#### 3.2 Realtime Node

1. Deployer `realtime/socket-server.js` sur un VPS ou un service Node stable.
2. Mettre TLS devant `realtime.kimrah.com`.
3. Fournir:

```text
NOURU_REALTIME_ORIGIN
NOURU_REALTIME_INTERNAL_SECRET
NOURU_REALTIME_TOKEN_SECRET
EXPO_PUBLIC_REALTIME_URL
```

4. Verifier la publication d'un evenement et sa reception dans l'app.

#### 3.3 LiveKit

1. Creer ou valider l'instance LiveKit publique.
2. Renseigner `LIVEKIT_WS_URL`, `LIVEKIT_API_KEY`, `LIVEKIT_API_SECRET`.
3. Verifier la generation de tokens.
4. Verifier une session live reelle entre 2 appareils.

#### 3.4 Paiements publics

1. Verifier `NOURU_PUBLIC_APP_URL`.
2. Verifier `NOURU_PAYMENT_PUBLIC_BASE`.
3. Verifier `NOURU_PAYMENT_CALLBACK_BASE`.
4. Verifier les webhooks entrants en HTTPS public.

Gate de sortie Phase 3:

1. API, realtime, LiveKit et callbacks paiement joignables en HTTPS/WSS publics.

### Phase 4 - Prouver les parcours fonctionnels critiques

#### 4.1 Auth et compte

Tester sur vrai backend public:

1. inscription,
2. verification e-mail,
3. login,
4. refresh token,
5. logout device,
6. logout all,
7. reset password,
8. fournisseur -> buyer mode,
9. suppression de compte.

Commande utile:

```powershell
npm run test:auth
```

#### 4.2 Catalogue et commerce

Tester:

1. chargement home,
2. recherche,
3. fiche produit,
4. ajout panier,
5. coupon,
6. points fidelite,
7. livraison,
8. pickup si actif,
9. creation commande.

Commandes utiles:

```powershell
npm run test:commerce
npm run test:e2e-commerce
```

#### 4.3 Paiement MaxiCash

Tester et archiver les preuves:

1. succes,
2. annulation,
3. webhook signe,
4. doublon webhook,
5. retour utilisateur,
6. statut final base de donnees.

#### 4.4 Paiement Flutterwave

Tester et archiver les preuves:

1. succes,
2. echec,
3. hash invalide,
4. montant incoherent,
5. webhook de confirmation,
6. idempotence.

#### 4.5 Rollbacks metiers

Verifier obligatoirement:

1. rollback stock si paiement echoue,
2. rollback coupon si paiement echoue,
3. rollback commission/affiliate si paiement echoue,
4. pas de double debit si webhook recu 2 fois.

#### 4.6 Chat, realtime et live

Tester:

1. liste conversations,
2. thread,
3. envoi message,
4. presence,
5. live commerce,
6. reactions,
7. commentaires,
8. interventions spectateur,
9. moderation.

Gate de sortie Phase 4:

1. Aucun blocage critique sur connexion, argent, messages, live ou commandes.

### Phase 5 - Fermer la release mobile preview

#### 5.1 Android preview

Commande:

```powershell
eas build --platform android --profile preview
```

Verifier:

1. installation APK/AAB preview,
2. connexion a l'API publique,
3. push,
4. paiement,
5. deeplinks,
6. biometrie,
7. auth sociale si utilisee,
8. live,
9. chat.

#### 5.2 iOS preview

Commande:

```powershell
eas build --platform ios --profile preview
```

Verifier les memes parcours sur appareil reel iPhone.

#### 5.3 Gate de sortie Phase 5

1. Une build preview Android et une build preview iOS installables passent les parcours critiques.

### Phase 6 - Beta fermee

1. Publier Android sur internal track.
2. Publier iOS sur TestFlight interne.
3. Ouvrir a 10-30 testeurs reels.
4. Suivre pendant au moins quelques jours:
   - crashs,
   - paiements,
   - notifications,
   - auth,
   - live,
   - messagerie,
   - perfs reseau.
5. Corriger tous les P0 et P1 detectes.

Indicateurs minimaux:

1. crash-free acceptable,
2. aucun bug critique argent,
3. aucun bug critique login,
4. push ok sur Android/iOS,
5. live et chat sans defaut bloquant.

### Phase 7 - Soumission stores et production

#### 7.1 Android production

Commande:

```powershell
eas build --platform android --profile production
```

Puis:

1. verifier le binaire,
2. soumettre Play Console,
3. demarrer par track interne ou progressive rollout.

#### 7.2 iOS production

Commande:

```powershell
eas build --platform ios --profile production
```

Puis:

1. verifier le binaire,
2. soumettre via `eas submit --platform ios --profile production` ou via workflow,
3. publier TestFlight,
4. basculer App Store apres validation.

#### 7.3 Backend production final

1. backup final avant go live,
2. verifier TLS et DNS,
3. verifier cron jobs,
4. verifier webhooks Flutterwave/MaxiCash,
5. verifier `health.php`,
6. verifier logs realtime et LiveKit,
7. verifier alertes Sentry.

### Phase 8 - Hypercare 72h

Pendant 72h apres publication:

1. surveiller Sentry,
2. surveiller logs paiements,
3. surveiller notifications push,
4. surveiller latence API,
5. surveiller consommation realtime/live,
6. surveiller restaurabilite et espace disque,
7. corriger immediatement tout P0.

## 4. Commandes a garder comme reference

### Base de donnees

```powershell
php scripts/backup-mysql.php
php scripts/restore-mysql.php --file=CHEMIN_DUMP.sql --database=kimrah_restore_test --drop-existing
php scripts/apply-phase-a-migrations.php
php scripts/validate-production-stack.php
```

### App mobile

```powershell
npm run typecheck
npm run test:auth
npm run test:commerce
npm run test:e2e-commerce
node scripts/materialize-secret-files.js
```

### Builds

```powershell
eas build --platform android --profile preview
eas build --platform ios --profile preview
eas build --platform android --profile production
eas build --platform ios --profile production
eas submit --platform ios --profile production
```

## 5. Definition stricte du 100%

Tu peux considerer l'app prete a 100% uniquement quand cette checklist finale est vraie:

1. Gate production vert.
2. Tous les secrets reels injectes hors Git.
3. Firebase Android et iOS actifs.
4. Sentry actif et verifie.
5. MaxiCash prouve.
6. Flutterwave prouve.
7. LiveKit prouve.
8. Realtime prouve.
9. Push prouve sur Android et iOS.
10. Builds preview Android et iOS valides sur appareils reels.
11. Builds production Android et iOS generes sans erreur.
12. Soumission Play Console et App Store Connect/TestFlight preparee et testee.
13. Sauvegarde et restauration prouvees.
14. Beta fermee sans blocage critique ouvert.
15. Hypercare planifie et outille.

## 6. Priorite immediate recommande aujourd'hui

Si tu veux avancer vite, l'ordre des 5 prochaines actions est:

1. Injecter les 6 secrets restants: Flutterwave, LiveKit, Sentry.
2. Fournir les 3 fichiers Firebase + la cle ASC API.
3. Rejouer `node scripts/materialize-secret-files.js` puis `php scripts/validate-production-stack.php` jusqu'au vert.
4. Brancher et verifier Sentry dans l'app.
5. Lancer les builds `preview` Android/iOS et la recette sur appareils reels.
