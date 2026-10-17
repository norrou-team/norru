<?php
/**
 * Rendu générique de liste : recherche + tri + pagination + actions.
 * Appelé par chaque module/index.php.
 *
 * @param array $cfg [
 *   'title' => string, 'entity' => string,
 *   'table' => string, 'cols' => array (nouru_columns),
 *   'display' => [[key=>col, label=>, type=>'text|money|date|status|thumb|link'], ...],
 *   'actions' => [['label'=>, 'action'=>, 'class'=>'btn-success', 'confirm'=>?, 'if_status'=>?], ...],
 *   'extra_actions' => [['label'=>, 'href'=>'view.php?id={id}', 'class'=>'btn-ghost'], ...],
 *   'search_cols' => [cols a chercher],
 *   'filters' => [['key'=>'status', 'label'=>'Statut', 'col'=>'status', 'options'=>[...]]],
 * ]
 */
function render_list(PDO $pdo, array $cfg): void {
    $table = $cfg['table'] ?? null;
    if (!$table) { echo '<div class="alert alert-err">Table introuvable dans la base.</div>'; return; }

    $cols = $cfg['cols'];
    $perPage = (int)($_GET['pp'] ?? 25); $perPage = max(10, min(100, $perPage));
    $page = max(1, (int)($_GET['page'] ?? 1));
    $offset = ($page - 1) * $perPage;
    $q = trim((string)($_GET['q'] ?? ''));
    $sortCol = (string)($_GET['sort'] ?? ($cols['created'] ?: $cols['id']));
    $dir = strtoupper((string)($_GET['dir'] ?? 'DESC')) === 'ASC' ? 'ASC' : 'DESC';
    if (!in_array($sortCol, $cols['all'], true)) $sortCol = $cols['id'];

    // WHERE
    $where = []; $params = [];
    if ($q !== '' && !empty($cfg['search_cols'])) {
        $parts = [];
        foreach ($cfg['search_cols'] as $sc) {
            if (in_array($sc, $cols['all'], true)) { $parts[] = "`$sc` LIKE ?"; $params[] = "%$q%"; }
        }
        if ($parts) $where[] = '(' . implode(' OR ', $parts) . ')';
    }
    foreach ($cfg['filters'] ?? [] as $f) {
        $v = $_GET[$f['key']] ?? '';
        if ($v !== '' && in_array($f['col'], $cols['all'], true)) { $where[] = "`{$f['col']}` = ?"; $params[] = $v; }
    }
    $whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

    // Count
    $total = scalar_safe($pdo, "SELECT COUNT(*) FROM `$table` $whereSql", $params);

    // Rows
    $sel = array_filter([$cols['id'], $cols['name'], $cols['email'], $cols['phone'], $cols['status'], $cols['price'], $cols['stock'], $cols['image'], $cols['created']]);
    foreach ($cfg['display'] ?? [] as $d) { if (in_array($d['key'] ?? '', $cols['all'], true)) $sel[] = $d['key']; }
    $sel = array_values(array_unique($sel));
    $selSql = implode(',', array_map(fn($c) => "`$c`", $sel));
    $sql = "SELECT $selSql FROM `$table` $whereSql ORDER BY `$sortCol` $dir LIMIT $perPage OFFSET $offset";
    $rows = rows_safe($pdo, $sql, $params);

    // Toolbar
    echo '<form method="get" class="toolbar">';
    echo '<input type="text" name="q" value="' . e($q) . '" placeholder="Rechercher…" class="form-input" style="min-width:260px">';
    foreach ($cfg['filters'] ?? [] as $f) {
        echo '<select name="' . e($f['key']) . '" class="form-select">';
        echo '<option value="">' . e($f['label']) . ' : Tous</option>';
        foreach ($f['options'] as $v => $lbl) {
            $sel = ($_GET[$f['key']] ?? '') === (string)$v ? 'selected' : '';
            echo "<option value=\"" . e((string)$v) . "\" $sel>" . e($lbl) . "</option>";
        }
        echo '</select>';
    }
    echo '<button class="btn btn-primary">Filtrer</button>';
    if ($q || array_filter(array_intersect_key($_GET, array_flip(array_column($cfg['filters'] ?? [], 'key'))))) {
        echo '<a href="?" class="btn btn-ghost">Réinitialiser</a>';
    }
    echo '</form>';

    // Table
    if (!$rows) { echo '<div class="alert alert-info">Aucun résultat.</div>'; return; }
    echo '<div class="panel" style="padding:0"><div class="table-wrap"><table class="table"><thead><tr>';
    foreach ($cfg['display'] as $d) echo '<th>' . e($d['label']) . '</th>';
    if (!empty($cfg['actions']) || !empty($cfg['extra_actions'])) echo '<th style="text-align:right">Actions</th>';
    echo '</tr></thead><tbody>';
    foreach ($rows as $r) {
        $id = $r[$cols['id']] ?? '';
        echo '<tr>';
        foreach ($cfg['display'] as $d) {
            $v = $r[$d['key']] ?? null;
            echo '<td>';
            switch ($d['type'] ?? 'text') {
                case 'money':  echo e(fmt_money((float)($v ?: 0))); break;
                case 'date':   echo '<span class="cell-dim">' . e(fmt_date($v)) . '</span>'; break;
                case 'ago':    echo '<span class="cell-dim">' . e(fmt_ago($v)) . '</span>'; break;
                case 'status': echo $v !== null ? badge((string)$v) : '—'; break;
                case 'mono':   echo '<span class="cell-mono">' . e((string)$v) . '</span>'; break;
                case 'thumb':
                    if ($v) {
                        $src = preg_match('/^https?:\/\//', (string)$v) ? $v : '/uploads/' . ltrim((string)$v, '/');
                        echo '<img class="thumb" src="' . e($src) . '" onerror="this.style.display=\'none\'">';
                    } else echo '<div class="thumb"></div>';
                    break;
                case 'bold':   echo '<strong>' . e((string)$v) . '</strong>'; break;
                default:       echo e((string)($v ?? '—'));
            }
            echo '</td>';
        }
        if (!empty($cfg['actions']) || !empty($cfg['extra_actions'])) {
            echo '<td style="text-align:right;white-space:nowrap">';
            foreach ($cfg['extra_actions'] ?? [] as $a) {
                $href = str_replace('{id}', urlencode((string)$id), $a['href']);
                echo '<a class="btn ' . e($a['class'] ?? 'btn-ghost') . ' btn-sm" href="' . e($href) . '">' . e($a['label']) . '</a> ';
            }
            foreach ($cfg['actions'] ?? [] as $a) {
                $show = true;
                if (!empty($a['if_status']) && isset($r[$cols['status'] ?: ''])) {
                    $show = in_array(strtolower((string)$r[$cols['status']]), (array)$a['if_status'], true);
                }
                if (!$show) continue;
                $cf = isset($a['confirm']) ? ' data-confirm="' . e($a['confirm']) . '"' : '';
                echo '<button class="btn ' . e($a['class'] ?? 'btn-ghost') . ' btn-sm" data-action="' . e($a['action']) . '" data-entity="' . e($cfg['entity']) . '" data-id="' . e((string)$id) . '"' . $cf . '>' . e($a['label']) . '</button> ';
            }
            echo '</td>';
        }
        echo '</tr>';
    }
    echo '</tbody></table></div></div>';

    // Pagination
    $pages = max(1, (int)ceil($total / $perPage));
    if ($pages > 1) {
        $qs = $_GET; unset($qs['page']);
        $base = '?' . http_build_query($qs);
        echo '<div class="pager">';
        echo '<span class="' . ($page <= 1 ? 'disabled' : '') . '">' . ($page > 1 ? '<a href="' . $base . '&page=' . ($page - 1) . '">‹ Précédent</a>' : '‹ Précédent') . '</span>';
        $start = max(1, $page - 3); $end = min($pages, $page + 3);
        if ($start > 1) echo '<a href="' . $base . '&page=1">1</a>' . ($start > 2 ? '<span>…</span>' : '');
        for ($i = $start; $i <= $end; $i++) {
            if ($i === $page) echo '<span class="active">' . $i . '</span>';
            else echo '<a href="' . $base . '&page=' . $i . '">' . $i . '</a>';
        }
        if ($end < $pages) echo ($end < $pages - 1 ? '<span>…</span>' : '') . '<a href="' . $base . '&page=' . $pages . '">' . $pages . '</a>';
        echo '<span class="' . ($page >= $pages ? 'disabled' : '') . '">' . ($page < $pages ? '<a href="' . $base . '&page=' . ($page + 1) . '">Suivant ›</a>' : 'Suivant ›') . '</span>';
        echo '</div>';
        echo '<div class="cell-dim" style="text-align:center;margin-top:8px;font-size:11px">' . number_format($total, 0, ',', ' ') . ' entrées · page ' . $page . '/' . $pages . '</div>';
    }
}
