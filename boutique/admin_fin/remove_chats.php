<?php

//remove_chat.php

include('config.php');
if(isset($_POST["customer_message_privee_id"]))
{
	$query = "
	UPDATE tbl_customer_message_privee  
	SET vues = '2' 
	WHERE  customer_message_privee_id = '".$_POST["customer_message_privee_id"]."'
	";

	$statement = $pdo->prepare($query);

	$statement->execute();
}

?>