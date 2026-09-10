/**
 * Compare Handler - Gestion des boutons de comparaison et mise à jour du badge
 * Ce script gère l'ajout/retrait de produits à comparer et met à jour le badge en temps réel
 */

(function() {
    'use strict';

    // Fonction pour mettre à jour le badge de comparaison
    function updateCompareBadge() {
        fetch('get_compare_count.php')
            .then(response => response.json())
            .then(data => {
                const count = data.count || 0;
                const badge = document.getElementById('sticky-compare-count');
                
                if (badge) {
                    // Format: 9+ si plus de 9 éléments
                    badge.textContent = count > 9 ? '9+' : count;
                    
                    // Afficher/cacher le badge
                    if (count > 0) {
                        badge.style.display = 'flex';
                    } else {
                        badge.style.display = 'none';
                    }
                }
                
                console.log('Compare badge updated:', count);
            })
            .catch(error => {
                console.error('Erreur lors de la mise à jour du badge de comparaison:', error);
            });
    }

    // Fonction pour ajouter/retirer un produit de la comparaison
    function toggleCompare(productId, button) {
        const formData = new FormData();
        formData.append('product_id', productId);

        fetch('add_to_compare_ajax.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.status === 'success') {
                // Mettre à jour l'état du bouton
                if (data.action === 'added') {
                    button.classList.add('added');
                    button.title = 'Retirer de la comparaison';
                    console.log('Produit ajouté à la comparaison');
                } else {
                    button.classList.remove('added');
                    button.title = 'Ajouter à la comparaison';
                    console.log('Produit retiré de la comparaison');
                }
                
                // Mettre à jour le badge avec le compte retourné
                const badge = document.getElementById('sticky-compare-count');
                if (badge) {
                    const count = data.count || 0;
                    badge.textContent = count > 9 ? '9+' : count;
                    if (count > 0) {
                        badge.style.display = 'flex';
                    } else {
                        badge.style.display = 'none';
                    }
                }
                
                // Appeler updateAllBadges si disponible (pour compatibilité)
                if (typeof window.updateAllBadges === 'function') {
                    window.updateAllBadges();
                }
            } else {
                // Afficher le message d'erreur
                alert(data.message || 'Erreur lors de l\'opération');
                console.error('Erreur:', data.message);
            }
        })
        .catch(error => {
            console.error('Erreur lors de la requête:', error);
            alert('Erreur de connexion. Veuillez réessayer.');
        });
    }

    // Initialiser les gestionnaires d'événements
    function initCompareButtons() {
        // Gérer tous les boutons de comparaison
        document.querySelectorAll('.btn-compare, .compare-btn, [data-action="compare"]').forEach(button => {
            button.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                
                // Récupérer l'ID du produit
                const productId = this.dataset.productId || 
                                 this.getAttribute('data-product-id') || 
                                 this.closest('[data-product-id]')?.dataset.productId;
                
                if (productId) {
                    toggleCompare(productId, this);
                } else {
                    console.error('ID du produit non trouvé');
                }
            });
        });
        
        console.log('Gestionnaires de comparaison initialisés');
    }

    // Initialiser au chargement du DOM
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function() {
            initCompareButtons();
            updateCompareBadge();
        });
    } else {
        initCompareButtons();
        updateCompareBadge();
    }

    // Réinitialiser après les chargements AJAX
    if (window.MutationObserver) {
        const observer = new MutationObserver(function(mutations) {
            mutations.forEach(function(mutation) {
                if (mutation.addedNodes.length) {
                    initCompareButtons();
                }
            });
        });

        observer.observe(document.body, {
            childList: true,
            subtree: true
        });
    }

    // Exposer les fonctions globalement
    window.updateCompareBadge = updateCompareBadge;
    window.toggleCompare = toggleCompare;

})();
