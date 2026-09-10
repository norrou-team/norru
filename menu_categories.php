<?php
// Récupérer toutes les catégories principales visibles
$stmtTop = $pdo->prepare("SELECT * FROM tbl_top_category WHERE show_on_menu = 1");
$stmtTop->execute();
$topCats = $stmtTop->fetchAll(PDO::FETCH_ASSOC);

// Séparer les catégories avec sous-catégories et celles sans
$catsWithSub = [];
$catsWithoutSub = [];

foreach ($topCats as $tcat) {
    $stmtMid = $pdo->prepare("SELECT COUNT(*) FROM tbl_mid_category WHERE tcat_id = ?");
    $stmtMid->execute([$tcat['tcat_id']]);
    $hasSub = $stmtMid->fetchColumn() > 0;

    if ($hasSub) {
        $catsWithSub[] = $tcat;
    } else {
        $catsWithoutSub[] = $tcat;
    }
}

// Fusionner : d'abord celles avec sous-catégories, puis le reste
$topCatsOrdered = array_merge($catsWithSub, $catsWithoutSub);

// Fonction pour obtenir une image en ligne si aucune image locale
function getBannerImage($localPath, $categoryName) {
    if (!empty($localPath) && file_exists($localPath)) {
        return $localPath;
    }
    // Images en ligne par défaut pour chaque catégorie
    $defaultImages = [
        'Mode & Luxe' => 'https://images.unsplash.com/photo-1600180758895-0c15b63bc60e?auto=format&fit=crop&w=235&h=347',
        'Maison & Jardin' => 'https://images.unsplash.com/photo-1616627983049-86d8e07e03d8?auto=format&fit=crop&w=235&h=347',
        'Électronique & Technologie' => 'https://images.unsplash.com/photo-1580910051071-cf7242d2aa0b?auto=format&fit=crop&w=235&h=347',
        'Beauté & Parfums' => 'https://images.unsplash.com/photo-1600185364519-cc5fa8c872b6?auto=format&fit=crop&w=235&h=347',
        'Automobile & Moto' => 'https://images.unsplash.com/photo-1549924231-f129b911e442?auto=format&fit=crop&w=235&h=347',
        'Sport & Fitness' => 'https://images.unsplash.com/photo-1599058917217-7e8f7880a45b?auto=format&fit=crop&w=235&h=347',
        'Voyage & Bagages' => 'https://images.unsplash.com/photo-1583355793127-4c5e1b5f8d8f?auto=format&fit=crop&w=235&h=347',
        'Art & Collection' => 'https://images.unsplash.com/photo-1504198453319-5ce911bafcde?auto=format&fit=crop&w=235&h=347',
        'Enfants & Bébé' => 'https://images.unsplash.com/photo-1595256119795-7e97946c4a0f?auto=format&fit=crop&w=235&h=347',
        'Animaux Premium' => 'https://images.unsplash.com/photo-1560807707-8cc77767d783?auto=format&fit=crop&w=235&h=347',
        'Gourmet & Épicerie Fine' => 'https://images.unsplash.com/photo-1561047029-3000a5f7d76e?auto=format&fit=crop&w=235&h=347',
        'Gaming & High-Tech' => 'https://images.unsplash.com/photo-1603791440384-56cd371ee9a7?auto=format&fit=crop&w=235&h=347'
    ];
    return $defaultImages[$categoryName] ?? 'https://images.unsplash.com/photo-1523275335684-37898b6baf30?auto=format&fit=crop&w=235&h=347';
}
?>

<div class="dropdown-box">
    <ul class="menu vertical-menu category-menu">
        <?php foreach ($topCatsOrdered as $tcat): ?>
            <li>
                <a href="shop.php?tcat_id=<?= $tcat['tcat_id'] ?>">
                    <i class="<?= htmlspecialchars($tcat['icon_class']) ?>"></i>
                    <?= htmlspecialchars($tcat['tcat_name']) ?>
                </a>

                <?php
                // Récupérer les catégories intermédiaires
                $stmtMid = $pdo->prepare("SELECT * FROM tbl_mid_category WHERE tcat_id = ? ORDER BY mcat_name ASC");
                $stmtMid->execute([$tcat['tcat_id']]);
                $midCats = $stmtMid->fetchAll(PDO::FETCH_ASSOC);
                ?>

                <?php if (!empty($midCats)): ?>
                    <ul class="megamenu">
                        <?php foreach ($midCats as $mcat): ?>
                            <li>
                                <h4 class="menu-title"><?= htmlspecialchars($mcat['mcat_name']) ?></h4>
                                <hr class="divider">

                                <ul>
                                    <?php
                                    // Récupérer les sous-catégories finales
                                    $stmtEnd = $pdo->prepare("SELECT * FROM tbl_end_category WHERE mcat_id = ? ORDER BY ecat_name ASC");
                                    $stmtEnd->execute([$mcat['mcat_id']]);
                                    $endCats = $stmtEnd->fetchAll(PDO::FETCH_ASSOC);
                                    ?>

                                    <?php foreach ($endCats as $ecat): ?>
                                        <li>
                                            <a href="shop.php?ecat_id=<?= $ecat['ecat_id'] ?>">
                                                <?= htmlspecialchars($ecat['ecat_name']) ?>
                                            </a>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            </li>
                        <?php endforeach; ?>

                        <!-- Bannière catégorie -->
                        <li>
                             <div class="banner-fixed menu-banner menu-banner2">
                                                        <figure>
                                                            <img src="<?= getBannerImage('uploads/' . $tcat['image_categorie'], $tcat['tcat_name']) ?>" alt="Menu Banner"
                                                                width="235" height="347" alt="<?= htmlspecialchars($tcat['tcat_name']) ?>" />
                                                        </figure>
                                                        <div class="banner-content">
                                                            <div class="banner-price-info mb-1 ls-normal">Get up to
                                                                <strong
                                                                    class="text-primary text-uppercase">20%Off</strong>
                                                            </div>
                                                            <h3 class="banner-title ls-normal">Hot Sales</h3>
                                                            <a href="shop.php?tcat_id=<?= $tcat['tcat_id'] ?>"
                                                                class="btn btn-dark btn-sm btn-link btn-slide-right btn-icon-right">
                                                               Voir maintenant<i class="w-icon-long-arrow-right"></i>
                                                            </a>
                                                        </div>
                                                    </div>
                           <!-- <div class="menu-banner banner-fixed">
                                <figure>
                                    <img src="<?= getBannerImage('uploads/' . $tcat['image_categorie'], $tcat['tcat_name']) ?>"
                                         alt="<?= htmlspecialchars($tcat['tcat_name']) ?>"
                                         width="235" height="347" />
                                </figure>
                                <div class="banner-content">
                                    <div class="banner-price-info mb-1 ls-normal">
                                        Découvrez nos <strong class="text-primary text-uppercase">offres spéciales</strong>
                                    </div>
                                    <h3 class="banner-title ls-normal"><?= htmlspecialchars($tcat['tcat_name']) ?></h3>
                                    <a href="shop.php?tcat_id=<?= $tcat['tcat_id'] ?>"
                                       class="btn btn-dark btn-sm btn-link btn-slide-right btn-icon-right">
                                        Voir maintenant<i class="w-icon-long-arrow-right"></i>
                                    </a>
                                </div>
                            </div>-->
                        </li>
                    </ul>
                <?php endif; ?>
            </li>
        <?php endforeach; ?>

        <!-- Lien pour tout afficher -->
        <li>
            <a href="all_categories.php" class="font-weight-bold text-primary text-uppercase ls-25">
                Voir toutes les catégories<i class="w-icon-angle-right"></i>
            </a>
        </li>
    </ul>
</div>
