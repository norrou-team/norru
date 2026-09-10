"""
Diagnostic des chemins d'images
Trouve où sont réellement stockées les images des produits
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

def find_images():
    """Trouve où sont les images des produits"""
    
    print("="*70)
    print("🔍 DIAGNOSTIC DES CHEMINS D'IMAGES")
    print("="*70)
    
    try:
        conn = mysql.connector.connect(**DB_CONFIG)
        cur = conn.cursor(dictionary=True)
        
        # Récupérer 10 produits avec photos
        print("\n📦 Récupération de 10 produits avec photos...")
        cur.execute("""
            SELECT p_id, p_name, p_featured_photo
            FROM tbl_product
            WHERE p_featured_photo IS NOT NULL
              AND p_featured_photo != ''
            LIMIT 10
        """)
        
        products = cur.fetchall()
        print(f"✅ {len(products)} produits trouvés\n")
        
        if len(products) == 0:
            print("❌ Aucun produit avec photo dans la base!")
            conn.close()
            return
        
        # Dossier courant
        current_dir = os.getcwd()
        print(f"📂 Dossier courant: {current_dir}\n")
        
        # Chemins possibles à tester
        base_paths = [
            "assets/uploads",
            "assets/assets/uploads",
            "boutique/admin_fin/assets/uploads",
            "boutique/admin_fin/assets/assets/uploads",
            "uploads",
            "../uploads",
            "../../uploads"
        ]
        
        print("🔍 Test de chemins possibles:\n")
        print("-"*70)
        
        found_paths = {}
        
        for product in products[:3]:  # Tester sur 3 produits
            filename = os.path.basename(product['p_featured_photo'])
            print(f"\n📝 Produit [{product['p_id']}]: {product['p_name'][:40]}")
            print(f"   DB: {product['p_featured_photo']}")
            print(f"   Fichier: {filename}\n")
            
            for base_path in base_paths:
                test_path = os.path.join(base_path, filename)
                
                if os.path.exists(test_path):
                    print(f"   ✅ TROUVÉ: {test_path}")
                    abs_path = os.path.abspath(test_path)
                    print(f"      Absolu: {abs_path}")
                    
                    if base_path not in found_paths:
                        found_paths[base_path] = []
                    found_paths[base_path].append(filename)
                else:
                    print(f"   ❌ Absent: {test_path}")
        
        # Recherche globale dans tout le projet
        print("\n" + "="*70)
        print("🔍 RECHERCHE GLOBALE (peut prendre quelques secondes)...")
        print("="*70)
        
        test_filename = os.path.basename(products[0]['p_featured_photo'])
        print(f"\nRecherche de: {test_filename}")
        
        project_root = "c:\\xampp\\htdocs\\00\\htdocs\\EVANTO\\KIMRAH"
        matches = []
        
        for root, dirs, files in os.walk(project_root):
            # Ignorer certains dossiers
            dirs[:] = [d for d in dirs if d not in ['node_modules', '.git', '__pycache__', 'vendor']]
            
            if test_filename in files:
                full_path = os.path.join(root, test_filename)
                relative = os.path.relpath(full_path, project_root)
                matches.append(relative)
                print(f"✅ Trouvé dans: {relative}")
        
        if len(matches) == 0:
            print(f"❌ Fichier '{test_filename}' introuvable dans le projet!")
        
        # Résumé et recommandations
        print("\n" + "="*70)
        print("📊 RÉSUMÉ")
        print("="*70)
        
        if found_paths:
            print(f"\n✅ Images trouvées dans {len(found_paths)} emplacement(s):\n")
            for path, files in found_paths.items():
                print(f"   📁 {path}/")
                print(f"      → {len(files)} fichier(s) trouvé(s)")
                print(f"      → Chemin absolu: {os.path.abspath(path)}\n")
            
            # Recommandation
            print("💡 RECOMMANDATION:")
            print("-"*70)
            best_path = list(found_paths.keys())[0]
            print(f"Utilisez ce chemin dans analyse-product.py:\n")
            print(f'full_image_path = os.path.join("{best_path}", clean_filename)')
            
        else:
            print("\n❌ AUCUNE IMAGE TROUVÉE!")
            print("\n💡 ACTIONS À FAIRE:")
            print("-"*70)
            print("1. Vérifiez que les images sont bien uploadées")
            print("2. Cherchez manuellement où sont les images:")
            print(f"   - Allez dans: {project_root}")
            print(f"   - Cherchez le fichier: {test_filename}")
            print("3. Ou uploadez à nouveau des produits avec images")
        
        # Afficher les dossiers qui contiennent des images
        print("\n" + "="*70)
        print("📂 DOSSIERS CONTENANT DES IMAGES")
        print("="*70)
        
        image_extensions = ['.jpg', '.jpeg', '.png', '.gif', '.webp']
        image_folders = {}
        
        for root, dirs, files in os.walk(project_root):
            dirs[:] = [d for d in dirs if d not in ['node_modules', '.git', '__pycache__', 'vendor']]
            
            image_count = sum(1 for f in files if any(f.lower().endswith(ext) for ext in image_extensions))
            
            if image_count > 0:
                relative = os.path.relpath(root, project_root)
                image_folders[relative] = image_count
        
        # Trier par nombre d'images (décroissant)
        sorted_folders = sorted(image_folders.items(), key=lambda x: x[1], reverse=True)
        
        print(f"\n{len(sorted_folders)} dossier(s) avec images trouvé(s):\n")
        for folder, count in sorted_folders[:10]:  # Top 10
            print(f"   📁 {folder}")
            print(f"      → {count} image(s)")
        
        if len(sorted_folders) > 10:
            print(f"\n   ... et {len(sorted_folders) - 10} autres dossiers")
        
        conn.close()
        
    except mysql.connector.Error as e:
        print(f"\n❌ ERREUR MySQL: {e}")
    except Exception as e:
        print(f"\n❌ ERREUR: {e}")
        import traceback
        traceback.print_exc()
    
    print("\n" + "="*70)

if __name__ == "__main__":
    find_images()
