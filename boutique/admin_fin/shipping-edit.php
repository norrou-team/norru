<?php
// shipping-edit.php
require_once('header.php');


$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$id) { echo "<div class='alert alert-danger'>ID règle requis.</div>"; require_once('footer.php'); exit; }

// fetch rule
$stmt = $pdo->prepare("SELECT * FROM tbl_shipping_rules WHERE id = ? LIMIT 1");
$stmt->execute([$id]); $rule = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$rule) { echo "<div class='alert alert-danger'>Règle introuvable.</div>"; require_once('footer.php'); exit; }

$id_boutique = $rule['boutique_id'];

$errors = []; $success = null;

/* load boutique countries/cities/communes */
$stmt = $pdo->prepare("SELECT id, country_name, country_code FROM tbl_boutique_country WHERE boutique_id = ? ORDER BY country_name");
$stmt->execute([$id_boutique]); $countries = $stmt->fetchAll(PDO::FETCH_ASSOC);

$cstmt = $pdo->prepare("SELECT id, country_id, city_name FROM tbl_boutique_city WHERE boutique_id = ? ORDER BY city_name");
$cstmt->execute([$id_boutique]); $cities = $cstmt->fetchAll(PDO::FETCH_ASSOC);

$comstmt = $pdo->prepare("SELECT id, city_id, commune_name FROM tbl_boutique_commune WHERE boutique_id = ? ORDER BY commune_name");
$comstmt->execute([$id_boutique]); $communes = $comstmt->fetchAll(PDO::FETCH_ASSOC);

$zonesByCountry = []; foreach($cities as $ct) $zonesByCountry[$ct['country_id']][] = $ct;
$communesByCity = []; foreach($communes as $cm) $communesByCity[$cm['city_id']][] = $cm;

/* handle POST save */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_shipping'])) {
    $country_id = isset($_POST['country_id']) ? (int)$_POST['country_id'] : null;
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
    $currency = trim($_POST['currency'] ?? $rule['currency']);
    $is_active = isset($_POST['is_active']) ? 1 : 0;

    // validations similar to add
    if (!$country_id) $errors[] = "Pays requis.";
    if (!$rule_type) $errors[] = "Type requis.";
    if ($rule_type === 'fixed' && $fixed_amount === null) $errors[] = "Montant fixe requis.";
    if ($rule_type === 'zone' && $city_id === null && $commune_id === null) $errors[] = "Sélectionne ville ou commune pour zone.";
    if ($rule_type === 'weight') {
        if ($weight_min === null || $weight_max === null) $errors[] = "Précise min & max poids.";
        if ($weight_min > $weight_max) $errors[] = "Poids min > max.";
        if ($weight_amount === null && $price_per_kg == 0.0) $errors[] = "Indique un montant tranche ou price_per_kg.";
    }

    if (empty($errors)) {
        $sql = "UPDATE tbl_shipping_rules SET country_id=:country_id, city_id=:city_id, commune_id=:commune_id, rule_type=:rule_type, fixed_amount=:fixed_amount, zone_amount=:zone_amount, weight_min=:weight_min, weight_max=:weight_max, weight_amount=:weight_amount, price_per_kg=:price_per_kg, currency=:currency, free_shipping_min=:free_shipping_min, is_active=:is_active WHERE id = :id AND boutique_id = :boutique_id";
        $stmt = $pdo->prepare($sql);
        try {
            $stmt->execute([
                ':country_id'=>$country_id, ':city_id'=>$city_id, ':commune_id'=>$commune_id,
                ':rule_type'=>$rule_type, ':fixed_amount'=>$fixed_amount, ':zone_amount'=>$zone_amount,
                ':weight_min'=>$weight_min, ':weight_max'=>$weight_max, ':weight_amount'=>$weight_amount,
                ':price_per_kg'=>$price_per_kg, ':currency'=>$currency, ':free_shipping_min'=>$free_shipping_min,
                ':is_active'=>$is_active, ':id'=>$id, ':boutique_id'=>$id_boutique
            ]);
            header("Location: shipping.php?id=".$id_boutique);
            exit;
        } catch (Throwable $e) {
            $errors[] = "Erreur update: " . $e->getMessage();
        }
    }
}
?>

<section class="content-header">
    <h1>Modifier règle de livraison</h1>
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
                <option value="<?= $c['id'] ?>" <?= ($rule['country_id'] == $c['id']) ? 'selected' : '' ?>><?= htmlspecialchars($c['country_name']) ?></option>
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
            <option value="fixed" <?= ($rule['rule_type']=='fixed') ? 'selected' : '' ?>>Frais fixe</option>
            <option value="zone" <?= ($rule['rule_type']=='zone') ? 'selected' : '' ?>>Par zone</option>
            <option value="weight" <?= ($rule['rule_type']=='weight') ? 'selected' : '' ?>>Par poids</option>
        </select>
    </div>

    <div id="fixed-row" class="form-group">
        <label>Montant fixe</label>
        <input type="number" step="0.01" name="fixed_amount" class="form-control" value="<?= htmlspecialchars($rule['fixed_amount']) ?>">
    </div>

    <div id="zone-amount-row" class="form-group">
        <label>Montant zone</label>
        <input type="number" step="0.01" name="zone_amount" class="form-control" value="<?= htmlspecialchars($rule['zone_amount']) ?>">
    </div>

    <div id="weight-rows">
        <div class="form-group">
            <label>Poids min (kg)</label>
            <input type="number" step="0.001" name="weight_min" class="form-control" value="<?= htmlspecialchars($rule['weight_min']) ?>">
        </div>
        <div class="form-group">
            <label>Poids max (kg)</label>
            <input type="number" step="0.001" name="weight_max" class="form-control" value="<?= htmlspecialchars($rule['weight_max']) ?>">
        </div>
        <div class="form-group">
            <label>Montant tranche</label>
            <input type="number" step="0.01" name="weight_amount" class="form-control" value="<?= htmlspecialchars($rule['weight_amount']) ?>">
        </div>
    </div>

    <div id="perkg-row" class="form-group">
        <label>Prix par kg</label>
        <input type="number" step="0.0001" name="price_per_kg" class="form-control" value="<?= htmlspecialchars($rule['price_per_kg']) ?>">
    </div>

    <div class="form-group">
        <label>Livraison gratuite ≥</label>
        <input type="number" step="0.01" name="free_shipping_min" class="form-control" value="<?= htmlspecialchars($rule['free_shipping_min']) ?>">
    </div>

    <div class="form-group">
        <label>Devise</label>
        <input type="text" name="currency" class="form-control" value="<?= htmlspecialchars($rule['currency']) ?>">
    </div>

    <div class="form-group">
        <label>Actif</label>
        <input type="checkbox" name="is_active" <?= $rule['is_active'] ? 'checked' : '' ?>>
    </div>

    <div class="form-group">
        <button name="save_shipping" class="btn btn-primary">Enregistrer</button>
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
    updateUI();

    // preselect existing rule values
    populateCities(<?= json_encode((int)$rule['country_id']) ?>);
    setTimeout(function(){
        citySel.value = <?= json_encode($rule['city_id'] !== null ? (int)$rule['city_id'] : '') ?>;
        populateCommunes(citySel.value);
        setTimeout(function(){ communeSel.value = <?= json_encode($rule['commune_id'] !== null ? (int)$rule['commune_id'] : '') ?>; }, 80);
    }, 60);
})();
</script>
