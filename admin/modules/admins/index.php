<?php
require_once dirname(__DIR__, 2) . '/includes/config.php';
require_once dirname(__DIR__, 2) . '/includes/auth.php';
$pageTitle = 'Administrateurs';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_check($_POST['csrf_token'] ?? null)) {
    if (!admin_role_at_least('superadmin')) {
        flash('err', 'Seul un super-admin peut gérer les administrateurs.');
    } else {
        $op = $_POST['op'] ?? '';
        if ($op === 'create') {
            try {
                $u = trim((string)$_POST['username']); $em = trim((string)$_POST['email']);
                $p = (string)$_POST['password']; $fn = trim((string)$_POST['full_name']);
                $role = (string)$_POST['role'];
                if ($u === '' || $p === '') { flash('err', 'Identifiant et mot de passe requis.'); }
                else {
                    $pdo->prepare('INSERT INTO admin_users (username,email,password_hash,full_name,role) VALUES (?,?,?,?,?)')
                        ->execute([$u, $em, password_hash($p, PASSWORD_DEFAULT), $fn, $role ?: 'admin']);
                    admin_log($pdo, 'admin_create', 'admin_users', $u);
                    flash('ok', 'Administrateur créé.');
                }
            } catch (Throwable $e) { flash('err', 'Erreur : ' . $e->getMessage()); }
        } elseif ($op === 'suspend' && isset($_POST['id'])) {
            try { $pdo->prepare('UPDATE admin_users SET status=? WHERE id=?')->execute(['suspended', (int)$_POST['id']]); flash('ok', 'Suspendu.'); } catch (Throwable $e) {}
        } elseif ($op === 'activate' && isset($_POST['id'])) {
            try { $pdo->prepare('UPDATE admin_users SET status=? WHERE id=?')->execute(['active', (int)$_POST['id']]); flash('ok', 'Activé.'); } catch (Throwable $e) {}
        } elseif ($op === 'reset_password' && isset($_POST['id']) && !empty($_POST['new_password'])) {
            try {
                $pdo->prepare('UPDATE admin_users SET password_hash=? WHERE id=?')
                    ->execute([password_hash((string)$_POST['new_password'], PASSWORD_DEFAULT), (int)$_POST['id']]);
                admin_log($pdo, 'admin_password_reset', 'admin_users', (string)$_POST['id']);
                flash('ok', 'Mot de passe réinitialisé.');
            } catch (Throwable $e) { flash('err', 'Erreur : ' . $e->getMessage()); }
        }
    }
    redirect($_SERVER['REQUEST_URI']);
}

$list = rows_safe($pdo, 'SELECT * FROM admin_users ORDER BY id ASC');
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="page-head"><div><div class="page-title">Administrateurs</div><div class="page-sub">Gestion des comptes du back-office</div></div></div>

<?php if (admin_role_at_least('superadmin')): ?>
<div class="panel">
  <div class="panel-head"><div class="panel-title">Nouvel administrateur</div></div>
  <form method="post" style="display:grid;grid-template-columns:1fr 1fr 1fr 1fr auto;gap:10px">
    <?= csrf_field() ?>
    <input type="hidden" name="op" value="create">
    <input class="form-input" name="username" placeholder="Identifiant" required>
    <input class="form-input" name="email" type="email" placeholder="Email">
    <input class="form-input" name="full_name" placeholder="Nom complet">
    <select class="form-select" name="role"><option value="viewer">Viewer</option><option value="moderator">Modérateur</option><option value="admin" selected>Admin</option><option value="superadmin">Super-admin</option></select>
    <input class="form-input" name="password" type="password" placeholder="Mot de passe" required style="grid-column:1/5">
    <button class="btn btn-primary" style="grid-column:5/6">Créer</button>
  </form>
</div>
<?php endif; ?>

<div class="panel" style="padding:0"><div class="table-wrap"><table class="table">
<thead><tr><th>#</th><th>Identifiant</th><th>Email</th><th>Rôle</th><th>Statut</th><th>Dernière connexion</th><th>Actions</th></tr></thead><tbody>
<?php foreach ($list as $a): ?>
<tr>
  <td class="cell-mono"><?= e((string)$a['id']) ?></td>
  <td><strong><?= e($a['username']) ?></strong><br><span class="cell-dim" style="font-size:10.5px"><?= e((string)($a['full_name'] ?? '')) ?></span></td>
  <td class="cell-dim"><?= e((string)($a['email'] ?? '—')) ?></td>
  <td><?= badge((string)$a['role']) ?></td>
  <td><?= badge((string)$a['status']) ?></td>
  <td class="cell-dim"><?= e(fmt_ago($a['last_login_at'])) ?></td>
  <td style="white-space:nowrap">
    <?php if (admin_role_at_least('superadmin') && (int)$a['id'] !== (int)$me['id']): ?>
    <?php if ($a['status'] === 'active'): ?>
      <form method="post" style="display:inline"><?= csrf_field() ?><input type="hidden" name="op" value="suspend"><input type="hidden" name="id" value="<?= (int)$a['id'] ?>"><button class="btn btn-danger btn-sm" data-confirm="Suspendre ?"></button></form>
    <?php else: ?>
      <form method="post" style="display:inline"><?= csrf_field() ?><input type="hidden" name="op" value="activate"><input type="hidden" name="id" value="<?= (int)$a['id'] ?>"><button class="btn btn-success btn-sm"></button></form>
    <?php endif; ?>
    <form method="post" style="display:inline-flex;gap:4px;margin-left:4px"><?= csrf_field() ?><input type="hidden" name="op" value="reset_password"><input type="hidden" name="id" value="<?= (int)$a['id'] ?>"><input class="form-input" type="password" name="new_password" placeholder="Nouveau MDP" style="width:140px;padding:4px 8px;font-size:11px"><button class="btn btn-ghost btn-sm" data-confirm="Réinitialiser le mot de passe ?"></button></form>
    <?php endif; ?>
  </td>
</tr>
<?php endforeach; ?>
</tbody></table></div></div>

<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>
