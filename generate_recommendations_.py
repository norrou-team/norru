import mysql.connector
from datetime import datetime

db = mysql.connector.connect(
    host="localhost",
    user="root",
    password="",
    database="kimrah"
)

cursor = db.cursor(dictionary=True)

# 1️⃣ Récupérer préférences utilisateur
cursor.execute("""
SELECT cust_id, session_id, tcat_id, mcat_id, ecat_id, boutique_id, SUM(score) AS total_score
FROM tbl_user_category_stats
GROUP BY cust_id, session_id, tcat_id, mcat_id, ecat_id, boutique_id
ORDER BY total_score DESC
""")

preferences = cursor.fetchall()

for pref in preferences:

    # 2️⃣ Trouver produits pertinents
    cursor.execute("""
    SELECT p.p_id, p.ecat_id, p.mcat_id, p.tcat_id, p.nom_boutique
    FROM tbl_product p
    WHERE p.ecat_id = %s
      AND p.p_is_active = 1
    ORDER BY p.p_total_view DESC
    LIMIT 20
    """, (pref['ecat_id'],))

    products = cursor.fetchall()

    rank = 1
    for product in products:
        score = pref['total_score'] * (1 / rank)

        cursor.execute("""
        INSERT INTO tbl_recommendations
        (cust_id, session_id, product_id, boutique_id,
         tcat_id, mcat_id, ecat_id,
         recommendation_type, score, rank_position, generated_at)
        VALUES (%s,%s,%s,%s,%s,%s,%s,'personalized',%s,%s,%s)
        ON DUPLICATE KEY UPDATE
            score = VALUES(score),
            rank_position = VALUES(rank_position),
            generated_at = VALUES(generated_at)
        """, (
            pref['cust_id'],
            pref['session_id'],
            product['p_id'],
            pref['boutique_id'],
            product['tcat_id'],
            product['mcat_id'],
            product['ecat_id'],
            score,
            rank,
            datetime.now()
        ))

        rank += 1

db.commit()
print("Recommandations générées avec succès")
