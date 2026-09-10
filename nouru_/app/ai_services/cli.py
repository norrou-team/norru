"""
NOURU AI Services - Outils en ligne de commande.

Exemples :
    python -m ai_services.cli process --product-id 1234
    python -m ai_services.cli enqueue --product-id 1234
    python -m ai_services.cli reindex-all
    python -m ai_services.cli search-text --q "robe rouge été" --top 10
"""
from __future__ import annotations

import argparse
import json
import sys

from . import db, search
from .pipeline import process_product


def main() -> int:
    parser = argparse.ArgumentParser(prog="nouru-ai")
    sub = parser.add_subparsers(dest="cmd", required=True)

    p1 = sub.add_parser("process", help="Traite un produit en synchrone")
    p1.add_argument("--product-id", type=int, required=True)

    p2 = sub.add_parser("enqueue", help="Ajoute un job IA dans tbl_ai_jobs")
    p2.add_argument("--product-id", type=int, required=True)

    sub.add_parser("reindex-all", help="Ré-indexe tous les produits actifs")

    p3 = sub.add_parser("search-text", help="Recherche texte")
    p3.add_argument("--q", type=str, required=True)
    p3.add_argument("--top", type=int, default=10)

    p4 = sub.add_parser("search-image", help="Recherche image (URL ou path)")
    p4.add_argument("--source", type=str, required=True)
    p4.add_argument("--top", type=int, default=10)

    p5 = sub.add_parser("similar", help="Produits similaires")
    p5.add_argument("--product-id", type=int, required=True)
    p5.add_argument("--top", type=int, default=12)

    args = parser.parse_args()

    if args.cmd == "process":
        out = process_product(args.product_id)
        print(json.dumps(out, ensure_ascii=False, indent=2))
        return 0
    if args.cmd == "enqueue":
        jid = db.enqueue_job(args.product_id)
        print(f"job_id={jid}")
        return 0
    if args.cmd == "reindex-all":
        with db.cursor() as cur:
            cur.execute("SELECT p_id FROM tbl_product WHERE p_is_active = 1")
            ids = [r["p_id"] for r in cur.fetchall()]
        print(f"Enqueue {len(ids)} produits...")
        for pid in ids:
            db.enqueue_job(pid, "reindex")
        return 0
    if args.cmd == "search-text":
        print(json.dumps(search.search_text(args.q, args.top), ensure_ascii=False, indent=2))
        return 0
    if args.cmd == "search-image":
        print(json.dumps(search.search_image(args.source, args.top), ensure_ascii=False, indent=2))
        return 0
    if args.cmd == "similar":
        print(json.dumps(search.similar_to_product(args.product_id, args.top),
                         ensure_ascii=False, indent=2))
        return 0
    return 1


if __name__ == "__main__":
    sys.exit(main())
