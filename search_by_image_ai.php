<?php
header('Content-Type: application/json; charset=utf-8');
error_reporting(E_ALL);
ini_set('display_errors', 0);

// Connexion à la base de données
$dbhost = 'localhost';
$dbname = 'kimrah';
$dbuser = 'root';
$dbpass = '';

try {
    $pdo = new PDO("mysql:host={$dbhost};dbname={$dbname};charset=utf8mb4", $dbuser, $dbpass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $exception) {
    error_log('DB connection error: ' . $exception->getMessage());
    echo json_encode(['success' => false, 'error' => 'Erreur de connexion à la base de données']);
    exit;
}

$response = ['success' => false, 'keyword' => '', 'products' => []];

// Récupérer la description du produit
$description = isset($_POST['description']) ? trim($_POST['description']) : '';

// Variables pour stocker les données d'analyse
$keywords = [];
$dominantColors = [];
$imagePath = '';

// Traiter l'image si elle existe
if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
    $imageTmpPath = $_FILES['image']['tmp_name'];
    $imageName = $_FILES['image']['name'];
    $imageSize = $_FILES['image']['size'];
    $imageType = $_FILES['image']['type'];
    
    // Vérifier le type d'image
    $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    if (!in_array($imageType, $allowedTypes)) {
        echo json_encode(['success' => false, 'error' => 'Type de fichier non autorisé']);
        exit;
    }
    
    // Vérifier la taille (max 10MB)
    if ($imageSize > 10 * 1024 * 1024) {
        echo json_encode(['success' => false, 'error' => 'Fichier trop volumineux (max 10MB)']);
        exit;
    }
    
    // Créer un dossier pour les uploads temporaires
    $uploadDir = 'boutique/admin_fin/assets/uploads/temp_search/';
    if (!file_exists($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }
    
    // Générer un nom unique pour l'image
    $fileExtension = pathinfo($imageName, PATHINFO_EXTENSION);
    $newFileName = 'search_' . time() . '_' . uniqid() . '.' . $fileExtension;
    $destPath = $uploadDir . $newFileName;
    
    // Déplacer le fichier uploadé
    if (move_uploaded_file($imageTmpPath, $destPath)) {
        $imagePath = $destPath;
        
        // Essayer analyse Python avancée
        $pythonResult = analyzeImageWithPython($destPath);
        
        if ($pythonResult['success'] && !empty($pythonResult['keywords'])) {
            // Python a réussi
            $keywords = array_merge($keywords, $pythonResult['keywords']);
            
            // Utiliser les couleurs détectées par Python
            if (!empty($pythonResult['colors'])) {
                foreach ($pythonResult['colors'] as $colorInfo) {
                    if (isset($colorInfo['name'])) {
                        $keywords[] = $colorInfo['name'];
                    }
                }
            }
            
            // Ajouter les objets détectés
            if (!empty($pythonResult['objects'])) {
                foreach ($pythonResult['objects'] as $obj) {
                    if ($obj['confidence'] > 0.1) {
                        $keywords[] = $obj['label'];
                    }
                }
            }
        } else {
            // Fallback sur méthode PHP
            $keywords = array_merge($keywords, extractKeywordsFromImageName($imageName));
            $dominantColors = getDominantColors($destPath);
        }
    } else {
        echo json_encode(['success' => false, 'error' => 'Erreur lors de l\'upload de l\'image']);
        exit;
    }
}

// Traiter la description avec IA
if (!empty($description)) {
    $aiKeywords = analyzeDescriptionWithAI($description);
    $keywords = array_merge($keywords, $aiKeywords);
}

// Si on n'a ni image ni description
if (empty($keywords) && empty($dominantColors) && empty($description)) {
    echo json_encode(['success' => false, 'error' => 'Veuillez fournir une image ou une description']);
    exit;
}

// Rechercher des produits similaires dans la base de données
$products = searchSimilarProductsAdvanced($pdo, $keywords, $dominantColors, $description);

if (!empty($products)) {
    $response['success'] = true;
    $response['products'] = $products;
    $response['keyword'] = !empty($keywords) ? implode(' ', array_unique($keywords)) : $description;
} else {
    // Si aucun produit trouvé, chercher des produits populaires
    $popularProducts = getPopularProducts($pdo, 20);
    $response['success'] = true;
    $response['products'] = $popularProducts;
    $response['keyword'] = !empty($keywords) ? implode(' ', array_unique($keywords)) : 'produits similaires';
    $response['message'] = 'Aucun produit exact trouvé, voici des suggestions populaires';
}

// Nettoyer les anciens fichiers temporaires (plus de 1 heure)
cleanOldTempFiles($uploadDir, 3600);

echo json_encode($response, JSON_UNESCAPED_UNICODE);
exit;

// ==================== FONCTIONS IA AVANCÉES ====================

/**
 * Appelle Python pour analyse d'image avancée
 */
function analyzeImageWithPython($imagePath) {
    try {
        // Chemin vers le script Python
        $pythonScript = __DIR__ . '/ai_image_analyzer.py';
        
        if (!file_exists($pythonScript)) {
            error_log('Script Python non trouvé: ' . $pythonScript);
            return ['success' => false, 'keywords' => []];
        }
        
        // Convertir le chemin Windows en chemin absolu
        $imagePath = str_replace('/', DIRECTORY_SEPARATOR, $imagePath);
        $imagePath = realpath($imagePath);
        
        if (!$imagePath || !file_exists($imagePath)) {
            error_log('Image non trouvée pour Python: ' . $imagePath);
            return ['success' => false, 'keywords' => []];
        }
        
        // Exécuter Python
        $command = 'python "' . $pythonScript . '" "' . $imagePath . '" 2>&1';
        $output = shell_exec($command);
        
        if (empty($output)) {
            error_log('Python ne retourne rien. Vérifiez l\'installation.');
            return ['success' => false, 'keywords' => []];
        }
        
        // Parser le JSON
        $result = json_decode($output, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            error_log('Erreur JSON Python: ' . $output);
            return ['success' => false, 'keywords' => []];
        }
        
        return $result;
        
    } catch (Exception $e) {
        error_log('Erreur Python image: ' . $e->getMessage());
        return ['success' => false, 'keywords' => []];
    }
}

/**
 * Appelle Python pour analyse de texte NLP avancée
 */
function analyzeTextWithPython($text) {
    try {
        // Chemin vers le script Python
        $pythonScript = __DIR__ . '/ai_text_analyzer.py';
        
        if (!file_exists($pythonScript)) {
            error_log('Script Python texte non trouvé');
            return ['success' => false, 'keywords' => []];
        }
        
        // Échapper le texte pour la ligne de commande
        $text = addslashes($text);
        
        // Exécuter Python
        $command = 'python "' . $pythonScript . '" "' . $text . '" 2>&1';
        $output = shell_exec($command);
        
        if (empty($output)) {
            error_log('Python texte ne retourne rien');
            return ['success' => false, 'keywords' => []];
        }
        
        // Parser le JSON
        $result = json_decode($output, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            error_log('Erreur JSON Python texte: ' . $output);
            return ['success' => false, 'keywords' => []];
        }
        
        return $result;
        
    } catch (Exception $e) {
        error_log('Erreur Python texte: ' . $e->getMessage());
        return ['success' => false, 'keywords' => []];
    }
}

/**
 * Analyse intelligente de la description avec IA
 * Utilise Python si disponible, sinon PHP
 */
function analyzeDescriptionWithAI($description) {
    // Essayer Python d'abord
    $pythonResult = analyzeTextWithPython($description);
    
    if ($pythonResult['success'] && !empty($pythonResult['keywords'])) {
        // Python a réussi, utiliser ses résultats
        $keywords = $pythonResult['keywords'];
        
        // Ajouter aussi les catégories détectées
        if (!empty($pythonResult['brands'])) {
            $keywords = array_merge($keywords, $pythonResult['brands']);
        }
        if (!empty($pythonResult['colors'])) {
            $keywords = array_merge($keywords, $pythonResult['colors']);
        }
        if (!empty($pythonResult['product_types'])) {
            $keywords = array_merge($keywords, $pythonResult['product_types']);
        }
        
        return array_unique($keywords);
    }
    
    // Fallback sur analyse PHP
    $keywords = [];
    $description = strtolower($description);
    
    // Dictionnaire de marques populaires
    $brands = [
        'samsung', 'apple', 'iphone', 'nike', 'adidas', 'puma', 'zara', 'h&m', 
        'gucci', 'prada', 'louis vuitton', 'chanel', 'dior', 'versace',
        'hp', 'dell', 'lenovo', 'asus', 'acer', 'sony', 'lg', 'xiaomi',
        'huawei', 'oppo', 'vivo', 'realme', 'oneplus', 'motorola'
    ];
    
    // Dictionnaire de couleurs en français
    $colors = [
        'noir' => ['noir', 'noire', 'black'],
        'blanc' => ['blanc', 'blanche', 'white'],
        'rouge' => ['rouge', 'red'],
        'bleu' => ['bleu', 'bleue', 'blue'],
        'vert' => ['vert', 'verte', 'green'],
        'jaune' => ['jaune', 'yellow'],
        'rose' => ['rose', 'pink'],
        'violet' => ['violet', 'violette', 'purple'],
        'orange' => ['orange'],
        'gris' => ['gris', 'grise', 'gray', 'grey'],
        'marron' => ['marron', 'brown'],
        'beige' => ['beige'],
        'doré' => ['doré', 'dorée', 'gold', 'or'],
        'argenté' => ['argenté', 'argentée', 'silver', 'argent']
    ];
    
    // Dictionnaire de types de produits
    $productTypes = [
        // Électronique
        'téléphone' => ['téléphone', 'telephone', 'smartphone', 'mobile', 'phone', 'portable'],
        'ordinateur' => ['ordinateur', 'pc', 'laptop', 'computer'],
        'tablette' => ['tablette', 'tablet', 'ipad'],
        'montre' => ['montre', 'watch'],
        'écouteurs' => ['écouteurs', 'écouteur', 'casque', 'airpods', 'earbuds', 'headphone'],
        'chargeur' => ['chargeur', 'charger', 'cable'],
        'powerbank' => ['powerbank', 'batterie externe'],
        
        // Vêtements
        'robe' => ['robe', 'dress'],
        'pantalon' => ['pantalon', 'jean', 'pants'],
        'chemise' => ['chemise', 'shirt'],
        't-shirt' => ['t-shirt', 'tshirt', 'tee-shirt'],
        'pull' => ['pull', 'sweater', 'pullover'],
        'veste' => ['veste', 'jacket', 'blouson'],
        'manteau' => ['manteau', 'coat'],
        'jupe' => ['jupe', 'skirt'],
        'short' => ['short', 'bermuda'],
        
        // Chaussures
        'chaussures' => ['chaussures', 'chaussure', 'shoes', 'shoe'],
        'baskets' => ['baskets', 'basket', 'sneakers', 'tennis'],
        'sandales' => ['sandales', 'sandale', 'sandals'],
        'bottes' => ['bottes', 'botte', 'boots'],
        'talons' => ['talons', 'talon', 'heels'],
        
        // Accessoires
        'sac' => ['sac', 'bag', 'sacoche'],
        'ceinture' => ['ceinture', 'belt'],
        'chapeau' => ['chapeau', 'hat', 'casquette', 'cap'],
        'lunettes' => ['lunettes', 'glasses', 'sunglasses'],
        'bijoux' => ['bijoux', 'bijou', 'jewelry', 'collier', 'bracelet', 'bague'],
        
        // Maison
        'lampe' => ['lampe', 'lamp', 'lumière'],
        'coussin' => ['coussin', 'pillow'],
        'tapis' => ['tapis', 'carpet', 'rug'],
        'rideau' => ['rideau', 'curtain']
    ];
    
    // Caractéristiques
    $characteristics = [
        'grand' => ['grand', 'grande', 'gros', 'grosse', 'large', 'big'],
        'petit' => ['petit', 'petite', 'mini', 'small'],
        'long' => ['long', 'longue'],
        'court' => ['court', 'courte', 'short'],
        'léger' => ['léger', 'légère', 'light'],
        'lourd' => ['lourd', 'lourde', 'heavy'],
        'moderne' => ['moderne', 'modern', 'contemporain'],
        'classique' => ['classique', 'classic'],
        'sport' => ['sport', 'sportif', 'sportive'],
        'élégant' => ['élégant', 'élégante', 'elegant', 'chic'],
        'casual' => ['casual', 'décontracté', 'décontractée'],
        'luxe' => ['luxe', 'luxury', 'premium', 'haut de gamme']
    ];
    
    // Occasions
    $occasions = [
        'soirée' => ['soirée', 'soir', 'evening', 'party', 'fête'],
        'mariage' => ['mariage', 'wedding'],
        'travail' => ['travail', 'bureau', 'work', 'office'],
        'plage' => ['plage', 'beach', 'mer'],
        'sport' => ['sport', 'gym', 'fitness', 'running']
    ];
    
    // Extraire les marques
    foreach ($brands as $brand) {
        if (stripos($description, $brand) !== false) {
            $keywords[] = $brand;
        }
    }
    
    // Extraire les couleurs
    foreach ($colors as $color => $variations) {
        foreach ($variations as $variation) {
            if (stripos($description, $variation) !== false) {
                $keywords[] = $color;
                break;
            }
        }
    }
    
    // Extraire les types de produits
    foreach ($productTypes as $type => $variations) {
        foreach ($variations as $variation) {
            if (stripos($description, $variation) !== false) {
                $keywords[] = $type;
                // Ajouter aussi les variations
                foreach ($variations as $v) {
                    $keywords[] = $v;
                }
                break;
            }
        }
    }
    
    // Extraire les caractéristiques
    foreach ($characteristics as $char => $variations) {
        foreach ($variations as $variation) {
            if (stripos($description, $variation) !== false) {
                $keywords[] = $char;
                break;
            }
        }
    }
    
    // Extraire les occasions
    foreach ($occasions as $occasion => $variations) {
        foreach ($variations as $variation) {
            if (stripos($description, $variation) !== false) {
                $keywords[] = $occasion;
                break;
            }
        }
    }
    
    // Nettoyer et dédupliquer
    $keywords = array_unique($keywords);
    $keywords = array_filter($keywords);
    
    return $keywords;
}

/**
 * Recherche avancée avec scoring intelligent
 */
function searchSimilarProductsAdvanced($pdo, $keywords, $colors, $description, $limit = 20) {
    try {
        $products = [];
        $conditions = [];
        $params = [];
        
        // Construire la requête de recherche
        if (!empty($keywords)) {
            $keywordConditions = [];
            foreach ($keywords as $index => $keyword) {
                $keywordConditions[] = "(p.p_name LIKE :keyword{$index} OR p.p_description LIKE :keyword{$index} OR p.p_short_description LIKE :keyword{$index})";
                $params["keyword{$index}"] = "%{$keyword}%";
            }
            $conditions[] = '(' . implode(' OR ', $keywordConditions) . ')';
        }
        
        // Recherche par description directe
        if (!empty($description)) {
            // Nettoyer la description
            $cleanDesc = preg_replace('/[^a-zA-Z0-9\s\-àâäéèêëïîôùûüÿçÀÂÄÉÈÊËÏÎÔÙÛÜŸÇ]/', ' ', $description);
            $words = explode(' ', $cleanDesc);
            $words = array_filter($words, function($word) {
                return strlen($word) > 2; // Mots de plus de 2 caractères
            });
            
            if (!empty($words)) {
                $descConditions = [];
                foreach ($words as $index => $word) {
                    $descConditions[] = "(p.p_name LIKE :desc{$index} OR p.p_description LIKE :desc{$index})";
                    $params["desc{$index}"] = "%{$word}%";
                }
                $conditions[] = '(' . implode(' OR ', $descConditions) . ')';
            }
        }
        
        // Si on a des conditions, faire la recherche
        if (!empty($conditions)) {
            $whereClause = implode(' OR ', $conditions);
            
            $query = "
                SELECT DISTINCT
                    p.p_id,
                    p.p_name,
                    p.p_featured_photo,
                    p.p_current_price,
                    p.p_old_price,
                    p.p_qty,
                    p.p_total_view,
                    tcat.tcat_name,
                    s.nom_boutique,
                    s.logo as boutique_logo
                FROM tbl_product p
                LEFT JOIN tbl_top_category tcat ON p.tcat_id = tcat.tcat_id
                LEFT JOIN tbl_settings s ON p.id_proprietaire = s.id
                WHERE p.p_is_active = 1 
                AND p.p_qty > 0
                AND ({$whereClause})
                ORDER BY 
                    p.p_total_view DESC,
                    p.p_id DESC
                LIMIT {$limit}
            ";
            
            $stmt = $pdo->prepare($query);
            
            // Bind parameters
            foreach ($params as $key => $value) {
                $stmt->bindValue(":{$key}", $value, PDO::PARAM_STR);
            }
            
            $stmt->execute();
            $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
        
        return $products;
        
    } catch (PDOException $e) {
        error_log('Erreur recherche produits: ' . $e->getMessage());
        return [];
    }
}

/**
 * Obtenir des produits populaires comme fallback
 */
function getPopularProducts($pdo, $limit = 20) {
    try {
        $query = "
            SELECT DISTINCT
                p.p_id,
                p.p_name,
                p.p_featured_photo,
                p.p_current_price,
                p.p_old_price,
                p.p_qty,
                p.p_total_view,
                tcat.tcat_name,
                s.nom_boutique,
                s.logo as boutique_logo
            FROM tbl_product p
            LEFT JOIN tbl_top_category tcat ON p.tcat_id = tcat.tcat_id
            LEFT JOIN tbl_settings s ON p.id_proprietaire = s.id
            WHERE p.p_is_active = 1 
            AND p.p_qty > 0
            ORDER BY p.p_total_view DESC, p.p_id DESC
            LIMIT :limit
        ";
        
        $stmt = $pdo->prepare($query);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
        
    } catch (PDOException $e) {
        error_log('Erreur produits populaires: ' . $e->getMessage());
        return [];
    }
}

/**
 * Extraire les mots-clés du nom de fichier
 */
function extractKeywordsFromImageName($imageName) {
    $name = pathinfo($imageName, PATHINFO_FILENAME);
    $name = strtolower($name);
    
    // Remplacer les caractères spéciaux par des espaces
    $name = preg_replace('/[^a-z0-9\s]/', ' ', $name);
    
    // Mots-clés courants à rechercher
    $commonKeywords = [
        'phone', 'smartphone', 'iphone', 'samsung', 'huawei',
        'laptop', 'computer', 'pc', 'macbook',
        'shoes', 'chaussures', 'sneakers', 'nike', 'adidas',
        'dress', 'robe', 'shirt', 'chemise', 't-shirt',
        'watch', 'montre', 'bag', 'sac'
    ];
    
    $keywords = [];
    foreach ($commonKeywords as $keyword) {
        if (strpos($name, $keyword) !== false) {
            $keywords[] = $keyword;
        }
    }
    
    // Diviser le nom en mots
    $words = explode(' ', $name);
    $words = array_filter($words, function($word) {
        return strlen($word) > 3; // Garder les mots de plus de 3 caractères
    });
    
    $keywords = array_merge($keywords, $words);
    
    return array_unique($keywords);
}

/**
 * Extraire les couleurs dominantes de l'image
 */
function getDominantColors($imagePath, $numColors = 3) {
    try {
        // Créer l'image selon le type
        $imageInfo = getimagesize($imagePath);
        $imageType = $imageInfo[2];
        
        switch ($imageType) {
            case IMAGETYPE_JPEG:
                $image = imagecreatefromjpeg($imagePath);
                break;
            case IMAGETYPE_PNG:
                $image = imagecreatefrompng($imagePath);
                break;
            case IMAGETYPE_GIF:
                $image = imagecreatefromgif($imagePath);
                break;
            default:
                return [];
        }
        
        // Redimensionner pour améliorer les performances
        $width = imagesx($image);
        $height = imagesy($image);
        $newWidth = 100;
        $newHeight = intval($height * ($newWidth / $width));
        
        $resized = imagecreatetruecolor($newWidth, $newHeight);
        imagecopyresampled($resized, $image, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
        
        // Compter les couleurs
        $colors = [];
        for ($x = 0; $x < $newWidth; $x++) {
            for ($y = 0; $y < $newHeight; $y++) {
                $rgb = imagecolorat($resized, $x, $y);
                $r = ($rgb >> 16) & 0xFF;
                $g = ($rgb >> 8) & 0xFF;
                $b = $rgb & 0xFF;
                
                // Arrondir les couleurs pour grouper les similaires
                $r = round($r / 50) * 50;
                $g = round($g / 50) * 50;
                $b = round($b / 50) * 50;
                
                $colorKey = "$r,$g,$b";
                
                if (!isset($colors[$colorKey])) {
                    $colors[$colorKey] = 0;
                }
                $colors[$colorKey]++;
            }
        }
        
        // Trier par fréquence
        arsort($colors);
        
        // Prendre les N couleurs les plus fréquentes
        $dominantColors = array_slice(array_keys($colors), 0, $numColors);
        
        imagedestroy($image);
        imagedestroy($resized);
        
        return $dominantColors;
        
    } catch (Exception $e) {
        error_log('Erreur extraction couleurs: ' . $e->getMessage());
        return [];
    }
}

/**
 * Nettoyer les anciens fichiers temporaires
 */
function cleanOldTempFiles($directory, $maxAge) {
    if (!is_dir($directory)) {
        return;
    }
    
    $files = glob($directory . '*');
    $now = time();
    
    foreach ($files as $file) {
        if (is_file($file)) {
            if ($now - filemtime($file) >= $maxAge) {
                @unlink($file);
            }
        }
    }
}
?>
