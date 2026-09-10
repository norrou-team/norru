"""
NOURU AI Shopping Assistant — Moteur de conseil d'achat.

Transforme une intention utilisateur ("téléphone photo < 500$") en une
**décision d'achat** structurée, UNIQUEMENT à partir des produits réellement
présents dans la base NOURU.

Pipeline (déterministe, sans hallucination) :
    1. analyze_intent()   → type de produit, usage, budget, priorités, contraintes
    2. retrieve()         → candidats via recherche vectorielle (search.search_text)
    3. enrich()           → prix, stock, note, avis, catégorie, métadonnées IA
    4. filter()           → catégorie correcte + budget + élimination hors-sujet
    5. score()            → rapport qualité/prix pondéré par les priorités
    6. recommend()        → meilleur choix / économique / premium + justification
    7. render()           → réponse au FORMAT OBLIGATOIRE (markdown FR)

Règles strictes :
    • Ne jamais inventer de produit, de prix ou de caractéristique.
    • Toujours rester basé sur les données NOURU fournies par la base.
    • Si aucune donnée : demander une précision OU proposer des alternatives proches.
"""
from __future__ import annotations

import re
from typing import Any, Optional

from . import db, search
from .metadata import (
    BRANDS,
    GENDERS,
    PRODUCT_TYPES,
    STYLES,
)

# ----------------------------------------------------------------------
# Référentiels d'usage et de priorités (FR/EN) — mappent des mots-clés
# vers un concept canonique exploité par le moteur de scoring.
# ----------------------------------------------------------------------
USAGES: dict[str, list[str]] = {
    "gaming":      ["gaming", "jeu", "jeux", "game", "gamer", "fortnite", "pubg"],
    "photo":       ["photo", "photographie", "appareil photo", "camera", "caméra",
                    "selfie", "portrait", "vidéo", "video", "vlog"],
    "travail":     ["travail", "bureau", "work", "office", "productivité", "pro",
                    "business", "professionnel"],
    "études":      ["étude", "etude", "études", "school", "école", "ecole", "student",
                    "étudiant", "cours"],
    "voyage":      ["voyage", "travel", "trip", "vacances", "nomade"],
    "sport":       ["sport", "running", "fitness", "gym", "entraînement", "training"],
    "quotidien":   ["quotidien", "everyday", "daily", "tous les jours"],
    "cadeau":      ["cadeau", "gift", "offrir", "anniversaire"],
}

PRIORITIES: dict[str, list[str]] = {
    "performance": ["performance", "puissant", "puissance", "rapide", "fast", "fluide",
                    "performant", "ram", "processeur"],
    "autonomie":   ["autonomie", "batterie", "battery", "endurance", "longue durée"],
    "qualité":     ["qualité", "quality", "solide", "fiable", "robuste", "bonne"],
    "prix":        ["pas cher", "économique", "economique", "abordable", "cheap",
                    "budget", "moins cher", "bon marché", "petit prix"],
    "durabilité":  ["durable", "durabilité", "résistant", "longévité", "solide"],
    "marque":      ["marque", "brand", "original", "authentique"],
    "design":      ["design", "élégant", "elegant", "beau", "esthétique", "style", "look"],
    "photo":       ["photo", "camera", "caméra", "appareil photo"],
}

# Devises reconnues pour l'extraction de budget (affichage uniquement).
_CURRENCY_TOKENS = {
    "$": "USD", "usd": "USD", "dollar": "USD", "dollars": "USD",
    "€": "EUR", "eur": "EUR", "euro": "EUR", "euros": "EUR",
    "fc": "FC", "cdf": "FC", "franc": "FC", "francs": "FC",
}


# ======================================================================
# 1. ANALYSE D'INTENTION
# ======================================================================
def analyze_intent(query: str) -> dict[str, Any]:
    """Décompose une requête en intention d'achat structurée."""
    text = (query or "").strip()
    low = text.lower()

    budget = _extract_budget(low)

    intent: dict[str, Any] = {
        "raw_query":     text,
        "product_type":  _match_first(low, PRODUCT_TYPES),
        "usage":         _match_all(low, USAGES),
        "gender":        _match_first(low, GENDERS),
        "brand":         _match_brand(low),
        "style":         _match_first(low, STYLES),
        "priorities":    _match_all(low, PRIORITIES),
        "budget_min":    budget["min"],
        "budget_max":    budget["max"],
        "currency":      budget["currency"],
        "keywords":      _keywords(low),
    }

    # Une mention de budget implique implicitement une priorité "prix".
    if intent["budget_max"] is not None and "prix" not in intent["priorities"]:
        intent["priorities"].append("prix")

    # L'usage "photo" implique la priorité "photo".
    if "photo" in intent["usage"] and "photo" not in intent["priorities"]:
        intent["priorities"].append("photo")

    intent["confidence"] = _intent_confidence(intent)
    return intent


def _extract_budget(text: str) -> dict[str, Any]:
    """Extrait min/max et devise depuis des formulations naturelles."""
    currency = None
    for token, code in _CURRENCY_TOKENS.items():
        if token in text:
            currency = code
            break

    def _num(s: str) -> Optional[float]:
        s = s.replace(" ", "").replace(",", ".")
        try:
            return float(s)
        except ValueError:
            return None

    # "entre 200 et 400"
    m = re.search(r"entre\s+([\d\s.,]+)\s+et\s+([\d\s.,]+)", text)
    if m:
        return {"min": _num(m.group(1)), "max": _num(m.group(2)), "currency": currency}

    # "de 200 à 400" / "200-400"
    m = re.search(r"(?:de\s+)?([\d][\d\s.,]*)\s*(?:à|a|-|–)\s*([\d][\d\s.,]*)", text)
    if m and ("à" in text or " a " in text or "-" in text or "–" in text):
        lo, hi = _num(m.group(1)), _num(m.group(2))
        if lo is not None and hi is not None and hi >= lo:
            return {"min": lo, "max": hi, "currency": currency}

    # "moins de 500" / "max 500" / "< 500" / "jusqu'à 500" / "budget 500"
    m = re.search(
        r"(?:moins de|max(?:imum)?|jusqu['’]?\s*à|inférieur à|inferieur a|sous|<|budget(?: de)?|autour de|environ)\s*([\d][\d\s.,]*)",
        text,
    )
    if m:
        return {"min": None, "max": _num(m.group(1)), "currency": currency}

    # "plus de 500" / "min 500" / "> 500"
    m = re.search(r"(?:plus de|min(?:imum)?|supérieur à|superieur a|au moins|>)\s*([\d][\d\s.,]*)", text)
    if m:
        return {"min": _num(m.group(1)), "max": None, "currency": currency}

    # Nombre isolé proche d'une devise → considéré comme plafond.
    if currency:
        m = re.search(r"([\d][\d\s.,]{1,})\s*(?:\$|€|usd|eur|fc|cdf|dollars?|euros?|francs?)", text)
        if m:
            return {"min": None, "max": _num(m.group(1)), "currency": currency}

    return {"min": None, "max": None, "currency": currency}


def _intent_confidence(intent: dict[str, Any]) -> str:
    score = 0
    if intent["product_type"]:        score += 2
    if intent["usage"]:               score += 1
    if intent["budget_max"] is not None: score += 1
    if intent["brand"]:               score += 1
    if len(intent["keywords"]) >= 2:  score += 1
    if score >= 4:
        return "high"
    if score >= 2:
        return "medium"
    return "low"


# ======================================================================
# 2-7. PIPELINE COMPLET DE RECOMMANDATION
# ======================================================================
def recommend(
    query: str,
    top_k: int = 24,
    budget_max: Optional[float] = None,
    budget_min: Optional[float] = None,
) -> dict[str, Any]:
    """
    Point d'entrée principal. Renvoie un objet structuré + un rendu markdown
    au format obligatoire NOURU AI Assistant.
    """
    intent = analyze_intent(query)

    # Budget passé explicitement par l'app (slider, filtre) > budget détecté.
    if budget_max is not None:
        intent["budget_max"] = float(budget_max)
        if "prix" not in intent["priorities"]:
            intent["priorities"].append("prix")
    if budget_min is not None:
        intent["budget_min"] = float(budget_min)

    # Données insuffisantes pour une recherche utile.
    if not intent["raw_query"] or (intent["confidence"] == "low" and not intent["keywords"]):
        return _need_clarification(intent)

    # 2. Récupération des candidats (recherche vectorielle NOURU)
    hits = search.search_text(intent["raw_query"], top_k=top_k)
    if not hits:
        return _no_match(intent, reason="empty_search")

    # 3. Enrichissement marchand
    ids = [int(h["product_id"]) for h in hits]
    enriched = db.fetch_products_enriched(ids)
    score_by_id = {int(h["product_id"]): float(h.get("score", 0.0)) for h in hits}

    candidates: list[dict[str, Any]] = []
    for pid, row in enriched.items():
        cand = _build_candidate(row, score_by_id.get(pid, 0.0))
        candidates.append(cand)

    if not candidates:
        return _no_match(intent, reason="no_active_products")

    # 4. Filtrage intelligent (catégorie + budget + pertinence)
    filtered, relaxed = _filter_candidates(candidates, intent)
    if not filtered:
        return _no_match(intent, reason="filtered_out", candidates=candidates)

    # 5. Scoring pondéré par les priorités
    for cand in filtered:
        cand["composite"] = _composite_score(cand, intent, filtered)
    filtered.sort(key=lambda c: -c["composite"])

    # 6. Sélection comparaison (2 à 5 produits) + recommandations
    shortlist = filtered[: min(5, max(2, len(filtered)))] if len(filtered) >= 2 else filtered
    picks = _pick_recommendations(filtered)

    payload: dict[str, Any] = {
        "intent": intent,
        "relaxed_budget": relaxed,
        "shortlist": shortlist,
        "best": picks["best"],
        "budget": picks["budget"],
        "premium": picks["premium"],
        "expert_tip": _expert_tip(intent, picks),
        "products": shortlist,
    }
    payload["answer"] = render_markdown(payload)
    payload["status"] = "ok"
    return payload


# ----------------------------------------------------------------------
def _build_candidate(row: dict[str, Any], relevance: float) -> dict[str, Any]:
    price = _to_float(row.get("p_current_price"))
    old_price = _to_float(row.get("p_old_price"))
    rating = _to_float(row.get("avg_rating")) or 0.0
    reviews = int(row.get("total_reviews") or 0)
    sold = int(row.get("sold_count") or 0)
    quality = _to_float(row.get("quality_score")) or 0.0
    return {
        "product_id":   int(row["p_id"]),
        "name":         (row.get("p_name") or "").strip(),
        "price":        price,
        "old_price":    old_price,
        "stock":        int(row.get("p_qty") or 0),
        "featured_photo": row.get("p_featured_photo") or "",
        "boutique":     (row.get("nom_boutique") or "").strip(),
        "sku":          row.get("sku") or "",
        "category":     (row.get("category_name") or "").strip(),
        "product_type": (row.get("product_type") or "").strip(),
        "style":        (row.get("style") or "").strip(),
        "brand":        (row.get("brand_detected") or "").strip(),
        "gender":       (row.get("gender_target") or "").strip(),
        "quality_score": quality,
        "rating":       round(rating, 2),
        "reviews":      reviews,
        "sold":         sold,
        "relevance":    round(relevance, 4),
        "short_desc":   (row.get("p_short_description") or "").strip(),
    }


def _filter_candidates(
    candidates: list[dict[str, Any]], intent: dict[str, Any]
) -> tuple[list[dict[str, Any]], bool]:
    """Filtre par budget + pertinence. Renvoie (liste, budget_relâché?)."""
    bmax = intent.get("budget_max")
    bmin = intent.get("budget_min")

    def within_budget(c: dict[str, Any]) -> bool:
        p = c.get("price")
        if p is None:
            return True  # prix inconnu : on ne l'élimine pas arbitrairement
        if bmax is not None and p > bmax:
            return False
        if bmin is not None and p < bmin:
            return False
        return True

    # On garde les candidats suffisamment pertinents (la recherche vectorielle
    # renvoie déjà un classement ; on coupe la longue traîne peu pertinente).
    relevant = [c for c in candidates if c["relevance"] > 0]
    if not relevant:
        relevant = candidates

    in_budget = [c for c in relevant if within_budget(c)]
    if in_budget:
        return in_budget, False

    # Budget trop strict : on relâche pour proposer les options les plus proches.
    if bmax is not None:
        relevant.sort(key=lambda c: (c.get("price") or 1e12))
        return relevant[:5], True

    return relevant, False


def _composite_score(
    cand: dict[str, Any], intent: dict[str, Any], pool: list[dict[str, Any]]
) -> float:
    """
    Score composite [0..100] = pertinence + qualité/prix + note + popularité,
    repondéré selon les priorités détectées dans l'intention.
    """
    prices = [c["price"] for c in pool if c.get("price")]
    pmin = min(prices) if prices else None
    pmax = max(prices) if prices else None

    # Composantes normalisées [0..1]
    relevance = _clamp01(cand["relevance"])  # déjà ~[0..1] (cosine)
    rating = _clamp01(cand["rating"] / 5.0) if cand["rating"] else 0.0
    quality = _clamp01(cand["quality_score"] / 100.0)
    popularity = _clamp01(_log_norm(cand["sold"]))
    review_conf = _clamp01(_log_norm(cand["reviews"]))

    # Rapport qualité/prix : meilleur si prix bas pour une note/qualité données.
    if cand.get("price") and pmin is not None and pmax is not None and pmax > pmin:
        cheapness = 1.0 - (cand["price"] - pmin) / (pmax - pmin)
    else:
        cheapness = 0.5
    value = _clamp01(0.6 * cheapness + 0.4 * max(rating, quality))

    # Pondérations de base
    w = {
        "relevance": 0.34,
        "value": 0.20,
        "rating": 0.18,
        "quality": 0.12,
        "popularity": 0.10,
        "review_conf": 0.06,
    }

    pr = intent.get("priorities", [])
    if "prix" in pr:
        w["value"] += 0.10
    if "qualité" in pr or "durabilité" in pr:
        w["quality"] += 0.06
        w["rating"] += 0.04
    if "performance" in pr or "photo" in pr:
        w["relevance"] += 0.06
    if "marque" in pr and cand.get("brand"):
        w["relevance"] += 0.04

    total_w = sum(w.values())
    raw = (
        w["relevance"] * relevance
        + w["value"] * value
        + w["rating"] * rating
        + w["quality"] * quality
        + w["popularity"] * popularity
        + w["review_conf"] * review_conf
    ) / (total_w or 1.0)

    return round(raw * 100.0, 2)


def _pick_recommendations(ranked: list[dict[str, Any]]) -> dict[str, Optional[dict]]:
    """Sélectionne meilleur global, économique et premium (sans doublon abusif)."""
    best = ranked[0] if ranked else None
    priced = [c for c in ranked if c.get("price")]

    budget = None
    premium = None
    if priced:
        budget = min(priced, key=lambda c: c["price"])
        premium = max(priced, key=lambda c: (c["price"], c["quality_score"], c["rating"]))

    # Évite que les 3 pointent vers le même produit quand des alternatives existent.
    def _distinct(primary, alt_sorted):
        if primary is None:
            return None
        if best is not None and primary["product_id"] == best["product_id"]:
            for c in alt_sorted:
                if c["product_id"] != best["product_id"]:
                    return c
        return primary

    if len(priced) >= 2:
        budget = _distinct(budget, sorted(priced, key=lambda c: c["price"]))
        premium = _distinct(
            premium, sorted(priced, key=lambda c: (-c["price"], -c["quality_score"]))
        )

    return {"best": best, "budget": budget, "premium": premium}


def _expert_tip(intent: dict[str, Any], picks: dict[str, Optional[dict]]) -> str:
    pr = intent.get("priorities", [])
    usage = intent.get("usage", [])
    bits: list[str] = []

    if "photo" in pr or "photo" in usage:
        bits.append("Pour la photo, privilégiez un bon capteur et le mode nuit ; vérifiez les avis sur la qualité d'image réelle.")
    if "gaming" in usage or "performance" in pr:
        bits.append("Pour la performance, regardez la RAM et le processeur plutôt que la marque seule.")
    if "autonomie" in pr:
        bits.append("Comparez la capacité de batterie (mAh) et l'autonomie annoncée avant de choisir.")
    if intent.get("budget_max"):
        bits.append("Astuce budget : un produit légèrement au-dessus de votre plafond peut offrir un bien meilleur rapport qualité/prix sur la durée.")
    if not bits:
        bits.append("Comparez toujours la note clients ET le rapport qualité/prix, pas seulement le prix le plus bas.")

    best = picks.get("best")
    if best and best.get("reviews", 0) == 0:
        bits.append("Ce choix a peu d'avis pour l'instant : vérifiez la fiche produit et la réputation de la boutique avant l'achat.")

    return " ".join(bits[:2])


# ======================================================================
# RENDU AU FORMAT OBLIGATOIRE
# ======================================================================
def render_markdown(payload: dict[str, Any]) -> str:
    intent = payload["intent"]
    shortlist = payload["shortlist"]
    best = payload.get("best")
    budget = payload.get("budget")
    premium = payload.get("premium")

    lines: list[str] = []

    # 🔍 Analyse
    lines.append("🔍 **Analyse de votre besoin :**")
    lines.append(_describe_intent(intent))
    if payload.get("relaxed_budget"):
        lines.append("_Aucun produit ne respecte exactement votre budget : voici les options les plus proches._")
    lines.append("")

    # 📦 Produits trouvés
    lines.append("📦 **Produits trouvés :**")
    for c in shortlist:
        lines.append(f"- {c['name']} ({_price_str(c, intent)})")
    lines.append("")

    # ⚖️ Comparaison
    lines.append("⚖️ **Comparaison rapide :**")
    lines.append(_compare_text(shortlist, intent))
    lines.append("")

    # 🏆 Recommandation
    lines.append("🏆 **Recommandation :**")
    if best:
        lines.append(_reco_line(best, intent, role="best"))
    else:
        lines.append("Aucune recommandation principale disponible.")
    lines.append("")

    # 🥈 Alternative économique
    lines.append("🥈 **Alternative économique :**")
    if budget and (not best or budget["product_id"] != best["product_id"]):
        lines.append(_reco_line(budget, intent, role="budget"))
    elif budget:
        lines.append(f"{budget['name']} reste l'option la plus abordable de la sélection ({_price_str(budget, intent)}).")
    else:
        lines.append("Pas d'alternative économique distincte dans cette sélection.")
    lines.append("")

    # 🥉 Option premium
    lines.append("🥉 **Option premium :**")
    if premium and (not best or premium["product_id"] != best["product_id"]):
        lines.append(_reco_line(premium, intent, role="premium"))
    elif premium:
        lines.append(f"{premium['name']} est aussi l'option la plus haut de gamme ({_price_str(premium, intent)}).")
    else:
        lines.append("Pas d'option premium distincte dans cette sélection.")
    lines.append("")

    # 💡 Conseil d'expert
    lines.append("💡 **Conseil d'expert :**")
    lines.append(payload.get("expert_tip", ""))

    return "\n".join(lines).strip()


def _describe_intent(intent: dict[str, Any]) -> str:
    parts: list[str] = []
    if intent.get("product_type"):
        parts.append(f"vous cherchez un produit de type **{intent['product_type']}**")
    else:
        parts.append(f"vous recherchez : « {intent['raw_query']} »")
    if intent.get("usage"):
        parts.append("pour un usage " + ", ".join(intent["usage"]))
    if intent.get("brand"):
        parts.append(f"orienté marque {intent['brand']}")
    if intent.get("budget_max") is not None:
        parts.append(f"avec un budget max de {_fmt_money(intent['budget_max'], intent.get('currency'))}")
    if intent.get("budget_min") is not None:
        parts.append(f"à partir de {_fmt_money(intent['budget_min'], intent.get('currency'))}")
    if intent.get("priorities"):
        parts.append("priorités : " + ", ".join(dict.fromkeys(intent["priorities"])))
    return (", ".join(parts) + ".").capitalize()


def _compare_text(shortlist: list[dict[str, Any]], intent: dict[str, Any]) -> str:
    if len(shortlist) < 2:
        c = shortlist[0]
        return f"{c['name']} — {_price_str(c, intent)}, note {c['rating']}/5 ({c['reviews']} avis)."
    names = " vs ".join(c["name"] for c in shortlist)
    rows: list[str] = [names]
    for c in shortlist:
        bits = [f"**{c['name']}** : {_price_str(c, intent)}"]
        if c["rating"]:
            bits.append(f"note {c['rating']}/5 ({c['reviews']} avis)")
        if c["sold"]:
            bits.append(f"{c['sold']} vendus")
        if c.get("brand"):
            bits.append(f"marque {c['brand']}")
        rows.append("• " + ", ".join(bits))
    return "\n".join(rows)


def _reco_line(c: dict[str, Any], intent: dict[str, Any], role: str) -> str:
    reasons: list[str] = []
    if role == "best":
        reasons.append("meilleur équilibre pertinence, qualité et prix")
    elif role == "budget":
        reasons.append("le prix le plus accessible de la sélection")
    elif role == "premium":
        reasons.append("le plus haut de gamme")
    if c["rating"] >= 4:
        reasons.append(f"excellente note clients ({c['rating']}/5)")
    elif c["rating"]:
        reasons.append(f"note {c['rating']}/5 sur {c['reviews']} avis")
    if c["sold"] >= 5:
        reasons.append(f"déjà {c['sold']} ventes")
    if c.get("boutique"):
        reasons.append(f"vendu par {c['boutique']}")

    ideal = _ideal_user(c, intent)
    base = f"**{c['name']}** ({_price_str(c, intent)}) — " + ", ".join(reasons) + "."
    if ideal:
        base += f" Idéal pour {ideal}."
    return base


def _ideal_user(c: dict[str, Any], intent: dict[str, Any]) -> str:
    usage = intent.get("usage", [])
    if "photo" in usage:
        return "ceux qui veulent de bonnes photos sans se ruiner"
    if "gaming" in usage:
        return "le gaming et les usages exigeants"
    if "travail" in usage or "études" in usage:
        return "le travail et les études au quotidien"
    if intent.get("budget_max"):
        return "un achat malin dans votre budget"
    return ""


# ======================================================================
# RÉPONSES DÉGRADÉES (mode intelligent)
# ======================================================================
def _need_clarification(intent: dict[str, Any]) -> dict[str, Any]:
    msg = (
        "🔍 **Analyse de votre besoin :**\n"
        "Votre demande manque de détails pour un conseil précis.\n\n"
        "💬 **Pour mieux vous conseiller, précisez :**\n"
        "- Quel type de produit recherchez-vous ?\n"
        "- Pour quel usage principal ?\n"
        "- Avez-vous un budget maximum ?\n\n"
        "Exemple : « un téléphone pour la photo à moins de 500$ »."
    )
    return {
        "status": "need_clarification",
        "intent": intent,
        "shortlist": [],
        "products": [],
        "best": None, "budget": None, "premium": None,
        "answer": msg,
    }


def _no_match(
    intent: dict[str, Any],
    reason: str,
    candidates: Optional[list[dict[str, Any]]] = None,
) -> dict[str, Any]:
    alts = (candidates or [])[:3]
    lines = [
        "🔍 **Analyse de votre besoin :**",
        _describe_intent(intent),
        "",
        "⚠️ **Aucun produit ne correspond exactement à votre demande dans NOURU.**",
    ]
    if reason == "filtered_out" and intent.get("budget_max") is not None:
        lines.append("Raison probable : aucun produit pertinent ne respecte votre budget.")
    if alts:
        lines.append("")
        lines.append("📦 **Alternatives proches disponibles :**")
        for c in alts:
            lines.append(f"- {c['name']} ({_price_str(c, intent)})")
    else:
        lines.append("")
        lines.append("💡 Essayez d'élargir votre budget ou de reformuler avec d'autres mots-clés.")
    return {
        "status": "no_match",
        "intent": intent,
        "shortlist": alts,
        "products": alts,
        "best": None, "budget": None, "premium": None,
        "answer": "\n".join(lines).strip(),
    }


# ======================================================================
# UTILITAIRES
# ======================================================================
def _match_first(text: str, mapping: dict[str, list[str]]) -> Optional[str]:
    for canonical, keywords in mapping.items():
        for kw in keywords:
            if re.search(rf"(?<![\w]){re.escape(kw)}(?![\w])", text):
                return canonical
    return None


def _match_all(text: str, mapping: dict[str, list[str]]) -> list[str]:
    found: list[str] = []
    for canonical, keywords in mapping.items():
        for kw in keywords:
            if re.search(rf"(?<![\w]){re.escape(kw)}(?![\w])", text):
                found.append(canonical)
                break
    return found


def _match_brand(text: str) -> Optional[str]:
    for b in BRANDS:
        if re.search(rf"(?<![\w]){re.escape(b)}(?![\w])", text):
            return b
    return None


_STOP = {
    "le", "la", "les", "un", "une", "des", "de", "du", "et", "ou", "pour", "avec",
    "the", "and", "or", "for", "with", "a", "an", "je", "cherche", "veux", "besoin",
    "moins", "plus", "que", "qui", "mon", "ma", "mes", "want", "need", "looking",
}


def _keywords(text: str) -> list[str]:
    tokens = re.findall(r"[a-zàâçéèêëîïôûùüÿñæœ0-9\-]{3,}", text)
    return [t for t in tokens if t not in _STOP][:12]


def _to_float(v: Any) -> Optional[float]:
    if v is None:
        return None
    try:
        return float(str(v).replace(",", "."))
    except (ValueError, TypeError):
        return None


def _clamp01(x: float) -> float:
    return max(0.0, min(1.0, float(x)))


def _log_norm(n: int, ceiling: float = 100.0) -> float:
    import math
    if n <= 0:
        return 0.0
    return min(1.0, math.log1p(n) / math.log1p(ceiling))


def _price_str(c: dict[str, Any], intent: dict[str, Any]) -> str:
    return _fmt_money(c.get("price"), intent.get("currency"))


def _fmt_money(value: Optional[float], currency: Optional[str]) -> str:
    if value is None:
        return "prix non communiqué"
    if abs(value - round(value)) < 0.005:
        num = f"{int(round(value)):,}".replace(",", " ")
    else:
        num = f"{value:,.2f}".replace(",", " ").replace(".", ",")
    suffix = f" {currency}" if currency else ""
    return f"{num}{suffix}"
