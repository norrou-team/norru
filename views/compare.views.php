<?php require('partials/headers_.php'); ?>

 <?php
                // Récupère la liste d'IDs à comparer depuis la session
                $compare_ids = isset($_SESSION['compare']) && is_array($_SESSION['compare']) ? $_SESSION['compare'] : [];

                $products = [];
                if (!empty($compare_ids)) {
                    // Prépare la requête IN en toute sécurité
                    $placeholders = implode(',', array_fill(0, count($compare_ids), '?'));
                    $stmt = $pdo->prepare("SELECT p_id, p_name, p_current_price, p_featured_photo, p_qty, nom_boutique, p_description, ecat_id, mcat_id, tcat_id FROM tbl_product WHERE p_id IN ($placeholders) AND p_is_active = 1");
                    $stmt->execute($compare_ids);
                    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    // Réindexe par p_id pour garantir l'ordre souhaité
                    $map = [];
                    foreach ($rows as $r) $map[$r['p_id']] = $r;
                    foreach ($compare_ids as $id) {
                        if (isset($map[$id])) $products[] = $map[$id];
                    }
                }
                ?>
        <!-- Start of Main -->
        <main class="main">
            <!-- Start of Page Header 
            <div class="page-header">
                <div class="container">
                    <h1 class="page-title">Comparer</h1>
                </div>
            </div>-->
            <!-- End of Page Header -->

            <!-- Start of Breadcrumb -->
            <nav class="breadcrumb-nav mb-2">
                <div class="container">
                    <ul class="breadcrumb">
                        <li><a href="demo1.html">Accueil</a></li>
                        <li>Comparer</li>
                    </ul>
                </div>
            </nav>
            <!-- End of Breadcrumb -->

            <!-- Start of Page Content -->
                     <div class="page-content mb-10 pb-2">
                                <div class="container">
                                    <?php if (empty($products)): ?>
                                        <style>
                                        /* Styles locaux pour le message vide de comparaison */
                                        .compare-empty {
                                            background: linear-gradient(90deg, #fbfbfd 0%, #f7fbff 100%);
                                            border: 1px solid #e6eef9;
                                            border-radius: 10px;
                                            padding: 18px 20px;
                                            box-shadow: 0 6px 18px rgba(20,40,80,0.06);
                                            display: flex;
                                            justify-content: center;
                                            align-items: center;
                                            margin: 8px 0 18px;
                                        }
                                        .compare-empty-inner{ display:flex; gap:16px; align-items:center; max-width:840px; }
                                        .compare-empty .icon{ width:68px; height:68px; flex:0 0 auto; display:inline-flex; align-items:center; justify-content:center; border-radius:10px; background:linear-gradient(135deg,#eef6ff,#ffffff); box-shadow:0 4px 12px rgba(35,90,170,0.06); }
                                        .compare-empty .icon svg{ width:36px; height:36px; color:#2b6cb0; }
                                        .compare-empty .text{ color:#2b2b2b; }
                                        .compare-empty .text strong{ display:block; font-size:1.05rem; margin-bottom:6px; }
                                        .compare-empty .text p{ margin:0 0 8px; color:#5b6773; }
                                        .compare-empty .actions .btn{ margin-right:8px; }
                                        @media (max-width:700px){ .compare-empty{ padding:14px } .compare-empty-inner{ flex-direction:column; text-align:center } }
                                        </style>

                                        <div class="compare-empty" role="status" aria-live="polite">
                                            <div class="compare-empty-inner">
                                                <div class="icon" aria-hidden="true">
                                                    <!-- Icone comparatif -->
                                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                                                        <path d="M3 6h6M3 12h6M3 18h6" />
                                                        <rect x="13" y="4" width="8" height="6" rx="1" />
                                                        <rect x="13" y="14" width="8" height="6" rx="1" />
                                                    </svg>
                                                </div>
                                                <div class="text">
                                                    <strong>Aucun produit à comparer</strong>
                                                    <p>Ajoutez des produits via les boutons « Comparer » pour créer un tableau comparatif et visualiser leurs différences.</p>
                                                    <div class="actions">
                                                        <a href="index.php" class="btn btn-primary btn-sm">Retour à l'accueil</a>
                                                        <a href="Magasins.php" class="btn btn-outline btn-sm">Voir la boutique</a>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    <?php else: ?>
                                        <div class="compare-controls mb-3 d-flex justify-content-between align-items-center">
                                            <div>
                                                <strong><?php echo count($products); ?> produit(s) sélectionné(s)</strong>
                                            </div>
                                            <div>
                                                <button id="clear-compare" class="btn btn-outline btn-sm">Effacer la comparaison</button>
                                            </div>
                                        </div>

                                        <!-- Modal: Clear compare confirmation (high-end style) -->
                                        <div id="clearCompareModal" class="compare-modal" aria-hidden="true" style="display:none;">
                                            <div class="compare-modal-backdrop" aria-hidden="true"></div>
                                            <div class="compare-modal-panel" role="dialog" aria-modal="true" aria-labelledby="clearCompareTitle">
                                                <div class="compare-modal-head" style="display:flex;align-items:center;gap:12px;margin-bottom:8px;">
                                                    <div class="compare-modal-icon" aria-hidden="true">
                                                        <!-- tasteful trash icon -->
                                                        <svg width="44" height="44" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                                                            <rect width="24" height="24" rx="6" fill="url(#g1)" />
                                                            <path d="M9 7h6M10 11v5M14 11v5M5 7h14l-1 12a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 7z" stroke="#fff" stroke-width="1.2" stroke-linecap="round" stroke-linejoin="round"/>
                                                            <defs>
                                                                <linearGradient id="g1" x1="0" x2="1" y1="0" y2="1">
                                                                    <stop stop-color="#ff7a7a" offset="0" />
                                                                    <stop stop-color="#ff3b6b" offset="1" />
                                                                </linearGradient>
                                                            </defs>
                                                        </svg>
                                                    </div>
                                                    <div>
                                                        <h3 id="clearCompareTitle" style="margin:0;font-size:1.15rem;font-weight:600;color:#1f2937;">Effacer la comparaison</h3>
                                                        <div style="color:#6b7280;font-size:0.92rem;">Vous comparez <?php echo count($products); ?> produit(s). Cette action supprimera tous les éléments sélectionnés.</div>
                                                    </div>
                                                </div>
                                                <p style="color:#374151;margin:12px 0 0;line-height:1.45;">Êtes-vous sûr de vouloir supprimer tous les produits de la comparaison ? Cette action est irréversible.</p>
                                                <div class="compare-modal-actions" style="text-align:right; margin-top:18px; display:flex; gap:10px; justify-content:flex-end;">
                                                    <button id="clearCompareCancel" class="btn btn-outline btn-sm modal-cancel">Annuler</button>
                                                    <button id="clearCompareConfirm" class="btn btn-danger btn-sm modal-confirm" style="min-width:112px;">Supprimer</button>
                                                </div>
                                            </div>

                                            <style>
                                                .compare-modal { position:fixed; inset:0; z-index:1400; display:flex; align-items:center; justify-content:center; }
                                                .compare-modal-backdrop { position:absolute; inset:0; background:rgba(15,23,42,0.45); backdrop-filter: blur(6px); -webkit-backdrop-filter: blur(6px); }
                                                .compare-modal-panel { position:relative; background: linear-gradient(180deg, rgba(255,255,255,0.98), rgba(250,250,250,0.95)); padding:22px; border-radius:14px; box-shadow: 0 14px 50px rgba(15,23,42,0.35); max-width:520px; width:92%; z-index:2; border: 1px solid rgba(255,255,255,0.6); }
                                                .compare-modal-panel:focus { outline: none; }
                                                .compare-modal-icon { width:44px; height:44px; flex:0 0 auto; border-radius:10px; display:flex; align-items:center; justify-content:center; box-shadow: 0 6px 18px rgba(99,102,241,0.08); }
                                                .compare-modal-panel h3{ margin:0 0 4px; color:#0f172a }
                                                .modal-cancel{ background:transparent; border:1px solid rgba(15,23,42,0.06); color:#374151; padding:8px 12px; border-radius:8px; transition:all .14s ease; }
                                                .modal-cancel:hover{ transform:translateY(-1px); box-shadow:0 6px 18px rgba(15,23,42,0.06); }
                                                .modal-confirm{ background: linear-gradient(90deg,#ff5960,#ff3b6b); color:#fff; border:none; padding:8px 14px; border-radius:10px; box-shadow: 0 10px 30px rgba(255,59,107,0.18); transition:transform .12s ease, box-shadow .12s ease; }
                                                .modal-confirm:hover{ transform:translateY(-2px); box-shadow: 0 18px 44px rgba(255,59,107,0.22); }
                                                @media (max-width:520px){ .compare-modal-panel{ padding:16px; border-radius:12px } .compare-modal-icon{ width:40px;height:40px } }
                                            </style>
                                        </div>

                                        <div class="compare-table">
                                            <!-- Styles optimisés pour mobile -->
                                            <style>
                                            .compare-table { position: relative; }
                                            
                                            /* Desktop: tableau horizontal classique */
                                            @media (min-width: 768px) {
                                                .compare-row { display: flex; align-items: start; margin-bottom: 16px; padding: 14px; background: #fff; border-radius: 8px; border: 1px solid #e5e7eb; }
                                                .compare-field { min-width: 220px; font-weight: 600; color: #1f2937; padding: 12px; }
                                                .compare-col { flex: 1 1 0; padding: 12px; }
                                                .compare-product .remove-compare { position: absolute; top: 8px; right: 8px; width: 28px; height: 28px; border-radius: 50%; background: #fff; border: 1px solid #e5e7eb; display: flex; align-items: center; justify-content: center; z-index: 10; }
                                                .mobile-compare-card { display: none; }
                                            }
                                            
                                            /* Mobile: cartes verticales */
                                            @media (max-width: 767px) {
                                                .compare-row { display: none !important; }
                                                .compare-table { display: flex; flex-direction: column; gap: 0; }
                                                
                                                .mobile-compare-card {
                                                    display: block;
                                                    background: #ffffff;
                                                    border-radius: 12px;
                                                    padding: 20px;
                                                    margin-bottom: 16px;
                                                    box-shadow: 0 2px 8px rgba(0,0,0,0.08);
                                                    border: 1px solid #e5e7eb;
                                                    position: relative;
                                                }
                                                
                                                .mobile-compare-card .card-header {
                                                    display: flex;
                                                    align-items: center;
                                                    gap: 16px;
                                                    padding-bottom: 16px;
                                                    border-bottom: 2px solid #f3f4f6;
                                                    margin-bottom: 16px;
                                                }
                                                
                                                .mobile-compare-card .card-image {
                                                    flex: 0 0 140px;
                                                    width: 140px;
                                                    height: 140px;
                                                    border-radius: 12px;
                                                    overflow: hidden;
                                                    background: #f9fafb;
                                                    display: flex;
                                                    align-items: center;
                                                    justify-content: center;
                                                    border: 1px solid #e5e7eb;
                                                }
                                                
                                                .mobile-compare-card .card-image img {
                                                    width: 100%;
                                                    height: 100%;
                                                    object-fit: cover;
                                                }
                                                
                                                .mobile-compare-card .card-title-section {
                                                    flex: 1;
                                                    min-width: 0;
                                                }
                                                
                                                .mobile-compare-card .card-title {
                                                    font-size: 16px;
                                                    font-weight: 600;
                                                    color: #111827;
                                                    margin: 0 0 8px 0;
                                                    line-height: 1.3;
                                                    display: -webkit-box;
                                                    -webkit-line-clamp: 2;
                                                    -webkit-box-orient: vertical;
                                                    overflow: hidden;
                                                }
                                                
                                                .mobile-compare-card .card-price {
                                                    font-size: 20px;
                                                    font-weight: 700;
                                                    color: #f77034;
                                                    margin: 4px 0;
                                                }
                                                
                                                .mobile-compare-card .remove-compare {
                                                    position: absolute;
                                                    top: 12px;
                                                    right: 12px;
                                                    width: 32px;
                                                    height: 32px;
                                                    border-radius: 50%;
                                                    background: #ffffff;
                                                    border: 1px solid #e5e7eb;
                                                    display: flex;
                                                    align-items: center;
                                                    justify-content: center;
                                                    z-index: 10;
                                                    box-shadow: 0 2px 6px rgba(0,0,0,0.08);
                                                    color: #6b7280;
                                                    font-size: 16px;
                                                    transition: all 0.2s ease;
                                                }
                                                
                                                .mobile-compare-card .remove-compare:hover {
                                                    background: #fee2e2;
                                                    border-color: #f87171;
                                                    color: #dc2626;
                                                    transform: scale(1.05);
                                                }
                                                
                                                .mobile-compare-card .card-info {
                                                    display: flex;
                                                    flex-direction: column;
                                                    gap: 14px;
                                                }
                                                
                                                .mobile-compare-card .info-row {
                                                    display: flex;
                                                    flex-direction: column;
                                                    gap: 6px;
                                                }
                                                
                                                .mobile-compare-card .info-label {
                                                    font-size: 12px;
                                                    font-weight: 600;
                                                    color: #6b7280;
                                                    text-transform: uppercase;
                                                    letter-spacing: 0.5px;
                                                }
                                                
                                                .mobile-compare-card .info-value {
                                                    font-size: 14px;
                                                    color: #1f2937;
                                                    line-height: 1.5;
                                                }
                                                
                                                .mobile-compare-card .info-value.text-success {
                                                    color: #10b981;
                                                    font-weight: 600;
                                                }
                                                
                                                .mobile-compare-card .info-value.text-danger {
                                                    color: #ef4444;
                                                    font-weight: 600;
                                                }
                                                
                                                .mobile-compare-card .card-actions {
                                                    display: flex;
                                                    gap: 10px;
                                                    margin-top: 16px;
                                                    padding-top: 16px;
                                                    border-top: 1px solid #f3f4f6;
                                                }
                                                
                                                .mobile-compare-card .card-actions .btn {
                                                    flex: 1;
                                                    padding: 10px 16px;
                                                    font-size: 14px;
                                                    font-weight: 600;
                                                    border-radius: 8px;
                                                    text-align: center;
                                                }
                                                
                                                .mobile-compare-card .card-actions .btn-outline {
                                                    background: transparent;
                                                    border: 1.5px solid #e5e7eb;
                                                    color: #374151;
                                                }
                                                
                                                .mobile-compare-card .card-actions .btn-primary {
                                                    background: #f77034;
                                                    border: none;
                                                    color: #fff;
                                                    box-shadow: 0 2px 8px rgba(247,112,52,0.3);
                                                }
                                                
                                                .mobile-compare-card .compare-sizes,
                                                .mobile-compare-card .compare-stars {
                                                    display: flex;
                                                    flex-wrap: wrap;
                                                    gap: 6px;
                                                    align-items: center;
                                                }
                                                
                                                .mobile-compare-card .size-badge {
                                                    border: 1.5px solid #e5e7eb;
                                                    padding: 6px 12px;
                                                    border-radius: 6px;
                                                    font-size: 13px;
                                                    background: #fff;
                                                    font-weight: 500;
                                                    color: #374151;
                                                    cursor: pointer;
                                                    transition: all 0.2s ease;
                                                }
                                                
                                                .mobile-compare-card .size-badge.active {
                                                    border-color: #f77034;
                                                    background: #fff7ed;
                                                    color: #f77034;
                                                }
                                                
                                                .mobile-compare-card .swatch {
                                                    width: 28px;
                                                    height: 28px;
                                                    border-radius: 50%;
                                                    border: 2px solid #e5e7eb;
                                                    cursor: pointer;
                                                    transition: all 0.2s ease;
                                                }
                                                
                                                .mobile-compare-card .swatch.active {
                                                    border-color: #f77034;
                                                    box-shadow: 0 0 0 3px rgba(247,112,52,0.2);
                                                }
                                                
                                                .mobile-compare-card .ratings-text {
                                                    font-size: 13px;
                                                    color: #6b7280;
                                                    margin-top: 4px;
                                                }
                                                
                                                .compare-controls {
                                                    flex-direction: column !important;
                                                    align-items: stretch !important;
                                                    gap: 12px;
                                                    margin-bottom: 20px !important;
                                                }
                                                
                                                .compare-controls > div {
                                                    text-align: center;
                                                }
                                                
                                                .compare-controls .btn {
                                                    width: 100%;
                                                    padding: 12px;
                                                    font-size: 15px;
                                                }
                                            }
                                            </style>
                                            
                                            <!-- Version Desktop (tableau) -->
                                            <div class="compare-row compare-products d-flex align-items-start">
                                                <div class="compare-col compare-field" style="min-width:220px">Produit</div>
                                                <?php foreach ($products as $p): ?>
                                                    <div class="compare-col compare-product text-center" data-pid="<?php echo $p['p_id']; ?>" style="flex:1 1 0;">
                                                        <a href="#" class="btn remove-compare" data-product-id="<?php echo $p['p_id']; ?>" title="Retirer"><i class="w-icon-times-solid"></i></a>
                                                        <div class="product text-center">
                                                            <figure class="product-media">
                                                                <a href="cart.php?id=<?php echo $p['p_id']; ?>">
                                                                    <img src="boutique/admin_fin/assets/uploads/<?php echo htmlspecialchars($p['p_featured_photo']); ?>" alt="<?php echo htmlspecialchars($p['p_name']); ?>" style="max-width:160px;height:auto" />
                                                                </a>
                                                            </figure>
                                                            <div class="product-details">
                                                                <h3 class="product-name"><a href="cart.php?id=<?php echo $p['p_id']; ?>"><?php echo htmlspecialchars($p['p_name']); ?></a></h3>
                                                                <div class="product-price text-primary font-weight-bold">$<?php echo number_format($p['p_current_price'],2); ?></div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>

                                            <!-- Availability -->
                                            <div class="compare-row compare-availability d-flex align-items-center mt-3">
                                                <div class="compare-col compare-field" style="min-width:220px">Disponibilité</div>
                                                <?php foreach ($products as $p): ?>
                                                    <div class="compare-col compare-value text-center" data-pid="<?php echo $p['p_id']; ?>" style="flex:1 1 0">
                                                        <?php echo ((int)$p['p_qty'] > 0) ? '<span class="text-success">En stock</span>' : '<span class="text-danger">Rupture</span>'; ?>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>

                                            <!-- Boutique -->
                                            <div class="compare-row compare-boutique d-flex align-items-center mt-3">
                                                <div class="compare-col compare-field" style="min-width:220px">Boutique</div>
                                                <?php foreach ($products as $p): ?>
                                                    <div class="compare-col compare-value text-center" data-pid="<?php echo $p['p_id']; ?>" style="flex:1 1 0">
                                                        <?php echo htmlspecialchars($p['nom_boutique']); ?>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>

                                            <!-- Description -->
                                            <div class="compare-row compare-description d-flex align-items-start mt-3">
                                                <div class="compare-col compare-field" style="min-width:220px">Description</div>
                                                <?php foreach ($products as $p): ?>
                                                        <div class="compare-col compare-value" data-pid="<?php echo $p['p_id']; ?>" style="flex:1 1 0">
                                                            <?php
                                                            // Nettoie la description pour éviter l'affichage des balises HTML
                                                            $clean_desc = strip_tags($p['p_description']);
                                                            // Coupe proprement en UTF-8
                                                            $short = function_exists('mb_substr') ? mb_substr($clean_desc, 0, 220, 'UTF-8') : substr($clean_desc, 0, 220);
                                                            echo nl2br(htmlspecialchars($short));
                                                            ?>
                                                        </div>
                                                <?php endforeach; ?>
                                            </div>

                                            <!-- Sizes & Colors -->
                                            <style>
                                                .swatch { display:inline-block; width:20px; height:20px; border-radius:50%; border:1px solid #ddd; margin-right:6px; vertical-align:middle; cursor:pointer }
                                                .swatch.small { width:16px; height:16px }
                                                .swatch.active { box-shadow:0 0 0 3px rgba(43,108,176,0.12); border-color:#2b6cb0 }
                                                .compare-sizes { display:inline-flex; gap:6px; align-items:center; flex-wrap:wrap; }
                                                .compare-sizes .size-badge { border:1px solid #e6e6e6; padding:4px 8px; border-radius:4px; font-size:0.85rem; background:#fff; cursor:pointer; display:inline-block }
                                                .compare-sizes .size-badge.active { border-color:#2b6cb0; background:#eef6ff }
                                            </style>
                                            <div class="compare-row compare-attrs d-flex align-items-start mt-3">
                                                <div class="compare-col compare-field" style="min-width:220px">Tailles / Couleurs</div>
                                                <?php foreach ($products as $p): ?>
                                                    <?php
                                                    // Récupère tailles (id + nom)
                                                    $sizes = [];
                                                    $stmtS = $pdo->prepare("SELECT s.size_id, s.size_name FROM tbl_product_size ps JOIN tbl_size s ON ps.size_id = s.size_id WHERE ps.p_id = ?");
                                                    $stmtS->execute([$p['p_id']]);
                                                    foreach ($stmtS->fetchAll(PDO::FETCH_ASSOC) as $r) $sizes[] = $r;
                                                    // Récupère couleurs (id + name)
                                                    $colors = [];
                                                    $stmtC = $pdo->prepare("SELECT c.color_id, c.color_name FROM tbl_product_color pc JOIN tbl_color c ON pc.color_id = c.color_id WHERE pc.p_id = ?");
                                                    $stmtC->execute([$p['p_id']]);
                                                    foreach ($stmtC->fetchAll(PDO::FETCH_ASSOC) as $r) $colors[] = $r;
                                                    ?>
                                                    <div class="compare-col compare-value" data-pid="<?php echo $p['p_id']; ?>" style="flex:1 1 0">
                                                        <div><strong></strong>
                                                            <?php if($sizes): ?>
                                                                <span class="compare-sizes">
                                                                    <?php foreach($sizes as $sz): ?>
                                                                        <a href="#" role="button" tabindex="0" class="size-badge size" data-size-id="<?php echo htmlspecialchars($sz['size_id']); ?>"><?php echo htmlspecialchars($sz['size_name']); ?></a>
                                                                    <?php endforeach; ?>
                                                                </span>
                                                            <?php else: ?> - <?php endif; ?>
                                                        </div>
                                                        <div class="mt-2"><strong></strong>
                                                            <?php if($colors): ?>
                                                                <div>
                                                                    <?php foreach($colors as $c):
                                                                        // Try to use the color_name as a CSS color (hex or color name). Fallback to #eee.
                                                                        $bg = htmlspecialchars($c['color_name']);
                                                                        $safeBg = $bg ?: '#eee';
                                                                    ?>
                                                                        <button type="button" class="swatch color" aria-label="<?php echo htmlspecialchars($c['color_name']); ?>" data-color-id="<?php echo htmlspecialchars($c['color_id']); ?>" title="<?php echo htmlspecialchars($c['color_name']); ?>" style="background-color: <?php echo $safeBg; ?>;"></button>
                                                                    <?php endforeach; ?>
                                                                </div>
                                                            <?php else: ?> - <?php endif; ?>
                                                        </div>
                                                        <input type="hidden" id="selectedColor-<?php echo $p['p_id']; ?>" value="">
                                                        <input type="hidden" id="selectedSize-<?php echo $p['p_id']; ?>" value="">
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>

                                            <!-- Category -->
                                            <div class="compare-row cols-xl-5 cols-lg-4 cols-md-3 cols-2 compare-category mt-3">
                                                <div class="compare-col compare-field">Catégorie</div>
                                                <?php foreach ($products as $p): ?>
                                                    <?php
                                                    // Resolve category name (prefer top, then mid, then end)
                                                    $stmtCat = $pdo->prepare("SELECT (SELECT tcat_name FROM tbl_top_category WHERE tcat_id = ?) AS top_name, (SELECT mcat_name FROM tbl_mid_category WHERE mcat_id = ?) AS mid_name, (SELECT ecat_name FROM tbl_end_category WHERE ecat_id = ?) AS end_name");
                                                    $stmtCat->execute([$p['tcat_id'],$p['mcat_id'],$p['ecat_id']]);
                                                    $cn = $stmtCat->fetch(PDO::FETCH_ASSOC);
                                                    $category = $cn['top_name'] ?: $cn['mid_name'] ?: $cn['end_name'] ?: '-';
                                                    ?>
                                                    <div class="compare-col compare-value" data-pid="<?php echo $p['p_id']; ?>"><?php echo htmlspecialchars($category); ?></div>
                                                <?php endforeach; ?>
                                            </div>

                                            <!-- SKU -->
                                            <div class="compare-row cols-xl-5 cols-lg-4 cols-md-3 cols-2 compare-meta mt-3">
                                                <div class="compare-col compare-field">SKU</div>
                                                <?php foreach ($products as $p): ?>
                                                    <?php
                                                    $stmtSku = $pdo->prepare("SELECT sku FROM tbl_product WHERE p_id = ?");
                                                    $stmtSku->execute([$p['p_id']]);
                                                    $sr = $stmtSku->fetch(PDO::FETCH_ASSOC);
                                                    $sku = $sr['sku'] ?? '-';
                                                    ?>
                                                    <div class="compare-col compare-value" data-pid="<?php echo $p['p_id']; ?>"><?php echo htmlspecialchars($sku); ?></div>
                                                <?php endforeach; ?>
                                            </div>

                                            <!-- Ratings -->
                                            <style>
                                                /* Small inline styles for star rating display in compare table */
                                                .compare-star { display:inline-block; vertical-align:middle; margin-right:6px; }
                                                .compare-star svg { width:18px; height:18px; display:block; }
                                                .compare-rating-wrap { display:flex; flex-direction:column; align-items:center; gap:4px; }
                                                @media (max-width:600px){ .compare-star svg{ width:16px; height:16px } }
                                            </style>
                                            <div class="compare-row compare-rating d-flex align-items-center mt-3">
                                                <div class="compare-col compare-field" style="min-width:220px">Note moyenne</div>
                                                <?php foreach ($products as $p): ?>
                                                    <?php
                                                    $stmtR = $pdo->prepare("SELECT AVG(rating) as avg_r, COUNT(*) as cnt FROM tbl_rating WHERE p_id = ?");
                                                    $stmtR->execute([$p['p_id']]);
                                                    $rr = $stmtR->fetch(PDO::FETCH_ASSOC);
                                                    $avg = $rr ? round((float)$rr['avg_r'],1) : 0;
                                                    // rounded to nearest half for star display
                                                    $rounded = $avg ? round($avg * 2) / 2 : 0;
                                                    ?>
                                                    <div class="compare-col compare-value text-center" data-pid="<?php echo $p['p_id']; ?>" style="flex:1 1 0">
                                                        <div class="compare-rating-wrap" aria-hidden="true">
                                                            <div class="compare-stars">
                                                            <?php for($i=1;$i<=5;$i++):
                                                                $starId = 'half-' . $p['p_id'] . '-' . $i;
                                                                if($rounded >= $i):
                                                                    // full star
                                                            ?>
                                                                <span class="compare-star" title="<?php echo $i; ?> étoile<?php echo $i>1?'s':''; ?>">
                                                                    <svg viewBox="0 0 24 24" class="star-full" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path fill="#f5c518" d="M12 .587l3.668 7.431L24 9.748l-6 5.847L19.335 24 12 19.897 4.665 24 6 15.595 0 9.748l8.332-1.73L12 .587z"/></svg>
                                                                </span>
                                                            <?php elseif($rounded >= ($i - 0.5)): ?>
                                                                <span class="compare-star" title="<?php echo ($i-0.5); ?> étoile">
                                                                    <svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                                                                        <defs>
                                                                            <clipPath id="<?php echo $starId; ?>"><rect x="0" y="0" width="50%" height="100%"/></clipPath>
                                                                        </defs>
                                                                        <path d="M12 .587l3.668 7.431L24 9.748l-6 5.847L19.335 24 12 19.897 4.665 24 6 15.595 0 9.748l8.332-1.73L12 .587z" fill="#f5c518" clip-path="url(#<?php echo $starId; ?>)"/>
                                                                        <path d="M12 .587l3.668 7.431L24 9.748l-6 5.847L19.335 24 12 19.897 4.665 24 6 15.595 0 9.748l8.332-1.73L12 .587z" fill="#eee"/>
                                                                    </svg>
                                                                </span>
                                                            <?php else: ?>
                                                                <span class="compare-star" title="0 étoile">
                                                                    <svg viewBox="0 0 24 24" class="star-empty" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path fill="#eee" stroke="#d6d6d6" d="M12 .587l3.668 7.431L24 9.748l-6 5.847L19.335 24 12 19.897 4.665 24 6 15.595 0 9.748l8.332-1.73L12 .587z"/></svg>
                                                                </span>
                                                            <?php endif; endfor; ?>
                                                            </div>
                                                            <div class="ratings-text">
                                                                <?php echo $avg > 0 ? $avg . ' / 5 (' . ($rr['cnt'] ?? 0) . ' avis)' : '—'; ?>
                                                            </div>
                                                        </div>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>

                                            <!-- Action: Acheter -->
                                            <div class="compare-row compare-action d-flex align-items-center mt-4">
                                                <div class="compare-col compare-field" style="min-width:220px">Action</div>
                                                <?php foreach ($products as $p): ?>
                                                    <?php
                                                    // determine if product has sizes or colors (to require selection)
                                                    $stmtHasS = $pdo->prepare("SELECT COUNT(*) as cnt FROM tbl_product_size WHERE p_id = ?"); $stmtHasS->execute([$p['p_id']]); $hasSize = $stmtHasS->fetch(PDO::FETCH_ASSOC)['cnt']>0;
                                                    $stmtHasC = $pdo->prepare("SELECT COUNT(*) as cnt FROM tbl_product_color WHERE p_id = ?"); $stmtHasC->execute([$p['p_id']]); $hasColor = $stmtHasC->fetch(PDO::FETCH_ASSOC)['cnt']>0;
                                                    $needs = ($hasSize || $hasColor) ? 'disabled' : '';
                                                    ?>
                                                    <div class="compare-col compare-value text-center" data-pid="<?php echo $p['p_id']; ?>" style="flex:1 1 0">
                                                        <a href="cart.php?id=<?php echo $p['p_id']; ?>" class="btn btn-outline btn-sm">Voir</a>
                                                        <button type="button" class="btn btn-primary btn-sm ml-2 add-to-cart-from-compare" data-id="<?php echo $p['p_id']; ?>" <?php echo $needs; ?>>Ajouter au panier</button>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>

                                            <!-- Version Mobile (cartes) -->
                                            <?php foreach ($products as $p): ?>
                                                <?php
                                                // Récupérer toutes les données nécessaires pour chaque produit
                                                // Tailles
                                                $sizes = [];
                                                $stmtS = $pdo->prepare("SELECT s.size_id, s.size_name FROM tbl_product_size ps JOIN tbl_size s ON ps.size_id = s.size_id WHERE ps.p_id = ?");
                                                $stmtS->execute([$p['p_id']]);
                                                foreach ($stmtS->fetchAll(PDO::FETCH_ASSOC) as $r) $sizes[] = $r;
                                                
                                                // Couleurs
                                                $colors = [];
                                                $stmtC = $pdo->prepare("SELECT c.color_id, c.color_name FROM tbl_product_color pc JOIN tbl_color c ON pc.color_id = c.color_id WHERE pc.p_id = ?");
                                                $stmtC->execute([$p['p_id']]);
                                                foreach ($stmtC->fetchAll(PDO::FETCH_ASSOC) as $r) $colors[] = $r;
                                                
                                                // Catégorie
                                                $stmtCat = $pdo->prepare("SELECT (SELECT tcat_name FROM tbl_top_category WHERE tcat_id = ?) AS top_name, (SELECT mcat_name FROM tbl_mid_category WHERE mcat_id = ?) AS mid_name, (SELECT ecat_name FROM tbl_end_category WHERE ecat_id = ?) AS end_name");
                                                $stmtCat->execute([$p['tcat_id'],$p['mcat_id'],$p['ecat_id']]);
                                                $cn = $stmtCat->fetch(PDO::FETCH_ASSOC);
                                                $category = $cn['top_name'] ?: $cn['mid_name'] ?: $cn['end_name'] ?: '-';
                                                
                                                // Note
                                                $stmtR = $pdo->prepare("SELECT AVG(rating) as avg_r, COUNT(*) as cnt FROM tbl_rating WHERE p_id = ?");
                                                $stmtR->execute([$p['p_id']]);
                                                $rr = $stmtR->fetch(PDO::FETCH_ASSOC);
                                                $avg = $rr ? round((float)$rr['avg_r'],1) : 0;
                                                $rounded = $avg ? round($avg * 2) / 2 : 0;
                                                
                                                // Options
                                                $stmtHasS = $pdo->prepare("SELECT COUNT(*) as cnt FROM tbl_product_size WHERE p_id = ?");
                                                $stmtHasS->execute([$p['p_id']]);
                                                $hasSize = $stmtHasS->fetch(PDO::FETCH_ASSOC)['cnt']>0;
                                                
                                                $stmtHasC = $pdo->prepare("SELECT COUNT(*) as cnt FROM tbl_product_color WHERE p_id = ?");
                                                $stmtHasC->execute([$p['p_id']]);
                                                $hasColor = $stmtHasC->fetch(PDO::FETCH_ASSOC)['cnt']>0;
                                                
                                                // Ne pas désactiver par défaut, le JavaScript gèrera l'état
                                                ?>
                                                <div class="mobile-compare-card" data-pid="<?php echo $p['p_id']; ?>" data-has-size="<?php echo $hasSize ? '1' : '0'; ?>" data-has-color="<?php echo $hasColor ? '1' : '0'; ?>">
                                                    <a href="#" class="btn remove-compare" data-product-id="<?php echo $p['p_id']; ?>" title="Retirer">
                                                        <i class="w-icon-times-solid"></i>
                                                    </a>
                                                    
                                                    <div class="card-header">
                                                        <div class="card-image">
                                                            <a href="cart.php?id=<?php echo $p['p_id']; ?>">
                                                                <img src="boutique/admin_fin/assets/uploads/<?php echo htmlspecialchars($p['p_featured_photo']); ?>" alt="<?php echo htmlspecialchars($p['p_name']); ?>" />
                                                            </a>
                                                        </div>
                                                        <div class="card-title-section">
                                                            <h3 class="card-title">
                                                                <a href="cart.php?id=<?php echo $p['p_id']; ?>" style="color: inherit; text-decoration: none;">
                                                                    <?php echo htmlspecialchars($p['p_name']); ?>
                                                                </a>
                                                            </h3>
                                                            <div class="card-price">$<?php echo number_format($p['p_current_price'],2); ?></div>
                                                        </div>
                                                    </div>
                                                    
                                                    <div class="card-info">
                                                        <div class="info-row">
                                                            <div class="info-label">Disponibilité</div>
                                                            <div class="info-value <?php echo ((int)$p['p_qty'] > 0) ? 'text-success' : 'text-danger'; ?>">
                                                                <?php echo ((int)$p['p_qty'] > 0) ? '✓ En stock' : '✗ Rupture'; ?>
                                                            </div>
                                                        </div>
                                                        
                                                        <div class="info-row">
                                                            <div class="info-label">Boutique</div>
                                                            <div class="info-value"><?php echo htmlspecialchars($p['nom_boutique']); ?></div>
                                                        </div>
                                                        
                                                        <div class="info-row">
                                                            <div class="info-label">Catégorie</div>
                                                            <div class="info-value"><?php echo htmlspecialchars($category); ?></div>
                                                        </div>
                                                        
                                                        <?php if($sizes): ?>
                                                        <div class="info-row">
                                                            <div class="info-label">Tailles</div>
                                                            <div class="info-value">
                                                                <span class="compare-sizes">
                                                                    <?php foreach($sizes as $sz): ?>
                                                                        <a href="#" role="button" tabindex="0" class="size-badge size" data-size-id="<?php echo htmlspecialchars($sz['size_id']); ?>"><?php echo htmlspecialchars($sz['size_name']); ?></a>
                                                                    <?php endforeach; ?>
                                                                </span>
                                                            </div>
                                                        </div>
                                                        <?php endif; ?>
                                                        
                                                        <?php if($colors): ?>
                                                        <div class="info-row">
                                                            <div class="info-label">Couleurs</div>
                                                            <div class="info-value">
                                                                <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                                                                    <?php foreach($colors as $c):
                                                                        $bg = htmlspecialchars($c['color_name']);
                                                                        $safeBg = $bg ?: '#eee';
                                                                    ?>
                                                                        <button type="button" class="swatch color" aria-label="<?php echo htmlspecialchars($c['color_name']); ?>" data-color-id="<?php echo htmlspecialchars($c['color_id']); ?>" title="<?php echo htmlspecialchars($c['color_name']); ?>" style="background-color: <?php echo $safeBg; ?>;"></button>
                                                                    <?php endforeach; ?>
                                                                </div>
                                                            </div>
                                                        </div>
                                                        <?php endif; ?>
                                                        
                                                        <?php if($avg > 0): ?>
                                                        <div class="info-row">
                                                            <div class="info-label">Note</div>
                                                            <div class="info-value">
                                                                <div class="compare-stars" style="margin-bottom: 2px;">
                                                                    <?php for($i=1;$i<=5;$i++):
                                                                        $starId = 'mob-half-' . $p['p_id'] . '-' . $i;
                                                                        if($rounded >= $i):
                                                                    ?>
                                                                        <span class="compare-star" title="<?php echo $i; ?> étoile<?php echo $i>1?'s':''; ?>">
                                                                            <svg viewBox="0 0 24 24" class="star-full" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path fill="#f5c518" d="M12 .587l3.668 7.431L24 9.748l-6 5.847L19.335 24 12 19.897 4.665 24 6 15.595 0 9.748l8.332-1.73L12 .587z"/></svg>
                                                                        </span>
                                                                    <?php elseif($rounded >= ($i - 0.5)): ?>
                                                                        <span class="compare-star" title="<?php echo ($i-0.5); ?> étoile">
                                                                            <svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                                                                                <defs>
                                                                                    <clipPath id="<?php echo $starId; ?>"><rect x="0" y="0" width="50%" height="100%"/></clipPath>
                                                                                </defs>
                                                                                <path d="M12 .587l3.668 7.431L24 9.748l-6 5.847L19.335 24 12 19.897 4.665 24 6 15.595 0 9.748l8.332-1.73L12 .587z" fill="#f5c518" clip-path="url(#<?php echo $starId; ?>)"/>
                                                                                <path d="M12 .587l3.668 7.431L24 9.748l-6 5.847L19.335 24 12 19.897 4.665 24 6 15.595 0 9.748l8.332-1.73L12 .587z" fill="#eee"/>
                                                                            </svg>
                                                                        </span>
                                                                    <?php else: ?>
                                                                        <span class="compare-star" title="0 étoile">
                                                                            <svg viewBox="0 0 24 24" class="star-empty" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path fill="#eee" stroke="#d6d6d6" d="M12 .587l3.668 7.431L24 9.748l-6 5.847L19.335 24 12 19.897 4.665 24 6 15.595 0 9.748l8.332-1.73L12 .587z"/></svg>
                                                                        </span>
                                                                    <?php endif; endfor; ?>
                                                                </div>
                                                                <div class="ratings-text">
                                                                    <?php echo $avg . ' / 5 (' . ($rr['cnt'] ?? 0) . ' avis)'; ?>
                                                                </div>
                                                            </div>
                                                        </div>
                                                        <?php endif; ?>
                                                        
                                                        <input type="hidden" id="selectedColor-<?php echo $p['p_id']; ?>" value="">
                                                        <input type="hidden" id="selectedSize-<?php echo $p['p_id']; ?>" value="">
                                                    </div>
                                                    
                                                    <div class="card-actions">
                                                        <a href="cart.php?id=<?php echo $p['p_id']; ?>" class="btn btn-outline btn-sm">Voir</a>
                                                        <button type="button" class="btn btn-primary btn-sm add-to-cart-from-compare" data-id="<?php echo $p['p_id']; ?>">Ajouter au panier</button>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>

                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
            <!-- End of Page Content -->
        </main>
        <!-- End of Main -->
<?php  require('partials/footer.php');?>

 <!-- Scripts spécifiques comparaison -->
                <script>
                // Wrap handlers to run after DOM is ready and add small polyfills/logging to help debug why clicks might not fire
                (function(){
                    // closest polyfill (very small)
                    if (typeof Element !== 'undefined' && !Element.prototype.closest) {
                        Element.prototype.closest = function(s) {
                            var el = this;
                            do {
                                if (el.matches && el.matches(s)) return el;
                                el = el.parentElement || el.parentNode;
                            } while (el !== null && el.nodeType === 1);
                            return null;
                        };
                    }

                    function initCompareHandlers(){
                        console.debug('initCompareHandlers');
                        // Retirer un produit de la comparaison
                        document.querySelectorAll('.remove-compare').forEach(btn => {
                            btn.removeEventListener && btn.removeEventListener('click', removeCompareHandler);
                            btn.addEventListener('click', removeCompareHandler);
                        });

                        // Effacer toute la comparaison (open modal)
                        var clearBtn = document.getElementById('clear-compare');
                        if(clearBtn){ clearBtn.removeEventListener && clearBtn.removeEventListener('click', clearCompareHandler); clearBtn.addEventListener('click', clearCompareHandler); }

                        // Wire modal confirm/cancel if present
                        var clearModal = document.getElementById('clearCompareModal');
                        if(clearModal){
                            var btnCancel = document.getElementById('clearCompareCancel');
                            var btnConfirm = document.getElementById('clearCompareConfirm');
                            if(btnCancel){ btnCancel.removeEventListener && btnCancel.removeEventListener('click', function(){}); btnCancel.addEventListener('click', function(ev){ ev.preventDefault(); clearModal.style.display = 'none'; clearModal.setAttribute('aria-hidden','true'); }); }
                            if(btnConfirm){ btnConfirm.removeEventListener && btnConfirm.removeEventListener('click', function(){}); btnConfirm.addEventListener('click', function(ev){ ev.preventDefault(); performClearCompare(clearModal); }); }
                            // close when clicking the backdrop
                            clearModal.querySelector('.compare-modal-backdrop') && clearModal.querySelector('.compare-modal-backdrop').addEventListener('click', function(){ clearModal.style.display='none'; clearModal.setAttribute('aria-hidden','true'); });
                        }

                        // Initialize buttons state
                        document.querySelectorAll('.add-to-cart-from-compare').forEach(function(b){ 
                            if(b && b.dataset && b.dataset.id) {
                                checkEnableForPid(b.dataset.id);
                                // Ajouter un listener direct en plus du delegated
                                b.addEventListener('click', function(e){
                                    console.log('Direct click on add to cart button');
                                });
                            }
                        });
                        // Also attach direct listeners to swatches and sizes to aid debugging and improve responsiveness
                        document.querySelectorAll('.swatch.color').forEach(function(el){ el.removeEventListener && el.removeEventListener('click', function(){}); el.addEventListener('click', function(e){ console.debug('direct swatch click', this, e); }); });
                        document.querySelectorAll('.size-badge.size').forEach(function(el){ el.removeEventListener && el.removeEventListener('click', function(){}); el.addEventListener('click', function(e){ console.debug('direct size click', this, e); }); });
                    }

                    function removeCompareHandler(e){
                        e.preventDefault();
                        var pid = this.dataset.productId;
                        if(!pid) return;
                        // include boutique name when available (fallback compatibility)
                        var _params = { product_id: pid };
                        try{
                            var _nb = document.getElementById('nom-boutique');
                            if(_nb && _nb.value) _params.boutique = _nb.value;
                        }catch(_){ }
                        fetch('add_to_compare_ajax.php', {
                            method: 'POST',
                            headers: {'Content-Type':'application/x-www-form-urlencoded'},
                            body: new URLSearchParams(_params)
                        }).then(r => r.json()).then(json => {
                            if(json.status === 'success') location.reload();
                            else if(typeof showToast === 'function') showToast('warning', json.message || 'Erreur');
                            else alert(json.message || 'Erreur');
                        }).catch(()=> { if(typeof showToast === 'function') showToast('error','Erreur serveur'); else alert('Erreur serveur'); });
                    }

                    function clearCompareHandler(e){
                        if(e && e.preventDefault) e.preventDefault();
                        var modal = document.getElementById('clearCompareModal');
                        if(modal){ modal.style.display = 'flex'; modal.setAttribute('aria-hidden','false'); return; }
                        // fallback to confirm if modal not present
                        if(!confirm('Effacer tous les produits de la comparaison ?')) return;
                        performClearCompare();
                    }

                    function performClearCompare(modal){
                        fetch('clear_compare_session.php', { method: 'POST' })
                            .then(r => r.json()).then(j => {
                                if(modal){ modal.style.display='none'; modal.setAttribute('aria-hidden','true'); }
                                if(j.status === 'success') location.reload();
                                else if(typeof showToast === 'function') showToast('error','Erreur');
                                else alert('Erreur');
                            })
                            .catch(()=> { if(typeof showToast === 'function') showToast('error','Erreur serveur'); else alert('Erreur serveur'); });
                    }

                    // Delegated click handler for selections and add-to-cart
                    document.addEventListener('click', function delegatedCompareClick(e){
                        // color swatch
                        var sw = e.target.closest && e.target.closest('.swatch.color');
                        if(sw){
                            e.preventDefault();
                            console.log('Color swatch clicked');
                            var pidEl = sw.closest('[data-pid]');
                            var pid = pidEl ? pidEl.dataset.pid : null;
                            if(!pid){ var inputs = sw.parentElement.querySelectorAll('input[id^="selectedColor-"]'); if(inputs.length) pid = inputs[0].id.replace('selectedColor-',''); }
                            console.log('Color - Product ID:', pid);
                            if(!pid) return;
                            // Support both desktop (.compare-col) and mobile (.mobile-compare-card) structures
                            var container = pidEl || document.getElementById('selectedColor-'+pid)?.closest('.compare-col') || document.getElementById('selectedColor-'+pid)?.closest('.mobile-compare-card') || sw.parentElement;
                            console.log('Color - Container found:', !!container);
                            (container||sw.parentElement).querySelectorAll('.swatch.color').forEach(function(x){ x.classList.remove('active'); });
                            sw.classList.add('active');
                            var hid = document.getElementById('selectedColor-'+pid);
                            if(hid) {
                                hid.value = sw.dataset.colorId || '';
                                console.log('Color set to:', hid.value);
                            }
                            checkEnableForPid(pid);
                            return;
                        }

                        // size click
                        var s = e.target.closest && e.target.closest('.size-badge.size');
                        if(s){
                            e.preventDefault();
                            console.log('Size badge clicked');
                            var pidEl = s.closest('[data-pid]');
                            var pid = pidEl ? pidEl.dataset.pid : null;
                            if(!pid){ var inputs = s.parentElement.querySelectorAll('input[id^="selectedSize-"]'); if(inputs.length) pid = inputs[0].id.replace('selectedSize-',''); }
                            console.log('Size - Product ID:', pid);
                            if(!pid) return;
                            // Support both desktop (.compare-col) and mobile (.mobile-compare-card) structures
                            var container = pidEl || document.getElementById('selectedSize-'+pid)?.closest('.compare-col') || document.getElementById('selectedSize-'+pid)?.closest('.mobile-compare-card') || s.parentElement;
                            console.log('Size - Container found:', !!container);
                            (container||s.parentElement).querySelectorAll('.size-badge.size').forEach(function(x){ x.classList.remove('active'); });
                            s.classList.add('active');
                            var hid = document.getElementById('selectedSize-'+pid);
                            if(hid) {
                                hid.value = s.dataset.sizeId || '';
                                console.log('Size set to:', hid.value);
                            }
                            checkEnableForPid(pid);
                            return;
                        }

                        // add to cart
                        var add = e.target.closest && e.target.closest('.add-to-cart-from-compare');
                        if(add){
                            e.preventDefault();
                            console.log('Add to cart clicked');
                            var pid = add.dataset.id;
                            console.log('Product ID:', pid);
                            
                            if(!pid) {
                                console.error('No product ID found');
                                return;
                            }
                            
                            var selectedColor = document.getElementById('selectedColor-'+pid)?.value || '';
                            var selectedSize = document.getElementById('selectedSize-'+pid)?.value || '';
                            console.log('Selected color:', selectedColor, 'Selected size:', selectedSize);
                            
                            // Support both desktop and mobile structures
                            var container = document.querySelector('.compare-col.compare-value[data-pid="'+pid+'"]') || document.querySelector('.mobile-compare-card[data-pid="'+pid+'"]');
                            console.log('Container found:', !!container);
                            
                            var hasColorPid = !!(container && container.querySelectorAll('.swatch.color').length>0);
                            var hasSizePid = !!(container && container.querySelectorAll('.size-badge.size').length>0);
                            console.log('Has color:', hasColorPid, 'Has size:', hasSizePid);
                            
                            if( (hasColorPid && !selectedColor) || (hasSizePid && !selectedSize) ){
                                console.warn('Missing selection - color:', hasColorPid && !selectedColor, 'size:', hasSizePid && !selectedSize);
                                if(typeof showToast === 'function') showToast('warning','Veuillez sélectionner la couleur et/ou la taille avant d\'ajouter au panier.');
                                else alert('Veuillez sélectionner la couleur et/ou la taille avant d\'ajouter au panier.');
                                return;
                            }
                            // Try to resolve boutique for this product from the compare table (fallback to #nom-boutique)
                            var boutiqueVal = '';
                            try{
                                var boutiqueEl = document.querySelector('.compare-row.compare-boutique .compare-col.compare-value[data-pid="'+pid+'"]');
                                // For mobile, try to get from the mobile card
                                if(!boutiqueEl || !boutiqueEl.textContent.trim()) {
                                    var mobileCard = document.querySelector('.mobile-compare-card[data-pid="'+pid+'"]');
                                    console.log('Mobile card found:', !!mobileCard);
                                    if(mobileCard) {
                                        var boutiqueInfoRow = Array.from(mobileCard.querySelectorAll('.info-row')).find(function(row){
                                            var label = row.querySelector('.info-label');
                                            return label && label.textContent.toLowerCase().includes('boutique');
                                        });
                                        console.log('Boutique info row found:', !!boutiqueInfoRow);
                                        if(boutiqueInfoRow) {
                                            var valueEl = boutiqueInfoRow.querySelector('.info-value');
                                            if(valueEl) boutiqueVal = valueEl.textContent.trim();
                                        }
                                    }
                                } else {
                                    boutiqueVal = (boutiqueEl.textContent || boutiqueEl.innerText || '').trim();
                                }
                                if(!boutiqueVal){ var nb = document.getElementById('nom-boutique'); if(nb && nb.value) boutiqueVal = nb.value; }
                            }catch(err){ 
                                console.error('Error getting boutique:', err);
                                try{ var nb = document.getElementById('nom-boutique'); if(nb && nb.value) boutiqueVal = nb.value; }catch(__){}
                            }
                            
                            console.log('Boutique:', boutiqueVal);
                            
                            var payload = { products: [{ id: pid, qty: 1, boutique: boutiqueVal, color_id: selectedColor, size_id: selectedSize }] };
                            console.log('Sending payload:', payload);
                            
                            fetch('add_to_cart_ajax_f.php', {
                                method:'POST',
                                headers: {'Content-Type':'application/json'},
                                body: JSON.stringify(payload)
                            }).then(r => {
                                console.log('Response received:', r.status);
                                return r.json();
                            }).then(j => {
                                console.log('Response data:', j);
                                if(j.status === 'success') { 
                                    if(typeof showToast === 'function') showToast('success','Produit ajouté au panier'); 
                                    else alert('Produit ajouté au panier'); 
                                    setTimeout(function(){ location.reload(); }, 500);
                                }
                                else {
                                    if(typeof showToast === 'function') showToast('warning', j.message || 'Erreur');
                                    else alert(j.message || 'Erreur');
                                }
                            }).catch(err => { 
                                console.error('Fetch error:', err);
                                if(typeof showToast === 'function') showToast('error','Erreur serveur'); 
                                else alert('Erreur serveur'); 
                            });
                            return;
                        }
                    });

                    // helper to enable/disable add-to-cart button for pid
                    function checkEnableForPid(pid){
                        console.log('Checking enable for PID:', pid);
                        // Support both desktop and mobile structures
                        var container = document.querySelector('.compare-col.compare-value[data-pid="'+pid+'"]') || document.querySelector('.mobile-compare-card[data-pid="'+pid+'"]');
                        var btn = document.querySelector('.add-to-cart-from-compare[data-id="'+pid+'"]');
                        console.log('Button found:', !!btn, 'Container found:', !!container);
                        if(!btn) return;
                        // determine if this product has size/color options in its own column/card
                        var hasColor = !!(container && container.querySelectorAll('.swatch.color').length>0);
                        var hasSize = !!(container && container.querySelectorAll('.size-badge.size').length>0);
                        var selC = document.getElementById('selectedColor-'+pid)?.value || '';
                        var selS = document.getElementById('selectedSize-'+pid)?.value || '';
                        console.log('Has color:', hasColor, 'Selected:', selC, 'Has size:', hasSize, 'Selected:', selS);
                        // button enabled only when all required selections are present
                        if( (hasColor && !selC) || (hasSize && !selS) ){
                            console.log('Button disabled - missing selections');
                            btn.setAttribute('disabled','disabled');
                            return false;
                        }
                        console.log('Button enabled');
                        btn.removeAttribute('disabled');
                        return true;
                    }

                    // Run init on DOMContentLoaded
                    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', initCompareHandlers); else initCompareHandlers();
                })();
                </script>

    <!-- Plugin JS File -->
    <script src="assets/vendor/jquery/jquery.min.js"></script>
    <script src="assets/vendor/imagesloaded/imagesloaded.pkgd.min.js"></script>
    <script src="assets/vendor/magnific-popup/jquery.magnific-popup.min.js"></script>
    <script src="assets/vendor/swiper/swiper-bundle.min.js"></script>
    <script src="assets/vendor/zoom/jquery.zoom.js"></script>
    <script src="assets/vendor/photoswipe/photoswipe.min.js"></script>
    <script src="assets/vendor/photoswipe/photoswipe-ui-default.min.js"></script>
    <script src="assets/js/main.min.js"></script>
</body>

</html>