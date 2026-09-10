# ============================================================
# PRODUCT AI ANALYZER - ATTRIBUTES + EMBEDDINGS (PRO VERSION)
# ============================================================

from fastapi import FastAPI
from fastapi.middleware.cors import CORSMiddleware
from pydantic import BaseModel
from typing import Optional
import mysql.connector
from mysql.connector import Error
import re
import json
import base64
import time
import unicodedata
from functools import lru_cache
from bs4 import BeautifulSoup
from sentence_transformers import SentenceTransformer
from PIL import Image
import io
import numpy as np
from sklearn.metrics.pairwise import cosine_similarity
import uvicorn


# ============================================================
# FASTAPI INIT
# ============================================================

app = FastAPI(title="Product AI Analyzer – Attributes + Embeddings")

# ============================================================
# CORS MIDDLEWARE - Autorise les requêtes depuis le frontend
# ============================================================
app.add_middleware(
    CORSMiddleware,
    allow_origins=["*"],  # En production, spécifier les domaines exacts
    allow_credentials=True,
    allow_methods=["*"],  # Autorise GET, POST, OPTIONS, etc.
    allow_headers=["*"],  # Autorise tous les headers
)

# Test endpoints
@app.get("/")
def root():
    return {"status": "API is running", "version": "2.0 PRO"}

@app.get("/health")
def health_check():
    try:
        conn = mysql.connector.connect(**DB_CONFIG)
        conn.close()
        return {"status": "healthy", "database": "connected"}
    except Exception as e:
        return {"status": "unhealthy", "error": str(e)}

# ============================================================
# NLP & IMAGE MODELS (LAZY LOADING)
# ============================================================

MODEL_VERSION = "all-MiniLM-L6-v2"
MODEL_VERSION_TEXT = MODEL_VERSION
MODEL_VERSION_IMAGE = "clip-ViT-B-32"

_text_model = None
_image_model = None

def get_text_model():
    global _text_model
    if _text_model is None:
        print("🔄 Chargement du modèle texte...")
        _text_model = SentenceTransformer("all-MiniLM-L6-v2")
        print("✅ Modèle texte chargé")
    return _text_model

def get_image_model():
    global _image_model
    if _image_model is None:
        try:
            print("🔄 Chargement du modèle image...")
            _image_model = SentenceTransformer("clip-ViT-B-32")
            print("✅ Modèle image CLIP chargé")
        except Exception as e:
            print(f"⚠️ Modèle image non disponible: {e}")
            _image_model = False  # Marquer comme échoué
    return _image_model if _image_model is not False else None

# Aliases pour rétrocompatibilité
TEXT_MODEL = None  # Chargé à la demande
IMAGE_MODEL = None  # Chargé à la demande

# ============================================================
# DATABASE CONFIG
# ============================================================

DB_CONFIG = {
    "host": "localhost",
    "user": "root",
    "password": "",
    "database": "kimrah"
}

# ============================================================
# BASE DICTIONARIES (BOOTSTRAP)
# ============================================================

BASE_COLORS = {
    "noir": "Noir", "black": "Noir",
    "blanc": "Blanc", "white": "Blanc",
    "rouge": "Rouge", "red": "Rouge",
    "bleu": "Bleu", "blue": "Bleu", "navy": "Marine",
    "vert": "Vert", "green": "Vert",
    "gris": "Gris", "gray": "Gris", "grey": "Gris",
    "marron": "Marron", "brown": "Marron",
    "beige": "Beige", "camel": "Camel",
    "rose": "Rose", "pink": "Rose",
    "jaune": "Jaune", "yellow": "Jaune",
    'beige': 'Beige', 'tan': 'Beige',
    'violet': 'Violet', 'purple': 'Violet',
    'orange': 'Orange',
    'argent': 'Argent', 'silver': 'Argent',
    'or': 'Or', 'gold': 'Or',
    'bordeaux': 'Bordeaux', 'burgundy': 'Bordeaux'
}

BASE_GENDERS = {
    "homme": "Homme", "men": "Homme", "male": "Homme",
    "femme": "Femme", "women": "Femme", "female": "Femme",
    "unisexe": "Unisexe", "unisex": "Unisexe",
    'garcon': 'Garçon', 'boy': 'Garçon',
    'fille': 'Fille', 'girl': 'Fille'
}

BASE_TYPES = {
    "sac": "Sac", "bag": "Sac",
    "chaussure": "Chaussure", "shoe": "Chaussure",
    "montre": "Montre", "watch": "Montre",
    "robe": "Robe", "dress": "Robe",
    "pantalon": "Pantalon", "pants": "Pantalon",
    "chemise": "Chemise", "shirt": "Chemise",
    'ordinateur': 'Ordinateur', 'computer': 'Ordinateur', 'laptop': 'Ordinateur portable',
    'téléphone': 'Téléphone', 'telephone': 'Téléphone', 'phone': 'Téléphone', 'smartphone': 'Smartphone',
    'bandeau': 'Bandeau', 'headband': 'Bandeau',
    'chapeau': 'Chapeau', 'hat': 'Chapeau',
    'ceinture': 'Ceinture', 'belt': 'Ceinture',
    'écharpe': 'Écharpe', 'scarf': 'Écharpe',
    'lunettes': 'Lunettes', 'glasses': 'Lunettes', 'sunglasses': 'Lunettes de soleil',
    'robe': 'Robe', 'dress': 'Robe',
    'pantalon': 'Pantalon', 'pants': 'Pantalon',
    'chemise': 'Chemise', 'shirt': 'Chemise',
    't-shirt': 'T-Shirt', 'tshirt': 'T-Shirt',
    'veste': 'Veste', 'jacket': 'Veste',
    'manteau': 'Manteau', 'coat': 'Manteau'
}

BASE_MATERIALS = {
    "cuir": "Cuir", "leather": "Cuir",
    "coton": "Coton", "cotton": "Coton",
    "polyester": "Polyester",
    "laine": "Laine", "wool": "Laine",
    "nylon": "Nylon",
    'daim': 'Daim', 'suede': 'Daim',
    'toile': 'Toile', 'canvas': 'Toile',
    'plastique': 'Plastique', 'plastic': 'Plastique',
    'métal': 'Métal', 'metal': 'Métal',
    'acier': 'Acier', 'steel': 'Acier'
}

BASE_BRANDS = [
    "nike", "adidas", "puma", "gucci", "prada",
    "louis vuitton", "chanel", "dior", "zara", "h&m", 'mango', 'uniqlo', 'gap', 'levi\'s'
]

# ============================================================
# TEXT UTILITIES
# ============================================================

def clean_html(text: str) -> str:
    if not text:
        return ""
    soup = BeautifulSoup(text, "html.parser")
    return soup.get_text(" ", strip=True)

def normalize(text: str) -> str:
    if not text:
        return ""
    text = unicodedata.normalize("NFKD", text)
    text = text.encode("ascii", "ignore").decode("ascii")
    return text.lower().strip()

# ============================================================
# DYNAMIC ATTRIBUTE LOADING (WITH CACHE)
# ============================================================

CACHE_TTL = 300
_last_reload = 0

@lru_cache(maxsize=1)
def load_dynamic_attributes():
    try:
        conn = mysql.connector.connect(**DB_CONFIG)
        cursor = conn.cursor()

        colors = BASE_COLORS.copy()
        genders = BASE_GENDERS.copy()
        types = BASE_TYPES.copy()
        materials = BASE_MATERIALS.copy()
        brands = BASE_BRANDS.copy()

        cursor.execute("""
            SELECT DISTINCT LOWER(attr_value), attr_value
            FROM tbl_product_attributes
            WHERE attr_name = 'couleur'
        """)
        for k, v in cursor.fetchall():
            if k and k not in colors:
                colors[normalize(k)] = v

        cursor.execute("""
            SELECT DISTINCT LOWER(attr_value), attr_value
            FROM tbl_product_attributes
            WHERE attr_name = 'genre'
        """)
        for k, v in cursor.fetchall():
            if k and k not in genders:
                genders[normalize(k)] = v

        cursor.execute("""
            SELECT DISTINCT LOWER(attr_value), attr_value
            FROM tbl_product_attributes
            WHERE attr_name = 'type'
        """)
        for k, v in cursor.fetchall():
            if k and k not in types:
                types[normalize(k)] = v

        cursor.execute("""
            SELECT DISTINCT LOWER(attr_value), attr_value
            FROM tbl_product_attributes
            WHERE attr_name = 'matériau'
        """)
        for k, v in cursor.fetchall():
            if k and k not in materials:
                materials[normalize(k)] = v

        cursor.execute("""
            SELECT DISTINCT LOWER(attr_value)
            FROM tbl_product_attributes
            WHERE attr_name = 'marque'
        """)
        for (brand,) in cursor.fetchall():
            if brand and brand not in brands:
                brands.append(brand)

        cursor.close()
        conn.close()

        return {
            "colors": colors,
            "genders": genders,
            "types": types,
            "materials": materials,
            "brands": brands
        }

    except Error:
        return {
            "colors": BASE_COLORS,
            "genders": BASE_GENDERS,
            "types": BASE_TYPES,
            "materials": BASE_MATERIALS,
            "brands": BASE_BRANDS
        }

def get_cached_attributes():
    global _last_reload
    if time.time() - _last_reload > CACHE_TTL:
        load_dynamic_attributes.cache_clear()
        _last_reload = time.time()
    return load_dynamic_attributes()

# ============================================================
# EXTRACTION FUNCTIONS
# ============================================================

def extract_brand(text: str, brands: list) -> Optional[str]:
    text = normalize(text)
    for brand in brands:
        if re.search(rf"\b{re.escape(brand)}\b", text):
            return brand.title()
    return None

def extract_from_dict(text: str, dictionary: dict, attr_name: str):
    found = []
    for key, value in dictionary.items():
        if re.search(rf"\b{re.escape(key)}\b", text):
            found.append({
                "attr_name": attr_name,
                "attr_value": value,
                "confidence": 0.85
            })
    return found

# ============================================================
# VECTOR REGISTRATION FUNCTION
# ============================================================

def register_product_vectors(product_id: int, text: str, image_bytes: bytes = None):
    """
    Enregistre le vecteur texte et éventuellement le vecteur image dans tbl_product_vectors
    """

    # ------------------------
    # Embedding texte
    # ------------------------
    text_model = get_text_model()
    embedding_text = text_model.encode(text).astype('float32')
    embedding_text_json = json.dumps(embedding_text.tolist())

    # ------------------------
    # Embedding image (optionnel)
    # ------------------------
    embedding_image_json = None
    if image_bytes:
        image_model = get_image_model()
        if image_model:
            try:
                img = Image.open(io.BytesIO(image_bytes)).convert("RGB")
                embedding_image = image_model.encode(img).astype('float32')
                embedding_image_json = json.dumps(embedding_image.tolist())
                print(f"✅ Embedding image calculé: {len(embedding_image)} dimensions")
            except Exception as e:
                print(f"⚠️ Erreur embedding image: {e}")

    # ------------------------
    # Connexion DB
    # ------------------------
    conn = mysql.connector.connect(**DB_CONFIG)
    cursor = conn.cursor()

    # ------------------------
    # Enregistrement ou mise à jour
    # ------------------------
    cursor.execute("""
        INSERT INTO tbl_product_vectors (p_id, feature_vector, image_vector, model_version, created_at)
        VALUES (%s, %s, %s, %s, CURRENT_TIMESTAMP)
        ON DUPLICATE KEY UPDATE
            feature_vector = VALUES(feature_vector),
            image_vector = VALUES(image_vector),
            model_version = VALUES(model_version),
            created_at = CURRENT_TIMESTAMP
    """, (product_id, embedding_text_json, embedding_image_json, MODEL_VERSION_TEXT))

    conn.commit()
    cursor.close()
    conn.close()

    print(f"✅ Produit {product_id} : vecteurs texte et image enregistrés")
    
    return {
        "text_embedding_size": len(embedding_text),
        "image_embedding_size": len(embedding_image.tolist()) if embedding_image_json else 0,
        "model_version_text": MODEL_VERSION_TEXT,
        "model_version_image": MODEL_VERSION_IMAGE if embedding_image_json else None
    }

# ============================================================
# API MODEL
# ============================================================

class ProductData(BaseModel):
    product_id: int
    p_name: str
    p_description: Optional[str] = ""
    p_feature: Optional[str] = ""
    nom_boutique: Optional[str] = ""
    type_boutique: Optional[str] = ""
    ecat_name: Optional[str] = None
    mcat_name: Optional[str] = None

# ============================================================
# MAIN ENDPOINT
# ============================================================

@app.post("/analyze-product")
def analyze_product(data: ProductData):
    print(f"\n{'='*60}")
    print(f"📥 Requête reçue pour product_id: {data.product_id}")
    print(f"📝 Nom: {data.p_name}")
    print(f"🏪 Boutique: {data.nom_boutique}")
    print(f"🏷️ Type boutique: {data.type_boutique}")
    print(f"{'='*60}")
    
    try:
        print("🔄 Chargement des dictionnaires...")
        dictionaries = get_cached_attributes()
        print(f"✅ Dictionnaires chargés: {sum(len(v) for v in dictionaries.values())} termes")

        raw_texts = [
            data.p_name or "",
            data.p_description or "",
            data.p_feature or "",
            data.nom_boutique or "",
            data.type_boutique or "",
            data.ecat_name or "",
            data.mcat_name or ""
        ]
        
        print(f"📝 Textes bruts: {[t[:50] for t in raw_texts if t]}")

        clean_text = " ".join(
            normalize(clean_html(t)) for t in raw_texts if t
        )
        
        print(f"✅ Texte nettoyé ({len(clean_text)} caractères): {clean_text[:150]}...")

        attributes = []
        seen = set()

        print("🔍 Extraction des attributs...")
        brand = extract_brand(data.p_name, dictionaries["brands"])
        if brand:
            attributes.append({
                "attr_name": "marque",
                "attr_value": brand,
                "confidence": 0.95
            })

        for key, name in [
            ("colors", "couleur"),
            ("genders", "genre"),
            ("types", "type"),
            ("materials", "matériau")
        ]:
            for attr in extract_from_dict(clean_text, dictionaries[key], name):
                uniq = f"{attr['attr_name']}:{attr['attr_value']}"
                if uniq not in seen:
                    attributes.append(attr)
                    seen.add(uniq)

        print(f"✅ {len(attributes)} attributs extraits: {[a['attr_name'] for a in attributes]}")

        print("🧠 Calcul de l'embedding...")
        text_model = get_text_model()
        embedding = text_model.encode(clean_text, normalize_embeddings=True)
        embedding_json = json.dumps(embedding.tolist())
        print(f"✅ Embedding calculé: {len(embedding)} dimensions")

        print("💾 Connexion à la base de données...")
        conn = mysql.connector.connect(**DB_CONFIG)
        cursor = conn.cursor()
        print("✅ Connecté")

        # Récupérer l'image du produit pour l'embedding image
        cursor.execute("""
            SELECT p_featured_photo 
            FROM tbl_product 
            WHERE p_id = %s
        """, (data.product_id,))
        result = cursor.fetchone()
        image_path = result[0] if result else None
        
        print(f"🔍 Chemin image DB brut: '{image_path}'")
        
        image_bytes = None
        if image_path:
            import os
            
            # Chemin correct: boutique/admin_fin/assets/uploads/
            clean_filename = os.path.basename(image_path)
            full_image_path = os.path.join("assets", "uploads", clean_filename)
            
            print(f"🔍 Chemin reconstruit: {full_image_path}")
            
            if os.path.exists(full_image_path):
                try:
                    with open(full_image_path, 'rb') as f:
                        image_bytes = f.read()
                    print(f"✅ IMAGE TROUVÉE! Taille: {len(image_bytes)} bytes")
                except Exception as e:
                    print(f"❌ Erreur lecture: {e}")
            else:
                print(f"❌ Image non trouvée: {full_image_path}")
                print(f"💡 Vérifiez que le fichier existe dans: boutique/admin_fin/assets/uploads/")
        else:
            print("❌ Pas de chemin d'image dans la DB (p_featured_photo NULL)")

        cursor.execute("""
            UPDATE tbl_product
            SET search_embedding = %s
            WHERE p_id = %s
        """, (embedding_json, data.product_id))
        print("✅ Embedding enregistré dans tbl_product")

        # Enregistrement dans tbl_product_vectors avec image
        embedding_image_json = None
        image_embedding_size = 0
        
        print(f"🖼️ Image bytes disponibles: {len(image_bytes) if image_bytes else 0} bytes")
        
        if image_bytes:
            image_model = get_image_model()
            print(f"🤖 Modèle image chargé: {image_model is not None}")
            
            if image_model:
                try:
                    print("🔄 Conversion de l'image...")
                    img = Image.open(io.BytesIO(image_bytes)).convert("RGB")
                    print(f"✅ Image convertie: {img.size}")
                    
                    print("🧠 Calcul de l'embedding image...")
                    embedding_image = image_model.encode(img).astype('float32')
                    embedding_image_json = json.dumps(embedding_image.tolist())
                    image_embedding_size = len(embedding_image)
                    print(f"✅ Embedding image calculé: {image_embedding_size} dimensions")
                except Exception as e:
                    print(f"❌ Erreur embedding image: {type(e).__name__}: {e}")
                    import traceback
                    traceback.print_exc()
            else:
                print("⚠️ Modèle image non disponible (CLIP non installé?)")
        else:
            print("⚠️ Aucune image à traiter")
        
        cursor.execute("""
            INSERT INTO tbl_product_vectors (p_id, feature_vector, image_vector, model_version)
            VALUES (%s, %s, %s, %s)
            ON DUPLICATE KEY UPDATE
                feature_vector = VALUES(feature_vector),
                image_vector = VALUES(image_vector),
                model_version = VALUES(model_version),
                created_at = CURRENT_TIMESTAMP
        """, (data.product_id, embedding_json, embedding_image_json, MODEL_VERSION))
        
        print(f"✅ Vecteur enregistré dans tbl_product_vectors")
        print(f"   - feature_vector: {len(embedding_json)} bytes")
        print(f"   - image_vector: {'NULL' if embedding_image_json is None else f'{len(embedding_image_json)} bytes'}")
        print(f"   - model_version: {MODEL_VERSION}")

        for attr in attributes:
            cursor.execute("""
                INSERT INTO tbl_product_attributes
                (p_id, attr_name, attr_value, confidence)
                VALUES (%s, %s, %s, %s)
                ON DUPLICATE KEY UPDATE confidence = VALUES(confidence)
            """, (
                data.product_id,
                attr["attr_name"],
                attr["attr_value"],
                attr["confidence"]
            ))
            
            # Insertion dans tbl_search_dictionary
            cursor.execute("""
                INSERT INTO tbl_search_dictionary (term, normalized_term, term_type, frequency, created_at)
                VALUES (%s, %s, %s, 1, NOW())
                ON DUPLICATE KEY UPDATE 
                    frequency = frequency + 1,
                    updated_at = NOW()
            """, (
                attr["attr_value"],
                attr["attr_value"].lower(),
                attr["attr_name"]
            ))

        print(f"✅ {len(attributes)} attributs enregistrés dans tbl_product_attributes")
        print(f"✅ {len(attributes)} termes enregistrés dans tbl_search_dictionary")

        conn.commit()
        cursor.close()
        conn.close()
        print("✅ Commit effectué et connexion fermée\n")

        return {
            "status": "OK - attributes + embedding enregistrés",
            "product_id": data.product_id,
            "attributes": attributes,
            "attributes_count": len(attributes),
            "embedding_size": len(embedding),
            "image_embedding_size": image_embedding_size,
            "image_processed": image_bytes is not None,
            "model_version": MODEL_VERSION
        }
    
    except Exception as e:
        print(f"\n❌ ERREUR: {type(e).__name__}: {str(e)}")
        import traceback
        traceback.print_exc()
        return {
            "status": "error",
            "product_id": data.product_id,
            "message": str(e),
            "attributes": [],
            "attributes_count": 0
        }

# ======================
# UTILS POUR LA RECHERCHE
# ======================
def normalize(txt):
    """Normalise le texte pour la recherche"""
    return txt.lower().strip() if txt else ""

def db_conn():
    """Connexion à la base de données"""
    return mysql.connector.connect(**DB_CONFIG)

def image_to_vector(image_base64):
    """
    Convertit une image base64 en vecteur d'embedding avec CLIP
    """
    try:
        image_model = get_image_model()
        if image_model is None:
            # Fallback : vecteur aléatoire basé sur l'image
            img_bytes = base64.b64decode(image_base64.split(",")[-1])
            np.random.seed(len(img_bytes))
            return np.random.rand(512).astype(np.float32)
        
        # Utilisation du modèle CLIP
        img_bytes = base64.b64decode(image_base64.split(",")[-1])
        img = Image.open(io.BytesIO(img_bytes)).convert("RGB")
        return image_model.encode(img)
    except Exception as e:
        print(f"⚠️ Erreur conversion image : {e}")
        # Fallback
        return np.random.rand(512).astype(np.float32)

# ======================
# SCHEMA API
# ======================
# MODÈLE DE REQUÊTE RECHERCHE
# ======================
class SearchRequest(BaseModel):
    keyword: Optional[str] = None
    image_base64: Optional[str] = None
    limit: int = 12

# ======================
# MOTEUR DE RECHERCHE
# ======================
@app.post("/search")
def search(req: SearchRequest):
    """
    🔍 Recherche intelligente multi-critères :
    - Texte sémantique (embeddings)
    - Recherche par image (CLIP)
    - Analyse des attributs
    - Scoring par popularité
    """
    try:
        conn = db_conn()
        cur = conn.cursor(dictionary=True)

        scores = {}
        keyword = None

        # Normaliser le mot-clé si présent
        if req.keyword:
            keyword = normalize(req.keyword)

        # --------------------------------
        # 1️⃣ DICTIONNAIRE SÉMANTIQUE
        # --------------------------------
        if keyword:
            cur.execute("""
                SELECT product_id, frequency
                FROM tbl_search_dictionary
                WHERE normalized_term LIKE %s
                ORDER BY frequency DESC
                LIMIT 50
            """, (f"%{keyword}%",))

            for r in cur.fetchall():
                scores[r['product_id']] = scores.get(r['product_id'], 0) + (r['frequency'] * 5)

        # --------------------------------
        # 2️⃣ ATTRIBUTS PRODUITS
        # --------------------------------
        if keyword:
            cur.execute("""
                SELECT product_id, confidence
                FROM tbl_product_attributes
                WHERE attr_value LIKE %s
            """, (f"%{keyword}%",))

            for r in cur.fetchall():
                scores[r['product_id']] = scores.get(r['product_id'], 0) + (r['confidence'] * 30)

        # --------------------------------
        # 3️⃣ VECTEUR TEXTE (Semantic Search)
        # --------------------------------
        if keyword:
            try:
                text_model = get_text_model()
                if text_model is not None:
                    query_vec = text_model.encode(keyword).reshape(1, -1)

                    cur.execute("""
                        SELECT product_id, feature_vector
                        FROM tbl_product_vectors
                        WHERE feature_vector IS NOT NULL
                    """)

                    for r in cur.fetchall():
                        try:
                            vec = np.array(json.loads(r['feature_vector'])).reshape(1, -1)
                            sim = cosine_similarity(query_vec, vec)[0][0]
                            if sim > 0.3:  # Seuil de similarité
                                scores[r['product_id']] = scores.get(r['product_id'], 0) + (sim * 100)
                        except:
                            continue
            except Exception as e:
                print(f"⚠️ Erreur recherche texte vectorielle : {e}")

        # --------------------------------
        # 4️⃣ VECTEUR IMAGE (CLIP)
        # --------------------------------
        if req.image_base64:
            try:
                image_model = get_image_model()
                if image_model is not None:
                    img_vec = image_to_vector(req.image_base64).reshape(1, -1)

                    cur.execute("""
                        SELECT product_id, image_vector
                        FROM tbl_product_vectors
                        WHERE image_vector IS NOT NULL
                    """)

                    for r in cur.fetchall():
                        try:
                            vec = np.array(json.loads(r['image_vector'])).reshape(1, -1)
                            sim = cosine_similarity(img_vec, vec)[0][0]
                            if sim > 0.4:  # Seuil de similarité image
                                scores[r['product_id']] = scores.get(r['product_id'], 0) + (sim * 120)
                        except:
                            continue
            except Exception as e:
                print(f"⚠️ Erreur recherche image vectorielle : {e}")

        # --------------------------------
        # 5️⃣ POPULARITÉ (ANALYTICS)
        # --------------------------------
        try:
            cur.execute("""
                SELECT product_id, COUNT(*) AS score
                FROM tbl_analytics_events
                WHERE event_type IN ('view','click')
                GROUP BY product_id
            """)

            for r in cur.fetchall():
                scores[r['product_id']] = scores.get(r['product_id'], 0) + (r['score'] * 2)
        except:
            pass  # Table analytics peut ne pas exister

        # --------------------------------
        # 6️⃣ RÉCUPÉRATION FINALE
        # --------------------------------
        if not scores:
            conn.close()
            return {"products": [], "boutiques": [], "categories": [], "total": 0}

        # Trier par score décroissant
        ranked_ids = sorted(scores.items(), key=lambda x: x[1], reverse=True)
        ranked_ids = [pid for pid, _ in ranked_ids[:req.limit]]

        if not ranked_ids:
            conn.close()
            return {"products": [], "boutiques": [], "categories": [], "total": 0}

        # Sécuriser la requête SQL avec paramètres
        placeholders = ",".join(["%s"] * len(ranked_ids))
        
        cur.execute(f"""
            SELECT 
                p.p_id, p.p_name, p.p_current_price, p.p_featured_photo,
                p.p_qty, p.p_is_new, p.p_old_price,
                b.nom_boutique,
                tb.type_boutique_nom,
                ec.ecat_name, mc.mcat_name, tc.tcat_name
            FROM tbl_product p
            LEFT JOIN tbl_boutiques b ON b.nom_boutique = p.nom_boutique
            LEFT JOIN type_boutique tb ON tb.id = b.type_boutique
            LEFT JOIN tbl_end_category ec ON ec.ecat_id = p.ecat_id
            LEFT JOIN tbl_mid_category mc ON mc.mcat_id = p.mcat_id
            LEFT JOIN tbl_top_category tc ON tc.tcat_id = p.tcat_id
            WHERE p.p_id IN ({placeholders})
            ORDER BY FIELD(p.p_id, {placeholders})
        """, ranked_ids + ranked_ids)

        products = []
        for p in cur.fetchall():
            p["score"] = round(scores.get(p["p_id"], 0), 2)
            products.append(p)

        conn.close()

        return {
            "products": products,
            "total": len(products),
            "engine": "Kimrah AI Search v1",
            "mode": "text+image+semantic+analytics"
        }

    except Exception as e:
        return {
            "products": [],
            "error": str(e),
            "total": 0
        }

# ============================================================
# RUN SERVER
# ============================================================
# 🔹 Lancement du serveur FastAPI
if __name__ == "__main__":
    uvicorn.run("analyse-product:app", host="127.0.0.1", port=8000, reload=True)

