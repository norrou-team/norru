<?php
// Activer le rapport d'erreurs
ini_set('error_reporting', E_ALL);
error_reporting(E_ALL);

// Définir le fuseau horaire
date_default_timezone_set('Africa/Kinshasa'); // plus approprié pour toi 😉

/** --- Informations base de données --- **/
$dbhost = 'localhost';
$dbname = 'kimrah';
$dbuser = 'root';
$dbpass = '';
$charset = 'utf8mb4';

/** --- URLs --- **/
define("BASE_URL", ""); 
define("ADMIN_URL", BASE_URL . "admin/");

try {
    // Connexion PDO avec UTF-8 forcé
    $dsn = "mysql:host=$dbhost;dbname=$dbname;charset=$charset";
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci"
    ];
    
    $pdo = new PDO($dsn, $dbuser, $dbpass, $options);

} catch (PDOException $e) {
    die("Erreur de connexion à la base de données : " . $e->getMessage());
}
