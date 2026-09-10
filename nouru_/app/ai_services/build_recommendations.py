"""Precompute NOURU product similarities and geographic trend snapshots."""
from __future__ import annotations

import math
import re
import unicodedata
from collections import defaultdict
from datetime import datetime, timedelta
from typing import Any

from .db import cursor


TOKEN_RE = re.compile(r"[a-z0-9]{3,}")
STOP_WORDS = {"avec", "dans", "pour", "plus", "moins", "une", "des", "les", "the", "and", "from"}
EVENT_WEIGHTS = {
    "purchase": 14.0,
    "checkout_start": 8.0,
    "add_to_cart": 6.0,
    "wishlist_add": 5.0,
    "product_share": 4.0,
    "live_join": 3.5,
    "recommendation_click": 2.5,
    "product_dwell": 2.0,
    "product_view": 1.0,
}


def normalize(value: Any) -> str:
    text = unicodedata.normalize("NFKD", str(value or "")).encode("ascii", "ignore").decode("ascii").lower()
    return " ".join(token for token in TOKEN_RE.findall(text) if token not in STOP_WORDS)


def tokens(value: Any) -> set[str]:
    return set(normalize(value).split())


def as_float(value: Any) -> float:
    if value is None:
        return 0.0
    text = str(value).strip().replace(" ", "").replace(",", ".")
    try:
        return float(text)
    except ValueError:
        return 0.0


def load_products() -> list[dict[str, Any]]:
    sql = """
        SELECT p.p_id, p.p_name, p.p_current_price, p.tcat_id, p.mcat_id, p.ecat_id,
               p.p_short_description, p.p_description, p.p_feature,
               COALESCE(m.brand_detected, '') AS brand,
               CONCAT_WS(' ', m.product_type, m.style, m.auto_tags, m.dominant_color) AS metadata
        FROM tbl_product p
        LEFT JOIN tbl_product_ai_metadata m ON m.product_id = p.p_id
        WHERE COALESCE(p.p_is_active, p.actif, 1) = 1
    """
    with cursor() as cur:
        cur.execute(sql)
        return list(cur.fetchall())


def similarity(a: dict[str, Any], b: dict[str, Any]) -> float:
    score = 0.0
    if a["ecat_id"] and a["ecat_id"] == b["ecat_id"]:
        score += 45.0
    elif a["mcat_id"] and a["mcat_id"] == b["mcat_id"]:
        score += 30.0
    elif a["tcat_id"] and a["tcat_id"] == b["tcat_id"]:
        score += 18.0
    if a["brand"] and normalize(a["brand"]) == normalize(b["brand"]):
        score += 18.0
    a_price = max(0.01, as_float(a["p_current_price"]))
    b_price = max(0.01, as_float(b["p_current_price"]))
    score += max(0.0, 15.0 - min(15.0, abs(a_price - b_price) / a_price * 15.0))
    union = a["_tokens"] | b["_tokens"]
    if union:
        score += len(a["_tokens"] & b["_tokens"]) / len(union) * 30.0
    return round(score, 6)


def rebuild_similarities(limit_per_product: int = 24) -> int:
    products = load_products()
    buckets: dict[tuple[Any, Any], list[dict[str, Any]]] = defaultdict(list)
    for product in products:
        product["_tokens"] = tokens(" ".join(str(product.get(key) or "") for key in (
            "p_name", "p_short_description", "p_description", "p_feature", "brand", "metadata"
        )))
        bucket_key = (product.get("tcat_id"), product.get("mcat_id"))
        buckets[bucket_key].append(product)

    rows: list[tuple[Any, ...]] = []
    for product in products:
        candidates = buckets.get((product.get("tcat_id"), product.get("mcat_id")), products[:500])
        ranked = []
        for candidate in candidates[:600]:
            if candidate["p_id"] == product["p_id"]:
                continue
            score = similarity(product, candidate)
            if score >= 12:
                ranked.append((score, int(candidate["p_id"])))
        ranked.sort(reverse=True)
        for score, candidate_id in ranked[:limit_per_product]:
            rows.append((int(product["p_id"]), candidate_id, score, 0.0, score, "hybrid-v2"))

    with cursor(False) as cur:
        cur.execute("DELETE FROM nouru_product_similarity")
        if rows:
            cur.executemany(
                """
                INSERT INTO nouru_product_similarity
                    (product_id, similar_product_id, content_score, collaborative_score, combined_score, model_version)
                VALUES (%s,%s,%s,%s,%s,%s)
                """,
                rows,
            )
    return len(rows)


def rebuild_trends() -> int:
    total = 0
    expires = datetime.now() + timedelta(hours=2)
    with cursor(False) as write_cur:
        write_cur.execute("DELETE FROM nouru_trending_snapshots WHERE expires_at <= NOW()")
    for hours in (24, 168, 720):
        for scope_type, column in (("global", None), ("country", "country"), ("city", "city")):
            scope_select = "''" if column is None else f"COALESCE({column}, '')"
            sql = f"""
                SELECT {scope_select} AS scope_value, product_id, event_type, COUNT(*) AS total
                FROM tbl_analytics_events
                WHERE product_id IS NOT NULL AND product_id > 0
                  AND created_at >= DATE_SUB(NOW(), INTERVAL %s HOUR)
                GROUP BY scope_value, product_id, event_type
            """
            aggregate: dict[tuple[str, int], dict[str, float]] = defaultdict(lambda: defaultdict(float))
            with cursor() as cur:
                cur.execute(sql, (hours,))
                for row in cur.fetchall():
                    key = (str(row["scope_value"] or ""), int(row["product_id"]))
                    event = str(row["event_type"] or "")
                    aggregate[key][event] += float(row["total"] or 0)
            rows = []
            for (scope_value, product_id), events in aggregate.items():
                score = sum(EVENT_WEIGHTS.get(event, 0.2) * count for event, count in events.items())
                rows.append((scope_type, scope_value, hours, product_id, score,
                             int(events.get("product_view", 0)), int(events.get("add_to_cart", 0)),
                             int(events.get("purchase", 0)), int(events.get("product_share", 0)), expires))
            if rows:
                with cursor(False) as cur:
                    cur.executemany(
                        """
                        INSERT INTO nouru_trending_snapshots
                            (scope_type, scope_value, window_hours, product_id, score, views, carts, purchases, shares, expires_at)
                        VALUES (%s,%s,%s,%s,%s,%s,%s,%s,%s,%s)
                        ON DUPLICATE KEY UPDATE score=VALUES(score), views=VALUES(views), carts=VALUES(carts),
                            purchases=VALUES(purchases), shares=VALUES(shares), computed_at=NOW(), expires_at=VALUES(expires_at)
                        """,
                        rows,
                    )
                total += len(rows)
    return total


def main() -> None:
    similarities = rebuild_similarities()
    trends = rebuild_trends()
    print(f"NOURU recommendations ready: {similarities} similarities, {trends} trend snapshots")


if __name__ == "__main__":
    main()
