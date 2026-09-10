<?php require('partials/headers_.php'); ?>

<?php
$statement = $pdo->prepare("SELECT * FROM tbl_settings WHERE id=1");
$statement->execute();
$result = $statement->fetchAll(PDO::FETCH_ASSOC);                            
foreach ($result as $row) {
    $banner_checkout = $row['banner_checkout'];
}
?>

<?php
if(!isset($_SESSION['cart_p_id'])) {
    header('location: cart.php');
    exit;
}
?>













<?php
$statement = $pdo->prepare("SELECT * FROM tbl_settings WHERE id=1");
$statement->execute();
$result = $statement->fetchAll(PDO::FETCH_ASSOC);                            
foreach ($result as $row) {
    $banner_checkout = $row['banner_checkout'];
}
?>

<?php
if(!isset($_SESSION['cart_p_id'])) {
    header('location: cart.php');
    exit;
}
?>


<!-- Breadcrumbs -->
<div class="breadcrumbs">
    <div class="container">
      <div class="row">
        <div class="col-xs-12">

		  <ul class="breadcrumb">
	<li><a href="index.php">Accueil</a></li>
	<li><a href="#">Proceder au payment d'activation de votre boutique</a></li>
	
</ul>
        </div>
      </div>
    </div>
  </div>
  <!-- Breadcrumbs End --> 








  <!-- Main Container -->
  <section class="main-container col2-right-layout bounceInUp animated">
    <div class="main container">
      <div class="row">
        <div class="col-main col-sm-9">
          <div class="page-title">
            <h1>Proceder au payment </h1>
          </div>
          <ol class="one-page-checkout" id="checkoutSteps">

          <!-- Main Container -->
  
      <div class="col-main">
        <div class="cart">

         
        
          <li id="opc-billing" class="section allow active" style="margin-top:10px;">
              <div class="step-title"> <span class="number">1</span>
                <h3>Méthode de paiement</h3>
                <!--<a href="#">Edit</a> --> 
              </div>
</li>
          <!-- BEGIN CART COLLATERALS -->
          <?php
                        $statement = $pdo->prepare("SELECT * FROM tbl_shipping_cost WHERE country_id=?");
                        $statement->execute(array($_SESSION['customer']['cust_country']));
                        $total = $statement->rowCount();
                        if($total) {
                            $result = $statement->fetchAll(PDO::FETCH_ASSOC);
                            foreach ($result as $row) {
                                $shipping_cost = $row['amount'];
                            }
                        } else {
                            $statement = $pdo->prepare("SELECT * FROM tbl_shipping_cost_all WHERE sca_id=1");
                            $statement->execute();
                            $result = $statement->fetchAll(PDO::FETCH_ASSOC);
                            foreach ($result as $row) {
                                $shipping_cost = $row['amount'];
                            }
                        }                        
                        ?>

          <div class="cart-collaterals row">
         
            
            <div class="col-sm-8">
              <div class="discount">
                <h3>Optimisez la visibilité et la sécurité de votre boutique sur notre plateforme</h3>
                <form method="post" action="#" id="discount-coupon-form">
                  <label for="coupon_code"> 


Nous mettons tout en œuvre pour offrir à nos utilisateurs une expérience sécurisée, fiable et performante. Afin de garantir un environnement de qualité pour votre boutique, nous demandons une contribution pour l’activation.

Cette contribution permet de couvrir :

La sécurité de vos données : mise en place de systèmes avancés pour protéger vos informations et celles de vos clients.
La visibilité de votre boutique : intégration dans notre réseau pour maximiser votre audience.
L’assistance technique dédiée : un support personnalisé pour assurer le bon fonctionnement de votre activité.
En activant votre boutique, vous investissez dans un espace sécurisé et professionnel, conçu pour développer vos ventes et renforcer la confiance de vos clients.

Rejoignez dès aujourd'hui les nombreuses boutiques qui prospèrent sur notre plateforme.</label>
                  </form>
              </div>
            </div>
            <div class="col-sm-4">
              <div class="shipping">
                <h3>Sectionnez un moyen de paiement</h3>
                <?php
		                $checkout_access = 1;
		                if(
		                    ($_SESSION['customer']['cust_b_name']=='') ||
		                    ($_SESSION['customer']['cust_b_cname']=='') ||
		                    ($_SESSION['customer']['cust_b_phone']=='') ||
		                    ($_SESSION['customer']['cust_b_country']=='') ||
		                    ($_SESSION['customer']['cust_b_address']=='') ||
		                    ($_SESSION['customer']['cust_b_city']=='') ||
		                    ($_SESSION['customer']['cust_b_state']=='') ||
		                    ($_SESSION['customer']['cust_b_zip']=='') ||
		                    ($_SESSION['customer']['cust_s_name']=='') ||
		                    ($_SESSION['customer']['cust_s_cname']=='') ||
		                    ($_SESSION['customer']['cust_s_phone']=='') ||
		                    ($_SESSION['customer']['cust_s_country']=='') ||
		                    ($_SESSION['customer']['cust_s_address']=='') ||
		                    ($_SESSION['customer']['cust_s_city']=='') ||
		                    ($_SESSION['customer']['cust_s_state']=='') ||
		                    ($_SESSION['customer']['cust_s_zip']=='')
		                ) {
		                    $checkout_access = 0;
		                }
		                ?>
		                <?php if($checkout_access == 0): ?>
		                	<div class="col-md-12">
				                <div style="color:red;font-size:22px;margin-bottom:50px;">
			                        Vous devez remplir toutes les informations de facturation et d'expédition à partir de votre panneau de tableau de bord afin de valider la commande. Veuillez remplir les informations allant à <a href="customer-billing-shipping-update.php" style="color:red;text-decoration:underline;">sur ce lien</a>.
			                    </div>
	                    	</div>
	                	<?php else: ?>
                <div class="shipping-form">
                <div class="row">

<div class="col-md-12 form-group" class="input-box">

    <label for=""><?php echo LANG_VALUE_34; ?> <em class="required">* </em></label>
    <select name="payment_method"  id="advFieldsStatus">
        <option value=""><?php echo LANG_VALUE_35; ?></option>
        <option value="PayPal"><?php echo LANG_VALUE_36; ?></option>
        <option value="Bank Deposit"><?php echo LANG_VALUE_38; ?></option>
    </select>
</div>
<form class="paypal" action="payment/paypal/payment_process.php" method="post" id="paypal_form" target="_blank">
                                        <input type="hidden" name="cmd" value="_xclick" />
                                        <input type="hidden" name="no_note" value="1" />
                                        <input type="hidden" name="lc" value="UK" />
                                        <input type="hidden" name="currency_code" value="USD" />
                                        <input type="hidden" name="bn" value="PP-BuyNowBF:btn_buynow_LG.gif:NonHostedGuest" />

                                        <input type="hidden" name="final_total" value="<?php echo $final_total; ?>">
                                        <div class="col-md-12 form-group">
                                        <button  class="button coupon " title="Apply Coupon" type="submit" name="form1"><span><?php echo LANG_VALUE_46; ?></span></button>
                                        <!-- <input type="submit" class="btn btn-primary" value="<?php echo LANG_VALUE_46; ?>" name="form1">-->
                                        </div>
                                    </form>



                                    <form action="payment/bank/init.php" method="post" id="bank_form">
                                        <input type="hidden" name="amount" value="<?php echo $final_total; ?>">
                                        <div class="col-md-12 form-group">
                                            <label for=""><?php echo LANG_VALUE_43; ?></span></label><br>
                                            <?php
                                            $statement = $pdo->prepare("SELECT * FROM tbl_settings WHERE id=1");
                                            $statement->execute();
                                            $result = $statement->fetchAll(PDO::FETCH_ASSOC);
                                            foreach ($result as $row) {
                                                echo nl2br($row['bank_detail']);
                                            }
                                            ?>
                                        </div>
                                        <div class="col-md-12 form-group">
                                            <label for=""><?php echo LANG_VALUE_44; ?> <br><span style="font-size:12px;font-weight:normal;">(<?php echo LANG_VALUE_45; ?>)</span></label>
                                            <textarea name="transaction_info" class="form-control" cols="30" rows="10"></textarea>
                                        </div>
                                        <div class="col-md-12 form-group">
                                        <button value="<?php echo LANG_VALUE_46; ?>" class="button coupon " name="form3" title="<?php echo LANG_VALUE_46; ?>" type="submit"><span><?php echo LANG_VALUE_46; ?></span></button>
                                           <!-- <input type="submit" class="btn btn-primary" value="<?php echo LANG_VALUE_46; ?>" name="form3">-->
                                        </div>
                                    </form>
	                                
	                            
		                <?php endif; ?>
                        
                


                                        

                 <!-- <form id="shipping-zip-form" method="post" action="#">
         
                    <ul class="form-list">
                      <li>
                        <label class="required" for="country"><em>*</em>Sélectionnez le mode de paiement</label>
                        
                      </li>
                      <li>
                        
                        <div class="input-box">
                          <select title="State/Province" name="region_id" id="region_id">
                            <option value="">Sélectionnez une méthode</option>
                            <option value="1" title="Alabama">Alabama</option>
                            <option value="2" title="Alaska">Alaska</option>
                          </select>
                        </div>
                      </li>
                      
                    </ul>
                   
                  
                  </form>-->
                </div>
              </div>
            </div>
           
          </div>
          
          <!--cart-collaterals--> 
          
        </div>
      </div>

  
  










































                <form id="co-billing-form" style="margin-top:20px;">
                  <fieldset class="group-select">
                    
                    <button type="button" class="button continue" ><a href="inactif.php" style="color:#fff"><span>Retour au boutique</span></a></button>
                  </fieldset>
                </form>

            
            
















            
          </ol>
        </div>
        <aside class="col-right sidebar col-sm-3">
          <div class="block block-progress">
            <div class="block-title ">Votre paiement</div>
            <div class="block-content">
              <dl>
                <dt class="complete">  <?php echo LANG_VALUE_161; ?> </dt>
                <dd class="complete">
                  <address>
                  <?php echo $_SESSION['customer']['cust_b_name']; ?><br>
                  <?php echo $_SESSION['customer']['cust_b_cname']; ?>.<br>
                  <?php echo $_SESSION['customer']['cust_s_state']; ?><br>
                 
                  <?php echo $_SESSION['customer']['cust_b_city']; ?>,  <?php
                                        $statement = $pdo->prepare("SELECT * FROM tbl_country WHERE country_id=?");
                                        $statement->execute(array($_SESSION['customer']['cust_s_country']));
                                        $result = $statement->fetchAll(PDO::FETCH_ASSOC);
                                        foreach ($result as $row) {
                                            echo $row['country_name'];
                                        }
                                        ?>, 00501<br>
                  <?php echo nl2br($_SESSION['customer']['cust_b_address']); ?><br>
                  T: <?php echo $_SESSION['customer']['cust_b_phone']; ?><br>
                  Code postal: <?php echo $_SESSION['customer']['cust_b_zip']; ?>
                  </address>
                </dd>
                <dt class="complete"> <?php echo LANG_VALUE_162; ?>  </dt>
                <dd class="complete">
                  <address>
                  <?php echo $_SESSION['customer']['cust_s_name']; ?><br>
                  <?php echo $_SESSION['customer']['cust_s_cname']; ?><br>
                  <?php echo $_SESSION['customer']['cust_s_state']; ?><br>
                  <?php echo nl2br($_SESSION['customer']['cust_s_address']); ?>,<br>
                  <?php echo $_SESSION['customer']['cust_s_city']; ?>, <?php
                                        $statement = $pdo->prepare("SELECT * FROM tbl_country WHERE country_id=?");
                                        $statement->execute(array($_SESSION['customer']['cust_s_country']));
                                        $result = $statement->fetchAll(PDO::FETCH_ASSOC);
                                        foreach ($result as $row) {
                                            echo $row['country_name'];
                                        }
                                        ?><br>
                  
                  T: <?php echo $_SESSION['customer']['cust_s_phone']; ?> <br>
                  Code postal: <?php echo $_SESSION['customer']['cust_s_zip']; ?>
                  </address>
                </dd>
                
              </dl>
            </div>
          </div>
        </aside>
      </div>
    </div>
  </section>
  <!-- Main Container End --> 
  
  <!-- Brand logo starts  -->
  <div class="brand-logo wow bounceInUp animated">
    <div class="container">
      <div class="slider-items-products">
        <div id="brand-logo-slider" class="product-flexslider hidden-buttons">
          <div class="slider-items slider-width-col6"> 
            
            <!-- Item -->
            <div class="item"><a href="#"><img src="images/b-logo3.png" alt="Image"></a> </div>
            <!-- End Item --> 
            
            <!-- Item -->
            <div class="item"><a href="#"><img src="images/b-logo2.png" alt="Image"></a> </div>
            <!-- End Item --> 
            
            <!-- Item -->
            <div class="item"><a href="#"><img src="images/b-logo1.png" alt="Image"></a> </div>
            <!-- End Item --> 
            
            <!-- Item -->
            <div class="item"><a href="#"><img src="images/b-logo4.png" alt="Image"></a> </div>
            <!-- End Item --> 
            
            <!-- Item -->
            <div class="item"><a href="#"><img src="images/b-logo5.png" alt="Image"></a> </div>
            <!-- End Item --> 
            
            <!-- Item -->
            <div class="item"><a href="#"><img src="images/b-logo6.png" alt="Image"></a> </div>
            <!-- End Item --> 
            
            <!-- Item -->
            <div class="item"><a href="#"><img src="images/b-logo1.png" alt="Image"></a> </div>
            <!-- End Item --> 
            
            <!-- Item -->
            <div class="item"><a href="#"><img src="images/b-logo4.png" alt="Image"></a> </div>
            <!-- End Item --> 
            
          </div>
        </div>
      </div>
    </div>
  </div>
  <!-- Brand logo ends  --> 
  




















































































   <?php  require('partials/footer.php');?>

<a href="#" class="scrollup">
	<i class="fa fa-angle-up"></i>
</a>

<?php
$statement = $pdo->prepare("SELECT * FROM tbl_settings WHERE id=1");
$statement->execute();
$result = $statement->fetchAll(PDO::FETCH_ASSOC);                            
foreach ($result as $row) {
    $stripe_public_key = $row['stripe_public_key'];
    $stripe_secret_key = $row['stripe_secret_key'];
}
?>

<script src="ess/assets/js/jquery-2.2.4.min.js"></script>
<script src="ess/assets/js/bootstrap.min.js"></script>
<script src="https://js.stripe.com/v2/"></script>
<script src="ess/assets/js/megamenu.js"></script>
<script src="ess/assets/js/owl.carousel.min.js"></script>
<script src="ess/assets/js/owl.animate.js"></script>
<script src="ess/assets/js/jquery.bxslider.min.js"></script>
<script src="ess/assets/js/jquery.magnific-popup.min.js"></script>
<script src="ess/assets/js/rating.js"></script>
<script src="ess/assets/js/jquery.touchSwipe.min.js"></script>
<script src="ess/assets/js/bootstrap-touch-slider.js"></script>
<script src="ess/assets/js/select2.full.min.js"></script>
<script src="ess/assets/js/custom.js"></script> 
<script>
	function confirmDelete()
	{
	    return confirm("Sure you want to delete this data?");
	}
	$(document).ready(function () {
		advFieldsStatus = $('#advFieldsStatus').val();

		$('#paypal_form').hide();
		$('#stripe_form').hide();
		$('#bank_form').hide();

        $('#advFieldsStatus').on('change',function() {
            advFieldsStatus = $('#advFieldsStatus').val();
            if ( advFieldsStatus == '' ) {
            	$('#paypal_form').hide();
				$('#stripe_form').hide();
				$('#bank_form').hide();
            } else if ( advFieldsStatus == 'PayPal' ) {
               	$('#paypal_form').show();
				$('#stripe_form').hide();
				$('#bank_form').hide();
            } else if ( advFieldsStatus == 'Stripe' ) {
               	$('#paypal_form').hide();
				$('#stripe_form').show();
				$('#bank_form').hide();
            } else if ( advFieldsStatus == 'Bank Deposit' ) {
            	$('#paypal_form').hide();
				$('#stripe_form').hide();
				$('#bank_form').show();
            }
        });
	});


	$(document).on('submit', '#stripe_form', function () {
        // createToken returns immediately - the supplied callback submits the form if there are no errors
        $('#submit-button').prop("disabled", true);
        $("#msg-container").hide();
        Stripe.card.createToken({
            number: $('.card-number').val(),
            cvc: $('.card-cvc').val(),
            exp_month: $('.card-expiry-month').val(),
            exp_year: $('.card-expiry-year').val()
            // name: $('.card-holder-name').val()
        }, stripeResponseHandler);
        return false;
    });
    Stripe.setPublishableKey('<?php echo $stripe_public_key; ?>');
    function stripeResponseHandler(status, response) {
        if (response.error) {
            $('#submit-button').prop("disabled", false);
            $("#msg-container").html('<div style="color: red;border: 1px solid;margin: 10px 0px;padding: 5px;"><strong>Error:</strong> ' + response.error.message + '</div>');
            $("#msg-container").show();
        } else {
            var form$ = $("#stripe_form");
            var token = response['id'];
            form$.append("<input type='hidden' name='stripeToken' value='" + token + "' />");
            form$.get(0).submit();
        }
    }
</script>
<?php echo $before_body; ?>
</body>
</html>