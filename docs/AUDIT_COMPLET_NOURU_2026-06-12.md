# Audit complet NOURU - 12 juin 2026

## 1. Verdict executif

NOURU possede deja un socle important : application Expo TypeScript stricte, backend PHP/MySQL, authentification multi-methode, profils client/fournisseur, catalogue, panier, commandes, coupons, fidelite, livraison, messagerie, notifications, live commerce, dashboard vendeur, affiliation et Wallet.

L'application n'est cependant pas encore publiable a 100 %. Le niveau de maturite global estime est de **55 %** pour une production commerciale reelle. Cette estimation ne mesure pas le nombre d'ecrans, mais la fermeture complete des parcours, leur securite, leurs tests et leur fonctionnement avec de vrais prestataires.

Etat technique valide pendant cet audit :

- TypeScript strict : OK (`npm run typecheck`).
- Syntaxe des 51 fichiers PHP : OK.
- Syntaxe des scripts Node critiques : OK.
- Migration affiliation/Wallet du 11 juin 2026 : appliquee localement.
- API locale affiliation, token temps reel et Wallet : reponse JSON valide.
- Serveur Expo Web : reponse HTTP 200 obtenue localement.
- Verification `expo install --check` : non terminee a cause d'un acces refuse au cache Expo utilisateur, et non a cause d'une erreur de code detectee.

## 2. Inventaire actuel

- 94 fichiers TypeScript/TSX.
- 30 ecrans principaux detectes.
- 51 endpoints/fichiers PHP dans `api_php`.
- 1 serveur Socket.IO dans `realtime`.
- 3 services PHP LiveKit dans `/livekit`.
- 13 nouvelles tables affiliation, Wallet, coupons et paiements.
- Service Node/Express d'authentification present dans `nouru_/auth-service`.
- TypeScript strict active.

## 3. Fonctionnalites deja presentes

### Authentification

- Connexion e-mail/mot de passe.
- Inscription client et fournisseur.
- Activation du compte par OTP e-mail.
- Connexion OTP e-mail et telephone.
- Reset du mot de passe.
- Google OAuth et preparation Apple/Facebook cote API.
- Access token, refresh token, rotation et revocation.
- Sessions multi-appareils et biometrie via SecureStore.
- Creation de boutique et choix multiple de types de boutique.

### Commerce

- Catalogue, boutique, detail produit, favoris et panier.
- Creation de commande avec prix recalcules cote serveur.
- Coupons publics, live, influenceur et personnalises.
- Decrementation du stock et historique client/fournisseur.
- Intentions de paiement MaxiCash et Flutterwave.
- Webhooks idempotents et verification Flutterwave.
- Commission d'affiliation en attente puis disponible apres livraison.

### Fournisseur

- Produits, commandes, promotions, fidelite, livraison et marketing.
- Abonnes, reseaux sociaux, campagnes, messages automatiques et bannieres.
- Rapports partiellement dynamiques.
- Gestion des affiliés et ambassadeurs.
- Live : creation, produits, variantes, chat, reactions, statistiques et interventions.

### Temps reel et notifications

- Socket.IO pour les statistiques et evenements live.
- Evenements Wallet, commission, paiement et commande signes.
- Token Expo Push, stockage backend et ouverture de deep links simples.
- Polling de secours pour notifications et messagerie.

### Affiliation et Wallet

- Activation gratuite de l'affiliation.
- Code, lien et QR d'affiliation.
- Clics, attributions sur 30 jours et commissions anti-doublon.
- Anti-auto-parrainage acheteur/affilie et proprietaire/affilie.
- Wallet disponible/en attente et historique immuable/idempotent.
- Demandes de retrait M-Pesa, Airtel Money et Orange Money.
- Promotion ou retrogradation d'un affilie en ambassadeur boutique.

## 4. Bloquants critiques P0

### P0.1 Commande, paiement et stock

Le stock et l'utilisation du coupon sont consommes a la creation de la commande, avant confirmation du paiement. Un paiement abandonne ou expire peut donc bloquer du stock et consommer une utilisation de coupon.

Il manque :

- reservation de stock avec date d'expiration ;
- restauration automatique du stock sur paiement refuse, annule ou expire ;
- restauration de l'utilisation coupon ;
- verrouillage SQL atomique (`SELECT ... FOR UPDATE` ou update conditionnel) contre la survente ;
- tache planifiee de nettoyage des commandes non payees ;
- generation reelle de facture PDF ;
- workflow complet retour/remboursement et ajustement Wallet.

### P0.2 Prestataires externes non configures

La configuration locale actuelle indique :

- Google OAuth Android/iOS/Web : vide ;
- Flutterwave secret et webhook hash : vides ;
- LiveKit URL, API key et secret : vides ;
- fichiers Firebase/FCM : absents ;
- identifiants Apple/EAS : valeurs fictives dans `eas.json`.

MaxiCash est configure localement, mais doit encore etre certifie avec des identifiants production, un callback HTTPS public et la signature webhook officielle du prestataire.

### P0.3 Live video non operationnel en production

L'architecture LiveKit existe, mais sans serveur et secrets LiveKit la camera reelle ne peut pas etre diffusee. Expo Go ne contient pas WebRTC natif : un Development Build EAS est obligatoire.

Il reste a valider sur deux appareils physiques :

- vendeur publie camera/micro ;
- client recoit audio/video ;
- demande d'intervention, acceptation et split-screen ;
- reconnexion Wi-Fi/4G ;
- audio-only et baisse automatique de qualite ;
- webhook join/leave/end ;
- enregistrement egress, replay et clips ;
- charge simultanee et moderation.

### P0.4 Donnees fictives encore visibles

Des jeux de donnees statiques restent actifs :

- toutes les donnees du dashboard administrateur ;
- boutiques fictives Paris/Lyon/Marseille dans `StoresScreen` si l'API est vide ;
- statistiques, avis, promotions et produits fictifs dans `BoutiqueScreen` ;
- variantes, avis, produits lies et contenu marketing statiques dans `ProductDetailsScreen` ;
- certaines configurations et bibliotheques de rapports vendeur.

Une API vide doit produire un etat vide professionnel, jamais des donnees commerciales inventees.

### P0.5 Securite avant exposition Internet

- 29 endpoints utilisent encore `Access-Control-Allow-Origin: *`.
- 11 endpoints modifient le schema SQL pendant une requete utilisateur.
- Le service Node possede un secret JWT de developpement par defaut si l'environnement est absent.
- Le formulaire Google local de developpement permet de simuler une identite sur un hote prive ; il doit etre impossible dans tout build preview/production.
- Les uploads chat valident surtout l'extension, sans controle MIME fort, limite explicite par fichier, scan ni stockage hors zone executable.
- Plusieurs erreurs PHP internes peuvent encore remonter en environnement local.
- Le webhook LiveKit doit verifier cryptographiquement la signature LiveKit.
- Les endpoints proteges doivent partager un middleware unique de roles et de validation JWT/session.

## 5. Fonctionnalites partielles P1

### Affiliation

Les liens sont generes, mais l'application ne traite pas encore `ref` lors d'une ouverture. Il manque :

- Universal Links/App Links et routes `/product/:id` et `/boutique/:id` ;
- lecture de l'URL initiale et des URL recues pendant l'execution ;
- appel automatique `track_click` ;
- page Web de redirection si l'application n'est pas installee ;
- attribution anonyme puis fusion apres connexion ;
- dashboard administrateur d'approbation Influenceur NOURU ;
- KYC, seuils configurables et campagnes privees ;
- detection avancee fraude device/IP/empreinte comportementale.

### Wallet et retraits

La demande de retrait debite le solde disponible et reste `pending`, mais aucun paiement sortant n'est execute vers M-Pesa/Airtel/Orange.

Il manque :

- connecteur payout MaxiCash ou operateurs ;
- frais, limites quotidiennes et controle KYC ;
- validation admin et reprise sur erreur ;
- webhook de confirmation de retrait ;
- restitution automatique en cas de refus ;
- revenus fournisseur, cashback et remboursements branches au ledger ;
- rapprochement comptable et export financier.

### Authentification

- Le service Node est optionnel et l'URL est vide : l'application utilise actuellement PHP.
- Le rafraichissement se fait au demarrage, mais `api/http.ts` ne rejoue pas automatiquement une requete ayant recu 401 apres refresh.
- Facebook et Apple ne sont pas exposes dans l'interface active.
- Les vrais Client IDs Google sont absents.
- Les tests de fusion de comptes, rotation concurrente et deconnexion distante manquent.
- La biometrie doit etre validee sur appareils physiques et Development Build.

### Messagerie

La logique principale utilise les `cust_id`, avec `boutique_id` conserve comme contexte commercial. Les bulles sont separees gauche/droite et des separateurs de date sont presents.

Il reste :

- Socket.IO authentifie pour livraison instantanee, presence et typing ;
- accusés envoye/recu/lu ;
- pagination cursor et reprise hors ligne ;
- MIME/poids/duree des medias, miniatures et compression video ;
- suppression pour soi/tous, blocage et signalement ;
- tests anti-doublon et isolation entre boutiques ;
- suppression de l'avatar distant de demonstration encore present dans le code.

### Notifications Push

- Ajouter `extra.eas.projectId` et les credentials Firebase/APNs.
- Stocker plusieurs appareils par utilisateur et envoyer a tous les tokens actifs.
- Nettoyer les tokens Expo invalides.
- Router les deep links dans la navigation interne, pas seulement `Linking.openURL`.
- Gerer badges reels, preferences, horaires silencieux et consentement.
- Tester foreground/background/app fermee sur Android et iOS.

### Profils et KYC

- Le profil client charge de vraies donnees et propose des fallbacks, mais l'API masque certaines erreurs en retournant un profil recuperable vide.
- Le centre KYC reste surtout une representation d'etat ; upload de pieces, revue admin, expiration et audit doivent etre finalises.
- Les appareils connectes et la deconnexion distante doivent etre testes avec les deux backends auth.

### Rapports, configuration et administration

- Les KPI principaux vendeur sont partiellement dynamiques.
- Les rapports PDF/Excel ne sont pas generes reellement.
- Plusieurs boutons de configuration ne sauvegardent rien : champs `defaultValue`, toggles locaux et boutons Connecter sans API.
- Le dashboard admin est une maquette statique complete et doit etre remplace par des endpoints admin securises.

### IA produit

Le pipeline et le service Python existent, mais aucune qualification production n'est presente pour : suppression de fond, score qualite, generation d'affiches/videos, file de travaux, quotas, couts, moderation et reprise apres erreur.

## 6. Architecture et qualite P1/P2

### Navigation

`RootTabs.tsx` gere manuellement de nombreux overlays et etats de navigation. Cette approche fonctionne, mais devient fragile avec les deep links, notifications, retour Android et restauration d'etat. Migrer progressivement vers React Navigation avec stacks imbriquees et routes typees.

### Internationalisation

Seulement **7 fichiers UI sur 43 (16,3 %)** utilisent le systeme i18n. La plupart des ecrans critiques possedent encore du texte francais code en dur. La langue ne peut donc pas changer 100 % de l'application.

### Offline et faible connexion

Il n'existe pas encore de couche complete NetInfo/cache/queue :

- pas de cache normalise avec TTL ;
- pas de file persistante pour favoris, panier, messages et analytics ;
- pas de synchronisation de conflit ;
- pas de politique image/video par qualite reseau ;
- pas de reprise d'upload.

### Base de donnees

Les creations/alterations de tables doivent sortir des endpoints et devenir des migrations versionnees. Ajouter les index verifies par `EXPLAIN` sur commandes, messages, analytics, live, affiliation et Wallet.

### Taille du projet

- `ai_services` pese environ 2,27 Go et contient environnement virtuel/cache modeles.
- `src` pese environ 88 Mo principalement a cause de medias uploades.
- 12 dossiers `.expo-export-*` occupent environ 110 Mo.
- `.easignore` est absent.

Avant EAS, exclure `.venv`, caches IA, exports Expo, logs et uploads serveur. Les medias utilisateurs ne doivent pas etre embarques dans le bundle mobile.

### Tests et CI/CD

Il n'existe pas de suite Jest/Vitest/Playwright/Detox ni de tests PHP automatises. Seul un script manuel auth/refresh est present.

Il manque :

- tests unitaires calcul coupons/commissions/Wallet ;
- tests integration auth, commande, paiement, messages, live ;
- tests webhook et idempotence ;
- tests de concurrence stock/Wallet ;
- tests E2E Android/iOS/Web ;
- CI lint/typecheck/tests/migrations/build ;
- staging et donnees de test anonymisees.

## 7. Roadmap conseillee vers 100 %

### Lot 1 - Integrite commerciale

1. Introduire reservation de stock et expiration des commandes non payees.
2. Restaurer stock, coupon et commission sur echec/annulation.
3. Ajouter facture PDF, retours et remboursements.
4. Ecrire les tests de concurrence et d'idempotence.

Critere de sortie : aucun stock, coupon ou solde incoherent apres paiement reussi, refuse, abandonne, double webhook ou remboursement.

### Lot 2 - Services externes reels

1. Configurer domaine HTTPS API et callbacks publics.
2. Certifier MaxiCash sandbox puis production.
3. Configurer Flutterwave et ses webhooks.
4. Configurer LiveKit Cloud/serveur et Egress.
5. Configurer Google OAuth, Firebase, APNs et EAS.

Critere de sortie : parcours reel reussi sur Android et iPhone physiques.

### Lot 3 - Supprimer toutes les vitrines

1. Remplacer Stores, Boutique, ProductDetails et Admin par donnees API.
2. Afficher skeleton, erreur et etat vide sans fausse donnee.
3. Finaliser sauvegarde Configuration et exports Rapports.

Critere de sortie : aucune donnee metier inventee dans un build production.

### Lot 4 - Affiliation et Wallet complets

1. App Links/Universal Links, tracking `ref` et attribution anonyme.
2. Workflow influenceur admin/KYC.
3. Payout Mobile Money, frais, plafonds et rapprochement.
4. Cashback, remboursements et revenus fournisseur dans le ledger.
5. Tests antifraude et comptables.

### Lot 5 - Temps reel et Live

1. Authentifier tous les events Socket.IO live.
2. Persister chat/reactions/statistiques, ajouter Redis adapter.
3. Tester intervention video et reconnexion.
4. Egress/replay/clips et moderation.
5. Chat marketplace temps reel, lu/recu/typing/presence.

### Lot 6 - Securite et donnees

1. Middleware PHP commun JWT/session/roles/CORS.
2. Signature LiveKit webhook et protection uploads.
3. Migrations versionnees et suppression des DDL runtime.
4. Secrets obligatoires au demarrage, aucun fallback production.
5. Audit OWASP API, logs structures et alertes.

### Lot 7 - UX, langues et faible connexion

1. Passer 100 % des textes UI par i18n.
2. Cache, NetInfo, queue offline et reprise.
3. Optimiser listes, images, videos et memoire Android bas de gamme.
4. Accessibilite, lecteurs d'ecran, tailles de texte et contrastes.

### Lot 8 - Release

1. Creer `.easignore`, nettoyer les artefacts et separer les uploads serveur.
2. Ajouter politique de confidentialite, CGU, suppression de compte et consentements.
3. Configurer EAS credentials, stores et versions.
4. Ajouter CI/CD, staging, monitoring et sauvegardes.
5. Executer une recette complete puis un pilote ferme.

## 8. Definition de "100 % fonctionnel"

NOURU peut etre considere pret lorsque :

- chaque bouton critique declenche une operation serveur verifiee ;
- aucun ecran production n'affiche de mock commercial ;
- les paiements et retraits reels sont certifies ;
- stock, coupons, Wallet et remboursements sont atomiques ;
- le live video fonctionne sur deux appareils physiques ;
- les messages et notifications arrivent en foreground/background ;
- toutes les langues changent toute l'interface ;
- les erreurs sont observables sans exposer de details sensibles ;
- les tests automatises couvrent les parcours financiers et identitaires ;
- Android, iOS et Web passent la recette sur reseau lent ;
- les exigences legales et stores sont remplies.

## 9. Ordre immediat recommande

Commencer par le **Lot 1 - Integrite commerciale**. Il protege l'argent, les stocks et la confiance utilisateur. Ensuite configurer les prestataires du Lot 2, puis supprimer les donnees fictives du Lot 3. Le reste peut etre developpe sans bloquer une premiere beta, mais ces trois lots sont obligatoires avant toute transaction reelle.
