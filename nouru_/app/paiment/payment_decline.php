<?php
/**
 * Page d'échec de paiement MaxiCash
 */

session_start();

// Récupérer les données de la session
$donationData = $_SESSION['donation_data'] ?? null;

// Enregistrer l'échec
if ($donationData) {
    $logFile = 'donations_declined.txt';
    $logEntry = date('Y-m-d H:i:s') . ' | ' . 
                $donationData['transaction_id'] . ' | ' . 
                $donationData['nom'] . ' ' . $donationData['prenom'] . ' | ' . 
                $donationData['email'] . ' | ' . 
                $donationData['amount'] . '$ | DECLINED' . "\n";
    file_put_contents($logFile, $logEntry, FILE_APPEND);
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Paiement Échoué - DonCoeur</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .decline-page {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #ff6b6b 0%, #c92a2a 100%);
            padding: 2rem;
        }
        .decline-container {
            background: white;
            padding: 3rem;
            border-radius: 20px;
            max-width: 500px;
            text-align: center;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        }
        .decline-icon {
            font-size: 5rem;
            color: #dc3545;
            margin-bottom: 1rem;
        }
        .decline-container h1 {
            color: #2C3E50;
            margin-bottom: 1rem;
        }
        .reasons {
            background: #f8f9fa;
            padding: 1.5rem;
            border-radius: 10px;
            margin: 2rem 0;
            text-align: left;
        }
        .reasons ul {
            margin: 1rem 0;
            padding-left: 1.5rem;
        }
        .reasons li {
            margin: 0.5rem 0;
        }
    </style>
</head>
<body>
    <div class="decline-page">
        <div class="decline-container">
            <div class="decline-icon">
                <i class="fas fa-exclamation-triangle"></i>
            </div>
            <h1>Paiement Échoué</h1>
            <p>Votre paiement n'a pas pu être traité.</p>
            
            <?php if ($donationData): ?>
            <div style="background: #f8d7da; padding: 1rem; border-radius: 5px; margin: 2rem 0; border-left: 4px solid #dc3545;">
                <p><strong>Transaction:</strong> <?php echo $donationData['transaction_id']; ?></p>
                <p><strong>Montant:</strong> <?php echo number_format($donationData['amount'], 2); ?> USD</p>
            </div>
            <?php endif; ?>
            
            <div class="reasons">
                <h3>Causes possibles :</h3>
                <ul>
                    <li>Solde insuffisant sur votre compte Mobile Money</li>
                    <li>Problème de connexion réseau</li>
                    <li>Limites de transaction atteintes</li>
                    <li>Informations incorrectes</li>
                </ul>
            </div>
            
            <p><strong>Que faire ?</strong></p>
            <p>Vérifiez votre solde et réessayez. Si le problème persiste, contactez votre opérateur Mobile Money.</p>
            
            <div style="margin-top: 2rem;">
                <a href="donation.html" class="btn btn-primary">
                    <i class="fas fa-redo"></i> Réessayer
                </a>
                <a href="contact.html" class="btn btn-secondary" style="margin-left: 1rem;">
                    <i class="fas fa-envelope"></i> Nous contacter
                </a>
            </div>
        </div>
    </div>
</body>
</html>
