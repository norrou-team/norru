from fastapi import FastAPI
from pydantic import BaseModel
import re
from typing import Optional

app = FastAPI(title="Product Attribute Extractor")

# ----------------------------
# Dictionnaires enrichis
# ----------------------------
COLORS = {
    'noir': 'Noir', 'black': 'Noir', 'espresso': 'Espresso',
    'blanc': 'Blanc', 'white': 'Blanc', 'ivory': 'Ivoire',
    'rouge': 'Rouge', 'red': 'Rouge',
    'bleu': 'Bleu', 'blue': 'Bleu', 'navy': 'Marine',
    'vert': 'Vert', 'green': 'Vert',
    'marron': 'Marron', 'brown': 'Marron', 'camel': 'Camel',
    'gris': 'Gris', 'gray': 'Gris', 'grey': 'Gris',
    'rose': 'Rose', 'pink': 'Rose',
    'jaune': 'Jaune', 'yellow': 'Jaune',
    'beige': 'Beige', 'tan': 'Beige',
    'violet': 'Violet', 'purple': 'Violet',
    'orange': 'Orange',
    'argent': 'Argent', 'silver': 'Argent',
    'or': 'Or', 'gold': 'Or',
    'bordeaux': 'Bordeaux', 'burgundy': 'Bordeaux'
}

GENDERS = {
    'homme': 'Homme', 'masculin': 'Homme', 'men': 'Homme', 'male': 'Homme',
    'femme': 'Femme', 'féminin': 'Femme', 'women': 'Femme', 'female': 'Femme',
    'unisexe': 'Unisexe', 'unisex': 'Unisexe',
    'garcon': 'Garçon', 'boy': 'Garçon',
    'fille': 'Fille', 'girl': 'Fille'
}

TYPES = {
    'sac': 'Sac', 'bag': 'Sac', 'sacoche': 'Sacoche',
    'chaussure': 'Chaussure', 'shoe': 'Chaussure', 'basket': 'Basket', 'sneaker': 'Sneaker',
    'montre': 'Montre', 'watch': 'Montre',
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

MATERIALS = {
    'cuir': 'Cuir', 'leather': 'Cuir',
    'coton': 'Coton', 'cotton': 'Coton',
    'polyester': 'Polyester',
    'soie': 'Soie', 'silk': 'Soie',
    'laine': 'Laine', 'wool': 'Laine',
    'nylon': 'Nylon',
    'daim': 'Daim', 'suede': 'Daim',
    'toile': 'Toile', 'canvas': 'Toile',
    'plastique': 'Plastique', 'plastic': 'Plastique',
    'métal': 'Métal', 'metal': 'Métal',
    'acier': 'Acier', 'steel': 'Acier'
}

BRANDS = [
    'marseille', 'nike', 'adidas', 'puma', 'gucci', 'prada', 'louis vuitton', 
    'chanel', 'dior', 'hermès', 'versace', 'armani', 'ralph lauren', 'burberry',
    'zara', 'h&m', 'mango', 'uniqlo', 'gap', 'levi\'s'
]

# ----------------------------
# Modèle de requête
# ----------------------------
class ProductData(BaseModel):
    product_id: int
    p_name: str
    p_description: Optional[str] = ""
    p_feature: Optional[str] = ""

# ----------------------------
# Fonctions d'extraction
# ----------------------------
def clean_html(text):
    """Nettoyer le HTML et les balises"""
    if not text:
        return ""
    # Supprimer les balises HTML
    text = re.sub(r'<[^>]+>', ' ', text)
    # Supprimer les entités HTML
    text = re.sub(r'&[a-z]+;', ' ', text)
    # Supprimer les styles CSS
    text = re.sub(r'\{[^}]*\}', ' ', text)
    # Supprimer les multiples espaces
    text = re.sub(r'\s+', ' ', text)
    return text.strip()

def extract_brand(text):
    """Extraire la marque depuis le nom du produit"""
    text_lower = text.lower()
    for brand in BRANDS:
        if brand in text_lower:
            return brand.title()
    
    # Extraire le premier mot comme marque potentielle
    words = text.split()
    if words and len(words[0]) > 2:
        return words[0].title()
    return None

def extract_attributes_from_text(text, dictionary, attr_name):
    """Extraire les attributs depuis un dictionnaire"""
    attributes = []
    text_lower = text.lower()
    
    for key, value in dictionary.items():
        if key in text_lower:
            attributes.append({
                'attr_name': attr_name,
                'attr_value': value
            })
    
    return attributes

# ----------------------------
# Route FastAPI
# ----------------------------
@app.post("/analyze-product")
def analyze_product(data: ProductData):
    # Nettoyer et préparer le texte
    name = clean_html(data.p_name)
    description = clean_html(data.p_description)
    feature = clean_html(data.p_feature)
    
    full_text = f"{name} {description} {feature}".lower()
    
    attributes = []
    seen = set()  # Pour éviter les doublons
    
    # Extraire la marque depuis le nom
    brand = extract_brand(name)
    if brand:
        key = f"brand:{brand}"
        if key not in seen:
            attributes.append({'attr_name': 'brand', 'attr_value': brand})
            seen.add(key)
    
    # Extraire les couleurs
    for attr in extract_attributes_from_text(full_text, COLORS, 'color'):
        key = f"{attr['attr_name']}:{attr['attr_value']}"
        if key not in seen:
            attributes.append(attr)
            seen.add(key)
    
    # Extraire le genre
    for attr in extract_attributes_from_text(full_text, GENDERS, 'gender'):
        key = f"{attr['attr_name']}:{attr['attr_value']}"
        if key not in seen:
            attributes.append(attr)
            seen.add(key)
    
    # Extraire le type de produit
    for attr in extract_attributes_from_text(full_text, TYPES, 'type'):
        key = f"{attr['attr_name']}:{attr['attr_value']}"
        if key not in seen:
            attributes.append(attr)
            seen.add(key)
    
    # Extraire les matériaux
    for attr in extract_attributes_from_text(full_text, MATERIALS, 'material'):
        key = f"{attr['attr_name']}:{attr['attr_value']}"
        if key not in seen:
            attributes.append(attr)
            seen.add(key)
    
    print(f"✅ Produit {data.product_id}: {len(attributes)} attributs extraits")
    
    return {
        'product_id': data.product_id,
        'attributes': attributes
    }
