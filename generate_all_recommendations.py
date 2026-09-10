#!/usr/bin/env python3
# -*- coding: utf-8 -*-

import mysql.connector
from sklearn.feature_extraction.text import TfidfVectorizer
from sklearn.metrics.pairwise import cosine_similarity
import numpy as np

# ---------- CONFIGURATION DB ----------
db = mysql.connector.connect(
    host="localhost",
    user="root",
    password="",
    database="kimrah"
)
cursor = db.cursor(dictionary=True)

# ---------- PARAMÈTRES ----------
WEIGHTS = {
    'click': 1.0,
    'cart': 1.5,
    'purchase': 2.0
}
TOP_N = 10  # nombre de produits recommandés par client

# ---------- RÉCUPÉRER TOUS LES PRODUITS ACTIFS ----------
cursor.execute("""
    SELECT p_id, nom_boutique, p_name, p_short_description
    FROM tbl_product
    WHERE p_is_active=1
""")
products = cursor.fetchall()

# Organiser par boutique
boutiques = {}
for p in products:
    boutiques.setdefault(p['nom_boutique'], []).append(p)

# ---------- FONCTION POUR CALCULER LES RECOMMANDATIONS ----------
def compute_recommendations(products_list):
    # Nettoyage du corpus
    corpus = []
    valid_products = []
    for p in products_list:
        text = (p['p_short_description'] or p['p_name'] or '').strip()
        if text:
            corpus.append(text)
            valid_products.append(p)

    if not corpus:
        return {}

    vectorizer = TfidfVectorizer(stop_words='english')
    prod_vecs = vectorizer.fit_transform(corpus)

    scores_matrix = cosine_similarity(prod_vecs)
    recs = {}
    for i, p in enumerate(valid_products):
        sim_indices = np.argsort(scores_matrix[i])[::-1]
        sim_indices = [idx for idx in sim_indices if idx != i]
        recs[p['p_id']] = [valid_products[idx]['p_id'] for idx in sim_indices[:TOP_N]]
    return recs

# ---------- VIDER LA TABLE tbl_recommendations ----------
cursor.execute("TRUNCATE TABLE tbl_recommendations")
db.commit()

# ---------- TRAITER CHAQUE BOUTIQUE ----------
for boutique_name, prod_list in boutiques.items():
    recs = compute_recommendations(prod_list)
    for p_id, recommended_ids in recs.items():
        for rank, rec_id in enumerate(recommended_ids, start=1):
            cursor.execute("""
                INSERT INTO tbl_recommendations (p_id, cust_id, nom_boutique, score)
                VALUES (%s, %s, %s, %s)
            """, (rec_id, 0, boutique_name, TOP_N - rank + 1))
db.commit()

print("✅ Recommandations générées avec succès pour toutes les boutiques.")
cursor.close()
db.close()
