<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/_security_bootstrap.php';
nouru_bootstrap_api('ajax_live_admin');
header('Access-Control-Allow-Headers: Content-Type, X-Session-Id');
header('Access-Control-Allow-Methods: POST, OPTIONS');

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

$headers = function_exists('getallheaders') ? getallheaders() : [];
$sid = $headers['X-Session-Id'] ?? $headers['x-session-id'] ?? null;
if (is_string($sid)) {
    $sid = trim($sid);
    if ($sid !== '' && preg_match('/^[a-zA-Z0-9,-]{16,128}$/', $sid)) {
        session_id($sid);
    }
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once dirname(__FILE__, 4) . '/style/admin/inc/config.php';

$input = json_decode(file_get_contents('php://input'), true) ?: [];
$action = trim((string)($input['action'] ?? 'list'));

$custId = (int)($_SESSION['customer']['cust_id'] ?? 0);
if ($custId <= 0) {
    echo json_encode(['success' => false, 'error' => 'Utilisateur non connecte']);
    exit;
}

function resolveSeller(PDO $pdo, int $custId, int $requestedSellerId = 0): ?array {
    if ($requestedSellerId > 0) {
        $stmt = $pdo->prepare('SELECT id, nom_boutique FROM tbl_boutiques WHERE id = ? AND id_proprietaire = ? LIMIT 1');
        $stmt->execute([$requestedSellerId, $custId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            return ['id' => (int)$row['id'], 'name' => (string)($row['nom_boutique'] ?? '')];
        }
    }

    $stmt = $pdo->prepare('SELECT id, nom_boutique FROM tbl_boutiques WHERE id_proprietaire = ? ORDER BY id DESC LIMIT 1');
    $stmt->execute([$custId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        return null;
    }

    return ['id' => (int)$row['id'], 'name' => (string)($row['nom_boutique'] ?? '')];
}

function listLives(PDO $pdo, int $sellerId): array {
    $stmt = $pdo->prepare(
        "SELECT l.live_id, l.title, l.status,
                COALESCE(DATE_FORMAT(l.started_at, '%Y-%m-%d %H:%i:%s'), '-') AS started_at,
                COALESCE(DATE_FORMAT(l.ended_at, '%Y-%m-%d %H:%i:%s'), '-') AS ended_at,
                COUNT(lp.id) AS products_count
         FROM tbl_lives l
         LEFT JOIN tbl_live_products lp ON lp.live_id = l.live_id
         WHERE l.seller_id = ?
         GROUP BY l.live_id
         ORDER BY FIELD(l.status, 'live', 'scheduled', 'ended'), l.live_id DESC"
    );
    $stmt->execute([$sellerId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
}

function tableExists(PDO $pdo, string $table): bool {
    static $cache = [];
    if (isset($cache[$table])) {
        return $cache[$table];
    }

    $stmt = $pdo->prepare('SHOW TABLES LIKE ?');
    $stmt->execute([$table]);
    $exists = (bool)$stmt->fetchColumn();
    $cache[$table] = $exists;
    return $exists;
}

function toFloat($value): float {
    if ($value === null || $value === '') {
        return 0.0;
    }
    if (is_string($value)) {
        $value = str_replace(',', '.', trim($value));
    }
    return (float)$value;
}

function toInt($value): int {
    if ($value === null || $value === '') {
        return 0;
    }
    return (int)$value;
}

try {
    $requestedSellerId = (int)($input['seller_id'] ?? 0);
    $seller = resolveSeller($pdo, $custId, $requestedSellerId);

    if (!$seller) {
        echo json_encode(['success' => false, 'error' => 'Aucune boutique associee a ce compte']);
        exit;
    }

    $sellerId = (int)$seller['id'];
    $boutiqueName = (string)$seller['name'];

    if ($action === 'list') {
        $lives = listLives($pdo, $sellerId);
        foreach ($lives as &$l) {
            $liveId = (int)$l['live_id'];
            $l['manage_url'] = '/boutique/admin_fin/manage_live.php?live_id=' . $liveId . '&seller_id=' . $sellerId;
            $l['replay_url'] = '/live/index.php?live_id=' . $liveId . '&seller_id=' . $sellerId;
        }

        echo json_encode([
            'success' => true,
            'seller_id' => $sellerId,
            'boutique' => $boutiqueName,
            'lives' => $lives,
        ]);
        exit;
    }

    if ($action === 'create') {
        $title = trim((string)($input['title'] ?? ''));
        if ($title === '') {
            echo json_encode(['success' => false, 'error' => 'Le titre est requis']);
            exit;
        }

        $stmt = $pdo->prepare("INSERT INTO tbl_lives (seller_id, title, status, created_at) VALUES (?, ?, 'scheduled', NOW())");
        $stmt->execute([$sellerId, $title]);

        echo json_encode([
            'success' => true,
            'live_id' => (int)$pdo->lastInsertId(),
            'message' => 'Live cree',
        ]);
        exit;
    }

    $liveId = (int)($input['live_id'] ?? 0);

    if ($action === 'products_catalog') {
        if ($liveId <= 0) {
            echo json_encode(['success' => false, 'error' => 'Live invalide']);
            exit;
        }

        $stmt = $pdo->prepare(
            "SELECT p.p_id, p.p_name, p.p_current_price, p.p_qty, p.p_featured_photo,
                    lp.id AS live_product_id, lp.price_live, lp.stock_live
             FROM tbl_product p
             LEFT JOIN tbl_live_products lp ON lp.live_id = ? AND lp.product_id = p.p_id
             WHERE p.nom_boutique = ?
             ORDER BY p.p_name ASC"
        );
        $stmt->execute([$liveId, $boutiqueName]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $products = [];
        foreach ($rows as $r) {
            $products[] = [
                'product_id' => (int)$r['p_id'],
                'name' => (string)($r['p_name'] ?? ''),
                'current_price' => toFloat($r['p_current_price'] ?? 0),
                'current_stock' => toInt($r['p_qty'] ?? 0),
                'image' => (string)($r['p_featured_photo'] ?? ''),
                'already_added' => !empty($r['live_product_id']),
                'live_product_id' => !empty($r['live_product_id']) ? (int)$r['live_product_id'] : null,
                'live_price' => $r['price_live'] !== null ? toFloat($r['price_live']) : null,
                'live_stock' => $r['stock_live'] !== null ? toInt($r['stock_live']) : null,
            ];
        }

        echo json_encode(['success' => true, 'products' => $products]);
        exit;
    }

    if ($action === 'add_products') {
        if ($liveId <= 0) {
            echo json_encode(['success' => false, 'error' => 'Live invalide']);
            exit;
        }

        $items = isset($input['items']) && is_array($input['items']) ? $input['items'] : [];
        if (empty($items)) {
            echo json_encode(['success' => false, 'error' => 'Aucun produit selectionne']);
            exit;
        }

        $check = $pdo->prepare('SELECT id FROM tbl_live_products WHERE live_id = ? AND product_id = ? LIMIT 1');
        $insert = $pdo->prepare('INSERT INTO tbl_live_products (live_id, product_id, price_live, stock_live, is_pinned) VALUES (?, ?, ?, ?, 0)');
        $update = $pdo->prepare('UPDATE tbl_live_products SET price_live = ?, stock_live = ? WHERE id = ? LIMIT 1');

        $added = 0;
        $updated = 0;

        $pdo->beginTransaction();
        foreach ($items as $it) {
            $pid = toInt($it['product_id'] ?? 0);
            if ($pid <= 0) {
                continue;
            }
            $price = toFloat($it['price_live'] ?? 0);
            $stock = toInt($it['stock_live'] ?? 0);

            $check->execute([$liveId, $pid]);
            $existingId = $check->fetchColumn();

            if ($existingId) {
                $update->execute([$price, $stock, (int)$existingId]);
                $updated++;
            } else {
                $insert->execute([$liveId, $pid, $price, $stock]);
                $added++;
            }
        }
        $pdo->commit();

        echo json_encode([
            'success' => true,
            'message' => 'Produits mis a jour',
            'added' => $added,
            'updated' => $updated,
        ]);
        exit;
    }

    if ($action === 'details') {
        if ($liveId <= 0) {
            echo json_encode(['success' => false, 'error' => 'Live invalide']);
            exit;
        }

        $views = 0;
        $likes = 0;
        $productClicks = 0;
        $sales = 0;

        if (tableExists($pdo, 'tbl_live_viewers')) {
            $s = $pdo->prepare('SELECT COUNT(*) AS c FROM tbl_live_viewers WHERE live_id = ?');
            $s->execute([$liveId]);
            $views = (int)($s->fetch(PDO::FETCH_ASSOC)['c'] ?? 0);
        }

        if (tableExists($pdo, 'tbl_live_likes')) {
            $s = $pdo->prepare('SELECT COUNT(*) AS c FROM tbl_live_likes WHERE live_id = ?');
            $s->execute([$liveId]);
            $likes = (int)($s->fetch(PDO::FETCH_ASSOC)['c'] ?? 0);
        }

        if (tableExists($pdo, 'tbl_live_events')) {
            $s1 = $pdo->prepare(
                "SELECT COUNT(*) AS c FROM tbl_live_events
                 WHERE live_id = ?
                   AND (
                     LOWER(TRIM(event_action)) IN ('click_product','product_click','view_product')
                     OR LOWER(payload) LIKE '%click%'
                     OR LOWER(payload) LIKE '%product%'
                   )"
            );
            $s1->execute([$liveId]);
            $productClicks = (int)($s1->fetch(PDO::FETCH_ASSOC)['c'] ?? 0);

            $s2 = $pdo->prepare(
                "SELECT COUNT(*) AS c FROM tbl_live_events
                 WHERE live_id = ?
                   AND (
                     LOWER(TRIM(event_action)) IN ('quick_purchase','purchase','buy_now','order_placed')
                     OR LOWER(payload) LIKE '%purchase%'
                     OR LOWER(payload) LIKE '%commande%'
                     OR LOWER(payload) LIKE '%achat%'
                   )"
            );
            $s2->execute([$liveId]);
            $sales = (int)($s2->fetch(PDO::FETCH_ASSOC)['c'] ?? 0);
        }

        echo json_encode([
            'success' => true,
            'analytics' => [
                'views' => $views,
                'likes' => $likes,
                'product_clicks' => $productClicks,
                'sales' => $sales,
            ],
        ]);
        exit;
    }

    if ($liveId <= 0) {
        echo json_encode(['success' => false, 'error' => 'Live invalide']);
        exit;
    }

    if ($action === 'update') {
        $title = trim((string)($input['title'] ?? ''));
        if ($title === '') {
            echo json_encode(['success' => false, 'error' => 'Le titre ne peut pas etre vide']);
            exit;
        }

        $stmt = $pdo->prepare('UPDATE tbl_lives SET title = ? WHERE live_id = ? AND seller_id = ? LIMIT 1');
        $stmt->execute([$title, $liveId, $sellerId]);

        echo json_encode(['success' => true, 'message' => 'Live mis a jour']);
        exit;
    }

    if ($action === 'start') {
        $stmtEnd = $pdo->prepare("UPDATE tbl_lives SET status = 'ended', ended_at = NOW() WHERE seller_id = ? AND status = 'live'");
        $stmtEnd->execute([$sellerId]);

        $stmtStart = $pdo->prepare("UPDATE tbl_lives SET status = 'live', started_at = NOW(), ended_at = NULL WHERE live_id = ? AND seller_id = ? LIMIT 1");
        $stmtStart->execute([$liveId, $sellerId]);

        echo json_encode(['success' => true, 'message' => 'Live demarre']);
        exit;
    }

    if ($action === 'end') {
        $stmt = $pdo->prepare("UPDATE tbl_lives SET status = 'ended', ended_at = NOW() WHERE live_id = ? AND seller_id = ? LIMIT 1");
        $stmt->execute([$liveId, $sellerId]);

        echo json_encode(['success' => true, 'message' => 'Live termine']);
        exit;
    }

    if ($action === 'delete') {
        $pdo->beginTransaction();

        $delVariants = $pdo->prepare('DELETE v FROM tbl_live_product_variants v JOIN tbl_live_products p ON v.live_product_id = p.id WHERE p.live_id = ?');
        $delVariants->execute([$liveId]);

        $delProducts = $pdo->prepare('DELETE FROM tbl_live_products WHERE live_id = ?');
        $delProducts->execute([$liveId]);

        $delLive = $pdo->prepare('DELETE FROM tbl_lives WHERE live_id = ? AND seller_id = ?');
        $delLive->execute([$liveId, $sellerId]);

        $pdo->commit();

        echo json_encode(['success' => true, 'message' => 'Live supprime']);
        exit;
    }

    echo json_encode(['success' => false, 'error' => 'Action non supportee']);
    exit;
} catch (Throwable $e) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('ajax_live_admin.php: ' . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'Erreur serveur']);
    exit;
}
