#!/usr/bin/env python3
# -*- coding: utf-8 -*-
"""
============================================
KIMRAH - Générateur de Vecteurs de Produits
============================================
Ce script génère les vecteurs d'embedding pour
tous les produits existants dans la base de données.

Usage:
    python generate_product_vectors.py
    
Options:
    --limit N : Traiter seulement N produits
    --offset N : Commencer à partir du Nième produit
    --force : Régénérer même si les vecteurs existent
============================================
"""

import mysql.connector
import json
import sys
import argparse
from datetime import datetime
from sentence_transformers import SentenceTransformer
import numpy as np

# Configuration
DB = {
    "host": "localhost",
    "user": "root",
    "password": "",
    "database": "kimrah"
}

MODEL_NAME = "all-MiniLM-L6-v2"
MODEL_VERSION = "MiniLM_v1"
BATCH_SIZE = 50

class VectorGenerator:
    def __init__(self):
        print("🚀 Kimrah - Générateur de Vecteurs")
        print("=" * 50)
        
        # Connexion DB
        print("📊 Connexion à la base de données...")
        self.conn = mysql.connector.connect(**DB)
        self.cursor = self.conn.cursor(dictionary=True)
        
        # Chargement du modèle
        print(f"🤖 Chargement du modèle {MODEL_NAME}...")
        print("⚠️  Première exécution : téléchargement du modèle (~80MB)")
        self.model = SentenceTransformer(MODEL_NAME)
        print("✅ Modèle chargé avec succès")
        print("=" * 50)
    
    def get_total_products(self):
        """Compte le nombre total de produits"""
        self.cursor.execute("SELECT COUNT(*) as total FROM tbl_product")
        return self.cursor.fetchone()['total']
    
    def get_products(self, limit=None, offset=0):
        """Récupère les produits à traiter"""
        query = """
            SELECT 
                p.p_id,
                p.p_name,
                p.p_description,
                p.p_short_description,
                p.p_feature,
                ec.ecat_name,
                mc.mcat_name,
                tc.tcat_name
            FROM tbl_product p
            LEFT JOIN tbl_end_category ec ON ec.ecat_id = p.ecat_id
            LEFT JOIN tbl_mid_category mc ON mc.mcat_id = p.mcat_id
            LEFT JOIN tbl_top_category tc ON tc.tcat_id = p.tcat_id
        """
        
        if limit:
            query += f" LIMIT {limit} OFFSET {offset}"
        
        self.cursor.execute(query)
        return self.cursor.fetchall()
    
    def create_text_embedding(self, product):
        """Crée le texte d'embedding à partir des infos produit"""
        parts = []
        
        if product['p_name']:
            parts.append(product['p_name'])
        
        if product['p_short_description']:
            parts.append(product['p_short_description'])
        
        if product['p_description']:
            # Limiter la description pour ne pas surcharger
            desc = product['p_description'][:500]
            parts.append(desc)
        
        if product['p_feature']:
            parts.append(product['p_feature'])
        
        # Ajouter les catégories
        if product['ecat_name']:
            parts.append(f"Catégorie: {product['ecat_name']}")
        if product['mcat_name']:
            parts.append(f"Sous-catégorie: {product['mcat_name']}")
        if product['tcat_name']:
            parts.append(f"Type: {product['tcat_name']}")
        
        return " ".join(parts)
    
    def generate_vector(self, text):
        """Génère le vecteur d'embedding"""
        vector = self.model.encode(text)
        return vector.tolist()
    
    def save_vector(self, product_id, vector, quality=1.0):
        """Sauvegarde le vecteur dans la base de données"""
        vector_json = json.dumps(vector)
        
        query = """
            INSERT INTO tbl_product_vectors 
            (product_id, feature_vector, model_version, vector_quality)
            VALUES (%s, %s, %s, %s)
            ON DUPLICATE KEY UPDATE
                feature_vector = VALUES(feature_vector),
                model_version = VALUES(model_version),
                vector_quality = VALUES(vector_quality),
                updated_at = CURRENT_TIMESTAMP
        """
        
        self.cursor.execute(query, (product_id, vector_json, MODEL_VERSION, quality))
    
    def extract_attributes(self, product):
        """Extrait les attributs du produit pour tbl_product_attributes"""
        attributes = []
        
        # Nom du produit (mots-clés)
        if product['p_name']:
            words = product['p_name'].split()
            for word in words:
                if len(word) > 3:  # Ignorer les mots courts
                    attributes.append({
                        'name': 'keyword',
                        'value': word,
                        'confidence': 0.9
                    })
        
        # Catégories
        if product['ecat_name']:
            attributes.append({
                'name': 'category',
                'value': product['ecat_name'],
                'confidence': 1.0
            })
        
        if product['mcat_name']:
            attributes.append({
                'name': 'sub_category',
                'value': product['mcat_name'],
                'confidence': 1.0
            })
        
        if product['tcat_name']:
            attributes.append({
                'name': 'top_category',
                'value': product['tcat_name'],
                'confidence': 1.0
            })
        
        return attributes
    
    def save_attributes(self, product_id, attributes):
        """Sauvegarde les attributs du produit"""
        query = """
            INSERT INTO tbl_product_attributes 
            (product_id, attr_name, attr_value, confidence, source)
            VALUES (%s, %s, %s, %s, 'extracted')
            ON DUPLICATE KEY UPDATE
                confidence = VALUES(confidence)
        """
        
        for attr in attributes:
            self.cursor.execute(query, (
                product_id,
                attr['name'],
                attr['value'],
                attr['confidence']
            ))
    
    def process_batch(self, products, force=False):
        """Traite un batch de produits"""
        success = 0
        errors = 0
        
        for product in products:
            try:
                # Créer le texte d'embedding
                text = self.create_text_embedding(product)
                
                if not text.strip():
                    print(f"⚠️  Produit {product['p_id']}: Pas de texte à analyser")
                    continue
                
                # Générer le vecteur
                vector = self.generate_vector(text)
                
                # Calculer la qualité (basé sur la longueur du texte)
                quality = min(len(text) / 1000, 1.0)
                
                # Sauvegarder le vecteur
                self.save_vector(product['p_id'], vector, quality)
                
                # Extraire et sauvegarder les attributs
                attributes = self.extract_attributes(product)
                self.save_attributes(product['p_id'], attributes)
                
                success += 1
                
                # Afficher la progression
                if success % 10 == 0:
                    print(f"✅ {success} produits traités...", end='\r')
                
            except Exception as e:
                errors += 1
                print(f"❌ Erreur produit {product['p_id']}: {str(e)}")
        
        return success, errors
    
    def run(self, limit=None, offset=0, force=False):
        """Exécute le générateur"""
        start_time = datetime.now()
        
        # Statistiques
        total = self.get_total_products()
        print(f"📦 Total produits dans la base: {total}")
        
        if limit:
            print(f"🎯 Traitement de {limit} produits (offset: {offset})")
        else:
            print(f"🎯 Traitement de tous les produits")
        
        print()
        
        # Récupérer les produits
        products = self.get_products(limit, offset)
        print(f"📋 {len(products)} produits à traiter")
        print()
        
        # Traiter par batch
        total_success = 0
        total_errors = 0
        
        for i in range(0, len(products), BATCH_SIZE):
            batch = products[i:i + BATCH_SIZE]
            batch_num = (i // BATCH_SIZE) + 1
            total_batches = (len(products) + BATCH_SIZE - 1) // BATCH_SIZE
            
            print(f"🔄 Batch {batch_num}/{total_batches} ({len(batch)} produits)")
            
            success, errors = self.process_batch(batch, force)
            total_success += success
            total_errors += errors
            
            # Commit après chaque batch
            self.conn.commit()
            print(f"✅ Batch {batch_num} terminé: {success} succès, {errors} erreurs")
            print()
        
        # Statistiques finales
        end_time = datetime.now()
        duration = (end_time - start_time).total_seconds()
        
        print("=" * 50)
        print("📊 STATISTIQUES FINALES")
        print("=" * 50)
        print(f"✅ Produits traités: {total_success}")
        print(f"❌ Erreurs: {total_errors}")
        print(f"⏱️  Durée totale: {duration:.2f} secondes")
        print(f"⚡ Vitesse: {total_success/duration:.2f} produits/seconde")
        print("=" * 50)
        
        self.close()
    
    def close(self):
        """Ferme les connexions"""
        self.cursor.close()
        self.conn.close()
        print("👋 Terminé!")

def main():
    parser = argparse.ArgumentParser(
        description="Génère les vecteurs d'embedding pour les produits"
    )
    parser.add_argument(
        '--limit',
        type=int,
        help='Nombre de produits à traiter'
    )
    parser.add_argument(
        '--offset',
        type=int,
        default=0,
        help='Commencer à partir du Nième produit'
    )
    parser.add_argument(
        '--force',
        action='store_true',
        help='Régénérer même si les vecteurs existent déjà'
    )
    
    args = parser.parse_args()
    
    try:
        generator = VectorGenerator()
        generator.run(
            limit=args.limit,
            offset=args.offset,
            force=args.force
        )
    except KeyboardInterrupt:
        print("\n⚠️  Interruption par l'utilisateur")
        sys.exit(1)
    except Exception as e:
        print(f"❌ Erreur fatale: {str(e)}")
        sys.exit(1)

if __name__ == "__main__":
    main()
