<?php
$dbhost = 'localhost';
$dbname = 'ecommerceweb';
$dbuser = 'root';
$dbpass = '';

try {
    $pdo = new PDO("mysql:host={$dbhost};dbname={$dbname}", $dbuser, $dbpass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $exception) {
    echo "Connection error :" . $exception->getMessage();
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $h1Color = $_POST['h1Color'];
    $pColor = $_POST['pColor'];
    $h3Color = $_POST['h3Color'];
    $buttonColor = $_POST['buttonColor'];
    $sliderId = $_POST['slider_id'];

    $statement = $pdo->prepare("UPDATE tbl_slider SET h1_color = ?, p_color = ?, h3_color = ?, button_color = ? WHERE id = ?");
    $statement->execute([$h1Color, $pColor, $h3Color, $buttonColor, $sliderId]);

    header("Location: index.php");
    exit;
}
?>
