<?php
require_once dirname(__DIR__, 2) . '/includes/config.php';
require_once dirname(__DIR__, 2) . '/includes/auth.php';
require_once dirname(__DIR__, 2) . '/includes/schema.php';
$pageTitle = 'Conversation';
$S = nouru_schema($pdo);
$id = $_GET['id'] ?? '';
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="page-head">
  <div><div class="page-title">Conversation #<?= e((string)$id) ?></div><a href="index.php" class="page-sub">Retour</a></div>
</div>
<div class="panel" data-feed="/modules/messages/thread_feed.php?id=<?= urlencode((string)$id) ?>" style="min-height:400px">
  <div class="cell-dim">Chargement du fil…</div>
</div>
<script>
setInterval(() => {
  if (document.visibilityState === 'visible') {
    document.querySelectorAll('[data-feed]').forEach(el => {
      const url = el.getAttribute('data-feed');
      fetch(window.__NOURU_ADMIN__.base + url + '&t=' + Date.now(), { credentials:'same-origin' })
        .then(r => r.ok ? r.text() : '').then(h => h && (el.innerHTML = h));
    });
  }
}, 5000);
</script>
<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>
