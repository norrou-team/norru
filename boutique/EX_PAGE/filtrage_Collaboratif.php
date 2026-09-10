<?php
// Error Reporting Turn On
ini_set('error_reporting', E_ALL);

// Setting up the time zone
date_default_timezone_set('America/Los_Angeles');

// ID du produit actuel et nom de la boutique via GET
$current_product_id = $_GET['id'];
$nom_boutique = $_GET['boutique'];

// Chemin absolu du script Python
$script_path = 'filtrage_Collaboratif.py'; // Mettez le chemin absolu

// Chemin vers l'exécutable Python
$python_path = 'py'; // Chemin absolu vers Python 3

// Préparer la commande
$command = escapeshellcmd("$python_path $script_path $current_product_id $nom_boutique");
$output = [];
$return_var = 0;

// Exécuter la commande et capturer la sortie d'erreur
exec($command . ' 2>&1', $output, $return_var);

// Décoder la réponse JSON en tableau associatif
$similar_products = json_decode(implode("\n", $output), true);

// Retourner la réponse JSON
header('Content-Type: application/json');
echo json_encode($similar_products);
?>
