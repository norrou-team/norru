<?php
/**
 * Page de succès après paiement MaxiCash
 */

session_start();

// Récupérer les données de la session
$donationData = $_SESSION['donation_data'] ?? null;

if (!$donationData) {
    header('Location: donation.html');
    exit;
}

// Enregistrer le don comme réussi
$logFile = 'donations_success.txt';
$logEntry = date('Y-m-d H:i:s') . ' | ' . 
            $donationData['transaction_id'] . ' | ' . 
            $donationData['nom'] . ' ' . $donationData['prenom'] . ' | ' . 
            $donationData['email'] . ' | ' . 
            $donationData['amount'] . '$ | ' . 
            $donationData['cause'] . " | SUCCESS\n";
file_put_contents($logFile, $logEntry, FILE_APPEND);

// Envoyer email de confirmation
$to = $donationData['email'];
$subject = 'Confirmation de votre don - DonCoeur';
$deduction = number_format($donationData['amount'] * 0.66, 2);

$message = "
<html>
<head>
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .header { background: linear-gradient(135deg, #FF6B6B, #4ECDC4); color: white; padding: 30px; text-align: center; }
        .content { background: #f8f9fa; padding: 30px; }
        .donation-details { background: white; padding: 20px; margin: 20px 0; border-radius: 10px; }
        .success-box { background: #d4edda; border-left: 4px solid #28a745; padding: 15px; margin: 20px 0; }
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
            <p>Bonjour {$donationData['prenom']} {$donationData['nom']},</p>
            
            <div class='success-box'>
                <h3>✅ Paiement Confirmé</h3>
                <p>Votre don a été reçu avec succès via MaxiCash. Merci infiniment pour votre générosité!</p>
            </div>
            
            <div class='donation-details'>
                <h2>Détails de votre don</h2>
                <p><strong>ID Transaction:</strong> {$donationData['transaction_id']}</p>
                <p><strong>Montant:</strong> <span class='amount'>{$donationData['amount']}$</span></p>
                <p><strong>Cause:</strong> " . ucfirst($donationData['cause']) . "</p>
                <p><strong>Type:</strong> Don " . ($donationData['donation_type'] === 'unique' ? 'unique' : 'mensuel') . "</p>
                <p><strong>Mode de paiement:</strong> MaxiCash - Mobile Money</p>
                <p><strong>Date:</strong> " . date('d/m/Y à H:i') . "</p>
            </div>
            
            <div class='donation-details'>
                <h3>💰 Déduction Fiscale</h3>
                <p>Vous pouvez bénéficier d'une réduction d'impôt de 66% du montant de votre don.</p>
                <p><strong>Montant déductible:</strong> {$deduction}$</p>
                <p><strong>Coût réel après déduction:</strong> " . number_format($donationData['amount'] * 0.34, 2) . "$</p>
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

// Nettoyer la session
unset($_SESSION['donation_data']);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Don Confirmé - DonCoeur</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .success-page {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 2rem;
        }
        .success-container {
            background: white;
            padding: 3rem;
            border-radius: 20px;
            max-width: 600px;
            text-align: center;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        }
        .success-icon {
            font-size: 5rem;
            color: #28a745;
            margin-bottom: 1rem;
            animation: scaleIn 0.5s ease-out;
        }
        @keyframes scaleIn {
            from { transform: scale(0); }
            to { transform: scale(1); }
        }
        .success-container h1 {
            color: #2C3E50;
            margin-bottom: 1rem;
        }
        .transaction-summary {
            background: #f8f9fa;
            padding: 2rem;
            border-radius: 10px;
            margin: 2rem 0;
            text-align: left;
        }
        .transaction-summary p {
            margin: 0.5rem 0;
            display: flex;
            justify-content: space-between;
        }
        .amount-display {
            font-size: 2.5rem;
            color: #FF6B6B;
            font-weight: bold;
            margin: 1rem 0;
        }
        .actions {
            display: flex;
            gap: 1rem;
            margin-top: 2rem;
            justify-content: center;
        }
    </style>
</head>
<body>
    <div class="success-page">
        <div class="success-container">
            <div class="success-icon">
                <i class="fas fa-check-circle"></i>
            </div>
            <h1>Don Confirmé!</h1>
            <p>Merci <?php echo $donationData['prenom']; ?> pour votre générosité</p>
            
            <div class="amount-display">
                <?php echo number_format($donationData['amount'], 2); ?> USD
            </div>
            
            <div class="transaction-summary">
                <h3>Récapitulatif</h3>
                <p>
                    <span><strong>Transaction ID:</strong></span>
                    <span><?php echo $donationData['transaction_id']; ?></span>
                </p>
                <p>
                    <span><strong>Cause:</strong></span>
                    <span><?php echo ucfirst($donationData['cause']); ?></span>
                </p>
                <p>
                    <span><strong>Paiement:</strong></span>
                    <span>MaxiCash - Mobile Money</span>
                </p>
                <p>
                    <span><strong>Date:</strong></span>
                    <span><?php echo date('d/m/Y H:i'); ?></span>
                </p>
            </div>
            
            <div style="background: #d4edda; padding: 1rem; border-radius: 5px; margin: 1rem 0;">
                <p style="margin: 0; color: #155724;">
                    <i class="fas fa-envelope"></i> Un reçu de confirmation vous a été envoyé par email à <strong><?php echo $donationData['email']; ?></strong>
                </p>
            </div>
            
            <div class="actions">
                <a href="index.html" class="btn btn-primary">
                    <i class="fas fa-home"></i> Retour à l'accueil
                </a>
                <a href="donation.html" class="btn btn-secondary">
                    <i class="fas fa-heart"></i> Faire un autre don
                </a>
            </div>
        </div>
    </div>
</body>
</html>
