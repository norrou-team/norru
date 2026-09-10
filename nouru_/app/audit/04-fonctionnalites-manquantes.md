# 4. Fonctionnalités manquantes ❌

À ajouter pour atteindre une expérience marketplace complète et compétitive.

## 4.1 Tests automatisés

- ❌ Aucun test détecté
- **Recommandé :**
  - Jest + `@testing-library/react-native`
  - Tests unitaires : contextes, hooks, helpers
  - Tests intégration : flow auth, panier, checkout
  - Tests E2E : Detox (iOS/Android)
  - Tests visuels : Storybook + Chromatic
  - Pipeline CI : GitHub Actions + EAS Build

## 4.2 Validations côté client

- ❌ Minimal — peu de validations sur formulaires
- **Recommandé :** Zod + React Hook Form (auth, publish product, checkout, profile)

## 4.3 Crash reporting

- ✅ ErrorBoundary présent
- ❌ Pas de Sentry / BugSnag
- **Recommandé :** Sentry React Native + Expo Updates (OTA)

## 4.4 Rate limiting

- ❌ Aucune protection spam
- **Recommandé :** throttle côté client + middleware backend (login, signup, send message)

## 4.5 Accessibilité (a11y)

- ❌ Pas d'audit, peu de `accessibilityLabel` / `testID`
- **Recommandé :**
  - Tester VoiceOver (iOS) + TalkBack (Android)
  - Contraste couleurs (WCAG AA)
  - Tailles de touche ≥ 44pt
  - Support taille de police système

## 4.6 Retours & remboursements

- ❌ Aucun écran client/vendor
- **À créer :**
  - Demande de retour (motif, photos)
  - Suivi statut retour
  - Remboursement (gateway + portefeuille)
  - Étiquette de retour (PDF)

## 4.7 Reset mot de passe

- ❌ Stub (« auth.resetTodo : à connecter »)
- **À créer :**
  - Magic link email
  - OTP SMS
  - Écran "Mot de passe oublié" + "Nouveau mot de passe"

## 4.8 Recherche avancée

- 🟡 Recherche basique présente (autocomplete backend)
- ❌ Filtres avancés mobile incomplets (prix, marque, taille, couleur, notes, distance)
- **À créer :** ScreenFilters réutilisable + tri multi-critères + recherche sauvegardée

## 4.9 Wishlist publique / partage

- ❌ Wishlist privée seulement
- **À créer :** liens partageables, listes nommées, suivre wishlist d'un autre

## 4.10 Gift cards & store credit

- ❌ Aucun
- **À créer :** achat, envoi cadeau, redemption, solde portefeuille

## 4.11 Programme de parrainage

- ❌ Aucun
- **À créer :** code parrain, récompenses points/coupon, tracking conversions

## 4.12 Abonnement / membership

- ❌ Aucun
- **À créer :** Nouru Premium (frais livraison réduits, lives exclusifs, badge), facturation récurrente

## 4.13 Video on-demand & replay live

- ❌ Pas de VOD, pas de rediffusion live
- **À créer :**
  - Stockage Mux / Cloudflare Stream
  - Écran replay avec timeline produits
  - Démos produits, tutoriels

## 4.14 Fonctionnalités IA

- ❌ Aucune
- **Roadmap (audit 2026-05-25) :**
  - Recommandations hybrides (contenu + comportement)
  - Génération descriptions produit
  - Suggestion hashtags
  - Pricing intelligent
  - Segmentation marketing
  - Modération automatique (texte + image) — fichiers `ai_image_analyzer.py`, `ai_text_analyzer.py` existent côté racine

## 4.15 Notifications avancées

- 🟡 Push de base OK
- ❌ Pas de centre de préférences (catégories, fréquence)
- ❌ Pas d'in-app notifications stylées (toasts, banners)
- **À créer :** Notifee ou expo-notifications + preference center

## 4.16 Géolocalisation produits / livraison

- 🟡 Boutiques proches OK
- ❌ Pas de tracking livreur en temps réel
- ❌ Pas de zones de livraison sur carte
- **À créer :** map tracking (Mapbox / Google Directions API)

## 4.17 Multi-devises

- ✅ CurrencyContext présent
- 🟡 Pas de conversion automatique via API taux
- **À créer :** intégration `exchangerate.host` ou `openexchangerates.org`

## 4.18 Langues supplémentaires

- ❌ **Swahili (sw)** manquant alors que demandé par préférence utilisateur
- 🟡 Lingala (ln) ~60 % couverture
- **À créer :** compléter ln + ajouter sw (et éventuellement Arabe pour Afrique du Nord)

## 4.19 Accessibilité paiement local

- ❌ Pas de cash on delivery formalisé
- ❌ Pas de paiement à la livraison QR code
- **À créer :** workflow COD + signature digitale livreur

## 4.20 Sécurité avancée

- ❌ Pas de 2FA
- ❌ Pas de biométrie (FaceID, fingerprint)
- ❌ Pas de SSL pinning
- **À créer :** `expo-local-authentication` + react-native-ssl-pinning

## 4.21 Dispute / litige commande

- ❌ Aucun flow
- **À créer :** ouverture dispute, échanges acheteur/vendeur, médiation admin

## 4.22 Historique recherches / récemment vus

- ❌ Non persisté
- **À créer :** AsyncStorage + section "Récemment consultés" en home
