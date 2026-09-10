# 9. Suggestions d'améliorations importantes

Classées par priorité avec estimation effort.

## 🔴 Priorité CRITIQUE (production stable)

### 1. Paiement production
- **Quoi :** Stripe + Flutterwave + Mobile Money RDC (Orange/Airtel/Vodacom)
- **Pourquoi :** Bloque le commerce réel
- **Effort :** 30-50 h

### 2. Cleanup mock data
- **Quoi :** Remplacer notifications/messages mock, chart admin mock, vraie description produit
- **Effort :** 8-12 h

### 3. Reset password
- **Quoi :** Email magic link + OTP SMS
- **Effort :** 8-12 h

### 4. Account deletion in-app
- **Quoi :** Suppression compte conforme Apple/RGPD
- **Effort :** 4-6 h

### 5. Politique de confidentialité + ToS
- **Quoi :** Page web + écran in-app + accept au signup
- **Effort :** 4-6 h

### 6. Crash reporting (Sentry)
- **Quoi :** Setup + sourcemaps EAS
- **Effort :** 4-6 h

### 7. Tests automatisés (base)
- **Quoi :** Jest + RTL pour auth, API client, cart, checkout
- **Effort :** 40-60 h

### 8. Full-duplex realtime
- **Quoi :** Wire Socket.IO pour chat, notifications, live metrics
- **Effort :** 30-40 h

## 🟠 Priorité HAUTE (2-3 semaines)

### 9. Extraire les écrans monolithiques
- HomeScreen, ProductDetails, Dashboard, VendorLive, PublishProduct
- **Effort :** 50-70 h

### 10. Coupons & loyauté mobile
- UI complète + wallet points + redemption
- **Effort :** 15-20 h

### 11. Retours & remboursements
- Demande, suivi, remboursement gateway
- **Effort :** 20-25 h

### 12. Social login
- Google + Facebook + Apple + Phone OTP
- **Effort :** 25-35 h

### 13. Accessibilité a11y
- Audit + fix labels, contraste, touch targets
- **Effort :** 20-30 h

### 14. Compression images upload
- `expo-image-manipulator` + WebP
- **Effort :** 4-6 h

### 15. SSL pinning + 2FA + biométrie
- **Effort :** 15-20 h

### 16. Compléter i18n (ln + sw + zh)
- Extraction strings hardcodées + traductions
- **Effort :** 20-30 h

### 17. Reviews soumission mobile
- Note + photos + vidéo + réponse vendeur
- **Effort :** 12-18 h

### 18. Admin panel complet
- Users, boutiques, modération, config
- **Effort :** 40-60 h

## 🟡 Priorité MOYENNE (V2.0+)

### 19. Offline first
- WatermelonDB / Realm + queue requêtes
- **Effort :** 40-50 h

### 20. Mode lite (économie données)
- Toggle UX 3G/EDGE
- **Effort :** 8-12 h

### 21. Recherche avancée
- Filtres prix/marque/taille/note/distance + sauvegarde
- **Effort :** 15-20 h

### 22. Wishlist publique + partage
- **Effort :** 8-12 h

### 23. Gift cards & store credit
- **Effort :** 15-20 h

### 24. Programme de parrainage
- **Effort :** 12-18 h

### 25. Nouru Premium (abonnement)
- Facturation récurrente, badge, avantages
- **Effort :** 25-35 h

### 26. Video on-demand + replay live
- Mux / Cloudflare Stream + UI
- **Effort :** 30-40 h

### 27. Analytics dashboard interactif
- Victory Native + filtres + export
- **Effort :** 25-35 h

### 28. Tracking livreur temps réel
- Mapbox Directions API + WS position
- **Effort :** 30-40 h

### 29. Multi-devises automatique
- API taux de change
- **Effort :** 6-10 h

### 30. Centre de préférences notifications
- Catégories + fréquence + canal (push/email/SMS)
- **Effort :** 8-12 h

## 🟢 Priorité BASSE (V3.0+)

### 31. IA recommandations hybrides
- Content-based + collaborative filtering
- **Effort :** 60-80 h

### 32. IA génération contenu vendeur
- Description produit, hashtags, titres
- **Effort :** 30-40 h

### 33. IA pricing intelligent
- Suggestions prix selon marché + concurrence
- **Effort :** 40-50 h

### 34. IA modération auto
- Texte + image (`ai_image_analyzer.py`, `ai_text_analyzer.py` déjà présents)
- **Effort :** 30-40 h

### 35. AR try-on (mode/beauté)
- Essayage virtuel produits (ongles, vêtements)
- **Effort :** 80-120 h

### 36. Marketplace B2B / dropshipping
- Tier supplémentaire (grossistes)
- **Effort :** 100+ h

### 37. Mini-jeux / gamification
- Daily check-in, roue de la fortune, points bonus
- **Effort :** 30-50 h

### 38. Dispute / litige commande
- Médiation admin + escrow
- **Effort :** 25-35 h

### 39. RGPD : export/suppression données
- **Effort :** 12-18 h

### 40. PWA web companion
- Version Expo Web optimisée
- **Effort :** 40-60 h

---

## Récapitulatif effort total

| Priorité | Effort |
|----------|--------|
| Critique | ~150 h |
| Haute | ~250 h |
| Moyenne | ~250 h |
| Basse | ~500+ h |
| **Total approximatif** | **~1150 h** |

→ Équipe de 2 devs senior à plein temps : **~4 mois** pour Critique + Haute (V1.0 stable).
