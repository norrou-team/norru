<?php

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/_security_bootstrap.php';
nouru_bootstrap_api('api_affiliate_wallet');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Session-Id, X-Device-Id');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

require_once __DIR__ . '/_commerce_finance.php';
nf_start_session();
require_once dirname(__FILE__, 4) . '/style/admin/inc/config.php';

function aw_vendor_boutique(PDO $pdo, int $ownerId, int $requestedId = 0): ?array {
    $sql = 'SELECT id, id_proprietaire, nom_boutique FROM tbl_boutiques WHERE id_proprietaire = ?';
    $params = [$ownerId];
    if ($requestedId > 0) {
        $sql .= ' AND id = ?';
        $params[] = $requestedId;
    }
    $sql .= ' ORDER BY actif DESC, id DESC LIMIT 1';
    $st = $pdo->prepare($sql);
    $st->execute($params);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

function aw_product_affiliation(PDO $pdo, int $boutiqueId, int $productId): ?array {
    if ($boutiqueId <= 0 || $productId <= 0) return null;
    $st = $pdo->prepare("SELECT boutique_id, product_id, commission_type, standard_commission, ambassador_commission,
            allow_affiliate_coupons, allow_ambassador_coupons, commission_rate, active
        FROM nouru_affiliate_product_rates
        WHERE boutique_id = ? AND product_id = ? LIMIT 1");
    $st->execute([$boutiqueId, $productId]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

function aw_join_shop(PDO $pdo, int $affiliateCustId, int $boutiqueId): array {
    $defaultRate = min(50, max(0, (float)(getenv('NOURU_DEFAULT_AFFILIATE_RATE') ?: 5)));
    $pdo->prepare("INSERT IGNORE INTO nouru_affiliate_shop_memberships
            (affiliate_cust_id, boutique_id, role, status, commission_rate)
            VALUES (?,?,'affiliate','active',?)")
        ->execute([$affiliateCustId, $boutiqueId, $defaultRate]);
    $st = $pdo->prepare('SELECT * FROM nouru_affiliate_shop_memberships WHERE affiliate_cust_id = ? AND boutique_id = ? LIMIT 1');
    $st->execute([$affiliateCustId, $boutiqueId]);
    $membership = $st->fetch(PDO::FETCH_ASSOC) ?: [];
    if (($membership['status'] ?? '') !== 'active') {
        nf_json(['success' => false, 'error' => 'Votre affiliation a cette boutique est suspendue.'], 403);
    }
    return $membership;
}

function aw_vendor_dashboard(PDO $pdo, int $ownerId, int $boutiqueId): array {
    $boutique = aw_vendor_boutique($pdo, $ownerId, $boutiqueId);
    if (!$boutique) return ['boutique' => null, 'affiliates' => [], 'stats' => []];
    $bid = (int)$boutique['id'];
    $st = $pdo->prepare("SELECT m.id membership_id, m.affiliate_cust_id, m.role, m.status, COALESCE(m.custom_commission_rate,m.commission_rate) commission_rate, m.promoted_at, m.created_at,
            c.cust_name name, c.cust_email email, c.photo_profil photo,
            p.affiliate_code, p.level, p.identity_verified,
            COUNT(DISTINCT pp.product_id) products_promoted,
            COUNT(DISTINCT cl.id) clicks,
            COUNT(DISTINCT cm.id) sales,
            COALESCE(SUM(CASE WHEN cm.status <> 'reversed' THEN cm.order_amount ELSE 0 END),0) generated_revenue,
            COALESCE(SUM(CASE WHEN cm.status <> 'reversed' THEN cm.commission_amount ELSE 0 END),0) commissions
        FROM nouru_affiliate_shop_memberships m
        JOIN tbl_customer c ON c.cust_id = m.affiliate_cust_id
        LEFT JOIN nouru_affiliate_profiles p ON p.cust_id = m.affiliate_cust_id
        LEFT JOIN nouru_affiliate_promoted_products pp ON pp.affiliate_cust_id = m.affiliate_cust_id AND pp.boutique_id = m.boutique_id
        LEFT JOIN nouru_affiliate_clicks cl ON cl.affiliate_cust_id = m.affiliate_cust_id AND cl.boutique_id = m.boutique_id
        LEFT JOIN nouru_affiliate_commissions cm ON cm.affiliate_cust_id = m.affiliate_cust_id AND cm.boutique_id = m.boutique_id
        WHERE m.boutique_id = ?
        GROUP BY m.id, m.affiliate_cust_id, m.role, m.status, m.commission_rate, m.custom_commission_rate, m.promoted_at, m.created_at, c.cust_name, c.cust_email, c.photo_profil, p.affiliate_code, p.level, p.identity_verified
        ORDER BY generated_revenue DESC, clicks DESC, m.id DESC");
    $st->execute([$bid]);
    $affiliates = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
    $statsSt = $pdo->prepare("SELECT
            (SELECT COUNT(*) FROM nouru_affiliate_shop_memberships WHERE boutique_id = ? AND status = 'active') affiliates,
            (SELECT COUNT(*) FROM nouru_affiliate_shop_memberships WHERE boutique_id = ? AND status = 'active' AND role = 'ambassador') ambassadors,
            COALESCE(SUM(order_amount),0) generated_revenue,
            COALESCE(SUM(commission_amount),0) commissions,
            COUNT(*) sales
        FROM nouru_affiliate_commissions WHERE boutique_id = ? AND status <> 'reversed'");
    $statsSt->execute([$bid, $bid, $bid]);
    $stats = $statsSt->fetch(PDO::FETCH_ASSOC) ?: [];
    $productsSt = $pdo->prepare("SELECT p.p_id product_id, p.p_name name, p.p_current_price price, p.p_featured_photo photo,
            COALESCE(r.active,0) affiliate_enabled, COALESCE(r.commission_type,'percent') commission_type,
            COALESCE(r.standard_commission,r.commission_rate,5) standard_commission,
            COALESCE(r.ambassador_commission,10) ambassador_commission,
            COALESCE(r.allow_affiliate_coupons,1) allow_affiliate_coupons,
            COALESCE(r.allow_ambassador_coupons,1) allow_ambassador_coupons
        FROM tbl_product p
        JOIN tbl_boutiques b ON b.nom_boutique = p.nom_boutique
        LEFT JOIN nouru_affiliate_product_rates r ON r.boutique_id = b.id AND r.product_id = p.p_id
        WHERE b.id = ? ORDER BY p.p_id DESC LIMIT 500");
    $productsSt->execute([$bid]);
    $products = $productsSt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    return ['boutique' => $boutique, 'affiliates' => $affiliates, 'products' => $products, 'stats' => $stats];
}

try {
    nf_require_schema($pdo);
    $input = nf_input();
    $action = strtolower(nf_s($input['action'] ?? $_GET['action'] ?? 'dashboard'));

    if ($action === 'track_click') {
        $custId = nf_customer_id(false);
        $code = strtoupper(nf_s($input['affiliate_code'] ?? $input['ref'] ?? $_GET['ref'] ?? ''));
        $affiliate = nf_find_affiliate_by_code($pdo, $code);
        if (!$affiliate) nf_json(['success' => false, 'error' => 'Lien affilié invalide.'], 404);
        $affiliateCustId = (int)$affiliate['cust_id'];
        if ($custId > 0 && $custId === $affiliateCustId) nf_json(['success' => false, 'error' => 'Auto-référencement interdit.'], 409);
        $productId = max(0, (int)($input['product_id'] ?? $_GET['product_id'] ?? 0));
        $boutiqueId = max(0, (int)($input['boutique_id'] ?? $_GET['boutique_id'] ?? 0));
        if ($productId > 0 && $boutiqueId <= 0) {
            $product = nf_product_boutique($pdo, $productId);
            $boutiqueId = (int)($product['boutique_id'] ?? 0);
        }
        if ($productId > 0) {
            $config = aw_product_affiliation($pdo, $boutiqueId, $productId);
            if (!$config || (int)($config['active'] ?? 0) !== 1) {
                nf_json(['success' => false, 'error' => 'Ce produit ne participe pas au programme affiliation.'], 409);
            }
        }
        if ($boutiqueId > 0) {
            $owner = $pdo->prepare('SELECT id_proprietaire FROM tbl_boutiques WHERE id = ? LIMIT 1');
            $owner->execute([$boutiqueId]);
            if ((int)$owner->fetchColumn() === $affiliateCustId) nf_json(['success' => false, 'error' => 'Auto-référencement boutique interdit.'], 409);
            aw_join_shop($pdo, $affiliateCustId, $boutiqueId);
        }
        $sessionKey = nf_session_key();
        $dupe = $pdo->prepare('SELECT id FROM nouru_affiliate_clicks WHERE affiliate_cust_id = ? AND session_key = ? AND COALESCE(product_id,0) = ? AND created_at >= (NOW() - INTERVAL 30 MINUTE) LIMIT 1');
        $dupe->execute([$affiliateCustId, $sessionKey, $productId]);
        $clickId = (int)($dupe->fetchColumn() ?: 0);
        if ($clickId <= 0) {
            $st = $pdo->prepare('INSERT INTO nouru_affiliate_clicks (affiliate_cust_id, affiliate_code, visitor_cust_id, boutique_id, product_id, session_key, ip_hash, user_agent_hash, referrer) VALUES (?,?,?,?,?,?,?,?,?)');
            $st->execute([$affiliateCustId, $code, $custId ?: null, $boutiqueId ?: null, $productId ?: null, $sessionKey, nf_ip_hash(), hash('sha256', nf_s($_SERVER['HTTP_USER_AGENT'] ?? '')), nf_s($_SERVER['HTTP_REFERER'] ?? '') ?: null]);
            $clickId = (int)$pdo->lastInsertId();
            $pdo->prepare('UPDATE nouru_affiliate_profiles SET total_clicks = total_clicks + 1 WHERE cust_id = ?')->execute([$affiliateCustId]);
        }
        if ($custId > 0) {
            $token = hash('sha256', $custId . '|' . $affiliateCustId . '|' . $productId . '|' . random_bytes(16));
            $pdo->prepare('INSERT INTO nouru_affiliate_attributions (customer_id, affiliate_cust_id, affiliate_code, boutique_id, product_id, click_id, attribution_token, expires_at) VALUES (?,?,?,?,?,?,?,DATE_ADD(NOW(), INTERVAL 30 DAY))')
                ->execute([$custId, $affiliateCustId, $code, $boutiqueId ?: null, $productId ?: null, $clickId, $token]);
        }
        nf_json(['success' => true, 'tracked' => true, 'click_id' => $clickId]);
    }

    $custId = nf_customer_id(true);

    if ($action === 'realtime_token') {
        $secret = nf_s(getenv('NOURU_REALTIME_TOKEN_SECRET') ?: getenv('NOURU_REALTIME_INTERNAL_SECRET'));
        if ($secret === '') nf_json(['success' => false, 'error' => 'Temps réel non configuré.'], 503);
        $claims = ['user_id' => $custId, 'role' => nf_customer_type(), 'exp' => time() + 900];
        if (in_array(nf_customer_type(), ['fournisseur', 'admin'], true)) {
            $shop = aw_vendor_boutique($pdo, $custId, (int)($input['boutique_id'] ?? 0));
            if ($shop) $claims['boutique_id'] = (int)$shop['id'];
        }
        $encoded = rtrim(strtr(base64_encode(json_encode($claims, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)), '+/', '-_'), '=');
        $signature = rtrim(strtr(base64_encode(hash_hmac('sha256', $encoded, $secret, true)), '+/', '-_'), '=');
        nf_json(['success' => true, 'token' => $encoded . '.' . $signature, 'expires_in' => 900]);
    }

    if ($action === 'dashboard') {
        $payload = nf_dashboard($pdo, $custId);
        if (in_array(nf_customer_type(), ['fournisseur', 'admin'], true)) {
            $payload['vendor'] = aw_vendor_dashboard($pdo, $custId, (int)($_GET['boutique_id'] ?? $input['boutique_id'] ?? 0));
        }
        nf_json(['success' => true] + $payload);
    }

    if ($action === 'set_affiliate_status') {
        $enabled = !empty($input['enabled']);
        nf_affiliate_user_flag_ready($pdo);
        $existingProfile = nf_affiliate_profile($pdo, $custId);
        if (!$existingProfile) nf_json(['success' => false, 'error' => "Activez d'abord l'affiliation."], 409);
        if ((string)($existingProfile['status'] ?? 'active') !== 'active') nf_json(['success' => false, 'error' => 'Votre affiliation est suspendue par NOURU. Contactez le support.'], 403);
        if (!nf_set_affiliate_user_enabled($pdo, $custId, $enabled)) nf_json(['success' => false, 'error' => "Réglage de l'affiliation indisponible pour le moment."], 503);
        nf_json([
            'success' => true,
            'affiliate_enabled' => $enabled,
            'message' => $enabled ? 'Affiliation activée : vos liens et vos commissions sont de nouveau actifs.' : 'Affiliation désactivée : vos liens ne génèrent plus de commission. Vos gains déjà acquis restent intacts.',
        ] + nf_dashboard($pdo, $custId));
    }

    if ($action === 'activate_affiliate') {
        nf_affiliate_user_flag_ready($pdo);
        $profile = nf_activate_affiliate($pdo, $custId);
        if ((int)($profile['user_disabled'] ?? 0) === 1 && (string)($profile['status'] ?? 'active') === 'active') {
            nf_set_affiliate_user_enabled($pdo, $custId, true);
        }
        nf_wallet($pdo, $custId, 'CDF');
        nf_json(['success' => true, 'message' => 'Affiliation activée avec succès.', 'affiliate' => $profile, 'dashboard' => nf_dashboard($pdo, $custId)]);
    }

    if ($action === 'create_link') {
        $profile = nf_affiliate_profile($pdo, $custId);
        if (!$profile) nf_json(['success' => false, 'error' => "Activez d'abord l'affiliation."], 409);
        if (!nf_affiliate_user_enabled($profile)) nf_json(['success' => false, 'error' => 'Votre affiliation est désactivée. Réactivez-la pour créer et partager des liens.', 'affiliate_enabled' => false], 409);
        $productId = max(0, (int)($input['product_id'] ?? 0));
        $boutiqueId = max(0, (int)($input['boutique_id'] ?? 0));
        $product = $productId > 0 ? nf_product_boutique($pdo, $productId) : null;
        if ($productId > 0 && !$product) nf_json(['success' => false, 'error' => 'Produit introuvable.'], 404);
        if ($product && $boutiqueId <= 0) $boutiqueId = (int)($product['boutique_id'] ?? 0);
        if ($product && (int)($product['boutique_id'] ?? 0) !== $boutiqueId) nf_json(['success' => false, 'error' => 'Produit hors boutique.'], 422);
        $config = $productId > 0 ? aw_product_affiliation($pdo, $boutiqueId, $productId) : null;
        if ($productId > 0 && (!$config || (int)($config['active'] ?? 0) !== 1)) {
            nf_json(['success' => false, 'error' => "Le fournisseur n'autorise pas encore l'affiliation pour ce produit.", 'affiliate_enabled' => false], 409);
        }
        $membership = null;
        if ($boutiqueId > 0) {
            $owner = $pdo->prepare('SELECT id_proprietaire FROM tbl_boutiques WHERE id = ? LIMIT 1');
            $owner->execute([$boutiqueId]);
            if ((int)$owner->fetchColumn() === $custId) nf_json(['success' => false, 'error' => 'Vous ne pouvez pas toucher une commission sur votre propre boutique.'], 409);
            $membership = aw_join_shop($pdo, $custId, $boutiqueId);
            if ($productId > 0) {
                $pdo->prepare('INSERT INTO nouru_affiliate_promoted_products (affiliate_cust_id, boutique_id, product_id, share_count, first_shared_at, last_shared_at) VALUES (?,?,?,1,NOW(),NOW()) ON DUPLICATE KEY UPDATE share_count = share_count + 1, last_shared_at = NOW(), boutique_id = VALUES(boutique_id)')
                    ->execute([$custId, $boutiqueId, $productId]);
            }
            nf_realtime_publish('affiliate:new_shop_member', ['boutique_id' => $boutiqueId, 'affiliate_cust_id' => $custId, 'product_id' => $productId], ['user:' . $custId, 'boutique:' . $boutiqueId]);
        }
        $base = nf_public_app_url();
        $path = $productId > 0 ? '/product/' . $productId : ($boutiqueId > 0 ? '/boutique/' . $boutiqueId : '/');
        $separator = str_contains($path, '?') ? '&' : '?';
        $url = $base . $path . $separator . 'ref=' . rawurlencode((string)$profile['affiliate_code']);
        nf_json(['success' => true, 'affiliate_code' => $profile['affiliate_code'], 'url' => $url, 'qr_payload' => $url, 'boutique_id' => $boutiqueId, 'membership' => $membership, 'affiliate_enabled' => true]);
    }

    if ($action === 'set_wallet_status') {
        $enabled = !empty($input['enabled']);
        if (!nf_set_wallet_user_enabled($pdo, $custId, $enabled)) nf_json(['success' => false, 'error' => 'Réglage du Wallet indisponible pour le moment.'], 503);
        nf_json([
            'success' => true,
            'wallet_enabled' => $enabled,
            'message' => $enabled ? 'Wallet activé : vous pouvez payer et retirer vos gains.' : 'Wallet désactivé : paiements et retraits bloqués. Vos gains continuent d\'être crédités.',
        ] + nf_dashboard($pdo, $custId));
    }
    if ($action === 'request_withdrawal') {
        $provider = strtolower(nf_s($input['provider'] ?? ''));
        if (!in_array($provider, ['mpesa', 'airtel_money', 'orange_money'], true)) nf_json(['success' => false, 'error' => 'Opérateur de retrait invalide.'], 422);
        $phone = preg_replace('/[^0-9+]/', '', nf_s($input['phone'] ?? ''));
        $amount = nf_money($input['amount'] ?? 0);
        $currency = strtoupper(nf_s($input['currency'] ?? 'CDF'));
        $minimum = (float)(getenv('NOURU_MIN_WITHDRAWAL') ?: 5000);
        if (!nf_wallet_user_enabled($pdo, $custId)) nf_json(['success' => false, 'error' => 'Votre Wallet est désactivé. Réactivez-le pour retirer vos gains.'], 409);
        if ($phone === '' || $amount < $minimum) nf_json(['success' => false, 'error' => 'Téléphone requis et retrait minimum de ' . $minimum . ' ' . $currency . '.'], 422);
        $pdo->beginTransaction();
        $wallet = nf_wallet($pdo, $custId, $currency, true);
        if ((float)$wallet['available_balance'] < $amount) throw new RuntimeException('Solde disponible insuffisant.');
        $st = $pdo->prepare("INSERT INTO nouru_wallet_withdrawals (cust_id, wallet_id, provider, phone, amount, currency, status) VALUES (?,?,?,?,?,?,'pending')");
        $st->execute([$custId, $wallet['id'], $provider, $phone, $amount, $currency]);
        $withdrawalId = (int)$pdo->lastInsertId();
        nf_wallet_post($pdo, $custId, $currency, 'withdrawal', 'pending', -$amount, 0, 'withdrawal', (string)$withdrawalId, 'withdrawal:request:' . $withdrawalId, 'Demande de retrait ' . $provider, ['phone' => $phone]);
        $pdo->commit();
        nf_audit($pdo, $custId, 'withdrawal.request', 'withdrawal', (string)$withdrawalId, ['amount' => $amount, 'provider' => $provider]);
        nf_json(['success' => true, 'message' => 'Demande de retrait enregistrée.', 'withdrawal_id' => $withdrawalId, 'dashboard' => nf_dashboard($pdo, $custId)]);
    }

    if (in_array($action, ['set_member', 'set_product_rate'], true)) {
        if (!in_array(nf_customer_type(), ['fournisseur', 'admin'], true)) nf_json(['success' => false, 'error' => 'Permission fournisseur requise.'], 403);
        $boutique = aw_vendor_boutique($pdo, $custId, (int)($input['boutique_id'] ?? 0));
        if (!$boutique && nf_customer_type() !== 'admin') nf_json(['success' => false, 'error' => 'Boutique introuvable.'], 404);
        $boutiqueId = (int)($boutique['id'] ?? $input['boutique_id'] ?? 0);
        if ($action === 'set_product_rate') {
            $productId = (int)($input['product_id'] ?? 0);
            $commissionType = strtolower(nf_s($input['commission_type'] ?? 'percent')) === 'fixed' ? 'fixed' : 'percent';
            $standardCommission = max(0, (float)($input['standard_commission'] ?? $input['commission_rate'] ?? 5));
            $ambassadorCommission = max(0, (float)($input['ambassador_commission'] ?? max(10, $standardCommission)));
            if ($commissionType === 'percent') {
                $standardCommission = min(80, $standardCommission);
                $ambassadorCommission = min(80, $ambassadorCommission);
            }
            $active = in_array(strtolower(nf_s($input['active'] ?? '1')), ['1', 'true', 'yes', 'on'], true) ? 1 : 0;
            $allowAffiliateCoupons = in_array(strtolower(nf_s($input['allow_affiliate_coupons'] ?? '1')), ['1', 'true', 'yes', 'on'], true) ? 1 : 0;
            $allowAmbassadorCoupons = in_array(strtolower(nf_s($input['allow_ambassador_coupons'] ?? '1')), ['1', 'true', 'yes', 'on'], true) ? 1 : 0;
            $product = nf_product_boutique($pdo, $productId);
            if (!$product || (int)$product['boutique_id'] !== $boutiqueId) nf_json(['success' => false, 'error' => 'Produit hors boutique.'], 403);
            $pdo->prepare('INSERT INTO nouru_affiliate_product_rates (boutique_id, product_id, commission_type, standard_commission, ambassador_commission, allow_affiliate_coupons, allow_ambassador_coupons, commission_rate, active) VALUES (?,?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE commission_type=VALUES(commission_type), standard_commission=VALUES(standard_commission), ambassador_commission=VALUES(ambassador_commission), allow_affiliate_coupons=VALUES(allow_affiliate_coupons), allow_ambassador_coupons=VALUES(allow_ambassador_coupons), commission_rate=VALUES(commission_rate), active=VALUES(active)')
                ->execute([$boutiqueId, $productId, $commissionType, $standardCommission, $ambassadorCommission, $allowAffiliateCoupons, $allowAmbassadorCoupons, $standardCommission, $active]);
            nf_audit($pdo, $custId, 'affiliate.product_rate', 'product', (string)$productId, ['commission_type' => $commissionType, 'standard_commission' => $standardCommission, 'ambassador_commission' => $ambassadorCommission, 'active' => $active]);
            nf_realtime_publish('affiliate:product_updated', ['boutique_id' => $boutiqueId, 'product_id' => $productId, 'active' => $active], ['boutique:' . $boutiqueId]);
            nf_json(['success' => true, 'message' => 'Programme affiliation du produit mis a jour.', 'vendor' => aw_vendor_dashboard($pdo, $custId, $boutiqueId)]);
        }
        $affiliateCustId = (int)($input['affiliate_cust_id'] ?? 0);
        if ($affiliateCustId <= 0) nf_json(['success' => false, 'error' => 'Affilié requis.'], 422);
        nf_activate_affiliate($pdo, $affiliateCustId);
        $role = strtolower(nf_s($input['role'] ?? 'affiliate')) === 'ambassador' ? 'ambassador' : 'affiliate';
        $status = strtolower(nf_s($input['status'] ?? 'active'));
        if (!in_array($status, ['invited', 'active', 'suspended', 'declined'], true)) $status = 'active';
        $rate = min(80, max(0, (float)($input['commission_rate'] ?? ($role === 'ambassador' ? 10 : 5))));
        $pdo->prepare('INSERT INTO nouru_affiliate_shop_memberships (affiliate_cust_id, boutique_id, role, status, commission_rate, custom_commission_rate, invited_by, promoted_at) VALUES (?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE role=VALUES(role), status=VALUES(status), custom_commission_rate=VALUES(custom_commission_rate), promoted_at=VALUES(promoted_at)')
            ->execute([$affiliateCustId, $boutiqueId, $role, $status, $rate, $rate, $custId, $role === 'ambassador' ? date('Y-m-d H:i:s') : null]);
        if ($role === 'ambassador' && $status === 'active' && nf_table_exists($pdo, 'notification')) {
            try {
                $shopName = nf_s($boutique['nom_boutique'] ?? $boutique['name'] ?? 'votre boutique');
                $message = '[AMBASSADOR_EVENT] La boutique "' . $shopName . '" vous a nomme Ambassadeur officiel NOURU.';
                $pdo->prepare('INSERT INTO notification (id_follower, id_boutique, id_product, notification, vues, date_du_suiveur) VALUES (?, ?, NULL, ?, 0, NOW())')
                    ->execute([$affiliateCustId, $boutiqueId, $message]);
            } catch (Throwable $notificationError) {
                error_log('affiliate ambassador notification: ' . $notificationError->getMessage());
            }
        }
        nf_audit($pdo, $custId, 'affiliate.member_update', 'boutique', (string)$boutiqueId, ['affiliate_cust_id' => $affiliateCustId, 'role' => $role, 'status' => $status, 'rate' => $rate]);
        nf_realtime_publish('affiliate:status_updated', ['boutique_id' => $boutiqueId, 'role' => $role, 'status' => $status], ['user:' . $affiliateCustId, 'boutique:' . $boutiqueId]);
        nf_json(['success' => true, 'message' => 'Programme ambassadeur mis à jour.', 'vendor' => aw_vendor_dashboard($pdo, $custId, $boutiqueId)]);
    }

    nf_json(['success' => false, 'error' => 'Action inconnue.'], 400);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) $pdo->rollBack();
    error_log('api_affiliate_wallet: ' . $e->getMessage());
    nf_json(['success' => false, 'error' => $e->getMessage() ?: 'server_error'], 500);
}
