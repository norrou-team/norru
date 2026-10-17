<?php
if(!isset($_SESSION)) { require_once __DIR__ . '/auth.php'; }
admin_require();
$me = admin_current();
$pageTitle = $pageTitle ?? 'Tableau de bord';
?><!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($pageTitle) ?> — Nouru Admin</title>
<link rel="stylesheet" href="<?= e(ADMIN_URL) ?>/assets/css/admin.css?v=<?= (int)@filemtime(ADMIN_ROOT . '/assets/css/admin.css') ?>">
<link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'%3E%3Crect width='100' height='100' rx='22' fill='%23141414'/%3E%3Ctext x='50' y='68' font-family='system-ui' font-weight='900' font-size='60' fill='white' text-anchor='middle'%3EN%3C/text%3E%3C/svg%3E">
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js" defer></script>
<script>
window.__NOURU_ADMIN__ = {
  base: <?= json_encode(ADMIN_URL) ?>,
  csrf: <?= json_encode(csrf_token()) ?>,
  refreshInterval: 15000
};
</script>
<script src="<?= e(ADMIN_URL) ?>/assets/js/admin.js?v=<?= (int)@filemtime(ADMIN_ROOT . '/assets/js/admin.js') ?>" defer></script>
</head>
<body>
<div class="layout">
<?php require __DIR__ . '/sidebar.php'; ?>
<div class="main">
  <div class="topbar">
    <div class="topbar-title"><?= e($pageTitle) ?></div>
    <div class="topbar-spacer"></div>
    <div class="realtime-pulse">
      <span class="pulse-dot"></span>
      Temps réel · maj <span data-last-update>—</span>
    </div>
    <a href="<?= e(ADMIN_URL) ?>/modules/notifications/" class="topbar-action" title="Notifications">Notifications <span data-badge="unread_notifications" style="display:none"></span>
    </a>
    <div class="user-chip">
      <span class="user-avatar"><?= e(strtoupper(substr($me['full_name'] ?: $me['username'], 0, 1))) ?></span>
      <div>
        <div class="user-chip-name"><?= e($me['full_name'] ?: $me['username']) ?></div>
        <div class="user-chip-role"><?= e(ucfirst($me['role'])) ?></div>
      </div>
    </div>
    <a href="<?= e(ADMIN_URL) ?>/logout.php" class="topbar-action" title="Déconnexion">Déconnexion</a>
  </div>
  <div class="content">
    <?php if($f = flash('ok')): ?><div class="alert alert-ok"><?= e($f) ?></div><?php endif; ?>
    <?php if($f = flash('err')): ?><div class="alert alert-err"><?= e($f) ?></div><?php endif; ?>
    <?php if($f = flash('info')): ?><div class="alert alert-info"><?= e($f) ?></div><?php endif; ?>
