import mysql.connector
import json
import sys
from decimal import Decimal

def get_similar_products(product_id, boutique_name, user_id=None):
    try:
        conn = mysql.connector.connect(
            host="localhost",
            user="root",
            password="",
            database="ecommerceweb"
        )
        cursor = conn.cursor(dictionary=True)

        # Main recommendation query (hybrid content-based + collaborative filtering)
        query = """
       SELECT p.p_id, p.p_name, p.p_current_price, p.p_featured_photo, p.nom_boutique, p.p_qty, p.p_description, 
       p.p_feature, ecat.ecat_name, mcat.mcat_name, tcat.tcat_name,
       GROUP_CONCAT(CONCAT(pp.p_id, ':', pp.photo) SEPARATOR ',') AS p_thumb_images,
       IFNULL(AVG(r.rating), 0) AS avg_rating,
       IFNULL(COUNT(r.rt_id), 0) AS num_reviews,
       IFNULL(SUM(r.like_count), 0) AS total_likes,
       IFNULL(SUM(r.dislike_count), 0) AS total_dislikes,
       b.nom_boutique AS boutique_name, b.id_proprietaire AS proprietaire, b.id AS id_boutique,
       (p.p_current_price * 0.4 + 
        (SELECT COUNT(rt_id) FROM tbl_rating r2 WHERE r2.p_id = p.p_id) * 0.3 + 
        (SELECT IFNULL(AVG(rating), 0) FROM tbl_rating r3 WHERE r3.p_id = p.p_id) * 0.3
       ) AS recommendation_score
FROM tbl_product p
LEFT JOIN tbl_product_photo pp ON p.p_id = pp.p_id
LEFT JOIN tbl_end_category ecat ON p.ecat_id = ecat.ecat_id
LEFT JOIN tbl_mid_category mcat ON p.mcat_id = mcat.mcat_id
LEFT JOIN tbl_top_category tcat ON p.tcat_id = tcat.tcat_id
LEFT JOIN tbl_rating r ON p.p_id = r.p_id
LEFT JOIN tbl_boutiques b ON p.nom_boutique = b.nom_boutique
WHERE (p.ecat_id = (SELECT ecat_id FROM tbl_product WHERE p_id = %s)
   OR p.mcat_id = (SELECT mcat_id FROM tbl_product WHERE p_id = %s)
   OR p.tcat_id = (SELECT tcat_id FROM tbl_product WHERE p_id = %s))
   AND p.nom_boutique = %s
   AND p.p_id != %s
GROUP BY p.p_id
ORDER BY recommendation_score DESC
LIMIT 15

        """

        cursor.execute(query, (product_id, product_id, product_id, boutique_name, product_id))
        similar_products = cursor.fetchall()

        # Randomly select a few products for exploration (exploration component)
        query_random = """
        SELECT p.p_id, p.p_name, p.p_current_price, p.p_featured_photo, p.nom_boutique, p.p_qty, p.p_description, 
               ecat.ecat_name, mcat.mcat_name, tcat.tcat_name
        FROM tbl_product p
        LEFT JOIN tbl_end_category ecat ON p.ecat_id = ecat.ecat_id
        LEFT JOIN tbl_mid_category mcat ON p.mcat_id = mcat.mcat_id
        LEFT JOIN tbl_top_category tcat ON p.tcat_id = tcat.tcat_id
        WHERE p.p_id != %s
        ORDER BY RAND()
        LIMIT 5
        """

        cursor.execute(query_random, (product_id,))
        random_products = cursor.fetchall()

        # Combine similar products with a few random exploration products
        recommendations = similar_products + random_products

        # Convert Decimal objects to float for JSON serialization
        for product in recommendations:
            for key, value in product.items():
                if isinstance(value, Decimal):
                    product[key] = float(value)

        cursor.close()
        conn.close()

        return recommendations
    except mysql.connector.Error as db_err:
        return {"database_error": str(db_err)}
    except Exception as e:
        return {"error": str(e)}

if __name__ == "__main__":
    try:
        if len(sys.argv) < 3:
            raise ValueError("Missing product_id or boutique_name argument")
        
        product_id = sys.argv[1]
        boutique_name = sys.argv[2]

        products = get_similar_products(product_id, boutique_name)
        print(json.dumps(products, ensure_ascii=False))
    except Exception as e:
        print(json.dumps({"error": str(e)}))
