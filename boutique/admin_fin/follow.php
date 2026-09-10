<?php
ob_start();
session_start();
include("inc/config.php");
include("inc/functions.php");
include("inc/CSRF_Protect.php");
$csrf = new CSRF_Protect();
$error_message = '';
$success_message = '';
$error_message1 = '';
$success_message1 = '';

if(isset($_GET['followedid'] ) AND !empty($_GET['followedid'])){
$getfollowedid = intval($_GET['followedid']);

$deletefollow = $pdo->prepare("DELETE FROM follow WHERE id_follower = ? ");
$deletefollow->execute(array($getfollowedid));
}
header('Location:'.$_SERVER['HTTP_REFERER']);
?>
 

