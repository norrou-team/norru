import mysql.connector
import json
import sys
from decimal import Decimal

def get_similar_products(product_id, boutique_name, weight_views=0.4, weight_purchases=0.5, weight_reviews=0.1):
    try:
        conn = mysql.connector.connect(
            host="localhost",
            user="root",
            password="",
            database="ecommerceweb"
        )
        cursor = conn.cursor(dictionary=True)

        # Requête SQL modifiée pour inclure la recommandation hybride (basée sur les vues, achats, critiques et contenu)
        query = """
        SELECT p.p_id, p.p_name, p.p_current_price, p.p_featured_photo, p.nom_boutique,
               ecat.ecat_name, mcat.mcat_name, tcat.tcat_name,
               GROUP_CONCAT(CONCAT(pp.p_id, ':', pp.photo) SEPARATOR ',') AS p_thumb_images,
               IFNULL(AVG(r.rating), 0) AS avg_rating,
               IFNULL(COUNT(r.rt_id), 0) AS num_reviews,
               COALESCE(SUM(CASE WHEN ua.activity_type = 'view' THEN 1 ELSE 0 END), 0) AS total_views,
               COALESCE(SUM(CASE WHEN ua.activity_type = 'purchase' THEN 1 ELSE 0 END), 0) AS total_purchases,
               COALESCE(MATCH(p.p_name, p.p_short_description, p.p_description) 
                        AGAINST ((SELECT p_name FROM tbl_product WHERE p_id = %s)) * 0.3, 0) AS content_similarity,
               
               -- Calcul du score basé sur les vues, achats, reviews et similarité de contenu
               ((COALESCE(SUM(CASE WHEN ua.activity_type = 'view' THEN 1 ELSE 0 END), 0) * %s)
                + (COALESCE(SUM(CASE WHEN ua.activity_type = 'purchase' THEN 1 ELSE 0 END), 0) * %s)
                + (IFNULL(COUNT(r.rt_id), 0) * %s)
                + COALESCE(MATCH(p.p_name, p.p_short_description, p.p_description) 
                           AGAINST ((SELECT p_name FROM tbl_product WHERE p_id = %s)) * 0.3, 0)) 
                AS collaborative_score

        FROM tbl_product p
        LEFT JOIN tbl_product_photo pp ON p.p_id = pp.p_id
        LEFT JOIN tbl_end_category ecat ON p.ecat_id = ecat.ecat_id
        LEFT JOIN tbl_mid_category mcat ON p.mcat_id = mcat.mcat_id
        LEFT JOIN tbl_top_category tcat ON p.tcat_id = tcat.tcat_id
        LEFT JOIN tbl_rating r ON p.p_id = r.p_id
        LEFT JOIN user_activity ua ON p.p_id = ua.product_id AND ua.nom_boutique = p.nom_boutique

        WHERE (p.ecat_id = (SELECT ecat_id FROM tbl_product WHERE p_id = %s)
           OR p.mcat_id = (SELECT mcat_id FROM tbl_product WHERE p_id = %s)
           OR p.tcat_id = (SELECT tcat_id FROM tbl_product WHERE p_id = %s))
          AND p.nom_boutique = %s
          AND p.p_id != %s

        GROUP BY p.p_id

        -- Ajout d'une condition pour ne récupérer que les produits ayant un collaborative_score > 0
        HAVING collaborative_score > 0

        ORDER BY collaborative_score DESC
        LIMIT 10
        """

        # Exécution de la requête
        cursor.execute(query, (product_id, weight_views, weight_purchases, weight_reviews, product_id, product_id, product_id, product_id, boutique_name, product_id))
        similar_products = cursor.fetchall()

        # Conversion des objets Decimal en float
        for product in similar_products:
            for key, value in product.items():
                if isinstance(value, Decimal):
                    product[key] = float(value)

        cursor.close()
        conn.close()

        return similar_products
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
        weight_views = float(sys.argv[3]) if len(sys.argv) > 3 else 0.4
        weight_purchases = float(sys.argv[4]) if len(sys.argv) > 4 else 0.5
        weight_reviews = float(sys.argv[5]) if len(sys.argv) > 5 else 0.1

        products = get_similar_products(product_id, boutique_name, weight_views, weight_purchases, weight_reviews)
        print(json.dumps(products, ensure_ascii=False))
    except Exception as e:
        print(json.dumps({"error": str(e)}))
