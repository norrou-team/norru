import mysql.connector
import json
import sys

# Arguments
cust_id = int(sys.argv[1]) if len(sys.argv) > 1 else 0
id_boutique = int(sys.argv[2]) if len(sys.argv) > 2 else 0

try:
    conn = mysql.connector.connect(
        host="localhost",
        user="root",
        password="",
        database="kimrah"
    )
    cursor = conn.cursor(dictionary=True)

    # Si une boutique est précisée
    if id_boutique > 0:
        query = """
            SELECT p.p_id, p.p_name, p.p_featured_photo, p.p_current_price, 
                   p.p_old_price, p.nom_boutique, 
                   COALESCE(SUM(o.quantity), 0) AS total_vendu,
                   COALESCE(AVG(r.rating), 0) AS avg_rating
            FROM tbl_product p
            LEFT JOIN tbl_boutiques b ON p.nom_boutique = b.nom_boutique
            LEFT JOIN tbl_order o ON p.p_id = o.product_id
            LEFT JOIN tbl_rating r ON p.p_id = r.p_id
            WHERE b.id = %s
            GROUP BY p.p_id
            ORDER BY total_vendu DESC
            LIMIT 5
        """
        cursor.execute(query, (id_boutique,))
        best_sellers = cursor.fetchall()

        # Si aucune vente dans cette boutique → fallback global
        if not best_sellers:
            fallback_query = """
                SELECT p.p_id, p.p_name, p.p_featured_photo, p.p_current_price, 
                       p.p_old_price, p.nom_boutique, 
                       COALESCE(SUM(o.quantity), 0) AS total_vendu,
                       COALESCE(AVG(r.rating), 0) AS avg_rating
                FROM tbl_product p
                LEFT JOIN tbl_order o ON p.p_id = o.product_id
                LEFT JOIN tbl_rating r ON p.p_id = r.p_id
                GROUP BY p.p_id
                ORDER BY total_vendu DESC
                LIMIT 5
            """
            cursor.execute(fallback_query)
            best_sellers = cursor.fetchall()

    else:
        # Si pas de boutique → global direct
        cursor.execute("""
            SELECT p.p_id, p.p_name, p.p_featured_photo, p.p_current_price, 
                   p.p_old_price, p.nom_boutique, 
                   COALESCE(SUM(o.quantity), 0) AS total_vendu,
                   COALESCE(AVG(r.rating), 0) AS avg_rating
            FROM tbl_product p
            LEFT JOIN tbl_order o ON p.p_id = o.product_id
            LEFT JOIN tbl_rating r ON p.p_id = r.p_id
            GROUP BY p.p_id
            ORDER BY total_vendu DESC
            LIMIT 5
        """)
        best_sellers = cursor.fetchall()

    print(json.dumps(best_sellers, default=str))

except mysql.connector.Error as err:
    print(json.dumps({"error": f"Erreur MySQL : {err}"}))
finally:
    if conn.is_connected():
        cursor.close()
        conn.close()
