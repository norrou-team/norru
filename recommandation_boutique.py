#!/usr/bin/env python3
import sys, json, mysql.connector
from sklearn.feature_extraction.text import TfidfVectorizer
from sklearn.metrics.pairwise import cosine_similarity
import numpy as np

# --- Sécurité : sortie JSON même en cas d'erreur ---
def safe_exit(data):
    print(json.dumps(data))
    sys.exit()

try:
    id_boutique = int(sys.argv[1])
    cust_id = int(sys.argv[2]) if len(sys.argv) > 2 else 0
except Exception:
    safe_exit([])

# ---------- PARAMÈTRES ----------
WEIGHTS = {'click': 1.0, 'cart': 1.5, 'purchase': 2.0}

try:
    db = mysql.connector.connect(
        host="localhost",
        user="root",
        password="",
        database="kimrah"
    )
    cursor = db.cursor(dictionary=True)

    # --- Récupération des produits actifs de la boutique ---
    cursor.execute("""
        SELECT p_id, p_name, COALESCE(p_short_description, '') AS p_short_description,
               p_total_view, p_is_featured
        FROM tbl_product
        WHERE nom_boutique=(SELECT nom_boutique FROM tbl_boutiques WHERE id=%s)
          AND p_is_active=1
    """, (id_boutique,))
    produits = cursor.fetchall()

    if not produits:
        safe_exit([])

    # --- Historique utilisateur ---
    user_history = []
    if cust_id > 0:
        cursor.execute("""
            SELECT activity_type, product_id
            FROM tbl_user_activity
            WHERE cust_id=%s
        """, (cust_id,))
        for act in cursor.fetchall():
            cursor.execute("SELECT p_short_description FROM tbl_product WHERE p_id=%s", (act['product_id'],))
            desc = cursor.fetchone()
            if desc and desc['p_short_description']:
                weight = WEIGHTS.get(act['activity_type'], 1.0)
                user_history.extend([desc['p_short_description']] * int(weight * 2))

    # --- Vectorisation ---
    corpus = [p['p_short_description'] for p in produits]
    vectorizer = TfidfVectorizer(stop_words='english')
    prod_vecs = vectorizer.fit_transform(corpus)
    scores = np.zeros(len(produits))

    if user_history:
        user_vec = vectorizer.transform([' '.join(user_history)])
        sims = cosine_similarity(user_vec, prod_vecs).flatten()
        scores += sims

    # --- Facteurs de popularité ---
    pop_scores = np.array([p['p_total_view'] for p in produits])
    featured_scores = np.array([p['p_is_featured'] for p in produits])

    if pop_scores.max() > 0:
        scores += 0.3 * (pop_scores / (pop_scores.max() + 1e-5))
    scores += 0.2 * featured_scores

    # --- Tri final ---
    reco_ids = [produits[i]['p_id'] for i in scores.argsort()[::-1][:5]]

    # --- Cas visiteur (sans historique) ---
    if not user_history:
        cursor.execute("""
            SELECT p_id
            FROM tbl_product
            WHERE nom_boutique=(SELECT nom_boutique FROM tbl_boutiques WHERE id=%s)
            ORDER BY p_total_view DESC, p_is_featured DESC, date_publication DESC
            LIMIT 5
        """, (id_boutique,))
        reco_ids = [r['p_id'] for r in cursor.fetchall()]

    safe_exit(reco_ids)

except Exception as e:
    safe_exit({'error': str(e)})
