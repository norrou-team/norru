"""
Miniatures des photos produits pour les grilles de l'app (accueil, recherche, live).

Les originaux peuvent peser plusieurs Mo : une grille de 12 produits en téléchargeait jusqu'à 30 Mo.
Ce script écrit, pour chaque image, une copie réduite (640 px max, qualité 78) dans un dossier `_thumbs`
placé à la racine de chaque dossier d'uploads, avec le même chemin relatif :

    nouru_/app/src/uploads/product_photos/@shop/a.jpg  ->  nouru_/app/src/uploads/_thumbs/product_photos/@shop/a.jpg
    boutique/admin_fin/assets/uploads/b.jpg             ->  boutique/admin_fin/assets/uploads/_thumbs/b.jpg

Les originaux ne sont jamais modifiés. Une miniature déjà à jour est ignorée (relancer le script ne coûte rien).
L'app utilise la miniature et revient à l'original si elle n'existe pas encore (nouvelle photo).

    ai_services\\.venv\\Scripts\\python.exe scripts\\make_thumbnails.py
"""
from __future__ import annotations

import os
import sys
from pathlib import Path

from PIL import Image, ImageOps

ROOT = Path(__file__).resolve().parents[3]  # .../KIMRAH
UPLOAD_DIRS = [
    ROOT / "nouru_" / "app" / "src" / "uploads",
    ROOT / "boutique" / "admin_fin" / "assets" / "uploads",
]
EXTS = {".jpg", ".jpeg", ".png", ".webp"}
MAX_SIDE = 640


def make(src: Path, dst: Path) -> bool:
    if dst.exists() and dst.stat().st_mtime >= src.stat().st_mtime:
        return False
    dst.parent.mkdir(parents=True, exist_ok=True)
    with Image.open(src) as im:
        im = ImageOps.exif_transpose(im)
        im.thumbnail((MAX_SIDE, MAX_SIDE))
        ext = src.suffix.lower()
        if ext in (".jpg", ".jpeg"):
            im.convert("RGB").save(dst, "JPEG", quality=78, optimize=True, progressive=True)
        elif ext == ".png":
            im.save(dst, "PNG", optimize=True)
        else:
            im.save(dst, "WEBP", quality=78)
    return True


def main() -> int:
    made = skipped = failed = 0
    before = after = 0
    for base in UPLOAD_DIRS:
        if not base.is_dir():
            continue
        thumbs = base / "_thumbs"
        for dirpath, dirnames, filenames in os.walk(base):
            if Path(dirpath).resolve().is_relative_to(thumbs.resolve()):
                continue
            dirnames[:] = [d for d in dirnames if d != "_thumbs"]
            for name in filenames:
                src = Path(dirpath) / name
                if src.suffix.lower() not in EXTS:
                    continue
                dst = thumbs / src.relative_to(base)
                try:
                    if make(src, dst):
                        made += 1
                        before += src.stat().st_size
                        after += dst.stat().st_size
                    else:
                        skipped += 1
                except Exception as exc:  # image illisible : l'app garde l'original
                    failed += 1
                    print(f"  ignorée : {src} ({exc})", file=sys.stderr)
    print(f"miniatures créées : {made}, déjà à jour : {skipped}, illisibles : {failed}")
    if made:
        print(f"poids : {before / 1048576:.1f} Mo -> {after / 1048576:.1f} Mo")
    return 0


def make_files(paths: list[str]) -> int:
    """Miniatures de fichiers précis (appelé par le serveur après l'envoi ou la publication d'une photo)."""
    made = 0
    for raw in paths:
        src = Path(raw).resolve()
        if src.suffix.lower() not in EXTS or not src.is_file():
            continue
        for base in UPLOAD_DIRS:
            base = base.resolve()
            if src.is_relative_to(base) and not src.is_relative_to(base / "_thumbs"):
                try:
                    made += int(make(src, base / "_thumbs" / src.relative_to(base)))
                except Exception as exc:
                    print(f"  ignorée : {src} ({exc})", file=sys.stderr)
                break
    return made


if __name__ == "__main__":
    if len(sys.argv) > 2 and sys.argv[1] == "--files":
        print(f"miniatures créées : {make_files(sys.argv[2:])}")
        raise SystemExit(0)
    raise SystemExit(main())
