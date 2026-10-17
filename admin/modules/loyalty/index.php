<?php
/**
 * Fidélité : programmes par boutique (points gagnés, bonus de bienvenue et d'anniversaire, minimum de commande),
 * activation, et vue des membres (soldes), paliers et récompenses. Mêmes tables que l'app (tbl_loyalty_*).
 */
require_once dirname(__DIR__, 2) . '/includes/config.php';
require_once dirname(__DIR__, 2) . '/includes/auth.php';
admin_require();

$pageTitle = 'Fidélité';
$errors = [];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!csrf_check($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Session expirée : rechargez la page.';
    } else {
        $op = (string)($_POST['op'] ?? 'save');
        $boutiqueId = (int)($_POST['boutique_id'] ?? 0);
        if ($op === 'toggle') {
            $to = (int)($_POST['to'] ?? 0) === 1 ? 1 : 0;
            $pdo->prepare('UPDATE tbl_loyalty_programs SET is_active = ? WHERE boutique_id = ?')->execute([$to, $boutiqueId]);
            admin_log($pdo, $to ? 'activate' : 'suspend', 'loyalty', (string)$boutiqueId);
            flash('ok', $to ? 'Programme activé.' : 'Programme désactivé.');
            redirect(ADMIN_URL . '/modules/loyalty/');
        }
        $rate = (int)($_POST['points_per_currency'] ?? 10);
        $welcome = max(0, (int)($_POST['welcome_bonus'] ?? 0));
        $birthday = max(0, (int)($_POST['birthday_bonus'] ?? 0));
        $minOrder = max(0, round((float)str_replace(',', '.', (string)($_POST['min_order_for_points'] ?? 0)), 2));
        $maxPerOrder = max(0, (int)($_POST['max_points_per_order'] ?? 0));
        if ($boutiqueId <= 0) $errors[] = 'Choisissez une boutique.';
        if ($rate < 1 || $rate > 1000) $errors[] = 'Points par unité de monnaie : entre 1 et 1000.';
        if ($welcome > 100000 || $birthday > 100000) $errors[] = 'Bonus trop élevé.';
        if (!$errors) {
            $exists = $pdo->prepare('SELECT id FROM tbl_loyalty_programs WHERE boutique_id = ? LIMIT 1');
            $exists->execute([$boutiqueId]);
            if ($exists->fetchColumn()) {
                $pdo->prepare('UPDATE tbl_loyalty_programs SET points_per_currency = ?, welcome_bonus = ?, birthday_bonus = ?, min_order_for_points = ?, max_points_per_order = ? WHERE boutique_id = ?')
                    ->execute([$rate, $welcome, $birthday, $minOrder, $maxPerOrder ?: null, $boutiqueId]);
                admin_log($pdo, 'update', 'loyalty', (string)$boutiqueId);
                flash('ok', 'Programme de fidélité mis à jour.');
            } else {
                $pdo->prepare('INSERT INTO tbl_loyalty_programs (boutique_id, points_per_currency, welcome_bonus, min_order_for_points, max_points_per_order, birthday_bonus, is_active) VALUES (?, ?, ?, ?, ?, ?, 1)')
                    ->execute([$boutiqueId, $rate, $welcome, $minOrder, $maxPerOrder ?: null, $birthday]);
                admin_log($pdo, 'create', 'loyalty', (string)$boutiqueId);
                flash('ok', 'Programme de fidélité créé et actif.');
            }
            redirect(ADMIN_URL . '/modules/loyalty/');
        }
    }
}

$shops = rows_safe($pdo, 'SELECT id, nom_boutique FROM tbl_boutiques WHERE actif = 1 ORDER BY nom_boutique');
$programs = rows_safe($pdo, 'SELECT lp.*, b.nom_boutique,
        (SELECT COUNT(*) FROM tbl_loyalty_points p WHERE p.boutique_id = lp.boutique_id) AS members,
        (SELECT COALESCE(SUM(p.points_balance), 0) FROM tbl_loyalty_points p WHERE p.boutique_id = lp.boutique_id) AS balance,
        (SELECT COALESCE(SUM(p.points_earned), 0) FROM tbl_loyalty_points p WHERE p.boutique_id = lp.boutique_id) AS earned,
        (SELECT COALESCE(SUM(p.points_spent), 0) FROM tbl_loyalty_points p WHERE p.boutique_id = lp.boutique_id) AS spent,
        (SELECT COUNT(*) FROM tbl_loyalty_tiers t WHERE t.boutique_id = lp.boutique_id) AS tiers,
        (SELECT COUNT(*) FROM tbl_loyalty_rewards r WHERE r.boutique_id = lp.boutique_id AND r.is_active = 1) AS rewards
    FROM tbl_loyalty_programs lp LEFT JOIN tbl_boutiques b ON b.id = lp.boutique_id ORDER BY lp.is_active DESC, b.nom_boutique');
$members = rows_safe($pdo, 'SELECT p.*, c.cust_name, b.nom_boutique FROM tbl_loyalty_points p LEFT JOIN tbl_customer c ON c.cust_id = p.customer_id LEFT JOIN tbl_boutiques b ON b.id = p.boutique_id ORDER BY p.points_balance DESC LIMIT 50');
$editId = (int)($_GET['edit'] ?? 0);
$edit = null;
foreach ($programs as $pr) if ((int)$pr['boutique_id'] === $editId) $edit = $pr;
$totals = [
    'programs' => count(array_filter($programs, static fn($p) => (int)$p['is_active'] === 1)),
    'members' => array_sum(array_map(static fn($p) => (int)$p['members'], $programs)),
    'balance' => array_sum(array_map(static fn($p) => (int)$p['balance'], $programs)),
    'spent' => array_sum(array_map(static fn($p) => (int)$p['spent'], $programs)),
];
$form = $edit ?: $_POST;

require dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="page-head">
  <div>
    <div class="page-title">Fidélité</div>
    <div class="page-sub">Programmes de points des boutiques, appliqués dans l'app (gains, bonus, utilisation au panier).</div>
  </div>
</div>

<div class="stat-grid">
  <div class="stat-card"><div class="stat-value"><?= (int)$totals['programs'] ?></div><div class="stat-label">Programmes actifs</div></div>
  <div class="stat-card"><div class="stat-value"><?= (int)$totals['members'] ?></div><div class="stat-label">Membres</div></div>
  <div class="stat-card"><div class="stat-value"><?= number_format((int)$totals['balance'], 0, ',', ' ') ?></div><div class="stat-label">Points en circulation</div></div>
  <div class="stat-card"><div class="stat-value"><?= number_format((int)$totals['spent'], 0, ',', ' ') ?></div><div class="stat-label">Points utilisés</div></div>
</div>

<div class="panel">
  <div class="panel-head"><div><div class="panel-title"><?= $edit ? 'Modifier le programme de ' . e((string)$edit['nom_boutique']) : 'Créer ou modifier un programme' ?></div><div class="panel-sub">Une boutique a un seul programme : l'enregistrer remplace ses règles.</div></div></div>
  <?php foreach ($errors as $err): ?><div class="alert alert-err"><?= e($err) ?></div><?php endforeach; ?>
  <form method="post" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:12px">
    <?= csrf_field() ?>
    <input type="hidden" name="op" value="save">
    <div class="form-group"><label class="form-label">Boutique</label>
      <select class="form-select" name="boutique_id" required>
        <option value="">Choisir…</option>
        <?php foreach ($shops as $s): ?><option value="<?= (int)$s['id'] ?>" <?= (int)($form['boutique_id'] ?? 0) === (int)$s['id'] ? 'selected' : '' ?>><?= e($s['nom_boutique']) ?></option><?php endforeach; ?>
      </select></div>
    <div class="form-group"><label class="form-label">Points par unité dépensée</label><input class="form-input" name="points_per_currency" value="<?= e((string)($form['points_per_currency'] ?? 10)) ?>"></div>
    <div class="form-group"><label class="form-label">Bonus de bienvenue</label><input class="form-input" name="welcome_bonus" value="<?= e((string)($form['welcome_bonus'] ?? 0)) ?>"></div>
    <div class="form-group"><label class="form-label">Bonus d'anniversaire</label><input class="form-input" name="birthday_bonus" value="<?= e((string)($form['birthday_bonus'] ?? 0)) ?>"></div>
    <div class="form-group"><label class="form-label">Commande minimum</label><input class="form-input" name="min_order_for_points" value="<?= e((string)($form['min_order_for_points'] ?? 0)) ?>"></div>
    <div class="form-group"><label class="form-label">Points maximum par commande</label><input class="form-input" name="max_points_per_order" value="<?= e((string)($form['max_points_per_order'] ?? '')) ?>" placeholder="Sans limite"></div>
    <div style="grid-column:1/-1;display:flex;gap:8px"><button class="btn btn-primary" type="submit">Enregistrer</button><?php if ($edit): ?><a class="btn btn-ghost" href="./">Annuler</a><?php endif; ?></div>
  </form>
</div>

<div class="panel">
  <div class="panel-head"><div class="panel-title">Programmes</div></div>
  <div class="table-wrap">
    <table class="table">
      <thead><tr><th>Boutique</th><th>Règle</th><th>Bonus</th><th>Membres</th><th>Points</th><th>Paliers / récompenses</th><th>Statut</th><th></th></tr></thead>
      <tbody>
      <?php if (!$programs): ?><tr><td colspan="8" class="page-sub">Aucun programme.</td></tr><?php endif; ?>
      <?php foreach ($programs as $p): $on = (int)$p['is_active'] === 1; ?>
        <tr>
          <td><strong><?= e((string)($p['nom_boutique'] ?: 'Boutique #' . $p['boutique_id'])) ?></strong></td>
          <td><?= (int)$p['points_per_currency'] ?> pts / unité<?= (float)$p['min_order_for_points'] > 0 ? '<div class="page-sub">dès ' . e(number_format((float)$p['min_order_for_points'], 2, ',', ' ')) . '</div>' : '' ?></td>
          <td><?= (int)$p['welcome_bonus'] ?> bienvenue · <?= (int)$p['birthday_bonus'] ?> anniversaire</td>
          <td><?= (int)$p['members'] ?></td>
          <td><?= number_format((int)$p['balance'], 0, ',', ' ') ?><div class="page-sub"><?= number_format((int)$p['earned'], 0, ',', ' ') ?> gagnés · <?= number_format((int)$p['spent'], 0, ',', ' ') ?> utilisés</div></td>
          <td><?= (int)$p['tiers'] ?> / <?= (int)$p['rewards'] ?></td>
          <td><span class="badge <?= $on ? 'badge-green' : 'badge-red' ?>"><?= $on ? 'Actif' : 'Désactivé' ?></span></td>
          <td style="text-align:right;white-space:nowrap">
            <a class="btn btn-ghost btn-sm" href="?edit=<?= (int)$p['boutique_id'] ?>">Modifier</a>
            <form method="post" style="display:inline"><?= csrf_field() ?><input type="hidden" name="op" value="toggle"><input type="hidden" name="boutique_id" value="<?= (int)$p['boutique_id'] ?>"><input type="hidden" name="to" value="<?= $on ? 0 : 1 ?>"><button class="btn btn-sm <?= $on ? 'btn-danger' : 'btn-success' ?>" type="submit"><?= $on ? 'Désactiver' : 'Activer' ?></button></form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="panel">
  <div class="panel-head"><div class="panel-title">Meilleurs soldes</div></div>
  <div class="table-wrap">
    <table class="table">
      <thead><tr><th>Client</th><th>Boutique</th><th>Solde</th><th>Gagnés</th><th>Utilisés</th><th>Niveau</th><th>Dernière activité</th></tr></thead>
      <tbody>
      <?php if (!$members): ?><tr><td colspan="7" class="page-sub">Aucun membre.</td></tr><?php endif; ?>
      <?php foreach ($members as $m): ?>
        <tr>
          <td><?= e((string)($m['cust_name'] ?: 'Client #' . $m['customer_id'])) ?></td>
          <td><?= e((string)($m['nom_boutique'] ?? '')) ?></td>
          <td><strong><?= number_format((int)$m['points_balance'], 0, ',', ' ') ?></strong></td>
          <td><?= number_format((int)$m['points_earned'], 0, ',', ' ') ?></td>
          <td><?= number_format((int)$m['points_spent'], 0, ',', ' ') ?></td>
          <td><?= e((string)($m['tier_level'] ?? '')) ?></td>
          <td><?= $m['last_activity'] ? e(fmt_ago((string)$m['last_activity'])) : '' ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require dirname(__DIR__, 2) . '/includes/footer.php';
