 <?php    
include('function/function.php');


if(isset($_POST['submit'])) 
{  

     $email = htmlspecialchars($_POST['mail']);
     $password= sha1($_POST['pass']);
    if(!empty($_POST['mail']) AND !empty($_POST['pass']))
    {
   $q = array('email'=>$email,'password'=>$password);     
  $sql = 'SELECT email,password FROM membres WHERE email =:email AND password=:password';    
  $req =$bdd->prepare($sql);     
  $req->execute($q);     
  $count = $req->rowCount($sql);   
   if($count == 1){        
      //Verifier si l'utilisate est actif       
    $sql = 'SELECT email,password FROM membres WHERE email =:email AND password=:password AND verifier =1';         
     $req = $bdd->prepare($sql);        
     $req->execute($q);         
     $actif = $req->rowCount($sql);         
     if($actif == 1){      
          $_SESSION['Auth'] = array('email'=> $email,'password'=> $password);            

       if($actif == 1){ 
         $requser = $bdd->prepare("SELECT * FROM membres WHERE  email = ?  AND password =? ");
      $requser->execute(array($email, $password));
      $userexist = $requser->rowCount();
        if($userexist ==1)
        {
          $is_user_connect = is_user_connect($_POST['mail']);
               if ($is_user_connect == false) {
                    $time = time();
                  user_connect($_SERVER['REMOTE_ADDR'], $_POST['mail']);  $_SESSION['mail'] = htmlspecialchars($_POST['mail']);
                  maj_connect();
          $_SESSION['ip'] = $_SERVER['REMOTE_ADDR'];
          $userinfo = $requser = $requser->fetch();
          $_SESSION['id'] = $userinfo['id'];
          $_SESSION['nom'] = $userinfo['nom'];
          $_SESSION['email'] = $userinfo['email'];
          $_SESSION['avatar'] = $userinfo['avatar'];


          $q = $bdd->prepare("INSERT INTO statut(id_membre) VALUES(?)");

      $q->execute(array($_SESSION['id']));


          if (isset( $_SESSION['id']) AND !empty( $_SESSION['id'])) {
          
           $set_status = $bdd->prepare('UPDATE chat_online SET session = :session, avatar =:avatar,nom = :nom WHERE online_user ="'.$_SESSION['mail'].'"');
           $set_status->execute(array(
            
             'session' => $_SESSION['id'],
             'avatar' => $_SESSION['avatar'],
             'nom' => $_SESSION['nom']

                ));
          }


            header("location:profil.php?id=".$_SESSION['id']);
                }
            else {
            $errors[] = 'Erreur : vous êtez déjà connectés !';
               }
        }
 }         
}else{
 $errors[] = 'Votre compte n\'est pas actif!verifier vos mails pour activer votre compte!';
 }     
 }else{
  //Si utilisateur inconnu
   $errors[] = 'Votre identifiant ou mot de passe ne sont pas bon!';
   }
    }
    else
    {
       $errors[]= "Tous les champs doivent etre completer";  
    }

 }


require('views/login.views.php');

?> 