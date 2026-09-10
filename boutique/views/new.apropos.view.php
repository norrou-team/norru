<?php
ob_start();
session_start();
include("style/admin/inc/config.php");
include("style/admin/inc/functions.php");
include("style/admin/inc/CSRF_Protect.php");
require_once('partials/headers.php'); ?>
<?php




?>  


<!--
    - MAIN
  -->

  <main>

    <!--
      - BANNER
    -->

   



    <!--
      - CATEGORY
    -->

   
<style type="text/css">
    .product-container{
        margin-top: 30px;
    }
    .sidebar-category{
        margin-top: 30px;
    }
    .has-scrollbars{
        margin-top:30px;
    }
    
</style>




    <!--
      - PRODUCT
    -->

    <div class="product-container">



      <div class="container">

        <!--
          - SIDEBAR
        -->

        <div class="sidebar  has-scrollbar" data-mobile-menu>

            <div class="testimonial-card">

              <img src="admin_fin/assets/uploads/logo/<?php echo $get_boutique;?>/<?php echo $logo; ?>" alt="alan doe" class="testimonial-banner" width="80" height="80">

              <p class="testimonial-name">Michée Kimbindu</p>

              <p class="testimonial-title">CEO & Founder Invision  <?php echo htmlentities($get_boutique);?></p>

              <img src="./assets/images/icons/quotes.svg" alt="quotation" class="quotation-img" width="26">

              <p class="testimonial-desc">
                Informations de contact
Téléphone : +243 817 521 235
Pays/ Region : RDC
Province/ Etat : kinshasa
Ville : Kinshasa
              </p>

              <div class="container text-center">
                   <a href="#" class="category-btn">Mes reseaux</a>

                    <ul class="header-social-container">

          <li>
            <a href="#" class="social-link">
              <ion-icon name="logo-facebook"></ion-icon>
            </a>
          </li>

          <li>
            <a href="#" class="social-link">
              <ion-icon name="logo-twitter"></ion-icon>
            </a>
          </li>

          <li>
            <a href="#" class="social-link">
              <ion-icon name="logo-instagram"></ion-icon>
            </a>
          </li>

          <li>
            <a href="#" class="social-link">
              <ion-icon name="logo-linkedin"></ion-icon>
            </a>
          </li>

        </ul>
              </div>
             
            </div>

       


       

     

    
  

        </div>



        <div class="product-box">

          <!--
            - PRODUCT MINIMAL
          -->


          <!--
            - PRODUCT GRID
          -->

          <div class="product-main">


              <!-- Breadcrumbs -->
<div class="breadcrumbs" style="margin-bottom:20px;">
    <div class="containers">
      <div class="row">
        <div class="col-xs-12">

      <ul class="breadcrumb">
  <li><a href="index.php">Accueil</a></li>
    <li><a href="#">Profil De L'entreprise</a></li>
</ul>
        </div>
      </div>
    </div>
  </div>
  <!-- Breadcrumbs End µ

            <h2 class="title">Forcement Recommandé</h2>--> 










 <!--
      - BLOG
    -->

    <div class="blog">

      <div class="container">

        <div class="blog-container has-scrollbar">

         

         

         

          <div class="blog-card">
          
           
          
            <div class="blog-content">
          
              <a href="#" class="blog-category">Boutique Electronics</a>
          
              <h3>
                <p style=" text-align: justify;" >Curbside fashion Trends: How to Win the Pickup Battle.Lorem ipsum dolor sit amet, consectetur adipiscing elit, sed do eiusmod
                                tempor incididunt
                                ut labore et dolore magna aliquaLorem ipsum dolor sit amet, consectetur adipiscing elit, sed do eiusmod
                                tempor incididunt
                                ut labore et dolore magna aliquaLorem ipsum dolor sit amet, consectetur adipiscing elit, sed do eiusmod
                                tempor incididunt
                                ut labore et dolore magna aliquaLorem ipsum dolor sit amet, consectetur adipiscing elit, sed do eiusmod
                                tempor incididunt
                                ut labore et dolore magna aliqua.</p>
              </h3>
          
              <p class="blog-meta">
                By <cite>Mr Pawar</cite> / <time datetime="2022-03-15">Mar 15, 2022</time>
              </p>
          
            </div>
          
          </div>

        </div>

      </div>

    </div>














            <div class="product-grid">




































          </div>

        </div>

      </div>

    </div>





    <!--
      - TESTIMONIALS, CTA & SERVICE
    -->

    <div>
















  

    </div>





   

  </main>
















<?php require_once('partials/footer.php'); ?>













