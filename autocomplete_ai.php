<?php
header('Content-Type: application/json; charset=utf-8');
error_reporting(0);
ini_set('display_errors', 0);

$keyword = $_REQUEST['keyword'] ?? '';
$image_base64 = $_REQUEST['image_base64'] ?? '';

// Connexion DB
try {
    $pdo = new PDO("mysql:host=localhost;dbname=kimrah;charset=utf8mb4","root","");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch(PDOException $e){ 
    echo json_encode([]); 
    exit; 
}

$results = [];

// ============================================================
// RECHERCHE INTELLIGENTE avec Python (si mot-clé ou image)
// ============================================================
if(!empty($keyword) || !empty($image_base64)){
    $cmd = "python search_ai.py";
    
    if(!empty($keyword)){
        $cmd .= " --keyword " . escapeshellarg($keyword);
    }
    if(!empty($image_base64)){
        $cmd .= " --image_base64 " . escapeshellarg($image_base64);
    }
    $cmd .= " --limit 10 2>&1";
    
    $output = shell_exec($cmd);
    
    // Nettoyer l'output (enlever les warnings Python)
    $lines = explode("\n", trim($output));
    $json_line = '';
    foreach($lines as $line){
        $line = trim($line);
        if($line && ($line[0] === '{' || $line[0] === '[')){
            $json_line = $line;
            break;
        }
    }
    
    if($json_line){
        $products_ai = json_decode($json_line, true);
        if(is_array($products_ai)){
            foreach($products_ai as $p){
                if(isset($p['p_id'])){
                    $results[] = [
                        'id' => $p['p_id'],
                        'label' => $p['p_name'] ?? '',
                        'value' => $p['p_name'] ?? '',
                        'type' => 'product',
                        'price' => $p['p_current_price'] ?? 0,
                        'old_price' => $p['p_old_price'] ?? 0,
                        'image' => $p['p_featured_photo'] ?? '',
                        'stock' => $p['p_qty'] ?? 0,
                        'boutique' => $p['nom_boutique'] ?? '',
                        'category' => $p['ecat_name'] ?? '',
                        'score' => $p['score'] ?? 0,
                        'badge' => '',
                        'ai_powered' => true
                    ];
                }
            }
        }
    }
}

// ============================================================
// RECHERCHE TRADITIONNELLE (fallback si Python échoue)
// ============================================================
if(empty($results) && !empty($keyword)){
    try {
        // Produits
        $stmt = $pdo->prepare("
            SELECT p.p_id as id, p.p_name as label, p.p_name as value, 'product' as type,
                   p.p_current_price as price, p.p_old_price as old_price,
                   p.p_featured_photo as image, p.p_qty as stock,
                   s.nom_boutique as boutique, ec.ecat_name as category,
                   80 as score, '' as badge
            FROM tbl_product p
            LEFT JOIN tbl_settings s ON p.proprietaire = s.id
            LEFT JOIN tbl_end_category ec ON p.ecat_id = ec.ecat_id
            WHERE p.p_is_active = 1
            AND (p.p_name LIKE ? OR p.p_description LIKE ? OR ec.ecat_name LIKE ?)
            LIMIT 5
        ");
        $stmt->execute(["%$keyword%", "%$keyword%", "%$keyword%"]);
        $products = $stmt->fetchAll();
        
        foreach($products as $p){
            $p['ai_powered'] = false;
            $results[] = $p;
        }
        
        // Boutiques
        $stmt = $pdo->prepare("
            SELECT id, nom_boutique as label, nom_boutique as value, 'boutique' as type
            FROM tbl_settings
            WHERE etat='actif' AND nom_boutique LIKE ?
            LIMIT 3
        ");
        $stmt->execute(["%$keyword%"]);
        $boutiques = $stmt->fetchAll();
        
        foreach($boutiques as $b){
            $b['ai_powered'] = false;
            $results[] = $b;
        }
        
        // Catégories
        $stmt = $pdo->prepare("
            SELECT ecat_id as id, ecat_name as label, ecat_name as value, 'sub_category' as type
            FROM tbl_end_category
            WHERE ecat_name LIKE ?
            LIMIT 3
        ");
        $stmt->execute(["%$keyword%"]);
        $categories = $stmt->fetchAll();
        
        foreach($categories as $c){
            $c['ai_powered'] = false;
            $results[] = $c;
        }
        
    } catch(Exception $e){
        // Erreur silencieuse
    }
}

echo json_encode($results, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
