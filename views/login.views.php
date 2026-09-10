<?php require('partials/headers_.php'); ?>
<?php

$success_message = '';

// Récupérer le message de succès
if (isset($_SESSION['success_message'])) {
    $success_message = $_SESSION['success_message'];
    unset($_SESSION['success_message']); // Supprimer après récupération
}

// Récupérer le message d'avertissement
if (isset($_SESSION['warning_message'])) {
    $success_message = $_SESSION['warning_message'];
    unset($_SESSION['warning_message']);
}
?>


<?php
$statement = $pdo->prepare("SELECT * FROM tbl_settings WHERE id=1");
$statement->execute();
$result = $statement->fetchAll(PDO::FETCH_ASSOC);                            
foreach ($result as $row) {
    $banner_registration = $row['banner_registration'];
}
?>

<?php

if (isset($_POST['form2'])) {

    $valid = 1;

    if(empty($_POST['cust_name'])) {
        $valid = 0;
        $error_message .= LANG_VALUE_123."";
    }

    if(empty($_POST['cust_email'])) {
        $valid = 0;
        $error_message .= LANG_VALUE_131."";
    } else {
        if (filter_var($_POST['cust_email'], FILTER_VALIDATE_EMAIL) === false) {
            $valid = 0;
            $error_message .= LANG_VALUE_134."";
        } else {
            $statement = $pdo->prepare("SELECT * FROM tbl_customer WHERE cust_email=?");
            $statement->execute(array($_POST['cust_email']));
            $total = $statement->rowCount();                            
            if($total) {
                $valid = 0;
                $error_message .= LANG_VALUE_147."";
            }
        }
    }

    if(empty($_POST['cust_phone'])) {
        $valid = 0;
        $error_message .= LANG_VALUE_124."";
    }

    if(empty($_POST['cust_address'])) {
        $valid = 0;
        $error_message .= LANG_VALUE_125."";
    }

    if(empty($_POST['cust_country'])) {
        $valid = 0;
        $error_message .= LANG_VALUE_126."";
    }

    if(empty($_POST['cust_city'])) {
        $valid = 0;
        $error_message .= LANG_VALUE_127."";
    }

    //if(empty($_POST['cust_state'])) {
    //    $valid = 0;
    //    $error_message .= LANG_VALUE_128."";
    //}

    //if(empty($_POST['cust_zip'])) {
    //    $valid = 0;
    //    $error_message .= LANG_VALUE_129."";
    //}

    if( empty($_POST['cust_password']) || empty($_POST['cust_re_password']) ) {
        $valid = 0;
        $error_message .= LANG_VALUE_138."";
    }

    if( !empty($_POST['cust_password']) && !empty($_POST['cust_re_password']) ) {
        if($_POST['cust_password'] != $_POST['cust_re_password']) {
            $valid = 0;
            $error_message .= LANG_VALUE_139."";
        }
    }

    if($valid == 1) {

        $token = md5(time());
        $cust_datetime = date('Y-m-d h:i:s');
        $cust_timestamp = time();

        // saving into the database
        $statement = $pdo->prepare("INSERT INTO tbl_customer (
                                   
                                        cust_name,
                                        cust_cname,
                                        cust_email,
                                        cust_phone,
                                        cust_country,
                                        cust_address,
                                        cust_city,
                                        cust_state,
                                        cust_zip,
                                        cust_b_name,
                                        cust_b_cname,
                                        cust_b_phone,
                                        cust_b_country,
                                        cust_b_address,
                                        cust_b_city,
                                        cust_b_state,
                                        cust_b_zip,
                                        cust_s_name,
                                        cust_s_cname,
                                        cust_s_phone,
                                        cust_s_country,
                                        cust_s_address,
                                        cust_s_city,
                                        cust_s_state,
                                        cust_s_zip,
                                        cust_password,
                                        cust_token,
                                        cust_datetime,
                                        cust_timestamp,
                                        cust_status
                                    ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
        $statement->execute(array(
                                        strip_tags($_POST['cust_name']),
                                        strip_tags($_POST['cust_cname']),
                                        strip_tags($_POST['cust_email']),
                                        strip_tags($_POST['cust_phone']),
                                        strip_tags($_POST['cust_country']),
                                        strip_tags($_POST['cust_address']),
                                        strip_tags($_POST['cust_city']),
                                        '',
                                        '',
                                        '',
                                        '',
                                        '',
                                        '',
                                        '',
                                        '',
                                        '',
                                        '',
                                        '',
                                        '',
                                        '',
                                        '',
                                        '',
                                        '',
                                        '',
                                        '',
                                        md5($_POST['cust_password']),
                                        $token,
                                        $cust_datetime,
                                        $cust_timestamp,
                                        0
                                    ));

        // Send email for confirmation of the account
        $to = $_POST['cust_email'];
        
        $subject = LANG_VALUE_150;
        $verify_link = BASE_URL.'verify.php?email='.$to.'&token='.$token;
        $message = '
'.LANG_VALUE_151.'<br><br>

<a href="'.$verify_link.'">'.$verify_link.'</a>';

        $headers = "From: michegutu@gmail.com" . BASE_URL . "\r\n" .
                   "Reply-To: michegutu@gmail.com" . BASE_URL . "\r\n" .
                   "X-Mailer: PHP/" . phpversion() . "\r\n" . 
                   "MIME-Version: 1.0\r\n" . 
                   "Content-Type: text/html; charset=ISO-8859-1\r\n";
        
        // Sending Email
        mail($to, $subject, $message, $headers);

        unset($_POST['cust_name']);
        unset($_POST['cust_cname']);
        unset($_POST['cust_email']);
        unset($_POST['cust_phone']);
        unset($_POST['cust_address']);
        unset($_POST['cust_city']);
        unset($_POST['cust_state']);
        unset($_POST['cust_zip']);

        $success_message = LANG_VALUE_152;
    }
}
?>



<?php
$statement = $pdo->prepare("SELECT * FROM tbl_settings WHERE id=1");
$statement->execute();
$result = $statement->fetchAll(PDO::FETCH_ASSOC);                            
foreach ($result as $row) {
    $banner_login = $row['banner_login'];
}
?>
<!-- login form -->
<?php
if (isset($_POST['form1'])) {
    $error_message = '';
    $cust_email = trim(strip_tags($_POST['cust_email'] ?? ''));
    $cust_password = trim(strip_tags($_POST['cust_password'] ?? ''));
    $remember = isset($_POST['remember1']); // Case "Souvenez-vous de moi"

    if (empty($cust_email) || empty($cust_password)) {
        $error_message = "Veuillez remplir tous les champs requis.";
    } else {
        $stmt = $pdo->prepare("SELECT cust_id, cust_password, cust_status,cust_name, photo_profil, type_user 
                               FROM tbl_customer WHERE cust_email = ? LIMIT 1");
        $stmt->execute([$cust_email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user) {
            $error_message = "Aucun compte trouvé avec cette adresse e-mail.";
        } elseif ($user['cust_password'] !== md5($cust_password)) {
            $error_message = "Le mot de passe est incorrect.";
        } elseif ($user['cust_status'] == 0) {
            $error_message = "Votre compte n’est pas encore activé. Veuillez vérifier votre e-mail.";
        } else {
            // Normalisation et vérification stricte
            $raw_type = $user['type_user'] ?? '';
            $type_user = is_string($raw_type) ? strtolower(trim($raw_type)) : '';

            // ✅ Gestion du cookie "Souvenez-vous de moi"
            if ($remember) {
                // Cookie valable 30 jours
                setcookie("remember_email", $cust_email, time() + (30 * 24 * 60 * 60), "/");
            } else {
                // Supprime le cookie si décoché
                setcookie("remember_email", "", time() - 3600, "/");
            }

            // ✅ Redirection selon le type d’utilisateur
            if ($type_user === 'client') {
                $_SESSION['customer'] = $user;
                $_SESSION['customer']['photo'] = $user['photo_profil'];
                $_SESSION['customer']['cust_name'] = $user['cust_name'];
                $_SESSION['customer']['cust_country'] = $user['cust_country'];
                header("Location: " . BASE_URL . "profil.php");
                exit;
            } elseif ($type_user === 'fournisseur') {
                $_SESSION['customer'] = $user;
                $_SESSION['customer']['photo'] = $user['photo_profil'];
                $_SESSION['customer']['cust_name'] = $user['cust_name'];
                $_SESSION['customer']['cust_country'] = $user['cust_country'];
                header("Location: " . BASE_URL . "profil_fournisseur.php");
                exit;
            } else {
                $error_message = "Type d'utilisateur non reconnu. Contactez l’administrateur.";
            }
        }
    }
}

// Si le cookie existe, on le récupère pour pré-remplir le champ email
$remembered_email = $_COOKIE['remember_email'] ?? '';
?>

<?php


$success_message = '';

if (isset($_SESSION['success_message_'])) {
    $success_message = $_SESSION['success_message_'];
    unset($_SESSION['success_message_']); // Supprime le message après affichage (flash)
}
?>



        <!-- End of Header -->

        <!-- Start of Main -->
        <main class="main login-page">
            <!-- Start of Page Header
            <div class="page-header">
                <div class="container">
                    <h1 class="page-title mb-0">Mon compte</h1>
                </div>
            </div> -->
            <!-- End of Page Header -->

           
        <!-- Gestion erreur -->
     
        <?php  require('./gestion_erreur.php');?>
        <!-- End Gestion erreur-->

            <!-- End of Breadcrumb #sign-in.php-->
            <div class="page-content">
                <div class="container">
                    <div class="login-popup">
                        <div class="tab tab-nav-boxed tab-nav-center tab-nav-underline">
                           <?php
$current_page = basename($_SERVER['PHP_SELF']);
?>

<div class="auth-tabs-wrapper">
    <div class="auth-tabs-container">
        <div class="auth-tab <?= ($current_page == 'login.php') ? 'active' : '' ?>" data-target="login.php">
            <div class="tab-icon">
                <i class="fas fa-sign-in-alt"></i>
            </div>
            <div class="tab-content-text">
                <span class="tab-title">Connexion</span>
                <span class="tab-subtitle">Accédez à votre compte</span>
            </div>
        </div>
        <div class="auth-tab <?= ($current_page == 'sign-up.php') ? 'active' : '' ?>" data-target="sign-up.php">
            <div class="tab-icon">
                <i class="fas fa-user-plus"></i>
            </div>
            <div class="tab-content-text">
                <span class="tab-title">S'enregistrer</span>
                <span class="tab-subtitle">Créez un nouveau compte</span>
            </div>
        </div>
    </div>
    <div class="active-indicator"></div>
</div>

<style>
/* ========================================
   🎨 PREMIUM AUTH TABS DESIGN
======================================== */

/* Wrapper principal */
.auth-tabs-wrapper {
    position: relative;
    margin: 0 auto 25px;
    max-width: 500px;
    padding: 0 15px;
}

/* Conteneur des onglets */
.auth-tabs-container {
    display: flex;
    flex-direction: column;
    justify-content: center;
    align-items: stretch;
    gap: 15px;
    padding: 0;
    position: relative;
}

/* Onglets */
.auth-tab {
    flex: none;
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 18px 26px;
    background: #ffffff;
    border: 2px solid #e8e8e8;
    border-radius: 12px;
    cursor: pointer;
    transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    position: relative;
    overflow: hidden;
    user-select: none;
    min-height: 70px;
    width: 100%;
}

/* Effet de vague au survol */
.auth-tab::before {
    content: '';
    position: absolute;
    top: 50%;
    left: 50%;
    width: 0;
    height: 0;
    border-radius: 50%;
    background: radial-gradient(circle, rgba(24, 53, 68, 0.1) 0%, transparent 70%);
    transform: translate(-50%, -50%);
    transition: width 0.6s ease, height 0.6s ease;
}

.auth-tab:hover::before {
    width: 300%;
    height: 300%;
}

/* Icône */
.tab-icon {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 42px;
    height: 42px;
    border-radius: 10px;
    background: linear-gradient(135deg, #f5f7fa 0%, #e8ebf0 100%);
    transition: all 0.4s ease;
    flex-shrink: 0;
}

.tab-icon i {
    font-size: 18px;
    color: #666;
    transition: all 0.4s ease;
}

/* Contenu texte */
.tab-content-text {
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    gap: 5px;
}

.tab-title {
    font-size: 15px;
    font-weight: 700;
    color: #333;
    transition: all 0.3s ease;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.tab-subtitle {
    font-size: 13px;
    color: #999;
    font-weight: 400;
    transition: all 0.3s ease;
    line-height: 1.3;
    display: block;
}

/* État hover */
.auth-tab:hover {
    border-color: #d0d0d0;
    transform: translateY(-3px);
    box-shadow: 0 8px 20px rgba(0, 0, 0, 0.08);
}

.auth-tab:hover .tab-icon {
    background: linear-gradient(135deg, #e8ebf0 0%, #dce0e8 100%);
    transform: scale(1.05);
}

.auth-tab:hover .tab-icon i {
    color: #333;
    transform: scale(1.1);
}

/* État actif */
.auth-tab.active {
    background: linear-gradient(135deg, #183544 0%, #1e4a5f 50%, #00c6ff 100%);
    border-color: #183544;
    box-shadow: 
        0 8px 20px rgba(24, 53, 68, 0.25),
        0 3px 12px rgba(0, 198, 255, 0.15);
    transform: translateY(-2px);
}

.auth-tab.active .tab-icon {
    background: rgba(255, 255, 255, 0.2);
    backdrop-filter: blur(10px);
}

.auth-tab.active .tab-icon i {
    color: #ffffff;
    transform: scale(1.15);
}

.auth-tab.active .tab-title {
    color: #ffffff;
}

.auth-tab.active .tab-subtitle {
    color: rgba(255, 255, 255, 0.8);
}

/* Animation de pulse sur l'onglet actif */
@keyframes pulse {
    0%, 100% {
        box-shadow: 
            0 8px 20px rgba(24, 53, 68, 0.25),
            0 3px 12px rgba(0, 198, 255, 0.15);
    }
    50% {
        box-shadow: 
            0 10px 25px rgba(24, 53, 68, 0.3),
            0 4px 15px rgba(0, 198, 255, 0.2);
    }
}

.auth-tab.active {
    animation: pulse 2s ease-in-out infinite;
}

/* Animation au chargement */
@keyframes slideInDown {
    from {
        opacity: 0;
        transform: translateY(-20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.auth-tabs-wrapper {
    animation: slideInDown 0.6s ease-out;
}

/* ========================================
   🎨 MOBILE RESPONSIVE DESIGN
======================================== */

@media (max-width: 768px) {
    /* Page principale login */
    .login-page {
        padding: 0 !important;
        margin: 0 !important;
    }

    /* Container adapté */
    .login-page .container {
        padding: 0 15px;
        max-width: 100%;
    }

    /* Breadcrumb plus compact */
    .breadcrumb-nav {
        padding: 10px 0;
        font-size: 13px;
    }

    .breadcrumb-nav .breadcrumb li {
        font-size: 13px;
    }

    /* Login popup responsive */
    .login-popup {
        margin: 15px 0;
        padding: 20px 15px;
        border-radius: 12px;
        box-shadow: 0 4px 16px rgba(0,0,0,0.08);
    }

    /* Onglets empilés sur mobile */
    .auth-tabs-container {
        flex-direction: column;
        gap: 12px;
        width: 100%;
        margin-bottom: 20px;
    }

    .auth-tab {
        width: 100%;
        text-align: center;
        font-size: 14px;
        padding: 12px 20px;
        border-radius: 8px;
    }

    .auth-tab.active {
        border-radius: 8px;
    }

    /* Afficher les sous-titres sur mobile */
    .tab-subtitle {
        display: block;
    }

    /* Formulaires */
    .tab-content {
        padding: 10px 0;
    }

    .form-group {
        margin-bottom: 15px;
    }

    .form-group label {
        font-size: 14px;
        font-weight: 600;
        margin-bottom: 6px;
        color: #333;
    }

    .form-control {
        font-size: 15px;
        padding: 12px 15px;
        border-radius: 8px;
        border: 1.5px solid #e0e0e0;
        transition: all 0.3s ease;
    }

    .form-control:focus {
        border-color: #183544;
        box-shadow: 0 0 0 3px rgba(24, 53, 68, 0.1);
    }

    /* Checkbox et labels */
    .form-checkbox {
        flex-direction: column;
        align-items: flex-start !important;
        gap: 10px;
    }

    .custom-checkbox {
        width: 20px;
        height: 20px;
    }

    label[for="remember1"] {
        font-size: 14px;
    }

    .forgot-link {
        font-size: 13px;
        margin-top: 5px;
    }

    /* Boutons */
    .btn-primary {
        padding: 14px 20px;
        font-size: 15px;
        font-weight: 600;
        border-radius: 8px;
        border: none;
        background: linear-gradient(135deg, #183544 0%, #00c6ff 100%);
        transition: all 0.3s ease;
    }

    .btn-primary:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 20px rgba(24, 53, 68, 0.3);
    }

    /* Social icons */
    .social-icons {
        margin: 20px 0;
        gap: 15px;
    }

    .social-icon {
        width: 45px;
        height: 45px;
        font-size: 20px;
    }

    /* Textes et paragraphes */
    .text-center {
        font-size: 14px;
        margin: 15px 0;
    }

    p {
        font-size: 13px;
        line-height: 1.6;
    }

    /* Liens */
    a {
        font-size: 14px;
    }
}

/* ========================================
   📱 EXTRA SMALL MOBILE (< 480px)
======================================== */

@media (max-width: 480px) {
    .login-popup {
        padding: 15px 10px;
        margin: 10px 0;
    }

    .auth-tab {
        font-size: 13px;
        padding: 10px 15px;
    }

    .form-control {
        font-size: 14px;
        padding: 10px 12px;
    }

    .btn-primary {
        padding: 12px 15px;
        font-size: 14px;
    }

    .social-icon {
        width: 40px;
        height: 40px;
        font-size: 18px;
    }
}

/* Extra mobile tweaks: reduce top spacing between tabs and the sign-in form */
@media (max-width: 768px) {
    .auth-tabs-wrapper { margin-bottom: 8px !important; }
    .auth-tabs-container { gap: 8px !important; }
    .login-popup { padding-top: 10px !important; margin-top: 6px !important; }
    .tab-content { padding-top: 6px !important; }
    /* ensure first input sits close under the tabs */
    .tab-pane#sign-in .form-group:first-child { margin-top: 0 !important; }
}

/* ========================================
   🌙 DARK MODE SUPPORT
======================================== */

@media (prefers-color-scheme: dark) {
    .login-popup {
        background: #1a1f2e;
        color: #e0e0e0;
    }

    .form-control {
        background: #2a2f3e;
        border-color: #3a3f4e;
        color: #e0e0e0;
    }

    .form-control:focus {
        border-color: #00c6ff;
    }

    .form-group label {
        color: #e0e0e0;
    }
}

</style>

<script>
// ✅ Rendre les onglets cliquables
document.querySelectorAll('.auth-tab').forEach(tab => {
    tab.addEventListener('click', () => {
        const targetPage = tab.getAttribute('data-target');
        if (targetPage) {
            tab.style.transform = "scale(0.98)";
            tab.style.opacity = "0.9";
            setTimeout(() => {
                window.location.href = targetPage;
            }, 150);
        }
    });
});
</script>
<style type="text/css">
    .custom-checkbox {
    width: 18px;
    height: 18px;
    accent-color: #007bff;
    cursor: pointer;
}

label[for="remember1"] {
    font-size: 14px;
    margin-left: 6px;
    color: #555;
}

.forgot-link {
    font-size: 14px;
    color: #007bff;
    text-decoration: none;
}

.forgot-link:hover {
    color: #0056b3;
    text-decoration: underline;
}

</style>
                            <link rel="stylesheet" href="assets/css/modern-login-compact.css">
                            <div class="tab-content">
                                
                                <div class="tab-pane active" id="sign-in">
                                    <form action="" method="post">
    <?php $csrf->echoInputField(); ?>

    <div class="form-group">
        <label>Nom d’utilisateur ou adresse e-mail *</label>
        <input type="text" class="form-control" id="email" name="cust_email" 
               value="<?= htmlspecialchars($remembered_email) ?>" required>
    </div>

    <div class="form-group mb-0">
        <label>Mot de passe *</label>
        <input type="password" id="pass" name="cust_password" class="form-control" required>
    </div>

    <div class="form-checkbox d-flex align-items-center justify-content-between mt-3 mb-3">
        <div>
            <input type="checkbox" class="custom-checkbox" id="remember1" name="remember1"
                   <?= isset($_COOKIE['remember_email']) ? 'checked' : '' ?>>
            <label for="remember1">Souvenez-vous de moi</label>
        </div>
        <a href="#" class="forgot-link">Mot de passe oublié ?</a>
    </div>

    <button class="btn btn-primary w-100 py-2" name="form1" type="submit">Connexion</button>
</form>

                                </div>
                                  
                                <div class="tab-pane" id="sign-up">
                                    <div class="form-group">
                                        <label>Votre adresse e-mail *</label>
                                        <input type="text" class="form-control" name="email_1" id="email_1" required>
                                    </div>
                                    <div class="form-group mb-5">
                                        <label>Mot de passe*</label>
                                        <input type="text" class="form-control" name="password_1" id="password_1" required>
                                    </div>
                                    <div class="checkbox-content login-vendor">
                                        <div class="form-group mb-5">
                                            <label>Prénom*</label>
                                            <input type="text" class="form-control" name="first-name" id="first-name" required>
                                        </div>
                                        <div class="form-group mb-5">
                                            <label>Nom*</label>
                                            <input type="text" class="form-control" name="last-name" id="last-name" required>
                                        </div>
                                        <div class="form-group mb-5">
                                            <label>Nom de la boutique *</label>
                                            <input type="text" class="form-control" name="shop-name" id="shop-name" required placeholder="@Kimrah">
                                        </div>
                                       <div class="form-group mb-5">
                                    <label for="">Type Boutique *</label>
                                     <select name="type_boutique" class="form-control">
                                        <option value="">-- Type boutique --</option>
                                        <?php
                                    $statement = $pdo->prepare("SELECT * FROM type_boutique ORDER BY type_boutique_nom  ASC");
                                    $statement->execute();
                                    $result = $statement->fetchAll(PDO::FETCH_ASSOC);                            
                                    foreach ($result as $row) {
                                        ?>
                                        <option value="<?php echo $row['id']; ?>"><?php echo $row['type_boutique_nom']; ?></option>
                                        <?php
                                    }
                                    ?>   
                                    </select>
                                </div>
                                    
                                        <div class="form-group mb-5">
                                            <label>Description *</label>
                                            <input type="text" class="form-control" name="shop-url" id="shop-url" required>
                                        </div>
                                        <div class="form-group mb-5">
                                            <label>Numéro de téléphone*</label>
                                            <input type="text" class="form-control" name="phone-number" id="phone-number" required>
                                        </div>
                                         <div class="form-group mb-5">
                                            <label>Adresse physique (facultative)</label>
                                            <input type="text" class="form-control" name="last-name" id="Adresse" required>
                                        </div>
                                    </div>
                                    <div class="form-checkbox user-checkbox mt-0">
                                        <input type="checkbox" class="custom-checkbox checkbox-round active" id="check-customer" name="check-customer" required="">
                                        <label for="check-customer" class="check-customer mb-1">Je suis un client</label>
                                        <br>
                                        <input type="checkbox" class="custom-checkbox checkbox-round" id="check-seller" name="check-seller" required="">
                                        <label for="check-seller" class="check-seller">Je suis un vendeur</label>
                                    </div>
                                    <p>Vos données personnelles seront utilisées pour améliorer votre expérience sur l’ensemble de ce site, pour gérer l’accès à votre compte, et à d’autres fins décrites dans notre <a href="#" class="text-primary">politique de confidentialité.</a>.</p>
                                    <a href="#" class="d-block mb-5 text-primary">S’inscrire en tant que fournisseur ?</a>
                                    <div class="form-checkbox d-flex align-items-center justify-content-between mb-5">
                                        <input type="checkbox" class="custom-checkbox" id="remember" name="remember" required="">
                                        <label for="remember" class="font-size-md">J’accepte la  <a  href="#" class="text-primary font-size-md">politique de confidentialité</a></label>
                                    </div>
                                    <a href="#" class="btn btn-primary">S’enregistrer</a>
                                </div>
                            </div>
                            
                            <!-- Séparateur élégant -->
                            <div class="social-separator">
                                <span class="separator-line"></span>
                                <span class="separator-text">Ou continuez avec</span>
                                <span class="separator-line"></span>
                            </div>

                            <!-- Boutons sociaux premium -->
                            <div class="social-login-container">
                                <a href="#" class="social-login-btn facebook-btn" title="Continuer avec Facebook">
                                    <i class="fab fa-facebook-f"></i>
                                </a>
                                <a href="#" class="social-login-btn google-btn" title="Continuer avec Google">
                                    <i class="fab fa-google"></i>
                                </a>
                                <a href="#" class="social-login-btn apple-btn" title="Continuer avec Apple">
                                    <i class="fab fa-apple"></i>
                                </a>
                            </div>

<style>
/* ========================================
   🎨 SOCIAL LOGIN PREMIUM DESIGN
======================================== */

/* Séparateur élégant */
.social-separator {
    display: flex;
    align-items: center;
    margin: 30px 0 25px;
    gap: 15px;
}

.separator-line {
    flex: 1;
    height: 1px;
    background: linear-gradient(90deg, 
        transparent 0%, 
        #e0e0e0 50%, 
        transparent 100%);
}

.separator-text {
    font-size: 13px;
    font-weight: 500;
    color: #999;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    white-space: nowrap;
}

/* Container des boutons sociaux */
.social-login-container {
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 15px;
    margin-bottom: 20px;
}

/* Boutons sociaux - Icônes seulement */
.social-login-btn {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 50px;
    height: 50px;
    padding: 0;
    border-radius: 50%;
    font-size: 20px;
    font-weight: 600;
    text-decoration: none;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    border: 2px solid transparent;
    position: relative;
    overflow: hidden;
}

.social-login-btn::before {
    content: '';
    position: absolute;
    top: 50%;
    left: 50%;
    width: 0;
    height: 0;
    border-radius: 50%;
    background: rgba(255, 255, 255, 0.2);
    transform: translate(-50%, -50%);
    transition: width 0.5s ease, height 0.5s ease;
}

.social-login-btn:hover::before {
    width: 120px;
    height: 120px;
}

.social-login-btn i {
    font-size: 22px;
    z-index: 1;
}

/* Facebook */
.facebook-btn {
    background: linear-gradient(135deg, #1877f2 0%, #0c63d4 100%);
    color: #ffffff;
    box-shadow: 0 4px 15px rgba(24, 119, 242, 0.3);
}

.facebook-btn:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 25px rgba(24, 119, 242, 0.4);
    color: #ffffff;
}

/* Google */
.google-btn {
    background: #ffffff;
    color: #333;
    border-color: #e0e0e0;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
}

.google-btn:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
    border-color: #d0d0d0;
}

.google-btn i {
    background: linear-gradient(135deg, #4285f4, #ea4335, #fbbc05, #34a853);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
}

/* Apple */
.apple-btn {
    background: linear-gradient(135deg, #000000 0%, #2d2d2d 100%);
    color: #ffffff;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.3);
}

.apple-btn:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.4);
    color: #ffffff;
}

/* ========================================
   📱 RESPONSIVE MOBILE
======================================== */

@media (max-width: 768px) {
    .social-login-container {
        gap: 12px;
    }

    .social-login-btn {
        width: 48px;
        height: 48px;
    }

    .social-login-btn i {
        font-size: 20px;
    }

    .social-separator {
        margin: 25px 0 20px;
    }

    .separator-text {
        font-size: 12px;
    }
}

@media (max-width: 480px) {
    .social-login-btn {
        width: 45px;
        height: 45px;
    }

    .social-login-btn i {
        font-size: 18px;
    }
}

/* ========================================
   🌙 DARK MODE
======================================== */

@media (prefers-color-scheme: dark) {
    .separator-line {
        background: linear-gradient(90deg, 
            transparent 0%, 
            #3a3a3a 50%, 
            transparent 100%);
    }

    .separator-text {
        color: #888;
    }

    .google-btn {
        background: #2a2a2a;
        border-color: #3a3a3a;
        color: #e0e0e0;
    }

    .google-btn:hover {
        background: #333;
        border-color: #444;
    }
}

/* Animation au chargement */
@keyframes fadeInUp {
    from {
        opacity: 0;
        transform: translateY(20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.social-login-container {
    animation: fadeInUp 0.6s ease-out;
}

.social-separator {
    animation: fadeInUp 0.5s ease-out;
}
</style>

                        </div>
                    </div>
                </div>
            </div>
        </main>
        <!-- End of Main -->

         <?php  require('partials/footer.php');?>

    <!-- Plugin JS File -->
    <script src="assets/vendor/jquery/jquery.min.js"></script>
    <script src="assets/vendor/magnific-popup/jquery.magnific-popup.min.js"></script>
    <script src="assets/js/main.min.js"></script>
</body>
</html>

