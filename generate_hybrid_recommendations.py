# generate_hybrid_recommendations.py
import mysql.connector, json
from sklearn.metrics.pairwise import cosine_similarity
from sklearn.feature_extraction.text import TfidfVectorizer

db = mysql.connector.connect(
    host="localhost", user="root", password="", database="kimbindu"
)
cur = db.cursor(dictionary=True)

# Récupère tous les produits actifs
cur.execute("SELECT * FROM tbl_product WHERE p_is_active=1")
products = cur.fetchall()
if not products:
    print("Aucun produit trouvé.")
    exit()

corpus = [p['p_name'] + ' ' + (p['p_description'] or '') for p in products]
vectorizer = TfidfVectorizer(stop_words='french')
product_vecs = vectorizer.fit_transform(corpus)
similarity = cosine_similarity(product_vecs)

def get_similar_products(pid, top=10):
    i = next((idx for idx, p in enumerate(products) if p['p_id']==pid), None)
    if i is None:
        return []
    scores = similarity[i]
    indices = scores.argsort()[-top-1:-1][::-1]
    return [products[j]['p_id'] for j in indices]

# 🧠 Recommandations par boutique
cur.execute("SELECT DISTINCT nom_boutique FROM tbl_product WHERE p_is_active=1")
for row in cur.fetchall():
    boutique = row['nom_boutique']
    cur.execute("SELECT p_id FROM tbl_product WHERE nom_boutique=%s", (boutique,))
    ids = [r['p_id'] for r in cur.fetchall()]
    all_recos = {}
    for pid in ids:
        all_recos[pid] = get_similar_products(pid)
    recos = [pid for sub in all_recos.values() for pid in sub]
    unique = list(dict.fromkeys(recos))
    cur.execute("REPLACE INTO tbl_recommendations (nom_boutique, recommended_products) VALUES (%s, %s)",
                (boutique, json.dumps(unique)))
db.commit()

# 🧍 Recommandations personnalisées (user ou visiteur)
cur.execute("SELECT DISTINCT COALESCE(cust_id, session_id, ip_address) AS user_key, nom_boutique FROM tbl_user_activity")
for row in cur.fetchall():
    user_key = row['user_key']
    boutique = row['nom_boutique']
    cur.execute("""
        SELECT DISTINCT product_id FROM tbl_user_activity
        WHERE COALESCE(cust_id, session_id, ip_address)=%s AND nom_boutique=%s
    """, (user_key, boutique))
    viewed_ids = [r['product_id'] for r in cur.fetchall()]
    recos = []
    for pid in viewed_ids:
        recos += get_similar_products(pid)
    unique = list(dict.fromkeys(recos))
    cur.execute("""
        REPLACE INTO tbl_user_recommendations (cust_id, session_id, ip_address, nom_boutique, recommended_products)
        VALUES (NULL, NULL, NULL, %s, %s)
    """, (boutique, json.dumps(unique)))

db.commit()
print("✅ Recommandations hybrides générées avec succès.")
