<?php
/**
 * Analyseur d'intention humaine (NLP) pour la recherche
 * Utilise des règles simples + spaCy (si dispo) + suggestions contextuelles
 */
require_once('admin/inc/config.php');
header('Content-Type: application/json; charset=utf-8');

$term = isset($_GET['term']) ? trim($_GET['term']) : '';
if (strlen($term) < 1) {
    echo json_encode(['intent' => 'empty', 'suggestions' => []]);
    exit;
}

$intent = 'unknown';
$suggestions = [];

// 1. Règles simples (mot-clé, question, action)
$term_lc = mb_strtolower($term);
if (preg_match('/(acheter|prix|promo|meilleur|top|moins cher|discount|bon plan)/i', $term_lc)) {
    $intent = 'achat';
    $suggestions[] = 'Afficher les meilleures offres';
    $suggestions[] = 'Trier par prix croissant';
    $suggestions[] = 'Afficher les promotions';
} elseif (preg_match('/(avis|review|note|évaluation|recommandé)/i', $term_lc)) {
    $intent = 'avis';
    $suggestions[] = 'Afficher les produits les mieux notés';
    $suggestions[] = 'Filtrer par avis clients';
} elseif (preg_match('/(nouveau|dernière génération|2026|sortie|nouveauté)/i', $term_lc)) {
    $intent = 'nouveauté';
    $suggestions[] = 'Afficher les nouveautés';
    $suggestions[] = 'Trier par date de sortie';
} elseif (preg_match('/(proche|près|local|autour|à côté|zone|quartier)/i', $term_lc)) {
    $intent = 'localisation';
    $suggestions[] = 'Afficher les boutiques proches';
    $suggestions[] = 'Filtrer par zone géographique';
} elseif (preg_match('/(marque|brand|fabricant|constructeur)/i', $term_lc)) {
    $intent = 'marque';
    $suggestions[] = 'Afficher les produits par marque';
    $suggestions[] = 'Filtrer par fabricant';
} elseif (preg_match('/(catégorie|type|genre|famille)/i', $term_lc)) {
    $intent = 'categorie';
    $suggestions[] = 'Afficher les catégories principales';
    $suggestions[] = 'Explorer les sous-catégories';
} elseif (preg_match('/(boutique|magasin|vendeur|propriétaire)/i', $term_lc)) {
    $intent = 'boutique';
    $suggestions[] = 'Afficher les boutiques correspondantes';
    $suggestions[] = 'Filtrer par type de boutique';
}

// 2. Extraction d'entités (NLP simplifié)
$entities = [];
if (preg_match_all('/\b(\d{4}|[A-Za-z]{3,})\b/u', $term, $matches)) {
    foreach ($matches[1] as $m) {
        if (!in_array(mb_strtolower($m), ['acheter','prix','promo','meilleur','top','moins','cher','discount','bon','plan','avis','review','note','évaluation','recommandé','nouveau','dernière','génération','sortie','nouveauté','proche','près','local','autour','à','côté','zone','quartier','marque','brand','fabricant','constructeur','catégorie','type','genre','famille','boutique','magasin','vendeur','propriétaire'])) {
            $entities[] = $m;
        }
    }
}

// 3. Suggestion contextuelle (Google Shopping style)
if ($intent === 'achat' && !empty($entities)) {
    foreach ($entities as $e) {
        $suggestions[] = "Comparer les prix pour '$e'";
        $suggestions[] = "Voir les offres de '$e'";
    }
}
if ($intent === 'avis' && !empty($entities)) {
    foreach ($entities as $e) {
        $suggestions[] = "Voir les avis sur '$e'";
    }
}
if ($intent === 'nouveauté' && !empty($entities)) {
    foreach ($entities as $e) {
        $suggestions[] = "Découvrir les nouveautés '$e'";
    }
}
if ($intent === 'localisation' && !empty($entities)) {
    foreach ($entities as $e) {
        $suggestions[] = "Trouver une boutique '$e' près de chez vous";
    }
}
if ($intent === 'marque' && !empty($entities)) {
    foreach ($entities as $e) {
        $suggestions[] = "Voir les produits de la marque '$e'";
    }
}
if ($intent === 'categorie' && !empty($entities)) {
    foreach ($entities as $e) {
        $suggestions[] = "Explorer la catégorie '$e'";
    }
}
if ($intent === 'boutique' && !empty($entities)) {
    foreach ($entities as $e) {
        $suggestions[] = "Voir la boutique '$e'";
    }
}

// 4. NLP avancé (optionnel, si spaCy ou autre dispo)
// ... (à intégrer plus tard)

// 5. Retour
$response = [
    'intent' => $intent,
    'entities' => $entities,
    'suggestions' => array_values(array_unique($suggestions)),
    'term' => $term
];
echo json_encode($response, JSON_UNESCAPED_UNICODE);
?>
