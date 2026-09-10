#!/usr/bin/env python
# -*- coding: utf-8 -*-
"""
AI Text Analyzer - KIMRAH
Analyse NLP avancée avec spaCy et NLTK
"""

import sys
import json
import re

# Vérifier les modules
try:
    import spacy
    SPACY_AVAILABLE = True
    try:
        nlp = spacy.load('fr_core_news_sm')
    except:
        nlp = None
except ImportError:
    SPACY_AVAILABLE = False
    nlp = None

def analyze_text_advanced(text):
    """
    Analyse NLP avancée du texte
    """
    text = text.lower().strip()
    
    results = {
        'success': True,
        'brands': [],
        'colors': [],
        'product_types': [],
        'characteristics': [],
        'occasions': [],
        'keywords': [],
        'entities': []
    }
    
    # Dictionnaires enrichis
    brands = {
        'samsung', 'apple', 'iphone', 'ipad', 'macbook',
        'nike', 'adidas', 'puma', 'reebok', 'new balance', 'converse',
        'zara', 'h&m', 'mango', 'bershka', 'pull&bear',
        'gucci', 'prada', 'louis vuitton', 'chanel', 'dior', 'versace', 'armani',
        'hp', 'dell', 'lenovo', 'asus', 'acer', 'msi', 'razer',
        'sony', 'lg', 'xiaomi', 'huawei', 'oppo', 'vivo', 'realme',
        'oneplus', 'motorola', 'nokia', 'blackberry',
        'rolex', 'omega', 'tissot', 'casio', 'seiko',
        'ray-ban', 'oakley', 'carrera'
    }
    
    colors = {
        'noir': ['noir', 'noire', 'black', 'dark'],
        'blanc': ['blanc', 'blanche', 'white'],
        'rouge': ['rouge', 'red', 'bordeaux', 'carmin'],
        'bleu': ['bleu', 'bleue', 'blue', 'navy', 'marine'],
        'vert': ['vert', 'verte', 'green', 'kaki'],
        'jaune': ['jaune', 'yellow', 'doré', 'gold'],
        'rose': ['rose', 'pink', 'fuchsia'],
        'violet': ['violet', 'violette', 'purple', 'mauve'],
        'orange': ['orange', 'orangé'],
        'gris': ['gris', 'grise', 'gray', 'grey', 'argenté', 'silver'],
        'marron': ['marron', 'brown', 'chocolat', 'camel'],
        'beige': ['beige', 'crème', 'ivoire', 'écru']
    }
    
    product_types = {
        # Électronique
        'téléphone': ['téléphone', 'telephone', 'smartphone', 'mobile', 'phone', 'portable', 'cellulaire'],
        'ordinateur': ['ordinateur', 'pc', 'laptop', 'computer', 'portable', 'notebook'],
        'tablette': ['tablette', 'tablet', 'ipad', 'tab'],
        'montre': ['montre', 'watch', 'smartwatch'],
        'écouteurs': ['écouteurs', 'écouteur', 'casque', 'airpods', 'earbuds', 'headphone', 'headset'],
        'chargeur': ['chargeur', 'charger', 'cable', 'câble', 'adaptateur'],
        'powerbank': ['powerbank', 'batterie externe', 'power bank'],
        'appareil photo': ['appareil photo', 'camera', 'caméra', 'reflex'],
        
        # Vêtements Femme
        'robe': ['robe', 'dress'],
        'jupe': ['jupe', 'skirt'],
        'blouse': ['blouse', 'chemisier'],
        'top': ['top', 'haut', 'débardeur'],
        
        # Vêtements Homme/Unisexe
        'pantalon': ['pantalon', 'jean', 'pants', 'chino'],
        'chemise': ['chemise', 'shirt'],
        't-shirt': ['t-shirt', 'tshirt', 'tee-shirt', 'tee shirt'],
        'pull': ['pull', 'sweater', 'pullover', 'chandail'],
        'veste': ['veste', 'jacket', 'blouson', 'blazer'],
        'manteau': ['manteau', 'coat', 'pardessus'],
        'short': ['short', 'bermuda'],
        'costume': ['costume', 'suit', 'complet'],
        
        # Chaussures
        'chaussures': ['chaussures', 'chaussure', 'shoes', 'shoe', 'souliers'],
        'baskets': ['baskets', 'basket', 'sneakers', 'tennis', 'running'],
        'sandales': ['sandales', 'sandale', 'sandals', 'nu-pieds'],
        'bottes': ['bottes', 'botte', 'boots'],
        'talons': ['talons', 'talon', 'heels', 'escarpins'],
        'mocassins': ['mocassins', 'mocassin', 'loafers'],
        
        # Accessoires
        'sac': ['sac', 'bag', 'sacoche', 'besace', 'cartable'],
        'sac à dos': ['sac à dos', 'backpack', 'sac dos'],
        'portefeuille': ['portefeuille', 'wallet', 'porte-monnaie'],
        'ceinture': ['ceinture', 'belt'],
        'chapeau': ['chapeau', 'hat', 'casquette', 'cap', 'bonnet'],
        'lunettes': ['lunettes', 'glasses', 'sunglasses'],
        'écharpe': ['écharpe', 'scarf', 'foulard'],
        'bijoux': ['bijoux', 'bijou', 'jewelry', 'collier', 'bracelet', 'bague', 'boucles'],
        
        # Maison
        'lampe': ['lampe', 'lamp', 'lumière', 'éclairage'],
        'coussin': ['coussin', 'pillow', 'oreiller'],
        'tapis': ['tapis', 'carpet', 'rug'],
        'rideau': ['rideau', 'curtain', 'voilage'],
        'couverture': ['couverture', 'blanket', 'plaid']
    }
    
    characteristics = {
        'grand': ['grand', 'grande', 'gros', 'grosse', 'large', 'big', 'volumineux'],
        'petit': ['petit', 'petite', 'mini', 'small', 'compact'],
        'long': ['long', 'longue', 'tall'],
        'court': ['court', 'courte', 'short'],
        'léger': ['léger', 'légère', 'light', 'fin', 'fine'],
        'lourd': ['lourd', 'lourde', 'heavy', 'épais', 'épaisse'],
        'moderne': ['moderne', 'modern', 'contemporain', 'tendance'],
        'classique': ['classique', 'classic', 'traditionnel', 'intemporel'],
        'sport': ['sport', 'sportif', 'sportive', 'athlétique'],
        'élégant': ['élégant', 'élégante', 'elegant', 'chic', 'raffiné'],
        'casual': ['casual', 'décontracté', 'décontractée', 'relax'],
        'luxe': ['luxe', 'luxury', 'premium', 'haut de gamme', 'prestige'],
        'confortable': ['confortable', 'comfortable', 'comfy', 'agréable'],
        'résistant': ['résistant', 'solide', 'durable', 'robuste']
    }
    
    occasions = {
        'soirée': ['soirée', 'soir', 'evening', 'party', 'fête', 'cocktail'],
        'mariage': ['mariage', 'wedding', 'cérémonie'],
        'travail': ['travail', 'bureau', 'work', 'office', 'professionnel'],
        'plage': ['plage', 'beach', 'mer', 'vacances'],
        'sport': ['sport', 'gym', 'fitness', 'running', 'jogging', 'training'],
        'hiver': ['hiver', 'winter', 'froid', 'neige'],
        'été': ['été', 'summer', 'chaud', 'chaleur']
    }
    
    # Analyse avec spaCy si disponible
    if nlp is not None:
        try:
            doc = nlp(text)
            
            # Extraire entités nommées
            for ent in doc.ents:
                if ent.label_ in ['ORG', 'PRODUCT', 'PERSON']:
                    results['entities'].append({
                        'text': ent.text,
                        'type': ent.label_
                    })
                    results['keywords'].append(ent.text.lower())
        except:
            pass
    
    # Extraction avec regex
    words = re.findall(r'\b\w+\b', text)
    
    # Détecter marques
    for word in words:
        if word in brands:
            results['brands'].append(word)
            results['keywords'].append(word)
    
    # Détecter couleurs
    for color_name, variations in colors.items():
        for variation in variations:
            if variation in text:
                results['colors'].append(color_name)
                break
    
    # Détecter types de produits
    for product_type, variations in product_types.items():
        for variation in variations:
            if variation in text:
                results['product_types'].append(product_type)
                # Ajouter toutes les variations
                results['keywords'].extend(variations)
                break
    
    # Détecter caractéristiques
    for char_name, variations in characteristics.items():
        for variation in variations:
            if variation in text:
                results['characteristics'].append(char_name)
                results['keywords'].append(char_name)
                break
    
    # Détecter occasions
    for occasion_name, variations in occasions.items():
        for variation in variations:
            if variation in text:
                results['occasions'].append(occasion_name)
                results['keywords'].append(occasion_name)
                break
    
    # Ajouter tous les mots significatifs (>2 caractères)
    for word in words:
        if len(word) > 2 and word not in ['les', 'des', 'une', 'the', 'and', 'pour', 'avec']:
            results['keywords'].append(word)
    
    # Dédupliquer
    results['brands'] = list(set(results['brands']))
    results['colors'] = list(set(results['colors']))
    results['product_types'] = list(set(results['product_types']))
    results['characteristics'] = list(set(results['characteristics']))
    results['occasions'] = list(set(results['occasions']))
    results['keywords'] = list(set(results['keywords']))
    
    return results

def main():
    """
    Point d'entrée principal
    """
    if len(sys.argv) < 2:
        print(json.dumps({'error': 'Texte requis'}))
        sys.exit(1)
    
    text = ' '.join(sys.argv[1:])
    
    # Analyse
    results = analyze_text_advanced(text)
    
    # Retourner JSON
    print(json.dumps(results, ensure_ascii=False, indent=2))

if __name__ == '__main__':
    main()
