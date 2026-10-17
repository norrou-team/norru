<?php
/**
 * Nourú IA — moteur conversationnel local.
 *
 * Utilisé quand aucun grand modèle de langage n'est disponible (clé absente, crédit épuisé, panne réseau) et fournit
 * aussi au modèle de langage ses outils (recherche réelle, faits de la plateforme). Principes :
 *  - comprendre l'intention (salutation, question sur la plateforme, recherche, suite de conversation…) ;
 *  - extraire les critères (budget + devise, couleur, genre, taille, occasion, destinataire) ;
 *  - suivre le fil : « moins cher », « en rouge », « pour homme », « le premier », « d'autres » reprennent la recherche précédente ;
 *  - ne jamais inventer : produits, prix, stocks et statuts viennent de la base ; les faits de la plateforme sont ceux du code ;
 *  - poser une question quand la demande est vague, plutôt que de montrer n'importe quoi.
 */
if (defined('NOURU_ASSISTANT_BRAIN')) return;
define('NOURU_ASSISTANT_BRAIN', true);
require_once __DIR__ . '/_product_search.php';
require_once __DIR__ . '/_recommendation_engine.php';

const NAB_COLORS = [
    'rouge' => ['rouge', 'red', 'bordeaux'], 'bleu' => ['bleu', 'bleue', 'blue', 'marine'], 'noir' => ['noir', 'noire', 'black'],
    'blanc' => ['blanc', 'blanche', 'white', 'ivoire', 'creme'], 'vert' => ['vert', 'verte', 'green'], 'jaune' => ['jaune', 'yellow'],
    'rose' => ['rose', 'pink'], 'gris' => ['gris', 'grise', 'grey', 'gray'], 'marron' => ['marron', 'brun', 'brown', 'chocolat'],
    'beige' => ['beige'], 'orange' => ['orange'], 'violet' => ['violet', 'violette', 'mauve'], 'dore' => ['dore', 'doree', 'or', 'gold'],
];
const NAB_OCCASIONS = [
    'mariage' => ['robe', 'costume', 'chaussures', 'pagne', 'chemise'], 'mariage coutumier' => ['pagne', 'robe', 'chemise', 'chaussures'],
    'bureau' => ['chemise', 'pantalon', 'chaussures', 'sac'], 'travail' => ['chemise', 'pantalon', 'chaussures', 'sac'],
    'sport' => ['baskets', 'chaussures de sport', 't-shirt', 'jogging'], 'soiree' => ['robe', 'chaussures', 'montre', 'sac'],
    'ceremonie' => ['robe', 'costume', 'chaussures'], 'plage' => ['sandales', 'lunettes', 't-shirt'], 'ecole' => ['sac', 'chaussures', 'chemise'],
    'anniversaire' => ['montre', 'sac', 'parfum', 'robe'], 'rentree' => ['sac', 'chaussures', 'ordinateur'],
];
const NAB_RECIPIENTS = [
    'mere' => ['montre', 'sac', 'robe', 'parfum'], 'maman' => ['montre', 'sac', 'robe', 'parfum'], 'pere' => ['montre', 'chemise', 'chaussures'],
    'papa' => ['montre', 'chemise', 'chaussures'], 'femme' => ['sac', 'robe', 'montre', 'parfum'], 'epouse' => ['sac', 'robe', 'montre'],
    'mari' => ['montre', 'chemise', 'chaussures'], 'enfant' => ['jouet', 'chaussures', 't-shirt'], 'bebe' => ['vetements bebe', 'jouet'],
    'ami' => ['montre', 'casque', 't-shirt'], 'amie' => ['sac', 'montre', 'robe'], 'copine' => ['sac', 'robe', 'montre'], 'copain' => ['montre', 'chaussures'],
];
// Mots qui ne désignent pas un produit (retirés avant la recherche).
const NAB_FILLER = ['je', 'j', 'tu', 'vous', 'nous', 'il', 'elle', 'on', 'me', 'moi', 'mon', 'ma', 'mes', 'ton', 'ta', 'tes', 'son', 'sa', 'ses', 'un', 'une', 'des', 'le', 'la', 'les',
    'de', 'du', 'd', 'l', 'a', 'au', 'aux', 'et', 'ou', 'en', 'pour', 'avec', 'sans', 'sur', 'dans', 'par', 'qui', 'que', 'quoi', 'est', 'c', 'ce', 'cet', 'cette', 'ces',
    'cherche', 'chercher', 'recherche', 'veux', 'voudrais', 'aimerais', 'souhaite', 'besoin', 'acheter', 'achete', 'trouve', 'trouver', 'trouves', 'montre moi', 'montrez',
    'propose', 'proposez', 'conseille', 'conseillez', 'recommande', 'recommandez', 'donne', 'avez', 'as', 'y', 'il y a', 'quelque', 'chose', 'truc', 'svp', 'stp', 'merci',
    'bonjour', 'salut', 'bonsoir', 'svp', 's', 'il', 'te', 'plait', 'vous', 'plaît', 'idee', 'idees', 'cadeau', 'cadeaux', 'offrir', 'tenue', 'tenues', 'occasion',
    'pas', 'trop', 'cher', 'chere', 'moins', 'plus', 'budget', 'maximum', 'max', 'environ', 'franc', 'francs', 'fc', 'cdf', 'usd', 'dollar', 'dollars', 'euros', 'euro',
    'bon', 'bonne', 'beau', 'belle', 'joli', 'jolie', 'qualite', 'neuf', 'neuve', 'taille', 'pointure', 'couleur', 'homme', 'hommes', 'femme', 'femmes', 'enfant', 'enfants',
    'garcon', 'fille', 'mixte', 'peux', 'pouvez', 'puis', 'faire', 'avoir', 'aussi', 'encore', 'autre', 'autres', 'tres', 'bien', 'vraiment', 'genre', 'style'];

function nab_fold(string $text): string { return nouru_search_fold($text); }

function nab_pick(array $options, string $seed): string {
    return $options[abs(crc32($seed)) % count($options)];
}

function nab_money(float $amount, string $currency): string {
    $currency = strtoupper($currency ?: 'CDF');
    $decimals = $currency === 'CDF' ? 0 : (abs($amount - round($amount)) < 0.005 ? 0 : 2);
    return number_format($amount, $decimals, ',', "\u{202F}") . ' ' . $currency;
}

/** Devise d'affichage choisie dans l'app (USD ou CDF) : les prix écrits dans la réponse sont les mêmes que sur les cartes. */
function nab_display_currency(?string $set = null): ?string {
    static $currency = null;
    if ($set !== null) $currency = in_array(strtoupper($set), ['USD', 'CDF', 'EUR'], true) ? strtoupper($set) : null;
    return $currency;
}

/** Prix d'un produit, converti dans la devise d'affichage du client si elle est connue. */
function nab_price(float $amount, string $currency): string {
    $display = nab_display_currency();
    $currency = strtoupper($currency ?: 'CDF');
    if ($display === null || $display === $currency) return nab_money($amount, $currency);
    $rates = nouru_search_rates();
    return nab_money(nouru_search_to_usd($amount, $currency) * ($rates[$display] ?? 1.0), $display);
}

// ── Compréhension ─────────────────────────────────────────────────────────────────────────────────────────────────
/** Intention principale d'un message (+ indices). */
function nab_intent(string $message, array $state): array {
    // « Montre-moi… » est une demande, pas une montre (bracelet) : retiré avant toute analyse.
    $m = ' ' . nab_strip_show(nab_fold($message)) . ' ';
    $has = static fn(string $re): bool => (bool)preg_match($re, $m);
    $words = array_values(array_filter(explode(' ', trim($m))));
    $short = count($words) <= 4;

    if ($has('/ (passe moi|parler a|parler avec|joindre) (un |une )?(humain|conseiller|agent|personne|service client)| service client | reclamation | arnaque /')) return ['type' => 'human'];
    if ($has('/ (ou en est|suivre|suivi|statut|etat) .*(commande|colis|livraison)| ma commande | mon colis | ou est (ma|mon) /') || preg_match('/\b(cmd|commande|order)\s*#?\s*[a-z0-9-]{5,}/i', $message)) return ['type' => 'track'];
    if ($has('/ (retour|retourner|rembours|echanger|echange|annuler|annulation) /')) return ['type' => 'faq', 'topic' => 'return'];
    if ($has('/ (comment|quand|ou|moyen|moyens|mode|modes|peut on|peux je|accepte|acceptez) .*(pay|paie|regle|mobile money|carte|m pesa|airtel|orange money|afrimoney|visa)| (paiement|payer|mobile money|m pesa|airtel money|orange money) /') && !$has('/ (cherche|veux|acheter) /')) return ['type' => 'faq', 'topic' => 'payment'];
    if ($has('/ (livraison|livrer|livrez|livre|delai|delais|expedition|frais de port|point de retrait|retrait|recuperer) /') && !$has('/ (cherche|veux acheter|acheter) /')) return ['type' => 'faq', 'topic' => 'delivery'];
    if ($has('/ (vendre|vendeur|vendeuse|ouvrir (une|ma) boutique|creer (une|ma) boutique|devenir vendeur|publier (un|mes|des) produits?|mettre en vente) /')) return ['type' => 'faq', 'topic' => 'sell'];
    if ($has('/ (coupon|code promo|code de reduction|bon de reduction) /')) return ['type' => 'faq', 'topic' => 'coupon'];
    if ($has('/ (points? de fidelite|fidelite|mes points) /')) return ['type' => 'faq', 'topic' => 'points'];
    if ($has('/ (mot de passe|inscription|inscrire|creer un compte|connexion|me connecter|mon compte) /')) return ['type' => 'faq', 'topic' => 'account'];
    if ($has('/ (securise|securite|fiable|confiance|arnaque|authentique|verifie|verifiee) /') && !$has('/ (cherche|veux) /')) return ['type' => 'faq', 'topic' => 'trust'];

    // Suite de la conversation : critère ajouté à la recherche précédente.
    $hasPrevious = !empty($state['query']) || !empty($state['products']);
    if ($hasPrevious) {
        if ($has('/ (le |la )?(premier|premiere|1er|deuxieme|second|seconde|2e|troisieme|3e|dernier|derniere) /') && $has('/ (prends|choisis|veux|details|detail|plus d info|parle|celui|celle|montre|ouvre|le |la )/')) return ['type' => 'pick'];
        if ($has('/ compar/')) return ['type' => 'compare'];
        if ($has('/ (moins cher|moins chere|moins chers|pas cher|meilleur prix|plus abordable|moins couteux|trop cher|trop chere) /')) return ['type' => 'refine', 'refine' => 'cheaper'];
        if ($has('/ (plus cher|haut de gamme|premium|meilleure qualite|luxe) /') && $short) return ['type' => 'refine', 'refine' => 'premium'];
        if ($has('/ (chercher autre chose|autre recherche|nouvelle recherche) /')) return ['type' => 'restart'];
        if ($has('/ (d autres|encore|plus de choix|autres modeles|autres options|montre m en plus|la suite) /') && $short) return ['type' => 'refine', 'refine' => 'more'];
        if ($short && (nab_color($m) || nab_gender($m) || nab_budget($message)['max'] !== null || preg_match('/ (taille|pointure) /', $m))) return ['type' => 'refine', 'refine' => 'filter'];
    }

    if ($has('/^ (bonjour|bonsoir|salut|hello|hi|hey|coucou|mbote|yo|slt|bjr|bsr|cc)( nouru| toi| a toi| tout le monde)? $/')) return ['type' => 'greeting'];
    if ($has('/ (ca va|comment vas|comment tu vas|tu vas bien|sango nini|comment allez)/') && $short) return ['type' => 'how_are_you'];
    if ($has('/^ (merci|merci beaucoup|thanks|thank you|melesi|super|parfait|top|genial|cool|ok merci|d accord merci)( beaucoup| bien| nouru)? $/')) return ['type' => 'thanks'];
    if ($has('/^ (au revoir|bye|a plus|a bientot|ciao|bonne nuit|bonne journee|bonne soiree) /')) return ['type' => 'bye'];
    if ($has('/ (qui es tu|tu es qui|t es qui|vous etes qui|qui etes vous|c est quoi nouru|ton nom|tu t appelles|qu est ce que tu es|es tu un robot|t es un robot|es tu humain) /')) return ['type' => 'identity'];
    if (($has('/ (que (peux|sais) tu|tu peux faire quoi|tu sais faire quoi|qu est ce que tu (peux|sais)|comment (ca marche|t utiliser)|a quoi tu sers) /')
            || $has('/^ (aide|aide moi|aidez moi|help|j ai besoin d aide)( stp| svp)? $/'))
        && !$has('/ (cherche|veux|acheter|trouve) /')) return ['type' => 'capabilities'];
    if ($has('/ (meteo|politique|election|president|foot|match|recette|blague|devoir|maths|bitcoin|crypto) /') && !$has('/ (acheter|cherche|veux|prix) /')) return ['type' => 'offtopic'];
    if ($has('/ (contacter|ecrire a|parler a|joindre|message a) (la |le |cette )?(boutique|vendeur|vendeuse) /')) return ['type' => 'contact_shop'];
    if (!empty($state['products']) && $has('/ (similaire|similaires|pareil|pareils|ressemble|ressemblent|du meme genre|comme celui|comme celle|dans le meme style) /')) return ['type' => 'similar'];
    if ($has('/ (tendance|tendances|populaire|populaires|ce qui se vend|meilleures? offres?|promos?|promotions?|nouveautes|bons plans) /') && !$has('/ (robe|chaussure|telephone|sac|montre|chemise|ordinateur) /')) return ['type' => 'trends'];
    if ($has('/ (chercher autre chose|autre recherche|nouvelle recherche|autre chose) /') && $short) return ['type' => 'restart'];
    if ($has('/ (cadeau|cadeaux|offrir) /') && !preg_match('/ (pour|a) (ma |mon |mes |notre |la |le )?(' . implode('|', array_keys(NAB_RECIPIENTS)) . ') /', $m)
        && !preg_match('/ (robe|chaussure|chaussures|telephone|sac|montre|chemise|ordinateur|parfum|bijou) /', $m)) return ['type' => 'gift_who'];
    return ['type' => 'shopping'];
}

function nab_color(string $folded): ?string {
    foreach (NAB_COLORS as $key => $variants) {
        foreach ($variants as $v) if (preg_match('/ ' . preg_quote($v, '/') . ' /', ' ' . $folded . ' ')) return $key;
    }
    return null;
}

function nab_gender(string $folded): ?string {
    $f = ' ' . $folded . ' ';
    if (preg_match('/ (pour |d )?(homme|hommes|mec|monsieur|garcon|masculin|papa|pere|mari) /', $f)) return 'homme';
    if (preg_match('/ (pour |de )?(femme|femmes|dame|dames|fille|madame|feminin|maman|mere|epouse) /', $f)) return 'femme';
    if (preg_match('/ (enfant|enfants|bebe|kids) /', $f)) return 'enfant';
    return null;
}

/** Budget exprimé dans la phrase : « moins de 50 000 FC », « max 30 $ », « entre 20 et 40 dollars ». */
function nab_budget(string $message): array {
    $text = mb_strtolower($message, 'UTF-8');
    $currency = null;
    if (preg_match('/\$|\b(usd|dollars?)\b/u', $text)) $currency = 'USD';
    elseif (preg_match('/\b(fc|cdf|francs?)\b/u', $text)) $currency = 'CDF';
    elseif (preg_match('/€|\b(eur|euros?)\b/u', $text)) $currency = 'EUR';
    $num = static fn(string $s): float => (float)str_replace([' ', "\u{202F}", "\u{00A0}", '.', ','], ['', '', '', '', '.'], $s);
    $min = $max = null;
    if (preg_match('/entre\s*([\d][\d\s.,]*)\s*(?:\$|usd|dollars?|fc|cdf|francs?)?\s*et\s*([\d][\d\s.,]*)/u', $text, $mm)) { $min = $num($mm[1]); $max = $num($mm[2]); }
    // « à 50 $ », « moins de 30 000 » — jamais « Galaxy A15 » (lettre collée au nombre).
    elseif (preg_match('/(?<![\p{L}\d])(?:moins de|max(?:imum)?|budget(?: de)?|pas plus de|jusqu.?(?:a|à)|à|sous)\s+([\d][\d\s.,]*)\s*(k\b)?/u', $text, $mm) && preg_match('/\d/', $mm[1])) {
        $max = $num($mm[1]) * (!empty($mm[2]) ? 1000 : 1);
    } elseif (preg_match('/(?:plus de|au moins|min(?:imum)?)\s*([\d][\d\s.,]*)/u', $text, $mm)) { $min = $num($mm[1]); }
    elseif (preg_match('/([\d][\d\s.,]*)\s*(\$|usd|dollars?|fc|cdf|francs?)/u', $text, $mm)) { $max = $num($mm[1]); }
    if ($max !== null && $max <= 0) $max = null;
    // Sans devise : 5 000 et plus = francs congolais, en dessous = dollars (usage courant à Kinshasa).
    if (($max !== null || $min !== null) && $currency === null) $currency = (float)($max ?? $min) >= 5000 ? 'CDF' : 'USD';
    return ['min' => $min, 'max' => $max, 'currency' => $currency];
}

/** Critères d'une demande d'achat. */
function nab_slots(string $message): array {
    $f = nab_strip_show(nab_fold($message));
    $padded = ' ' . $f . ' ';
    $occasion = null;
    foreach (array_keys(NAB_OCCASIONS) as $o) if (strpos($padded, ' ' . $o . ' ') !== false) $occasion = $o; // le plus long gagne (ordre)
    $recipient = null;
    if (preg_match('/ (pour|a|offrir a) (ma |mon |mes |notre |la |le )?(' . implode('|', array_keys(NAB_RECIPIENTS)) . ') /', $padded, $mm)) $recipient = $mm[3];
    $size = null;
    if (preg_match('/ (?:taille|pointure)\s*([a-z0-9]{1,4}) /', $padded, $mm)) $size = strtoupper($mm[1]);
    elseif (preg_match('/ (xs|s|m|l|xl|xxl|xxxl) /', $padded, $mm) && preg_match('/ (taille|en) /', $padded)) $size = strtoupper($mm[1]);
    $cheap = (bool)preg_match(NOURU_SEARCH_CHEAP_RE, $f) || (bool)preg_match('/ (pas cher|petit prix|economique|abordable) /', $padded);
    $premium = (bool)preg_match('/ (haut de gamme|premium|luxe|meilleure qualite|de marque) /', $padded);
    // Mots produits : ce qui reste après retrait des mots outils, couleurs, budget, occasion, destinataire.
    $remove = array_merge(NAB_FILLER, array_merge(...array_values(NAB_COLORS)), array_keys(NAB_OCCASIONS), array_keys(NAB_RECIPIENTS), ['coutumier', 'mariage', 'cadeau']);
    $tokens = [];
    foreach (explode(' ', preg_replace('/\b\d[\d ]*(k)?\b/', ' ', $f) ?? $f) as $w) {
        if ($w === '' || strlen($w) < 2 || in_array($w, $remove, true)) continue;
        $tokens[] = $w;
    }
    // Mêmes mots tels que le client les a écrits (accents conservés) pour lui répondre : « téléphone », pas « telephone ».
    $display = [];
    foreach (preg_split('/[^\p{L}\p{N}\'-]+/u', mb_strtolower($message, 'UTF-8')) ?: [] as $w) {
        if ($w !== '' && in_array(nab_fold($w), $tokens, true)) $display[] = $w;
    }
    return [
        'product' => trim(implode(' ', $tokens)),
        'product_display' => trim(implode(' ', $display)) ?: trim(implode(' ', $tokens)),
        'color' => nab_color($f),
        'gender' => nab_gender($f),
        'size' => $size,
        'budget' => nab_budget($message),
        'occasion' => $occasion,
        'recipient' => $recipient,
        'cheap' => $cheap,
        'premium' => $premium,
    ];
}

// ── Catalogue ─────────────────────────────────────────────────────────────────────────────────────────────────────
/** Produits visibles correspondant à une requête, au format attendu par l'app (prix et stock relus en base). */
function nab_search(PDO $pdo, string $query, int $limit = 8, array $slots = [], int $customerId = 0): array {
    $hits = [];
    if (trim($query) !== '' && nouru_search_ready($pdo)) {
        $hits = nouru_search_candidates($pdo, $query, [], 200)['hits'];
    }
    if (!$hits) return [];
    $dataset = shr_products($pdo, $customerId, '', 300, [], [], array_keys($hits));
    $rows = [];
    foreach ($dataset['products'] as $p) {
        $pid = (int)$p['id'];
        $usd = nouru_search_to_usd((float)$p['priceValue'], (string)$p['currency']);
        $text = ' ' . nab_fold(($p['title'] ?? '') . ' ' . ($p['description'] ?? '') . ' ' . ($p['searchMetadata'] ?? '') . ' ' . ($p['category'] ?? '')) . ' ';
        // Critères stricts : budget (en dollars, devise de la phrase), couleur, genre.
        $b = $slots['budget'] ?? ['min' => null, 'max' => null, 'currency' => null];
        if ($b['max'] !== null && $usd > nouru_search_to_usd((float)$b['max'], (string)$b['currency']) * 1.0001) continue;
        if ($b['min'] !== null && $usd < nouru_search_to_usd((float)$b['min'], (string)$b['currency'])) continue;
        if (!empty($slots['color'])) {
            $ok = false;
            foreach (NAB_COLORS[$slots['color']] as $v) if (strpos($text, ' ' . $v . ' ') !== false) { $ok = true; break; }
            if (!$ok) continue;
        }
        if (!empty($slots['gender'])) {
            $other = $slots['gender'] === 'homme' ? '/ (femme|femmes|women|dame|fille) /' : ($slots['gender'] === 'femme' ? '/ (homme|hommes|men|garcon) /' : '/$^/');
            if (preg_match($other, $text) && !preg_match('/ (mixte|unisexe) /', $text)) continue;
        }
        $rows[] = $p + ['_hit' => $hits[$pid] ?? 0, '_usdv' => $usd];
    }
    if (!$rows) return [];
    // Pertinence : on écarte les correspondances faibles (mot trouvé seulement dans une description lointaine)…
    $best = max(array_column($rows, '_hit'));
    $rows = array_values(array_filter($rows, static fn($r) => $r['_hit'] >= 0.35 * $best));
    // … et si assez de produits ont les mots demandés dans leur TITRE, on ne garde qu'eux :
    // « chaussures » ne doit pas ramener un polo de la catégorie « Mode, Chaussures & Accessoires ».
    $words = nouru_search_tokens($query);
    if ($words) {
        $inTitle = array_values(array_filter($rows, static function ($r) use ($words) {
            $title = ' ' . nab_fold((string)$r['title']) . ' ';
            foreach ($words as $w) {
                $stem = strlen($w) > 3 ? rtrim($w, 's') : $w;
                if (strpos($title, ' ' . $stem) === false) return false;
            }
            return true;
        }));
        // Idée déduite d'une occasion (« pagne » pour un mariage) : le mot doit être dans le titre, sinon on n'en parle pas.
        if (!empty($slots['_strict_title']) || count($inTitle) >= min(2, count($rows))) $rows = $inTitle;
    }
    usort($rows, static function ($a, $b) use ($slots) {
        if (!empty($slots['cheap'])) return $a['_usdv'] <=> $b['_usdv'];
        if (!empty($slots['premium'])) return $b['_usdv'] <=> $a['_usdv'];
        // Pertinence d'abord, puis qualité de la fiche et goûts du client.
        $ka = $a['_hit'] + (float)($a['_quality'] ?? 50) / 10 + max(0, (float)($a['_personal'] ?? 0)) / 10;
        $kb = $b['_hit'] + (float)($b['_quality'] ?? 50) / 10 + max(0, (float)($b['_personal'] ?? 0)) / 10;
        return $kb <=> $ka;
    });
    return array_map('nab_card', array_slice($rows, 0, $limit));
}

/** Texte saisi deux fois encodé par certains formulaires (« qualitÃ© ») : réparé pour l'affichage. */
function nab_fix_text(string $s): string {
    // UTF-8 relu comme Windows-1252 puis ré-encodé : « Ã© » (é), « Ã€ » (À), « â€™ » (’)…
    if (preg_match('/[ÃÂâ][\x{0080}-\x{00BF}\x{0152}\x{0153}\x{0160}\x{0161}\x{0178}\x{017D}\x{017E}\x{0192}\x{02C6}\x{02DC}\x{2013}-\x{2122}]/u', $s)) {
        $fixed = @mb_convert_encoding($s, 'Windows-1252', 'UTF-8');
        if (is_string($fixed) && $fixed !== '' && mb_check_encoding($fixed, 'UTF-8')) return $fixed;
    }
    return $s;
}

/** « montre-moi », « montrez-nous » : verbe de demande, à ne pas confondre avec le produit « montre ». */
function nab_strip_show(string $folded): string {
    return trim(preg_replace('/\b(montre|montrez|montres)[ -](moi|nous|m|leur)\b/', ' ', $folded) ?? $folded);
}

function nab_card(array $p): array {
    return [
        'product_id' => (int)$p['id'],
        'name' => nab_fix_text((string)$p['title']),
        'price' => (float)$p['priceValue'],
        'old_price' => (float)($p['oldPriceValue'] ?? 0) > (float)$p['priceValue'] ? (float)$p['oldPriceValue'] : null,
        'currency' => (string)$p['currency'],
        'stock' => (int)($p['stock'] ?? 0),
        'featured_photo' => (string)($p['images'][0] ?? ''),
        'image_url' => (string)($p['images'][0] ?? ''),
        'boutique' => (string)($p['boutiqueName'] ?? ''),
        'boutique_id' => (int)($p['boutiqueId'] ?? 0),
        'sku' => (string)($p['sku'] ?? ''),
        'category' => (string)($p['category'] ?? ''),
        'product_type' => '', 'style' => '', 'brand' => (string)($p['brandName'] ?? ''), 'gender' => '',
        'quality_score' => (int)($p['_quality'] ?? 0),
        'rating' => (float)($p['rating'] ?? 0),
        'reviews' => (int)($p['ratingCount'] ?? 0),
        'sold' => (int)($p['soldCount30d'] ?? 0),
        'relevance' => 0,
        'short_desc' => mb_substr(nab_fix_text(trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags((string)($p['description'] ?? '')), ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?? '')), 0, 220),
        'usd' => round((float)($p['_usdv'] ?? 0), 2),
        'price_label' => nab_price((float)$p['priceValue'], (string)$p['currency']), // dans la devise d'affichage du client
    ];
}

/** Recherche « intelligente » : produit demandé, sinon idées liées à l'occasion ou au destinataire. */
function nab_find(PDO $pdo, array $slots, int $limit, int $customerId, ?string &$explained = null): array {
    $explained = null;
    if ($slots['product'] !== '') {
        $found = nab_search($pdo, $slots['product'], $limit, $slots, $customerId);
        if ($found) return $found;
    }
    $ideas = [];
    if ($slots['occasion']) $ideas = NAB_OCCASIONS[$slots['occasion']];
    elseif ($slots['recipient']) $ideas = NAB_RECIPIENTS[$slots['recipient']];
    if (!$ideas) return [];
    $explained = implode(', ', array_slice($ideas, 0, 3));
    $merged = [];
    foreach ($ideas as $idea) {
        foreach (nab_search($pdo, $idea, 3, $slots + ['_strict_title' => true], $customerId) as $card) {
            if (!isset($merged[$card['product_id']])) $merged[$card['product_id']] = $card;
            if (count($merged) >= $limit) break 2;
        }
    }
    return array_values($merged);
}

// ── Faits de la plateforme (vérifiés dans le code de l'application) ───────────────────────────────────────────────
function nab_platform_facts(string $topic): string {
    $facts = [
        'payment' => "Vous pouvez payer :\n- **Mobile Money** : M-Pesa, Airtel Money, Orange Money ou Afrimoney (vous confirmez sur votre téléphone) ;\n- **carte bancaire** Visa ou Mastercard ;\n- votre **solde Nourú** ou vos **points de fidélité**, seuls ou complétés par Mobile Money.\nLe moyen de paiement se choisit à la dernière étape du panier.",
        'delivery' => "Deux options au moment de commander :\n- **livraison à domicile** : vous indiquez votre adresse (commune, quartier, avenue) ;\n- **retrait en point de retrait / en boutique** : vous récupérez le colis avec votre code de retrait.\nLe délai et les frais dépendent de la boutique et de votre zone : ils s'affichent sur la fiche produit et dans le panier avant de payer.",
        'return' => "Depuis **Mes commandes**, ouvrez la commande concernée et faites une **demande de retour ou de remboursement** en expliquant le motif. La boutique l'examine, et vous suivez l'avancement (accepté, refusé, remboursé) au même endroit. Gardez le produit dans son état d'origine.",
        'sell' => "Pour vendre sur Nourú :\n1. Créez votre compte, puis votre **boutique** depuis votre profil (choisissez le profil vendeur).\n2. La boutique est **vérifiée par l'équipe Nourú** : tant qu'elle est en attente de validation, ses produits ne sont pas visibles.\n3. Publiez vos produits avec de **vraies photos**, un prix exact, la catégorie et une description : ce sont ces fiches que la recherche met en avant.\nVous pouvez aussi créer des coupons, un programme de fidélité et faire des ventes en **Live**.",
        'coupon' => "Saisissez votre **code promo** dans le panier, au moment du récapitulatif : la réduction s'applique si le code est valable pour cette boutique et ce montant. Chaque boutique crée ses propres coupons.",
        'points' => "Les boutiques peuvent proposer un **programme de fidélité** : vos achats rapportent des points que vous utilisez ensuite comme réduction au moment de payer (option « points » dans le panier).",
        'account' => "Votre compte se gère depuis l'onglet **Compte** : connexion, informations personnelles, adresse de livraison, sécurité. En cas d'oubli, utilisez « Mot de passe oublié » sur l'écran de connexion.",
        'trust' => "Sur Nourú, les boutiques sont **vérifiées par l'équipe** avant que leurs produits soient visibles, les prix et stocks affichés sont ceux de la boutique, et le paiement passe par des moyens sécurisés (Mobile Money, carte). Vérifiez toujours la fiche produit, les avis et la boutique avant d'acheter.",
    ];
    return $facts[$topic] ?? '';
}

function nab_orders(PDO $pdo, int $customerId, string $ref = ''): array {
    if ($customerId <= 0 || !nouru_search_table_exists($pdo, 'tbl_payment')) return [];
    try {
        $sql = 'SELECT payment_id, payment_date, paid_amount, currency, payment_status, shipping_status, delivery_type, pickup_status FROM tbl_payment WHERE customer_id = ?';
        $params = [$customerId];
        if ($ref !== '') { $sql .= ' AND (payment_id = ? OR txnid = ?)'; $params[] = $ref; $params[] = $ref; }
        $st = $pdo->prepare($sql . ' ORDER BY payment_date DESC LIMIT 3');
        $st->execute($params);
        return $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } catch (Throwable $e) { return []; }
}

// ── Réponses ──────────────────────────────────────────────────────────────────────────────────────────────────────
function nab_list_products(array $products, int $n = 3): string {
    $lines = [];
    foreach (array_slice($products, 0, $n) as $p) {
        $extra = [];
        if (!empty($p['boutique'])) $extra[] = $p['boutique'];
        if ((int)$p['stock'] <= 0) $extra[] = 'épuisé pour le moment';
        elseif ((int)$p['stock'] <= 3) $extra[] = 'plus que ' . (int)$p['stock'] . ' en stock';
        $lines[] = '- **' . $p['name'] . '** — ' . nab_price((float)$p['price'], (string)$p['currency']) . ($extra ? ' (' . implode(', ', $extra) . ')' : '');
    }
    return implode("\n", $lines);
}

function nab_cheapest(array $products): ?array {
    $priced = array_values(array_filter($products, static fn($p) => ($p['usd'] ?? 0) > 0));
    if (count($priced) < 2) return null;
    usort($priced, static fn($a, $b) => $a['usd'] <=> $b['usd']);
    return $priced[0];
}

/** Question de suivi adaptée à ce qui manque encore dans la demande. */
function nab_follow_up(array $slots, string $seed): string {
    if ($slots['budget']['max'] === null && empty($slots['cheap'])) return nab_pick(['Vous avez un budget en tête ?', 'Quel budget voulez-vous y mettre ?', 'Je peux affiner selon votre budget : combien voulez-vous dépenser ?'], $seed);
    if (empty($slots['color'])) return nab_pick(['Une couleur préférée ?', 'Vous avez une couleur en tête ?'], $seed);
    if (empty($slots['gender'])) return 'C\'est pour homme, pour femme ou pour un enfant ?';
    return nab_pick(['Voulez-vous que je compare ces options ?', 'Je vous en montre d\'autres ?'], $seed);
}

function nab_describe_slots(array $slots): string {
    $parts = [];
    if (!empty($slots['color'])) $parts[] = 'en ' . $slots['color'];
    if (!empty($slots['gender'])) $parts[] = 'pour ' . $slots['gender'];
    if (!empty($slots['size'])) $parts[] = 'taille ' . $slots['size'];
    $b = $slots['budget'] ?? null;
    if ($b && $b['max'] !== null) $parts[] = 'à moins de ' . nab_money((float)$b['max'], (string)$b['currency']);
    if ($b && $b['min'] !== null && $b['max'] === null) $parts[] = 'à plus de ' . nab_money((float)$b['min'], (string)$b['currency']);
    return implode(', ', $parts);
}

/**
 * Point d'entrée du moteur local.
 * $ctx : customer_id ; $state : état de la conversation (query, slots, products, last_intent).
 * Retourne answer, products, suggestions, agent, state (à conserver), status.
 */
function nab_reply(PDO $pdo, string $message, array $state = [], array $ctx = []): array {
    $customerId = (int)($ctx['customer_id'] ?? 0);
    $seed = $message . '|' . (int)($state['turns'] ?? 0); // formulation qui varie au fil de la conversation
    $intent = nab_intent($message, $state);
    // « Cadeau pour ma mère » juste après une recherche de tenue : c'est une NOUVELLE demande, pas un affinage.
    if ($intent['type'] === 'refine' && ($intent['refine'] ?? '') === 'filter') {
        $fresh = nab_slots($message);
        if ($fresh['product'] !== '' || $fresh['occasion'] || $fresh['recipient']) $intent = ['type' => 'shopping'];
    }
    $out = ['answer' => '', 'products' => [], 'suggestions' => [], 'agent' => 'conversation', 'status' => 'ok', 'intent_type' => $intent['type']];
    $state['turns'] = (int)($state['turns'] ?? 0) + 1;
    $firstName = trim((string)($ctx['first_name'] ?? ''));
    $hello = $firstName !== '' ? ' ' . $firstName : '';

    switch ($intent['type']) {
        case 'greeting':
            $out['answer'] = nab_pick([
                "Bonjour$hello ! Je suis Nourú IA. Dites-moi ce que vous cherchez — un produit, une idée cadeau, une tenue pour une occasion — et je vous trouve les meilleures options sur Nourú.",
                "Mbote$hello ! Ravie de vous aider. Qu'est-ce qui vous ferait plaisir aujourd'hui ?",
                "Salut$hello ! Je peux chercher un produit, comparer des articles ou répondre à vos questions sur la livraison et le paiement. Par quoi on commence ?",
            ], $seed);
            $out['suggestions'] = ['Une tenue pour un mariage', 'Un téléphone pas trop cher', 'Comment payer ?'];
            break;
        case 'how_are_you':
            $out['answer'] = nab_pick(["Très bien, merci$hello ! Et vous ? Je suis prête à vous aider à trouver ce qu'il vous faut.", "Ça va bien, merci de demander ! Vous cherchez quelque chose en particulier aujourd'hui ?"], $seed);
            $out['suggestions'] = ['Montre-moi les tendances', 'Une idée cadeau', 'Des chaussures'];
            break;
        case 'thanks':
            $out['answer'] = nab_pick(['Avec plaisir ! Je reste là si vous avez besoin d\'autre chose.', 'Je vous en prie ! N\'hésitez pas si vous voulez comparer ou chercher autre chose.', 'Melesi na yo ! Bonne découverte sur Nourú.'], $seed);
            $out['suggestions'] = ['Chercher autre chose', 'Suivre ma commande'];
            break;
        case 'bye':
            $out['answer'] = nab_pick(['Au revoir et à bientôt sur Nourú !', 'Bonne journée ! Revenez quand vous voulez, je suis toujours là.'], $seed);
            break;
        case 'identity':
            $out['answer'] = "Je suis **Nourú IA**, l'assistante d'achat de Nourú. Je ne suis pas une personne : je cherche pour vous dans les produits réellement en vente sur la plateforme, je compare les prix et les boutiques, et je réponds à vos questions sur la commande, le paiement et la livraison. Je n'invente jamais un prix ou un stock : tout vient des fiches des boutiques.";
            $out['suggestions'] = ['Que peux-tu faire ?', 'Une idée cadeau pour ma mère', 'Comment se passe la livraison ?'];
            break;
        case 'capabilities':
            $out['answer'] = "Voici comment je peux vous aider :\n- **trouver un produit** en langage naturel : « une robe rouge pour un mariage à moins de 60 $ » ;\n- **affiner** ensuite : « moins cher », « en noir », « pour homme » ;\n- **comparer** plusieurs articles ;\n- vous donner des **idées** pour une occasion ou un cadeau ;\n- répondre sur le **paiement**, la **livraison**, les **retours** et le **suivi de commande** ;\n- aider les **vendeurs** à démarrer.\nVous pouvez aussi m'envoyer une **photo** d'un produit.";
            $out['suggestions'] = ['Une tenue pour un mariage', 'Comment vendre sur Nourú ?', 'Suivre ma commande'];
            break;
        case 'offtopic':
            $out['answer'] = nab_pick(["Je suis spécialisée dans le shopping sur Nourú, donc je ne suis pas la mieux placée pour ça. En revanche, si vous cherchez un produit ou avez une question sur une commande, je suis là !", "Ça sort un peu de mon domaine : je connais surtout les produits et les boutiques de Nourú. Je peux vous aider à trouver quelque chose ?"], $seed);
            $out['suggestions'] = ['Montre-moi les tendances', 'Une idée cadeau'];
            break;
        case 'human':
            $out['agent'] = 'support';
            $out['answer'] = "Je comprends. Pour un problème sur une commande, le plus rapide est d'écrire directement à la boutique depuis la fiche produit ou la commande (bouton **Message**) : elle voit votre commande. Pour une réclamation, ouvrez la commande dans **Mes commandes** puis faites une demande de retour ou de remboursement. Dites-moi ce qui s'est passé, je peux déjà vous orienter.";
            $out['suggestions'] = ['Suivre ma commande', 'Demander un remboursement'];
            break;
        case 'faq':
            $out['agent'] = in_array($intent['topic'], ['payment', 'coupon', 'points'], true) ? 'paiement' : ($intent['topic'] === 'delivery' ? 'livraison' : ($intent['topic'] === 'sell' ? 'business' : 'support'));
            $out['answer'] = nab_platform_facts($intent['topic']);
            $related = ['payment' => ['Comment se passe la livraison ?', 'Puis-je utiliser un code promo ?'], 'delivery' => ['Comment payer ?', 'Suivre ma commande'], 'return' => ['Suivre ma commande', 'Parler à la boutique'],
                'sell' => ['Comment publier un produit ?', 'Qu\'est-ce qu\'une boutique vérifiée ?'], 'coupon' => ['Comment payer ?', 'Mes points de fidélité'], 'points' => ['Puis-je utiliser un code promo ?', 'Comment payer ?'],
                'account' => ['Comment payer ?', 'Suivre ma commande'], 'trust' => ['Comment payer ?', 'Comment se passe la livraison ?']];
            $out['suggestions'] = $related[$intent['topic']] ?? [];
            break;
        case 'track':
            $out['agent'] = 'support';
            $ref = preg_match('/\b([0-9]{8,}|[A-Z0-9]{6,}-[A-Z0-9-]+)\b/i', $message, $mm) ? $mm[1] : '';
            if ($customerId <= 0) {
                $out['answer'] = "Pour retrouver votre commande, connectez-vous d'abord : vos commandes apparaissent ensuite dans **Compte → Mes commandes**, avec leur statut de paiement et de livraison. Je pourrai alors vous donner leur état ici.";
                $out['suggestions'] = ['Comment se passe la livraison ?'];
                break;
            }
            $orders = nab_orders($pdo, $customerId, $ref);
            if (!$orders) {
                $out['answer'] = $ref !== '' ? "Je ne trouve pas la commande **$ref** sur votre compte. Vérifiez la référence dans **Mes commandes**." : "Je ne vois pas encore de commande sur votre compte. Dès que vous en passerez une, je pourrai vous donner son état ici.";
                break;
            }
            $lines = [];
            foreach ($orders as $o) {
                $status = trim((string)$o['shipping_status']) ?: 'en préparation';
                $paid = trim((string)$o['payment_status']) ?: 'en attente';
                $lines[] = '- Commande **' . $o['payment_id'] . '** du ' . date('d/m/Y', strtotime((string)$o['payment_date']) ?: time()) . ' — paiement : ' . $paid . ', livraison : ' . $status
                    . ((float)$o['paid_amount'] > 0 ? ' (' . nab_money((float)$o['paid_amount'], (string)($o['currency'] ?: 'CDF')) . ')' : '');
            }
            $out['answer'] = (count($orders) > 1 ? "Voici vos dernières commandes :\n" : "Voici votre commande :\n") . implode("\n", $lines) . "\nLe détail et le suivi complet sont dans **Mes commandes**.";
            $out['suggestions'] = ['Demander un retour', 'Contacter la boutique'];
            break;
        case 'contact_shop':
            $out['agent'] = 'support';
            $out['answer'] = "Ouvrez la fiche du produit (ou la page de la boutique) et touchez **Message** : vous écrivez directement à la boutique, qui reçoit votre message avec le produit concerné. Pour une commande déjà passée, écrivez-lui depuis **Mes commandes** : elle voit tout de suite de quelle commande il s'agit.";
            $out['suggestions'] = ['Suivre ma commande', 'Demander un remboursement'];
            break;
        case 'restart':
            $state = ['turns' => $state['turns']];
            $out['answer'] = nab_pick(['Bien sûr ! Qu\'est-ce que vous cherchez maintenant ?', 'Avec plaisir. Dites-moi ce qui vous ferait envie, je m\'en occupe.'], $seed);
            $out['suggestions'] = ['Des chaussures', 'Un téléphone', 'Une idée cadeau', 'Montre-moi les tendances'];
            break;
        case 'gift_who':
            $out['agent'] = 'shopping';
            $out['answer'] = nab_pick(['Bonne idée ! C\'est pour qui ? Dites-moi aussi l\'occasion et votre budget si vous voulez, je vous propose les meilleures idées.', 'Avec plaisir ! Pour qui est le cadeau, et pour quelle occasion ?'], $seed);
            $out['suggestions'] = ['Pour ma mère', 'Pour mon mari', 'Pour ma femme', 'Pour un enfant'];
            break;
        case 'trends':
            $out['agent'] = 'shopping';
            $pool = shr_products($pdo, $customerId, '', 150)['products'];
            $deals = array_values(array_filter($pool, static fn($p) => (int)($p['stock'] ?? 0) > 0 && ((float)($p['discountPercent'] ?? 0) > 0 || !empty($p['oldPrice']))));
            $wantDeals = (bool)preg_match('/ (offre|offres|promo|promos|promotion|promotions|bons plans) /', ' ' . nab_fold($message) . ' ');
            $pick = $wantDeals && $deals ? shr_sort($deals, '_trend', 6) : shr_diversify($pool, '_context', 6, shr_personal_seed($customerId, (string)($ctx['session_key'] ?? '')), 0.15);
            $out['products'] = array_map(static fn($p) => nab_card($p + ['_usdv' => nouru_search_to_usd((float)$p['priceValue'], (string)$p['currency'])]), $pick);
            $out['answer'] = ($wantDeals && $deals ? "Voici les meilleures offres du moment :\n" : nab_pick(["Voici ce qui plaît en ce moment sur Nourú :\n", "Les produits qui ont la cote en ce moment :\n"], $seed)) . nab_list_products($out['products'], 3) . "\nUn de ces articles vous intéresse, ou vous cherchez quelque chose de précis ?";
            $out['suggestions'] = ['Le premier', 'Moins cher', 'Compare-les'];
            $state['products'] = array_map(static fn($p) => (int)$p['product_id'], $out['products']);
            $state['slots'] = nab_slots('');
            $state['query'] = '';
            break;
        case 'similar':
            $out['agent'] = 'shopping';
            $sourceId = (int)($state['products'][0] ?? 0);
            $src = $sourceId ? $pdo->query('SELECT p_id, p_name, p_current_price, product_currency AS currency, tcat_id, mcat_id, ecat_id, nom_boutique FROM tbl_product WHERE p_id = ' . $sourceId)->fetch(PDO::FETCH_ASSOC) : null;
            $cands = $src ? $pdo->query('SELECT p.p_id, p.p_name, p.p_current_price, p.product_currency AS currency, p.tcat_id, p.mcat_id, p.ecat_id, p.nom_boutique FROM tbl_product p
                    JOIN nouru_product_search_index i ON i.product_id = p.p_id AND i.is_public = 1
                    WHERE p.p_id <> ' . $sourceId . ' AND (p.mcat_id = ' . (int)$src['mcat_id'] . ' OR p.tcat_id = ' . (int)$src['tcat_id'] . ') LIMIT 60')->fetchAll(PDO::FETCH_ASSOC) : [];
            $related = $src ? shr_rank_related($pdo, $src, $cands, $customerId, (string)($ctx['session_key'] ?? ''), 6) : [];
            $cards = nab_search_by_ids($pdo, array_map(static fn($r) => (int)$r['p_id'], $related), $customerId);
            if (!$cards) { $out['answer'] = "Je n'ai pas trouvé de produit vraiment proche de celui-ci pour le moment. Voulez-vous que je cherche autre chose ?"; break; }
            $out['products'] = $cards;
            $out['answer'] = 'Voici des produits proches de **' . nab_fix_text((string)$src['p_name']) . "** :\n" . nab_list_products($cards, 3) . "\nL'un d'eux vous plaît ?";
            $out['suggestions'] = ['Le premier', 'Compare-les', 'Moins cher'];
            $state['products'] = array_map(static fn($p) => (int)$p['product_id'], $cards);
            break;
        case 'pick':
            $index = preg_match('/(deuxieme|second|seconde|2e)/', nab_fold($message)) ? 1 : (preg_match('/(troisieme|3e)/', nab_fold($message)) ? 2 : (preg_match('/dernier/', nab_fold($message)) ? -1 : 0));
            $ids = $state['products'] ?? [];
            $id = $index === -1 ? end($ids) : ($ids[$index] ?? null);
            $cards = $id ? nab_search_by_ids($pdo, [(int)$id], $customerId) : [];
            if (!$cards) { $out['answer'] = "Je ne retrouve pas ce produit dans notre échange. Pouvez-vous me redire lequel vous intéresse ?"; break; }
            $p = $cards[0];
            $out['agent'] = 'shopping';
            $out['products'] = $cards;
            $out['answer'] = '**' . $p['name'] . '** — ' . nab_price((float)$p['price'], (string)$p['currency']) . ($p['boutique'] ? ', chez ' . $p['boutique'] : '') . '.'
                . ($p['short_desc'] !== '' ? "\n" . $p['short_desc'] : '')
                . "\n" . ((int)$p['stock'] > 0 ? ((int)$p['stock'] <= 3 ? 'Attention, il n\'en reste que ' . (int)$p['stock'] . '.' : 'Il est en stock.') : 'Il est épuisé pour le moment.')
                . ' Ouvrez la fiche pour voir les photos, la livraison et commander.';
            $out['suggestions'] = ['Des produits similaires', 'Moins cher', 'Comment se passe la livraison ?'];
            break;
        case 'compare':
            $cards = nab_search_by_ids($pdo, array_slice($state['products'] ?? [], 0, 4), $customerId);
            if (count($cards) < 2) { $out['answer'] = "Il me faut au moins deux produits pour comparer. Cherchons d'abord ce qui vous intéresse !"; break; }
            usort($cards, static fn($a, $b) => $a['usd'] <=> $b['usd']);
            $out['agent'] = 'shopping';
            $out['products'] = $cards;
            $best = $cards;
            usort($best, static fn($a, $b) => [$b['rating'], $b['quality_score']] <=> [$a['rating'], $a['quality_score']]);
            $out['answer'] = "Voici la comparaison, du moins cher au plus cher :\n" . nab_list_products($cards, 4)
                . "\nLe plus économique est **" . $cards[0]['name'] . '**.' . ($best[0]['rating'] > 0 ? ' Le mieux noté est **' . $best[0]['name'] . '**.' : '')
                . ' Ouvrez les fiches pour comparer les photos et la livraison.';
            $out['suggestions'] = ['Le premier', 'Moins cher', 'D\'autres modèles'];
            break;
        case 'refine':
        case 'shopping':
        default:
            $out['agent'] = 'shopping';
            $slots = nab_slots($message);
            $isRefine = $intent['type'] === 'refine';
            if ($isRefine) {
                // On garde la recherche précédente et on ajoute le nouveau critère.
                $prev = $state['slots'] ?? [];
                foreach (['color', 'gender', 'size', 'occasion', 'recipient'] as $k) if (empty($slots[$k]) && !empty($prev[$k])) $slots[$k] = $prev[$k];
                if ($slots['budget']['max'] === null && !empty($prev['budget']['max'])) $slots['budget'] = $prev['budget'];
                if ($slots['product'] === '') { $slots['product'] = (string)($prev['product'] ?? ''); $slots['product_display'] = (string)($prev['product_display'] ?? $slots['product']); }
                if (($intent['refine'] ?? '') === 'cheaper') {
                    $slots['cheap'] = true;
                    $prevPrices = array_column(nab_search_by_ids($pdo, $state['products'] ?? [], $customerId), 'usd');
                    if ($prevPrices) { $slots['budget'] = ['min' => null, 'max' => round(min($prevPrices) + (max($prevPrices) - min($prevPrices)) * 0.5, 2), 'currency' => 'USD']; }
                }
                if (($intent['refine'] ?? '') === 'premium') { $slots['premium'] = true; $slots['cheap'] = false; }
            }
            if ($slots['product'] === '' && !$slots['occasion'] && !$slots['recipient']) {
                // Demande trop vague : on demande une précision et on montre ce qui plaît en ce moment.
                $trend = shr_products($pdo, $customerId, '', 120);
                $top = shr_diversify($trend['products'], '_context', 4, shr_personal_seed($customerId, (string)($ctx['session_key'] ?? '')), 0.2);
                $out['products'] = array_map('nab_card', $top);
                $out['answer'] = nab_pick(["Avec plaisir ! Pour bien vous conseiller, dites-m'en un peu plus : quel type de produit, pour quelle occasion, et quel budget ? En attendant, voici ce qui plaît en ce moment sur Nourú :", "Je vous aide volontiers. Vous cherchez plutôt de la mode, un téléphone, quelque chose pour la maison ? Voici déjà quelques produits populaires :"], $seed);
                $out['suggestions'] = ['Des chaussures', 'Un téléphone', 'Une idée cadeau', 'Une tenue pour un mariage'];
                $state['slots'] = $slots;
                break;
            }
            $explained = null;
            $products = nab_find($pdo, $slots, 8, $customerId, $explained);
            $relaxed = '';
            if (!$products && ($slots['color'] || $slots['budget']['max'] !== null || $slots['gender'])) {
                // Rien avec tous les critères : on relâche couleur / budget / genre et on le dit.
                $loose = $slots;
                $dropped = [];
                if ($loose['color']) { $dropped[] = 'la couleur ' . $loose['color']; $loose['color'] = null; }
                if ($loose['budget']['max'] !== null) { $dropped[] = 'le budget'; $loose['budget'] = ['min' => null, 'max' => null, 'currency' => null]; }
                if ($loose['gender']) { $dropped[] = 'le genre'; $loose['gender'] = null; }
                $products = nab_find($pdo, $loose, 8, $customerId, $explained);
                if ($products) $relaxed = 'Je n\'ai rien trouvé avec ' . implode(' et ', $dropped) . ' exactement, voici les options les plus proches :';
                $out['relaxed_budget'] = in_array('le budget', $dropped, true) && $products;
            }
            $what = $slots['product'] !== '' ? ($slots['product_display'] ?? $slots['product']) : ($slots['occasion'] ? 'votre ' . $slots['occasion'] : 'un cadeau pour ' . (['mere' => 'votre mère', 'maman' => 'votre maman', 'pere' => 'votre père', 'papa' => 'votre papa', 'femme' => 'votre femme', 'epouse' => 'votre épouse', 'mari' => 'votre mari', 'enfant' => 'un enfant', 'bebe' => 'un bébé', 'ami' => 'un ami', 'amie' => 'une amie', 'copine' => 'votre copine', 'copain' => 'votre copain'][$slots['recipient'] ?? ''] ?? 'un proche'));
            $criteria = nab_describe_slots($slots);
            if (!$products) {
                $out['status'] = 'no_match';
                $out['answer'] = "Je n'ai trouvé aucun produit correspondant à **" . $what . "**" . ($criteria ? ' (' . $criteria . ')' : '') . " sur Nourú pour le moment. "
                    . "Essayez un mot plus simple ou une autre catégorie — ou décrivez-moi l'usage, je chercherai autrement.";
                $out['suggestions'] = ['Montre-moi les tendances', 'Des chaussures', 'Un téléphone'];
                $state['slots'] = $slots;
                $state['products'] = [];
                break;
            }
            $count = count($products);
            if ($relaxed !== '') $intro = $relaxed;
            elseif ($explained) $intro = nab_pick(["Pour $what, je vous propose de regarder du côté de : $explained. Voici ce que j'ai trouvé :", "Bonne idée ! Pour $what, voici des articles qui conviennent bien ($explained) :"], $seed);
            elseif ($isRefine && ($intent['refine'] ?? '') === 'cheaper') $intro = nab_pick(['Voici des options plus abordables :', 'D\'accord, voici moins cher :'], $seed);
            elseif ($isRefine) $intro = 'Voici la sélection mise à jour' . ($criteria ? ' (' . $criteria . ')' : '') . ' :';
            else $intro = nab_pick(["J'ai trouvé $count produit" . ($count > 1 ? 's' : '') . " pour « $what »" . ($criteria ? ' (' . $criteria . ')' : '') . '. Mes meilleurs choix :',
                "Voici ce que Nourú propose pour « $what »" . ($criteria ? ' (' . $criteria . ')' : '') . ' :',
                "Bonne nouvelle, il y a $count option" . ($count > 1 ? 's' : '') . ' pour « ' . $what . ' ». Les plus intéressantes :'], $seed);
            $lines = nab_list_products($products, 3);
            $cheap = nab_cheapest($products);
            $note = $cheap && $count > 1 ? "\nLe moins cher : **" . $cheap['name'] . '** à ' . nab_price((float)$cheap['price'], (string)$cheap['currency']) . '.' : '';
            $out['answer'] = $intro . "\n" . $lines . $note . "\n" . nab_follow_up($slots, $seed);
            $out['products'] = $products;
            $out['suggestions'] = array_values(array_filter([
                'Moins cher',
                $slots['color'] ? null : 'En noir',
                $slots['gender'] ? null : 'Pour homme',
                $count > 1 ? 'Compare-les' : null,
                'Le premier',
            ]));
            $state['slots'] = $slots;
            $state['query'] = $slots['product'];
            $state['products'] = array_map(static fn($p) => (int)$p['product_id'], $products);
            break;
    }
    $state['last_intent'] = $intent['type'];
    $out['state'] = $state;
    return $out;
}

function nab_search_by_ids(PDO $pdo, array $ids, int $customerId): array {
    $ids = array_values(array_filter(array_map('intval', $ids)));
    if (!$ids) return [];
    $rows = shr_products($pdo, $customerId, '', 100, [], [], $ids)['products'];
    $byId = [];
    foreach ($rows as $p) $byId[(int)$p['id']] = $p + ['_usdv' => nouru_search_to_usd((float)$p['priceValue'], (string)$p['currency'])];
    $out = [];
    foreach ($ids as $id) if (isset($byId[$id])) $out[] = nab_card($byId[$id]);
    return $out;
}
