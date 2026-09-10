# 🚀 Guide Complet : NOURU → 100% + Déploiement

> **État actuel (4 août 2026)** : ~80 % fonctionnalités codées · **61/100** maturité · **9/23** gate production  
> **Audit technique détaillé** : [`nouru_/app/audit/19-audit-deploiement-100pct-2026-08-04.md`](nouru_/app/audit/19-audit-deploiement-100pct-2026-08-04.md)  
> **Objectif** : 100 % déploiement production + stores  
> **Durée estimée totale** : 8-12 semaines (après déblocage disque)  
> **Budget mensuel estimé** : 30-50 €/mois (hébergement LWS)

> [!CAUTION]
> **Bloquant immédiat** : libérer ≥ 15 Go sur le disque C: (~250 Mo libres actuellement). Sans espace, npm, sessions PHP et builds EAS échouent.

---

## 📋 Table des matières

1. [Phase 0 — Préparatifs (Semaine 0)](#phase-0--préparatifs-semaine-0)
2. [Phase 1 — Intégrité Commerciale (Semaines 1-3)](#phase-1--intégrité-commerciale-semaines-1-3)
3. [Phase 2 — Services Externes Réels (Semaines 3-5)](#phase-2--services-externes-réels-semaines-3-5)
4. [Phase 3 — Nettoyage Données Fictives (Semaine 5-6)](#phase-3--nettoyage-données-fictives-semaine-5-6)
5. [Phase 4 — Sécurité (Semaines 6-8)](#phase-4--sécurité-semaines-6-8)
6. [Phase 5 — Messaging & Notifications (Semaines 8-10)](#phase-5--messaging--notifications-semaines-8-10)
7. [Phase 6 — Live Commerce (Semaines 10-12)](#phase-6--live-commerce-semaines-10-12)
8. [Phase 7 — i18n & Offline (Semaines 12-14)](#phase-7--i18n--offline-semaines-12-14)
9. [Phase 8 — Release & Légal (Semaine 14-15)](#phase-8--release--légal-semaine-14-15)
10. [Phase 9 — Déploiement Production (Semaine 15-16)](#phase-9--déploiement-production-semaine-15-16)

---

## Phase 0 — Préparatifs (Semaine 0)

> [!IMPORTANT]
> Avant de coder quoi que ce soit, tu dois sécuriser les prérequis administratifs et les comptes.

### Étape 0.1 — Comptes et abonnements à créer

| # | Action | Lien | Coût |
|---|--------|------|------|
| 1 | Réserver le nom de domaine `nouru.com` (ou autre) | [LWS Domaines](https://www.lws.fr/nom-de-domaine.php) | ~10 €/an |
| 2 | Souscrire hébergement **LWS cPanel Pro** (PHP/MySQL) | [LWS Hébergement](https://www.lws.fr/hebergement_web.php) | ~12 €/mois |
| 3 | Souscrire **VPS Starter SSD** (Node.js/Redis) | [LWS VPS](https://www.lws.fr/serveur_dedie_linux.php) | ~15 €/mois |
| 4 | Créer un compte **Firebase** (pour FCM push) | [Firebase Console](https://console.firebase.google.com) | Gratuit |
| 5 | Créer un compte **Google Cloud Console** (pour OAuth) | [Google Cloud](https://console.cloud.google.com) | Gratuit |
| 6 | Obtenir un compte **MaxiCash Marchand Production** | Contacter MaxiCash RDC | Commission ~2-3% |
| 7 | Créer un compte **Flutterwave Business** | [Flutterwave](https://dashboard.flutterwave.com/signup) | Commission ~1.4-3.8% |
| 8 | Créer un compte **Apple Developer** | [Apple Developer](https://developer.apple.com/programs/) | $99/an |
| 9 | Créer un compte **Google Play Console** | [Google Play Console](https://play.google.com/console/) | $25 one-time |
| 10 | Créer un compte **LiveKit Cloud** | [LiveKit Cloud](https://cloud.livekit.io) | Gratuit < 1000 min/mois |
| 11 | Créer un compte **Expo (EAS)** | [Expo.dev](https://expo.dev/signup) | Gratuit 30 builds/mois |

### Étape 0.2 — Organiser le code source

```powershell
# Depuis la racine du projet KIMRAH
cd c:\xampp\htdocs\00\htdocs\EVANTO\KIMRAH

# Initialiser Git proprement si pas déjà fait
git init
git add .
git commit -m "Point de départ audit 58%"

# Créer une branche pour chaque phase
git checkout -b phase1-commerce-integrity
```

### Étape 0.3 — Créer le fichier `.easignore`

Crée `nouru_/app/.easignore` avec :

```
# Exclure les gros fichiers inutiles pour le build
*.CSV
*.CSV.zip
__pycache__/
*.pyc
.venv/
ai_services/.venv/
cache/
logs/
*.log
*.bat
*.ps1
analytics_debug.log
live_events.log
tmp/
uploads/
vendor/
IP2LOCATION-LITE-DB11.*
rustup-init.exe
```

---

## Phase 1 — Intégrité Commerciale (Semaines 1-3)

> **Score visé** : Panier & Commandes 60% → 95%, Paiement 45% → 85%

### Étape 1.1 — Réservation de stock atomique avec expiration

**Fichier à créer** : `api/endpoints/php/api_reserve_stock.php`

```php
<?php
// Logique de réservation de stock
// 1. BEGIN TRANSACTION
// 2. SELECT stock FROM produits WHERE id = ? FOR UPDATE
// 3. Vérifier stock >= quantité demandée
// 4. UPDATE produits SET stock = stock - ? WHERE id = ?
// 5. INSERT INTO stock_reservations (order_id, product_id, qty, expires_at)
//    VALUES (?, ?, ?, NOW() + INTERVAL 30 MINUTE)
// 6. COMMIT
```

**Actions détaillées** :

1. **Créer la table `stock_reservations`** — Fichier SQL à ajouter dans `migrations/` :
   ```sql
   CREATE TABLE IF NOT EXISTS stock_reservations (
     id INT AUTO_INCREMENT PRIMARY KEY,
     order_id INT NOT NULL,
     product_id INT NOT NULL,
     quantity INT NOT NULL DEFAULT 1,
     expires_at DATETIME NOT NULL,
     status ENUM('active','completed','expired','cancelled') DEFAULT 'active',
     created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
     INDEX idx_expires (expires_at, status),
     INDEX idx_order (order_id)
   );
   ```

2. **Modifier l'endpoint de création de commande** pour appeler la réservation atomique (utiliser `SELECT ... FOR UPDATE` dans une transaction MySQL).

3. **Modifier le endpoint panier** (`ajax_cart_list.php`) pour vérifier le stock en temps réel avant validation.

### Étape 1.2 — Restauration stock/coupon/commission sur échec

**Fichier à créer** : `api/endpoints/php/api_payment_rollback.php`

1. Quand un paiement échoue ou est annulé :
   - Restaurer le stock (`UPDATE produits SET stock = stock + ? WHERE id = ?`)
   - Révoquer le coupon utilisé (`UPDATE coupons_usage SET revoked = 1`)
   - Annuler la commission affilié (`UPDATE wallet_transactions SET status = 'reversed'`)

2. **Ajouter un webhook** côté MaxiCash/Flutterwave pour détecter les échecs automatiquement.

### Étape 1.3 — Cron de nettoyage des commandes expirées

**Fichier à créer** : `cron/cron_cleanup_expired_orders.php`

```php
<?php
// Exécuter toutes les 5 minutes via cron LWS
// 1. Trouver les réservations expirées :
//    SELECT * FROM stock_reservations WHERE status='active' AND expires_at < NOW()
// 2. Pour chaque réservation expirée :
//    - Restaurer le stock
//    - Marquer la réservation comme 'expired'
//    - Passer la commande en status 'expired'
// 3. Logger les actions
```

**Configuration cron** (sur LWS cPanel) :
```
*/5 * * * * php /home/user/public_html/cron/cron_cleanup_expired_orders.php
```

### Étape 1.4 — Facture PDF basique

**Fichier à créer** : `api/endpoints/php/api_generate_invoice.php`

1. Installer la librairie TCPDF via Composer :
   ```bash
   composer require tecnickcom/tcpdf
   ```
2. Générer un PDF avec : logo NOURU, détails commande, produits, montants, TVA, total, infos paiement.
3. Stocker le PDF dans `uploads/invoices/` et retourner l'URL.

### Étape 1.5 — Tests de concurrence stock/wallet

**Fichier à créer** : `scripts/test_stock_concurrency.php`

Simuler 10 requêtes parallèles sur le même produit (stock = 5) et vérifier qu'on ne vend jamais plus que 5.

> [!TIP]
> **Vérification Phase 1** : Ouvrir 2 navigateurs, ajouter le même produit (stock = 1) au panier, et essayer de payer simultanément. Un seul doit réussir.

---

## Phase 2 — Services Externes Réels (Semaines 3-5)

> **Score visé** : Auth 70% → 95%, Push 35% → 80%, Paiement 45% → 90%

### Étape 2.1 — Domaine HTTPS + SSL sur LWS

1. **Sur LWS cPanel** :
   - Aller dans "Domaines" → Ajouter `nouru.com`
   - Aller dans "SSL/TLS" → Installer Let's Encrypt (gratuit, inclus LWS)
   - Configurer les sous-domaines :
     ```
     api.nouru.com    → pointe vers l'hébergement mutualisé
     auth.nouru.com   → pointe vers le VPS (A record → IP VPS)
     ws.nouru.com     → pointe vers le VPS (A record → IP VPS)
     ```

2. **Sur le VPS LWS** (Node.js) :
   ```bash
   # Installer Nginx + Certbot
   sudo apt update && sudo apt install nginx certbot python3-certbot-nginx -y
   
   # Configurer Nginx comme reverse proxy
   sudo nano /etc/nginx/sites-available/nouru-auth
   ```
   
   Contenu Nginx pour `auth.nouru.com` :
   ```nginx
   server {
       server_name auth.nouru.com;
       location / {
           proxy_pass http://127.0.0.1:4000;
           proxy_http_version 1.1;
           proxy_set_header Upgrade $http_upgrade;
           proxy_set_header Connection 'upgrade';
           proxy_set_header Host $host;
           proxy_set_header X-Real-IP $remote_addr;
           proxy_cache_bypass $http_upgrade;
       }
   }
   ```
   
   Même chose pour `ws.nouru.com` → port 3001.
   
   ```bash
   # Activer SSL
   sudo certbot --nginx -d auth.nouru.com -d ws.nouru.com
   ```

### Étape 2.2 — MaxiCash Production

1. Contacter MaxiCash pour obtenir les identifiants **production** (pas testbed).
2. **Modifier** le fichier `.env` :
   ```env
   MAXICASH_MERCHANT_ID=<ID_PRODUCTION>
   MAXICASH_MERCHANT_PASSWORD=<PASSWORD_PRODUCTION>
   MAXICASH_API_URL=https://api.maxicashme.com/PayEntryPost
   ```
3. Tester un vrai paiement de 100 CDF (montant minimum).

### Étape 2.3 — Flutterwave Configuration

1. Sur le [Dashboard Flutterwave](https://dashboard.flutterwave.com) :
   - Activer les méthodes : Mobile Money, Carte bancaire
   - Copier `Secret Key` et `Secret Hash`
   - Configurer le webhook URL : `https://api.nouru.com/api/endpoints/php/api_flutterwave_webhook.php`

2. **Modifier** `.env` :
   ```env
   FLW_SECRET_KEY=FLWSECK_PROD-xxxxxxxx
   FLW_SECRET_HASH=nouru_flw_hash_xxxxxxxx
   ```

3. **Créer** `api/endpoints/php/api_flutterwave_webhook.php` pour gérer les callbacks.

### Étape 2.4 — Google OAuth Réel

1. **Google Cloud Console** → APIs & Services → Credentials :
   - Créer un **OAuth 2.0 Client ID** pour Android (`com.kimrah.nouru`)
   - Créer un **OAuth 2.0 Client ID** pour iOS (`com.kimrah.nouru`)
   - Créer un **OAuth 2.0 Client ID** pour Web
   - Ajouter le SHA-1 de ton keystore Android

2. **Modifier** `.env` :
   ```env
   EXPO_PUBLIC_GOOGLE_WEB_CLIENT_ID=xxxxx.apps.googleusercontent.com
   EXPO_PUBLIC_GOOGLE_ANDROID_CLIENT_ID=xxxxx.apps.googleusercontent.com
   EXPO_PUBLIC_GOOGLE_IOS_CLIENT_ID=xxxxx.apps.googleusercontent.com
   ```

3. **Modifier** `app.json` pour ajouter le plugin Google Sign-In :
   ```json
   "plugins": [
     ["expo-auth-session", {
       "scheme": "nouru"
     }]
   ]
   ```

### Étape 2.5 — Firebase FCM + Push Notifications

1. **Firebase Console** → Créer projet "NOURU" :
   - Ajouter app Android (`com.kimrah.nouru`) → Télécharger `google-services.json`
   - Ajouter app iOS (`com.kimrah.nouru`) → Télécharger `GoogleService-Info.plist`

2. **Placer les fichiers** :
   ```
   nouru_/app/google-services.json        (Android)
   nouru_/app/GoogleService-Info.plist     (iOS)
   ```

3. **Modifier** `app.json` :
   ```json
   "plugins": [
     ["expo-notifications", {
       "icon": "./assets/notification-icon.png",
       "color": "#FF6B35",
       "defaultChannel": "default"
     }]
   ],
   "android": {
     "googleServicesFile": "./google-services.json"
   },
   "ios": {
     "googleServicesFile": "./GoogleService-Info.plist"
   }
   ```

4. **Créer** le service push côté serveur — `api/endpoints/php/api_send_push.php` :
   - Utiliser l'API HTTP v1 de FCM (pas l'ancien `fcm/send`)
   - Envoyer à tous les tokens d'un utilisateur (multi-device)

5. **Modifier** `api_save_push_token.php` pour gérer le multi-device (ne pas écraser l'ancien token si c'est un nouvel appareil).

### Étape 2.6 — EAS Credentials Réels

1. **Android** :
   ```bash
   # Générer le keystore de production
   cd nouru_/app
   npx eas credentials --platform android
   # → Choisir "Generate new keystore"
   # → Sauvegarder le keystore en lieu sûr !
   ```

2. **iOS** :
   ```bash
   npx eas credentials --platform ios
   # → Configurer avec ton Apple Developer Account
   ```

3. **Modifier** `eas.json` → section `submit.production` :
   ```json
   "ios": {
     "appleId": "ton-vrai-apple-id@email.com",
     "ascAppId": "VRAI_APP_STORE_CONNECT_ID",
     "appleTeamId": "VRAI_TEAM_ID"
   }
   ```

> [!TIP]
> **Vérification Phase 2** : Tester un login Google réel sur un appareil Android physique + recevoir une notification push réelle.

---

## Phase 3 — Nettoyage Données Fictives (Semaine 5-6)

> **Score visé** : Boutiques 75% → 95%, Catalogue 80% → 95%, Admin 25% → 60%

### Étape 3.1 — Supprimer les mocks dans les écrans

**Fichiers à modifier** :

1. **`StoresScreen.tsx`** (~36 Ko) :
   - Chercher les données hardcodées (boutiques Paris/Lyon, faux avis)
   - Remplacer par des appels API à `api_boutiques_mobile.php`
   - Ajouter un état vide élégant quand `results.length === 0`

2. **`BoutiqueScreen.tsx`** (~91 Ko) :
   - Supprimer les produits/avis fictifs
   - Brancher sur `api_boutique_detail.php`

3. **`ProductDetailsScreen.tsx`** (~101 Ko) :
   - Supprimer les images/descriptions de test
   - Brancher sur `ajax_product_detail.php`

### Étape 3.2 — Ajouter des états vides et shimmer/skeleton

**Fichier à créer** : `src/components/SkeletonLoader.tsx`

```tsx
// Composant réutilisable avec animation shimmer
// Props : width, height, borderRadius
// Utilise Animated de React Native
// Gradient animé de #1a1a2e → #2a2a4e → #1a1a2e
```

**Fichier à créer** : `src/components/EmptyState.tsx`

```tsx
// Composant état vide avec :
// - Icône illustrative (Ionicons)
// - Titre contextuel
// - Sous-titre explicatif
// - Bouton d'action optionnel
```

**Intégrer dans chaque écran** :
- `HomeScreen.tsx` : Skeleton pour les sections produits
- `StoresScreen.tsx` : Skeleton pour la grille boutiques + EmptyState "Aucune boutique trouvée"
- `CartScreen.tsx` : EmptyState "Votre panier est vide"
- `FavoritesScreen.tsx` : EmptyState "Aucun favori"
- `ConversationsScreen.tsx` : EmptyState "Aucune conversation"
- `NotificationsScreen.tsx` : EmptyState "Aucune notification"

### Étape 3.3 — Admin Dashboard

Deux options :

**Option A (recommandée pour la beta)** : Masquer le dashboard admin de l'app mobile. L'admin sera une app web séparée plus tard.

**Option B** : Brancher les vrais endpoints :
- Créer `api/endpoints/php/api_admin_stats.php`
- Créer `api/endpoints/php/api_admin_users.php`
- Créer `api/endpoints/php/api_admin_orders.php`
- Brancher `admin_nouru/` screens sur ces endpoints

> [!WARNING]
> Pour la beta, l'**Option A** est plus sûre. Un dashboard admin mocké visible par les utilisateurs donne une mauvaise impression.

> [!TIP]
> **Vérification Phase 3** : Naviguer dans toute l'app avec une base de données **vide**. Aucun crash, aucune donnée fictive visible, seulement des états vides élégants.

---

## Phase 4 — Sécurité (Semaines 6-8)

> **Score visé** : Sécurité 35% → 85%

### Étape 4.1 — CORS restrictif

**Chercher et remplacer** dans TOUS les fichiers PHP :

```php
// ❌ AVANT (dangereux)
header("Access-Control-Allow-Origin: *");

// ✅ APRÈS (sécurisé)
$allowed_origins = [
    'https://nouru.com',
    'https://api.nouru.com',
    'https://auth.nouru.com',
];
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if (in_array($origin, $allowed_origins)) {
    header("Access-Control-Allow-Origin: $origin");
}
// En développement, ajouter aussi http://localhost:*
if (getenv('APP_ENV') === 'development') {
    header("Access-Control-Allow-Origin: *");
}
```

**Commande pour trouver tous les fichiers concernés** :
```powershell
Get-ChildItem -Recurse -Include *.php | Select-String "Access-Control-Allow-Origin: \*" | Select Filename, LineNumber
```

### Étape 4.2 — Sortir les DDL des endpoints

1. **Chercher** tous les `CREATE TABLE` et `ALTER TABLE` dans les fichiers PHP endpoints :
   ```powershell
   Get-ChildItem -Recurse -Include *.php | Select-String "CREATE TABLE|ALTER TABLE" | Select Filename, LineNumber
   ```

2. **Déplacer** chaque DDL dans un fichier de migration numéroté :
   ```
   migrations/
   ├── 001_initial_schema.sql
   ├── 002_add_stock_reservations.sql
   ├── 003_add_push_tokens_multidevice.sql
   ├── 004_add_wallet_reversals.sql
   └── ...
   ```

3. **Créer** un script `migrations/migrate.php` qui exécute les migrations dans l'ordre et track les versions déjà appliquées.

### Étape 4.3 — Middleware PHP centralisé

**Fichier à créer** : `api/middleware.php`

```php
<?php
// Middleware centralisé pour TOUS les endpoints
// 1. CORS headers (restrictifs)
// 2. Vérification JWT/session
// 3. Vérification rôle (client/vendeur/admin)
// 4. Rate limiting basique (par IP, max 100 req/min)
// 5. Logging des requêtes
```

**Modifier** chaque endpoint pour inclure :
```php
<?php
require_once __DIR__ . '/../middleware.php';
authenticate(['vendor', 'admin']); // Rôles autorisés
```

### Étape 4.4 — Validation uploads

**Modifier** `api/endpoints/php/upload_media.php` :

```php
// Ajouter :
// 1. Vérification MIME réelle (finfo_file, pas juste l'extension)
$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mime = finfo_file($finfo, $_FILES['file']['tmp_name']);
$allowed_mimes = ['image/jpeg', 'image/png', 'image/webp', 'video/mp4'];

// 2. Limite de taille : 10 Mo images, 100 Mo vidéos
// 3. Renommage avec hash (pas le nom original)
// 4. Stockage hors du webroot si possible
```

### Étape 4.5 — Nettoyer les secrets

1. **Créer** `.env.example` sans les vrais secrets (remplacer par des placeholders) :
   ```env
   MAXICASH_MERCHANT_ID=your_merchant_id_here
   NOURU_SMTP_PASSWORD=your_smtp_password_here
   ```

2. **Ajouter** `.env` au `.gitignore` :
   ```
   .env
   .env.production
   google-services.json
   GoogleService-Info.plist
   ```

3. **Supprimer** `.env` de l'historique Git si déjà commité :
   ```bash
   git rm --cached nouru_/app/.env
   git commit -m "Remove .env from tracking"
   ```

> [!CAUTION]
> Les identifiants SMTP (`jitz vxei ofso hise`) visibles dans le `.env` actuel doivent être changés IMMÉDIATEMENT. C'est un mot de passe d'application Gmail exposé.

> [!TIP]
> **Vérification Phase 4** : Essayer d'accéder à un endpoint protégé sans token → erreur 401. Essayer d'uploader un fichier `.php` → refusé. Vérifier que CORS bloque les requêtes depuis un domaine non autorisé.

---

## Phase 5 — Messaging & Notifications (Semaines 8-10)

> **Score visé** : Chat 50% → 90%, Push 35% → 90%

### Étape 5.1 — Socket.IO authentifié

**Modifier** `realtime/socket-server.js` :

```javascript
// Ajouter middleware d'authentification
io.use((socket, next) => {
  const token = socket.handshake.auth.token;
  if (!token) return next(new Error('Authentication required'));
  
  try {
    const decoded = jwt.verify(token, process.env.NOURU_REALTIME_TOKEN_SECRET);
    socket.userId = decoded.userId;
    socket.userRole = decoded.role;
    next();
  } catch (err) {
    next(new Error('Invalid token'));
  }
});
```

**Modifier côté app** — `src/realtime/` :
```typescript
// Passer le JWT à la connexion
const socket = io(WS_URL, {
  auth: { token: await SecureStore.getItemAsync('access_token') }
});
```

### Étape 5.2 — Accusés envoyé/reçu/lu

**Modifier la table `messages`** (migration) :
```sql
ALTER TABLE messages
  ADD COLUMN delivered_at DATETIME NULL,
  ADD COLUMN read_at DATETIME NULL;
```

**Ajouter les événements Socket.IO** :
- `message:delivered` — émis quand le destinataire reçoit le message
- `message:read` — émis quand le destinataire ouvre la conversation
- Côté app : afficher ✓ (envoyé), ✓✓ (reçu), ✓✓ bleu (lu)

### Étape 5.3 — Push multi-device

**Modifier** la table `push_tokens` :
```sql
CREATE TABLE push_tokens (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  token VARCHAR(255) NOT NULL,
  device_type ENUM('android','ios','web') NOT NULL,
  device_name VARCHAR(100),
  is_active BOOLEAN DEFAULT TRUE,
  last_used_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY unique_token (token),
  INDEX idx_user (user_id, is_active)
);
```

**Logique** : Quand on envoie un push, envoyer à TOUS les tokens actifs de l'utilisateur. Si FCM retourne une erreur "invalid token", marquer `is_active = FALSE`.

### Étape 5.4 — Deep links internes

**Modifier** `app.json` :
```json
"scheme": "nouru",
"android": {
  "intentFilters": [{
    "action": "VIEW",
    "data": [{ "scheme": "nouru" }],
    "category": ["BROWSABLE", "DEFAULT"]
  }]
}
```

**Créer** `src/navigation/DeepLinkConfig.ts` :
```typescript
export const linking = {
  prefixes: ['nouru://', 'https://nouru.com'],
  config: {
    screens: {
      Home: 'home',
      Product: 'product/:id',
      Boutique: 'boutique/:id',
      Order: 'order/:id',
      Chat: 'chat/:conversationId',
    }
  }
};
```

### Étape 5.5 — Badges réels

**Modifier** `src/navigation/` pour mettre à jour les badges tabs :
```typescript
// Utiliser expo-notifications pour mettre à jour le badge app
import * as Notifications from 'expo-notifications';
Notifications.setBadgeCountAsync(unreadCount);
```

> [!TIP]
> **Vérification Phase 5** : Envoyer un message depuis un appareil, vérifier que les accusés ✓✓ s'affichent sur l'autre. Recevoir une notification push quand l'app est fermée.

---

## Phase 6 — Live Commerce (Semaines 10-12)

> **Score visé** : Live 45% → 85%

### Étape 6.1 — Déployer LiveKit

**Option recommandée** : LiveKit Cloud (pas de serveur à gérer)

1. Aller sur [LiveKit Cloud](https://cloud.livekit.io)
2. Créer un projet → copier API Key + API Secret + WebSocket URL
3. **Modifier** `.env` :
   ```env
   EXPO_PUBLIC_LIVEKIT_URL=wss://votre-projet.livekit.cloud
   LIVEKIT_API_KEY=APIxxxxxxx
   LIVEKIT_API_SECRET=xxxxxxxxxxxxxxx
   ```

### Étape 6.2 — Development Build (pas Expo Go)

LiveKit (WebRTC) ne fonctionne PAS dans Expo Go. Il faut un Development Build :

```bash
cd nouru_/app

# Build de développement Android (APK installable)
npx eas build --platform android --profile development

# L'APK sera disponible sur https://expo.dev après le build
# L'installer sur ton téléphone Android
```

### Étape 6.3 — Tester 2 appareils

1. **Appareil 1 (Vendeur)** : Ouvrir `VendorLiveScreen` → Démarrer le live
2. **Appareil 2 (Client)** : Ouvrir `LiveScreen` → Rejoindre le live
3. **Vérifier** :
   - Vidéo fluide dans les deux sens
   - Chat en temps réel
   - Réactions (emojis)
   - Produits affichés correctement
   - Reconnexion après perte réseau

### Étape 6.4 — Gestion de la reconnexion

**Modifier** `LiveScreen.tsx` et `VendorLiveScreen.tsx` :

```typescript
// Ajouter la logique de reconnexion
room.on('disconnected', (reason) => {
  if (reason !== 'PARTICIPANT_LEFT') {
    // Reconnexion automatique après 3 secondes
    setTimeout(() => {
      room.connect(url, token);
    }, 3000);
  }
});
```

> [!TIP]
> **Vérification Phase 6** : Faire un live complet de 5 minutes entre 2 appareils, avec chat, réactions, et au moins un "ajout au panier" depuis le live.

---

## Phase 7 — i18n & Offline (Semaines 12-14)

> **Score visé** : i18n 30% → 95%, Offline 15% → 70%

### Étape 7.1 — i18n 100%

**Fichier à modifier** : `src/i18n/translations.ts` (~25 Ko actuel)

1. **Lister** toutes les chaînes hardcodées dans chaque écran :
   ```powershell
   # Trouver les chaînes en dur (texte français non traduit)
   Get-ChildItem -Path nouru_/app/src -Recurse -Include *.tsx | Select-String "'[A-ZÀ-Ÿ][a-zà-ÿ]+" | Select Filename, LineNumber
   ```

2. **Pour chaque écran**, remplacer :
   ```tsx
   // ❌ AVANT
   <Text>Panier</Text>

   // ✅ APRÈS
   <Text>{t('cart.title')}</Text>
   ```

3. **Compléter** les traductions pour les 6 langues : FR, EN, SW (Swahili), LN (Lingala), ZH (Chinois), AR (Arabe).

4. **Écrans prioritaires** à internationaliser (les plus gros) :
   - `HomeScreen.tsx` (145 Ko)
   - `AuthScreenVisual.tsx` (114 Ko)
   - `ProductDetailsScreen.tsx` (101 Ko)
   - `BoutiqueScreen.tsx` (91 Ko)
   - `VendorLiveScreen.tsx` (82 Ko)
   - `LiveScreen.tsx` (80 Ko)
   - `DashboardScreen.tsx` (63 Ko)

### Étape 7.2 — Cache avec TTL

**Fichier à créer** : `src/utils/cache.ts`

```typescript
import AsyncStorage from '@react-native-async-storage/async-storage';

interface CacheEntry<T> {
  data: T;
  timestamp: number;
  ttl: number; // durée en ms
}

export async function getWithCache<T>(
  key: string,
  fetcher: () => Promise<T>,
  ttlMs: number = 5 * 60 * 1000 // 5 min par défaut
): Promise<T> {
  // 1. Vérifier le cache
  const cached = await AsyncStorage.getItem(`cache_${key}`);
  if (cached) {
    const entry: CacheEntry<T> = JSON.parse(cached);
    if (Date.now() - entry.timestamp < entry.ttl) {
      return entry.data; // Cache valide
    }
  }
  // 2. Fetch et stocker
  const data = await fetcher();
  await AsyncStorage.setItem(`cache_${key}`, JSON.stringify({
    data, timestamp: Date.now(), ttl: ttlMs
  }));
  return data;
}
```

### Étape 7.3 — Queue offline

**Fichier à créer** : `src/utils/offlineQueue.ts`

```typescript
// Queue d'actions offline
// 1. Quand pas de réseau → stocker l'action (ajout panier, favori, message)
// 2. Quand le réseau revient → rejouer les actions dans l'ordre
// 3. Utiliser NetInfo pour détecter le réseau

import NetInfo from '@react-native-community/netinfo';

class OfflineQueue {
  private queue: QueuedAction[] = [];
  
  async enqueue(action: QueuedAction) { /* ... */ }
  async processQueue() { /* ... */ }
  private startNetworkListener() { /* ... */ }
}
```

### Étape 7.4 — Mode low-data

**Fichier à créer** : `src/hooks/useNetworkQuality.ts`

```typescript
// Détecter la qualité réseau (2G/3G/4G/WiFi)
// Adapter la qualité des images : 
// - WiFi/4G : images HD (800px)
// - 3G : images moyennes (400px)
// - 2G : images miniatures (200px) + pas de vidéos auto-play
```

> [!TIP]
> **Vérification Phase 7** : Changer la langue de l'app en anglais → tous les textes doivent être en anglais. Activer le mode avion → les écrans déjà visités restent accessibles.

---

## Phase 8 — Release & Légal (Semaine 14-15)

> **Score visé** : CI/CD 20% → 80%, Légal 0% → 100%

### Étape 8.1 — Pages légales

**Fichiers à créer** dans `src/screens/` :

1. **`PrivacyPolicyScreen.tsx`** — Politique de confidentialité :
   - Données collectées (nom, email, localisation, historique achats)
   - Utilisation des données
   - Partage avec tiers (MaxiCash, Flutterwave, Firebase)
   - Droits de l'utilisateur (accès, suppression, portabilité)
   - Contact DPO

2. **`TermsScreen.tsx`** — Conditions Générales d'Utilisation :
   - Objet du service
   - Inscription et responsabilités
   - Conditions de vente
   - Litiges et médiation
   - Juridiction applicable

3. **`DeleteAccountScreen.tsx`** — Suppression de compte :
   - Formulaire de confirmation
   - Endpoint API : `api/endpoints/php/api_delete_account.php`
   - Supprimer : profil, commandes, messages, tokens, wallet
   - Conservation légale : factures (5 ans)

> [!CAUTION]
> Apple et Google **REJETTENT** les apps sans politique de confidentialité et sans option de suppression de compte. C'est OBLIGATOIRE.

### Étape 8.2 — CI/CD basique

**Fichier à créer** : `.github/workflows/ci.yml`

```yaml
name: NOURU CI
on: [push, pull_request]

jobs:
  lint-and-typecheck:
    runs-on: ubuntu-latest
    steps:
      - uses: actions/checkout@v4
      - uses: actions/setup-node@v4
        with:
          node-version: 20
      - run: cd nouru_/app && npm ci
      - run: cd nouru_/app && npx tsc --noEmit
      # Ajouter les tests quand ils existent
      # - run: cd nouru_/app && npm test
```

### Étape 8.3 — Tests manuels complets

**Checklist de test** (sur appareil Android physique) :

| # | Parcours | Résultat attendu |
|---|----------|-----------------|
| 1 | Inscription email → vérification OTP → profil | ✅ Compte créé |
| 2 | Login Google → profil pré-rempli | ✅ Connecté |
| 3 | Parcourir catalogue → détail produit → ajouter panier | ✅ Panier MAJ |
| 4 | Chercher un produit → résultats pertinents | ✅ Résultats OK |
| 5 | Passer commande → payer MaxiCash → confirmation | ✅ Commande validée |
| 6 | Suivre commande → statut mis à jour | ✅ Suivi OK |
| 7 | Devenir vendeur → publier produit → voir dans catalogue | ✅ Produit visible |
| 8 | Dashboard vendeur → métriques → commandes reçues | ✅ Données réelles |
| 9 | Ouvrir un live → un client rejoint → chat + réactions | ✅ Live fonctionne |
| 10 | Messagerie client ↔ boutique → envoi/réception | ✅ Messages OK |
| 11 | Notifications push (commande reçue, message) | ✅ Push reçue |
| 12 | Changer langue FR → EN → SW | ✅ Traductions OK |
| 13 | Mode hors-ligne → revenir en ligne | ✅ Données sync |
| 14 | Supprimer son compte | ✅ Données effacées |

---

## Phase 9 — Déploiement Production (Semaine 15-16)

> [!IMPORTANT]
> C'est la phase finale. Suis chaque étape dans l'ordre exact.

### Étape 9.1 — Préparer le backend

#### A. Hébergement mutualisé LWS (PHP/MySQL)

1. **Uploader les fichiers PHP** via FTP ou cPanel File Manager :
   ```
   /public_html/
   ├── api/
   │   ├── .htaccess
   │   └── endpoints/php/    ← tous les endpoints
   ├── cron/                  ← scripts cron
   ├── migrations/            ← scripts SQL
   ├── uploads/               ← dossier uploads (chmod 755)
   ├── inc/                   ← includes PHP
   ├── class/                 ← classes PHP
   ├── function/              ← fonctions PHP
   ├── config.ini             ← configuration (hors webroot idéalement)
   └── vendor/                ← dépendances Composer
   ```

2. **Créer la base MySQL** via cPanel :
   - Créer la base `nouru_prod`
   - Créer un utilisateur avec mot de passe fort
   - Attribuer tous les privilèges
   - Exécuter les migrations SQL dans l'ordre

3. **Configurer les cron jobs** via cPanel :
   ```
   */5 * * * *   php /home/user/public_html/cron/cron_cleanup_expired_orders.php
   0 */6 * * *   php /home/user/public_html/cron/cron_cleanup_old_analytics.php
   0 2 * * *     php /home/user/public_html/cron/cron_update_user_category_stats.php
   ```

4. **Configurer** `config.ini` avec les credentials production :
   ```ini
   [database]
   host = localhost
   username = nouru_user
   password = MOT_DE_PASSE_FORT_ICI
   database = nouru_prod
   
   [app]
   env = production
   debug = false
   base_url = https://api.nouru.com
   ```

#### B. VPS LWS (Node.js + Redis)

1. **Se connecter en SSH** :
   ```bash
   ssh root@IP_VPS_LWS
   ```

2. **Installer les dépendances** :
   ```bash
   # Node.js 20
   curl -fsSL https://deb.nodesource.com/setup_20.x | bash -
   apt install -y nodejs

   # Redis
   apt install -y redis-server
   systemctl enable redis-server

   # PM2 (gestionnaire de processus)
   npm install -g pm2

   # Nginx (reverse proxy)
   apt install -y nginx certbot python3-certbot-nginx
   ```

3. **Déployer le service auth** :
   ```bash
   mkdir -p /var/www/nouru
   # Copier les fichiers auth-service
   scp -r nouru_/auth-service/* root@IP_VPS:/var/www/nouru/auth-service/
   
   cd /var/www/nouru/auth-service
   npm install --production
   
   # Créer le fichier .env production
   nano .env
   ```
   
   Contenu `.env` production du auth-service :
   ```env
   PORT=4000
   NODE_ENV=production
   DB_HOST=IP_HEBERGEMENT_MUTUALISE_LWS
   DB_USER=nouru_user
   DB_PASS=MOT_DE_PASSE
   DB_NAME=nouru_prod
   JWT_SECRET=UN_SECRET_TRES_LONG_ET_ALEATOIRE_64_CHARS
   JWT_REFRESH_SECRET=UN_AUTRE_SECRET_TRES_LONG_64_CHARS
   REDIS_URL=redis://127.0.0.1:6379
   ```

4. **Déployer le serveur Socket.IO** :
   ```bash
   scp -r realtime/* root@IP_VPS:/var/www/nouru/realtime/
   
   cd /var/www/nouru/realtime
   npm install --production
   ```

5. **Lancer avec PM2** :
   ```bash
   pm2 start /var/www/nouru/auth-service/src/server.js --name nouru-auth
   pm2 start /var/www/nouru/realtime/socket-server.js --name nouru-realtime
   pm2 save
   pm2 startup  # Pour redémarrer au boot
   ```

6. **Configurer Nginx** :
   ```bash
   nano /etc/nginx/sites-available/nouru
   ```

   ```nginx
   # Auth service
   server {
       server_name auth.nouru.com;
       
       location / {
           proxy_pass http://127.0.0.1:4000;
           proxy_http_version 1.1;
           proxy_set_header Upgrade $http_upgrade;
           proxy_set_header Connection 'upgrade';
           proxy_set_header Host $host;
           proxy_set_header X-Real-IP $remote_addr;
           proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
           proxy_set_header X-Forwarded-Proto $scheme;
       }
   }

   # Socket.IO realtime
   server {
       server_name ws.nouru.com;
       
       location / {
           proxy_pass http://127.0.0.1:3001;
           proxy_http_version 1.1;
           proxy_set_header Upgrade $http_upgrade;
           proxy_set_header Connection 'upgrade';
           proxy_set_header Host $host;
           proxy_set_header X-Real-IP $remote_addr;
       }
   }
   ```

   ```bash
   ln -s /etc/nginx/sites-available/nouru /etc/nginx/sites-enabled/
   nginx -t && systemctl reload nginx
   
   # SSL avec Let's Encrypt
   certbot --nginx -d auth.nouru.com -d ws.nouru.com
   ```

7. **Configurer le firewall** :
   ```bash
   ufw allow 22    # SSH
   ufw allow 80    # HTTP
   ufw allow 443   # HTTPS
   ufw enable
   ```

### Étape 9.2 — Configurer l'app pour la production

**Modifier** `.env` de production (ou créer `.env.production`) :

```env
EXPO_PUBLIC_APP_ENV=production
EXPO_PUBLIC_API_BASE_URL=https://api.nouru.com
EXPO_PUBLIC_AUTH_SERVICE_BASE_URL=https://auth.nouru.com
EXPO_PUBLIC_REALTIME_URL=wss://ws.nouru.com
EXPO_PUBLIC_LIVEKIT_URL=wss://votre-projet.livekit.cloud
EXPO_PUBLIC_DEBUG_MODE=false

EXPO_PUBLIC_GOOGLE_WEB_CLIENT_ID=xxxxx.apps.googleusercontent.com
EXPO_PUBLIC_GOOGLE_ANDROID_CLIENT_ID=xxxxx.apps.googleusercontent.com
EXPO_PUBLIC_GOOGLE_IOS_CLIENT_ID=xxxxx.apps.googleusercontent.com
```

### Étape 9.3 — Build & Soumission

#### Android (Google Play)

```bash
cd nouru_/app

# Build production AAB (Android App Bundle)
npx eas build --platform android --profile production

# Quand le build est terminé, soumettre au Play Store
npx eas submit --platform android --profile production
```

**Sur Google Play Console** :
1. Créer l'app "NOURU"
2. Remplir la fiche Play Store (description, captures d'écran, catégorie)
3. Politique de confidentialité → URL de la page hébergée
4. Soumettre pour révision → Test interne d'abord

#### iOS (App Store)

```bash
# Build production iOS
npx eas build --platform ios --profile production

# Soumettre à l'App Store
npx eas submit --platform ios --profile production
```

**Sur App Store Connect** :
1. Créer l'app "NOURU"
2. Remplir les métadonnées (description, captures, mots-clés)
3. Review Guidelines : bien remplir la section paiement/achats
4. Soumettre pour révision Apple (~24-48h)

### Étape 9.4 — Monitoring post-lancement

1. **PM2 monitoring** (VPS) :
   ```bash
   pm2 monit                    # Vue temps réel
   pm2 logs nouru-auth          # Logs auth
   pm2 logs nouru-realtime      # Logs realtime
   ```

2. **Alertes** : Configurer les alertes email LWS pour :
   - Espace disque > 80%
   - CPU > 90% pendant 5 min
   - Service down

3. **Backups** :
   ```bash
   # Cron quotidien de backup MySQL (sur le VPS ou mutualisé)
   0 3 * * * mysqldump -u nouru_user -p nouru_prod | gzip > /backups/nouru_$(date +\%Y\%m\%d).sql.gz
   ```

---

## 📊 Tableau de progression

Utilise ce tableau pour suivre ta progression. Coche chaque étape au fur et à mesure :

| Phase | Étape | Description | Status |
|-------|-------|-------------|--------|
| **0** | 0.1 | Comptes et abonnements | ⬜ |
| **0** | 0.2 | Organiser Git | ⬜ |
| **0** | 0.3 | Créer `.easignore` | ⬜ |
| **1** | 1.1 | Réservation stock atomique | ⬜ |
| **1** | 1.2 | Rollback paiement échoué | ⬜ |
| **1** | 1.3 | Cron nettoyage commandes | ⬜ |
| **1** | 1.4 | Facture PDF | ⬜ |
| **1** | 1.5 | Tests concurrence | ⬜ |
| **2** | 2.1 | Domaine HTTPS + SSL | ⬜ |
| **2** | 2.2 | MaxiCash production | ⬜ |
| **2** | 2.3 | Flutterwave configuration | ⬜ |
| **2** | 2.4 | Google OAuth réel | ⬜ |
| **2** | 2.5 | Firebase FCM + Push | ⬜ |
| **2** | 2.6 | EAS credentials réels | ⬜ |
| **3** | 3.1 | Supprimer mocks écrans | ⬜ |
| **3** | 3.2 | Skeleton + états vides | ⬜ |
| **3** | 3.3 | Dashboard admin (masquer ou brancher) | ⬜ |
| **4** | 4.1 | CORS restrictif | ⬜ |
| **4** | 4.2 | Migrations SQL versionnées | ⬜ |
| **4** | 4.3 | Middleware PHP centralisé | ⬜ |
| **4** | 4.4 | Validation uploads MIME | ⬜ |
| **4** | 4.5 | Nettoyer secrets .env | ⬜ |
| **5** | 5.1 | Socket.IO authentifié | ⬜ |
| **5** | 5.2 | Accusés envoyé/reçu/lu | ⬜ |
| **5** | 5.3 | Push multi-device | ⬜ |
| **5** | 5.4 | Deep links internes | ⬜ |
| **5** | 5.5 | Badges réels | ⬜ |
| **6** | 6.1 | Déployer LiveKit | ⬜ |
| **6** | 6.2 | Development Build EAS | ⬜ |
| **6** | 6.3 | Test 2 appareils live | ⬜ |
| **6** | 6.4 | Reconnexion automatique | ⬜ |
| **7** | 7.1 | i18n 100% tous écrans | ⬜ |
| **7** | 7.2 | Cache TTL | ⬜ |
| **7** | 7.3 | Queue offline | ⬜ |
| **7** | 7.4 | Mode low-data | ⬜ |
| **8** | 8.1 | Pages légales (CGU, confidentialité, suppression) | ⬜ |
| **8** | 8.2 | CI/CD GitHub Actions | ⬜ |
| **8** | 8.3 | Tests manuels complets | ⬜ |
| **9** | 9.1a | Déployer backend PHP/MySQL (LWS mutualisé) | ⬜ |
| **9** | 9.1b | Déployer Node.js/Redis (VPS LWS) | ⬜ |
| **9** | 9.2 | Configurer .env production app | ⬜ |
| **9** | 9.3a | Build + soumission Android (Play Store) | ⬜ |
| **9** | 9.3b | Build + soumission iOS (App Store) | ⬜ |
| **9** | 9.4 | Monitoring + backups | ⬜ |

---

## 💰 Récapitulatif Budget

### Coûts mensuels récurrents

| Service | Coût/mois |
|---------|-----------|
| LWS Hébergement mutualisé | ~12 € |
| LWS VPS Starter | ~15 € |
| LiveKit Cloud (< 1000 min) | Gratuit |
| Firebase FCM | Gratuit |
| Gmail SMTP (< 500/jour) | Gratuit |
| **Total mensuel** | **~27-35 €** |

### Coûts ponctuels

| Service | Coût |
|---------|------|
| Domaine `.com` | ~10 €/an |
| Apple Developer | $99/an (~90 €) |
| Google Play | $25 one-time (~23 €) |
| **Total année 1** | **~120 €** |

### Commissions par transaction

| Service | Commission |
|---------|-----------|
| MaxiCash (Mobile Money RDC) | ~2-3% |
| Flutterwave (carte/Mobile Money) | ~1.4-3.8% |

---

## ⚡ Conseils pour aller plus vite

1. **Travaille phase par phase** — ne passe à la phase suivante que quand la précédente est validée.
2. **Teste sur un vrai appareil** à chaque fin de phase, pas seulement sur l'émulateur.
3. **Commite à chaque étape terminée** avec un message clair :
   ```bash
   git commit -m "Phase 1.1 : Réservation stock atomique avec SELECT FOR UPDATE"
   ```
4. **Les phases 1 et 2 sont les plus critiques** — elles concernent l'argent réel. Double-vérifie tout.
5. **Si tu es bloqué sur un lot**, passe au suivant et reviens plus tard. Les phases 3-7 sont relativement indépendantes.
6. **Garde le pipeline IA Python désactivé** pour la beta. C'est un "nice to have", pas un must.

---

> [!IMPORTANT]
> **Rappel final** : L'objectif n'est pas de tout faire d'un coup. La priorité absolue est :
> 1. **Phases 1 + 2** = L'app gère l'argent réel de façon sûre (**beta fermée possible**)
> 2. **Phases 3 + 4** = L'app est propre et sécurisée (**beta ouverte possible**)
> 3. **Phases 5 à 8** = L'app est complète et professionnelle (**production**)
> 4. **Phase 9** = Déploiement et publication (**lancement**)
