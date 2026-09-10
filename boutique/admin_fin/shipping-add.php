<?php
// shipping-add.php
require_once('header.php');


$id_boutique = isset($_GET['id']) ? (int)$_GET['id'] : null;
if (!$id_boutique) {
    echo "<div class='alert alert-danger'>Boutique non spécifiée.</div>";
    require_once('footer.php');
    exit;
}

$errors = []; $success = null;

/* ---------- charger pays, villes, communes pour la boutique ---------- */
$stmt = $pdo->prepare("SELECT id, country_code, country_name FROM tbl_boutique_country WHERE boutique_id = ? ORDER BY country_name");
$stmt->execute([$id_boutique]); $countries = $stmt->fetchAll(PDO::FETCH_ASSOC);

// load all cities & communes grouped (for JS)
$cstmt = $pdo->prepare("SELECT id, country_id, city_name FROM tbl_boutique_city WHERE boutique_id = ? ORDER BY city_name");
$cstmt->execute([$id_boutique]); $cities = $cstmt->fetchAll(PDO::FETCH_ASSOC);

$comstmt = $pdo->prepare("SELECT id, city_id, commune_name FROM tbl_boutique_commune WHERE boutique_id = ? ORDER BY commune_name");
$comstmt->execute([$id_boutique]); $communes = $comstmt->fetchAll(PDO::FETCH_ASSOC);

// group arrays for JS
$zonesByCountry = [];
foreach($cities as $ct) $zonesByCountry[$ct['country_id']][] = $ct;
$communesByCity = [];
foreach($communes as $cm) $communesByCity[$cm['city_id']][] = $cm;

/* ---------- handle POST ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_shipping'])) {
    $country_id = isset($_POST['country_id']) && $_POST['country_id'] !== '' ? (int)$_POST['country_id'] : null;
    $city_id    = isset($_POST['city_id']) && $_POST['city_id'] !== '' ? (int)$_POST['city_id'] : null;
    $commune_id = isset($_POST['commune_id']) && $_POST['commune_id'] !== '' ? (int)$_POST['commune_id'] : null;
    $rule_type  = trim($_POST['rule_type'] ?? '');
    $fixed_amount = $_POST['fixed_amount'] !== '' ? (float)$_POST['fixed_amount'] : null;
    $zone_amount  = $_POST['zone_amount'] !== '' ? (float)$_POST['zone_amount'] : null;
    $weight_min   = $_POST['weight_min'] !== '' ? (float)$_POST['weight_min'] : null;
    $weight_max   = $_POST['weight_max'] !== '' ? (float)$_POST['weight_max'] : null;
    $weight_amount= $_POST['weight_amount'] !== '' ? (float)$_POST['weight_amount'] : null;
    $price_per_kg = $_POST['price_per_kg'] !== '' ? (float)$_POST['price_per_kg'] : 0.0;
    $free_shipping_min = $_POST['free_shipping_min'] !== '' ? (float)$_POST['free_shipping_min'] : null;
    $currency = trim($_POST['currency'] ?? 'XAF');
    $is_active = isset($_POST['is_active']) ? 1 : 0;

    // validations
    if (!$country_id) $errors[] = "Sélectionne un pays.";
    if (!$rule_type) $errors[] = "Type de règle requis.";

    // rule-specific
    if ($rule_type === 'fixed') {
        if ($fixed_amount === null) $errors[] = "Montant fixe requis.";
    } elseif ($rule_type === 'zone') {
        if ($city_id === null && $commune_id === null) $errors[] = "Sélectionne une ville ou commune pour la règle par zone.";
        if ($zone_amount === null && $fixed_amount === null) $errors[] = "Indiquer zone_amount ou fixed_amount.";
    } elseif ($rule_type === 'weight') {
        if ($weight_min === null || $weight_max === null) $errors[] = "Précise min et max poids.";
        if ($weight_min > $weight_max) $errors[] = "Le poids min ne peut pas être supérieur au max.";
        if ($weight_amount === null && $price_per_kg == 0.0) $errors[] = "Indique un montant pour la tranche (weight_amount) ou price_per_kg.";
    } else {
        $errors[] = "Type de règle inconnu.";
    }

    // ensure chosen city/commune belong to boutique
    if ($city_id) {
        $chk = $pdo->prepare("SELECT id FROM tbl_boutique_city WHERE id = ? AND boutique_id = ? LIMIT 1");
        $chk->execute([$city_id, $id_boutique]); if (!$chk->fetch()) $errors[] = "Ville invalid (non trouvée pour la boutique).";
    }
    if ($commune_id) {
        $chk = $pdo->prepare("SELECT id FROM tbl_boutique_commune WHERE id = ? AND boutique_id = ? LIMIT 1");
        $chk->execute([$commune_id, $id_boutique]); if (!$chk->fetch()) $errors[] = "Commune invalid (non trouvée pour la boutique).";
    }

    if (empty($errors)) {
        // Vérification anti-doublon : même boutique, même pays, même ville/commune (NULL traité), même type
        $checkSql = "SELECT id FROM tbl_shipping_rules WHERE boutique_id = ? AND country_id = ? AND rule_type = ?";
        $checkParams = [$id_boutique, $country_id, $rule_type];
        if ($city_id === null) {
            $checkSql .= " AND city_id IS NULL";
        } else {
            $checkSql .= " AND city_id = ?";
            $checkParams[] = $city_id;
        }
        if ($commune_id === null) {
            $checkSql .= " AND commune_id IS NULL";
        } else {
            $checkSql .= " AND commune_id = ?";
            $checkParams[] = $commune_id;
        }
        $checkSql .= " LIMIT 1";
        $chk = $pdo->prepare($checkSql);
        $chk->execute($checkParams);
        if ($chk->fetch()) {
            $errors[] = "Une règle identique existe déjà pour cette zone et ce type.";
        } else {
            $sql = "INSERT INTO tbl_shipping_rules
            (boutique_id, country_id, city_id, commune_id, rule_type, fixed_amount, zone_amount, weight_min, weight_max, weight_amount, price_per_kg, currency, free_shipping_min, is_active, created_at)
            VALUES (:boutique_id, :country_id, :city_id, :commune_id, :rule_type, :fixed_amount, :zone_amount, :weight_min, :weight_max, :weight_amount, :price_per_kg, :currency, :free_shipping_min, :is_active, NOW())";
            $stmt = $pdo->prepare($sql);
            try {
                $stmt->execute([
                    ':boutique_id'=>$id_boutique,
                    ':country_id'=>$country_id,
                    ':city_id'=>$city_id,
                    ':commune_id'=>$commune_id,
                    ':rule_type'=>$rule_type,
                    ':fixed_amount'=>$fixed_amount,
                    ':zone_amount'=>$zone_amount,
                    ':weight_min'=>$weight_min,
                    ':weight_max'=>$weight_max,
                    ':weight_amount'=>$weight_amount,
                    ':price_per_kg'=>$price_per_kg,
                    ':currency'=>$currency,
                    ':free_shipping_min'=>$free_shipping_min,
                    ':is_active'=>$is_active
                ]);
                header("Location: shipping.php?id=".$id_boutique);
                exit;
            } catch (Throwable $e) {
                $errors[] = "Erreur enregistrement: " . $e->getMessage();
            }
        }
    }
}
?>

<section class="content-header">
    <h1>Ajouter une règle de livraison</h1>
    <p class="text-muted">Boutique #<?= htmlspecialchars($id_boutique) ?></p>
</section>

<section class="content">

<?php if (!empty($errors)): foreach($errors as $er): ?><div class="alert alert-danger"><?= htmlspecialchars($er) ?></div><?php endforeach; endif; ?>

<form method="post" class="form-horizontal">
    <div class="form-group">
        <label>Pays</label>
        <select name="country_id" id="country_id" class="form-control" required>
            <option value="">-- Sélectionner --</option>
            <?php foreach ($countries as $c): ?>
                <option value="<?= $c['id'] ?>" <?= (isset($_POST['country_id']) && $_POST['country_id'] == $c['id']) ? 'selected' : '' ?>>
                    <?= htmlspecialchars($c['country_name']) ?> (<?= htmlspecialchars($c['country_code']) ?>)
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="form-group">
        <label>Ville (optionnel)</label>
        <select name="city_id" id="city_id" class="form-control">
            <option value="">-- Aucune --</option>
        </select>
    </div>

    <div class="form-group">
        <label>Commune (optionnel)</label>
        <select name="commune_id" id="commune_id" class="form-control">
            <option value="">-- Aucune --</option>
        </select>
    </div>

    <div class="form-group">
        <label>Type de règle</label>
        <select name="rule_type" id="rule_type" class="form-control" required>
            <option value="">--</option>
            <option value="fixed" <?= (isset($_POST['rule_type']) && $_POST['rule_type']=='fixed')?'selected':'' ?>>Frais fixe</option>
            <option value="zone" <?= (isset($_POST['rule_type']) && $_POST['rule_type']=='zone')?'selected':'' ?>>Par zone (ville/commune)</option>
            <option value="weight" <?= (isset($_POST['rule_type']) && $_POST['rule_type']=='weight')?'selected':'' ?>>Par poids</option>
        </select>
    </div>

    <div id="fixed-row" class="form-group">
        <label>Montant fixe (base)</label>
        <input type="number" step="0.01" name="fixed_amount" class="form-control" value="<?= htmlspecialchars($_POST['fixed_amount'] ?? '') ?>">
    </div>

    <div id="zone-amount-row" class="form-group">
        <label>Montant pour la zone (zone_amount)</label>
        <input type="number" step="0.01" name="zone_amount" class="form-control" value="<?= htmlspecialchars($_POST['zone_amount'] ?? '') ?>">
    </div>

    <div id="weight-rows">
        <div class="form-group">
            <label>Poids min (kg)</label>
            <input type="number" step="0.001" name="weight_min" class="form-control" value="<?= htmlspecialchars($_POST['weight_min'] ?? '') ?>">
        </div>
        <div class="form-group">
            <label>Poids max (kg)</label>
            <input type="number" step="0.001" name="weight_max" class="form-control" value="<?= htmlspecialchars($_POST['weight_max'] ?? '') ?>">
        </div>
        <div class="form-group">
            <label>Montant tranche (weight_amount)</label>
            <input type="number" step="0.01" name="weight_amount" class="form-control" value="<?= htmlspecialchars($_POST['weight_amount'] ?? '') ?>">
        </div>
    </div>

    <div id="perkg-row" class="form-group">
        <label>Prix par kg (optionnel)</label>
        <input type="number" step="0.0001" name="price_per_kg" class="form-control" value="<?= htmlspecialchars($_POST['price_per_kg'] ?? '0.0000') ?>">
    </div>

    <div class="form-group">
        <label>Livraison gratuite à partir de (optionnel)</label>
        <input type="number" step="0.01" name="free_shipping_min" class="form-control" value="<?= htmlspecialchars($_POST['free_shipping_min'] ?? '') ?>">
    </div>

    <div class="form-group">
        <label>Devise</label>
        <input type="text" name="currency" class="form-control" value="<?= htmlspecialchars($_POST['currency'] ?? 'XAF') ?>">
    </div>

    <div class="form-group">
        <label>Activer</label>
        <input type="checkbox" name="is_active" <?= isset($_POST['is_active']) ? 'checked' : 'checked' ?>>
    </div>

    <div class="form-group">
        <button name="add_shipping" class="btn btn-success">Enregistrer</button>
        <a href="shipping.php?id=<?= $id_boutique ?>" class="btn btn-default">Annuler</a>
    </div>
</form>

</section>

<?php require_once('footer.php'); ?>

<script>
(function(){
    var zonesByCountry = <?= json_encode($zonesByCountry) ?>;
    var communesByCity = <?= json_encode($communesByCity) ?>;
    var countrySel = document.getElementById('country_id');
    var citySel = document.getElementById('city_id');
    var communeSel = document.getElementById('commune_id');
    var ruleType = document.getElementById('rule_type');

    function populateCities(countryId){
        citySel.innerHTML = '<option value="">-- Aucune --</option>';
        communeSel.innerHTML = '<option value="">-- Aucune --</option>';
        if (!countryId) return;
        var list = zonesByCountry[countryId] || [];
        list.forEach(function(c){
            var o = document.createElement('option'); o.value = c.id; o.text = c.city_name; citySel.appendChild(o);
        });
    }
    function populateCommunes(cityId){
        communeSel.innerHTML = '<option value="">-- Aucune --</option>';
        if (!cityId) return;
        var list = communesByCity[cityId] || [];
        list.forEach(function(cm){
            var o = document.createElement('option'); o.value = cm.id; o.text = cm.commune_name; communeSel.appendChild(o);
        });
    }

    countrySel.addEventListener('change', function(){ populateCities(this.value); });
    citySel.addEventListener('change', function(){ populateCommunes(this.value); });

    function updateUI(){
        var v = ruleType.value;
        document.getElementById('fixed-row').style.display = (v==='fixed' || v==='zone') ? 'block' : 'none';
        document.getElementById('zone-amount-row').style.display = (v==='zone') ? 'block' : 'none';
        document.getElementById('weight-rows').style.display = (v==='weight') ? 'block' : 'none';
        document.getElementById('perkg-row').style.display = (v==='weight') ? 'block' : 'none';
    }
    ruleType.addEventListener('change', updateUI);
    // initial
    updateUI();

    // if POSTed values exist, preselect them
    <?php if (!empty($_POST['country_id'])): ?>
    populateCities(<?= json_encode((int)$_POST['country_id']) ?>);
    <?php if (!empty($_POST['city_id'])): ?>
    setTimeout(function(){ citySel.value = <?= json_encode((int)$_POST['city_id']) ?>; populateCommunes(<?= json_encode((int)$_POST['city_id']) ?>); }, 80);
    <?php if (!empty($_POST['commune_id'])): ?>
    setTimeout(function(){ communeSel.value = <?= json_encode((int)$_POST['commune_id']) ?>; }, 160);
    <?php endif; endif; endif; ?>
})();
</script>
