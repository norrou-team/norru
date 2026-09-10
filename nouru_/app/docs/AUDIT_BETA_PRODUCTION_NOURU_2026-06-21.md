# Audit complet NOURU - Beta vers production

Date d'audit : 21 juin 2026
Projet audite : `C:\xampp\htdocs\00\htdocs\EVANTO\KIMRAH\nouru_\app`

## 1. Verdict executif

NOURU possede deja une base produit ambitieuse et avancee. Le projet n'est plus au stade prototype simple : il couvre deja l'authentification, les profils, les boutiques, le catalogue, le panier, les commandes, la livraison, les coupons, la fidelite, le Wallet, l'affiliation, la messagerie, les notifications, le live commerce, l'IA de recherche et un dashboard fournisseur.

En revanche, l'application n'est pas encore prete a etre consideree "100 %" pour une beta de production ouverte au public.

Niveau de maturite estime au 21 juin 2026 :

- `65 %` pour une beta technique fermee avec utilisateurs pilotes.
- `45 %` pour une beta commerciale avec vrai paiement, vrai live video et vrai support client.
- `25 %` pour une production publique stable a grande echelle.

Le point cle n'est pas le nombre d'ecrans, mais la fermeture complete des parcours critiques :

- auth ;
- commande ;
- paiement ;
- stock ;
- livraison ;
- live ;
- push ;
- support ;
- logs ;
- securite ;
- tests ;
- deploiement.

## 2. Contenu reellement verifie pendant cet audit

Verifications executees :

- `npm.cmd run typecheck` : OK.
- `npm.cmd run test:smart-home` : KO car la base locale n'etait pas joignable au moment du test.
- `php -l` sur les APIs critiques : OK pour `api_mobile_auth.php`, `api_mobile_orders.php`, `api_live_commerce.php`, `api_affiliate_wallet.php`, `api_payment_gateway.php`.
- analyse structurelle du projet mobile, des APIs PHP, du service IA Python, du temps reel et des fichiers de build.

Conclusion immediate :

- le code TypeScript compile ;
- plusieurs APIs critiques sont syntaxiquement saines ;
- mais l'environnement local n'est pas encore suffisamment stable pour faire tourner la validation metier de facon fiable a chaque fois.

## 3. Inventaire du projet

Inventaire actuel detecte :

- `97` fichiers TypeScript/TSX.
- `29` ecrans dans `src/screens`.
- `55` fichiers/endpoints PHP dans `api_php`.
- service IA Python dans `ai_services`.
- serveur Socket.IO dans `realtime`.
- service auth Node present dans `..\auth-service`.
- Expo + EAS configures.
- Android natif present.

Ecrans principaux detectes :

- `AuthScreenVisual`
- `HomeScreen`
- `OngleHomeLanding`
- `BoutiqueScreen`
- `ProductDetailsScreen`
- `CartScreen`
- `ProfileScreen`
- `ConversationsScreen`
- `NotificationsScreen`
- `LiveScreen`
- `VendorLiveScreen`
- `DashboardScreen`
- `PublishProductScreen`
- `StoresScreen`

APIs metier majeures detectees :

- auth : `api_mobile_auth.php`
- home intelligente : `api_home_mobile.php`
- recherche : `api_smart_search.php`, `api_visual_search.php`
- boutique : `api_boutiques_mobile.php`, `api_boutique_detail.php`
- commandes : `api_mobile_orders.php`
- paiement : `api_payment_gateway.php`
- live : `api_live_commerce.php`
- messagerie : `api_conversations_list.php`, `api_chat_thread.php`, `api_chat_send_unified.php`
- marketing fournisseur : `api_vendor_marketing_mobile.php`
- coupons : `api_vendor_coupon_mobile.php`
- fidelite : `api_vendor_loyalty_mobile.php`
- livraison : `api_vendor_delivery_mobile.php`
- affiliation / wallet : `api_affiliate_wallet.php`

## 4. Ce qui est deja bien avance

### Application mobile

- structure Expo moderne ;
- TypeScript strict actif ;
- navigation fonctionnelle ;
- design premium sur plusieurs surfaces ;
- page d'accueil intelligente branchee ;
- moteur de recommandation hybride deja implemente ;
- recherche intelligente et recherche visuelle deja presentes ;
- live client et live vendeur deja presents ;
- dashboard fournisseur deja vaste.

### Backend commerce

- APIs PHP nombreuses et specialisees ;
- base de code deja riche en logique metier ;
- architecture commerce finance deja amorcee ;
- endpoints dedies pour commandes, paiement, coupons, fidelite, wallet, live et chat ;
- pipeline analytics/recommandation deja en place.

### Authentification

- e-mail / mot de passe ;
- OTP ;
- activation de compte ;
- biometrie prevue ;
- service auth Node present pour migration progressive ;
- session mobile deja integree.

### Recommandation et IA

- home personnalisee par session/utilisateur ;
- profil d'interet ;
- tracking d'evenements ;
- recherche semantique locale ;
- worker Python pour similarites/tendances.

## 5. Risques majeurs qui empechent le 100 %

### P0 - Bloquants absolus beta commerciale

#### 5.1 Environnement local et repetition des tests

Le test `test:smart-home` a echoue a cause d'une connexion base refusee. Cela signifie que l'environnement n'est pas encore assez robuste pour permettre des validations continues sans intervention manuelle.

Impact :

- impossibilite de fiabiliser les recettes ;
- risque de faux positifs "ca marche chez moi" ;
- pertes de temps avant chaque verification.

Ce qu'il faut faire :

- standardiser le demarrage local Apache/MySQL/Node/Expo ;
- documenter un bootstrap unique ;
- verifier automatiquement la disponibilite de la base et des APIs avant lancement mobile.

#### 5.2 Paiement, stock et commande

C'est le coeur du risque produit.

Avant toute beta commerciale, il faut garantir :

- reservation de stock ;
- expiration des commandes non payees ;
- restauration de stock si paiement echoue ;
- restauration d'utilisation coupon ;
- idempotence webhook ;
- prevention de la survente en concurrence.

Sans cela, vous risquez :

- stock faux ;
- commandes incoherentes ;
- clients factures avec panier invalide ;
- perte de confiance immediate.

#### 5.3 Live reel

Le live existe au niveau UX et architecture, mais une beta publique exige :

- vrai serveur LiveKit ;
- vraies credentials ;
- tests sur deux vrais telephones ;
- verification camera/micro vendeur ;
- reception client ;
- intervention video client ;
- reconnexion reseau faible ;
- moderation.

Tant que cela n'est pas valide sur appareils physiques, le live ne doit pas etre considere "production-ready".

#### 5.4 Prestataires externes de production

Dans la configuration actuelle :

- les fichiers Google/Firebase de store ne sont pas presents ;
- `google-services-key.json` est absent ;
- `GoogleService-Info.plist` est absent ;
- EAS submit iOS contient encore des placeholders ;
- les secrets reellement necessaires pour OAuth, push, paiement et live ne sont pas tous verifies en mode production.

Conclusion :

la chaine de publication store n'est pas encore fermee.

#### 5.5 Donnees statiques encore visibles

Des traces de contenu mock ou statique existent encore dans le code actif ou semi-actif :

- `HomeScreen.tsx`
- `StoresScreen.tsx`
- `DashboardScreen.tsx`
- `ConfigScreen.tsx`
- `OngleHomeLanding.tsx`

Exemples detectes :

- boutiques Paris/Lyon/Marseille ;
- notifications mock ;
- descriptions mock ;
- sessions de config fictives ;
- labels de demo.

Une beta propre ne doit jamais afficher des donnees inventees si l'API est vide.

### P1 - Risques eleves mais non bloquants au premier pilote ferme

#### 5.6 Internationalisation inachevee

Mesure constatee :

- `41` fichiers UI inspectes ;
- `6` utilisent `useI18n` ;
- couverture approx. `14,6 %`.

Impact :

- l'app ne peut pas changer 100 % de langue ;
- incoherence UX ;
- impossibilite de vendre l'app comme multilingue reelle.

#### 5.7 Navigation et dette structurelle

`RootTabs.tsx` gere encore beaucoup de logique applicative en local state :

- overlays ;
- conversations ;
- notifications ;
- produit selectionne ;
- live vendeur/client ;
- retours conditionnels.

Ca fonctionne, mais augmente le risque de regressions sur :

- deep links ;
- restoration d'etat ;
- push routing ;
- retour Android ;
- navigation future.

#### 5.8 Messagerie

Le systeme est deja riche, mais pour une vraie beta il faut encore verrouiller :

- pas de doublons de conversation ;
- accusés envoye/recu/lu ;
- presence stable ;
- envoi medias fiable ;
- previsualisation image/video ;
- archivage robuste ;
- tests client <-> fournisseur dans tous les cas.

#### 5.9 Notifications push

Il reste a finaliser :

- credentials Firebase/APNs ;
- badges reels ;
- deep linking interne complet ;
- gestion app fermee / background ;
- nettoyage tokens invalides.

#### 5.10 Wallet, affiliation et retraits

La logique avance, mais une beta publique exige encore :

- vrai payout Mobile Money ;
- rapprochement ;
- historique complet ;
- regles KYC ;
- verification fraude ;
- traitement des annulations/remboursements.

### P2 - Dette technique avant production large

#### 5.11 Tests automatises insuffisants

Aujourd'hui :

- typecheck : oui ;
- quelques scripts metiers : oui ;
- suite unifiee CI : non ;
- tests E2E mobile : non ;
- tests regression complets paiement/live/messaging : non.

#### 5.12 Securite

Points de vigilance a traiter avant exposition publique large :

- CORS permissif sur plusieurs endpoints ;
- remontes `server_error` encore visibles ;
- secrets locaux a proteger ;
- uploads a durcir ;
- middleware commun auth/roles a unifier ;
- audit OWASP API a faire.

#### 5.13 Assets et hygiene build

Le projet contient encore :

- dossiers d'exports Expo de verification ;
- logs ;
- artefacts temporaires ;
- medias locaux qui ne doivent pas tous voyager dans le cycle de build.

Il faut nettoyer l'hygiene de release pour :

- alleger le depot ;
- accelerer les builds ;
- eviter les fuites de donnees ou de fichiers inutiles.

## 6. Etat par domaine

### Auth

Etat : `avance mais non finalise production`

Fait :

- login/signup/activation ;
- OTP ;
- base biometrie ;
- service Node d'auth disponible.

Manque :

- Google/Facebook/Apple reellement certifies ;
- refresh transparent sur toutes les requetes protegees ;
- tests multi-appareils ;
- durcissement complet store-ready.

### Commerce

Etat : `fonctionnel partiel`

Fait :

- catalogue ;
- details produit ;
- panier ;
- commandes ;
- coupons ;
- dashboard.

Manque :

- verrouillage stock/paiement ;
- facture ;
- retours/remboursements ;
- calcul livraison irreprochable de bout en bout.

### Live commerce

Etat : `UX avancee, media reel encore a certifier`

Fait :

- creation live ;
- produits lies ;
- chat/reactions/statistiques ;
- ecrans client/vendeur.

Manque :

- validation LiveKit complete ;
- dev build obligatoire ;
- test reseau faible ;
- replay/clips ;
- moderation avancee.

### Messaging

Etat : `base solide, fiabilisation necessaire`

Fait :

- liste conversations ;
- threads ;
- envoi unifie ;
- separation client/fournisseur.

Manque :

- stabilite totale ;
- statuts lus ;
- gestion hors ligne ;
- pieces jointes totalement robustes.

### Home intelligente / IA

Etat : `bon niveau technique`

Fait :

- home personnalisee ;
- profil d'interet ;
- tracking ;
- tendances ;
- recherche intelligente ;
- similarites Python.

Manque :

- exploitation plus large dans toute l'app ;
- tests de qualite et pertinence ;
- staging de charge ;
- cache distribue production.

### Profil / compte

Etat : `riche mais heterogene`

Fait :

- profil client ;
- profil fournisseur ;
- edition ;
- badges / rappels / biometrie.

Manque :

- stabilite totale API profil ;
- KYC reel ;
- centre securite complet ;
- appareils connectes totalement verifies.

## 7. Priorite absolue : ordre recommande jusqu'a la beta

Ordre conseille, sans sauter d'etape :

### Etape 1 - Stabiliser l'environnement de developpement

Objectif :

- rendre chaque demarrage reproductible.

Actions :

- verifier MySQL, Apache, Node, Expo, Python ;
- ajouter un script de preflight ;
- documenter clairement l'ordre de lancement ;
- verifier l'URL API locale et le fallback LAN ;
- confirmer les variables `.env` par environnement.

Sortie attendue :

- tout membre peut lancer l'app et les APIs sans bricolage.

### Etape 2 - Fermer le tunnel commande/paiement/stock

Objectif :

- rendre l'argent et le stock fiables.

Actions :

- reservation stock ;
- expiration panier/commande non payee ;
- restoration stock/coupon ;
- facture ;
- annulation ;
- remboursement ;
- webhooks idempotents ;
- tests de concurrence.

Sortie attendue :

- aucun cas de stock ou paiement incoherent.

### Etape 3 - Brancher les prestataires reels

Objectif :

- remplacer les placeholders par une chaine beta reelle.

Actions :

- LiveKit prod/sandbox ;
- Firebase/APNs ;
- Google OAuth ;
- Flutterwave ;
- MaxiCash ;
- EAS credentials ;
- Apple IDs ;
- service account Android.

Sortie attendue :

- build preview installable et tests reels sur appareils.

### Etape 4 - Supprimer toutes les vitrines et mocks

Objectif :

- aucune donnee inventee dans l'app.

Actions :

- remplacer toutes les listes statiques ;
- afficher etats vides propres ;
- retirer demos locales non necessaires ;
- nettoyer les placeholders trompeurs.

Sortie attendue :

- l'app montre seulement la verite du backend.

### Etape 5 - Fiabiliser messagerie, notifications et profils

Objectif :

- experience sociale et support stable.

Actions :

- accusés lu/recu ;
- push deep links ;
- medias messages ;
- presence stable ;
- profil/KYC ;
- appareils connectes ;
- biometrie reelle.

Sortie attendue :

- communication fiable client/fournisseur.

### Etape 6 - Finaliser le live reel

Objectif :

- faire du live un vrai moteur commercial.

Actions :

- tests vendeur/client sur vrais appareils ;
- intervention video ;
- moderation ;
- reconnexion ;
- replay ;
- performance reseau faible.

Sortie attendue :

- scenario live complet valide sans crash ni trou UX majeur.

### Etape 7 - Couvrir les tests et la CI

Objectif :

- ne plus dependre uniquement de tests manuels.

Actions :

- tests unitaires ;
- tests API ;
- tests integration ;
- tests E2E critiques ;
- pipeline CI ;
- verification build preview automatique.

Sortie attendue :

- chaque release est verifiee automatiquement.

### Etape 8 - Internationalisation et resilience faible connexion

Objectif :

- rendre l'app exploitable reellement sur le marche cible.

Actions :

- i18n 100 % ;
- gestion offline/light cache ;
- queue actions critiques ;
- adaptation reseau lent ;
- optimisation memoire Android faible puissance.

Sortie attendue :

- experience RDC/Afrique beaucoup plus fiable.

### Etape 9 - Hygiene de release et legal

Objectif :

- rendre la publication possible sans blocage legal/store.

Actions :

- politique de confidentialite ;
- CGU ;
- suppression compte ;
- consentement cookies/marketing si web ;
- icones/splash definitifs ;
- `.easignore` ;
- nettoyage logs/artefacts ;
- numerotation versions.

Sortie attendue :

- dossier beta publiable propre.

### Etape 10 - Beta fermee puis beta elargie

Objectif :

- apprendre sans casser la confiance.

Actions :

- groupe pilote interne ;
- 10 a 30 testeurs reels ;
- support incident ;
- monitoring ;
- hotfix rapide ;
- mesure crash, commande, live, auth, push.

Sortie attendue :

- go/no-go documente avant ouverture plus large.

## 8. Plan detaille jusqu'au deploiement beta

### Phase A - Pre-beta technique

Ordre :

1. remettre l'environnement local en etat ;
2. figer les variables d'env par environnement ;
3. brancher la base locale et staging ;
4. verifier tous les endpoints critiques ;
5. lancer typecheck + tests metiers + build preview.

Livrables :

- doc de lancement local ;
- staging API ;
- checklist d'environnement ;
- script preflight.

### Phase B - Beta metier fermee

Ordre :

1. tunnel commande ;
2. paiement sandbox ;
3. stock ;
4. coupons ;
5. livraison ;
6. facture ;
7. wallet sandbox.

Livrables :

- tableau de cas de test ;
- resultats de bout en bout ;
- correction de tous les P0 commerce.

### Phase C - Beta sociale fermee

Ordre :

1. messagerie ;
2. notifications push ;
3. abonnements boutique ;
4. profils ;
5. live ;
6. moderation.

Livrables :

- tests client/fournisseur ;
- tests mobile reel Android/iOS ;
- verification reseau faible.

### Phase D - Beta release candidate

Ordre :

1. suppression des mocks ;
2. i18n minimum des ecrans critiques ;
3. hardening securite ;
4. monitoring ;
5. logs ;
6. backup ;
7. release notes ;
8. build EAS preview.

Livrables :

- APK preview ;
- build iOS TestFlight ;
- checklist legal/store.

### Phase E - Beta production

Ordre :

1. deploiement backend HTTPS ;
2. activation webhooks reels ;
3. generation credentials stores ;
4. publication groupe test interne ;
5. suivi incidents ;
6. corrections ;
7. ouverture beta elargie.

Livrables :

- backend beta ;
- mobile beta ;
- dashboard monitoring ;
- runbook incident.

## 9. Checklist complete avant deploiement beta

### Technique

- MySQL joignable.
- Apache/Nginx stable.
- Node realtime stable.
- service IA demarrable.
- typecheck OK.
- endpoints critiques lint OK.
- build Expo preview OK.
- Android device test OK.
- iPhone test OK.

### Metier

- creation compte client OK.
- creation compte fournisseur OK.
- activation e-mail OK.
- creation boutique OK.
- publication produit OK.
- panier OK.
- commande OK.
- coupon OK.
- paiement sandbox OK.
- stock post-paiement OK.
- historique commande OK.

### Social

- follow boutique OK.
- message client -> fournisseur OK.
- message fournisseur -> client OK.
- notification push OK.
- live vendeur OK.
- live client OK.
- intervention live OK.

### Securite

- secrets hors code public.
- CORS resserre.
- roles verifies.
- uploads controles.
- webhooks signes.
- logs d'erreur internes non exposes.

### Release

- icone OK.
- splash OK.
- bundle id/package OK.
- EAS credentials OK.
- Firebase/APNs OK.
- politique confidentialite OK.
- CGU OK.
- support contact OK.

## 10. Ce qui manque encore pour atteindre 100 %

Pour dire que l'app est "100 %", il faudra que ces points soient vrais en meme temps :

- aucun mock visible dans un parcours actif ;
- toutes les actions critiques sont branchees serveur ;
- commandes/paiements/stock sont atomiques ;
- push reelles fonctionnent app ouverte, background et fermee ;
- live video reel valide sur appareils physiques ;
- messagerie sans doublons ni pertes ;
- profils et KYC fiables ;
- i18n quasi complete ;
- tests automatiques sur les parcours critiques ;
- build Android et iOS beta reproductibles ;
- monitoring et procedure incident en place ;
- documentation de run, staging et release terminee.

## 11. Ordre de priorite final conseille

Si vous voulez aller vite sans bruler d'etapes, l'ordre le plus sain est celui-ci :

1. environnement local/staging stable ;
2. commande + paiement + stock + livraison ;
3. credentiels et services externes reels ;
4. suppression totale des mocks ;
5. messagerie + notifications + profils ;
6. live reel ;
7. tests et CI/CD ;
8. i18n + reseau faible + optimisation ;
9. hygiene release + legal ;
10. beta fermee puis beta elargie.

## 12. Recommandation concrete

Le bon objectif court terme n'est pas "100 % production publique" tout de suite.

Le bon objectif est :

- atteindre une `beta fermee fiable` ;
- avec tunnel commande complet ;
- paiement sandbox stable ;
- messagerie fiable ;
- push minimales ;
- live vendeur/client valide sur appareils ;
- aucune donnee mock dans les zones critiques ;
- build Android preview partageable.

Une fois cette beta fermee stabilisee, on passe au verrouillage legal, store, monitoring et durcissement production.

