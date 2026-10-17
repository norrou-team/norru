<?php
require_once dirname(__DIR__, 2) . '/includes/config.php';
require_once dirname(__DIR__, 2) . '/includes/auth.php';
require_once dirname(__DIR__, 2) . '/includes/schema.php';
$pageTitle = 'Messagerie';
$S = nouru_schema($pdo);
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="page-head">
  <div>
    <div class="page-title">Messagerie temps réel</div>
    <div class="page-sub">Supervision des conversations client et vendeur · auto-refresh 10s</div>
  </div>
  <div class="live-ind">LIVE</div>
</div>

<?php if (!$S['messages']): ?>
  <div class="alert alert-err">Table messages introuvable. Le système de chat Nouru n'est peut-être pas initialisé.</div>
<?php else: ?>

<div class="row-21">
  <!-- Conversations -->
  <div class="panel">
    <div class="panel-head">
      <div><div class="panel-title">Conversations récentes</div><div class="panel-sub"><span data-last-update>…</span></div></div>
    </div>
    <div data-feed="/modules/messages/conversations_feed.php" style="min-height:380px">
      <div class="cell-dim" style="padding:20px;text-align:center">Chargement…</div>
    </div>
  </div>

  <!-- Live stream des derniers messages -->
  <div class="panel">
    <div class="panel-head">
      <div><div class="panel-title">Flux live</div><div class="panel-sub">Derniers messages</div></div>
    </div>
    <div data-feed="/modules/messages/live_feed.php" style="min-height:380px;max-height:600px;overflow-y:auto">
      <div class="cell-dim" style="padding:20px;text-align:center">Chargement…</div>
    </div>
  </div>
</div>

<script>
// Rafraîchir toutes les 10 secondes pour la messagerie (vs 15s global)
setInterval(() => {
  if (document.visibilityState === 'visible') {
    document.querySelectorAll('[data-feed]').forEach(el => {
      const url = el.getAttribute('data-feed');
      fetch(window.__NOURU_ADMIN__.base + url + '?t=' + Date.now(), { credentials:'same-origin' })
        .then(r => r.ok ? r.text() : '').then(h => h && (el.innerHTML = h));
    });
  }
}, 10000);
</script>

<?php endif; ?>
<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>
