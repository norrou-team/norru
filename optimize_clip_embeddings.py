"""
OPTIMISATION CLIP - Pré-calcul de tous les embeddings
Gains de performance : 500-1000ms → 50-200ms
"""

import pymysql
import torch
from PIL import Image
import os
from transformers import CLIPProcessor, CLIPModel
from tqdm import tqdm
import time

# Connexion base de données
db = pymysql.connect(
    host='localhost',
    user='root',
    password='',
    database='kimrah',
    cursorclass=pymysql.cursors.DictCursor
)

# Charger CLIP
print("🔄 Chargement du modèle CLIP...")
model = CLIPModel.from_pretrained("openai/clip-vit-base-patch32")
processor = CLIPProcessor.from_pretrained("openai/clip-vit-base-patch32")
device = torch.device("cuda" if torch.cuda.is_available() else "cpu")
model.to(device)
print(f"✅ CLIP chargé sur {device}\n")

def generate_image_embedding(image_path):
    """Génère l'embedding CLIP d'une image"""
    try:
        img = Image.open(image_path).convert("RGB").resize((224, 224))
        inputs = processor(images=img, return_tensors="pt").to(device)
        
        with torch.no_grad():
            features = model.get_image_features(**inputs)
            features = features / features.norm(dim=-1, keepdim=True)
        
        return features.cpu().numpy().flatten().tolist()
    except Exception as e:
        print(f"❌ Erreur {image_path}: {e}")
        return None

def main():
    cursor = db.cursor()
    
    # 1. Récupérer tous les produits avec images
    print("📋 Récupération des produits...")
    cursor.execute("""
        SELECT p_id, p_featured_photo 
        FROM tbl_product 
        WHERE p_is_active = 1 
          AND p_featured_photo IS NOT NULL 
          AND p_featured_photo != ''
        ORDER BY p_id
    """)
    products = cursor.fetchall()
    print(f"✅ {len(products)} produits trouvés\n")
    
    # 2. Vérifier combien ont déjà un embedding
    cursor.execute("""
        SELECT COUNT(*) as count 
        FROM tbl_product_vectors 
        WHERE image_vector IS NOT NULL
    """)
    existing = cursor.fetchone()['count']
    print(f"📊 {existing} embeddings déjà calculés\n")
    
    # 3. Générer les embeddings manquants
    success = 0
    skipped = 0
    errors = 0
    
    start_time = time.time()
    
    for product in tqdm(products, desc="Génération embeddings"):
        p_id = product['p_id']
        photo = product['p_featured_photo']
        
        # Vérifier si déjà calculé
        cursor.execute(
            "SELECT image_vector FROM tbl_product_vectors WHERE p_id = %s",
            (p_id,)
        )
        result = cursor.fetchone()
        
        if result and result['image_vector']:
            skipped += 1
            continue
        
        # Construire chemin image
        image_path = f"boutique/admin_fin/assets/uploads/{photo}"
        
        if not os.path.exists(image_path):
            print(f"⚠️ Image introuvable: {image_path}")
            errors += 1
            continue
        
        # Générer embedding
        embedding = generate_image_embedding(image_path)
        
        if embedding is None:
            errors += 1
            continue
        
        # Sauvegarder dans DB
        embedding_json = str(embedding)
        
        if result:
            # UPDATE
            cursor.execute("""
                UPDATE tbl_product_vectors 
                SET image_vector = %s 
                WHERE p_id = %s
            """, (embedding_json, p_id))
        else:
            # INSERT
            cursor.execute("""
                INSERT INTO tbl_product_vectors (p_id, image_vector) 
                VALUES (%s, %s)
            """, (p_id, embedding_json))
        
        db.commit()
        success += 1
    
    elapsed = time.time() - start_time
    
    # 4. Rapport final
    print("\n" + "="*60)
    print("📊 RAPPORT D'OPTIMISATION")
    print("="*60)
    print(f"✅ Nouveaux embeddings générés : {success}")
    print(f"⏩ Déjà existants (ignorés)    : {skipped}")
    print(f"❌ Erreurs                     : {errors}")
    print(f"⏱️  Temps total                : {elapsed:.2f}s")
    print(f"⚡ Vitesse moyenne             : {elapsed/len(products):.2f}s/produit")
    print("="*60)
    
    # 5. Vérifier index MySQL
    print("\n🔍 Vérification des index...")
    cursor.execute("SHOW INDEX FROM tbl_product_vectors WHERE Key_name = 'idx_image_vector'")
    if not cursor.fetchone():
        print("⚠️ Index manquant. Création...")
        cursor.execute("""
            ALTER TABLE tbl_product_vectors 
            ADD INDEX idx_image_vector (p_id) 
        """)
        print("✅ Index créé")
    else:
        print("✅ Index déjà présent")
    
    cursor.close()
    db.close()
    
    print("\n🎉 Optimisation terminée !")
    print("\n💡 Pour utiliser les embeddings pré-calculés:")
    print("   1. Modifier api_search_v2.py ligne ~1230")
    print("   2. Changer 'real_time_encoding = True' → False")
    print("   3. Performance attendue : 500-1000ms → 50-200ms")

if __name__ == "__main__":
    main()
