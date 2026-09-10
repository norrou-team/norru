<?php
// sidebar-shop.php
// Doit être inclus dans une page où $pdo est défini (connexion PDO utf8mb4)
$stmtTop = $pdo->prepare("SELECT tcat_id, tcat_name FROM tbl_top_category WHERE show_on_menu = 1 ORDER BY tcat_name ASC");
$stmtTop->execute();
$topCats = $stmtTop->fetchAll(PDO::FETCH_ASSOC);
?>
<aside class="sidebar shop-sidebar left-sidebar sticky-sidebar-wrapper">
    <div class="sidebar-overlay"></div>
    <a class="sidebar-close" href="#"><i class="close-icon"></i></a>
    <div class="sidebar-content scrollable">

        <div class="filter-actions">
            <label>Filter :</label>
            <a href="#" class="btn btn-dark btn-link filter-clean">Clean All</a>
        </div>

        <!-- Categories: Top -> Mid -> End -->
        <div class="widget widget-collapsible">
            <h3 class="widget-title"><span>Categories</span></h3>
            <div class="widget-body">
                <ul class="filter-items category-list">
                    <?php foreach($topCats as $t): ?>
                        <li class="top-cat">
                            <a href="#" class="cat-toggle top-link" data-tcat="<?= $t['tcat_id'] ?>">
                                <?= htmlspecialchars($t['tcat_name']) ?>
                            </a>

                            <?php
                            // Récupère les mid categories pour ce top
                            $stmtMid = $pdo->prepare("SELECT mcat_id, mcat_name FROM tbl_mid_category WHERE tcat_id = ? ORDER BY mcat_name ASC");
                            $stmtMid->execute([$t['tcat_id']]);
                            $midCats = $stmtMid->fetchAll(PDO::FETCH_ASSOC);
                            if(!empty($midCats)):
                            ?>
                                <ul class="mid-list" style="display:none; margin-left:12px;">
                                    <?php foreach($midCats as $m): ?>
                                        <li class="mid-cat">
                                            <a href="#" class="mid-link" data-mcat="<?= $m['mcat_id'] ?>"><?= htmlspecialchars($m['mcat_name']) ?></a>

                                            <?php
                                            // Récupère les end categories pour ce mid
                                            $stmtEnd = $pdo->prepare("SELECT ecat_id, ecat_name FROM tbl_end_category WHERE mcat_id = ? ORDER BY ecat_name ASC");
                                            $stmtEnd->execute([$m['mcat_id']]);
                                            $endCats = $stmtEnd->fetchAll(PDO::FETCH_ASSOC);
                                            if(!empty($endCats)):
                                            ?>
                                                <ul class="end-list" style="display:none; margin-left:12px;">
                                                    <?php foreach($endCats as $e): ?>
                                                        <li>
                                                            <a href="#" class="end-link" data-ecat="<?= $e['ecat_id'] ?>"><?= htmlspecialchars($e['ecat_name']) ?></a>
                                                        </li>
                                                    <?php endforeach; ?>
                                                </ul>
                                            <?php endif; ?>

                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>

        <!-- Price -->
        <div class="widget widget-collapsible">
            <h3 class="widget-title"><span>Price</span></h3>
            <div class="widget-body">
                <form id="price-filter" class="price-range">
                    <input type="number" name="min_price" class="min_price text-center" placeholder="Min">
                    <span class="delimiter">-</span>
                    <input type="number" name="max_price" class="max_price text-center" placeholder="Max">
                    <button type="submit" class="btn btn-primary btn-rounded">Go</button>
                </form>
                <ul class="filter-items quick-prices mt-2">
                    <li><a href="#" class="price-quick" data-min="0" data-max="100">$0 - $100</a></li>
                    <li><a href="#" class="price-quick" data-min="100" data-max="300">$100 - $300</a></li>
                    <li><a href="#" class="price-quick" data-min="300" data-max="500">$300 - $500</a></li>
                    <li><a href="#" class="price-quick" data-min="500" data-max="999999">$500+</a></li>
                </ul>
            </div>
        </div>

        <!-- Size -->
        <div class="widget widget-collapsible">
            <h3 class="widget-title"><span>Size</span></h3>
            <ul class="widget-body filter-items item-check mt-1">
                <?php $sizes = ['Extra Large','Large','Medium','Small']; foreach($sizes as $s): ?>
                    <li><a href="#" class="filter-size" data-size="<?= htmlspecialchars($s) ?>"><?= htmlspecialchars($s) ?></a></li>
                <?php endforeach; ?>
            </ul>
        </div>

        <!-- Brand -->
        <div class="widget widget-collapsible">
            <h3 class="widget-title"><span>Brand</span></h3>
            <ul class="widget-body filter-items item-check mt-1">
                <?php
                // Optionnel : récupérer dynamiquement les marques depuis tbl_product (distinct)
                $stmtBrand = $pdo->query("SELECT DISTINCT p_brand FROM tbl_product WHERE p_brand IS NOT NULL AND p_brand <> '' ORDER BY p_brand ASC LIMIT 100");
                while($b = $stmtBrand->fetchColumn()) {
                    echo '<li><a href="#" class="filter-brand" data-brand="'.htmlspecialchars($b).'">'.htmlspecialchars($b).'</a></li>';
                }
                ?>
            </ul>
        </div>

        <!-- Color -->
        <div class="widget widget-collapsible">
            <h3 class="widget-title"><span>Color</span></h3>
            <ul class="widget-body filter-items item-check">
                <?php
                // Optionnel : récupérer dynamiquement les couleurs depuis tbl_product (distinct)
                $stmtColor = $pdo->query("SELECT DISTINCT p_color FROM tbl_product WHERE p_color IS NOT NULL AND p_color <> '' ORDER BY p_color ASC LIMIT 100");
                while($c = $stmtColor->fetchColumn()) {
                    echo '<li><a href="#" class="filter-color" data-color="'.htmlspecialchars($c).'">'.htmlspecialchars($c).'</a></li>';
                }
                ?>
            </ul>
        </div>

    </div>
</aside>
