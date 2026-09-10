<?php
session_start();

// Sauvegarde le message avant de détruire la session
$_SESSION['success_message_'] = "✅ Vous avez été déconnecté avec succès.";

// Supprime les variables utilisateur spécifiques
unset($_SESSION['customer']);

// Redirige vers la page de connexion (on ne détruit pas toute la session pour garder le message)
header("Location: login.php");
exit;
?>
