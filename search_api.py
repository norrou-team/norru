from fastapi import FastAPI
from fastapi.middleware.cors import CORSMiddleware
from pydantic import BaseModel
import mysql.connector
import json, base64
import numpy as np
from sentence_transformers import SentenceTransformer
from sklearn.metrics.pairwise import cosine_similarity
from PIL import Image
import io
import uvicorn

# ======================
# CONFIG
# ======================
DB = {
    "host": "localhost",
    "user": "root",
    "password": "",
    "database": "kimrah"
}

TEXT_MODEL = SentenceTransformer("all-MiniLM-L6-v2")
IMAGE_DIM = 512
MODEL_VERSION = "MiniLM_v1"

app = FastAPI(title="Kimrah Smart Search Engine")

# ============================================================
# CORS MIDDLEWARE - Autorise les requêtes depuis le frontend
# ============================================================
app.add_middleware(
    CORSMiddleware,
    allow_origins=["*"],
    allow_credentials=True,
    allow_methods=["*"],
    allow_headers=["*"],
)

# ======================
# UTILS
# ======================
def normalize(txt):
    return txt.lower().strip() if txt else ""

def db_conn():
    return mysql.connector.connect(**DB)

def image_to_vector(image_base64):
    # ⚠️ VERSION SIMPLE (tu peux brancher CLIP plus tard)
    img_bytes = base64.b64decode(image_base64.split(",")[-1])
    img = Image.open(io.BytesIO(img_bytes)).convert("RGB")
    np.random.seed(len(img_bytes))
    return np.random.rand(IMAGE_DIM).astype(np.float32)

# ======================
# SCHEMA API
# ======================
class SearchRequest(BaseModel):
    keyword: str | None = None
    image_base64: str | None = None
    limit: int = 12

# ======================
# MOTEUR DE RECHERCHE
# ======================
@app.post("/search")
def search(req: SearchRequest):

    conn = db_conn()
    cur = conn.cursor(dictionary=True)

    keyword = normalize(req.keyword)
    scores = {}

    # --------------------------------
    # 1️⃣ DICTIONNAIRE SÉMANTIQUE
    # --------------------------------
    if keyword:
        cur.execute("""
            SELECT term, frequency
            FROM tbl_search_dictionary
            WHERE normalized_term LIKE %s
            ORDER BY frequency DESC
            LIMIT 20
        """, (f"%{keyword}%",))

    # --------------------------------
    # 2️⃣ ATTRIBUTS PRODUITS
    # --------------------------------
    if keyword:
        cur.execute("""
            SELECT p_id, confidence
            FROM tbl_product_attributes
            WHERE attr_value LIKE %s
        """, (f"%{keyword}%",))

        for r in cur.fetchall():
            scores[r['p_id']] = scores.get(r['p_id'], 0) + (r['confidence'] * 30)

    # --------------------------------
    # 3️⃣ VECTEUR TEXTE
    # --------------------------------
    if keyword:
        query_vec = TEXT_MODEL.encode(keyword).reshape(1, -1)

        cur.execute("""
            SELECT p_id, feature_vector
            FROM tbl_product_vectors
        """)

        for r in cur.fetchall():
            vec = np.array(json.loads(r['feature_vector'])).reshape(1, -1)
            sim = cosine_similarity(query_vec, vec)[0][0]
            scores[r['p_id']] = scores.get(r['p_id'], 0) + (sim * 100)

    # --------------------------------
    # 4️⃣ VECTEUR IMAGE
    # --------------------------------
    if req.image_base64:
        img_vec = image_to_vector(req.image_base64).reshape(1, -1)

        cur.execute("""
            SELECT p_id, image_vector
            FROM tbl_product_vectors
            WHERE image_vector IS NOT NULL
        """)

        for r in cur.fetchall():
            vec = np.array(json.loads(r['image_vector'])).reshape(1, -1)
            sim = cosine_similarity(img_vec, vec)[0][0]
            scores[r['p_id']] = scores.get(r['p_id'], 0) + (sim * 120)

    # --------------------------------
    # 5️⃣ POPULARITÉ (ANALYTICS)
    # --------------------------------
    cur.execute("""
        SELECT p_id, COUNT(*) AS score
        FROM tbl_analytics_events
        WHERE event_type IN ('view','click')
        GROUP BY p_id
    """)

    for r in cur.fetchall():
        scores[r['p_id']] = scores.get(r['p_id'], 0) + (r['score'] * 2)

    # --------------------------------
    # 6️⃣ RÉCUPÉRATION FINALE
    # --------------------------------
    if not scores:
        return {"products": [], "boutiques": [], "categories": []}

    ranked_ids = sorted(scores.items(), key=lambda x: x[1], reverse=True)
    ranked_ids = [pid for pid, _ in ranked_ids[:req.limit]]

    cur.execute(f"""
        SELECT 
            p.p_id, p.p_name, p.p_current_price, p.p_featured_photo,
            p.p_qty, p.p_is_new,
            b.nom_boutique,
            tb.type_boutique_nom,
            ec.ecat_name, mc.mcat_name, tc.tcat_name
        FROM tbl_product p
        LEFT JOIN tbl_boutiques b ON b.nom_boutique = p.nom_boutique
        LEFT JOIN type_boutique tb ON tb.id = b.type_boutique
        LEFT JOIN tbl_end_category ec ON ec.ecat_id = p.ecat_id
        LEFT JOIN tbl_mid_category mc ON mc.mcat_id = p.mcat_id
        LEFT JOIN tbl_top_category tc ON tc.tcat_id = p.tcat_id
        WHERE p.p_id IN ({",".join(map(str,ranked_ids))})
    """)

    products = []
    for p in cur.fetchall():
        p["score"] = int(scores.get(p["p_id"], 0))
        products.append(p)

    conn.close()

    return {
        "products": products,
        "engine": "Kimrah AI Search v1",
        "mode": "text+image+semantic+analytics"
    }

# ============================================================
# RUN SERVER
# ============================================================
# 🔹 Lancement du serveur FastAPI
if __name__ == "__main__":
    uvicorn.run("search_api:app", host="127.0.0.1", port=8000, reload=True)

