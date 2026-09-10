"""
NOURU AI Services - Extraction de métadonnées intelligentes.

- Couleur dominante via KMeans (scikit-learn) sur l'image
- Type de produit / style / genre via dictionnaires multilingues (FR/EN)
- Tags auto via tokens significatifs
- Marque détectée via liste curée
"""
from __future__ import annotations

import io
import re
from collections import Counter
from pathlib import Path
from typing import Any, Optional
from urllib.parse import urlparse

import numpy as np
import requests
from PIL import Image
from sklearn.cluster import KMeans

from . import config

# ----------------------------------------------------------------------
# Couleurs nommées (référentiel FR/EN), code RGB approximatif.
# ----------------------------------------------------------------------
NAMED_COLORS: dict[str, tuple[int, int, int]] = {
    "noir":    (10, 10, 10),
    "blanc":   (245, 245, 245),
    "gris":    (128, 128, 128),
    "rouge":   (200, 30, 30),
    "rose":    (235, 120, 170),
    "orange":  (245, 130, 30),
    "jaune":   (245, 220, 60),
    "vert":    (60, 170, 80),
    "bleu":    (40, 90, 200),
    "violet":  (130, 60, 180),
    "marron":  (110, 70, 40),
    "beige":   (220, 200, 170),
    "doré":    (212, 175, 55),
    "argenté": (192, 192, 192),
}

# ----------------------------------------------------------------------
# Types de produits — mots-clés -> type canonique
# ----------------------------------------------------------------------
PRODUCT_TYPES: dict[str, list[str]] = {
    "chaussure":   ["chaussure", "sneaker", "basket", "botte", "sandale", "mocassin", "shoe", "boot"],
    "vêtement":    ["robe", "chemise", "tshirt", "t-shirt", "pantalon", "jean", "veste",
                    "pull", "sweat", "manteau", "jupe", "short", "blazer", "costume",
                    "dress", "shirt", "trouser", "jacket", "coat", "skirt"],
    "sac":         ["sac", "sacoche", "bag", "handbag", "backpack", "cartable"],
    "montre":      ["montre", "watch", "smartwatch"],
    "lunettes":    ["lunette", "lunettes", "glasses", "sunglasses"],
    "bijou":       ["bijou", "bague", "collier", "bracelet", "boucle", "necklace", "ring", "earring"],
    "électronique": ["téléphone", "telephone", "smartphone", "tablette", "tablet",
                    "ordinateur", "laptop", "pc", "écouteur", "casque", "headphone",
                    "tv", "télévision", "console"],
    "cosmétique":  ["parfum", "crème", "rouge à lèvres", "maquillage", "shampoing", "soin"],
    "alimentation": ["riz", "huile", "farine", "biscuit", "boisson", "café", "thé"],
    "maison":      ["meuble", "lit", "table", "chaise", "canapé", "rideau", "tapis", "lampe"],
    "jouet":       ["jouet", "poupée", "lego", "puzzle", "toy"],
    "sport":       ["ballon", "raquette", "haltère", "vélo", "trottinette"],
}

STYLES: dict[str, list[str]] = {
    "sport":    ["sport", "running", "fitness", "training", "gym"],
    "luxe":     ["luxe", "luxury", "premium", "haut de gamme", "exclusive"],
    "casual":   ["casual", "décontracté", "decontracte", "everyday"],
    "business": ["business", "formel", "costume", "office", "bureau"],
    "vintage":  ["vintage", "rétro", "retro"],
    "streetwear": ["streetwear", "urban", "street", "hip-hop"],
    "élégant":  ["élégant", "elegant", "chic", "raffiné"],
    "bohème":   ["bohème", "boho", "ethnique"],
}

GENDERS: dict[str, list[str]] = {
    "femme":   ["femme", "women", "woman", "lady", "ladies", "girl", "fille"],
    "homme":   ["homme", "men", "man", "garçon", "boy"],
    "enfant":  ["enfant", "kid", "kids", "child", "bébé", "baby", "junior"],
    "unisexe": ["unisexe", "unisex", "mixte"],
}

BRANDS = {
    "samsung", "apple", "iphone", "nike", "adidas", "puma", "reebok",
    "zara", "h&m", "gucci", "prada", "louis vuitton", "chanel", "dior",
    "hp", "dell", "lenovo", "asus", "sony", "lg", "xiaomi", "huawei",
    "oppo", "tecno", "infinix", "itel", "rolex", "casio", "ray-ban",
}

STOPWORDS = {
    "le", "la", "les", "un", "une", "des", "de", "du", "et", "ou", "à",
    "the", "and", "or", "of", "for", "with", "in", "on", "at", "by",
    "this", "that", "very", "pour", "avec", "dans", "sur", "très",
}


# ----------------------------------------------------------------------
def analyze_product(text: str, image_source: Optional[str]) -> dict[str, Any]:
    """Pipeline complet d'extraction métadonnées."""
    text_norm = (text or "").lower()
    out: dict[str, Any] = {
        "dominant_color": None,
        "dominant_color_hex": None,
        "palette": None,
        "product_type": _match_first(text_norm, PRODUCT_TYPES),
        "style":        _match_first(text_norm, STYLES),
        "gender_target": _match_first(text_norm, GENDERS) or "inconnu",
        "brand_detected": _match_brand(text_norm),
        "auto_tags": _extract_tags(text_norm),
        "language_detected": _detect_language(text_norm),
        "nsfw_flag": False,
    }
    # Couleur via image si dispo, sinon via texte
    color_info = _color_from_image(image_source) if image_source else None
    if color_info:
        out.update(color_info)
    else:
        col = _match_first(text_norm, {k: [k] for k in NAMED_COLORS})
        if col:
            out["dominant_color"] = col
            out["dominant_color_hex"] = _rgb_to_hex(NAMED_COLORS[col])

    out["quality_score"] = _quality_score(out, text_norm)
    return out


# ----------------------------------------------------------------------
def _match_first(text: str, mapping: dict[str, list[str]]) -> Optional[str]:
    for canonical, keywords in mapping.items():
        for kw in keywords:
            if re.search(rf"\b{re.escape(kw)}\b", text):
                return canonical
    return None


def _match_brand(text: str) -> Optional[str]:
    for b in BRANDS:
        if re.search(rf"\b{re.escape(b)}\b", text):
            return b
    return None


def _extract_tags(text: str, top_k: int = 10) -> list[str]:
    tokens = re.findall(r"[a-zàâçéèêëîïôûùüÿñæœ0-9\-]{3,}", text)
    filtered = [t for t in tokens if t not in STOPWORDS]
    counts = Counter(filtered)
    return [w for w, _ in counts.most_common(top_k)]


def _detect_language(text: str) -> str:
    if not text:
        return "und"
    fr_markers = sum(1 for w in ("le", "la", "les", "et", "avec", "pour", "très")
                     if re.search(rf"\b{w}\b", text))
    en_markers = sum(1 for w in ("the", "and", "with", "for", "very")
                     if re.search(rf"\b{w}\b", text))
    if fr_markers > en_markers:
        return "fr"
    if en_markers > fr_markers:
        return "en"
    return "und"


def _quality_score(meta: dict, text: str) -> int:
    score = 0
    if meta.get("dominant_color"):  score += 20
    if meta.get("product_type"):    score += 25
    if meta.get("style"):           score += 15
    if meta.get("gender_target") and meta["gender_target"] != "inconnu": score += 10
    if meta.get("brand_detected"): score += 10
    if len(text) >= 80:            score += 10
    if len(meta.get("auto_tags") or []) >= 5: score += 10
    return min(100, score)


# ----------------------------------------------------------------------
def _color_from_image(source: str, k: int = 5) -> Optional[dict[str, Any]]:
    img = _load_pil(source)
    if img is None:
        return None
    img.thumbnail((150, 150))
    arr = np.array(img).reshape(-1, 3)
    if arr.shape[0] == 0:
        return None
    try:
        km = KMeans(n_clusters=k, n_init=4, random_state=42).fit(arr)
    except Exception:
        return None
    counts = Counter(km.labels_)
    centers = km.cluster_centers_
    ordered = sorted(counts.items(), key=lambda x: -x[1])
    palette_hex = [_rgb_to_hex(tuple(int(c) for c in centers[i])) for i, _ in ordered[:3]]
    dominant_rgb = tuple(int(c) for c in centers[ordered[0][0]])
    return {
        "dominant_color":     _nearest_named_color(dominant_rgb),
        "dominant_color_hex": _rgb_to_hex(dominant_rgb),
        "palette": "|".join(palette_hex),
    }


def _nearest_named_color(rgb: tuple[int, int, int]) -> str:
    best, bestd = "inconnu", float("inf")
    for name, ref in NAMED_COLORS.items():
        d = sum((a - b) ** 2 for a, b in zip(rgb, ref))
        if d < bestd:
            best, bestd = name, d
    return best


def _rgb_to_hex(rgb: tuple[int, int, int]) -> str:
    return "#{:02X}{:02X}{:02X}".format(*rgb)


def _load_pil(source: str) -> Optional[Image.Image]:
    try:
        s = str(source).strip()
        if s.startswith("http://") or s.startswith("https://"):
            r = requests.get(s, timeout=15)
            r.raise_for_status()
            img = Image.open(io.BytesIO(r.content))
        else:
            from .embeddings import _resolve_local_path
            p = _resolve_local_path(s)
            if not p or not p.exists():
                return None
            img = Image.open(p)
        return img.convert("RGB")
    except Exception:
        return None
