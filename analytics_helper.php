<?php
/**
 * Helper function to track analytics events
 * This ensures events are properly recorded in both tbl_analytics_events and tbl_analytics_daily
 * 
 * @param PDO $pdo Database connection
 * @param array $data Event data (event_type, boutique_id, product_id, cust_id, page, etc.)
 * @return bool Success status
 */
function track_analytics_event($pdo, $data) {
    try {
        require_once __DIR__ . '/ip_geo_lookup.php';
        
        $event_type = isset($data['event_type']) ? trim(strtolower((string)$data['event_type'])) : null;
        $boutique_id = isset($data['boutique_id']) ? (int)$data['boutique_id'] : null;
        $product_id = isset($data['product_id']) ? (int)$data['product_id'] : null;
        $cust_id = isset($data['cust_id']) ? (int)$data['cust_id'] : null;
        $session_id = $data['session_id'] ?? session_id();
        $page = isset($data['page']) ? substr((string)$data['page'], 0, 50) : null;
        $ip = $data['ip_address'] ?? ($_SERVER['REMOTE_ADDR'] ?? null);
        $ua = $data['user_agent'] ?? (isset($_SERVER['HTTP_USER_AGENT']) ? substr($_SERVER['HTTP_USER_AGENT'], 0, 512) : null);
        $referrer = $data['referrer'] ?? ($_SERVER['HTTP_REFERER'] ?? null);
        $event_value = isset($data['event_value']) ? (is_string($data['event_value']) ? $data['event_value'] : json_encode($data['event_value'])) : null;

        // Ensure event_type is populated for common server-side calls
        if (empty($event_type)) {
            if ($page) {
                if (strpos($page, 'product/') === 0) {
                    $event_type = 'product_view';
                } elseif (strpos($page, 'boutique/') === 0) {
                    $event_type = 'page_view';
                } elseif ($page === 'wishlist') {
                    $event_type = 'wishlist_add';
                } elseif ($page === 'compare') {
                    $event_type = 'compare_add';
                }
            }
            // If still empty but product_id present, assume product_view
            if (empty($event_type) && $product_id) {
                $event_type = 'product_view';
            }
        }
        // Final safety: if still empty, set to 'unknown' so DB field is not blank
        if (empty($event_type)) {
            $event_type = 'unknown';
            error_log('Analytics helper: event_type missing, defaulting to unknown for product_id=' . ($product_id ?? 'NULL') . ' page=' . ($page ?? 'NULL'));
        }
        
        // Device type detection
        $device_type = 'desktop';
        if ($ua) {
            if (preg_match('/mobile|android|iphone|ipad|phone/i', $ua)) {
                $device_type = 'mobile';
            } elseif (preg_match('/tablet/i', $ua)) {
                $device_type = 'tablet';
            }
        }
        
        // Geo lookup
        $country = null;
        if ($ip) {
            try {
                $geo = geo_lookup($ip);
                if (is_array($geo)) {
                    $country = $geo['country_code'] ?? $geo['country'] ?? $geo['country_name'] ?? null;
                    if ($country) $country = substr((string)$country, 0, 100);
                }
            } catch (Exception $ge) {
                // Ignore geo errors
            }
        }
        
        // === AGGREGATION (for metrics that should be counted) ===
        $aggregate_map = [
            'visit' => 'visits',
            'page_view' => 'page_views',
            'product_view' => 'product_views',
            'add_to_cart' => 'add_to_carts',
            'checkout_start' => 'checkout_starts',
            'purchase' => 'purchases',
            'search' => 'searches',
            'wishlist_add' => 'wishlist_adds',
            'compare_add' => 'compare_adds'
        ];
        
        $metric = $aggregate_map[$event_type] ?? null;
        if ($metric && $boutique_id) {
            date_default_timezone_set('Africa/Kinshasa');
            $hour = (int)date('H');
            $day = date('Y-m-d');
            
            $pdo->beginTransaction();
            $sel = $pdo->prepare("SELECT metric_value FROM tbl_analytics_daily WHERE boutique_id = ? AND day = ? AND hour = ? AND metric = ? FOR UPDATE");
            $sel->execute([$boutique_id, $day, $hour, $metric]);
            $existing = $sel->fetchColumn();
            
            if ($existing !== false) {
                $upd = $pdo->prepare("UPDATE tbl_analytics_daily SET metric_value = metric_value + 1 WHERE boutique_id = ? AND day = ? AND hour = ? AND metric = ?");
                $upd->execute([$boutique_id, $day, $hour, $metric]);
            } else {
                $ins = $pdo->prepare("INSERT INTO tbl_analytics_daily (boutique_id, day, hour, metric, metric_value) VALUES (?, ?, ?, ?, 1)");
                $ins->execute([$boutique_id, $day, $hour, $metric]);
            }
            $pdo->commit();
        }
        
        // === INSERT RAW EVENT ===
        $stmt = $pdo->prepare(
            "INSERT INTO tbl_analytics_events 
            (boutique_id, product_id, cust_id, session_id, event_type, page, referrer, device_type, event_value, user_agent, ip_address, country, created_at) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())"
        );
        $stmt->execute([
            $boutique_id,
            $product_id,
            $cust_id,
            $session_id,
            $event_type,
            $page,
            $referrer,
            $device_type,
            $event_value,
            $ua,
            $ip,
            $country
        ]);
        
        return true;
    } catch (Exception $e) {
        error_log('Analytics helper error: ' . $e->getMessage());
        if (isset($pdo) && $pdo->inTransaction()) {
            try { $pdo->rollBack(); } catch (Exception $__) {}
        }
        return false;
    }
}
