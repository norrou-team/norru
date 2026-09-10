# Backlog exécutable et plan de remédiation production — 14 juillet 2026

## Objectif et règle de pilotage

Ce document transforme l'audit en travaux assignables. Une tâche n'est terminée que lorsque ses critères d'acceptation sont vérifiés sur un environnement de préproduction, sans secret exposé dans le dépôt ou dans les journaux.

État de départ vérifié : `npm run typecheck` passe ; `npm audit --omit=dev` remonte 29 vulnérabilités (dont une critique) ; `php scripts/validate-production-stack.php` échoue sur 14 contrôles.

## Corrections P0 déjà livrées dans cette itération

| Élément | Statut | Preuve / effet attendu |
|---|---:|---|
| CORS PHP conversation et chat | Livré | Les endpoints utilisent le bootstrap sécurité ; aucun `Access-Control-Allow-Origin: *` ne doit rester dans `api_php`. |
| Validation des origines PHP | Livré | Les origines sont normalisées et comparées exactement ; le préfixe d'URL ne permet plus de contourner une allowlist. |
| Socket.IO en production | Livré | Le serveur refuse de démarrer sans `NOURU_REALTIME_ORIGIN` ni secrets realtime ; l'origine `*` est retirée. |
| Repli API mobile de production | Livré | Un build production ne tente plus les URL localhost/LAN ; seule une URL HTTPS de production est utilisée. |
| DDL conversation et auto-réponse | Livré | La réparation et l'index conversation sont déplacés dans `scripts/migrate-conversation-integrity.php`. |
| DDL des garde-fous commerce | Livré | Le checkout retourne une erreur contrôlée si la migration manque au lieu de modifier le schéma à l'exécution. |
| Gabarits d'environnement | Livré | Les variables de CORS, realtime, LiveKit, Sentry, uploads et paiement sont documentées dans les exemples d'environnement. |

Les secrets existants doivent être **rotatés hors dépôt**. Ils ne sont pas modifiés automatiquement par le code car cette opération doit être synchronisée avec MaxiCash, Flutterwave, LiveKit, SMTP, Firebase et l'hébergeur.

## Backlog P0 — Bloquants bêta publique et production

### P0-SEC-01 — Rotation et externalisation des secrets
- **Responsable :** DevOps + backend
- **Charge :** 1 jour
- **Dépendances :** accès aux consoles MaxiCash, Flutterwave, LiveKit, SMTP, EAS et hébergeur.
- **Travail :** révoquer toutes les valeurs actuellement présentes dans l'environnement local ; générer de nouveaux secrets ; les stocker exclusivement dans le gestionnaire de secrets de l'hébergeur/EAS ; interdire `.env` dans Git et dans les artefacts EAS.
- **Critères d'acceptation :** aucune clé active n'apparaît dans Git, les logs ou les exports ; paiement, auth, realtime et LiveKit démarrent avec les nouveaux secrets ; plan de rotation documenté.

### P0-SEC-02 — Appliquer les allowlists CORS et Socket.IO de préproduction/production
- **Responsable :** backend + DevOps
- **Charge :** 0,5 jour
- **Travail :** définir les vraies origines web dans `NOURU_ALLOWED_ORIGINS` et `NOURU_REALTIME_ORIGIN` ; ne pas utiliser de wildcard.
- **Critères d'acceptation :** un origin autorisé fonctionne ; un origin non autorisé échoue ; le serveur realtime refuse un démarrage production sans allowlist.

### P0-REL-01 — Configurer les variables manquantes du validateur
- **Responsable :** DevOps
- **Charge :** 1 jour
- **Travail :** configurer `FLW_SECRET_KEY`, `FLW_SECRET_HASH`, `LIVEKIT_WS_URL`, `LIVEKIT_API_KEY`, `LIVEKIT_API_SECRET`, `EXPO_PUBLIC_API_BASE_URL`, `EXPO_PUBLIC_DEV_API_BASE_URL`, `SENTRY_DSN` et les MIME autorisés.
- **Critères d'acceptation :** le validateur de production ne signale plus de variable manquante ; les URLs API sont HTTPS ; la collecte d'erreurs Sentry est reçue sur préproduction.

### P0-REL-02 — Finaliser les services Firebase, APNs et EAS Submit
- **Responsable :** mobile release manager
- **Charge :** 1 à 2 jours
- **Travail :** obtenir les vrais fichiers `google-services.json`, `google-services-key.json` et `GoogleService-Info.plist` hors Git ; configurer App Store Connect et Google Play dans EAS.
- **Critères d'acceptation :** build Android AAB signé, build iOS archive signé, notification push testée sur un appareil Android et iOS, soumission EAS non interactive validée sur les tracks internes.

### P0-DB-01 — Éliminer le DDL runtime restant
- **Responsable :** backend PHP + DBA
- **Charge :** 3 à 5 jours
- **Portée :** extraire le DDL restant de `api_mobile_auth.php`, `api_live_commerce.php`, `api_vendor_coupon_mobile.php`, `api_vendor_admin_mobile.php`, `api_save_push_token.php`, `ajax_get_profile.php`, `ajax_update_profile.php` et `ajax_live_share.php` vers des scripts de migration idempotents.
- **Critères d'acceptation :** le scan `runtime-ddl-files-to-migrate` retourne zéro fichier ; chaque migration est idempotente et testée sur une copie de base ; toute migration manquante provoque un `503` clair, jamais une modification de schéma depuis une requête utilisateur.

### P0-PAY-01 — Valider les paiements sur sandbox puis préproduction
- **Responsable :** backend paiement + QA
- **Charge :** 2 jours
- **Travail :** tester MaxiCash et Flutterwave : succès, annulation, montant falsifié, signature invalide, webhook répété, reprise réseau et remboursement.
- **Critères d'acceptation :** aucune commande n'est finalisée sans vérification serveur ; les webhooks sont idempotents ; stock, coupon, points et commission sont réversés sur échec.

### P0-LIVE-01 — Valider LiveKit sur un dev build EAS
- **Responsable :** React Native + DevOps
- **Charge :** 2 jours
- **Travail :** exécuter le vrai flux vidéo sur appareil avec build EAS ; configurer les URL WSS, clés et règles réseau ; tester hôte, spectateur, perte réseau et fin de live.
- **Critères d'acceptation :** aucune validation fonctionnelle LiveKit ne dépend d'Expo Go ; la diffusion, le chat et les métriques fonctionnent sur Android et iOS physiques.

### P0-DEP-01 — Réduire les vulnérabilités de production
- **Responsable :** React Native + DevOps
- **Charge :** 2 à 4 jours
- **Travail :** appliquer les correctifs non cassants, isoler/remplacer `react-native-snap-carousel` et vérifier les chaînes `shell-quote`, `ws`, `undici`, `xmldom` et `node-fetch`.
- **Critères d'acceptation :** aucune vulnérabilité critique dans `npm audit --omit=dev` ; les vulnérabilités hautes restantes ont une exception documentée, une date d'expiration et un correctif planifié.

## Backlog P1 — Fiabilité, qualité et produit

### P1-QA-01 — Mettre en place les tests de non-régression
- **Responsable :** QA automation + mobile + backend
- **Charge :** 5 jours
- **Travail :** créer des tests unitaires pour auth et calcul checkout, des tests d'intégration API pour sessions/paiements, et des E2E device pour inscription, panier, paiement, suppression de compte et achat live.
- **Critères d'acceptation :** suite automatisée lancée en CI ; échec bloquant sur auth/paiement ; rapport de couverture et vidéos E2E disponibles.

### P1-ADM-01 — Remplacer le dashboard admin mocké par des données réelles
- **Responsable :** frontend admin + backend
- **Charge :** 5 à 8 jours
- **Travail :** supprimer KPI, commandes, utilisateurs et graphiques statiques ; connecter les endpoints paginés, le filtrage, les permissions et les actions de modération.
- **Critères d'acceptation :** aucun libellé TOTEKA ni métrique fictive en build release ; toutes les actions admin sont autorisées côté serveur et auditées.

### P1-ARC-01 — Décomposer la navigation et les écrans monolithiques
- **Responsable :** React Native
- **Charge :** 5 jours
- **Travail :** introduire une navigation stack déclarative, historiser correctement retour/deep links, isoler les modales et extraire les blocs des écrans Home, Product Details, Auth et RootTabs.
- **Critères d'acceptation :** parcours retour Android/iOS cohérent ; deep link produit fonctionnel ; composants testables indépendamment.

### P1-OBS-01 — Observabilité et procédures d'incident
- **Responsable :** DevOps + backend
- **Charge :** 2 jours
- **Travail :** connecter Sentry mobile/PHP/Node, logs structurés, health checks des trois runtimes, sauvegarde MySQL vérifiée et alertes paiements/realtime.
- **Critères d'acceptation :** erreur simulée corrélable ; restauration de sauvegarde testée ; tableau de bord de santé et runbook incident disponibles.

### P1-PERF-01 — Mesurer les performances réelles
- **Responsable :** React Native + QA
- **Charge :** 3 jours
- **Travail :** profiler démarrage, Home, recherche visuelle, détails produit, panier et live sur appareils Android bas/milieu de gamme et réseau contraint.
- **Critères d'acceptation :** budgets de performance définis ; aucune régression supérieure à 10 % ; les écrans à rendu coûteux ont un plan d'optimisation.

## Backlog P2 — Durcissement et évolutivité

### P2-I18N-01 — Compléter les traductions et la revue locale
- **Responsable :** UX writer + React Native
- **Charge :** 3 jours
- **Critères d'acceptation :** français, anglais, lingala et swahili complets pour les parcours d'achat, d'authentification, vendeur, live et erreur ; aucune clé brute visible.

### P2-A11Y-01 — Revue accessibilité mobile
- **Responsable :** UX + QA
- **Charge :** 3 jours
- **Critères d'acceptation :** lecteurs d'écran, contraste, tailles de police, focus modal et libellés des actions critiques validés Android/iOS.

### P2-DATA-01 — Nettoyer les artefacts et données de démonstration
- **Responsable :** backend + release manager
- **Charge :** 2 jours
- **Critères d'acceptation :** aucune URL LAN, ressource de test ou marque TOTEKA dans le bundle de release ; politique de rétention uploads documentée.

## Plan de remédiation sur 30 jours

### Jours 1 à 3 — Sécuriser le périmètre
1. Réaliser P0-SEC-01, P0-SEC-02 et P0-REL-01.
2. Exécuter les migrations commerce et conversation sur une sauvegarde restaurée.
3. Déployer les corrections CORS/realtime en préproduction.
4. **Gate J3 :** aucune clé exposée, endpoints chat protégés, realtime démarré avec allowlist stricte, migrations testées avec rollback.

### Jours 4 à 7 — Rendre les flux critiques vérifiables
1. Réaliser P0-DB-01 et P0-PAY-01.
2. Ajouter les fichiers Firebase/APNs et finaliser EAS Submit de P0-REL-02.
3. Lancer le premier audit dépendances après correctifs de P0-DEP-01.
4. **Gate J7 :** zéro DDL runtime, paiements sandbox testés, builds internes Android/iOS générés, validateur production réduit aux seuls éléments externes justifiés.

### Jours 8 à 14 — Valider les appareils et la stabilité
1. Réaliser P0-LIVE-01 et démarrer P1-QA-01.
2. Exécuter les parcours E2E réels sur appareils : inscription, OTP, panier, paiement, retrait, notifications, live et suppression de compte.
3. Activer P1-OBS-01 en préproduction.
4. **Gate J14 :** build beta fermé distribué, Sentry reçoit les erreurs, LiveKit validé hors Expo Go, aucun défaut bloquant P0/P1 dans les parcours commerce.

### Jours 15 à 21 — Élever la qualité de release
1. Finaliser P1-QA-01 et P1-PERF-01.
2. Terminer le noyau P1-ADM-01 ou masquer explicitement le back-office admin non prêt du build beta.
3. Préparer les preuves Privacy/ToS, rétention des données et revue des permissions store.
4. **Gate J21 :** CI verte, mesures de performance connues, dashboard admin sans données fictives ou exclu de la release, dossier conformité prêt.

### Jours 22 à 30 — Préparer le Go/No-Go
1. Réaliser P1-ARC-01 selon le risque observé en beta, puis P2-DATA-01 et P2-A11Y-01.
2. Exécuter une répétition de release : backup, migration, déploiement, smoke tests, rollback et soumission interne stores.
3. Réunir le comité de release avec les métriques d'erreur, de paiement et de support de la beta.
4. **Gate J30 :** `typecheck`, tests, audit dépendances et validator production passent ; tous les P0 sont clôturés ; aucun défaut critique ouvert ; décision Go/No-Go formalisée.

## Conditions de Go pour production

- Tous les P0 clôturés et vérifiés par un responsable différent de l'implémenteur.
- `php scripts/validate-production-stack.php` retourne un succès complet.
- `npm audit --omit=dev` ne retourne aucune vulnérabilité critique.
- Parcours paiement, suppression de compte, auth/OTP, push et live validés en préproduction sur appareils physiques.
- Sauvegarde et restauration MySQL réalisées avec succès.
- Monitoring Sentry, alertes et runbooks opérationnels.

## Risques externes ne pouvant pas être résolus uniquement par du code

Les identifiants de paiement, LiveKit, Firebase/APNs, Apple/Google Store, Sentry et les nouvelles valeurs de secrets doivent être fournis et activés par les propriétaires de comptes correspondants. Leur absence bloque volontairement la release, même si le code est prêt.