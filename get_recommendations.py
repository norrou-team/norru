#!/usr/bin/env python3
import sys, json, mysql.connector, numpy as np
from sklearn.feature_extraction.text import TfidfVectorizer
from sklearn.metrics.pairwise import cosine_similarity

# =============================
# 🔹 CONFIGURATION
# =============================
DB_CONFIG = {
    "host": "localhost",
    "user": "root",
    "password": "",
    "database": "kimrah"
}

WEIGHTS = {
    "click": 1.0,
    "cart": 1.5,
    "purchase": 2.0
}

# =============================
# 🔹 RÉCUPÉRATION DES ARGUMENTS
# =============================
try:
    id_boutique = int(sys.argv[1])
    cust_id = int(sys.argv[2])
except (IndexError, ValueError):
    print(json.dumps([]))
    sys.exit(0)

# =============================
# 🔹 CONNEXION À LA BD
# =============================
try:
    db = mysql.connector.connect(**DB_CONFIG)
    cursor = db.cursor(dictionary=True)
except mysql.connector.Error:
    print(json.dumps([]))
    sys.exit(0)

# =============================
# 🔹 RÉCUPÉRER LES PRODUITS
# =============================
cursor.execute("""
    SELECT p_id, p_name, p_short_description, p_total_view, p_is_featured
    FROM tbl_product
    WHERE nom_boutique = (SELECT nom_boutique FROM tbl_boutiques WHERE id = %s)
      AND p_is_active = 1
""", (id_boutique,))
produits = cursor.fetchall()

if not produits:
    print(json.dumps([]))
    sys.exit(0)

# =============================
# 🔹 RÉCUPÉRER L’HISTORIQUE UTILISATEUR
# =============================
user_history = []
if cust_id > 0:
    cursor.execute("""
        SELECT activity_type, product_id
        FROM tbl_user_activity
        WHERE cust_id = %s
    """, (cust_id,))
    activities = cursor.fetchall()

    for act in activities:
        cursor.execute("SELECT p_short_description FROM tbl_product WHERE p_id = %s", (act["product_id"],))
        desc = cursor.fetchone()
        if desc and desc["p_short_description"]:
            weight = WEIGHTS.get(act["activity_type"], 1.0)
            user_history.extend([desc["p_short_description"]] * int(weight * 2))

# =============================
# 🔹 CONSTRUCTION DU MODÈLE TF-IDF
# =============================
corpus = [p["p_short_description"] or "" for p in produits]
vectorizer = TfidfVectorizer(stop_words="english")
prod_vecs = vectorizer.fit_transform(corpus)
scores = np.zeros(len(produits))

if user_history:
    user_vec = vectorizer.transform([" ".join(user_history)])
    sims = cosine_similarity(user_vec, prod_vecs).flatten()
    scores += sims

# 🔹 Facteurs de popularité
pop_scores = np.array([p["p_total_view"] for p in produits])
feat_scores = np.array([p["p_is_featured"] for p in produits])

# 🔹 Normalisation & pondération
if pop_scores.max() > 0:
    scores += 0.3 * (pop_scores / (pop_scores.max() + 1e-9))
scores += 0.2 * feat_scores

# =============================
# 🔹 TRI & SÉLECTION FINALE
# =============================
if scores.sum() > 0:
    top_indices = np.argsort(scores)[::-1][:10]
    reco_ids = [produits[i]["p_id"] for i in top_indices]
else:
    # Cas nouveau client (aucune activité)
    cursor.execute("""
        SELECT p_id
        FROM tbl_product
        WHERE nom_boutique = (SELECT nom_boutique FROM tbl_boutiques WHERE id = %s)
          AND p_is_active = 1
        ORDER BY p_total_view DESC, p_is_featured DESC, date_publication DESC
        LIMIT 10
    """, (id_boutique,))
    reco_ids = [r["p_id"] for r in cursor.fetchall()]

# =============================
# 🔹 SORTIE JSON
# =============================
print(json.dumps(reco_ids))

cursor.close()
db.close()
