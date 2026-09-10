import mysql.connector
import pandas as pd
from sklearn.feature_extraction.text import TfidfVectorizer
from sklearn.metrics.pairwise import cosine_similarity

# Connexion à la base de données MySQL
def connect_db():
    return mysql.connector.connect(
        host="localhost",
        user="root",
        password="",  # Ajouter le mot de passe MySQL
        database="ecommerceweb"
    )

# Récupérer les produits (y compris les offres spéciales)
def fetch_product_data():
    conn = connect_db()
    cursor = conn.cursor(dictionary=True)

    query = """
        SELECT p.p_id, p.p_name, p.p_description, p.p_current_price, p.offre_speciale
        FROM tbl_product p
        WHERE p.p_is_active = 1
    """
    cursor.execute(query)
    products = cursor.fetchall()
    cursor.close()
    conn.close()
    return pd.DataFrame(products)

# Recommandations basées sur le contenu avec un biais pour les offres spéciales
def content_based_recommendations(product_id):
    df = fetch_product_data()

    # Utiliser TF-IDF pour vectoriser les descriptions de produits
    tfidf = TfidfVectorizer(stop_words='french')
    tfidf_matrix = tfidf.fit_transform(df['p_description'])

    # Calculer la similarité cosinus entre les produits
    cosine_sim = cosine_similarity(tfidf_matrix, tfidf_matrix)

    # Obtenir l'indice du produit courant
    idx = df[df['p_id'] == product_id].index[0]

    # Similitude de tous les produits par rapport à celui en cours
    sim_scores = list(enumerate(cosine_sim[idx]))

    # Trier les produits par similarité
    sim_scores = sorted(sim_scores, key=lambda x: x[1], reverse=True)

    # Récupérer les indices des produits les plus similaires
    product_indices = [i[0] for i in sim_scores[1:6]]

    # Ajouter un biais pour les produits en promotion
    recommended_products = df.iloc[product_indices]
    recommended_products['score'] = recommended_products.apply(
        lambda row: row['score'] * 1.2 if row['offre_speciale'] == 1 else row['score'], axis=1
    )

    # Trier à nouveau en prenant en compte le biais des promotions
    return recommended_products.sort_values(by='score', ascending=False)

# Exemple d'appel de la fonction
if __name__ == "__main__":
    product_id = 1  # ID du produit de référence
    recommendations = content_based_recommendations(product_id)
    print(recommendations)
