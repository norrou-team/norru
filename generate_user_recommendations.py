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

cursor.execute("SELECT DISTINCT cust_id FROM tbl_user_activity WHERE cust_id IS NOT NULL")
users = cursor.fetchall()

for u in users:
    cust_id = u['cust_id']
    cursor.execute("""
        SELECT DISTINCT product_id, nom_boutique
        FROM tbl_user_activity
        WHERE cust_id=%s
        ORDER BY activity_time DESC
        LIMIT 10
    """, (cust_id,))
    activities = cursor.fetchall()
    if not activities:
        continue

    nom_boutique = activities[0]['nom_boutique']
    viewed_ids = [a['product_id'] for a in activities]

    cursor.execute("""
        SELECT p_id, p_name, p_description
        FROM tbl_product
        WHERE nom_boutique=%s AND p_is_active=1
    """, (nom_boutique,))
    products = cursor.fetchall()
    if not products:
        continue

    corpus = [f"{p['p_name']} {p['p_description']}" for p in products]
    vectorizer = TfidfVectorizer(stop_words='french')
    prod_vecs = vectorizer.fit_transform(corpus)
    similarities = cosine_similarity(prod_vecs)

    liked_indices = [i for i, p in enumerate(products) if p['p_id'] in viewed_ids]
    recommended_ids = set()
    for i in liked_indices:
        similar_indices = similarities[i].argsort()[-6:-1][::-1]
        for j in similar_indices:
            recommended_ids.add(products[j]['p_id'])

    if recommended_ids:
        cursor.execute("""
            REPLACE INTO tbl_user_recommendations (cust_id, recommended_products)
            VALUES (%s, %s)
        """, (cust_id, json.dumps(list(recommended_ids))))

conn.commit()
conn.close()
print("✅ Recommandations personnalisées générées.")
