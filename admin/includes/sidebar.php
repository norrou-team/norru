<?php
$current = $_SERVER['REQUEST_URI'] ?? '';
function nav_active($match){ global $current; return strpos($current, $match) !== false ? 'active' : ''; }
?>
<aside class="sidebar">
  <div class="brand">
    <div class="brand-logo">N</div>
    <div>
      <div class="brand-name">Nouru Admin</div>
      <div class="brand-sub">v<?= e(APP_VERSION) ?></div>
    </div>
  </div>

  <div class="nav-section">
    <div class="nav-section-title">Pilotage</div>
    <a class="nav-item <?= nav_active('dashboard.php') ?>" href="<?= e(ADMIN_URL) ?>/dashboard.php">
      <span class="lbl">Tableau de bord</span>
    </a>
    <a class="nav-item <?= nav_active('/reports/') ?>" href="<?= e(ADMIN_URL) ?>/modules/reports/">
      <span class="lbl">Rapports</span>
    </a>
    <a class="nav-item <?= nav_active('/banners/') ?>" href="<?= e(ADMIN_URL) ?>/modules/banners/">
      <span class="lbl">Bannières accueil</span>
    </a>
  </div>

  <div class="nav-section">
    <div class="nav-section-title">Commerce</div>
    <a class="nav-item <?= nav_active('/orders/') ?>" href="<?= e(ADMIN_URL) ?>/modules/orders/">
      <span class="lbl">Commandes</span>
      <span class="badge-mini" data-badge="pending_orders" style="display:none"></span>
    </a>
    <a class="nav-item <?= nav_active('/products/') ?>" href="<?= e(ADMIN_URL) ?>/modules/products/">
      <span class="lbl">Produits</span>
    </a>
    <a class="nav-item <?= nav_active('/categories/') ?>" href="<?= e(ADMIN_URL) ?>/modules/categories/">
      <span class="lbl">Catégories</span>
    </a>
    <a class="nav-item <?= nav_active('/payments/') ?>" href="<?= e(ADMIN_URL) ?>/modules/payments/">
      <span class="lbl">Paiements</span>
    </a>
    <a class="nav-item <?= nav_active('/coupons/') ?>" href="<?= e(ADMIN_URL) ?>/modules/coupons/">
      <span class="lbl">Coupons</span>
    </a>
    <a class="nav-item <?= nav_active('/loyalty/') ?>" href="<?= e(ADMIN_URL) ?>/modules/loyalty/">
      <span class="lbl">Fidélité</span>
    </a>
  </div>

  <div class="nav-section">
    <div class="nav-section-title">Communauté</div>
    <a class="nav-item <?= nav_active('/users/') ?>" href="<?= e(ADMIN_URL) ?>/modules/users/">
      <span class="lbl">Utilisateurs</span>
    </a>
    <a class="nav-item <?= nav_active('/boutiques/') ?>" href="<?= e(ADMIN_URL) ?>/modules/boutiques/">
      <span class="lbl">Boutiques</span>
      <span class="badge-mini" data-badge="pending_boutiques" style="display:none"></span>
    </a>
    <a class="nav-item <?= nav_active('/reviews/') ?>" href="<?= e(ADMIN_URL) ?>/modules/reviews/">
      <span class="lbl">Avis</span>
    </a>
    <a class="nav-item <?= nav_active('/messages/') ?>" href="<?= e(ADMIN_URL) ?>/modules/messages/">
      <span class="lbl">Messagerie</span>
      <span class="badge-mini" data-badge="unread_messages" style="display:none"></span>
    </a>
    <a class="nav-item <?= nav_active('/lives/') ?>" href="<?= e(ADMIN_URL) ?>/modules/lives/">
      <span class="lbl">Lives</span>
    </a>
    <a class="nav-item <?= nav_active('/notifications/') ?>" href="<?= e(ADMIN_URL) ?>/modules/notifications/">
      <span class="lbl">Notifications</span>
    </a>
  </div>

  <div class="nav-section">
    <div class="nav-section-title">Système</div>
    <a class="nav-item <?= nav_active('/admins/') ?>" href="<?= e(ADMIN_URL) ?>/modules/admins/">
      <span class="lbl">Administrateurs</span>
    </a>
    <a class="nav-item <?= nav_active('/logs/') ?>" href="<?= e(ADMIN_URL) ?>/modules/logs/">
      <span class="lbl">Journaux</span>
    </a>
    <a class="nav-item <?= nav_active('/settings/') ?>" href="<?= e(ADMIN_URL) ?>/modules/settings/">
      <span class="lbl">Paramètres</span>
    </a>
  </div>
</aside>
