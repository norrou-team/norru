from fastapi import FastAPI
from fastapi.middleware.cors import CORSMiddleware
from pydantic import BaseModel
import mysql.connector
import json, base64, os
import numpy as np
from sentence_transformers import SentenceTransformer
from sklearn.metrics.pairwise import cosine_similarity
from PIL import Image
import io
import uvicorn

# ======================
# CONFIG
# ======================
DB = {
    "host": "localhost",
    "user": "root",
    "password": "",
    "database": "kimrah"
}

TEXT_MODEL = SentenceTransformer("all-MiniLM-L6-v2")
IMAGE_MODEL = SentenceTransformer('clip-ViT-B-32')  # Modèle CLIP pour images
IMAGE_DIM = 512
MODEL_VERSION = "MiniLM_v1"

app = FastAPI(title="Kimrah Smart Search Engine V2")

# ============================================================
# CORS MIDDLEWARE - Autorise les requêtes depuis le frontend
# ============================================================
app.add_middleware(
    CORSMiddleware,
    allow_origins=["*"],
    allow_credentials=True,
    allow_methods=["*"],
    allow_headers=["*"],
)

# ======================
# UTILS
# ======================
def normalize(txt):
    return txt.lower().strip() if txt else ""

def safe_float(value):
    """Convertit une valeur en float, gère les virgules et les erreurs"""
    if value is None:
        return None
    try:
        # Remplacer virgule par point pour les décimales
        str_val = str(value).replace(',', '.').strip()
        return float(str_val) if str_val else None
    except (ValueError, AttributeError):
        return None

def db_conn():
    return mysql.connector.connect(**DB)

# ======================
# IA CONTEXTUELLE AVANCÉE - Type Google++
# ======================
def extract_keywords_ai(text):
    """Extrait intelligemment les mots-clés importants"""
    stop_words = {'le', 'la', 'les', 'un', 'une', 'des', 'de', 'du', 'et', 'ou', 'mais',
                  'pour', 'dans', 'sur', 'avec', 'sans', 'je', 'tu', 'il', 'elle', 'nous',
                  'vous', 'ils', 'elles', 'mon', 'ma', 'mes', 'ton', 'ta', 'tes', 'son',
                  'sa', 'ses', 'ce', 'cette', 'ces', 'quel', 'quelle', 'quels', 'quelles',
                  'qui', 'que', 'quoi', 'dont', 'où', 'à', 'au', 'aux', 'par', 'vers',
                  'chez', 'a', 'the', 'is', 'are', 'was', 'were', 'be', 'been', 'being'}
    
    words = text.lower().split()
    keywords = [w for w in words if len(w) > 2 and w not in stop_words]
    return keywords

def intelligent_database_search(keyword, cursor):
    """
    🧠 SUPER IA - Analyse TOUTES les tables et champs automatiquement
    Retourne des suggestions intelligentes de PARTOUT dans la base de données
    """
    suggestions = []
    kw_lower = keyword.lower()
    like_pattern = f"%{kw_lower}%"
    
    # ==========================================
    # 1️⃣ SCAN INTELLIGENT DE TOUTES LES TABLES
    # ==========================================
    
    tables_to_scan = [
        # Table Produits - NOM avec description courte
        {
            'query': """
                SELECT DISTINCT 
                    CONCAT(p_name, ' - ', SUBSTRING(p_description, 1, 50)) AS suggestion,
                    'produit' AS type, 'Produit' AS category,
                    p_id AS item_id, p_featured_photo AS image
                FROM tbl_product 
                WHERE p_name LIKE %s AND p_is_active = 1
                LIMIT 8
            """,
            'params': (like_pattern,)
        },
        
        # Suggestions basées sur DESCRIPTIONS de produits
        {
            'query': """
                SELECT DISTINCT 
                    CONCAT('"', SUBSTRING(p_description, 1, 60), '..." - ', p_name) AS suggestion,
                    'description' AS type, 'Description Produit' AS category,
                    p_id AS item_id, p_featured_photo AS image
                FROM tbl_product 
                WHERE p_description LIKE %s AND p_is_active = 1 AND p_description IS NOT NULL
                LIMIT 8
            """,
            'params': (like_pattern,)
        },
        

        
        # Suggestions par PRIX (gamme de prix)
        {
            'query': """
                SELECT DISTINCT 
                    CONCAT(p_name, ' - ', p_current_price, ' FCFA') AS suggestion,
                    'prix' AS type, 'Par Prix' AS category,
                    p_id AS item_id, p_featured_photo AS image
                FROM tbl_product 
                WHERE (p_name LIKE %s OR p_description LIKE %s) 
                  AND p_is_active = 1 AND p_current_price IS NOT NULL
                LIMIT 6
            """,
            'params': (like_pattern, like_pattern)
        },
        
        # Catégories - Tous niveaux
        {
            'query': """
                SELECT DISTINCT tcat_name AS suggestion, 'categorie' AS type, 'Catégorie Principale' AS category,
                    tcat_id AS item_id, image_categorie AS image
                FROM tbl_top_category 
                WHERE tcat_name LIKE %s
                LIMIT 5
            """,
            'params': (like_pattern,)
        },
        {
            'query': """
                SELECT DISTINCT mcat_name AS suggestion, 'categorie' AS type, 'Catégorie' AS category,
                    mcat_id AS item_id, image_mid_cat AS image
                FROM tbl_mid_category 
                WHERE mcat_name LIKE %s
                LIMIT 5
            """,
            'params': (like_pattern,)
        },
        {
            'query': """
                SELECT DISTINCT ecat_name AS suggestion, 'categorie' AS type, 'Sous-catégorie' AS category,
                    ecat_id AS item_id, '' AS image
                FROM tbl_end_category 
                WHERE ecat_name LIKE %s
                LIMIT 5
            """,
            'params': (like_pattern,)
        },
        
        # Boutiques
        {
            'query': """
                SELECT DISTINCT nom_boutique AS suggestion, 'boutique' AS type, 'Boutique' AS category,
                    id AS item_id, logo AS image
                FROM tbl_settings 
                WHERE nom_boutique LIKE %s OR description LIKE %s
                LIMIT 5
            """,
            'params': (like_pattern, like_pattern)
        },
        
        # Marques
        {
            'query': """
                SELECT DISTINCT attr_value AS suggestion, 'marque' AS type, 'Marque' AS category,
                    NULL AS item_id, '' AS image
                FROM tbl_product_attributes 
                WHERE attr_name = 'marque' AND attr_value LIKE %s
                LIMIT 5
            """,
            'params': (like_pattern,)
        },
        
        # Couleurs
        {
            'query': """
                SELECT DISTINCT attr_value AS suggestion, 'couleur' AS type, 'Couleur' AS category,
                    NULL AS item_id, '' AS image
                FROM tbl_product_attributes 
                WHERE attr_name = 'couleur' AND attr_value LIKE %s
                LIMIT 5
            """,
            'params': (like_pattern,)
        },
        
        # Matériaux
        {
            'query': """
                SELECT DISTINCT attr_value AS suggestion, 'materiau' AS type, 'Matériau' AS category,
                    NULL AS item_id, '' AS image
                FROM tbl_product_attributes 
                WHERE attr_name IN ('matiere', 'materiau', 'material') AND attr_value LIKE %s
                LIMIT 5
            """,
            'params': (like_pattern,)
        },
        

        
        # Suggestions intelligentes basées sur les catégories des produits
        {
            'query': """
                SELECT DISTINCT 
                    CONCAT(tc.tcat_name, ' / ', mc.mcat_name, ' / ', ec.ecat_name) AS suggestion,
                    'category_path' AS type, 
                    'Parcours Catégorie' AS category,
                    p.p_id AS item_id,
                    p.p_featured_photo AS image
                FROM tbl_product p
                LEFT JOIN tbl_top_category tc ON tc.tcat_id = p.tcat_id
                LEFT JOIN tbl_mid_category mc ON mc.mcat_id = p.mcat_id
                LEFT JOIN tbl_end_category ec ON ec.ecat_id = p.ecat_id
                WHERE (tc.tcat_name LIKE %s OR mc.mcat_name LIKE %s OR ec.ecat_name LIKE %s)
                  AND p.p_is_active = 1
                LIMIT 10
            """,
            'params': (like_pattern, like_pattern, like_pattern)        },
        
        # Suggestions intelligentes basées sur les catégories des produits
        {
            'query': """
                SELECT DISTINCT 
                    CONCAT(tc.tcat_name, ' / ', mc.mcat_name, ' / ', ec.ecat_name) AS suggestion,
                    'category_path' AS type, 
                    'Parcours Catégorie' AS category,
                    p.p_id AS item_id,
                    p.p_featured_photo AS image
                FROM tbl_product p
                LEFT JOIN tbl_top_category tc ON tc.tcat_id = p.tcat_id
                LEFT JOIN tbl_mid_category mc ON mc.mcat_id = p.mcat_id
                LEFT JOIN tbl_end_category ec ON ec.ecat_id = p.ecat_id
                WHERE (tc.tcat_name LIKE %s OR mc.mcat_name LIKE %s OR ec.ecat_name LIKE %s)
                  AND p.p_is_active = 1
                LIMIT 10
            """,
            'params': (like_pattern, like_pattern, like_pattern)
        }
    ]
    
    # Exécuter toutes les requêtes et collecter les résultats
    for table_scan in tables_to_scan:
        try:
            cursor.execute(table_scan['query'], table_scan['params'])
            for row in cursor.fetchall():
                suggestions.append({
                    'text': row['suggestion'],
                    'type': row['type'],
                    'category': row['category'],
                    'id': row.get('item_id'),
                    'image': row.get('image', '')
                })
        except Exception as e:
            print(f"⚠️ Erreur scan table: {e}")
    
    return suggestions

def analyze_search_intent(keyword):
    """IA avancée++ - Comprend VRAIMENT le langage naturel"""
    kw = normalize(keyword)
    
    context = {
        'is_gift': False,
        'is_question': False,
        'intent_type': 'search',
        'target_audience': [],
        'product_types': [],
        'attributes': {},
        'keywords_extracted': [],
        'keywords_expanded': [],
        'price_range': None,
        'urgency': None,
        'quality_level': None
    }
    
    # Extraction des mots-clés
    context['keywords_extracted'] = extract_keywords_ai(keyword)
    
    # ==========================================
    # DÉTECTION AVANCÉE D'INTENTIONS
    # ==========================================
    
    # Questions
    if any(w in kw for w in ['comment', 'pourquoi', 'quel', 'quels', 'où', 'quand']):
        context['is_question'] = True
    
    # Cadeaux et occasions
    gift_patterns = ['cadeau', 'offrir', 'gift', 'présent', 'surprise', 'anniversaire', 
                    'noël', 'fête', 'mariage', 'célébration']
    if any(pattern in kw for pattern in gift_patterns):
        context['is_gift'] = True
    
    # Urgence
    if any(w in kw for w in ['urgent', 'rapide', 'vite', 'immédiat', 'maintenant', 'aujourd\'hui']):
        context['urgency'] = 'high'
    
    # Qualité
    if any(w in kw for w in ['qualité', 'durable', 'solide', 'authentique', 'original']):
        context['quality_level'] = 'high'
    elif any(w in kw for w in ['pas cher', 'économique', 'bon marché']):
        context['quality_level'] = 'budget'
    
    # ==========================================
    # DÉTECTION DYNAMIQUE DU PUBLIC & GENRE CADEAU
    # ==========================================
    audience_map = {
        'femme': ['femme', 'maman', 'mère', 'mere', 'épouse', 'wife', 'elle', 'dame', 'madame', 'fille', 'soeur'],
        'homme': ['homme', 'papa', 'père', 'pere', 'mari', 'husband', 'lui', 'monsieur', 'garçon', 'frère'],
        'enfant': ['enfant', 'bébé', 'bebe', 'kid', 'fils', 'fille', 'petit', 'jeune', 'ado'],
        'bébé': ['bébé', 'bebe', 'nouveau-né', 'nourrisson', 'baby'],
        'ado': ['ado', 'adolescent', 'teenager', 'teen', 'jeune'],
        'senior': ['senior', 'âgé', 'retraité', 'grand-mère', 'grand-père']
    }
    context['target_gender'] = None
    for audience, keywords_list in audience_map.items():
        if any(k in kw for k in keywords_list):
            context['target_audience'].append(audience)
            if audience == 'femme':
                context['target_gender'] = 'femme'
            elif audience == 'homme':
                context['target_gender'] = 'homme'

    # Expansion intelligente selon le public
    if 'femme' in context['target_audience']:
        context['keywords_expanded'].extend(['bijou', 'accessoire', 'mode', 'parfum', 'sac', 
                                            'robe', 'chaussure', 'cosmétique', 'maquillage'])
    if 'homme' in context['target_audience']:
        context['keywords_expanded'].extend(['montre', 'ceinture', 'portefeuille', 'chaussure',
                                            'chemise', 'costume', 'parfum', 'accessoire'])
    if 'enfant' in context['target_audience'] or 'bébé' in context['target_audience']:
        context['keywords_expanded'].extend(['jouet', 'jeu', 'éducatif', 'peluche', 'livre'])
    
    # ==========================================    # DÉTECTION INTELLIGENTE DES CATÉGORIES
    # ==========================================
    
    category_mega_map = {
        # Vêtements et Mode
        'vetement': ['vêtement', 'vetement', 'habit', 'tenue', 'mode', 'fashion', 'clothing'],
        'chaussure': ['chaussure', 'shoe', 'basket', 'sneaker', 'botte', 'sandale', 'espadrille'],
        'accessoire': ['accessoire', 'accessory', 'sac', 'bag', 'ceinture', 'écharpe', 'chapeau', 'bonnet'],
        
        # Bijoux et Montres
        'bijou': ['bijou', 'jewelry', 'jewellery', 'bague', 'collier', 'bracelet', 'boucle d\'oreille'],
        'montre': ['montre', 'watch', 'horloge', 'chronographe'],
        
        # Beauté et Cosmétique
        'beaute': ['beauté', 'beauty', 'cosmétique', 'makeup', 'maquillage', 'parfum', 'fragrance', 'soin'],
        'parfum': ['parfum', 'perfume', 'eau de toilette', 'cologne', 'fragrance'],
        
        # Sport et Loisirs
        'sport': ['sport', 'fitness', 'gym', 'training', 'running', 'yoga', 'musculation'],
        'loisir': ['loisir', 'hobby', 'jeu', 'game', 'jouet', 'toy'],
        
        # Électronique
        'electronique': ['électronique', 'electronic', 'tech', 'technologie', 'gadget', 'smartphone', 'ordinateur', 'laptop'],
        'audio': ['audio', 'casque', 'écouteur', 'headphone', 'enceinte', 'speaker', 'hifi'],
        
        # Maison et Décoration
        'maison': ['maison', 'home', 'décoration', 'déco', 'decoration', 'intérieur'],
        'cuisine': ['cuisine', 'kitchen', 'ustensile', 'vaisselle', 'cookware'],
        'meuble': ['meuble', 'furniture', 'table', 'chaise', 'canapé', 'lit', 'armoire'],
        
        # Livres et Média
        'livre': ['livre', 'book', 'roman', 'lecture', 'reading', 'ouvrage'],
        'musique': ['musique', 'music', 'cd', 'vinyl', 'album'],
        
        # Enfants et Bébés
        'bebe': ['bébé', 'bebe', 'baby', 'naissance', 'puériculture'],
        'enfant': ['enfant', 'kid', 'child', 'junior', 'jeune'],
        
        # Auto et Moto
        'auto': ['auto', 'automobile', 'car', 'voiture', 'véhicule'],
        'moto': ['moto', 'motorcycle', 'scooter', 'bike'],
        
        # Alimentation
        'alimentation': ['alimentation', 'food', 'nourriture', 'épicerie', 'grocery'],
        'boisson': ['boisson', 'drink', 'beverage', 'thé', 'café', 'wine', 'vin']
    }
    
    # Détecter les catégories mentionnées
    context['detected_categories'] = []
    for category, keywords_list in category_mega_map.items():
        if any(k in kw for k in keywords_list):
            context['detected_categories'].append(category)
            # Ajouter les mots-clés de la catégorie pour expansion
            context['keywords_expanded'].extend(keywords_list[:3])  # Prendre les 3 premiers termes
    
    # ==========================================    # DÉTECTION INTELLIGENTE DES CATÉGORIES
    # ==========================================
    
    category_mega_map = {
        # Vêtements et Mode
        'vetement': ['vêtement', 'vetement', 'habit', 'tenue', 'mode', 'fashion', 'clothing'],
        'chaussure': ['chaussure', 'shoe', 'basket', 'sneaker', 'botte', 'sandale', 'espadrille'],
        'accessoire': ['accessoire', 'accessory', 'sac', 'bag', 'ceinture', 'écharpe', 'chapeau', 'bonnet'],
        
        # Bijoux et Montres
        'bijou': ['bijou', 'jewelry', 'jewellery', 'bague', 'collier', 'bracelet', 'boucle d\'oreille'],
        'montre': ['montre', 'watch', 'horloge', 'chronographe'],
        
        # Beauté et Cosmétique
        'beaute': ['beauté', 'beauty', 'cosmétique', 'makeup', 'maquillage', 'parfum', 'fragrance', 'soin'],
        'parfum': ['parfum', 'perfume', 'eau de toilette', 'cologne', 'fragrance'],
        
        # Sport et Loisirs
        'sport': ['sport', 'fitness', 'gym', 'training', 'running', 'yoga', 'musculation'],
        'loisir': ['loisir', 'hobby', 'jeu', 'game', 'jouet', 'toy'],
        
        # Électronique
        'electronique': ['électronique', 'electronic', 'tech', 'technologie', 'gadget', 'smartphone', 'ordinateur', 'laptop'],
        'audio': ['audio', 'casque', 'écouteur', 'headphone', 'enceinte', 'speaker', 'hifi'],
        
        # Maison et Décoration
        'maison': ['maison', 'home', 'décoration', 'déco', 'decoration', 'intérieur'],
        'cuisine': ['cuisine', 'kitchen', 'ustensile', 'vaisselle', 'cookware'],
        'meuble': ['meuble', 'furniture', 'table', 'chaise', 'canapé', 'lit', 'armoire'],
        
        # Livres et Média
        'livre': ['livre', 'book', 'roman', 'lecture', 'reading', 'ouvrage'],
        'musique': ['musique', 'music', 'cd', 'vinyl', 'album'],
        
        # Enfants et Bébés
        'bebe': ['bébé', 'bebe', 'baby', 'naissance', 'puériculture'],
        'enfant': ['enfant', 'kid', 'child', 'junior', 'jeune'],
        
        # Auto et Moto
        'auto': ['auto', 'automobile', 'car', 'voiture', 'véhicule'],
        'moto': ['moto', 'motorcycle', 'scooter', 'bike'],
        
        # Alimentation
        'alimentation': ['alimentation', 'food', 'nourriture', 'épicerie', 'grocery'],
        'boisson': ['boisson', 'drink', 'beverage', 'thé', 'café', 'wine', 'vin']
    }
    
    # Détecter les catégories mentionnées
    context['detected_categories'] = []
    for category, keywords_list in category_mega_map.items():
        if any(k in kw for k in keywords_list):
            context['detected_categories'].append(category)
            # Ajouter les mots-clés de la catégorie pour expansion
            context['keywords_expanded'].extend(keywords_list[:3])  # Prendre les 3 premiers termes
    
    # ==========================================
    # DÉTECTION ULTRA-COMPLÈTE DES ATTRIBUTS
    # ==========================================
    
    # Couleurs étendues
    color_mega_map = {
        'noir': ['noir', 'black', 'sombre', 'foncé', 'anthracite'],
        'blanc': ['blanc', 'white', 'clair', 'ivoire', 'crème'],
        'rouge': ['rouge', 'red', 'bordeaux', 'vermillon', 'écarlate', 'carmin'],
        'bleu': ['bleu', 'blue', 'marine', 'azur', 'cyan', 'turquoise', 'cobalt'],
        'vert': ['vert', 'green', 'kaki', 'olive', 'émeraude', 'jade'],
        'jaune': ['jaune', 'yellow', 'doré', 'gold', 'moutarde', 'citron'],
        'rose': ['rose', 'pink', 'fuchsia', 'magenta', 'saumon'],
        'gris': ['gris', 'gray', 'grey', 'argenté', 'silver', 'acier'],
        'marron': ['marron', 'brown', 'beige', 'camel', 'chocolat', 'noisette'],
        'violet': ['violet', 'purple', 'mauve', 'lilas', 'aubergine'],
        'orange': ['orange', 'corail', 'abricot']
    }
    
    for color, variants in color_mega_map.items():
        if any(v in kw for v in variants):
            context['attributes']['couleur'] = color
            break
    
    # Matériaux étendus
    material_mega_map = {
        'cuir': ['cuir', 'leather', 'peau'],
        'coton': ['coton', 'cotton'],
        'soie': ['soie', 'silk'],
        'laine': ['laine', 'wool'],
        'lin': ['lin', 'linen'],
        'polyester': ['polyester', 'synthétique', 'synthetic'],
        'métal': ['métal', 'metal', 'acier', 'inox', 'fer'],
        'or': ['or', 'gold', 'doré'],
        'argent': ['argent', 'silver', 'argenté'],
        'plastique': ['plastique', 'plastic'],
        'bois': ['bois', 'wood', 'bambou'],
        'verre': ['verre', 'glass', 'cristal'],
        'caoutchouc': ['caoutchouc', 'rubber'],
        'céramique': ['céramique', 'ceramic', 'porcelaine']
    }
    
    for material, variants in material_mega_map.items():
        if any(v in kw for v in variants):
            context['attributes']['matière'] = material
            break
    
    # Styles
    style_patterns = {
        'moderne': ['moderne', 'contemporain', 'actuel', 'tendance', 'trendy'],
        'classique': ['classique', 'traditionnel', 'intemporel', 'classic'],
        'vintage': ['vintage', 'rétro', 'ancien', 'retro'],
        'sportif': ['sportif', 'sport', 'casual', 'décontracté', 'athletic'],
        'élégant': ['élégant', 'chic', 'raffiné', 'sophistiqué', 'luxury'],
        'simple': ['simple', 'minimaliste', 'épuré', 'minimal']
    }
    
    for style, patterns in style_patterns.items():
        if any(p in kw for p in patterns):
            context['attributes']['style'] = style
            break
    
    # Tailles
    size_patterns = ['petit', 'moyen', 'grand', 'xxl', 'xl', 'l', 'm', 's', 'xs',
                     'large', 'medium', 'small', 'taille', 'size']
    for size in size_patterns:
        if size in kw:
            context['attributes']['taille'] = size
            break
    
    # Prix
    if any(w in kw for w in ['pas cher', 'économique', 'abordable', 'bon marché', 'cheap']):
        context['price_range'] = 'bas'
    elif any(w in kw for w in ['moyen', 'raisonnable', 'modéré']):
        context['price_range'] = 'moyen'
    elif any(w in kw for w in ['cher', 'coûteux', 'expensive']):
        context['price_range'] = 'élevé'
    elif any(w in kw for w in ['luxe', 'premium', 'haut de gamme', 'luxury']):
        context['price_range'] = 'luxe'
    
    # ==========================================
    # DÉTECTION DYNAMIQUE DES TYPES DE PRODUITS
    # ==========================================
    
    product_mega_map = {
        'vêtement': ['robe', 'pantalon', 'chemise', 'pull', 'veste', 'manteau', 'jean', 't-shirt', 'tshirt', 'short', 'jupe'],
        'chaussure': ['chaussure', 'basket', 'sneaker', 'botte', 'sandale', 'escarpin', 'talon', 'mocassin', 'tong'],
        'accessoire': ['sac', 'ceinture', 'écharpe', 'foulard', 'chapeau', 'casquette', 'gant', 'parapluie'],
        'bijou': ['bijou', 'collier', 'bracelet', 'bague', 'boucle', 'oreille', 'montre', 'pendentif', 'alliance'],
        'beauté': ['parfum', 'maquillage', 'cosmétique', 'crème', 'soin', 'beauté', 'lotion', 'sérum'],
        'sport': ['sport', 'fitness', 'gym', 'course', 'yoga', 'musculation', 'running'],
        'électronique': ['téléphone', 'ordinateur', 'tablette', 'écouteur', 'montre connectée', 'smartphone'],
        'maison': ['décoration', 'meuble', 'cuisine', 'literie', 'lampe', 'vaisselle', 'coussin'],
        'livre': ['livre', 'book', 'roman', 'magazine', 'bd', 'manga'],
        'jouet': ['jouet', 'jeu', 'peluche', 'puzzle', 'lego']
    }
    
    for product_type, keywords_list in product_mega_map.items():
        if any(k in kw for k in keywords_list):
            context['product_types'].append(product_type)
    
    # ==========================================
    # EXPANSION AUTOMATIQUE INTELLIGENTE
    # ==========================================
    
    # Pluriels/singuliers
    for kw_extracted in context['keywords_extracted'][:8]:
        context['keywords_expanded'].append(kw_extracted)
        if kw_extracted.endswith('s'):
            context['keywords_expanded'].append(kw_extracted[:-1])
        elif kw_extracted.endswith('x'):
            context['keywords_expanded'].append(kw_extracted[:-1])
        else:
            context['keywords_expanded'].append(kw_extracted + 's')
    
    # Variantes orthographiques courantes
    if 'bébé' in context['keywords_extracted'] or 'bebe' in context['keywords_extracted']:
        context['keywords_expanded'].extend(['bébé', 'bebe', 'baby'])
    
    # Expansion contextuelle
    if context['is_gift']:
        context['keywords_expanded'].extend(['idée cadeau', 'à offrir', 'présent', 'surprise'])
    
    return context

def image_to_vector(image_base64):
    """Convertit une image en vecteur avec CLIP"""
    try:
        # Décoder l'image base64
        img_bytes = base64.b64decode(image_base64.split(",")[-1])
        img = Image.open(io.BytesIO(img_bytes)).convert("RGB")
        
        # Redimensionner pour CLIP (224x224)
        img = img.resize((224, 224))
        
        # Générer l'embedding avec CLIP
        img_embedding = IMAGE_MODEL.encode(img)
        
        return img_embedding
    except Exception as e:
        print(f"⚠️ Erreur conversion image: {e}")
        # Fallback: vecteur aléatoire basé sur les bytes
        np.random.seed(len(img_bytes) if 'img_bytes' in locals() else 42)
        return np.random.rand(512).astype(np.float32)

# ======================
# SCHEMA API
# ======================
class SearchRequest(BaseModel):
    keyword: str | None = None
    image_base64: str | None = None
    limit: int = 12

# ======================
# MOTEUR DE RECHERCHE INTELLIGENT
# ======================
@app.post("/search")
def search(req: SearchRequest):

    conn = db_conn()
    cur = conn.cursor(dictionary=True, buffered=True)

    keyword = normalize(req.keyword)
    like_keyword = f"%{keyword}%" if keyword else ""
    # Initialiser le contexte d'analyse AVANT toute logique d'intention
    search_context = analyze_search_intent(keyword) if keyword else None
    # Corrections automatiques et suggestions IA via tbl_search_dictionary
    corrections = []
    synonymes = []
    freq_bonus = 0
    if keyword:
        # Correction orthographique intelligente
        cur.execute("""
            SELECT normalized_term, term_type, frequency
            FROM tbl_search_dictionary
            WHERE term = %s OR normalized_term = %s
            ORDER BY frequency DESC
            LIMIT 1
        """, (keyword, keyword))
        dict_row = cur.fetchone()
        if dict_row:
            norm = dict_row['normalized_term']
            if norm and norm != keyword:
                corrections.append(norm)
                keyword = norm
                like_keyword = f"%{keyword}%"
            # Bonus de fréquence d'usage
            freq = dict_row.get('frequency', 0)
            if freq and freq > 0:
                freq_bonus = min(int(freq) * 0.5, 30)  # Max 30 pts
        # Synonymes intelligents
        cur.execute("""
            SELECT normalized_term
            FROM tbl_search_dictionary
            WHERE term_type = 'synonyme' AND normalized_term != %s AND term = %s
            LIMIT 3
        """, (keyword, keyword))
        for syn_row in cur.fetchall():
            syn = syn_row['normalized_term']
            if syn and syn not in synonymes:
                synonymes.append(syn)
    # Suggestions contextuelles enrichies par catégorie UNIQUEMENT si pertinent et sans doublons
    suggestions_contextuelles = []
    suggestion_categories = []
    # Détection d'intention pour suggestions contextuelles
    show_promo = False
    show_nouveaute = False
    show_bestseller = False
    show_petitprix = False
    # Analyse du mot-clé et du contexte
    promo_terms = ["promo", "promotion", "offre", "remise", "réduction", "soldes", "solde"]
    nouveaute_terms = ["nouveauté", "nouveau", "nouveaute", "nouveautee"]
    petitprix_terms = ["pas cher", "abordable", "petit prix", "petits prix", "cheap", "prix bas"]
    cadeau_terms = ["cadeau", "offrir", "présent", "surprise"]

    # Si le mot-clé ou l'intention détectée correspond, activer la suggestion
    if any(t in (keyword or "") for t in promo_terms):
        show_promo = True
    if any(t in (keyword or "") for t in nouveaute_terms):
        show_nouveaute = True
    if any(t in (keyword or "") for t in petitprix_terms):
        show_petitprix = True
    if search_context:
        if search_context.get('price_range') == 'bas':
            show_petitprix = True
        if search_context.get('is_gift'):
            show_promo = True
            show_nouveaute = True

    # On n'affiche "Meilleures ventes" que si la requête est vide ou 1 mot, et aucune catégorie précise détectée
    if (not keyword or len(keyword.split()) <= 1) and not (show_promo or show_nouveaute or show_petitprix):
        show_bestseller = True

    # Préparer la liste des suggestions à afficher, sans doublons de type/catégorie
    def add_suggestion_cat(sugg):
        for sc in suggestion_categories:
            if sc['type'] == sugg['type'] and sc.get('categorie') == sugg.get('categorie'):
                return  # déjà présent
        suggestion_categories.append(sugg)

    if show_promo:
        add_suggestion_cat({
            'type': 'promotion',
            'label': '🔥 Offres spéciales',
            'where': '(offre_speciale = 1 OR p_old_price > p_current_price)',
            'order': 'pourcentage_promo DESC, p_current_price ASC',
            'limit': 2
        })
    if show_nouveaute:
        add_suggestion_cat({
            'type': 'nouveaute',
            'label': '🆕 Nouveautés',
            'where': 'p_is_new = 1',
            'order': 'p_id DESC',
            'limit': 2
        })
    if show_petitprix:
        add_suggestion_cat({
            'type': 'petitprix',
            'label': '💸 Petits prix',
            'where': 'p_current_price < 20000 AND p_is_active = 1',
            'order': 'p_current_price ASC',
            'limit': 2
        })
    if show_bestseller:
        add_suggestion_cat({
            'type': 'bestseller',
            'label': '⭐ Meilleures ventes',
            'where': 'p_is_active = 1',
            'order': 'p_total_view DESC',
            'limit': 2
        })

    # Générer les suggestions contextuelles pertinentes sans doublons
    seen_labels = set()
    for sugg in suggestion_categories:
        cur.execute(f"""
            SELECT tc.tcat_name AS categorie, COUNT(*) as nb
            FROM tbl_product p
            LEFT JOIN tbl_top_category tc ON tc.tcat_id = p.tcat_id
            WHERE {sugg['where']}
            GROUP BY tc.tcat_name
            ORDER BY nb DESC
            LIMIT 1
        """)
        cat_row = cur.fetchone()
        categorie = cat_row['categorie'] if cat_row and cat_row['categorie'] else None
        if categorie:
            cur.execute(f"""
                SELECT p_id, p_name, p_featured_photo, p_current_price, p_old_price, pourcentage_promo
                FROM tbl_product p
                LEFT JOIN tbl_top_category tc ON tc.tcat_id = p.tcat_id
                WHERE {sugg['where']} AND tc.tcat_name = %s
                ORDER BY {sugg['order']}
                LIMIT {sugg['limit']}
            """, (categorie,))
            for r in cur.fetchall():
                label = f"{sugg['label']} : {categorie}"
                if label in seen_labels:
                    continue
                seen_labels.add(label)
                suggestions_contextuelles.append({
                    'id': r['p_id'],
                    'label': label,
                    'value': r['p_name'],
                    'image': f"boutique/admin_fin/assets/uploads/{r['p_featured_photo']}" if r['p_featured_photo'] else '',
                    'type': sugg['type'],
                    'categorie': categorie,
                    'price': f"{r['p_current_price']} FCFA",
                    'old_price': f"{r['p_old_price']} FCFA" if r.get('p_old_price') else '',
                    'pourcentage_promo': r.get('pourcentage_promo', 0),
                    'score': 100
                })
    # 🧠 ANALYSE CONTEXTUELLE DE LA RECHERCHE
    search_context = analyze_search_intent(keyword) if keyword else None
    # Dictionnaire de scores pour ranking intelligent
    product_scores = {}
    all_results = {}  # {id: {data, score, type}}
    print(f"🔍 Recherche: '{keyword}'")
    if corrections:
        print(f"🔄 Correction appliquée: {corrections}")
    if synonymes:
        print(f"🔗 Synonymes: {synonymes}")
    if suggestions_contextuelles:
        print(f"💡 Suggestions contextuelles: {len(suggestions_contextuelles)}")
    if search_context:
        print(f"🎯 Contexte détecté:")
        print(f"   - Cadeau: {search_context['is_gift']}")
        print(f"   - Public: {search_context['target_audience']}")
        print(f"   - Catégories: {search_context.get('detected_categories', [])}")
        print(f"   - Attributs: {list(search_context.get('attributes', {}).keys())}")
        print(f"   - Prix: {search_context.get('price_range', 'N/A')}")
        print(f"   - Urgence: {search_context.get('urgency', 'N/A')}")
        print(f"📝 Expansion: {search_context['keywords_expanded'][:5]}")

    # ================================
    # 🧠 RECHERCHE INTELLIGENTE MULTI-CRITÈRES
    # ================================
    
    if keyword:
        # Liste de tous les mots-clés à rechercher (original + expansion)
        all_keywords = [keyword]
        if search_context and search_context['keywords_expanded']:
            all_keywords.extend(search_context['keywords_expanded'][:10])
        
        # --------------------------------
        # 1️⃣ RECHERCHE SÉMANTIQUE ULTRA-PUISSANTE (search_embedding)
        # --------------------------------
        try:
            # Créer une requête enrichie avec le contexte
            enriched_query = keyword
            if search_context and search_context['keywords_expanded']:
                enriched_query = keyword + " " + " ".join(search_context['keywords_expanded'][:5])
            
            query_embedding = TEXT_MODEL.encode(enriched_query).reshape(1, -1)
            
            # Utiliser search_embedding directement depuis tbl_product
            cur.execute("""
                SELECT p_id, search_embedding
                FROM tbl_product
                WHERE search_embedding IS NOT NULL AND p_is_active = 1
                LIMIT 1500
            """)
            
            semantic_matches = 0
            for r in cur.fetchall():
                try:
                    vec = np.array(json.loads(r['search_embedding'])).reshape(1, -1)
                    similarity = cosine_similarity(query_embedding, vec)[0][0]
                    
                    # Score sémantique (0-180) - encore augmenté pour search_embedding optimisé
                    if similarity > 0.22:  # Seuil encore plus bas pour plus de résultats
                        score = similarity * 180
                        # Bonus si c'est un cadeau recherché
                        if search_context and search_context['is_gift']:
                            score *= 1.25
                        product_scores[r['p_id']] = product_scores.get(r['p_id'], 0) + score
                        semantic_matches += 1
                except:
                    pass
            
            print(f"✅ Recherche sémantique: {semantic_matches} produits trouvés")
        except Exception as e:
            print(f"⚠️ Erreur recherche sémantique: {e}")

        # --------------------------------
        # 2️⃣ RECHERCHE PAR ATTRIBUTS (couleur, taille, matière...)
        # --------------------------------
        attribute_queries = []
        if search_context and search_context['attributes']:
            for attr_name, attr_value in search_context['attributes'].items():
                # attr_value est une liste, on prend tous les termes
                if isinstance(attr_value, list):
                    for val in attr_value:
                        attribute_queries.append(f"%{val}%")
                else:
                    attribute_queries.append(f"%{attr_value}%")
        
        # Recherche standard
        cur.execute("""
            SELECT p_id, attr_name, attr_value, confidence
            FROM tbl_product_attributes
            WHERE attr_value LIKE %s 
               OR attr_name LIKE %s
            LIMIT 200
        """, (like_keyword, like_keyword))
        
        for r in cur.fetchall():
            confidence = float(r['confidence']) if r['confidence'] else 0.5
            # Bonus important pour les attributs (x2 si cadeau)
            multiplier = 2.0 if search_context and search_context['is_gift'] else 1.0
            # Bonus si attribut très fréquent dans le dictionnaire
            attr_bonus = 0
            cur.execute("""
                SELECT frequency FROM tbl_search_dictionary WHERE normalized_term = %s LIMIT 1
            """, (r['attr_value'],))
            freq_row = cur.fetchone()
            if freq_row and freq_row.get('frequency', 0) > 0:
                attr_bonus = min(int(freq_row['frequency']) * 0.3, 15)  # Max 15 pts
            product_scores[r['p_id']] = product_scores.get(r['p_id'], 0) + (confidence * 60 * multiplier) + attr_bonus

        # --------------------------------
        # 3️⃣ RECHERCHE TEXTE MULTI-MOTS-CLÉS
        # --------------------------------
        for search_term in all_keywords[:8]:  # Top 8 mots-clés (augmenté)
            like_term = f"%{search_term}%"
            
            cur.execute("""
                SELECT 
                    p.p_id, p.p_name, p.p_description,
                    p.nom_boutique, p.p_featured_photo,
                    p.p_current_price, p.p_qty, p.p_is_active,
                    p.p_old_price, p.sku,
                    p.p_short_description, p.p_feature, p.p_condition,
                    p.p_is_featured, p.p_is_new, p.offre_speciale,
                    p.pourcentage_promo, p.p_return_policy, p.p_video,
                    p.start_date, p.end_date
                FROM tbl_product p
                WHERE (p.p_name LIKE %s 
                   OR p.p_description LIKE %s
                   OR p.p_short_description LIKE %s
                   OR p.p_feature LIKE %s
                   OR p.nom_boutique LIKE %s
                   OR p.sku LIKE %s)
                  AND p.p_is_active = 1
                LIMIT 80
            """, (like_term, like_term, like_term, like_term, like_term, like_term))
            
            for r in cur.fetchall():
                pid = r['p_id']
                
                # Stocker les données du produit
                if pid not in product_scores:
                    product_scores[pid] = 0
                
                # Calculer le score textuel ULTRA-INTELLIGENT
                name_lower = normalize(r['p_name'])
                desc_lower = normalize(r['p_description'] or '')
                short_desc_lower = normalize(r['p_short_description'] or '')
                feature_lower = normalize(r['p_feature'] or '')
                boutique_lower = normalize(r['nom_boutique'] or '')
                sku_lower = normalize(r['sku'] or '')
                condition_lower = normalize(r['p_condition'] or '')
                
                # Score par NOM (le plus important)
                if search_term in name_lower:
                    if name_lower == search_term:  # Exact match
                        product_scores[pid] += 180 + freq_bonus
                    elif name_lower.startswith(search_term):  # Commence par
                        product_scores[pid] += 140 + freq_bonus
                    else:  # Contient
                        product_scores[pid] += 110 + freq_bonus
                
                # Score par DESCRIPTION LONGUE (très important)
                if search_term in desc_lower:
                    occurrences = desc_lower.count(search_term)
                    product_scores[pid] += min(occurrences * 35, 105)  # Max 105 pts
                
                # Score par DESCRIPTION COURTE (important)
                if search_term in short_desc_lower:
                    occurrences = short_desc_lower.count(search_term)
                    product_scores[pid] += min(occurrences * 30, 90)  # Max 90 pts
                
                # Score par CARACTÉRISTIQUES (très pertinent)
                if search_term in feature_lower:
                    occurrences = feature_lower.count(search_term)
                    product_scores[pid] += min(occurrences * 25, 75)  # Max 75 pts
                
                # Score par SKU (référence exacte)
                if search_term in sku_lower:
                    if sku_lower == search_term:
                        product_scores[pid] += 200  # Match exact = super pertinent
                    else:
                        product_scores[pid] += 60
                
                # Score par CONDITION (état)
                if search_term in condition_lower:
                    product_scores[pid] += 45
                
                # Score par BOUTIQUE (bonus)
                if search_term in boutique_lower:
                    product_scores[pid] += 50
                
                # BONUS PRODUITS MIS EN AVANT (Featured)
                if r.get('p_is_featured') == 1:
                    product_scores[pid] += 35
                
                # BONUS NOUVEAUX PRODUITS
                if r.get('p_is_new') == 1:
                    product_scores[pid] += 30
                
                # BONUS OFFRES SPÉCIALES ACTIVES
                if r.get('offre_speciale') == 1:
                    promo_pct = safe_float(r.get('pourcentage_promo')) or 0
                    # Plus la promo est forte, plus le bonus est élevé
                    product_scores[pid] += min(promo_pct * 0.8, 60)  # Max 60 pts
                
                # BONUS SI VIDÉO DISPONIBLE (contenu riche)
                if r.get('p_video'):
                    product_scores[pid] += 25
                
                # BONUS POLITIQUE DE RETOUR FAVORABLE
                if r.get('p_return_policy'):
                    return_policy = normalize(r['p_return_policy'])
                    if any(word in return_policy for word in ['gratuit', 'free', 'facile', 'easy', '30 jours', '60 jours']):
                        product_scores[pid] += 20

        # --------------------------------
        # 3.5️⃣ RECHERCHE PAR CARACTÉRISTIQUES COMBINÉES
        # --------------------------------
        # Recherche dans plusieurs attributs simultanément
        if search_context and (search_context.get('attributes') or search_context.get('product_types')):
            combined_terms = []
            
            # Ajouter les couleurs
            if 'couleur' in search_context.get('attributes', {}):
                combined_terms.extend(search_context['attributes']['couleur'])
            
            # Ajouter les matières
            if 'matière' in search_context.get('attributes', {}):
                combined_terms.extend(search_context['attributes']['matière'])
            
            # Ajouter les types de produits
            if search_context.get('product_types'):
                combined_terms.extend(search_context['product_types'])
            
            # Recherche combinée dans nom + description + attributs
            for term in combined_terms[:6]:
                like_combined = f"%{term}%"
                
                cur.execute("""
                    SELECT DISTINCT p.p_id
                    FROM tbl_product p
                    LEFT JOIN tbl_product_attributes pa ON pa.p_id = p.p_id
                    WHERE (p.p_name LIKE %s 
                       OR p.p_description LIKE %s
                       OR pa.attr_value LIKE %s)
                      AND p.p_is_active = 1
                    LIMIT 40
                """, (like_combined, like_combined, like_combined))
                
                for r in cur.fetchall():
                    # Bonus pour recherche combinée (très pertinent)
                    product_scores[r['p_id']] = product_scores.get(r['p_id'], 0) + 65
        
        # --------------------------------
        # 3.7️⃣ RECHERCHE INTELLIGENTE PAR GAMME DE PRIX
        # --------------------------------
        if search_context and search_context.get('price_range'):
            price_range = search_context['price_range']
            price_conditions = {
                'bas': "p.p_current_price < 50000",
                'moyen': "p.p_current_price BETWEEN 50000 AND 200000",
                'élevé': "p.p_current_price BETWEEN 200000 AND 500000",
                'luxe': "p.p_current_price > 500000"
            }
            
            if price_range in price_conditions:
                cur.execute(f"""
                    SELECT p.p_id, p.p_current_price
                    FROM tbl_product p
                    WHERE {price_conditions[price_range]}
                      AND p.p_is_active = 1
                    LIMIT 50
                """)
                
                for r in cur.fetchall():
                    # Bonus pour correspondance de prix recherché
                    product_scores[r['p_id']] = product_scores.get(r['p_id'], 0) + 55

        # --------------------------------
        # 4️⃣ RECHERCHE INTELLIGENTE PAR CATÉGORIES (Multi-niveaux)
        # --------------------------------
        category_keywords = [keyword]
        
        # Ajouter les catégories détectées par l'IA
        if search_context:
            if search_context['product_types']:
                category_keywords.extend(search_context['product_types'])
            if search_context.get('detected_categories'):
                category_keywords.extend(search_context['detected_categories'])
        
        # Recherche sur les 3 niveaux de catégories simultanément
        for cat_keyword in set(category_keywords):  # Éviter les doublons
            like_cat = f"%{cat_keyword}%"
            
            # Recherche sur Top Category
            cur.execute("""
                SELECT p.p_id, tc.tcat_name AS category_name, 'top' AS level
                FROM tbl_product p
                INNER JOIN tbl_top_category tc ON tc.tcat_id = p.tcat_id
                WHERE tc.tcat_name LIKE %s AND p.p_is_active = 1
                LIMIT 50
            """, (like_cat,))
            for r in cur.fetchall():
                bonus = 50 if search_context and search_context['is_gift'] else 40
                product_scores[r['p_id']] = product_scores.get(r['p_id'], 0) + bonus
            
            # Recherche sur Mid Category (sous-catégorie)
            cur.execute("""
                SELECT p.p_id, mc.mcat_name AS category_name, 'mid' AS level
                FROM tbl_product p
                INNER JOIN tbl_mid_category mc ON mc.mcat_id = p.mcat_id
                WHERE mc.mcat_name LIKE %s AND p.p_is_active = 1
                LIMIT 50
            """, (like_cat,))
            for r in cur.fetchall():
                bonus = 55 if search_context and search_context['is_gift'] else 45
                product_scores[r['p_id']] = product_scores.get(r['p_id'], 0) + bonus
            
            # Recherche sur End Category (catégorie finale)
            cur.execute("""
                SELECT p.p_id, ec.ecat_name AS category_name, 'end' AS level
                FROM tbl_product p
                INNER JOIN tbl_end_category ec ON ec.ecat_id = p.ecat_id
                WHERE ec.ecat_name LIKE %s AND p.p_is_active = 1
                LIMIT 50
            """, (like_cat,))
            for r in cur.fetchall():
                # End category = plus précis, donc bonus plus élevé
                bonus = 60 if search_context and search_context['is_gift'] else 50
                product_scores[r['p_id']] = product_scores.get(r['p_id'], 0) + bonus
        
        # --------------------------------
        # 4.5️⃣ BOOST POUR DISPONIBILITÉ ET URGENCE
        # --------------------------------
        # Prioriser les produits en stock si recherche urgente
        if search_context and search_context.get('urgency') == 'high':
            cur.execute("""
                SELECT p_id, p_qty
                FROM tbl_product
                WHERE p_qty > 0 AND p_is_active = 1
                LIMIT 100
            """)
            
            for r in cur.fetchall():
                if r['p_id'] in product_scores:
                    # Bonus pour disponibilité immédiate
                    stock_bonus = min(int(r['p_qty']) * 2, 40)  # Max 40 pts
                    product_scores[r['p_id']] += stock_bonus

        # --------------------------------
        # 5️⃣ POPULARITÉ (Analytics)
        # --------------------------------
        cur.execute("""
            SELECT p_id, COUNT(*) AS views
            FROM tbl_analytics_events
            WHERE event_type IN ('view', 'click')
              AND p_id IS NOT NULL
            GROUP BY p_id
            LIMIT 300
        """)
        
        for r in cur.fetchall():
            views = int(r['views']) if r['views'] else 0
            popularity_bonus = min(views * 0.8, 25)  # Max 25 points
            product_scores[r['p_id']] = product_scores.get(r['p_id'], 0) + popularity_bonus
        
        # --------------------------------
        # 5.5️⃣ BOOST ULTRA-PUISSANT POUR PROMOTIONS ET OFFRES SPÉCIALES
        # --------------------------------
        # Détecter et prioriser les produits en promotion
        if search_context and search_context.get('price_range') == 'bas':
            cur.execute("""
                SELECT p_id, p_current_price, p_old_price, 
                       offre_speciale, pourcentage_promo, start_date, end_date
                FROM tbl_product
                WHERE (p_old_price > p_current_price 
                   OR offre_speciale = 1)
                  AND p_is_active = 1
                LIMIT 150
            """)
            
            for r in cur.fetchall():
                if r['p_id'] in product_scores:
                    # Calculer le pourcentage de réduction classique
                    old_price = safe_float(r.get('p_old_price')) or 0
                    current_price = safe_float(r.get('p_current_price')) or 0
                    
                    if old_price > current_price and current_price > 0:
                        discount_pct = ((old_price - current_price) / old_price) * 100
                        promo_bonus = min(discount_pct * 0.6, 60)  # Max 60 pts
                        product_scores[r['p_id']] += promo_bonus
                    
                    # SUPER BONUS pour offre spéciale active
                    if r.get('offre_speciale') == 1:
                        product_scores[r['p_id']] += 70
                        
                        # MEGA BONUS si pourcentage_promo existe
                        if r.get('pourcentage_promo'):
                            promo_pct = safe_float(r['pourcentage_promo']) or 0
                            product_scores[r['p_id']] += min(promo_pct * 1.2, 80)  # Max 80 pts
        
        # --------------------------------
        # 5.7️⃣ BOOST POUR PRODUITS FEATURED ET NOUVEAUX
        # --------------------------------
        cur.execute("""
            SELECT p_id, p_is_featured, p_is_new, p_total_view
            FROM tbl_product
            WHERE (p_is_featured = 1 OR p_is_new = 1)
              AND p_is_active = 1
            LIMIT 100
        """)
        
        for r in cur.fetchall():
            if r['p_id'] in product_scores:
                # Bonus Featured
                if r.get('p_is_featured') == 1:
                    product_scores[r['p_id']] += 50
                
                # Bonus Nouveau produit
                if r.get('p_is_new') == 1:
                    product_scores[r['p_id']] += 45
                
                # Bonus vues totales (popularité générale)
                if r.get('p_total_view'):
                    views = int(r['p_total_view'])
                    product_scores[r['p_id']] += min(views * 0.5, 30)  # Max 30 pts

        # --------------------------------
        # 6️⃣ RÉCUPÉRER LES DONNÉES COMPLÈTES DES PRODUITS
        # --------------------------------
        if product_scores:
            ranked_products = sorted(product_scores.items(), key=lambda x: x[1], reverse=True)[:80]
            ranked_ids = [pid for pid, score in ranked_products]
            
            if ranked_ids:
                placeholders = ','.join(['%s'] * len(ranked_ids))
                cur.execute(f"""
                    SELECT 
                        p.p_id, p.p_name, p.p_description, p.p_short_description,
                        p.nom_boutique, p.p_featured_photo, p.p_video,
                        p.p_current_price, p.p_old_price, p.p_qty, p.sku,
                        p.p_is_featured, p.p_is_new, p.offre_speciale,
                        p.pourcentage_promo, p.p_condition, p.p_return_policy,
                        b.logo AS boutique_logo,
                        ec.ecat_name, mc.mcat_name, tc.tcat_name
                    FROM tbl_product p
                    LEFT JOIN tbl_settings b ON b.nom_boutique = p.nom_boutique
                    LEFT JOIN tbl_end_category ec ON ec.ecat_id = p.ecat_id
                    LEFT JOIN tbl_mid_category mc ON mc.mcat_id = p.mcat_id
                    LEFT JOIN tbl_top_category tc ON tc.tcat_id = p.tcat_id
                    WHERE p.p_id IN ({placeholders})
                """, ranked_ids)
                
                products_data = {r['p_id']: r for r in cur.fetchall()}
                
                # Construire les résultats avec images complètes
                for pid, score in ranked_products:
                    if pid in products_data:
                        p = products_data[pid]
                        # Construire les badges
                        badges = []
                        if p.get('p_is_new') == 1:
                            badges.append('🆕 Nouveau')
                        if p.get('p_is_featured') == 1:
                            badges.append('⭐ Featured')
                        if p.get('offre_speciale') == 1:
                            badges.append(f'🔥 Promo {p.get("pourcentage_promo", "")}%')
                        if p.get('p_video'):
                            badges.append('🎥 Vidéo')
                        
                        # Calculer le prix avec réduction
                        old_price = safe_float(p.get('p_old_price'))
                        current_price = safe_float(p.get('p_current_price'))
                        price_display = ''
                        if current_price:
                            if old_price and old_price > current_price:
                                discount = int(((old_price - current_price) / old_price) * 100)
                                price_display = f"{current_price} FCFA (-{discount}%)"
                            else:
                                price_display = f"{current_price} FCFA"
                        
                        result_id = f"product_{pid}"
                        all_results[result_id] = {
                            'id': pid,
                            'label': p['p_name'],
                            'value': p['p_name'],
                            'image': f"boutique/admin_fin/assets/uploads/{p['p_featured_photo']}" if p['p_featured_photo'] else '',
                            'type': 'product',
                            'boutique': p['nom_boutique'],
                            'boutique_logo': f"boutique/admin_fin/assets/uploads/{p['boutique_logo']}" if p.get('boutique_logo') else '',
                            'price': price_display,
                            'old_price': f"{old_price} FCFA" if old_price else '',
                            'category': p.get('tcat_name') or p.get('mcat_name') or p.get('ecat_name') or '',
                            'short_description': p.get('p_short_description', ''),
                            'sku': p.get('sku', ''),
                            'condition': p.get('p_condition', ''),
                            'video': p.get('p_video', ''),
                            'badges': badges,
                            'stock': int(p['p_qty']) if p.get('p_qty') else 0,
                            'score': score
                        }
                
                print(f"📦 {len(all_results)} produits avec scores calculés")

        # --------------------------------
        # 7️⃣ SUGGESTIONS INTELLIGENTES DE CATÉGORIES (Multi-niveaux)
        # --------------------------------
        # Top Categories
        cur.execute("""
            SELECT tcat_id AS id, tcat_name AS label
            FROM tbl_top_category
            WHERE tcat_name LIKE %s
            LIMIT 3
        """, (like_keyword,))
        
        for r in cur.fetchall():
            result_id = f"tcat_{r['id']}"
            all_results[result_id] = {
                'id': r['id'],
                'label': f"📂 Top: {r['label']}",
                'value': r['label'],
                'image': '',
                'type': 'top_category',
                'boutique': '',
                'boutique_logo': '',
                'price': '',
                'category': r['label'],
                'score': 25
            }
        
        # Mid Categories (Sous-catégories)
        cur.execute("""
            SELECT mcat_id AS id, mcat_name AS label
            FROM tbl_mid_category
            WHERE mcat_name LIKE %s
            LIMIT 3
        """, (like_keyword,))
        
        for r in cur.fetchall():
            result_id = f"mcat_{r['id']}"
            all_results[result_id] = {
                'id': r['id'],
                'label': f"📁 Sous: {r['label']}",
                'value': r['label'],
                'image': '',
                'type': 'mid_category',
                'boutique': '',
                'boutique_logo': '',
                'price': '',
                'category': r['label'],
                'score': 30
            }
        
        # End Categories (Catégories finales)
        cur.execute("""
            SELECT ecat_id AS id, ecat_name AS label
            FROM tbl_end_category
            WHERE ecat_name LIKE %s
            LIMIT 3
        """, (like_keyword,))
        
        for r in cur.fetchall():
            result_id = f"ecat_{r['id']}"
            all_results[result_id] = {
                'id': r['id'],
                'label': f"📄 Catégorie: {r['label']}",
                'value': r['label'],
                'image': '',
                'type': 'end_category',
                'boutique': '',
                'boutique_logo': '',
                'price': '',
                'category': r['label'],
                'score': 35
            }

        # --------------------------------
        # 8️⃣ BOUTIQUES SUGGÉRÉES
        # --------------------------------
        cur.execute("""
            SELECT id, nom_boutique AS label, logo
            FROM tbl_settings
            WHERE nom_boutique LIKE %s
            LIMIT 3
        """, (like_keyword,))
        
        for r in cur.fetchall():
            result_id = f"boutique_{r['id']}"
            all_results[result_id] = {
                'id': r['id'],
                'label': f"🏪 {r['label']}",
                'value': r['label'],
                'image': f"boutique/admin_fin/assets/uploads/{r['logo']}" if r.get('logo') else '',
                'type': 'boutique',
                'boutique': '',
                'score': 15
            }

    # --------------------------------
    # 🖼️ RECHERCHE PAR IMAGE INTELLIGENTE (CLIP) - EN TEMPS RÉEL
    # --------------------------------
    if req.image_base64:
        print("🖼️ Recherche par image activée avec CLIP...")
        
        try:
            # ⚙️ CONFIGURATION
            SIMILARITY_THRESHOLD = 0.20  # Ajuster : 0.15 (plus de résultats) à 0.30 (plus strict)
            USE_PRECALCULATED = True     # True = rapide (50-200ms), False = temps réel (500-1000ms)
            
            # Convertir l'image recherchée en vecteur CLIP (512 dim)
            img_vec_search = image_to_vector(req.image_base64).reshape(1, -1)
            search_norm = img_vec_search / (np.linalg.norm(img_vec_search) + 1e-8)
            
            image_matches = 0
            
            if USE_PRECALCULATED:
                # 🚀 MODE OPTIMISÉ : Utiliser les embeddings pré-calculés
                print("⚡ Mode optimisé : embeddings pré-calculés")
                cur.execute("""
                    SELECT pv.p_id, pv.image_vector, p.p_name
                    FROM tbl_product_vectors pv
                    INNER JOIN tbl_product p ON pv.p_id = p.p_id
                    WHERE pv.image_vector IS NOT NULL
                      AND p.p_is_active = 1
                    LIMIT 200
                """)
                
                products = cur.fetchall()
                print(f"📸 Comparaison avec {len(products)} embeddings pré-calculés...")
                
                for r in products:
                    try:
                        # Charger le vecteur pré-calculé
                        stored_vector = json.loads(r['image_vector'])
                        product_vec = np.array(stored_vector).reshape(1, -1)
                        product_norm = product_vec / (np.linalg.norm(product_vec) + 1e-8)
                        
                        # Calculer similarité
                        similarity = cosine_similarity(search_norm, product_norm)[0][0]
                        
                        if similarity > SIMILARITY_THRESHOLD:
                            pid = r['p_id']
                            score = float(similarity * 250)
                            
                            if pid in product_scores:
                                product_scores[pid] += score
                            else:
                                product_scores[pid] = score
                            
                            image_matches += 1
                            print(f"  ✓ Match: {r['p_name'][:40]} (sim: {float(similarity):.3f})")
                    except Exception as e:
                        continue
            
            else:
                # 🐢 MODE TEMPS RÉEL : Encoder chaque image à la volée
                print("🐢 Mode temps réel : encoding à la volée")
                cur.execute("""
                    SELECT p_id, p_name, p_featured_photo, p_current_price, 
                           nom_boutique, p_description
                    FROM tbl_product
                    WHERE p_featured_photo IS NOT NULL 
                      AND p_featured_photo != ''
                      AND p_is_active = 1
                    LIMIT 200
                """)
                
                products_with_photos = cur.fetchall()
                print(f"📸 Analyse de {len(products_with_photos)} produits avec photos...")
                
                for r in products_with_photos:
                    try:
                        photo_path = f"boutique/admin_fin/assets/uploads/{r['p_featured_photo']}"
                        
                        if not os.path.exists(photo_path):
                            continue
                        
                        product_img = Image.open(photo_path).convert("RGB")
                        product_img = product_img.resize((224, 224))
                        img_vec_product = IMAGE_MODEL.encode(product_img).reshape(1, -1)
                        product_norm = img_vec_product / (np.linalg.norm(img_vec_product) + 1e-8)
                        
                        similarity = cosine_similarity(search_norm, product_norm)[0][0]
                        
                        if similarity > SIMILARITY_THRESHOLD:
                            pid = r['p_id']
                            score = float(similarity * 250)
                            
                            if pid in product_scores:
                                product_scores[pid] += score
                            else:
                                product_scores[pid] = score
                            
                            image_matches += 1
                            print(f"  ✓ Match: {r['p_name'][:40]} (sim: {float(similarity):.3f})")
                        
                    except Exception as e:
                        continue
            
            print(f"✅ Recherche par image: {image_matches} correspondances trouvées")
            
            # Si on a trouvé des résultats, les récupérer
            if image_matches > 0 and not keyword:
                # Pas de recherche textuelle, on affiche les résultats image uniquement
                ranked_products = sorted(product_scores.items(), key=lambda x: x[1], reverse=True)[:50]
                ranked_ids = [pid for pid, score in ranked_products]
                
                if ranked_ids:
                    placeholders = ','.join(['%s'] * len(ranked_ids))
                    cur.execute(f"""
                        SELECT 
                            p.p_id, p.p_name, p.p_description, p.p_short_description,
                            p.nom_boutique, p.p_featured_photo, p.p_video,
                            p.p_current_price, p.p_old_price, p.p_qty, p.sku,
                            p.p_is_featured, p.p_is_new, p.offre_speciale,
                            p.pourcentage_promo, p.p_condition, p.p_return_policy,
                            b.logo AS boutique_logo,
                            ec.ecat_name, mc.mcat_name, tc.tcat_name
                        FROM tbl_product p
                        LEFT JOIN tbl_settings b ON b.nom_boutique = p.nom_boutique
                        LEFT JOIN tbl_end_category ec ON ec.ecat_id = p.ecat_id
                        LEFT JOIN tbl_mid_category mc ON mc.mcat_id = p.mcat_id
                        LEFT JOIN tbl_top_category tc ON tc.tcat_id = p.tcat_id
                        WHERE p.p_id IN ({placeholders})
                    """, ranked_ids)
                    
                    products_data = {r['p_id']: r for r in cur.fetchall()}
                    
                    for pid, score in ranked_products:
                        if pid in products_data:
                            p = products_data[pid]
                            badges = []
                            if p.get('p_is_new') == 1:
                                badges.append('🆕 Nouveau')
                            if p.get('p_is_featured') == 1:
                                badges.append('⭐ Featured')
                            if p.get('offre_speciale') == 1:
                                badges.append(f'🔥 Promo {p.get("pourcentage_promo", "")}%')
                            badges.append('📸 Trouvé par image')
                            
                            old_price = safe_float(p.get('p_old_price'))
                            current_price = safe_float(p.get('p_current_price'))
                            price_display = ''
                            if current_price:
                                if old_price and old_price > current_price:
                                    discount = int(((old_price - current_price) / old_price) * 100)
                                    price_display = f"{current_price} FCFA (-{discount}%)"
                                else:
                                    price_display = f"{current_price} FCFA"
                            
                            result_id = f"product_{pid}"
                            all_results[result_id] = {
                                'id': pid,
                                'label': p['p_name'],
                                'value': p['p_name'],
                                'image': f"boutique/admin_fin/assets/uploads/{p['p_featured_photo']}" if p['p_featured_photo'] else '',
                                'type': 'product',
                                'boutique': p['nom_boutique'],
                                'boutique_logo': f"boutique/admin_fin/assets/uploads/{p['boutique_logo']}" if p.get('boutique_logo') else '',
                                'price': price_display,
                                'old_price': f"{old_price} FCFA" if old_price else '',
                                'category': p.get('tcat_name') or p.get('mcat_name') or p.get('ecat_name') or '',
                                'short_description': p.get('p_short_description', ''),
                                'sku': p.get('sku', ''),
                                'condition': p.get('p_condition', ''),
                                'video': p.get('p_video', ''),
                                'badges': badges,
                                'stock': int(p['p_qty']) if p.get('p_qty') else 0,
                                'score': float(score)  # Convertir en float Python
                            }
            
        except Exception as e:
            print(f"⚠️ Erreur recherche par image: {e}")
            all_results['image_error'] = {
                'id': 0,
                'label': f'⚠️ Erreur recherche image: {str(e)}',
                'value': 'Essayez la recherche textuelle',
                'image': '',
                'type': 'info',
                'boutique': '',
                'price': '',
                'score': 0
            }

    conn.close()

    # --------------------------------
    # 🎯 TRI PAR SCORE ET LIMITE
    # --------------------------------
    sorted_results = sorted(all_results.values(), key=lambda x: x.get('score', 0), reverse=True)
    final_results = []
    # Ajout des corrections et synonymes en tête
    for corr in corrections:
        final_results.append({
            'id': 0,
            'label': f"Correction: {corr}",
            'value': corr,
            'type': 'correction',
            'score': 120
        })
    for syn in synonymes:
        final_results.append({
            'id': 0,
            'label': f"Synonyme: {syn}",
            'value': syn,
            'type': 'synonyme',
            'score': 110
        })
    for sug in suggestions_contextuelles:
        final_results.append(sug)
    # Ajout des résultats classiques
    for item in sorted_results[:req.limit]:
        result = dict(item)
        final_results.append(result)
    # --------------------------------
    # 📊 LOG DÉTAILLÉ DES RÉSULTATS
    # --------------------------------
    print(f"\n{'='*60}")
    print(f"✨ RÉSULTATS FINAUX")
    print(f"{'='*60}")
    print(f"📦 Total produits: {len([r for r in final_results if r['type'] == 'product'])}")
    print(f"📂 Catégories: {len([r for r in final_results if 'category' in r['type']])}")
    print(f"🏪 Boutiques: {len([r for r in final_results if r['type'] == 'boutique'])}")
    print(f"📝 Descriptions: {len([r for r in final_results if r['type'] == 'description'])}")
    print(f"🏷️ Tags: {len([r for r in final_results if r['type'] in ['tag_produit', 'tag']])}")
    print(f"💰 Prix: {len([r for r in final_results if r['type'] == 'prix'])}")
    print(f"📊 Total retourné: {len(final_results)}")
    print(f"{'='*60}\n")
    return final_results

# ============================================================
# RUN SERVER
# ============================================================
if __name__ == "__main__":
    print("🚀 Démarrage de l'API Search V2...")
    print("📍 URL: http://127.0.0.1:8000")
    print("📖 Documentation: http://127.0.0.1:8000/docs")
    uvicorn.run("api_search_v2:app", host="127.0.0.1", port=8000, reload=True)
