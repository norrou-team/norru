"""
Diagnostic de la base de données pour la recherche par image
"""
import mysql.connector
import os
from pathlib import Path

# Configuration DB (identique à api_search_v2.py)
DB = {
    "host": "localhost",
    "user": "root",
    "password": "",
    "database": "kimrah"
}

def check_database():
    """Vérifie l'état de la base de données"""
    
    print("="*70)
    print("🔍 DIAGNOSTIC BASE DE DONNÉES - RECHERCHE PAR IMAGE")
    print("="*70)
    
    try:
        conn = mysql.connector.connect(**DB)
        cur = conn.cursor(dictionary=True)
        
        # 1. Total de produits
        cur.execute("SELECT COUNT(*) as total FROM tbl_product")
        total = cur.fetchone()['total']
        print(f"\n📦 Total produits: {total}")
        
        # 2. Produits actifs
        cur.execute("SELECT COUNT(*) as total FROM tbl_product WHERE p_is_active = 1")
        actifs = cur.fetchone()['total']
        print(f"✅ Produits actifs: {actifs}")
        
        # 3. Produits avec photos
        cur.execute("""
            SELECT COUNT(*) as total 
            FROM tbl_product 
            WHERE p_featured_photo IS NOT NULL 
              AND p_featured_photo != ''
              AND p_is_active = 1
        """)
        avec_photos = cur.fetchone()['total']
        print(f"📸 Produits avec photos (actifs): {avec_photos}")
        
        # 4. Vérifier les 10 premières photos
        print(f"\n📁 Vérification des fichiers images (10 premiers produits):")
        print("-"*70)
        
        cur.execute("""
            SELECT p_id, p_name, p_featured_photo 
            FROM tbl_product 
            WHERE p_featured_photo IS NOT NULL 
              AND p_featured_photo != ''
              AND p_is_active = 1
            LIMIT 10
        """)
        
        photos_trouvees = 0
        photos_manquantes = 0
        
        for row in cur.fetchall():
            photo_path = f"boutique/admin_fin/assets/uploads/{row['p_featured_photo']}"
            exists = os.path.exists(photo_path)
            
            if exists:
                photos_trouvees += 1
                status = "✅"
            else:
                photos_manquantes += 1
                status = "❌"
            
            print(f"{status} [{row['p_id']}] {row['p_name'][:40]}")
            print(f"    Fichier: {row['p_featured_photo']}")
            if not exists:
                print(f"    ⚠️ Chemin introuvable: {photo_path}")
        
        print(f"\n📊 Résumé des 10 premiers:")
        print(f"   ✅ Photos trouvées: {photos_trouvees}")
        print(f"   ❌ Photos manquantes: {photos_manquantes}")
        
        # 5. Vérifier le dossier uploads
        print(f"\n📂 Vérification du dossier uploads:")
        print("-"*70)
        
        upload_dir = "boutique/admin_fin/assets/uploads"
        if os.path.exists(upload_dir):
            files = list(Path(upload_dir).glob("*.*"))
            images = [f for f in files if f.suffix.lower() in ['.jpg', '.jpeg', '.png', '.gif', '.webp']]
            print(f"✅ Dossier existe: {upload_dir}")
            print(f"📁 Total fichiers: {len(files)}")
            print(f"🖼️ Images trouvées: {len(images)}")
            
            if len(images) > 0:
                print(f"\n📝 Exemples d'images (5 premiers):")
                for img in images[:5]:
                    size = img.stat().st_size / 1024  # KB
                    print(f"   - {img.name} ({size:.1f} KB)")
            else:
                print(f"⚠️ Aucune image trouvée dans le dossier!")
        else:
            print(f"❌ Dossier introuvable: {upload_dir}")
            print(f"\n💡 Solutions possibles:")
            print(f"   1. Créez le dossier: {upload_dir}")
            print(f"   2. Vérifiez le chemin actuel: {os.getcwd()}")
            print(f"   3. Lancez le script depuis le bon dossier")
        
        # 6. Recommandations
        print(f"\n💡 RECOMMANDATIONS:")
        print("="*70)
        
        if avec_photos == 0:
            print("❌ Aucun produit actif avec photo!")
            print("   → Ajoutez des photos aux produits dans l'admin")
        elif photos_manquantes > 0:
            print(f"⚠️ {photos_manquantes}/10 photos manquantes sur le disque")
            print("   → Vérifiez que les fichiers sont bien uploadés")
        elif avec_photos < 20:
            print(f"⚠️ Seulement {avec_photos} produits avec photos")
            print("   → Ajoutez plus de photos pour de meilleurs résultats")
        else:
            print(f"✅ Base de données prête pour la recherche par image!")
            print(f"   → {avec_photos} produits avec photos disponibles")
        
        # 7. Tester le modèle CLIP
        print(f"\n🤖 Test du modèle CLIP:")
        print("-"*70)
        try:
            from sentence_transformers import SentenceTransformer
            from PIL import Image
            import numpy as np
            
            print("📥 Chargement du modèle CLIP...")
            model = SentenceTransformer('clip-ViT-B-32')
            print("✅ Modèle CLIP chargé avec succès!")
            
            # Tester avec une image factice
            print("🧪 Test d'encoding d'une image factice...")
            test_img = Image.new('RGB', (224, 224), color='red')
            embedding = model.encode(test_img)
            print(f"✅ Embedding généré: {embedding.shape} dimensions")
            
        except Exception as e:
            print(f"❌ Erreur avec CLIP: {e}")
            print("\n💡 Installation requise:")
            print("   pip install sentence-transformers")
            print("   pip install clip-by-openai")
        
        conn.close()
        
    except mysql.connector.Error as e:
        print(f"\n❌ ERREUR MySQL: {e}")
        print("\n💡 Vérifiez:")
        print("   - MySQL est démarré (XAMPP)")
        print("   - La base 'kimrah' existe")
        print("   - Les identifiants sont corrects")
    except Exception as e:
        print(f"\n❌ ERREUR: {e}")
    
    print("\n" + "="*70)

if __name__ == "__main__":
    check_database()
