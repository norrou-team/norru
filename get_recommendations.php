<?php
$pdo = new PDO(
    "mysql:host=localhost;dbname=kimrah;charset=utf8mb4",
    "root",
    "",
    [PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
);

$cust_id = $_SESSION['customer']['cust_id'] ?? null;
$session_id = session_id();

$sql = "
SELECT p.*
FROM tbl_recommendations r
JOIN tbl_product p ON p.p_id = r.product_id
WHERE
    (r.cust_id = :cust_id OR r.session_id = :session_id)
    AND r.recommendation_type = 'personalized'
ORDER BY r.rank_position ASC
LIMIT 12
";

$stmt = $pdo->prepare($sql);
$stmt->execute([
    'cust_id' => $cust_id,
    'session_id' => $session_id
]);

$products = $stmt->fetchAll();
 ?>
 