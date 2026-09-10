#!/usr/bin/env python
# -*- coding: utf-8 -*-
"""
KIMRAH - MOTEUR DE RECHERCHE INTELLIGENT V2
Recherche sémantique par texte et image avec embeddings vectoriels
"""

import sys
import json
import argparse
import base64
import io
import numpy as np
import mysql.connector
from sentence_transformers import SentenceTransformer
from PIL import Image

# ============================================================
# CONFIGURATION
# ============================================================

DB_CONFIG = {
    "host": "localhost",
    "user": "root",
    "password": "",
    "database": "kimrah",
    "charset": "utf8mb4"
}

# Modèles (chargement lazy)
_text_model = None
_image_model = None

def get_text_model():
    global _text_model
    if _text_model is None:
        _text_model = SentenceTransformer("all-MiniLM-L6-v2")
    return _text_model

def get_image_model():
    global _image_model
    if _image_model is None:
        try:
            _image_model = SentenceTransformer("clip-ViT-B-32")
        except:
            _image_model = False
    return _image_model if _image_model is not False else None

# ============================================================
# SIMILARITÉ COSINUS
# ============================================================

def cosine_similarity(a, b):
    """Calcule la similarité cosinus entre deux vecteurs"""
    a = np.array(a).flatten()
    b = np.array(b).flatten()
    return np.dot(a, b) / (np.linalg.norm(a) * np.linalg.norm(b) + 1e-10)

# ============================================================
# RECHERCHE SÉMANTIQUE PAR TEXTE
# ============================================================

def search_by_text(keyword, limit=20):
    """Recherche sémantique par texte en utilisant les embeddings"""
    if not keyword or len(keyword) < 2:
        return []
    
    # Encoder la requête
    model = get_text_model()
    query_embedding = model.encode(keyword, normalize_embeddings=True).tolist()
    
    # Connexion DB
    conn = mysql.connector.connect(**DB_CONFIG)
    cur = conn.cursor(dictionary=True)
    
# ============================================================
# RECHERCHE PAR IMAGE
# ============================================================

def search_by_image(image_base64, limit=20):
    """Recherche visuelle par similarité d'images"""
    image_model = get_image_model()
    if not image_model:
        return []
    
    try:
        # Décoder l'image
        if ',' in image_base64:
            image_base64 = image_base64.split(',')[1]
        
        image_bytes = base64.b64decode(image_base64)
        img = Image.open(io.BytesIO(image_bytes)).convert('RGB')
        
        # Encoder l'image
        query_embedding = image_model.encode(img).astype('float32').tolist()
        
        # Connexion DB
        conn = mysql.connector.connect(**DB_CONFIG)
        cur = conn.cursor(dictionary=True)
        
        cur.execute("""
            SELECT 
                p.p_id, p.p_name, p.p_featured_photo, p.p_current_price,
                p.p_old_price, p.p_qty, p.date_publication, p.offre_speciale,
                p.p_total_view, pv.image_vector,
                s.nom_boutique, ec.ecat_name, mc.mcat_name
            FROM tbl_product p
            INNER JOIN tbl_product_vectors pv ON p.p_id = pv.product_id
            LEFT JOIN tbl_settings s ON p.proprietaire = s.id
            LEFT JOIN tbl_end_category ec ON p.ecat_id = ec.ecat_id
            LEFT JOIN tbl_mid_category mc ON ec.mcat_id = mc.mcat_id
            WHERE pv.image_vector IS NOT NULL AND p.p_is_active = 1
            LIMIT 200
        """)
        
        products = cur.fetchall()
        cur.close()
        conn.close()
        
        # Calculer les similarités
        results = []
        for product in products:
            try:
                product_embedding = json.loads(product['image_vector'])
                similarity = cosine_similarity(query_embedding, product_embedding)
                
                product['score'] = int(similarity * 100)
                product['image_vector'] = None
                results.append(product)
            except:
                continue
        
        results.sort(key=lambda x: x['score'], reverse=True)
        return results[:limit]
        
    except Exception as e:
        print(f"Erreur recherche image: {e}", file=sys.stderr)
        return []

# ============================================================
# RECHERCHE PAR ATTRIBUTS
# ============================================================

def search_by_attributes(keyword, limit=20):
    """Recherche par attributs (couleur, type, matériau, etc.)"""
    conn = mysql.connector.connect(**DB_CONFIG)
    cur = conn.cursor(dictionary=True)
    
    # Rechercher les attributs
    cur.execute("""
        SELECT DISTINCT pa.product_id
        FROM tbl_product_attributes pa
        WHERE pa.attr_value LIKE %s
        LIMIT 100
    """, (f"%{keyword}%",))
    
    product_ids = [row['product_id'] for row in cur.fetchall()]
    
    if not product_ids:
        cur.close()
        conn.close()
        return []
    
    # Récupérer les produits
    placeholders = ','.join(['%s'] * len(product_ids))
    cur.execute(f"""
        SELECT 
            p.p_id, p.p_name, p.p_featured_photo, p.p_current_price,
            p.p_old_price, p.p_qty, p.date_publication, p.offre_speciale,
            p.p_total_view,
            s.nom_boutique, ec.ecat_name, mc.mcat_name
        FROM tbl_product p
        LEFT JOIN tbl_settings s ON p.proprietaire = s.id
        LEFT JOIN tbl_end_category ec ON p.ecat_id = ec.ecat_id
        LEFT JOIN tbl_mid_category mc ON ec.mcat_id = mc.mcat_id
        WHERE p.p_id IN ({placeholders}) AND p.p_is_active = 1
    """, product_ids)
    
    results = cur.fetchall()
    cur.close()
    conn.close()
    
    for product in results:
        product['score'] = 85
    
    return results[:limit]

# ============================================================
# MAIN
# ============================================================

def main():
    parser = argparse.ArgumentParser(description='Moteur de recherche intelligent Kimrah')
    parser.add_argument('--keyword', type=str, default='', help='Mot-clé de recherche')
    parser.add_argument('--image_base64', type=str, default='', help='Image en base64')
    parser.add_argument('--limit', type=int, default=20, help='Nombre de résultats')
    
    args = parser.parse_args()
    
    try:
        results = []
        
        # Recherche multimodale (texte + image)
        if args.keyword and args.image_base64:
            text_results = search_by_text(args.keyword, 50)
            image_results = search_by_image(args.image_base64, 50)
            
            # Fusionner (60% texte + 40% image)
            combined = {}
            for p in text_results:
                combined[p['p_id']] = p
                combined[p['p_id']]['score'] = p['score'] * 0.6
            
            for p in image_results:
                if p['p_id'] in combined:
                    combined[p['p_id']]['score'] += p['score'] * 0.4
                else:
                    combined[p['p_id']] = p
                    combined[p['p_id']]['score'] = p['score'] * 0.4
            
            results = list(combined.values())
            results.sort(key=lambda x: x['score'], reverse=True)
            results = results[:args.limit]
            
        elif args.image_base64:
            results = search_by_image(args.image_base64, args.limit)
            
        elif args.keyword:
            # Recherche hybride (sémantique + attributs)
            semantic = search_by_text(args.keyword, args.limit)
            attributes = search_by_attributes(args.keyword, args.limit // 2)
            
            seen = set()
            for p in semantic + attributes:
                if p['p_id'] not in seen:
                    seen.add(p['p_id'])
                    results.append(p)
            
            results = results[:args.limit]
        
        # Nettoyer pour JSON
        for p in results:
            if 'search_embedding' in p:
                p['search_embedding'] = None
            if 'image_vector' in p:
                p['image_vector'] = None
        
        print(json.dumps(results, ensure_ascii=False))
        
    except Exception as e:
        print(json.dumps({"error": str(e)}), file=sys.stderr)
        print(json.dumps([]))

if __name__ == '__main__':
    main
# ------------------------------
# Recherche par image (vecteur)
# ------------------------------
if args.image_base64:
    # Décodage image et calcul embedding (ici mock, remplacer par CLIP/Modèle réel)
    image_vec = np.random.rand(512).astype(np.float32)
    
    cur.execute("SELECT product_id, image_vector FROM tbl_product_vectors WHERE image_vector IS NOT NULL")
    candidates = cur.fetchall()
    sims = []
    for c in candidates:
        vec = np.array(json.loads(c['image_vector']))
        score = float(cosine_similarity([image_vec], [vec])[0][0] * 100)
        sims.append((c['product_id'], score))
    
    sims.sort(key=lambda x: x[1], reverse=True)
    top_ids = [pid for pid, _ in sims[:10]]
    if top_ids:
        format_strings = ",".join(["%s"] * len(top_ids))
        cur.execute(f"SELECT * FROM tbl_product WHERE p_id IN ({format_strings})", tuple(top_ids))
        products.extend(cur.fetchall())

# ------------------------------
# Ajouter un score aléatoire (ou remplacer par score ML réel)
# ------------------------------
for p in products:
    p['score'] = np.random.randint(70, 100)

# ------------------------------
# Retour JSON
# ------------------------------
print(json.dumps(products, ensure_ascii=False))

# ------------------------------
# Fermeture connexion
# ------------------------------
cur.close()
conn.close()
