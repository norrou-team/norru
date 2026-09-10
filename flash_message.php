<?php
session_start();

if(isset($_POST['error_message'])){
    $_SESSION['error_message'] = $_POST['error_message'];
}
?>
