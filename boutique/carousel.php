<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Carousel avec Animations de Transition</title>

    <!-- Owl Carousel 2 CSS -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/OwlCarousel2/2.3.4/assets/owl.carousel.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/OwlCarousel2/2.3.4/assets/owl.theme.default.min.css" rel="stylesheet">

    <!-- Animate.css -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css" rel="stylesheet">

    <style>
        .intro-slider-container {
            position: relative;
            overflow: hidden;
        }

        .intro-slide {
            height: 500px;
            background-size: cover;
            background-position: center;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
        }

        .content {
            color: white;
            text-align: center;
            text-shadow: 2px 2px 5px rgba(0, 0, 0, 0.7);
        }

        .carousel-title {
            position: absolute;
            top: 10px;
            left: 15px;
            font-size: 24px;
            color: white;
            font-weight: bold;
            text-shadow: 2px 2px 5px rgba(0, 0, 0, 0.7);
        }

        .owl-dots {
            text-align: center;
            margin-top: 20px;
        }

        .owl-dots .owl-dot {
            display: inline-block;
            margin: 5px;
        }

        .owl-dots .owl-dot span {
            width: 12px;
            height: 12px;
            display: inline-block;
            background: #ccc;
            border-radius: 50%;
            transition: background 0.3s ease;
        }

        .owl-dots .owl-dot.active span {
            background: #333;
        }

        .owl-dots .owl-dot:hover span {
            background: #555;
        }
    </style>
</head>
<body>
<div class="intro-slider-container">
    <div class="intro-slider owl-carousel owl-theme" id="animated-carousel">
        <div class="intro-slide" style="background-image: url('admin_fin/assets/uploads/boutique1/slider1.jpg');">
            <div class="content animate__animated" data-animation="animate__fadeInLeft">
                <h1>Bienvenue dans notre boutique</h1>
                <h3>Découvrez nos produits incroyables</h3>
            </div>
            <div class="carousel-title">Carousel 1</div>
        </div>
        <div class="intro-slide" style="background-image: url('admin_fin/assets/uploads/boutique1/slider2.jpg');">
            <div class="content animate__animated" data-animation="animate__fadeInDown">
                <h1>Offres exclusives</h1>
                <h3>Des réductions à ne pas manquer</h3>
            </div>
            <div class="carousel-title">Carousel 2</div>
        </div>
        <div class="intro-slide" style="background-image: url('admin_fin/assets/uploads/boutique1/slider3.jpg');">
            <div class="content animate__animated" data-animation="animate__fadeInUp">
                <h1>Nouveautés disponibles</h1>
                <h3>Les meilleurs produits pour vous</h3>
            </div>
            <div class="carousel-title">Carousel 3</div>
        </div>
    </div>
</div>

<!-- jQuery -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

<!-- Owl Carousel 2 JS -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/OwlCarousel2/2.3.4/owl.carousel.min.js"></script>

<script>
    $(document).ready(function () {
        $('#animated-carousel').owlCarousel({
            items: 1, // Affiche un seul élément par slide
            loop: true, // Boucle infinie
            margin: 10,
            autoplay: true, // Active le défilement automatique
            autoplayTimeout: 5000, // Durée entre chaque slide (en millisecondes)
            autoplayHoverPause: true, // Pause le carousel quand la souris est au-dessus
            dots: true, // Active les points de pagination
            nav: true, // Active les flèches de navigation
            navText: ['<i class="icon-angle-left"></i>', '<i class="icon-angle-right"></i>'],
            animateIn: 'animate__fadeIn', // Animation d'entrée de transition
            animateOut: 'animate__fadeOut', // Animation de sortie de transition
            onTranslate: function () {
                // Réinitialise les animations de tous les slides
                $('.animate__animated').removeClass('animate__fadeInLeft animate__fadeInDown animate__fadeInUp');
            },
            onTranslated: function () {
                // Applique l'animation définie pour le slide actif
                let current = $('.owl-item.active .content');
                let animation = current.data('animation');
                current.addClass(animation);
            }
        });

        // Applique l'animation au premier slide lors du chargement initial
        $('.owl-item.active .content').addClass('animate__fadeInLeft');
    });
</script>
</body>
</html>
