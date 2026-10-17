# Nourú IA — assistant conversationnel (13 octobre 2026)

## Fonctionnement

```
App (AssistantScreen) ──POST q + conversation_key + display_currency──► api_ai_assistant.php
                                                                           │
             1) Grand modèle de langage (OpenAI, si clé + crédit) ─────────┤ outils NOURU :
                conversation libre, outils réels                            │  searchProducts (vrai moteur de recherche)
                                                                           │  getPlatformInfo (faits vérifiés)
             2) Sinon : moteur conversationnel local (_assistant_brain.php) │  getMyOrders, compareProducts…
                mêmes données, même ton, réponse en ~15–250 ms             │
```

- **Mémoire** : chaque conversation a une clé générée par l'app (`conversation_key`) ; « Nouvelle conversation » en crée une autre. Le serveur garde l'état du dialogue (`nouru_ai_conversations.state` : produit cherché, critères, produits montrés), ce qui permet « moins cher », « en noir », « pour homme », « le premier », « compare-les », « des produits similaires ». Fonctionne aussi pour un visiteur sans session stable (web).
- **Disjoncteur OpenAI** : crédit épuisé, quota ou clé refusée → pause de 15 min (`api_php/cache/openai_unavailable.json`) : plus d'attente de 2 à 25 s à chaque message, réponse locale immédiate ; réessai automatique ensuite.
- **Jamais d'invention** : produits, prix, stocks et commandes viennent de la base (mêmes règles de visibilité que le catalogue : boutiques en attente exclues) ; paiement, livraison, retours, vente, coupons, fidélité : faits vérifiés dans le code de l'app (`nab_platform_facts`).
- **Prix** : écrits dans la devise d'affichage choisie dans l'app (les mêmes que sur les cartes).

## Moteur local — ce qu'il comprend
Salutations (« bonjour », « mbote », « ça va ? »), remerciements, au revoir, identité, « que peux-tu faire ? », hors sujet (réponse polie), demande d'un humain, contact d'une boutique, paiement, livraison, retours, vente, coupons, fidélité, compte, confiance, suivi de commande (client connecté : ses vraies commandes), recherche avec critères (budget + devise — « Galaxy A15 » n'est pas lu comme un budget —, couleur, genre, taille, occasion, destinataire), idées cadeau (« pour qui ? »), tendances et offres, suite du fil, comparaison, produit choisi, produits similaires. « Montre-moi… » est compris comme une demande, pas comme une montre. Les formulations varient au fil de l'échange.

## Écran (app)
Points de frappe animés pendant la réflexion, réponse qui s'écrit progressivement (toucher pour l'afficher d'un coup), puis cartes produits et puces de suite (sans doublon). Champ multiligne : Entrée envoie (Maj+Entrée = retour à la ligne sur le web). Messages d'erreur réécrits (ils étaient mal encodés : « momentanÃƒÂ©ment »). L'app envoie désormais l'identifiant de session (absent auparavant).

## Pour une conversation « comme GPT »
Le moteur local répond juste et vite, mais il suit des règles : pour une conversation totalement libre, il faut un grand modèle de langage. **La clé OpenAI du serveur est valide mais le compte n'a plus de crédit** (`credit_balance_exhausted`, vérifié le 13/10/2026). Dès que du crédit est ajouté sur platform.openai.com (Billing), Nourú IA bascule automatiquement sur le modèle configuré (`NOURU_OPENAI_MODEL`, actuellement `gpt-5.5`) — au plus tard 15 minutes après (fin de la pause du disjoncteur) ; supprimer `api_php/cache/openai_unavailable.json` pour basculer immédiatement.

## Tests
`php api_php/tests/search_suggest_personalization_test.php` — section 11 (base isolée) : salutation, recherche ciblée (pas de chemise pour « robe en wax »), boutiques en attente exclues, question de suivi, « moins cher », « le premier », budget en dollars, « Galaxy A15 », occasion, nouvelle demande ≠ affinage, « Montre-moi les tendances », aucun produit inventé, faits de paiement, suivi d'une vraie commande, identité, hors sujet, variété des réponses, rapidité (p95 ≈ 15 ms).

## Fichiers
`api_php/_assistant_brain.php` (nouveau), `api_php/api_ai_assistant.php`, `api_php/migrations/2026_10_13_ai_conversation_state.sql` (+ rollback), `src/screens/AssistantScreen.tsx`, `src/api/aiAssistant.ts`.

---

# Accueil vivant et personnalisé (14 octobre 2026)

## Ce qui était identique pour tout le monde, et pourquoi
- **« Recommandé pour vous »** affichait la liste `popular` (classement par ventes, le même pour tous) au lieu de la sélection personnalisée `recommended` calculée par le serveur. Corrigé : `recommended` d'abord, complétée par « vu récemment », tendances locales, nouveautés.
- **Carte Nourú IA** : trois phrases figées et un grand champ de saisie. Remplacée par une carte compacte (≈ 150 px au lieu de ≈ 330) dont le contenu vient du serveur, propre au client (`assistant` dans la réponse de `api_home_mobile.php`, fonction `shr_home_assistant`) : salutation selon l'heure et le prénom, une information utile (promos qui se terminent aujourd'hui, nouveautés dans sa catégorie préférée, alternative au produit vu, tendance de sa ville) et 3 demandes prêtes tirées de ses signaux (catégorie aimée, produit vu, recherche). Toucher la carte ou « Posez votre question… » ouvre la conversation.
- **Ventes flash** : grande bannière décorative + produits triés par remise pour tous. Remplacée par un en-tête court (« Promos jusqu'à -64 % · Selon vos goûts · fin dans 2 h 15 min ») ; produits classés selon les goûts du client, puis la fin la plus proche ; temps restant en clair sur chaque produit (« Fin dans 12 min »).

## Pourquoi ce produit est là
Chaque produit porte une raison écrite pour le client (`recommendationReason`) : « Vu récemment », « Car vous aimez Chaussures », « Lié à votre recherche « robe » », « Boutique que vous suivez », « Dans votre budget habituel », « Promo qui se termine aujourd'hui », « Près de chez vous », sinon « Populaire cette semaine » / « Nouveauté sur Nourú ». Affichée sous le titre (✦ en couleur d'accent).

## Recherche
- Toucher la barre de l'accueil ouvre directement la page de recherche (la barre n'est plus un champ de saisie : pas de clavier ouvert puis refermé ; plus d'animation d'apparition) — ≈ 0,5 s mesuré dans Chrome.
- Écran compact : champ 44 px, « Annuler », « Par photo » et « Demander à Nourú IA » en 38 px, lignes et puces resserrées.
- L'autocomplétion ne traite plus la file d'indexation à chaque lettre quand elle est vide (≈ 150 ms gagnées par frappe).

## Recherche par photo : plus de « lancez le service IA »
`api_php/_ai_service.php` : si le service IA (127.0.0.1:8088) est arrêté, le serveur le relance lui-même (`ai_services/start-ai.ps1`, une tentative au plus toutes les 2 min), attend jusqu'à 35 s puis relance la recherche. L'accueil le « réveille » en arrière-plan (au plus une vérification par minute), donc il est déjà prêt quand le client prend une photo. Côté app : « Préparation de la recherche par photo… » et nouvel essai automatique (3 fois), y compris dans Nourú IA. Testé : service arrêté → relancé par le serveur → la photo de l'iPhone 15 retrouve l'iPhone 15 en premier.

## Tests (14/10/2026)
`search_suggest_personalization_test.php` : 84 réussis, 2 échoués — les deux tests de **vitesse** (p95 314 ms en base de test, 371 ms en HTTP) pendant que le processeur du poste était à 100 % (Docker Desktop, sans rapport avec Nourú) ; mesuré appel par appel : 10 à 50 ms. Nouveaux tests réussis : carte Nourú IA différente selon les goûts, contenu générique utile pour un nouveau visiteur, raisons personnelles, ordre de mise en avant propre à chaque client. `product_search_test.php` : 99 réussis, 1 échoué (recherche hybride : délai de 1,5 s du service IA dépassé sous la même charge). À relancer quand Docker est arrêté. `tsc` : 0 erreur.

# Recommandation plus fine, recherche et Nourú IA personnalisées (14 octobre 2026, suite)

## Moteur de recommandation (`api_php/_recommendation_engine.php`)
Trois signaux s'ajoutent aux vues, paniers, achats, favoris, recherches, budget et géographie :
- **Récence** : chaque interaction pèse `exp(-âge / 30 jours)`. Une vue d'hier compte presque 1, une vue d'il y a 3 mois environ 0,05. Les goûts anciens s'effacent d'eux-mêmes.
- **Intention du moment** : les produits regardés depuis moins de 2 heures font remonter leur famille (bonus de 4 à 10 points), avec la raison « Suite à votre visite ».
- **Filtrage collaboratif article-article** : on regarde ce que les *autres* visiteurs ont consulté dans les mêmes sessions que les produits vus par ce client (90 jours, 12 produits de départ). Le bonus est plafonné à 14 points, avec la raison « Les clients comme vous aiment aussi ».

Chaque produit renvoie `recommendationReason` (la plus personnelle) et `recommendationReasons` (toutes).

## Page de recherche (champ vide)
`api_search_suggest.php` renvoie `forYou` (`nouru_suggest_for_you`) :
- une sélection personnelle avec une raison par produit ;
- les produits vus récemment ;
- les catégories du client (pour un nouveau visiteur : « À découvrir » et les catégories du moment).

Dans l'app :
- l'icône devant « Tendances » est retirée et l'affichage est plus compact ;
- les suggestions sont filtrées instantanément à partir de la saisie précédente, puis rafraîchies par le serveur (délai de 60 ms) ;
- la file d'indexation n'est plus traitée à chaque frappe, mais seulement s'il y a du travail en attente (environ 150 ms gagnées).

## Recherche par photo
La photo est envoyée en qualité 0,5. Les résultats s'affichent sur une page dédiée (`VisualResultsModal`) avec l'analyse en direct, et plus sur l'accueil. Si le moteur démarre, l'app réessaie seule.

## Accueil
- La bannière est réduite : « Pour vous » et la carte Nourú IA apparaissent juste après.
- Glisser vers la gauche ouvre Nourú IA, comme sur WhatsApp.

## Écran Nourú IA
`GET api_ai_assistant.php?mode=intro` renvoie, pour chaque client :
- une salutation selon l'heure, avec son prénom ;
- une phrase utile (promo qui se termine, catégorie préférée, alternative au produit vu) ;
- 3 suggestions de questions.

Les suggestions fixes (« Tenue pour un mariage… ») et la mention « Nourú IA peut se tromper » sont retirées, et l'écran est plus compact.

## Tests
La section 6c de `tests/search_suggest_personalization_test.php` (base isolée) couvre la récence, l'intention du moment, le collaboratif et la page « Pour vous » (A ≠ B, nouveau visiteur).

# Service Python dans les recommandations, nouvel accueil (14 octobre 2026, fin)

## Produits connexes « qui représentent le produit »
- Nouveau point d'accès du service Python : `GET /related/{id}?top_k=40` (`ai_services/search.py`, `related_to_product`).
  - La ressemblance de la photo (CLIP image ↔ image) et celle du texte sont calculées séparément, puis combinées (image 0,65, texte 0,35).
  - Correction des « produits aimants » (CSLS) : `2·cos(a,b) − r(a) − r(b)`, où `r` est la moyenne des 8 plus fortes ressemblances. Une photo neutre ou un titre vide ne remonte plus partout.
  - Les matrices sont calculées une fois par rechargement de l'index (toutes les 60 s, environ 0,2 s pour 85 produits). Une réponse prend ensuite moins de 100 ms.
- PHP : `nouru_ai_related()` (`api_php/_ai_service.php`) a un délai court (≤ 700 ms) et un cache de 15 min (`cache/related/`). Sans service, rien ne bloque.
- Fiche produit (`ajax_product_detail.php`) :
  - les produits très ressemblants d'une autre catégorie (score ≥ 0,08) rejoignent les candidats ;
  - `shr_rank_related(..., $visual)` ajoute jusqu'à +30 points de ressemblance, autant qu'une même catégorie finale ;
  - chaque produit reçoit une `reason`, « Très ressemblant » ou « Même catégorie », affichée sous la carte.
- Exemples réels : iPhone 16 → iPhone 15, 14, 14 ; Chaussures → Chaussures, Chaussures en daim (avant : une Parka) ; Voiture → voitures.

## Accueil
- Les produits qui ressemblent (photo et texte) aux 3 derniers articles vus reçoivent jusqu'à +12 points, avec la raison « Ressemble à un article vu ».
- La clé de cache passe à `home-v10`.
- Les tests sur base isolée définissent `NOURU_NO_AI_SERVICE`, car le service lit la vraie base, dont les identifiants sont différents.

## Écrans
- **En-tête de l'accueil** : il est blanc et fixe.
  - Première ligne : logo, recherche (36 px) et notifications.
  - Ensuite, les onglets : Pour vous, ● Live, Ventes flash, Boutiques, Nourú IA et Catégories, avec les réglages à droite.
- **Bannière** : c'est une carte arrondie qui commence sous l'en-tête, et plus derrière lui. Elle contient une étiquette, un titre, un bouton et les points de défilement.
- **Page de résultats** : tout est plus compact (champ de 38 px, onglets de 14 px, filtres de 32 px, cartes, feuilles de tri, prix et taille).

# Live plus vivant, ambassadeurs, accueil « Reprenez » (14 octobre 2026)

## Live
- **Invité qui ne se voyait pas** : sa propre vignette passait derrière la vidéo plein écran (vues vidéo Android superposées sans ordre). Correctifs dans `LiveVideoPlayer.tsx` :
  - ordre d'affichage fixé (`zOrder` 0, 1 et 2) ;
  - vignette « Vous » déplaçable qui se range contre le bord le plus proche ;
  - états « Caméra en préparation… » et « Caméra coupée » ;
  - prénom de chaque invité affiché.
- **Cœurs** :
  - double tapotement : un cœur sous le doigt, et chaque tapotement compte ;
  - envoi groupé toutes les 0,9 s (`react` avec `count`, 15 au plus) ;
  - un seul message « a aimé » par personne ;
  - les cœurs des autres spectateurs montent chez tout le monde, vendeur compris.
- **Photos de profil du chat** : elles étaient cherchées dans le mauvais dossier, elles viennent maintenant de `assets/uploads/profil`. Les lignes « a rejoint » et « a aimé » affichent aussi la photo, et le logo de la boutique remplace l'initiale dans l'en-tête.
- **Saisie** : seule la zone de saisie monte au-dessus du clavier, le reste s'efface derrière un voile.
- **Tailles** : réduites (en-tête, rail, contrôles invité, fenêtres).
- **Fournisseur** :
  - bande « Produits du live » où un toucher présente le produit ;
  - cœurs des spectateurs en direct ;
  - réglage du programme ambassadeur ;
  - éléments réduits.
- **Classement des lives** (`lc_rank_lives`), propre à chaque client :
  - activité des 10 dernières minutes (réactions, commentaires) ;
  - spectateurs, partages, paniers et commandes ;
  - boutique suivie ou déjà visitée par le client.

## Programme ambassadeur (coupon client)
- Le vendeur l'active et le règle dans *Plus d'actions → Programme ambassadeur* (`save_ambassador`) :
  - réduction de l'acheteur de 1 à 50 % ;
  - commission de l'ambassadeur de 0 à 30 % ;
  - désactivé par défaut.
- Le spectateur touche « Gagner », ou la pastille à côté de LIVE, et reçoit son code personnel (`ambassador_coupon`). Ce code :
  - est valable 7 jours ;
  - est utilisable une fois par client ;
  - fonctionne sur la boutique du live.
- Le paiement reste le même (`api_mobile_orders.php`). La commission est créée par `nf_create_pending_commission` au taux du live :
  - elle est en attente jusqu'à la livraison, puis disponible dans le portefeuille ;
  - elle est annulée si la commande est annulée.
- Protections :
  - on ne peut pas utiliser son propre code ;
  - le vendeur ne touche pas de commission sur sa boutique ;
  - le taux du live ne s'applique qu'à la boutique du live ;
  - plafond de 30 % ;
  - un paiement n'est compté qu'une fois.

## Accueil et recherche
- Le bandeau tournant (« 3 lives en cours », « Jusqu'à -67 % ») est remplacé par **« Reprenez où vous en étiez »** : les produits vus ou mis au panier par ce client, avec un signal utile (prix en baisse, stock bas). Un nouveau visiteur ne le voit pas.
- Page de résultats : la marge du haut était ajoutée deux fois (navigation et écran) ; la recherche et les onglets remontent.

## Tests
`tests/live_ambassador_test.php` : 14 réussis.
- Sur base isolée : commission, auto-parrainage, vendeur, autre boutique, plafond, doublon, passage en disponible.
- Lecture seule de l'API : classement, photos et logo.

## Live : produits, saisie, options, chargement (14 octobre 2026, suite)
- **Saisie qui montait puis redescendait** : `useKeyboardOffset` attend maintenant une mesure stable (deux relevés identiques) avant d'appliquer le décalage. Il ne se recale plus qu'une fois, et refait la mesure si la fenêtre change.
- **Produit présenté** (`LivePinnedCard`) :
  - point rouge animé « PRÉSENTÉ MAINTENANT » ;
  - remise affichée sur la photo ;
  - stock en mots (« Stock limité », « Derniers articles ») au lieu de « Plus que X » ;
  - bouton « Choisir » quand le produit a des variantes.
- **Ajout au panier logique** :
  - couleur, puis taille, puis quantité ;
  - les choix sans stock sont barrés, rien n'est présélectionné s'il y a plusieurs possibilités ;
  - le bouton indique ce qui manque (« Choisissez une taille »), puis « Acheter · total » ;
  - prix et stock de la variante du live ;
  - quantité transmise au panier.
- **Liste des produits du live** : numéro, étiquette PRÉSENTÉ, remise, indicateur de stock, nombre de choix et bouton rapide. Le code coupon du produit est affiché sur sa fiche.
- **« Plus d'options »** : une feuille où chaque action dit à quoi elle sert (passer à l'écran, partager et gagner, garder ce moment, réaction, chat, boutique).
- **« Garder ce moment »** (ancien « Créer un clip ») : il repère maintenant les 30 dernières secondes, et non plus le début du live. Il n'est proposé que si le live est enregistré. Aucun écran de l'app n'affiche encore ces moments.
- **Chargement au défilement** : logo de la boutique, anneau qui tourne et barres animées jusqu'à la première image.
- **Fournisseur** :
  - « Produits du live » en deux onglets, *Dans le live* (Présenter, réglage prix et stock dépliable) et *Ajouter depuis la boutique* ;
  - « Actions du live » groupées en Vendre, Animer et Gérer, avec une explication pour chaque action ;
  - fond neutre (plus de violet ni de cyan) ;
  - « Paramètres du live » renommé « Prix et stock du live ».
- **« Préparer mon live »** (`StartLiveScreen`) :
  - 4 étapes numérotées et expliquées ;
  - coupons, flash drop et replay décrits ;
  - légendes Stock / Prix / Actif dans « Prix et stock du live » ;
  - actions de « Mes lives » légendées ;
  - éléments plus petits.
- **Coupon d'un produit du live** : c'est une étiquette affichée. La réduction ne s'applique au paiement que si ce code existe dans Promotions. Le texte affiché au vendeur le dit.

# Vitesse et chargements (14 octobre 2026, fin)

| Écran / appel | Avant | Après | Cause corrigée |
|---|---|---|---|
| Accueil, client actif (serveur) | jusqu'à 790 ms | 70–250 ms | requête « clients comme vous » : jointure sur tous les événements d'une session → couples (session, produit) dédoublonnés + cache 10 min (`cache/collab_*.json`) |
| Profil (fournisseur et client) | 0,75–1,7 s | 0,07–0,09 s | plus de 100 « SHOW TABLES / COLUMNS » à chaque ouverture → structure lue une fois (`gp_schema`, 10 min) |
| Lives en cours (fil du client) | 0,6–0,7 s | 0,11 s | même cause → `_schema_cache.php` partagé (`lc_*`, `nf_*`), vidé après chaque ajout de colonne |
| Liste complète des lives | 2,4 s | 0,74 s | idem |
| Produits au défilement (accueil) | 240 ms d'attente volontaire, 4 produits à la fois | immédiat, 12 à la fois, préchargés 1 200 px avant la fin | délai artificiel retiré |

- Index ajoutés sur `tbl_analytics_events` : `(session_id, product_id)`, `(product_id, created_at)` et `(customer_id, created_at)`. Ce sont seulement des ajouts : aucune donnée n'est modifiée.
- Chargements visibles :
  - **squelettes animés** (`components/common/SkeletonBlocks.tsx`) sur l'accueil à la première visite (bannière, puces, carte Nourú IA, promos, grille) et en bas de la grille ;
  - **profil** affiché tout de suite depuis le dernier connu (`peekApiCache`), puis mis à jour.

# Live : démarrage, fin, lisibilité
- **Démarrage avec produits** : « Continuer : prix et stock du live » enregistre le live, puis ouvre « Étape finale : prix et stock », pré-rempli. Le direct ne démarre qu'avec « Valider et démarrer ». Sans produit, le démarrage reste direct.
- **Live terminé (client)** :
  - logo et nom de la boutique ;
  - lives encore en cours, à rejoindre d'un toucher ;
  - « Voir la boutique ».
- **Live terminé (fournisseur)** :
  - montant encaissé en tête ;
  - entonnoir Spectateurs → Clics → Paniers → Commandes → Payées, avec le taux entre chaque étape ;
  - grille compacte et produits les plus consultés.
- **Fournisseur** : la bande « Produits du live » est en haut de l'écran, sous le titre. Les fenêtres Produits, Prix et stock, Coupons et Statistiques occupent au moins 75 % de la hauteur.
- **Client** : la liste des produits du live occupe 60 à 82 % de la hauteur.

À noter : `ajax_dashboard_header_metrics`, `ajax_dashboard_live_metrics` et `ajax_dashboard_insights` donnent les chiffres d'une boutique à partir de `boutique_id`, sans vérifier qui demande. C'est à corriger (contrôle du propriétaire).

# Live : corrections après essais sur téléphone (15 octobre 2026)

| Problème signalé | Cause trouvée | Correction |
|---|---|---|
| Le client ne voit pas tous les produits du live / la mise en avant ne change rien chez lui | Les produits sont **hors ligne** dans la boutique (interrupteur du vendeur) : le serveur les cache aux clients | `online` renvoyé par `lc_products` ; studio : badge « Hors ligne », bouton « Mettre en ligne » (`toggle_active`, comme Mes produits), avertissement avant de présenter un produit hors ligne |
| « Ajouter au panier » refusé | `add_to_cart_ajax.php` exigeait `p_is_active = 1` alors que « en ligne » = `p_is_active = 1 OU actif = 1` | Même règle que le reste de l'app |
| Prix différents vendeur / client | Le studio affichait **« EUR » écrit en dur** pour tous les produits | `priceLabel(valeur, devise)` : FC, $ ou € réels |
| Prix d'une variante du live ≠ prix payé | Le panier et le paiement (`mo_live_price`) n'appliquaient que le prix du live du produit | Prix du live **de la variante** (taille/couleur) appliqué au panier et au paiement |
| Images des produits absentes | Photos enregistrées avec une ancienne IP (10.x, 192.168.x) et `@` abîmé en « 40 » | `lc_asset_url` / `product_media_url` : servies depuis le serveur courant, segments réparés et réencodés |
| « Acheter » / « Ajouter » semblaient ne rien faire | Le message (succès ou refus) s'affichait **derrière** la fenêtre du produit | Message affiché dans les fenêtres |
| Le champ de commentaire monte puis redescend | Mode edge-to-edge d'Android : la fenêtre ne se redimensionne plus, le calcul manuel était imprécis | Saisie dans une fenêtre dédiée (`LiveCommentModal`, `KeyboardAvoidingView`), barre collée au clavier + émojis rapides ; client et vendeur |
| Vendeur : 2ᵉ invité en écran noir | Hypothèse la plus probable : le flux adaptatif LiveKit met en pause une vignette jugée invisible | `adaptiveStream` coupé pour vendeur et invités, vidéos des invités abonnées et activées, prénom + chargement sous la vidéo |

Le paiement dans le live est le même écran que partout (`CartScreen` dans une fenêtre) ; le panier applique le prix du live, vérifié : prix du live 300 $ (au lieu de 379 $) dans le devis du panier.

# Tableau de bord fournisseur, prix, devises, aide (15 octobre 2026)

| Point | Cause | Correction |
|---|---|---|
| Prix du live différent client / fournisseur | Client : prix converti dans sa devise d'affichage ; « Préparer mon live » : « EUR » écrit en dur | Dans le live, le prix est affiché dans la devise du produit (celle payée), au même format des deux côtés ; `vendor_products` renvoie la devise |
| Euro | Proposé dans le profil, le catalogue, l'ajout de produit et les promotions | Retiré : franc et dollar uniquement (aucun produit n'était en euros) |
| Achats du live non enregistrés | Les commandes passées par le panier étaient liées au live mais sans activité ni annonce | `nouru_live_activity` « purchase » + message « X vient de commander … en direct » à la création de la commande (jamais bloquant) |
| Images de « Top produits » absentes | Anciennes IP renvoyées telles quelles, fichiers cherchés dans le mauvais dossier | `_media_url.php` : IP réparées, dossier réel trouvé sur le disque |
| Une notification ouverte = toutes « vues » | `mark_notification_read.php` ignorait l'identifiant pour les notifications | Seule la notification ouverte passe en lue (si elle appartient à l'utilisateur) ; mise à jour immédiate à l'écran |
| Photos dans les messages | Logo de boutique cherché sous `nouru_/` ; photo renvoyée même si le fichier n'existe plus | Bon dossier ; photo seulement si le fichier existe, sinon photo par défaut |
| SKU modifiable, doublons | Le téléphone choisissait le SKU | `pp_unique_sku` : `TOT-2610-4K7QZ`, unique, généré par le serveur, conservé à la modification |
| « Diffuser une annonce » | Écran de façade (chiffres inventés, rien envoyé) | Envoi réel (`send_audience_message`) aux abonnés, nouveaux clients ou anniversaires, avec le nombre réel d'abonnés |
| « Support » | Coordonnées, délais et taux inventés | « Aide et support » : état réel de la boutique (commandes, messages, catalogue, zones de livraison de la boutique) + guides exacts qui ouvrent la bonne section |

- **Accueil** :
  - « Promos jusqu'à -64 % » devient « Vos bons plans » / « Bons plans du moment » ;
  - fin de promo annoncée seulement sous 48 h ;
  - raison personnelle sous chaque carte ;
  - « Tout voir » descend vers la grille.
- **Images** : `scripts/make_thumbnails.py` crée des miniatures (640 px) dans `_thumbs/` : 1 429 images, de 222 Mo à 60 Mo. Les grilles chargent la miniature et reviennent à l'original si elle manque. Relancer le script après l'ajout de photos.
- **Catalogue, ajout et modification de produit** : éléments plus petits, une ligne par produit.
- **Tableau de bord** : carte « Live shopping » avec les lives, le pic de spectateurs, les paniers, les commandes payées sur passées, et l'encaissé grâce aux lives.
- **Live terminé (client)** : page opaque, défilante, qui respecte les zones sûres.

# QR de retrait, notifications, promotions, prix, boutique (15 octobre 2026, suite)

| Point | Cause | Correction |
|---|---|---|
| QR de retrait absent | « Wallet NOURU » était lu « allet » (majuscules retirées **avant** la mise en minuscules) : Wallet jamais débité, commande « En attente », aucun ticket | Moyen de paiement normalisé correctement (`wallet_nouru`, `points_fidelite`) ; QR noir sur blanc dans le panier (lisible par tous les lecteurs) |
| QR d'une autre boutique | Refus sec « Vendeur non autorisé » | `nf_wrong_shop_message` : « Ce ticket appartient à la boutique « X »… » ; carte « Remise refusée » dans le scanner (retrait et bon de remise) |
| Notifications : une seule ouverte | 155 lignes sur 157 de `notification` ont `id = 0` : l'identifiant « x + empreinte » n'était pas reconnu | Retrouvé par la même empreinte ; « lue » ne change plus la date (`date_du_suiveur = date_du_suiveur`, colonne en ON UPDATE) |
| « Tout lu » du vendeur | Marquait aussi les notifications « nouveau produit » de ses abonnés | Limité aux événements d'abonnement de la boutique ; le flux vendeur n'affiche plus les notifications des clients |
| Centre de notifications vendeur | Flux client réutilisé, rien ne s'ouvrait | `api_vendor_notifications.php` : commandes (nouvelle, payée, annulée, live), client arrivé, abonnés, avis, ruptures et stocks faibles ; Toutes / Non lues / Lues ; un appui ouvre la commande, le produit (modification rapide) ou la section ; état « lu » propre à la boutique (`nouru_vendor_notification_reads`) |
| « Ouvrir le studio » sans effet | `setActiveNav("live")` : aucune section « live » | Ouvre le live en cours dans le studio, sinon la préparation ; lives passés en carrousel compact |
| « Créer une promotion » | Façade (« +38 % CA », « 6 420 € », bouton sans effet) | Vrai coupon (`save_coupon`) : objectif (code, automatique, abonnés, premier achat), réduction, code proposé, produits, durée, aperçu client en direct, partage |
| Coupon de boutique | Réduisait tout le panier, y compris les autres boutiques ; coupon « produits choisis » appliqué à tout | `_coupon_rules.php` : base = articles de la boutique (et produits choisis) ; minimum vérifié sur cette base |
| Coupons automatiques | Jamais appliqués au paiement (la page produit l'annonçait) | Le plus avantageux est appliqué sans code ; seulement ceux créés depuis le 15/10/2026 (7 anciens essais de @toteka restent sans effet) |
| « Nouveaux clients » | Statuts payés comparés à un texte corrompu : contrôle jamais déclenché | `of_is_paid` sur l'historique du client |
| Rapports, vue d'ensemble | Dollars et francs additionnés et affichés « FC » | Une devise à la fois (sélecteur FC / $ si les deux existent) ; « Top produits » avec la devise du produit |
| Prix dans le panier | Converti dans la devise d'affichage, différente du montant débité | Montants dans leur devise réelle, équivalent indicatif sous le total |

- **Miniatures automatiques** : `_thumbnails.php`, appelé à l'envoi (`upload_media.php`) et à la publication (`publish_product.php`). Avec GD : miniature immédiate en PHP. Sans GD (XAMPP actuel) : `make_thumbnails.py --files …` lancé en arrière-plan. Vérifié : 145 Ko → 47 Ko.
- **Page boutique** : `api_boutique_for_you.php`, sélection « Pour vous dans cette boutique » différente pour chaque client (moteur de l'accueil limité à la boutique + variation par client et par jour), raison affichée sur la carte ; sans historique : « Les plus appréciés ».
- **Messagerie** : photo de l'en-tête 48 px, nom en haut avec une seconde ligne permanente ; liste et fils récents affichés immédiatement (cache) ; plus de messages de la conversation précédente pendant le chargement.
- **Suivi de commande** : rafraîchi toutes les 8 s quand il est ouvert, « Suivi en direct · à jour », étape en cours animée, carte « Prochaine étape », heures relatives.
- **Onglets fournisseur** (Configuration, Marketing, Promotions, Livraison, Rapports) : composants partagés compactés (contrôles de 32 à 42 px, textes de 11,5 à 14 px) ; interrupteurs décoratifs et bouton « statistiques » sans effet retirés.
- **Tests** : `notification_read_test.php` (10, vrais fichiers PHP branchés sur une base de test via `include_path`, garde-fou si la configuration n'est pas celle du harnais) et `coupon_rules_test.php` (12).

# Commandes, promotions, marketing, boutiques, langue, fluidité (15 octobre 2026, soir)

| Point | Cause | Correction |
|---|---|---|
| « Marquer prête au retrait » ne passe pas | `tbl_payment` et `tbl_payment_boutique` n'ont pas d'AUTO_INCREMENT : la plupart des lignes ont `id = 0`. `fulfill` retrouvait la commande par `order_id = 0` (toujours la même) et `UPDATE … WHERE id = ?` modifiait TOUTES les lignes à 0 (72 commandes « Prête au retrait », livraisons et impayées comprises) | Ligne identifiée par commande + boutique (`of_shop_row_where`) dans `fulfill`, `update_status`, `of_apply_step`, `of_mark_received` ; l'API renvoie un identifiant de carte unique |
| Ouvrir une commande ouvrait les autres | `id = "0"` pour toutes ces commandes | Identifiant `payment_id-boutique` quand l'id vaut 0 |
| Commandes vendeur | Pas de photo, détails toujours dépliés, rafraîchi toutes les 30 s | Photo de chaque article, carte vivante (miniature, progression, « Nouvelle »), détails repliables, synchronisation toutes les 10 s avec « En direct » |
| Promotion sur un produit déjà soldé | Le serveur refusait mais l'app le proposait ; un coupon « toute la boutique » s'ajoutait au prix barré | Photo + « Déjà en promotion » (non sélectionnable) ; `cr_coupon_base` exclut les articles soldés (sauf coupon de live) ; prix comparés en nombres (colonnes texte) |
| Marketing | Faux indicateurs (« Live / Sync »), couleurs multiples, accents manquants | Listes sobres, actions en icônes, réponse automatique en interrupteur, textes corrigés |
| Live terminé (vendeur) | Carte centrée dans un défilement, sans zones sûres | Page de bilan : en-tête, montant dans la bonne devise, 4 indicateurs, parcours, produits, partage |
| Boutiques | Catégories sur photos sombres, « à la une » en 6 couleurs | Pastilles de catégories ; cartes « à la une » neutres (thème), un seul accent |
| Mauve | Violet / rose dans 11 fichiers | Remplacé par l'accent #C8441A |
| Langue | Seuls 4 fichiers utilisaient `t()` | `src/i18n/uiStrings.ts` (5 langues par ligne) ; branché sur connexion / inscription, menu vendeur, panier |
| Connexion / inscription | Formulaire simple | Bandeau de marque, carte avec onglets Connexion / Inscription, textes traduits |
| Changement d'onglet lent | Chaque onglet était détruit puis reconstruit | Accueil, Catégories, Panier, Tableau de bord restent en mémoire une fois visités ; produit, boutique, messages s'affichent par-dessus |

**En attente de l'accord du propriétaire** (écritures dans la vraie base) :
- `api_php/migrations/2026_10_15_payment_ids.sql` : id uniques + AUTO_INCREMENT (testé sur copie ; sauvegarde `backups/mysql/paiements-avant-ids-2026-10-15.sql`).
- `api_php/migrations/2026_10_15_repair_order_status.sql` : 71 statuts restaurés (historique des étapes, sauvegarde du 12/08/2026, sinon état du paiement).

# Audit de performance (16 octobre 2026)

Mesures réelles (médiane de 5 appels, serveur local, session de test) avant → après :

| Mesure | Avant | Après | Cause et correction |
|---|---|---|---|
| Détail produit | 464 ms (1er : 1,1 s) | 72 ms | 24 `SHOW TABLES` + 28 `SHOW COLUMNS` par appel (≈ 270 ms) : 40 fonctions « table/colonne existe ? » de 24 fichiers branchées sur `_schema_cache.php` |
| Liste des boutiques | 90 ms | 45 ms | idem |
| Profil client | 112 ms | 80 ms | idem |
| Accueil transféré | 212 Ko | 15 Ko | aucune compression (pas de mod_deflate) → gzip dans `_security_bootstrap.php`, chargé par toutes les API (16 ajouts) ; produits allégés pour les listes (`shr_slim_list_payload`) |
| Détail produit transféré | 8,5 Ko | 2,2 Ko | gzip |
| Cache de l'accueil | 45 s | 180 s | presque chaque ouverture recalculait l'accueil (0,5 à 2 s à froid) |
| Accueil (app) | tout l'écran redessiné chaque seconde | une fois par minute | horloge locale passée à toutes les tuiles pour un bandeau jamais affiché → `useTicker` partagé, tuiles mémorisées, seules celles avec un décompte s'abonnent |
| Photos des tuiles | 5 par tuile d'emblée | 1, les suivantes au premier glissement | carrousel de chaque tuile |
| Notifications | 4 à 5 écrans → même requête toutes les 6 à 8 s | 1 requête partagée, rien en arrière-plan | `sharedGet` dans `useRealtimeInbox`, accueil compris |

En attente d'accord : `migrations/2026_10_16_performance_indexes.sql` (index des jointures fréquentes ; testé avec retour arrière sur copie).

## Vérification des boutiques, scanner, chat, live et squelettes (16/10/2026)

**Mise en ligne des boutiques.** Une boutique créée depuis l'app naît hors ligne (`tbl_boutiques.actif = 0`). Normes (`api_php/_shop_readiness.php`) : logo (fichier réel ou image dans le dossier du logo), description ≥ 80 caractères, téléphone, ville, 5 produits complets (photo, prix, stock), livraison ou retrait configuré, pièce d'identité (dossier privé `private_uploads/kyc`, refusé par `.htaccess`). Le vendeur suit les normes dans `ShopVerificationCard` et demande la vérification ; l'administrateur approuve ou refuse avec motif dans `AdminShopVerification` (`api_shop_verification.php`). Seule l'approbation passe `actif = 1`, et le serveur revérifie les normes. Une boutique non vérifiée ne peut pas lancer de live (`shop_not_verified`).

**Commandes et retraits.**
- Panier : les QR de retrait encore valables (`paid`, `ready`, `client_arrived`, non expirés) sont rechargés avec le panier ; l'onglet, gardé monté, se recharge quand le nombre d'articles change.
- Un retrait confirmé termine la commande côté client (`pickup_status = confirmed` prime sur un statut d'expédition réécrit). La confirmation met aussi à jour les anciennes lignes boutique sans `boutique_id` (par nom de boutique).
- Scanner (retrait et livreur) : photo de chaque produit (`nouru_web_base()` + `nouru_media_url()` dans `_media_url.php`).

**Tableau de bord vendeur.**
- `ajax_dashboard_header_metrics.php` : la boutique est déduite de la session si elle n'est pas fournie (plus de chiffres de toute la plateforme). Messages non lus calculés comme dans la messagerie ; nouveau `low_stock_products` (≤ 3, seuil des notifications).
- Aperçu : chiffre d'affaires converti dans la devise affichée (francs et dollars ne sont plus ignorés selon la majorité), squelette au premier chargement.
- Paiement reçu : flux vendeur interrogé toutes les 12 s (≈ 50 ms, rien en arrière-plan) ; nouvelle clé `order:<id>:paid|cod` → notification système et vibration.

**Chat.** La photo « moi » est la vraie photo du compte, sinon l'initiale (plus de photo de banque d'images). La saisie suit la hauteur du clavier (Android edge-to-edge ne redimensionne pas la fenêtre). Barre d'emojis sans dépendance.

**Marketing.** Message groupé avec jusqu'à 4 photos ou vidéos : fichiers enregistrés une fois dans `uploads/chat` (format de la messagerie) puis partagés ; `media_json` n'accepte que des chemins `uploads/chat/chat_…`.

**Live.** Couverture choisie dans la galerie (plus de lien). Messages « a ajouté … au panier » et « vient de commander … » avec le stock restant (`nouru_live_stock_phrase`, dans `_commerce_finance.php`). Le choix de variante existait déjà (variantes du live = celles du catalogue).

**Produits.**
- Photos par couleur : `_color_photos.php`, table `nouru_product_color_photos` créée à la première publication qui en contient ; jusqu'à 12 couleurs × 6 photos. Sur la fiche, la couleur choisie passe ses photos en tête de galerie et s'affiche en vignette nommée.
- Fiche : « N personnes regardent » (visiteurs distincts sur 10 min, réels), titre, prix et barre d'achat plus compacts.

**Interface.** Accueil « Vos bons plans » sans icône ; profil client en onglets segmentés (Aperçu, Infos, Adresses, Sécurité, Préférences) avec en-tête de section ; squelettes (`SkeletonList`, `SkeletonPage`) sur panier, commandes, notifications vendeur, profil, rapports, live, recherche, marketing et conversations.

**Tests (16/10).** Normes boutique 8/8, message groupé avec médias 10/10, photos par couleur 8/8 (bases isolées supprimées après usage), coupons 14/14, notifications 10/10 (test adapté : `notification.id` est désormais en AUTO_INCREMENT dans la base), tsc sans erreur, export Android OK (9,14 Mo).

## Réductions négociées, coupons du live, modération et admin web (17/10/2026)

**Réductions personnelles négociées.**
- Le panier vit en session ; un instantané est recopié dans `nouru_cart_snapshots` à chaque ajout, modification ou consultation (`ajax_cart_list.php`, `add_to_cart_ajax.php`).
- Le vendeur voit, rafraîchis toutes les 10 s, les clients qui ont ses produits en panier (Tableau de bord › Paniers clients). Il accorde une réduction en pourcentage (1 à 90 %) ou en montant fixe, valable de 2 h à 7 jours (`api_cart_offers.php`, table `nouru_cart_offers`).
- Le serveur l'applique lui-même dans `mo_cart_items()` (devis et commande) ; la commande la consomme (`status = used`). Le client la voit dans son panier (prix négocié, rafraîchi toutes les 15 s) et une carte « Réduction accordée » arrive dans la conversation.
- Panier : « Discuter le prix » envoie la fiche du produit (photo, nom, prix) dans la conversation avec la boutique, puis l'ouvre. Marqueurs `⟦NP:…⟧` (produit) et `⟦NO:…⟧` (réduction) affichés en cartes dans le chat.

**Coupons du live.** Le studio crée un vrai coupon (`create_live_coupon`) : pourcentage ou montant fixe, sur un produit ou sur tous les produits du live, avec une durée et un code (automatique ou choisi). Il est relié au live (`nouru_coupon_extensions`) et aux produits (`tbl_coupon_products`), annoncé dans le chat et appliqué au panier. Les spectateurs ne voient que des coupons réels (`lc_live_coupon_info`) ; les anciens codes inventés (« LIVE10 »…) ne réduisaient rien et sont signalés au vendeur.

**Modération.**
- Désigner ou retirer un modérateur l'annonce dans le chat ; la personne est prévenue (rôle relu toutes les 8 s) et ses messages portent le badge « Modérateur ».
- Panneau de modération (spectateur modérateur et vendeur), rafraîchi toutes les 5 s : « À traiter » (signalements en premier, messages masqués à 3 signalements, remise possible), « Messages », « Exclus » (réintégration).

**Live.**
- Chat plus lisible : messages système en entier, fond plus contrasté, zone de chat plus haute.
- Un emoji envoyé monte aussi à l'écran ; la fenêtre de saisie se ferme après un emoji rapide.
- Invité retiré : sa caméra et son micro sont coupés, et une piste coupée ou privée de publication n'est plus affichée (plus de vidéo figée).
- Fenêtres du live avec accélération matérielle.

**Admin web (`nouru_/app/admin`).** Palette de l'app : contenu clair, encre `#141414`, accent `#C8441A`, barre latérale noire, plus de violet, graphiques et notifications recolorés. Encart « Boutiques à vérifier » avec les normes de chaque boutique ; « Approuver » ou « Activer » refuse une boutique dont les normes ne sont pas remplies (même règle que l'app), et un refus enregistre un motif visible par le vendeur.

**Tests (17/10).** Réductions négociées 13/13 sur base isolée (un bug de cache de table corrigé grâce au test), coupons 14/14, notifications 10/10, tsc sans erreur, export Android OK (9,2 Mo), page admin Boutiques rendue en HTTP 200 avec une session de test supprimée ensuite.

## Admin web : style sobre, coupons et fidélité (17/10/2026, suite)

- **Pourquoi le violet restait visible :** `admin.css` était chargé sans version, donc le navigateur gardait l'ancienne feuille. CSS et JS sont maintenant chargés avec `?v=<date du fichier>` ; l'icône d'onglet est noire.
- **Style :** toutes les icônes et emojis sont retirés des 23 pages (menu, cartes de chiffres, boutons, connexion). Barre latérale blanche, élément actif en noir, accent `#C8441A` réservé aux actions principales, aucun liseré coloré.
- **Coupons (`modules/coupons`) :** création (une boutique ou toute la plateforme, pourcentage ou montant, minimum de commande, plafond, dates, limites totale et par client, public visé), liste avec réduction, utilisations, échéance et statut (actif, désactivé, expiré, badge « live »), activation et désactivation.
- **Correction :** l'action générique écrivait les textes « active » ou « inactive » dans `tbl_coupons.status` (colonne 1/0). Elle écrit maintenant 1 ou 0. Aucune donnée n'avait été touchée, car ces boutons ne s'affichaient pas.
- **Fidélité (`modules/loyalty`, nouveau) :** un programme par boutique (points par unité, bonus de bienvenue et d'anniversaire, minimum de commande, maximum par commande), création, modification et activation, avec chiffres (programmes, membres, points en circulation, points utilisés) et meilleurs soldes.
- Pages vérifiées en HTTP 200 sans erreur PHP avec une session de test supprimée ensuite. Les formulaires de création n'ont pas été soumis, car ils écrivent dans la vraie base.

## Migrations appliquées (17/10/2026, avec l'accord du propriétaire)

Sauvegarde préalable : `backups/mysql/paiements-avant-migrations-2026-10-17.sql` (tbl_payment, tbl_payment_boutique, tbl_order, nouru_store_pickups).

1. **Identifiants des commandes.** `tbl_payment_boutique` avait déjà sa clé primaire (appliquée entre-temps). `tbl_payment` : les 64 lignes à `id = 0` ont reçu un identifiant unique, puis `id` est passé en clé primaire AUTO_INCREMENT (70 lignes, 70 identifiants, aucune commande modifiée).
2. **Statuts restaurés : 70 sur 71.** Chaque correction était limitée aux lignes encore sur la valeur écrasée « Prête au retrait ». `1791238829942` (@Michou) est volontairement exclue : son ticket de retrait est réellement actif, donc « Prête au retrait » y est correct. Exécuté en une seule transaction.
3. **Index : 19 créés**, un par un, sans erreur et sans modification de données. Retour arrière possible : `2026_10_16_performance_indexes.rollback.sql`.

Contrôles après coup : accueil, fiche produit, commandes vendeur (17), profil client, retraits, panier et métriques répondent normalement ; tests coupons 14/14 et notifications 10/10.

## Studio animateur du live (17/10/2026)

**À quoi ça sert.** Le vendeur nomme une personne présente dans le live pour présenter avec lui (2 au plus). Elle passe à l'écran (caméra et micro autorisés), montre les produits à tous les spectateurs, répond aux questions et modère le chat.

- **Serveur (`api_live_commerce.php`) :**
  - `set_animator` (vendeur) : nomme ou retire ; l'intervention vidéo est acceptée ou retirée, la caméra coupée au retrait, et l'annonce faite dans le chat.
  - `animator_brief` : questions des 20 dernières minutes (messages avec « ? » ou mots d'achat, messages automatiques exclus), produits avec leurs chiffres du live (paniers, commandes), statistiques.
  - `pin_product` est autorisé à l'animateur ; `my_role = animator`, badge « Animateur » sur ses messages ; il modère aussi (`lp_require_moderation_role`).
  - Table `nouru_live_animators`, créée à la première nomination.
- **Animateur (`AnimatorStudio`) :** le studio s'ouvre tout seul à la nomination, avec l'explication du rôle et 4 gestes : montrer un produit, le présenter à la caméra, répondre aux questions, garder le chat agréable. On y trouve aussi les chiffres en direct, l'onglet Produits (« Montrer » l'affiche chez tous), l'onglet Questions (« Répondre » ouvre la saisie avec « @prénom ») et l'accès à la modération. Un bouton micro le rouvre.
- **Vendeur :** la feuille « Équipe du live » explique les deux rôles (Animateur et Modérateur) avec un interrupteur pour chacun, par personne présente.

**Incident MySQL du 17/10.** Le serveur s'était arrêté sans rien écrire dans son journal ; il a été relancé (port 3306 libre auparavant). InnoDB signale, depuis un arrêt brutal antérieur au 17/10 à 10:25, des pages « LSN dans le futur » dans l'espace système (`ibdata1`). Toutes les tables vérifiées par `mysqlcheck` sont OK, et une sauvegarde complète a été faite : `backups/mysql/kimrah-complet-2026-10-17.sql`.

## Intervention protégée et négociation depuis la fiche produit (17/10/2026)

- **Intervention :** un client à l'écran (intervention acceptée) qui veut quitter le live (bouton Quitter, Voir la boutique, retour Android) reçoit la confirmation « Quitter ton intervention ? ». « Rester dans le live » ne change rien. « Arrêter et continuer » clôt l'intervention côté serveur, repasse la vidéo en spectateur (caméra et micro libérés), puis navigue. Le glissement vers un autre live est désactivé pendant l'intervention.
- **Négociation :** bouton « Négocier le prix » sur la fiche produit. La carte du produit (photo, nom, prix actuel, quantité, variante) est envoyée au vendeur, puis la conversation s'ouvre. Le bouton du panier est retiré.
- **Photo absente, cause :** `tbl_messages` est en latin1, donc le marqueur « ⟦…⟧ » devenait « ?…? » et la carte n'était pas reconnue. Les cartes utilisent maintenant `[[NP:…]]` / `[[NO:…]]` avec un JSON en ASCII (`utils/chatCards.ts`) ; les anciens messages sont relus, et l'image est résolue par l'appareil qui l'affiche (`resolvePublicMediaUrl`).
- **Appliqué le 17/10 à 12:18 (accord du propriétaire) :** `migrations/2026_10_17_messages_utf8mb4.sql`. Messages et conversations en utf8mb4 (emojis conservés) ; 122 messages et 33 conversations intacts, accents conservés. Sauvegarde : `backups/mysql/messages-avant-utf8mb4-2026-10-17.sql`.
