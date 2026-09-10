#!/usr/bin/env python
# -*- coding: utf-8 -*-
"""
🧪 TEST RAPIDE DU MOTEUR DE RECHERCHE
Vérifie que l'endpoint /search fonctionne correctement dans analyse-product.py
"""

import requests
import json

API_URL = "http://127.0.0.1:8000"

def test_health():
    """Test de l'état de l'API"""
    print("🔍 Test de l'état de l'API...")
    try:
        response = requests.get(f"{API_URL}/health", timeout=5)
        if response.status_code == 200:
            print("✅ API en ligne")
            print(f"   Réponse: {response.json()}")
            return True
        else:
            print(f"❌ Erreur API: {response.status_code}")
            return False
    except requests.exceptions.RequestException as e:
        print(f"❌ Impossible de se connecter à l'API: {e}")
        return False

def test_text_search():
    """Test de recherche texte simple"""
    print("\n🔍 Test de recherche texte...")
    
    payload = {
        "keyword": "robe",
        "limit": 5
    }
    
    try:
        response = requests.post(
            f"{API_URL}/search",
            json=payload,
            timeout=30
        )
        
        if response.status_code == 200:
            result = response.json()
            print(f"✅ Recherche réussie")
            print(f"   Moteur: {result.get('engine', 'N/A')}")
            print(f"   Mode: {result.get('mode', 'N/A')}")
            print(f"   Produits trouvés: {result.get('total', 0)}")
            
            if result.get('products'):
                print("\n   📦 Premiers produits:")
                for i, product in enumerate(result['products'][:3], 1):
                    print(f"      {i}. {product.get('p_name', 'N/A')}")
                    print(f"         Score: {product.get('score', 0)}")
                    print(f"         Prix: {product.get('p_current_price', 0)} FCFA")
            return True
        else:
            print(f"❌ Erreur: {response.status_code}")
            print(f"   {response.text}")
            return False
            
    except requests.exceptions.RequestException as e:
        print(f"❌ Erreur requête: {e}")
        return False

def test_empty_search():
    """Test de recherche vide (tous les produits populaires)"""
    print("\n🔍 Test de recherche vide...")
    
    payload = {
        "limit": 3
    }
    
    try:
        response = requests.post(
            f"{API_URL}/search",
            json=payload,
            timeout=30
        )
        
        if response.status_code == 200:
            result = response.json()
            print(f"✅ Recherche vide réussie")
            print(f"   Produits trouvés: {result.get('total', 0)}")
            return True
        else:
            print(f"❌ Erreur: {response.status_code}")
            return False
            
    except requests.exceptions.RequestException as e:
        print(f"❌ Erreur requête: {e}")
        return False

def main():
    print("=" * 60)
    print("🚀 TEST DU MOTEUR DE RECHERCHE - analyse-product.py")
    print("=" * 60)
    
    # Test 1: Santé de l'API
    if not test_health():
        print("\n❌ L'API n'est pas accessible.")
        print("   Assurez-vous que analyse-product.py est lancé:")
        print("   python analyse-product.py")
        return
    
    # Test 2: Recherche texte
    test_text_search()
    
    # Test 3: Recherche vide
    test_empty_search()
    
    print("\n" + "=" * 60)
    print("✅ TESTS TERMINÉS")
    print("=" * 60)

if __name__ == "__main__":
    main()
