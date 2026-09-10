<?php
session_start();
error_reporting(0);

include('function/function.php');

?>

<?php
    
$getid = intval($_GET['id']);
$get_proprietaire = ($_GET['proprietaire']);
$get_boutique = ($_GET['boutique']);

require('views/index.view.php');

?>

 