<?php
/**
 * Système de Coupons et Fidélité Multi-Boutiques
 * Compatible avec architecture Amazon
 */

class LoyaltyCouponSystem {
    private $pdo;
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
    }
    
    // ========================================================================
    // GESTION DES POINTS DE FIDÉLITÉ
    // ========================================================================
    
    /**
     * Calculer et attribuer des points pour une commande
     */
    public function awardPointsForOrder($customer_id, $order_id, $order_total, $boutique_id) {
        try {
            // Récupérer le programme de fidélité de la boutique
            $stmt = $this->pdo->prepare("
                SELECT points_per_dollar, min_order_for_points, is_active 
                FROM tbl_loyalty_programs 
                WHERE boutique_id = ? AND is_active = 1
            ");
            $stmt->execute([$boutique_id]);
            $program = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$program || $order_total < $program['min_order_for_points']) {
                return ['success' => false, 'message' => 'Commande non éligible aux points'];
            }
            
            // Calculer les points
            $base_points = floor($order_total * $program['points_per_dollar']);
            
            // Appliquer multiplicateur selon tier du client
            $tier_multiplier = $this->getTierMultiplier($customer_id, $boutique_id);
            $points = floor($base_points * $tier_multiplier);
            
            if ($points <= 0) {
                return ['success' => false, 'message' => 'Aucun point à attribuer'];
            }
            
            // Ajouter les points
            $this->addPoints($customer_id, $boutique_id, $points, 'earn', $order_id, 
                "Points gagnés pour la commande #$order_id");
            
            // Vérifier upgrade de tier
            $this->checkAndUpgradeTier($customer_id, $boutique_id);
            
            return [
                'success' => true,
                'points_earned' => $points,
                'base_points' => $base_points,
                'multiplier' => $tier_multiplier
            ];
            
        } catch (Exception $e) {
            error_log("Error awarding points: " . $e->getMessage());
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }
    
    /**
     * Ajouter/retirer des points
     */
    public function addPoints($customer_id, $boutique_id, $points, $type = 'earn', $order_id = null, $description = '') {
        $this->pdo->beginTransaction();
        
        try {
            // Créer ou mettre à jour le solde de points
            $stmt = $this->pdo->prepare("
                INSERT INTO tbl_loyalty_points (customer_id, boutique_id, points_balance, points_earned)
                VALUES (?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE
                    points_balance = points_balance + VALUES(points_balance),
                    points_earned = points_earned + VALUES(points_earned),
                    last_activity = CURRENT_TIMESTAMP
            ");
            $stmt->execute([$customer_id, $boutique_id, $points, $points]);
            
            // Récupérer le nouveau solde
            $stmt = $this->pdo->prepare("
                SELECT points_balance FROM tbl_loyalty_points 
                WHERE customer_id = ? AND boutique_id = ?
            ");
            $stmt->execute([$customer_id, $boutique_id]);
            $balance = $stmt->fetchColumn();
            
            // Enregistrer la transaction
            $expires_at = ($type === 'earn') ? date('Y-m-d H:i:s', strtotime('+1 year')) : null;
            
            $stmt = $this->pdo->prepare("
                INSERT INTO tbl_loyalty_transactions 
                (customer_id, boutique_id, order_id, transaction_type, points, points_balance_after, description, expires_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$customer_id, $boutique_id, $order_id, $type, $points, $balance, $description, $expires_at]);
            
            $this->pdo->commit();
            return ['success' => true, 'new_balance' => $balance];
            
        } catch (Exception $e) {
            $this->pdo->rollBack();
            error_log("Error adding points: " . $e->getMessage());
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }
    
    /**
     * Utiliser des points pour une réduction
     */
    public function spendPoints($customer_id, $boutique_id, $points, $order_id = null) {
        $balance = $this->getPointsBalance($customer_id, $boutique_id);
        
        if ($balance < $points) {
            return ['success' => false, 'message' => 'Solde de points insuffisant'];
        }
        
        // Déduire les points
        $result = $this->addPoints($customer_id, $boutique_id, -$points, 'spend', $order_id, 
            "Utilisation de $points points pour commande #$order_id");
        
        return $result;
    }
    
    /**
     * Obtenir le solde de points d'un client pour une boutique
     */
    public function getPointsBalance($customer_id, $boutique_id) {
        $stmt = $this->pdo->prepare("
            SELECT points_balance FROM tbl_loyalty_points 
            WHERE customer_id = ? AND boutique_id = ?
        ");
        $stmt->execute([$customer_id, $boutique_id]);
        return (int)$stmt->fetchColumn();
    }
    
    /**
     * Obtenir tous les soldes de points d'un client (toutes boutiques)
     */
    public function getAllPointsBalances($customer_id) {
        $stmt = $this->pdo->prepare("
            SELECT lp.*, b.nom_boutique, b.logo 
            FROM tbl_loyalty_points lp
            JOIN tbl_boutiques b ON lp.boutique_id = b.id
            WHERE lp.customer_id = ? AND lp.points_balance > 0
            ORDER BY lp.points_balance DESC
        ");
        $stmt->execute([$customer_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Historique des transactions de points
     */
    public function getPointsHistory($customer_id, $boutique_id = null, $limit = 50) {
        $sql = "
            SELECT lt.*, b.nom_boutique 
            FROM tbl_loyalty_transactions lt
            LEFT JOIN tbl_boutiques b ON lt.boutique_id = b.id
            WHERE lt.customer_id = ?
        ";
        
        $params = [$customer_id];
        
        if ($boutique_id) {
            $sql .= " AND lt.boutique_id = ?";
            $params[] = $boutique_id;
        }
        
        $sql .= " ORDER BY lt.created_at DESC LIMIT ?";
        $params[] = $limit;
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // ========================================================================
    // GESTION DES TIERS (NIVEAUX)
    // ========================================================================
    
    /**
     * Obtenir le multiplicateur de points selon le tier
     */
    private function getTierMultiplier($customer_id, $boutique_id) {
        $stmt = $this->pdo->prepare("
            SELECT tier_level FROM tbl_loyalty_points 
            WHERE customer_id = ? AND boutique_id = ?
        ");
        $stmt->execute([$customer_id, $boutique_id]);
        $tier = $stmt->fetchColumn() ?: 'bronze';
        
        $stmt = $this->pdo->prepare("
            SELECT points_multiplier FROM tbl_loyalty_tiers 
            WHERE (boutique_id = ? OR boutique_id IS NULL) AND tier_level = ?
            ORDER BY boutique_id DESC LIMIT 1
        ");
        $stmt->execute([$boutique_id, $tier]);
        return (float)($stmt->fetchColumn() ?: 1.0);
    }
    
    /**
     * Vérifier et upgrader le tier si nécessaire
     */
    private function checkAndUpgradeTier($customer_id, $boutique_id) {
        $stmt = $this->pdo->prepare("
            SELECT points_earned, tier_level FROM tbl_loyalty_points 
            WHERE customer_id = ? AND boutique_id = ?
        ");
        $stmt->execute([$customer_id, $boutique_id]);
        $data = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$data) return;
        
        $current_tier = $data['tier_level'];
        $total_points = $data['points_earned'];
        
        // Trouver le tier approprié
        $stmt = $this->pdo->prepare("
            SELECT tier_level, tier_name FROM tbl_loyalty_tiers 
            WHERE (boutique_id = ? OR boutique_id IS NULL) 
            AND min_points <= ?
            ORDER BY boutique_id DESC, min_points DESC 
            LIMIT 1
        ");
        $stmt->execute([$boutique_id, $total_points]);
        $new_tier_data = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($new_tier_data && $new_tier_data['tier_level'] !== $current_tier) {
            // Upgrade!
            $stmt = $this->pdo->prepare("
                UPDATE tbl_loyalty_points 
                SET tier_level = ? 
                WHERE customer_id = ? AND boutique_id = ?
            ");
            $stmt->execute([$new_tier_data['tier_level'], $customer_id, $boutique_id]);
            
            // Notification
            $this->createNotification($customer_id, $boutique_id, 'tier_upgrade',
                "Félicitations! Niveau {$new_tier_data['tier_name']}",
                "Vous avez atteint le niveau {$new_tier_data['tier_name']} ! Profitez de vos nouveaux avantages."
            );
        }
    }
    
    /**
     * Obtenir les infos du tier actuel
     */
    public function getTierInfo($customer_id, $boutique_id) {
        $stmt = $this->pdo->prepare("
            SELECT lp.tier_level, lp.points_earned, lp.points_balance,
                   lt.tier_name, lt.points_multiplier, lt.discount_percentage, 
                   lt.free_shipping, lt.benefits
            FROM tbl_loyalty_points lp
            JOIN tbl_loyalty_tiers lt ON lp.tier_level = lt.tier_level 
            WHERE lp.customer_id = ? AND lp.boutique_id = ?
            AND (lt.boutique_id = ? OR lt.boutique_id IS NULL)
            ORDER BY lt.boutique_id DESC
            LIMIT 1
        ");
        $stmt->execute([$customer_id, $boutique_id, $boutique_id]);
        $current = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Trouver le prochain tier
        if ($current) {
            $stmt = $this->pdo->prepare("
                SELECT tier_name, min_points FROM tbl_loyalty_tiers 
                WHERE (boutique_id = ? OR boutique_id IS NULL)
                AND min_points > ?
                ORDER BY boutique_id DESC, min_points ASC 
                LIMIT 1
            ");
            $stmt->execute([$boutique_id, $current['points_earned']]);
            $next = $stmt->fetch(PDO::FETCH_ASSOC);
            
            $current['next_tier'] = $next;
            $current['points_to_next'] = $next ? ($next['min_points'] - $current['points_earned']) : 0;
        }
        
        return $current;
    }
    
    // ========================================================================
    // GESTION DES COUPONS
    // ========================================================================
    
    /**
     * Valider et appliquer un coupon
     */
    public function validateCoupon($coupon_code, $customer_id, $cart_total, $boutique_id, $cart_items = []) {
        $stmt = $this->pdo->prepare("
            SELECT * FROM tbl_coupons 
            WHERE coupon_code = ? AND is_active = 1
            AND (valid_from IS NULL OR valid_from <= NOW())
            AND (valid_until IS NULL OR valid_until >= NOW())
            AND (boutique_id IS NULL OR boutique_id = ?)
        ");
        $stmt->execute([strtoupper($coupon_code), $boutique_id]);
        $coupon = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$coupon) {
            return ['valid' => false, 'message' => 'Coupon invalide ou expiré'];
        }
        
        // Vérifier minimum d'achat
        if ($cart_total < $coupon['min_purchase']) {
            return [
                'valid' => false, 
                'message' => "Minimum d'achat: " . number_format($coupon['min_purchase'], 2) . "€"
            ];
        }
        
        // Vérifier nombre d'utilisations
        if ($coupon['max_uses'] && $coupon['uses_count'] >= $coupon['max_uses']) {
            return ['valid' => false, 'message' => 'Ce coupon a atteint sa limite d\'utilisation'];
        }
        
        // Vérifier utilisation par client
        $stmt = $this->pdo->prepare("
            SELECT COUNT(*) FROM tbl_coupon_usage 
            WHERE coupon_id = ? AND customer_id = ?
        ");
        $stmt->execute([$coupon['id'], $customer_id]);
        $customer_uses = $stmt->fetchColumn();
        
        if ($customer_uses >= $coupon['max_uses_per_customer']) {
            return ['valid' => false, 'message' => 'Vous avez déjà utilisé ce coupon'];
        }
        
        // Calculer la réduction
        $discount = $this->calculateDiscount($coupon, $cart_total, $cart_items);
        
        return [
            'valid' => true,
            'coupon' => $coupon,
            'discount' => $discount,
            'message' => 'Coupon appliqué avec succès!'
        ];
    }
    
    /**
     * Calculer le montant de réduction d'un coupon
     */
    private function calculateDiscount($coupon, $cart_total, $cart_items = []) {
        $discount = 0;
        
        switch ($coupon['coupon_type']) {
            case 'percentage':
                $discount = $cart_total * ($coupon['discount_value'] / 100);
                if ($coupon['max_discount']) {
                    $discount = min($discount, $coupon['max_discount']);
                }
                break;
                
            case 'fixed':
                $discount = min($coupon['discount_value'], $cart_total);
                break;
                
            case 'free_shipping':
                $discount = 0; // Géré séparément dans le checkout
                break;
                
            case 'buy_x_get_y':
                // Logic custom selon règles
                break;
                
            case 'points_multiplier':
                $discount = 0; // Multiplier les points, pas de réduction directe
                break;
        }
        
        return round($discount, 2);
    }
    
    /**
     * Enregistrer l'utilisation d'un coupon
     */
    public function recordCouponUsage($coupon_id, $customer_id, $order_id, $boutique_id, $discount_amount, $order_total) {
        try {
            $stmt = $this->pdo->prepare("
                INSERT INTO tbl_coupon_usage 
                (coupon_id, customer_id, order_id, boutique_id, discount_amount, order_total)
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$coupon_id, $customer_id, $order_id, $boutique_id, $discount_amount, $order_total]);
            
            // Incrémenter le compteur d'utilisation
            $stmt = $this->pdo->prepare("
                UPDATE tbl_coupons SET uses_count = uses_count + 1 WHERE id = ?
            ");
            $stmt->execute([$coupon_id]);
            
            return ['success' => true];
        } catch (Exception $e) {
            error_log("Error recording coupon usage: " . $e->getMessage());
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }
    
    /**
     * Obtenir les coupons disponibles pour un client
     */
    public function getAvailableCoupons($customer_id, $boutique_id = null) {
        $sql = "
            SELECT c.*, 
                   COALESCE(cu.uses, 0) as customer_uses,
                   b.nom_boutique
            FROM tbl_coupons c
            LEFT JOIN tbl_boutiques b ON c.boutique_id = b.id
            LEFT JOIN (
                SELECT coupon_id, COUNT(*) as uses 
                FROM tbl_coupon_usage 
                WHERE customer_id = ? 
                GROUP BY coupon_id
            ) cu ON c.id = cu.coupon_id
            WHERE c.is_active = 1
            AND (c.valid_from IS NULL OR c.valid_from <= NOW())
            AND (c.valid_until IS NULL OR c.valid_until >= NOW())
            AND (c.boutique_id IS NULL OR c.boutique_id = ?)
            AND (c.max_uses IS NULL OR c.uses_count < c.max_uses)
            AND (cu.uses IS NULL OR cu.uses < c.max_uses_per_customer)
            ORDER BY c.discount_value DESC
        ";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$customer_id, $boutique_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // ========================================================================
    // GESTION DES RÉCOMPENSES
    // ========================================================================
    
    /**
     * Échanger des points contre une récompense
     */
    public function redeemReward($customer_id, $reward_id, $boutique_id) {
        $this->pdo->beginTransaction();
        
        try {
            // Vérifier la récompense
            $stmt = $this->pdo->prepare("
                SELECT * FROM tbl_loyalty_rewards 
                WHERE id = ? AND is_active = 1
                AND (boutique_id IS NULL OR boutique_id = ?)
                AND (stock_quantity IS NULL OR stock_quantity > redeemed_count)
            ");
            $stmt->execute([$reward_id, $boutique_id]);
            $reward = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$reward) {
                throw new Exception("Récompense non disponible");
            }
            
            // Vérifier le solde de points
            $balance = $this->getPointsBalance($customer_id, $boutique_id);
            if ($balance < $reward['points_cost']) {
                throw new Exception("Solde de points insuffisant");
            }
            
            // Déduire les points
            $this->spendPoints($customer_id, $boutique_id, $reward['points_cost']);
            
            // Générer un code coupon si applicable
            $coupon_code = null;
            if ($reward['reward_type'] === 'discount_coupon') {
                $coupon_code = $this->generateRewardCoupon($reward, $customer_id, $boutique_id);
            }
            
            // Enregistrer l'échange
            $expires_at = date('Y-m-d H:i:s', strtotime("+{$reward['valid_days']} days"));
            
            $stmt = $this->pdo->prepare("
                INSERT INTO tbl_reward_redemptions 
                (customer_id, reward_id, boutique_id, points_spent, coupon_code, expires_at)
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $customer_id, $reward_id, $boutique_id, 
                $reward['points_cost'], $coupon_code, $expires_at
            ]);
            
            // Incrémenter compteur
            $stmt = $this->pdo->prepare("
                UPDATE tbl_loyalty_rewards 
                SET redeemed_count = redeemed_count + 1 
                WHERE id = ?
            ");
            $stmt->execute([$reward_id]);
            
            $this->pdo->commit();
            
            // Notification
            $this->createNotification($customer_id, $boutique_id, 'coupon_available',
                "Récompense échangée!",
                "Votre code: $coupon_code. Valide jusqu'au " . date('d/m/Y', strtotime($expires_at))
            );
            
            return [
                'success' => true,
                'coupon_code' => $coupon_code,
                'expires_at' => $expires_at
            ];
            
        } catch (Exception $e) {
            $this->pdo->rollBack();
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }
    
    /**
     * Générer un coupon unique pour une récompense
     */
    private function generateRewardCoupon($reward, $customer_id, $boutique_id) {
        $code = 'REWARD_' . strtoupper(substr(md5(uniqid() . $customer_id), 0, 8));
        
        $stmt = $this->pdo->prepare("
            INSERT INTO tbl_coupons 
            (coupon_code, boutique_id, coupon_type, discount_value, max_uses, max_uses_per_customer, 
             valid_from, valid_until, is_active, description)
            VALUES (?, ?, 'fixed', ?, 1, 1, NOW(), DATE_ADD(NOW(), INTERVAL ? DAY), 1, ?)
        ");
        $stmt->execute([
            $code, $boutique_id, $reward['reward_value'], 
            $reward['valid_days'], "Récompense fidélité: {$reward['reward_name']}"
        ]);
        
        return $code;
    }
    
    /**
     * Obtenir les récompenses disponibles
     */
    public function getAvailableRewards($customer_id, $boutique_id = null) {
        $balance = $this->getPointsBalance($customer_id, $boutique_id);
        
        $sql = "
            SELECT r.*, b.nom_boutique,
                   CASE WHEN r.points_cost <= ? THEN 1 ELSE 0 END as can_afford
            FROM tbl_loyalty_rewards r
            LEFT JOIN tbl_boutiques b ON r.boutique_id = b.id
            WHERE r.is_active = 1
            AND (r.boutique_id IS NULL OR r.boutique_id = ?)
            AND (r.stock_quantity IS NULL OR r.stock_quantity > r.redeemed_count)
            ORDER BY can_afford DESC, r.points_cost ASC
        ";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$balance, $boutique_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // ========================================================================
    // NOTIFICATIONS
    // ========================================================================
    
    /**
     * Créer une notification
     */
    public function createNotification($customer_id, $boutique_id, $type, $title, $message, $action_url = null) {
        $stmt = $this->pdo->prepare("
            INSERT INTO tbl_loyalty_notifications 
            (customer_id, boutique_id, notification_type, title, message, action_url)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        return $stmt->execute([$customer_id, $boutique_id, $type, $title, $message, $action_url]);
    }
    
    /**
     * Obtenir les notifications non lues
     */
    public function getUnreadNotifications($customer_id, $limit = 10) {
        $stmt = $this->pdo->prepare("
            SELECT n.*, b.nom_boutique 
            FROM tbl_loyalty_notifications n
            LEFT JOIN tbl_boutiques b ON n.boutique_id = b.id
            WHERE n.customer_id = ? AND n.is_read = 0
            ORDER BY n.created_at DESC
            LIMIT ?
        ");
        $stmt->execute([$customer_id, $limit]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Marquer notification comme lue
     */
    public function markNotificationRead($notification_id) {
        $stmt = $this->pdo->prepare("
            UPDATE tbl_loyalty_notifications 
            SET is_read = 1 
            WHERE id = ?
        ");
        return $stmt->execute([$notification_id]);
    }
    
    // ========================================================================
    // UTILITAIRES
    // ========================================================================
    
    /**
     * Faire expirer les points anciens
     */
    public function expireOldPoints() {
        $this->pdo->beginTransaction();
        
        try {
            // Trouver les points expirés
            $stmt = $this->pdo->query("
                SELECT customer_id, boutique_id, SUM(points) as expired_points
                FROM tbl_loyalty_transactions
                WHERE transaction_type = 'earn'
                AND expires_at < NOW()
                AND id NOT IN (
                    SELECT reference_code FROM tbl_loyalty_transactions 
                    WHERE transaction_type = 'expire'
                )
                GROUP BY customer_id, boutique_id
            ");
            
            $expired = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            foreach ($expired as $row) {
                $this->addPoints(
                    $row['customer_id'], 
                    $row['boutique_id'], 
                    -$row['expired_points'], 
                    'expire', 
                    null, 
                    "Expiration de {$row['expired_points']} points"
                );
            }
            
            $this->pdo->commit();
            return ['success' => true, 'expired_count' => count($expired)];
            
        } catch (Exception $e) {
            $this->pdo->rollBack();
            error_log("Error expiring points: " . $e->getMessage());
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }
    
    /**
     * Dashboard stats pour une boutique
     */
    public function getBoutiqueStats($boutique_id) {
        $stats = [];
        
        // Total membres
        $stmt = $this->pdo->prepare("
            SELECT COUNT(*) FROM tbl_loyalty_points WHERE boutique_id = ?
        ");
        $stmt->execute([$boutique_id]);
        $stats['total_members'] = $stmt->fetchColumn();
        
        // Points distribués
        $stmt = $this->pdo->prepare("
            SELECT SUM(points_earned) FROM tbl_loyalty_points WHERE boutique_id = ?
        ");
        $stmt->execute([$boutique_id]);
        $stats['total_points_issued'] = $stmt->fetchColumn();
        
        // Coupons utilisés
        $stmt = $this->pdo->prepare("
            SELECT COUNT(*), SUM(discount_amount) 
            FROM tbl_coupon_usage 
            WHERE boutique_id = ?
        ");
        $stmt->execute([$boutique_id]);
        $coupon_data = $stmt->fetch(PDO::FETCH_NUM);
        $stats['coupons_used'] = $coupon_data[0];
        $stats['total_discount_given'] = $coupon_data[1];
        
        // Distribution par tier
        $stmt = $this->pdo->prepare("
            SELECT tier_level, COUNT(*) as count 
            FROM tbl_loyalty_points 
            WHERE boutique_id = ?
            GROUP BY tier_level
        ");
        $stmt->execute([$boutique_id]);
        $stats['tier_distribution'] = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
        
        return $stats;
    }
}
