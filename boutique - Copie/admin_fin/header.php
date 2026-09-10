<?php
ob_start();
session_start();
include("inc/config.php");
include("inc/functions.php");
include("inc/CSRF_Protect.php");
$csrf = new CSRF_Protect();
$error_message = '';
$success_message = '';
$error_message1 = '';
$success_message1 = '';

// Check if the user is logged in or not
//if(!isset($_SESSION['user'])) {
//	header('location: login.php');
//	exit;
//}

if(!isset($_SESSION['customer'])) {
    header('location: '.BASE_URL.'../../../register.php');
    exit;
} else {
    // If customer is logged in, but admin make him inactive, then force logout this user.
    $statement = $pdo->prepare("SELECT * FROM tbl_customer WHERE cust_id=? AND cust_status=?");
    $statement->execute(array($_SESSION['customer']['cust_id'],0));
    $total = $statement->rowCount();
    if($total) {
        header('location: '.BASE_URL.'../../register.php');
        exit;
    }
}
$get_boutique = ($_GET['boutique']);

?>

<!DOCTYPE html>
<html>
<head>
	<meta charset="utf-8">
	<meta http-equiv="X-UA-Compatible" content="IE=edge">
	<title>Admin Panel</title>

	<meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">

	<link rel="stylesheet" href="css/bootstrap.min.css">
	<link rel="stylesheet" href="css/font-awesome.min.css">
	<link rel="stylesheet" href="css/ionicons.min.css">
	<link rel="stylesheet" href="css/datepicker3.css">
	<link rel="stylesheet" href="css/all.css">
	<link rel="stylesheet" href="css/select2.min.css">
	<link rel="stylesheet" href="css/dataTables.bootstrap.css">
	<link rel="stylesheet" href="css/jquery.fancybox.css">
	<link rel="stylesheet" href="css/AdminLTE.min.css">
	<link rel="stylesheet" href="css/_all-skins.min.css">
	<link rel="stylesheet" href="css/on-off-switch.css"/>
	<link rel="stylesheet" href="css/summernote.css">
	<link rel="stylesheet" href="style.css">

</head>

<body class="hold-transition fixed skin-blue sidebar-mini">

	<div class="wrapper">

		<header class="main-header">

			<a href="../index.php?id=<?php echo $_GET['id']; ?> &proprietaire=<?php echo $_GET['proprietaire'];?>&boutique=<?php echo $_GET['boutique']; ?>" class="logo">
				<span class="logo-lg"><?php echo $get_boutique; ?></span>
			</a>

			<nav class="navbar navbar-static-top">
				
				<a href="#" class="sidebar-toggle" data-toggle="offcanvas" role="button">
					<span class="sr-only">Toggle navigation</span>
				</a>

				<span style="float:left;line-height:50px;color:#fff;padding-left:15px;font-size:18px;">Admin Panel</span>
    <!-- Top Bar ... User Inforamtion .. Login/Log out Area-->
				<div class="navbar-custom-menu">
					<ul class="nav navbar-nav">
						<li class="dropdown user user-menu">
							<a href="../../../assets/uploads/profil/<?php echo $_SESSION['customer']['photo']; ?>" class="dropdown-toggle" data-toggle="dropdown">
								<img src="../../../assets/uploads/profil/<?php echo $_SESSION['customer']['photo']; ?>" class="user-image" alt="User Image">
								<span class="hidden-xs"><?php //echo $_SESSION['customer']['cust_name']; ?></span>
							</a>
							<ul class="dropdown-menu">
								<li class="user-footer">
									<div>
										<a href="profile-edit.php" class="btn btn-default btn-flat">Edit Profile</a>
									</div>
									<div>
										<a href="logout.php" class="btn btn-default btn-flat">Log out</a>
									</div>
								</li>
							</ul>
						</li>
					</ul>
				</div>

			</nav>
		</header>

  		<?php $cur_page = substr($_SERVER["SCRIPT_NAME"],strrpos($_SERVER["SCRIPT_NAME"],"/")+1); ?>
<!-- Side Bar to Manage Shop Activities -->
  		<aside class="main-sidebar">
    		<section class="sidebar">
      
      			<ul class="sidebar-menu">

			        <li class="treeview <?php if($cur_page == 'index.php') {echo 'active';} ?>">
			          <a href="index.php?id=<?= $_GET['id']?>&proprietaire=<?php echo $_GET['proprietaire'];?>&&boutique=<?php echo htmlentities($get_boutique);?>">
			            <i class="fa fa-dashboard"></i> <span>Tableau de bord</span>
			          </a>
			        </li>

					
			        <li class="treeview <?php if( ($cur_page == 'settings.php') ) {echo 'active';} ?>">
			          <a href="settings.php?id=<?= $_GET['id']?>&proprietaire=<?php echo $_GET['proprietaire'];?>&&boutique=<?php echo htmlentities($get_boutique);?>">
			            <i class="fa fa-sliders"></i> <span>Paramètres du Boutique</span>
			          </a>
			        </li>

                    <li class="treeview <?php if( ($cur_page == 'size.php') || ($cur_page == 'size-add.php') || ($cur_page == 'size-edit.php') || ($cur_page == 'color.php') || ($cur_page == 'color-add.php') || ($cur_page == 'color-edit.php') || ($cur_page == 'country.php') || ($cur_page == 'country-add.php') || ($cur_page == 'country-edit.php') || ($cur_page == 'shipping-cost.php') || ($cur_page == 'shipping-cost-edit.php') || ($cur_page == 'top-category.php') || ($cur_page == 'top-category-add.php') || ($cur_page == 'top-category-edit.php') || ($cur_page == 'mid-category.php') || ($cur_page == 'mid-category-add.php') || ($cur_page == 'mid-category-edit.php') || ($cur_page == 'end-category.php') || ($cur_page == 'end-category-add.php') || ($cur_page == 'end-category-edit.php') ) {echo 'active';} ?>">
                        <a href="#">
                            <i class="fa fa-cogs"></i>
                            <span>Réglage de la boutique</span>
                            <span class="pull-right-container">
								<i class="fa fa-angle-left pull-right"></i>
							</span>
                        </a>
                        <ul class="treeview-menu">
                            <li><a href="size.php?id=<?= $_GET['id']?>&proprietaire=<?php echo $_GET['proprietaire'];?>&&boutique=<?php echo htmlentities($get_boutique);?>"><i class="fa fa-circle-o"></i> Taille</a></li>
                            <li><a href="color.php?id=<?= $_GET['id']?>&proprietaire=<?php echo $_GET['proprietaire'];?>&&boutique=<?php echo htmlentities($get_boutique);?>"><i class="fa fa-circle-o"></i> Couleur</a></li>
                            <!--<li><a href="country.php?boutique=<?php echo htmlentities($get_boutique);?>"><i class="fa fa-circle-o"></i> Pays</a></li>-->
                            <li><a href="shipping-cost.php?id=<?= $_GET['id']?>&proprietaire=<?php echo $_GET['proprietaire'];?>&&boutique=<?php echo htmlentities($get_boutique);?>"><i class="fa fa-circle-o"></i> Frais d'expetition</a></li>
                            <!--<li><a href="top-category.php?boutique=<?php echo htmlentities($get_boutique);?>"><i class="fa fa-circle-o"></i> Catégorie de haut niveau</a></li>
                            <li><a href="mid-category.php?boutique=<?php echo htmlentities($get_boutique);?>"><i class="fa fa-circle-o"></i> Catégorie intermédiaire</a></li>
                            <li><a href="end-category.php?boutique=<?php echo htmlentities($get_boutique);?>"><i class="fa fa-circle-o"></i> Catégorie de niveau final</a></li>-->
                        </ul>
                    </li>
                      <li class="treeview <?php if( ($cur_page == 'product.php') || ($cur_page == 'product-add.php') || ($cur_page == 'product-edit.php') ) {echo 'active';} ?>">
                        <a href="message.php?id=<?= $_GET['id']?>&proprietaire=<?php echo $_GET['proprietaire'];?>&boutique=<?php echo htmlentities($get_boutique);?>">
                            <i class="fa fa-envelope"></i> <span>Message</span>
                        </a>
                    </li>


                    <li class="treeview <?php if( ($cur_page == 'product.php') || ($cur_page == 'product-add.php') || ($cur_page == 'product-edit.php') ) {echo 'active';} ?>">
                        <a href="product.php?id=<?= $_GET['id']?>&proprietaire=<?php echo $_GET['proprietaire'];?>&boutique=<?php echo htmlentities($get_boutique);?>">
                            <i class="fa fa-shopping-bag"></i> <span>Gestion de produits</span>
                        </a>
                    </li>


                    <li class="treeview <?php if( ($cur_page == 'order.php') ) {echo 'active';} ?>">
                        <a href="order.php?id=<?= $_GET['id']?>&proprietaire=<?php echo $_GET['proprietaire'];?>&boutique=<?php echo htmlentities($get_boutique);?>">
                            <i class="fa fa-sticky-note"></i> <span>La gestion de commandes</span>
                        </a>
                    </li>


                     <li class="treeview <?php if( ($cur_page == 'slider.php') ) {echo 'active';} ?>">
			          <a href="slider.php?id=<?= $_GET['id']?>&proprietaire=<?php echo $_GET['proprietaire'];?>&boutique=<?php echo htmlentities($get_boutique);?>">
			            <i class="fa fa-picture-o"></i> <span>Gérer les curseurs</span>
			          </a>
			        </li>
                    <!-- Icons to be displayed on Shop -->
			       <!--  <li class="treeview <?php if( ($cur_page == 'service.php') ) {echo 'active';} ?>">
			          <a href="service.php?boutique=<?php echo htmlentities($get_boutique);?>">
			            <i class="fa fa-list-ol"></i> <span>prestation de Services</span>
			          </a>
			        </li>

			      			     	   <li class="treeview <?php if( ($cur_page == 'faq.php') ) {echo 'active';} ?>">
			          <a href="faq.php?boutique=<?php echo htmlentities($get_boutique);?>">
			            <i class="fa fa-question-circle"></i> <span>FAQ</span>
			          </a>
			        </li>

					<li class="treeview <?php if( ($cur_page == 'customer.php') || ($cur_page == 'customer-add.php') || ($cur_page == 'customer-edit.php') ) {echo 'active';} ?>">
			          <a href="customer.php?boutique=<?php echo htmlentities($get_boutique);?>">
			            <i class="fa fa-user-plus"></i> <span>Client enregistré</span>
			          </a>
			        </li>

			       <li class="treeview <?php if( ($cur_page == 'page.php') ) {echo 'active';} ?>">
			          <a href="page.php?boutique=<?php echo htmlentities($get_boutique);?>">
			            <i class="fa fa-tasks"></i> <span>Paramètres de la page </span>
			          </a>
			        </li>-->

			        <li class="treeview <?php if( ($cur_page == 'social-media.php') ) {echo 'active';} ?>">
			          <a href="social-media.php?id=<?= $_GET['id']?>&proprietaire=<?php echo $_GET['proprietaire'];?>&boutique=<?php echo htmlentities($get_boutique);?>">
			            <i class="fa fa-globe"></i> <span>Réseaux sociaux</span>
			          </a>
			        </li>

			        <li class="treeview <?php if( ($cur_page == 'subscriber.php')||($cur_page == 'subscriber.php') ) {echo 'active';} ?>">
			          <a href="subscriber.php?id=<?= $_GET['id']?>&proprietaire=<?php echo $_GET['proprietaire'];?>&boutique=<?php echo htmlentities($get_boutique);?>">
			            <i class="fa fa-hand-o-right"></i> <span>Tes abonnés</span>
			          </a>
			        </li>

      			</ul>
    		</section>
  		</aside>

  		<div class="content-wrapper">