<?php
header('Content-Type: application/json; charset=utf-8');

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
    echo json_encode(['success' => false, 'error' => 'Database connection failed']);
    exit;
}

$response = ['success' => false, 'keyword' => '', 'products' => []];

// Vérifier si une image a été uploadée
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
        echo json_encode(['success' => false, 'error' => 'Fichier trop volumineux']);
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
        // Analyser l'image pour extraire des caractéristiques
        // Pour une vraie application, vous utiliseriez une API de reconnaissance d'image
        // comme Google Vision API, AWS Rekognition, ou TensorFlow
        
        // Pour l'instant, on va simuler avec des mots-clés basiques basés sur le nom
        $keywords = extractKeywordsFromImageName($imageName);
        
        // Ou utiliser des bibliothèques PHP pour analyser les couleurs dominantes
        $dominantColors = getDominantColors($destPath);
        
        // Rechercher des produits similaires dans la base de données
        $products = searchSimilarProducts($pdo, $keywords, $dominantColors);
        
        if (!empty($products)) {
            $response['success'] = true;
            $response['products'] = $products;
            $response['keyword'] = implode(' ', $keywords);
        } else {
            // Si aucun produit trouvé, essayer une recherche générique
            $response['success'] = true;
            $response['keyword'] = 'produits similaires';
        }
        
        // Nettoyer le fichier temporaire après quelques minutes
        // Vous pouvez créer un cron job pour nettoyer les anciens fichiers
        
    } else {
        echo json_encode(['success' => false, 'error' => 'Erreur lors de l\'upload']);
        exit;
    }
} else {
    echo json_encode(['success' => false, 'error' => 'Aucune image reçue']);
    exit;
}

echo json_encode($response, JSON_UNESCAPED_UNICODE);

// Fonction pour extraire des mots-clés du nom de fichier
function extractKeywordsFromImageName($imageName) {
    $name = pathinfo($imageName, PATHINFO_FILENAME);
    $name = strtolower($name);
    
    // Remplacer les caractères spéciaux par des espaces
    $name = preg_replace('/[^a-z0-9\s]/', ' ', $name);
    
    // Mots-clés courants à rechercher
    $commonKeywords = [
        'phone' => 'téléphone',
        'shoes' => 'chaussures',
        'dress' => 'robe',
        'shirt' => 'chemise',
        'bag' => 'sac',
        'watch' => 'montre',
        'laptop' => 'ordinateur',
        'computer' => 'ordinateur',
        'headphone' => 'écouteur',
        'camera' => 'appareil photo'
    ];
    
    $keywords = [];
    foreach ($commonKeywords as $eng => $fr) {
        if (strpos($name, $eng) !== false) {
            $keywords[] = $fr;
        }
    }
    
    return $keywords;
}

// Fonction pour extraire les couleurs dominantes d'une image
function getDominantColors($imagePath, $numColors = 3) {
    $colors = [];
    
    try {
        // Obtenir les informations sur l'image
        $imageInfo = getimagesize($imagePath);
        $mimeType = $imageInfo['mime'];
        
        // Créer une ressource image selon le type
        switch ($mimeType) {
            case 'image/jpeg':
                $image = imagecreatefromjpeg($imagePath);
                break;
            case 'image/png':
                $image = imagecreatefrompng($imagePath);
                break;
            case 'image/gif':
                $image = imagecreatefromgif($imagePath);
                break;
            default:
                return $colors;
        }
        
        // Redimensionner l'image pour accélérer le traitement
        $width = imagesx($image);
        $height = imagesy($image);
        $newWidth = 100;
        $newHeight = (int)(($height / $width) * $newWidth);
        
        $resized = imagecreatetruecolor($newWidth, $newHeight);
        imagecopyresampled($resized, $image, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
        
        // Extraire les couleurs
        $colorMap = [];
        for ($x = 0; $x < $newWidth; $x++) {
            for ($y = 0; $y < $newHeight; $y++) {
                $rgb = imagecolorat($resized, $x, $y);
                $r = ($rgb >> 16) & 0xFF;
                $g = ($rgb >> 8) & 0xFF;
                $b = $rgb & 0xFF;
                
                // Arrondir les couleurs pour regrouper les similaires
                $r = round($r / 50) * 50;
                $g = round($g / 50) * 50;
                $b = round($b / 50) * 50;
                
                $colorKey = "$r,$g,$b";
                if (!isset($colorMap[$colorKey])) {
                    $colorMap[$colorKey] = 0;
                }
                $colorMap[$colorKey]++;
            }
        }
        
        // Trier par fréquence
        arsort($colorMap);
        
        // Obtenir les N couleurs les plus fréquentes
        $topColors = array_slice(array_keys($colorMap), 0, $numColors);
        foreach ($topColors as $colorKey) {
            $colors[] = $colorKey;
        }
        
        imagedestroy($image);
        imagedestroy($resized);
        
    } catch (Exception $e) {
        error_log('Erreur extraction couleurs: ' . $e->getMessage());
    }
    
    return $colors;
}

// Fonction pour rechercher des produits similaires
function searchSimilarProducts($pdo, $keywords, $colors, $limit = 20) {
    $products = [];
    
    try {
        // Construire la requête de recherche
        if (!empty($keywords)) {
            $searchTerm = '%' . implode('%', $keywords) . '%';
            
            $sql = "SELECT 
                        p.p_id as id,
                        p.p_name as name,
                        p.p_featured_photo as image,
                        p.p_current_price as price,
                        p.p_old_price as old_price,
                        'product' as type
                    FROM tbl_product p
                    WHERE p.p_is_active = 1 
                    AND (p.p_name LIKE :search 
                        OR p.p_description LIKE :search
                        OR p.p_short_description LIKE :search)
                    ORDER BY p.p_total_view DESC
                    LIMIT :limit";
            
            $stmt = $pdo->prepare($sql);
            $stmt->bindValue(':search', $searchTerm, PDO::PARAM_STR);
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->execute();
            
            $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
        
        // Si aucun résultat avec les mots-clés, essayer avec les produits populaires
        if (empty($products)) {
            $sql = "SELECT 
                        p.p_id as id,
                        p.p_name as name,
                        p.p_featured_photo as image,
                        p.p_current_price as price,
                        p.p_old_price as old_price,
                        'product' as type
                    FROM tbl_product p
                    WHERE p.p_is_active = 1
                    ORDER BY p.p_total_view DESC
                    LIMIT :limit";
            
            $stmt = $pdo->prepare($sql);
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->execute();
            
            $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
        
    } catch (PDOException $e) {
        error_log('Erreur recherche produits: ' . $e->getMessage());
    }
    
    return $products;
}
?>
