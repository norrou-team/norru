<?php
// get_products.php

// Activer le reporting des erreurs pour le débogage
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Définir le fuseau horaire
date_default_timezone_set('America/Los_Angeles');

// Récupérer les paramètres via GET
$nom_boutique = isset($_GET['boutique']) ? $_GET['boutique'] : '';
$sort_by = isset($_GET['sort_by']) ? $_GET['sort_by'] : 'position';
$direction = isset($_GET['direction']) ? $_GET['direction'] : 'asc';
$limit = isset($_GET['limit']) ? intval($_GET['limit']) : 4;
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;

// Calculer l'offset pour la pagination
$offset = ($page - 1) * $limit;

// Mapper les critères de tri aux colonnes de la base de données pour éviter les injections SQL
$valid_sort_columns = [
    'name' => 'p_name',
    'price' => 'p_current_price',
    'position' => 'p_name' // Ajustez selon votre logique
];
$sort_by_column = $valid_sort_columns[$sort_by] ?? 'p_name';

// Valider la direction du tri
$direction = strtoupper($direction) === 'DESC' ? 'DESC' : 'ASC';

// Chemin absolu vers le script Python
$script_path = 'script_product.py'; // Assurez-vous que ce chemin est correct

// Chemin vers l'exécutable Python
$python_path = 'py'; // Ajustez ce chemin selon votre installation Python

// Échapper les arguments pour éviter les injections de commandes
$escaped_boutique = escapeshellarg($nom_boutique);
$escaped_sort_by = escapeshellarg($sort_by_column);
$escaped_direction = escapeshellarg($direction);
$escaped_limit = escapeshellarg($limit);
$escaped_offset = escapeshellarg($offset);

// Construire la commande
$command = "$python_path $script_path $escaped_boutique $escaped_sort_by $escaped_direction $escaped_limit $escaped_offset";

// Exécuter la commande et capturer la sortie
$output = [];
$return_var = 0;
exec($command . ' 2>&1', $output, $return_var);

// Journaliser les détails pour le débogage
error_log("Commande exécutée : $command");
error_log("Sortie : " . implode("\n", $output));
error_log("Code de retour : $return_var");

// Nettoyer et concaténer la sortie
$clean_output = trim(implode("\n", $output));

// Décoder la réponse JSON
$similar_products = json_decode($clean_output, true);

// Vérifier les erreurs de décodage JSON
if (json_last_error() !== JSON_ERROR_NONE) {
    error_log("Erreur JSON : " . json_last_error_msg());
    echo json_encode(["error" => "Erreur lors de la conversion JSON"]);
    exit; // Terminer l'exécution si une erreur JSON est détectée
}

// Inclure les informations de pagination supplémentaires
$total_products = $similar_products['total_products'] ?? 0; // Total des produits (à récupérer depuis la sortie Python)
$total_pages = ceil($total_products / $limit); // Nombre total de pages

// Ajout des informations de pagination à la réponse
$response = [
    'products' => $similar_products['products'] ?? [],
    'total_products' => $total_products,
    'current_page' => $page,
    'total_pages' => $total_pages,
    'limit' => $limit,
];

// Définir l'en-tête de réponse comme JSON
header('Content-Type: application/json');

// Retourner la réponse JSON avec pagination
echo json_encode($response);
?>
