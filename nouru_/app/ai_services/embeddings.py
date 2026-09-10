"""
NOURU AI Services - Génération d'embeddings CLIP (texte + image).

Modèle par défaut : `clip-ViT-B-32` via sentence-transformers.
- text → vecteur 512d L2-normalisé
- image → vecteur 512d L2-normalisé
- ré-utilise le modèle en mémoire (singleton)
"""
from __future__ import annotations

import io
from pathlib import Path
from typing import Optional
from urllib.parse import unquote, urlparse

import numpy as np
import requests
from PIL import Image

from . import config

_MODEL = None


def get_model():
    """Charge paresseusement le modèle CLIP (singleton)."""
    global _MODEL
    if _MODEL is None:
        from sentence_transformers import SentenceTransformer
        _MODEL = SentenceTransformer(config.MODEL_NAME, device=config.DEVICE,
                                     cache_folder=str(config.HF_CACHE))
    return _MODEL


def embed_text(text: str) -> list[float]:
    """Embedding texte L2-normalisé."""
    text = (text or "").strip()
    if not text:
        return [0.0] * config.EMBEDDING_DIM
    vec = get_model().encode(text, convert_to_numpy=True, normalize_embeddings=True)
    return vec.astype(np.float32).tolist()


def embed_image(image_source: str | Path) -> Optional[list[float]]:
    """Embedding image L2-normalisé. `image_source` = URL http(s) ou chemin/segment local."""
    img = _load_image(image_source)
    if img is None:
        return None
    vec = get_model().encode(img, convert_to_numpy=True, normalize_embeddings=True)
    return vec.astype(np.float32).tolist()


# ---------------- helpers ----------------

def _load_image(source: str | Path) -> Optional[Image.Image]:
    """Résout `source` en image PIL (URL ou chemin local /uploads/...)."""
    if not source:
        return None
    try:
        s = str(source).strip()
        local_path = _resolve_local_path(s)
        if local_path and local_path.exists():
            img = Image.open(local_path)
        elif s.startswith("http://") or s.startswith("https://"):
            r = requests.get(s, timeout=15)
            r.raise_for_status()
            img = Image.open(io.BytesIO(r.content))
        else:
            return None
        return img.convert("RGB")
    except Exception:
        return None


def _resolve_local_path(src: str) -> Optional[Path]:
    """Resolve current and legacy media paths without depending on an old LAN IP."""
    parsed = urlparse(src)
    raw_path = unquote(parsed.path if parsed.scheme else src).replace("\\", "/")

    direct = Path(raw_path)
    if direct.is_absolute() and direct.exists():
        return direct

    rel = raw_path.lstrip("/")
    project_marker = "00/htdocs/EVANTO/KIMRAH/"
    marker_position = rel.lower().find(project_marker.lower())
    if marker_position >= 0:
        rel = rel[marker_position + len(project_marker):]

    upload_proxy = "nouru_/app/api_php/upload_media.php/"
    if rel.startswith(upload_proxy):
        rel = rel[len(upload_proxy):]

    candidates = [
        config.KIMRAH_ROOT / rel,
        config.UPLOADS_ROOT / rel,
        config.KIMRAH_ROOT / "nouru_" / "app" / "src" / "uploads" / rel,
        config.KIMRAH_ROOT / "boutique" / "admin_fin" / "assets" / "uploads" / rel,
    ]
    if rel.startswith("uploads/"):
        candidates.insert(0, config.KIMRAH_ROOT / rel)

    name = Path(rel).name
    candidates.extend([
        config.KIMRAH_ROOT / "nouru_" / "app" / "src" / "uploads" / name,
        config.KIMRAH_ROOT / "boutique" / "admin_fin" / "assets" / "uploads" / name,
        config.UPLOADS_ROOT / name,
        config.UPLOADS_ROOT / "products" / name,
    ])
    for candidate in candidates:
        if candidate.exists() and candidate.is_file():
            return candidate
    return None
