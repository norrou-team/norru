import mysql.connector
import json
from sklearn.metrics.pairwise import cosine_similarity
import pandas as pd

# Connexion à la base de données MySQL
conn = mysql.connector.connect(
    host="localhost",
    user="root",
    password="",
    database="ecommerceweb"
)

# Récupérer les informations des produits similaires par boutique
def get_similar_products_by_boutique(boutique_name):
    cursor = conn.cursor(dictionary=True)

    cursor.execute("""
        SELECT p_id, p_name, p_featured_photo 
        FROM tbl_product 
        WHERE nom_boutique = %s
    """, (boutique_name,))
    similar_products = cursor.fetchall()
    cursor.close()
    return similar_products

# Recommandations collaboratives basées sur les activités des utilisateurs
def get_collaborative_recommendations(user_id, boutique_name):
    cursor = conn.cursor(dictionary=True)
    
    cursor.execute("""
        SELECT cust_id, product_id, activity_type 
        FROM user_activity
        WHERE cust_id = %s
        AND nom_boutique = %s
    """, (user_id, boutique_name))
    user_activity = cursor.fetchall()

    if not user_activity:
        return []  # Aucun historique d'activité trouvé

    df = pd.DataFrame(user_activity)
    user_product_pivot = df.pivot(index='cust_id', columns='product_id', values='activity_type').fillna(0)
    
    # Calculer la similarité des utilisateurs
    user_similarity = cosine_similarity(user_product_pivot)
    
    # Identifier l'index de l'utilisateur courant
    user_idx = df['cust_id'].tolist().index(user_id)
    
    # Récupérer les utilisateurs les plus similaires
    similar_users = user_similarity[user_idx].argsort()[-5:][::-1]
    recommendations = []

    for user in similar_users:
        recommended_products = user_product_pivot.columns[user_product_pivot.iloc[user] > 0].tolist()
        recommendations.extend(recommended_products)
    
    cursor.close()
    return list(set(recommendations))

# Récupérer les produits populaires et les offres spéciales pour une boutique spécifique
def get_popular_and_special_offers(boutique_name):
    cursor = conn.cursor(dictionary=True)

    # Récupérer les produits populaires (basé sur les vues)
    cursor.execute("""
        SELECT p_id, p_name, p_featured_photo 
        FROM tbl_product 
        WHERE nom_boutique = %s
        ORDER BY p_total_view DESC 
        LIMIT 5
    """, (boutique_name,))
    popular_products = cursor.fetchall()

    # Récupérer les offres spéciales en cours
    cursor.execute("""
        SELECT p_id, p_name, p_featured_photo 
        FROM tbl_product 
        WHERE nom_boutique = %s
        AND offre_speciale = 1 
        AND NOW() BETWEEN start_date AND end_date
    """, (boutique_name,))
    special_offers = cursor.fetchall()
    
    cursor.close()
    return popular_products, special_offers

# Segmentation des utilisateurs pour déterminer leur type
def segment_user(user_id):
    if user_id is None:
        return 'new_user'  # Nouveau visiteur

    cursor = conn.cursor(dictionary=True)
    cursor.execute("""
        SELECT user_type 
        FROM tbl_users 
        WHERE user_id = %s
    """, (user_id,))
    user = cursor.fetchone()
    cursor.close()

    if user:
        return user['user_type']
    else:
        return 'regular_user'  # Utilisateur régulier par défaut

# Recommandation hybride personnalisée par boutique en temps réel
def get_hybrid_recommendations(boutique_name, user_id=None):
    user_type = segment_user(user_id)

    # Récupérer les produits populaires et offres spéciales
    popular_products, special_offers = get_popular_and_special_offers(boutique_name)

    if user_type == 'new_user':
        # Si c'est un nouveau visiteur, on recommande des produits populaires et des offres spéciales
        return popular_products + special_offers

    # Si l'utilisateur est connu, on combine les recommandations collaboratives avec celles basées sur la boutique
    collaborative_recommendations = get_collaborative_recommendations(user_id, boutique_name)

    # Produits similaires de la boutique
    similar_products = get_similar_products_by_boutique(boutique_name)

    # Combiner toutes les recommandations
    all_recommendations = (
        similar_products +
        collaborative_recommendations +
        popular_products +
        special_offers
    )

    # Supprimer les doublons
    unique_recommendations = {rec['p_id']: rec for rec in all_recommendations}.values()

    return list(unique_recommendations)

# Fonction principale pour tester le système de recommandation en temps réel
if __name__ == "__main__":
    get_boutique = "@cheemi_mode"  # Nom de la boutique récupéré dynamiquement (par exemple via URL ou formulaire)
    user_id = None  # Remplacer par un ID d'utilisateur ou laisser None pour un nouveau visiteur

    recommendations = get_hybrid_recommendations(get_boutique, user_id)
    
    # Sortie JSON des recommandations
    print(json.dumps(recommendations, ensure_ascii=False, indent=4))
