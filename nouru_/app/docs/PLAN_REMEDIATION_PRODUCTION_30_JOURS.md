# Plan de remédiation production — 30 jours NOURU

**Point de départ :** le validateur de production signale 14 échecs. Les corrections de code déjà amorcées couvrent le CORS PHP, le temps réel, une migration conversationnelle et le retrait du DDL de l'API d'auto-réponse. Les éléments restants combinent du code, des migrations et des accès externes qui ne peuvent pas être fabriqués dans le dépôt.

## Objectifs mesurables à J+30

1. Le validateur `scripts/validate-production-stack.php` ne remonte aucun échec imputable au dépôt ou à la configuration de release.
2. Aucun endpoint de `api_php` n'exécute de `CREATE TABLE` ou `ALTER TABLE` au runtime.
3. Les secrets, Firebase et identifiants Apple sont fournis par les propriétaires des comptes, injectés par la CI ou la plateforme, jamais commités.
4. Les parcours auth, paiement, chat, push et suppression de compte sont validés sur appareils Android et iOS réels.
5. Une sauvegarde MySQL a été restaurée avec succès en recette et l'observabilité reçoit des événements de production.

## Gouvernance

| Rôle | Responsabilité de décision |
|---|---|
| Release manager | Décide Go/No-Go et valide les preuves de sortie. |
| Backend lead | Migrations, API, paiements, auth et sécurité serveur. |
| Mobile lead | Builds Expo/EAS, configuration mobile, navigation et tests appareils. |
| DevOps | Secrets, réseau, HTTPS, CI, Sentry, healthchecks et alertes. |
| DBA | Sauvegarde, restauration, exécution des migrations et contrôles de données. |
| QA lead | Plan de recette, scénarios critiques et rapport de défauts. |
| Produit/Paiements | Accès aux fournisseurs, règles métiers et validation des paiements. |

## Semaine 1 — stabiliser l'environnement et fermer les expositions

### Jours 1–2 : secrets et fournisseurs

- **DevOps / Produit :** créer les entrées de coffre de secrets pour MaxiCash, Flutterwave, LiveKit, Sentry, origins API/realtime et MIMEs autorisés.
- **Mobile lead / DevOps :** récupérer via les canaux fournisseurs les trois artefacts Firebase ; conserver l'exclusion Git existante.
- **Release manager :** obtenir le compte Apple, l'équipe, l'application App Store Connect et les valeurs réelles nécessaires à EAS.
- **Sortie :** tous les contrôles `env`, Firebase, Sentry et EAS du validateur sont au vert sur l'environnement de recette.

### Jours 3–4 : réseau et API

- **DevOps :** publier l'API derrière TLS, mettre en place certificats, reverse proxy, firewall, accès MySQL privé et healthcheck.
- **Backend lead :** contrôler que `NOURU_ALLOWED_ORIGINS` et `NOURU_REALTIME_ORIGIN` ne contiennent que les domaines de release.
- **QA :** tester une origine autorisée et une origine refusée pour les APIs et Socket.IO.
- **Sortie :** HTTP est redirigé/fermé selon l'architecture retenue, API HTTPS fonctionnelle, origine non autorisée refusée.

### Jour 5 : reprise de données et sauvegarde

- **DBA :** sauvegarder la recette, exécuter et contrôler la migration conversationnelle, puis restaurer une sauvegarde sur instance dédiée.
- **Backend lead :** vérifier la création de conversation et l'envoi de message après la contrainte unique.
- **Sortie :** procédure de restauration documentée, index de conversation présent, zéro doublon métier restant.

## Semaine 2 — retirer le DDL runtime

### Jours 6–7 : inventaire et framework de migrations

- **Backend lead / DBA :** inventorier les fichiers signalés par le validateur : auth mobile, live commerce, coupons vendor, admin vendor, push token, profil et live share.
- **Backend lead :** établir une convention `scripts/migrations/NNN-description.php`, un journal d'exécution et un verrou anti-exécution concurrente.
- **Sortie :** ordre d'exécution, impact, backup préalable et rollback de chaque migration approuvés.

### Jours 8–10 : auth et push

- **Backend lead :** déplacer les tables et colonnes de l'auth mobile et des push tokens vers migrations ; remplacer le bootstrap runtime par des contrôles de schéma explicites.
- **QA :** rejouer connexion, OTP téléphone/email, reset mot de passe, session et enregistrement push.
- **Sortie :** aucune mutation de schéma au login ou à l'OTP ; régression auth/push sans blocage.

## Semaine 3 — commerce et opérations

### Jours 11–13 : live, coupons et administration vendeur

- **Backend lead / DBA :** migrer les schémas live commerce, coupons et administration fournisseur ; établir les index nécessaires avant activation.
- **QA :** valider création live, chat/réaction, coupons, opérations boutique et reporting fournisseur avec une base migrée.
- **Sortie :** le scan du validateur ne remonte plus de DDL dans ces endpoints ; tests fonctionnels verts.

### Jours 14–15 : profil et partage live

- **Backend lead :** déplacer les ajustements de profil et de partage live ; supprimer les derniers DDL runtime.
- **DBA :** exécuter l'ensemble des migrations sur une copie réaliste de production et mesurer la durée/verrous.
- **Sortie :** `runtime-ddl-files-to-migrate` passe ; procédure de migration production approuvée.

## Semaine 4 — recette, publication et surveillance

### Jours 16–18 : paiements et sécurité

- **Backend paiements / QA :** exécuter les scénarios MaxiCash et Flutterwave : succès, échec, webhook faux, webhook en double, montant incohérent, reprise.
- **DevOps / sécurité :** analyser les dépendances, corriger les vulnérabilités haute/critique compatibles et documenter les exceptions temporaires.
- **Sortie :** paiements idempotents prouvés ; aucune vulnérabilité haute/critique non traitée sans acceptation écrite.

### Jours 19–21 : builds et test de régression

- **Mobile lead :** générer builds EAS preview puis production Android/iOS avec la configuration réelle.
- **QA mobile :** tester auth, catalogue, panier, livraison, paiement, chat, push, live, profil et suppression de compte sur au moins un Android et un iPhone réels.
- **Sortie :** rapport de recette, aucun défaut P0/P1 bloquant, crash et erreurs réseau enregistrés dans Sentry.

### Jours 22–24 : beta contrôlée

- **Produit / Release manager :** sélectionner un panel beta, publier la build, suivre les taux de crash, paiement, login, push et tickets support.
- **DevOps :** vérifier alertes availability, sauvegardes quotidiennes et délai de restauration.
- **Sortie :** seuils définis et atteints sur une période d'observation de 72 heures.

### Jours 25–27 : corrections beta et Go/No-Go

- **Toutes équipes :** corriger les défauts trouvés en beta, relancer les tests de non-régression et le validateur.
- **Release manager :** organiser revue de Go/No-Go avec les preuves suivantes : validateur vert, Sentry, restauration, paiements, builds, recette et rollback.
- **Sortie :** décision de mise en production signée ; fenêtre de déploiement et communication support prêtes.

### Jours 28–30 : déploiement progressif et hypercare

- **DevOps / Release manager :** déployer progressivement, surveiller les dashboards toutes les 2 heures le premier jour, définir un seuil de rollback.
- **QA / Produit :** traiter les retours, vérifier commandes réelles, notifications et support.
- **Sortie :** 72 heures d'hypercare sans incident critique ; passage vers exploitation normale.

## Les 14 échecs du validateur : propriétaire et mode de résolution

| Catégorie observée | Nature | Propriétaire | Résolution |
|---|---|---|---|
| Variables MaxiCash, Flutterwave, LiveKit, API publique | Configuration externe | DevOps + Produit | Injecter valeurs réelles depuis le coffre de secrets. |
| Fichiers Firebase Android/iOS et clé serveur | Artefacts externes sensibles | Mobile lead + DevOps | Récupérer depuis Firebase, stocker hors Git et fournir à la CI. |
| Placeholders EAS Apple | Configuration externe | Release manager | Renseigner les identifiants App Store Connect réels. |
| Base URL HTTPS | Configuration | DevOps + Mobile lead | Déployer domaine TLS et renseigner `EXPO_PUBLIC_API_BASE_URL`. |
| DDL dans endpoints PHP | Code et base de données | Backend lead + DBA | Extraire vers migrations idempotentes et supprimer le DDL runtime. |
| Sentry DSN | Configuration externe | DevOps | Créer projet Sentry et injecter DSN. |
| MIMEs d'upload | Configuration | Backend lead + DevOps | Définir liste restreinte puis tester les refus. |

> Les fichiers, clés et identifiants externes ne doivent pas être simulés pour rendre le validateur vert. Leur absence doit bloquer la publication jusqu'à ce que le propriétaire du compte les fournisse.

## Checklist Go/No-Go

- [ ] Tous les tickets P0 du backlog sont clos avec preuve.
- [ ] Validateur production sans échec.
- [ ] Migrations appliquées en recette, sauvegarde et restauration validées.
- [ ] Secrets présents hors Git, rotation et accès documentés.
- [ ] Tests paiement/webhook et auth/OTP réussis.
- [ ] Build Android et iOS de production installée et testée.
- [ ] Monitoring, alertes, support et rollback opérationnels.
- [ ] Approbation formelle Release manager, Backend, Mobile, QA et DevOps.
