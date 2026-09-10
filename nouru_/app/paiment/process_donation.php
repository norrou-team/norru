<?php
/**
 * Traitement des dons
 * Ce fichier traite les soumissions de formulaire de don
 */

// Configuration
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

// Fonction pour valider l'email
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

// Fonction pour nettoyer les données
function sanitizeInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

// Vérifier la méthode de requête
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode([
        'success' => false,
        'message' => 'Méthode non autorisée'
    ]);
    exit;
}

try {
    // Récupérer et nettoyer les données
    $cause = sanitizeInput($_POST['cause'] ?? '');
    $amount = floatval($_POST['amount'] ?? 0);
    $donationType = sanitizeInput($_POST['donation_type'] ?? 'unique');
    $prenom = sanitizeInput($_POST['prenom'] ?? '');
    $nom = sanitizeInput($_POST['nom'] ?? '');
    $email = sanitizeInput($_POST['email'] ?? '');
    $telephone = sanitizeInput($_POST['telephone'] ?? '');
    $adresse = sanitizeInput($_POST['adresse'] ?? '');
    $ville = sanitizeInput($_POST['ville'] ?? '');
    $codePostal = sanitizeInput($_POST['code_postal'] ?? '');
    $paymentMethod = 'maxicash-mobilemoney';
    $mobileOperator = sanitizeInput($_POST['mobile_operator'] ?? 'vodacom');
    $mobileNumber = sanitizeInput($_POST['mobile_number'] ?? '');
    $newsletter = isset($_POST['newsletter']) ? 1 : 0;
    
    // Validation des données obligatoires
    $errors = [];
    
    if (empty($cause)) {
        $errors[] = 'La cause est obligatoire';
    }
    
    if ($amount < 1) {
        $errors[] = 'Le montant doit être supérieur à 0€';
    }
    
    if (empty($prenom) || empty($nom)) {
        $errors[] = 'Le nom et le prénom sont obligatoires';
    }
    
    if (empty($email) || !isValidEmail($email)) {
        $errors[] = 'Adresse email invalide';
    }
    
    if (empty($paymentMethod)) {
        $errors[] = 'Le mode de paiement est obligatoire';
    }
    
    // Si des erreurs existent, retourner une erreur
    if (!empty($errors)) {
        echo json_encode([
            'success' => false,
            'message' => implode(', ', $errors)
        ]);
        exit;
    }
    
    // Générer un ID de transaction unique
    $transactionId = 'DON-' . date('Ymd') . '-' . strtoupper(substr(md5(uniqid()), 0, 8));
    
    // Préparer les données pour la base de données
    $donationData = [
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
        'code_postal' => $codePostal,
        'payment_method' => $paymentMethod,
        'mobile_operator' => $mobileOperator,
        'mobile_number' => $mobileNumber,
        'newsletter' => $newsletter,
        'date' => date('Y-m-d H:i:s'),
        'status' => 'pending'
    ];
    
    // ============================================
    // ENREGISTREMENT DANS LA BASE DE DONNÉES
    // ============================================
    // Décommentez et configurez cette section si vous avez une base de données
    /*
    try {
        $db = new PDO('mysql:host=localhost;dbname=doncoeur;charset=utf8', 'username', 'password');
        $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        $sql = "INSERT INTO donations (transaction_id, cause, amount, donation_type, prenom, nom, email, 
                telephone, adresse, ville, code_postal, payment_method, newsletter, created_at, status) 
                VALUES (:transaction_id, :cause, :amount, :donation_type, :prenom, :nom, :email, 
                :telephone, :adresse, :ville, :code_postal, :payment_method, :newsletter, :date, :status)";
        
        $stmt = $db->prepare($sql);
        $stmt->execute($donationData);
        
    } catch (PDOException $e) {
        error_log('Database error: ' . $e->getMessage());
        echo json_encode([
            'success' => false,
            'message' => 'Erreur lors de l\'enregistrement du don'
        ]);
        exit;
    }
    */
    
    // ============================================
    // ENREGISTREMENT DANS UN FICHIER (Alternative)
    // ============================================
    $logFile = 'donations_log.txt';
    $logEntry = date('Y-m-d H:i:s') . ' | ' . 
                $transactionId . ' | ' . 
                $nom . ' ' . $prenom . ' | ' . 
                $email . ' | ' . 
                $amount . '€ | ' . 
                $cause . ' | ' . 
                $paymentMethod . "\n";
    
    file_put_contents($logFile, $logEntry, FILE_APPEND);
    
    // ============================================
    // ENVOI D'EMAIL DE CONFIRMATION
    // ============================================
    $to = $email;
    $subject = 'Confirmation de votre don - DonCoeur';
    $deduction = number_format($amount * 0.66, 2);
    
    // Instructions de paiement MaxiCash → Mobile Money
    $operatorNames = [
        'vodacom' => 'Vodacom M-Pesa',
        'airtel' => 'Airtel Money',
        'orange' => 'Orange Money',
        'africell' => 'Africell Mobile Money'
    ];
    $operatorName = $operatorNames[$mobileOperator] ?? ucfirst($mobileOperator);
    
    $paymentInstructions = "
    <div class='donation-details' style='background: #e7f3ff; border-left: 4px solid #2196F3;'>
        <h3>📱 Demande de Paiement Envoyée</h3>
        <p><strong>ID Transaction:</strong> {$transactionId}</p>
        <p><strong>Opérateur:</strong> {$operatorName}</p>
        <p><strong>Numéro:</strong> {$mobileNumber}</p>
        <p><strong>Montant:</strong> {$amount}€</p>
        <hr>
        <p><strong>Prochaines étapes :</strong></p>
        <ol>
            <li>MaxiCash a envoyé une demande de paiement à votre numéro</li>
            <li>Vous recevrez un SMS/notification sur votre téléphone</li>
            <li>Entrez votre code PIN {$operatorName} pour confirmer</li>
            <li>Vous recevrez une confirmation instantanée</li>
        </ol>
        <p><em>Si vous ne recevez pas la notification, contactez-nous.</em></p>
    </div>
    ";
    
    $message = "
    <html>
    <head>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { background: linear-gradient(135deg, #FF6B6B, #4ECDC4); color: white; padding: 30px; text-align: center; }
            .content { background: #f8f9fa; padding: 30px; }
            .donation-details { background: white; padding: 20px; margin: 20px 0; border-radius: 10px; }
            .footer { text-align: center; padding: 20px; color: #666; font-size: 12px; }
            .amount { font-size: 36px; font-weight: bold; color: #FF6B6B; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h1>❤️ Merci pour Votre Générosité!</h1>
            </div>
            <div class='content'>
                <p>Bonjour {$prenom} {$nom},</p>
                <p>Nous avons bien reçu votre don et nous vous en remercions sincèrement.</p>
                
                <div class='donation-details'>
                    <h2>Détails de votre don</h2>
                    <p><strong>ID Transaction:</strong> {$transactionId}</p>
                    <p><strong>Montant:</strong> <span class='amount'>{$amount}€</span></p>
                    <p><strong>Cause:</strong> " . ucfirst($cause) . "</p>
                    <p><strong>Type:</strong> Don " . ($donationType === 'unique' ? 'unique' : 'mensuel') . "</p>
                    <p><strong>Mode de paiement:</strong> MaxiCash via {$operatorName}</p>
                    <p><strong>Date:</strong> " . date('d/m/Y à H:i') . "</p>
                </div>
                
                {$paymentInstructions}
                
                <div class='donation-details'>
                    <h3>💰 Déduction Fiscale</h3>
                    <p>Vous pouvez bénéficier d'une réduction d'impôt de 66% du montant de votre don.</p>
                    <p><strong>Montant déductible:</strong> {$deduction}€</p>
                    <p><strong>Coût réel après déduction:</strong> " . number_format($amount * 0.34, 2) . "€</p>
                    <p><small>Un reçu fiscal vous sera envoyé prochainement.</small></p>
                </div>
                
                <p>Votre soutien nous permet de continuer notre mission et d'aider ceux qui en ont le plus besoin.</p>
                <p>Avec toute notre gratitude,<br><strong>L'équipe DonCoeur</strong></p>
            </div>
            <div class='footer'>
                <p>DonCoeur - 123 Rue de la Charité, 75001 Paris, France</p>
                <p>+33 1 23 45 67 89 | contact@doncoeur.fr</p>
            </div>
        </div>
    </body>
    </html>
    ";
    
    $headers = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
    $headers .= "From: DonCoeur <noreply@doncoeur.fr>" . "\r\n";
    
    // Décommentez pour activer l'envoi d'emails
    // mail($to, $subject, $message, $headers);
    
    // ============================================
    // NOTIFICATION À L'ADMINISTRATEUR
    // ============================================
    $adminEmail = 'contact@doncoeur.fr';
    $adminSubject = 'Nouveau don reçu - ' . $transactionId;
    $adminMessage = "
    Nouveau don reçu:
    
    Transaction: {$transactionId}
    Donateur: {$nom} {$prenom}
    Email: {$email}
    Montant: {$amount}€
    Cause: {$cause}
    Type: {$donationType}
    Paiement: {$paymentMethod}
    Date: " . date('d/m/Y H:i:s') . "
    ";
    
    // Décommentez pour activer l'envoi d'emails
    // mail($adminEmail, $adminSubject, $adminMessage, $headers);
    
    // ============================================
    // RÉPONSE DE SUCCÈS
    // ============================================
    echo json_encode([
        'success' => true,
        'message' => 'Demande de paiement envoyée avec succès',
        'transaction_id' => $transactionId,
        'mobile_number' => $mobileNumber,
        'operator' => $operatorName,
        'amount' => $amount,
        'data' => [
            'amount' => $amount,
            'cause' => $cause,
            'deduction_fiscale' => $deduction
        ]
    ]);
    
} catch (Exception $e) {
    error_log('Error processing donation: ' . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Une erreur est survenue lors du traitement de votre don'
    ]);
}
?>
