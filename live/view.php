<?php
session_start();
$live_id = intval($_GET['id']);
$isLoggedIn = isset($_SESSION['customer']);
?>
<!DOCTYPE html>
<html>
<body>

<!-- Fake vidéo -->
<video autoplay muted loop playsinline style="width:100%">
  <source src="fake-live.mp4" type="video/mp4">
</video>

<?php if(!$isLoggedIn): ?>
<p>🔒 Connectez-vous pour discuter et acheter</p>
<?php endif; ?>

<!-- Chat + produits plus tard -->

</body>
</html>
