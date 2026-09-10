<?php require_once('header.php'); ?>

<section class="content-header">
	<h1>Tableau de bord</h1>
</section>

<?php




/*
	$querys = "
	SELECT * FROM tbl_customer_message_privee 
	WHERE boutique_id = '$from_user_id'  
	AND vues = '1'
	";
	$statements = $pdo->prepare($querys);
	$statements->execute();

	var_dump($counts);
	$counts = $statements->rowCount();
	$output = '';
	if($counts > 0)
	{
		$output = '<span class="label label-success">'.$counts.'</span>';
	}
	return $output; */


$id_boutique= $_GET['id'];

$count_message = $pdo->prepare("SELECT * FROM tbl_customer_message_privee WHERE boutique_id='$id_boutique' AND vues = '1'");
$count_message->execute();
$total_message = $count_message->rowCount();

 

$statement = $pdo->prepare("SELECT * FROM tbl_top_category");
$statement->execute();
$total_top_category = $statement->rowCount();

$statement = $pdo->prepare("SELECT * FROM tbl_mid_category");
$statement->execute();
$total_mid_category = $statement->rowCount();

$statement = $pdo->prepare("SELECT * FROM tbl_end_category");
$statement->execute();
$total_end_category = $statement->rowCount();

$statement = $pdo->prepare("SELECT * FROM tbl_product WHERE nom_boutique='$get_boutique'");
$statement->execute();
$total_product = $statement->rowCount();

//$statement = $pdo->prepare("SELECT * FROM tbl_customer WHERE cust_status='1'");
//$statement->execute();
//$total_customers = $statement->rowCount();

$get_boutique= $_GET['boutique'];			
$i=0;
$statements = $pdo->prepare("SELECT * FROM tbl_boutiques WHERE nom_boutique='$get_boutique'");
$statements->execute();
$boutique = $statements->fetch();


$statements = $pdo->prepare("SELECT * FROM follow WHERE id_following=?");
$statements->execute([$boutique['id']]);
$total_subscriber = $statements->rowCount();

$statement = $pdo->prepare("SELECT * FROM tbl_subscriber WHERE subs_active='1'");
$statement->execute();
//$total_subscriber = $statement->rowCount();

$statement = $pdo->prepare("SELECT * FROM tbl_shipping_cost");
$statement->execute();
$available_shipping = $statement->rowCount();

$statement = $pdo->prepare("SELECT * FROM tbl_payment_boutique WHERE payment_status=? AND nom_boutique=?");
$statement->execute(array('Completed',$get_boutique));
$total_order_completed = $statement->rowCount();

$statement = $pdo->prepare("SELECT * FROM tbl_payment_boutique WHERE shipping_status=? AND nom_boutique=?");
$statement->execute(array('Completed',$get_boutique));
$total_shipping_completed = $statement->rowCount();

$statement = $pdo->prepare("SELECT * FROM tbl_payment_boutique WHERE payment_status=? AND nom_boutique=?");
$statement->execute(array('Pending',$get_boutique));
$total_order_pending = $statement->rowCount();

$statement = $pdo->prepare("SELECT * FROM tbl_payment_boutique WHERE payment_status=? AND shipping_status=? AND nom_boutique=?");
$statement->execute(array('Completed','Pending',$get_boutique));
$total_order_complete_shipping_pending = $statement->rowCount();



// Fetch data for sales, views, and other activities
$statement = $pdo->prepare("
    SELECT nom_boutique, SUM(paid_amount) AS total_sales, COUNT(*) AS total_orders, SUM(vues) AS total_views
    FROM tbl_payment_boutique
    GROUP BY nom_boutique
");
$statement->execute();
$stats = $statement->fetchAll(PDO::FETCH_ASSOC);

?>

<section class="content">
<div class="row">
            <div class="col-lg-3 col-xs-6">
              <!-- small box -->
              <div class="small-box bg-primary">
                <div class="inner">
                  <h3><?php echo $total_product; ?></h3>

                  <p>Produits</p>
                </div>
                <div class="icon">
                  <i class="ionicons ion-android-cart"></i>
                </div>
                
              </div>
            </div>
             <!-- ./col -->
            <div class="col-lg-3 col-xs-6">
              <!-- small box -->
              <div class="small-box bg-maroon">
                <div class="inner">
                  <h3><!--<?php 
if ($total_message > 0) {
		echo $total_message;
	}
else{
echo "0";
} ?>-->
	
<?php  
$vue= '0';
$msg = $pdo->prepare('SELECT * FROM `tbl_customer_message_privee` WHERE vues="'.$vue.'" AND cust_id="'.$_GET['id'].'" ');
   $msg->execute();
   $msg_recu= $msg->rowCount();
echo  $msg_recu;?>

</h3>

                  <p>Messages</p>
                </div>
                <div class="icon">
                  <i class="ionicons ion-android-chat"></i>
                </div>
                
              </div>
            </div>
            <!-- ./col -->
            <!-- ./col -->
            <div class="col-lg-3 col-xs-6">
              <!-- small box -->
              <div class="small-box bg-maroon">
                <div class="inner">
                  <h3><?php echo $total_order_pending; ?></h3>

                  <p>Commande en cours</p>
                </div>
                <div class="icon">
                  <i class="ionicons ion-clipboard"></i>
                </div>
                
              </div>
            </div>
            <!-- ./col -->
            <div class="col-lg-3 col-xs-6">
              <!-- small box -->
              <div class="small-box bg-green">
                <div class="inner">
                  <h3><?php echo $total_order_completed; ?></h3>

                  <p>Commandes terminées</p>
                </div>
                <div class="icon">
                  <i class="ionicons ion-android-checkbox-outline"></i>
                </div>
               
              </div>
            </div>
            <!-- ./col -->
            <div class="col-lg-3 col-xs-6">
              <!-- small box -->
              <div class="small-box bg-aqua">
                <div class="inner">
                  <h3><?php echo $total_shipping_completed; ?></h3>

                  <p>Expedition terminée</p>
                </div>
                <div class="icon">
                  <i class="ionicons ion-checkmark-circled"></i>
                </div>
                
              </div>
            </div>
			<!-- ./col -->
			
			<div class="col-lg-3 col-xs-6">
				<!-- small box -->
				<div class="small-box bg-orange">
				  <div class="inner">
					<h3><?php echo $total_order_complete_shipping_pending; ?></h3>
  
					<p>Achats en attente</p>
				  </div>
				  <div class="icon">
					<i class="ionicons ion-load-a"></i>
				  </div>
				  
				</div>
			  </div>

			  <!--<div class="col-lg-3 col-xs-6">
				
				<div class="small-box bg-red">
				  <div class="inner">
					<h3><?php echo $total_customers; ?></h3>
  
					<p>Clients actifs</p>
				  </div>
				  <div class="icon">
					<i class="ionicons ion-person-stalker"></i>
				  </div>
				  
				</div>
			  </div>-->

			  <div class="col-lg-3 col-xs-6">
				<!-- small box -->
				<div class="small-box bg-yellow">
				  <div class="inner">
					<h3><?php echo $total_subscriber; ?></h3>
  
					<p>Abonné</p>
				  </div>
				  <div class="icon">
					<i class="ionicons ion-person-add"></i>
				  </div>
				  
				</div>
			  </div>

			  <!--<div class="col-lg-3 col-xs-6">
			
				<div class="small-box bg-teal">
				  <div class="inner">
					<h3><?php echo $available_shipping; ?></h3>
  
					<p>Achats disponibles</p>
				  </div>
				  <div class="icon">
					<i class="ionicons ion-location"></i>
				  </div>
				  
				</div>
			  </div>-->

			  <div class="col-lg-3 col-xs-6">
				<!-- small box -->
				<div class="small-box bg-olive">
				  <div class="inner">
					<h3><?php echo $total_top_category; ?></h3>
  
					<p>Catégorie supérieure</p>
				  </div>
				  <div class="icon">
					<i class="ionicons ion-arrow-up-b"></i>
				  </div>
				  
				</div>
			  </div>

			  <div class="col-lg-3 col-xs-6">
				<!-- small box -->
				<div class="small-box bg-blue">
				  <div class="inner">
					<h3><?php echo $total_mid_category; ?></h3>
  
					<p>Catégorie moyenne</p>
				  </div>
				  <div class="icon">
					<i class="ionicons ion-android-menu"></i>
				  </div>
				  
				</div>
			  </div>

			  <div class="col-lg-3 col-xs-6">
				<!-- small box -->
				<div class="small-box bg-maroon">
				  <div class="inner">
					<h3><?php echo $total_end_category; ?></h3>
  
					<p>fin Catégorie</p>
				  </div>
				  <div class="icon">
					<i class="ionicons ion-arrow-down-b"></i>
				  </div>
				  
				</div>
			  </div>

		  </div>
		  
</section>

<?php
// Error Reporting Turn On
ini_set('error_reporting', E_ALL);

// Setting up the time zone
date_default_timezone_set('America/Los_Angeles');

// Database Connection Parameters
$dbhost = 'localhost';
$dbname = 'ecommerceweb';
$dbuser = 'root';
$dbpass = '';



try {
    $pdo = new PDO("mysql:host={$dbhost};dbname={$dbname}", $dbuser, $dbpass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $exception) {
    echo "Connection error: " . $exception->getMessage();
}

// Fetching filter parameters
$year = isset($_GET['year']) ? intval($_GET['year']) : date('Y');
$month = isset($_GET['month']) ? intval($_GET['month']) : 0; // 0 means no filter for month
$day = isset($_GET['day']) ? intval($_GET['day']) : 0; // 0 means no filter for day

// Building the query with filters
$query = "SELECT nom_boutique, SUM(paid_amount) AS total_sales, COUNT(*) AS total_orders, SUM(vues) AS total_views
          FROM tbl_payment_boutique
          WHERE YEAR(payment_date) = :year";

$params = ['year' => $year];

if ($month > 0) {
    $query .= " AND MONTH(payment_date) = :month";
    $params['month'] = $month;
}

if ($day > 0) {
    $query .= " AND DAY(payment_date) = :day";
    $params['day'] = $day;
}

$query .= " GROUP BY nom_boutique";

$statement = $pdo->prepare($query);
$statement->execute($params);
$stats = $statement->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard</title>
    <link rel="stylesheet" href="path/to/bootstrap.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .chart-container {
            width: 100%;
            height: 400px;
        }
    </style>
</head>
<body>
    <div class="container">
        <!--<h2>Admin Dashboard</h2>-->
        <div class="row">
            <div class="col-md-12">
                <form method="GET" action="">
                    <div class="form-row">
                        <div class="col-md-4">
                            <label for="year">Year</label>
                            <select class="form-control" id="year" name="year">
                                <?php for ($i = date('Y'); $i >= 2000; $i--): ?>
                                    <option value="<?php echo $i; ?>" <?php echo $i == $year ? 'selected' : ''; ?>><?php echo $i; ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label for="month">Month</label>
                            <select class="form-control" id="month" name="month">
                                <option value="0">All Months</option>
                                <?php for ($i = 1; $i <= 12; $i++): ?>
                                    <option value="<?php echo $i; ?>" <?php echo $i == $month ? 'selected' : ''; ?>><?php echo date('F', mktime(0, 0, 0, $i, 10)); ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label for="day">Day</label>
                            <select class="form-control" id="day" name="day">
                                <option value="0">All Days</option>
                                <?php for ($i = 1; $i <= 31; $i++): ?>
                                    <option value="<?php echo $i; ?>" <?php echo $i == $day ? 'selected' : ''; ?>><?php echo $i; ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                    </div>
                    <div class="form-row mt-3">
                        <div class="col-md-12">
                            <button type="submit" class="btn btn-primary">Filter</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
        <div class="row mt-4">
            <div class="col-md-6">
                <div class="chart-container">
                    <canvas id="salesChart"></canvas>
                </div>
            </div>
            <div class="col-md-6">
                <div class="chart-container">
                    <canvas id="viewsChart"></canvas>
                </div>
            </div>
        </div>
        <div class="row mt-4">
            <div class="col-md-12">
                <h4>Store Statistics</h4>
                <table class="table table-bordered">
                    <thead>
                        <tr>
                            <th>Boutique</th>
                            <th>Total Sales</th>
                            <th>Total Orders</th>
                            <th>Total Views</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($stats as $stat): ?>
                        <tr>
                            <td><?php echo htmlentities($stat['nom_boutique']); ?></td>
                            <td><?php echo htmlentities($stat['total_sales']); ?></td>
                            <td><?php echo htmlentities($stat['total_orders']); ?></td>
                            <td><?php echo htmlentities($stat['total_views']); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        const salesCtx = document.getElementById('salesChart').getContext('2d');
        const viewsCtx = document.getElementById('viewsChart').getContext('2d');

        const salesData = {
            labels: <?php echo json_encode(array_column($stats, 'nom_boutique')); ?>,
            datasets: [{
                label: 'Total Sales',
                data: <?php echo json_encode(array_column($stats, 'total_sales')); ?>,
                backgroundColor: 'rgba(75, 192, 192, 0.2)',
                borderColor: 'rgba(75, 192, 192, 1)',
                borderWidth: 1
            }]
        };

        const viewsData = {
            labels: <?php echo json_encode(array_column($stats, 'nom_boutique')); ?>,
            datasets: [{
                label: 'Total Views',
                data: <?php echo json_encode(array_column($stats, 'total_views')); ?>,
                backgroundColor: 'rgba(153, 102, 255, 0.2)',
                borderColor: 'rgba(153, 102, 255, 1)',
                borderWidth: 1
            }]
        };

        const salesChart = new Chart(salesCtx, {
            type: 'bar',
            data: salesData,
            options: {
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });

        const viewsChart = new Chart(viewsCtx, {
            type: 'bar',
            data: viewsData,
            options: {
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });
    </script>
</body>
</html>


<?php require_once('footer.php'); ?>