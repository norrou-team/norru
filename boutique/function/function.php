<?php
function bdd_connect() {
$dsn = 'mysql:dbname=Gitboutique;host=localhost';
$user = 'root';
$password = '';
try {
    $bdd = new PDO($dsn, $user, $password);
    $bdd->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    echo 'Échec lors de la connexion : ' . $e->getMessage();
}
return $bdd;
    }


if(!function_exists('e')) {
  function e($string){
    if ($string) {
      return htmlspecialchars($string);
     // return htmlentities($string, ENT_QUATES,'UTF-8', false);
     }
    }
  }


if(!defined('not_empty')) {
	function not_empty($fields = []){
		if(count($fields) !=0) {
		foreach ($fields as $field) {
			if (empty($_POST[$field]) || trim($_POST[$field]) == "") {
				return false;
			}
		} 
		return true;
	  }
	}
}


if (!function_exists('set_flash')) {
	function set_flash($message, $type = 'info'){
 
  $_SESSION['notification']['message']=$message;   
  $_SESSION['notification']['type']=$type;
	}
}

if (!function_exists('redirect')) {
	function redirect($page){
		header('Location: '.$page);
		exit();
	}
}
if (!function_exists('is_logged_in')) {
	function is_logged_in(){
		return isset($_SESSION['id'])|| isset($_SESSION['nom']);
		
	}
}
if(!function_exists('save_inpute_data')) {
  function save_inpute_data(){
    foreach ($_POST as $key => $value) {
      if(strpos($key, 'password') === false) {
        $_SESSION['input'][$key] = $value;
      }
    }
  }
}

if(!function_exists('get_input')) {
  function get_input($key){
    return !empty($_SESSION['input'][$key]) 
    ? e($_SESSION['input'][$key]) 
      : null;
    }   
  }
if(!function_exists('clear_input_data')) {
  function clear_input_data(){
    if (isset($_SESSION['input'])) {
       $_SESSION['input']=[];
     }
    }   
  }

function user_connect() {
  $mail = htmlspecialchars($_POST['mail']);
  $ip = $_SERVER["REMOTE_ADDR"];
  $bdd = bdd_connect($ip, $mail);
    $query = $bdd->prepare("
        INSERT INTO chat_online (online_ip, online_user, online_time)
        VALUES(:online_ip, :online_user, :online_time)
        ");
        $query->execute(array(
        'online_ip' => $ip,
        'online_user' => $mail,
        'online_time' => time(),
        ));
        }



 function is_user_connect($nom) {
      $bdd = bdd_connect();
      
      $ip = $_SERVER["REMOTE_ADDR"];
      $query = $bdd->prepare('
      SELECT * FROM chat_online WHERE online_user = :nom 
      ');
      $query->execute(array(
      'nom' => $nom,
    
      ));
      $count = $query->rowCount();
          if ($count == 0) {
              $is_user_connect = false;
              }
              else {
                $is_user_connect = true;
                }
                return $is_user_connect;
                }




 function delete_user($ip_suppr) {
    $bdd = bdd_connect();
    $time_out = time()-60;
      $query = $bdd->prepare('
      DELETE FROM chat_online WHERE online_ip = :ip 
      '); 
      $query->execute(array(
      'ip' => $ip_suppr,
      ));
      }




 function maj_connect() {
    $bdd = bdd_connect();
    $ip = $_SERVER["REMOTE_ADDR"];
    $mail = $_SESSION['mail'];
    $time = time();
    $query = $bdd->prepare('
    SELECT * FROM chat_online WHERE online_user = :mail
    ');
    $query->execute(array(
    'mail' => $mail,
    ));
    $count = $query->rowCount();
      if ($count == 0) {
          $maj = $bdd->prepare("
            INSERT INTO chat_online (online_ip, online_user, online_time)
        VALUES(:online_ip, :online_user, :online_time)
        ");
        $maj->execute(array(
        'online_ip' => $ip,
        'online_user' => $mail,
        'online_time' => time(),
        ));
            }
            else {}
            }









function hello() {
  $heure = date("H");
  $bdd = bdd_connect();
  $query = $bdd->prepare("
    SELECT prenom, nom FROM membres WHERE nom = :nom
    ");
    $query->execute(array(
    'nom' => $_SESSION['nom'],
    ));
    $reponse = $query->fetch();
      $prenom = $reponse['prenom'];
      $nom = $reponse['nom'];
      if ($heure >= 0 && $heure <= 18) {
      echo 'Salut '. $prenom . ' ' . $nom ;
      }
      elseif($heure > 18 && $heure <= 23) {
      echo'Bonsoir '. $prenom . ' ' . $nom ;
      }
          else {
                echo 'C\'est l\'heure de se coucher !';
                }
      }







      function user_connecte() {
  $bdd = bdd_connect();
  $reponse = $bdd->query('SELECT * FROM chat_online');
  while ($donnees = $reponse->fetch()) {
      
      $user_status = $donnees['online_status'];
      
      if ($user_status == 0) {?>
           <a class="lien_info" style="text-decoration:none;color:black;" href="user_info.php?user=<?= $donnees['online_user']?>"><?php echo $donnees['online_user'];?> en ligne il a 
           <h4  class="media-heading"><i style="color: #88C8BC;" class="icon-clock"></i> <span class="timeago" title="<?php echo $donnees['temps']; ?>"><?php echo $donnees['temps']; ?></span> </h4>



              <img src="./image/vert.png" alt="En ligne"/><br /></a><br />
 
          <?php
          }
              elseif ($user_status == 1) { ?>
                 <a class="lien_info" style="text-decoration:none;color:black;" href="user_info.php?user=<?= $donnees['online_user']?>"><?php echo $donnees['online_user'];?> en ligne il a 
                 <h4  class="media-heading"><i style="color: #88C8BC;" class="icon-clock"></i> <span class="timeago" title="<?php echo $donnees['temps']; ?>"><?php echo $donnees['temps']; ?></span> </h4>
                           <img src="./image/orange.png" alt="Occupé"/><br /></a><br />
               <?php }
                    elseif ($user_status == 2) {?>

                      <a class="lien_info" style="text-decoration:none;color:black;" href="user_info.php?user=<?= $donnees['online_user']?>"><?php echo $donnees['online_user'];?> 

                             <h4  class="media-heading"><i style="color: #88C8BC;" class="icon-clock"></i> <span class="timeago" title="<?php echo $donnees['temps']; ?>"><?php echo $donnees['temps']; ?></span> </h4>

                           <img src="./image/rouge.png" alt="Absent"/><br /></a><br />
                     <?php }
                     else {?>

                           <a class="lien_info" style="text-decoration:none;color:black;" href="user_info.php?user=<?= $donnees['online_user']?>"><?php echo $donnees['online_user'];?> en ligne il a
                            <h4  class="media-heading"><i style="color: #88C8BC;" class="icon-clock"></i> <span class="timeago" title="<?php echo $donnees['temps']; ?>"><?php echo $donnees['temps']; ?></span> </h4>
                           <img src="./image/vert.png" /><br /></a><br />

                   <?php   } 
      }
      ?>

      <?php
      }

      function deconnexion() {
  session_destroy();
  
  }

?>
<!--

<script src="js/jquery.timeago.js"></script>
<script src="js/jquery.timeago.fr.js"></script>
<script src="js/jquery.livequery.min.js"></script>
<script type="text/javascript">
$(document).ready(function(){
   $(".timeago").timeago(); 
    });

</script>-->