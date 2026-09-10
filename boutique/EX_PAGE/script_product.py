#!/usr/bin/env python3
import sys
import mysql.connector
from decimal import Decimal
import json

# Fonction pour convertir les objets Decimal en float
def decimal_default(obj):
    if isinstance(obj, Decimal):
        return float(obj)
    raise TypeError(f"Type {obj} not serializable")

# Fonction pour récupérer les produits depuis la base de données avec tri et pagination
def fetch_products(nom_boutique, sort_by, direction, limit, offset):
    try:
        # Connexion à la base de données
        connection = mysql.connector.connect(
            host='localhost',
            database='ecommerceweb',
            user='root',
            password=''  # Mettez ici votre mot de passe MySQL
        )

        if connection.is_connected():
            cursor = connection.cursor(dictionary=True)

            # Requête pour compter le nombre total de produits
            count_query = """
                SELECT COUNT(*) AS total_products
                FROM tbl_product
                WHERE nom_boutique = %s
            """
            cursor.execute(count_query, (nom_boutique,))
            total_products = cursor.fetchone()['total_products']

            # Requête pour récupérer les produits avec pagination
            query = f"""
                SELECT p.p_id, p.p_name, p.p_current_price, p.p_featured_photo, p.nom_boutique,
       ecat.ecat_name, mcat.mcat_name, tcat.tcat_name,
       GROUP_CONCAT(CONCAT(pp.p_id, ':', pp.photo) SEPARATOR ',') AS p_thumb_images,
       IFNULL(AVG(r.rating), 0) AS avg_rating,
       IFNULL(COUNT(r.rt_id), 0) AS num_reviews, p.offre_speciale, p.p_qty, p.p_old_price,
       TIMESTAMPDIFF(SECOND, NOW(), p.end_date) AS time_remaining_seconds, b.id AS boutique_id, b.id_proprietaire
FROM tbl_product p
LEFT JOIN tbl_product_photo pp ON p.p_id = pp.p_id
LEFT JOIN tbl_end_category ecat ON p.ecat_id = ecat.ecat_id
LEFT JOIN tbl_mid_category mcat ON p.mcat_id = mcat.mcat_id
LEFT JOIN tbl_top_category tcat ON p.tcat_id = tcat.tcat_id
LEFT JOIN tbl_rating r ON p.p_id = r.p_id
LEFT JOIN tbl_boutiques b ON p.nom_boutique = b.nom_boutique
WHERE p.nom_boutique = %s AND (p.offre_speciale = 1 OR p.offre_speciale = 0)
GROUP BY p.p_id
ORDER BY {sort_by} {direction}
LIMIT %s OFFSET %s;


            """

            
            cursor.execute(query, (nom_boutique, limit, offset))
            products = cursor.fetchall()

            # Retourner le résultat avec les informations de pagination
            return json.dumps({
                "products": products,
                "total_products": total_products
            }, default=decimal_default)

    except mysql.connector.Error as e:
        return json.dumps({"database_error": str(e)})

    finally:
        if 'connection' in locals() and connection.is_connected():
            cursor.close()
            connection.close()

# Exécution principale
if __name__ == '__main__':
    # Vérifier le nombre d'arguments
    if len(sys.argv) < 6:
        print(json.dumps({"error": "Nombre insuffisant d'arguments"}))
        sys.exit(1)

    boutique_name = sys.argv[1]
    sort_by = sys.argv[2]
    direction = sys.argv[3]
    try:
        limit = int(sys.argv[4])
        offset = int(sys.argv[5])
    except ValueError:
        print(json.dumps({"error": "Limit et offset doivent être des entiers"}))
        sys.exit(1)

    # Appeler la fonction pour récupérer les produits
    products_json = fetch_products(boutique_name, sort_by, direction, limit, offset)

    # Afficher la sortie JSON
    print(products_json)
