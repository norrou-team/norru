<?php
ob_start();
session_start();
include("../../admin/inc/config.php");
include("../../admin/inc/functions.php");
// Getting all language variables into array as global variable
$i=1;
$statement = $pdo->prepare("SELECT * FROM tbl_language");
$statement->execute();
$result = $statement->fetchAll(PDO::FETCH_ASSOC);							
foreach ($result as $row) {
	define('LANG_VALUE_'.$i,$row['lang_value']);
	$i++;
}
?>
<?php
if( !isset($_REQUEST['msg']) ) {
	if(empty($_POST['transaction_info'])) {
		header('location: ../../checkout.php');
	} else {
		$payment_date = date('Y-m-d H:i:s');
	    $payment_id = time();

	    $statement = $pdo->prepare("INSERT INTO tbl_payment (   
	                            customer_id,
	                            customer_name,
	                            customer_email,
	                            payment_date,
	                            txnid, 
	                            paid_amount,
	                            card_number,
	                            card_cvv,
	                            card_month,
	                            card_year,
	                            bank_transaction_info,
	                            payment_method,
	                            payment_status,
	                            shipping_status,
	                            payment_id
	                        ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
	    $statement->execute(array(
	                            $_SESSION['customer']['cust_id'],
	                            $_SESSION['customer']['cust_name'],
	                            $_SESSION['customer']['cust_email'],
	                            $payment_date,
	                            '',
	                            $_POST['amount'],
	                            '', 
	                            '',
	                            '', 
	                            '',
	                            $_POST['transaction_info'],
	                            'Bank Deposit',
	                            'Pending',
	                            'Pending',
	                            $payment_id
	                        ));

	    $i=0;
	    foreach($_SESSION['cart_p_id'] as $key => $value) 
	    {
	        $i++;
	        $arr_cart_p_id[$i] = $value;
	    }

	    $i=0;
	    foreach($_SESSION['cart_p_name'] as $key => $value) 
	    {
	        $i++;
	        $arr_cart_p_name[$i] = $value;
	    }

	    $i=0;
	    foreach($_SESSION['cart_size_name'] as $key => $value) 
	    {
	        $i++;
	        $arr_cart_size_name[$i] = $value;
	    }

	    $i=0;
	    foreach($_SESSION['cart_color_name'] as $key => $value) 
	    {
	        $i++;
	        $arr_cart_color_name[$i] = $value;
	    }

	    $i=0;
	    foreach($_SESSION['cart_p_qty'] as $key => $value) 
	    {
	        $i++;
	        $arr_cart_p_qty[$i] = $value;
	    }
	      $i=0;
                        foreach($_SESSION['cart_p_boutiques'] as $key => $value) 
                        {
                            $i++;
                            $arr_nom_boutique[$i] = $value;
                        }

	    $i=0;
	    foreach($_SESSION['cart_p_current_price'] as $key => $value) 
	    {
	        $i++;
	        $arr_cart_p_current_price[$i] = $value;
	    }

	    $i=0;
	    $statement = $pdo->prepare("SELECT * FROM tbl_product");
	    $statement->execute();
	    $result = $statement->fetchAll(PDO::FETCH_ASSOC);							
	    foreach ($result as $row) {
	    	$i++;
	    	$arr_p_id[$i] = $row['p_id'];
	    	$arr_p_qty[$i] = $row['p_qty'];
	    }

	    for($i=1;$i<=count($arr_cart_p_name);$i++) {
	        $statement = $pdo->prepare("INSERT INTO tbl_order (
			                user_id,
	                        product_id,
	                        nom_boutique,
	                        product_name,
	                        size, 
	                        color,
	                        quantity, 
	                        unit_price, 
	                        payment_id
	                        ) 
	                        VALUES (?,?,?,?,?,?,?,?,?)");
	        $sql = $statement->execute(array(
				            $_SESSION['customer']['cust_id'],
	                        $arr_cart_p_id[$i],
	                        $arr_nom_boutique[$i],
	                        $arr_cart_p_name[$i],
	                        $arr_cart_size_name[$i],
	                        $arr_cart_color_name[$i],
	                        $arr_cart_p_qty[$i],
	                        $arr_cart_p_current_price[$i],
	                        $payment_id
	                    ));



	        $statement = $pdo->prepare("INSERT INTO tbl_payment_boutique (
	                            nom_boutique,
	                            customer_id,
	                            customer_name,
	                            customer_email,
	                            payment_date,
	                            txnid, 
	                            paid_amount,
	                            card_number,
	                            card_cvv,
	                            card_month,
	                            card_year,
	                            bank_transaction_info,
	                            payment_method,
	                            payment_status,
	                            shipping_status,
	                            payment_id
	                        ) 
	                        VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
	    $statement->execute(array(
	    	                      $arr_nom_boutique[$i],
	                            $_SESSION['customer']['cust_id'],
	                            $_SESSION['customer']['cust_name'],
	                            $_SESSION['customer']['cust_email'],
	                            $payment_date,
	                            '',
								$arr_cart_p_current_price[$i], /* $_POST['amount'],*/
	                            '', 
	                            '',
	                            '', 
	                            '',
	                            $_POST['transaction_info'],
	                            'Bank Deposit',
	                            'Pending',
	                            'Pending',
	                            $payment_id
	                        ));




	        // Update the stock
            for($j=1;$j<=count($arr_p_id);$j++)
            {
                if($arr_p_id[$j] == $arr_cart_p_id[$i]) 
                {
                    $current_qty = $arr_p_qty[$j];
                    break;
                }
            }
            $final_quantity = $current_qty - $arr_cart_p_qty[$i];
            $statement = $pdo->prepare("UPDATE tbl_product SET p_qty=? WHERE p_id=?");
            $statement->execute(array($final_quantity,$arr_cart_p_id[$i]));
            
	    }

		// --- Persist coupon usage and loyalty actions (if previews exist) ---
		// Load managers
		try {
			require_once __DIR__ . '/../../includes/CouponManager.php';
			require_once __DIR__ . '/../../includes/LoyaltyManager.php';

			$customerId = $_SESSION['customer']['cust_id'] ?? null;
			$order_total = floatval($_POST['amount'] ?? 0);

			// Commit coupon usage preview (applied via AJAX earlier)
			if (!empty($_SESSION['applied_coupon_preview']) && $customerId) {
				$cp = $_SESSION['applied_coupon_preview'];
				$cMgr = new CouponManager($pdo);
				$couponId = isset($cp['coupon_id']) ? (int)$cp['coupon_id'] : null;
				$discount = floatval($cp['discount'] ?? 0);
				$boutiqueForCoupon = isset($cp['meta']['boutique_id']) ? $cp['meta']['boutique_id'] : null;
				if ($couponId) {
					try {
						// Use atomic commit which re-checks limits under a DB lock
						$commitRes = $cMgr->commitCouponUsageAtomic($couponId, $customerId, $payment_id, $boutiqueForCoupon, $discount, $order_total);
						if (!$commitRes['ok']) {
							// store an error to show to user/admin later; do not abort payment flow here
							error_log('Coupon commit failed: ' . ($commitRes['error'] ?? 'unknown'));
							$_SESSION['coupon_commit_error'] = $commitRes['error'] ?? 'Erreur lors de l\'application du coupon';
						}
					} catch (Exception $e) {
						error_log('Failed to commit coupon usage: ' . $e->getMessage());
						$_SESSION['coupon_commit_error'] = 'Erreur interne lors de l\'enregistrement du coupon';
					}
				}
				// remove preview regardless to avoid replays
				unset($_SESSION['applied_coupon_preview']);
			}

			// Commit points preview (spend) and award earned points per boutique
			if ($customerId) {
				$lMgr = new LoyaltyManager($pdo);
				if (!empty($_SESSION['applied_points_preview'])) {
					$pp = $_SESSION['applied_points_preview'];
					$points_used = (int)($pp['points_used'] ?? 0);
					$boutiqueForSpend = isset($pp['boutique_id']) ? $pp['boutique_id'] : null;
					if ($points_used > 0) {
						try {
							$lMgr->spendPoints($customerId, $boutiqueForSpend, $points_used, "Points utilisés commande $payment_id", $payment_id);
						} catch (Exception $e) {
							error_log('Failed to spend points: ' . $e->getMessage());
						}
					}
					unset($_SESSION['applied_points_preview']);
				}

				// Award points per boutique based on totals
				$boutique_totals = [];
				for ($k = 1; $k <= count($arr_cart_p_name); $k++) {
					$bn = $arr_nom_boutique[$k] ?? '';
					$line_total = floatval(($arr_cart_p_current_price[$k] ?? 0) * ($arr_cart_p_qty[$k] ?? 0));
					if ($bn === '') continue;
					if (!isset($boutique_totals[$bn])) $boutique_totals[$bn] = 0.0;
					$boutique_totals[$bn] += $line_total;
				}

				foreach ($boutique_totals as $boutique_name => $amount) {
					if ($amount <= 0) continue;
					// resolve boutique id
					$stmt = $pdo->prepare("SELECT id FROM tbl_boutiques WHERE boutique_name = ? LIMIT 1");
					$stmt->execute([$boutique_name]);
					$row = $stmt->fetch(PDO::FETCH_ASSOC);
					$b_id = $row ? (int)$row['id'] : null;
					if (!$b_id) continue;
					try {
						$points = $lMgr->calcPointsEarned($amount, $b_id);
						if ($points > 0) {
							$lMgr->addPoints($customerId, $b_id, $points, $payment_id, "Points gagnés commande $payment_id");
						}
					} catch (Exception $e) {
						error_log('Failed to add points: ' . $e->getMessage());
					}
				}
			}
		} catch (Exception $e) {
			error_log('Loyalty/Coupon commit error: ' . $e->getMessage());
		}

		unset($_SESSION['cart_p_id']);
	    unset($_SESSION['cart_size_id']);
	    unset($_SESSION['cart_size_name']);
	    unset($_SESSION['cart_color_id']);
	    unset($_SESSION['cart_color_name']);
	    unset($_SESSION['cart_p_qty']);
	    unset($_SESSION['cart_p_current_price']);
	    unset($_SESSION['cart_p_boutiques']);
	    unset($_SESSION['cart_p_name']);
	    unset($_SESSION['cart_p_featured_photo']);

	    header('location: ../../payment_success.php');
	}
}
?>