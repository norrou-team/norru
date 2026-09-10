<?php
/**
 * MOTEUR DE RECHERCHE INTELLIGENT - INTÉGRATION COMPLÈTE
 * Texte + Image + Voix + Filtres avancés
 */
require_once('admin/inc/config.php');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recherche Intelligente AI - Kimrah</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        :root {
            --primary: #667eea;
            --secondary: #764ba2;
            --success: #10b981;
            --danger: #ef4444;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            min-height: 100vh;
            padding: 20px 0;
        }

        .container-main {
            max-width: 1400px;
            margin: 0 auto;
            background: white;
            border-radius: 25px;
            padding: 40px;
            box-shadow: 0 30px 90px rgba(0,0,0,0.4);
        }

        .header-section {
            text-align: center;
            margin-bottom: 40px;
            padding-bottom: 30px;
            border-bottom: 3px solid #f0f0f0;
        }

        .header-section h1 {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            font-size: 42px;
            font-weight: 800;
            margin-bottom: 15px;
        }

        .search-wrapper {
            position: relative;
            margin-bottom: 30px;
        }

        .search-input {
            width: 100%;
            padding: 22px 200px 22px 25px;
            border: 3px solid #e5e7eb;
            border-radius: 50px;
            font-size: 18px;
            transition: all 0.3s;
            font-weight: 500;
        }

        .search-input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 6px rgba(102, 126, 234, 0.15);
        }

        /* Custom Autocomplete Dropdown */
        .autocomplete-dropdown {
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            max-height: 500px;
            overflow-y: auto;
            overflow-x: hidden;
            border-radius: 20px;
            border: 3px solid var(--primary);
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            background: white;
            z-index: 10000;
            margin-top: 10px;
            display: none;
        }

        .autocomplete-dropdown.active {
            display: block;
        }

        .autocomplete-item {
            padding: 12px 20px;
            display: flex;
            align-items: center;
            gap: 15px;
            cursor: pointer;
            border-bottom: 1px solid #f0f0f0;
            transition: all 0.2s;
            position: relative;
        }

        .autocomplete-item:last-child {
            border-bottom: none;
        }

        .autocomplete-item:hover,
        .autocomplete-item.selected {
            background: linear-gradient(135deg, #f0f4ff, #e0e7ff);
        }
        
        .autocomplete-item[data-type="phrase"],
        .autocomplete-item[data-type="phrase_context"],
        .autocomplete-item[data-type="phrase_attr"],
        .autocomplete-item[data-type="trending"] {
            background: linear-gradient(135deg, #fef3c7, #fde68a);
            border-left: 4px solid #f59e0b;
            font-weight: 600;
        }
        
        .autocomplete-item[data-type="trending"] {
            background: linear-gradient(135deg, #fecaca, #fca5a5);
            border-left: 4px solid #ef4444;
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.9; }
        }
        
        .autocomplete-item[data-type="phrase"]:hover,
        .autocomplete-item[data-type="phrase_context"]:hover,
        .autocomplete-item[data-type="phrase_attr"]:hover,
        .autocomplete-item[data-type="trending"]:hover {
            background: linear-gradient(135deg, #fde68a, #fcd34d);
            transform: translateX(5px);
        }
        
        .autocomplete-item[data-type="attribute"] {
            background: linear-gradient(135deg, #dbeafe, #bfdbfe);
            border-left: 4px solid #3b82f6;
        }
        
        .autocomplete-item[data-type="boutique_type"] {
            background: linear-gradient(135deg, #dcfce7, #bbf7d0);
            border-left: 4px solid #10b981;
        }
        
        .autocomplete-item[data-type="boutique"] {
            background: linear-gradient(135deg, #fef3c7, #fde68a);
            border-left: 4px solid #f59e0b;
        }
        
        .autocomplete-item[data-type="category_top"],
        .autocomplete-item[data-type="category_mid"],
        .autocomplete-item[data-type="category_end"] {
            background: linear-gradient(135deg, #e0e7ff, #c7d2fe);
            border-left: 4px solid #6366f1;
        }
        
        .autocomplete-item[data-type="suggestion"] {
            background: linear-gradient(135deg, #f3e8ff, #e9d5ff);
            border-left: 4px solid #a855f7;
            font-style: italic;
        }

        .autocomplete-icon {
            font-size: 24px;
            width: 35px;
            text-align: center;
            flex-shrink: 0;
        }

        .autocomplete-image {
            width: 50px;
            height: 50px;
            object-fit: cover;
            border-radius: 8px;
            border: 2px solid #e5e7eb;
        }

        .autocomplete-content {
            flex: 1;
            display: flex;
            flex-direction: column;
            gap: 3px;
        }

        .autocomplete-title {
            font-weight: 600;
            color: #1f2937;
            font-size: 15px;
        }

        .autocomplete-meta {
            font-size: 13px;
            color: #6b7280;
            display: flex;
            gap: 10px;
            align-items: center;
        }

        .autocomplete-price {
            color: var(--primary);
            font-weight: 700;
        }

        .autocomplete-badge {
            background: linear-gradient(135deg, #fef3c7, #fde68a);
            padding: 2px 8px;
            border-radius: 6px;
            font-size: 11px;
            font-weight: 600;
            color: #92400e;
        }

        .search-icons {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            display: flex;
            gap: 10px;
        }

        .icon-btn {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            border: none;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            transition: all 0.3s;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);
        }

        .icon-btn:hover {
            transform: scale(1.1) rotate(5deg);
            box-shadow: 0 6px 25px rgba(102, 126, 234, 0.5);
        }

        .icon-btn.active {
            animation: pulse-icon 1.5s infinite;
        }

        @keyframes pulse-icon {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.08); }
        }

        .filters-container {
            background: linear-gradient(135deg, #f8f9fa, #e9ecef);
            padding: 25px;
            border-radius: 20px;
            margin-bottom: 30px;
        }

        .filter-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
        }

        .filter-group label {
            font-weight: 700;
            color: #333;
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .filter-input {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #dee2e6;
            border-radius: 12px;
            font-size: 15px;
            transition: all 0.3s;
        }

        .filter-input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 4px rgba(102, 126, 234, 0.1);
        }

        .stats-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 20px 25px;
            background: linear-gradient(135deg, #f0f4ff, #e0e7ff);
            border-radius: 15px;
            margin-bottom: 25px;
        }

        .stats-info {
            font-size: 16px;
            font-weight: 600;
        }

        .products-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 25px;
        }

        .product-card {
            background: white;
            border: 2px solid #e5e7eb;
            border-radius: 18px;
            overflow: hidden;
            transition: all 0.4s cubic-bezier(0.34, 1.56, 0.64, 1);
            cursor: pointer;
        }

        .product-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 15px 40px rgba(0,0,0,0.2);
            border-color: var(--primary);
        }

        .product-img {
            width: 100%;
            height: 280px;
            object-fit: cover;
            background: #f5f5f5;
        }

        .product-body {
            padding: 20px;
        }

        .product-badges {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            margin-bottom: 12px;
        }

        .badge-custom {
            font-size: 12px;
            padding: 5px 10px;
            border-radius: 8px;
            font-weight: 600;
        }

        .product-title {
            font-size: 16px;
            font-weight: 700;
            color: #1f2937;
            margin-bottom: 10px;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            min-height: 48px;
        }

        .product-price {
            font-size: 24px;
            font-weight: 800;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .old-price {
            text-decoration: line-through;
            color: #9ca3af;
            font-size: 16px;
            margin-left: 10px;
        }

        .loading-overlay {
            text-align: center;
            padding: 80px 20px;
        }

        .spinner-custom {
            border: 5px solid #f3f3f3;
            border-top: 5px solid var(--primary);
            border-radius: 50%;
            width: 70px;
            height: 70px;
            animation: spin 1s linear infinite;
            margin: 0 auto 20px;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        .empty-state {
            text-align: center;
            padding: 100px 20px;
            color: #6b7280;
        }

        .empty-state i {
            font-size: 100px;
            color: #d1d5db;
            margin-bottom: 25px;
            opacity: 0.6;
        }

        #imagePreview {
            margin-top: 20px;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 15px;
            display: none;
        }

        #imagePreview img {
            max-width: 220px;
            border-radius: 12px;
            border: 3px solid var(--primary);
        }
    </style>
</head>
<body>
    <div class="container-main">
        <!-- Header -->
        <div class="header-section">
            <h1><i class="fas fa-brain"></i> Trouvez les bons 0838385677 produits, instantanément</h1>
            <p class="lead">Recherche multi-modale : Texte • Image • Voix</p>
        </div>

        <!-- Search Box -->
        <div class="search-wrapper">
            <input type="text" 
                   id="searchInput" 
                   class="search-input" 
                   placeholder="Tapez pour voir les suggestions intelligentes... 💡" 
                   autocomplete="off"
                   spellcheck="false">
            
            <!-- Custom Autocomplete Dropdown -->
            <div id="autocompleteDropdown" class="autocomplete-dropdown"></div>
            
            <div class="search-icons">
                <button class="icon-btn" id="imageBtn" title="Recherche par image">
                    <i class="fas fa-camera"></i>
                </button>
                <button class="icon-btn" id="voiceBtn" title="Recherche vocale">
                    <i class="fas fa-microphone"></i>
                </button>
                <button class="icon-btn" id="searchBtn" title="Lancer la recherche">
                    <i class="fas fa-search"></i>
                </button>
            </div>
        </div>

        <!-- Image Preview -->
        <div id="imagePreview">
            <div class="d-flex align-items-center gap-3">
                <img id="previewImg" src="" alt="Aperçu">
                <div>
                    <p class="mb-2"><strong>Image sélectionnée</strong></p>
                    <button class="btn btn-danger btn-sm" id="clearImageBtn">
                        <i class="fas fa-trash"></i> Supprimer
                    </button>
                </div>
            </div>
        </div>

        <!-- Filters -->
        <div class="filters-container">
            <div class="filter-row">
                <div class="filter-group">
                    <label><i class="fas fa-dollar-sign"></i> Prix</label>
                    <select class="filter-input" id="filterPrice">
                        <option value="">Tous les prix</option>
                        <option value="0-50000">0 - 50K FCFA</option>
                        <option value="50000-100000">50K - 100K FCFA</option>
                        <option value="100000-200000">100K - 200K FCFA</option>
                        <option value="200000-500000">200K - 500K FCFA</option>
                        <option value="500000+">500K+ FCFA</option>
                    </select>
                </div>

                <div class="filter-group">
                    <label><i class="fas fa-th-large"></i> Catégorie</label>
                    <select class="filter-input" id="filterCategory">
                        <option value="">Toutes</option>
                        <?php
                        $stmt = $pdo->query("SELECT DISTINCT ecat_name FROM tbl_end_category ORDER BY ecat_name");
                        while($cat = $stmt->fetch()) {
                            echo "<option value='{$cat['ecat_name']}'>{$cat['ecat_name']}</option>";
                        }
                        ?>
                    </select>
                </div>

                <div class="filter-group">
                    <label><i class="fas fa-store"></i> Boutique</label>
                    <select class="filter-input" id="filterBoutique">
                        <option value="">Toutes</option>
                        <?php
                        $stmt = $pdo->query("SELECT DISTINCT nom_boutique FROM tbl_product WHERE nom_boutique IS NOT NULL ORDER BY nom_boutique");
                        while($b = $stmt->fetch()) {
                            echo "<option value='{$b['nom_boutique']}'>{$b['nom_boutique']}</option>";
                        }
                        ?>
                    </select>
                </div>

                <div class="filter-group">
                    <label><i class="fas fa-sort"></i> Trier par</label>
                    <select class="filter-input" id="filterSort">
                        <option value="score">Pertinence (Score)</option>
                        <option value="price_asc">Prix ↑ Croissant</option>
                        <option value="price_desc">Prix ↓ Décroissant</option>
                        <option value="newest">Plus récents</option>
                        <option value="featured">Mis en avant</option>
                    </select>
                </div>
            </div>
        </div>

        <!-- Stats Bar -->
        <div class="stats-bar" id="statsBar" style="display: none;">
            <div class="stats-info">
                <i class="fas fa-check-circle text-success"></i>
                <strong id="resultCount">0</strong> résultat(s)
                <span id="searchMode" class="badge bg-primary ms-2"></span>
            </div>
            <div class="text-muted">
                <i class="fas fa-clock"></i> <span id="searchTime">0</span> ms
            </div>
        </div>

        <!-- Results Area -->
        <div id="resultsArea">
            <div class="empty-state">
                <i class="fas fa-search"></i>
                <h3>Commencez votre recherche</h3>
                <p>Tapez un mot-clé, uploadez une image ou utilisez la recherche vocale</p>
            </div>
        </div>
    </div>

    <!-- Hidden file input -->
    <input type="file" id="imageInput" accept="image/*" style="display: none;">

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const API_URL = 'http://127.0.0.1:8000/search';
        let selectedImage = null;
        let allResults = [];

        $(document).ready(function() {
            let typingTimer;
            const typingDelay = 300;

            // Event listeners principaux
            $('#searchBtn').click(function() {
                hideAutocomplete();
                search();
            });
            $('#imageBtn').click(() => $('#imageInput').click());
            $('#voiceBtn').click(voiceSearch);
            $('#clearImageBtn').click(clearImage);
            $('#imageInput').change(handleImage);
            $('.filter-input').change(applyFilters);

            // Recherche sur Enter
            $('#searchInput').on('keydown', function(e) {
                const autocompleteActive = $('#autocompleteDropdown').hasClass('active');
                
                if (e.key === 'Enter') {
                    if (autocompleteActive) {
                        // Si autocomplete actif, sélectionner l'item ou lancer recherche
                        e.preventDefault();
                        const selectedItem = $('.autocomplete-item.selected');
                        if (selectedItem.length > 0) {
                            selectCurrentItem();
                        } else {
                            // Aucun item sélectionné, fermer et lancer recherche
                            hideAutocomplete();
                            search();
                        }
                    } else {
                        // Pas d'autocomplete, lancer recherche directement
                        e.preventDefault();
                        hideAutocomplete();
                        search();
                    }
                    return;
                }
                
                // Navigation dans l'autocompletion
                if (autocompleteActive) {
                    if (e.key === 'ArrowDown') {
                        e.preventDefault();
                        navigateAutocomplete('down');
                    } else if (e.key === 'ArrowUp') {
                        e.preventDefault();
                        navigateAutocomplete('up');
                    } else if (e.key === 'Escape') {
                        hideAutocomplete();
                    }
                }
            });
            
            // Autocompletion sur saisie
            $('#searchInput').on('input', function() {
                clearTimeout(typingTimer);
                const term = $(this).val().trim();
                
                if (term.length < 1) {
                    hideAutocomplete();
                    return;
                }
                
                typingTimer = setTimeout(() => {
                    loadSuggestions(term);
                }, typingDelay);
            });
            
            // Fermer sur clic extérieur
            $(document).on('click', function(e) {
                if (!$(e.target).closest('.search-wrapper').length) {
                    hideAutocomplete();
                }
            });
        });

        function navigateAutocomplete(direction) {
            const items = $('.autocomplete-item');
            const current = items.filter('.selected');
            let index = current.length ? current.index() : -1;
            
            items.removeClass('selected');
            
            if (direction === 'down') {
                index = index < items.length - 1 ? index + 1 : 0;
            } else {
                index = index > 0 ? index - 1 : items.length - 1;
            }
            
            items.eq(index).addClass('selected');
        }

        function selectCurrentItem() {
            const selected = $('.autocomplete-item.selected');
            if (selected.length) {
                selected.click();
            }
        }

        function loadSuggestions(term) {
            console.log('🔍 Chargement suggestions pour:', term);
            $.ajax({
                url: 'ajax_autocomplete_smart.php?ai=1',
                method: 'GET',
                data: { term: term },
                dataType: 'json',
                timeout: 5000,
                success: function(data) {
                    console.log('✅ Réponse reçue:', data);
                    if (data && Array.isArray(data) && data.length > 0) {
                        renderAutocomplete(data);
                    } else if (data && data.error) {
                        showError('❌ Erreur IA: ' + data.error);
                        hideAutocomplete();
                    } else {
                        console.warn('⚠️ Aucune suggestion');
                        hideAutocomplete();
                    }
                },
                error: function(xhr, status, error) {
                    console.error('❌ Erreur AJAX:', status, error);
                    console.error('Response:', xhr.responseText);
                    console.error('Status code:', xhr.status);
                    showError('❌ Erreur de connexion au serveur IA.');
                    hideAutocomplete();
                }
            });
        }

        function renderAutocomplete(items) {
            console.log('🎨 Rendu de', items.length, 'items');
            let html = '';
            
            items.forEach((item, index) => {
                html += '<div class="autocomplete-item" data-type="' + item.type + 
                        '" data-id="' + (item.id || '') + 
                        '" data-value="' + item.value + 
                        '" data-url="' + (item.url || '') + '">';
                
                // Image ou icône
                if (item.image && item.type === 'product') {
                    html += '<img src="' + item.image + '" class="autocomplete-image" onerror="this.style.display=\'none\'">';
                } else if (item.icon) {
                    html += '<span class="autocomplete-icon">' + item.icon + '</span>';
                }
                
                // Contenu
                html += '<div class="autocomplete-content">';
                html += '<div class="autocomplete-title">' + item.label + '</div>';
                
                if (item.type === 'product' && item.price) {
                    html += '<div class="autocomplete-meta">';
                    html += '<span class="autocomplete-price">' + item.price + '</span>';
                    if (item.boutique) {
                        html += '<span> • ' + item.boutique + '</span>';
                    }
                    if (item.attributes) {
                        html += '<span> • ' + item.attributes + '</span>';
                    }
                    if (item.featured) {
                        html += '<span class="autocomplete-badge">⭐ Mis en avant</span>';
                    }
                    if (item.badge) {
                        html += '<span class="autocomplete-badge">' + item.badge + '</span>';
                    }
                    html += '</div>';
                } else if (item.count) {
                    html += '<div class="autocomplete-meta">' + item.count + ' produit(s)</div>';
                } else if (item.info) {
                    html += '<div class="autocomplete-meta">' + item.info + '</div>';
                }
                
                html += '</div></div>';
            });
            
            $('#autocompleteDropdown').html(html).addClass('active');
            console.log('✅ Dropdown activé avec classe "active"');
            
            // Gestionnaire de clic
            $('.autocomplete-item').on('click', function() {
                const type = $(this).data('type');
                const id = $(this).data('id');
                const value = $(this).data('value');
                const url = $(this).data('url');
                
                console.log('🖱️ Clic sur:', type, id, value, url);
                
                // Redirection selon le type
                if (url) {
                    // Utiliser l'URL fournie par le backend
                    window.location.href = url;
                } else if (type === 'product' && id) {
                    // Produit spécifique
                    window.location.href = 'cart.php?id=' + id;
                } else if (type === 'category_top' || type === 'category_mid' || type === 'category_end') {
                    // Catégorie
                    window.location.href = 'products.php?category=' + encodeURIComponent(value);
                } else if (type === 'boutique') {
                    // Boutique
                    window.location.href = 'products.php?boutique=' + encodeURIComponent(value);
                } else if (type === 'boutique_type') {
                    // Type de boutique
                    window.location.href = 'products.php?boutique_type=' + encodeURIComponent(value);
                } else if (type === 'brand' || type === 'attribute') {
                    // Marque ou Attribut
                    window.location.href = 'products.php?search=' + encodeURIComponent(value);
                } else if (type === 'tag') {
                    // Tag
                    window.location.href = 'products.php?tag=' + encodeURIComponent(value);
                } else if (type === 'phrase' || type === 'phrase_context' || type === 'phrase_attr' || type === 'trending' || type === 'suggestion') {
                    // Phrase suggérée, tendance ou suggestion - recherche directe
                    window.location.href = 'products.php?search=' + encodeURIComponent(value);
                } else {
                    // Recherche générale
                    $('#searchInput').val(value);
                    hideAutocomplete();
                    setTimeout(search, 100);
                }
            });
        }

        function hideAutocomplete() {
            $('#autocompleteDropdown').removeClass('active').empty();
        }

        function search() {
            const keyword = $('#searchInput').val().trim();
            
            if (!keyword && !selectedImage) {
                alert('⚠️ Entrez un mot-clé ou sélectionnez une image');
                return;
            }

            const startTime = Date.now();
            showLoading();

            $.ajax({
                url: API_URL,
                method: 'POST',
                contentType: 'application/json',
                data: JSON.stringify({
                    keyword: keyword || null,
                    image_base64: selectedImage,
                    limit: 50
                }),
                success: function(results) {
                    const time = Date.now() - startTime;
                    allResults = results;
                    displayResults(results, time);
                },
                error: function(xhr) {
                    console.error('Erreur:', xhr);
                    showError('❌ Erreur API. Vérifiez que l\'API est lancée (python api_search_v2.py)');
                }
            });
        }

        function displayResults(results, time) {
            $('#statsBar').show();
            $('#resultCount').text(results.length);
            $('#searchTime').text(time);

            // Mode de recherche
            let mode = '';
            if ($('#searchInput').val() && selectedImage) mode = 'Texte + Image';
            else if (selectedImage) mode = 'Image';
            else mode = 'Texte';
            $('#searchMode').text(mode);

            if (results.length === 0) {
                $('#resultsArea').html(`
                    <div class="empty-state">
                        <i class="fas fa-exclamation-circle text-warning"></i>
                        <h3>Aucun résultat</h3>
                        <p>Essayez avec d'autres mots-clés ou une image différente</p>
                    </div>
                `);
                return;
            }

            let html = '<div class="products-grid">';
            
            results.forEach(p => {
                const badges = (p.badges || []).map(b => 
                    `<span class="badge-custom bg-primary">${b}</span>`
                ).join('');

                html += `
                    <div class="product-card" onclick="window.location.href='cart.php?id=${p.id}'">
                        <img src="${p.image || 'assets/placeholder.jpg'}" 
                             class="product-img" 
                             alt="${p.label}"
                             onerror="this.src='assets/placeholder.jpg'">
                        <div class="product-body">
                            <div class="product-badges">${badges}</div>
                            <div class="product-title">${p.label}</div>
                            <div class="mb-2">
                                <span class="product-price">${p.price}</span>
                                ${p.old_price ? `<span class="old-price">${p.old_price}</span>` : ''}
                            </div>
                            <small class="text-muted">
                                <i class="fas fa-store"></i> ${p.boutique || 'N/A'}
                            </small>
                            <div class="mt-2">
                                <small class="badge bg-light text-dark">
                                    Score: ${parseFloat(p.score || 0).toFixed(1)}
                                </small>
                            </div>
                        </div>
                    </div>
                `;
            });

            html += '</div>';
            $('#resultsArea').html(html);
        }

        function handleImage(e) {
            const file = e.target.files[0];
            if (!file) return;

            const reader = new FileReader();
            reader.onload = function(event) {
                selectedImage = event.target.result;
                $('#previewImg').attr('src', selectedImage);
                $('#imagePreview').show();
                $('#imageBtn').addClass('active');
            };
            reader.readAsDataURL(file);
        }

        function clearImage() {
            selectedImage = null;
            $('#imagePreview').hide();
            $('#imageInput').val('');
            $('#imageBtn').removeClass('active');
        }

        function voiceSearch() {
            if (!('webkitSpeechRecognition' in window)) {
                alert('❌ Recherche vocale non supportée');
                return;
            }

            const recognition = new webkitSpeechRecognition();
            recognition.lang = 'fr-FR';
            $('#voiceBtn').addClass('active');

            recognition.onresult = function(event) {
                const text = event.results[0][0].transcript;
                $('#searchInput').val(text);
                $('#voiceBtn').removeClass('active');
                search();
            };

            recognition.onerror = () => {
                $('#voiceBtn').removeClass('active');
                alert('❌ Erreur reconnaissance vocale');
            };

            recognition.start();
        }

        function applyFilters() {
            let filtered = [...allResults];

            // Prix
            const priceRange = $('#filterPrice').val();
            if (priceRange) {
                filtered = filtered.filter(p => {
                    const price = parseFloat((p.price || '0').replace(/[^\d.]/g, ''));
                    if (priceRange === '500000+') return price >= 500000;
                    const [min, max] = priceRange.split('-').map(Number);
                    return price >= min && price <= max;
                });
            }

            // Catégorie
            const cat = $('#filterCategory').val();
            if (cat) filtered = filtered.filter(p => p.category === cat);

            // Boutique
            const boutique = $('#filterBoutique').val();
            if (boutique) filtered = filtered.filter(p => p.boutique === boutique);

            // Tri
            const sort = $('#filterSort').val();
            if (sort === 'price_asc') {
                filtered.sort((a, b) => getPrice(a.price) - getPrice(b.price));
            } else if (sort === 'price_desc') {
                filtered.sort((a, b) => getPrice(b.price) - getPrice(a.price));
            } else if (sort === 'score') {
                filtered.sort((a, b) => (b.score || 0) - (a.score || 0));
            } else if (sort === 'newest') {
                filtered = filtered.filter(p => p.badges && p.badges.some(b => b.includes('🆕')));
            } else if (sort === 'featured') {
                filtered = filtered.filter(p => p.badges && p.badges.some(b => b.includes('⭐')));
            }

            displayResults(filtered, 0);
        }

        function getPrice(str) {
            return parseFloat((str || '0').replace(/[^\d.]/g, '')) || 0;
        }

        function showLoading() {
            $('#resultsArea').html(`
                <div class="loading-overlay">
                    <div class="spinner-custom"></div>
                    <h4>Recherche en cours...</h4>
                    <p class="text-muted">Analyse intelligente avec IA</p>
                </div>
            `);
        }

        function showError(msg) {
            $('#resultsArea').html(`
                <div class="empty-state">
                    <i class="fas fa-exclamation-triangle text-danger"></i>
                    <h3>Erreur</h3>
                    <p>${msg}</p>
                </div>
            `);
        }
    </script>
</body>
</html>
