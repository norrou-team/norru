# Etat d'execution au 2026-08-12

## Objectif

Executer dans l'ordre le plan de mise a niveau vers une application deployable de bout en bout.

## Etapes effectivement executees

### 1. Base de donnees et schema

- Backup MySQL execute.
- Restauration testee sur une base jetable.
- Orchestrateur Phase A execute.
- Migrations appliquees.
- DDL runtime retire des endpoints signales.

Commandes deja executees:

```powershell
php scripts/backup-mysql.php
php scripts/restore-mysql.php --file=... --database=kimrah_phase_a_restore_test --drop-existing
php scripts/apply-phase-a-migrations.php
php scripts/validate-production-stack.php
```

Resultat:

- `runtime-ddl-files-to-migrate: ok`
- `https-api-base-url: ok`
- `eas-submit-ios-placeholders: ok`

### 2. Configuration release

- URLs preview / production HTTPS corrigees.
- Config EAS preparee pour Android/iOS.
- Injection securisee des fichiers Firebase et App Store Connect preparee.

Scripts et fichiers prepares:

- `scripts/materialize-secret-files.js`
- `app.config.js`
- `eas.json`
- `.env.example`
- `.env.production.example`

### 3. Monitoring Sentry

- SDK Sentry ajoute au projet.
- Initialisation runtime ajoutee.
- Wrapper Sentry branche au point d'entree.
- ErrorBoundary envoie maintenant les erreurs a Sentry si DSN fourni.
- Config Metro Sentry ajoutee.
- Plugin Expo Sentry conditionnel prepare via `app.config.js`.

Fichiers ajoutes ou modifies:

- `src/monitoring/sentry.ts`
- `metro.config.js`
- `index.ts`
- `src/components/ErrorBoundary.tsx`
- `app.config.js`

### 4. Validation locale du code

Commandes executees:

```powershell
npm install --legacy-peer-deps
npm audit fix
npm run typecheck
npx expo config --type public
node -e "const config = require('./metro.config.js'); console.log('metro-ok')"
```

Resultat:

- TypeScript OK.
- Expo config resolue.
- Metro config OK.
- L'arbre npm a ete reconcilie et les corrections non destructives de securite ont ete appliquees.

### 5. Validation locale des parcours critiques disponibles

Commandes executees:

```powershell
npm run test:auth
npm run test:commerce
npm run test:e2e-commerce
```

Resultat:

- `test:auth`: PASS apres alignement avec le nouveau flux d'activation e-mail.
- `test:commerce`: PASS.
- `test:e2e-commerce`: PASS en local.

## Bloqueurs restants reels

Les etapes suivantes ne peuvent pas etre executees ici sans valeurs reelles ou acces externes.

### A. Secrets runtime manquants

```text
FLW_SECRET_KEY
FLW_SECRET_HASH
LIVEKIT_WS_URL
LIVEKIT_API_KEY
LIVEKIT_API_SECRET
SENTRY_DSN
EXPO_PUBLIC_SENTRY_DSN
```

### B. Fichiers proteges manquants

Le script suivant a ete execute:

```powershell
node scripts/materialize-secret-files.js
```

Resultat:

- `GOOGLE_SERVICES_JSON_BASE64` manquant
- `GOOGLE_SERVICE_INFO_PLIST_BASE64` manquant
- `GOOGLE_SERVICE_ACCOUNT_JSON_BASE64` manquant
- `EXPO_ASC_API_KEY_P8_BASE64` manquant

### C. Gate production actuel

Commande executee:

```powershell
php scripts/validate-production-stack.php
```

Etat courant:

- `failed_count: 9`

Bloqueurs exacts:

1. `FLW_SECRET_KEY`
2. `FLW_SECRET_HASH`
3. `LIVEKIT_WS_URL`
4. `LIVEKIT_API_KEY`
5. `LIVEKIT_API_SECRET`
6. `google-services.json`
7. `google-services-key.json`
8. `GoogleService-Info.plist`
9. `sentry-dsn-configured`

## Dette release restante hors secrets

### 1. Vulnérabilites npm

Commande executee:

```powershell
npm audit --omit=dev --json
```

Etat courant:

- 28 vulnerabilites
- 10 moderate
- 18 high

Conclusion:

- Le projet est plus stable qu'avant, mais il reste encore un lot de dependances a assainir avant une publication store sans reserve.
- Les vulnerabilites restantes demandent majoritairement des upgrades de fond cote Expo/Metro ou des remplacements de dependances historiques comme `react-native-snap-carousel`.

## Ce qui bloque maintenant l'execution totale dans l'ordre

Je ne peux pas executer les etapes suivantes sans intervention externe reelle:

1. Injecter les vrais secrets Flutterwave, LiveKit et Sentry.
2. Fournir les vrais fichiers Firebase Android/iOS.
3. Fournir la vraie cle App Store Connect API.
4. Lancer des builds EAS preview/production authentifies si aucun login Expo/EAS valide n'est disponible.
5. Verifier les webhooks publics et l'infrastructure HTTPS externe sans endpoints deployes.

## Prochaines commandes a lancer des que les secrets existent

```powershell
node scripts/materialize-secret-files.js
php scripts/validate-production-stack.php
npm run typecheck
npm run test:auth
npm run test:commerce
npm run test:e2e-commerce
eas build --platform android --profile preview
eas build --platform ios --profile preview
```
