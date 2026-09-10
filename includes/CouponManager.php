<?php
/**
 * CouponManager
 *
 * Improved manager aware of the `tbl_coupons` schema created in `sql/tbl_coupons.sql`.
 * - Parses `target_ids` JSON
 * - Honors `applies_to` = all|products|categories (categories support requires cart category ids)
 * - Supports `stackable`, `combinable_with_points`, `auto_apply`
 * - Provides `previewCoupon()` for front-end previews and `commitCouponUsageAtomic()` for safe commits
 */
class CouponManager {
    /** @var \PDO */
    protected $pdo;

    public function __construct(PDO $pdo){
        $this->pdo = $pdo;
    }

    /**
     * Get coupon row by code (active only)
     * @return array|null
     */
    public function getActiveCouponByCode(string $code){
        $stmt = $this->pdo->prepare("SELECT * FROM tbl_coupons WHERE coupon_code = ? AND is_active = 1 LIMIT 1");
        $stmt->execute([$code]);
        $coupon = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($coupon) {
            $coupon['uses_count'] = isset($coupon['uses_count']) ? (int)$coupon['uses_count'] : 0;
        }
        return $coupon ?: null;
    }

    /**
     * Backwards-compatible: find an active coupon for a boutique (by id or name).
     * Returns simplified array ['code'=>..., 'type'=>'percent'|'fixed', 'value'=>..., 'raw'=>row] or null.
     */
    public function getActiveCouponForBoutique($boutique){
        $boutiqueId = null;
        if (is_numeric($boutique)) {
            $boutiqueId = (int)$boutique;
        } else {
            $stmt = $this->pdo->prepare("SELECT id FROM tbl_boutiques WHERE nom_boutique = ? LIMIT 1");
            $stmt->execute([$boutique]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row) $boutiqueId = (int)$row['id'];
        }
        if ($boutiqueId === null) return null;

        $stmt = $this->pdo->prepare("SELECT * FROM tbl_coupons WHERE boutique_id = ? AND is_active = 1 AND auto_apply = 1 ORDER BY created_at DESC LIMIT 1");
        $stmt->execute([$boutiqueId]);
        $c = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$c) return null;
        $type = strtolower($c['coupon_type'] ?? 'fixed');
        $type = ($type === 'percentage' || $type === 'percent') ? 'percent' : 'fixed';
        return [
            'code' => $c['coupon_code'] ?? ($c['code'] ?? ''),
            'type' => $type,
            'value' => $c['discount_value'] ?? ($c['value'] ?? 0),
            'raw' => $c
        ];
    }

    /**
     * Backwards-compatible: validate coupon constraints and compute discount for a given subtotal.
     * Accepts a coupon row (as returned by getActiveCouponByCode) and returns similar structure as previous implementation.
     */
    public function calculateDiscount(array $coupon, float $subtotal, ?int $boutiqueId = null, ?int $customerId = null){
        // reuse applicableSubtotal and preview logic when possible
        // Build a minimal cart items array with a single item subtotal for compatibility
        $cartItems = [ ['p_id' => $coupon['id'] ?? 0, 'category_id' => null, 'boutique' => $boutiqueId, 'subtotal' => $subtotal] ];
        // Use previewCoupon if coupon code exists
        if (!empty($coupon['coupon_code'])){
            $preview = $this->previewCoupon($coupon['coupon_code'], $cartItems, $customerId);
            if (!$preview['ok']) return ['ok'=>false,'error'=>$preview['error']];
            return ['ok'=>true,'discount'=>$preview['discount'],'coupon'=>$coupon];
        }

        // Fallback: compute basic discount
        $min = floatval($coupon['min_purchase'] ?? 0.0);
        if ($subtotal < $min) return ['ok'=>false,'error'=>'Montant minimum non atteint.','min_required'=>$min,'min_remaining'=>round(max(0,$min-$subtotal),2)];
        $type = strtolower($coupon['coupon_type'] ?? 'fixed');
        $type = ($type === 'percentage' || $type === 'percent') ? 'percent' : 'fixed';
        $value = floatval($coupon['discount_value'] ?? 0);
        $discount = 0.0;
        if ($type === 'percent'){
            $discount = ($subtotal * $value) / 100.0;
            if (!empty($coupon['max_discount'])) $discount = min($discount, floatval($coupon['max_discount']));
        } else {
            $discount = min($value, $subtotal);
        }
        return ['ok'=>true,'discount'=>round($discount,2),'coupon'=>$coupon];
    }

    /**
     * Helper: decode target_ids JSON to numeric array
     * @param array $coupon
     * @return array<int>
     */
    protected function parseTargetIds(array $coupon): array {
        if (empty($coupon['target_ids'])) return [];
        $decoded = json_decode($coupon['target_ids'], true);
        if (!is_array($decoded)) return [];
        return array_values(array_filter(array_map('intval', $decoded), function($v){ return $v > 0; }));
    }

    /**
     * Resolve boutique names to IDs in a single query. Returns map name=>id.
     * @param string[] $names
     * @return array<string,int|null>
     */
    protected function resolveBoutiqueNamesToIds(array $names): array {
        $out = [];
        foreach ($names as $n) $out[$n] = null;
        $names = array_values(array_unique(array_filter($names, function($v){ return $v !== null && $v !== ''; })));
        if (empty($names)) return $out;
        $placeholders = implode(',', array_fill(0, count($names), '?'));
        try {
            $stmt = $this->pdo->prepare("SELECT boutique_id, boutique_name, nom_boutique, id FROM tbl_boutiques WHERE boutique_name IN ($placeholders) OR nom_boutique IN ($placeholders)");
            // Execute with names twice (for both columns)
            $params = array_merge($names, $names);
            $stmt->execute($params);
            while ($r = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $name = $r['boutique_name'] ?? $r['nom_boutique'] ?? null;
                if ($name !== null) $out[$name] = isset($r['boutique_id']) ? (int)$r['boutique_id'] : (isset($r['id']) ? (int)$r['id'] : null);
            }
        } catch (Exception $e) {
            // ignore and return nulls
        }
        return $out;
    }

    /**
     * Determine if coupon applies to given cart items and compute the applicable subtotal.
     * Cart items format: [ ['p_id'=>int,'category_id'=>int|null,'boutique'=>int|name,'subtotal'=>float], ... ]
     * Returns ['applicable'=>bool,'applicable_subtotal'=>float,'matched_items'=>array]
     */
    protected function applicableSubtotal(array $coupon, array $cartItems): array {
        $appliesTo = $coupon['applies_to'] ?? 'all';
        $targets = $this->parseTargetIds($coupon);
        $matched = [];
        $subtotal = 0.0;

        foreach ($cartItems as $it) {
            $include = false;
            if ($appliesTo === 'all') {
                $include = true;
            } elseif ($appliesTo === 'products') {
                if (in_array((int)($it['p_id'] ?? 0), $targets, true)) $include = true;
            } elseif ($appliesTo === 'categories') {
                // category_id should be provided in cart items for category matching
                if (!empty($it['category_id']) && in_array((int)$it['category_id'], $targets, true)) $include = true;
            } elseif ($appliesTo === 'boutiques') {
                // targets are expected to be boutique IDs
                $b = $it['boutique'] ?? null;
                if ($b === null) { $include = false; }
                else {
                    if (is_numeric($b)) {
                        if (in_array((int)$b, $targets, true)) $include = true;
                    } else {
                        // resolve name(s) to ids once
                        static $resolved = null;
                        if ($resolved === null) {
                            // collect all boutique names from cartItems
                            $names = [];
                            foreach ($cartItems as $ci) {
                                if (isset($ci['boutique']) && !is_numeric($ci['boutique']) && $ci['boutique'] !== '') $names[] = $ci['boutique'];
                            }
                            $resolved = $this->resolveBoutiqueNamesToIds($names);
                        }
                        $mapped = isset($resolved[$b]) ? $resolved[$b] : null;
                        if ($mapped !== null && in_array((int)$mapped, $targets, true)) $include = true;
                    }
                }
            }
            if ($include) {
                $matched[] = $it;
                $subtotal += floatval($it['subtotal'] ?? 0);
            }
        }

        return ['applicable' => !empty($matched), 'applicable_subtotal' => round($subtotal,2), 'matched_items' => $matched];
    }

    /**
     * Preview a coupon against the current cart and customer. Returns an array with:
     * - ok: bool
     * - error: string (when ok=false)
     * - discount: float
     * - coupon: raw coupon row
     * - meta: {stackable, combinable_with_points, auto_apply, min_required, min_remaining}
     */
    public function previewCoupon(string $code, array $cartItems, ?int $customerId = null) : array {
        $coupon = $this->getActiveCouponByCode($code);
        if (!$coupon) return ['ok'=>false,'error'=>'CODE PROMO invalide ou inactif.'];

        // Date checks
        if (!empty($coupon['valid_from']) && strtotime($coupon['valid_from']) > time()) return ['ok'=>false,'error'=>'Coupon pas encore actif.'];
        if (!empty($coupon['valid_until']) && strtotime($coupon['valid_until']) < time()) return ['ok'=>false,'error'=>'Coupon expiré.'];

        // If coupon is scoped to a boutique (boutique_id not null/0), filter cart items to that boutique only
        if (!empty($coupon['boutique_id'])) {
            $filtered = [];
            $couponBoutiqueId = (int)$coupon['boutique_id'];
            $couponBoutiqueName = null;
            // attempt to fetch boutique name once to allow matching by name too
            try {
                $stmtB = $this->pdo->prepare("SELECT boutique_name, nom_boutique FROM tbl_boutiques WHERE boutique_id = ? OR id = ? LIMIT 1");
                $stmtB->execute([$couponBoutiqueId, $couponBoutiqueId]);
                if ($rB = $stmtB->fetch(PDO::FETCH_ASSOC)) {
                    $couponBoutiqueName = $rB['boutique_name'] ?? $rB['nom_boutique'] ?? null;
                }
            } catch (Exception $e) {
                // ignore - we'll match only by numeric id if name lookup fails
            }

            foreach ($cartItems as $it) {
                $b = $it['boutique'] ?? null;
                if ($b === null) continue;
                if (is_numeric($b)) {
                    if ((int)$b === $couponBoutiqueId) $filtered[] = $it;
                } else {
                    if ($couponBoutiqueName !== null && strval($b) === strval($couponBoutiqueName)) $filtered[] = $it;
                }
            }

            if (empty($filtered)) {
                return ['ok'=>false,'error'=>"Ce coupon s'applique uniquement aux articles d'une boutique spécifique."];
            }

            $cartItems = $filtered;
        }

        $app = $this->applicableSubtotal($coupon, $cartItems);
        if (!$app['applicable']) return ['ok'=>false,'error'=>'Ce coupon ne s\'applique à aucun article du panier.'];

        // min purchase
        $min = floatval($coupon['min_purchase'] ?? 0.0);
        if ($app['applicable_subtotal'] < $min) {
            return ['ok'=>false,'error'=>'Montant minimum non atteint.','min_required'=>$min,'min_remaining'=>round(max(0,$min - $app['applicable_subtotal']),2)];
        }

        // global max uses
        if (!is_null($coupon['max_uses']) && (int)$coupon['max_uses'] > 0) {
            if ((int)($coupon['uses_count'] ?? 0) >= (int)$coupon['max_uses']) return ['ok'=>false,'error'=>'Coupon épuisé.'];
        }

        // per-customer uses
        if (!is_null($coupon['max_uses_per_customer']) && $customerId) {
            $stmt = $this->pdo->prepare("SELECT COUNT(*) as cnt FROM tbl_coupon_usage WHERE coupon_id = ? AND customer_id = ?");
            $stmt->execute([(int)$coupon['id'], $customerId]);
            $r = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($r && (int)$r['cnt'] >= (int)$coupon['max_uses_per_customer']) return ['ok'=>false,'error'=>'Limite d\'utilisation atteinte pour ce coupon.'];
        }

        // compute discount
        $type = strtolower($coupon['coupon_type'] ?? 'fixed');
        $type = ($type === 'percentage' || $type === 'percent') ? 'percent' : 'fixed';
        $value = floatval($coupon['discount_value'] ?? 0);
        $discount = 0.0;

        if ($type === 'percent') {
            $discount = ($app['applicable_subtotal'] * $value) / 100.0;
            if (!empty($coupon['max_discount'])) $discount = min($discount, floatval($coupon['max_discount']));
        } else { // fixed
            $discount = min($value, $app['applicable_subtotal']);
        }

        $discount = round($discount,2);

        return [
            'ok' => true,
            'discount' => $discount,
            'coupon' => $coupon,
            'meta' => [
                'stackable' => (bool)$coupon['stackable'],
                'combinable_with_points' => (bool)$coupon['combinable_with_points'],
                'auto_apply' => (bool)$coupon['auto_apply'],
                'min_required' => $min,
                'min_remaining' => round(max(0,$min - $app['applicable_subtotal']),2),
                'applicable_subtotal' => $app['applicable_subtotal']
            ],
            'matched_items' => $app['matched_items']
        ];
    }

    /**
     * Atomically commit coupon usage when an order is finalized.
     * Performs checks under lock, inserts into tbl_coupon_usage and increments uses_count.
     * Returns ['ok'=>true] or ['ok'=>false,'error'=>string]
     */
    public function commitCouponUsageAtomic(int $couponId, ?int $customerId, ?int $orderId, ?int $boutiqueId, float $discountAmount, float $orderTotal) : array {
        try {
            $this->pdo->beginTransaction();

            // Lock and re-check limits
            $stmt = $this->pdo->prepare("SELECT id, max_uses, uses_count, max_uses_per_customer FROM tbl_coupons WHERE id = ? FOR UPDATE");
            $stmt->execute([$couponId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$row) { $this->pdo->rollBack(); return ['ok'=>false,'error'=>'Coupon introuvable']; }

            if (!is_null($row['max_uses']) && $row['max_uses'] !== '' && (int)$row['max_uses'] > 0) {
                if ((int)$row['uses_count'] >= (int)$row['max_uses']) { $this->pdo->rollBack(); return ['ok'=>false,'error'=>'Coupon épuisé']; }
            }

            if (!is_null($row['max_uses_per_customer']) && (int)$row['max_uses_per_customer'] > 0 && $customerId) {
                $stmt2 = $this->pdo->prepare("SELECT COUNT(*) as cnt FROM tbl_coupon_usage WHERE coupon_id = ? AND customer_id = ?");
                $stmt2->execute([$couponId, $customerId]);
                $r2 = $stmt2->fetch(PDO::FETCH_ASSOC);
                if ($r2 && (int)$r2['cnt'] >= (int)$row['max_uses_per_customer']) { $this->pdo->rollBack(); return ['ok'=>false,'error'=>'Limite client atteinte']; }
            }

            // insert usage
            $ins = $this->pdo->prepare("INSERT INTO tbl_coupon_usage (coupon_id, customer_id, order_id, boutique_id, discount_amount, order_total, used_at) VALUES (?, ?, ?, ?, ?, ?, NOW())");
            $ins->execute([$couponId, $customerId, $orderId, $boutiqueId, $discountAmount, $orderTotal]);

            // increment uses_count
            $upd = $this->pdo->prepare("UPDATE tbl_coupons SET uses_count = IFNULL(uses_count,0) + 1 WHERE id = ?");
            $upd->execute([$couponId]);

            $this->pdo->commit();
            return ['ok'=>true];
        } catch (Exception $e) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            return ['ok'=>false,'error'=>'Erreur lors de l\'enregistrement du coupon: '.$e->getMessage()];
        }
    }
}































































