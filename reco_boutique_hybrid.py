#!/usr/bin/env python3
import sys, json
import mysql.connector
from sklearn.metrics.pairwise import cosine_similarity
from sentence_transformers import SentenceTransformer
import numpy as np

id_boutique=int(sys.argv[1])

db=mysql.connector.connect(host="localhost",user="root",password="",database="kimrah")
cursor=db.cursor(dictionary=True)

# Récupérer tous les produits actifs de la boutique
cursor.execute("SELECT p_id, p_name, p_short_description FROM tbl_product WHERE nom_boutique=(SELECT nom_boutique FROM tbl_boutiques WHERE id=%s) AND p_is_active=1",(id_boutique,))
produits=cursor.fetchall()

if not produits:
    print(json.dumps([]))
    sys.exit()

# Historique utilisateur simulé (TODO: remplacer par vrai historique)
user_history=[p['p_short_description'] for p in produits[:3]]

model=SentenceTransformer('paraphrase-MiniLM-L6-v2')

# Recommandation hybride: style utilisateur + produits similaires
if user_history:
    user_vec=model.encode(user_history)
    prod_vecs=model.encode([p['p_short_description'] for p in produits])
    sims=cosine_similarity(user_vec, prod_vecs).mean(axis=0)
    reco_ids=[produits[i]['p_id'] for i in sims.argsort()[::-1][:5]]
else:
    reco_ids=[]

print(json.dumps(reco_ids))
