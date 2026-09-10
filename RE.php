<?php
session_start();
include("style/admin/inc/config.php");

header('Content-Type: application/json; charset=utf-8');

// 🔹 Récupération des filtres
$id_boutique = intval($_POST['id_boutique'] ?? 0);
$cust_id = intval($_POST['cust_id'] ?? 0);
$categorie = trim($_POST['categorie'] ?? '');
$tri = trim($_POST['tri'] ?? '');
$recherche = trim($_POST['recherche'] ?? '');
$offre = trim($_POST['offre'] ?? '');
$page = max(1, intval($_POST['page'] ?? 1));
$limit = 8;
$offset = ($page - 1) * $limit;

if (!$id_boutique) {
    echo json_encode(['html' => '', 'has_more' => false, 'total' => 0, 'limit' => $limit]);
    exit;
}

// 🔹 Si tri = "reco", on appelle Python
if ($tri === 'reco') {
    $cmd = escapeshellcmd("py recommandation_boutique.py $id_boutique $cust_id");
    $output = shell_exec($cmd);
    $reco = json_decode($output, true);

    if (!is_array($reco) || empty($reco)) {
        echo json_encode(['html' => '<div class="col-12 text-center">Aucune recommandation disponible.</div>', 'has_more' => false, 'total' => 0, 'limit' => $limit]);
        exit;
    }

    $ids = implode(',', array_map('intval', array_column($reco, 'p_id')));
    $whereReco = "p_id IN ($ids)";
    $stmt = $pdo->query("SELECT * FROM tbl_product WHERE $whereReco LIMIT $limit OFFSET $offset");
} else {
    // 🔹 Requête SQL standard
    $where = "nom_boutique = (SELECT nom_boutique FROM tbl_boutiques WHERE id = $id_boutique)";
    $params = [];

    if ($categorie) {
        $where .= " AND tcat_id = ?";
        $params[] = $categorie;
    }

    if ($offre !== '') {
        $where .= " AND offre_speciale = ?";
        $params[] = $offre;
    }

    if ($recherche) {
        $where .= " AND (p_name LIKE ? OR p_description LIKE ?)";
        $params[] = "%$recherche%";
        $params[] = "%$recherche%";
    }

    // 🔹 Tri
    $order = "ORDER BY date_publication DESC";
    if ($tri === 'prix_asc') $order = "ORDER BY p_current_price ASC";
    elseif ($tri === 'prix_desc') $order = "ORDER BY p_current_price DESC";

    $sql = "SELECT * FROM tbl_product WHERE $where $order LIMIT $limit OFFSET $offset";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
}

// 🔹 Génération du HTML produit
$produits = $stmt->fetchAll(PDO::FETCH_ASSOC);
$total = count($produits);
$html = '';

if ($produits) {
    foreach ($produits as $p) {
        $html .= "
        <div class='col-md-3 col-sm-6 mb-4'>
            <div class='card h-100 shadow-sm border-0'>
                <img src='assets/uploads/{$p['p_featured_photo']}' class='card-img-top' style='height:200px;object-fit:cover;'>
                <div class='card-body text-center'>
                    <h6 class='card-title'>{$p['p_name']}</h6>
                    <p class='text-primary fw-bold'>{$p['p_current_price']} FC</p>
                </div>
            </div>
        </div>";
    }
} else {
    $html = "<div class='col-12 text-center text-muted'>Aucun produit trouvé</div>";
}

echo json_encode([
    'html' => $html,
    'has_more' => $total >= $limit,
    'total' => $total,
    'limit' => $limit
]);
