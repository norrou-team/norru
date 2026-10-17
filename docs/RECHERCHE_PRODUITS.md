# NOURU — Base produits et recherche intelligente : audit, migration, procédures

Date : 10 octobre 2026 · Base locale : MariaDB 10.4.32 (XAMPP), base `kimrah` · Sauvegarde avant migration : `nouru_/app/backups/mysql/kimrah-pre-search-2026-10-10.sql`

## 1. Audit (phase A, lecture seule) — état constaté

### 1.1 `tbl_product` (86 produits)
- Noms historiques `p_*` conservés. **Pas** de `boutique_id` (rattachement par le nom `nom_boutique`), pas de marque, pas d'état (neuf/occasion), pas de `updated_at` (seulement `date_publication`).
- **Prix en texte** (`p_current_price` varchar(10)), devise dans `product_currency` (CDF 81 / USD 5).
- **Texte tronqué en silence** : `p_description`, `p_short_description`, `p_feature` étaient `varchar(255)` et le mode SQL local n'est pas strict (`sql_mode` sans STRICT) → toute description plus longue était coupée.
- **`p_condition` (longtext) est détourné** : il contient en réalité un JSON (tailles, couleurs, galerie, miniature, devise, grossiste, score IA). Aucun champ ne porte l'état du produit.
- La galerie JSON contient des **URL avec adresses IP fixes** (10.29…, 192.168…), qui cassent dès que le réseau change.
- **Deux colonnes de visibilité** : `p_is_active` (63 actifs) et `actif` (25) ; seulement 18 produits ont les deux à 1. La règle du catalogue est « p_is_active **OU** actif » (70 produits publics) ; le service Python n'appliquait que `p_is_active`.
- 12 produits sans catégorie finale, 56 sans SKU, 20 sans description courte, 5 en rupture.
- Index existants : PRIMARY et `idx_search` **FULLTEXT** (nom + descriptions) — **jamais utilisé** par le PHP.

### 1.2 Photos, variantes, attributs
| Structure | Rôle | État |
|---|---|---|
| `tbl_product_photo` (pp_id, photo, p_id) | galerie | opérationnelle ; **pas d'ordre ni de photo principale** ; 51 lignes orphelines |
| `tbl_product_size` / `tbl_product_color` (+ `tbl_size`, `tbl_color`) | tailles et couleurs | opérationnelles ; **ni prix ni stock par variante** ; 283 / 340 lignes orphelines |
| `tbl_live_product_variants`, `nouru_live_product_variants` | variantes des lives | propres au live |
| `tbl_product_attributes` (p_id, attr_name, attr_value…) | attributs libres (109 lignes, issus de l'IA) | partiellement opérationnelle ; **noms hétérogènes** : marque/brand, couleur/color, genre/gender, matériau ; 34 lignes orphelines |

### 1.3 IA et recherche existantes
| Élément | Constat |
|---|---|
| `tbl_ai_jobs` + `_ai_pipeline_hook.php` | file présente, **mais** : aucun dédoublonnage (6 jobs en doublon sur les produits 267, 274, 275 — clos par la migration, 13 restent en attente), aucun worker en marche (19 jobs « queued » depuis l'origine), appelée **uniquement** par `publish_product.php` — la suspension, la suppression, le prix, le stock et l'édition depuis l'admin ne mettaient jamais l'index à jour |
| Service Python `ai_services/` (worker, pipeline, CLIP `clip-ViT-B-32` 512 d, FastAPI port 8088) | **code complet mais arrêté** (le port 8088 ne répond pas). Il a déjà tourné : 79 embeddings « ready », 288 événements d'indexation. Le worker prenait **tous** les jobs, quel que soit leur type |
| `tbl_product_embeddings` (79) / `tbl_product_vectors` (101, MiniLM) / `product_embeddings` (0) / `tbl_image_search_features` (0) / `tbl_product.search_embedding` | **quatre structures vectorielles redondantes** ; 35 vecteurs orphelins ; 7 produits publics sans embedding |
| `tbl_search_dictionary` (330 termes, FULLTEXT) + `ajax_autocomplete_smart.php` | pile d'autocomplétion du site web, indépendante de l'application |
| `api_smart_search.php` (mobile) | lit **seulement les 400 produits les plus récents** (`ORDER BY p_id DESC LIMIT 400`) puis filtre en PHP : **au-delà de 400 produits, les plus anciens ne sont jamais trouvés** |
| Recherche sémantique / par image | dépend du service Python arrêté : **non vérifiée** |
| Suppression d'un produit | aucune clé étrangère : les données liées restent (orphelins listés plus haut) |
| Boutiques | 24 sur 37 ont `actif = 0` ; 8 produits publics appartiennent à des boutiques `actif = 0`. La signification de ce champ n'est pas établie : **non utilisé** pour filtrer (décision métier ouverte) |

### 1.4 Tableau « existant / manquant / action réalisée »
| Besoin | Existant | Manquant | Action |
|---|---|---|---|
| Index de recherche dédié | `idx_search` FULLTEXT inutilisé | table d'index, texte normalisé, instantané de filtres | **Créé** `nouru_product_search_index` |
| Normalisation (accents, casse) | normalisation dans le PHP de la recherche | normalisation persistée | Fonction unique `nouru_search_normalize`, texte stocké normalisé ; noms originaux intacts |
| Synonymes | quelques synonymes codés en dur | table éditable | **Créé** `nouru_search_synonyms` (34 paires FR/Kinshasa) |
| Fautes de frappe | aucune | correction | Correction par distance de Levenshtein sur le vocabulaire réel |
| Attributs par catégorie | EAV libre `tbl_product_attributes` | définitions, alias | **Créé** `nouru_attribute_definitions` (13 attributs, alias marque/brand…) ; valeurs conservées dans l'EAV existant |
| Marque / état | rien | champs | Déduits à l'indexation (attribut, IA, mots du titre) ; stockés dans l'index |
| File d'indexation | `tbl_ai_jobs` | dédoublonnage, reprise, couverture de tous les écrivains | **Étendue** (pas de seconde file) : `dedupe_key` unique, `run_after`, 5 déclencheurs SQL |
| Mise à jour auto | uniquement à la publication | suspension, suppression, prix, stock, admin web | Déclencheurs sur `tbl_product` (toutes les sources d'écriture) |
| Texte long | colonnes 255 | colonnes larges | `p_description`, `p_short_description`, `p_feature` → `TEXT` |
| Candidats > 400 produits | limite 400 | recherche indexée | `api_smart_search` interroge l'index puis recharge les produits dans les tables principales |
| Règle de visibilité du Python | `p_is_active` seul | alignement | Corrigée (`p_is_active OU actif`) dans `search.py`, `db.py`, `recommendations.py`, `cli.py`… |
| Recherche sémantique / visuelle | code Python, service arrêté | service actif, version unique de vecteurs | **Non activée** (voir §7) |
| Nettoyage des orphelins | rien | script | `scripts/cleanup-product-orphans.php` (simulation par défaut) |

## 2. Schéma cible

`nouru_product_search_index` — clé primaire `product_id` (une ligne par produit)
`boutique_id`, `boutique_name`, `tcat_id/mcat_id/ecat_id`, `category_path`, `brand`, `condition_state` (new/used/refurbished/unknown), `title`, `search_text` (MEDIUMTEXT normalisé), `keywords`, `language`, `price_value`, `currency`, `price_usd`, `in_stock`, `is_public`, `boutique_active`, `index_version`, `content_hash`, `status` (pending/indexed/failed/stale), `attempts`, `error_message`, `indexed_at`, `created_at`, `updated_at`.
Index : FULLTEXT `(title, search_text, keywords)`, `(is_public, in_stock, price_usd)`, `boutique_id`, `(tcat_id, mcat_id, ecat_id)`, `brand`, `(status, updated_at)`.

> Le prix, le stock et la visibilité de l'index sont un **instantané pour filtrer**. Les valeurs renvoyées au client sont relues dans `tbl_product` à chaque réponse (`shr_products`).

`tbl_ai_jobs` (existante) gagne `dedupe_key` (UNIQUE, `type:produit`, présente tant que le job est ouvert) et `run_after` ; deux déclencheurs gèrent la clé automatiquement, y compris pour le worker Python.
`nouru_search_synonyms`, `nouru_attribute_definitions` : voir le fichier SQL.

## 3. Mécanisme de synchronisation

1. Toute écriture sur `tbl_product` (application, site web, admin, script) déclenche `trg_product_search_ai/au/ad` : un job `search_index` est inséré avec `ON DUPLICATE KEY UPDATE` → **un seul job ouvert par produit**. L'`UPDATE` ne déclenche que si une colonne utile à la recherche change (pas pour les compteurs de vues).
2. Le job est traité : (a) tout de suite après une publication ou une action du vendeur (budget 0,3–0,4 s, jamais bloquant), (b) au passage des recherches (0,5 s), (c) par `php scripts/search-index-worker.php --once` (planificateur Windows) ou en continu.
3. Traitement : lecture des tables principales → document normalisé → `INSERT … ON DUPLICATE KEY UPDATE` (idempotent) → job `done`.
4. Échec : job `retry` avec `last_error` et attente 30 s, 60 s, 120 s ; après 3 essais `failed` (le produit déjà indexé reste cherchable, statut `stale`). Une tâche « processing » abandonnée depuis 15 min est reprise.
5. Un produit modifié pendant son traitement repart en file (`updated_at > started_at`) : aucune modification perdue.
6. Texte ou photo modifiés → un job `product_index` (embeddings IA, Python) est créé, une seule fois ; l'indexation initiale d'un produit déjà vectorisé n'en crée pas.
7. Suppression : l'index et les données dérivées (embeddings, vecteurs, métadonnées IA) sont retirés ; les données du produit et ses photos ne sont jamais touchées par ce mécanisme.

## 4. Fichiers

Ajoutés : `api_php/_product_search.php`, `api_php/migrations/2026_10_10_product_search_foundation.sql` et `.rollback.sql`, `scripts/apply-search-migration.php`, `scripts/search-index-rebuild.php`, `scripts/search-index-worker.php`, `scripts/cleanup-product-orphans.php`, `api_php/tests/product_search_test.php`, ce document.
Modifiés : `api_php/api_smart_search.php` (candidats via l'index, `in_stock`, méta `search`), `api_php/_recommendation_engine.php` (paramètre `$onlyIds`, additif), `api_php/_ai_pipeline_hook.php` (dédoublonnage + traitement immédiat), `api_php/ajax_products_admin.php` (traitement immédiat après suspension/édition/suppression), `ai_services/db.py` (le worker Python ignore `search_index`, respecte `run_after`, enqueue dédoublonné), `ai_services/search.py`, `recommendations.py`, `cli.py`, `index_all_products.py`, `reindex_product_images.py` (règle de visibilité alignée).

## 5. Appliquer en local (XAMPP / phpMyAdmin)

1. Démarrer Apache et MySQL. **Sauvegarde** : `php nouru_/app/scripts/backup-mysql.php` (ou phpMyAdmin → Exporter).
2. Appliquer : `php nouru_/app/scripts/apply-search-migration.php` (idempotent). Alternative phpMyAdmin : onglet SQL → importer `2026_10_10_product_search_foundation.sql` (les `DELIMITER $$` sont pris en charge).
3. Vérifier : `php nouru_/app/scripts/apply-search-migration.php --check`.
4. Remplir l'index : `php nouru_/app/scripts/search-index-rebuild.php --dry-run` puis `php nouru_/app/scripts/search-index-rebuild.php`, puis `--verify`.
5. Planifier le worker (planificateur de tâches Windows, toutes les minutes) : `php nouru_/app/scripts/search-index-worker.php --once`.
6. Retour arrière : `php nouru_/app/scripts/apply-search-migration.php --rollback` (les colonnes élargies ne sont pas rétrécies : cela couperait du texte).
7. MySQL 8 en production : retirer `IF NOT EXISTS` des `ADD COLUMN` (le script d'application gère l'idempotence) ; ne jamais lancer une migration en production sans sauvegarde et répétition sur une copie.

## 6. Tests exécutés (10 octobre 2026)

`php nouru_/app/api_php/tests/product_search_test.php` → **62 réussis, 0 échoué, 3 non exécutés**. Les écritures se font sur une base de test copiée (`kimrah_search_test`, supprimée à la fin) ; les contrôles sur la vraie base sont en lecture seule.
Couvert : schéma, index FULLTEXT, déclencheurs, création, dédoublonnage (3 modifications = 1 job), compteur de vues sans job, normalisation, accents et casse, synonymes, fautes de frappe, préfixes, suspension / réactivation (règle `p_is_active OU actif`), stock nul (épuisé ≠ supprimé), filtres de prix et devises, suppression et données dérivées, échec → retry → réussite, échec définitif, reprise des tâches abandonnées, modification pendant traitement, réindexation idempotente, cohérence index ↔ tables principales (86/86, prix, devises, stock, visibilité), API publique inchangée, produits suspendus jamais renvoyés.
Régression : `live_pro_test.php` (panier, commande réelle, stock) → 54 réussis, 0 échoué avec les déclencheurs actifs ; `tsc` : 0 erreur.
**Non exécutés** : publication réelle via `publish_product.php` (écrirait un vrai produit) ; recherche sémantique et visuelle (service Python arrêté : aucune preuve de fonctionnement) ; panier/commande hors `live_pro_test.php`.

## 7. Problèmes ouverts et suite

1. **Recherche sémantique / visuelle non activée** : démarrer le service (`python -m ai_services.api_server`, `python -m ai_services.worker`), vérifier les dépendances (`requirements.txt`), traiter les 13 jobs `product_index` en attente, puis tester réellement `api_ai_search.php`.
2. **Quatre structures de vecteurs** : choisir une seule (recommandé : `tbl_product_embeddings`, déjà alimentée) avant de brancher la recherche hybride ; ne pas supprimer les autres sans décision.
3. **Moteur vectoriel** : pour < 100 000 produits, cosinus en mémoire (numpy) suffit en production sur un seul serveur ; au-delà, FAISS ou un moteur dédié. Modèle multilingue conseillé pour le français/lingala : `paraphrase-multilingual` / `clip-ViT-B-32-multilingual-v1`. Recherche hybride cible : score FULLTEXT + similarité + filtres métier.
4. **`p_condition` détourné** et **galerie avec IP fixes** : migrer vers des champs dédiés (état du produit) et des chemins relatifs ; non fait (touche l'application et la publication).
5. **Prix en texte** (`varchar(10)`), **pas de `boutique_id`**, **pas d'ordre de photos** : à traiter dans un lot dédié ; l'index porte déjà `price_value`, `boutique_id` en instantané.
6. **Variantes sans prix ni stock propres** : le stock « vendable » reste `p_qty` global.
7. **Visibilité des boutiques `actif = 0`** : décision métier à prendre ; l'index la stocke (`boutique_active`) sans l'appliquer.
8. **Catégories erronées** : plusieurs produits (ex. iPhone dans « Robes femmes ») sont mal classés ; la recherche reflète ces catégories.
9. **FULLTEXT** : `innodb_ft_min_token_size = 3` (mots de 1–2 lettres ignorés, traités par LIKE) ; pas de recherche de sous-chaînes arbitraires ; les synonymes et fautes de frappe sont gérés par le code, pas par l'index.
10. Orphelins existants (photos 51, tailles 283, couleurs 340, attributs 34, vecteurs 35) : `scripts/cleanup-product-orphans.php` (simulation) puis `--apply` après sauvegarde.
11. **Index de recherche et boutiques supprimées** : les produits sans boutique correspondante (1) restent indexés avec `boutique_id` vide.

---

# Phase 2 — Stabilisation, qualité des données, recherche IA (10 octobre 2026)

## B1. Défauts trouvés et corrigés

| Gravité | Défaut (reproduit) | Correction |
|---|---|---|
| Élevée | Modifier tailles, couleurs, attributs, métadonnées IA ou le **nom d'une catégorie** ne mettait pas l'index à jour (texte périmé) | 12 déclencheurs de plus (migration `2026_10_10_search_index_v2`) : même file, même dédoublonnage, `CONTINUE HANDLER` (une écriture commerciale n'est jamais bloquée), aucune récursion (ils n'écrivent que dans `tbl_ai_jobs`) |
| Élevée | `api_ai_search.php?mode=image` transmettait une **URL libre** au service IA, qui la téléchargeait (SSRF) ; le service lisait aussi **n'importe quel chemin absolu** du disque | Mode fermé (410, passer par `api_visual_search.php`) ; côté Python : fichiers limités au projet, téléchargement limité aux hôtes autorisés (`NOURU_IMAGE_HOSTS`), 10 Mo max, 40 Mpx max (bombe de décompression), formats image vérifiés |
| Élevée | Une requête mal encodée (accents Windows-1252) donnait une **réponse vide** (HTTP 200 sans JSON) | Conversion en UTF-8 + `JSON_INVALID_UTF8_SUBSTITUTE` |
| Moyenne | « moins de 500 » comparait **500 USD à 500 CDF** ; le tri par prix comparait des devises différentes | Conversion dans une devise commune ; devise lue dans la requête ($, USD, FC, CDF, €), sinon celle de l'application, sinon 5 000 et plus = CDF |
| Moyenne | Le classement ajoutait la popularité/récence au score texte (un produit populaire peu pertinent passait devant) | Tri par paliers de pertinence texte ; popularité seulement pour départager |
| Moyenne | « 256 Go », « 256go », « 256 GB » ne se trouvaient pas entre eux | Unités normalisées (Go/GB, To/TB, Mo/MB, mAh, pouces) — index v2 |
| Moyenne | Requête à plusieurs mots : si un seul produit contenait tous les mots, les autres produits pertinents disparaissaient | Fusion « tous les mots » (prioritaires) + « une partie des mots » |
| Moyenne | « iphone » ou « samsung » ne sont pas des synonymes de « téléphone » dans les deux sens | Synonymes à sens unique (`bidirectional = 0`) : « téléphone » trouve les iPhone, « iphone » ne renvoie pas tous les téléphones |
| Moyenne | Recherche par photo : limitée aux 500 produits récents et renvoyait **30 produits quel que soit le score** | Tous les produits ; seuil de similarité (≥ 0,70 et à moins de 0,25 du meilleur) mesuré sur le catalogue |
| Moyenne | Photos temporaires de recherche visuelle laissées sur le disque si la requête était interrompue | Purge des fichiers de plus d'une heure |
| Moyenne | Fiche produit : URL d'images avec l'**IP d'un poste de développement** renvoyées telles quelles (cassées en production, l'application ne les corrigeait qu'en mode développement) | `product_media_url` les resservit depuis le serveur courant (sans modifier la base) |
| Faible | Le worker Python laissait une tâche « processing » bloquée s'il était arrêté | Reprise automatique de toutes les tâches abandonnées depuis 15 min |

## B2. Service IA Python

**Cause de la panne** : le service n'était simplement jamais démarré (aucun lancement automatique). Dépendances présentes et compatibles : Python 3.14.5, torch 2.12 (CPU), sentence-transformers 5.5, FastAPI 0.136 ; modèle `clip-ViT-B-32` déjà en cache (1,2 Go). Écoute sur **127.0.0.1:8088** uniquement, jeton `X-Api-Token` exigé (lu dans `ai_services/.env`, jamais affiché). Premier appel lent (~10 s, chargement du modèle), ensuite moins d'une seconde.

Démarrer / arrêter (Windows, PowerShell) :

```
powershell -ExecutionPolicy Bypass -File nouru_\app\ai_services\start-ai.ps1   # API + worker ; ne relance rien si le port est occupé
powershell -ExecutionPolicy Bypass -File nouru_\app\ai_services\stop-ai.ps1    # arrête uniquement les processus ai_services
```

Journaux : `ai_services/logs/api_server.*.log`, `worker.*.log`. Les 13 tâches d'embeddings en attente ont été traitées : 85 produits ont un vecteur, 72 un vecteur d'image ; 10 produits publics n'ont pas de vecteur d'image (8 photos absentes du disque : robe.jpg, sac.jpg…, 2 chemins corrompus : produits 261 et 271).
Routes vérifiées : `/health`, `/search/text`, `/similar/{id}` (vide si le produit n'a pas de vecteur), `/search/image` (voir B5).
Si le service est arrêté : la recherche texte fonctionne normalement (disjoncteur de 60 s, délai maximum de 1,5 s) — testé.

## B3. Structures vectorielles — audit (aucune suppression)

| Structure | Lignes | Modèle / dimension | Écrit par | Lu par | État |
|---|---|---|---|---|---|
| `tbl_product_embeddings` | 85 | CLIP `clip-ViT-B-32`, 512, texte + image (JSON) | `ai_services` (worker, pipeline) | `ai_services/search.py` → `api_ai_search.php`, `api_visual_search.php`, assistant | **à jour** (10/10/2026) |
| `tbl_product_vectors` | 101 (35 orphelins) | `all-MiniLM-L6-v2`, 384 (+ image) | scripts racine `generate_product_vectors.py`, `generate_all_image_embeddings.py` | site web : `ajax_autocomplete_smart.php`, services Python racine (port 8000 : `search_api.py`, `api_search_v2.py`…) | figé depuis janvier 2026 |
| `tbl_product.search_embedding` | 66 | binaire 2 048 octets | `analyse-product.py` | `ajax_autocomplete_smart.php`, `api_search_v2.py`, `search_ai.py` | figé |
| `product_embeddings` | 0 | — | aucun code actif trouvé | aucun | vide |
| `tbl_image_search_features` | 0 (clé étrangère vers `tbl_product`) | — | aucun code actif trouvé | scripts de test | vide |

Les vecteurs CLIP (512) et MiniLM (384) **ne sont pas comparables** (modèles et dimensions différents).

**Décision proposée** : `tbl_product_embeddings` devient la structure canonique (déjà alimentée par le pipeline, texte et image dans le même espace ; jusqu'à environ 100 000 produits, le calcul en mémoire suffit ; reconstructible avec `python -m ai_services.index_all_products`). Migration sûre : (1) basculer l'autocomplétion du site web vers l'API 8088 ; (2) vérifier pendant un mois que plus rien ne lit les autres structures ; (3) archiver puis supprimer `product_embeddings` et `tbl_image_search_features` (vides), puis `tbl_product_vectors` et `search_embedding` — **uniquement avec votre autorisation**. Retour arrière : sauvegarde SQL ; tous les vecteurs sont recalculables.

## B4. Recherche texte — évaluation (`php nouru_/app/scripts/search-eval.php`)

Résultats attendus définis à partir des produits réellement présents (aucun produit créé). Précision@5 moyenne : **0,44 avant → 0,58 après** les corrections ; 10 requêtes sur 10 trouvent au moins un produit attendu ; « Samsung Galaxy A55 » (absent du catalogue) renvoie 0 résultat au lieu de produits sans rapport.

## B5. Recherche sémantique et visuelle — décision

- **Sémantique texte : désactivée par défaut** (`NOURU_SEMANTIC_SEARCH=off`). Mesure : en mode hybride, la précision@5 tombe à 0,51 et « Samsung Galaxy A55 » renvoie 28 produits sans rapport. CLIP ViT-B-32 comprend mal le français et ses similarités texte–texte sont trop resserrées (0,80 à 0,90 même sans rapport). Le code est prêt : modes `off | fallback | hybrid`, poids `NOURU_SEMANTIC_WEIGHT` (12), délai `NOURU_SEMANTIC_TIMEOUT_MS` (1 500) ; jamais appelée pour un titre ou un SKU exact ; produits toujours relus dans les tables principales (visibilité, prix, stock).
  Pour l'activer utilement : modèle texte multilingue aligné sur CLIP (`clip-ViT-B-32-multilingual-v1`, environ 540 Mo) — **non téléchargé** : le disque C: n'a que 4,5 Go libres (99 % plein). À décider.
- **Visuelle : opérationnelle et testée** — la photo de l'iPhone 15 retrouve le produit #274 en premier, puis les autres iPhone. Formats JPEG/PNG/WebP vérifiés sur le contenu (finfo), 8 Mo max côté PHP, fichier temporaire supprimé, seuil de similarité. Limite : un produit sans photo exploitable (10 cas) n'est pas trouvable par photo.

## B6. Qualité des données

- **Catégories** : `php nouru_/app/scripts/category-anomalies.php` (simulation) → **53 anomalies** (20 de confiance élevée, 14 moyenne, 19 faible : noms de test comme « Ghgu » ou « l Category Name », et catégories absentes de l'arbre : tablettes, lingerie, thermomètres). Rapport CSV dans `storage/reports/`. Seules les lignes marquées « oui » par un administrateur sont appliquées : `--apply=<csv> --backup-verified`, avec un journal JSON de retour arrière (`--rollback=<journal> --backup-verified`). Les commandes ne référencent pas la catégorie : l'historique est préservé. Le reclassement à l'unité reste possible dans l'admin existant (`admin/product-edit.php`).
- **`p_condition`** : double usage constaté — 46 produits y ont un **texte « Conditions d'utilisation / garantie »** (formulaires web `admin/product-add|edit.php`, `boutique/admin_fin/*`, `offre_special.php`, affiché tel quel par `boutique/views/*`) ; 16 produits publiés depuis l'application y ont un **JSON** (tailles, couleurs, galerie, miniature, devise, grossiste) lu par `ajax_product_detail.php` et `ajax_products_admin.php`. Conséquence : les pages web affichent du JSON brut pour les produits publiés depuis l'application. **Plan (non appliqué)** : (1) nouvelle colonne `p_media_json` (ou les tables existantes `tbl_product_photo`, `tbl_product_size`, `tbl_product_color`) ; (2) écriture aux deux endroits pendant la transition ; (3) lecteurs : nouvelle source d'abord, `p_condition` JSON ensuite ; (4) migration des 16 lignes avec contrôle (photos, tailles, couleurs identiques) ; (5) seulement après vérification, `p_condition` redevient le texte de garantie.
- **URL avec IP locale** : 16 photos principales, 16 galeries JSON et 1 photo, sur 6 adresses de postes de développement (10.121…, 10.151…, 10.16…, 10.29…, 10.30…, 192.168.1.36). Aucune réécriture en base : le catalogue (`shr_media_url`) et désormais la fiche produit les resservent depuis le serveur courant. Stratégie cible : chemins relatifs (`nouru_/app/src/uploads/...`) en base et une base d'URL par environnement.

## B7. Boutiques `actif = 0` (aucun statut modifié)

Usage constaté : valeur par défaut **0** à la création ; `actif = 1` est exigé par la **liste des boutiques** (`api_boutiques_mobile.php`), la **page boutique** (`api_boutique_detail.php`), le **suivi d'une boutique** et l'autocomplétion web ; `ajax_boutiques_inactives.php` montre au propriétaire ses boutiques inactives. Le catalogue, la recherche, le panier et les commandes **n'en tiennent pas compte** : 8 produits de boutiques inactives sont visibles et achetables, mais leur page boutique répond « introuvable ». Le sens le plus probable est « boutique validée / publiée », sans certitude.

**Question à l'administrateur** : une boutique `actif = 0` est-elle « en attente de validation » (ses produits doivent alors être masqués du catalogue et de la recherche) ou seulement « non mise en avant » (sa page doit alors s'ouvrir) ?

## B8. Orphelins

`php nouru_/app/scripts/cleanup-product-orphans.php` (simulation par défaut) : 743 lignes (photos 51, tailles 283, couleurs 340, attributs 34, vecteurs MiniLM 35) rattachées à des produits supprimés ; **aucun** de ces produits n'apparaît dans une commande ; seule clé étrangère : `tbl_image_search_features → tbl_product`. Suppression seulement avec `--apply --backup=<sauvegarde.sql>` (fichier de moins de 24 h contenant `tbl_product`). Commandes, paiements, retours, avis, activité des lives et favoris ne sont jamais touchés.

## B9. Page de publication

Contrôle **visuel non effectué** : aucun émulateur ni appareil connecté (`adb devices` vide) et aucun development build disponible sur ce poste. Revue du code : bouton principal hors de la zone de défilement et au-dessus de la barre système (SafeAreaView bas), défilement compatible avec le clavier. Corrigé : centrage du titre (espaceur de 40 = taille du bouton), zones tactiles élargies (`hitSlop`) des puces de devise/commission (38 → ~46 dp) et du bouton « retirer la photo ». À vérifier sur un petit Android : photo principale (150 px), lisibilité des libellés de 13,5 px.

## B10. Tests (exécutés le 10/10/2026)

`php nouru_/app/api_php/tests/product_search_test.php` → **96 réussis, 0 échoué, 2 non exécutés** (base de test isolée `kimrah_search_test`, supprimée à la fin ; contrôles en lecture seule sur la vraie base et l'API). Nouveaux contrôles : tables liées, renommage de catégorie, unités, SKU exact, synonymes à sens unique, produit ancien parmi 450 récents, pagination sans doublon, requête mal encodée, contrat JSON, dégradation IA (service injoignable en moins d'une seconde, disjoncteur), hybride, titre exact sans IA, recherche par photo (#274 en premier), SSRF fermé, faux fichier image refusé, publication incomplète refusée sans écriture.

**Non exécutés** : publication complète (écrirait un produit) ; panier et commande — `live_pro_test.php` crée une commande dans la base de développement et n'a pas été relancé. Pour l'exécuter sans risque : copier la base (`mysqldump kimrah | mysql kimrah_test`), servir une copie du projet dont `style/admin/inc/config.php` pointe vers `kimrah_test` (second `VirtualHost` XAMPP), puis `php nouru_/app/api_php/tests/live_pro_test.php http://<hôte-de-test>`.

## B11. Sauvegardes, migrations, retour arrière

- Sauvegardes : `backups/mysql/kimrah-pre-search-2026-10-10.sql` (phase 1), `backups/mysql/kimrah-pre-search-v2-2026-10-10.sql` (avant la phase 2).
- Migration ajoutée : `2026_10_10_search_index_v2.sql` (+ `.rollback.sql`). `php scripts/apply-search-migration.php` applique les deux migrations dans l'ordre, `--check` vérifie (17 déclencheurs), `--rollback` annule dans l'ordre inverse ; après un retour arrière : `php scripts/search-index-rebuild.php`.
- Index reconstruit en v2 (86/86), sans relancer les embeddings IA.

## B12. Risques de l'environnement (hors code, à traiter en priorité)

1. **MySQL s'arrête brutalement et redémarre en « crash recovery »** plusieurs fois par jour depuis le 8/10 ; le journal InnoDB signale des pages « dans le futur » (incohérence entre `ibdata1` et les fichiers de journal, typique d'une suppression manuelle des `ib_logfile*`). Risque de corruption. Recommandé : sauvegarde complète, `mysqlcheck --all-databases`, puis reconstruction propre planifiée (export → nouveau dossier `data` → import).
2. `tbl_payment` et `tbl_payment_boutique` sont en **MyISAM** (pas de transactions : une commande interrompue peut rester partielle) et étaient marquées « crashed » ; `CHECK TABLE` les donne aujourd'hui OK. Passage en InnoDB à planifier (touche les commandes : décision requise).
3. **Disque C: plein à 99 %** (4,5 Go libres) : cause probable d'arrêts de MySQL/Apache ; libérer de l'espace avant tout téléchargement de modèle.
4. Lancer MySQL, Apache et le service IA depuis le panneau XAMPP ou `start-ai.ps1`, pas depuis un terminal temporaire : sa fermeture arrête le processus brutalement.

## B13. Décisions attendues de l'administrateur (toutes tranchées le 12/10/2026 — voir phase 3)

1. Sens de `tbl_boutiques.actif` (question B7).
2. Validation des reclassements du rapport de catégories (colonne « valide »).
3. Autorisation de la stratégie vectorielle canonique et de l'archivage des structures vides (B3).
4. Téléchargement d'un modèle multilingue (~540 Mo) après libération d'espace disque (B5).
5. Migration de `p_condition` (B6) et passage des tables de paiement en InnoDB (B12).
6. Suppression des 743 lignes orphelines (B8).

---

# Phase 3 — Décisions de l'administrateur appliquées (12 octobre 2026)

Sauvegarde préalable : `backups/mysql/kimrah-avant-etapes-2026-10-12.sql` (11 Mo, contient `tbl_product`). Chaque changement de structure a sa migration et son fichier `.rollback.sql` dans `api_php/migrations/`.

## C1. Boutique `actif = 0` = « en attente de validation » → produits masqués

Décision : oui. Règle unique : un produit est public si `(p_is_active = 1 OR actif = 1)` **et** aucune boutique du même nom n'a `actif = 0`. Un produit sans boutique correspondante reste visible. **Aucun statut de boutique modifié.**

Appliquée dans : `shr_products` (accueil, catalogue, recherche texte, sémantique et par photo), index de recherche (`is_public`), fiche produit, liste paginée, catégories (compteurs et couvertures), page boutique, compteurs de la liste des boutiques, favoris, assistant IA, produits d'un live côté spectateurs, ajout au panier (`add_to_cart_ajax.php`), service IA Python (`search.py`, `recommendations.py`). À la commande (`api_mobile_orders.php`), un article d'une boutique en attente est **refusé explicitement** (409, `code: shop_pending`) au lieu d'être retiré en silence.
Déclencheur `trg_boutique_search_au` (migration `2026_10_12_shop_validation_visibility.sql`) : quand une boutique est validée ou suspendue, ses produits repassent dans la file d'indexation — l'index suit sans intervention.
Résultat : 8 produits masqués (#85, 86, 108, 110, 114, 151, 258, 259), fiche produit « introuvable », absents de l'accueil et de la recherche ; `search-index-rebuild.php --verify` : 0 écart.
Limite : le propriétaire d'une boutique en attente ne voit plus ses produits sur la fiche publique ; il les gère toujours depuis son espace vendeur (`ajax_products_admin.php`).

## C2. Reclassement des catégories

Fichier validé : `storage/reports/category-anomalies-20261010-valide.csv` (l'original est conservé). Validées : les 20 lignes de confiance élevée et 13 des 14 de confiance moyenne, avec deux corrections : les ordinateurs (#127, #143 ThinkPad, #157) vont en « PC Portable Bureau » plutôt que « Gamer » ; la montre « de luxe pour femme » (#163) n'est **pas** reclassée (il n'existe pas de catégorie Montres Femme). **33 produits reclassés**, catégories principale / intermédiaire / finale cohérentes, index mis à jour. Retour arrière : `php scripts/category-anomalies.php --rollback=storage/reports/category-changes-20261012-222007.json --backup-verified`.
Correction : la lecture du CSV ignorait la colonne `product_id` à cause du BOM ajouté pour Excel — corrigé.
Restent pour l'administrateur : 19 lignes « faible » (noms de test, catégories absentes de l'arbre) + #163.

## C3. Structures vectorielles vides archivées

`product_embeddings` et `tbl_image_search_features` (0 ligne, aucune référence dans le code PHP/Python) renommées `archive_20261012_*` — pas supprimées. Migration `2026_10_12_archive_empty_vectors.sql` (+ rollback).

## C4. Orphelins supprimés

743 lignes supprimées par `cleanup-product-orphans.php --apply --backup=…` (sauvegarde vérifiée) ; nouvelle simulation : 0. Commandes, paiements, retours, avis, lives et favoris non touchés.

## C5. `p_condition` migré vers `p_media_json`

Migration `2026_10_12_product_media_json.sql` : nouvelle colonne `p_media_json` ; les 16 JSON (galerie, tailles, couleurs, gros, devise) y sont déplacés et `p_condition` redevient vide pour ces produits → les pages web n'affichent plus de JSON brut comme « État / Garantie ».
Lecteurs (`ajax_product_detail.php` via `product_media_data()`, `ajax_products_admin.php`) : `p_media_json` d'abord, ancien JSON de `p_condition` ensuite. Écrivain (`publish_product.php`) : écrit `p_media_json` ; à l'édition, `p_condition` n'est vidé que s'il contenait l'ancien JSON (le texte de garantie saisi sur le web est conservé).
Contrôle : réponses de la fiche produit des 16 produits **identiques octet pour octet** avant/après (photos, tailles, couleurs, gros). Non testé : publication réelle depuis l'application (écrirait un produit).

## C6. Paiements en InnoDB

`tbl_payment` (62 lignes) et `tbl_payment_boutique` (123) : essai sur copie (CHECKSUM identique, `ROLLBACK` fonctionnel), puis migration `2026_10_12_payment_innodb.sql`. Après : moteur InnoDB, CHECKSUM identiques à l'avant, `CHECK TABLE` OK, aucune donnée écrite.

## C7. Espace disque

Libéré de 4,5 à 11,6 Go : cache npm, `android/app/build`, journaux Apache (`access.log` 3,7 Go ; les 5 000 dernières lignes conservées dans `*.recent.txt`). Le dossier Temp n'a pas été nettoyé. Constat : l'espace libre est redescendu à 7,9 Go dans la soirée sans croissance des journaux, de la base ni du projet — un autre logiciel du poste consomme le disque. Recommandé : rotation des journaux Apache (`rotatelogs`).

## C8. Modèle multilingue — installé, mesuré, **hybride laissé désactivé**

- Téléchargé : `sentence-transformers/clip-ViT-B-32-multilingual-v1` (520 Mo, dans `ai_services/.cache`). Le protocole « xet » de Hugging Face restait bloqué à 0 octet ; téléchargement refait en HTTP classique (`HF_HUB_DISABLE_XET=1`).
- Intégration : `NOURU_AI_TEXT_MODEL` (config.py) — encodeur du texte seulement ; les images restent en `clip-ViT-B-32` (même espace 512d, vecteurs image conservés). `HF_HUB_OFFLINE=1` : le service ne contacte plus Internet au démarrage. `/health` affiche `text_model`.
- 85 vecteurs texte recalculés (`python -m ai_services.reembed_texts`, 91 s). Sauvegarde des anciens : `backups/mysql/tbl_product_embeddings-clip-texte-2026-10-12.sql`.
- Mesure (`scripts/search-eval.php`, après reclassements) : texte seul **0,62** (contre 0,58 avant les reclassements), hybride **0,57** et « Samsung Galaxy A55 » (absent) renvoie 29 produits. Scores bruts : texte↔texte écrasés entre 0,80 et 0,98 (« tondeuse à gazon » → 0,98 sur le produit « Hgh ») avec des produits « aimants » (#263, #113) en tête de toutes les requêtes ; texte↔photo correct pour ordinateurs, téléphones et voitures mais pas pour montre, sac et chaussures, et le hors-sujet (≈ 0,22) chevauche le pertinent (0,23–0,27) : aucun seuil fiable.
- **Décision : `NOURU_SEMANTIC_SEARCH` reste `off`** (règle : n'activer que si la précision augmente). La recherche par photo n'est pas concernée et reste opérationnelle.
- Pistes : noms et descriptions réels (les noms de test faussent les vecteurs), puis un modèle texte↔texte dédié (`paraphrase-multilingual-MiniLM-L12-v2`, ≈ 470 Mo) pour la partie sémantique, en gardant CLIP pour les photos.
- Retour arrière : retirer `NOURU_AI_TEXT_MODEL` et `HF_HUB_OFFLINE` de `ai_services/.env`, relancer `python -m ai_services.reembed_texts`, redémarrer le service.

## C9. Tests (12/10/2026)

`php api_php/tests/product_search_test.php` → **100 réussis, 0 échoué, 2 non exécutés** (publication réelle, panier/commande sur base de développement). Nouveaux contrôles : boutique mise en attente → produits hors de l'index et de la recherche, puis visibles de nouveau après validation (déclencheur) ; visibilité de la vraie base conforme à la nouvelle règle. `php -l` sur tous les fichiers PHP modifiés, `py_compile` sur les fichiers Python modifiés. Reste à l'administrateur : 20 lignes de catégories (C2) et la stratégie de stockage des URL d'images (B6).

---

# Phase 4 — Autocomplétion, moteur et recommandations personnalisées (13 octobre 2026)

Sauvegarde préalable : `backups/mysql/kimrah-pre-search-v3-2026-10-13.sql` (index de recherche + journal des recherches).

## D1. Index v3 (publication intelligente)
Migration `2026_10_13_search_index_v3.sql` (+ rollback) : `display_title` (titre d'origine, accents conservés, pour afficher les suggestions), `city` (ville de la boutique, sinon du propriétaire ; aussi ajoutée au texte cherchable), `has_image`, `published_at` (première date connue — `tbl_product.date_publication` est en réalité une date de **modification**, mise à jour automatiquement). Le déclencheur `trg_boutique_search_au` réindexe aussi les produits quand la **ville** d'une boutique change. Création / modification / suppression restent synchronisées par les déclencheurs existants (vérifié par les tests).

## D2. Autocomplétion (`api_search_suggest.php` + `_search_suggest.php`, lecture seule)
- **Suggestions** dès la première lettre : complétions tirées des titres réels (« rob » → robe, robe élégante ; « sac a » → sac à main), recherches populaires **nettoyées** (mot incomplet du journal comme « che » / « chem » écarté, nom de boutique écarté, recherche sans produit écartée), historique du client, synonymes (terme canonique : « ordi » → ordinateur). Faute en cours de frappe corrigée (« chausr » → chaussures). Contexte « dans <catégorie> » quand une catégorie représente ≥ 60 % des produits (masqué s'il répète la suggestion). **Jamais une suggestion sans produit public.**
- **Boutiques** validées : nom correspondant ou plusieurs produits correspondants ; initiales, badge vérifié (actif = 1), spécialité · ville.
- **Produits** : 6 aperçus (photo, prix converti dans la devise du client côté app) ; si assez de produits ont les mots dans leur titre, seuls ceux-là sont montrés ; photo, stock et catégories préférées du client départagent.
- **Tendances** : 30 derniers jours, locales (« Tendances à Kinshasa ») si la ville est connue, sinon « Tendances sur Nourú » ; singulier/pluriel fusionnés.
- **Performance** : vérifications de schéma remplacées (`SHOW TABLES` / `information_schema` coûtaient 10 à 55 ms chacune sur MariaDB — gain aussi pour l'accueil et la recherche) ; caches fichier de 5 min (vocabulaire, populaires, tendances, comptages). Mesuré : calcul serveur ≈ 20 ms ; HTTP local médiane 59 ms, p95 140 ms.

## D3. Interface (app)
`src/components/search/SearchSuggestOverlay.tsx` — écran plein écran ouvert en touchant la barre de l'accueil, conforme à la maquette : champ + Annuler, « Par photo », « Demander à Nourú IA », suggestions (partie tapée en clair, complétion en gras, flèche « compléter »), BOUTIQUES, PRODUITS + « Voir les résultats », TENDANCES numérotées, recherches récentes (stockées sur l'appareil, effaçables). Délai de frappe 120 ms, réponses mises en mémoire (retour arrière instantané), réponses périmées ignorées, message et nouvel essai si le serveur ne répond pas. Valider ouvre la page de résultats existante ; l'accueil ne lance plus une recherche complète à chaque lettre. Vérifié dans Chrome à 390 px (pas d'appareil disponible).

## D4. Moteur de recherche
- Normalisation corrigée partout (`nouru_search_fold`) : sans l'extension intl, « téléphone » devenait « t l phone » dans le journal et « t el ephone » dans les centres d'intérêt.
- Mot en cours de frappe traité comme un préfixe ; mots très courts (« ch », « t-sh ») cherchés sans FULLTEXT.
- Personnalisation du classement : à pertinence égale, les goûts du client (catégories, boutiques, budget) puis le contexte départagent.
- Journal : ville enregistrée ; les tests et évaluations envoient `X-Nouru-No-Log` (accepté en local uniquement) et ne faussent plus les tendances. Précision@5 inchangée : 0,62.

## D5. Recommandations personnalisées
- **Nouveaux visiteurs** : avant, « Recommandés » était trié par la seule tendance (liste identique pour tous) et n'était même pas affiché aux anonymes. Désormais : classement « contexte » (popularité amortie, qualité, proximité, recherches de la session) + exploration propre à chaque visiteur, stable dans la journée.
- **Diversité** : une même catégorie (–12 %) ou boutique (–8 %) répétée est pénalisée en tête de liste.
- **Signaux** : favoris (`favories`) pris en compte ; affinité par famille de catégories (intermédiaire, principale) ; **budget en USD** (avant, 45 000 CDF et 45 USD étaient comparés comme le même prix) ; historique plafonné ; produit déjà acheté écarté de « Pour vous ».
- **Fiche produit** : produits liés classés par proximité de catégorie, prix proche (USD), mots communs, popularité, goûts du client, ≤ 3 par boutique ; **les produits des boutiques en attente en sont désormais exclus** (oubli de la phase 3).

## D6. Tests
- `php api_php/tests/search_suggest_personalization_test.php` → **56 réussis, 0 échoué** (base isolée `kimrah_suggest_test`, supprimée à la fin) : index v3, suggestions, fautes, synonymes, contexte de catégorie, boutiques, tendances et nettoyage du journal, historique, absence de hors sujet et de boutiques en attente, performances, personnalisation (deux profils, diversité, favoris, achat, budget USD, nouveaux visiteurs), produits liés, API réelle en lecture seule.
- `php api_php/tests/product_search_test.php` → **100 réussis, 0 échoué, 2 non exécutés** (inchangés).
- `scripts/search-eval.php` : précision@5 = 0,62 (inchangée) ; `npx tsc --noEmit` : 0 erreur.

## D7. Limites connues
1. Le journal contient d'anciennes recherches lancées par les évaluations (« chaussures moins de 20 dollars », « chaussures confortables »…) : elles apparaissent dans les tendances. Non supprimées (suppression de données à autoriser).
2. Qualité des données visible dans l'autocomplétion : types de boutique incohérents (@toteka « Loisirs, Culture & Création »), prix de test (11 CDF), photos manquantes, noms de test.
3. Écran de recherche branché sur la barre de l'accueil ; la barre de la page de résultats garde son fonctionnement actuel.
4. Recherche sémantique IA toujours désactivée (mesure de la phase 3).
5. Tendances et comptages en cache 5 minutes : une nouvelle tendance apparaît avec ce délai.

---

# Phase 5 — Problèmes restants corrigés (13 octobre 2026)

## E1. Journal des recherches nettoyé
234 lignes générées par les évaluations et tests (10–12/10 : aucun client connecté, une session par requête) supprimées par `scripts/cleanup-test-search-queries.sql` ; sauvegarde `backups/mysql/nouru_search_queries-avant-nettoyage-2026-10-13.sql`. Conservées : les frappes humaines progressives (12/10 23:28–23:31, 13/10). Les tendances reflètent désormais de vraies recherches.

## E2. Qualité des données (sans modifier les fiches des vendeurs)
- Migration `2026_10_13_search_index_quality.sql` : `quality_score` (0–100) et `quality_flags` dans l'index. La présence **réelle** du fichier photo est vérifiée sur le disque (`has_image` ne se fie plus au simple nom de fichier).
- Les fiches complètes passent devant à pertinence égale (autocomplétion, recherche, recommandations, Nourú IA).
- Spécialité des boutiques déduite de leurs produits réellement vendus (le type déclaré à l'inscription est souvent faux).
- Rapport administrateur : `php scripts/catalog-quality-report.php` → `storage/reports/catalog-quality-AAAAMMJJ.csv` (fiche par fiche, correction à faire) + liste des boutiques au type incohérent. Au 13/10 : 61 prix < 0,50 USD, 15 noms non descriptifs, 15 sans description, 12 photos introuvables, 3 sans catégorie ; 7 boutiques au type incohérent.

## E3. Page de résultats
Sa barre de recherche ouvre le même écran d'autocomplétion (avec la recherche en cours) ; « Demander à Nourú IA » y est disponible.

## E4. Recherche sémantique
Nouveau modèle texte↔texte téléchargé (`paraphrase-multilingual-MiniLM-L12-v2`, 470 Mo) et mesuré hors ligne : il comprend les intentions (« tenue pour un mariage » → la robe) mais, sur ce catalogue (fiches de test sans description), sa précision reste inférieure au moteur texte et une fiche quasi vide (« Montre dorée ») attire des requêtes sans rapport (« tondeuse à gazon » 0,81), même avec correction des « hubs » (CSLS). **Décision : recherche sémantique laissée désactivée** ; la compréhension des intentions est assurée par Nourú IA (occasions, destinataires). À réévaluer quand les fiches auront de vraies descriptions (`scripts/search-eval.php`).

## E5. Tendances immédiates
Les caches de l'autocomplétion sont invalidés par horodatage (`cache/stamp_index` au changement du catalogue, `cache/stamp_queries` à chaque recherche journalisée) : une nouvelle tendance ou un nouveau produit apparaît tout de suite (la durée de 30 min n'est plus qu'une sécurité). Correction au passage : des octets NUL avaient été insérés dans `_search_suggest.php`.

## E6. Nourú IA
Voir `docs/NOURU_IA.md`.

## E7. Tests (13/10/2026)
`search_suggest_personalization_test.php` → **81 réussis, 0 échoué** ; `product_search_test.php` → **100 réussis, 0 échoué, 2 non exécutés** ; `search-eval.php` : 0,62 ; `tsc` : 0 erreur ; écran de Nourú IA vérifié dans Chrome à 390 px (bulles, frappe progressive, cartes, « moins cher » qui garde le fil).
