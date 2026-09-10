"""
Vérifie si l'API analyse-product est accessible
"""
import requests
import time

API_URL = "http://127.0.0.1:8000"

def check_api():
    """Vérifie si l'API est démarrée et accessible"""
    
    print("="*70)
    print("🔍 VÉRIFICATION DE L'API")
    print("="*70)
    
    print(f"\n📡 Test de connexion à {API_URL}...")
    
    try:
        # Test 1: Endpoint racine
        print("\n1️⃣ Test GET /")
        response = requests.get(f"{API_URL}/", timeout=3)
        if response.status_code == 200:
            print(f"   ✅ OK - {response.json()}")
        else:
            print(f"   ❌ Erreur {response.status_code}")
    except requests.exceptions.ConnectionError:
        print("   ❌ CONNEXION REFUSÉE")
        print("\n" + "="*70)
        print("⚠️ L'API N'EST PAS DÉMARRÉE!")
        print("="*70)
        print("\n📋 Pour démarrer l'API:")
        print("\n1️⃣ Ouvrir un NOUVEAU terminal PowerShell")
        print("2️⃣ Exécuter ces commandes:")
        print("   cd c:\\xampp\\htdocs\\00\\htdocs\\EVANTO\\KIMRAH")
        print("   cd boutique\\admin_fin")
        print("   python analyse-product.py")
        print("\n3️⃣ Attendre le message:")
        print("   'INFO:     Uvicorn running on http://127.0.0.1:8000'")
        print("\n4️⃣ PUIS relancer:")
        print("   python generate_all_image_embeddings.py")
        print("\n⚠️ NE PAS FERMER le terminal de l'API!")
        print("="*70)
        return False
    except Exception as e:
        print(f"   ❌ Erreur: {e}")
        return False
    
    try:
        # Test 2: Health check
        print("\n2️⃣ Test GET /health")
        response = requests.get(f"{API_URL}/health", timeout=3)
        if response.status_code == 200:
            result = response.json()
            print(f"   ✅ OK - Status: {result['status']}, DB: {result['database']}")
        else:
            print(f"   ❌ Erreur {response.status_code}")
    except Exception as e:
        print(f"   ❌ Erreur: {e}")
    
    try:
        # Test 3: Endpoint analyze-product (avec données factices)
        print("\n3️⃣ Test POST /analyze-product")
        test_payload = {
            "product_id": 1,
            "p_name": "Test Product",
            "p_description": "Test",
            "p_feature": "",
            "nom_boutique": "Test",
            "type_boutique": "1"
        }
        response = requests.post(f"{API_URL}/analyze-product", json=test_payload, timeout=10)
        if response.status_code == 200:
            result = response.json()
            print(f"   ✅ OK - Status: {result['status']}")
            print(f"        Attributes: {result['attributes_count']}")
            print(f"        Embedding: {result['embedding_size']} dim")
        elif response.status_code == 404:
            print(f"   ❌ 404 - Endpoint introuvable!")
            print(f"   💡 Vérifiez que vous utilisez le bon fichier analyse-product.py")
        else:
            print(f"   ❌ Erreur {response.status_code}")
            print(f"   Réponse: {response.text[:200]}")
    except Exception as e:
        print(f"   ❌ Erreur: {e}")
    
    print("\n" + "="*70)
    print("✅ L'API EST ACCESSIBLE!")
    print("="*70)
    print("\n🚀 Vous pouvez maintenant lancer:")
    print("   python generate_all_image_embeddings.py")
    print("="*70)
    return True

if __name__ == "__main__":
    check_api()
