"""
Test de la recherche par image - Diagnostic complet
"""
import requests
import base64
import json
from pathlib import Path

def test_image_search(image_path):
    """Test la recherche par image avec une image locale"""
    
    print("="*60)
    print("🔍 TEST RECHERCHE PAR IMAGE")
    print("="*60)
    
    # Vérifier que l'image existe
    if not Path(image_path).exists():
        print(f"❌ Erreur: L'image '{image_path}' n'existe pas!")
        return
    
    print(f"📁 Image: {image_path}")
    
    # Lire et encoder l'image en base64
    with open(image_path, "rb") as img_file:
        img_bytes = img_file.read()
        img_base64 = "data:image/jpeg;base64," + base64.b64encode(img_bytes).decode('utf-8')
    
    print(f"✅ Image encodée ({len(img_bytes)} bytes)")
    
    # Préparer la requête
    url = "http://127.0.0.1:8000/search"
    payload = {
        "keyword": None,
        "image_base64": img_base64,
        "limit": 12
    }
    
    print(f"🚀 Envoi de la requête à {url}...")
    
    try:
        response = requests.post(url, json=payload, timeout=30)
        
        if response.status_code == 200:
            results = response.json()
            
            # Gérer les deux formats d'API
            if isinstance(results, dict) and 'products' in results:
                # Format de analyse-product.py: {'products': [...], 'total': X}
                products = results.get('products', [])
                total = results.get('total', 0)
                
                print(f"\n✅ SUCCÈS - {total} résultats reçus")
                print("="*60)
                
                if total == 0:
                    print("⚠️ AUCUN RÉSULTAT TROUVÉ")
                    print("\nCauses possibles:")
                    print("  1. Aucune image de produit similaire dans la base")
                    print("  2. Aucun image_vector dans tbl_product_vectors")
                    print("  3. Seuil de similarité trop élevé")
                    print("\n💡 Solutions:")
                    print("  - Vérifiez: python test_image_embeddings.py")
                    print("  - Générez les embeddings: python generate_all_image_embeddings.py")
                else:
                    print("\n📦 PRODUITS TROUVÉS:")
                    print("-"*60)
                    
                    for i, result in enumerate(products[:5], 1):
                        try:
                            print(f"\n{i}. {result.get('p_name', 'Sans nom')}")
                            print(f"   ID: {result.get('p_id', 'N/A')}")
                            print(f"   Boutique: {result.get('nom_boutique', 'N/A')}")
                            print(f"   Prix: {result.get('p_current_price', 'N/A')} FCFA")
                            print(f"   Stock: {result.get('p_qty', 0)}")
                            print(f"   Score: {result.get('score', 0):.2f}")
                            
                            if result.get('p_featured_photo'):
                                print(f"   Photo: {result['p_featured_photo']}")
                        except Exception as e:
                            print(f"\n❌ Erreur affichage produit {i}: {e}")
                    
                    if total > 5:
                        print(f"\n... et {total - 5} autres produits")
            
            elif isinstance(results, list):
                # Format de api_search_v2.py: [...] (liste directe)
                print(f"\n✅ SUCCÈS - {len(results)} résultats reçus")
                print("="*60)
                
                if len(results) == 0:
                    print("⚠️ AUCUN RÉSULTAT TROUVÉ")
                    print("\nCauses possibles:")
                    print("  1. Aucune image de produit similaire dans la base")
                    print("  2. Seuil de similarité trop élevé (actuellement 0.20)")
                    print("  3. Images de produits introuvables dans le dossier uploads/")
                    print("  4. Les produits ont p_is_active = 0")
                    print("\n💡 Solutions:")
                    print("  - Vérifiez que les images existent dans: boutique/admin_fin/assets/uploads/")
                    print("  - Vérifiez que les produits sont actifs (p_is_active = 1)")
                    print("  - Réduisez le seuil de similarité dans le code (ligne ~1242)")
                else:
                    print("\n📦 PRODUITS TROUVÉS:")
                    print("-"*60)
                    
                    for i, result in enumerate(results[:5], 1):
                        try:
                            print(f"\n{i}. {result.get('label', 'Sans nom')}")
                            print(f"   Type: {result.get('type', 'N/A')}")
                            print(f"   Boutique: {result.get('boutique', 'N/A')}")
                            print(f"   Prix: {result.get('price', 'N/A')}")
                            
                            image_url = result.get('image', '')
                            if image_url:
                                print(f"   Image: {image_url[:50]}...")
                            else:
                                print(f"   Image: N/A")
                            
                            print(f"   Score: {result.get('score', 0):.2f}")
                            
                            badges = result.get('badges', [])
                            if badges:
                                print(f"   Badges: {', '.join(badges)}")
                        except Exception as e:
                            print(f"\n❌ Erreur affichage produit {i}: {e}")
                    
                    if len(results) > 5:
                        print(f"\n... et {len(results) - 5} autres produits")
            else:
                print(f"⚠️ Format de réponse inconnu: {type(results)}")
                print(f"Contenu: {results}")
        else:
            print(f"\n❌ ERREUR HTTP {response.status_code}")
            print(f"Réponse: {response.text[:500]}")
            
    except requests.exceptions.ConnectionError:
        print("\n❌ ERREUR: Impossible de se connecter à l'API")
        print("💡 Assurez-vous que l'API FastAPI est démarrée:")
        print("   python api_search_v2.py")
    except requests.exceptions.Timeout:
        print("\n❌ ERREUR: Timeout (>30s)")
        print("💡 La recherche prend trop de temps, réduisez le nombre de produits analysés")
    except Exception as e:
        print(f"\n❌ ERREUR: {e}")
    
    print("\n" + "="*60)

if __name__ == "__main__":
    # MODIFIER CE CHEMIN AVEC VOTRE IMAGE DE TEST
    test_image = "test_product.jpg"  # Chemin vers votre image de test
    
    print("\n🎯 UTILISATION:")
    print(f"   python test_image_search.py")
    print(f"\n📝 Modifier la variable 'test_image' avec le chemin de votre image\n")
    
    # Demander à l'utilisateur le chemin de l'image
    import sys
    if len(sys.argv) > 1:
        test_image = sys.argv[1]
    else:
        test_image = input("📁 Entrez le chemin de l'image à rechercher: ").strip()
    
    if test_image:
        test_image_search(test_image)
    else:
        print("❌ Aucune image spécifiée!")
