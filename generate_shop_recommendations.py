import mysql.connector, json
from sklearn.feature_extraction.text import TfidfVectorizer
from sklearn.metrics.pairwise import cosine_similarity

conn = mysql.connector.connect(
    host="localhost",
    user="root",
    password="",
    database="kimrah"
)
cursor = conn.cursor(dictionary=True)

cursor.execute("SELECT DISTINCT nom_boutique FROM tbl_product WHERE p_is_active=1")
boutiques = cursor.fetchall()

for b in boutiques:
    nom_boutique = b['nom_boutique']
    cursor.execute("""
        SELECT p_id, p_name, p_description
        FROM tbl_product
        WHERE nom_boutique=%s AND p_is_active=1
    """, (nom_boutique,))
    products = cursor.fetchall()
    if len(products) < 2:
        continue

    corpus = [f"{p['p_name']} {p['p_description']}" for p in products]
    vectorizer = TfidfVectorizer(stop_words='french')
    prod_vecs = vectorizer.fit_transform(corpus)
    similarities = cosine_similarity(prod_vecs)

    for i, p in enumerate(products):
        similar_indices = similarities[i].argsort()[-6:-1][::-1]
        similar_ids = [products[j]['p_id'] for j in similar_indices]
        cursor.execute("""
            REPLACE INTO tbl_recommendations (p_id, recommended_products, nom_boutique)
            VALUES (%s, %s, %s)
        """, (p['p_id'], json.dumps(similar_ids), nom_boutique))

conn.commit()
conn.close()
print("✅ Recommandations générales par boutique générées.")
