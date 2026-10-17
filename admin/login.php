<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';

if (admin_is_logged()) { redirect(ADMIN_URL . '/dashboard.php'); }

$err = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check($_POST['csrf_token'] ?? null)) {
        $err = 'Session expirée, veuillez réessayer.';
    } else {
        $u = trim((string)($_POST['username'] ?? ''));
        $p = (string)($_POST['password'] ?? '');
        if ($u === '' || $p === '') {
            $err = 'Identifiant et mot de passe requis.';
        } else {
            try {
                $st = $pdo->prepare('SELECT * FROM admin_users WHERE username = ? OR email = ? LIMIT 1');
                $st->execute([$u, $u]);
                $admin = $st->fetch();
                if (!$admin || !password_verify($p, $admin['password_hash'])) {
                    $err = 'Identifiants invalides.';
                    admin_log($pdo, 'login_failed', 'admin', null, 'user=' . $u);
                } elseif ($admin['status'] !== 'active') {
                    $err = 'Compte suspendu.';
                } else {
                    admin_login($admin, $_SERVER['REMOTE_ADDR'] ?? 'unknown');
                    redirect(ADMIN_URL . '/dashboard.php');
                }
            } catch (Throwable $e) {
                $err = 'Erreur serveur.';
            }
        }
    }
}
$expired = isset($_GET['expired']);
?><!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Connexion — Nouru Admin</title>
<link rel="stylesheet" href="<?= e(ADMIN_URL) ?>/assets/css/admin.css?v=<?= (int)@filemtime(ADMIN_ROOT . '/assets/css/admin.css') ?>">
</head>
<body class="login-page">

  <!-- Panneau gauche — branding -->
  <div class="login-hero">
    <div class="hero-orb"></div>
    <div class="hero-logo">
      <div class="hero-logo-icon">N</div>
      <div>
        <div class="hero-logo-text">Nouru</div>
        <div class="hero-logo-sub">Back-office</div>
      </div>
    </div>
    <h1 class="hero-title">Gérez votre<br>marketplace <span>Nouru</span></h1>
    <p class="hero-desc">Tableau de bord temps réel, modération des boutiques, suivi des commandes et supervision complète — tout en un seul endroit.</p>
    <div class="hero-features">
      <div class="hero-feat">Temps réel — actualisation automatique</div>
      <div class="hero-feat">Accès sécurisé par rôle</div>
      <div class="hero-feat">Analytics & rapports avancés</div>
      <div class="hero-feat">Activation/suspension boutiques</div>
    </div>
  </div>

  <!-- Panneau droit — formulaire -->
  <div class="login-right">
    <form class="login-card" method="post" autocomplete="off">
      <div class="login-card-title">Connexion</div>
      <div class="login-card-sub">Accédez au panneau d'administration Nouru</div>

      <?php if ($err): ?><div class="alert alert-err"><?= e($err) ?></div><?php endif; ?>
      <?php if ($expired): ?><div class="alert alert-info">Session expirée, veuillez vous reconnecter.</div><?php endif; ?>

      <?= csrf_field() ?>

      <div class="login-input-wrap">
        
        <input class="form-input" type="text" name="username" placeholder="Identifiant ou email" required autofocus value="<?= e($_POST['username'] ?? '') ?>">
      </div>
      <div class="login-input-wrap">
        
        <input class="form-input" type="password" name="password" placeholder="Mot de passe" required>
      </div>

      <button class="btn btn-primary login-submit" type="submit">Se connecter </button>

      <div class="login-hint">
        Compte par défaut : <code>admin</code> / <code>Nouru@2026</code><br>
        <span style="color:var(--dim)">Changez le mot de passe après la 1ère connexion.</span>
      </div>
    </form>
  </div>

</body>
</html>
