# 11. Fichiers clés — référence rapide

## Entrée & setup

- [index.ts](../index.ts) — Root component, WebRTC globals
- [App.tsx](../App.tsx) — Pile providers + RootTabs
- [app.json](../app.json) — Config Expo
- [package.json](../package.json) — Dépendances

## Navigation

- [src/navigation/RootTabs.tsx](../src/navigation/RootTabs.tsx) — Navigation centrale, modals, FAB

## Écrans principaux

- [HomeScreen.tsx](../src/screens/HomeScreen.tsx) — Landing (~2500 l)
- [AuthScreen.tsx](../src/screens/AuthScreen.tsx) / [AuthScreenVisual.tsx](../src/screens/AuthScreenVisual.tsx)
- [ProductDetailsScreen.tsx](../src/screens/ProductDetailsScreen.tsx) — Détail produit (~1300 l)
- [BoutiqueScreen.tsx](../src/screens/BoutiqueScreen.tsx) — Profil boutique
- [CartScreen.tsx](../src/screens/CartScreen.tsx) — Panier
- [FavoritesScreen.tsx](../src/screens/FavoritesScreen.tsx) — Wishlist
- [ProfileScreen.tsx](../src/screens/ProfileScreen.tsx) — Profil
- [StoresScreen.tsx](../src/screens/StoresScreen.tsx) — Annuaire boutiques
- [ConversationsScreen.tsx](../src/screens/ConversationsScreen.tsx) — Messagerie
- [NotificationsScreen.tsx](../src/screens/NotificationsScreen.tsx) — Notifications
- [LiveScreen.tsx](../src/screens/LiveScreen.tsx) — Live client
- [VendorLiveScreen.tsx](../src/screens/VendorLiveScreen.tsx) — Live vendor (~1500 l)
- [DashboardScreen.tsx](../src/screens/DashboardScreen.tsx) — Dashboard vendor (~950 l)
- [MyProductsScreen.tsx](../src/screens/MyProductsScreen.tsx) — Produits vendor
- [PublishProductScreen.tsx](../src/screens/PublishProductScreen.tsx) — Publication produit (~900 l)
- [ApiConfigScreen.tsx](../src/screens/ApiConfigScreen.tsx) — Debug config

## Dashboard (sous-écrans)

- [StartLiveScreen](../src/screens/dashboard/StartLiveScreen.tsx)
- [DeliveryScreen](../src/screens/dashboard/DeliveryScreen.tsx)
- [PromotionsScreen](../src/screens/dashboard/PromotionsScreen.tsx)
- [OrdersScreen](../src/screens/dashboard/OrdersScreen.tsx)
- [MarketingScreen](../src/screens/dashboard/MarketingScreen.tsx)
- [CreatePromoScreen](../src/screens/dashboard/CreatePromoScreen.tsx)
- [ReportsScreen](../src/screens/dashboard/ReportsScreen.tsx)
- [AnnouncementScreen](../src/screens/dashboard/AnnouncementScreen.tsx)
- [ConfigScreen](../src/screens/dashboard/ConfigScreen.tsx)
- [SupportScreen](../src/screens/dashboard/SupportScreen.tsx)
- [VendorNotificationsScreen](../src/screens/dashboard/VendorNotificationsScreen.tsx)

## Admin

- [AdminDashboardScreen.tsx](../src/admin_nouru/AdminDashboardScreen.tsx)

## Contextes & état

- [src/auth/AuthContext.tsx](../src/auth/AuthContext.tsx)
- [src/context/CartContext.tsx](../src/context/CartContext.tsx)
- [src/context/FavoritesContext.tsx](../src/context/FavoritesContext.tsx)
- [src/context/ThemeContext.tsx](../src/context/ThemeContext.tsx)
- [src/context/I18nContext.tsx](../src/context/I18nContext.tsx)
- [src/context/CurrencyContext.tsx](../src/context/CurrencyContext.tsx)
- [src/context/ApiContext.tsx](../src/context/ApiContext.tsx)

## API & HTTP

- [src/api/http.ts](../src/api/http.ts) — Client HTTP unifié
- [src/api/endpoints/index.ts](../src/api/endpoints/index.ts) — Registre endpoints
- [src/api/endpoints/authEndpoints.ts](../src/api/endpoints/authEndpoints.ts)
- [src/api/endpoints/productsEndpoints.ts](../src/api/endpoints/productsEndpoints.ts)
- [src/api/endpoints/storesEndpoints.ts](../src/api/endpoints/storesEndpoints.ts)
- [src/api/endpoints/dashboardEndpoints.ts](../src/api/endpoints/dashboardEndpoints.ts)
- [src/api/endpoints/profileEndpoints.ts](../src/api/endpoints/profileEndpoints.ts)
- [src/api/endpoints/liveEndpoints.ts](../src/api/endpoints/liveEndpoints.ts)
- [src/api/endpoints/marketingEndpoints.ts](../src/api/endpoints/marketingEndpoints.ts)
- [src/api/endpoints/socialEndpoints.ts](../src/api/endpoints/socialEndpoints.ts)
- [src/api/liveCommerce.ts](../src/api/liveCommerce.ts)
- [src/api/vendorAdmin.ts](../src/api/vendorAdmin.ts)

## i18n & thème

- [src/i18n/translations.ts](../src/i18n/translations.ts) — 4 langues
- [src/theme/colors.ts](../src/theme/colors.ts) — Palette light/dark

## Configuration

- [src/config/api.ts](../src/config/api.ts) — Résolution URLs
- [src/config/server.ts](../src/config/server.ts)
- [.env.example](../.env.example)
- [.env.production.example](../.env.production.example)

## Module Live

- [src/modules/live/index.ts](../src/modules/live/index.ts)
- [src/modules/live/services/liveService.ts](../src/modules/live/services/liveService.ts)
- [src/modules/live/hooks/useLiveRoom.ts](../src/modules/live/hooks/useLiveRoom.ts)
- [src/modules/live/hooks/useLiveChat.ts](../src/modules/live/hooks/useLiveChat.ts)
- [src/modules/live/components/LiveVideoPlayer.tsx](../src/modules/live/components/LiveVideoPlayer.tsx)
- [src/modules/live/components/LiveChat.tsx](../src/modules/live/components/LiveChat.tsx)
- [src/modules/live/components/LiveReactions.tsx](../src/modules/live/components/LiveReactions.tsx)
- [src/modules/live/components/LiveProductOverlay.tsx](../src/modules/live/components/LiveProductOverlay.tsx)

## Module Vendor Delivery

- [src/modules/vendor/delivery/index.ts](../src/modules/vendor/delivery/index.ts)
- [src/modules/vendor/delivery/api.ts](../src/modules/vendor/delivery/api.ts)
- [src/modules/vendor/delivery/types.ts](../src/modules/vendor/delivery/types.ts)
- [src/modules/vendor/delivery/useVendorDelivery.ts](../src/modules/vendor/delivery/useVendorDelivery.ts)

## Realtime

- [realtime/socket-server.js](../realtime/socket-server.js) — Serveur Socket.IO :3001
- [src/realtime/socketClient.ts](../src/realtime/socketClient.ts)
- [src/realtime/liveEvents.ts](../src/realtime/liveEvents.ts)

## Hooks personnalisés

- [src/hooks/useRealtimeInbox.ts](../src/hooks/useRealtimeInbox.ts)
- [src/hooks/useVendorAdminSection.ts](../src/hooks/useVendorAdminSection.ts)

## Utils

- [src/utils/systemNotifications.ts](../src/utils/systemNotifications.ts)
- [src/utils/userPhoto.ts](../src/utils/userPhoto.ts)

## Documents projet

- [AUDIT_NOURU_2026-05-25.md](../AUDIT_NOURU_2026-05-25.md) — Audit précédent
- [DOCUMENTATION.md](../DOCUMENTATION.md) — Documentation projet
- [ACTUALISATION_TEMPS_REEL.md](../../../ACTUALISATION_TEMPS_REEL.md) — (racine projet) Notes realtime
