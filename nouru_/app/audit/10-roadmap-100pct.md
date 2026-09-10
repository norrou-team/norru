# 10. Feuille de route pour 100 % fonctionnel

Plan d'action séquencé (sprints de 2 semaines).

## Phase 1 — Stabilisation (Sprints 1-2)

**Objectif :** rendre l'app livrable en bêta fermée.

| Sprint | Tâches | Livrables |
|--------|--------|-----------|
| **S1** | Cleanup mocks, .env validation, .gitignore logs, Sentry, doublons fichiers | Build propre, errors trackées |
| **S2** | Reset password, account deletion, politique confidentialité, ToS, écrans légaux | Conformité Apple/RGPD |

## Phase 2 — Paiement (Sprints 3-5)

**Objectif :** flux de commande end-to-end fonctionnel.

| Sprint | Tâches | Livrables |
|--------|--------|-----------|
| **S3** | Stripe SDK + PaymentScreen + webhooks success/failure | Carte internationale OK |
| **S4** | Flutterwave + Mobile Money RDC (Orange/Airtel/Vodacom) | Paiement local opérationnel |
| **S5** | Cash on Delivery + reçu PDF + emails transactionnels | Multi-méthodes paiement |

## Phase 3 — Realtime & UX (Sprints 6-7)

**Objectif :** expérience instantanée.

| Sprint | Tâches | Livrables |
|--------|--------|-----------|
| **S6** | Wire Socket.IO chat full-duplex + typing + statut messages | Chat moderne |
| **S7** | Notifications in-app temps réel + live metrics WS + reconnexion auto | Realtime stable |

## Phase 4 — Vendor experience (Sprints 8-9)

**Objectif :** vendeurs autonomes.

| Sprint | Tâches | Livrables |
|--------|--------|-----------|
| **S8** | Compression images upload, reviews soumission, coupons mobile UI | Vendor productif |
| **S9** | Inventory management, retours/remboursements, reports interactifs | Gestion boutique complète |

## Phase 5 — Auth & sécurité (Sprints 10-11)

**Objectif :** sécurité production-grade.

| Sprint | Tâches | Livrables |
|--------|--------|-----------|
| **S10** | Social login (Google, Facebook, Apple, Phone OTP) | Onboarding moderne |
| **S11** | SSL pinning, 2FA, biométrie, audit log, rate limiting | Sécurité renforcée |

## Phase 6 — Qualité & i18n (Sprints 12-13)

**Objectif :** code maintenable et accessible mondialement.

| Sprint | Tâches | Livrables |
|--------|--------|-----------|
| **S12** | Tests Jest + RTL (auth, cart, checkout, API) + CI GitHub Actions | Couverture 60 %+ |
| **S13** | i18n : compléter ln, ajouter sw, extraire hardcoded, Intl.* | 4 langues à 90 % |

## Phase 7 — Performance & refactor (Sprints 14-15)

**Objectif :** rapide partout, même en 3G.

| Sprint | Tâches | Livrables |
|--------|--------|-----------|
| **S14** | Split monolithes (HomeScreen, ProductDetails, Dashboard, VendorLive, PublishProduct) | Bundle -30 %, maintenance facile |
| **S15** | FlashList, expo-image, mode lite, offline catalog (WatermelonDB) | UX 3G/EDGE |

## Phase 8 — Admin & modération (Sprint 16)

| Sprint | Tâches | Livrables |
|--------|--------|-----------|
| **S16** | Admin panel complet : users, boutiques, modération, config plateforme | Gouvernance opérationnelle |

## Phase 9 — Différenciation (Sprints 17-20)

**Objectif :** dépasser la concurrence.

| Sprint | Tâches | Livrables |
|--------|--------|-----------|
| **S17** | Replay live + VOD (Mux/Cloudflare Stream) + timeline produits | Contenu pérenne |
| **S18** | Tracking livreur temps réel (Mapbox) + zones livraison map | Logistique transparente |
| **S19** | Nouru Premium (abonnement) + gift cards + parrainage | Monétisation diversifiée |
| **S20** | IA recommandations + génération descriptions vendeur | Stack moderne |

---

## Jalons & cibles

| Jalon | Sprint cible | État Nouru | Définition |
|-------|--------------|-----------|------------|
| **Bêta fermée** | S2 | 70 % | Tests internes + 50 vendeurs pilotes |
| **Bêta publique** | S5 | 80 % | Paiement RDC opérationnel |
| **V1.0 GA** | S11 | 90 % | Auth sociale + sécurité + realtime |
| **V1.5** | S15 | 95 % | Qualité + i18n + perf 3G |
| **V2.0** | S20 | 100 % | Différenciateurs (replay, premium, IA) |

## KPI à suivre

| Catégorie | KPI | Cible V1.0 |
|-----------|-----|-----------|
| Performance | Cold start (mid-range) | < 2 s |
| Performance | API p95 latency | < 500 ms |
| Performance | Crash-free users | ≥ 99 % |
| Qualité | Couverture tests | ≥ 60 % |
| Qualité | Strings hardcodées | 0 |
| Sécurité | Vulnérabilités HIGH (npm audit) | 0 |
| Business | Conversion checkout | ≥ 65 % |
| Business | Rétention J7 | ≥ 35 % |
| Live | Buffering / coupures | < 5 % sessions |
| i18n | Couverture par langue | ≥ 90 % |

## Risques & dépendances

| Risque | Impact | Mitigation |
|--------|--------|------------|
| Intégration Mobile Money RDC complexe | Bloque revenus locaux | Tester sandbox tôt, fallback COD |
| LiveKit coûts à l'échelle | Marge fine | Profil low-bandwidth déjà actif, monitorer min/sessions |
| Migration session → JWT | Risque régression auth | Co-existence temporaire, feature flag |
| Apple review (Sign-In Apple obligatoire) | Bloque release iOS | Implémenter Apple Sign-In dans S10 obligatoirement |
| Bande passante RDC | UX dégradée | Mode lite + WebP + CDN POP régional |
| Equipe taille | Délais | Découper en V1.0 critique vs nice-to-have |
