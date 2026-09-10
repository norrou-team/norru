#!/usr/bin/env python3
# recommender.py <id_boutique> <cust_id_or_0>
import sys, json, mysql.connector, numpy as np
from sklearn.feature_extraction.text import TfidfVectorizer
from sklearn.metrics.pairwise import cosine_similarity

if len(sys.argv) < 3:
    print(json.dumps({"error":"missing args"}))
    sys.exit(1)

id_boutique = int(sys.argv[1])
cust_id = int(sys.argv[2])

db = mysql.connector.connect(host="localhost", user="root", password="", database="kimrah")
cursor = db.cursor(dictionary=True)

# fetch boutique name
cursor.execute("SELECT nom_boutique FROM tbl_boutiques WHERE id=%s", (id_boutique,))
row = cursor.fetchone()
if not row:
    print(json.dumps([]))
    sys.exit(0)
nom_boutique = row['nom_boutique']

# fetch products of this boutique
cursor.execute("""
  SELECT p_id, p_name, IFNULL(p_short_description,'') AS desc, p_total_view, p_is_featured
  FROM tbl_product
  WHERE nom_boutique=%s AND p_is_active=1
""", (nom_boutique,))
produits = cursor.fetchall()
if not produits:
    print(json.dumps([]))
    sys.exit(0)

# build corpus
corpus = [p['desc'] or p['p_name'] for p in produits]
ids = [p['p_id'] for p in produits]

# TF-IDF vectors
vec = TfidfVectorizer(stop_words='english', max_features=5000)
try:
    prod_vecs = vec.fit_transform(corpus)
except ValueError:
    # empty corpus -> fallback to most viewed
    cursor.execute("""
      SELECT p_id FROM tbl_product WHERE nom_boutique=%s AND p_is_active=1
      ORDER BY p_total_view DESC, p_is_featured DESC LIMIT 10
    """, (nom_boutique,))
    res = cursor.fetchall()
    rec_ids = [r['p_id'] for r in res]
    print(json.dumps(rec_ids))
    sys.exit(0)

# Build user profile if any (from tbl_user_activity)
user_texts = []
if cust_id and cust_id > 0:
    # fetch recent activities (click/cart/purchase)
    cursor.execute("SELECT activity_type, product_id FROM tbl_user_activity WHERE cust_id=%s ORDER BY activity_time DESC LIMIT 200", (cust_id,))
    acts = cursor.fetchall()
    weights = {'click':1.0, 'cart':1.5, 'purchase':2.0}
    prod_map = {p['p_id']:p for p in produits}  # only products in this boutique
    # accumulate descriptions (weighted)
    for a in acts:
        pid = a['product_id']
        if pid in prod_map:
            desc = prod_map[pid]['desc'] or prod_map[pid]['p_name']
            w = weights.get(a['activity_type'], 1.0)
            # repeat text by weight factor (simple)
            repeat = max(1, int(w*2))
            user_texts.extend([desc]*repeat)

# scoring
scores = np.zeros(len(produits))
if user_texts:
    user_doc = " ".join(user_texts)
    user_vec = vec.transform([user_doc])
    sims = cosine_similarity(user_vec, prod_vecs).flatten()
    scores += sims

# popularity + featured
pop = np.array([p['p_total_view'] for p in produits], dtype=float)
if pop.max() > 0:
    pop_norm = pop / (pop.max()+1e-6)
else:
    pop_norm = pop
featured = np.array([p['p_is_featured'] for p in produits], dtype=float)

scores += 0.3 * pop_norm
scores += 0.2 * featured

# ranking
order = np.argsort(scores)[::-1]
top_k = min(20, len(order))
rec_ids = [ids[i] for i in order[:top_k]]

# Write into tbl_user_recommendations (if user) and tbl_recommendations (global per boutique)
# Upsert global
rec_json = json.dumps(rec_ids)
cursor.execute("REPLACE INTO tbl_recommendations (nom_boutique, recommended_products, generated_at) VALUES (%s,%s,NOW())", (nom_boutique, rec_json))
db.commit()

if cust_id and cust_id > 0:
    # upsert per-user per-boutique
    cursor.execute("REPLACE INTO tbl_user_recommendations (cust_id, nom_boutique, recommended_products, generated_at) VALUES (%s,%s,%s,NOW())", (cust_id, nom_boutique, rec_json))
    db.commit()

print(json.dumps(rec_ids))
cursor.close()
db.close()
