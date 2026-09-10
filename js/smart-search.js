/**
 * ============================================
 * Kimrah Smart Search - AI Powered Engine
 * ============================================
 * Moteur de recherche intelligent avec support
 * - Recherche sémantique par texte
 * - Recherche par image (drag & drop / upload)
 * - Recherche vocale avancée
 * - Filtres et suggestions intelligentes
 * ============================================
 */

class KimrahSmartSearch {
    constructor(config = {}) {
        // Configuration
        this.API_URL = config.apiUrl || 'http://localhost:8000';
        this.searchInput = config.searchInput || '#q';
        this.resultsContainer = config.resultsContainer || '#searchResults';
        this.imageSearchBtn = config.imageSearchBtn || '#imageSearchBtn';
        this.voiceSearchBtn = config.voiceSearchBtn || '#voiceSearchBtn';
        
        // Cache et optimisation
        this.cache = new Map();
        this.cacheTimeout = 5 * 60 * 1000; // 5 minutes
        this.debounceTimer = null;
        this.debounceDelay = 300;
        
        // État de recherche
        this.currentSearch = {
            keyword: '',
            image: null,
            limit: 12,
            filters: {}
        };
        
        // Historique
        this.HISTORY_KEY = 'kimrah_search_history';
        this.MAX_HISTORY = 10;
        
        // Statistiques
        this.stats = {
            totalSearches: 0,
            avgResponseTime: 0,
            lastSearchTime: 0
        };
        
        this.init();
    }

    /**
     * ============================================
     * INITIALISATION
     * ============================================
     */
    init() {
        console.log('🚀 Kimrah Smart Search Engine Initialized');
        
        // Attacher les événements
        this.attachTextSearchListeners();
        this.attachImageSearchListeners();
        this.attachVoiceSearchListeners();
        this.attachKeyboardShortcuts();
        
        // Précharger les données populaires
        this.preloadPopularData();
        
        // Initialiser l'autocomplétion intelligente
        this.initSmartAutocomplete();
    }

    /**
     * ============================================
     * RECHERCHE TEXTE INTELLIGENTE
     * ============================================
     */
    attachTextSearchListeners() {
        const input = $(this.searchInput);
        
        // Recherche avec debounce
        input.on('input', (e) => {
            clearTimeout(this.debounceTimer);
            const keyword = e.target.value.trim();
            
            if (keyword.length < 2) {
                this.showQuickSuggestions();
                return;
            }
            
            this.debounceTimer = setTimeout(() => {
                this.performSmartSearch({ keyword, limit: 12 });
            }, this.debounceDelay);
        });
        
        // Soumission du formulaire
        $('form').on('submit', (e) => {
            e.preventDefault();
            const keyword = input.val().trim();
            if (keyword) {
                this.addToHistory(keyword);
                this.performSmartSearch({ keyword, limit: 20 });
            }
        });
    }

    /**
     * ============================================
     * RECHERCHE PAR IMAGE
     * ============================================
     */
    attachImageSearchListeners() {
        const dropZone = $(this.searchInput).parent();
        const fileInput = $('<input type="file" accept="image/*" style="display:none;">');
        $('body').append(fileInput);
        
        // Bouton de recherche par image
        $(this.imageSearchBtn).on('click', () => {
            fileInput.click();
        });
        
        // Upload de fichier
        fileInput.on('change', (e) => {
            const file = e.target.files[0];
            if (file && file.type.startsWith('image/')) {
                this.processImageUpload(file);
            }
        });
        
        // Drag & Drop
        dropZone.on('dragover', (e) => {
            e.preventDefault();
            e.stopPropagation();
            dropZone.addClass('drag-over');
        });
        
        dropZone.on('dragleave drop', (e) => {
            e.preventDefault();
            e.stopPropagation();
            dropZone.removeClass('drag-over');
        });
        
        dropZone.on('drop', (e) => {
            const file = e.originalEvent.dataTransfer.files[0];
            if (file && file.type.startsWith('image/')) {
                this.processImageUpload(file);
            }
        });
    }

    /**
     * ============================================
     * RECHERCHE VOCALE AVANCÉE
     * ============================================
     */
    attachVoiceSearchListeners() {
        if (!('webkitSpeechRecognition' in window || 'SpeechRecognition' in window)) {
            console.warn('⚠️ Reconnaissance vocale non supportée');
            $(this.voiceSearchBtn).hide();
            return;
        }
        
        const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
        const recognition = new SpeechRecognition();
        
        recognition.lang = 'fr-FR';
        recognition.continuous = false;
        recognition.interimResults = true;
        recognition.maxAlternatives = 3;
        
        let isListening = false;
        
        $(this.voiceSearchBtn).on('click', () => {
            if (isListening) {
                recognition.stop();
            } else {
                recognition.start();
                this.showVoiceListeningUI();
            }
        });
        
        recognition.onstart = () => {
            isListening = true;
            $(this.voiceSearchBtn).addClass('listening');
            console.log('🎤 Écoute en cours...');
        };
        
        recognition.onresult = (event) => {
            const transcript = event.results[0][0].transcript;
            const confidence = event.results[0][0].confidence;
            
            $(this.searchInput).val(transcript);
            
            if (event.results[0].isFinal) {
                console.log(`✅ Transcription: "${transcript}" (confiance: ${(confidence * 100).toFixed(1)}%)`);
                this.performSmartSearch({ keyword: transcript });
                this.addToHistory(transcript);
            }
        };
        
        recognition.onerror = (event) => {
            console.error('❌ Erreur reconnaissance vocale:', event.error);
            this.hideVoiceListeningUI();
            this.showNotification('Erreur de reconnaissance vocale', 'error');
        };
        
        recognition.onend = () => {
            isListening = false;
            $(this.voiceSearchBtn).removeClass('listening');
            this.hideVoiceListeningUI();
        };
    }

    /**
     * ============================================
     * RACCOURCIS CLAVIER
     * ============================================
     */
    attachKeyboardShortcuts() {
        $(document).on('keydown', (e) => {
            // Ctrl + K : Focus sur recherche
            if (e.ctrlKey && e.key === 'k') {
                e.preventDefault();
                $(this.searchInput).focus();
            }
            
            // Ctrl + I : Recherche par image
            if (e.ctrlKey && e.key === 'i') {
                e.preventDefault();
                $(this.imageSearchBtn).click();
            }
            
            // Ctrl + V : Recherche vocale
            if (e.ctrlKey && e.key === 'v') {
                e.preventDefault();
                $(this.voiceSearchBtn).click();
            }
        });
    }

    /**
     * ============================================
     * RECHERCHE INTELLIGENTE (API Python)
     * ============================================
     */
    async performSmartSearch(params = {}) {
        const startTime = performance.now();
        
        // Vérifier le cache
        const cacheKey = JSON.stringify(params);
        if (this.cache.has(cacheKey)) {
            const cached = this.cache.get(cacheKey);
            if (Date.now() - cached.timestamp < this.cacheTimeout) {
                console.log('⚡ Résultats du cache');
                this.displayResults(cached.data);
                return;
            }
        }
        
        // Afficher le loader
        this.showLoadingState();
        
        try {
            const response = await fetch(`${this.API_URL}/search`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    keyword: params.keyword || null,
                    image_base64: params.image || null,
                    limit: params.limit || 12
                })
            });
            
            if (!response.ok) {
                throw new Error(`Erreur HTTP: ${response.status}`);
            }
            
            const data = await response.json();
            const endTime = performance.now();
            const responseTime = endTime - startTime;
            
            // Mettre à jour les statistiques
            this.updateStats(responseTime);
            
            // Mettre en cache
            this.cache.set(cacheKey, {
                data: data,
                timestamp: Date.now()
            });
            
            // Afficher les résultats
            this.displayResults(data, responseTime);
            
            console.log(`✅ Recherche terminée en ${responseTime.toFixed(0)}ms`);
            console.log(`🔍 Mode: ${data.mode}`);
            console.log(`📦 ${data.products.length} produits trouvés`);
            
        } catch (error) {
            console.error('❌ Erreur recherche:', error);
            this.showError('Une erreur est survenue lors de la recherche');
            this.hideLoadingState();
        }
    }

    /**
     * ============================================
     * TRAITEMENT IMAGE
     * ============================================
     */
    async processImageUpload(file) {
        return new Promise((resolve, reject) => {
            const reader = new FileReader();
            
            reader.onload = (e) => {
                const base64 = e.target.result;
                
                // Afficher l'aperçu
                this.showImagePreview(base64);
                
                // Lancer la recherche
                this.performSmartSearch({
                    image: base64,
                    keyword: $(this.searchInput).val() || null,
                    limit: 12
                });
                
                resolve(base64);
            };
            
            reader.onerror = (error) => {
                console.error('❌ Erreur lecture image:', error);
                this.showNotification('Erreur lors du chargement de l\'image', 'error');
                reject(error);
            };
            
            reader.readAsDataURL(file);
        });
    }

    /**
     * ============================================
     * AFFICHAGE DES RÉSULTATS
     * ============================================
     */
    displayResults(data, responseTime = 0) {
        const container = $(this.resultsContainer);
        
        if (!data.products || data.products.length === 0) {
            this.showNoResults();
            return;
        }
        
        // Header avec stats
        let html = `
            <div class="search-results-header">
                <div class="results-stats">
                    <span class="results-count">
                        <strong>${data.products.length}</strong> résultats trouvés
                    </span>
                    <span class="results-time">
                        ⚡ ${responseTime.toFixed(0)}ms
                    </span>
                    <span class="results-engine">
                        🤖 ${data.engine}
                    </span>
                    <span class="results-mode">
                        ${this.getModeIcon(data.mode)} ${data.mode}
                    </span>
                </div>
            </div>
            <div class="products-grid">
        `;
        
        // Produits triés par score
        data.products.sort((a, b) => b.score - a.score);
        
        data.products.forEach(product => {
            html += this.renderProductCard(product);
        });
        
        html += '</div>';
        
        container.html(html).show();
        this.hideLoadingState();
        
        // Animer l'apparition
        $('.product-card').each(function(i) {
            $(this).css('animation-delay', (i * 0.05) + 's');
        });
    }

    /**
     * ============================================
     * RENDU CARTE PRODUIT
     * ============================================
     */
    renderProductCard(product) {
        const discount = product.p_old_price ? 
            Math.round(((product.p_old_price - product.p_current_price) / product.p_old_price) * 100) : 0;
        
        return `
            <div class="product-card" data-score="${product.score}">
                <a href="boutique/detail.php?id=${product.p_id}">
                    <div class="product-image">
                        <img src="boutique/admin_fin/assets/uploads/${product.p_featured_photo}" 
                             alt="${product.p_name}"
                             onerror="this.src='assets/img/placeholder.png'">
                        ${product.p_is_new ? '<span class="badge badge-new">Nouveau</span>' : ''}
                        ${discount > 0 ? `<span class="badge badge-discount">-${discount}%</span>` : ''}
                        <div class="product-score">
                            <span class="score-icon">🎯</span>
                            <span class="score-value">${product.score}</span>
                        </div>
                    </div>
                    <div class="product-info">
                        <h3 class="product-title">${product.p_name}</h3>
                        <div class="product-meta">
                            <span class="product-boutique">🏪 ${product.nom_boutique || 'N/A'}</span>
                            <span class="product-category">📂 ${product.ecat_name || product.mcat_name || 'N/A'}</span>
                        </div>
                        <div class="product-pricing">
                            <span class="product-price">${product.p_current_price} FCFA</span>
                            ${product.p_old_price ? `<span class="product-old-price">${product.p_old_price} FCFA</span>` : ''}
                        </div>
                        <div class="product-stock">
                            ${product.p_qty > 0 ? 
                                `<span class="stock-available">✅ ${product.p_qty} en stock</span>` : 
                                `<span class="stock-unavailable">❌ Rupture de stock</span>`
                            }
                        </div>
                    </div>
                </a>
            </div>
        `;
    }

    /**
     * ============================================
     * AUTOCOMPLÉTION INTELLIGENTE
     * ============================================
     */
    initSmartAutocomplete() {
        $(this.searchInput).autocomplete({
            minLength: 2,
            delay: 300,
            source: async (request, response) => {
                try {
                    const data = await this.getAutocompleteData(request.term);
                    response(data);
                } catch (error) {
                    console.error('Erreur autocomplétion:', error);
                    response([]);
                }
            },
            select: (event, ui) => {
                this.performSmartSearch({ keyword: ui.item.value });
                this.addToHistory(ui.item.value);
            }
        });
    }

    async getAutocompleteData(term) {
        // Utiliser la nouvelle API IA via PHP
        const response = await fetch(`ajax_autocomplete_smart.php?ai=1&term=${encodeURIComponent(term)}`);
        const data = await response.json();
        // Si le backend Python retourne un champ 'suggestions', l'utiliser
        if (data.suggestions) return data.suggestions;
        return Array.isArray(data) ? data : [];
    }

    /**
     * ============================================
     * GESTION HISTORIQUE
     * ============================================
     */
    addToHistory(term) {
        if (!term || term.length < 2) return;
        
        let history = this.getHistory();
        history = history.filter(item => item !== term);
        history.unshift(term);
        history = history.slice(0, this.MAX_HISTORY);
        
        localStorage.setItem(this.HISTORY_KEY, JSON.stringify(history));
    }

    getHistory() {
        const history = localStorage.getItem(this.HISTORY_KEY);
        return history ? JSON.parse(history) : [];
    }

    clearHistory() {
        localStorage.removeItem(this.HISTORY_KEY);
        this.showNotification('Historique effacé', 'success');
    }

    /**
     * ============================================
     * STATISTIQUES
     * ============================================
     */
    updateStats(responseTime) {
        this.stats.totalSearches++;
        this.stats.lastSearchTime = responseTime;
        this.stats.avgResponseTime = 
            (this.stats.avgResponseTime * (this.stats.totalSearches - 1) + responseTime) / 
            this.stats.totalSearches;
    }

    /**
     * ============================================
     * UTILITAIRES UI
     * ============================================
     */
    showLoadingState() {
        const loader = `
            <div class="search-loader">
                <div class="loader-spinner"></div>
                <p>🔍 Recherche intelligente en cours...</p>
                <p class="loader-tip">Analyse sémantique • Vecteurs • IA</p>
            </div>
        `;
        $(this.resultsContainer).html(loader).show();
    }

    hideLoadingState() {
        $('.search-loader').fadeOut(300, function() {
            $(this).remove();
        });
    }

    showNoResults() {
        const html = `
            <div class="no-results">
                <div class="no-results-icon">😕</div>
                <h3>Aucun résultat trouvé</h3>
                <p>Essayez de reformuler votre recherche ou utilisez des mots-clés différents</p>
                <div class="no-results-suggestions">
                    ${this.getPopularSearchesHTML()}
                </div>
            </div>
        `;
        $(this.resultsContainer).html(html).show();
        this.hideLoadingState();
    }

    showError(message) {
        this.showNotification(message, 'error');
    }

    showNotification(message, type = 'info') {
        const icons = {
            success: '✅',
            error: '❌',
            warning: '⚠️',
            info: 'ℹ️'
        };
        
        const notification = $(`
            <div class="search-notification ${type}">
                <span class="notification-icon">${icons[type]}</span>
                <span class="notification-message">${message}</span>
            </div>
        `);
        
        $('body').append(notification);
        
        setTimeout(() => {
            notification.fadeOut(300, function() {
                $(this).remove();
            });
        }, 3000);
    }

    showVoiceListeningUI() {
        const ui = `
            <div class="voice-listening-overlay">
                <div class="voice-listening-content">
                    <div class="voice-animation">
                        <span class="pulse"></span>
                        <span class="pulse"></span>
                        <span class="pulse"></span>
                    </div>
                    <p class="voice-text">🎤 Parlez maintenant...</p>
                </div>
            </div>
        `;
        $('body').append(ui);
    }

    hideVoiceListeningUI() {
        $('.voice-listening-overlay').fadeOut(300, function() {
            $(this).remove();
        });
    }

    showImagePreview(base64) {
        const preview = `
            <div class="image-search-preview">
                <img src="${base64}" alt="Image de recherche">
                <button class="remove-image-btn" onclick="smartSearch.removeImageSearch()">×</button>
            </div>
        `;
        $(this.searchInput).parent().append(preview);
    }

    removeImageSearch() {
        $('.image-search-preview').remove();
        this.currentSearch.image = null;
    }

    getModeIcon(mode) {
        const icons = {
            'text': '📝',
            'image': '🖼️',
            'semantic': '🧠',
            'analytics': '📊'
        };
        
        return mode.split('+').map(m => icons[m.trim()] || '🔍').join(' ');
    }

    getPopularSearchesHTML() {
        const popular = [
            'Téléphones', 'Vêtements', 'Électronique', 
            'Chaussures', 'Accessoires', 'Décoration'
        ];
        
        return popular.map(term => 
            `<button class="suggestion-btn" onclick="smartSearch.searchTerm('${term}')">${term}</button>`
        ).join('');
    }

    searchTerm(term) {
        $(this.searchInput).val(term);
        this.performSmartSearch({ keyword: term });
        this.addToHistory(term);
    }

    async preloadPopularData() {
        // Précharger les données populaires en arrière-plan
        try {
            await this.performSmartSearch({ keyword: '', limit: 5 });
        } catch (error) {
            console.log('Préchargement échoué (normal au premier lancement)');
        }
    }

    showQuickSuggestions() {
        // Afficher l'historique et les suggestions quand le champ est vide
        const history = this.getHistory();
        if (history.length > 0) {
            const suggestions = history.slice(0, 5).map(term => ({
                label: term,
                value: term,
                type: 'history'
            }));
            
            $(this.searchInput).autocomplete('option', 'source', suggestions);
        }
    }
}

// ============================================
// INITIALISATION AUTOMATIQUE
// ============================================
let smartSearch;

$(document).ready(function() {
    smartSearch = new KimrahSmartSearch({
        apiUrl: 'http://localhost:8000',
        searchInput: '#q',
        resultsContainer: '#searchResults',
        imageSearchBtn: '#imageSearchBtn',
        voiceSearchBtn: '#voiceSearchBtn'
    });
    
    console.log('✅ Kimrah Smart Search Engine Ready');
});
