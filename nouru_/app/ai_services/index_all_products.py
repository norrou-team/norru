import os
import sys
import traceback

# Permet l'exécution directe (python ai_services\index_all_products.py)
# comme en module (python -m ai_services.index_all_products).
sys.path.insert(0, os.path.dirname(os.path.dirname(os.path.abspath(__file__))))

from ai_services import db
from ai_services.pipeline import safe_process

with db.cursor() as cur:
    cur.execute("SELECT p_id FROM tbl_product WHERE p_is_active = 1 ORDER BY p_id")
    ids = [r["p_id"] for r in cur.fetchall()]

print(f"Indexation de {len(ids)} produits...")
ok = 0
fail = 0
for i, pid in enumerate(ids, 1):
    try:
        res = safe_process(pid)
        status = res.get("status") if isinstance(res, dict) else res
        ok += 1
        print(f"[{i}/{len(ids)}] p_id={pid} -> {status}")
    except Exception:
        fail += 1
        print(f"[{i}/{len(ids)}] p_id={pid} -> ERREUR")
        traceback.print_exc()

print(f"\nTermine. OK={ok} FAIL={fail}")

with db.cursor() as cur:
    cur.execute("SELECT COUNT(*) AS n FROM tbl_product_embeddings WHERE status='ready'")
    print("embeddings ready:", cur.fetchone()["n"])
