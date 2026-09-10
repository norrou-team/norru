"""
CONFIGURATION DYNAMIQUE DU SEUIL DE SIMILARITÉ
Ajuste automatiquement le threshold optimal basé sur les données
"""

import pymysql
import numpy as np
import json
from collections import Counter

db = pymysql.connect(
    host='localhost',
    user='root',
    password='',
    database='kimrah',
    cursorclass=pymysql.cursors.DictCursor
)

def analyze_embeddings_quality():
    """Analyse la qualité des embeddings pour recommander un seuil"""
    cursor = db.cursor()
    
    print("🔍 Analyse des embeddings CLIP...\n")
    
    # 1. Statistiques de base
    cursor.execute("""
        SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN image_vector IS NOT NULL THEN 1 ELSE 0 END) as with_vector
        FROM tbl_product_vectors
    """)
    stats = cursor.fetchone()
    print(f"📊 Total produits : {stats['total']}")
    print(f"✅ Avec embedding : {stats['with_vector']}")
    print(f"📈 Couverture     : {stats['with_vector']/stats['total']*100:.1f}%\n")
    
    # 2. Calculer similarité moyenne entre produits de même catégorie
    cursor.execute("""
        SELECT 
            p.ecat_id,
            ec.ecat_name,
            COUNT(*) as count
        FROM tbl_product p
        INNER JOIN tbl_end_category ec ON p.ecat_id = ec.ecat_id
        WHERE p.p_is_active = 1
        GROUP BY p.ecat_id
        HAVING count >= 3
        ORDER BY count DESC
        LIMIT 10
    """)
    categories = cursor.fetchall()
    
    print("🔬 Analyse de similarité par catégorie :\n")
    
    similarities = []
    
    for cat in categories:
        cat_id = cat['ecat_id']
        cat_name = cat['ecat_name']
        
        # Récupérer embeddings de cette catégorie
        cursor.execute("""
            SELECT pv.image_vector
            FROM tbl_product_vectors pv
            INNER JOIN tbl_product p ON pv.p_id = p.p_id
            WHERE p.ecat_id = %s 
              AND pv.image_vector IS NOT NULL
            LIMIT 20
        """, (cat_id,))
        
        vectors = []
        for row in cursor.fetchall():
            try:
                vec = json.loads(row['image_vector'])
                vectors.append(np.array(vec))
            except:
                continue
        
        if len(vectors) < 2:
            continue
        
        # Calculer similarités intra-catégorie
        sims = []
        for i in range(len(vectors)):
            for j in range(i+1, min(i+5, len(vectors))):
                sim = np.dot(vectors[i], vectors[j])
                sims.append(sim)
        
        if sims:
            avg_sim = np.mean(sims)
            min_sim = np.min(sims)
            max_sim = np.max(sims)
            
            print(f"   {cat_name[:30]:30} | Moy: {avg_sim:.3f} | Min: {min_sim:.3f} | Max: {max_sim:.3f}")
            similarities.extend(sims)
    
    if not similarities:
        print("❌ Pas assez de données pour l'analyse")
        return
    
    # 3. Recommandations de seuil
    print("\n" + "="*70)
    print("💡 RECOMMANDATIONS DE SEUIL")
    print("="*70)
    
    p10 = np.percentile(similarities, 10)
    p25 = np.percentile(similarities, 25)
    p50 = np.percentile(similarities, 50)
    p75 = np.percentile(similarities, 75)
    p90 = np.percentile(similarities, 90)
    
    print(f"\n📊 Distribution des similarités intra-catégorie :")
    print(f"   10e percentile : {p10:.3f}")
    print(f"   25e percentile : {p25:.3f}")
    print(f"   Médiane (50e)  : {p50:.3f}")
    print(f"   75e percentile : {p75:.3f}")
    print(f"   90e percentile : {p90:.3f}")
    
    print(f"\n🎯 Recommandations :")
    print(f"   • Seuil STRICT (peu de résultats)  : {p75:.2f}")
    print(f"   • Seuil NORMAL (équilibré)         : {p50:.2f}")
    print(f"   • Seuil LARGE (beaucoup résultats) : {p25:.2f}")
    
    print(f"\n⚙️  Seuil actuel dans api_search_v2.py : 0.20")
    
    # Recommandation personnalisée
    current = 0.20
    if current < p25:
        print(f"   ⚠️  Trop bas → Risque de beaucoup de faux positifs")
        print(f"   💡 Recommandé : Augmenter à {p50:.2f}")
    elif current > p75:
        print(f"   ⚠️  Trop élevé → Peu de résultats")
        print(f"   💡 Recommandé : Diminuer à {p50:.2f}")
    else:
        print(f"   ✅ Seuil correct (dans la plage optimale)")
    
    print("\n" + "="*70)
    
    # 4. Sauvegarder les recommandations
    with open('threshold_recommendations.json', 'w') as f:
        json.dump({
            'strict': round(p75, 2),
            'normal': round(p50, 2),
            'large': round(p25, 2),
            'current': 0.20,
            'statistics': {
                'mean': round(np.mean(similarities), 3),
                'std': round(np.std(similarities), 3),
                'min': round(np.min(similarities), 3),
                'max': round(np.max(similarities), 3)
            }
        }, f, indent=2)
    
    print("\n💾 Recommandations sauvegardées dans : threshold_recommendations.json")
    
    cursor.close()
    db.close()

if __name__ == "__main__":
    analyze_embeddings_quality()
