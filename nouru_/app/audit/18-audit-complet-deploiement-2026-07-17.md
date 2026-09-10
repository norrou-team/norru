# Audit complet NOURU - etat de deploiement

Date de l'audit : 17 juillet 2026  
Projet : `C:\xampp\htdocs\00\htdocs\EVANTO\KIMRAH\nouru_\app`  
Auditeur : analyse du code, des scripts et des controles locaux disponibles

## 1. Verdict executif

### Etat actuel

| Indicateur | Resultat |
|---|---:|
| Fonctionnalites metier deja codees | **environ 80 %** |
| Gate automatique de production | **9 controles valides sur 23, soit 39 %** |
| Score global de maturite estime | **61 / 100** |
| Alpha interne locale | Oui, apres liberation d'espace disque |
| Beta fermee | Non, pas encore |
| Beta publique | Non |
| Production stores | Non |

Le score de 61 % ne signifie pas que l'application peut etre publiee a 61 %. Il represente la maturite globale du produit. Le produit est riche et largement implemente, mais les conditions de livraison reelle sont encore insuffisantes : paiements, base de donnees, secrets, push, LiveKit, tests, monitoring et comptes stores ne sont pas tous valides.

### Conclusion en une phrase

NOURU est une **alpha avancee**, proche d'une beta techniquement, mais **pas deployable en public ni en production** a la date de cet audit.

## 2. Preuves verifiees le 17 juillet 2026

| Verification | Resultat | Interpretation |
|---|---|---|
| `npm run typecheck` | OK | Le code TypeScript compile actuellement. |
| Lint PHP sur `api_php` | OK, 66 fichiers | Aucun fichier PHP audite ne contient d'erreur de syntaxe. |
| `npm run check:production` | KO, 14 echecs | La release production est bloquee par la configuration et plusieurs risques backend. |
| `npm audit --omit=dev` | 48 vulnerabilites : 1 critique, 11 hautes, 35 moyennes, 1 basse | Les dependances doivent etre corrigees ou justifiees avant production. |
| E2E produit-panier-paiement | KO | Le disque est plein : les sessions PHP ne peuvent pas etre ecrites, puis le panier retourne `Session requise`. |
| Test garde-fous commerce | KO | La migration commerce est requise avant le test. |
| Test auth refresh | KO | `no_columns_for_tbl_customer`; le test termine aussi avec une erreur Node apres l'echec. |
| Espace disque C: | **0 GB libre** | Blocage immediat de npm, des sessions PHP, des builds et des tests. |
| Lint/CI du depot | Non disponible | Aucun workflow `.github/workflows` ni framework de tests frontend detecte. |
| Git | Aucun commit, nombreux fichiers `A`/`??` | La release n'est pas tracable et le risque de perte ou de secret commite est eleve. |

### Controles de production en echec

Les 14 echecs du validateur sont :

1. `FLW_SECRET_KEY` manquant.
2. `FLW_SECRET_HASH` manquant.
3. `LIVEKIT_WS_URL` manquant.
4. `LIVEKIT_API_KEY` manquant.
5. `LIVEKIT_API_SECRET` manquant.
6. `EXPO_PUBLIC_API_BASE_URL` manquant dans l'environnement runtime verifie.
7. `EXPO_PUBLIC_DEV_API_BASE_URL` manquant dans l'environnement runtime verifie.
8. `google-services.json` absent.
9. `google-services-key.json` absent.
10. `GoogleService-Info.plist` absent.
11. Placeholders Apple presents dans `eas.json`.
12. URL API HTTPS non configuree dans l'environnement verifie.
13. DDL execute ou encore detecte dans 11 endpoints PHP runtime.
14. `SENTRY_DSN` absent.

Les controles deja valides comprennent l'absence de CORS wildcard detecte, le refus du DDL runtime via configuration, l'existence de `health.php`, le script de backup MySQL, `.easignore` et la configuration des MIME d'upload. Cela montre que des protections existent, mais qu'elles ne compensent pas les services externes et les migrations manquants.

## 3. Methode de calcul du score

Le score est un indicateur de pilotage, pas une mesure automatique du nombre de lignes codees.

| Domaine | Score | Poids | Motif principal |
|---|---:|---:|---|
| Fonctionnalites produit | 76 % | 35 % | Auth, catalogue, boutiques, panier, commandes, vendeur, chat, live et IA existent, avec plusieurs parcours partiels. |
| Stabilite frontend | 75 % | 15 % | TypeScript valide, mais gros ecrans, deux configurations API et fallback local/prod a rationaliser. |
| Backend et donnees | 65 % | 15 % | 66 endpoints PHP et migrations presentes, mais DDL runtime et schema local non finalises. |
| Securite | 48 % | 15 % | Bootstrap securite et CORS avances, mais secrets, auth hybride, DDL runtime et dependances vulnerables. |
| QA et automatisation | 28 % | 10 % | Quelques scripts manuels, pas de Jest/Detox/PHPUnit/CI et tests bloques par l'environnement. |
| Release et operations | 39 % | 10 % | 9/23 controles production passent ; credentials, monitoring, domaines et stores manquent. |
| **Score global arrondi** | **61 %** | **100 %** | Maturite globale estimee. |

## 4. Inventaire de l'application

### Stack

- React Native + Expo SDK 54.
- React 19.1 et React Native 0.81.5.
- TypeScript 5.9 avec `tsc --noEmit` fonctionnel.
- PHP 8/MySQL pour l'API principale.
- Socket.IO/Node pour le temps reel.
- LiveKit pour video/audio live.
- Python pour recherche et services IA.
- MaxiCash et Flutterwave prevus pour le paiement.
- EAS configure pour Android et iOS.

### Volumetrie observee dans les audits recents

- Environ 60 fichiers TSX dans `src`.
- Environ 44 fichiers TypeScript dans `src`.
- 66 fichiers/endpoints PHP dans `api_php`.
- 22 ecrans principaux dans `src/screens`.
- 17 scripts de verification ou migration dans `scripts`.
- 4 migrations SQL versionnees dans `api_php/migrations`.

### Surfaces deja presentes

| Surface | Etat | Estimation |
|---|---|---:|
| Auth email, inscription, sessions, JWT/refresh | Present mais hybride | 70 % |
| OTP email/SMS | Endpoints et tables presents, service reel non prouve | 70 % |
| OAuth Google/Facebook/Apple | Structure partielle, credentials absents | 45 % |
| Boutiques et catalogue | Parcours live, pagination, filtres et tri serveur ; E2E de release restant | 100 % |
| Produits, variantes et upload | Publication/edition live, variantes et erreurs d'upload durcies ; E2E restant | 80 % |
| Recherche classique | Recherche serveur, pagination, suggestions, categories et tri | 90 % |
| Recherche IA/image | Texte/image/similarite et mode degrade testes localement ; exploitation production restante | 75 % |
| Panier | UI et API riches, E2E non valide | 68 % |
| Commandes et stock | Transactions et verrous presents, parcours paiement a corriger | 60 % |
| Paiement MaxiCash | Code et webhook presents, sandbox/prod non valides | 65 % |
| Paiement Flutterwave | Code present, secrets manquants | 30 % |
| Livraison et retrait boutique | Zones, pickup et migrations partielles | 65 % |
| Factures, retours et remboursements | Base presente, parcours complet non prouve | 55 % |
| Chat et messagerie | API, UI et Socket.IO presents, presence/dedoublonnage a consolider | 62 % |
| Notifications in-app | Surface presente, donnees et badges a verifier | 60 % |
| Push Android/iOS | Token et endpoint presents, Firebase/APNs absents | 35 % |
| Live commerce | API et composants presents, LiveKit non configure | 55 % |
| Dashboard vendeur | Large couverture, plusieurs rapports a valider | 72 % |
| Dashboard admin | Ecran present, donnees mockees ou incompletes signalees | 40 % |
| Fidelite, coupons, affiliation | Bases metier presentes, tests comptables manquants | 60 % |
| Internationalisation | Contextes et traductions presents, textes en dur restants | 45 % |
| Offline/low-data | Cache et queue partiels | 38 % |
| IA recommandations | Moteur PHP et scripts Python presents, monitoring absent | 55 % |

## 5. Blocages critiques avant beta

### P0 - Bloquants immediats

1. **Disque systeme plein.** Liberer de l'espace avant toute installation, migration, test E2E ou build. Tant que C: a 0 GB libre, les erreurs de session et les resultats de tests ne sont pas fiables.
2. **Secret OpenAI expose dans le modele d'environnement.** Le fichier `.env.example` a ete assaini dans cette mise a jour, mais toute cle qui a ete active doit etre revoquee et remplacee dans le fournisseur. Ne jamais mettre une cle reelle dans un fichier exemple ou dans Git.
3. **Environnement production incomplet.** Fournir les URLs HTTPS, les secrets paiement, LiveKit, SMTP, Sentry et les allowlists reelles.
4. **Schema MySQL non finalise.** Appliquer les migrations sur une base de preproduction restauree, puis supprimer le DDL des 11 endpoints signales.
5. **Auth/schema a corriger.** Le test renvoie `no_columns_for_tbl_customer`; verifier la migration, les colonnes attendues et la compatibilite avec `api_mobile_auth.php`.
6. **Checkout non certifie.** Rejouer le parcours produit -> panier -> livraison -> commande -> paiement -> webhook et corriger tout retour sans `payment_id` ou sans session.
7. **Paiement reel non certifie.** Tester succes, echec, montant falsifie, signature invalide, webhook repete, timeout, annulation, remboursement et idempotence.
8. **Push mobile absent.** Ajouter Firebase Android, APNs/iOS et tester sur appareils physiques.
9. **LiveKit absent.** Configurer le serveur ou LiveKit Cloud et valider un dev build EAS ; Expo Go ne valide pas le WebRTC natif.
10. **Vulnerabilites npm.** Traiter la vulnerabilite critique `shell-quote`, les hautes et les dependances transitives avant la release.

### P1 - Obligatoire avant production durable

- Ajouter une CI qui lance typecheck, lint PHP, migrations de verification, tests API et audit dependances.
- Ajouter Sentry ou un monitoring equivalent pour mobile, PHP et Node.
- Verifier backup et restauration MySQL, pas seulement la presence du script.
- Remplacer les URLs LAN, chemins Windows et medias de demonstration par des chemins publics portables.
- Finaliser les traductions francais, anglais, lingala et swahili sur les parcours critiques.
- Completer retours, remboursements, facture, suppression de compte, confidentialite et CGU.
- Reduire les ecrans monolithiques et centraliser la configuration API.

## 6. Plan complet pour finaliser

### Phase 0 - Assainir la machine et le depot

Objectif : obtenir un environnement de travail reproductible.

- Liberer au moins 15 a 20 GB sur C:.
- Conserver une sauvegarde de `.env` hors Git avant nettoyage ; ne pas l'inclure dans les artefacts.
- Revoquer la cle OpenAI exposee dans l'ancien exemple et toute autre cle qui aurait ete partagee.
- Verifier `.gitignore`, puis creer un premier commit propre seulement apres revue des fichiers sensibles.
- Nettoyer les exports Expo, logs et artefacts de test inutiles apres verification de leur valeur.
- Reinstaller les dependances avec `npm ci` lorsque le disque est disponible.

**Gate de sortie :** au moins 15 GB libres, `npm ci` termine, aucun secret detecte dans les fichiers suivis, depot initialisable avec une histoire de commits.

### Phase 1 - Stabiliser les environnements

Objectif : separer local, preproduction et production.

- Creer un domaine API HTTPS et un domaine realtime HTTPS/WSS.
- Remplir les variables de production hors depot : `EXPO_PUBLIC_API_BASE_URL`, `EXPO_PUBLIC_DEV_API_BASE_URL`, `FLW_*`, `LIVEKIT_*`, `SENTRY_DSN`, SMTP, JWT et secrets realtime.
- Configurer `NOURU_ALLOWED_ORIGINS` et `NOURU_REALTIME_ORIGIN` avec les origines exactes, jamais `*`.
- Configurer les secrets dans l'hebergeur, EAS ou un secret manager ; ne pas les embarquer dans l'application mobile.
- Tester `health.php`, connexion MySQL, upload, mail, realtime et HTTPS depuis un environnement externe.

**Gate de sortie :** `php scripts/validate-production-stack.php` ne signale plus de variable, URL ou monitoring manquant, hors fichiers secrets encore a deposer dans l'environnement de build.

### Phase 2 - Finaliser la base de donnees

Objectif : rendre le schema deterministe et reproductible.

- Faire un backup MySQL et tester sa restauration sur une base de preproduction.
- Appliquer les migrations commerce, conversation, legal/refunds, store pickup et smart home presentes dans `scripts` et `api_php/migrations`.
- Corriger le schema `tbl_customer` attendu par l'auth et relancer le test d'inscription/refresh.
- Extraire le DDL restant de `api_mobile_auth.php`, `api_live_commerce.php`, `api_vendor_coupon_mobile.php`, `api_vendor_admin_mobile.php`, `api_save_push_token.php`, `ajax_get_profile.php`, `ajax_update_profile.php`, `ajax_live_share.php` et les fichiers signales par le validateur.
- Ajouter une table ou un mecanisme `schema_migrations` et rendre chaque migration idempotente.
- Interdire toute modification de schema depuis une requete utilisateur en production.

**Gate de sortie :** le scan `runtime-ddl-files-to-migrate` retourne zero fichier et les tests PHP de garde-fous passent sur une base restauree.

### Phase 3 - Verrouiller le commerce et les paiements

Objectif : ne pas exposer de vrais clients avant la fiabilite financiere.

- Corriger et tester la reponse creation de commande, notamment `payment_id`, devise, montant, livraison et statut.
- Tester la reservation atomique du stock avec deux commandes concurrentes.
- Tester coupons, points, commissions et retours lors d'un paiement echoue ou annule.
- Configurer MaxiCash sandbox puis production avec webhook signe.
- Configurer Flutterwave et verifier la signature serveur, le montant serveur et l'idempotence webhook.
- Ajouter les tests de remboursement et de reprise apres perte reseau.
- Verifier facture, historique commande et notifications de statut.

**Gate de sortie :** le parcours E2E produit-panier-paiement passe plusieurs fois, aucun montant client ne fait autorite, aucun webhook repete ne double une commande et aucune commande ne passe sans confirmation serveur.

### Phase 4 - Finaliser mobile, push et live

Objectif : valider les fonctions natives sur de vrais appareils.

- Fournir `google-services.json`, `google-services-key.json` et `GoogleService-Info.plist` via le circuit de secrets approprie.
- Remplacer les placeholders Apple dans `eas.json` et configurer les credentials Google Play/App Store Connect.
- Generer un dev build EAS, puis une build preview Android et iOS.
- Tester inscription, OTP, biometrie, camera, galerie, localisation, upload, push et retour reseau sur appareils physiques.
- Configurer LiveKit, WSS, cles serveur et tokens temporaires ; ne jamais exposer la cle secrete dans le bundle.
- Tester hote, spectateur, chat, reaction, produit lie, perte reseau et fin de live sur au moins deux appareils.

**Gate de sortie :** AAB Android signe, archive iOS signee, push recu sur Android/iOS et live video valide hors Expo Go.

### Phase 5 - QA, securite et exploitation

Objectif : transformer les validations manuelles en controles reproductibles.

- Ajouter tests unitaires pour auth, prix, devise, coupons et calcul livraison.
- Ajouter tests integration pour auth, panier, commande, paiement, webhook, push token et permissions vendor/admin.
- Ajouter E2E device pour inscription, achat, paiement, retrait, suppression de compte et live.
- Ajouter une CI avec typecheck, lint PHP, migrations sur base temporaire, tests et `npm audit`.
- Corriger ou documenter toutes les vulnerabilites npm ; aucune critique ne doit rester ouverte.
- Configurer Sentry, logs structures, alertes paiement/realtime et health checks.
- Tester sauvegarde, restauration et rollback d'une migration.
- Faire une revue OWASP : auth, roles, uploads, rate limiting, CORS, erreurs, JWT, SecureStore et logs sensibles.

**Gate de sortie :** CI verte, aucune vulnerabilite critique, restauration prouvee, alertes recues et aucun defaut P0 ouvert.

### Phase 6 - Beta fermee puis production

Objectif : observer le produit avec des utilisateurs reels sans prendre de risque financier inutile.

- Distribuer une build preview a 10 a 30 utilisateurs internes ou beta-testeurs.
- Suivre erreurs, crash-free sessions, paiements reussis, webhooks, abandons panier, temps API, push et incidents live.
- Corriger les defauts P0/P1 et refaire une repetition de release complete.
- Verifier politique de confidentialite, CGU, consentements, suppression de compte, permissions et captures stores.
- Soumettre d'abord aux tracks internes Google Play et App Store Connect.
- Faire un Go/No-Go signe avec backup, rollback, monitoring, support et responsable incident.

**Gate de production :** tous les P0 fermes, validateur production vert, parcours critiques valides sur appareils, paiements et webhooks prouves, stores acceptes en interne et rollback documente.

## 7. Checklist finale de livraison

### Machine et depot

- [ ] 15 GB ou plus libres sur le disque de build.
- [ ] `npm ci` termine sans erreur.
- [ ] Aucun secret dans Git, logs, exports ou templates.
- [ ] Premier commit et tags de release crees.
- [ ] Artefacts de test exclus du bundle final.

### Backend et donnees

- [ ] Domaine API HTTPS actif.
- [ ] `health.php` et connexion MySQL verifies depuis l'exterieur.
- [ ] Toutes les migrations appliquees et restaurees sur preproduction.
- [ ] Zero DDL runtime dans les endpoints.
- [ ] Backup et restauration testes.
- [ ] CORS, roles, rate limiting et uploads verifies.

### Commerce

- [ ] Catalogue -> panier -> livraison -> commande passe.
- [ ] Stock concurrent protege.
- [ ] MaxiCash sandbox puis production valide.
- [ ] Flutterwave valide ou retire explicitement du perimetre.
- [ ] Webhooks signes et idempotents.
- [ ] Echecs, annulations et remboursements reversent stock, coupon, points et commission.
- [ ] Facture et historique commande disponibles.

### Mobile

- [ ] Build development EAS cree.
- [ ] Build preview Android AAB/APK cree.
- [ ] Build preview iOS cree.
- [ ] Firebase/APNs testes sur appareils physiques.
- [ ] LiveKit teste sur deux appareils hors Expo Go.
- [ ] Permissions et deep links verifies.

### Qualite et conformite

- [ ] TypeScript vert.
- [ ] Lint PHP vert.
- [ ] Tests API et E2E verts.
- [ ] `npm audit --omit=dev` sans critique.
- [ ] Sentry et alertes operationnels.
- [ ] Politique de confidentialite, CGU et suppression de compte publiees.
- [ ] Captures, description et fiches stores pretes.

## 8. Estimation de charge

Hypothese : un developpeur full-stack senior, un QA, acces rapide aux comptes externes et deux appareils physiques.

| Cible | Estimation a partir du 17 juillet 2026 |
|---|---:|
| Debloquer la machine et obtenir une base testable | 0,5 a 1 jour |
| Beta fermee techniquement distribuable | 25 a 35 jours ouvrables |
| Production stores et backend exploitable | 45 a 65 jours ouvrables |

Ces estimations ne comprennent pas les delais d'ouverture de comptes, validation Apple/Google, obtention des credentials paiement, configuration LiveKit ou interventions de l'hebergeur. Sans ces acces, le code peut avancer mais la release reste bloquee.

## 9. Decision actuelle

**Decision : NO-GO pour beta publique et production.**

**Decision : GO conditionnel pour alpha interne**, uniquement apres liberation d'espace disque, verification de la base et utilisation de donnees/paiements de test.

La prochaine sequence recommandee est :

1. Liberer C: et sauvegarder l'environnement.
2. Revoquer la cle exposee et remplir les secrets via un gestionnaire externe.
3. Corriger le schema `tbl_customer` et appliquer les migrations.
4. Rejouer les tests commerce et auth.
5. Configurer HTTPS, paiement, Sentry, Firebase/APNs et LiveKit.
6. Produire les builds EAS et lancer la beta fermee.

## 10. Mise a jour du 18 juillet 2026

Les quatre surfaces prioritaires ont ete reprises sur leur chemin de donnees
reel :

- **Boutiques et catalogue** : pagination serveur, categorie, recherche, tri,
	offres flash et nouveautes sont transmis a `api_boutique_detail.php` ; les
	medias et devises proviennent du produit live.
- **Produits, variantes et upload** : les relations de variantes obsoletes sont
	supprimees lors d'une mise a jour, l'edition restaure les valeurs live et un
	echec d'upload bloque la publication.
- **Recherche classique** : pagination, suggestions, categorie et tri sont
	calcules par `api_smart_search.php`, puis consommes par l'ecran de resultats.
	La soumission depuis l'accueil ouvre maintenant cet ecran serveur, au lieu
	de rester sur une liste locale tronquee.
- **Recherche IA/image** : FastAPI, l'index d'embeddings et les proxys PHP ont
	ete testes localement. Une panne IA renvoie maintenant `503` avec
	`success:false` et `degraded:true`; aucun catalogue local n'est presente
	comme resultat IA. Le proxy image envoie une URL publique de l'upload
	temporaire lorsque l'environnement HTTP le permet.

Validations fonctionnelles realisees localement : healthcheck FastAPI `200`,
recherche texte FastAPI et proxy PHP `200`, recherche image via multipart PHP
`200` avec nettoyage du fichier temporaire, et reponse degradee texte/image
`503` lorsque FastAPI est arrete. La recherche classique repond `200` avec
`total_results`, page et tri serveur. Les fichiers TS/PHP modifies ne
signalent aucune erreur dans l'analyseur VS Code ; le dernier `npm run
typecheck` a toutefois retourne le code `1` sans diagnostic exploitable dans
le terminal actuel et doit etre rejoue dans un terminal propre avant la gate.

Cette progression ne leve pas le NO-GO de production. Les secrets paiement,
LiveKit, push, Sentry, les credentials stores, les migrations MySQL, l'espace
disque et les tests E2E restent des preconditions externes a fournir et a
valider sur preproduction.
