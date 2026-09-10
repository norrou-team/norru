# 2. Fonctionnalités complétées ✅

Modules livrés et fonctionnels (mai/juin 2026).

## 2.1 Authentification & session

- Login/Signup **client + vendor** : [src/screens/AuthScreen.tsx](../src/screens/AuthScreen.tsx), [src/screens/AuthScreenVisual.tsx](../src/screens/AuthScreenVisual.tsx)
- Email, mot de passe, téléphone, sélection rôle, création boutique
- Endpoints : `/api_php/ajax_login_customer.php`, `/api_php/api_mobile_auth.php`
- Session PHP via header `X-Session-Id`
- Token stocké dans `expo-secure-store`
- Logout : `/api_php/ajax_logout_customer.php`

## 2.2 Navigation multi-contexte

- **[src/navigation/RootTabs.tsx](../src/navigation/RootTabs.tsx)** : navigation centrale
- Bottom tabs flottant en verre + gradient (design premium)
- Tabs : Home, Live, Auth, Cart, Dashboard (variable selon rôle)
- Modals overlay : Product details, Boutique, Conversations, Notifications, Categories
- FAB quick actions + switcher langue / thème

## 2.3 Accueil

- **[src/screens/HomeScreen.tsx](../src/screens/HomeScreen.tsx)** (~2500 lignes)
  - Sliders carousel produits, hero animations
  - Catégories principales (Mode, Beauté, Électronique, …)
  - Feed notifications/messages
  - Google Maps intégration (style dark), boutiques proches
  - Badges actifs/non lus
- **[src/components/home/OngleHomeLanding.tsx](../src/components/home/OngleHomeLanding.tsx)** — hero sections

## 2.4 Catalogue & produits

- **[ProductDetailsScreen.tsx](../src/screens/ProductDetailsScreen.tsx)** (~1300 lignes)
  - Galerie images/vidéos, tailles/couleurs, ratings
  - Stats vendeur, countdown flash, prix live
  - Wishlist toggle, add to cart
  - Endpoint : `/api_php/ajax_product_detail.php`
- **Panier** : CartContext + CartScreen, endpoints `ajax_cart_list.php`, `add_to_cart_ajax.php`
- **Wishlist** : `add_to_wishlist_ajax.php`, `ajax_wishlist_list.php`
- **Commandes client** : `/api_php/api_mobile_orders.php` (Pending, Completed, Shipping)
- **Catégories** dynamiques : `ajax_categories_root.php`, `ajax_categories_children.php`

## 2.5 Dashboard vendeur

- **[DashboardScreen.tsx](../src/screens/DashboardScreen.tsx)** (~950 lignes)
  - KPI : produits, visites, visiteurs uniques, taux rebond, CSAT
  - Métriques temps réel : viewers, likes, revenus
  - FAB multi-actions
  - Endpoint : `/api_php/ajax_dashboard_header_metrics.php`

### 11 sous-écrans dashboard

| Écran | Rôle |
|-------|------|
| [StartLiveScreen](../src/screens/dashboard/StartLiveScreen.tsx) | Démarrer un live, variantes, profils réseau |
| [DeliveryScreen](../src/screens/dashboard/DeliveryScreen.tsx) | Pays/villes/frais |
| [PromotionsScreen](../src/screens/dashboard/PromotionsScreen.tsx) | Coupons & promos |
| [OrdersScreen](../src/screens/dashboard/OrdersScreen.tsx) | Commandes |
| [MarketingScreen](../src/screens/dashboard/MarketingScreen.tsx) | Campagnes |
| [CreatePromoScreen](../src/screens/dashboard/CreatePromoScreen.tsx) | Création promo |
| [ReportsScreen](../src/screens/dashboard/ReportsScreen.tsx) | Rapports |
| [AnnouncementScreen](../src/screens/dashboard/AnnouncementScreen.tsx) | Annonces |
| [ConfigScreen](../src/screens/dashboard/ConfigScreen.tsx) | Config boutique |
| [SupportScreen](../src/screens/dashboard/SupportScreen.tsx) | Support |
| [VendorNotificationsScreen](../src/screens/dashboard/VendorNotificationsScreen.tsx) | Notifications vendor |

## 2.6 Live commerce (LiveKit)

- **Client** : [LiveScreen.tsx](../src/screens/LiveScreen.tsx) — LiveKit natif ou fallback expo-av, chat, reactions, overlay produit
- **Vendor** : [VendorLiveScreen.tsx](../src/screens/VendorLiveScreen.tsx) (~1500 lignes) — broadcast UI, gestion variantes, prix/stock live, modération chat, statistiques fin de live
- **Module** : [src/modules/live/](../src/modules/live/)
  - Components : `LiveChat`, `LiveVideoPlayer`, `LiveReactions`, `LiveProductOverlay`
  - Hooks : `useLiveRoom`, `useLiveChat`
  - Services : `liveService.ts` (génération token, gestion room)
- Backend : `/api_php/api_live_commerce.php` + `/livekit/token-service.php`
- Tracking : viewers, likes, reactions, clics produit, achats, revenus
- Table SQL : `nooru_live_product_variants`

## 2.7 Messagerie

- **[ConversationsScreen.tsx](../src/screens/ConversationsScreen.tsx)** : liste threads
- Endpoints : `api_conversations_list.php`, `api_chat_thread.php`, `api_chat_send_unified.php`
- Architecture unifiée client ↔ vendor + support

## 2.8 Géolocalisation & cartes

- **[StoresMapSurface.tsx](../src/components/StoresMapSurface.tsx)** : Maps style dark, boutiques proches
- `expo-location` : permissions, coordonnées

## 2.9 Gestion boutiques

- **[StoresScreen.tsx](../src/screens/StoresScreen.tsx)** (~750 lignes) : search, filter, sort (popular/rated/near)
- **[BoutiqueScreen.tsx](../src/screens/BoutiqueScreen.tsx)** (~600 lignes) : stats, produits, avis, follow
- Endpoints : `api_boutiques_mobile.php`, `api_boutique_detail.php`, `ajax_get_my_boutique.php`

## 2.10 Profil & paramètres

- **[ProfileScreen.tsx](../src/screens/ProfileScreen.tsx)** (~400 lignes) : infos, stats, menu dashboard/settings/orders/favorites/support, logout

## 2.11 Notifications push

- `expo-notifications` configuré
- Helpers : [src/utils/systemNotifications.ts](../src/utils/systemNotifications.ts)
- Token sauvegardé via `/api_php/api_save_push_token.php`
- UI : NotificationsScreen + badge non-lus

## 2.12 Upload média

- `expo-image-picker`, `expo-camera`
- Upload multipart : `/api_php/upload_media.php`
- Utilisé dans PublishProductScreen et avatar profil

## 2.13 i18n

- 4 langues : `fr`, `en`, `ln`, `zh`
- **[translations.ts](../src/i18n/translations.ts)** : 400+ clés
- Persistance AsyncStorage, changement à chaud

## 2.14 Thème dark/light

- **[colors.ts](../src/theme/colors.ts)** : palette light/dark
- ThemeContext + persistance

## 2.15 Publication produits

- **[PublishProductScreen.tsx](../src/screens/PublishProductScreen.tsx)** (~900 lignes)
- Titre, description, prix, catégories, tags, tailles, couleurs
- Upload images/vidéos multiples
- Édition de produits existants
- Endpoints : `publish_product.php`, `upload_media.php`, `ajax_products_admin.php`

## 2.16 Mes produits vendeur

- **[MyProductsScreen.tsx](../src/screens/MyProductsScreen.tsx)** (~400 lignes) : listing, stats agrégés, pagination

## 2.17 Module livraison

- **[src/modules/vendor/delivery/](../src/modules/vendor/delivery/)**
- API type-safe, hook `useVendorDelivery`
- CRUD pays/villes/frais, activation/désactivation
- Flux pays → villes dynamique
- Backend : `/api_php/api_vendor_delivery_mobile.php`

## 2.18 API client centralisé

- **[src/api/http.ts](../src/api/http.ts)** : `apiGetJson<T>`, `apiPostJson<T>`, timeout 3.5s, fallback URLs, header session, CORS, retry sur 404/502/503
- **11 groupes d'endpoints** typés : auth, products, stores, dashboard, profile, live, marketing, social, …

## 2.19 Realtime events

- **[realtime/socket-server.js](../realtime/socket-server.js)** port 3001
- Events : viewers, likes, reactions, clics produit, achats, revenus
- Fallback polling pour connexions faibles
