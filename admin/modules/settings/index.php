<?php
require_once dirname(__DIR__, 2) . '/includes/config.php';
require_once dirname(__DIR__, 2) . '/includes/auth.php';
$pageTitle = 'Paramètres';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_check($_POST['csrf_token'] ?? null)) {
    try {
        foreach (($_POST['settings'] ?? []) as $k => $v) {
            $pdo->prepare('INSERT INTO admin_settings (setting_key,setting_value) VALUES (?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)')
                ->execute([(string)$k, (string)$v]);
        }
        admin_log($pdo, 'settings_updated');
        flash('ok', 'Paramètres enregistrés.');
    } catch (Throwable $e) { flash('err', 'Erreur : ' . $e->getMessage()); }
    redirect($_SERVER['REQUEST_URI']);
}

$all = rows_safe($pdo, 'SELECT * FROM admin_settings ORDER BY setting_key');
$get = function ($k, $def = '') use ($all) {
    foreach ($all as $r) if ($r['setting_key'] === $k) return $r['setting_value'];
    return $def;
};
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="page-head"><div><div class="page-title">Paramètres globaux</div><div class="page-sub">Configuration du système Nouru</div></div></div>
<form method="post" class="panel">
  <?= csrf_field() ?>
  <div class="form-group"><label class="form-label">Nom du site</label><input class="form-input" name="settings[site_name]" value="<?= e($get('site_name', 'Nouru')) ?>"></div>
  <div class="form-group"><label class="form-label">Seuil stock faible</label><input class="form-input" type="number" name="settings[low_stock_threshold]" value="<?= e($get('low_stock_threshold', '5')) ?>"><div class="form-help">Alerte quand le stock d'un produit tombe sous cette valeur</div></div>
  <div class="form-group"><label class="form-label">Intervalle de rafraîchissement temps réel (ms)</label><input class="form-input" type="number" name="settings[refresh_interval_ms]" value="<?= e($get('refresh_interval_ms', '15000')) ?>"><div class="form-help">Entre 5 000 et 60 000 ms</div></div>
  <div class="form-group"><label class="form-label">Approbation automatique des boutiques</label><select class="form-select" name="settings[auto_approve_boutique]"><option value="0" <?= $get('auto_approve_boutique')==='0'?'selected':'' ?>>Non — approbation manuelle</option><option value="1" <?= $get('auto_approve_boutique')==='1'?'selected':'' ?>>Oui — approbation automatique</option></select></div>
  <div class="form-group"><label class="form-label">Mode maintenance</label><select class="form-select" name="settings[maintenance_mode]"><option value="0" <?= $get('maintenance_mode')==='0'?'selected':'' ?>>Désactivé</option><option value="1" <?= $get('maintenance_mode')==='1'?'selected':'' ?>>Activé — l'app affiche un message</option></select></div>
  <button class="btn btn-primary">Enregistrer</button>
</form>

<div class="panel">
  <div class="panel-head"><div class="panel-title">Informations système</div></div>
  <table class="table"><tbody>
    <tr><td class="cell-dim">PHP</td><td><?= e(PHP_VERSION) ?></td></tr>
    <tr><td class="cell-dim">Base de données</td><td class="cell-mono">kimrah</td></tr>
    <tr><td class="cell-dim">Serveur</td><td><?= e($_SERVER['SERVER_SOFTWARE'] ?? 'Apache/XAMPP') ?></td></tr>
    <tr><td class="cell-dim">Version admin</td><td><?= e(APP_VERSION) ?></td></tr>
    <tr><td class="cell-dim">Fuseau horaire</td><td><?= e(date_default_timezone_get()) ?></td></tr>
  </tbody></table>
</div>
<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>
