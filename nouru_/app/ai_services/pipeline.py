"""
NOURU AI Services - Pipeline complet d'indexation d'un produit.

Étapes (cf. cahier des charges) :
  2. génération text_embedding + image_embedding (CLIP)
  3. stockage dans tbl_product_embeddings
  4. extraction métadonnées → tbl_product_ai_metadata
  5. log dans tbl_system_events (chaque sous-étape)
  6. produit dispo pour recherche / recommandation
"""
from __future__ import annotations

import time
import traceback
from typing import Any

from loguru import logger

from . import config, db
from .embeddings import embed_image, embed_text
from .metadata import analyze_product


def process_product(product_id: int) -> dict[str, Any]:
    """Traite un produit de bout en bout. Renvoie un résumé."""
    t_total = time.perf_counter()
    summary: dict[str, Any] = {"product_id": product_id, "steps": {}}

    product = db.fetch_product(product_id)
    if not product:
        db.log_event("ai_failed", product_id=product_id, status="error",
                     message="product_not_found")
        raise ValueError(f"product {product_id} not found")

    boutique_id = product.get("boutique_id")  # rare ; on garde nullable
    text_corpus = _build_text_corpus(product)
    main_image = product.get("p_featured_photo")

    # ---- 2.A texte ----
    t0 = time.perf_counter()
    text_vec = None
    text_err = None
    try:
        text_vec = embed_text(text_corpus)
    except Exception as e:
        text_err = f"text_embedding_failed: {e}"
        logger.exception(text_err)
    dt = int((time.perf_counter() - t0) * 1000)
    summary["steps"]["text_embedding_ms"] = dt
    db.log_event(
        "embedding_generated",
        product_id=product_id, boutique_id=boutique_id,
        status="success" if text_vec else "warning",
        message="text embedding ok" if text_vec else (text_err or "text embedding skipped"),
        duration_ms=dt,
        details={"kind": "text", "dim": len(text_vec) if text_vec else 0},
    )

    # ---- 2.B image ----
    t0 = time.perf_counter()
    image_vec = None
    image_err = None
    try:
        if main_image:
            image_vec = embed_image(main_image)
        else:
            image_err = "no_main_image"
    except Exception as e:
        image_err = f"image_embedding_failed: {e}"
        logger.exception(image_err)
    dt = int((time.perf_counter() - t0) * 1000)
    summary["steps"]["image_embedding_ms"] = dt
    db.log_event(
        "embedding_generated",
        product_id=product_id, boutique_id=boutique_id,
        status="success" if image_vec else "warning",
        message="image embedding ok" if image_vec else (image_err or "image embedding skipped"),
        duration_ms=dt,
        details={"kind": "image", "source": main_image, "dim": len(image_vec) if image_vec else 0},
    )

    # ---- 3) stockage embeddings ----
    db.upsert_embedding(
        product_id=product_id,
        text_vec=text_vec,
        image_vec=image_vec,
        model_name=config.MODEL_NAME,
        embedding_dim=config.EMBEDDING_DIM,
        source_image=main_image,
        status="ready" if (text_vec or image_vec) else "failed",
        error=text_err or image_err,
    )

    # ---- 4) métadonnées IA ----
    t0 = time.perf_counter()
    meta = {}
    try:
        meta = analyze_product(text_corpus, main_image)
        db.upsert_ai_metadata(product_id, meta)
    except Exception as e:
        logger.exception(e)
        db.log_event("ai_failed", product_id=product_id, status="warning",
                     message=f"metadata_failed: {e}")
    dt = int((time.perf_counter() - t0) * 1000)
    summary["steps"]["metadata_ms"] = dt
    summary["metadata"] = meta

    # ---- 5/6) indexation terminée ----
    total_ms = int((time.perf_counter() - t_total) * 1000)
    summary["total_ms"] = total_ms
    db.log_event(
        "indexing_done",
        product_id=product_id, boutique_id=boutique_id,
        status="success",
        message="product indexed and ready for AI search",
        duration_ms=total_ms,
        details={
            "has_text_embedding": bool(text_vec),
            "has_image_embedding": bool(image_vec),
            "model": config.MODEL_NAME,
            **{k: v for k, v in summary["steps"].items()},
        },
    )
    return summary


def _build_text_corpus(p: dict) -> str:
    """Concatène les champs sémantiques pour l'embedding texte."""
    parts = [
        p.get("p_name") or "",
        p.get("p_short_description") or "",
        p.get("p_description") or "",
        p.get("p_feature") or "",
        p.get("category_name") or "",
        p.get("nom_boutique") or "",
    ]
    return " \n ".join(s for s in parts if s).strip()


# ----------------------------------------------------------------------
def safe_process(product_id: int) -> dict[str, Any]:
    """Wrapper qui n'élève aucune exception (utilisé par le worker)."""
    try:
        return {"ok": True, "result": process_product(product_id)}
    except Exception as e:
        logger.error(traceback.format_exc())
        db.log_event("ai_failed", product_id=product_id, status="error",
                     message=str(e)[:480])
        return {"ok": False, "error": str(e)}
