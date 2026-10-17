<?php
require_once dirname(__DIR__, 2) . '/includes/config.php';
require_once dirname(__DIR__, 2) . '/includes/auth.php';
$pageTitle = 'Bannières d\'accueil';

$pdo->exec("CREATE TABLE IF NOT EXISTS nouru_home_banners (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(160) NOT NULL,
    tag VARCHAR(60) NULL,
    subtitle VARCHAR(255) NULL,
    image_path VARCHAR(255) NOT NULL,
    link_type ENUM('none','category','product','search','stores','live') NOT NULL DEFAULT 'none',
    link_value VARCHAR(190) NULL,
    sort_order INT NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    starts_at DATETIME NULL,
    ends_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_active (is_active, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

$uploadDir = dirname(__DIR__, 3) . '/src/uploads/home_banners';
$uploadWeb = 'nouru_/app/src/uploads/home_banners';
$linkTypes = [
    'none' => 'Aucun lien',
    'category' => 'Catégorie (ID)',
    'product' => 'Produit (ID)',
    'search' => 'Recherche (mot-clé)',
    'stores' => 'Onglet Boutiques',
    'live' => 'Onglet Live',
];

function banner_date(?string $v): ?string {
    $v = trim((string)$v);
    if ($v === '') return null;
    $ts = strtotime($v);
    return $ts ? date('Y-m-d H:i:s', $ts) : null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check($_POST['csrf_token'] ?? null)) {
        flash('err', 'Session expirée, réessayez.');
    } elseif (!admin_role_at_least('admin')) {
        flash('err', 'Droits insuffisants.');
    } else {
        $op = (string)($_POST['op'] ?? '');
        try {
            if ($op === 'create') {
                $title = trim((string)($_POST['title'] ?? ''));
                $linkType = (string)($_POST['link_type'] ?? 'none');
                if (!isset($linkTypes[$linkType])) $linkType = 'none';
                $file = $_FILES['image'] ?? null;
                if ($title === '') throw new RuntimeException('Le titre est obligatoire.');
                if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) throw new RuntimeException('Image obligatoire.');
                if (($file['size'] ?? 0) > 5 * 1024 * 1024) throw new RuntimeException('Image trop lourde (5 Mo max).');
                $info = @getimagesize($file['tmp_name']);
                $extByMime = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
                if (!$info || !isset($extByMime[$info['mime']])) throw new RuntimeException('Format accepté : JPG, PNG ou WEBP.');
                if (!is_dir($uploadDir) && !mkdir($uploadDir, 0775, true)) throw new RuntimeException('Dossier d\'upload inaccessible.');
                $name = 'banner_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $extByMime[$info['mime']];
                if (!move_uploaded_file($file['tmp_name'], $uploadDir . '/' . $name)) throw new RuntimeException('Échec de l\'enregistrement de l\'image.');

                $pdo->prepare('INSERT INTO nouru_home_banners (title, tag, subtitle, image_path, link_type, link_value, sort_order, is_active, starts_at, ends_at) VALUES (?,?,?,?,?,?,?,?,?,?)')
                    ->execute([
                        mb_substr($title, 0, 160),
                        mb_substr(trim((string)($_POST['tag'] ?? '')), 0, 60) ?: null,
                        mb_substr(trim((string)($_POST['subtitle'] ?? '')), 0, 255) ?: null,
                        $uploadWeb . '/' . $name,
                        $linkType,
                        mb_substr(trim((string)($_POST['link_value'] ?? '')), 0, 190) ?: null,
                        (int)($_POST['sort_order'] ?? 0),
                        isset($_POST['is_active']) ? 1 : 0,
                        banner_date($_POST['starts_at'] ?? null),
                        banner_date($_POST['ends_at'] ?? null),
                    ]);
                admin_log($pdo, 'banner_create', 'nouru_home_banners', (string)$pdo->lastInsertId(), $title);
                flash('ok', 'Bannière ajoutée.');
            } elseif ($op === 'toggle' && isset($_POST['id'])) {
                $pdo->prepare('UPDATE nouru_home_banners SET is_active = 1 - is_active WHERE id = ?')->execute([(int)$_POST['id']]);
                admin_log($pdo, 'banner_toggle', 'nouru_home_banners', (string)(int)$_POST['id']);
                flash('ok', 'Statut mis à jour.');
            } elseif ($op === 'order' && isset($_POST['id'])) {
                $pdo->prepare('UPDATE nouru_home_banners SET sort_order = ? WHERE id = ?')->execute([(int)($_POST['sort_order'] ?? 0), (int)$_POST['id']]);
                flash('ok', 'Ordre mis à jour.');
            } elseif ($op === 'delete' && isset($_POST['id'])) {
                $id = (int)$_POST['id'];
                $st = $pdo->prepare('SELECT image_path FROM nouru_home_banners WHERE id = ?');
                $st->execute([$id]);
                $path = (string)($st->fetchColumn() ?: '');
                $pdo->prepare('DELETE FROM nouru_home_banners WHERE id = ?')->execute([$id]);
                if (strpos($path, $uploadWeb . '/') === 0) {
                    $local = $uploadDir . '/' . basename($path);
                    if (is_file($local)) @unlink($local);
                }
                admin_log($pdo, 'banner_delete', 'nouru_home_banners', (string)$id);
                flash('ok', 'Bannière supprimée.');
            }
        } catch (Throwable $e) {
            flash('err', $e->getMessage());
        }
    }
    redirect($_SERVER['REQUEST_URI']);
}

$rows = rows_safe($pdo, 'SELECT * FROM nouru_home_banners ORDER BY sort_order ASC, id DESC');
$projectBase = preg_replace('#/nouru_/app/admin.*$#', '', ADMIN_URL);
require dirname(__DIR__, 2) . '/includes/header.php';
?>
<div class="page-head">
  <div>
    <div class="page-title">Bannières d'accueil</div>
    <div class="page-sub">Le carrousel en haut de l'accueil de l'app. Sans bannière active, l'app affiche les catégories en image.</div>
  </div>
</div>

<?php if (admin_role_at_least('admin')): ?>
<div class="panel">
  <div class="panel-head"><div class="panel-title">Nouvelle bannière</div></div>
  <form method="post" enctype="multipart/form-data" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px">
    <?= csrf_field() ?>
    <input type="hidden" name="op" value="create">
    <div class="form-group"><label class="form-label">Titre *</label><input class="form-input" name="title" maxlength="160" required placeholder="#Rouge bordeaux"></div>
    <div class="form-group"><label class="form-label">Étiquette</label><input class="form-input" name="tag" maxlength="60" placeholder="Tendances"></div>
    <div class="form-group"><label class="form-label">Sous-titre</label><input class="form-input" name="subtitle" maxlength="255"></div>
    <div class="form-group"><label class="form-label">Image * (JPG/PNG/WEBP, 5 Mo max, format paysage)</label><input class="form-input" type="file" name="image" accept="image/jpeg,image/png,image/webp" required></div>
    <div class="form-group"><label class="form-label">Lien au clic</label>
      <select class="form-select" name="link_type">
        <?php foreach ($linkTypes as $k => $label): ?><option value="<?= e($k) ?>"><?= e($label) ?></option><?php endforeach; ?>
      </select>
    </div>
    <div class="form-group"><label class="form-label">Valeur du lien</label><input class="form-input" name="link_value" placeholder="ID catégorie / ID produit / mot-clé"></div>
    <div class="form-group"><label class="form-label">Ordre</label><input class="form-input" type="number" name="sort_order" value="0"></div>
    <div class="form-group"><label class="form-label">Début (optionnel)</label><input class="form-input" type="datetime-local" name="starts_at"></div>
    <div class="form-group"><label class="form-label">Fin (optionnel)</label><input class="form-input" type="datetime-local" name="ends_at"></div>
    <div class="form-group" style="display:flex;align-items:center;gap:8px"><input type="checkbox" name="is_active" id="b_active" checked><label for="b_active">Active</label></div>
    <div style="display:flex;align-items:flex-end"><button class="btn btn-primary">Ajouter</button></div>
  </form>
</div>
<?php endif; ?>

<div class="panel" style="padding:0"><div class="table-wrap"><table class="table">
<thead><tr><th>Aperçu</th><th>Titre</th><th>Lien</th><th>Période</th><th>Ordre</th><th>Statut</th><th>Actions</th></tr></thead><tbody>
<?php foreach ($rows as $b): ?>
<tr>
  <td><img src="<?= e($projectBase . '/' . $b['image_path']) ?>" alt="" style="width:120px;height:56px;object-fit:cover;border-radius:8px;background:var(--surface-2)"></td>
  <td><strong><?= e($b['title']) ?></strong><br><span class="cell-dim"><?= e((string)($b['tag'] ?? '')) ?></span></td>
  <td class="cell-dim"><?= e($linkTypes[$b['link_type']] ?? $b['link_type']) ?><?= $b['link_value'] ? ' · ' . e($b['link_value']) : '' ?></td>
  <td class="cell-dim"><?= $b['starts_at'] ? e(fmt_date($b['starts_at'])) : '—' ?><br><?= $b['ends_at'] ? e(fmt_date($b['ends_at'])) : '—' ?></td>
  <td>
    <form method="post" style="display:flex;gap:4px"><?= csrf_field() ?><input type="hidden" name="op" value="order"><input type="hidden" name="id" value="<?= (int)$b['id'] ?>">
      <input class="form-input" type="number" name="sort_order" value="<?= (int)$b['sort_order'] ?>" style="width:70px;padding:4px 8px"><button class="btn btn-ghost btn-sm">OK</button></form>
  </td>
  <td><?= badge((int)$b['is_active'] === 1 ? 'active' : 'inactive') ?></td>
  <td style="white-space:nowrap">
    <form method="post" style="display:inline"><?= csrf_field() ?><input type="hidden" name="op" value="toggle"><input type="hidden" name="id" value="<?= (int)$b['id'] ?>"><button class="btn btn-ghost btn-sm"><?= (int)$b['is_active'] === 1 ? 'Désactiver' : 'Activer' ?></button></form>
    <form method="post" style="display:inline"><?= csrf_field() ?><input type="hidden" name="op" value="delete"><input type="hidden" name="id" value="<?= (int)$b['id'] ?>"><button class="btn btn-danger btn-sm" data-confirm="Supprimer cette bannière ?">Supprimer</button></form>
  </td>
</tr>
<?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="7" class="cell-dim" style="text-align:center;padding:20px">Aucune bannière. L'app affiche les catégories en attendant.</td></tr><?php endif; ?>
</tbody></table></div></div>
<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>
