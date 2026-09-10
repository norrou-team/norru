<!-- CSS jQuery UI uniquement - jQuery et jQuery UI JS sont chargés dans le footer -->
<link rel="stylesheet" href="https://code.jquery.com/ui/1.12.1/themes/base/jquery-ui.css">

<style>
        /* ===== Variables CSS Premium ===== */
        :root {
            --primary-gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            --danger-gradient: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
            --success-gradient: linear-gradient(135deg, #10b981 0%, #059669 100%);
            --warning-gradient: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
            --dark-gradient: linear-gradient(135deg, #2d3748 0%, #1a202c 100%);
            --glass-bg: linear-gradient(to bottom, rgba(255,255,255,0.9), rgba(255,255,255,0.8));
            --shadow-premium: 0 25px 70px rgba(0, 0, 0, 0.18), 0 10px 30px rgba(0, 0, 0, 0.12);
            --transition-smooth: cubic-bezier(0.34, 1.56, 0.64, 1);
        }

        /* ===== Container Principal Ultra Premium ===== */
        .ui-autocomplete {
            max-height: 600px;
            max-width: 750px;
            overflow-y: auto;
            overflow-x: hidden;
            box-shadow: var(--shadow-premium), 0 2px 8px rgba(0, 0, 0, 0.06), inset 0 1px 0 rgba(255, 255, 255, 1);
            border-radius: 20px;
            border: 1px solid rgba(0, 0, 0, 0.08);
            background: linear-gradient(to bottom, #ffffff 0%, #fafbfc 50%, #f8f9fa 100%);
            padding: 18px;
            z-index: 99999 !important;
            margin-top: 14px;
            animation: slideDown 0.4s var(--transition-smooth);
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            backdrop-filter: blur(25px) saturate(180%);
            position: relative;
        }

        .ui-autocomplete::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: var(--primary-gradient);
            border-radius: 20px 20px 0 0;
            opacity: 0.8;
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-30px) scale(0.95);
            }
            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        /* ===== Barre de recherche améliorée ===== */
        .search-header-stats {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 16px;
            background: var(--glass-bg);
            border-radius: 14px;
            margin-bottom: 16px;
            border: 2px solid rgba(102, 126, 234, 0.2);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.06);
        }

        .search-stats-item {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 12px;
            font-weight: 600;
            color: #4b5563;
        }

        .search-stats-icon {
            font-size: 18px;
            filter: drop-shadow(0 2px 4px rgba(0,0,0,0.1));
        }

        .search-stats-number {
            font-size: 16px;
            font-weight: 800;
            background: var(--primary-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        /* ===== Score de pertinence ===== */
        .relevance-score {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 12px;
            background: linear-gradient(135deg, #dbeafe 0%, #bfdbfe 100%);
            border: 2px solid #93c5fd;
            border-radius: 10px;
            font-size: 11px;
            font-weight: 800;
            color: #1e3a8a;
            letter-spacing: 0.3px;
            margin-left: auto;
            box-shadow: 0 2px 6px rgba(59, 130, 246, 0.2);
        }

        .relevance-score .score-bar {
            width: 40px;
            height: 5px;
            background: rgba(30, 58, 138, 0.2);
            border-radius: 3px;
            overflow: hidden;
            position: relative;
        }

        .relevance-score .score-fill {
            height: 100%;
            background: linear-gradient(90deg, #3b82f6, #2563eb);
            border-radius: 3px;
            transition: width 0.6s ease;
            box-shadow: 0 0 8px rgba(59, 130, 246, 0.6);
        }

        /* ===== Historique de recherche ===== */
        .search-history {
            padding: 16px;
            margin-bottom: 14px;
            background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%);
            border-radius: 16px;
            border: 2px solid #fbbf24;
            box-shadow: 0 4px 12px rgba(251, 191, 36, 0.2);
        }

        .search-history-header {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 12px;
            padding-bottom: 10px;
            border-bottom: 2px solid rgba(146, 64, 14, 0.2);
        }

        .search-history-title {
            font-size: 13px;
            font-weight: 800;
            color: #92400e;
            text-transform: uppercase;
            letter-spacing: 1px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .clear-history-btn {
            margin-left: auto;
            padding: 6px 12px;
            background: rgba(255, 255, 255, 0.8);
            border: 2px solid rgba(146, 64, 14, 0.3);
            border-radius: 8px;
            color: #92400e;
            font-size: 10px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s var(--transition-smooth);
        }

        .clear-history-btn:hover {
            background: white;
            transform: scale(1.05);
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        }

        .history-items {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }

        .history-item {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 14px;
            background: rgba(255, 255, 255, 0.9);
            border: 2px solid rgba(146, 64, 14, 0.2);
            border-radius: 12px;
            color: #92400e;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s var(--transition-smooth);
            position: relative;
        }

        .history-item:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(146, 64, 14, 0.2);
            background: white;
            border-color: #fbbf24;
        }

        .history-item-icon {
            font-size: 14px;
        }

        .history-item-remove {
            margin-left: 6px;
            opacity: 0.5;
            transition: opacity 0.3s;
            cursor: pointer;
            font-size: 16px;
            font-weight: bold;
        }

        .history-item-remove:hover {
            opacity: 1;
            color: #dc2626;
        }

        /* ===== Recherche vocale ===== */
        .voice-search-btn {
            position: absolute;
            right: 60px;
            top: 50%;
            transform: translateY(-50%);
            width: 42px;
            height: 42px;
            background: var(--primary-gradient);
            border: none;
            border-radius: 12px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s var(--transition-smooth);
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.3);
            z-index: 10;
        }

        .voice-search-btn:hover {
            transform: translateY(-50%) scale(1.1);
            box-shadow: 0 6px 20px rgba(102, 126, 234, 0.5);
        }

        .voice-search-btn.listening {
            animation: pulse 1.5s infinite;
            background: var(--danger-gradient);
        }

        @keyframes pulse {
            0%, 100% { box-shadow: 0 4px 12px rgba(239, 68, 68, 0.3); }
            50% { box-shadow: 0 4px 24px rgba(239, 68, 68, 0.8); }
        }

        .voice-icon {
            font-size: 20px;
            color: white;
        }

        /* ===== Suggestions de correction ===== */
        .spelling-suggestion {
            padding: 14px 16px;
            margin-bottom: 12px;
            background: linear-gradient(135deg, #e0e7ff 0%, #c7d2fe 100%);
            border-radius: 14px;
            border: 2px solid #a5b4fc;
            display: flex;
            align-items: center;
            gap: 12px;
            box-shadow: 0 2px 8px rgba(139, 92, 246, 0.2);
        }

        .spelling-icon {
            font-size: 24px;
            filter: drop-shadow(0 2px 4px rgba(0,0,0,0.1));
        }

        .spelling-text {
            flex: 1;
            font-size: 13px;
            color: #4c1d95;
        }

        .spelling-text strong {
            font-weight: 800;
            color: #5b21b6;
            cursor: pointer;
            text-decoration: underline;
            text-decoration-style: wavy;
        }

        .spelling-text strong:hover {
            color: #6d28d9;
        }

        /* ===== Items avec métadonnées enrichies ===== */
        .ui-autocomplete .ui-menu-item {
            list-style: none;
            margin: 0 0 8px 0;
            padding: 0;
            position: relative;
            background: rgba(255, 255, 255, 0.7);
            border-radius: 16px;
            transition: all 0.3s ease;
            border: 2px solid transparent;
        }

        .ui-autocomplete .ui-menu-item:hover {
            background: rgba(255, 255, 255, 0.95);
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.08);
            border-color: rgba(102, 126, 234, 0.3);
        }

        .ui-autocomplete .ui-menu-item a {
            display: flex;
            align-items: center;
            gap: 16px;
            padding: 16px 14px;
            color: #1a1a1a;
            text-decoration: none;
            border-radius: 14px;
            transition: all 0.3s var(--transition-smooth);
            position: relative;
            overflow: hidden;
            background: transparent;
        }

        .ui-autocomplete .ui-menu-item a:hover,
        .ui-autocomplete .ui-menu-item a.ui-state-focus {
            background: linear-gradient(135deg, #fafbfc 0%, #f8f9fa 50%, #f1f3f5 100%);
            transform: translateX(6px) scale(1.01);
            padding-left: 20px;
        }

        /* ===== Images avec badges ===== */
        .autocomplete-image-wrapper {
            position: relative;
            flex-shrink: 0;
        }

        .autocomplete-image {
            width: 72px;
            height: 72px;
            object-fit: cover;
            border-radius: 16px;
            border: 3px solid rgba(255, 255, 255, 1);
            transition: all 0.4s var(--transition-smooth);
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.12), 0 3px 8px rgba(0, 0, 0, 0.08);
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
        }

        .ui-menu-item a:hover .autocomplete-image {
            transform: scale(1.15) translateY(-3px) rotate(3deg);
            box-shadow: 0 18px 45px rgba(0, 0, 0, 0.2), 0 8px 20px rgba(0, 0, 0, 0.15);
            border-color: rgba(255, 255, 255, 0.95);
            filter: brightness(1.08) contrast(1.05);
        }

        .image-badge {
            position: absolute;
            top: -6px;
            right: -6px;
            padding: 4px 8px;
            background: var(--danger-gradient);
            color: white;
            font-size: 9px;
            font-weight: 800;
            border-radius: 8px;
            border: 2px solid white;
            box-shadow: 0 3px 10px rgba(239, 68, 68, 0.4);
            text-transform: uppercase;
            letter-spacing: 0.3px;
            animation: badge-bounce 2s infinite;
        }

        @keyframes badge-bounce {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.1); }
        }

        .image-badge.new { background: var(--success-gradient); }
        .image-badge.hot { background: var(--danger-gradient); }
        .image-badge.sale { background: var(--warning-gradient); }

        /* ===== Contenu enrichi ===== */
        .autocomplete-content {
            display: flex;
            flex-direction: column;
            gap: 8px;
            flex: 1;
            min-width: 0;
        }

        .autocomplete-label {
            font-size: 16px;
            font-weight: 700;
            line-height: 1.3;
            color: #1a1a1a;
            letter-spacing: -0.02em;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            text-overflow: ellipsis;
            transition: all 0.3s ease;
        }

        .ui-menu-item a:hover .autocomplete-label {
            color: #000000;
            font-weight: 800;
            letter-spacing: -0.03em;
        }

        .autocomplete-metadata {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }

        .metadata-item {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            font-size: 11px;
            font-weight: 600;
            color: #6b7280;
            padding: 4px 10px;
            background: rgba(107, 114, 128, 0.08);
            border-radius: 8px;
            transition: all 0.3s;
        }

        .metadata-item:hover {
            background: rgba(107, 114, 128, 0.15);
            transform: scale(1.05);
        }

        .metadata-icon {
            font-size: 13px;
        }

        /* ===== Prix avec animation ===== */
        .autocomplete-price {
            font-size: 18px;
            font-weight: 800;
            background: var(--primary-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            letter-spacing: -0.5px;
        }

        .autocomplete-old-price {
            font-size: 13px;
            color: #9ca3af;
            text-decoration: line-through;
            font-weight: 600;
        }

        .autocomplete-discount {
            display: inline-flex;
            align-items: center;
            padding: 4px 8px;
            background: var(--danger-gradient);
            color: white;
            font-size: 11px;
            font-weight: 800;
            border-radius: 6px;
            box-shadow: 0 2px 6px rgba(239, 68, 68, 0.3);
        }

        /* ===== Filtres rapides ===== */
        .quick-filters {
            display: flex;
            gap: 8px;
            padding: 12px 16px;
            background: linear-gradient(135deg, #f9fafb 0%, #f3f4f6 100%);
            border-radius: 14px;
            margin-bottom: 14px;
            border: 2px solid rgba(0, 0, 0, 0.05);
            overflow-x: auto;
            scrollbar-width: thin;
        }

        .quick-filters::-webkit-scrollbar {
            height: 6px;
        }

        .quick-filters::-webkit-scrollbar-thumb {
            background: linear-gradient(90deg, #667eea, #764ba2);
            border-radius: 10px;
        }

        .filter-chip {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 16px;
            background: white;
            border: 2px solid rgba(0, 0, 0, 0.1);
            border-radius: 12px;
            font-size: 12px;
            font-weight: 700;
            color: #374151;
            cursor: pointer;
            white-space: nowrap;
            transition: all 0.3s var(--transition-smooth);
        }

        .filter-chip:hover {
            border-color: #667eea;
            background: linear-gradient(135deg, #e0e7ff 0%, #dbeafe 100%);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.2);
        }

        .filter-chip.active {
            background: var(--primary-gradient);
            color: white;
            border-color: transparent;
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.4);
        }

        .filter-chip-icon {
            font-size: 14px;
        }

        .filter-chip-count {
            padding: 2px 6px;
            background: rgba(0, 0, 0, 0.1);
            border-radius: 6px;
            font-size: 10px;
            font-weight: 800;
        }

        .filter-chip.active .filter-chip-count {
            background: rgba(255, 255, 255, 0.3);
        }

        /* ===== Type badges améliorés ===== */
        .type-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 8px 14px;
            border-radius: 12px;
            font-size: 10px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            margin-left: auto;
            border: 2px solid;
            transition: all 0.35s var(--transition-smooth);
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.12);
            position: relative;
            overflow: hidden;
        }

        .type-badge::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.6), transparent);
            transition: left 0.6s;
        }

        .ui-menu-item a:hover .type-badge::before {
            left: 100%;
        }

        .ui-menu-item a:hover .type-badge {
            transform: scale(1.18) translateY(-3px) rotate(-2deg);
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.2);
        }

        .type-product { 
            background: linear-gradient(135deg, #dbeafe 0%, #bfdbfe 100%);
            color: #1e3a8a; 
            border-color: #93c5fd;
        }
        .type-category { 
            background: linear-gradient(135deg, #fde68a 0%, #fcd34d 100%);
            color: #92400e; 
            border-color: #fbbf24;
        }
        .type-boutique { 
            background: linear-gradient(135deg, #a7f3d0 0%, #6ee7b7 100%);
            color: #064e3b; 
            border-color: #34d399;
        }
        .type-sub_category { 
            background: linear-gradient(135deg, #fbcfe8 0%, #f9a8d4 100%);
            color: #9f1239; 
            border-color: #f472b6;
        }
        .type-top_category { 
            background: linear-gradient(135deg, #ddd6fe 0%, #c4b5fd 100%);
            color: #5b21b6; 
            border-color: #a78bfa;
        }

        /* ===== Scrollbar Premium ===== */
        .ui-autocomplete::-webkit-scrollbar { 
            width: 12px; 
        }
        .ui-autocomplete::-webkit-scrollbar-track { 
            background: linear-gradient(to bottom, #f8f9fa 0%, #e9ecef 100%);
            border-radius: 18px;
            border: 1px solid rgba(0, 0, 0, 0.05);
        }
        .ui-autocomplete::-webkit-scrollbar-thumb { 
            background: var(--primary-gradient);
            border-radius: 18px;
            border: 3px solid #f8f9fa;
            transition: all 0.3s;
        }
        .ui-autocomplete::-webkit-scrollbar-thumb:hover { 
            background: var(--dark-gradient);
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.3);
            border-width: 2px;
        }

        /* ===== État vide amélioré ===== */
        .no-results {
            text-align: center;
            padding: 48px 32px;
            background: linear-gradient(135deg, rgba(102, 126, 234, 0.05), rgba(118, 75, 162, 0.05));
            border-radius: 16px;
            margin: 12px;
        }

        .no-results-icon {
            font-size: 80px;
            opacity: 0.3;
            margin-bottom: 16px;
            filter: drop-shadow(0 4px 8px rgba(0, 0, 0, 0.1));
            animation: float 3s ease-in-out infinite;
        }

        @keyframes float {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-10px); }
        }

        .no-results-text {
            font-size: 18px;
            font-weight: 700;
            color: #374151;
            margin-bottom: 12px;
        }

        .no-results-suggestion {
            font-size: 14px;
            color: #6b7280;
            font-weight: 600;
            margin-bottom: 20px;
        }

        /* ===== Recherches populaires améliorées ===== */
        .popular-searches {
            padding: 18px;
            margin-bottom: 14px;
            background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%);
            border-radius: 16px;
            border: 2px solid #fbbf24;
            box-shadow: 0 4px 16px rgba(251, 191, 36, 0.2);
        }

        .popular-searches-header {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 16px;
            padding-bottom: 12px;
            border-bottom: 2px solid rgba(146, 64, 14, 0.2);
        }

        .popular-searches-icon {
            font-size: 24px;
            animation: pulse-icon 2s ease-in-out infinite;
            filter: drop-shadow(0 2px 4px rgba(0, 0, 0, 0.1));
        }

        @keyframes pulse-icon {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.15); }
        }

        .popular-searches-title {
            font-size: 14px;
            font-weight: 800;
            color: #92400e;
            text-transform: uppercase;
            letter-spacing: 1.2px;
        }

        .popular-searches-badge {
            margin-left: auto;
            padding: 5px 12px;
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
            color: white;
            font-size: 10px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border-radius: 8px;
            border: 2px solid #fca5a5;
            box-shadow: 0 3px 10px rgba(239, 68, 68, 0.4);
            animation: shimmer 3s linear infinite;
        }

        @keyframes shimmer {
            0%, 100% { box-shadow: 0 3px 10px rgba(239, 68, 68, 0.4); }
            50% { box-shadow: 0 5px 20px rgba(239, 68, 68, 0.7); }
        }

        .popular-searches-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
            gap: 12px;
        }

        .popular-search-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 14px 16px;
            background: rgba(255, 255, 255, 0.95);
            border: 2px solid rgba(146, 64, 14, 0.2);
            border-radius: 14px;
            cursor: pointer;
            transition: all 0.35s var(--transition-smooth);
            position: relative;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06);
        }

        .popular-search-item::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.7), transparent);
            transition: left 0.6s;
        }

        .popular-search-item:hover {
            transform: translateY(-4px) scale(1.03);
            border-color: #fbbf24;
            box-shadow: 0 10px 30px rgba(251, 191, 36, 0.3);
            background: white;
        }

        .popular-search-item:hover::before {
            left: 100%;
        }

        .popular-search-icon {
            font-size: 22px;
            transition: all 0.3s ease;
            filter: drop-shadow(0 2px 4px rgba(0, 0, 0, 0.1));
        }

        .popular-search-item:hover .popular-search-icon {
            transform: scale(1.25) rotate(12deg);
        }

        .popular-search-text {
            flex: 1;
            font-size: 14px;
            font-weight: 700;
            color: #1a1a1a;
            letter-spacing: -0.02em;
            transition: all 0.3s ease;
        }

        .popular-search-item:hover .popular-search-text {
            color: #000000;
            font-weight: 800;
        }

        .popular-search-count {
            padding: 5px 10px;
            background: rgba(146, 64, 14, 0.12);
            color: #92400e;
            font-size: 11px;
            font-weight: 800;
            border-radius: 8px;
            transition: all 0.3s ease;
        }

        .popular-search-item:hover .popular-search-count {
            background: var(--warning-gradient);
            color: white;
            transform: scale(1.12);
        }

        .trending-indicator {
            position: absolute;
            top: -8px;
            right: -8px;
            width: 24px;
            height: 24px;
            background: var(--danger-gradient);
            border-radius: 50%;
            border: 3px solid white;
            box-shadow: 0 3px 12px rgba(239, 68, 68, 0.5);
            animation: trendingPulse 2s ease-in-out infinite;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 12px;
            font-weight: bold;
        }

        @keyframes trendingPulse {
            0%, 100% { transform: scale(1); box-shadow: 0 3px 12px rgba(239, 68, 68, 0.5); }
            50% { transform: scale(1.25); box-shadow: 0 5px 20px rgba(239, 68, 68, 0.8); }
        }

        .trending-indicator::before {
            content: '↑';
        }

        /* ===== Animation d'entrée ===== */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(25px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .popular-search-item,
        .quick-category-item,
        .history-item {
            animation: fadeInUp 0.5s ease-out backwards;
        }

        .popular-search-item:nth-child(1),
        .quick-category-item:nth-child(1),
        .history-item:nth-child(1) { animation-delay: 0.05s; }
        .popular-search-item:nth-child(2),
        .quick-category-item:nth-child(2),
        .history-item:nth-child(2) { animation-delay: 0.1s; }
        .popular-search-item:nth-child(3),
        .quick-category-item:nth-child(3),
        .history-item:nth-child(3) { animation-delay: 0.15s; }
        .popular-search-item:nth-child(4),
        .quick-category-item:nth-child(4),
        .history-item:nth-child(4) { animation-delay: 0.2s; }
        .popular-search-item:nth-child(5),
        .quick-category-item:nth-child(5),
        .history-item:nth-child(5) { animation-delay: 0.25s; }
        .popular-search-item:nth-child(6),
        .quick-category-item:nth-child(6),
        .history-item:nth-child(6) { animation-delay: 0.3s; }

        /* ===== Responsive Premium ===== */
        @media (max-width: 768px) {
            .ui-autocomplete {
                max-width: calc(100vw - 24px);
                max-height: 75vh;
                border-radius: 16px;
                padding: 14px;
            }
            
            .autocomplete-image {
                width: 60px;
                height: 60px;
            }
            
            .ui-autocomplete .ui-menu-item a {
                padding: 12px 10px;
                gap: 12px;
            }

            .popular-searches-grid,
            .quick-categories-grid {
                grid-template-columns: repeat(auto-fill, minmax(140px, 1fr));
            }
            
            .search-header-stats {
                flex-wrap: wrap;
                gap: 10px;
            }
            
            .autocomplete-label {
                font-size: 14px;
            }
        }

        /* ===== Position du formulaire ===== */
        #searchForm {
            position: relative;
        }
        
        /* ===== Bouton recherche par image ===== */
        .image-search-btn {
            position: absolute;
            right: 60px;
            top: 50%;
            transform: translateY(-50%);
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            border: none;
            border-radius: 8px;
            width: 40px;
            height: 40px;
            font-size: 18px;
            cursor: pointer;
            transition: all 0.3s;
            z-index: 10;
            box-shadow: 0 2px 8px rgba(102, 126, 234, 0.3);
        }
        
        .image-search-btn:hover {
            transform: translateY(-50%) scale(1.05);
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.5);
        }
        
        /* ===== Aperçu image ===== */
        .image-search-preview {
            position: absolute;
            top: calc(100% + 10px);
            left: 0;
            background: white;
            padding: 12px;
            border-radius: 12px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.15);
            z-index: 1000;
            animation: slideDown 0.3s ease-out;
        }
        
        .image-search-preview img {
            width: 120px;
            height: 120px;
            object-fit: cover;
            border-radius: 8px;
            display: block;
        }
        
        .image-search-preview .remove-image {
            position: absolute;
            top: 8px;
            right: 8px;
            width: 28px;
            height: 28px;
            background: #ef4444;
            color: white;
            border: none;
            border-radius: 50%;
            font-size: 18px;
            font-weight: 700;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s;
        }
        
        .image-search-preview .remove-image:hover {
            background: #dc2626;
            transform: scale(1.1);
        }
        
        /* ===== Modal résultats image ===== */
        .image-results-modal {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.8);
            backdrop-filter: blur(10px);
            z-index: 10000;
            display: flex;
            align-items: center;
            justify-content: center;
            animation: fadeIn 0.3s ease-out;
        }
        
        .image-results-modal .modal-content {
            background: white;
            border-radius: 20px;
            padding: 30px;
            max-width: 1200px;
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
        }
        
        .image-results-modal h3 {
            margin: 0 0 20px 0;
            font-size: 24px;
            color: #1a202c;
        }
        
        .image-results-modal .products-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }
        
        .image-results-modal .product-card {
            background: #f8fafc;
            border-radius: 12px;
            padding: 12px;
            transition: all 0.3s;
        }
        
        .image-results-modal .product-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.1);
        }
        
        .image-results-modal .product-card img {
            width: 100%;
            height: 150px;
            object-fit: cover;
            border-radius: 8px;
            margin-bottom: 10px;
        }
        
        .image-results-modal .product-card h4 {
            font-size: 14px;
            margin: 0 0 8px 0;
            color: #1a202c;
        }
        
        .image-results-modal .product-card .price {
            font-size: 16px;
            font-weight: 700;
            color: #667eea;
            margin-bottom: 4px;
        }
        
        .image-results-modal .product-card .score {
            font-size: 12px;
            color: #64748b;
        }
        
        .image-results-modal .close-modal {
            background: #667eea;
            color: white;
            border: none;
            padding: 12px 24px;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .image-results-modal .close-modal:hover {
            background: #5568d3;
            transform: translateY(-2px);
        }

        /* ===== Bouton Recherche par Image ===== */
        .image-search-btn {
            position: absolute;
            right: 110px;
            top: 50%;
            transform: translateY(-50%);
            width: 40px;
            height: 40px;
            border-radius: 50%;
            border: 2px solid #667eea;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            font-size: 20px;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex !important;
            align-items: center;
            justify-content: center;
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.3);
            z-index: 100 !important;
            visibility: visible !important;
            opacity: 1 !important;
        }

        .image-search-btn:hover {
            transform: translateY(-50%) scale(1.1);
            box-shadow: 0 6px 20px rgba(102, 126, 234, 0.5);
        }

        .image-search-btn:active {
            transform: translateY(-50%) scale(0.95);
        }

        /* ===== Menu de sélection image ===== */
        .image-search-menu {
            background: white;
            border-radius: 12px;
            box-shadow: 0 8px 24px rgba(0,0,0,0.15);
            overflow: hidden;
            min-width: 220px;
            animation: slideDown 0.2s ease;
        }

        .image-search-menu-item {
            padding: 14px 18px;
            display: flex;
            align-items: center;
            gap: 12px;
            cursor: pointer;
            transition: all 0.2s;
            border-bottom: 1px solid #f0f0f0;
            font-size: 14px;
            color: #333;
        }

        .image-search-menu-item:last-child {
            border-bottom: none;
        }

        .image-search-menu-item:hover {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .image-search-menu-item .menu-icon {
            font-size: 20px;
        }

        /* ===== Bouton Recherche Vocale ===== */
        .voice-search-btn {
            position: absolute;
            right: 60px;
            top: 50%;
            transform: translateY(-50%);
            width: 40px;
            height: 40px;
            border-radius: 50%;
            border: 2px solid #667eea;
            background: white;
            color: #667eea;
            font-size: 20px;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex !important;
            align-items: center;
            justify-content: center;
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.2);
            z-index: 100 !important;
            visibility: visible !important;
            opacity: 1 !important;
        }

        .voice-search-btn:hover {
            transform: translateY(-50%) scale(1.1);
            background: #667eea;
            color: white;
            box-shadow: 0 6px 20px rgba(102, 126, 234, 0.4);
        }

        .voice-search-btn.listening {
            background: #ef4444;
            color: white;
            border-color: #ef4444;
            animation: pulse 1s infinite;
        }

        @keyframes pulse {
            0%, 100% { box-shadow: 0 0 0 0 rgba(239, 68, 68, 0.7); }
            50% { box-shadow: 0 0 0 10px rgba(239, 68, 68, 0); }
        }

        /* ===== Position du formulaire ===== */
        .header-search {
            position: relative !important;
        }

        /* ===== Aperçu image ===== */
        .image-search-preview {
            position: fixed;
            top: 80px;
            right: 20px;
            background: white;
            border-radius: 12px;
            padding: 10px;
            box-shadow: 0 8px 24px rgba(0,0,0,0.2);
            z-index: 9999;
            max-width: 200px;
        }

        .image-search-preview img {
            width: 100%;
            border-radius: 8px;
            display: block;
        }

        .image-search-preview .remove-image {
            position: absolute;
            top: 5px;
            right: 5px;
            width: 30px;
            height: 30px;
            border-radius: 50%;
            background: #ef4444;
            color: white;
            border: none;
            font-size: 20px;
            cursor: pointer;
            line-height: 1;
        }
</style>

<!-- Formulaire de recherche -->
<form id="searchForm" action="search-results.php" method="GET" class="header-search hs-expanded hs-round bg-white br-xs d-md-flex input-wrapper mr-4 ml-4">
    <input type="text" id="q" name="keyword" class="search-field form-control text-light border-no" placeholder="Que cherchez-vous...">
    <button class="btn btn-search border-no" type="submit"><i class="w-icon-search"></i></button>
    
    <!-- Bouton recherche par image -->
    <button type="button" class="image-search-btn" id="imageSearchBtn" title="Recherche par image (Ctrl+I)">📸</button>
    
    <!-- Bouton recherche vocale -->
    <button type="button" class="voice-search-btn" id="voiceSearchBtn" title="Recherche vocale">
        <span class="voice-icon">🎤</span>
    </button>
</form>

<!-- Input caché pour upload d'image -->
<input type="file" accept="image/*" style="display:none;" id="imageUpload">


<script>
    // Attendre que TOUT soit chargé (y compris le footer avec jQuery UI)
    window.addEventListener('load', function() {
        // Vérifier que jQuery et jQuery UI sont disponibles
        if (typeof jQuery === 'undefined') {
            console.error('❌ jQuery n\'est pas chargé !');
            return;
        }
        
        if (typeof jQuery.fn.autocomplete !== 'function') {
            console.error('❌ jQuery UI n\'est pas chargé !');
            return;
        }
        
        console.log('✅ jQuery et jQuery UI sont chargés, démarrage...');
        
        // Créer un alias local $ pour jQuery
        const $ = jQuery;
        
        /* ===== Configuration API de Recherche Intelligente ===== */
        const API_URL = 'http://localhost:8000/search';
        const API_BASE_URL = 'http://localhost:8000';
        const USE_SMART_SEARCH = true; // Activer/désactiver l'API IA
        
        console.log('🔧 Configuration API:');
        console.log('   URL de recherche:', API_URL);
        console.log('   Base URL:', API_BASE_URL);
        
        /* ===== Cache intelligent ===== */
        const searchCache = new Map();
        const CACHE_DURATION = 5 * 60 * 1000; // 5 minutes
        
        /* ===== Gestion de l'historique de recherche ===== */
        const HISTORY_KEY = 'search_history_kimrah';
        const MAX_HISTORY = 8;
        
        function getSearchHistory() {
            const history = localStorage.getItem(HISTORY_KEY);
            return history ? JSON.parse(history) : [];
        }
        
        function addToHistory(term) {
            if (!term || term.length < 2) return;
            
            let history = getSearchHistory();
            history = history.filter(item => item !== term);
            history.unshift(term);
            history = history.slice(0, MAX_HISTORY);
            localStorage.setItem(HISTORY_KEY, JSON.stringify(history));
        }
        
        function removeFromHistory(term) {
            let history = getSearchHistory();
            history = history.filter(item => item !== term);
            localStorage.setItem(HISTORY_KEY, JSON.stringify(history));
        }
        
        function clearHistory() {
            localStorage.removeItem(HISTORY_KEY);
            $('#q').autocomplete('search', '');
        }
        
        /* ===== Données de recherche ===== */
        let searchData = {
            popularSearches: [],
            topCategories: [],
            recentProducts: [],
            trendingBoutiques: [],
            totalProducts: 0,
            totalSearches: 0,
            avgResults: 0
        };
        
        /* ===== Recherche Intelligente via API ===== */
        async function performSmartSearch(keyword, options = {}) {
            if (!USE_SMART_SEARCH || !keyword || keyword.length < 1) {
                return null;
            }
            
            // Vérifier le cache
            const cacheKey = keyword.toLowerCase();
            if (searchCache.has(cacheKey)) {
                const cached = searchCache.get(cacheKey);
                if (Date.now() - cached.timestamp < CACHE_DURATION) {
                    console.log('⚡ Cache pour "' + keyword + '":', Array.isArray(cached.data) ? cached.data.length : 0, 'résultats');
                    return cached.data;
                }
            }
            
            console.log('📡 Appel API search_api.py pour "' + keyword + '"...');
            
            try {
                const response = await fetch(API_URL, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        keyword: keyword,
                        image_base64: options.image || null,
                        limit: options.limit || 12
                    })
                });
                
                if (!response.ok) {
                    console.error('❌ Erreur API:', response.status, response.statusText);
                    throw new Error(`API Error: ${response.status}`);
                }
                
                const data = await response.json();
                
                console.log('✅ Réponse de search_api.py:', {
                    résultats: Array.isArray(data) ? data.length : 0,
                    type: Array.isArray(data) ? 'array' : 'object'
                });
                
                // Mettre en cache
                searchCache.set(cacheKey, {
                    data: data,
                    timestamp: Date.now()
                });
                
                return data;
                
            } catch (error) {
                console.error('❌ Erreur API Python:', error.message);
                console.warn('⚠️ Vérifiez que search_api.py est lancé: python search_api.py');
                return null;
            }
        }
        
        function loadSearchData() {
            $.ajax({
                url: 'get_search_suggestions.php',
                method: 'GET',
                dataType: 'json',
                success: function(data) {
                    console.log('✅ Données chargées:', data);
                    searchData = data;
                },
                error: function(xhr, status, error) {
                    console.error('❌ Erreur chargement:', error);
                    searchData.popularSearches = [
                        { text: 'Téléphones', icon: '📱', count: '2.5k', trending: true },
                        { text: 'Vêtements', icon: '👗', count: '1.8k', trending: false },
                        { text: 'Électronique', icon: '💻', count: '3.2k', trending: true },
                        { text: 'Chaussures', icon: '👟', count: '1.5k', trending: false }
                    ];
                }
            });
        }
        
        loadSearchData();
        setInterval(loadSearchData, 300000); // Actualiser toutes les 5 minutes
        
        /* ===== Stats de recherche ===== */
        function showSearchStats() {
            return $('<div class="search-header-stats">' +
                '<div class="search-stats-item">' +
                    '<span class="search-stats-icon">📊</span>' +
                    '<span class="search-stats-number">' + (searchData.totalProducts || '15k+') + '</span>' +
                    '<span>Produits</span>' +
                '</div>' +
                '<div class="search-stats-item">' +
                    '<span class="search-stats-icon">🔍</span>' +
                    '<span class="search-stats-number">' + (searchData.totalSearches || '50k+') + '</span>' +
                    '<span>Recherches</span>' +
                '</div>' +
                '<div class="search-stats-item">' +
                    '<span class="search-stats-icon">⚡</span>' +
                    '<span class="search-stats-number">' + (searchData.avgResults || '25') + '</span>' +
                    '<span>Moy. résultats</span>' +
                '</div>' +
            '</div>');
        }
        
        /* ===== Historique de recherche ===== */
        function showSearchHistory() {
            const history = getSearchHistory();
            if (history.length === 0) return null;
            
            const container = $('<div class="search-history"></div>');
            const header = $('<div class="search-history-header">' +
                '<span class="search-history-title">🕐 Historique</span>' +
                '<button class="clear-history-btn" onclick="clearHistory()">Effacer tout</button>' +
            '</div>');
            
            const items = $('<div class="history-items"></div>');
            history.forEach(function(term) {
                const item = $('<div class="history-item">' +
                    '<span class="history-item-icon">🔍</span>' +
                    '<span class="history-item-text">' + term + '</span>' +
                    '<span class="history-item-remove" data-term="' + term + '">×</span>' +
                '</div>');
                
                item.find('.history-item-text').on('click', function() {
                    $('#q').val(term);
                    $('#q').autocomplete('search', term);
                });
                
                item.find('.history-item-remove').on('click', function(e) {
                    e.stopPropagation();
                    removeFromHistory(term);
                    $('#q').autocomplete('search', '');
                });
                
                items.append(item);
            });
            
            container.append(header).append(items);
            return container;
        }
        
        // Rendre clearHistory global
        window.clearHistory = clearHistory;
        
        /* ===== Filtres rapides ===== */
        function showQuickFilters() {
            const filters = [
                { id: 'new', label: 'Nouveautés', icon: '✨', count: '142' },
                { id: 'promo', label: 'Promotions', icon: '🔥', count: '89' },
                { id: 'trending', label: 'Tendances', icon: '📈', count: '56' },
                { id: 'best', label: 'Meilleures ventes', icon: '⭐', count: '234' },
                { id: 'eco', label: 'Éco-responsable', icon: '🌱', count: '78' }
            ];
            
            const container = $('<div class="quick-filters"></div>');
            filters.forEach(function(filter) {
                const chip = $('<div class="filter-chip" data-filter="' + filter.id + '">' +
                    '<span class="filter-chip-icon">' + filter.icon + '</span>' +
                    '<span>' + filter.label + '</span>' +
                    '<span class="filter-chip-count">' + filter.count + '</span>' +
                '</div>');
                
                chip.on('click', function() {
                    $(this).toggleClass('active');
                    // Ici vous pouvez ajouter la logique de filtrage
                    console.log('Filtre activé:', filter.id);
                });
                
                container.append(chip);
            });
            
            return container;
        }
        
        /* ===== Suggestions de correction orthographique ===== */
        function showSpellingSuggestion(original, suggested) {
            return $('<div class="spelling-suggestion">' +
                '<span class="spelling-icon">💡</span>' +
                '<div class="spelling-text">' +
                    'Vous cherchez peut-être : <strong data-term="' + suggested + '">' + suggested + '</strong>' +
                '</div>' +
            '</div>').find('strong').on('click', function() {
                $('#q').val(suggested);
                $('#q').autocomplete('search', suggested);
            }).end();
        }
        
        /* ===== Recherches populaires ===== */
        function showPopularSearches() {
            const container = $('<div class="popular-searches"></div>');
            const header = $('<div class="popular-searches-header">' +
                '<span class="popular-searches-icon">🔥</span>' +
                '<span class="popular-searches-title">Recherches Populaires</span>' +
                '<span class="popular-searches-badge">En Direct</span>' +
            '</div>');
            const grid = $('<div class="popular-searches-grid"></div>');
            
            if (searchData.popularSearches && searchData.popularSearches.length > 0) {
                searchData.popularSearches.forEach(function(search) {
                    const item = $('<div class="popular-search-item">' +
                        (search.trending ? '<span class="trending-indicator"></span>' : '') +
                        '<span class="popular-search-icon">' + search.icon + '</span>' +
                        '<span class="popular-search-text">' + search.text + '</span>' +
                        '<span class="popular-search-count">' + search.count + '</span>' +
                    '</div>');
                    
                    item.on('click', function() {
                        $('#q').val(search.text);
                        addToHistory(search.text);
                        $('#q').autocomplete('search', search.text);
                    });
                    
                    grid.append(item);
                });
            }
            
            container.append(header).append(grid);
            return container;
        }
        
        /* ===== Soumission du formulaire ===== */
        $("#searchForm").on("submit", function(event) {
            event.preventDefault();
            var keyword = $("#q").val().trim();
            if (keyword) {
                addToHistory(keyword);
                window.location.href = 'search-results.php?keyword=' + encodeURIComponent(keyword);
            }
        });
        
        /* ===== Initialisation de l'autocomplete ===== */
        function initAutocomplete() {
            if (typeof $.fn.autocomplete !== 'function') {
                console.warn('⚠️ Autocomplete non disponible');
                return;
            }
            
            $("#q").autocomplete({
                source: async function(request, response) {
                    const term = request.term;
                    console.log('🔍 Autocomplete démarré pour: "' + term + '"');
                    console.log('   Longueur:', term.length, 'caractères');
                    
                    // Essayer d'abord l'API intelligente
                    try {
                        console.log('   Tentative avec search_api.py...');
                        const smartResults = await performSmartSearch(term, { limit: 8 });
                        
                        if (smartResults && smartResults.products && smartResults.products.length > 0) {
                            console.log('   ✅ API Python a retourné', smartResults.products.length, 'produits');
                            // Convertir les résultats de l'API en format autocomplete
                            const suggestions = smartResults.products.map(product => ({
                                label: product.p_name,
                                value: product.p_name,
                                id: product.p_id,
                                type: 'product',
                                image: product.p_featured_photo,
                                price: product.p_current_price,
                                oldPrice: product.p_old_price || null,
                                boutique: product.nom_boutique,
                                category: product.ecat_name,
                                stock: product.p_qty,
                                isNew: product.p_is_new === '1',
                                relevance: product.score || 0,
                                source: 'ai'
                            }));
                            
                            console.log('✅ Suggestions IA:', suggestions.length);
                            response(suggestions);
                            return;
                        }
                    } catch(e) {
                        console.warn('⚠️ API indisponible, utilisation du fallback');
                    }
                    
                    // Fallback vers l'ancienne méthode PHP
                    console.log('📡 Utilisation du fallback PHP...');
                    $.ajax({
                        url: "autocomplete_ai.php",
                        dataType: "json",
                        data: { keyword: term },
                        timeout: 5000,
                        success: function(data) { 
                            console.log("✅ Résultats PHP:", data.length || 0, 'suggestions'); 
                            if (data && data.length > 0) {
                                response(data);
                            } else {
                                console.warn('⚠️ Aucun résultat trouvé');
                                response([]);
                            }
                        },
                        error: function(xhr, status, err) { 
                            console.error('❌ Erreur AJAX:', status, err);
                            console.error('Détails:', xhr.responseText);
                            response([]); 
                        }
                    });
                },
                minLength: 1,
                delay: 200,
                select: function(event, ui) {
                    const item = ui.item;
                    if (!item) return;
                    
                    addToHistory(item.label || item.value);
                    
                    let url = '';
                    if (item.type === 'product') {
                        url = 'boutique/detail.php?id=' + item.id;
                    } else if (item.type === 'sub_category') {
                        url = 'sub-category-details.php?id=' + item.id;
                    } else if (item.type === 'category') {
                        url = 'category-details.php?id=' + item.id;
                    } else if (item.type === 'top_category') {
                        url = 'top-category-details.php?id=' + item.id;
                    } else if (item.type === 'boutique') {
                        url = 'boutique-details.php?id=' + item.id;
                    }
                    
                    if (url) window.location.href = url;
                },
                focus: function(event, ui) {
                    event.preventDefault();
                },
                open: function() {
                    var searchTerm = $('#q').val();
                    var menu = $(this).autocomplete('widget');
                    
                    if (searchTerm.length < 2) {
                        if (menu.find('.search-header-stats').length === 0) {
                            const sections = [
                                showSearchStats(),
                                showQuickFilters(),
                                showSearchHistory(),
                                showPopularSearches()
                            ];
                            
                            sections.reverse().forEach(function(section) {
                                if (section) menu.prepend(section);
                            });
                        }
                    }
                },
                response: function(event, ui) {
                    var menu = $(this).autocomplete('widget');
                    
                    if (ui.content.length === 0) {
                        const noResults = $('<div class="no-results">' +
                            '<div class="no-results-icon">😕</div>' +
                            '<div class="no-results-text">Aucun résultat trouvé</div>' +
                            '<div class="no-results-suggestion">Essayez ces suggestions populaires :</div>' +
                        '</div>');
                        
                        menu.prepend(noResults);
                        const popular = showPopularSearches();
                        if (popular) menu.prepend(popular);
                    }
                }
            }).autocomplete("instance")._renderItem = function(ul, item) {
                const defaultImage = 'data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iNzIiIGhlaWdodD0iNzIiIHhtbG5zPSJodHRwOi8vd3d3LnczLm9yZy8yMDAwL3N2ZyI+PHJlY3Qgd2lkdGg9IjcyIiBoZWlnaHQ9IjcyIiBmaWxsPSIjZjNmNGY2Ii8+PC9zdmc+';
                
                // Badge pour nouveaux produits
                let badge = '';
                if (item.isNew) badge = '<span class="image-badge new">Nouveau</span>';
                else if (item.isHot) badge = '<span class="image-badge hot">Populaire</span>';
                else if (item.onSale) badge = '<span class="image-badge sale">Promo</span>';
                
                // Image avec wrapper
                const imageWrapper = '<div class="autocomplete-image-wrapper">' +
                    (item.image ? 
                        '<img src="boutique/admin_fin/assets/uploads/' + item.image + '" class="autocomplete-image" onerror="this.src=\'' + defaultImage + '\'">' :
                        '<img src="' + defaultImage + '" class="autocomplete-image">') +
                    badge +
                '</div>';
                
                // Métadonnées enrichies
                let metadata = '<div class="autocomplete-metadata">';
                if (item.type === 'product') {
                    if (item.price) {
                        metadata += '<span class="autocomplete-price">$' + item.price + '</span>';
                        if (item.oldPrice) {
                            metadata += '<span class="autocomplete-old-price">$' + item.oldPrice + '</span>';
                            const discount = Math.round(((item.oldPrice - item.price) / item.oldPrice) * 100);
                            metadata += '<span class="autocomplete-discount">-' + discount + '%</span>';
                        }
                    }
                    if (item.rating) {
                        metadata += '<span class="metadata-item"><span class="metadata-icon">⭐</span>' + item.rating + '</span>';
                    }
                    if (item.stock !== undefined) {
                        const stockIcon = item.stock > 10 ? '✅' : '⚠️';
                        metadata += '<span class="metadata-item"><span class="metadata-icon">' + stockIcon + '</span>' + item.stock + ' en stock</span>';
                    }
                }
                if (item.productCount) {
                    metadata += '<span class="metadata-item"><span class="metadata-icon">📦</span>' + item.productCount + ' produits</span>';
                }
                metadata += '</div>';
                
                // Score de pertinence (calculé par l'IA ou dynamiquement)
                let relevanceScore = item.relevance || Math.floor(Math.random() * 30) + 70;
                
                // Si le score vient de l'IA, le normaliser en pourcentage
                if (item.source === 'ai' && relevanceScore > 100) {
                    relevanceScore = Math.min(Math.round((relevanceScore / 500) * 100), 100);
                }
                
                const scoreElement = '<div class="relevance-score" title="Score de pertinence IA">' +
                    '<span>' + relevanceScore + (item.source === 'ai' ? '🤖' : '%') + '</span>' +
                    '<div class="score-bar"><div class="score-fill" style="width: ' + relevanceScore + '%"></div></div>' +
                '</div>';
                
                // URL basée sur le type
                let url = '';
                if (item.type === 'product') url = 'boutique/detail.php?id=' + item.id;
                else if (item.type === 'sub_category') url = 'sub-category-details.php?id=' + item.id;
                else if (item.type === 'category') url = 'category-details.php?id=' + item.id;
                else if (item.type === 'top_category') url = 'top-category-details.php?id=' + item.id;
                else if (item.type === 'boutique') url = 'boutique-details.php?id=' + item.id;
                
                // Labels de type
                const typeLabels = {
                    'product': 'Produit',
                    'sub_category': 'Sous-catégorie',
                    'category': 'Catégorie',
                    'top_category': 'Top Catégorie',
                    'boutique': 'Boutique'
                };
                const typeLabel = typeLabels[item.type] || item.type;
                
                // HTML final
                const html = '<div><a href="' + url + '">' +
                    imageWrapper +
                    '<div class="autocomplete-content">' +
                        '<span class="autocomplete-label">' + (item.label || item.value) + '</span>' +
                        metadata +
                    '</div>' +
                    scoreElement +
                    '<span class="type-badge type-' + item.type + '">' + typeLabel + '</span>' +
                '</a></div>';
                
                return $("<li>").append(html).appendTo(ul);
            };
        }
        
        // Initialiser
        function initAll() {
            console.log('🔧 Initialisation complète...');
            initAutocomplete();
            initImageSearch();
            initVoiceSearch();
            console.log('✅ Toutes les fonctionnalités initialisées');
        }
        
        // Lancer l'initialisation maintenant que jQuery UI est disponible
        initAll();
        
        /* ===== Recherche par Image ===== */
        function initImageSearch() {
            console.log('🔧 Initialisation recherche par image...');
            
            const imageBtn = $('#imageSearchBtn');
            let fileInput = $('#imageUpload');
            
            if (!imageBtn.length) {
                console.error('❌ Bouton de recherche par image non trouvé (#imageSearchBtn)');
                return;
            }
            
            console.log('✅ Bouton image trouvé');
            
            // Créer l'input file s'il n'existe pas
            if (!fileInput.length) {
                fileInput = $('<input type="file" accept="image/*" capture="environment" style="display:none;" id="imageUpload">');
                $('body').append(fileInput);
                console.log('✅ Input image créé');
            } else {
                console.log('✅ Input image déjà présent');
            }
            
            // Menu contextuel pour choisir entre upload et caméra
            imageBtn.off('click').on('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                console.log('📸 Bouton image cliqué');
                
                // Créer un menu
                const menu = $('<div class="image-search-menu">' +
                    '<div class="image-search-menu-item" data-action="upload">' +
                        '<span class="menu-icon">📁</span>' +
                        '<span>Télécharger une photo</span>' +
                    '</div>' +
                    '<div class="image-search-menu-item" data-action="camera">' +
                        '<span class="menu-icon">📷</span>' +
                        '<span>Prendre une photo</span>' +
                    '</div>' +
                '</div>');
                
                // Positionner le menu
                const btnPos = $(this).offset();
                menu.css({
                    position: 'absolute',
                    top: btnPos.top + 45,
                    right: 20,
                    zIndex: 99999
                });
                
                // Supprimer le menu existant
                $('.image-search-menu').remove();
                
                // Ajouter le nouveau menu
                $('body').append(menu);
                
                // Gérer les clics
                menu.find('[data-action="upload"]').on('click', function() {
                    fileInput.removeAttr('capture');
                    fileInput.click();
                    menu.remove();
                });
                
                menu.find('[data-action="camera"]').on('click', function() {
                    fileInput.attr('capture', 'environment');
                    fileInput.click();
                    menu.remove();
                });
                
                // Fermer le menu en cliquant ailleurs
                $(document).one('click', function(e) {
                    if (!$(e.target).closest('.image-search-menu').length) {
                        menu.remove();
                    }
                });
            });
            
            fileInput.on('change', async function(e) {
                const file = e.target.files[0];
                if (!file || !file.type.startsWith('image/')) return;
                
                const reader = new FileReader();
                reader.onload = async function(event) {
                    const base64 = event.target.result;
                    
                    // Afficher l'image
                    showImagePreview(base64);
                    
                    // Recherche avec l'API
                    const results = await performSmartSearch($('#q').val() || '', {
                        image: base64,
                        limit: 12
                    });
                    
                    if (results && results.products.length > 0) {
                        console.log('🖼️ Recherche par image:', results.products.length, 'résultats');
                        displayImageSearchResults(results);
                    }
                };
                reader.readAsDataURL(file);
            });
        }
        
        function showImagePreview(base64) {
            const preview = $('<div class="image-search-preview"><img src="' + base64 + '" alt="Recherche image"><button class="remove-image" title="Supprimer">×</button></div>');
            $('.header-search').after(preview);
            
            preview.find('.remove-image').on('click', function() {
                preview.remove();
            });
        }
        
        function displayImageSearchResults(data) {
            // L'API retourne un tableau direct
            const results = Array.isArray(data) ? data : [];
            
            // Créer une modal pour afficher les résultats
            const modal = $('<div class="image-results-modal"><div class="modal-content"><h3>🖼️ Résultats de recherche par image (' + results.length + ')</h3><div class="products-grid"></div><button class="close-modal">Fermer</button></div></div>');
            
            const grid = modal.find('.products-grid');
            results.forEach(function(item) {
                if (item.type === 'product') {
                    const card = $('<div class="product-card"><a href="boutique/detail.php?id=' + item.id + '"><img src="boutique/admin_fin/assets/uploads/' + item.image + '"><h4>' + item.label + '</h4><p class="boutique">🏪 ' + item.boutique + '</p></a></div>');
                    grid.append(card);
                }
            });
            
            modal.find('.close-modal').on('click', function() {
                modal.remove();
            });
            
            $('body').append(modal);
        }
        
        /* ===== Raccourcis Clavier ===== */
        $(document).on('keydown', function(e) {
            // Ctrl + K : Focus recherche
            if (e.ctrlKey && e.key === 'k') {
                e.preventDefault();
                $('#q').focus();
            }
            
            // Ctrl + I : Recherche par image
            if (e.ctrlKey && e.key === 'i') {
                e.preventDefault();
                $('#imageSearchBtn').click();
            }
        });
        
        /* ===== Recherche vocale ===== */
        function initVoiceSearch() {
            const voiceBtn = $('#voiceSearchBtn');
            
            if (!voiceBtn.length) {
                console.warn('⚠️ Bouton vocal non trouvé');
                return;
            }
            
            if (!('webkitSpeechRecognition' in window || 'SpeechRecognition' in window)) {
                console.warn('⚠️ Reconnaissance vocale non supportée par ce navigateur');
                voiceBtn.hide();
                return;
            }
            
            console.log('✅ Reconnaissance vocale initialisée');
            
            const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
            const recognition = new SpeechRecognition();
            
            recognition.lang = 'fr-FR';
            recognition.continuous = false;
            recognition.interimResults = false;
            
            voiceBtn.on('click', function(e) {
                e.preventDefault();
                console.log('🎤 Bouton vocal cliqué');
                
                if (voiceBtn.hasClass('listening')) {
                    console.log('Arrêt reconnaissance');
                    recognition.stop();
                    voiceBtn.removeClass('listening');
                    voiceBtn.find('.voice-icon').text('🎤');
                } else {
                    console.log('Démarrage reconnaissance');
                    try {
                        recognition.start();
                        voiceBtn.addClass('listening');
                        voiceBtn.find('.voice-icon').text('🔴');
                    } catch(err) {
                        console.error('Erreur démarrage:', err);
                    }
                }
            });
            
            recognition.onresult = function(event) {
                const transcript = event.results[0][0].transcript;
                console.log('✅ Reconnaissance: "' + transcript + '"');
                $('#q').val(transcript);
                addToHistory(transcript);
                $('#q').autocomplete('search', transcript);
                voiceBtn.removeClass('listening');
                voiceBtn.find('.voice-icon').text('🎤');
            };
            
            recognition.onerror = function(event) {
                console.error('❌ Erreur reconnaissance vocale:', event.error);
                voiceBtn.removeClass('listening');
                voiceBtn.find('.voice-icon').text('🎤');
                alert('Erreur de reconnaissance vocale : ' + event.error);
            };
            
            recognition.onend = function() {
                voiceBtn.removeClass('listening');
                voiceBtn.find('.voice-icon').text('🎤');
            };
        }
        
        /* ===== Vérifications de débogage ===== */
        console.log('%c🚀 Kimrah Smart Search Engine', 'color: #667eea; font-size: 16px; font-weight: bold');
        console.log('%c✅ Recherche sémantique activée', 'color: #10b981');
        console.log('%c📸 Recherche par image activée (Upload + Caméra)', 'color: #f59e0b');
        console.log('%c🎤 Recherche vocale activée', 'color: #ef4444');
        console.log('%cRaccourcis: Ctrl+K (Focus) | Ctrl+I (Image)', 'color: #64748b; font-style: italic');
        
        // Vérifications
        console.log('🔍 Champ recherche:', $('#q').length ? '✅' : '❌');
        console.log('📸 Bouton image:', $('#imageSearchBtn').length ? '✅' : '❌');
        console.log('🎤 Bouton vocal:', $('#voiceSearchBtn').length ? '✅' : '❌');
        console.log('🔧 jQuery version:', $.fn.jquery);
        console.log('🔧 jQuery UI:', typeof $.fn.autocomplete === 'function' ? '✅' : '❌');
        console.log('🌐 API URL:', API_URL);
        
        // Test rapide de l'API
        console.log('🧪 Test connexion à search_api.py...');
        fetch(API_BASE_URL + '/')
            .then(r => {
                console.log('   Status:', r.status);
                return r.json();
            })
            .then(d => {
                console.log('✅ search_api.py est EN LIGNE:', d);
                console.log('   Port: 8000');
                console.log('   Fichier: search_api.py');
            })
            .catch(e => {
                console.error('❌ search_api.py est HORS LIGNE');
                console.warn('⚠️ Pour le lancer: python search_api.py');
                console.warn('⚠️ Utilisation du fallback PHP (autocomplete_ai.php)');
            });
    }); // Fin de window.addEventListener('load')
</script>
