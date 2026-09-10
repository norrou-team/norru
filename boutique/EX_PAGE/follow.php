<?php
session_start();
//include('base_de_donnee/base_de_donnee.php');
//include('base_de_donnee/bdconnect.php');
include('function/function.php');
include("style/admin/inc/config.php");
include("style/admin/inc/functions.php");
include("style/admin/inc/CSRF_Protect.php");

if(isset($_GET['followedid'] ) AND !empty($_GET['followedid'])){
$getfollowedid = intval($_GET['followedid']);


if($getfollowedid != $_SESSION['customer']['cust_id']){
$statement = $pdo->prepare("SELECT * FROM follow WHERE id_follower = ? AND id_following=?");
$statement->execute(array($_SESSION['customer']['cust_id'],$getfollowedid));
$total_order_completed = $statement->rowCount();




    
    //$dejafollowed = $bdd->prepare("SELECT * FROM follow WHERE id_follower = ? AND id_following = ?");
   // $dejafollowed->execute(array($_SESSION['customer']['cust_id'],$getfollowedid));
   // $dejafollowed= $dejafollowed->rowCount();
    
   
    
    if($total_order_completed == 0){
       $notif= 'vous avez un nouveau abonner '.$_SESSION['customer']['cust_name'].''; 

        $statement = $pdo->prepare("INSERT INTO follow (id_follower,id_following,notification) VALUES (?,?,?)");
        $statement->execute(array($_SESSION['customer']['cust_id'],$getfollowedid,$notif));

       //$addfollow =$bdd->prepare("INSERT INTO follow (id_follower,id_following,notification) VALUES (?,?,?)"); 
       //$addfollow->execute(array($_SESSION['customer']['cust_id'],$getfollowedid,$notif));
        
    }elseif($total_order_completed == 1){
        $deletefollow = $pdo->prepare("DELETE FROM follow WHERE id_follower = ? AND id_following = ?");
        $deletefollow->execute(array($_SESSION['customer']['cust_id'],$getfollowedid));


    }
    
}
}
header('Location:'.$_SERVER['HTTP_REFERER']);
?>
 

