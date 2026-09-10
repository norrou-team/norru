<?php
session_start();
// Error Reporting Turn On
ini_set('error_reporting', E_ALL);

// Setting up the time zone
date_default_timezone_set('America/Los_Angeles');

// Host Name
$dbhost = 'localhost';

// Database Name
$dbname = 'ecommerceweb';

// Database Username
$dbuser = 'root';

// Database Password
$dbpass = '';

// Defining base url
define("BASE_URL", "");

// Getting Admin url
define("ADMIN_URL", BASE_URL . "admin" . "/");

try {
	$pdo = new PDO("mysql:host={$dbhost};dbname={$dbname}", $dbuser, $dbpass);
	$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
}
catch( PDOException $exception ) {
	echo "Connection error :" . $exception->getMessage();
}

            
$boutique_id =$_SESSION['boutique_id'];
            $cust_id=  $_SESSION['cust_id'];

             // $boutique_id =$_SESSION['id_boutique'];
           // $cust_id=  $_SESSION['id'];
 //$cust_id=$_SESSION['customer']['cust_id'];
 //$boutique_id=$_SESSION['id_boutique'];
//echo $boutique_id;

             $boutique_ = $pdo->prepare('SELECT * FROM tbl_boutiques WHERE id ="'.$boutique_id.'"'); 
             $boutique_->execute(); 
             $boutique_ = $boutique_->fetch(); 


            $boutique_idt = $boutique_['nom_boutique'];

             $boutique_logo = $pdo->prepare('SELECT * FROM tbl_settings WHERE nom_boutique ="'.$boutique_idt.'"'); 
             $boutique_logo->execute(); 
             $boutique_logo = $boutique_logo->fetch(); 

            //echo $boutique_lg = $boutique_logo['logo'];

//$cust_id="11";
	//$boutique_id="9";
	$query = "
	SELECT * FROM tbl_customer_message_privee  
	WHERE (cust_id  = '".$boutique_id ."' 
	AND boutique_id  = '".$cust_id ."') 
	OR (cust_id  = '".$cust_id ."' 
	AND boutique_id  = '".$boutique_id ."') 
	ORDER BY date DESC
	";
	$statement = $pdo->prepare($query);
	$statement->execute();
	$result = $statement->fetchAll();
	$output = '<ul class="list-unstyled">';
	foreach($result as $row)
	{
		$user_name = '';
		$dynamic_background = '';
		$chat_message = '';
		if($row["cust_id"] == $boutique_id)
		{
			if($row["vues"] == '2')
			{
				$chat_message = '<em>This message has been removed</em>';
				 $user_name = '<b class="text-success">yyy</b>';
			}
			else
			{
				$chat_message = $row['message_privee'];
				$user_name = '<button type="button" class="btn btn-danger btn-xs remove_chat" id="'.$row['customer_message_privee_id'].'">x</button>&nbsp;<b class="text-success">yyyyyyyy</b>';
			}
			

			$dynamic_background = 'background-color:#ffe6e6;';
		}
		else
		{
			if($row["vues"] == '2')
			{
				 $chat_message = '<em>This message has been removed</em>';
			}
			else
			{
				 $chat_message = $row["message_privee"];
			}
			//$user_name = '<b class="text-danger">'.get_user_name($row['cust_id '], $pdo).'</b>';
			$dynamic_background = 'background-color:#ffffe6;';
		}
		 $output .= '









<li style="border-bottom:1px dotted #ccc;padding-top:8px; padding-left:8px; padding-right:8px;'.$dynamic_background.'">
			<p>'.$user_name.' - '.$chat_message.'
				<div align="right">
					- <small><em>'.$row['date'].'</em></small>
				</div>
			</p>
		</li>













	
		';
	}
	echo $output .= '</ul>';
	$query = "
	UPDATE tbl_customer_message_privee  
	SET vues = '0' 
	WHERE cust_id  = '".$boutique_id ."' 
	AND boutique_id  = '".$cust_id."' 
	AND vues = '1'
	";
	$statement = $pdo->prepare($query);
	$statement->execute();
	return $output;



?>