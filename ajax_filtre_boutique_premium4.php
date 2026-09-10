<?php
session_start();
include("style/admin/inc/config.php");

$id_boutique=$_POST['id_boutique']??0;
$categorie=$_POST['categorie']??'';
$tri=$_POST['tri']??'';
$recherche=$_POST['recherche']??'';
$offre=$_POST['offre']??'';
$prix_min=$_POST['prix_min']??0;
$prix_max=$_POST['prix_max']??100000000;
$page=$_POST['page']??1;
$limit=8;
$offset=($page-1)*$limit;

// Nom boutique
$stmt=$pdo->prepare("SELECT nom_boutique FROM tbl_boutiques WHERE id=?");
$stmt->execute([$id_boutique]);
$nom_boutique=$stmt->fetchColumn();
if(!$nom_boutique){
    echo json_encode(['html'=>'<div class="col-12 text-danger text-center">Boutique introuvable</div>','has_more'=>false,'total'=>0,'limit'=>$limit]);
    exit;
}

// Query base
$query="FROM tbl_product WHERE nom_boutique=:boutique AND p_is_active=1";
$params=[':boutique'=>$nom_boutique];
if($categorie){$query.=" AND tcat_id=:categorie";$params[':categorie']=$categorie;}
if($recherche){$query.=" AND p_name LIKE :recherche";$params[':recherche']="%$recherche%";}
if($offre!==''){$query.=" AND offre_speciale=:offre";$params[':offre']=$offre;}
$query.=" AND p_current_price BETWEEN :prix_min AND :prix_max"; $params[':prix_min']=$prix_min;$params[':prix_max']=$prix_max;

// Tri
$order="ORDER BY p_id DESC";
if($tri=='recent')$order="ORDER BY date_publication DESC";
if($tri=='prix_asc')$order="ORDER BY p_current_price ASC";
if($tri=='prix_desc')$order="ORDER BY p_current_price DESC";
if($tri=='reco'){ // recommandations hybrides via Python
    $python_cmd=escapeshellcmd("python3 modules/reco_boutique_hybrid.py $id_boutique");
    $json_reco=shell_exec($python_cmd);
    $reco_ids=json_decode($json_reco,true);
    if($reco_ids) $order="ORDER BY FIELD(p_id,".implode(',',$reco_ids).")";
}

// Count
$stmtCount=$pdo->prepare("SELECT COUNT(*) $query");
$stmtCount->execute($params);
$total=$stmtCount->fetchColumn();

// Fetch produits
$stmt=$pdo->prepare("SELECT * $query $order LIMIT $limit OFFSET $offset");
$stmt->execute($params);
$produits=$stmt->fetchAll(PDO::FETCH_ASSOC);

// Build HTML
$html='';
foreach($produits as $p){
    $photo=htmlspecialchars($p['p_featured_photo']);
    $nom=htmlspecialchars($p['p_name']);
    $prix=number_format($p['p_current_price'],0,',',' ');
    $badge='';
    if($p['offre_speciale']==1)$badge.="<span class='badge bg-danger ms-1'>Offre spéciale</span>";
    if(isset($reco_ids) && in_array($p['p_id'],$reco_ids))$badge.="<span class='badge bg-success ms-1'>Recommandé</span>";
    $html.="<div class='col-md-3 col-sm-6 mb-4'>
        <div class='card h-100 shadow-sm border-0'>
            <img loading='lazy' src='assets/uploads/$photo' class='card-img-top' alt='$nom'>
            <div class='card-body'>
                <h6 class='card-title mb-1'>$nom</h6>
                <p class='text-danger fw-bold mb-2'>$prix FC</p>$badge
            </div>
        </div>
    </div>";
}

$has_more=($offset+$limit)<$total;

echo json_encode(['html'=>$html?:'<div class="col-12 text-center text-muted">Aucun produit trouvé</div>','has_more'=>$has_more,'total'=>(int)$total,'limit'=>$limit]);
?>
