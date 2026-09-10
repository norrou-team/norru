"""
NOURU AI Services - Accès base de données MySQL (kimrah).

Connection pool simple + helpers pour les tables IA.
"""
from __future__ import annotations

import json
from contextlib import contextmanager
from typing import Any, Iterable, Optional

import mysql.connector
from mysql.connector import pooling

from . import config

_POOL: Optional[pooling.MySQLConnectionPool] = None


def _get_pool() -> pooling.MySQLConnectionPool:
    global _POOL
    if _POOL is None:
        _POOL = pooling.MySQLConnectionPool(
            pool_name="nouru_ai_pool",
            pool_size=5,
            host=config.DB_HOST,
            port=config.DB_PORT,
            user=config.DB_USER,
            password=config.DB_PASS,
            database=config.DB_NAME,
            charset=config.DB_CHARSET,
            collation="utf8mb4_unicode_ci",
            autocommit=True,
        )
    return _POOL


@contextmanager
def get_conn():
    conn = _get_pool().get_connection()
    try:
        yield conn
    finally:
        conn.close()


@contextmanager
def cursor(dict_rows: bool = True):
    with get_conn() as conn:
        cur = conn.cursor(dictionary=dict_rows)
        try:
            yield cur
        finally:
            cur.close()


# ----------------------- Produits -----------------------

def fetch_product(product_id: int) -> Optional[dict[str, Any]]:
    """Renvoie le produit + nom de catégorie feuille pour enrichir l'embedding."""
    sql = """
        SELECT p.p_id, p.p_name, p.p_description, p.p_short_description, p.p_feature,
               p.p_featured_photo, p.nom_boutique, p.mcat_id, p.tcat_id, p.ecat_id,
               b.id AS boutique_id,
               COALESCE(e.ecat_name, m.mcat_name, t.tcat_name, '') AS category_name
        FROM tbl_product p
        LEFT JOIN tbl_top_category t ON t.tcat_id = p.tcat_id
        LEFT JOIN tbl_mid_category m ON m.mcat_id = p.mcat_id
        LEFT JOIN tbl_end_category e ON e.ecat_id = p.ecat_id
        LEFT JOIN tbl_boutiques b ON b.nom_boutique = p.nom_boutique
        WHERE p.p_id = %s
        LIMIT 1
    """
    with cursor() as cur:
        cur.execute(sql, (product_id,))
        return cur.fetchone()


def fetch_products_enriched(product_ids: list[int]) -> dict[int, dict[str, Any]]:
    """
    Récupère en lot les données marchandes nécessaires au conseil d'achat :
    prix, ancien prix, stock, catégorie, marque/style détectés (métadonnées IA),
    note moyenne, nombre d'avis et volume vendu.

    Renvoie un dict { product_id: {...} } strictement basé sur la base NOURU.
    Aucune donnée n'est inventée : un produit absent de la base est ignoré.
    """
    if not product_ids:
        return {}
    ids = [int(pid) for pid in product_ids if int(pid) > 0]
    if not ids:
        return {}
    placeholders = ",".join(["%s"] * len(ids))

    sql = f"""
        SELECT
            p.p_id,
            p.p_name,
            p.p_short_description,
            p.p_description,
            p.p_current_price,
            p.p_old_price,
            p.p_qty,
            p.p_featured_photo,
            p.nom_boutique,
            p.sku,
            c.nom                              AS category_name,
            m.product_type                     AS product_type,
            m.style                            AS style,
            m.brand_detected                   AS brand_detected,
            m.gender_target                    AS gender_target,
            m.quality_score                    AS quality_score,
            IFNULL(ROUND(r.avg_rating, 2), 0)  AS avg_rating,
            IFNULL(r.total_reviews, 0)         AS total_reviews,
            0                                  AS sold_count
        FROM tbl_product p
        LEFT JOIN categories c
               ON c.id = p.mcat_id
        LEFT JOIN tbl_product_ai_metadata m
               ON m.product_id = p.p_id
        LEFT JOIN (
            SELECT p_id, AVG(rating) AS avg_rating, COUNT(*) AS total_reviews
            FROM tbl_rating
            GROUP BY p_id
        ) r ON r.p_id = p.p_id
        WHERE p.p_id IN ({placeholders})
          AND p.p_is_active = 1
    """
    out: dict[int, dict[str, Any]] = {}
    with cursor() as cur:
        cur.execute(sql, tuple(ids))
        for row in cur.fetchall():
            out[int(row["p_id"])] = row

    # Volume vendu : best-effort (le schéma de tbl_order peut varier selon l'install).
    try:
        with cursor() as cur:
            cur.execute(
                f"""
                SELECT product_id, COALESCE(SUM(quantity), 0) AS sold_count
                FROM tbl_order
                WHERE product_id IN ({placeholders})
                GROUP BY product_id
                """,
                tuple(ids),
            )
            for row in cur.fetchall():
                pid = int(row["product_id"])
                if pid in out:
                    out[pid]["sold_count"] = int(row["sold_count"] or 0)
    except Exception:
        # Table/colonnes absentes : on conserve sold_count=0 sans casser le conseil.
        pass

    return out


# ----------------------- Embeddings -----------------------

def upsert_embedding(
    product_id: int,
    text_vec: Optional[list[float]],
    image_vec: Optional[list[float]],
    model_name: str,
    embedding_dim: int,
    source_image: Optional[str],
    status: str = "ready",
    error: Optional[str] = None,
) -> None:
    text_json  = json.dumps(text_vec)  if text_vec  is not None else None
    image_json = json.dumps(image_vec) if image_vec is not None else None
    text_norm  = _l2_norm(text_vec)
    image_norm = _l2_norm(image_vec)

    sql = """
        INSERT INTO tbl_product_embeddings
            (product_id, text_embedding, image_embedding, embedding_dim,
             model_name, text_norm, image_norm, source_image, status, error_message)
        VALUES (%s, %s, %s, %s, %s, %s, %s, %s, %s, %s)
        ON DUPLICATE KEY UPDATE
            text_embedding  = VALUES(text_embedding),
            image_embedding = VALUES(image_embedding),
            embedding_dim   = VALUES(embedding_dim),
            text_norm       = VALUES(text_norm),
            image_norm      = VALUES(image_norm),
            source_image    = VALUES(source_image),
            status          = VALUES(status),
            error_message   = VALUES(error_message),
            updated_at      = CURRENT_TIMESTAMP
    """
    with cursor() as cur:
        cur.execute(sql, (
            product_id, text_json, image_json, embedding_dim,
            model_name, text_norm, image_norm, source_image, status, error,
        ))


def upsert_ai_metadata(product_id: int, meta: dict[str, Any]) -> None:
    sql = """
        INSERT INTO tbl_product_ai_metadata
            (product_id, dominant_color, dominant_color_hex, palette,
             product_type, style, gender_target, auto_tags, brand_detected,
             quality_score, nsfw_flag, language_detected)
        VALUES (%s, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s)
        ON DUPLICATE KEY UPDATE
            dominant_color     = VALUES(dominant_color),
            dominant_color_hex = VALUES(dominant_color_hex),
            palette            = VALUES(palette),
            product_type       = VALUES(product_type),
            style              = VALUES(style),
            gender_target      = VALUES(gender_target),
            auto_tags          = VALUES(auto_tags),
            brand_detected     = VALUES(brand_detected),
            quality_score      = VALUES(quality_score),
            nsfw_flag          = VALUES(nsfw_flag),
            language_detected  = VALUES(language_detected),
            updated_at         = CURRENT_TIMESTAMP
    """
    with cursor() as cur:
        cur.execute(sql, (
            product_id,
            meta.get("dominant_color"),
            meta.get("dominant_color_hex"),
            meta.get("palette"),
            meta.get("product_type"),
            meta.get("style"),
            meta.get("gender_target", "inconnu"),
            json.dumps(meta.get("auto_tags", []), ensure_ascii=False),
            meta.get("brand_detected"),
            meta.get("quality_score"),
            1 if meta.get("nsfw_flag") else 0,
            meta.get("language_detected"),
        ))


# ----------------------- System events -----------------------

def log_event(
    event_type: str,
    *,
    product_id: Optional[int] = None,
    boutique_id: Optional[int] = None,
    status: str = "info",
    message: str = "",
    details: Optional[dict] = None,
    duration_ms: Optional[int] = None,
    source: str = "ai_services",
) -> None:
    sql = """
        INSERT INTO tbl_system_events
            (event_type, product_id, boutique_id, status, message, details,
             duration_ms, source)
        VALUES (%s, %s, %s, %s, %s, %s, %s, %s)
    """
    with cursor() as cur:
        cur.execute(sql, (
            event_type, product_id, boutique_id, status,
            (message or "")[:512],
            json.dumps(details, ensure_ascii=False) if details else None,
            duration_ms, source,
        ))


# ----------------------- Job queue -----------------------

def enqueue_job(product_id: int, job_type: str = "product_index",
                payload: Optional[dict] = None) -> int:
    with cursor() as cur:
        cur.execute(
            "INSERT INTO tbl_ai_jobs (job_type, product_id, payload) VALUES (%s, %s, %s)",
            (job_type, product_id, json.dumps(payload or {}, ensure_ascii=False)),
        )
        return cur.lastrowid


def claim_next_job(worker_id: str) -> Optional[dict]:
    """Récupère et verrouille atomiquement un job en attente."""
    with get_conn() as conn:
        conn.autocommit = False
        cur = conn.cursor(dictionary=True)
        try:
            cur.execute("""
                SELECT id, job_type, product_id, payload, attempts, max_attempts
                FROM tbl_ai_jobs
                WHERE status IN ('queued','retry')
                ORDER BY created_at ASC
                LIMIT 1
                FOR UPDATE
            """)
            row = cur.fetchone()
            if not row:
                conn.commit()
                return None
            cur.execute("""
                UPDATE tbl_ai_jobs
                   SET status='processing', worker_id=%s, started_at=NOW(),
                       attempts = attempts + 1
                 WHERE id=%s
            """, (worker_id, row["id"]))
            conn.commit()
            return row
        except Exception:
            conn.rollback()
            raise
        finally:
            cur.close()


def mark_job_done(job_id: int) -> None:
    with cursor() as cur:
        cur.execute(
            "UPDATE tbl_ai_jobs SET status='done', finished_at=NOW(), last_error=NULL WHERE id=%s",
            (job_id,),
        )


def mark_job_failed(job_id: int, error: str, retry: bool) -> None:
    status = "retry" if retry else "failed"
    with cursor() as cur:
        cur.execute(
            "UPDATE tbl_ai_jobs SET status=%s, last_error=%s, finished_at=NOW() WHERE id=%s",
            (status, error[:2000], job_id),
        )


# ----------------------- Helpers -----------------------

def _l2_norm(vec: Optional[Iterable[float]]) -> Optional[float]:
    if vec is None:
        return None
    s = 0.0
    for x in vec:
        s += float(x) * float(x)
    return float(s ** 0.5)
