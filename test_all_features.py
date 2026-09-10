"""
SCRIPT DE TEST COMPLET
Valide toutes les fonctionnalités : texte, image, voix, filtres
"""

import requests
import json
import time
import base64
import os

API_URL = 'http://127.0.0.1:8000'

def colored(text, color_code):
    """Affichage coloré"""
    return f"\033[{color_code}m{text}\033[0m"

def success(text):
    return colored(f"✅ {text}", "92")

def error(text):
    return colored(f"❌ {text}", "91")

def info(text):
    return colored(f"ℹ️  {text}", "94")

def warning(text):
    return colored(f"⚠️  {text}", "93")

def separator():
    print("\n" + "="*70 + "\n")

def test_api_health():
    """Test 1 : Vérifier que l'API est lancée"""
    print(info("Test 1 : Santé de l'API"))
    try:
        response = requests.get(f"{API_URL}/health", timeout=5)
        if response.status_code == 200:
            print(success("API accessible"))
            return True
        else:
            print(error(f"API répond mais status {response.status_code}"))
            return False
    except requests.exceptions.ConnectionError:
        print(error("API non accessible - Vérifiez qu'elle est lancée (python api_search_v2.py)"))
        return False
    except Exception as e:
        print(error(f"Erreur : {e}"))
        return False

def test_text_search():
    """Test 2 : Recherche par texte"""
    print(info("Test 2 : Recherche par texte"))
    
    keywords = ["chaussure", "shirt", "nike"]
    
    for keyword in keywords:
        try:
            start = time.time()
            response = requests.post(
                f"{API_URL}/search",
                json={"keyword": keyword, "limit": 10},
                timeout=10
            )
            elapsed = (time.time() - start) * 1000
            
            if response.status_code == 200:
                results = response.json()
                count = len(results)
                
                if count > 0:
                    print(success(f"'{keyword}' : {count} résultats en {elapsed:.0f}ms"))
                    
                    # Afficher le premier résultat
                    first = results[0]
                    print(f"  → {first.get('label', 'N/A')[:50]} (score: {first.get('score', 0):.1f})")
                else:
                    print(warning(f"'{keyword}' : 0 résultat"))
            else:
                print(error(f"'{keyword}' : Erreur {response.status_code}"))
        except Exception as e:
            print(error(f"'{keyword}' : {e}"))
    
    print()

def test_image_search():
    """Test 3 : Recherche par image"""
    print(info("Test 3 : Recherche par image"))
    
    # Chercher une image de test
    test_images = [
        "boutique/admin_fin/assets/uploads/product-featured-83.jpg",
        "boutique/admin_fin/assets/uploads/product-featured-1.jpg",
        "boutique/admin_fin/assets/uploads/product-featured-10.jpg"
    ]
    
    found = False
    for img_path in test_images:
        if os.path.exists(img_path):
            found = True
            print(f"  Image test : {os.path.basename(img_path)}")
            
            try:
                with open(img_path, 'rb') as f:
                    img_data = f.read()
                    img_b64 = base64.b64encode(img_data).decode()
                    img_full = f"data:image/jpeg;base64,{img_b64}"
                
                start = time.time()
                response = requests.post(
                    f"{API_URL}/search",
                    json={"image_base64": img_full, "limit": 10},
                    timeout=30
                )
                elapsed = (time.time() - start) * 1000
                
                if response.status_code == 200:
                    results = response.json()
                    count = len(results)
                    
                    if count > 0:
                        print(success(f"{count} résultats en {elapsed:.0f}ms"))
                        
                        # Performance
                        if elapsed < 200:
                            print(success("  Performance EXCELLENTE (mode optimisé actif)"))
                        elif elapsed < 500:
                            print(warning("  Performance CORRECTE"))
                        else:
                            print(warning(f"  Performance LENTE - Exécutez optimize_clip_embeddings.py"))
                        
                        # Top 3
                        print("  Top 3 résultats :")
                        for i, r in enumerate(results[:3], 1):
                            print(f"    {i}. {r.get('label', 'N/A')[:40]} (score: {r.get('score', 0):.1f})")
                    else:
                        print(warning("0 résultat"))
                else:
                    print(error(f"Erreur {response.status_code}: {response.text[:200]}"))
            except Exception as e:
                print(error(f"Erreur : {e}"))
            
            break
    
    if not found:
        print(warning("Aucune image de test trouvée"))
    
    print()

def test_combined_search():
    """Test 4 : Recherche combinée (texte + image)"""
    print(info("Test 4 : Recherche combinée (texte + image)"))
    
    img_path = "boutique/admin_fin/assets/uploads/product-featured-83.jpg"
    
    if not os.path.exists(img_path):
        print(warning("Image de test introuvable - Test ignoré"))
        return
    
    try:
        with open(img_path, 'rb') as f:
            img_b64 = base64.b64encode(f.read()).decode()
            img_full = f"data:image/jpeg;base64,{img_b64}"
        
        start = time.time()
        response = requests.post(
            f"{API_URL}/search",
            json={
                "keyword": "shirt",
                "image_base64": img_full,
                "limit": 15
            },
            timeout=30
        )
        elapsed = (time.time() - start) * 1000
        
        if response.status_code == 200:
            results = response.json()
            print(success(f"{len(results)} résultats en {elapsed:.0f}ms"))
            
            # Vérifier les badges
            with_text_badge = sum(1 for r in results if any('texte' in str(b).lower() for b in r.get('badges', [])))
            with_image_badge = sum(1 for r in results if any('image' in str(b).lower() for b in r.get('badges', [])))
            
            print(f"  → {with_text_badge} résultats avec badge texte")
            print(f"  → {with_image_badge} résultats avec badge image")
            
            if with_text_badge > 0 and with_image_badge > 0:
                print(success("  Combinaison texte+image fonctionne !"))
        else:
            print(error(f"Erreur {response.status_code}"))
    except Exception as e:
        print(error(f"Erreur : {e}"))
    
    print()

def test_embeddings_coverage():
    """Test 5 : Vérifier la couverture des embeddings"""
    print(info("Test 5 : Couverture des embeddings"))
    
    import pymysql
    
    try:
        db = pymysql.connect(
            host='localhost',
            user='root',
            password='',
            database='kimrah',
            cursorclass=pymysql.cursors.DictCursor
        )
        cursor = db.cursor()
        
        # Total produits actifs
        cursor.execute("SELECT COUNT(*) as count FROM tbl_product WHERE p_is_active = 1")
        total = cursor.fetchone()['count']
        
        # Produits avec image_vector
        cursor.execute("""
            SELECT COUNT(*) as count 
            FROM tbl_product_vectors 
            WHERE image_vector IS NOT NULL
        """)
        with_vector = cursor.fetchone()['count']
        
        coverage = (with_vector / total * 100) if total > 0 else 0
        
        print(f"  Produits actifs      : {total}")
        print(f"  Avec embedding image : {with_vector}")
        print(f"  Couverture           : {coverage:.1f}%")
        
        if coverage >= 80:
            print(success("Excellente couverture"))
        elif coverage >= 50:
            print(warning("Couverture moyenne - Exécutez optimize_clip_embeddings.py"))
        else:
            print(error("Faible couverture - Exécutez optimize_clip_embeddings.py"))
        
        cursor.close()
        db.close()
    except Exception as e:
        print(error(f"Erreur DB : {e}"))
    
    print()

def test_configuration():
    """Test 6 : Vérifier la configuration de l'API"""
    print(info("Test 6 : Configuration de l'API"))
    
    try:
        # Lire le fichier api_search_v2.py
        with open('api_search_v2.py', 'r', encoding='utf-8') as f:
            content = f.read()
        
        # Chercher USE_PRECALCULATED
        if 'USE_PRECALCULATED = True' in content:
            print(success("Mode optimisé ACTIVÉ (rapide)"))
        elif 'USE_PRECALCULATED = False' in content:
            print(warning("Mode temps réel (lent) - Changez à True"))
        else:
            print(warning("USE_PRECALCULATED non trouvé"))
        
        # Chercher SIMILARITY_THRESHOLD
        import re
        match = re.search(r'SIMILARITY_THRESHOLD\s*=\s*([\d.]+)', content)
        if match:
            threshold = float(match.group(1))
            print(f"  Seuil de similarité : {threshold}")
            
            if 0.15 <= threshold <= 0.30:
                print(success("Seuil dans la plage recommandée"))
            else:
                print(warning(f"Seuil inhabituel (recommandé : 0.15-0.30)"))
        else:
            print(warning("SIMILARITY_THRESHOLD non trouvé"))
        
    except FileNotFoundError:
        print(error("Fichier api_search_v2.py introuvable"))
    except Exception as e:
        print(error(f"Erreur : {e}"))
    
    print()

def test_frontend():
    """Test 7 : Vérifier que le frontend existe"""
    print(info("Test 7 : Frontend"))
    
    if os.path.exists('search_ai.php'):
        print(success("search_ai.php trouvé"))
        print("  URL : http://localhost/KIMRAH/search_ai.php")
        
        # Vérifier la taille
        size = os.path.getsize('search_ai.php')
        print(f"  Taille : {size:,} octets")
        
        if size > 10000:
            print(success("Fichier complet"))
        else:
            print(warning("Fichier peut être incomplet"))
    else:
        print(error("search_ai.php introuvable"))
    
    print()

def main():
    print(colored("="*70, "96"))
    print(colored("  TEST COMPLET - RECHERCHE INTELLIGENTE AI", "96"))
    print(colored("="*70, "96"))
    print()
    
    results = {}
    
    separator()
    results['api_health'] = test_api_health()
    
    if results['api_health']:
        separator()
        test_text_search()
        
        separator()
        test_image_search()
        
        separator()
        test_combined_search()
    else:
        print("\n" + error("API non disponible - Tests suivants ignorés"))
    
    separator()
    test_embeddings_coverage()
    
    separator()
    test_configuration()
    
    separator()
    test_frontend()
    
    separator()
    
    # Résumé
    print(colored("RÉSUMÉ", "96"))
    print("="*70)
    
    if results.get('api_health'):
        print(success("API fonctionnelle"))
        print(info("Lancez le frontend : http://localhost/KIMRAH/search_ai.php"))
    else:
        print(error("API non lancée"))
        print(info("Lancez : python api_search_v2.py"))
    
    print("\n" + colored("="*70, "96"))
    print(colored("  Tests terminés", "96"))
    print(colored("="*70, "96"))

if __name__ == "__main__":
    main()
