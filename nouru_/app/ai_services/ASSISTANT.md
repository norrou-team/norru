# 🔷 NOURU AI Shopping Assistant — Documentation Technique

> Conseiller d'achat intelligent intégré à la plateforme eCommerce **NOURU**.
> Transforme une intention utilisateur en **meilleure décision d'achat possible**,
> exclusivement à partir des produits réellement présents dans la base NOURU.

---

## 0. Prompt systeme officiel NOURU AI

Le comportement officiel de NOURU AI est centralise dans :

`ai_services/nouru_ai_prompt.py`

Version active : `2026-06-04`.

Ce prompt definit l'identite de NOURU AI, les modes intelligents, les regles
anti-hallucination et la priorite absolue : comprendre l'intention avant toute
action. Le routeur `agents.py` applique cette doctrine sans casser le moteur
catalogue existant.

Endpoint d'audit :

```http
GET /assistant/system
GET /nouru_/app/api_php/api_ai_assistant.php?mode=system
```

Chaque reponse de `POST /assistant` expose maintenant aussi :

- `assistant_name`
- `system_prompt_version`
- `mode`
- `mode_description`
- `policy`

Ces champs permettent a l'app mobile et au backoffice de verifier quel mode a
ete choisi et quelles regles de securite conversationnelle sont appliquees.

---

## 1. Vision

NOURU AI Assistant n'est **pas** un simple affichage de produits. C'est un
**moteur de décision** qui se comporte comme :

- 🛒 Amazon + conseiller humain
- 🎯 Expert en vente assistée
- 🧠 Moteur de recommandation avancé
- 💬 Chat d'accompagnement d'achat

### Garanties strictes (anti-hallucination)

| Règle | Implémentation |
|-------|----------------|
| ❌ Jamais inventer de produit | Récupération via recherche vectorielle sur `tbl_product` uniquement |
| ❌ Jamais inventer de prix | Prix lus depuis `tbl_product.p_current_price` |
| ❌ Jamais inventer de caractéristique | Métadonnées lues depuis `tbl_product_ai_metadata` |
| ❌ Jamais supposer un stock | Stock lu depuis `tbl_product.p_qty` |
| ✅ Toujours basé sur NOURU | Aucun appel à un LLM externe par défaut |

---

## 2. Architecture

```mermaid
flowchart LR
    A["📱 App React Native\nAssistantScreen.tsx"] -->|POST q, budget| B["aiAssistant.ts"]
    B -->|HTTP JSON| C["api_php/api_ai_assistant.php\n(proxy + image_url)"]
    C -->|POST /assistant| D["FastAPI\napi_server.py"]
    D --> E["assistant.py\n(moteur de conseil)"]
    E -->|search_text| F["search.py\n(cosine vectoriel)"]
    E -->|fetch_products_enriched| G["db.py → MySQL kimrah"]
    G --> H[("tbl_product\ntbl_rating\ntbl_product_ai_metadata\ncategories")]
```

### Couches

| Couche | Fichier | Rôle |
|--------|---------|------|
| UI | `src/screens/AssistantScreen.tsx` | Chat conseiller, cartes 🥇🥈🥉, comparaison, conseil |
| Client | `src/api/aiAssistant.ts` | Typage + appel HTTP `askAssistant()` |
| Proxy | `api_php/api_ai_assistant.php` | Pont app↔Python + résolution des URLs d'images |
| API | `ai_services/api_server.py` | Endpoint `POST /assistant` (FastAPI) |
| Moteur | `ai_services/assistant.py` | Intention → récup → filtre → score → recommandation |
| Recherche | `ai_services/search.py` | Similarité cosinus sur embeddings |
| Données | `ai_services/db.py` | `fetch_products_enriched()` (prix, note, avis, stock…) |

---

## 3. Pipeline de décision (7 étapes)

L'algorithme suit exactement la logique métier demandée :

1. **Analyse d'intention** — `analyze_intent(query)`
   Extrait : type de produit, usage, budget (min/max + devise), genre, marque,
   style, priorités implicites, mots-clés, niveau de confiance.
2. **Recherche** — `search.search_text()` → candidats classés par pertinence.
3. **Enrichissement** — `db.fetch_products_enriched()` → prix, ancien prix,
   stock, catégorie, note moyenne, nombre d'avis, volume vendu, métadonnées IA.
4. **Filtrage** — par budget + pertinence ; relâchement intelligent si aucun
   produit ne respecte le budget exact.
5. **Scoring** — score composite `[0..100]` repondéré selon les priorités.
6. **Recommandation** — 🥇 meilleur global, 🥈 économique, 🥉 premium.
7. **Rendu** — réponse structurée + markdown au **format obligatoire**.

### Formule de score composite

```
composite = 100 × (
      w_relevance   · relevance      // similarité vectorielle (cosine)
    + w_value       · value          // rapport qualité/prix
    + w_rating      · rating/5       // note clients
    + w_quality     · quality/100    // score métadonnées IA
    + w_popularity  · log(ventes)    // popularité
    + w_review_conf · log(avis)      // fiabilité de la note
) / Σw
```

Les poids `w_*` sont **repondérés dynamiquement** selon les priorités détectées
(ex. « pas cher » → +poids `value` ; « performance » → +poids `relevance`).

---

## 4. Contrat d'API

### `POST /assistant` (FastAPI) — `POST /nouru_/app/api_php/api_ai_assistant.php` (app)

**Requête**

```json
{
  "q": "un téléphone pour la photo à moins de 500$",
  "top_k": 24,
  "budget_max": 500,
  "budget_min": null
}
```

**Réponse (`status: "ok"`)**

```json
{
  "status": "ok",
  "intent": {
    "raw_query": "...", "product_type": "électronique",
    "usage": ["photo"], "brand": null, "style": null,
    "priorities": ["photo", "prix"],
    "budget_min": null, "budget_max": 500, "currency": "USD",
    "keywords": ["téléphone", "photo"], "confidence": "high"
  },
  "shortlist": [ { "product_id": 12, "name": "...", "price": 480, "image_url": "...", "rating": 4.5, "reviews": 20, "sold": 8, "boutique": "...", "composite": 87.4 } ],
  "best":    { "...": "produit recommandé" },
  "budget":  { "...": "alternative économique" },
  "premium": { "...": "option premium" },
  "expert_tip": "Pour la photo, privilégiez un bon capteur…",
  "relaxed_budget": false,
  "answer": "🔍 **Analyse de votre besoin :** …"
}
```

**Autres statuts**

| `status` | Signification | Comportement UI |
|----------|---------------|-----------------|
| `need_clarification` | Demande trop vague | Affiche le message + invite à préciser |
| `no_match` | Aucun produit pertinent | Propose des alternatives proches |
| `error` | Service IA indisponible | Message d'erreur convivial |

---

## 5. Format de réponse obligatoire (`answer`)

Le champ `answer` respecte **strictement** le gabarit métier :

```
🔍 Analyse de votre besoin
📦 Produits trouvés
⚖️ Comparaison rapide
🏆 Recommandation
🥈 Alternative économique
🥉 Option premium
💡 Conseil d'expert
```

L'app affiche par défaut une version **enrichie en cartes** (images, notes,
boutiques, CTA « Voir le produit »). Le markdown `answer` reste disponible pour
les intégrations tierces (chat, support, web).

---

## 6. Intégration dans l'app (app-wide)

L'assistant est accessible **partout** dans l'app :

- **Bouton flottant** ✨ (en bas à droite, badge `IA`) sur tous les écrans à barre d'onglets.
- **Menu rapide** → entrée « Assistant IA » en première position.
- Ouverture d'un produit recommandé → bascule vers la fiche produit existante.

Fichier d'intégration : `src/navigation/RootTabs.tsx`
(`showAssistant`, `AssistantScreen`, FAB `assistantFab`).

---

## 7. Schéma de données utilisé

| Table | Colonnes consommées |
|-------|---------------------|
| `tbl_product` | `p_id, p_name, p_short_description, p_current_price, p_old_price, p_qty, p_featured_photo, nom_boutique, sku, mcat_id, p_is_active` |
| `tbl_rating` | `p_id, rating` → `AVG(rating)`, `COUNT(*)` |
| `tbl_product_ai_metadata` | `product_type, style, brand_detected, gender_target, quality_score` |
| `categories` | `id, nom` (catégorie principale) |
| `tbl_order` | `product_id, quantity` (best-effort, volume vendu) |
| `tbl_product_embeddings` | embeddings texte/image pour la recherche |

---

## 8. Lancement & exploitation

### Démarrer le micro-service IA

```powershell
cd C:\xampp\htdocs\00\htdocs\EVANTO\KIMRAH\nouru_\app
python -m ai_services.api_server
# ou : uvicorn ai_services.api_server:app --host 0.0.0.0 --port 8088
```

### Tester l'endpoint directement

```powershell
curl -X POST "http://127.0.0.1:8088/assistant" `
  -H "Content-Type: application/json" `
  -d '{ "q": "un laptop pour le gaming", "top_k": 24 }'
```

### Tester via le proxy PHP (XAMPP)

```
POST http://localhost/00/htdocs/EVANTO/KIMRAH/nouru_/app/api_php/api_ai_assistant.php
Body: { "q": "des écouteurs avec bonne autonomie" }
```

### Variables d'environnement (`ai_services/.env`)

| Variable | Défaut | Rôle |
|----------|--------|------|
| `NOURU_DB_HOST/PORT/NAME/USER/PASS` | XAMPP local | Connexion MySQL `kimrah` |
| `NOURU_API_HOST` | `127.0.0.1` | Hôte FastAPI |
| `NOURU_API_PORT` | `8088` | Port FastAPI |
| `NOURU_API_TOKEN` | *(vide)* | Auth `X-Api-Token` (prod) |
| `NOURU_AI_MODEL` | `clip-ViT-B-32` | Modèle d'embeddings |

> Le proxy PHP lit `NOURU_API_HOST`, `NOURU_API_PORT`, `NOURU_API_TOKEN`
> via `getenv()` ; définissez-les côté Apache/PHP en production.

---

## 9. Sécurité & robustesse

- ✅ Le proxy PHP n'accepte que `POST` et exige un champ `q` non vide.
- ✅ Le moteur ne renvoie **que** des produits actifs (`p_is_active = 1`).
- ✅ `fetch_products_enriched()` est résilient : si `tbl_order` diffère selon
  l'installation, le volume vendu retombe à `0` sans casser le conseil.
- ✅ Aucune donnée n'est inventée : produit absent de la base ⇒ ignoré.
- ✅ Le client TS ne lève jamais : il renvoie toujours un `AssistantResult`.
- ✅ Timeout client 30 s, proxy 25 s, gestion d'indisponibilité explicite.

---

## 10. Évolutions possibles (optionnelles)

- 🔁 Personnalisation par historique utilisateur (produits vus/achetés).
- 📈 Pondération par tendances et best-sellers temps réel.
- 🖼️ Conseil multimodal (image → recherche `search_image`).
- 🌍 Réponses multilingues (FR/EN/Lingala/Swahili) via `I18nContext`.
- 🤖 Couche LLM optionnelle pour reformuler le conseil (sans ajouter de produit),
  activable par variable d'environnement, contrainte aux produits fournis.

---

*Documentation NOURU AI Shopping Assistant — Production Ready.*
