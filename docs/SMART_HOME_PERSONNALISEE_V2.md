# NOURU - Accueil intelligent personnalise v2

## 1. Architecture livree

```mermaid
flowchart LR
    A[Application Expo] -->|GET accueil + session + zone| B[api_home_mobile.php]
    A -->|recherche instantanee| C[api_smart_search.php]
    A -->|vues, panier, favoris, partage, live| D[ajax_track_event.php]
    D --> E[(tbl_analytics_events)]
    B --> F[_recommendation_engine.php]
    F --> E
    F --> G[(Produits, boutiques, commandes, livraison, lives)]
    F --> H[(Profils et cache MySQL)]
    I[Worker Python] --> J[(Similarites et tendances pre-calculees)]
    J --> F
    K[Redis en production] -. remplace le cache MySQL .-> F
```

Le moteur PHP reste la source immediate et fonctionne sans Python ni Redis. Le worker Python prepare les calculs lourds. Redis est la cible de production pour les fortes audiences.

## 2. Profils d'accueil

| Profil | Detection | Priorites |
|---|---|---|
| Visiteur anonyme | aucun `cust_id`, session active | flash, tendances 24 h, popularite, proximite, nouveautes |
| Nouvel utilisateur | compte connecte avec moins de 12 signaux | recommandations prudentes, zone, nouveautes, flash |
| Utilisateur actif | 12 signaux ou plus, ou au moins un achat | continuer, recommandations hybrides, produits similaires, boutiques/lives suivis, historique |

Le profil est persiste dans `nouru_user_interest_profiles`. Pour un visiteur, la personnalisation utilise `session_id` et survit aux changements d'ecran.

## 3. Sections dynamiques

L'API retourne un `sectionOrder` propre au profil. Une section vide n'est jamais affichee.

1. Banniere pertinente : campagnes de `tbl_slider`, priorisees par affinite boutique.
2. Continuer vos achats : panier, vues recentes et produits non achetes.
3. Recommande pour vous : score hybride complet.
4. Parce que vous avez consulte : similarite categorie, marque, texte et prix.
5. Offres flash : promotion active, periode valide et stock disponible.
6. Tendances locales : produits livrables ou proches, activite 24 h.
7. Tendances nationales : activite du pays sur 7 jours.
8. Tendances NOURU : activite globale ponderee sur 30 jours.
9. Live Commerce : lives en cours/programmes, boutiques suivies en premier.
10. Boutiques recommandees : suivi, affinite, localisation, note et catalogue.
11. Programme ambassadeur : seulement les produits dont l'affiliation est active.
12. Nouveautes et dernieres consultations.

## 4. Formule de recommandation

Poids comportementaux :

```text
achat=14, checkout=8, panier=6, favori=5, partage=4,
live=3.5, clic_recommandation=2.5, temps_passe=2, vue=1
```

Score final en ligne :

```text
personnel = interaction_produit * 2.2
          + affinite_categorie
          + affinite_marque
          + affinite_boutique
          + termes_recherches
          + budget_observe
          + disponibilite_geographique

tendance = log(1 + score_24h) * 10
         + log(1 + score_7j) * 5
         + log(1 + score_30j) * 2
         + note + stock

final = personnel + tendance + qualite + fraicheur
```

La popularite commerciale est separee du simple volume de vues : panier, checkout, achat, confiance statistique, note et stock composent `_conversion`.

## 5. Recherche intelligente

`api_smart_search.php` fournit :

- normalisation accents/majuscules ;
- synonymes francais/anglais ;
- comprehension des couleurs et du genre ;
- extraction d'un budget (`moins de 500`) ;
- recherche dans titre, categorie, marque, boutique, description et metadonnees IA ;
- auto-suggestions provenant des resultats et des recherches precedentes de la meme session ;
- journalisation dans `nouru_search_queries`.

Exemple : `chemise blanche` cree deux groupes semantiques, chemise/shirt et blanc/white, puis exige la correspondance des deux intentions.

## 6. Geolocalisation

L'application demande la permission de localisation, utilise une precision equilibree puis transmet `country`, `province` et `city`. Le serveur applique les priorites suivantes :

1. position mobile autorisee ;
2. adresse de livraison du compte ;
3. pays/ville du profil ;
4. derniere zone connue dans les analytics ;
5. classement national/global si aucune zone n'est disponible.

Les regles de `tbl_shipping_rules`, `tbl_boutique_country` et `tbl_boutique_city` determinent si une boutique livre reellement dans la zone.

## 7. Tables et index

Migration : `api_php/nouru_smart_home_schema.sql`.

- `nouru_user_interest_profiles` : categories, marques, boutiques, budget, recherches, zone et niveau.
- `nouru_home_payload_cache` : payload complet, TTL 45 secondes, invalide a chaque nouvel evenement.
- `nouru_user_product_scores` : scores pre-calcules par utilisateur/produit.
- `nouru_product_similarity` : voisins de contenu et collaboratifs.
- `nouru_trending_snapshots` : global/pays/ville sur 24 h, 168 h et 720 h.
- `nouru_search_queries` : historique d'intention.
- `nouru_recommendation_jobs` : file de travaux asynchrones.
- `tbl_analytics_events` : journal detaille des interactions.

Les index principaux couvrent identite/date, produit/date, boutique/date, zone/date et score de classement.

## 8. APIs

### Accueil

```http
GET /nouru_/app/api_php/api_home_mobile.php
X-Session-Id: session-stable
```

Parametres : `limit`, `search`, `country`, `province`, `city`, `fresh=1`.

### Recherche

```http
GET /nouru_/app/api_php/api_smart_search.php?q=chemise%20blanche&limit=30
```

### Tracking

```http
POST /ajax_track_event.php
Content-Type: application/json

{"event_type":"product_view","product_id":123,"boutique_id":7,"country":"CD","city":"Kinshasa"}
```

## 9. Mise a jour sans rechargement

Le composant mobile conserve le payload actuel et synchronise silencieusement :

- toutes les 30 secondes quand l'application est active ;
- au retour depuis l'arriere-plan ;
- apres ajout favori ou panier ;
- immediatement apres un changement de localisation.

Le cache serveur est invalide lors d'une nouvelle interaction. Aucun ecran blanc ni remplacement brutal de liste n'est necessaire.

## 10. Commandes

```powershell
npm.cmd run db:smart-home
npm.cmd run ai:build-recommendations
npm.cmd run typecheck
```

Le worker Python peut etre execute toutes les 5 a 15 minutes par le planificateur du serveur.

## 11. Strategie millions d'enregistrements

1. Redis Cluster pour les profils et payloads avec TTL court.
2. Redis Streams, RabbitMQ ou Kafka pour absorber les evenements.
3. Worker Python horizontal pour similarites, collaborative filtering et prediction.
4. Partition mensuelle de `tbl_analytics_events`.
5. Read replicas MySQL pour l'accueil et la recherche.
6. OpenSearch/Elasticsearch pour recherche semantique et facettes a grande echelle.
7. CDN WebP/AVIF pour les images avec tailles `thumb`, `card` et `detail`.
8. Tests A/B mesurant CTR, panier, achat, marge, diversite vendeur et retention.

## 12. Roadmap

- Phase 1 : personnalisation session/compte, recherche lexicale intelligente, geolocalisation, rafraichissement silencieux.
- Phase 2 : worker de similarite/tendance, Redis, collaborative filtering implicite ALS.
- Phase 3 : probabilite d'achat, budget futur, abandon panier et reentrainement automatique.
- Phase 4 : recommandations temps reel dans les lives et produits epingles personnalises.
- Phase 5 : optimisation multi-objectifs sous contraintes de stock, marge, livraison et equite entre boutiques.
