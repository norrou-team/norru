<?php
/**
 * Live Commerce — fonctions "pro" : schéma additionnel, modération, fermeture propre, bilan de fin de live.
 * Inclus par api_live_commerce.php (qui fournit lc_json, lc_column_exists, lc_table_exists…).
 */

const LP_PAID_SQL = "(payment_status IN ('Completed','Paye','Terminer') OR payment_status LIKE 'Pay%')";
const LP_FAILED_SQL = "(payment_status LIKE 'Expir%' OR payment_status LIKE 'Annul%' OR payment_status LIKE 'Cancel%' OR payment_status LIKE 'Fail%' OR payment_status LIKE '%chou%' OR payment_status LIKE 'Refus%')";

/** Règle d'attribution d'une vente à un live (affichée telle quelle dans le bilan). */
const LP_ATTRIBUTION_RULE = "Une commande est attribuée au live quand le client a ajouté le produit au panier depuis le live pendant sa diffusion et l'a commandé avant la fin du live ; son prix est alors celui du live, vérifié par le serveur.";

function lp_ensure_schema(PDO $pdo): void {
    static $done = false;
    if ($done) return;
    $done = true;
    try {
        $addColumn = static function (string $table, string $column, string $definition) use ($pdo): void {
            if (!lc_table_exists($pdo, $table) || lc_column_exists($pdo, $table, $column)) return;
            try { $pdo->exec("ALTER TABLE `$table` ADD COLUMN `$column` $definition"); require_once __DIR__ . '/_schema_cache.php'; nouru_schema_forget($pdo); } catch (Throwable $e) { error_log("lp_ensure_schema $table.$column: " . $e->getMessage()); }
        };
        $addColumn('nouru_live_events', 'last_vendor_ping', 'DATETIME NULL');
        $addColumn('nouru_live_events', 'peak_viewers', 'INT NOT NULL DEFAULT 0');
        $addColumn('nouru_live_events', 'pinned_comment_id', 'BIGINT NULL');
        $addColumn('nouru_live_events', 'end_reason', 'VARCHAR(32) NULL');
        // Programme ambassadeur (désactivé par défaut, réglé par le vendeur) : réduction de l'acheteur, commission du partageur.
        $addColumn('nouru_live_events', 'ambassador_enabled', 'TINYINT(1) NOT NULL DEFAULT 0');
        $addColumn('nouru_live_events', 'ambassador_discount', 'DECIMAL(5,2) NOT NULL DEFAULT 5.00');
        $addColumn('nouru_live_events', 'ambassador_commission', 'DECIMAL(5,2) NOT NULL DEFAULT 5.00');
        $addColumn('tbl_order', 'live_id', 'INT NULL');

        $pdo->exec("CREATE TABLE IF NOT EXISTS nouru_live_moderators (
            id BIGINT NOT NULL AUTO_INCREMENT PRIMARY KEY,
            live_id INT NOT NULL,
            user_id INT NOT NULL,
            created_by INT NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uniq_live_moderator (live_id, user_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $pdo->exec("CREATE TABLE IF NOT EXISTS nouru_live_comment_reports (
            id BIGINT NOT NULL AUTO_INCREMENT PRIMARY KEY,
            live_id INT NOT NULL,
            comment_id BIGINT NOT NULL,
            reporter_user_id INT NOT NULL,
            reason VARCHAR(120) NOT NULL DEFAULT 'abus',
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uniq_comment_report (comment_id, reporter_user_id),
            KEY idx_report_live (live_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        // Index pour les bilans (peu coûteux, ignoré s'il existe déjà).
        foreach ([['tbl_order', 'idx_order_live', 'live_id'], ['tbl_payment_boutique', 'idx_pb_live', 'live_id']] as [$table, $index, $col]) {
            if (!lc_table_exists($pdo, $table) || !lc_column_exists($pdo, $table, $col)) continue;
            try {
                $has = $pdo->prepare("SHOW INDEX FROM `$table` WHERE Key_name = ?");
                $has->execute([$index]);
                if (!$has->fetchColumn()) $pdo->exec("ALTER TABLE `$table` ADD INDEX `$index` (`$col`)");
            } catch (Throwable $e) { /* index facultatif */ }
        }
    } catch (Throwable $e) {
        error_log('lp_ensure_schema: ' . $e->getMessage());
    }
}

function lp_is_moderator(PDO $pdo, int $liveId, int $userId): bool {
    if ($userId <= 0) return false;
    try {
        $st = $pdo->prepare('SELECT 1 FROM nouru_live_moderators WHERE live_id = ? AND user_id = ? LIMIT 1');
        $st->execute([$liveId, $userId]);
        return (bool)$st->fetchColumn();
    } catch (Throwable $e) {
        return false;
    }
}

/** Charge le live et renvoie [ligne, rôle] où rôle ∈ owner | moderator ; refuse tout autre utilisateur. */
function lp_require_moderation_role(PDO $pdo, int $liveId, int $userId, bool $ownerOnly = false): array {
    $st = $pdo->prepare('SELECT * FROM nouru_live_events WHERE id = ? LIMIT 1');
    $st->execute([$liveId]);
    $live = $st->fetch(PDO::FETCH_ASSOC);
    if (!$live) lc_json(['success' => false, 'error' => 'live_not_found'], 404);
    if ((int)$live['owner_customer_id'] === $userId) return [$live, 'owner'];
    if (!$ownerOnly && lp_is_moderator($pdo, $liveId, $userId)) return [$live, 'moderator'];
    if (!$ownerOnly && function_exists('lc_is_animator') && lc_is_animator($pdo, $liveId, $userId)) return [$live, 'animator'];
    lc_json(['success' => false, 'error' => $ownerOnly ? 'live_not_owned' : 'not_moderator'], 403);
}

/** Limite simple par session : au plus $max appels par fenêtre de $seconds. */
function lp_rate_limited(string $key, int $max, int $seconds): bool {
    $now = time();
    $bucket = $_SESSION['lp_rate'][$key] ?? [];
    $bucket = array_values(array_filter($bucket, static fn($t) => $t > $now - $seconds));
    if (count($bucket) >= $max) {
        $_SESSION['lp_rate'][$key] = $bucket;
        return true;
    }
    $bucket[] = $now;
    $_SESSION['lp_rate'][$key] = $bucket;
    return false;
}

/** Termine un live proprement : statut, spectateurs sortis, invités retirés, salle LiveKit fermée. */
function lp_end_live(PDO $pdo, array $live, string $reason = 'vendor'): void {
    $liveId = (int)$live['id'];
    $pdo->prepare("UPDATE nouru_live_events SET status='ended', ended_at=COALESCE(ended_at, NOW()), end_reason=? WHERE id=? AND status <> 'ended'")->execute([$reason, $liveId]);
    $pdo->prepare('UPDATE nouru_live_viewers SET left_at = COALESCE(left_at, NOW()) WHERE live_id = ?')->execute([$liveId]);
    $pdo->prepare("UPDATE nouru_live_interventions SET status='removed', updated_at=NOW() WHERE live_id = ? AND status IN ('pending','waiting','accepted')")->execute([$liveId]);
    $room = trim((string)($live['stream_room'] ?? '')) ?: ('nouru-live-' . $liveId);
    // Ferme la salle : tous les participants sont déconnectés, plus aucune ressource ne reste ouverte.
    lkadm_call('RoomService', 'DeleteRoom', ['room' => $room], $room);
}

/**
 * Lives dont le vendeur n'a plus donné signe de vie (réseau perdu, application fermée) : fermés automatiquement.
 * Seuls les lives qui ont déjà envoyé au moins un signal sont concernés.
 */
function lp_close_stale_lives(PDO $pdo, int $maxSilenceSeconds = 240): int {
    if (!lc_column_exists($pdo, 'nouru_live_events', 'last_vendor_ping')) return 0;
    $st = $pdo->prepare("SELECT * FROM nouru_live_events WHERE status = 'live' AND last_vendor_ping IS NOT NULL AND last_vendor_ping < (NOW() - INTERVAL ? SECOND) LIMIT 20");
    $st->execute([$maxSilenceSeconds]);
    $closed = 0;
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) ?: [] as $live) {
        lp_end_live($pdo, $live, 'vendor_lost');
        $closed++;
    }
    return $closed;
}

function lp_note_peak(PDO $pdo, int $liveId, int $current): void {
    if ($current <= 0 || !lc_column_exists($pdo, 'nouru_live_events', 'peak_viewers')) return;
    try {
        $pdo->prepare('UPDATE nouru_live_events SET peak_viewers = ? WHERE id = ? AND peak_viewers < ?')->execute([$current, $liveId, $current]);
    } catch (Throwable $e) { /* indicateur facultatif */ }
}

/** Commandes réellement liées au live : créées / payées (confirmées) / en attente / échouées, par devise. */
function lp_order_totals(PDO $pdo, int $liveId): array {
    $empty = ['created' => 0, 'paid' => 0, 'pending' => 0, 'failed' => 0, 'revenue_confirmed' => []];
    if (!lc_table_exists($pdo, 'tbl_payment_boutique') || !lc_column_exists($pdo, 'tbl_payment_boutique', 'live_id')) return $empty;
    try {
        $st = $pdo->prepare('SELECT currency, payment_status, COUNT(DISTINCT payment_id) AS n, COALESCE(SUM(paid_amount),0) AS amount FROM tbl_payment_boutique WHERE live_id = ? GROUP BY currency, payment_status');
        $st->execute([$liveId]);
        $out = $empty;
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) ?: [] as $row) {
            $status = (string)$row['payment_status'];
            $n = (int)$row['n'];
            $out['created'] += $n;
            if ($status === 'Completed' || $status === 'Paye' || $status === 'Terminer' || strncmp($status, 'Pay', 3) === 0) {
                $out['paid'] += $n;
                $cur = strtoupper((string)($row['currency'] ?: 'CDF'));
                $out['revenue_confirmed'][$cur] = round(($out['revenue_confirmed'][$cur] ?? 0) + (float)$row['amount'], 2);
            } elseif (preg_match('/^(Expir|Annul|Cancel|Fail|Refus)|chou/i', $status)) {
                $out['failed'] += $n;
            } else {
                $out['pending'] += $n;
            }
        }
        return $out;
    } catch (Throwable $e) {
        return $empty;
    }
}

/** Bilan complet du live — uniquement des données réellement enregistrées. */
function lp_report(PDO $pdo, array $live): array {
    $liveId = (int)$live['id'];
    $start = !empty($live['started_at']) ? strtotime((string)$live['started_at']) : null;
    $end = !empty($live['ended_at']) ? strtotime((string)$live['ended_at']) : time();
    $duration = $start ? max(0, $end - $start) : 0;

    $unique = $pdo->prepare('SELECT COUNT(DISTINCT session_key) FROM nouru_live_viewers WHERE live_id = ?');
    $unique->execute([$liveId]);
    $uniqueViewers = (int)$unique->fetchColumn();
    $current = $pdo->prepare("SELECT COUNT(*) FROM nouru_live_viewers WHERE live_id = ? AND left_at IS NULL AND last_seen >= (NOW() - INTERVAL 45 SECOND)");
    $current->execute([$liveId]);
    $peak = max((int)($live['peak_viewers'] ?? 0), (int)$current->fetchColumn());

    $counts = ['share' => 0, 'cart_add' => 0, 'product_click' => 0, 'coupon_used' => 0, 'follow' => 0];
    $act = $pdo->prepare('SELECT event_type, COUNT(*) AS n FROM nouru_live_activity WHERE live_id = ? GROUP BY event_type');
    $act->execute([$liveId]);
    foreach ($act->fetchAll(PDO::FETCH_ASSOC) ?: [] as $row) {
        if (array_key_exists($row['event_type'], $counts)) $counts[$row['event_type']] = (int)$row['n'];
    }
    $likes = $pdo->prepare('SELECT COUNT(*) FROM nouru_live_reactions WHERE live_id = ?');
    $likes->execute([$liveId]);
    $comments = $pdo->prepare("SELECT COUNT(*) FROM nouru_live_comments WHERE live_id = ? AND status = 'visible' AND message NOT IN ('a rejoint le live')");
    $comments->execute([$liveId]);

    // Produits présentés : clics, ajouts au panier, commandes attribuées au live.
    $products = [];
    $ps = $pdo->prepare('SELECT lp.product_id, p.p_name, p.p_featured_photo FROM nouru_live_products lp LEFT JOIN tbl_product p ON p.p_id = lp.product_id WHERE lp.live_id = ? ORDER BY lp.sort_order, lp.id');
    $ps->execute([$liveId]);
    $perProduct = $pdo->prepare('SELECT product_id, event_type, COUNT(*) AS n FROM nouru_live_activity WHERE live_id = ? AND product_id IS NOT NULL GROUP BY product_id, event_type');
    $perProduct->execute([$liveId]);
    $activityByProduct = [];
    foreach ($perProduct->fetchAll(PDO::FETCH_ASSOC) ?: [] as $row) $activityByProduct[(int)$row['product_id']][$row['event_type']] = (int)$row['n'];
    $ordersByProduct = [];
    if (lc_column_exists($pdo, 'tbl_order', 'live_id')) {
        $os = $pdo->prepare('SELECT product_id, COUNT(DISTINCT payment_id) AS orders, COALESCE(SUM(quantity),0) AS units FROM tbl_order WHERE live_id = ? GROUP BY product_id');
        $os->execute([$liveId]);
        foreach ($os->fetchAll(PDO::FETCH_ASSOC) ?: [] as $row) $ordersByProduct[(int)$row['product_id']] = ['orders' => (int)$row['orders'], 'units' => (int)$row['units']];
    }
    foreach ($ps->fetchAll(PDO::FETCH_ASSOC) ?: [] as $row) {
        $pid = (int)$row['product_id'];
        $products[] = [
            'product_id' => $pid,
            'name' => (string)($row['p_name'] ?? ''),
            'clicks' => (int)($activityByProduct[$pid]['product_click'] ?? 0),
            'cart_adds' => (int)($activityByProduct[$pid]['cart_add'] ?? 0),
            'orders' => (int)($ordersByProduct[$pid]['orders'] ?? 0),
            'units' => (int)($ordersByProduct[$pid]['units'] ?? 0),
        ];
    }
    usort($products, static fn($a, $b) => [$b['orders'], $b['cart_adds'], $b['clicks']] <=> [$a['orders'], $a['cart_adds'], $a['clicks']]);

    $orders = lp_order_totals($pdo, $liveId);
    $moderators = 0;
    try {
        $m = $pdo->prepare('SELECT COUNT(*) FROM nouru_live_moderators WHERE live_id = ?');
        $m->execute([$liveId]);
        $moderators = (int)$m->fetchColumn();
    } catch (Throwable $e) { /* table absente */ }
    $reports = 0;
    try {
        $r = $pdo->prepare('SELECT COUNT(*) FROM nouru_live_comment_reports WHERE live_id = ?');
        $r->execute([$liveId]);
        $reports = (int)$r->fetchColumn();
    } catch (Throwable $e) { /* table absente */ }

    return [
        'live_id' => $liveId,
        'title' => (string)$live['title'],
        'status' => (string)$live['status'],
        'end_reason' => (string)($live['end_reason'] ?? ''),
        'started_at' => $live['started_at'],
        'ended_at' => $live['ended_at'],
        'duration_seconds' => $duration,
        'unique_viewers' => $uniqueViewers,
        'peak_viewers' => $peak,
        'likes' => (int)$likes->fetchColumn(),
        'comments' => (int)$comments->fetchColumn(),
        'shares' => $counts['share'],
        'follows' => $counts['follow'],
        'product_clicks' => $counts['product_click'],
        'cart_adds' => $counts['cart_add'],
        'orders_created' => $orders['created'],
        'orders_paid' => $orders['paid'],
        'orders_pending' => $orders['pending'],
        'orders_failed' => $orders['failed'],
        'revenue_confirmed' => $orders['revenue_confirmed'],
        'moderators' => $moderators,
        'abuse_reports' => $reports,
        'products' => $products,
        'attribution_rule' => LP_ATTRIBUTION_RULE,
    ];
}
