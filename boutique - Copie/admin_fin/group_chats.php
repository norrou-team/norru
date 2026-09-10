<?php 
include('config.php');

session_start();

if($_POST["action"] == "insert_data")
{
	$data = array(
		':message_privee'		=>	$_POST['chat_message'],
		':cust_id'		=>	 $cust_id=$_SESSION['boutique_id']   ,
		':boutique_id'		=> $boutique_id =$_SESSION['cust_id'],
		':vues'			=>	'1'
	); 

	$query = "
	INSERT INTO tbl_customer_message_privee 
	( message_privee,cust_id,boutique_id , vues ) 
	VALUES (:message_privee,:cust_id, :boutique_id, :vues)
	";

	$statement = $pdo->prepare($query);

	if($statement->execute($data))
	{
		echo fetch_user_chat_history($pdo);
	}

}

if($_POST["action"] == "fetch_data")
{
	echo fetch_user_chat_history($pdo);
}

?>
