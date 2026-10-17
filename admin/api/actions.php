<?php
require_once dirname(__DIR__) . '/includes/config.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/schema.php';
header('Content-Type: application/json; charset=utf-8');

if (!admin_is_logged()) { http_response_code(401); echo json_encode(['ok'=>false,'error'=>'unauthorized']); exit; }
if (!csrf_check($_POST['csrf_token'] ?? null)) { http_response_code(403); echo json_encode(['ok'=>false,'error'=>'csrf']); exit; }

$action = (string)($_POST['action'] ?? '');
$entity = (string)($_POST['entity'] ?? '');
$id = (string)($_POST['id'] ?? '');
if ($action === '' || $entity === '' || $id === '') { echo json_encode(['ok'=>false,'error'=>'missing_params']); exit; }

$S = nouru_schema($pdo);

/**
 * Mapping entity -> table + colonne statut
 */
$map = [
    'boutique' => ['table' => $S['boutiques'], 'status_values' => ['activate'=>1,'suspend'=>0,'approve'=>1,'reject'=>0]],
    'user'     => ['table' => $S['users'],     'status_values' => ['activate'=>'active','suspend'=>'suspended','ban'=>'banned']],
    'order'    => ['table' => $S['orders'],    'status_values' => ['verify'=>'verified','validate'=>'validated','confirm'=>'confirmed','cancel'=>'cancelled','process'=>'processing','ship'=>'shipped','deliver'=>'delivered']],
    'product'  => ['table' => $S['products'],  'status_values' => ['activate'=>1,'suspend'=>0,'feature'=>1,'unfeature'=>0]],
    'payment'  => ['table' => $S['payments'],  'status_values' => ['approve'=>'paid','reject'=>'failed','refund'=>'refunded']],
    'review'   => ['table' => $S['reviews'],   'status_values' => ['approve'=>'approved','reject'=>'rejected']],
    'coupon'   => ['table' => $S['coupons'],   'status_values' => ['activate'=>1,'suspend'=>0]], // tbl_coupons.status = 1 ou 0
    'live'     => ['table' => $S['lives'],     'status_values' => ['end'=>'ended','block'=>'blocked']],
    'message'  => ['table' => $S['messages'],  'status_values' => ['read'=>1,'delete'=>'deleted']],
];

if (!isset($map[$entity])) { echo json_encode(['ok'=>false,'error'=>'invalid_entity']); exit; }
$cfg = $map[$entity];
if (!$cfg['table']) { echo json_encode(['ok'=>false,'error'=>'table_not_found','details'=>"La table pour '$entity' n'existe pas dans la base"]); exit; }

$cols = nouru_columns($pdo, $cfg['table']);
if (!$cols['id']) { echo json_encode(['ok'=>false,'error'=>'no_id_column']); exit; }
$idCol = $cols['id'];

// Suppression spéciale
if ($action === 'delete') {
    if (!admin_role_at_least('admin')) { echo json_encode(['ok'=>false,'error'=>'forbidden']); exit; }
    try {
        $pdo->prepare("DELETE FROM `{$cfg['table']}` WHERE `$idCol` = ?")->execute([$id]);
        admin_log($pdo, 'delete', $entity, $id);
        echo json_encode(['ok'=>true,'message'=>"Supprimé avec succès"]);
    } catch (Throwable $e) {
        echo json_encode(['ok'=>false,'error'=>'db_error','details'=>$e->getMessage()]);
    }
    exit;
}

// Changement de statut
if (!isset($cfg['status_values'][$action])) { echo json_encode(['ok'=>false,'error'=>'invalid_action']); exit; }
if (!$cols['status']) { echo json_encode(['ok'=>false,'error'=>'no_status_column','details'=>"La table {$cfg['table']} n'a pas de colonne 'status'"]); exit; }

$newStatus = $cfg['status_values'][$action];
$statusCol = $cols['status'];
if ($entity === 'order') {
    if (in_array($action, ['ship', 'deliver'], true) && column_exists($pdo, $cfg['table'], 'shipping_status')) {
        $statusCol = 'shipping_status';
        $newStatus = $action === 'ship' ? 'Expédiée' : 'Livrée';
    } elseif (column_exists($pdo, $cfg['table'], 'payment_status')) {
        $statusCol = 'payment_status';
        $newStatus = [
            'verify' => 'En attente',
            'validate' => 'Payé',
            'confirm' => 'Payé',
            'cancel' => 'Annulée',
            'process' => 'En préparation',
        ][$action] ?? $newStatus;
    }
}
if ($entity === 'message' && column_exists($pdo, $cfg['table'], 'vus')) {
    $statusCol = 'vus';
}
if ($entity === 'product' && $action === 'feature' && column_exists($pdo, $cfg['table'], 'p_is_featured')) {
    $statusCol = 'p_is_featured';
}
if ($entity === 'product' && in_array($action, ['activate', 'suspend', 'unfeature'], true) && column_exists($pdo, $cfg['table'], 'p_is_active')) {
    $statusCol = 'p_is_active';
}
if ($entity === 'user' && column_exists($pdo, $cfg['table'], 'account_status')) {
    $statusCol = 'account_status';
    $newStatus = ['activate'=>'active','suspend'=>'suspended','ban'=>'banned'][$action];
}
if (!$statusCol) { echo json_encode(['ok'=>false,'error'=>'no_status_column']); exit; }

// Boutiques : la mise en ligne suit les normes de l'app (logo, description, contact, 5 produits, livraison, pièce d'identité).
if ($entity === 'boutique' && in_array($action, ['approve', 'activate', 'reject', 'suspend'], true)) {
    require_once dirname(__DIR__, 2) . '/api_php/_shop_readiness.php';
    if (in_array($action, ['approve', 'activate'], true)) {
        $ready = nouru_shop_readiness($pdo, (int)$id);
        if (empty($ready['ready'])) {
            $missing = array_values(array_map(static fn($c) => $c['title'], array_filter($ready['checks'] ?? [], static fn($c) => !$c['ok'])));
            echo json_encode(['ok' => false, 'error' => 'Normes non remplies : ' . implode(', ', $missing)], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $pdo->prepare("INSERT INTO nouru_shop_verifications (boutique_id, status, reviewed_at) VALUES (?, 'approved', NOW()) ON DUPLICATE KEY UPDATE status = 'approved', reviewed_at = NOW(), reject_reason = NULL")->execute([(int)$id]);
    } elseif ($action === 'reject') {
        $reason = mb_substr(trim((string)($_POST['reason'] ?? '')), 0, 500) ?: 'Demande à compléter : vérifiez les normes de mise en ligne.';
        nouru_shop_verification_table($pdo);
        $pdo->prepare("INSERT INTO nouru_shop_verifications (boutique_id, status, reviewed_at, reject_reason) VALUES (?, 'rejected', NOW(), ?) ON DUPLICATE KEY UPDATE status = 'rejected', reviewed_at = NOW(), reject_reason = VALUES(reject_reason)")->execute([(int)$id, $reason]);
    }
}
try {
    $st = $pdo->prepare("UPDATE `{$cfg['table']}` SET `{$statusCol}` = ? WHERE `$idCol` = ?");
    $st->execute([$newStatus, $id]);
    admin_log($pdo, $action, $entity, $id, "{$statusCol}={$newStatus}");

    // Effets secondaires temps réel : créer une notification pour l'utilisateur concerné
    if ($S['notifications'] && in_array($entity, ['boutique','order','payment'], true)) {
        try {
            $ncols = nouru_columns($pdo, $S['notifications']);
            if ($ncols['user_fk']) {
                // Chercher le propriétaire
                $userFk = $cols['user_fk'] ?: 'customer_id';
                $own = scalar_safe($pdo, "SELECT `$userFk` FROM `{$cfg['table']}` WHERE `$idCol` = ?", [$id]);
                if ($own > 0) {
                    $notification = ucfirst($entity) . " : $newStatus";
                    $insertCols = [];
                    $insertVals = [];
                    $params = [];
                    foreach ([
                        [$ncols['user_fk'], $own],
                        ['id_boutique', 0],
                        ['id_product', null],
                        ['notification', $notification],
                        ['message', $notification],
                        ['vues', 0],
                        ['created_at', 'NOW()'],
                        ['date_du_suiveur', 'NOW()'],
                    ] as [$column, $value]) {
                        if (!$column || !column_exists($pdo, $S['notifications'], $column)) continue;
                        $insertCols[] = "`$column`";
                        if ($value === 'NOW()') {
                            $insertVals[] = 'NOW()';
                        } else {
                            $insertVals[] = '?';
                            $params[] = $value;
                        }
                    }
                    if ($insertCols) {
                        $pdo->prepare("INSERT INTO `{$S['notifications']}` (" . implode(',', $insertCols) . ') VALUES (' . implode(',', $insertVals) . ')')
                            ->execute($params);
                    }
                }
            }
        } catch (Throwable $e) { /* silent */ }
    }

    echo json_encode(['ok'=>true,'message'=>"Statut mis à jour : $newStatus",'new_status'=>$newStatus]);
} catch (Throwable $e) {
    echo json_encode(['ok'=>false,'error'=>'db_error','details'=>$e->getMessage()]);
}
