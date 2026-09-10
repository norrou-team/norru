<?php require('partials/headers_.php'); ?>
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
    $error_message = '';
    $success_message = '';

    // 🔹 Récupération sécurisée des données
    $cust_name = trim($_POST['cust_name']);
    $cust_email = trim($_POST['cust_email']);
    $cust_phone = trim($_POST['cust_phone']);
    $cust_country = trim($_POST['cust_country']);
    $cust_password = $_POST['cust_password'];
    $cust_re_password = $_POST['cust_re_password'];
    $role = isset($_POST['role']) ? $_POST['role'] : 'client';

    // ✅ Validation des champs
    if (empty($cust_name)) {
        $valid = 0;
        $error_message .= "<p class='text-danger'>Veuillez entrer votre nom complet.</p>";
    }

    if (empty($cust_email)) {
        $valid = 0;
        $error_message .= "<p class='text-danger'>Veuillez entrer une adresse e-mail.</p>";
    } elseif (!filter_var($cust_email, FILTER_VALIDATE_EMAIL)) {
        $valid = 0;
        $error_message .= "<p class='text-danger'>Adresse e-mail invalide.</p>";
    } else {
        $stmt = $pdo->prepare("SELECT * FROM tbl_customer WHERE cust_email = ?");
        $stmt->execute([$cust_email]);
        if ($stmt->rowCount() > 0) {
            $user_existing = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($user_existing['cust_status'] == 0) {
                $_SESSION['warning_message'] = "Votre compte existe mais n'est pas encore activé. Veuillez vérifier votre e-mail pour l'activer.";
                header("Location: login.php");
                exit;
            } else {
                $valid = 0;
                $error_message .= "<p class='text-danger'>Cette adresse e-mail est déjà utilisée.</p>";
            }
        }
    }

    // ✅ Vérification téléphone RDC
    if (empty($cust_phone)) {
        $valid = 0;
        $error_message .= "<p class='text-danger'>Veuillez entrer votre numéro de téléphone.</p>";
    } elseif (!preg_match('/^\+243\d{8,9}$/', $cust_phone)) {
        $valid = 0;
        $error_message .= "<p class='text-danger'>Le numéro doit commencer par +243 et contenir 8 à 9 chiffres.</p>";
    }

    if (empty($cust_country)) {
        $valid = 0;
        $error_message .= "<p class='text-danger'>Veuillez sélectionner votre pays.</p>";
    }

    // ✅ Vérification mot de passe
    if (empty($cust_password) || empty($cust_re_password)) {
        $valid = 0;
        $error_message .= "<p class='text-danger'>Veuillez entrer et confirmer le mot de passe.</p>";
    } elseif ($cust_password !== $cust_re_password) {
        $valid = 0;
        $error_message .= "<p class='text-danger'>Les mots de passe ne correspondent pas.</p>";
    } else {
        // 🔹 Vérification force mot de passe
        $score = 0;
        if (strlen($cust_password) >= 8) $score++;
        if (preg_match('/[A-Z]/', $cust_password)) $score++;
        if (preg_match('/[a-z]/', $cust_password)) $score++;
        if (preg_match('/[0-9]/', $cust_password)) $score++;
        if (preg_match('/[\W]/', $cust_password)) $score++;

        if ($score < 4) {
            $valid = 0;
            $error_message .= "<p class='text-danger'>Le mot de passe est trop faible. Il doit contenir au moins 8 caractères, avec majuscule, minuscule, chiffre et caractère spécial.</p>";
        }
    }

    if ($valid == 1) {
        try {
            $pdo->beginTransaction();

            $token = md5(time());
            $cust_datetime = date('Y-m-d H:i:s');
            $cust_timestamp = time();

            // 🔹 Insertion dans tbl_customer avec type_user
            $stmt = $pdo->prepare("INSERT INTO tbl_customer (
                cust_name, cust_cname, cust_email, cust_phone, cust_country,
                cust_address, cust_city, cust_state, cust_zip,
                cust_b_name, cust_b_cname, cust_b_phone, cust_b_country,
                cust_b_address, cust_b_city, cust_b_state, cust_b_zip,
                cust_s_name, cust_s_cname, cust_s_phone, cust_s_country,
                cust_s_address, cust_s_city, cust_s_state, cust_s_zip,
                cust_password, cust_token, cust_datetime, cust_timestamp,
                cust_status, type_user
            ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");

            $stmt->execute([
                strip_tags($cust_name), '', strip_tags($cust_email),
                strip_tags($cust_phone), strip_tags($cust_country),
                '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '',
                md5($cust_password), $token, $cust_datetime, $cust_timestamp, 0, $role
            ]);

            $cust_id = $pdo->lastInsertId();

            // ✅ Si fournisseur → création boutique
            if ($role === 'fournisseur' && !empty($_POST['nom_boutique']) && !empty($_POST['type_boutique'])) {
                $nom_boutique = htmlspecialchars(trim($_POST['nom_boutique']));
                $type_boutique = htmlspecialchars(trim($_POST['type_boutique']));
                $description = htmlspecialchars(trim($_POST['description']));
                $email = htmlspecialchars(trim($_POST['cust_email']));
                $address = htmlspecialchars(trim($_POST['address']));
                $telephone = htmlspecialchars(trim($_POST['cust_phone']));

                // ✅ Vérifier le nom de la boutique (doit commencer par @)
                if (!preg_match('/^@[A-Za-z0-9._-]{5,40}$/', $nom_boutique)) {
                    throw new Exception("Le nom de la boutique doit commencer par @ et contenir 6 à 41 caractères.");
                }

                $stmt = $pdo->prepare("SELECT * FROM tbl_boutiques WHERE nom_boutique = ?");
                $stmt->execute([$nom_boutique]);
                if ($stmt->rowCount() > 0) {
                    throw new Exception("Le nom de la boutique existe déjà.");
                }

                if (mb_strlen($description) < 150) {
                    throw new Exception("La description doit contenir au moins 150 caractères.");
                }

                $stmt = $pdo->prepare("INSERT INTO tbl_boutiques (
                    id_proprietaire, nom_boutique, type_boutique,
                    description_boutique, email, adress_physique, numero_telephone
                ) VALUES (?, ?, ?, ?, ?, ?, ?)");

                $stmt->execute([
                    $cust_id, $nom_boutique, $type_boutique,
                    $description, $email, $address, $telephone
                ]);
            }

            $pdo->commit();

            // 🔹 Envoi e-mail de vérification
            $verify_link = BASE_URL . 'verify.php?email=' . urlencode($cust_email) . '&token=' . $token;
            $subject = "Vérification de votre compte";
            $message = "Bonjour $cust_name,<br><br>
            Veuillez cliquer sur le lien suivant pour activer votre compte :<br>
            <a href='$verify_link'>$verify_link</a><br><br>
            Merci, l’équipe Kimbindu.";
            $headers = "From: support@kimbindu.com\r\n" .
                       "Reply-To: support@kimbindu.com\r\n" .
                       "MIME-Version: 1.0\r\n" .
                       "Content-Type: text/html; charset=UTF-8\r\n";

            mail($cust_email, $subject, $message, $headers);

            // 🔹 Stocker le message dans la session et rediriger vers login.php
            $_SESSION['success_message'] = "Inscription réussie ! Un e-mail de vérification a été envoyé à <strong>$cust_email</strong>. Veuillez l'activer pour accéder à votre profil.";
            header("Location: login.php");
            exit;

        } catch (Exception $e) {
            $pdo->rollBack();
            $error_message .= "<p class='text-danger'>Erreur : " . htmlspecialchars($e->getMessage()) . "</p>";
        }
    }
}
?>

        <!-- End of Header -->

    

    
           <!-- Gestion erreur -->
     
        <?php  require('./gestion_erreur.php');?>
        <!-- End Gestion erreur-->


            <!-- End of Breadcrumb #sign-in.php-->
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

                            <div class="tab-content">
                                
                                <div class="tab-pane active" id="sign-in">



   <form action="" method="post" id="signup-form">
    <?php $csrf->echoInputField(); ?>

    <!-- Informations personnelles -->
    <div class="form-group">
        <label>Nom complet *</label>
        <input type="text" class="form-control" name="cust_name" placeholder="Entrez votre nom" value="<?php if(isset($_POST['cust_name'])){echo $_POST['cust_name'];} ?>" required>
    </div>

    <div class="form-group">
        <label>Adresse e-mail *</label>
        <input type="email" class="form-control" name="cust_email" placeholder="exemple@domaine.com" value="<?php if(isset($_POST['cust_email'])){echo $_POST['cust_email'];} ?>" required>
    </div>
    <div class="form-group">
            <label>pays <span class="required">*</span></label>
            
             <select  name="cust_country" class="form-control">
                                        <option value="">Votre pays</option>
                                    <?php
                                    $statement = $pdo->prepare("SELECT * FROM tbl_country ORDER BY country_name ASC");
                                    $statement->execute();
                                    $result = $statement->fetchAll(PDO::FETCH_ASSOC);                            
                                    foreach ($result as $row) {
                                        ?>
                                        <option value="<?php echo $row['country_id']; ?>"><?php echo $row['country_name']; ?></option>
                                        <?php
                                    }
                                    ?>    
                                    </select>     
        </div>

    <div class="form-group position-relative">
        <label>Numéro de téléphone *</label>
        <input type="tel" class="form-control" id="cust_phone" name="cust_phone" placeholder="+243 123 456 789" value="<?php if(isset($_POST['cust_phone'])){echo $_POST['cust_phone'];} ?>" required>
        <small id="phone-feedback" class="form-text mt-1"></small>
    </div>

    <!-- Mot de passe renforcé -->
    <div class="form-group position-relative">
        <label>Mot de passe *</label>
        <input type="password" class="form-control" id="cust_password" name="cust_password" placeholder="Entrez votre mot de passe" required>
        
        <small class="form-text text-muted">8 caractères minimum, majuscule, minuscule, chiffre et caractère spécial.</small>
        <div id="password-strength" class="mt-1" style="height:6px; background:#e0e0e0; border-radius:5px;">
            <div id="password-strength-bar" style="height:100%; width:0%; border-radius:5px; background:red;"></div>
        </div>
        <small id="password-strength-text" class="form-text mt-1"></small>
    </div>

    <div class="form-group position-relative">
        <label>Confirmer le mot de passe *</label>
        <input type="password" class="form-control" id="cust_re_password" name="cust_re_password" placeholder="Confirmez votre mot de passe" required>
        
        <small id="password-match" class="form-text mt-1"></small>
    </div>

    <!-- Champs fournisseur (animation fluide) -->
    <div id="vendor-fields" class="vendor-fields">
        <div class="form-group">
            <label>Nom de la boutique *</label>
            <input type="text" class="form-control" name="nom_boutique" placeholder="@NomBoutique" value="<?php if(isset($_POST['nom_boutique'])){echo $_POST['nom_boutique'];} ?>">
        </div>

        <div class="form-group">
            <label>Type de boutique *</label>
            <select name="type_boutique" class="form-control">
                <option value="">-- Sélectionner --</option>
                <?php
                $stmt = $pdo->prepare("SELECT * FROM type_boutique ORDER BY type_boutique_nom ASC");
                $stmt->execute();
                $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
                foreach ($rows as $row) {
                    $id = htmlspecialchars($row['id'], ENT_QUOTES, 'UTF-8');
                    $nom = htmlspecialchars($row['type_boutique_nom'], ENT_QUOTES, 'UTF-8');
                    echo "<option value=\"$id\">$nom</option>";
                }
                ?>
            </select>
        </div>

        <div class="form-group">
            <label>Description *</label>
             <textarea placeholder="Exemple : Boutique spécialisée en téléphones et accessoires" name="description" class="form-control" cols="30" rows="10" style="height:100px;" value="<?php if(isset($_POST['description'])){echo $_POST['description'];} ?>"></textarea>
        </div>

        <div class="form-group">
            <label>Adresse physique (facultative)</label>
            <textarea name="address" class="form-control" cols="30" rows="10" style="height:100px;"value="<?php if(isset($_POST['address'])){echo $_POST['address'];} ?>" placeholder="Adresse de votre boutique"></textarea>
        </div>
    </div>

    <!-- Choix Client / Fournisseur stylé -->
    <div class="form-group mt-3">
        <label class="mb-2">Je suis :</label>
       <div class="role-toggle d-flex align-items-center" style="gap: 20px;"> 
    <input type="radio" id="role-customer" name="role" value="client" checked>
    <label for="role-customer" class="role-label">Client</label>

    <input type="radio" id="role-seller" name="role" value="fournisseur">
    <label for="role-seller" class="role-label">Fournisseur</label>
</div>

    </div>

    <!-- Politique de confidentialité -->
    <div class="form-checkbox mt-3">
        <input type="checkbox" id="privacy" name="privacy" required>
        <label for="privacy">J’accepte la <a href="#" class="text-primary">politique de confidentialité</a></label>
    </div>

    <button class="btn btn-primary w-100 py-2 mt-3" type="submit" name="form2">S’enregistrer</button>
</form>

<style>
/* Animation fluide pour les champs fournisseur */
.vendor-fields {
    max-height: 0;
    overflow: hidden;
    opacity: 0;
    transition: all 0.5s ease;
}
.vendor-fields.active {
    max-height: 1000px;
    opacity: 1;
}

/* Client / Fournisseur stylé */
.role-toggle input[type="radio"] { display:none; }
.role-label {
    padding: 8px 20px;
    border-radius: 8px;
    border: 1px solid #ccc;
    cursor: pointer;
    font-weight: 600;
    background-color: #f8f9fa;
    color: #555;
    transition: all 0.3s ease;
}
.role-label:hover { background-color:#e0f7ff; border-color:#00c6ff; }
.role-toggle input[type="radio"]:checked + .role-label {
    background: linear-gradient(90deg, #183544, #00c6ff);
    color: #fff;
    border-color:#00c6ff;
    box-shadow:0 3px 8px rgba(0,0,0,0.15);
    transform:translateY(-2px);
}
</style>

<script>
// Affichage des champs fournisseur
document.addEventListener('DOMContentLoaded', function() {
    const roleCustomer = document.getElementById('role-customer');
    const roleSeller = document.getElementById('role-seller');
    const vendorFields = document.getElementById('vendor-fields');

    function toggleVendorFields() {
        if(roleSeller.checked){
            vendorFields.classList.add('active');
            vendorFields.querySelectorAll('input, select').forEach(el => el.required = true);
        } else {
            vendorFields.classList.remove('active');
            vendorFields.querySelectorAll('input, select').forEach(el => el.required = false);
        }
    }

    roleCustomer.addEventListener('change', toggleVendorFields);
    roleSeller.addEventListener('change', toggleVendorFields);
    toggleVendorFields();

    // Toggle mot de passe
    const togglePass = document.getElementById('toggle-password');
    const passInput = document.getElementById('cust_password');
    togglePass.addEventListener('click', ()=> {
        passInput.type = passInput.type === 'password' ? 'text' : 'password';
    });

    const toggleRePass = document.getElementById('toggle-repassword');
    const rePassInput = document.getElementById('cust_re_password');
    toggleRePass.addEventListener('click', ()=> {
        rePassInput.type = rePassInput.type === 'password' ? 'text' : 'password';
    });

    // Vérification correspondance mot de passe
    const rePasswordInput = document.getElementById('cust_re_password');
    const passwordMatch = document.getElementById('password-match');
    rePasswordInput.addEventListener('input', ()=>{
        if(passInput.value === rePasswordInput.value){
            passwordMatch.textContent = "✅ Les mots de passe correspondent";
            passwordMatch.style.color = "green";
        } else {
            passwordMatch.textContent = "❌ Les mots de passe ne correspondent pas";
            passwordMatch.style.color = "red";
        }
    });

    // Force du mot de passe
    const passwordStrengthBar = document.getElementById('password-strength-bar');
    const passwordStrengthText = document.getElementById('password-strength-text');
    passInput.addEventListener('input', ()=>{
        const val = passInput.value;
        let score = 0;
        if(val.length >= 8) score++;
        if(/[A-Z]/.test(val)) score++;
        if(/[a-z]/.test(val)) score++;
        if(/[0-9]/.test(val)) score++;
        if(/[\W]/.test(val)) score++;
        let percent = (score/5)*100;
        passwordStrengthBar.style.width = percent+'%';
        if(score <=2){
            passwordStrengthBar.style.background='red';
            passwordStrengthText.textContent='Faible';
            passwordStrengthText.style.color='red';
        } else if(score ===3){
            passwordStrengthBar.style.background='orange';
            passwordStrengthText.textContent='Moyen';
            passwordStrengthText.style.color='orange';
        } else if(score >=4){
            passwordStrengthBar.style.background='green';
            passwordStrengthText.textContent='Fort';
            passwordStrengthText.style.color='green';
        }
    });

    // Validation téléphone RDC
    const phoneInput = document.getElementById('cust_phone');
    const phoneFeedback = document.getElementById('phone-feedback');
    phoneInput.addEventListener('input', ()=>{
        const val = phoneInput.value.trim();
        if(!val.startsWith('+243')){
            phoneFeedback.textContent = 'Le numéro doit commencer par +243';
            phoneFeedback.style.color = 'red';
            phoneInput.setCustomValidity('Numéro invalide');
            return;
        }
        const rest = val.slice(4).replace(/\s/g,'');
        if(!/^\d{8,9}$/.test(rest)){
            phoneFeedback.textContent = 'Le numéro après +243 doit contenir 8 ou 9 chiffres uniquement';
            phoneFeedback.style.color = 'red';
            phoneInput.setCustomValidity('Numéro invalide');
            return;
        }
        phoneFeedback.textContent = 'Numéro valide ✅';
        phoneFeedback.style.color = 'green';
        phoneInput.setCustomValidity('');
    });
});
</script>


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
                        </div>
                    </div>
                </div>
            </div>
        </main>
        <!-- End of Main -->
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
         <?php  require('partials/footer.php');?>

    <!-- Plugin JS File -->
    <script src="assets/vendor/jquery/jquery.min.js"></script>
    <script src="assets/vendor/magnific-popup/jquery.magnific-popup.min.js"></script>
    <script src="assets/js/main.min.js"></script>
</body>
</html>