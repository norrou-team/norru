"""
Test d'enregistrement des embeddings d'images dans tbl_product_vectors
"""
import mysql.connector
import os
from pathlib import Path

DB_CONFIG = {
    "host": "localhost",
    "user": "root",
    "password": "",
    "database": "kimrah"
}

def test_image_vectors():
    """Vérifie l'état des embeddings d'images"""
    
    print("="*70)
    print("🔍 TEST EMBEDDINGS D'IMAGES - tbl_product_vectors")
    print("="*70)
    
    try:
        conn = mysql.connector.connect(**DB_CONFIG)
        cur = conn.cursor(dictionary=True)
        
        # 1. Vérifier la structure de la table
        print("\n📋 Structure de la table tbl_product_vectors:")
        print("-"*70)
        cur.execute("DESCRIBE tbl_product_vectors")
        for col in cur.fetchall():
            print(f"  - {col['Field']:<20} {col['Type']:<30} {col['Null']}")
        
        # 2. Statistiques globales
        print("\n📊 Statistiques:")
        print("-"*70)
        
        cur.execute("SELECT COUNT(*) as total FROM tbl_product_vectors")
        total = cur.fetchone()['total']
        print(f"Total enregistrements: {total}")
        
        cur.execute("""
            SELECT COUNT(*) as total 
            FROM tbl_product_vectors 
            WHERE feature_vector IS NOT NULL
        """)
        with_text = cur.fetchone()['total']
        print(f"✅ Avec feature_vector (texte): {with_text}")
        
        cur.execute("""
            SELECT COUNT(*) as total 
            FROM tbl_product_vectors 
            WHERE image_vector IS NOT NULL
        """)
        with_image = cur.fetchone()['total']
        print(f"📸 Avec image_vector: {with_image}")
        
        # 3. Exemples de produits avec embeddings
        print("\n📦 Exemples de produits (10 premiers):")
        print("-"*70)
        
        cur.execute("""
            SELECT 
                pv.id, pv.p_id, 
                p.p_name, p.p_featured_photo,
                CASE WHEN pv.feature_vector IS NOT NULL THEN '✅' ELSE '❌' END as has_text,
                CASE WHEN pv.image_vector IS NOT NULL THEN '✅' ELSE '❌' END as has_image,
                pv.model_version,
                pv.created_at
            FROM tbl_product_vectors pv
            LEFT JOIN tbl_product p ON p.p_id = pv.p_id
            ORDER BY pv.created_at DESC
            LIMIT 10
        """)
        
        for row in cur.fetchall():
            print(f"\n[{row['id']}] Produit ID: {row['p_id']}")
            print(f"    Nom: {row['p_name'][:50] if row['p_name'] else 'N/A'}")
            print(f"    Photo: {row['p_featured_photo'] or 'Aucune'}")
            print(f"    Text embedding: {row['has_text']}")
            print(f"    Image embedding: {row['has_image']}")
            print(f"    Modèle: {row['model_version']}")
            print(f"    Date: {row['created_at']}")
        
        # 4. Vérifier les chemins d'images
        print("\n📁 Vérification des chemins d'images:")
        print("-"*70)
        
        cur.execute("""
            SELECT p.p_id, p.p_name, p.p_featured_photo
            FROM tbl_product p
            INNER JOIN tbl_product_vectors pv ON pv.p_id = p.p_id
            WHERE p.p_featured_photo IS NOT NULL
              AND pv.image_vector IS NULL
            LIMIT 5
        """)
        
        products_without_image_vector = cur.fetchall()
        
        if products_without_image_vector:
            print(f"⚠️ {len(products_without_image_vector)} produits SANS image_vector mais AVEC photo:")
            
            for p in products_without_image_vector:
                photo_path = f"boutique/admin_fin/assets/assets/uploads/{p['p_featured_photo']}"
                exists = os.path.exists(photo_path)
                status = "✅ Existe" if exists else "❌ Manquant"
                
                print(f"\n  [{p['p_id']}] {p['p_name'][:40]}")
                print(f"      Photo DB: {p['p_featured_photo']}")
                print(f"      Chemin: {photo_path}")
                print(f"      Status: {status}")
        else:
            print("✅ Tous les produits avec photos ont leur image_vector!")
        
        # 5. Produits récents à analyser
        print("\n📝 Produits récents à analyser:")
        print("-"*70)
        
        cur.execute("""
            SELECT p.p_id, p.p_name, p.p_featured_photo
            FROM tbl_product p
            LEFT JOIN tbl_product_vectors pv ON pv.p_id = p.p_id
            WHERE pv.p_id IS NULL
              AND p.p_is_active = 1
              AND p.p_featured_photo IS NOT NULL
            ORDER BY p.p_id DESC
            LIMIT 5
        """)
        
        unprocessed = cur.fetchall()
        
        if unprocessed:
            print(f"⚠️ {len(unprocessed)} produits non analysés:")
            for p in unprocessed:
                print(f"  - [{p['p_id']}] {p['p_name'][:50]}")
                print(f"    💡 Analysez avec: POST /analyze-product")
        else:
            print("✅ Tous les produits actifs avec photos sont analysés!")
        
        # 6. Recommandations
        print("\n💡 RECOMMANDATIONS:")
        print("="*70)
        
        if with_image == 0:
            print("❌ AUCUN image_vector enregistré!")
            print("\n📋 Actions requises:")
            print("1. Vérifiez que le modèle CLIP est installé:")
            print("   pip install sentence-transformers")
            print("   pip install clip-by-openai")
            print("\n2. Vérifiez que les images existent dans:")
            print("   boutique/admin_fin/assets/assets/uploads/")
            print("\n3. Relancez l'analyse des produits:")
            print("   POST http://127.0.0.1:8000/analyze-product")
            print("   (pour chaque produit)")
        elif with_image < total:
            print(f"⚠️ {total - with_image} produits sans image_vector")
            print(f"💡 Relancez l'analyse pour ces produits")
        else:
            print("✅ Tous les produits ont leur image_vector!")
            print("🎯 La recherche par image est opérationnelle!")
        
        # 7. Test de dimensions
        print("\n🔬 Test de dimensions des vecteurs:")
        print("-"*70)
        
        cur.execute("""
            SELECT p_id, feature_vector, image_vector
            FROM tbl_product_vectors
            WHERE feature_vector IS NOT NULL
              AND image_vector IS NOT NULL
            LIMIT 1
        """)
        
        sample = cur.fetchone()
        if sample:
            import json
            
            feature_vec = json.loads(sample['feature_vector'])
            image_vec = json.loads(sample['image_vector'])
            
            print(f"✅ Produit {sample['p_id']}:")
            print(f"   - feature_vector (texte): {len(feature_vec)} dimensions")
            print(f"   - image_vector (CLIP): {len(image_vec)} dimensions")
            
            if len(feature_vec) == 384 and len(image_vec) == 512:
                print("✅ Dimensions correctes!")
            else:
                print(f"⚠️ Dimensions inattendues!")
        else:
            print("⚠️ Aucun produit avec les deux vecteurs pour tester")
        
        conn.close()
        
    except mysql.connector.Error as e:
        print(f"\n❌ ERREUR MySQL: {e}")
        print("\n💡 Vérifiez:")
        print("   - MySQL est démarré (XAMPP)")
        print("   - La base 'kimrah' existe")
        print("   - La table 'tbl_product_vectors' existe")
    except Exception as e:
        print(f"\n❌ ERREUR: {e}")
        import traceback
        traceback.print_exc()
    
    print("\n" + "="*70)

if __name__ == "__main__":
    test_image_vectors()
