"""
Script de génération en masse des embeddings d'images
Analyse tous les produits et génère leurs image_vector dans tbl_product_vectors
"""
import requests
import mysql.connector
import time
from tqdm import tqdm

DB_CONFIG = {
    "host": "localhost",
    "user": "root",
    "password": "",
    "database": "kimrah"
}

API_URL = "http://127.0.0.1:8000/analyze-product"

def generate_all_image_embeddings():
    """Génère les embeddings d'images pour tous les produits"""
    
    print("="*70)
    print("🚀 GÉNÉRATION EN MASSE DES EMBEDDINGS D'IMAGES")
    print("="*70)
    
    try:
        # 1. Se connecter à la base
        print("\n📡 Connexion à la base de données...")
        conn = mysql.connector.connect(**DB_CONFIG)
        cur = conn.cursor(dictionary=True)
        print("✅ Connecté")
        
        # 2. Récupérer tous les produits actifs avec photos
        print("\n📦 Récupération des produits à analyser...")
        cur.execute("""
            SELECT 
                p.p_id, p.p_name, p.p_description, p.p_feature,
                p.nom_boutique, p.p_featured_photo,
                b.type_boutique,
                ec.ecat_name, mc.mcat_name, tc.tcat_name
            FROM tbl_product p
            LEFT JOIN tbl_boutiques b ON b.nom_boutique = p.nom_boutique
            LEFT JOIN tbl_end_category ec ON ec.ecat_id = p.ecat_id
            LEFT JOIN tbl_mid_category mc ON mc.mcat_id = p.mcat_id
            LEFT JOIN tbl_top_category tc ON tc.tcat_id = p.tcat_id
            WHERE p.p_is_active = 1
              AND p.p_featured_photo IS NOT NULL
              AND p.p_featured_photo != ''
            ORDER BY p.p_id
        """)
        
        products = cur.fetchall()
        total = len(products)
        
        print(f"✅ {total} produits trouvés")
        
        if total == 0:
            print("⚠️ Aucun produit à analyser!")
            conn.close()
            return
        
        # 3. Vérifier combien ont déjà un image_vector
        cur.execute("""
            SELECT COUNT(*) as total
            FROM tbl_product_vectors
            WHERE image_vector IS NOT NULL
        """)
        already_processed = cur.fetchone()['total']
        
        print(f"📊 Déjà traités: {already_processed}/{total}")
        print(f"🔄 À traiter: {total - already_processed}")
        
        # Demander confirmation
        if total > 50:
            print(f"\n⚠️ ATTENTION: {total} produits à traiter")
            print(f"⏱️ Temps estimé: ~{total * 2} secondes (~{total * 2 / 60:.1f} minutes)")
            response = input("Continuer? (o/n): ")
            if response.lower() != 'o':
                print("❌ Annulé")
                conn.close()
                return
        
        conn.close()
        
        # 3.5 Vérifier que l'API est accessible
        print(f"\n🔍 Vérification de l'API...")
        try:
            import requests
            test_response = requests.get(f"{API_URL.replace('/analyze-product', '')}/health", timeout=3)
            if test_response.status_code == 200:
                print("✅ API accessible")
            else:
                print(f"⚠️ API répond avec status {test_response.status_code}")
        except requests.exceptions.ConnectionError:
            print("\n" + "="*70)
            print("❌ ERREUR: L'API N'EST PAS DÉMARRÉE!")
            print("="*70)
            print("\n📋 INSTRUCTIONS:")
            print("\n1️⃣ Ouvrir un NOUVEAU terminal PowerShell")
            print("\n2️⃣ Exécuter ces commandes:")
            print("   cd c:\\xampp\\htdocs\\00\\htdocs\\EVANTO\\KIMRAH")
            print("   cd boutique\\admin_fin")
            print("   python analyse-product.py")
            print("\n3️⃣ Attendre ce message:")
            print("   'INFO:     Uvicorn running on http://127.0.0.1:8000'")
            print("\n4️⃣ PUIS relancer ce script:")
            print("   python generate_all_image_embeddings.py")
            print("\n⚠️ NE PAS FERMER le terminal de l'API pendant l'exécution!")
            print("="*70)
            return
        except Exception as e:
            print(f"⚠️ Erreur test API: {e}")
        
        # 4. Analyser chaque produit via l'API
        print(f"\n🔄 Analyse en cours...")
        print("-"*70)
        
        success = 0
        errors = 0
        skipped = 0
        first_404_shown = False
        
        for idx, p in enumerate(tqdm(products, desc="Analyse"), 1):
            try:
                payload = {
                    "product_id": p['p_id'],
                    "p_name": p['p_name'],
                    "p_description": p['p_description'] or "",
                    "p_feature": p['p_feature'] or "",
                    "nom_boutique": p['nom_boutique'] or "",
                    "type_boutique": str(p['type_boutique']) if p['type_boutique'] else "",
                    "ecat_name": p['ecat_name'],
                    "mcat_name": p['mcat_name']
                }
                
                response = requests.post(API_URL, json=payload, timeout=30)
                
                if response.status_code == 200:
                    result = response.json()
                    
                    if result.get('image_processed'):
                        success += 1
                        if idx % 10 == 0:
                            print(f"\n✅ [{idx}/{total}] {p['p_name'][:40]} - Image OK")
                    else:
                        skipped += 1
                        if idx % 20 == 0:
                            print(f"\n⚠️ [{idx}/{total}] {p['p_name'][:40]} - Pas d'image")
                else:
                    errors += 1
                    if response.status_code == 404 and not first_404_shown:
                        print(f"\n❌ ERREUR 404: L'endpoint /analyze-product est introuvable!")
                        print(f"💡 Vérifiez que l'API est bien démarrée depuis:")
                        print(f"   boutique/admin_fin/analyse-product.py")
                        first_404_shown = True
                    elif response.status_code != 404:
                        print(f"\n❌ [{idx}/{total}] Erreur HTTP {response.status_code}")
                        if idx <= 3:  # Afficher le détail des 3 premières erreurs
                            print(f"   Réponse: {response.text[:200]}")
                
                # Pause pour ne pas surcharger
                if idx % 10 == 0:
                    time.sleep(0.5)
                
            except requests.exceptions.Timeout:
                errors += 1
                print(f"\n❌ [{idx}/{total}] Timeout pour produit {p['p_id']}")
            except Exception as e:
                errors += 1
                print(f"\n❌ [{idx}/{total}] Erreur: {e}")
        
        # 5. Résumé final
        print("\n" + "="*70)
        print("📊 RÉSUMÉ")
        print("="*70)
        print(f"✅ Succès (avec image): {success}")
        print(f"⚠️ Ignorés (sans image): {skipped}")
        print(f"❌ Erreurs: {errors}")
        print(f"📦 Total traité: {success + skipped + errors}/{total}")
        
        if success > 0:
            print(f"\n✅ {success} produits ont maintenant leur image_vector!")
            print("🎯 La recherche par image est maintenant opérationnelle!")
        
        # 6. Vérification finale
        print("\n🔍 Vérification dans la base de données...")
        conn = mysql.connector.connect(**DB_CONFIG)
        cur = conn.cursor(dictionary=True)
        
        cur.execute("""
            SELECT COUNT(*) as total
            FROM tbl_product_vectors
            WHERE image_vector IS NOT NULL
        """)
        final_count = cur.fetchone()['total']
        
        print(f"📸 Total image_vector enregistrés: {final_count}")
        
        conn.close()
        
    except mysql.connector.Error as e:
        print(f"\n❌ ERREUR MySQL: {e}")
    except requests.exceptions.ConnectionError:
        print(f"\n❌ ERREUR: Impossible de se connecter à l'API")
        print("💡 Assurez-vous que l'API est démarrée:")
        print("   cd boutique/admin_fin")
        print("   python analyse-product.py")
    except Exception as e:
        print(f"\n❌ ERREUR: {e}")
        import traceback
        traceback.print_exc()
    
    print("\n" + "="*70)

if __name__ == "__main__":
    print("""
    ╔══════════════════════════════════════════════════════════════╗
    ║  GÉNÉRATION DES EMBEDDINGS D'IMAGES                          ║
    ║                                                               ║
    ║  Ce script va:                                               ║
    ║  1. Récupérer tous les produits actifs avec photos          ║
    ║  2. Analyser chaque produit via l'API                       ║
    ║  3. Générer et enregistrer les image_vector                 ║
    ║                                                               ║
    ║  ⚠️ PRÉREQUIS:                                               ║
    ║  - MySQL démarré (XAMPP)                                     ║
    ║  - API lancée: python analyse-product.py                     ║
    ║  - CLIP installé: pip install clip-by-openai                ║
    ║  - Images dans: boutique/admin_fin/assets/assets/uploads/   ║
    ╚══════════════════════════════════════════════════════════════╝
    """)
    
    try:
        generate_all_image_embeddings()
    except KeyboardInterrupt:
        print("\n\n⚠️ Interrompu par l'utilisateur")
