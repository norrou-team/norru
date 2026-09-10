"""
NOURU AI Services - Configuration centrale.

Lit les variables d'environnement (fichier .env) avec valeurs par défaut
adaptées à l'installation XAMPP locale du projet KIMRAH/NOURU.
"""
from __future__ import annotations

import os
from pathlib import Path
from dotenv import load_dotenv

# Charge le .env du dossier ai_services si présent
BASE_DIR = Path(__file__).resolve().parent
load_dotenv(BASE_DIR / ".env", override=False)

# --- Base de données MySQL (XAMPP local par défaut) ---
DB_HOST = os.getenv("NOURU_DB_HOST", "127.0.0.1")
DB_PORT = int(os.getenv("NOURU_DB_PORT", "3306"))
DB_NAME = os.getenv("NOURU_DB_NAME", "kimrah")
DB_USER = os.getenv("NOURU_DB_USER", "root")
DB_PASS = os.getenv("NOURU_DB_PASS", "")
DB_CHARSET = "utf8mb4"

# --- Modèles IA ---
# clip-ViT-B-32 : 512 dims, multilingue-compatible (rapide, équilibré)
# Autres options : "clip-ViT-L-14" (768d, plus lent),
#                  "sentence-transformers/clip-ViT-B-32-multilingual-v1"
MODEL_NAME = os.getenv("NOURU_AI_MODEL", "clip-ViT-B-32")
EMBEDDING_DIM = int(os.getenv("NOURU_AI_DIM", "512"))
DEVICE = os.getenv("NOURU_AI_DEVICE", "cpu")   # "cuda" si GPU dispo

# --- Chemins médias ---
# Les images uploadées sont stockées sous KIMRAH/uploads/...
# On résout le chemin absolu depuis ai_services/ → KIMRAH/uploads/
KIMRAH_ROOT = BASE_DIR.parent.parent.parent  # nouru_/app/ai_services -> nouru_/app -> nouru_ -> KIMRAH
UPLOADS_ROOT = Path(os.getenv("NOURU_UPLOADS_ROOT", str(KIMRAH_ROOT / "uploads")))

# Base URL publique pour résoudre des URLs relatives type /uploads/xxx.jpg
PUBLIC_BASE_URL = os.getenv("NOURU_PUBLIC_BASE_URL", "http://127.0.0.1")

# --- Pipeline / Worker ---
WORKER_POLL_INTERVAL = float(os.getenv("NOURU_WORKER_POLL", "2.0"))  # secondes
WORKER_BATCH_SIZE    = int(os.getenv("NOURU_WORKER_BATCH", "1"))
MAX_RETRIES          = int(os.getenv("NOURU_WORKER_MAX_RETRIES", "3"))

# --- API HTTP ---
API_HOST = os.getenv("NOURU_API_HOST", "127.0.0.1")
API_PORT = int(os.getenv("NOURU_API_PORT", "8088"))
API_TOKEN = os.getenv("NOURU_API_TOKEN", "")   # vide = pas d'auth (dev)

# --- Logs ---
LOG_DIR = BASE_DIR / "logs"
LOG_DIR.mkdir(exist_ok=True)
LOG_LEVEL = os.getenv("NOURU_LOG_LEVEL", "INFO")

# Cache modèles HF
HF_CACHE = BASE_DIR / ".cache"
os.environ.setdefault("HF_HOME", str(HF_CACHE))
os.environ.setdefault("TRANSFORMERS_CACHE", str(HF_CACHE))
HF_CACHE.mkdir(exist_ok=True)
