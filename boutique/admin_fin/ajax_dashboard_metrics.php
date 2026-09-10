<?php
header('Content-Type: application/json; charset=utf-8');
// Debug flag: set to true only in development. Default false to avoid leaking internals.
if (!defined('DEBUG')) define('DEBUG', false);
try {
    $dbhost = 'localhost';
    $dbname = 'kimrah';
    $dbuser = 'root';
    $dbpass = '';
    $pdo = new PDO("mysql:host={$dbhost};dbname={$dbname}", $dbuser, $dbpass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);

    session_start();
    $sessionUserId = $_SESSION['customer']['cust_id'] ?? null;
    $sessionIsAdmin = $_SESSION['customer']['is_admin'] ?? $_SESSION['is_admin'] ?? false;

    $b_id = isset($_GET['boutique_id']) ? (int)$_GET['boutique_id'] : null;
    $boutique_name = isset($_GET['boutique']) ? trim($_GET['boutique']) : null;
    // Accept legacy/fallback parameters: 'id' or 'proprietaire' as boutique id
    if (!$b_id) {
        if (isset($_GET['id']) && is_numeric($_GET['id'])) {
            $b_id = (int)$_GET['id'];
        } elseif (isset($_GET['proprietaire']) && is_numeric($_GET['proprietaire'])) {
            $b_id = (int)$_GET['proprietaire'];
        }
    }
    $start = isset($_GET['start']) ? $_GET['start'] : null; // yyyy-mm-dd
    $end = isset($_GET['end']) ? $_GET['end'] : null;     // yyyy-mm-dd
    $granularity = isset($_GET['granularity']) ? $_GET['granularity'] : 'day'; // day|week|month

    if (!$b_id && !$boutique_name) {
        echo json_encode(['success' => false, 'message' => 'boutique parameter missing']);
        exit;
    }

    // ownership check
    if (!$sessionIsAdmin) {
        // Quick URL owner param match
        $ownerParams = [
            $_REQUEST['proprietaire'] ?? null,
            $_REQUEST['owner'] ?? null,
            $_REQUEST['id'] ?? null
        ];
        foreach ($ownerParams as $op) { if ($op !== null && (int)$op === (int)$sessionUserId) { $ownerOk = true; break; } }
        if (empty($ownerOk)) {
            if ($b_id) {
                $stmtOwner = $pdo->prepare("SELECT * FROM tbl_boutiques WHERE id = ? LIMIT 1");
                $stmtOwner->execute([$b_id]);
            } else {
                $stmtOwner = $pdo->prepare("SELECT * FROM tbl_boutiques WHERE nom_boutique = ? LIMIT 1");
                $stmtOwner->execute([$boutique_name]);
            }
            $bout = $stmtOwner->fetch(PDO::FETCH_ASSOC);
            $ownerOk = false;
            if ($bout && $sessionUserId) {
                foreach ($bout as $col => $val) {
                    if ($val === null) continue;
                    if (is_numeric($val) && (int)$val === (int)$sessionUserId) { $ownerOk = true; break; }
                    if (is_string($val) && (string)$val === (string)$sessionUserId) { $ownerOk = true; break; }
                }
            }
            if (empty($ownerOk)) { echo json_encode(['success' => false, 'message' => 'Accès refusé']); exit; }
            if (!$b_id && isset($bout['id'])) $b_id = (int)$bout['id'];
        }
    }

    // validate dates
    $today = new DateTime();
    if ($end) {
        $endDate = DateTime::createFromFormat('Y-m-d', $end);
    } else {
        $endDate = clone $today;
    }
    if ($start) {
        $startDate = DateTime::createFromFormat('Y-m-d', $start);
    } else {
        $startDate = (clone $endDate)->modify('-29 days');
    }
    if (!$startDate || !$endDate) {
        echo json_encode(['success' => false, 'message' => 'Invalid date range']);
        exit;
    }

    // Prepare labels depending on granularity
    $labels = [];
    $period = new DatePeriod($startDate, new DateInterval('P1D'), (clone $endDate)->modify('+1 day'));
    foreach ($period as $dt) {
        if ($granularity === 'day') {
            $labels[] = $dt->format('Y-m-d');
        } elseif ($granularity === 'week') {
            $labels[] = $dt->format('o-\WW') . ' (' . $dt->format('Y-m-d') . ')';
        } else { // month
            $labels[] = $dt->format('Y-m');
        }
    }

    // Helper: detect which column to use for boutique identification in a given table
    function chooseBoutiqueColumn(PDO $pdo, $table) {
        $candidates = ['boutique_id', 'id_boutique', 'nom_boutique'];
        foreach ($candidates as $col) {
            try {
                $stmt = $pdo->prepare("SHOW COLUMNS FROM `" . str_replace('`','', $table) . "` LIKE ?");
                $stmt->execute([$col]);
                if ($stmt->fetch()) return $col;
            } catch (Exception $e) {
                // ignore and try next
            }
        }
        return null;
    }

    // Determine which boutique identifier column exists in each relevant table
    $col_payment = chooseBoutiqueColumn($pdo, 'tbl_payment_boutique');
    $col_coupon = chooseBoutiqueColumn($pdo, 'tbl_coupon_usage');
    $col_loyalty = chooseBoutiqueColumn($pdo, 'tbl_loyalty_transactions');
    $col_agg = chooseBoutiqueColumn($pdo, 'tbl_analytics_daily');

    // Sales aggregation per day
    $sales = [];
    $coupon_redemptions = [];
    $points_earned = [];
    $points_spent = [];

    // Initialize arrays keyed by date string (Y-m-d)
    $cursor = clone $startDate;
    while ($cursor <= $endDate) {
        $key = $cursor->format('Y-m-d');
        $sales[$key] = 0.0;
        $coupon_redemptions[$key] = 0;
        $points_earned[$key] = 0;
        $points_spent[$key] = 0;
        $cursor->modify('+1 day');
    }

    // If aggregated daily table exists/use it for non-payment metrics
    $use_aggregated = false;
    $aggregated_map = [];
    try {
        $check = $pdo->query("SHOW TABLES LIKE 'tbl_analytics_daily'")->fetchAll();
        if (!empty($check)) {
            $use_aggregated = true;
        }
    } catch (Exception $e) {
        $use_aggregated = false;
    }
    if ($use_aggregated && $col_agg) {
        // Build query depending on which column exists
        if ($col_agg === 'nom_boutique' && $boutique_name) {
            $stmtAgg = $pdo->prepare("SELECT day, metric, metric_value FROM tbl_analytics_daily WHERE nom_boutique = ? AND day BETWEEN ? AND ?");
            $stmtAgg->execute([$boutique_name, $startDate->format('Y-m-d'), $endDate->format('Y-m-d')]);
        } elseif ($col_agg && $b_id) {
            $stmtAgg = $pdo->prepare("SELECT day, metric, metric_value FROM tbl_analytics_daily WHERE $col_agg = ? AND day BETWEEN ? AND ?");
            $stmtAgg->execute([$b_id, $startDate->format('Y-m-d'), $endDate->format('Y-m-d')]);
        }
        if (isset($stmtAgg)) {
            while ($r = $stmtAgg->fetch(PDO::FETCH_ASSOC)) {
                $aggregated_map[$r['day']][$r['metric']] = (float)$r['metric_value'];
            }
        }
    }

    // Query payments
    // Payments query: adapt to available boutique identifier column
    // Force using the authoritative `date` timestamp column for aggregation.
    // Using `date` avoids problems when `payment_date` is inconsistent or stored as free-text.
    $dateExpr = "DATE(`date`)";
    if ($col_payment) {
        if ($b_id) {
            $sql = "SELECT {$dateExpr} as dt, IFNULL(SUM(paid_amount),0) as total_sales FROM tbl_payment_boutique WHERE $col_payment = ? AND {$dateExpr} BETWEEN ? AND ? GROUP BY {$dateExpr}";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$b_id, $startDate->format('Y-m-d'), $endDate->format('Y-m-d')]);
        } elseif ($col_payment === 'nom_boutique' && $boutique_name) {
            $sql = "SELECT {$dateExpr} as dt, IFNULL(SUM(paid_amount),0) as total_sales FROM tbl_payment_boutique WHERE nom_boutique = ? AND {$dateExpr} BETWEEN ? AND ? GROUP BY {$dateExpr}";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$boutique_name, $startDate->format('Y-m-d'), $endDate->format('Y-m-d')]);
        } else {
            // no usable column found - skip payments
            $stmt = null;
        }
    } else {
        // Table doesn't expose boutique id columns we recognise; try matching by boutique name if provided
        if ($boutique_name) {
            $sql = "SELECT {$dateExpr} as dt, IFNULL(SUM(paid_amount),0) as total_sales FROM tbl_payment_boutique WHERE nom_boutique = ? AND {$dateExpr} BETWEEN ? AND ? GROUP BY {$dateExpr}";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$boutique_name, $startDate->format('Y-m-d'), $endDate->format('Y-m-d')]);
        } else {
            $stmt = null;
        }
    }
    if ($stmt) {
        while ($r = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $k = $r['dt'];
            if (isset($sales[$k])) $sales[$k] = (float)$r['total_sales'];
        }
    }

    // If payments aggregation returned zero totals, try a stronger fallback using the
    // authoritative `date` timestamp column (some rows have reliable `date` values).
    // This helps when `payment_date` is inconsistent or when an aggregated table exists but is empty.
    if (array_sum($sales) == 0) {
        try {
            $stmt2 = null;
            if ($col_payment) {
                if ($b_id) {
                    $sql2 = "SELECT DATE(`date`) as dt, IFNULL(SUM(paid_amount),0) as total_sales FROM tbl_payment_boutique WHERE $col_payment = ? AND DATE(`date`) BETWEEN ? AND ? GROUP BY DATE(`date`)
                    ";
                    $stmt2 = $pdo->prepare($sql2);
                    $stmt2->execute([$b_id, $startDate->format('Y-m-d'), $endDate->format('Y-m-d')]);
                } elseif ($col_payment === 'nom_boutique' && $boutique_name) {
                    $sql2 = "SELECT DATE(`date`) as dt, IFNULL(SUM(paid_amount),0) as total_sales FROM tbl_payment_boutique WHERE nom_boutique = ? AND DATE(`date`) BETWEEN ? AND ? GROUP BY DATE(`date`)
                    ";
                    $stmt2 = $pdo->prepare($sql2);
                    $stmt2->execute([$boutique_name, $startDate->format('Y-m-d'), $endDate->format('Y-m-d')]);
                }
            } else {
                if ($boutique_name) {
                    $sql2 = "SELECT DATE(`date`) as dt, IFNULL(SUM(paid_amount),0) as total_sales FROM tbl_payment_boutique WHERE nom_boutique = ? AND DATE(`date`) BETWEEN ? AND ? GROUP BY DATE(`date`)";
                    $stmt2 = $pdo->prepare($sql2);
                    $stmt2->execute([$boutique_name, $startDate->format('Y-m-d'), $endDate->format('Y-m-d')]);
                }
            }
            if ($stmt2) {
                while ($r = $stmt2->fetch(PDO::FETCH_ASSOC)) {
                    $k = $r['dt'];
                    if (isset($sales[$k])) $sales[$k] = (float)$r['total_sales'];
                }
                // mark diagnostics that fallback was used
                $used_columns['date_fallback_used'] = true;
            }
        } catch (Exception $e) {
            // ignore fallback errors, keep earlier results
        }
    }

    // Query coupon usage counts per day
    if (!empty($aggregated_map)) {
        // Use aggregated values where present
        foreach ($coupon_redemptions as $dayKey => $_) {
            $coupon_redemptions[$dayKey] = isset($aggregated_map[$dayKey]['coupon_redemptions']) ? (int)$aggregated_map[$dayKey]['coupon_redemptions'] : 0;
            // optionally populate other series from aggregated table (product_views, unique_sessions)
        }
    } else {
        // Coupon usage: adapt to available columns. If coupon table lacks boutique column,
        // try joining via order_id -> tbl_payment_boutique.id and filter by payment.nom_boutique.
        if ($col_coupon) {
            if ($b_id && $col_coupon !== 'nom_boutique') {
                $stmt = $pdo->prepare("SELECT DATE(used_at) as dt, COUNT(*) as cnt FROM tbl_coupon_usage WHERE $col_coupon = ? AND DATE(used_at) BETWEEN ? AND ? GROUP BY DATE(used_at)");
                $stmt->execute([$b_id, $startDate->format('Y-m-d'), $endDate->format('Y-m-d')]);
            } elseif ($col_coupon === 'nom_boutique' && $boutique_name) {
                $stmt = $pdo->prepare("SELECT DATE(used_at) as dt, COUNT(*) as cnt FROM tbl_coupon_usage WHERE nom_boutique = ? AND DATE(used_at) BETWEEN ? AND ? GROUP BY DATE(used_at)");
                $stmt->execute([$boutique_name, $startDate->format('Y-m-d'), $endDate->format('Y-m-d')]);
            } else {
                $stmt = null;
            }
        } else {
            // Attempt join path: coupon_usage.order_id -> payment_boutique.id
            $stmt = null;
            $filterName = $boutique_name;
            if ($b_id && !$filterName) {
                try {
                    $stmtB = $pdo->prepare("SELECT nom_boutique FROM tbl_boutiques WHERE id = ? LIMIT 1");
                    $stmtB->execute([$b_id]);
                    $bRow = $stmtB->fetch(PDO::FETCH_ASSOC);
                    if ($bRow && !empty($bRow['nom_boutique'])) $filterName = $bRow['nom_boutique'];
                } catch (Exception $e) { /* ignore */ }
            }
            if ($filterName) {
                $sql = "SELECT DATE(c.used_at) as dt, COUNT(*) as cnt FROM tbl_coupon_usage c JOIN tbl_payment_boutique p ON c.order_id = p.id WHERE p.nom_boutique = ? AND DATE(c.used_at) BETWEEN ? AND ? GROUP BY DATE(c.used_at)";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$filterName, $startDate->format('Y-m-d'), $endDate->format('Y-m-d')]);
            }
        }
        if ($stmt) {
            while ($r = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $k = $r['dt'];
                if (isset($coupon_redemptions[$k])) $coupon_redemptions[$k] = (int)$r['cnt'];
            }
        }
    }

    // Query loyalty transactions
    if (!empty($aggregated_map)) {
        foreach ($points_earned as $dayKey => $_) {
            $points_earned[$dayKey] = isset($aggregated_map[$dayKey]['points_earned']) ? (int)$aggregated_map[$dayKey]['points_earned'] : 0;
            $points_spent[$dayKey] = isset($aggregated_map[$dayKey]['points_spent']) ? (int)$aggregated_map[$dayKey]['points_spent'] : 0;
        }
    } else {
        // Loyalty transactions: adapt to available columns
        if ($col_loyalty) {
            if ($b_id && $col_loyalty !== 'nom_boutique') {
                $stmt = $pdo->prepare("SELECT DATE(created_at) as dt, transaction_type, IFNULL(SUM(points),0) as pts FROM tbl_loyalty_transactions WHERE $col_loyalty = ? AND DATE(created_at) BETWEEN ? AND ? GROUP BY DATE(created_at), transaction_type");
                $stmt->execute([$b_id, $startDate->format('Y-m-d'), $endDate->format('Y-m-d')]);
            } elseif ($col_loyalty === 'nom_boutique' && $boutique_name) {
                $stmt = $pdo->prepare("SELECT DATE(created_at) as dt, transaction_type, IFNULL(SUM(points),0) as pts FROM tbl_loyalty_transactions WHERE nom_boutique = ? AND DATE(created_at) BETWEEN ? AND ? GROUP BY DATE(created_at), transaction_type");
                $stmt->execute([$boutique_name, $startDate->format('Y-m-d'), $endDate->format('Y-m-d')]);
            } else {
                $stmt = null;
            }
        } else {
            $stmt = null;
        }
        if ($stmt) {
            while ($r = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $k = $r['dt'];
                if ($r['transaction_type'] === 'earn') {
                    if (isset($points_earned[$k])) $points_earned[$k] = (int)$r['pts'];
                } elseif ($r['transaction_type'] === 'spend') {
                    if (isset($points_spent[$k])) $points_spent[$k] = (int)$r['pts'];
                }
            }
        }
    }

    // Build series arrays in label order
    $series_sales = [];
    $series_coupons = [];
    $series_points_earned = [];
    $series_points_spent = [];
    foreach ($sales as $k => $v) {
        $series_sales[] = $v;
        $series_coupons[] = $coupon_redemptions[$k] ?? 0;
        $series_points_earned[] = $points_earned[$k] ?? 0;
        $series_points_spent[] = $points_spent[$k] ?? 0;
    }

    // Provide lightweight diagnostics: which columns were used and simple totals
    $totals = [
        'total_sales' => array_sum($series_sales),
        'total_coupon_redemptions' => array_sum($series_coupons),
        'total_points_earned' => array_sum($series_points_earned),
        'total_points_spent' => array_sum($series_points_spent),
    ];
    $used_columns = [
        'payment_table_column' => $col_payment,
        'coupon_table_column' => $col_coupon,
        'loyalty_table_column' => $col_loyalty,
        'aggregated_table_column' => $col_agg,
    ];
    // indicate which date column we used for aggregation
    $used_columns['date_for_aggregation'] = '`date`';

    echo json_encode([
        'success' => true,
        'labels' => array_keys($sales),
        'sales' => $series_sales,
        'coupon_redemptions' => $series_coupons,
        'points_earned' => $series_points_earned,
        'points_spent' => $series_points_spent,
        'start' => $startDate->format('Y-m-d'),
        'end' => $endDate->format('Y-m-d'),
        'diagnostics' => [
            'used_columns' => $used_columns,
            'totals' => $totals,
        ]
    ]);

} catch (Exception $e) {
    // Log full error server-side
    error_log('ajax_dashboard_metrics error: ' . $e->getMessage() . " in " . $e->getFile() . ':' . $e->getLine());
    // Avoid exposing exception details unless DEBUG is enabled.
    $resp = ['success' => false, 'message' => 'Server error'];
    if (defined('DEBUG') && DEBUG) {
        $resp['error'] = $e->getMessage();
        $resp['file'] = $e->getFile();
        $resp['line'] = $e->getLine();
        $resp['trace'] = $e->getTraceAsString();
    }
    echo json_encode($resp);
}

?>