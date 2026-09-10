# 3. Fonctionnalités partielles 🟡

Modules commencés mais incomplets — à finaliser avant la version 1.0.

## 3.1 Social login

- **État :** UI seulement, backend non branché
- Traductions i18n marquent explicitement « Google : à connecter », « Facebook : à connecter », « Apple : à connecter »
- AuthScreen contient les boutons mais pas de handlers OAuth
- **À faire :**
  - Intégrer `expo-auth-session` ou Firebase Auth
  - Endpoints backend `api_social_login.php` (création/lien compte)
  - Apple Sign-In obligatoire pour iOS App Store
  - Login téléphone (OTP SMS)

## 3.2 Chat temps réel

- **État :** UI fonctionnelle, transport en polling
- Endpoints REST OK (`api_conversations_list.php`, `api_chat_thread.php`, `api_chat_send_unified.php`)
- `socket.io-client` installé, [src/realtime/socketClient.ts](../src/realtime/socketClient.ts) partiellement câblé
- **À faire :**
  - Wire Socket.IO full-duplex dans ConversationsScreen
  - Indicateur "en train d'écrire"
  - Statut envoyé/livré/lu
  - Notifications push sur nouveau message offline

## 3.3 Reviews & ratings

- **État :** Lecture OK, soumission mobile incomplète
- Affichage : ProductDetailsScreen montre étoiles + nombre
- Endpoints : `ajax_load_reviews.php`, `ajax_submit_review.php` existent
- **À faire :**
  - Écran "Laisser un avis" mobile (note, photo, vidéo)
  - Réponse vendeur aux avis
  - Modération / signalement abus

## 3.4 Coupons & loyauté

- **État :** Backend avancé, UI mobile minimale
- Backend : `api_vendor_coupon_mobile.php`, gestion points, programmes fidélité
- **À faire :**
  - Écran "Mes coupons" (liste, application au checkout)
  - Wallet de points (solde, historique, expiration)
  - Flux de redemption
  - Notifications push sur points gagnés / coupon expirant

## 3.5 Paiement

- **État :** Schéma DB défini, aucune passerelle intégrée
- Tables : `tbl_payment`, `tbl_payment_boutique`
- Colonnes : `payment_method` ("Mobile Money"), `payment_status` ("Pending", "Completed")
- Création paiement actuelle = mock via `api_mobile_orders.php` avec statut hardcodé
- **À faire (critique) :**
  - Stripe SDK pour cartes internationales
  - Flutterwave SDK (Afrique)
  - **Mobile Money RDC** : Orange Money, Airtel Money, Vodacom M-Pesa, Africell
  - PayPal SDK
  - PaymentScreen avec callback success/failure
  - 3D Secure, conformité PCI DSS (ne pas stocker numéros)
  - Webhooks confirmation paiement

## 3.6 Gestion stocks (inventory)

- **État :** Schéma backend, mobile basique
- Variants live incluent `quantity`
- ProductDetailsScreen n'expose pas la gestion stock
- **À faire :**
  - Écran "Inventaire" dans dashboard vendor
  - Alerte stock bas (notification push)
  - Historique mouvements
  - Variantes par taille/couleur

## 3.7 Reporting / analytics

- **État :** UI stub, queries backend prêtes
- ReportsScreen = visuel sans data
- **À faire :**
  - Charts interactifs (Victory Native)
  - Filtres date-range
  - Export PDF/CSV
  - Comparaisons périodes

## 3.8 Offline mode

- **État :** Partiel
- AsyncStorage : token, thème, langue
- **À faire :**
  - Cache stratégique produits / catalogue
  - Queue requêtes échouées
  - Synchronisation différée (WatermelonDB / Realm)
  - Indicateur connectivité réseau

## 3.9 Compression / optimisation images

- **État :** Upload sans compression
- [PublishProductScreen.tsx](../src/screens/PublishProductScreen.tsx) lignes 28-78 (`uploadOneMedia`, `uploadAll`) sans resize
- **Impact :** énorme sur bande passante RDC
- **À faire :**
  - `expo-image-manipulator` resize + qualité 80
  - Conversion WebP
  - Thumbnails côté serveur
  - CDN (Cloudflare Images, BunnyCDN)

## 3.10 Admin panel

- **État :** Stub visuel
- **[AdminDashboardScreen.tsx](../src/admin_nouru/AdminDashboardScreen.tsx)** (~300 lignes)
- KPI mock, charts mock
- Navigation vers sous-modules absente
- **À faire :**
  - Gestion utilisateurs (ban, rôles)
  - Gestion boutiques (validation, suspension)
  - Modération produits/contenu
  - Modération chat/live
  - Configuration plateforme (commissions, devises)
  - Logs d'audit
