<!-- Script à ajouter dans votre page produit (product.php) juste avant la balise </body> -->
<script>
// Déclencher l'événement de consultation de produit
(function() {
    'use strict';
    
    // Attendre que le DOM soit chargé
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', notifyProductView);
    } else {
        notifyProductView();
    }
    
    function notifyProductView() {
        // Dispatch un événement personnalisé pour notifier les autres composants
        const event = new CustomEvent('productViewed', {
            detail: {
                productId: <?php echo isset($_GET['id']) ? intval($_GET['id']) : 'null'; ?>,
                timestamp: Date.now()
            }
        });
        document.dispatchEvent(event);
        
        // Si la page d'accueil est ouverte dans un autre onglet, on peut aussi
        // utiliser localStorage pour synchroniser entre onglets
        try {
            localStorage.setItem('lastProductViewed', JSON.stringify({
                productId: <?php echo isset($_GET['id']) ? intval($_GET['id']) : 'null'; ?>,
                timestamp: Date.now()
            }));
        } catch (e) {
            // Ignorer les erreurs de localStorage
        }
    }
})();
</script>
