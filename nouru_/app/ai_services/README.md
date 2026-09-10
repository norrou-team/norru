# NOURU AI Services

Pipeline IA déclenché automatiquement à la publication d'un produit dans
l'app React Native **NOURU** (`nouru_/app`). Génère des embeddings CLIP
(texte + image), extrait des métadonnées intelligentes (couleur, type, style,
tags), journalise tout dans `tbl_system_events` et expose une API de recherche
sémantique pour le mobile.

> Tout est contenu dans `nouru_/app/ai_services/` — aucun fichier hors de
> ce dossier (sauf 3 hooks PHP minimaux dans `nouru_/app/api_php/` et
> l'ajout du `require_once` dans `publish_product.php` racine).

---

## 1. Vue d'ensemble

```
┌────────────────────┐  publish    ┌──────────────────────┐
│ App RN NOURU       │ ──────────► │ publish_product.php  │
│ PublishProductScrn │             │  + _ai_pipeline_hook │
└────────────────────┘             └──────────┬───────────┘
                                              │ INSERT
                                              ▼
                            ┌─────────────────────────────────┐
                            │ tbl_product (produit créé)      │
                            │ tbl_ai_jobs   (job enfilé)      │
                            │ tbl_system_events (log)         │
                            └────────────────┬────────────────┘
                                             │ poll
                                             ▼
                       ┌─────────────────────────────────────┐
                       │ ai_services.worker (Python)         │
                       │  → embeddings.py (CLIP)             │
                       │  → metadata.py (couleur,type,tags)  │
                       │  → pipeline.py (orchestration)      │
                       └────────────────┬────────────────────┘
                                        │
                                        ▼
                    tbl_product_embeddings + tbl_product_ai_metadata
                                        │
                                        ▼
                       ┌─────────────────────────────────────┐
                       │ ai_services.api_server (FastAPI)    │
                       │  /search/text  /search/image        │
                       │  /similar/{id}                      │
                       └────────────────┬────────────────────┘
                                        ▲
                                        │ proxy
                       ┌────────────────┴────────────────────┐
                       │ api_ai_search.php  ⇆  App RN        │
                       │                       (aiSearch.ts) │
                       └─────────────────────────────────────┘
```

---

## 2. Tables créées (`schema.sql`)

| Table | Rôle |
|---|---|
| `tbl_product_embeddings` | Vecteurs texte + image (JSON, dim 512), statut, modèle |
| `tbl_product_ai_metadata` | Couleur dominante, type, style, genre, tags, marque |
| `tbl_system_events` | Journal système (`product_created`, `embedding_generated`, `indexing_done`, `ai_failed`) |
| `tbl_ai_jobs` | File d'attente fiable avec retries pour traitement asynchrone |

Importer :

```powershell
cd C:\xampp\htdocs\00\htdocs\EVANTO\KIMRAH\nouru_\app\ai_services
& "C:\xampp\mysql\bin\mysql.exe" -u root kimrah < schema.sql
```

---

## 3. Installation

```powershell
cd C:\xampp\htdocs\00\htdocs\EVANTO\KIMRAH\nouru_\app\ai_services
Set-ExecutionPolicy -Scope Process -ExecutionPolicy Bypass
.\install.ps1
copy .env.example .env
notepad .env   # ajuster mot de passe MySQL si besoin
```

L'installation :
- crée un venv `.venv` local au dossier ;
- installe PyTorch CPU + sentence-transformers + FastAPI + mysql-connector ;
- au premier appel à `embed_text`/`embed_image`, le modèle CLIP est
  téléchargé dans `ai_services/.cache/` (~150 Mo).

---

## 4. Lancer les services

Dans 2 terminaux (à laisser ouverts en dev — utiliser NSSM en prod) :

> ⚠️ **Important** : lancer `python -m ai_services.<module>` depuis le dossier
> **`nouru_/app`** (le parent), PAS depuis `ai_services/`. Sinon Python ne
> trouve pas le package : `ModuleNotFoundError: No module named 'ai_services'`.

```powershell
# Terminal 1 : worker qui consomme tbl_ai_jobs
cd C:\xampp\htdocs\00\htdocs\EVANTO\KIMRAH\nouru_\app
.\ai_services\.venv\Scripts\python.exe -m ai_services.worker
```

```powershell
# Terminal 2 : API HTTP pour la recherche
cd C:\xampp\htdocs\00\htdocs\EVANTO\KIMRAH\nouru_\app
.\ai_services\.venv\Scripts\python.exe -m ai_services.api_server
```

Vérification : `http://127.0.0.1:8088/health` → `{ "ok": true, "model": "clip-ViT-B-32", "dim": 512 }`

---

## 5. Flux automatique lors d'une publication produit

1. L'app RN appelle `publish_product.php`.
2. Le produit est inséré dans `tbl_product`.
3. `_ai_pipeline_hook.php`  :
   - insère un job dans `tbl_ai_jobs` ;
   - logue `product_created` dans `tbl_system_events` ;
   - notifie l'API Python (best-effort, timeout 400 ms — non bloquant).
4. Le **worker** Python prend le job (verrouillage atomique `FOR UPDATE`) :
   - génère le `text_embedding` (nom + description + features + catégorie + boutique) ;
   - génère le `image_embedding` à partir de `p_featured_photo` ;
   - upsert dans `tbl_product_embeddings` ;
   - extrait couleur dominante (KMeans), type, style, genre, marque, tags ;
   - upsert dans `tbl_product_ai_metadata` ;
   - logue `embedding_generated` puis `indexing_done`.
5. Le produit est immédiatement disponible pour :
   - **recherche texte** : `POST /search/text { "q": "..." }`
   - **recherche image** : `POST /search/image { "source": "..." }`
   - **produits similaires** : `GET /similar/{product_id}`

En cas d'échec : `status='failed'` ou `retry` → retraité jusqu'à
`max_attempts` (3 par défaut) et `ai_failed` journalisé.

---

## 6. CLI utile

```powershell
# Réindexation manuelle d'un produit
python -m ai_services.cli process --product-id 1234

# Enfiler sans bloquer
python -m ai_services.cli enqueue --product-id 1234

# Réindexer TOUS les produits actifs
python -m ai_services.cli reindex-all

# Test recherche
python -m ai_services.cli search-text --q "robe rouge été" --top 10
python -m ai_services.cli similar --product-id 1234
```

---

## 7. Intégration côté React Native

Helper TypeScript prêt à l'emploi : `src/api/aiSearch.ts`

```ts
import { aiSearchByText, aiSearchByImage, aiSimilarProducts } from "./api/aiSearch";

const textResponse = await aiSearchByText("baskets blanches homme", 20);
const imageResponse = await aiSearchByImage("https://.../photo.jpg", 20);
const similarResponse = await aiSimilarProducts(productId, 12);

if (textResponse.ok) {
  const hits = textResponse.results;
}
// ok=false/degraded=true means that the AI service is unavailable; do not
// present an empty array as a successful AI result.
```

L'endpoint est aussi déclaré dans `productsEndpoints.ts → aiSearch`.

---

## 8. Variables d'environnement

Configurées dans `ai_services/.env` (modèle dans `.env.example`).

| Variable | Défaut | Rôle |
|---|---|---|
| `NOURU_DB_HOST/PORT/NAME/USER/PASS` | localhost/3306/kimrah/root/(vide) | MySQL |
| `NOURU_AI_MODEL` | `clip-ViT-B-32` | modèle sentence-transformers |
| `NOURU_AI_DIM` | `512` | dimension vecteur |
| `NOURU_AI_DEVICE` | `cpu` | `cuda` si GPU |
| `NOURU_API_HOST/PORT` | 127.0.0.1 / 8088 | API FastAPI interne |
| `NOURU_API_TOKEN` | (vide) | Si défini, requis dans header `X-Api-Token` |
| `NOURU_WORKER_POLL` | `2.0` | intervalle polling (s) |
| `NOURU_WORKER_MAX_RETRIES` | `3` | retries max par job |

---

## 9. Sécurité & bonnes pratiques (déjà implémentées)

- Hook PHP encapsulé dans try/catch — la publication ne plante jamais si la
  pile IA est en panne.
- Notification HTTP best-effort (timeout 400 ms) → pas de blocage UI.
- Worker = job queue atomique (`SELECT … FOR UPDATE`) → pas de double
  traitement même avec plusieurs workers.
- Token API (`X-Api-Token`) recommandé en prod pour `api_server`.
- Pas d'analytique utilisateur : `tbl_analytics_events` n'est **jamais**
  touché par ce flux (conformément au cahier des charges).
- Embeddings L2-normalisés → similarité cosinus = produit scalaire (rapide).
- Cache mémoire 60s dans `search.py` pour éviter de relire la base à chaque
  requête (< 100 000 produits). Au-delà : migrer vers FAISS / Milvus / pgvector.

---

## 10. Améliorations futures suggérées

- Remplacer le cache numpy par **FAISS** (HNSW) dès > 100k produits.
- Ré-embedder automatiquement quand `p_description` ou image principale
  change (trigger MySQL ou colonne `ai_dirty` mise à 1 sur UPDATE).
- Modèle multilingue `clip-ViT-B-32-multilingual-v1` pour Swahili/Lingala.
- Détection NSFW via `Falconsai/nsfw_image_detection` (à brancher dans
  `metadata.py` → `nsfw_flag`).
- Ranking hybride : combiner score cosinus + popularité + récence + boutique
  premium.
- Endpoint `/search/multimodal` qui mixe texte + image (moyenne pondérée
  des deux vecteurs) — déjà préfiguré dans `similar_to_product`.
- Job `reindex` programmé (cron Windows) chaque nuit pour rattraper les
  vieux produits sans embeddings.

---

## 11. Arborescence finale

```
nouru_/app/
├── ai_services/                      ← TOUT EST ICI
│   ├── __init__.py
│   ├── api_server.py                 (FastAPI : /search /similar /index)
│   ├── cli.py                        (outils ligne de commande)
│   ├── config.py                     (DB, modèle, chemins)
│   ├── db.py                         (MySQL pool + upserts + queue)
│   ├── embeddings.py                 (CLIP text + image)
│   ├── metadata.py                   (couleur, type, style, tags)
│   ├── pipeline.py                   (orchestration complète + logs)
│   ├── worker.py                     (daemon consommateur de tbl_ai_jobs)
│   ├── search.py                     (similarité cosinus en mémoire)
│   ├── schema.sql                    (4 tables SQL prêtes à importer)
│   ├── requirements.txt
│   ├── install.ps1                   (installation Windows en un clic)
│   ├── .env.example
│   └── README.md                     (ce fichier)
│
├── api_php/
│   ├── _ai_pipeline_hook.php         (hook après publish_product)
│   └── api_ai_search.php             (proxy mobile → FastAPI)
│
└── src/api/
    └── aiSearch.ts                   (client TS pour l'app RN)
```
