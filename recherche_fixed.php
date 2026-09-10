<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>   

    
    <style>
        /* ===== Autocomplete Container Ultra Premium ===== */
        .ui-autocomplete {
            max-height: 500px;
            max-width: 680px;
            overflow-y: auto;
            overflow-x: hidden;
            box-shadow: 0 25px 70px rgba(0, 0, 0, 0.18), 
                        0 10px 30px rgba(0, 0, 0, 0.12),
                        0 2px 8px rgba(0, 0, 0, 0.06),
                        inset 0 1px 0 rgba(255, 255, 255, 1);
            border-radius: 18px;
            border: 1px solid rgba(0, 0, 0, 0.08);
            background: linear-gradient(to bottom, #ffffff 0%, #fafbfc 50%, #f8f9fa 100%);
            padding: 16px;
            z-index: 99999 !important;
            margin-top: 12px;
            animation: slideDown 0.35s cubic-bezier(0.34, 1.56, 0.64, 1);
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            backdrop-filter: blur(20px) saturate(180%);
            position: relative;
        }

        .ui-autocomplete::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 2px;
            background: linear-gradient(to right, 
                transparent 0%, 
                rgba(0, 0, 0, 0.1) 20%, 
                rgba(0, 0, 0, 0.1) 80%, 
                transparent 100%);
            border-radius: 18px 18px 0 0;
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-20px) scale(0.95);
            }
            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        /* ===== Menu Items Structure ===== */
        .ui-autocomplete { list-style: none; margin: 0; padding: 14px; }
        .ui-autocomplete .ui-menu-item { 
            list-style: none; 
            margin: 0 0 6px 0;
            padding: 0;
            position: relative;
            background: rgba(255, 255, 255, 0.6);
            border-radius: 14px;
            transition: all 0.3s ease;
        }

        .ui-autocomplete .ui-menu-item:hover {
            background: rgba(255, 255, 255, 0.9);
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
        }

        /* ===== Séparateur Luxueux entre items ===== */
        .ui-autocomplete .ui-menu-item::after {
            content: '';
            position: absolute;
            bottom: -3px;
            left: 80px;
            right: 16px;
            height: 1px;
            background: linear-gradient(to right, 
                transparent 0%, 
                rgba(0, 0, 0, 0.08) 30%, 
                rgba(0, 0, 0, 0.08) 70%, 
                transparent 100%);
            opacity: 0.6;
        }

        .ui-autocomplete .ui-menu-item:last-child::after,
        .ui-autocomplete .ui-menu-item:hover::after {
            opacity: 0;
        }

        /* ===== Item Links Haute Gamme ===== */
        .ui-autocomplete .ui-menu-item a {
            display: flex;
            align-items: center;
            gap: 16px;
            padding: 16px 14px;
            color: #1a1a1a;
            text-decoration: none;
            border-radius: 14px;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            overflow: hidden;
            background: transparent;
        }

        .ui-autocomplete .ui-menu-item a::before {
            content: '';
            position: absolute;
            left: 0;
            top: 50%;
            bottom: 0;
            width: 4px;
            height: 0;
            background: linear-gradient(to bottom, #2d3748, #1a202c);
            opacity: 0;
            transition: all 0.35s cubic-bezier(0.34, 1.56, 0.64, 1);
            border-radius: 14px 0 0 14px;
            transform: translateY(-50%);
        }

        .ui-autocomplete .ui-menu-item a:hover,
        .ui-autocomplete .ui-menu-item a.ui-state-focus,
        .ui-autocomplete .ui-menu-item a.ui-state-active {
            background: linear-gradient(135deg, #fafbfc 0%, #f8f9fa 50%, #f1f3f5 100%);
            transform: translateX(4px) scale(1.01);
            padding-left: 18px;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.1), 
                        0 4px 12px rgba(0, 0, 0, 0.06),
                        inset 0 1px 0 rgba(255, 255, 255, 0.8);
        }

        .ui-autocomplete .ui-menu-item a:hover::before,
        .ui-autocomplete .ui-menu-item a.ui-state-focus::before {
            opacity: 1;
            height: 60%;
        }

        /* ===== Images Premium avec Effet Glassmorphism ===== */
        .autocomplete-image {
            width: 68px;
            height: 68px;
            object-fit: cover;
            border-radius: 14px;
            border: 3px solid rgba(255, 255, 255, 1);
            transition: all 0.4s cubic-bezier(0.34, 1.56, 0.64, 1);
            flex-shrink: 0;
            box-shadow: 0 6px 16px rgba(0, 0, 0, 0.12),
                        0 3px 8px rgba(0, 0, 0, 0.08),
                        inset 0 1px 2px rgba(255, 255, 255, 0.5);
            position: relative;
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
        }

        .autocomplete-image::after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            border-radius: 11px;
            background: linear-gradient(135deg, 
                rgba(255, 255, 255, 0.4) 0%, 
                transparent 60%);
            pointer-events: none;
        }

        .ui-menu-item a:hover .autocomplete-image,
        .ui-menu-item a.ui-state-focus .autocomplete-image {
            transform: scale(1.12) translateY(-2px);
            box-shadow: 0 16px 40px rgba(0, 0, 0, 0.2),
                        0 8px 20px rgba(0, 0, 0, 0.15),
                        inset 0 2px 4px rgba(255, 255, 255, 0.6);
            border-color: rgba(255, 255, 255, 0.95);
            filter: brightness(1.05) contrast(1.05);
        }

        /* ===== Texte et Labels Premium ===== */
        .autocomplete-content {
            display: flex;
            flex-direction: column;
            gap: 6px;
            flex: 1;
            min-width: 0;
        }

        .autocomplete-label {
            font-size: 16px;
            font-weight: 600;
            line-height: 1.3;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            color: #1a1a1a;
            letter-spacing: -0.02em;
            transition: all 0.3s ease;
            text-shadow: 0 1px 2px rgba(255, 255, 255, 0.8);
        }

        .ui-menu-item a:hover .autocomplete-label,
        .ui-menu-item a.ui-state-focus .autocomplete-label {
            color: #000000;
            font-weight: 700;
            transform: translateX(3px);
            letter-spacing: -0.03em;
        }

        .autocomplete-type {
            font-size: 11px;
            color: #8b92a7;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
            opacity: 0.85;
            transition: all 0.3s ease;
        }

        .ui-menu-item a:hover .autocomplete-type,
        .ui-menu-item a.ui-state-focus .autocomplete-type {
            opacity: 1;
            color: #6b7280;
            transform: translateX(3px);
        }

        /* ===== Badge Type Ultra Luxe ===== */
        .type-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 7px 14px;
            border-radius: 10px;
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.7px;
            margin-left: auto;
            border: 2px solid;
            transition: all 0.35s cubic-bezier(0.34, 1.56, 0.64, 1);
            box-shadow: 0 3px 8px rgba(0, 0, 0, 0.1),
                        inset 0 1px 2px rgba(255, 255, 255, 0.3);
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
            background: linear-gradient(90deg, 
                transparent, 
                rgba(255,255,255,0.5), 
                transparent);
            transition: left 0.6s;
        }

        .ui-menu-item a:hover .type-badge::before {
            left: 100%;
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

        .ui-menu-item a:hover .type-badge,
        .ui-menu-item a.ui-state-focus .type-badge {
            transform: scale(1.15) translateY(-3px);
            box-shadow: 0 6px 16px rgba(0, 0, 0, 0.18),
                        inset 0 2px 4px rgba(255, 255, 255, 0.4);
        }

        /* ===== Custom Scrollbar Luxury ===== */
        .ui-autocomplete::-webkit-scrollbar { 
            width: 10px; 
        }
        .ui-autocomplete::-webkit-scrollbar-track { 
            background: linear-gradient(to bottom, #f8f9fa 0%, #e9ecef 100%);
            border-radius: 16px;
            border: 1px solid rgba(0, 0, 0, 0.05);
        }
        .ui-autocomplete::-webkit-scrollbar-thumb { 
            background: linear-gradient(135deg, #4a5568 0%, #2d3748 100%);
            border-radius: 16px;
            border: 2px solid #f8f9fa;
            transition: all 0.3s;
        }
        .ui-autocomplete::-webkit-scrollbar-thumb:hover { 
            background: linear-gradient(135deg, #2d3748 0%, #1a202c 100%);
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.3);
        }

        /* ===== Icon Chevron Élégant ===== */
        .autocomplete-icon {
            margin-left: 10px;
            opacity: 0;
            transform: translateX(-20px) scale(0.7);
            transition: all 0.35s cubic-bezier(0.34, 1.56, 0.64, 1);
            font-size: 24px;
            color: #2d3748;
            font-weight: bold;
            text-shadow: 0 1px 2px rgba(0, 0, 0, 0.1);
        }

        .ui-menu-item a:hover .autocomplete-icon,
        .ui-menu-item a.ui-state-focus .autocomplete-icon {
            opacity: 1;
            transform: translateX(0) scale(1);
            animation: bounceRight 0.6s ease;
        }

        @keyframes bounceRight {
            0%, 100% { transform: translateX(0) scale(1); }
            50% { transform: translateX(5px) scale(1.1); }
        }

        /* ===== Section Headers Premium ===== */
        .autocomplete-header {
            padding: 10px 14px;
            font-size: 11px;
            font-weight: 800;
            color: #2d3748;
            text-transform: uppercase;
            letter-spacing: 1.2px;
            border-bottom: 2px solid;
            border-image: linear-gradient(to right, #4a5568, #2d3748) 1;
            margin: 8px 0 12px 0;
            background: linear-gradient(135deg, rgba(45, 55, 72, 0.04), rgba(26, 32, 44, 0.04));
            border-radius: 8px 8px 0 0;
        }

        /* ===== Loading State Premium ===== */
        .ui-autocomplete-loading {
            position: relative;
        }

        .ui-autocomplete-loading::after {
            content: '';
            position: absolute;
            right: 16px;
            top: 50%;
            width: 20px;
            height: 20px;
            margin-top: -10px;
            border: 3px solid rgba(45, 55, 72, 0.2);
            border-top-color: #2d3748;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            100% { transform: rotate(360deg); }
        }

        /* ===== Responsive Premium ===== */
        @media (max-width: 768px) {
            .ui-autocomplete {
                max-width: calc(100vw - 24px);
                max-height: 360px;
                border-radius: 14px;
            }
            
            .autocomplete-image {
                width: 56px;
                height: 56px;
            }
            
            .ui-autocomplete .ui-menu-item a {
                padding: 12px 10px;
                gap: 12px;
            }
        }

        /* ===== Search Form Position ===== */
        #searchForm { 
            position: relative; 
        }

        /* ===== Empty State Premium ===== */
        .autocomplete-empty {
            padding: 32px 24px;
            text-align: center;
            color: #8b92a7;
            font-size: 14px;
            background: linear-gradient(135deg, rgba(45, 55, 72, 0.03), rgba(26, 32, 44, 0.03));
            border-radius: 12px;
            margin: 8px;
        }

        .autocomplete-empty-icon {
            font-size: 56px;
            opacity: 0.2;
            margin-bottom: 12px;
            background: linear-gradient(135deg, #4a5568, #2d3748);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        /* ===== Recherches Populaires Ultra Premium ===== */
        .popular-searches {
            padding: 16px;
            margin-bottom: 12px;
            background: linear-gradient(135deg, #fafbfc 0%, #f8f9fa 100%);
            border-radius: 14px;
            border: 1px solid rgba(0, 0, 0, 0.06);
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04),
                        inset 0 1px 0 rgba(255, 255, 255, 0.8);
        }

        .popular-searches-header {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 14px;
            padding-bottom: 12px;
            border-bottom: 2px solid rgba(0, 0, 0, 0.08);
        }

        .popular-searches-icon {
            font-size: 20px;
            color: #2d3748;
            animation: pulse 2s ease-in-out infinite;
        }

        @keyframes pulse {
            0%, 100% { transform: scale(1); opacity: 1; }
            50% { transform: scale(1.1); opacity: 0.8; }
        }

        .popular-searches-title {
            font-size: 13px;
            font-weight: 800;
            color: #2d3748;
            text-transform: uppercase;
            letter-spacing: 1.2px;
            text-shadow: 0 1px 2px rgba(255, 255, 255, 0.8);
        }

        .popular-searches-badge {
            margin-left: auto;
            padding: 4px 10px;
            background: linear-gradient(135deg, #fbbf24 0%, #f59e0b 100%);
            color: #78350f;
            font-size: 9px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border-radius: 8px;
            border: 2px solid #fcd34d;
            box-shadow: 0 2px 6px rgba(251, 191, 36, 0.3),
                        inset 0 1px 2px rgba(255, 255, 255, 0.4);
            animation: shimmer 3s linear infinite;
        }

        @keyframes shimmer {
            0% { box-shadow: 0 2px 6px rgba(251, 191, 36, 0.3), inset 0 1px 2px rgba(255, 255, 255, 0.4); }
            50% { box-shadow: 0 4px 12px rgba(251, 191, 36, 0.5), inset 0 1px 2px rgba(255, 255, 255, 0.6); }
            100% { box-shadow: 0 2px 6px rgba(251, 191, 36, 0.3), inset 0 1px 2px rgba(255, 255, 255, 0.4); }
        }

        .popular-searches-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(160px, 1fr));
            gap: 10px;
        }

        .popular-search-item {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 12px 14px;
            background: linear-gradient(135deg, #ffffff 0%, #fafbfc 100%);
            border: 2px solid rgba(0, 0, 0, 0.06);
            border-radius: 12px;
            cursor: pointer;
            transition: all 0.35s cubic-bezier(0.34, 1.56, 0.64, 1);
            position: relative;
            overflow: hidden;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.06);
        }

        .popular-search-item::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, 
                transparent, 
                rgba(255, 255, 255, 0.6), 
                transparent);
            transition: left 0.6s;
        }

        .popular-search-item:hover {
            transform: translateY(-3px) scale(1.03);
            border-color: rgba(0, 0, 0, 0.15);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.12),
                        0 4px 10px rgba(0, 0, 0, 0.08),
                        inset 0 1px 2px rgba(255, 255, 255, 0.8);
            background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%);
        }

        .popular-search-item:hover::before {
            left: 100%;
        }

        .popular-search-icon {
            font-size: 18px;
            color: #2d3748;
            transition: all 0.3s ease;
        }

        .popular-search-item:hover .popular-search-icon {
            transform: scale(1.2) rotate(10deg);
            color: #1a202c;
        }

        .popular-search-text {
            font-size: 13px;
            font-weight: 600;
            color: #1a1a1a;
            letter-spacing: -0.01em;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            transition: all 0.3s ease;
        }

        .popular-search-item:hover .popular-search-text {
            color: #000000;
            font-weight: 700;
        }

        .popular-search-count {
            margin-left: auto;
            font-size: 10px;
            font-weight: 700;
            color: #8b92a7;
            padding: 3px 8px;
            background: rgba(45, 55, 72, 0.08);
            border-radius: 6px;
            transition: all 0.3s ease;
        }

        .popular-search-item:hover .popular-search-count {
            background: rgba(45, 55, 72, 0.15);
            color: #2d3748;
            transform: scale(1.1);
        }

        /* Trending indicator */
        .trending-indicator {
            position: absolute;
            top: -6px;
            right: -6px;
            width: 20px;
            height: 20px;
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
            border-radius: 50%;
            border: 2px solid #ffffff;
            box-shadow: 0 2px 8px rgba(239, 68, 68, 0.4);
            animation: trendingPulse 2s ease-in-out infinite;
        }

        @keyframes trendingPulse {
            0%, 100% { transform: scale(1); box-shadow: 0 2px 8px rgba(239, 68, 68, 0.4); }
            50% { transform: scale(1.2); box-shadow: 0 4px 16px rgba(239, 68, 68, 0.6); }
        }

        .trending-indicator::after {
            content: '↑';
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            color: white;
            font-size: 10px;
            font-weight: bold;
        }

        /* Animation d'entrée pour les items */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .popular-search-item {
            animation: fadeInUp 0.5s ease-out backwards;
        }

        .popular-search-item:nth-child(1) { animation-delay: 0.05s; }
        .popular-search-item:nth-child(2) { animation-delay: 0.1s; }
        .popular-search-item:nth-child(3) { animation-delay: 0.15s; }
        .popular-search-item:nth-child(4) { animation-delay: 0.2s; }
        .popular-search-item:nth-child(5) { animation-delay: 0.25s; }
        .popular-search-item:nth-child(6) { animation-delay: 0.3s; }
        .popular-search-item:nth-child(7) { animation-delay: 0.35s; }
        .popular-search-item:nth-child(8) { animation-delay: 0.4s; }

        /* ===== Catégories Rapides Ultra Premium ===== */
        .quick-categories {
            padding: 16px;
            margin-bottom: 12px;
            background: linear-gradient(135deg, #f8f9fa 0%, #ffffff 100%);
            border-radius: 14px;
            border: 1px solid rgba(0, 0, 0, 0.06);
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
        }

        .quick-categories-header {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 12px;
            padding-bottom: 10px;
            border-bottom: 2px solid rgba(0, 0, 0, 0.08);
        }

        .quick-categories-title {
            font-size: 12px;
            font-weight: 800;
            color: #2d3748;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .quick-categories-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(90px, 1fr));
            gap: 8px;
        }

        .quick-category-item {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 6px;
            padding: 10px 8px;
            background: linear-gradient(135deg, #ffffff 0%, #fafbfc 100%);
            border: 2px solid rgba(0, 0, 0, 0.06);
            border-radius: 12px;
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
            text-align: center;
        }

        .quick-category-item:hover {
            transform: translateY(-3px) scale(1.05);
            border-color: rgba(0, 0, 0, 0.12);
            box-shadow: 0 6px 16px rgba(0, 0, 0, 0.1);
            background: linear-gradient(135deg, #ffffff 0%, #f1f3f5 100%);
        }

        .quick-category-icon {
            font-size: 24px;
            transition: all 0.3s ease;
        }

        .quick-category-item:hover .quick-category-icon {
            transform: scale(1.2) rotate(5deg);
        }

        .quick-category-name {
            font-size: 11px;
            font-weight: 600;
            color: #1a1a1a;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            width: 100%;
        }

        .quick-category-count {
            font-size: 9px;
            color: #8b92a7;
            font-weight: 600;
        }

        /* ===== Produits Récents Section ===== */
        .recent-products {
            padding: 16px;
            margin-bottom: 12px;
            background: linear-gradient(135deg, #fafbfc 0%, #f8f9fa 100%);
            border-radius: 14px;
            border: 1px solid rgba(0, 0, 0, 0.06);
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
        }

        .recent-products-header {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 12px;
            padding-bottom: 10px;
            border-bottom: 2px solid rgba(0, 0, 0, 0.08);
        }

        .recent-products-title {
            font-size: 12px;
            font-weight: 800;
            color: #2d3748;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .recent-products-list {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .recent-product-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 10px;
            background: #ffffff;
            border: 2px solid rgba(0, 0, 0, 0.04);
            border-radius: 10px;
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
        }

        .recent-product-item:hover {
            transform: translateX(5px);
            border-color: rgba(0, 0, 0, 0.12);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
        }

        .recent-product-image {
            width: 45px;
            height: 45px;
            object-fit: cover;
            border-radius: 8px;
            border: 2px solid #ffffff;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.1);
        }

        .recent-product-info {
            flex: 1;
            min-width: 0;
        }

        .recent-product-name {
            font-size: 12px;
            font-weight: 600;
            color: #1a1a1a;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            margin-bottom: 2px;
        }

        .recent-product-price {
            font-size: 11px;
            font-weight: 700;
            color: #2d3748;
        }

        /* ===== Boutiques Tendances ===== */
        .trending-boutiques {
            padding: 16px;
            margin-bottom: 12px;
            background: linear-gradient(135deg, #f8f9fa 0%, #fafbfc 100%);
            border-radius: 14px;
            border: 1px solid rgba(0, 0, 0, 0.06);
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
        }

        .trending-boutiques-header {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 12px;
            padding-bottom: 10px;
            border-bottom: 2px solid rgba(0, 0, 0, 0.08);
        }

        .trending-boutiques-title {
            font-size: 12px;
            font-weight: 800;
            color: #2d3748;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .trending-boutiques-list {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .trending-boutique-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 10px;
            background: #ffffff;
            border: 2px solid rgba(0, 0, 0, 0.04);
            border-radius: 10px;
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
        }

        .trending-boutique-item:hover {
            transform: translateX(5px);
            border-color: rgba(0, 0, 0, 0.12);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
        }

        .trending-boutique-logo {
            width: 40px;
            height: 40px;
            object-fit: cover;
            border-radius: 50%;
            border: 2px solid #ffffff;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.1);
        }

        .trending-boutique-info {
            flex: 1;
            min-width: 0;
        }

        .trending-boutique-name {
            font-size: 12px;
            font-weight: 600;
            color: #1a1a1a;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            margin-bottom: 2px;
        }

        .trending-boutique-count {
            font-size: 10px;
            color: #8b92a7;
            font-weight: 600;
        }

        /* ===== No Results Enhanced ===== */
        .no-results {
            padding: 24px;
            text-align: center;
        }

        .no-results-icon {
            font-size: 48px;
            margin-bottom: 12px;
            opacity: 0.3;
        }

        .no-results-text {
            font-size: 14px;
            font-weight: 600;
            color: #6b7280;
            margin-bottom: 8px;
        }

        .no-results-suggestion {
            font-size: 12px;
            color: #9ca3af;
        }

        /* ===== Bouton Recherche par Image ===== */
        .image-search-btn {
            position: absolute;
            right: 50px;
            top: 50%;
            transform: translateY(-50%);
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            width: 38px;
            height: 38px;
            border-radius: 10px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.3);
            z-index: 10;
        }

        .image-search-btn:hover {
            transform: translateY(-50%) scale(1.1);
            box-shadow: 0 6px 20px rgba(102, 126, 234, 0.5);
        }

        .image-search-btn i {
            color: white;
            font-size: 18px;
        }

        .image-search-btn::before {
            content: '📷';
            font-size: 20px;
        }

        /* ===== Modal Recherche par Image ===== */
        .image-search-modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.8);
            backdrop-filter: blur(10px);
            z-index: 999999;
            align-items: center;
            justify-content: center;
            animation: fadeIn 0.3s ease;
        }

        .image-search-modal.active {
            display: flex;
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        .image-search-content {
            background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%);
            border-radius: 20px;
            padding: 32px;
            max-width: 600px;
            width: 90%;
            max-height: 80vh;
            overflow-y: auto;
            position: relative;
            animation: slideUp 0.4s cubic-bezier(0.34, 1.56, 0.64, 1);
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(50px) scale(0.9);
            }
            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        .modal-close {
            position: absolute;
            top: 16px;
            right: 16px;
            background: rgba(0, 0, 0, 0.1);
            border: none;
            width: 36px;
            height: 36px;
            border-radius: 50%;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            color: #666;
            transition: all 0.3s ease;
        }

        .modal-close:hover {
            background: rgba(0, 0, 0, 0.2);
            transform: rotate(90deg);
        }

        .modal-header {
            text-align: center;
            margin-bottom: 24px;
        }

        .modal-header h2 {
            font-size: 24px;
            font-weight: 800;
            color: #1a1a1a;
            margin-bottom: 8px;
        }

        .modal-header p {
            font-size: 14px;
            color: #6b7280;
        }

        /* ===== Onglets Upload/Caméra ===== */
        .modal-tabs {
            display: flex;
            gap: 8px;
            margin-bottom: 24px;
            background: #f3f4f6;
            padding: 4px;
            border-radius: 12px;
        }

        .tab-btn {
            flex: 1;
            padding: 12px 24px;
            border: none;
            background: transparent;
            color: #6b7280;
            font-size: 14px;
            font-weight: 600;
            border-radius: 10px;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .tab-btn:hover {
            color: #374151;
        }

        .tab-btn.active {
            background: white;
            color: #667eea;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        }

        .tab-content {
            display: none;
        }

        .tab-content.active {
            display: block;
        }

        /* ===== Description du produit ===== */
        .product-description-section {
            margin: 20px 0;
            padding: 20px;
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            border-radius: 16px;
            border: 2px solid #dee2e6;
        }

        .description-header {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 12px;
            color: #1a1a1a;
            font-weight: 700;
            font-size: 15px;
        }

        .description-header::before {
            content: '💡';
            font-size: 20px;
        }

        .product-description-input {
            width: 100%;
            padding: 14px;
            border: 2px solid #ced4da;
            border-radius: 12px;
            font-size: 14px;
            font-family: inherit;
            resize: vertical;
            min-height: 80px;
            transition: all 0.3s ease;
            background: white;
        }

        .product-description-input:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 4px rgba(102, 126, 234, 0.1);
        }

        .product-description-input::placeholder {
            color: #adb5bd;
        }

        .description-hint {
            margin-top: 8px;
            font-size: 12px;
            color: #6c757d;
            font-style: italic;
        }

        .ai-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 12px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            animation: pulse 2s ease-in-out infinite;
        }

        .ai-badge::before {
            content: '🤖';
            font-size: 14px;
        }

        .search-only-description-btn {
            width: 100%;
            padding: 14px 24px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
            margin-top: 12px;
            transition: all 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);
        }

        .search-only-description-btn:hover {
            transform: translateY(-2px) scale(1.02);
            box-shadow: 0 6px 25px rgba(102, 126, 234, 0.6);
        }

        .search-only-description-btn::before {
            content: '🔍 ';
            font-size: 16px;
        }

        .upload-area {
            border: 3px dashed #cbd5e0;
            border-radius: 16px;
            padding: 48px 24px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
            background: linear-gradient(135deg, #fafbfc 0%, #f8f9fa 100%);
        }

        .upload-area:hover {
            border-color: #667eea;
            background: linear-gradient(135deg, #f0f4ff 0%, #e8ecff 100%);
            transform: scale(1.02);
        }

        .upload-area.dragover {
            border-color: #667eea;
            background: linear-gradient(135deg, #e0e7ff 0%, #dce4ff 100%);
            transform: scale(1.05);
        }

        .upload-icon {
            font-size: 64px;
            margin-bottom: 16px;
        }

        .upload-text {
            font-size: 16px;
            font-weight: 600;
            color: #1a1a1a;
            margin-bottom: 8px;
        }

        .upload-hint {
            font-size: 13px;
            color: #9ca3af;
        }

        /* ===== Vue Caméra ===== */
        .camera-view {
            position: relative;
            border-radius: 16px;
            overflow: hidden;
            background: #000;
        }

        .camera-video {
            width: 100%;
            height: auto;
            max-height: 400px;
            object-fit: cover;
            border-radius: 16px;
        }

        .camera-canvas {
            display: none;
        }

        .camera-overlay {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 80%;
            height: 80%;
            border: 3px dashed rgba(255, 255, 255, 0.5);
            border-radius: 12px;
            pointer-events: none;
        }

        .camera-controls {
            display: flex;
            justify-content: center;
            gap: 16px;
            margin-top: 20px;
        }

        .camera-btn {
            padding: 14px 28px;
            border-radius: 12px;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
            border: none;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .btn-capture {
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
            color: white;
            box-shadow: 0 4px 12px rgba(239, 68, 68, 0.4);
        }

        .btn-capture:hover {
            transform: translateY(-2px) scale(1.05);
            box-shadow: 0 6px 20px rgba(239, 68, 68, 0.6);
        }

        .btn-capture::before {
            content: '📸';
            font-size: 18px;
        }

        .btn-switch {
            background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
            color: white;
            box-shadow: 0 4px 12px rgba(59, 130, 246, 0.4);
        }

        .btn-switch:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(59, 130, 246, 0.6);
        }

        .btn-switch::before {
            content: '🔄';
            font-size: 16px;
        }

        .btn-close-camera {
            background: linear-gradient(135deg, #6b7280 0%, #4b5563 100%);
            color: white;
            box-shadow: 0 2px 8px rgba(107, 114, 128, 0.3);
        }

        .btn-close-camera:hover {
            transform: translateY(-2px);
            background: linear-gradient(135deg, #4b5563 0%, #374151 100%);
        }

        .camera-status {
            text-align: center;
            padding: 20px;
            color: #6b7280;
            font-size: 14px;
        }

        .camera-error {
            background: linear-gradient(135deg, #fee2e2 0%, #fecaca 100%);
            border: 2px solid #fca5a5;
            color: #991b1b;
            padding: 16px;
            border-radius: 12px;
            margin-bottom: 16px;
            font-size: 13px;
            font-weight: 600;
        }

        .image-preview {
            display: none;
            margin-top: 24px;
        }

        .image-preview.active {
            display: block;
        }

        .preview-image {
            width: 100%;
            max-height: 400px;
            object-fit: contain;
            border-radius: 12px;
            margin-bottom: 16px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }

        .preview-actions {
            display: flex;
            gap: 12px;
            justify-content: center;
        }

        .btn-search,
        .btn-change {
            padding: 12px 32px;
            border-radius: 10px;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
            border: none;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .btn-search {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.3);
        }

        .btn-search:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(102, 126, 234, 0.5);
        }

        .btn-change {
            background: linear-gradient(135deg, #f3f4f6 0%, #e5e7eb 100%);
            color: #374151;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        }

        .btn-change:hover {
            background: linear-gradient(135deg, #e5e7eb 0%, #d1d5db 100%);
            transform: translateY(-2px);
        }

        .loading-spinner {
            display: none;
            text-align: center;
            padding: 24px;
        }

        .loading-spinner.active {
            display: block;
        }

        .spinner {
            width: 50px;
            height: 50px;
            margin: 0 auto 16px;
            border: 5px solid #f3f4f6;
            border-top: 5px solid #667eea;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        .loading-text {
            font-size: 14px;
            color: #6b7280;
            font-weight: 600;
        }

        #searchForm {
            position: relative;
        }
    </style>
</head>
<body>
   
    <script src="https://code.jquery.com/ui/1.12.1/jquery-ui.min.js"></script>
    <script>
    $(document).ready(function() {
        if (!$.ui || !$.ui.autocomplete) {
            console.error('jQuery UI autocomplete not found');
        }
        
        let searchData = {
            popularSearches: [],
            topCategories: [],
            recentProducts: [],
            trendingBoutiques: []
        };
        
        function loadSearchData() {
            $.ajax({
                url: 'get_search_suggestions.php',
                method: 'GET',
                dataType: 'json',
                success: function(data) {
                    console.log('Données chargées:', data);
                    searchData = data;
                },
                error: function(xhr, status, error) {
                    console.error('Erreur:', error);
                    searchData.popularSearches = [
                        { text: 'Téléphones', icon: '📱', count: '2.5k', trending: true },
                        { text: 'Vêtements', icon: '👗', count: '1.8k', trending: false }
                    ];
                }
            });
        }
        
        loadSearchData();
        setInterval(loadSearchData, 300000);
        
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
                        $('#q').autocomplete('search', search.text);
                    });
                    grid.append(item);
                });
            } else {
                grid.append('<div class="no-results"><div class="no-results-icon">🔍</div><div class="no-results-text">Chargement...</div></div>');
            }
            container.append(header).append(grid);
            return container;
        }
        
        function showQuickCategories() {
            if (!searchData.topCategories || searchData.topCategories.length === 0) return null;
            const container = $('<div class="quick-categories"></div>');
            const header = $('<div class="quick-categories-header"><span class="popular-searches-icon">📂</span><span class="quick-categories-title">Catégories Populaires</span></div>');
            const grid = $('<div class="quick-categories-grid"></div>');
            searchData.topCategories.forEach(function(cat) {
                const item = $('<div class="quick-category-item"><span class="quick-category-icon">' + cat.icon + '</span><span class="quick-category-name">' + cat.name + '</span><span class="quick-category-count">' + cat.count + '</span></div>');
                item.on('click', function() {
                    $('#q').val(cat.name);
                    $('#q').autocomplete('search', cat.name);
                });
                grid.append(item);
            });
            container.append(header).append(grid);
            return container;
        }
        
        function showRecentProducts() {
            if (!searchData.recentProducts || searchData.recentProducts.length === 0) return null;
            const container = $('<div class="recent-products"></div>');
            const header = $('<div class="recent-products-header"><span class="popular-searches-icon">⚡</span><span class="recent-products-title">Nouveaux Produits</span></div>');
            const list = $('<div class="recent-products-list"></div>');
            searchData.recentProducts.forEach(function(product) {
                const imgSrc = product.image ? 'boutique/admin_fin/assets/uploads/' + product.image : 'data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iNDUiIGhlaWdodD0iNDUiIHhtbG5zPSJodHRwOi8vd3d3LnczLm9yZy8yMDAwL3N2ZyI+PHJlY3Qgd2lkdGg9IjQ1IiBoZWlnaHQ9IjQ1IiBmaWxsPSIjZjNmNGY2Ii8+PC9zdmc+';
                const item = $('<div class="recent-product-item"><img src="' + imgSrc + '" class="recent-product-image"><div class="recent-product-info"><div class="recent-product-name">' + product.name + '</div><div class="recent-product-price">' + product.price + '</div></div></div>');
                item.on('click', function() {
                    $('#q').val(product.name);
                    $('#q').autocomplete('search', product.name);
                });
                list.append(item);
            });
            container.append(header).append(list);
            return container;
        }
        
        function showTrendingBoutiques() {
            if (!searchData.trendingBoutiques || searchData.trendingBoutiques.length === 0) return null;
            const container = $('<div class="trending-boutiques"></div>');
            const header = $('<div class="trending-boutiques-header"><span class="popular-searches-icon">🏪</span><span class="trending-boutiques-title">Boutiques Actives</span></div>');
            const list = $('<div class="trending-boutiques-list"></div>');
            searchData.trendingBoutiques.forEach(function(boutique) {
                const logoSrc = boutique.logo ? 'boutique/admin_fin/assets/uploads/logo/' + boutique.name + '/' + boutique.logo : 'data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iNDAiIGhlaWdodD0iNDAiIHhtbG5zPSJodHRwOi8vd3d3LnczLm9yZy8yMDAwL3N2ZyI+PGNpcmNsZSBjeD0iMjAiIGN5PSIyMCIgcj0iMjAiIGZpbGw9IiNmM2Y0ZjYiLz48L3N2Zz4=';
                const item = $('<div class="trending-boutique-item"><img src="' + logoSrc + '" class="trending-boutique-logo"><div class="trending-boutique-info"><div class="trending-boutique-name">' + boutique.name + '</div><div class="trending-boutique-count">' + boutique.productCount + ' produits</div></div></div>');
                item.on('click', function() {
                    $('#q').val(boutique.name);
                    $('#q').autocomplete('search', boutique.name);
                });
                list.append(item);
            });
            container.append(header).append(list);
            return container;
        }
        
        $("#searchForm").on("submit", function(event) {
            event.preventDefault();
            var keyword = $("#q").val();
            if (keyword) {
                window.location.href = 'search-results.php?keyword=' + encodeURIComponent(keyword);
            }
        });
        
        function initAutocomplete() {
            if (typeof $.fn.autocomplete !== 'function') {
                console.warn('Autocomplete non disponible');
                return;
            }
            
            $("#q").autocomplete({
                source: function(request, response) {
                    $.ajax({
                        url: "autocomplete.php",
                        dataType: "json",
                        data: { keyword: request.term },
                        success: function(data) { 
                            console.log("Données:", data); 
                            response(data); 
                        },
                        error: function(xhr, status, err) { 
                            console.error('Erreur AJAX:', err); 
                            response([]); 
                        }
                    });
                },
                minLength: 1,
                select: function(event, ui) {
                    const item = ui.item;
                    let url = '';
                    if (!item) return;
                    try {
                        if (item.type === 'product') {
                            url = 'boutique/detail.php?id=' + (item.id || '');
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
                    } catch (ex) {
                        console.error('Erreur sélection:', ex);
                    }
                },
                focus: function(event, ui) {
                    event.preventDefault();
                },
                open: function() {
                    var searchTerm = $('#q').val();
                    var menu = $(this).autocomplete('widget');
                    if (searchTerm.length < 2) {
                        if (menu.find('.popular-searches').length === 0) {
                            const sections = [showPopularSearches(), showQuickCategories(), showRecentProducts(), showTrendingBoutiques()];
                            sections.reverse().forEach(function(section) {
                                if (section) menu.prepend(section);
                            });
                        }
                    }
                },
                response: function(event, ui) {
                    var menu = $(this).autocomplete('widget');
                    if (ui.content.length === 0) {
                        if (menu.find('.popular-searches').length === 0) {
                            setTimeout(function() {
                                const noResults = $('<div class="no-results"><div class="no-results-icon">😕</div><div class="no-results-text">Aucun résultat trouvé</div><div class="no-results-suggestion">Essayez ces suggestions :</div></div>');
                                menu.prepend(noResults);
                                const sections = [showPopularSearches(), showQuickCategories()];
                                sections.reverse().forEach(function(section) {
                                    if (section) menu.prepend(section);
                                });
                            }, 50);
                        }
                    }
                }
            }).autocomplete("instance")._renderItem = function(ul, item) {
                var defaultImage = 'data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iNTYiIGhlaWdodD0iNTYiIHhtbG5zPSJodHRwOi8vd3d3LnczLm9yZy8yMDAwL3N2ZyI+PHJlY3Qgd2lkdGg9IjU2IiBoZWlnaHQ9IjU2IiBmaWxsPSIjZjNmNGY2Ii8+PC9zdmc+';
                var image = item.image ? '<img src="boutique/admin_fin/assets/uploads/' + item.image + '" class="autocomplete-image" onerror="this.src=\'' + defaultImage + '\'">' : '<img src="' + defaultImage + '" class="autocomplete-image">';
                var url = '';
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
                const typeLabels = {'product': 'Produit', 'sub_category': 'Sous-catégorie', 'category': 'Catégorie', 'top_category': 'Top Catégorie', 'boutique': 'Boutique'};
                const label = item.label || item.value || '';
                const typeLabel = typeLabels[item.type] || item.type;
                const html = '<div><a href="' + url + '">' + image + '<div class="autocomplete-content"><span class="autocomplete-label">' + label + '</span><span class="autocomplete-type">' + typeLabel + '</span></div><span class="type-badge type-' + item.type + '">' + typeLabel + '</span><span class="autocomplete-icon">→</span></a></div>';
                return $("<li>").append(html).appendTo(ul);
            };
        }

        if (typeof $.fn.autocomplete === 'function') {
            initAutocomplete();
        } else {
            console.warn('jQuery UI absent, chargement dynamique...');
            if (!document.querySelector('link[href*="jquery-ui"]')) {
                var link = document.createElement('link');
                link.rel = 'stylesheet';
                link.href = 'https://code.jquery.com/ui/1.12.1/themes/base/jquery-ui.css';
                document.head.appendChild(link);
            }
            $.getScript('https://code.jquery.com/ui/1.12.1/jquery-ui.min.js')
              .done(function() { initAutocomplete(); })
              .fail(function() { console.error('Échec chargement jQuery UI'); });
        }

        // ===== Recherche par Image =====
        const imageSearchBtn = document.getElementById('imageSearchBtn');
        const imageSearchModal = document.getElementById('imageSearchModal');
        const modalClose = document.getElementById('modalClose');
        const uploadArea = document.getElementById('uploadArea');
        const imageInput = document.getElementById('imageInput');
        const imagePreview = document.getElementById('imagePreview');
        const previewImage = document.getElementById('previewImage');
        const searchByImageBtn = document.getElementById('searchByImage');
        const changeImageBtn = document.getElementById('changeImage');
        const loadingSpinner = document.getElementById('loadingSpinner');
        
        // Éléments caméra
        const cameraVideo = document.getElementById('cameraVideo');
        const cameraCanvas = document.getElementById('cameraCanvas');
        const cameraView = document.getElementById('cameraView');
        const cameraStatus = document.getElementById('cameraStatus');
        const cameraError = document.getElementById('cameraError');
        const startCameraBtn = document.getElementById('startCameraBtn');
        const captureBtn = document.getElementById('captureBtn');
        const switchCameraBtn = document.getElementById('switchCameraBtn');
        const closeCameraBtn = document.getElementById('closeCameraBtn');
        
        let selectedImageFile = null;
        let cameraStream = null;
        let currentFacingMode = 'environment'; // 'user' pour caméra avant, 'environment' pour arrière
        let availableCameras = [];
        
        // Gestion des onglets
        const tabBtns = document.querySelectorAll('.tab-btn');
        const tabContents = document.querySelectorAll('.tab-content');
        
        tabBtns.forEach(btn => {
            btn.addEventListener('click', function() {
                const tabName = this.dataset.tab;
                
                // Désactiver tous les onglets
                tabBtns.forEach(b => b.classList.remove('active'));
                tabContents.forEach(c => c.classList.remove('active'));
                
                // Activer l'onglet sélectionné
                this.classList.add('active');
                document.getElementById(tabName + 'Tab').classList.add('active');
                
                // Arrêter la caméra si on change d'onglet
                if (tabName !== 'camera' && cameraStream) {
                    stopCamera();
                }
            });
        });
        
        // Ouvrir le modal
        imageSearchBtn.addEventListener('click', function() {
            imageSearchModal.classList.add('active');
        });
        
        // Fermer le modal
        modalClose.addEventListener('click', function() {
            imageSearchModal.classList.remove('active');
            stopCamera();
            resetImageSearch();
        });
        
        // Fermer en cliquant à l'extérieur
        imageSearchModal.addEventListener('click', function(e) {
            if (e.target === imageSearchModal) {
                imageSearchModal.classList.remove('active');
                stopCamera();
                resetImageSearch();
            }
        });
        
        // Clic sur zone d'upload
        uploadArea.addEventListener('click', function() {
            imageInput.click();
        });
        
        // Drag & Drop
        uploadArea.addEventListener('dragover', function(e) {
            e.preventDefault();
            uploadArea.classList.add('dragover');
        });
        
        uploadArea.addEventListener('dragleave', function() {
            uploadArea.classList.remove('dragover');
        });
        
        uploadArea.addEventListener('drop', function(e) {
            e.preventDefault();
            uploadArea.classList.remove('dragover');
            const files = e.dataTransfer.files;
            if (files.length > 0) {
                handleImageFile(files[0]);
            }
        });
        
        // Sélection de fichier
        imageInput.addEventListener('change', function() {
            if (this.files.length > 0) {
                handleImageFile(this.files[0]);
            }
        });
        
        // Gérer le fichier image
        function handleImageFile(file) {
            if (!file.type.startsWith('image/')) {
                alert('Veuillez sélectionner une image valide');
                return;
            }
            
            if (file.size > 10 * 1024 * 1024) {
                alert('L\'image est trop volumineuse (max 10MB)');
                return;
            }
            
            selectedImageFile = file;
            const reader = new FileReader();
            
            reader.onload = function(e) {
                previewImage.src = e.target.result;
                uploadArea.style.display = 'none';
                imagePreview.classList.add('active');
            };
            
            reader.readAsDataURL(file);
        }
        
        // Changer l'image
        changeImageBtn.addEventListener('click', function() {
            resetImageSearch();
        });
        
        // ===== Recherche par description seule =====
        const searchOnlyDescBtn = document.getElementById('searchOnlyDescriptionBtn');
        const searchOnlyDescCameraBtn = document.getElementById('searchOnlyDescriptionCameraBtn');
        
        // Bouton dans l'onglet Upload
        if (searchOnlyDescBtn) {
            searchOnlyDescBtn.addEventListener('click', function() {
                const description = document.getElementById('productDescription').value.trim();
                
                if (!description) {
                    alert('Veuillez décrire ce que vous cherchez');
                    return;
                }
                
                searchByDescription(description);
            });
        }
        
        // Bouton dans l'onglet Caméra
        if (searchOnlyDescCameraBtn) {
            searchOnlyDescCameraBtn.addEventListener('click', function() {
                const description = document.getElementById('productDescriptionCamera').value.trim();
                
                if (!description) {
                    alert('Veuillez décrire ce que vous cherchez');
                    return;
                }
                
                searchByDescription(description);
            });
        }
        
        // Fonction de recherche par description
        function searchByDescription(description) {
            loadingSpinner.classList.add('active');
            uploadArea.style.display = 'none';
            cameraView.style.display = 'none';
            cameraStatus.style.display = 'none';
            
            const formData = new FormData();
            formData.append('description', description);
            
            console.log('🔍 Recherche description:', description);
            
            $.ajax({
                url: 'search_by_image_ai.php',
                method: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                dataType: 'json',
                timeout: 30000,
                success: function(response) {
                    console.log('✅ Résultats:', response);
                    loadingSpinner.classList.remove('active');
                    
                    if (response.success) {
                        if (response.keyword) {
                            window.location.href = 'search-results.php?keyword=' + encodeURIComponent(response.keyword) + '&ai_search=1';
                        } else {
                            alert('✅ Recherche réussie mais aucun produit correspondant trouvé.');
                            uploadArea.style.display = 'block';
                            cameraStatus.style.display = 'block';
                        }
                    } else {
                        alert('⚠️ ' + (response.error || 'Aucun produit trouvé'));
                        uploadArea.style.display = 'block';
                        cameraStatus.style.display = 'block';
                    }
                },
                error: function(xhr, status, error) {
                    console.error('❌ Erreur:', {status, error, response: xhr.responseText});
                    loadingSpinner.classList.remove('active');
                    uploadArea.style.display = 'block';
                    cameraStatus.style.display = 'block';
                    
                    let msg = '❌ Erreur : ';
                    if (xhr.status === 0) msg += 'Serveur inaccessible';
                    else if (xhr.status === 404) msg += 'Fichier PHP introuvable';
                    else if (xhr.status === 500) msg += 'Erreur serveur PHP';
                    else msg += 'Status ' + xhr.status;
                    
                    alert(msg + '\n\nVérifiez la console (F12) pour plus de détails.');
                }
            });
        }
        
        // ===== Gestion de la Caméra =====
        
        // Démarrer la caméra
        startCameraBtn.addEventListener('click', async function() {
            await startCamera();
        });
        
        // Capturer une photo
        captureBtn.addEventListener('click', function() {
            capturePhoto();
        });
        
        // Changer de caméra (avant/arrière)
        switchCameraBtn.addEventListener('click', async function() {
            currentFacingMode = currentFacingMode === 'user' ? 'environment' : 'user';
            await startCamera();
        });
        
        // Fermer la caméra
        closeCameraBtn.addEventListener('click', function() {
            stopCamera();
        });
        
        // Fonction pour démarrer la caméra
        async function startCamera() {
            try {
                // Arrêter le stream précédent s'il existe
                if (cameraStream) {
                    stopCamera();
                }
                
                cameraError.style.display = 'none';
                cameraStatus.style.display = 'block';
                cameraStatus.innerHTML = '<p>⏳ Activation de la caméra...</p>';
                
                // Demander l'accès à la caméra
                const constraints = {
                    video: {
                        facingMode: currentFacingMode,
                        width: { ideal: 1280 },
                        height: { ideal: 720 }
                    },
                    audio: false
                };
                
                cameraStream = await navigator.mediaDevices.getUserMedia(constraints);
                
                // Afficher le flux vidéo
                cameraVideo.srcObject = cameraStream;
                cameraView.style.display = 'block';
                cameraStatus.style.display = 'none';
                
                // Afficher les boutons de contrôle
                startCameraBtn.style.display = 'none';
                captureBtn.style.display = 'inline-flex';
                closeCameraBtn.style.display = 'inline-flex';
                
                // Vérifier s'il y a plusieurs caméras
                const devices = await navigator.mediaDevices.enumerateDevices();
                availableCameras = devices.filter(device => device.kind === 'videoinput');
                
                if (availableCameras.length > 1) {
                    switchCameraBtn.style.display = 'inline-flex';
                }
                
            } catch (error) {
                console.error('Erreur caméra:', error);
                handleCameraError(error);
            }
        }
        
        // Fonction pour capturer une photo
        function capturePhoto() {
            if (!cameraStream) return;
            
            // Configurer le canvas aux dimensions de la vidéo
            const videoWidth = cameraVideo.videoWidth;
            const videoHeight = cameraVideo.videoHeight;
            
            cameraCanvas.width = videoWidth;
            cameraCanvas.height = videoHeight;
            
            // Dessiner la frame actuelle de la vidéo sur le canvas
            const context = cameraCanvas.getContext('2d');
            context.drawImage(cameraVideo, 0, 0, videoWidth, videoHeight);
            
            // Convertir le canvas en blob
            cameraCanvas.toBlob(function(blob) {
                // Créer un fichier à partir du blob
                const timestamp = new Date().getTime();
                selectedImageFile = new File([blob], `capture_${timestamp}.jpg`, { type: 'image/jpeg' });
                
                // Afficher la preview
                const imageUrl = URL.createObjectURL(blob);
                previewImage.src = imageUrl;
                
                // Arrêter la caméra et afficher la preview
                stopCamera();
                cameraView.style.display = 'none';
                cameraStatus.style.display = 'none';
                document.getElementById('cameraTab').style.display = 'none';
                imagePreview.classList.add('active');
                
            }, 'image/jpeg', 0.95);
        }
        
        // Fonction pour arrêter la caméra
        function stopCamera() {
            if (cameraStream) {
                cameraStream.getTracks().forEach(track => track.stop());
                cameraStream = null;
                cameraVideo.srcObject = null;
            }
            
            cameraView.style.display = 'none';
            cameraStatus.style.display = 'block';
            cameraStatus.innerHTML = '<p>📷 Cliquez sur "Activer la caméra" pour commencer</p>';
            
            startCameraBtn.style.display = 'inline-flex';
            captureBtn.style.display = 'none';
            switchCameraBtn.style.display = 'none';
            closeCameraBtn.style.display = 'none';
        }
        
        // Fonction pour gérer les erreurs de caméra
        function handleCameraError(error) {
            cameraView.style.display = 'none';
            cameraStatus.style.display = 'none';
            cameraError.style.display = 'block';
            
            let errorMessage = '';
            
            if (error.name === 'NotAllowedError' || error.name === 'PermissionDeniedError') {
                errorMessage = '❌ Accès à la caméra refusé. Veuillez autoriser l\'accès à la caméra dans les paramètres de votre navigateur.';
            } else if (error.name === 'NotFoundError' || error.name === 'DevicesNotFoundError') {
                errorMessage = '❌ Aucune caméra détectée sur cet appareil.';
            } else if (error.name === 'NotReadableError' || error.name === 'TrackStartError') {
                errorMessage = '❌ La caméra est déjà utilisée par une autre application.';
            } else if (error.name === 'OverconstrainedError') {
                errorMessage = '❌ La caméra ne répond pas aux contraintes demandées.';
            } else {
                errorMessage = '❌ Erreur lors de l\'accès à la caméra: ' + error.message;
            }
            
            cameraError.textContent = errorMessage;
            
            // Réinitialiser les boutons
            startCameraBtn.style.display = 'inline-flex';
            captureBtn.style.display = 'none';
            switchCameraBtn.style.display = 'none';
            closeCameraBtn.style.display = 'none';
        }
        
        // Rechercher par image
        searchByImageBtn.addEventListener('click', function() {
            imagePreview.classList.remove('active');
            loadingSpinner.classList.add('active');
            
            const formData = new FormData();
            
            // Ajouter l'image si disponible
            if (selectedImageFile) {
                formData.append('image', selectedImageFile);
            }
            
            // Ajouter la description si disponible
            const description = document.getElementById('productDescription').value.trim() || 
                               document.getElementById('productDescriptionCamera').value.trim();
            if (description) {
                formData.append('description', description);
            }
            
            // Vérifier qu'on a au moins une image ou une description
            if (!selectedImageFile && !description) {
                alert('Veuillez ajouter une image ou décrire ce que vous cherchez');
                loadingSpinner.classList.remove('active');
                imagePreview.classList.add('active');
                return;
            }
            
            // Envoyer l'image au serveur pour analyse
            $.ajax({
                url: 'search_by_image_ai.php',
                method: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                dataType: 'json',
                timeout: 30000, // 30 secondes
                success: function(response) {
                    console.log('✅ Résultats recherche image:', response);
                    loadingSpinner.classList.remove('active');
                    
                    // Rediriger vers la page de résultats
                    if (response.success && response.keyword) {
                        window.location.href = 'search-results.php?keyword=' + encodeURIComponent(response.keyword) + '&image_search=1';
                    } else if (response.products && response.products.length > 0) {
                        // Afficher les résultats dans le modal ou rediriger
                        window.location.href = 'search-results.php?image_search=1&results=' + encodeURIComponent(JSON.stringify(response.products));
                    } else {
                        alert(response.error || 'Aucun produit similaire trouvé. Essayez avec une description plus détaillée.');
                        resetImageSearch();
                    }
                },
                error: function(xhr, status, error) {
                    console.error('❌ Erreur recherche image:', {
                        status: status,
                        error: error,
                        statusCode: xhr.status,
                        responseText: xhr.responseText
                    });
                    
                    loadingSpinner.classList.remove('active');
                    imagePreview.classList.add('active');
                    
                    let errorMsg = '❌ Erreur de connexion.\n\n';
                    if (xhr.status === 0) {
                        errorMsg += 'Serveur inaccessible. Vérifiez XAMPP/Apache.';
                    } else if (xhr.status === 404) {
                        errorMsg += 'search_by_image_ai.php introuvable.';
                    } else if (xhr.status === 500) {
                        errorMsg += 'Erreur serveur PHP.\n' + xhr.responseText.substring(0, 200);
                    } else if (status === 'timeout') {
                        errorMsg += 'Timeout (>30s). Image trop lourde.';
                    } else {
                        errorMsg += 'Status: ' + xhr.status;
                    }
                    alert(errorMsg);
                }
            });
        });
        
        // Réinitialiser la recherche
        function resetImageSearch() {
            selectedImageFile = null;
            imageInput.value = '';
            previewImage.src = '';
            uploadArea.style.display = 'block';
            imagePreview.classList.remove('active');
            loadingSpinner.classList.remove('active');
            document.getElementById('cameraTab').style.display = 'block';
            
            // Réinitialiser les descriptions
            document.getElementById('productDescription').value = '';
            document.getElementById('productDescriptionCamera').value = '';
            
            // Réactiver l'onglet Upload
            tabBtns.forEach(b => b.classList.remove('active'));
            tabContents.forEach(c => c.classList.remove('active'));
            tabBtns[0].classList.add('active');
            document.getElementById('uploadTab').classList.add('active');
        }
    });
    </script>
</body>
</html>
        
<form id="searchForm" action="search-results.php" method="GET" class="header-search hs-expanded hs-round bg-white br-xs d-md-flex input-wrapper mr-4 ml-4">
    <input type="text" id="q" name="keyword" class="search-field form-control text-light border-no" placeholder="Que cherchez vous......">
    <button type="button" class="image-search-btn" id="imageSearchBtn" title="Rechercher par image"></button>
    <button class="btn btn-search border-no" type="submit"><i class="w-icon-search"></i></button>
</form>

<!-- Modal Recherche par Image -->
<div class="image-search-modal" id="imageSearchModal">
    <div class="image-search-content">
        <button class="modal-close" id="modalClose">×</button>
        
        <div class="modal-header">
            <h2>🔍 Recherche par Image</h2>
            <p>Téléchargez une image ou prenez une photo pour trouver des produits similaires</p>
        </div>
        
        <!-- Onglets Upload/Caméra -->
        <div class="modal-tabs">
            <button class="tab-btn active" data-tab="upload">📁 Choisir une image</button>
            <button class="tab-btn" data-tab="camera">📷 Prendre une photo</button>
        </div>
        
        <!-- Contenu Upload -->
        <div class="tab-content active" id="uploadTab">
            <div class="upload-area" id="uploadArea">
                <input type="file" id="imageInput" accept="image/*" style="display: none;">
                <div class="upload-icon">📸</div>
                <div class="upload-text">Cliquez ou glissez une image ici</div>
                <div class="upload-hint">JPG, PNG, GIF jusqu'à 10MB</div>
            </div>
            
            <!-- Description du produit -->
            <div class="product-description-section">
                <div class="description-header">
                    Décrivez ce que vous cherchez <span class="ai-badge">IA</span>
                </div>
                <textarea 
                    id="productDescription" 
                    class="product-description-input" 
                    placeholder="Ex: Je cherche un téléphone Samsung noir avec grand écran, ou une robe rouge longue pour soirée, ou des chaussures de sport Nike blanches...">
                </textarea>
                <div class="description-hint">
                    ✨ Notre IA analysera votre description pour trouver les meilleurs produits correspondants
                </div>
                <button class="search-only-description-btn" id="searchOnlyDescriptionBtn">
                    Rechercher uniquement par description
                </button>
            </div>
        </div>
        
        <!-- Contenu Caméra -->
        <div class="tab-content" id="cameraTab">
            <div class="camera-status" id="cameraStatus">
                <p>📷 Cliquez sur "Activer la caméra" pour commencer</p>
            </div>
            <div class="camera-view" id="cameraView" style="display: none;">
                <video id="cameraVideo" class="camera-video" autoplay playsinline></video>
                <canvas id="cameraCanvas" class="camera-canvas"></canvas>
                <div class="camera-overlay"></div>
            </div>
            <div class="camera-error" id="cameraError" style="display: none;"></div>
            <div class="camera-controls">
                <button class="camera-btn btn-capture" id="captureBtn" style="display: none;">Capturer</button>
                <button class="camera-btn btn-switch" id="switchCameraBtn" style="display: none;">Changer</button>
                <button class="camera-btn btn-close-camera" id="closeCameraBtn" style="display: none;">Fermer</button>
                <button class="camera-btn btn-search" id="startCameraBtn">Activer la caméra</button>
            </div>
            
            <!-- Description du produit -->
            <div class="product-description-section">
                <div class="description-header">
                    Décrivez ce que vous cherchez <span class="ai-badge">IA</span>
                </div>
                <textarea 
                    id="productDescriptionCamera" 
                    class="product-description-input" 
                    placeholder="Ex: Je cherche un téléphone Samsung noir avec grand écran, ou une robe rouge longue pour soirée, ou des chaussures de sport Nike blanches...">
                </textarea>
                <div class="description-hint">
                    ✨ Combinez la photo avec une description pour des résultats ultra-précis
                </div>
                <button class="search-only-description-btn" id="searchOnlyDescriptionCameraBtn">
                    Rechercher uniquement par description
                </button>
            </div>
        </div>
        
        <!-- Preview Image -->
        <div class="image-preview" id="imagePreview">
            <img src="" alt="Preview" class="preview-image" id="previewImage">
            <div class="preview-actions">
                <button class="btn-search" id="searchByImage">Rechercher</button>
                <button class="btn-change" id="changeImage">Changer l'image</button>
            </div>
        </div>
        
        <!-- Loading -->
        <div class="loading-spinner" id="loadingSpinner">
            <div class="spinner"></div>
            <div class="loading-text">Analyse de l'image en cours...</div>
        </div>
    </div>
</div>
