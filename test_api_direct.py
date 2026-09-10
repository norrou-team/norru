"""
Script de test pour diagnostiquer les erreurs de l'API
"""
import requests
import json

# Test 1: Vérifier si le serveur est accessible
print("🔍 Test 1: Connexion au serveur...")
try:
    response = requests.get("http://127.0.0.1:8000/docs", timeout=5)
    print(f"✅ Serveur accessible - Status: {response.status_code}")
except Exception as e:
    print(f"❌ Serveur inaccessible: {e}")
    print("Lancez: python -m uvicorn analyse-product:app --reload")
    exit(1)

# Test 2: Appel de l'API avec des données de test
print("\n🔍 Test 2: Appel de l'API /analyze-product...")
payload = {
    "product_id": 232,
    "p_name": "Test Product Rouge",
    "p_description": "Une description avec couleur rouge et type vêtement",
    "p_feature": "Caractéristique femme mode",
    "nom_boutique": "Ma Boutique",
    "type_boutique": "Fashion",
    "ecat_name": "Vêtements",
    "mcat_name": "Mode Femme"
}

print(f"📤 Payload: {json.dumps(payload, indent=2, ensure_ascii=False)}")

try:
    response = requests.post(
        "http://127.0.0.1:8000/analyze-product",
        json=payload,
        timeout=30
    )
    
    print(f"\n📊 Status Code: {response.status_code}")
    print(f"📥 Réponse brute: {response.text[:500]}")
    
    if response.status_code == 200:
        result = response.json()
        print(f"\n✅ Réponse décodée:")
        print(json.dumps(result, indent=2, ensure_ascii=False))
    else:
        print(f"\n❌ Erreur HTTP {response.status_code}")
        print(f"Détails: {response.text}")
        
except requests.exceptions.ConnectionError:
    print("❌ Impossible de se connecter. Le serveur est-il démarré ?")
except requests.exceptions.Timeout:
    print("❌ Timeout - Le serveur met trop de temps à répondre")
except Exception as e:
    print(f"❌ Erreur: {type(e).__name__}: {e}")

print("\n" + "="*50)
print("Pour voir les logs du serveur, vérifiez le terminal où uvicorn tourne")
