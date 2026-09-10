#!/usr/bin/env python3
# generate_recommendations.py
# Génère des recommandations globales et personnalisées par boutique

import mysql.connector, json, sys
from datetime import datetime
from sklearn.feature_extraction.text import TfidfVectorizer
from sklearn.metrics.pairwise import linear_kernel
import numpy as np

# --------------------------
# CONFIGURATION BASE DE DONNÉES
# --------------------------
DB_CFG = {
    "host": "localhost",
    "user": "root",
    "password": "",
    "database": "kimrah",
    "port": 3306
}

# --------------------------
# PARAMÈTRES DU MODÈLE
# --------------------------
TOP_K_PER_PRODUCT = 8
TOP_K_USER_RECO = 10
TOP_K_GLOBAL = 12

# Liste personnalisée de stop words français
FRENCH_STOP_WORDS = [
    "le","la","les","un","une","de","du","des","en","à","au","aux","et","ou","dans",
    "sur","par","pour","pas","ne","que","qui","quoi","avec","ce","cette","ces","son",
    "sa","ses","leur","leurs","comme","plus","moins","être","avoir","faire","tout",
    "tous","toute","toutes","nos","vos","mes","tes","ses","ils","elles","nous","vous",
    "mon","ma","mes","ton","ta","tes","donc","ainsi","car","mais","alors","où","là",
    "très","peu","chaque","autre","encore","encore","sous","entre"
]

# --------------------------
# CONNEXION MYSQL
# --------------------------
db = mysql.connector.connect(**DB_CFG)
cur = db.cursor(dictionary=True)

print("🔹 Démarrage de la génération des recommandations...")

# --------------------------
# RÉCUPÉRATION DES PRODUITS ACTIFS
# --------------------------
cur.execute("""
    SELECT p_id, nom_boutique, p_name, 
           COALESCE(p_short_description,'') AS p_short_description
    FROM tbl_product 
    WHERE p_is_active=1
""")
rows = cur.fetchall()

if not rows:
    print("❌ Aucun produit actif trouvé.")
    db.close()
    sys.exit(0)

# --------------------------
# GROUPEMENT PAR BOUTIQUE
# --------------------------
by_boutique = {}
for r in rows:
    nb = r['nom_boutique'] or ''
    by_boutique.setdefault(nb, []).append(r)

# --------------------------
# FONCTIONS D'ENREGISTREMENT
# --------------------------
def save_global(nom_boutique, product_ids):
    js = json.dumps(product_ids)
    cur.execute("""
        INSERT INTO tbl_recommendations (nom_boutique, recommended_products, date_update)
        VALUES (%s,%s,NOW())
        ON DUPLICATE KEY UPDATE 
            recommended_products=VALUES(recommended_products),
            date_update=NOW()
    """, (nom_boutique, js))
    db.commit()

def save_user(cust_id, session_id, ip, nom_boutique, product_ids):
    js = json.dumps(product_ids)
    cur.execute("""
        INSERT INTO tbl_user_recommendations 
            (cust_id, session_id, ip_address, nom_boutique, recommended_products, date_generated)
        VALUES (%s,%s,%s,%s,%s,NOW())
        ON DUPLICATE KEY UPDATE 
            recommended_products=VALUES(recommended_products),
            date_generated=NOW()
    """, (cust_id, session_id, ip, nom_boutique, js))
    db.commit()

# --------------------------
# TRAITEMENT PAR BOUTIQUE
# --------------------------
for nom_boutique, products in by_boutique.items():
    print(f"\n🛍️ Boutique : {nom_boutique} ({len(products)} produits)")

    corpus = [(p['p_name'] or '') + " " + (p['p_short_description'] or '') for p in products]
    ids = [p['p_id'] for p in products]

    # Si peu de produits → fallback produits populaires
    if len(corpus) < 2:
        cur.execute("""
            SELECT p_id FROM tbl_product 
            WHERE nom_boutique=%s AND p_is_active=1 
            ORDER BY p_total_view DESC LIMIT %s
        """, (nom_boutique, TOP_K_GLOBAL))
        top = [r['p_id'] for r in cur.fetchall()]
        save_global(nom_boutique, top)
        print("⚙️ Fallback : produits populaires enregistrés.")
        continue

    # TF-IDF avec stop words français et bigrammes
    vectorizer = TfidfVectorizer(
        stop_words=FRENCH_STOP_WORDS,
        lowercase=True,
        max_features=10000,
        ngram_range=(1, 2)
    )

    X = vectorizer.fit_transform(corpus)
    sim = linear_kernel(X, X)

    # Agrégation des similarités globales
    agg = {}
    for i in range(sim.shape[0]):
        row = sim[i].copy()
        row[i] = -1.0
        idxs = np.argsort(row)[::-1][:TOP_K_PER_PRODUCT]
        for j in idxs:
            if row[j] > 0:
                pid = ids[j]
                agg[pid] = agg.get(pid, 0) + row[j]

    ordered_global = [
        pid for pid, score in sorted(agg.items(), key=lambda x: x[1], reverse=True)
    ][:TOP_K_GLOBAL]

    if not ordered_global:
        cur.execute("""
            SELECT p_id FROM tbl_product 
            WHERE nom_boutique=%s AND p_is_active=1 
            ORDER BY p_total_view DESC LIMIT %s
        """, (nom_boutique, TOP_K_GLOBAL))
        ordered_global = [r['p_id'] for r in cur.fetchall()]

    save_global(nom_boutique, ordered_global)
    print(f"✅ Recommandations globales enregistrées ({len(ordered_global)})")

    # Recommandations personnalisées
    cur.execute("""
        SELECT DISTINCT cust_id, session_id, ip_address 
        FROM tbl_user_activity WHERE nom_boutique=%s
    """, (nom_boutique,))
    users = cur.fetchall()
    pid_to_idx = {pid: idx for idx, pid in enumerate(ids)}

    for u in users:
        cust_id = u.get('cust_id')
        session_id = u.get('session_id')
        ip_addr = u.get('ip_address')

        cur.execute("""
            SELECT DISTINCT product_id, activity_type 
            FROM tbl_user_activity
            WHERE nom_boutique=%s 
            AND (cust_id=%s OR session_id=%s OR ip_address=%s)
        """, (nom_boutique, cust_id, session_id, ip_addr))
        acts = cur.fetchall()

        if not acts:
            continue

        weights = {'view':1.0, 'like':2.0, 'add_to_cart':3.0, 'purchase':4.0}
        user_vec = None

        for a in acts:
            pid = a['product_id']
            typ = a.get('activity_type','view')
            if pid not in pid_to_idx:
                continue
            idx = pid_to_idx[pid]
            v = X[idx]
            w = weights.get(typ, 1.0)
            v = v.multiply(w)
            user_vec = v if user_vec is None else user_vec + v

        if user_vec is None:
            user_ids = ordered_global[:TOP_K_USER_RECO]
        else:
            sims_user = linear_kernel(user_vec, X).flatten()
            interacted = {a['product_id'] for a in acts}
            ranked = np.argsort(sims_user)[::-1]
            user_ids = []
            for idx in ranked:
                pid = ids[idx]
                if pid in interacted or sims_user[idx] <= 0:
                    continue
                user_ids.append(pid)
                if len(user_ids) >= TOP_K_USER_RECO:
                    break
            if not user_ids:
                user_ids = ordered_global[:TOP_K_USER_RECO]

        save_user(cust_id, session_id, ip_addr, nom_boutique, user_ids)

    print("👤 Recommandations personnalisées enregistrées.")

print("\n✅ Génération terminée avec succès.")
db.close()
