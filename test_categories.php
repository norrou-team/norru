<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Test Filtrage Catégories</title>
    <style>
        body { font-family: Arial; max-width: 800px; margin: 50px auto; padding: 20px; }
        .test { background: #f5f5f5; padding: 15px; margin: 10px 0; border-radius: 5px; }
        .success { background: #d4edda; border-left: 4px solid #28a745; }
        .error { background: #f8d7da; border-left: 4px solid #dc3545; }
        button { background: #007bff; color: white; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer; margin: 5px; }
        button:hover { background: #0056b3; }
    </style>
</head>
<body>
    <h1>🧪 Test Filtrage par Catégories</h1>
    
    <div>
        <button onclick="testAllCategories()">Test "Toutes"</button>
        <button onclick="testCategory(1)">Test Catégorie 1</button>
        <button onclick="testEmptyCategory()">Test Catégorie Vide</button>
        <button onclick="clearTests()">Effacer</button>
    </div>
    
    <div id="results"></div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        const BOUTIQUE_ID = <?php echo isset($_GET['id']) ? intval($_GET['id']) : 1; ?>;
        
        function addResult(test, success, message, data) {
            const className = success ? 'success' : 'error';
            const icon = success ? '✅' : '❌';
            const dataHtml = data ? '<pre>' + JSON.stringify(data, null, 2) + '</pre>' : '';
            
            $('#results').append(`
                <div class="test ${className}">
                    ${icon} <strong>${test}</strong><br>
                    <small>${message}</small>
                    ${dataHtml}
                </div>
            `);
        }

        function testAjax(testName, params) {
            console.log('Test:', testName, 'Params:', params);
            
            return $.ajax({
                url: 'ajax_filtre_boutique.php',
                method: 'POST',
                data: { id_boutique: BOUTIQUE_ID, page: 1, ...params },
                dataType: 'json'
            }).then(res => {
                console.log('Réponse:', res);
                
                if (res.status === 'success') {
                    addResult(testName, true, 
                        `✓ ${res.rows_count} produit(s) sur ${res.total} total`,
                        { total: res.total, rows_count: res.rows_count, has_more: res.has_more }
                    );
                } else {
                    addResult(testName, false, res.message || 'Erreur inconnue', res);
                }
            }).catch(err => {
                console.error('Erreur:', err);
                addResult(testName, false, 
                    `Erreur: ${err.statusText || err.message}`,
                    { status: err.status, responseText: err.responseText }
                );
            });
        }

        function testAllCategories() {
            addResult('Test "Toutes les catégories"', true, 'Démarrage du test...');
            testAjax('Toutes les catégories (vide)', { categorie: '', cust_id: 0 });
        }

        function testCategory(catId) {
            addResult('Test Catégorie ' + catId, true, 'Démarrage du test...');
            testAjax('Catégorie ID=' + catId, { categorie: catId, cust_id: 0 });
        }

        function testEmptyCategory() {
            addResult('Test Catégorie vide/null', true, 'Démarrage du test...');
            Promise.all([
                testAjax('Catégorie = ""', { categorie: '', cust_id: 0 }),
                testAjax('Catégorie = null', { categorie: null, cust_id: 0 }),
                testAjax('Catégorie = "0"', { categorie: '0', cust_id: 0 })
            ]);
        }

        function clearTests() {
            $('#results').empty();
        }
        
        // Test automatique au chargement
        $(document).ready(function(){
            console.log('=== TEST AUTOMATIQUE ===');
            console.log('Boutique ID:', BOUTIQUE_ID);
            
            setTimeout(() => {
                addResult('Info', true, 'Tests prêts. Cliquez sur les boutons pour tester.');
            }, 100);
        });
    </script>
</body>
</html>
