# 6. Sécurité

## 6.1 Points forts ✅

- **Stockage tokens** : `expo-secure-store` (Keychain iOS, Keystore Android)
- **Session header** : `X-Session-Id` (pas de query string)
- **HTTPS production** : `https://api.kimrah.com`
- **CORS** : Socket.IO configuré avec contrôle origin
- **SQL** : PDO prepared statements côté PHP (anti SQL injection)
- **Timeouts HTTP** : 3.5s défaut, configurable
- **Logs** : pas de stack trace exposée au client
- **LiveKit** : secrets côté backend uniquement (token-service.php)

## 6.2 Risques détectés

### 🔴 Critique

| # | Risque | Mitigation recommandée |
|---|--------|------------------------|
| 1 | **Pas de SSL pinning** | `react-native-ssl-pinning` ou Expo dev client custom |
| 2 | **Aucun test de permission `boutique_id`** côté backend `api_vendor_admin_mobile.php` (à confirmer) | Vérifier que chaque endpoint valide que `boutique_id` appartient au user authentifié |
| 3 | **Mock data + commentaires TODO en production** | Cleanup avant build store |

### 🟡 Haute

| # | Risque | Mitigation |
|---|--------|------------|
| 4 | Pas de signature HMAC sur endpoints critiques | Ajouter signature requête (timestamp + HMAC) sur paiement/checkout |
| 5 | Pas de CSRF token côté formulaires PHP | Token CSRF + validation |
| 6 | Pas de rate limiting | Backend : middleware (login, signup, send_message, submit_review). Client : throttle |
| 7 | LiveKit token TTL à vérifier | Doit être ≤ 30 min, refresh côté client |
| 8 | Pas d'audit log | Table `tbl_audit_log` (user, action, ip, ua, timestamp) pour orders, vendor updates, admin actions |
| 9 | Pas de 2FA | Ajouter pour comptes vendor + admin |
| 10 | Pas de biométrie | `expo-local-authentication` pour déverrouiller paiement |

### 🟢 Moyenne

| # | Risque | Mitigation |
|---|--------|------------|
| 11 | Logs `.log` committés | Ajouter au `.gitignore` |
| 12 | `EXPO_PUBLIC_*` exposés au bundle | OK car publics, mais auditer qu'aucun secret n'y est |
| 13 | Pas de Content Security Policy backend | Ajouter headers CSP côté PHP |
| 14 | Pas de validation input mobile | Zod + React Hook Form |

## 6.3 Conformité

- **PCI DSS** : pas applicable tant que les numéros de carte ne passent pas par l'app → impératif si paiement Stripe Direct ; recommandation : utiliser Stripe Elements / Payment Sheet pour rester SAQ A
- **RGPD** :
  - ❌ Pas de bandeau consentement
  - ❌ Pas d'export/suppression données utilisateur (droit d'accès, droit à l'oubli)
  - ❌ Politique de confidentialité absente
  - **Action :** ajouter écran `PrivacyScreen`, endpoint `api_export_user_data.php`, endpoint `api_delete_account.php`
- **App Store / Play Store** :
  - Apple Sign-In obligatoire si autres social logins
  - Politique confidentialité URL requise
  - Account deletion in-app obligatoire (Apple Guideline 5.1.1.v)

## 6.4 Checklist sécurité avant production

- [ ] Activer SSL pinning
- [ ] Auditer toutes les routes `api_vendor_*` pour permission `boutique_id`
- [ ] Ajouter rate limiting (Fail2ban / module PHP)
- [ ] Ajouter audit log
- [ ] Activer 2FA pour vendor/admin
- [ ] Cleanup mocks + TODOs
- [ ] Vérifier `.env*` non commités (sauf `.example`)
- [ ] Crash reporting Sentry
- [ ] Politique confidentialité + ToS
- [ ] Account deletion in-app
- [ ] Tests de pénétration basiques (OWASP Mobile Top 10)
