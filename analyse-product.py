from fastapi import FastAPI
from pydantic import BaseModel
import mysql.connector, json
from mysql.connector import Error
from sentence_transformers import SentenceTransformer

# =========================
# INITIALISATION
# =========================

app = FastAPI(title="Product AI Analyzer - KIMRAH")

# Endpoint de test
@app.get("/")
def root():
    return {"status": "API is running", "version": "2.0"}

@app.get("/health")
def health_check():
    try:
        conn = mysql.connector.connect(**DB_CONFIG)
        conn.close()
        return {"status": "healthy", "database": "connected"}
    except Exception as e:
        return {"status": "unhealthy", "error": str(e)}

model = SentenceTransformer("all-MiniLM-L6-v2")

DB_CONFIG = {
    "host": "localhost",
    "user": "root",
    "password": "",
    "database": "kimrah"
}

# =========================
# SCHEMA API
# =========================

class ProductData(BaseModel):
    product_id: int
    p_name: str
    p_description: str
    p_feature: str
    nom_boutique: str
    type_boutique: str
    ecat_name: str | None = None
    mcat_name: str | None = None

# =========================
# OUTILS
# =========================

def normalize(text: str | None) -> str:
    return text.lower().strip() if text else ""

def fetch_dynamic_terms(cursor):
    """
    Apprend dynamiquement les termes depuis la base
    (aucune liste statique)
    """
    terms = {
        "colors": set(),
        "types": set(),
        "genders": set(),
        "boutiques": set(),
        "boutique_types": set(),
        "categories": set()
    }

    for attr in ["color", "type", "gender"]:
        cursor.execute("""
            SELECT DISTINCT attr_value
            FROM tbl_product_attributes
            WHERE attr_name = %s
        """, (attr,))
        terms[attr + "s"].update(normalize(r[0]) for r in cursor.fetchall())

    cursor.execute("SELECT DISTINCT nom_boutique FROM tbl_boutiques")
    terms["boutiques"].update(normalize(r[0]) for r in cursor.fetchall())

    cursor.execute("SELECT DISTINCT type_boutique_nom FROM tbl_boutique_type")
    terms["boutique_types"].update(normalize(r[0]) for r in cursor.fetchall())

    cursor.execute("SELECT DISTINCT tcat_name FROM tbl_top_category")
    terms["categories"].update(normalize(r[0]) for r in cursor.fetchall())

    cursor.execute("SELECT DISTINCT mcat_name FROM tbl_mid_category")
    terms["categories"].update(normalize(r[0]) for r in cursor.fetchall())

    return terms

# =========================
# ENDPOINT PRINCIPAL
# =========================

@app.post("/analyze-product")
def analyze_product(data: ProductData):
    print(f"\n{'='*50}")
    print(f"📥 Requête reçue pour product_id: {data.product_id}")
    print(f"📝 Nom: {data.p_name}")
    print(f"🏪 Boutique: {data.nom_boutique}")
    print(f"🏷️ Type: {data.type_boutique}")
    print(f"{'='*50}")
    
    conn = None
    cursor = None
    
    try:
        print("🔌 Connexion à la base de données...")
        conn = mysql.connector.connect(**DB_CONFIG)
        cursor = conn.cursor()
        print("✅ Connexion établie")

        # =========================
        # 1️⃣ EXTRACTION ATTRIBUTS
        # =========================

        print("🔍 Récupération des termes dynamiques...")
        dynamic_terms = fetch_dynamic_terms(cursor)
        print(f"✅ Termes chargés: {sum(len(v) for v in dynamic_terms.values())} termes")

        # Nettoyer et combiner le texte
        combined_text = " ".join([
            data.p_name or "",
            data.p_description or "",
            data.p_feature or ""
        ]).lower().strip()
        
        print(f"📝 Texte à analyser: {combined_text[:100]}...")

        attributes = []
        
        if not combined_text:
            print("⚠️ Texte vide - Ajout des métadonnées uniquement")
        else:
            for raw in combined_text.split():
                word = normalize(raw)
                attr_type = None

                if word in dynamic_terms["genders"]:
                    attr_type = "gender"
                elif word in dynamic_terms["types"]:
                    attr_type = "type"
                elif word in dynamic_terms["colors"]:
                    attr_type = "color"
                elif word == normalize(data.nom_boutique) or word in dynamic_terms["boutiques"]:
                    attr_type = "boutique"
                elif word == normalize(data.type_boutique) or word in dynamic_terms["boutique_types"]:
                    attr_type = "boutique_type"
                elif (
                    word == normalize(data.ecat_name)
                    or word == normalize(data.mcat_name)
                    or word in dynamic_terms["categories"]
                ):
                    attr_type = "category"

                if attr_type:
                    attributes.append({
                        "attr_name": attr_type,
                        "attr_value": word
                    })

        # Déduplication
        attributes = [dict(t) for t in {tuple(d.items()) for d in attributes}]
        
        print(f"✅ {len(attributes)} attributs extraits: {[a['attr_name'] for a in attributes]}")

        # =========================
        # 2️⃣ INSERT ATTRIBUTS
        # =========================

        print("💾 Enregistrement des attributs...")
        for attr in attributes:
            cursor.execute("""
                INSERT INTO tbl_product_attributes (product_id, attr_name, attr_value)
                VALUES (%s, %s, %s)
                ON DUPLICATE KEY UPDATE attr_value = VALUES(attr_value)
            """, (data.product_id, attr["attr_name"], attr["attr_value"]))

            cursor.execute("""
                INSERT INTO tbl_search_dictionary (term, normalized_term, term_type)
                VALUES (%s, %s, %s)
                ON DUPLICATE KEY UPDATE normalized_term = VALUES(normalized_term)
            """, (
                attr["attr_value"],
                attr["attr_value"],
                attr["attr_name"]
            ))

        print("✅ Attributs enregistrés")

        # =========================
        # 3️⃣ CALCUL EMBEDDING
        # =========================

        print("🧠 Calcul de l'embedding vectoriel...")
        semantic_text = " ".join([
            data.p_name,
            data.p_description,
            data.p_feature,
            data.nom_boutique,
            data.type_boutique,
            data.ecat_name or "",
            data.mcat_name or ""
        ])

        embedding = model.encode(semantic_text).tolist()
        embedding_json = json.dumps(embedding)
        
        print(f"✅ Embedding calculé: {len(embedding)} dimensions")

        print("💾 Mise à jour de la table tbl_product...")
        cursor.execute("""
            UPDATE tbl_product
            SET search_embedding = %s
            WHERE p_id = %s
        """, (embedding_json, data.product_id))

        conn.commit()
        print("✅ Embedding enregistré dans la base")
        
        cursor.close()
        conn.close()
        print("✅ Connexion fermée")

        # =========================
        # 4️⃣ RÉPONSE API
        # =========================

        response_data = {
            "status": "OK - search_embedding enregistré",
            "product_id": data.product_id,
            "attributes": attributes,
            "attributes_count": len(attributes),
            "embedding_size": len(embedding)
        }
        
        print(f"📤 Réponse envoyée: status={response_data['status']}, attributes_count={len(attributes)}")
        
        return response_data

    except Error as e:
        print(f"\n❌ ERREUR MySQL: {str(e)}")
        if cursor:
            cursor.close()
        if conn:
            conn.close()
        return {
            "status": "error",
            "message": str(e),
            "attributes": []
        }
    except Exception as e:
        print(f"\n❌ ERREUR INATTENDUE: {type(e).__name__}: {str(e)}")
        import traceback
        traceback.print_exc()
        if cursor:
            cursor.close()
        if conn:
            conn.close()
        return {
            "status": "error",
            "message": f"Erreur inattendue: {str(e)}",
            "attributes": []
        }
