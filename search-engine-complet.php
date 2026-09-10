<?php
header('Content-Type: application/json; charset=utf-8');
error_reporting(0);
ini_set('display_errors', 0);

$keyword = $_REQUEST['keyword'] ?? '';
$image_base64 = $_REQUEST['image_base64'] ?? null;

// Log pour debug
$debug_log = [];

// Validation
if(empty($keyword) && empty($image_base64)){
    echo json_encode(['products'=>[], 'boutiques'=>[], 'categories'=>[]]);
    exit;
}

// Connexion DB
try {
    $pdo = new PDO("mysql:host=localhost;dbname=kimrah;charset=utf8mb4","root","");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch(PDOException $e){ 
    echo json_encode(['products'=>[], 'boutiques'=>[], 'categories'=>[], 'error'=>'DB error']); 
    exit; 
}

$response = ['products'=>[], 'boutiques'=>[], 'categories'=>[]];

// Appel Python seulement si nécessaire
if(!empty($keyword) || !empty($image_base64)){
    $cmd = "python search_ai.py";
    if(!empty($keyword)){
        $cmd .= " --keyword " . escapeshellarg($keyword);
    }
    if(!empty($image_base64)){
        $cmd .= " --image_base64 " . escapeshellarg($image_base64);
    }
    $cmd .= " --limit 20 2>&1";
    
    $output = shell_exec($cmd);
    
    // Nettoyer l'output (enlever les warnings Python)
    $lines = explode("\n", $output);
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
                    $response['products'][] = [
                        'p_id' => $p['p_id'],
                        'p_name' => $p['p_name'] ?? '',
                        'p_featured_photo' => $p['p_featured_photo'] ?? '',
                        'p_current_price' => $p['p_current_price'] ?? 0,
                        'p_old_price' => $p['p_old_price'] ?? 0,
                        'p_qty' => $p['p_qty'] ?? 0,
                        'date_publication' => $p['date_publication'] ?? '',
                        'offre_speciale' => $p['offre_speciale'] ?? 0,
                        'p_total_view' => $p['p_total_view'] ?? 0,
                        'nom_boutique' => $p['nom_boutique'] ?? '',
                        'score' => $p['score'] ?? 0
                    ];
                }
            }
        }
    }
}

// Boutiques (uniquement si mot-clé)
if(!empty($keyword)){
    try {
        $stmt = $pdo->prepare("SELECT id AS boutique_id, nom_boutique, type_boutique_nom AS type_boutique, 
            (SELECT COUNT(*) FROM tbl_product WHERE proprietaire=s.id) AS product_count
            FROM tbl_settings s 
            LEFT JOIN tbl_boutique_type tb ON s.type_boutique = tb.type_boutique_id
            WHERE s.etat='actif' AND (nom_boutique LIKE ? OR type_boutique_nom LIKE ?)
            LIMIT 5");
        $stmt->execute(["%$keyword%", "%$keyword%"]);
        $response['boutiques'] = $stmt->fetchAll();
    } catch(Exception $e){
        $response['boutiques'] = [];
    }

    // Catégories
    try {
        $stmt = $pdo->prepare("SELECT tc.tcat_id, tc.tcat_name AS name, tc.image_categorie AS icon, 
            (SELECT COUNT(*) FROM tbl_product p 
             INNER JOIN tbl_end_category ec ON p.ecat_id=ec.ecat_id 
             INNER JOIN tbl_mid_category mc ON ec.mcat_id=mc.mcat_id 
             WHERE mc.tcat_id=tc.tcat_id) AS count
            FROM tbl_top_category tc
            WHERE tc.tcat_name LIKE ?
            LIMIT 5");
        $stmt->execute(["%$keyword%"]);
        $response['categories'] = $stmt->fetchAll();
    } catch(Exception $e){
        $response['categories'] = [];
    }
}

echo json_encode($response, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
