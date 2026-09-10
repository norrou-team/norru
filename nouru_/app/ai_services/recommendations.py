"""Hybrid recommendation and lightweight predictive scoring for NOURU."""
from __future__ import annotations

import math
from collections import defaultdict
from typing import Any

from . import db

EVENT_WEIGHTS = {
    "product_view": 1.0,
    "recommendation_click": 2.5,
    "product_share": 4.0,
    "wishlist_add": 5.0,
    "add_to_cart": 6.0,
    "checkout_start": 8.0,
    "purchase": 14.0,
    "live_join": 3.5,
}


def _sigmoid(value: float) -> float:
    return 1.0 / (1.0 + math.exp(-max(-20.0, min(20.0, value))))


def recommend_for_customer(customer_id: int, limit: int = 24) -> dict[str, Any]:
    customer_id = max(0, int(customer_id))
    limit = max(1, min(100, int(limit)))
    with db.cursor() as cur:
        cur.execute(
            """
            SELECT p.p_id, p.p_name, p.p_current_price, p.p_qty,
                   COALESCE(ratings.rating_avg, 0) AS rating_avg,
                   p.tcat_id, p.mcat_id, p.ecat_id, p.nom_boutique
            FROM tbl_product p
            LEFT JOIN (
                SELECT p_id, AVG(rating) AS rating_avg
                FROM tbl_rating
                GROUP BY p_id
            ) ratings ON ratings.p_id = p.p_id
            WHERE p.p_is_active = 1
            ORDER BY p.p_id DESC LIMIT 2000
            """
        )
        products = cur.fetchall() or []

        cur.execute(
            """
            SELECT product_id, event_type, COUNT(*) total
            FROM tbl_analytics_events
            WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
              AND product_id IS NOT NULL
            GROUP BY product_id, event_type
            """
        )
        global_events = cur.fetchall() or []

        personal_events: list[dict[str, Any]] = []
        collaborative: list[dict[str, Any]] = []
        if customer_id:
            cur.execute(
                """
                SELECT product_id, event_type, COUNT(*) total
                FROM tbl_analytics_events
                WHERE COALESCE(customer_id,cust_id) = %s
                  AND created_at >= DATE_SUB(NOW(), INTERVAL 180 DAY)
                  AND product_id IS NOT NULL
                GROUP BY product_id, event_type
                """,
                (customer_id,),
            )
            personal_events = cur.fetchall() or []
            cur.execute(
                """
                SELECT e2.product_id, COUNT(DISTINCT COALESCE(e2.customer_id,e2.cust_id)) peers
                FROM tbl_analytics_events e1
                JOIN tbl_analytics_events e2
                  ON COALESCE(e1.customer_id,e1.cust_id)=COALESCE(e2.customer_id,e2.cust_id)
                 AND e2.product_id<>e1.product_id
                WHERE COALESCE(e1.customer_id,e1.cust_id) = %s
                  AND e1.event_type IN ('wishlist_add','add_to_cart','purchase')
                  AND e2.event_type IN ('wishlist_add','add_to_cart','purchase')
                  AND e2.created_at >= DATE_SUB(NOW(), INTERVAL 180 DAY)
                GROUP BY e2.product_id ORDER BY peers DESC LIMIT 500
                """,
                (customer_id,),
            )
            collaborative = cur.fetchall() or []

    global_score: dict[int, float] = defaultdict(float)
    global_counts: dict[int, dict[str, int]] = defaultdict(dict)
    for row in global_events:
        pid = int(row["product_id"])
        event = str(row["event_type"])
        count = int(row["total"])
        global_counts[pid][event] = count
        global_score[pid] += EVENT_WEIGHTS.get(event, 0.2) * count

    personal_score: dict[int, float] = defaultdict(float)
    interacted: set[int] = set()
    for row in personal_events:
        pid = int(row["product_id"])
        interacted.add(pid)
        personal_score[pid] += EVENT_WEIGHTS.get(str(row["event_type"]), 0.2) * int(row["total"])

    collaborative_score = {int(row["product_id"]): math.log1p(int(row["peers"])) for row in collaborative}
    product_map = {int(product["p_id"]): product for product in products}
    category_affinity: dict[tuple[int, int, int], float] = defaultdict(float)
    for pid, value in personal_score.items():
        product = product_map.get(pid)
        if product:
            key = (int(product.get("tcat_id") or 0), int(product.get("mcat_id") or 0), int(product.get("ecat_id") or 0))
            category_affinity[key] += value

    ranked = []
    for product in products:
        pid = int(product["p_id"])
        category = (int(product.get("tcat_id") or 0), int(product.get("mcat_id") or 0), int(product.get("ecat_id") or 0))
        popularity = math.log1p(global_score[pid])
        content = math.log1p(category_affinity[category])
        collaborative_value = collaborative_score.get(pid, 0.0)
        rating = float(product.get("rating_avg") or 0)
        in_stock = 1.0 if int(product.get("p_qty") or 0) > 0 else 0.0
        novelty = min(1.0, pid / max(1, max(product_map)))
        repeat_penalty = 1.5 if pid in interacted else 0.0
        score = 0.30 * popularity + 0.27 * content + 0.25 * collaborative_value + 0.10 * rating + 0.06 * in_stock + 0.02 * novelty - repeat_penalty
        events = global_counts[pid]
        conversion = events.get("purchase", 0) / max(1, events.get("product_view", 0))
        purchase_probability = _sigmoid(-2.4 + 0.22 * score + 2.1 * conversion + 0.16 * rating + 0.4 * in_stock)
        ranked.append({
            "product_id": pid,
            "title": product.get("p_name") or "",
            "boutique": product.get("nom_boutique") or "",
            "price": float(product.get("p_current_price") or 0),
            "score": round(score, 6),
            "purchase_probability": round(purchase_probability, 6),
            "reasons": {
                "behavioral": round(popularity, 4),
                "content": round(content, 4),
                "collaborative": round(collaborative_value, 4),
            },
        })
    ranked.sort(key=lambda item: (item["score"], item["purchase_probability"]), reverse=True)
    return {"customer_id": customer_id or None, "model": "hybrid-python-v1", "results": ranked[:limit]}


def detect_click_fraud(customer_id: int | None, session_key: str | None, window_minutes: int = 10) -> dict[str, Any]:
    with db.cursor() as cur:
        cur.execute(
            """
            SELECT event_type, COUNT(*) total, COUNT(DISTINCT product_id) products
            FROM tbl_analytics_events
            WHERE ((%s IS NOT NULL AND COALESCE(customer_id,cust_id)=%s)
                OR (%s IS NOT NULL AND session_id=%s))
              AND created_at >= DATE_SUB(NOW(), INTERVAL %s MINUTE)
            GROUP BY event_type
            """,
            (customer_id, customer_id, session_key, session_key, max(1, window_minutes)),
        )
        rows = cur.fetchall() or []
    total_clicks = sum(int(row["total"]) for row in rows if row["event_type"] in {"product_view", "recommendation_click", "product_share"})
    risk = min(1.0, total_clicks / 120.0)
    return {"risk_score": round(risk, 3), "suspicious": risk >= 0.75, "events": rows}
