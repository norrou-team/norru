
<?php
/**
 * LoyaltyManager
 *
 * Manages customer points: retrieve balance, calculate points earned,
 * add points, and spend points. Uses transactions for consistency.
 */
class LoyaltyManager {
    /** @var \PDO */
    protected $pdo;

    public function __construct(PDO $pdo){
        $this->pdo = $pdo;
    }

    /**
     * Get current points balance for a customer and boutique.
     * If $boutiqueId is null, returns global balance (sum across boutiques).
     */
    public function getPoints(int $customerId, ?int $boutiqueId = null){
        if ($boutiqueId === null) {
            $stmt = $this->pdo->prepare("SELECT COALESCE(SUM(points_balance),0) as points_balance FROM tbl_loyalty_points WHERE customer_id = ?");
            $stmt->execute([$customerId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row ? (int)$row['points_balance'] : 0;
        }

        $stmt = $this->pdo->prepare("SELECT points_balance FROM tbl_loyalty_points WHERE customer_id = ? AND boutique_id = ? LIMIT 1");
        $stmt->execute([$customerId, $boutiqueId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            // initialize row if missing
            $this->pdo->prepare("INSERT INTO tbl_loyalty_points (customer_id, boutique_id, points_balance) VALUES (?, ?, 0)")->execute([$customerId, $boutiqueId]);
            return 0;
        }
        return (int)$row['points_balance'];
    }

    /**
     * Returns conversion rate: points per currency unit (points per 1 currency)
     * Default falls back to 0.01 (1 point = 0.01 currency).
     */
    public function getConversionRate(): float{
        try {
            $stmt = $this->pdo->prepare("SELECT points_per_currency FROM tbl_loyalty_programs WHERE is_active = 1 LIMIT 1");
            $stmt->execute();
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row && isset($row['points_per_currency'])) {
                return floatval($row['points_per_currency']);
            }
            return 0.01;
        } catch (Exception $e) {
            // If the column doesn't exist or query fails, log and fallback to default conversion
            error_log('LoyaltyManager::getConversionRate DB error: ' . $e->getMessage());
            return 0.01;
        }
    }

    /**
     * Calculate points earned for a monetary amount in a boutique.
     */
    public function calcPointsEarned(float $amount, int $boutiqueId): int{
        $stmt = $this->pdo->prepare("SELECT points_per_currency FROM tbl_loyalty_programs WHERE boutique_id = ? AND is_active = 1 LIMIT 1");
        $stmt->execute([$boutiqueId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        $ppc = $row ? floatval($row['points_per_currency']) : 1.0;
        return (int)floor($amount * $ppc);
    }

    /**
     * Add points to customer balance (use transaction). Records a transaction row.
     */
    public function addPoints(int $customerId, int $boutiqueId, int $points, ?int $orderId = null, string $reason = ''): bool{
        if ($points <= 0) return false;
        try {
            $this->pdo->beginTransaction();
            $this->pdo->prepare("INSERT INTO tbl_loyalty_points (customer_id,boutique_id,points_balance,points_earned) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE points_balance = points_balance + VALUES(points_balance), points_earned = points_earned + VALUES(points_earned)")
                ->execute([$customerId,$boutiqueId,$points,$points]);

            $this->pdo->prepare("INSERT INTO tbl_loyalty_transactions (customer_id,boutique_id,order_id,transaction_type,points,description,created_at) VALUES (?, ?, ?, 'earn', ?, ?, NOW())")
                ->execute([$customerId,$boutiqueId,$orderId,$points,$reason]);

            $this->pdo->commit();
            return true;
        } catch (Exception $e){
            $this->pdo->rollBack();
            throw $e;
        }
    }

    /**
     * Spend points from customer balance (transactional). Returns true on success.
     */
    public function spendPoints(int $customerId, int $boutiqueId, int $points, string $reason = '', ?int $orderId = null): bool{
        if ($points <= 0) return false;

        try {
            $this->pdo->beginTransaction();
            $current = $this->getPoints($customerId, $boutiqueId);
            if ($points > $current) {
                $this->pdo->rollBack();
                return false;
            }

            $this->pdo->prepare("UPDATE tbl_loyalty_points SET points_balance = points_balance - ?, points_spent = points_spent + ? WHERE customer_id = ? AND boutique_id = ?")
                ->execute([$points,$points,$customerId,$boutiqueId]);

            $this->pdo->prepare("INSERT INTO tbl_loyalty_transactions (customer_id,boutique_id,order_id,transaction_type,points,description,created_at) VALUES (?, ?, ?, 'spend', ?, ?, NOW())")
                ->execute([$customerId,$boutiqueId,$orderId,$points,$reason]);

            $this->pdo->commit();
            return true;
        } catch (Exception $e){
            $this->pdo->rollBack();
            throw $e;
        }
    }
}
