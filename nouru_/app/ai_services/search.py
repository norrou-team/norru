"""
NOURU AI Services - Recherche par similarité vectorielle.

Stockage : embeddings JSON dans tbl_product_embeddings.
Pour <100 000 produits : cosine en mémoire (numpy) suffit.
Au-delà : prévoir FAISS / Milvus / pgvector.
"""
from __future__ import annotations

import json
import time
from typing import Any, Optional

import numpy as np

from . import config, db
from .embeddings import embed_image, embed_text


_CACHE: dict[str, Any] = {"loaded_at": 0, "items": []}
CACHE_TTL = 60  # secondes


def _load_index() -> list[dict]:
    """Charge tous les embeddings ready en mémoire avec petit TTL cache."""
    if (time.time() - _CACHE["loaded_at"]) < CACHE_TTL and _CACHE["items"]:
        return _CACHE["items"]
    sql = """
        SELECT e.product_id, e.text_embedding, e.image_embedding,
               p.p_name, p.p_current_price, p.p_featured_photo, p.nom_boutique
        FROM tbl_product_embeddings e
        JOIN tbl_product p ON p.p_id = e.product_id
        WHERE e.status = 'ready' AND p.p_is_active = 1
    """
    items: list[dict] = []
    with db.cursor() as cur:
        cur.execute(sql)
        for row in cur.fetchall():
            t = np.array(json.loads(row["text_embedding"]),  dtype=np.float32) if row["text_embedding"]  else None
            i = np.array(json.loads(row["image_embedding"]), dtype=np.float32) if row["image_embedding"] else None
            items.append({
                "product_id": row["product_id"],
                "text_vec":   t,
                "image_vec":  i,
                "meta": {
                    "p_name": row["p_name"],
                    "p_current_price": row["p_current_price"],
                    "p_featured_photo": row["p_featured_photo"],
                    "nom_boutique": row["nom_boutique"],
                },
            })
    _CACHE["items"] = items
    _CACHE["loaded_at"] = time.time()
    return items


def search_text(query: str, top_k: int = 20) -> list[dict]:
    q = np.array(embed_text(query), dtype=np.float32)
    return _rank(q, kind="text", top_k=top_k)


def search_image(source: str, top_k: int = 20) -> list[dict]:
    v = embed_image(source)
    if v is None:
        return []
    return _rank(np.array(v, dtype=np.float32), kind="image", top_k=top_k)


def similar_to_product(product_id: int, top_k: int = 12) -> list[dict]:
    items = _load_index()
    target = next((it for it in items if it["product_id"] == product_id), None)
    if not target:
        return []
    # Combine text + image si dispo
    vecs = [v for v in (target["text_vec"], target["image_vec"]) if v is not None]
    if not vecs:
        return []
    q = np.mean(np.stack(vecs), axis=0)
    q = q / (np.linalg.norm(q) + 1e-9)
    results = _rank(q, kind="both", top_k=top_k + 1)
    return [r for r in results if r["product_id"] != product_id][:top_k]


def _rank(q: np.ndarray, kind: str, top_k: int) -> list[dict]:
    items = _load_index()
    scored: list[tuple[float, dict]] = []
    for it in items:
        score = -1.0
        if kind == "text" and it["text_vec"] is not None:
            score = float(np.dot(q, it["text_vec"]))
        elif kind == "image" and it["image_vec"] is not None:
            score = float(np.dot(q, it["image_vec"]))
        elif kind == "both":
            vecs = [v for v in (it["text_vec"], it["image_vec"]) if v is not None]
            if vecs:
                v = np.mean(np.stack(vecs), axis=0)
                v = v / (np.linalg.norm(v) + 1e-9)
                score = float(np.dot(q, v))
        if score > -1.0:
            scored.append((score, it))
    scored.sort(key=lambda x: -x[0])
    return [
        {"product_id": it["product_id"], "score": round(s, 4), **it["meta"]}
        for s, it in scored[:top_k]
    ]
