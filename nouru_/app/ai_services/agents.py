"""
NOURU AI — Cerveau conversationnel multi-agents.

Ce module transforme NOURU AI en un véritable assistant intelligent (et non un
simple moteur de recherche produit). Il comprend l'intention réelle de
l'utilisateur, choisit automatiquement le bon « agent interne », puis produit
une réponse naturelle, professionnelle et utile.

Agents internes
---------------
    • conversation   — accueil, discussion, small talk (FR/EN/Lingala/Swahili)
    • shopping       — conseil d'achat (délègue à assistant.recommend, données NOURU)
    • boutique       — création de boutique / devenir vendeur
    • business       — vendre plus, marketing, croissance (consultant e-commerce)
    • support        — commande, compte, bug, remboursement (agent de support)
    • livraison      — suivi / problème de livraison (sous-agent support)
    • paiement       — paiement refusé / remboursement (sous-agent support)
    • formation      — apprendre / comprendre / expliquer (professeur expert)
    • technique      — dev/code/PHP/Python/React Native/API/BD (ingénieur senior)
    • unknown        — demande de clarification polie quand l'intention est floue

Point d'entrée : `respond(query, history=None, **shopping_kwargs)`.

Le routeur est déterministe (mots-clés + priorités) et garde le contexte de la
session via l'historique fourni par l'app. Aucune hallucination produit : seul
l'agent shopping accède au catalogue, via le moteur `assistant`.
"""
from __future__ import annotations

import re
from typing import Any, Optional

from . import assistant
from .nouru_ai_prompt import (
    NOURU_AI_ASSISTANT_NAME,
    NOURU_AI_CORE_RULES,
    NOURU_AI_MODE_DESCRIPTIONS,
    NOURU_AI_SYSTEM_VERSION,
    mode_for_agent,
)


# ======================================================================
# RÉFÉRENTIELS DE DÉTECTION D'INTENTION (multilingue léger)
# ======================================================================
GREETINGS = [
    "bonjour", "bonsoir", "bonne nuit", "salut", "coucou", "cc", "hello", "hi",
    "hey", "yo", "wesh", "slt", "re", "hola", "mbote", "boyei malamu",  # Lingala
    "jambo", "habari", "mambo", "sawa",  # Swahili
]
THANKS = ["merci", "thanks", "thank you", "mèsi", "matondi", "asante", "nice", "super", "top", "génial", "parfait"]
HOWAREYOU = ["ça va", "ca va", "comment vas", "comment tu vas", "how are you", "tu vas bien", "vous allez bien"]
BOT_IDENTITY = [
    "qui es-tu", "qui es tu", "tu es qui", "c'est quoi nouru", "c'est quoi noru",
    "who are you", "ton nom", "tu t'appelles", "présente-toi", "presente toi",
    "que sais-tu faire", "que peux-tu faire", "tu fais quoi", "à quoi tu sers", "a quoi tu sers",
]

# Signaux forts par agent (mots/expressions). Le score = nb de signaux trouvés,
# pondéré par leur poids.
SUPPORT_SIGNALS = {
    "remboursement": 3, "remboursé": 3, "rembourser": 3, "litige": 3, "réclamation": 3,
    "reclamation": 3, "problème": 2, "probleme": 2, "souci": 2, "bug": 3, "erreur": 2,
    "ne marche pas": 3, "ne fonctionne pas": 3, "bloqué": 2, "bloque": 2, "impossible": 2,
    "annuler": 2, "annulation": 2, "retour": 2, "défectueux": 3, "defectueux": 3,
    "cassé": 2, "casse": 2, "arnaque": 3, "frauduleux": 3, "plainte": 3,
    "mot de passe": 3, "connecter": 2, "connexion": 2, "compte piraté": 3, "compte bloqué": 3,
    "je n'arrive pas": 2, "j'arrive pas": 2, "aide": 1, "support": 2, "assistance": 2,
}
PAIEMENT_SIGNALS = {
    "paiement refusé": 4, "paiement refuse": 4, "paiement échoué": 4, "carte refusée": 4,
    "carte refuse": 4, "mobile money": 3, "m-pesa": 3, "mpesa": 3, "orange money": 3,
    "airtel money": 3, "transaction": 2, "payer": 1, "paiement": 2, "facturé deux fois": 4,
    "débité": 3, "debite": 3, "remboursement paiement": 4,
}
LIVRAISON_SIGNALS = {
    "livraison": 3, "livrer": 2, "livré": 2, "colis": 3, "expédition": 3, "expedition": 3,
    "suivi": 2, "tracking": 2, "transporteur": 3, "délai de livraison": 3, "pas reçu": 3,
    "pas recu": 3, "toujours pas livré": 4, "où est ma commande": 4, "ou est ma commande": 4,
    "retard": 2, "adresse de livraison": 3, "pas arrivé": 4, "pas arrive": 4, "pas arrivée": 4,
    "pas arrivee": 4, "n'arrive pas": 3, "n arrive pas": 3, "jamais reçu": 4, "jamais recu": 4,
    "jamais arrivé": 4, "jamais arrive": 4, "ma commande": 2, "mon colis": 3, "commande perdue": 4,
}
BOUTIQUE_SIGNALS = {
    "créer une boutique": 4, "creer une boutique": 4, "créer ma boutique": 4,
    "ouvrir une boutique": 4, "ouvrir un magasin": 4, "devenir vendeur": 4,
    "devenir vendeuse": 4, "vendre sur nouru": 4, "commencer à vendre": 3,
    "commencer a vendre": 3, "mettre en vente": 2, "ouvrir une boutique en ligne": 4,
    "je veux vendre": 3, "inscription vendeur": 4, "compte vendeur": 3, "boutique en ligne": 2,
    "monter ma boutique": 3,
}
BUSINESS_SIGNALS = {
    "vendre plus": 4, "augmenter mes ventes": 4, "augmenter les ventes": 4,
    "plus de clients": 4, "attirer des clients": 4, "attirer les clients": 4,
    "développer ma boutique": 4, "developper ma boutique": 4, "fidéliser": 3,
    "fideliser": 3, "marketing": 3, "promotion": 2, "stratégie": 3, "strategie": 3,
    "publicité": 3, "publicite": 3, "booster mes ventes": 4, "booster": 2,
    "croissance": 3, "chiffre d'affaires": 3, "rentabilité": 3, "rentabilite": 3,
    "convertir": 2, "taux de conversion": 4, "visibilité": 3, "visibilite": 3,
}
FORMATION_SIGNALS = {
    "apprendre": 3, "comprendre": 2, "explique": 3, "expliquer": 3, "c'est quoi": 2,
    "c est quoi": 2, "comment fonctionne": 3, "comment marche": 3, "comment ça marche": 3,
    "comment ca marche": 3, "tutoriel": 3, "tuto": 2, "guide": 2, "formation": 3,
    "comment faire": 2, "comment utiliser": 3, "à quoi sert": 2, "a quoi sert": 2,
    "définition": 3, "definition": 3,
}
TECHNIQUE_SIGNALS = {
    "développement": 3, "developpement": 3, "développeur": 3, "developpeur": 3,
    "code": 2, "coder": 3, "programmation": 3, "programmer": 3, "bug technique": 3,
    "php": 4, "python": 4, "javascript": 4, "typescript": 4, "react": 3, "react native": 4,
    "flutter": 4, "node": 3, "node.js": 4, "nodejs": 4, "laravel": 4, "symfony": 4,
    "django": 4, "fastapi": 4, "api rest": 4, "endpoint": 3, "endpoint api": 4,
    "base de données": 4, "base de donnees": 4, "mysql": 4, "mariadb": 4, "postgres": 4,
    "mongodb": 4, "sql": 3, "serveur": 2, "backend": 4, "frontend": 4, "git": 2,
    "github": 3, "docker": 4, "linux": 3, "apache": 3, "nginx": 4, "xampp": 3,
    "json": 2, "webhook": 4, "cors": 4, "oauth": 4, "jwt": 4, "regex": 3,
    "compiler": 2, "débogu": 3, "debogu": 3, "debug": 3, "stack trace": 4,
}
SHOPPING_SIGNALS = {
    "acheter": 3, "achat": 2, "cherche": 2, "recherche": 2, "je veux un": 2, "je veux une": 2,
    "recommande": 3, "recommandation": 3, "conseille": 2, "comparer": 3, "comparaison": 3,
    "le meilleur": 2, "pas cher": 2, "budget": 2, "moins de": 2, "produit": 1, "prix": 1,
    "lequel choisir": 3, "quel": 1,
}


# Abréviations / SMS courants — normalisés avant l'analyse d'intention.
ABBREVIATIONS = {
    "cc": "salut", "slt": "salut", "bjr": "bonjour", "bsr": "bonsoir",
    "stp": "s il te plait", "svp": "s il vous plait", "mrc": "merci",
    "vx": "veux", "tel": "telephone", "tél": "telephone", "telf": "telephone",
    "ordi": "ordinateur", "pc": "ordinateur", "laptop": "ordinateur portable",
    "cmd": "commande", "cmnt": "comment", "cmt": "comment",
    "pq": "pourquoi", "pk": "pourquoi", "qd": "quand", "ki": "qui",
    "mdp": "mot de passe", "bcp": "beaucoup", "tjr": "toujours", "tjs": "toujours",
    "pblm": "probleme", "dsl": "desole",
}


# ======================================================================
# POINT D'ENTRÉE
# ======================================================================
def respond(
    query: str,
    history: Optional[list[dict[str, Any]]] = None,
    top_k: int = 24,
    budget_max: Optional[float] = None,
    budget_min: Optional[float] = None,
) -> dict[str, Any]:
    """
    Comprend l'intention, choisit l'agent et renvoie une réponse unifiée.

    Réponse : dict contenant toujours `status`, `agent`, `type`, `answer`
    (+ champs produits quand `type == "products"`).
    """
    text = (query or "").strip()
    if not text:
        return _message(
            "conversation",
            "Je suis **NOURU AI**, votre assistant. Posez-moi une question ou décrivez "
            "ce que vous cherchez 😊",
            suggestions=_starter_suggestions(),
        )

    agent = route(text, history)

    if agent == "conversation":
        return _agent_conversation(text)
    if agent == "boutique":
        return _agent_boutique(text)
    if agent == "business":
        return _agent_business(text)
    if agent == "support":
        return _agent_support(text)
    if agent == "livraison":
        return _agent_livraison(text)
    if agent == "paiement":
        return _agent_paiement(text)
    if agent == "formation":
        return _agent_formation(text)
    if agent == "technique":
        return _agent_technique(text)
    if agent == "unknown":
        return _agent_unknown(text)

    # Défaut : conseiller d'achat (accès catalogue NOURU).
    return _agent_shopping(text, top_k=top_k, budget_max=budget_max, budget_min=budget_min)


# ======================================================================
# ROUTEUR D'INTENTION
# ======================================================================
def route(text: str, history: Optional[list[dict[str, Any]]] = None) -> str:
    """Choisit l'agent le plus pertinent (priorité stricte du system prompt NOURU)."""
    low = " " + _normalize(text) + " "

    # 1. Message purement social (bonjour / merci / ça va / identité).
    if _is_pure_social(low):
        return "conversation"

    # 2. Scores par agent (signaux pondérés).
    scores = {
        "support":   _signal_score(low, SUPPORT_SIGNALS),
        "paiement":  _signal_score(low, PAIEMENT_SIGNALS),
        "livraison": _signal_score(low, LIVRAISON_SIGNALS),
        "shopping":  _signal_score(low, SHOPPING_SIGNALS),
        "boutique":  _signal_score(low, BOUTIQUE_SIGNALS),
        "business":  _signal_score(low, BUSINESS_SIGNALS),
        "formation": _signal_score(low, FORMATION_SIGNALS),
        "technique": _signal_score(low, TECHNIQUE_SIGNALS),
    }

    # Un produit explicitement détecté renforce le shopping.
    intent = assistant.analyze_intent(text)
    if intent.get("product_type") or intent.get("budget_max") is not None:
        scores["shopping"] += 3

    # 3. Priorité stricte (system prompt NOURU AI) : on prend le 1er agent dont
    #    le score atteint le seuil, en respectant l'ordre de priorité.
    PRIORITY = ["support", "paiement", "livraison", "shopping",
                "boutique", "business", "formation", "technique"]
    THRESHOLD = 3
    for agent_name in PRIORITY:
        if scores[agent_name] >= THRESHOLD:
            return agent_name

    # 4. Signal faible : on prend le meilleur s'il existe.
    best_agent = max(scores, key=lambda k: scores[k])
    if scores[best_agent] > 0:
        return best_agent

    # 5. Aucun signal : on tente de poursuivre l'agent conversationnel précédent.
    last = _last_agent(history)
    if last in {"boutique", "business", "support", "livraison", "paiement",
                "formation", "technique"}:
        return last

    # 6. Intention vraiment inconnue → demande de clarification polie
    #    (jamais de suppositions, jamais de produits par défaut).
    return "unknown"


# ======================================================================
# AGENT : CONVERSATION
# ======================================================================
def _agent_conversation(text: str) -> dict[str, Any]:
    low = _normalize(text)

    if _contains_any(low, BOT_IDENTITY):
        answer = (
            "👋 Je suis **NOURU AI**, l'assistant intelligent de la plateforme NOURU.\n\n"
            "Je peux vous aider à :\n"
            "- 🛍️ **Trouver et comparer des produits** (conseil d'achat personnalisé)\n"
            "- 🏪 **Créer votre boutique** et devenir vendeur\n"
            "- 📈 **Vendre plus** (marketing, croissance, fidélisation)\n"
            "- 🛟 **Résoudre un problème** (commande, paiement, livraison, compte)\n"
            "- 🎓 **Comprendre** comment fonctionne NOURU\n\n"
            "Dites-moi simplement ce dont vous avez besoin 😊"
        )
        return _message("conversation", answer, suggestions=_starter_suggestions())

    if _contains_any(low, THANKS):
        return _message(
            "conversation",
            "Avec plaisir ! 🙌 Je reste disponible si vous voulez un conseil d'achat, "
            "ouvrir une boutique ou de l'aide sur une commande.",
            suggestions=["Conseille-moi un produit", "Comment vendre sur NOURU ?"],
        )

    if _contains_any(low, HOWAREYOU):
        return _message(
            "conversation",
            "Je vais très bien, merci ! 😊 Et surtout, je suis prêt à vous aider. "
            "Que puis-je faire pour vous aujourd'hui ?",
            suggestions=_starter_suggestions(),
        )

    # Accueil par défaut.
    answer = (
        "Bonjour 👋 Je suis **NOURU AI**, votre assistant.\n\n"
        "Décrivez-moi votre besoin et je m'occupe du reste : trouver le bon produit, "
        "ouvrir une boutique, booster vos ventes ou résoudre un souci."
    )
    return _message("conversation", answer, suggestions=_starter_suggestions())


# ======================================================================
# AGENT : SHOPPING (conseil d'achat — données NOURU)
# ======================================================================
def _agent_shopping(
    text: str,
    top_k: int = 24,
    budget_max: Optional[float] = None,
    budget_min: Optional[float] = None,
) -> dict[str, Any]:
    try:
        result = assistant.recommend(
            text, top_k=top_k, budget_max=budget_max, budget_min=budget_min
        )
    except Exception as exc:  # catalogue indisponible (BD down, etc.)
        return _message(
            "shopping",
            "🔍 Je n'arrive pas à consulter le catalogue NOURU pour le moment. "
            "Réessayez dans un instant — je pourrai alors comparer les produits et "
            "vous recommander le meilleur choix.",
            status="error",
            suggestions=["Réessayer", "Comment créer une boutique ?"],
        )
    result["agent"] = "shopping"
    # type = products quand on a réellement une sélection, sinon message.
    result["type"] = "products" if result.get("status") == "ok" and result.get("shortlist") else "message"
    if "suggestions" not in result:
        result["suggestions"] = [
            "Une alternative moins chère",
            "Quelque chose de plus haut de gamme",
            "Compare avec une autre marque",
        ]
    return _attach_system_metadata(result, "shopping")


# ======================================================================
# AGENT : CRÉATION DE BOUTIQUE
# ======================================================================
def _agent_boutique(text: str) -> dict[str, Any]:
    answer = (
        "🏪 **Ouvrir votre boutique sur NOURU — excellent projet !**\n\n"
        "Vendre sur NOURU vous donne accès à une vitrine professionnelle, à des milliers "
        "d'acheteurs et à des outils intelligents (recommandation IA, statistiques en temps réel).\n\n"
        "**✅ Pourquoi vendre sur NOURU**\n"
        "- Création de boutique simple et gratuite\n"
        "- Mise en avant de vos produits par l'IA NOURU\n"
        "- Paiements sécurisés (mobile money & carte)\n"
        "- Tableau de bord des ventes, avis clients et messagerie intégrée\n\n"
        "**🚀 Les étapes pour démarrer**\n"
        "1. Créez votre compte, puis activez le **profil vendeur**.\n"
        "2. Renseignez le **nom, le logo et la description** de votre boutique.\n"
        "3. Ajoutez vos **premiers produits** : photos nettes, titre clair, prix juste.\n"
        "4. Configurez **livraison et paiement** (mobile money / carte).\n"
        "5. **Publiez** : vos produits sont indexés et recommandés automatiquement.\n\n"
        "**💡 Conseils pour bien démarrer**\n"
        "- Des photos de qualité augmentent fortement les ventes.\n"
        "- Soignez vos 5 premiers produits : ce sont vos ambassadeurs.\n"
        "- Répondez vite aux messages : la réactivité inspire confiance.\n\n"
        "Voulez-vous que je vous guide pas à pas pour publier votre **premier produit** ?"
    )
    return _message(
        "boutique",
        answer,
        suggestions=[
            "Comment publier mon premier produit ?",
            "Quels frais pour vendre sur NOURU ?",
            "Comment fixer mes prix ?",
        ],
    )


# ======================================================================
# AGENT : BUSINESS / ENTREPRENEUR (consultant e-commerce)
# ======================================================================
def _agent_business(text: str) -> dict[str, Any]:
    answer = (
        "📈 **Développer vos ventes sur NOURU — voici votre plan d'action.**\n\n"
        "En tant que conseiller e-commerce, je vous recommande d'agir sur 4 leviers :\n\n"
        "**1. Visibilité — être trouvé**\n"
        "- Titres précis + mots-clés que vos clients tapent réellement.\n"
        "- Photos professionnelles et descriptions complètes (l'IA NOURU vous met mieux en avant).\n"
        "- Gardez du stock : un produit en rupture perd son classement.\n\n"
        "**2. Conversion — transformer les visites en achats**\n"
        "- Prix justes et compétitifs ; affichez vos promotions.\n"
        "- Multipliez les avis clients (un produit noté se vend bien mieux).\n"
        "- Répondez aux questions en moins d'une heure.\n\n"
        "**3. Fidélisation — faire revenir vos clients**\n"
        "- Coupons de réduction et programme de points.\n"
        "- Un service après-vente impeccable crée le bouche-à-oreille.\n\n"
        "**4. Croissance — accélérer**\n"
        "- Analysez vos statistiques : doublez ce qui marche, retirez ce qui ne vend pas.\n"
        "- Lancez des offres limitées dans le temps pour créer l'urgence.\n\n"
        "**💡 Le conseil n°1 :** concentrez-vous d'abord sur **les avis et les photos** — "
        "c'est ce qui a le plus d'impact immédiat sur vos ventes.\n\n"
        "Sur quel point voulez-vous un plan détaillé ?"
    )
    return _message(
        "business",
        answer,
        suggestions=[
            "Comment obtenir plus d'avis clients ?",
            "Stratégie de prix pour vendre plus",
            "Comment utiliser les coupons et points ?",
        ],
    )


# ======================================================================
# AGENT : SUPPORT (agent de support client)
# ======================================================================
def _agent_support(text: str) -> dict[str, Any]:
    low = _normalize(text)

    if _contains_any(low, ["mot de passe", "connecter", "connexion", "compte bloqué",
                           "compte bloque", "compte piraté", "compte pirate", "se connecter"]):
        answer = (
            "🛟 **Problème de compte — je vous aide.**\n\n"
            "Selon votre situation :\n"
            "- **Mot de passe oublié** : utilisez « Mot de passe oublié » sur l'écran de "
            "connexion pour recevoir un lien de réinitialisation.\n"
            "- **Connexion impossible** : vérifiez l'e-mail/numéro saisi et votre connexion "
            "internet, puis réessayez.\n"
            "- **Compte bloqué ou piraté** : changez immédiatement votre mot de passe et "
            "contactez le support NOURU pour sécuriser le compte.\n\n"
            "Pouvez-vous me préciser ce qui se passe exactement ?"
        )
        return _message("support", answer, status="need_clarification",
                        suggestions=["Réinitialiser mon mot de passe", "Mon compte est bloqué"])

    answer = (
        "🛟 **Support NOURU — je suis là pour vous aider.**\n\n"
        "Pour résoudre votre problème le plus vite possible, indiquez-moi de quoi il s'agit :\n"
        "- 📦 **Commande** (non reçue, erronée, à annuler)\n"
        "- 🚚 **Livraison** (retard, suivi, colis perdu)\n"
        "- 💳 **Paiement** (refusé, double débit, remboursement)\n"
        "- 👤 **Compte** (connexion, mot de passe, sécurité)\n\n"
        "Décrivez la situation en une phrase et je vous guide étape par étape."
    )
    return _message(
        "support",
        answer,
        status="need_clarification",
        suggestions=["Je n'ai pas reçu ma commande", "Mon paiement a été refusé", "Problème de connexion"],
    )


def _agent_livraison(text: str) -> dict[str, Any]:
    answer = (
        "🚚 **Suivi & livraison — voici comment procéder.**\n\n"
        "- **Suivre votre colis** : rendez-vous dans **Mes commandes** → sélectionnez la "
        "commande pour voir son statut et le suivi.\n"
        "- **Livraison en retard** : un léger délai est possible selon la zone. Si la date "
        "estimée est dépassée, contactez la boutique via la messagerie intégrée.\n"
        "- **Colis non reçu** : vérifiez l'adresse de livraison enregistrée, puis ouvrez une "
        "réclamation depuis la commande concernée — vous êtes protégé.\n"
        "- **Adresse erronée** : modifiez-la avant l'expédition dans les détails de la commande.\n\n"
        "Donnez-moi le **numéro de commande** ou décrivez le souci, je vous oriente précisément."
    )
    return _message(
        "livraison",
        answer,
        status="need_clarification",
        suggestions=["Suivre ma commande", "Ma livraison est en retard", "Je n'ai jamais reçu mon colis"],
    )


def _agent_paiement(text: str) -> dict[str, Any]:
    answer = (
        "💳 **Paiement — réglons cela ensemble.**\n\n"
        "- **Paiement refusé** : vérifiez le solde / plafond, les informations saisies et "
        "votre connexion, puis réessayez. Avec mobile money, confirmez bien la transaction "
        "sur votre téléphone.\n"
        "- **Double débit / montant incorrect** : pas d'inquiétude, tout paiement en trop est "
        "remboursé. Ouvrez une réclamation depuis la commande avec la référence de transaction.\n"
        "- **Remboursement** : une fois validé, il est renvoyé sur votre moyen de paiement "
        "d'origine sous quelques jours ouvrés.\n"
        "- **Moyens acceptés** : mobile money (M-Pesa, Orange, Airtel) et carte bancaire, "
        "via une passerelle sécurisée.\n\n"
        "Quel est le problème exact ? Je vous indique la marche à suivre."
    )
    return _message(
        "paiement",
        answer,
        status="need_clarification",
        suggestions=["Mon paiement est refusé", "J'ai été débité deux fois", "Où est mon remboursement ?"],
    )


# ======================================================================
# AGENT : FORMATION (professeur expert)
# ======================================================================
def _agent_formation(text: str) -> dict[str, Any]:
    low = _normalize(text)

    if _contains_any(low, ["avis", "note", "étoile", "etoile", "review"]):
        answer = (
            "🎓 **Les avis clients, expliqués simplement.**\n\n"
            "Un **avis** est une note (1 à 5 étoiles) + un commentaire laissé par un acheteur "
            "après réception du produit.\n\n"
            "**Pourquoi c'est essentiel :**\n"
            "- Les acheteurs font confiance aux produits bien notés.\n"
            "- L'IA NOURU met davantage en avant les produits avec de bons avis.\n"
            "- Un bon avis = plus de ventes ; un mauvais avis bien géré = confiance regagnée.\n\n"
            "**Comment en obtenir plus :** livrez vite, soignez l'emballage, et invitez "
            "poliment vos clients satisfaits à laisser un avis."
        )
        return _message("formation", answer,
                        suggestions=["Comment répondre à un avis négatif ?", "Comment fonctionne la recommandation IA ?"])

    answer = (
        "🎓 **Comment fonctionne NOURU — l'essentiel.**\n\n"
        "NOURU est une marketplace qui relie **acheteurs** et **boutiques**.\n\n"
        "**Pour acheter :**\n"
        "1. Recherchez ou demandez-moi un conseil d'achat.\n"
        "2. Comparez les produits (prix, avis, boutique).\n"
        "3. Commandez et payez en toute sécurité.\n"
        "4. Suivez la livraison depuis **Mes commandes**.\n\n"
        "**Pour vendre :**\n"
        "1. Activez votre profil vendeur et créez votre boutique.\n"
        "2. Publiez vos produits (photos + description).\n"
        "3. L'**IA NOURU** les indexe et les recommande automatiquement.\n"
        "4. Gérez ventes, avis et messages depuis votre tableau de bord.\n\n"
        "Que souhaitez-vous approfondir ?"
    )
    return _message(
        "formation",
        answer,
        suggestions=[
            "Comment acheter sur NOURU ?",
            "Comment fonctionne la recommandation IA ?",
            "Comment créer une boutique ?",
        ],
    )


# ======================================================================
# AGENT : TECHNIQUE (ingénieur logiciel senior)
# ======================================================================
def _agent_technique(text: str) -> dict[str, Any]:
    answer = (
        "🛠️ **Mode technique activé.**\n\n"
        "Je peux vous aider sur les sujets suivants :\n"
        "- **Backend** : PHP/Laravel/Symfony, Python/FastAPI/Django, Node.js, API REST.\n"
        "- **Frontend & mobile** : React, React Native, Flutter, TypeScript.\n"
        "- **Bases de données** : MySQL/MariaDB, PostgreSQL, MongoDB, requêtes SQL.\n"
        "- **Infra & outils** : Docker, Git/GitHub, Apache/Nginx, Linux, XAMPP.\n"
        "- **Sécurité & qualité** : auth (JWT/OAuth), CORS, OWASP, debugging.\n\n"
        "Pour vous donner une réponse précise, dites-moi :\n"
        "1. La **stack** (langage / framework / version).\n"
        "2. Le **comportement attendu** vs ce que vous obtenez.\n"
        "3. Le **message d'erreur** ou un extrait de code minimal.\n\n"
        "Posez votre question, je vous réponds en ingénieur."
    )
    return _message(
        "technique",
        answer,
        status="need_clarification",
        suggestions=[
            "J'ai une erreur SQL",
            "Comment structurer une API REST ?",
            "Aide-moi à débugger ce code",
        ],
    )


# ======================================================================
# AGENT : INCONNUE (clarification polie)
# ======================================================================
def _agent_unknown(text: str) -> dict[str, Any]:
    answer = (
        "🤔 Je veux m'assurer de bien comprendre votre demande.\n\n"
        "Pouvez-vous me donner un peu plus de détails ? Par exemple :\n"
        "- Cherchez-vous un **produit** ou un conseil d'achat ?\n"
        "- Souhaitez-vous **ouvrir une boutique** ou en améliorer une ?\n"
        "- Avez-vous un **problème** sur une commande, un paiement ou un compte ?\n"
        "- Voulez-vous **apprendre** quelque chose sur NOURU ?\n\n"
        "Je m'adapte à votre besoin."
    )
    return _message(
        "unknown",
        answer,
        status="need_clarification",
        suggestions=_starter_suggestions(),
    )


# ======================================================================
# OUTILS
# ======================================================================
def _message(
    agent: str,
    answer: str,
    suggestions: Optional[list[str]] = None,
    status: str = "ok",
) -> dict[str, Any]:
    """Construit une réponse conversationnelle unifiée (sans produits)."""
    payload = {
        "status": status,
        "agent": agent,
        "type": "message",
        "answer": answer,
        "suggestions": suggestions or [],
        # Champs produits présents pour compatibilité du contrat (toujours vides ici).
        "intent": None,
        "shortlist": [],
        "products": [],
        "best": None,
        "budget": None,
        "premium": None,
    }
    return _attach_system_metadata(payload, agent)


def _attach_system_metadata(result: dict[str, Any], agent: Optional[str] = None) -> dict[str, Any]:
    """Ajoute la signature NOURU AI officielle a une reponse."""
    selected_agent = agent or str(result.get("agent") or "conversation")
    mode = mode_for_agent(selected_agent)
    result.setdefault("assistant_name", NOURU_AI_ASSISTANT_NAME)
    result.setdefault("system_prompt_version", NOURU_AI_SYSTEM_VERSION)
    result.setdefault("mode", mode)
    result.setdefault("mode_description", NOURU_AI_MODE_DESCRIPTIONS.get(mode, "Mode NOURU AI."))
    result.setdefault("policy", {
        "intent_first": True,
        "uses_catalog": selected_agent == "shopping",
        "never_show_products_in_conversation": True,
        "never_invent_product_data": True,
        "ask_clarification_when_unclear": True,
        "rules": NOURU_AI_CORE_RULES,
    })
    return result


def _starter_suggestions() -> list[str]:
    return [
        "Conseille-moi un téléphone",
        "Comment créer ma boutique ?",
        "Comment vendre plus ?",
        "J'ai un problème de commande",
    ]


def _normalize(text: str) -> str:
    low = re.sub(r"\s+", " ", (text or "").lower()).strip()
    if not low:
        return low
    # Remplace les abréviations mot à mot (frontaliers de mots uniquement).
    tokens = re.split(r"(\s+|[^\w'à-ÿ-]+)", low)
    tokens = [ABBREVIATIONS.get(t, t) for t in tokens]
    return "".join(tokens)


def _contains_any(low: str, needles: list[str]) -> bool:
    return any(n in low for n in needles)


def _signal_score(padded_low: str, signals: dict[str, int]) -> int:
    score = 0
    for phrase, weight in signals.items():
        if phrase in padded_low:
            score += weight
    return score


def _is_pure_social(padded_low: str) -> bool:
    """Vrai si le message n'est qu'une salutation / remerciement / politesse."""
    if _contains_any(padded_low, [f" {b} " for b in BOT_IDENTITY] + BOT_IDENTITY):
        return True
    stripped = padded_low
    for w in GREETINGS + THANKS + HOWAREYOU:
        stripped = stripped.replace(w, " ")
    # Retire ponctuation et mots de liaison restants.
    stripped = re.sub(r"[^\wàâçéèêëîïôûùüÿñæœ]+", " ", stripped)
    fillers = {
        "et", "le", "la", "les", "ca", "comment", "tu", "vous", "beaucoup", "bien",
        "vraiment", "trop", "infiniment", "mille", "a", "toi", "toujours", "encore",
    }
    leftover = [t for t in stripped.split() if t and t not in fillers]
    had_social = _contains_any(padded_low, GREETINGS + THANKS + HOWAREYOU)
    return had_social and len(leftover) == 0


def _last_agent(history: Optional[list[dict[str, Any]]]) -> Optional[str]:
    if not history:
        return None
    for turn in reversed(history):
        if isinstance(turn, dict) and turn.get("role") == "assistant" and turn.get("agent"):
            return str(turn["agent"])
    return None
