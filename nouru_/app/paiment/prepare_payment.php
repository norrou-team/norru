<?php
/**
 * Préparation du paiement MaxiCash
 * Ce fichier prépare les données et génère le formulaire de redirection vers MaxiCash
 */

session_start();
require_once dirname(__DIR__) . '/api_php/_commerce_finance.php';

// Configuration MaxiCash
define('MAXICASH_MERCHANT_ID', trim((string)getenv('MAXICASH_MERCHANT_ID')));
define('MAXICASH_MERCHANT_PASSWORD', trim((string)getenv('MAXICASH_MERCHANT_PASSWORD')));
define('MAXICASH_API_URL', trim((string)(getenv('MAXICASH_API_URL') ?: 'https://api-testbed.maxicashme.com/PayEntryPost')));

$paymentBase = trim((string)getenv('NOURU_PAYMENT_PUBLIC_BASE'));
if ($paymentBase === '') {
    $apiBase = rtrim((string)getenv('EXPO_PUBLIC_API_BASE_URL'), '/');
    if ($apiBase !== '') {
        $paymentBase = $apiBase . '/nouru_/app/paiment';
    } else {
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = (string)($_SERVER['HTTP_HOST'] ?? 'api.kimrah.com');
        $paymentBase = $scheme . '://' . $host . '/nouru_/app/paiment';
    }
}
define('SITE_URL', rtrim($paymentBase, '/'));

// Fonction pour nettoyer les données
function sanitizeInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

// Vérifier la méthode de requête
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: donation.html');
    exit;
}

try {
    if (MAXICASH_MERCHANT_ID === '' || MAXICASH_MERCHANT_PASSWORD === '') {
        throw new RuntimeException('MaxiCash doit être configuré avec les variables serveur MAXICASH_MERCHANT_ID et MAXICASH_MERCHANT_PASSWORD.');
    }
    // Récupérer et nettoyer les données
    $cause = sanitizeInput($_POST['cause'] ?? '');
    $amount = floatval($_POST['amount'] ?? 0);
    
    // MaxiCash attend le montant en centimes (multiplier par 100)
    $amountInCents = $amount * 100;
    
    // Debug - Log le montant reçu
    error_log("Montant reçu du formulaire: " . $_POST['amount']);
    error_log("Montant en dollars: " . $amount);
    error_log("Montant en centimes pour MaxiCash: " . $amountInCents);
    
    $donationType = sanitizeInput($_POST['donation_type'] ?? 'unique');
    $prenom = sanitizeInput($_POST['prenom'] ?? '');
    $nom = sanitizeInput($_POST['nom'] ?? '');
    $email = sanitizeInput($_POST['email'] ?? '');
    $telephone = sanitizeInput($_POST['telephone'] ?? '');
    $adresse = sanitizeInput($_POST['adresse'] ?? '');
    $ville = sanitizeInput($_POST['ville'] ?? '');
    $pays = sanitizeInput($_POST['pays'] ?? 'RDC');
    $newsletter = isset($_POST['newsletter']) ? 1 : 0;
    
    // Validation des données obligatoires
    $errors = [];
    
    if (empty($cause)) {
        $errors[] = 'La cause est obligatoire';
    }
    
    if ($amount < 1) {
        $errors[] = 'Le montant doit être supérieur à 0$';
    }
    
    if (empty($prenom) || empty($nom)) {
        $errors[] = 'Le nom et le prénom sont obligatoires';
    }
    
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Adresse email invalide';
    }
    
    if (empty($telephone)) {
        $errors[] = 'Le numéro de téléphone est obligatoire';
    }
    
    // Si des erreurs existent, retourner à la page de don
    if (!empty($errors)) {
        $_SESSION['error'] = implode(', ', $errors);
        header('Location: donation.html');
        exit;
    }
    
    // Générer un ID de transaction unique
    $transactionId = 'DON-' . date('Ymd') . '-' . strtoupper(substr(md5(uniqid()), 0, 8));
    
    // Enregistrer les données dans la session pour le callback
    $_SESSION['donation_data'] = [
        'transaction_id' => $transactionId,
        'cause' => $cause,
        'amount' => $amount,
        'donation_type' => $donationType,
        'prenom' => $prenom,
        'nom' => $nom,
        'email' => $email,
        'telephone' => $telephone,
        'adresse' => $adresse,
        'ville' => $ville,
        'pays' => $pays,
        'newsletter' => $newsletter,
        'date' => date('Y-m-d H:i:s')
    ];
    
    // Enregistrer temporairement dans un fichier (optionnel)
    $logFile = 'donations_pending.txt';
    $logEntry = date('Y-m-d H:i:s') . ' | ' . 
                $transactionId . ' | ' . 
                $nom . ' ' . $prenom . ' | ' . 
                $email . ' | ' . 
                $amount . '$ | ' . 
                $cause . ' | ' . 
                $telephone . "\n";
    file_put_contents($logFile, $logEntry, FILE_APPEND);
    
    // Préparer les URLs de callback
    $successUrl = SITE_URL . '/payment_success.php';
    $cancelUrl = SITE_URL . '/payment_cancel.php';
    $declineUrl = SITE_URL . '/payment_decline.php';
    $notifyUrl = SITE_URL . '/payment_notify.php';
    
    ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Redirection vers MaxiCash...</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .redirect-container {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            text-align: center;
            padding: 2rem;
        }
        .spinner {
            width: 60px;
            height: 60px;
            border: 5px solid rgba(255, 255, 255, 0.3);
            border-top-color: white;
            border-radius: 50%;
            animation: spin 1s linear infinite;
            margin-bottom: 2rem;
        }
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
        .redirect-info {
            background: rgba(255, 255, 255, 0.1);
            padding: 2rem;
            border-radius: 10px;
            max-width: 500px;
        }
        .redirect-info h2 {
            margin-bottom: 1rem;
        }
        .transaction-details {
            background: rgba(255, 255, 255, 0.1);
            padding: 1rem;
            border-radius: 5px;
            margin: 1rem 0;
            text-align: left;
        }
        .transaction-details p {
            margin: 0.5rem 0;
        }
    </style>
</head>
<body>
    <div class="redirect-container">
        <div class="spinner"></div>
        <div class="redirect-info">
            <h2>Redirection vers MaxiCash...</h2>
            <p>Vous allez être redirigé vers la plateforme sécurisée MaxiCash pour finaliser votre paiement.</p>
            
            <div class="transaction-details">
                <h3>Détails de votre don :</h3>
                <p><strong>ID Transaction:</strong> <?php echo $transactionId; ?></p>
                <p><strong>Montant:</strong> <?php echo number_format($amount, 2); ?> USD</p>
                <p><strong>Cause:</strong> <?php echo ucfirst($cause); ?></p>
                <p><strong>Donateur:</strong> <?php echo $prenom . ' ' . $nom; ?></p>
            </div>
            
            <p><small>Si vous n'êtes pas redirigé automatiquement, cliquez sur le bouton ci-dessous</small></p>
        </div>
        
        <!-- Formulaire de redirection automatique vers MaxiCash -->
        <form id="maxicashForm" action="<?php echo MAXICASH_API_URL; ?>" method="POST">
            <input type="hidden" name="PayType" value="MaxiCash">
            <input type="hidden" name="amount" value="<?php echo $amountInCents; ?>">
            <input type="hidden" name="currency" value="USD">
            <input type="hidden" name="phone" value="<?php echo $telephone; ?>">
            <input type="hidden" name="email" value="<?php echo $email; ?>">
            <input type="hidden" name="firstName" value="<?php echo $prenom; ?>">
            <input type="hidden" name="lastName" value="<?php echo $nom; ?>">
            <input type="hidden" name="merchantId" value="<?php echo MAXICASH_MERCHANT_ID; ?>">
            <input type="hidden" name="merchantPassword" value="<?php echo MAXICASH_MERCHANT_PASSWORD; ?>">
            <input type="hidden" name="language" value="fr">
            <input type="hidden" name="reference" value="<?php echo $transactionId; ?>">
            <input type="hidden" name="accepturl" value="<?php echo $successUrl; ?>">
            <input type="hidden" name="cancelurl" value="<?php echo $cancelUrl; ?>">
            <input type="hidden" name="declineurl" value="<?php echo $declineUrl; ?>">
            <input type="hidden" name="notifyurl" value="<?php echo $notifyUrl; ?>">
            
            <button type="submit" class="btn btn-light" style="margin-top: 2rem;">
                Cliquez ici si vous n'êtes pas redirigé
            </button>
        </form>
    </div>
    
    <script>
        // Soumission automatique après 2 secondes
        setTimeout(function() {
            document.getElementById('maxicashForm').submit();
        }, 2000);
    </script>
</body>
</html>
    <?php
    
} catch (Exception $e) {
    error_log('Error preparing payment: ' . $e->getMessage());
    $_SESSION['error'] = 'Une erreur est survenue lors de la préparation du paiement';
    header('Location: donation.html');
    exit;
}
?>
