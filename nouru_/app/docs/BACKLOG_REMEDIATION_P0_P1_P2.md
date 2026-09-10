# Backlog exécutable — remédiation Bêta et Production NOURU

**État :** prêt à assigner  
**Référence :** audit de code du 14 juillet 2026 et validateur `scripts/validate-production-stack.php`  
**Règle de sortie :** aucune mise en production tant qu'un ticket P0 ouvert n'a pas une preuve d'acceptation associée.

## Éléments déjà corrigés (à valider en environnement de recette)

| Référence | Changement | Preuve dans le dépôt | Statut |
|---|---|---|---|
| P0-SEC-01 | Restriction des origines CORS API | `_security_bootstrap.php` centralise l'autorisation via `NOURU_ALLOWED_ORIGINS` | À valider en recette |
| P0-SEC-02 | Restriction du serveur temps réel | `realtime/socket-server.js` impose une liste d'origines et des secrets en production | À valider en recette |
| P0-DATA-01 | Migration de l'intégrité des conversations | `scripts/migrate-conversation-integrity.php` déduplique les conversations puis crée l'index unique | À exécuter contrôlé |
| P0-DATA-02 | Retrait du DDL de l'API auto-réponse | `api_vendor_auto_reply.php` échoue proprement si la migration n'est pas appliquée | À valider en recette |
| P0-REL-01 | URL API de production HTTPS | `src/config/api.ts` ne retombe plus vers une URL HTTP de développement en production | À valider sur build EAS |

## P0 — bloqueurs de sécurité et de publication

| ID | Ticket et périmètre | Responsable | Charge | Dépendances | Critères d'acceptation | Gate de release |
|---|---|---|---:|---|---|---|
| P0-01 | **Renseigner et injecter les secrets de production.** Configurer `MAXICASH_*`, `NOURU_MAXICASH_WEBHOOK_SECRET`, `FLW_SECRET_KEY`, `FLW_SECRET_HASH`, `LIVEKIT_*`, `EXPO_PUBLIC_API_BASE_URL`, `EXPO_PUBLIC_DEV_API_BASE_URL`, `SENTRY_DSN`, `NOURU_ALLOWED_UPLOAD_MIMES`, `NOURU_REALTIME_ORIGIN`, `NOURU_REALTIME_INTERNAL_SECRET` et `NOURU_REALTIME_TOKEN_SECRET` dans le coffre de secrets et la plateforme de déploiement. | DevOps + responsable paiements | 1 j | Accès aux comptes fournisseurs | Aucun secret dans Git ; le validateur confirme les variables ; le serveur realtime démarre en mode production. | Bloquant |
| P0-02 | **Fournir et sécuriser les artefacts Firebase.** Ajouter via le canal sécurisé les fichiers Android/iOS et la clé serveur : `google-services.json`, `GoogleService-Info.plist`, `google-services-key.json`. | Mobile lead + DevOps | 0,5 j | Accès Firebase | Fichiers présents seulement dans le secret store/CI ; envoi push validé Android et iOS ; aucune clé n'est suivie par Git. | Bloquant |
| P0-03 | **Finaliser la soumission EAS iOS.** Remplacer les placeholders Apple dans `eas.json`, configurer App Store Connect, bundle identifier, équipe et app id réels. | Release manager + iOS lead | 0,5 j | Compte Apple Developer | `eas submit --platform ios --profile production` passe jusqu'à la revue sans placeholder. | Bloquant iOS |
| P0-04 | **Éliminer le DDL à l'exécution des endpoints.** Extraire les `CREATE TABLE` et `ALTER TABLE` restants de `api_php` vers des migrations versionnées puis faire échouer explicitement les APIs si le schéma attendu manque. Priorité : auth, live commerce, coupons, push, profil, administration fournisseur. | Backend lead | 4 j | Sauvegarde base et fenêtre de migration | Le validateur retourne `runtime-ddl-files-to-migrate: ok`; chaque migration est idempotente, journalisée et exécutée une seule fois en recette. | Bloquant |
| P0-05 | **Appliquer et vérifier les migrations de conversation.** Sauvegarder MySQL, exécuter la migration conversationnelle en recette puis production, contrôler les doublons et l'index `uniq_customer_boutique`. | DBA + Backend lead | 0,5 j | P0-04, sauvegarde testée | Zéro doublon `(cust_id, boutique_id)` ; index présent ; création/envoi de conversation contrôlés par un test fonctionnel. | Bloquant chat |
| P0-06 | **Prouver les flux paiements en sandbox puis production.** Tester initiations, webhook signé, idempotence, annulation/remboursement et état final MaxiCash/Flutterwave. | Backend paiements + QA | 2 j | P0-01 | Cas succès/échec/doublon validés ; aucun montant ou statut ne vient uniquement du client ; preuves de tests jointes. | Bloquant commerce |
| P0-07 | **Réduire les vulnérabilités de dépendances.** Qualifier les 29 vulnérabilités signalées, mettre à niveau/remplacer les dépendances corrigibles et documenter les exceptions acceptées avec date d'expiration. | Mobile lead | 2 j | Compatibilité Expo SDK 54 | `npm audit --omit=dev` sans vulnérabilité critique/haute non justifiée ; `npm run typecheck` et build EAS réussissent. | Bloquant sécurité |
| P0-08 | **Déployer observabilité et sauvegardes restaurables.** Configurer Sentry, vérifier healthcheck, exécuter le script de sauvegarde et restaurer une sauvegarde sur instance de recette. | DevOps + DBA | 1,5 j | P0-01 | Événement Sentry reçu ; restauration MySQL chronométrée ; alertes service/API actives. | Bloquant exploitation |
| P0-09 | **Sécuriser l'exposition réseau.** Forcer HTTPS API, configurer reverse proxy, HSTS après validation, règles pare-feu et restriction d'accès MySQL/realtime. | DevOps | 1 j | Domaine et certificats | Aucune API ou websocket de production en HTTP ; scans d'origines CORS non autorisées refusés. | Bloquant sécurité |
| P0-10 | **Valider la build release sur appareils réels.** Exécuter les builds Android/iOS, vérifier connexion, OTP, paiement, panier, chat, notifications, LiveKit et suppression de compte. | QA mobile + Mobile lead | 3 j | P0-01 à P0-09 | Procès-verbal de recette complet, sans défaut bloquant ou critique ouvert. | Bloquant publication |

## P1 — nécessaire avant généralisation commerciale

| ID | Ticket et périmètre | Responsable | Charge | Dépendances | Critères d'acceptation |
|---|---|---|---:|---|---|
| P1-01 | Remplacer les données statiques et le branding TOTEKA dans le module administrateur par des APIs réelles. | Frontend admin + Backend | 5 j | Contrats API admin | Tous les KPI, listes et graphiques affichent des données API et le libellé NOURU. |
| P1-02 | Remplacer le shell de navigation manuel de `RootTabs.tsx` par une navigation déclarative, avec deep links et retour natif testés. | Mobile lead | 5 j | Plan de régression mobile | Deep links, back button et restauration d'état validés Android/iOS. |
| P1-03 | Ajouter tests automatisés critiques : auth/OTP, prix/panier, paiement/webhook, permissions conversation, APIs vendor. | QA automation + Backend/Mobile | 6 j | P0-04 | Pipeline CI exécute tests unitaires/intégration ; couverture des scénarios P0 documentée. |
| P1-04 | Renforcer la limitation de débit partagée (Redis/MySQL), traçabilité et anti-abus pour OTP, login, chat et coupons. | Backend + DevOps | 3 j | Infrastructure cache | Limites cohérentes entre instances ; audit trail consultable ; tests d'abus passent. |
| P1-05 | Standardiser migrations et rollback : registre de versions, verrou de migration, dry-run et procédure de restauration. | DBA + Backend | 3 j | P0-04 | Chaque migration est versionnée, ordonnée, idempotente et documentée. |
| P1-06 | Mettre en place CI qualité : typecheck, lint, audit, tests, scan de secrets et validation production. | DevOps + Mobile lead | 2 j | P0-07 | Pull request bloquée si contrôle critique échoue. |
| P1-07 | Formaliser conformité : rétention, suppression de compte, consentement permissions, politique confidentialité et export des données. | Produit + Juridique + Backend | 4 j | Juridique | Parcours utilisateur et documentation cohérents avec le traitement réel des données. |

## P2 — fiabilité, maintenabilité et amélioration produit

| ID | Ticket et périmètre | Responsable | Charge | Critères d'acceptation |
|---|---|---|---:|---|
| P2-01 | Découper les écrans et contrôleurs à forte complexité en modules testables. | Mobile lead | 8 j | Les composants ont responsabilités limitées et tests ciblés. |
| P2-02 | Ajouter contrats OpenAPI/JSON Schema pour les APIs mobiles et générer les clients typés. | Backend + Mobile | 5 j | Contrats versionnés ; incompatibilités détectées en CI. |
| P2-03 | Mettre en place tableaux de bord SLO : disponibilité, latence, crash-free users, paiement et push. | DevOps + Produit | 3 j | SLO, alertes et revue hebdomadaire publiés. |
| P2-04 | Mettre en œuvre feature flags et kill switches pour live, IA, paiement et offres. | Backend + Mobile | 4 j | Une fonctionnalité peut être désactivée sans nouvelle build mobile. |
| P2-05 | Réaliser tests d'accessibilité, localisation FR/EN/LN/SW et performance sur appareils d'entrée de gamme. | UX + QA mobile | 5 j | Rapport de tests et corrections des défauts majeurs. |

## Rituels et indicateurs

- **Quotidien P0 :** 15 minutes, propriétaire de ticket, blocage, preuve ajoutée.
- **Revue de release :** uniquement avec les responsables Mobile, Backend, QA, DevOps et Produit.
- **Preuve minimale par ticket :** lien vers PR, capture de validation, log de migration ou rapport de test, et stratégie de rollback.
- **Indicateurs :** nombre de P0 ouverts, échecs du validateur, vulnérabilités haute/critique, crash-free sessions, réussite paiement et réussite notifications.
