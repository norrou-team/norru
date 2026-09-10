<?php require_once('header.php'); ?>
<style>
    /* --- VARIABLES & BASE --- */
    :root {
        --primary: #3699ff;
        --primary-hover: #0073e9;
        --danger: #f64e60;
        --success: #1bc5bd;
        --warning: #ffa800;
        --dark: #181c32;
        --muted: #b5b5c3;
        --border: #eff2f5;
        --card-bg: #ffffff;
        --shadow: 0 0 20px 0 rgba(76, 87, 125, 0.02);
        --shadow-hover: 0 10px 30px 0 rgba(76, 87, 125, 0.1);
    }

    /* --- CONTENEUR --- */
    .content-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 25px;
        flex-wrap: wrap;
        gap: 15px;
    }
    .content-header h1 {
        margin: 0;
        font-size: 22px;
        font-weight: 800;
        color: var(--dark);
        letter-spacing: -0.5px;
    }

    .box-premium {
        background: var(--card-bg);
        border-radius: 16px;
        box-shadow: var(--shadow);
        border: 1px solid var(--border);
        overflow: hidden; /* Important pour les coins */
    }

    /* --- TABLEAU DESKTOP (Standard) --- */
    .table-premium {
        width: 100%;
        border-collapse: collapse;
        margin: 0;
    }

    .table-premium thead th {
        background-color: #f9f9fc;
        color: var(--muted);
        font-size: 12px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 1px;
        padding: 18px 20px;
        border-bottom: 1px solid var(--border);
        text-align: left;
    }

    .table-premium tbody tr {
        border-bottom: 1px dashed var(--border);
        transition: all 0.2s ease;
    }

    .table-premium tbody tr:last-child { border-bottom: none; }

    .table-premium tbody tr:hover {
        background-color: #fbfbfd;
    }

    .table-premium td {
        padding: 18px 20px;
        vertical-align: middle;
        color: var(--dark);
        font-size: 14px;
        font-weight: 500;
    }

    /* --- ÉLÉMENTS DU PRODUIT --- */
    .product-info {
        display: flex;
        align-items: center;
        gap: 15px;
    }
    
    .img-wrapper {
        width: 60px;
        height: 60px;
        border-radius: 10px;
        background-color: #f4f6f8;
        border: 1px solid var(--border);
        display: flex;
        align-items: center;
        justify-content: center;
        overflow: hidden;
        flex-shrink: 0;
    }
    .img-wrapper img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .text-content h4 {
        margin: 0 0 4px 0;
        font-size: 15px;
        font-weight: 700;
        color: var(--dark);
    }
    
    .category-breadcrumb {
        font-size: 12px;
        color: var(--muted);
        display: flex;
        align-items: center;
        gap: 4px;
        flex-wrap: wrap;
    }
    .category-breadcrumb i { font-size: 8px; opacity: 0.5; }

    /* --- PRIX & STATUTS --- */
    .price-tag {
        font-weight: 700;
        color: var(--dark);
        font-size: 15px;
    }
    .price-tag small {
        color: var(--muted);
        text-decoration: line-through;
        font-weight: 400;
        font-size: 12px;
        margin-left: 5px;
    }

    .badge-status {
        display: inline-flex;
        align-items: center;
        padding: 6px 12px;
        border-radius: 8px;
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
    }
    .bg-light-success { background: #e8fff3; color: var(--success); }
    .bg-light-danger { background: #fff5f8; color: var(--danger); }
    .bg-light-warning { background: #fff4de; color: var(--warning); }

    /* --- ACTIONS --- */
    .action-buttons {
        display: flex;
        gap: 8px;
        justify-content: flex-end;
    }
    
    .btn-icon {
        width: 36px;
        height: 36px;
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        border: none;
        background: #f3f6f9;
        color: var(--muted);
        transition: all 0.2s;
        cursor: pointer;
    }
    .btn-icon:hover { color: #fff; transform: translateY(-2px); }
    .btn-edit:hover { background: var(--primary); }
    .btn-delete:hover { background: var(--danger); }

    .btn-add {
        padding: 10px 20px;
        background: var(--primary);
        color: white;
        border-radius: 8px;
        font-weight: 600;
        border: none;
        display: flex;
        align-items: center;
        gap: 8px;
        box-shadow: 0 4px 12px rgba(54, 153, 255, 0.3);
        transition: all 0.2s;
    }
    .btn-add:hover {
        background: var(--primary-hover);
        transform: translateY(-2px);
        color: white;
        text-decoration: none;
    }

    /* ========================================= */
    /* === MOBILE RESPONSIVE (CARD VIEW) === */
    /* ========================================= */
    @media (max-width: 992px) {
        /* Cacher l'en-tête du tableau */
        .table-premium thead { display: none; }
        
        .table-premium, .table-premium tbody, .table-premium tr, .table-premium td {
            display: block;
            width: 100%;
        }

        .table-premium tbody tr {
            background: #fff;
            margin-bottom: 15px;
            border: 1px solid var(--border);
            border-radius: 12px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.03);
            padding: 15px;
            position: relative;
        }

        /* Réorganiser le contenu de la cellule */
        .table-premium td {
            padding: 5px 0;
            border: none;
            display: flex;
            justify-content: space-between;
            align-items: center;
            text-align: right;
        }

        /* Numéro de ligne caché sur mobile */
        .table-premium td:first-child { display: none; }

        /* L'image et le nom (Cellule 2) prend toute la largeur */
        .table-premium td:nth-child(2) {
            padding-bottom: 15px;
            border-bottom: 1px solid #f0f0f0;
            margin-bottom: 10px;
            text-align: left;
            justify-content: flex-start;
        }

        /* Ajouter des labels pour les données sur mobile */
        .table-premium td:nth-child(3):before { content: "Prix"; font-weight: 600; color: var(--muted); font-size: 12px; }
        .table-premium td:nth-child(4):before { content: "Stock"; font-weight: 600; color: var(--muted); font-size: 12px; }
        .table-premium td:nth-child(5):before { content: "Populaire"; font-weight: 600; color: var(--muted); font-size: 12px; }
        .table-premium td:nth-child(6):before { content: "Statut"; font-weight: 600; color: var(--muted); font-size: 12px; }
        
        /* Actions sur mobile : pleine largeur en bas */
        .table-premium td:last-child {
            margin-top: 15px;
            padding-top: 15px;
            border-top: 1px solid #f0f0f0;
            justify-content: space-between; /* Boutons écartés */
        }
        
        /* Adapter les boutons sur mobile */
        .action-buttons { width: 100%; display: flex; gap: 10px; }
        .btn-icon { flex: 1; height: 40px; border-radius: 8px; } /* Boutons plus larges */
        
        /* Ajustement image mobile */
        .img-wrapper { width: 70px; height: 70px; }
    }
</style>
<section class="content-header">
    <h1>
        <i class="fas fa-box-open" style="color:#3699ff; margin-right:10px;"></i> 
        Gestion des Produits
    </h1>
    <a href="product-add.php?id=<?= $_GET['id']?>&proprietaire=<?php echo $_GET['proprietaire'];?>&boutique=<?php echo htmlentities($get_boutique);?>" class="btn-add">
        <i class="fas fa-plus"></i> Nouveau Produit
    </a>
</section>

<section class="content">
    <div class="row">
        <div class="col-md-12">
            <div class="box-premium">
                
                <table id="example1" class="table-premium">
                    <thead>
                        <tr>
                            <th width="5%">#</th>
                            <th width="40%">Produit & Catégorie</th>
                            <th width="15%">Prix</th>
                            <th width="10%">Stock</th>
                            <th width="10%">Mis en Avant</th>
                            <th width="10%">Statut</th>
                            <th width="10%" style="text-align:right;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $i=0;
                        $statement = $pdo->prepare("SELECT
                            t1.p_id, t1.p_name, t1.p_old_price, t1.p_current_price, t1.p_qty, t1.p_featured_photo, t1.p_is_featured, t1.p_is_active,
                            t2.ecat_name, t3.mcat_name, t4.tcat_name
                            FROM tbl_product t1
                            JOIN tbl_end_category t2 ON t1.ecat_id = t2.ecat_id
                            JOIN tbl_mid_category t3 ON t2.mcat_id = t3.mcat_id
                            JOIN tbl_top_category t4 ON t3.tcat_id = t4.tcat_id 
                            WHERE nom_boutique='$get_boutique'
                            ORDER BY t1.p_id DESC");
                        $statement->execute();
                        $result = $statement->fetchAll(PDO::FETCH_ASSOC);
                        
                        foreach ($result as $row) {
                            $i++;
                            ?>
                            <tr>
                                <td><?php echo $i; ?></td>
                                
                                <td>
                                    <div class="product-info">
                                        <div class="img-wrapper">
                                            <img src="assets/uploads/<?php echo $row['p_featured_photo']; ?>" alt="<?php echo $row['p_name']; ?>">
                                        </div>
                                        <div class="text-content">
                                            <h4><?php echo $row['p_name']; ?></h4>
                                            <div class="category-breadcrumb">
                                                <span><?php echo $row['tcat_name']; ?></span>
                                                <i class="fas fa-chevron-right"></i>
                                                <span><?php echo $row['mcat_name']; ?></span>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                
                                <td>
                                    <div class="price-tag">
                                        $<?php echo $row['p_current_price']; ?>
                                        <?php if($row['p_old_price'] != '' && $row['p_old_price'] != 0): ?>
                                            <small>$<?php echo $row['p_old_price']; ?></small>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                
                                <td>
                                    <span style="font-weight:bold; <?php echo ($row['p_qty'] < 5) ? 'color:#f64e60;' : 'color:#181c32;'; ?>">
                                        <?php echo $row['p_qty']; ?> pce(s)
                                    </span>
                                </td>
                                
                                <td>
                                    <?php if($row['p_is_featured'] == 1): ?>
                                        <span class="badge-status bg-light-warning">Top</span>
                                    <?php else: ?>
                                        <span style="color:#b5b5c3;">-</span>
                                    <?php endif; ?>
                                </td>
                                
                                <td>
                                    <?php if($row['p_is_active'] == 1): ?>
                                        <span class="badge-status bg-light-success">Actif</span>
                                    <?php else: ?>
                                        <span class="badge-status bg-light-danger">Inactif</span>
                                    <?php endif; ?>
                                </td>
                                
                                <td>
                                    <div class="action-buttons">
                                        <a href="product-edit.php?id=<?php echo $row['p_id']; ?>" class="btn-icon btn-edit" title="Modifier">
                                            <i class="fas fa-pen"></i>
                                        </a>
                                        <a href="#" class="btn-icon btn-delete" data-href="product-delete.php?id=<?php echo $row['p_id']; ?>" data-toggle="modal" data-target="#confirm-delete" title="Supprimer">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php
                        }
                        ?>
                    </tbody>
                </table>

            </div>
        </div>
    </div>
</section>

<div class="modal fade" id="confirm-delete" tabindex="-1" role="dialog" aria-labelledby="myModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius:15px; border:none;">
            <div class="modal-body text-center" style="padding: 30px;">
                <div style="width:60px; height:60px; background:#ffe2e5; color:#f64e60; border-radius:50%; display:flex; align-items:center; justify-content:center; margin:0 auto 20px auto; font-size:24px;">
                    <i class="fas fa-exclamation-triangle"></i>
                </div>
                <h4 style="font-weight:800; margin-bottom:10px;">Confirmer la suppression ?</h4>
                <p style="color:#7E8299; margin-bottom:25px;">Cette action supprimera le produit ainsi que toutes les données associées (commandes, avis, etc.). C'est irréversible.</p>
                
                <div style="display:flex; gap:10px; justify-content:center;">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal" style="padding:10px 20px; border-radius:8px; font-weight:600;">Annuler</button>
                    <a class="btn btn-danger btn-ok" style="padding:10px 20px; border-radius:8px; font-weight:600; background:#f64e60; border:none;">Oui, Supprimer</a>
                </div>
            </div>
        </div>
    </div>
</div>
<?php require_once('footer.php'); ?>