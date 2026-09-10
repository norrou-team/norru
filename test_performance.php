<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Test Performance Filtrage</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 800px; margin: 50px auto; padding: 20px; }
        .test-item { background: #f5f5f5; padding: 15px; margin: 10px 0; border-radius: 5px; }
        .success { background: #d4edda; border-left: 4px solid #28a745; }
        .error { background: #f8d7da; border-left: 4px solid #dc3545; }
        .timing { font-weight: bold; color: #007bff; }
        button { background: #007bff; color: white; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer; margin: 5px; }
        button:hover { background: #0056b3; }
        #results { margin-top: 20px; }
    </style>
</head>
<body>
    <h1>🧪 Test de Performance du Filtrage</h1>
    <p>Ce test vérifie les performances du système de filtrage optimisé.</p>
    
    <div>
        <button onclick="testBasicLoad()">Test Chargement de base</button>
        <button onclick="testCategoryFilter()">Test Filtre catégorie</button>
        <button onclick="testSearch()">Test Recherche</button>
        <button onclick="testSort()">Test Tri</button>
        <button onclick="testAll()">Tout tester</button>
        <button onclick="clearResults()">Effacer</button>
    </div>

    <div id="results"></div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        const BOUTIQUE_ID = <?php echo isset($_GET['id']) ? intval($_GET['id']) : 1; ?>;
        
        function addResult(test, time, success, message) {
            const className = success ? 'success' : 'error';
            const icon = success ? '✅' : '❌';
            const timing = time ? `<span class="timing">${time}ms</span>` : '';
            
            $('#results').append(`
                <div class="test-item ${className}">
                    ${icon} <strong>${test}</strong> ${timing}
                    <br><small>${message}</small>
                </div>
            `);
        }

        function testAjax(testName, params) {
            const startTime = performance.now();
            
            return $.ajax({
                url: 'ajax_filtre_boutique.php',
                method: 'POST',
                data: { id_boutique: BOUTIQUE_ID, page: 1, ...params },
                dataType: 'json'
            }).then(res => {
                const endTime = performance.now();
                const duration = Math.round(endTime - startTime);
                
                if (res.status === 'success') {
                    addResult(testName, duration, true, 
                        `${res.rows_count} produit(s) chargé(s) sur ${res.total} total. ` +
                        (duration < 300 ? 'Performance excellente! 🚀' : 
                         duration < 600 ? 'Performance correcte.' : 
                         'Performance à améliorer.')
                    );
                } else {
                    addResult(testName, duration, false, res.message || 'Erreur inconnue');
                }
            }).catch(err => {
                const endTime = performance.now();
                const duration = Math.round(endTime - startTime);
                addResult(testName, duration, false, 
                    `Erreur: ${err.statusText || err.message}. Status: ${err.status}`
                );
            });
        }

        function testBasicLoad() {
            addResult('Test de chargement', null, true, 'Démarrage du test...');
            testAjax('Chargement de base', { cust_id: 0 });
        }

        function testCategoryFilter() {
            addResult('Test filtre catégorie', null, true, 'Démarrage du test...');
            testAjax('Filtre par catégorie', { categorie: '1', cust_id: 0 });
        }

        function testSearch() {
            addResult('Test recherche', null, true, 'Démarrage du test...');
            testAjax('Recherche par nom', { recherche: 'produit', cust_id: 0 });
        }

        function testSort() {
            addResult('Test tri', null, true, 'Démarrage du test...');
            testAjax('Tri par prix', { tri: 'prix_asc', cust_id: 0 });
        }

        async function testAll() {
            clearResults();
            addResult('Suite de tests', null, true, 'Démarrage de tous les tests...');
            
            await testBasicLoad();
            await new Promise(resolve => setTimeout(resolve, 500));
            
            await testCategoryFilter();
            await new Promise(resolve => setTimeout(resolve, 500));
            
            await testSearch();
            await new Promise(resolve => setTimeout(resolve, 500));
            
            await testSort();
            
            addResult('Tests terminés', null, true, 'Tous les tests ont été exécutés!');
        }

        function clearResults() {
            $('#results').empty();
        }
    </script>
</body>
</html>
