# NOURU Smart Home et recommandations

## Architecture livrée

Le mobile appelle `api_home_mobile.php`, qui compose un accueil personnalisé à partir des produits actifs, de `tbl_analytics_events`, des boutiques, des promotions, des lives et du panier de session. Le moteur PHP fournit un résultat immédiat et fiable, même si le service Python ou Redis n'est pas disponible.

Le service Python expose aussi `GET /recommendations/{customer_id}` pour les calculs plus lourds : filtrage comportemental, affinité de contenu, cooccurrence collaborative et probabilité d'achat. Cette couche pourra alimenter `nouru_recommendation_cache` par tâche asynchrone.

## Ordre de l'accueil

1. Bannière dynamique : `tbl_slider`, campagnes réellement publiées.
2. Catégories principales : catégories classées par nombre de produits actifs.
3. Continuer vos achats : panier et produits ajoutés sans achat finalisé.
4. Recommandé pour vous : score hybride personnel.
5. Offres Flash : promotion active, dates valides et stock disponible.
6. Produits tendance : activité pondérée sur 30 jours.
7. Live Commerce : lives `live` puis `scheduled` avec audience et produits.
8. Boutiques recommandées : proximité, note et profondeur de catalogue.
9. Produits populaires : engagement, conversion, note et disponibilité.
10. Programme Ambassadeur : uniquement produits dont l'affiliation est active.
11. Nouveautés : produits actifs les plus récents.
12. Produits proches : ville du profil/adresse de livraison.
13. Récemment consultés : historique réel du client.

Une section vide n'est pas affichée. Un visiteur anonyme reçoit un classement tendance/qualité. Après connexion, les signaux personnels prennent progressivement le dessus.

## Scoring hybride

Poids comportementaux actuels : achat `14`, checkout `8`, panier `6`, favori `5`, partage `4`, live `3.5`, clic recommandation `2.5`, vue `1`.

Le score PHP combine :

```text
score = comportement_personnel
      + affinité_catégorie
      + popularité_tendance
      + note_et_réputation
      + disponibilité_stock
      + proximité
      + fraîcheur
```

Le modèle Python complète ce score :

```text
hybrid = 30% comportement global
       + 27% contenu/catégories
       + 25% utilisateurs similaires
       + 10% note
       + 6% stock
       + 2% nouveauté
```

Une fonction logistique estime ensuite `purchase_probability`. Les pondérations devront être réentraînées à partir des commandes livrées, retours et annulations.

## Recherche intelligente

`api_smart_search.php` fournit un fallback local rapide : normalisation, synonymes, extraction du budget, correspondance produit/catégorie/boutique et classement personnalisé. Le microservice FastAPI existant reste la couche sémantique principale pour les embeddings texte/image.

Exemples compris :

- `téléphone avec bonne batterie`
- `ordinateur pour programmer à moins de 500`
- `chaussures disponibles près de moi`

Les requêtes peuvent être journalisées dans `nouru_search_queries` afin d'améliorer les synonymes, les résultats sans réponse et la conversion après recherche.

## Données et index

Migration : `api_php/nouru_smart_home_schema.sql`.

- `nouru_user_interest_profiles` : profil comportemental agrégé.
- `nouru_recommendation_cache` : cache par client/session/section.
- `nouru_search_queries` : intentions et résultats de recherche.
- `nouru_fraud_signals` : clics, partages ou comptes suspects.
- `nouru_trending_snapshots` : tendances globales et géographiques.

Les événements détaillés restent dans `tbl_analytics_events`. Les événements ajoutés couvrent boutiques, lives, bannières, recherche et recommandations.

## Performance et montée en charge

### Maintenant

- Requêtes limitées et indexées.
- Calcul PHP avec fallback anonyme.
- Sections absentes non rendues.
- Images chargées à la demande par React Native.
- Recherche locale disponible si FastAPI est arrêté.

### Production

1. Calculer les profils et tendances par worker toutes les 5 à 15 minutes.
2. Mettre les sections sérialisées dans Redis avec TTL de 2 à 10 minutes.
3. Publier les événements via une file Redis Streams/RabbitMQ/Kafka.
4. Partitionner `tbl_analytics_events` par mois lorsque le volume le justifie.
5. Déplacer les images derrière un CDN WebP/AVIF avec tailles `thumb`, `card`, `detail`.
6. Entraîner le modèle de conversion hors ligne et versionner chaque modèle.
7. Effectuer des tests A/B par section et mesurer CTR, panier, achat, marge et rétention.

## Anti-fraude

Les contrôles doivent combiner client, session, appareil et IP : fréquence de clic anormale, auto-référencement, répétitions sans navigation, comptes récents coordonnés et achats annulés. Les événements suspects sont enregistrés, mais aucun utilisateur ne doit être bloqué uniquement sur une heuristique : un seuil élevé déclenche une revue ou une limitation temporaire.

## Feuille de route

### Phase 1 - MVP livré

- Accueil dynamique complet.
- Scoring hybride PHP.
- Recherche conversationnelle locale.
- Tracking des interactions.
- Schéma cache/profil/tendance/anti-fraude.

### Phase 2 - Recommandations avancées

- Worker de pré-calcul Python.
- Cache Redis.
- Collaborative filtering implicite ALS.
- Tests A/B et métriques par position.

### Phase 3 - IA prédictive

- Modèle probabilité d'achat.
- Risque d'abandon panier.
- Budget probable et prochain achat.
- Réentraînement programmé et monitoring de dérive.

### Phase 4 - Live intelligent

- Recommandations de lives et produits épinglés personnalisés.
- Classement temps réel des lives.
- Détection spam/fraude pendant les émissions.

### Phase 5 - Marketplace pilotée par IA

- Optimisation multi-objectifs : conversion, marge, satisfaction, diversité et équité vendeurs.
- Campagnes automatiques contrôlées par budget.
- Explications de recommandation et contrôle utilisateur des préférences.

