<?php
$getid = intval($_GET['id']);
$get_proprietaire = ($_GET['proprietaire']);
$get_boutique = ($_GET['boutique']);

include('function/function.php');
require('views/details.view.php');

?>