<?php require_once('header.php');

// Page: compare_history.php
// Lists recent compare_add events for a boutique with pagination

$boutique_id = isset($_GET['boutique_id']) ? (int)$_GET['boutique_id'] : (int)($boutique['id'] ?? ($_GET['id'] ?? 0));
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$perPage = 50;
$offset = ($page - 1) * $perPage;

if (!$boutique_id) {
    echo '<div style="padding:20px;color:#6B778C">Identifiant boutique manquant. Ouvrez cette page via le tableau de bord ou ajoutez ?boutique_id=ID</div>';
    exit;
}

try {
    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM tbl_analytics_events WHERE boutique_id = ? AND event_type = 'compare_add'");
    $countStmt->execute([$boutique_id]);
    $total = (int)$countStmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT id, product_id, cust_id, session_id, ip_address, event_value, created_at FROM tbl_analytics_events WHERE boutique_id = ? AND event_type = 'compare_add' ORDER BY created_at DESC LIMIT ? OFFSET ?");
    $stmt->bindValue(1, $boutique_id, PDO::PARAM_INT);
    $stmt->bindValue(2, $perPage, PDO::PARAM_INT);
    $stmt->bindValue(3, $offset, PDO::PARAM_INT);
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    echo '<div style="padding:20px;color:#B3265E">Erreur serveur: ' . htmlspecialchars($e->getMessage()) . '</div>';
    exit;
}

$totalPages = max(1, ceil($total / $perPage));

?>

<section class="content-header"><h1>Historique des comparaisons</h1></section>
<div class="content" style="padding:18px">
  <div style="margin-bottom:14px">Boutique ID: <strong><?php echo $boutique_id; ?></strong> — Total compare_add: <strong><?php echo $total; ?></strong></div>
  <table class="data-table" style="width:100%;border-collapse:collapse">
    <thead>
      <tr style="background:#F7F8FA;color:#172B4D">
        <th style="padding:8px;border:1px solid #ECEFF1">#</th>
        <th style="padding:8px;border:1px solid #ECEFF1">Produit</th>
        <th style="padding:8px;border:1px solid #ECEFF1">Client</th>
        <th style="padding:8px;border:1px solid #ECEFF1">Session</th>
        <th style="padding:8px;border:1px solid #ECEFF1">IP</th>
        <th style="padding:8px;border:1px solid #ECEFF1">Valeur</th>
        <th style="padding:8px;border:1px solid #ECEFF1">Heure</th>
      </tr>
    </thead>
    <tbody>
    <?php if (empty($rows)): ?>
      <tr><td colspan="7" style="text-align:center;padding:30px;color:#6B778C">Aucune action de comparaison trouvée</td></tr>
    <?php else: ?>
      <?php foreach ($rows as $i => $r): ?>
        <tr>
          <td style="padding:8px;border:1px solid #ECEFF1"><?php echo $offset + $i + 1; ?></td>
          <td style="padding:8px;border:1px solid #ECEFF1">
            <?php if (!empty($r['product_id'])): ?>
              <a href="../../product.php?id=<?php echo (int)$r['product_id']; ?>" target="_blank">Produit #<?php echo (int)$r['product_id']; ?></a>
            <?php else: ?>
              —
            <?php endif; ?>
          </td>
          <td style="padding:8px;border:1px solid #ECEFF1"><?php echo $r['cust_id'] ? 'Client #' . (int)$r['cust_id'] : 'Invité'; ?></td>
          <td style="padding:8px;border:1px solid #ECEFF1"><?php echo htmlspecialchars($r['session_id']); ?></td>
          <td style="padding:8px;border:1px solid #ECEFF1"><?php echo htmlspecialchars($r['ip_address']); ?></td>
          <td style="padding:8px;border:1px solid #ECEFF1"><?php echo htmlspecialchars($r['event_value'] ?? ''); ?></td>
          <td style="padding:8px;border:1px solid #ECEFF1"><?php echo htmlspecialchars($r['created_at']); ?></td>
        </tr>
      <?php endforeach; ?>
    <?php endif; ?>
    </tbody>
  </table>

  <div style="margin-top:12px;display:flex;gap:8px;align-items:center">
    <?php if ($page > 1): ?>
      <a class="btn-control" href="?boutique_id=<?php echo $boutique_id; ?>&page=<?php echo $page-1; ?>">← Précédent</a>
    <?php endif; ?>
    <div style="color:#6B778C">Page <?php echo $page; ?> / <?php echo $totalPages; ?></div>
    <?php if ($page < $totalPages): ?>
      <a class="btn-control" href="?boutique_id=<?php echo $boutique_id; ?>&page=<?php echo $page+1; ?>">Suivant →</a>
    <?php endif; ?>
  </div>
</div>

<?php require_once('footer.php');
