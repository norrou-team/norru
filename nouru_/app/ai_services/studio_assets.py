from __future__ import annotations

import argparse
import base64
import json
import math
import time
from pathlib import Path

from PIL import Image, ImageChops, ImageDraw, ImageEnhance, ImageFilter, ImageOps, ImageStat


def public_join(public_base: str, filename: str) -> str:
    return public_base.rstrip("/") + "/" + filename


def safe_text(value: str, fallback: str = "NOURU") -> str:
    value = (value or "").strip() or fallback
    return value.encode("latin-1", "ignore").decode("latin-1")[:60] or fallback


def fit_on_canvas(src: Image.Image, size: tuple[int, int], bg: tuple[int, int, int]) -> Image.Image:
    canvas = Image.new("RGB", size, bg)
    image = src.convert("RGBA")
    image.thumbnail((size[0] - 120, size[1] - 120), Image.Resampling.LANCZOS)
    x = (size[0] - image.width) // 2
    y = (size[1] - image.height) // 2
    canvas.paste(image, (x, y), image)
    return canvas


def simple_transparent(src: Image.Image, max_size: int = 1200) -> Image.Image:
    image = src.convert("RGBA")
    image.thumbnail((max_size, max_size), Image.Resampling.LANCZOS)
    pixels = image.load()
    corners = [
        pixels[0, 0],
        pixels[image.width - 1, 0],
        pixels[0, image.height - 1],
        pixels[image.width - 1, image.height - 1],
    ]
    bg = tuple(round(sum(c[i] for c in corners) / 4) for i in range(3))
    out = Image.new("RGBA", image.size, (0, 0, 0, 0))
    out_pixels = out.load()
    for y in range(image.height):
        for x in range(image.width):
            r, g, b, a = pixels[x, y]
            dist = abs(r - bg[0]) + abs(g - bg[1]) + abs(b - bg[2])
            alpha = 30 if dist < 74 else 145 if dist < 108 else a
            out_pixels[x, y] = (r, g, b, alpha)
    return out


def gradient(size: tuple[int, int], top: tuple[int, int, int], bottom: tuple[int, int, int]) -> Image.Image:
    w, h = size
    canvas = Image.new("RGB", size)
    draw = ImageDraw.Draw(canvas)
    for y in range(h):
        ratio = y / max(1, h - 1)
        color = tuple(round(top[i] + (bottom[i] - top[i]) * ratio) for i in range(3))
        draw.line([(0, y), (w, y)], fill=color)
    return canvas


def brightness(src: Image.Image) -> float:
    image = src.convert("L").resize((32, 32), Image.Resampling.BILINEAR)
    hist = image.histogram()
    total = sum(hist) or 1
    return sum(i * count for i, count in enumerate(hist)) / total


def _clamp(value: float, low: float = 0.0, high: float = 100.0) -> float:
    return max(low, min(high, value))


def analyse_image(src: Image.Image, file_size: int, product_name: str) -> dict:
    rgb = src.convert("RGB")
    width, height = rgb.size
    sample = rgb.copy()
    sample.thumbnail((512, 512), Image.Resampling.LANCZOS)
    gray = sample.convert("L")
    stat = ImageStat.Stat(gray)
    light = float(stat.mean[0])
    contrast = float(stat.stddev[0])

    edges = gray.filter(ImageFilter.FIND_EDGES)
    edge_stat = ImageStat.Stat(edges)
    sharpness_raw = float(edge_stat.stddev[0])
    sharpness_score = _clamp((sharpness_raw - 4.0) * 5.2)

    median = gray.filter(ImageFilter.MedianFilter(size=3))
    diff = ImageStat.Stat(ImageChops.difference(gray, median))
    noise_raw = float(diff.mean[0])
    noise_score = _clamp(100.0 - max(0.0, noise_raw - 2.0) * 7.0)

    border = []
    px = sample.load()
    sw, sh = sample.size
    step_x = max(1, sw // 80)
    step_y = max(1, sh // 80)
    for x in range(0, sw, step_x):
        border.extend([px[x, 0], px[x, sh - 1]])
    for y in range(0, sh, step_y):
        border.extend([px[0, y], px[sw - 1, y]])
    white_border_ratio = sum(1 for r, g, b in border if r >= 238 and g >= 238 and b >= 238 and max(r, g, b) - min(r, g, b) <= 18) / max(1, len(border))
    border_mean = tuple(sum(pixel[i] for pixel in border) / max(1, len(border)) for i in range(3))

    fg_points = []
    occupancy_sample = sample.resize((128, 128), Image.Resampling.BILINEAR)
    for y in range(128):
        for x in range(128):
            r, g, b = occupancy_sample.getpixel((x, y))
            distance = abs(r - border_mean[0]) + abs(g - border_mean[1]) + abs(b - border_mean[2])
            if distance > 72:
                fg_points.append((x, y))
    if fg_points:
        xs = [p[0] for p in fg_points]
        ys = [p[1] for p in fg_points]
        box_area = (max(xs) - min(xs) + 1) * (max(ys) - min(ys) + 1)
        occupancy = box_area / (128 * 128)
        touches_edge = min(xs) <= 1 or min(ys) <= 1 or max(xs) >= 126 or max(ys) >= 126
    else:
        occupancy = 0.0
        touches_edge = False

    megapixels = width * height / 1_000_000
    resolution_score = _clamp(megapixels / 2.0 * 100.0)
    lighting_score = _clamp(100.0 - abs(light - 148.0) * 0.72)
    contrast_score = _clamp(contrast / 58.0 * 100.0)
    background_score = _clamp(white_border_ratio * 100.0)
    visibility_score = 100.0 if 0.55 <= occupancy <= 0.92 else _clamp(100.0 - abs(occupancy - 0.75) * 150.0)
    compression_ratio = file_size / max(1, width * height)
    compression_score = 95.0 if 0.08 <= compression_ratio <= 2.2 else 70.0 if compression_ratio > 0.035 else 48.0
    professionalism = _clamp(background_score * 0.45 + visibility_score * 0.35 + lighting_score * 0.20)

    score = round(
        resolution_score * 0.15
        + sharpness_score * 0.18
        + lighting_score * 0.14
        + contrast_score * 0.09
        + noise_score * 0.08
        + background_score * 0.16
        + visibility_score * 0.12
        + compression_score * 0.08
    )
    reasons: list[str] = []
    recommendations: list[str] = []
    if width < 600 or height < 600:
        reasons.append("Resolution insuffisante pour une photo principale professionnelle.")
    if sharpness_score < 35:
        reasons.append("Image trop floue.")
    elif sharpness_score < 62:
        recommendations.append("Ameliorez la nettete ou reprenez la photo sans bouger.")
    if light < 55 or light > 238:
        reasons.append("Exposition extreme: produit difficile a distinguer.")
    elif lighting_score < 65:
        recommendations.append("Corrigez l'eclairage pour mieux reveler le produit.")
    if white_border_ratio < 0.72:
        recommendations.append("Supprimer automatiquement l'arriere-plan et creer un fond blanc.")
    if occupancy < 0.60:
        recommendations.append("Le produit est trop petit ou trop eloigne.")
    elif occupancy > 0.95 or touches_edge:
        recommendations.append("Le produit semble coupe ou trop proche des bords.")
    if noise_score < 58:
        recommendations.append("Reduisez le bruit numerique avec un meilleur eclairage.")

    if reasons or score < 45:
        decision = "rejected"
        decision_label = "Refusee"
    elif score < 85 or recommendations:
        decision = "accepted_with_recommendations"
        decision_label = "Acceptee avec recommandations"
    else:
        decision = "accepted"
        decision_label = "Acceptee"

    badges = []
    if score >= 90:
        badges.extend(["Qualite Premium", "Photo HD", "Verifiee par NOURU"])
    elif resolution_score >= 82:
        badges.append("Photo HD")

    slug = "-".join("".join(c.lower() if c.isalnum() else " " for c in product_name).split()) or "produit-nouru"
    hash_image = gray.resize((9, 8), Image.Resampling.LANCZOS)
    hash_bits = []
    for y in range(8):
        for x in range(8):
            hash_bits.append(1 if hash_image.getpixel((x, y)) > hash_image.getpixel((x + 1, y)) else 0)
    fingerprint = f"{int(''.join(str(bit) for bit in hash_bits), 2):016x}"
    return {
        "score": score,
        "decision": decision,
        "decision_label": decision_label,
        "reasons": reasons,
        "recommendations": recommendations,
        "badges": badges,
        "fingerprint": fingerprint,
        "detected_angle": "undetermined",
        "checks": {
            "sharpness": {"score": round(sharpness_score), "label": "Excellente" if sharpness_score >= 82 else "Correcte" if sharpness_score >= 55 else "Faible"},
            "resolution": {"score": round(resolution_score), "label": f"{width}x{height}"},
            "lighting": {"score": round(lighting_score), "label": "Conforme" if lighting_score >= 70 else "A corriger"},
            "contrast": {"score": round(contrast_score), "label": "Conforme" if contrast_score >= 55 else "Faible"},
            "noise": {"score": round(noise_score), "label": "Faible" if noise_score >= 75 else "Visible"},
            "background": {"score": round(background_score), "label": "Blanc conforme" if white_border_ratio >= 0.82 else "A remplacer"},
            "visibility": {"score": round(visibility_score), "label": f"Produit estime a {round(occupancy * 100)}%"},
            "compression": {"score": round(compression_score), "label": "Conforme" if compression_score >= 80 else "A surveiller"},
            "professionalism": {"score": round(professionalism), "label": "Premium" if professionalism >= 85 else "Correct" if professionalism >= 60 else "A ameliorer"},
        },
        "policy": {
            "text_detection": "pending_model_review",
            "prohibited_content": "pending_model_review",
            "multiple_products": "pending_model_review",
            "manual_review_required": decision == "rejected",
        },
        "seo": {
            "filename": f"{slug}-nouru.jpg",
            "alt": f"{product_name} - photo produit NOURU",
            "short_description": f"Photo optimisee de {product_name} disponible sur NOURU.",
            "keywords": [product_name, "NOURU", "marketplace", "achat en ligne", "RDC"],
        },
    }


def quality_score(width: int, height: int, file_size: int, light: float) -> tuple[int, list[str]]:
    resolution = min(30, round((width * height) / (1200 * 1200) * 30))
    aspect = 18 if abs(width / max(1, height) - 1) < 0.28 else 10
    light_score = 22 if 86 <= light <= 210 else 14 if 60 <= light <= 230 else 7
    weight = 14 if file_size <= 1_600_000 else 9 if file_size <= 4_000_000 else 5
    score = max(20, min(100, resolution + aspect + light_score + weight + 18))
    tips: list[str] = []
    if resolution < 20:
        tips.append("Ajoutez une photo plus nette ou plus grande pour augmenter le score.")
    if aspect < 18:
        tips.append("Cadrez le produit au centre dans un format plus proche du carre.")
    if light_score < 18:
        tips.append("Ameliorez la lumiere pour rendre le produit plus premium.")
    tips.append("Photo optimisee automatiquement par le Studio IA NOURU.")
    return score, tips


def save_assets(source: Path, out_dir: Path, public_base: str, product_name: str, boutique_name: str) -> dict:
    out_dir.mkdir(parents=True, exist_ok=True)
    src = ImageOps.exif_transpose(Image.open(source))
    width, height = src.size
    light = brightness(src)
    report = analyse_image(src, source.stat().st_size, product_name)
    score = int(report["score"])
    suggestions = list(report["recommendations"])
    suggestions.append("Photo optimisee automatiquement par le Studio IA NOURU.")
    ts = int(time.time())

    optimized = ImageOps.autocontrast(src.convert("RGB"), cutoff=1)
    optimized = ImageEnhance.Color(optimized).enhance(1.03)
    optimized = ImageEnhance.Sharpness(optimized).enhance(1.15)

    variants: dict[str, dict[str, str]] = {}

    catalogue_file = f"catalogue_{ts}.jpg"
    fit_on_canvas(optimized, (1200, 1200), (255, 255, 255)).save(out_dir / catalogue_file, "JPEG", quality=88, optimize=True)
    variants["catalogue"] = {"label": "Version catalogue", "url": public_join(public_base, catalogue_file), "format": "1200x1200 JPG"}

    white_file = f"fond_blanc_{ts}.jpg"
    fit_on_canvas(optimized, (1200, 1200), (250, 250, 250)).save(out_dir / white_file, "JPEG", quality=90, optimize=True)
    variants["white"] = {"label": "Fond blanc professionnel", "url": public_join(public_base, white_file), "format": "1200x1200 JPG"}

    transparent_file = f"fond_transparent_{ts}.png"
    simple_transparent(src).save(out_dir / transparent_file, "PNG", optimize=True)
    variants["transparent"] = {"label": "Fond transparent", "url": public_join(public_base, transparent_file), "format": "PNG transparent"}

    thumbnail_file = f"miniature_{ts}.jpg"
    fit_on_canvas(optimized, (480, 480), (255, 255, 255)).save(out_dir / thumbnail_file, "JPEG", quality=86, optimize=True)
    variants["thumbnail"] = {"label": "Miniature optimisee", "url": public_join(public_base, thumbnail_file), "format": "480x480 JPG"}

    product_label = safe_text(product_name, "Produit NOURU")
    boutique_label = safe_text(boutique_name, "Boutique NOURU")

    social = gradient((1080, 1080), (23, 17, 43), (236, 72, 153))
    social_product = fit_on_canvas(src, (860, 780), (255, 255, 255))
    social.paste(social_product, (90, 120))
    draw = ImageDraw.Draw(social)
    draw.text((64, 56), "NOURU SHOP", fill=(255, 255, 255))
    draw.text((64, 980), product_label, fill=(255, 255, 255))
    social_file = f"reseaux_sociaux_{ts}.jpg"
    social.save(out_dir / social_file, "JPEG", quality=88, optimize=True)
    variants["social"] = {"label": "Version reseaux sociaux", "url": public_join(public_base, social_file), "format": "1080x1080 JPG"}

    banner = gradient((1200, 628), (15, 23, 42), (124, 58, 237))
    banner_product = fit_on_canvas(src, (520, 520), (255, 255, 255))
    banner.paste(banner_product, (60, 54))
    draw = ImageDraw.Draw(banner)
    draw.text((650, 170), "PROMOTION NOURU", fill=(250, 204, 21))
    draw.text((650, 230), product_label, fill=(255, 255, 255))
    draw.text((650, 292), boutique_label, fill=(226, 232, 240))
    banner_file = f"banniere_promo_{ts}.jpg"
    banner.save(out_dir / banner_file, "JPEG", quality=88, optimize=True)
    variants["banner"] = {"label": "Banniere promotionnelle", "url": public_join(public_base, banner_file), "format": "1200x628 JPG"}

    payload = {
        "enabled": True,
        "mode": "python_pillow_fallback",
        "quality": {
            "score": score,
            "width": width,
            "height": height,
            "size": source.stat().st_size,
            "brightness": round(light, 1),
            "background_removed": True,
            "optimized": True,
        },
        "quality_report": report,
        "validation": {
            "decision": report["decision"],
            "label": report["decision_label"],
            "badges": report["badges"],
        },
        "seo": report["seo"],
        "actions": ["compression", "color_optimization", "exposure_correction", "smart_framing", "thumbnail_generated"],
        "suggestions": suggestions,
        "variants": variants,
        "marketing": {
            "headline": f"{product_label} disponible maintenant",
            "caption": f"{product_label} est disponible chez {boutique_label}. Commandez facilement sur NOURU.",
            "hashtags": ["#NOURU", "#ShoppingRDC", "#Marketplace", "#LiveCommerce", "#Promo"],
            "video_script": [
                "0-2s: montrer le produit en gros plan",
                "2-5s: afficher les benefices principaux",
                "5-8s: prix, boutique et appel a l action",
                "8-10s: logo NOURU et message commander maintenant",
            ],
        },
        "jobs": {"poster": "generated", "banner": "generated", "short_video": "queued_for_python_ai_or_ffmpeg"},
    }
    (out_dir / "metadata.json").write_text(json.dumps(payload, ensure_ascii=False, indent=2), encoding="utf-8")
    return payload


def main() -> None:
    parser = argparse.ArgumentParser()
    parser.add_argument("--source", required=True)
    parser.add_argument("--out-dir", required=True)
    parser.add_argument("--public-base", default="")
    parser.add_argument("--public-base-b64", default="")
    parser.add_argument("--product-name", default="Produit NOURU")
    parser.add_argument("--boutique-name", default="Boutique NOURU")
    args = parser.parse_args()
    public_base = args.public_base
    if args.public_base_b64:
        public_base = base64.b64decode(args.public_base_b64.encode("ascii")).decode("utf-8")
    if not public_base:
        raise ValueError("public base is required")
    payload = save_assets(
        Path(args.source),
        Path(args.out_dir),
        public_base,
        args.product_name,
        args.boutique_name,
    )
    print(json.dumps(payload, ensure_ascii=False))


if __name__ == "__main__":
    main()
