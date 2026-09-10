#!/usr/bin/env python
# -*- coding: utf-8 -*-
"""
AI Image Analyzer - KIMRAH
Analyse avancée d'images avec TensorFlow et OpenCV
"""

import sys
import json
import os
import numpy as np
from PIL import Image
import cv2

# Vérifier si les modules sont installés
try:
    import tensorflow as tf
    from tensorflow.keras.applications import MobileNetV2
    from tensorflow.keras.applications.mobilenet_v2 import preprocess_input, decode_predictions
    TENSORFLOW_AVAILABLE = True
except ImportError:
    TENSORFLOW_AVAILABLE = False

def analyze_image_colors(image_path):
    """
    Analyse les couleurs dominantes avec OpenCV
    Plus précis que GD Library
    """
    try:
        # Charger l'image
        img = cv2.imread(image_path)
        if img is None:
            return []
        
        # Convertir en RGB
        img = cv2.cvtColor(img, cv2.COLOR_BGR2RGB)
        
        # Redimensionner pour performance
        img = cv2.resize(img, (100, 100))
        
        # Aplatir l'image
        pixels = img.reshape((-1, 3))
        
        # Utiliser K-means pour trouver les couleurs dominantes
        pixels = np.float32(pixels)
        criteria = (cv2.TERM_CRITERIA_EPS + cv2.TERM_CRITERIA_MAX_ITER, 100, 0.2)
        k = 5  # Nombre de couleurs dominantes
        
        _, labels, centers = cv2.kmeans(pixels, k, None, criteria, 10, cv2.KMEANS_RANDOM_CENTERS)
        
        # Convertir en liste de couleurs
        colors = []
        for center in centers:
            r, g, b = int(center[0]), int(center[1]), int(center[2])
            colors.append({
                'rgb': [r, g, b],
                'hex': '#{:02x}{:02x}{:02x}'.format(r, g, b),
                'name': get_color_name(r, g, b)
            })
        
        return colors
    
    except Exception as e:
        print(json.dumps({'error': f'Erreur analyse couleurs: {str(e)}'}))
        return []

def get_color_name(r, g, b):
    """
    Convertit RGB en nom de couleur en français
    """
    # Dictionnaire de couleurs avec plages RGB
    colors = {
        'noir': ([0, 0, 0], [50, 50, 50]),
        'blanc': ([200, 200, 200], [255, 255, 255]),
        'gris': ([51, 51, 51], [199, 199, 199]),
        'rouge': ([150, 0, 0], [255, 100, 100]),
        'rose': ([200, 100, 150], [255, 200, 230]),
        'orange': ([200, 100, 0], [255, 180, 100]),
        'jaune': ([200, 200, 0], [255, 255, 150]),
        'vert': ([0, 100, 0], [150, 255, 150]),
        'bleu': ([0, 0, 100], [150, 150, 255]),
        'violet': ([100, 0, 150], [200, 100, 255]),
        'marron': ([80, 40, 0], [160, 100, 60]),
        'beige': ([200, 180, 140], [255, 230, 200])
    }
    
    for color_name, (min_rgb, max_rgb) in colors.items():
        if (min_rgb[0] <= r <= max_rgb[0] and 
            min_rgb[1] <= g <= max_rgb[1] and 
            min_rgb[2] <= b <= max_rgb[2]):
            return color_name
    
    return 'autre'

def analyze_image_with_tensorflow(image_path):
    """
    Analyse l'image avec TensorFlow MobileNetV2
    Reconnaissance d'objets ultra-précise
    """
    if not TENSORFLOW_AVAILABLE:
        return []
    
    try:
        # Charger le modèle pré-entraîné
        model = MobileNetV2(weights='imagenet')
        
        # Charger et préprocesser l'image
        img = Image.open(image_path)
        img = img.resize((224, 224))
        img_array = np.array(img)
        
        # Ajouter dimension batch
        img_array = np.expand_dims(img_array, axis=0)
        
        # Préprocesser
        img_array = preprocess_input(img_array)
        
        # Prédiction
        predictions = model.predict(img_array, verbose=0)
        decoded = decode_predictions(predictions, top=10)[0]
        
        # Traduire en français
        results = []
        translation_map = {
            'cellular_telephone': 'téléphone',
            'mobile_phone': 'téléphone',
            'notebook': 'ordinateur',
            'laptop': 'ordinateur',
            'sneaker': 'baskets',
            'running_shoe': 'baskets',
            'sandal': 'sandales',
            'boot': 'bottes',
            'dress': 'robe',
            'shirt': 'chemise',
            'jean': 'jean',
            'suit': 'costume',
            'bag': 'sac',
            'handbag': 'sac',
            'watch': 'montre',
            'sunglasses': 'lunettes',
            'hat': 'chapeau',
            'shoe': 'chaussure',
            'jacket': 'veste',
            'sweater': 'pull'
        }
        
        for pred in decoded:
            label = pred[1]
            confidence = float(pred[2])
            
            # Traduire si possible
            french_label = translation_map.get(label, label)
            
            results.append({
                'label': french_label,
                'label_en': label,
                'confidence': confidence,
                'percentage': round(confidence * 100, 2)
            })
        
        return results
    
    except Exception as e:
        print(json.dumps({'error': f'Erreur TensorFlow: {str(e)}'}))
        return []

def extract_text_from_image(image_path):
    """
    Extrait le texte de l'image (OCR)
    Utile pour détecter marques, noms, etc.
    """
    try:
        import pytesseract
        
        img = Image.open(image_path)
        text = pytesseract.image_to_string(img, lang='fra+eng')
        
        # Nettoyer le texte
        words = text.strip().split()
        words = [w for w in words if len(w) > 2]
        
        return words
    
    except ImportError:
        # Tesseract non installé
        return []
    except Exception as e:
        return []

def analyze_image_comprehensive(image_path):
    """
    Analyse complète de l'image
    """
    if not os.path.exists(image_path):
        return {'error': f'Image non trouvée: {image_path}'}
    
    results = {
        'success': True,
        'colors': analyze_image_colors(image_path),
        'objects': [],
        'text': [],
        'keywords': []
    }
    
    # Analyse TensorFlow si disponible
    if TENSORFLOW_AVAILABLE:
        results['objects'] = analyze_image_with_tensorflow(image_path)
        
        # Extraire les mots-clés des objets détectés
        for obj in results['objects']:
            if obj['confidence'] > 0.1:  # >10% confiance
                results['keywords'].append(obj['label'])
    
    # Extraire texte si possible
    text_words = extract_text_from_image(image_path)
    results['text'] = text_words
    results['keywords'].extend(text_words)
    
    # Ajouter noms de couleurs
    for color in results['colors']:
        if color['name'] != 'autre':
            results['keywords'].append(color['name'])
    
    # Dédupliquer les mots-clés
    results['keywords'] = list(set(results['keywords']))
    
    return results

def main():
    """
    Point d'entrée principal
    """
    if len(sys.argv) < 2:
        print(json.dumps({'error': 'Chemin image requis'}))
        sys.exit(1)
    
    image_path = sys.argv[1]
    
    # Analyse complète
    results = analyze_image_comprehensive(image_path)
    
    # Retourner JSON
    print(json.dumps(results, ensure_ascii=False, indent=2))

if __name__ == '__main__':
    main()
