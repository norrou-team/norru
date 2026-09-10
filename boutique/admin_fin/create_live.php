<?php require_once('header.php');

// Basic validation and safer input handling
$seller_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$title = isset($_POST['title']) ? trim($_POST['title']) : '';

if($seller_id <= 0){
  error_log("create_live.php: missing or invalid seller id");
  die('Identifiant vendeur manquant.');
}

if($title === ''){
  error_log("create_live.php: title empty");
  die('Le titre du live est requis.');
}

// Ensure PDO throws exceptions so we can catch them
try{
  $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
}catch(Exception $e){ /* ignore if already set */ }

try{
  $created_at = date('Y-m-d H:i:s');
  $stmt = $pdo->prepare(
    "INSERT INTO tbl_lives (seller_id, title, status, created_at) VALUES (?, ?, 'scheduled', ?)"
  );
  $ok = $stmt->execute([$seller_id, $title, $created_at]);
  if(!$ok){
    error_log('create_live.php: execute returned false');
    die('Erreur lors de la création du live.');
  }
  $newId = $pdo->lastInsertId();
  header("Location: manage_live.php?live_id=" . $newId . "&seller_id=" . $seller_id);
  exit;
}catch(PDOException $ex){
  error_log('create_live.php PDOException: ' . $ex->getMessage());
  die('Erreur base de données lors de la création du live. Voir logs.');
}
