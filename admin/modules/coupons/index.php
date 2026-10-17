<?php
/**
 * Coupons : création (une boutique ou toute la plateforme), liste avec réduction, utilisations et échéance,
 * activation / désactivation. Les coupons créés ici sont ceux que l'app applique au panier (tbl_coupons).
 */
require_once dirname(__DIR__, 2) . '/includes/config.php';
require_once dirname(__DIR__, 2) . '/includes/auth.php';
admin_require();

$pageTitle = 'Coupons';
$errors = [];
$old = $_POST;

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!csrf_check($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Session expirée : rechargez la page.';
    } else {
        $op = (string)($_POST['op'] ?? 'create');
        if ($op === 'toggle') {
            $id = (int)($_POST['id'] ?? 0);
            $to = (int)($_POST['to'] ?? 0) === 1 ? 1 : 0;
            $pdo->prepare('UPDATE tbl_coupons SET status = ? WHERE id = ?')->execute([$to, $id]);
            admin_log($pdo, $to ? 'activate' : 'suspend', 'coupon', (string)$id);
            flash('ok', $to ? 'Coupon activé.' : 'Coupon désactivé.');
            redirect(ADMIN_URL . '/modules/coupons/');
        }
        $code = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string)($_POST['code'] ?? '')));
        $type = ($_POST['discount_type'] ?? '') === 'fixed' ? 'fixed' : 'percentage';
        $value = round((float)str_replace(',', '.', (string)($_POST['discount_value'] ?? 0)), 2);
        $boutiqueId = max(0, (int)($_POST['boutique_id'] ?? 0));
        $minOrder = max(0, round((float)str_replace(',', '.', (string)($_POST['min_order_amount'] ?? 0)), 2));
        $maxDiscount = max(0, round((float)str_replace(',', '.', (string)($_POST['max_discount'] ?? 0)), 2));
        $start = trim((string)($_POST['start_date'] ?? ''));
        $end = trim((string)($_POST['end_date'] ?? ''));
        $usageLimit = max(0, (int)($_POST['usage_limit'] ?? 0));
        $perUser = max(0, (int)($_POST['per_user_limit'] ?? 1));
        $target = in_array($_POST['target_group'] ?? 'all', ['all', 'followers', 'new_customers', 'birthday'], true) ? $_POST['target_group'] : 'all';
        $description = mb_substr(trim((string)($_POST['description'] ?? '')), 0, 255);

        if (strlen($code) < 4 || strlen($code) > 20) $errors[] = 'Le code doit faire 4 à 20 lettres ou chiffres.';
        if ($type === 'percentage' && ($value < 1 || $value > 90)) $errors[] = 'Réduction en pourcentage : entre 1 et 90 %.';
        if ($type === 'fixed' && $value <= 0) $errors[] = 'Le montant de la réduction doit être positif.';
        if ($start !== '' && !strtotime($start)) $errors[] = 'Date de début invalide.';
        if ($end !== '' && !strtotime($end)) $errors[] = 'Date de fin invalide.';
        if ($start !== '' && $end !== '' && strtotime($end) <= strtotime($start)) $errors[] = 'La fin doit être après le début.';
        if ($boutiqueId > 0) {
            $exists = $pdo->prepare('SELECT 1 FROM tbl_boutiques WHERE id = ?');
            $exists->execute([$boutiqueId]);
            if (!$exists->fetchColumn()) $errors[] = 'Boutique introuvable.';
        }
        $dup = $pdo->prepare('SELECT 1 FROM tbl_coupons WHERE UPPER(code) = ? LIMIT 1');
        $dup->execute([$code]);
        if ($code !== '' && $dup->fetchColumn()) $errors[] = 'Ce code existe déjà.';

        if (!$errors) {
            $pdo->prepare("INSERT INTO tbl_coupons (boutique_id, code, discount_type, discount_value, min_order_amount, max_discount, start_date, end_date, is_automatic, is_global, usage_limit, used_count, per_user_limit, target_group, status, created_at, description)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, 0, 1, ?, 0, ?, ?, 1, NOW(), ?)")
                ->execute([$boutiqueId ?: null, $code, $type, $value, $minOrder, $maxDiscount ?: null, $start !== '' ? date('Y-m-d H:i:s', strtotime($start)) : date('Y-m-d H:i:s'), $end !== '' ? date('Y-m-d H:i:s', strtotime($end)) : null, $usageLimit ?: null, $perUser ?: null, $target, $description !== '' ? $description : ('Coupon admin ' . $code)]);
            admin_log($pdo, 'create', 'coupon', (string)$pdo->lastInsertId(), $code);
            flash('ok', "Coupon $code créé : il est utilisable tout de suite dans le panier de l'app.");
            redirect(ADMIN_URL . '/modules/coupons/');
        }
    }
}

$shops = rows_safe($pdo, 'SELECT id, nom_boutique FROM tbl_boutiques WHERE actif = 1 ORDER BY nom_boutique');
$q = trim((string)($_GET['q'] ?? ''));
$state = (string)($_GET['state'] ?? '');
$where = [];
$params = [];
if ($q !== '') { $where[] = '(c.code LIKE ? OR b.nom_boutique LIKE ?)'; $params[] = "%$q%"; $params[] = "%$q%"; }
if ($state === 'active') $where[] = 'c.status = 1 AND (c.end_date IS NULL OR c.end_date >= NOW())';
if ($state === 'off') $where[] = 'c.status = 0';
if ($state === 'expired') $where[] = 'c.end_date < NOW()';
$coupons = rows_safe($pdo, 'SELECT c.*, b.nom_boutique, e.coupon_category, e.live_id FROM tbl_coupons c LEFT JOIN tbl_boutiques b ON b.id = c.boutique_id
    LEFT JOIN nouru_coupon_extensions e ON e.coupon_id = c.id' . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY c.id DESC LIMIT 200', $params);
$stats = [
    'actifs' => scalar_safe($pdo, 'SELECT COUNT(*) FROM tbl_coupons WHERE status = 1 AND (end_date IS NULL OR end_date >= NOW())'),
    'utilisations' => scalar_safe($pdo, 'SELECT COALESCE(SUM(used_count), 0) FROM tbl_coupons'),
    'live' => scalar_safe($pdo, "SELECT COUNT(*) FROM nouru_coupon_extensions WHERE coupon_category = 'live' OR live_id > 0"),
];

function cp_value(array $c): string {
    $v = (float)$c['discount_value'];
    return $c['discount_type'] === 'percentage' ? rtrim(rtrim(number_format($v, 1, ',', ''), '0'), ',') . ' %' : number_format($v, 2, ',', ' ');
}

require dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="page-head">
  <div>
    <div class="page-title">Coupons</div>
    <div class="page-sub">Codes de réduction appliqués au panier de l'app : boutique ou toute la plateforme.</div>
  </div>
</div>

<div class="stat-grid">
  <div class="stat-card"><div class="stat-value"><?= (int)$stats['actifs'] ?></div><div class="stat-label">Coupons actifs</div></div>
  <div class="stat-card"><div class="stat-value"><?= (int)$stats['utilisations'] ?></div><div class="stat-label">Utilisations</div></div>
  <div class="stat-card"><div class="stat-value"><?= (int)$stats['live'] ?></div><div class="stat-label">Coupons de live</div></div>
</div>

<div class="panel">
  <div class="panel-head"><div><div class="panel-title">Nouveau coupon</div><div class="panel-sub">Actif dès sa création, dans la limite des dates choisies.</div></div></div>
  <?php foreach ($errors as $err): ?><div class="alert alert-err"><?= e($err) ?></div><?php endforeach; ?>
  <form method="post" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:12px">
    <?= csrf_field() ?>
    <input type="hidden" name="op" value="create">
    <div class="form-group"><label class="form-label">Code</label><input class="form-input" name="code" maxlength="20" required value="<?= e($old['code'] ?? '') ?>" placeholder="BIENVENUE10"></div>
    <div class="form-group"><label class="form-label">Boutique</label>
      <select class="form-select" name="boutique_id">
        <option value="0">Toute la plateforme</option>
        <?php foreach ($shops as $s): ?><option value="<?= (int)$s['id'] ?>" <?= (int)($old['boutique_id'] ?? 0) === (int)$s['id'] ? 'selected' : '' ?>><?= e($s['nom_boutique']) ?></option><?php endforeach; ?>
      </select></div>
    <div class="form-group"><label class="form-label">Type</label>
      <select class="form-select" name="discount_type">
        <option value="percentage" <?= ($old['discount_type'] ?? '') !== 'fixed' ? 'selected' : '' ?>>Pourcentage</option>
        <option value="fixed" <?= ($old['discount_type'] ?? '') === 'fixed' ? 'selected' : '' ?>>Montant fixe</option>
      </select></div>
    <div class="form-group"><label class="form-label">Valeur</label><input class="form-input" name="discount_value" required value="<?= e($old['discount_value'] ?? '10') ?>"></div>
    <div class="form-group"><label class="form-label">Commande minimum</label><input class="form-input" name="min_order_amount" value="<?= e($old['min_order_amount'] ?? '0') ?>"></div>
    <div class="form-group"><label class="form-label">Réduction maximum</label><input class="form-input" name="max_discount" value="<?= e($old['max_discount'] ?? '') ?>" placeholder="Sans plafond"></div>
    <div class="form-group"><label class="form-label">Début</label><input class="form-input" type="datetime-local" name="start_date" value="<?= e($old['start_date'] ?? '') ?>"></div>
    <div class="form-group"><label class="form-label">Fin</label><input class="form-input" type="datetime-local" name="end_date" value="<?= e($old['end_date'] ?? '') ?>"></div>
    <div class="form-group"><label class="form-label">Utilisations au total</label><input class="form-input" name="usage_limit" value="<?= e($old['usage_limit'] ?? '') ?>" placeholder="Illimité"></div>
    <div class="form-group"><label class="form-label">Par client</label><input class="form-input" name="per_user_limit" value="<?= e($old['per_user_limit'] ?? '1') ?>"></div>
    <div class="form-group"><label class="form-label">Pour</label>
      <select class="form-select" name="target_group">
        <?php foreach (['all' => 'Tous les clients', 'followers' => 'Abonnés de la boutique', 'new_customers' => 'Nouveaux clients', 'birthday' => 'Anniversaire du jour'] as $k => $label): ?>
          <option value="<?= e($k) ?>" <?= ($old['target_group'] ?? 'all') === $k ? 'selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
      </select></div>
    <div class="form-group"><label class="form-label">Description</label><input class="form-input" name="description" maxlength="255" value="<?= e($old['description'] ?? '') ?>"></div>
    <div style="grid-column:1/-1"><button class="btn btn-primary" type="submit">Créer le coupon</button></div>
  </form>
</div>

<div class="panel">
  <div class="panel-head">
    <div class="panel-title">Tous les coupons</div>
    <form method="get" style="display:flex;gap:8px">
      <input class="form-input" name="q" value="<?= e($q) ?>" placeholder="Code ou boutique">
      <select class="form-select" name="state">
        <option value="">Tous</option>
        <option value="active" <?= $state === 'active' ? 'selected' : '' ?>>Actifs</option>
        <option value="off" <?= $state === 'off' ? 'selected' : '' ?>>Désactivés</option>
        <option value="expired" <?= $state === 'expired' ? 'selected' : '' ?>>Expirés</option>
      </select>
      <button class="btn btn-ghost" type="submit">Filtrer</button>
    </form>
  </div>
  <div class="table-wrap">
    <table class="table">
      <thead><tr><th>Code</th><th>Boutique</th><th>Réduction</th><th>Pour</th><th>Utilisations</th><th>Fin</th><th>Statut</th><th></th></tr></thead>
      <tbody>
      <?php if (!$coupons): ?><tr><td colspan="8" class="page-sub">Aucun coupon.</td></tr><?php endif; ?>
      <?php foreach ($coupons as $c):
          $expired = !empty($c['end_date']) && strtotime((string)$c['end_date']) < time();
          $on = (int)$c['status'] === 1; ?>
        <tr>
          <td><strong><?= e((string)$c['code']) ?></strong><?= (($c['coupon_category'] ?? '') === 'live' || (int)($c['live_id'] ?? 0) > 0) ? ' <span class="badge badge-gray">live #' . (int)$c['live_id'] . '</span>' : '' ?></td>
          <td><?= $c['nom_boutique'] ? e((string)$c['nom_boutique']) : '<span class="page-sub">Plateforme</span>' ?></td>
          <td><?= e(cp_value($c)) ?><?= (float)$c['min_order_amount'] > 0 ? '<div class="page-sub">dès ' . e(number_format((float)$c['min_order_amount'], 2, ',', ' ')) . '</div>' : '' ?></td>
          <td><?= e(['all' => 'Tous', 'followers' => 'Abonnés', 'new_customers' => 'Nouveaux', 'birthday' => 'Anniversaire'][$c['target_group'] ?? 'all'] ?? 'Tous') ?></td>
          <td><?= (int)$c['used_count'] ?><?= (int)$c['usage_limit'] > 0 ? ' / ' . (int)$c['usage_limit'] : '' ?></td>
          <td><?= $c['end_date'] ? e(fmt_date((string)$c['end_date'])) : '<span class="page-sub">Sans fin</span>' ?></td>
          <td><span class="badge <?= $expired ? 'badge-gray' : ($on ? 'badge-green' : 'badge-red') ?>"><?= $expired ? 'Expiré' : ($on ? 'Actif' : 'Désactivé') ?></span></td>
          <td style="text-align:right">
            <form method="post" style="display:inline">
              <?= csrf_field() ?><input type="hidden" name="op" value="toggle"><input type="hidden" name="id" value="<?= (int)$c['id'] ?>"><input type="hidden" name="to" value="<?= $on ? 0 : 1 ?>">
              <button class="btn btn-sm <?= $on ? 'btn-danger' : 'btn-success' ?>" type="submit"><?= $on ? 'Désactiver' : 'Activer' ?></button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require dirname(__DIR__, 2) . '/includes/footer.php';
