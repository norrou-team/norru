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

// Boutique
$stmt=$pdo->prepare("SELECT nom_boutique FROM tbl_boutiques WHERE id=?");
$stmt->execute([$id_boutique]);
$nom_boutique=$stmt->fetchColumn();
if(!$nom_boutique) { echo json_encode(['html'=>"<div>Aucune boutique</div>",'has_more'=>false]); exit; }

$query="FROM tbl_product WHERE nom_boutique=:boutique AND p_is_active=1";
$params=[':boutique'=>$nom_boutique];
if($categorie) { $query.=" AND tcat_id=:categorie"; $params[':categorie']=$categorie; }
if($recherche) { $query.=" AND p_name LIKE :recherche"; $params[':recherche']="%$recherche%"; }
if($offre!=='') { $query.=" AND offre_speciale=:offre"; $params[':offre']=$offre; }
$query.=" AND p_current_price BETWEEN :min AND :max"; $params[':min']=$prix_min; $params[':max']=$prix_max;

$total=$pdo->prepare("SELECT COUNT(*) $query");
$total->execute($params);
$total=$total->fetchColumn();

$order=" ORDER BY date_publication DESC";
if($tri=='prix_asc') $order=" ORDER BY p_current_price ASC";
if($tri=='prix_desc') $order=" ORDER BY p_current_price DESC";

if($tri=='reco'){
    // Use analytics events (views) for boutique recommendations
    $params[':bid'] = $id_boutique;
    $sql = $pdo->prepare("SELECT p.* FROM tbl_product p LEFT JOIN (
            SELECT product_id, COUNT(*) AS views
            FROM tbl_analytics_events
            WHERE boutique_id = :bid AND product_id IS NOT NULL
            GROUP BY product_id
        ) ae ON ae.product_id = p.p_id $query ORDER BY IFNULL(ae.views,0) DESC, p_total_view DESC LIMIT $offset,$limit");
    $sql->execute($params);
    $produits = $sql->fetchAll();
} else {
    $sql=$pdo->prepare("SELECT * $query $order LIMIT $offset,$limit");
    $sql->execute($params);
    $produits=$sql->fetchAll();
}

$html="";
foreach($produits as $p){
    $html.="<div class='col-md-3 mb-4'>
        <div class='card'>
            <img data-src='{$p['p_featured_photo']}' class='card-img-top lazyload' alt=''>
            <div class='card-body'>
                <h6>{$p['p_name']}</h6>
            </div>
        </div>
    </div>";
}

echo json_encode(['html'=>$html,'has_more'=>($offset+$limit<$total),'total'=>$total,'limit'=>$limit]);
