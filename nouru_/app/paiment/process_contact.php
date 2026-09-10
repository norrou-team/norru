<?php
/**
 * Traitement du formulaire de contact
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
    $name = sanitizeInput($_POST['name'] ?? '');
    $email = sanitizeInput($_POST['email'] ?? '');
    $subject = sanitizeInput($_POST['subject'] ?? '');
    $message = sanitizeInput($_POST['message'] ?? '');
    
    // Validation
    $errors = [];
    
    if (empty($name)) {
        $errors[] = 'Le nom est obligatoire';
    }
    
    if (empty($email) || !isValidEmail($email)) {
        $errors[] = 'Adresse email invalide';
    }
    
    if (empty($subject)) {
        $errors[] = 'Le sujet est obligatoire';
    }
    
    if (empty($message)) {
        $errors[] = 'Le message est obligatoire';
    }
    
    if (!empty($errors)) {
        echo json_encode([
            'success' => false,
            'message' => implode(', ', $errors)
        ]);
        exit;
    }
    
    // Enregistrer dans un fichier log
    $logFile = 'contact_messages.txt';
    $logEntry = date('Y-m-d H:i:s') . ' | ' . 
                $name . ' | ' . 
                $email . ' | ' . 
                $subject . ' | ' . 
                substr($message, 0, 50) . "...\n";
    
    file_put_contents($logFile, $logEntry, FILE_APPEND);
    
    // Préparer l'email
    $to = 'contact@doncoeur.fr';
    $emailSubject = 'Nouveau message de contact: ' . $subject;
    
    $emailMessage = "
    <html>
    <body>
        <h2>Nouveau message de contact</h2>
        <p><strong>Nom:</strong> {$name}</p>
        <p><strong>Email:</strong> {$email}</p>
        <p><strong>Sujet:</strong> {$subject}</p>
        <p><strong>Message:</strong></p>
        <p>{$message}</p>
        <p><small>Reçu le " . date('d/m/Y à H:i:s') . "</small></p>
    </body>
    </html>
    ";
    
    $headers = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
    $headers .= "From: {$name} <{$email}>" . "\r\n";
    $headers .= "Reply-To: {$email}" . "\r\n";
    
    // Décommentez pour activer l'envoi d'emails
    // mail($to, $emailSubject, $emailMessage, $headers);
    
    // Confirmation au visiteur
    $confirmationSubject = 'Confirmation de réception - DonCoeur';
    $confirmationMessage = "
    <html>
    <body>
        <h2>Bonjour {$name},</h2>
        <p>Nous avons bien reçu votre message et nous vous en remercions.</p>
        <p>Notre équipe vous répondra dans les plus brefs délais.</p>
        <hr>
        <p><strong>Votre message:</strong></p>
        <p><em>{$message}</em></p>
        <hr>
        <p>Cordialement,<br>L'équipe DonCoeur</p>
    </body>
    </html>
    ";
    
    // Décommentez pour activer l'envoi d'emails
    // mail($email, $confirmationSubject, $confirmationMessage, "MIME-Version: 1.0\r\nContent-type:text/html;charset=UTF-8\r\nFrom: DonCoeur <noreply@doncoeur.fr>\r\n");
    
    echo json_encode([
        'success' => true,
        'message' => 'Votre message a été envoyé avec succès'
    ]);
    
} catch (Exception $e) {
    error_log('Error processing contact form: ' . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Une erreur est survenue lors de l\'envoi du message'
    ]);
}
?>
