<?php
/**
 * Page d'annulation de paiement MaxiCash
 */

session_start();

// Récupérer les données de la session
$donationData = $_SESSION['donation_data'] ?? null;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Paiement Annulé - DonCoeur</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .cancel-page {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            padding: 2rem;
        }
        .cancel-container {
            background: white;
            padding: 3rem;
            border-radius: 20px;
            max-width: 500px;
            text-align: center;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        }
        .cancel-icon {
            font-size: 5rem;
            color: #ff9800;
            margin-bottom: 1rem;
        }
        .cancel-container h1 {
            color: #2C3E50;
            margin-bottom: 1rem;
        }
    </style>
</head>
<body>
    <div class="cancel-page">
        <div class="cancel-container">
            <div class="cancel-icon">
                <i class="fas fa-times-circle"></i>
            </div>
            <h1>Paiement Annulé</h1>
            <p>Vous avez annulé le processus de paiement.</p>
            
            <?php if ($donationData): ?>
            <div style="background: #fff3cd; padding: 1rem; border-radius: 5px; margin: 2rem 0;">
                <p><strong>Transaction:</strong> <?php echo $donationData['transaction_id']; ?></p>
                <p><strong>Montant:</strong> <?php echo number_format($donationData['amount'], 2); ?> USD</p>
            </div>
            <?php endif; ?>
            
            <p>Votre don n'a pas été effectué. Aucun montant n'a été débité de votre compte.</p>
            
            <div style="margin-top: 2rem;">
                <a href="donation.html" class="btn btn-primary">
                    <i class="fas fa-redo"></i> Réessayer
                </a>
                <a href="index.html" class="btn btn-secondary" style="margin-left: 1rem;">
                    <i class="fas fa-home"></i> Retour à l'accueil
                </a>
            </div>
        </div>
    </div>
</body>
</html>
