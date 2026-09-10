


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
    </style>
</head>
<body>
    <!--<form id="searchForm" action="search-results.php" method="GET">
        <input type="text" id="q" name="keyword" placeholder="Search..." class="form-control">
        <button type="submit" class="btn btn-primary">Search</button>
    </form>-->

   
    <script src="https://code.jquery.com/ui/1.12.1/jquery-ui.min.js"></script>
    <script>
    $(document).ready(function() {
    // diagnostics: ensure jQuery UI is loaded
    if (!$.ui || !$.ui.autocomplete) {
        console.error('jQuery UI autocomplete not found. Make sure jQuery UI is included after jQuery.');
    }
    
    // Variables globales pour stocker les données dynamiques
    let searchData = {
        popularSearches: [],
        topCategories: [],
        recentProducts: [],
        trendingBoutiques: []
    };
    
    // Charger les données dynamiques depuis le serveur
    function loadSearchData() {
        $.ajax({
            url: 'get_search_suggestions.php',
            method: 'GET',
            dataType: 'json',
            success: function(data) {
                console.log('Données de recherche chargées:', data);
                searchData = data;
            },
            error: function(xhr, status, error) {
                console.error('Erreur chargement dEn Direct</span>' +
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
            grid.append('<div class="no-results">' +
                '<div class="no-results-icon">🔍</div>' +
                '<div class="no-results-text">Chargement des recherches populaires...</div>' +
                '</div>');
        }
        
        container.append(header).append(grid);
        return container;
    }
    
    // Fonction pour afficher les catégories rapides
    function showQuickCategories() {
        if (!searchData.topCategories || searchData.topCategories.length === 0) return null;
        
        const container = $('<div class="quick-categories"></div>');
        
        const header = $('<div class="quick-categories-header">' +
            '<span class="popular-searches-icon">📂</span>' +
            '<span class="quick-categories-title">Catégories Populaires</span>' +
            '</div>');
        
        const grid = $('<div class="quick-categories-grid"></div>');
        
        searchData.topCategories.forEach(function(cat) {
            const item = $('<div class="quick-category-item">' +
                '<span class="quick-category-icon">' + cat.icon + '</span>' +
                '<span class="quick-category-name">' + cat.name + '</span>' +
                '<span class="quick-category-count">' + cat.count + '</span>' +
                '</div>');
            
            item.on('click', function() {
                $('#q').val(cat.name);
                $('#q').autocomplete('search', cat.name);
            });
            
            grid.append(item);
        });
        
        container.append(header).append(grid);
        return container;
    }
    
    // Fonction pour afficher les produits récents
    function showRecentProducts() {
        if (!searchData.recentProducts || searchData.recentProducts.length === 0) return null;
        
        const container = $('<div class="recent-products"></div>');
        
        const header = $('<div class="recent-products-header">' +
            '<span class="popular-searches-icon">⚡</span>' +
            '<span class="recent-products-title">Nouveaux Produits</span>' +
            '</div>');
        
        const list = $('<div class="recent-products-list"></div>');
        toutes les suggestions intelligentes au début
                var searchTerm = $('#q').val();
                var menu = $(this).autocomplete('widget');
                
                if (searchTerm.length < 2) {
                    // Afficher toutes les sections quand la recherche est vide ou courte
                    if (menu.find('.popular-searches').length === 0) {
                        const popularSection = showPopularSearches();
                        const categoriesSection = showQuickCategories();
                        const recentSection = showRecentProducts();
                        const boutiquesSection = showTrendingBoutiques();
                        
                        if (popularSection) menu.prepend(popularSection);
                        if (categoriesSection) menu.prepend(categoriesSection);
                        if (recentSection) menu.prepend(recentSection);
                        if (boutiquesSection) menu.prepend(boutiquesSection);
                    }
                }
            },
            response: function(event, ui) {
                var menu = $(this).autocomplete('widget');
                
                // Si aucun résultat de recherche
                if (ui.content.length === 0) {
                    if (menu.find('.popular-searches').length === 0) {
                        setTimeout(function() {
                            // Afficher un message "Aucun résultat" et les suggestions
                            const noResults = $('<div class="no-results">' +
                                '<div class="no-results-icon">😕</div>' +
                                '<div class="no-results-text">Aucun résultat trouvé</div>' +
                                '<div class="no-results-suggestion">Essayez ces suggestions :</div>' +
                                '</div>');
                            
                            menu.prepend(noResults);
                            
                            const popularSection = showPopularSearches();
                            const categoriesSection = showQuickCategories();
                            
                            if (popularSection) menu.prepend(popularSection);
                            if (categoriesSection) menu.prepend(categoriesSection);
                        }, 50);
                    }
                } else {
                    // Si on a des résultats mais moins de 3, ajouter des suggestions
                    if (ui.content.length < 3 && $('#q').val().length >= 2) {
                        setTimeout(function() {
                            if (menu.find('.popular-searches').length === 0) {
                                const popularSection = showPopularSearches();
                                if (popularSection) menu.append(popularSection);
                            }
                $('#q').autocomplete('search', product.name);
            });
            
            list.append(item);
        });
        
        container.append(header).append(list);
        return container;
    }
    
    // Fonction pour afficher les boutiques tendances
    function showTrendingBoutiques() {
        if (!searchData.trendingBoutiques || searchData.trendingBoutiques.length === 0) return null;
        
        const container = $('<div class="trending-boutiques"></div>');
        
        const header = $('<div class="trending-boutiques-header">' +
            '<span class="popular-searches-icon">🏪</span>' +
            '<span class="trending-boutiques-title">Boutiques Actives</span>' +
            '</div>');
        
        const list = $('<div class="trending-boutiques-list"></div>');
        
        searchData.trendingBoutiques.forEach(function(boutique) {
            const logoSrc = boutique.logo ? 
                'boutique/admin_fin/assets/uploads/logo/' + boutique.name + '/' + boutique.logo : 
                'data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iNDAiIGhlaWdodD0iNDAiIHhtbG5zPSJodHRwOi8vd3d3LnczLm9yZy8yMDAwL3N2ZyI+PGNpcmNsZSBjeD0iMjAiIGN5PSIyMCIgcj0iMjAiIGZpbGw9IiNmM2Y0ZjYiLz48L3N2Zz4=';
            
            const item = $('<div class="trending-boutique-item">' +
                '<img src="' + logoSrc + '" class="trending-boutique-logo" alt="' + boutique.name + '">' +
                '<div class="trending-boutique-info">' +
                    '<div class="trending-boutique-name">' + boutique.name + '</div>' +
                    '<div class="trending-boutique-count">' + boutique.productCount + ' produits</div>' +
                '</div>' +
                '</div>');
            
            item.on('click', function() {
                $('#q').val(boutique.name);
                $('#q').autocomplete('search', boutique.name);
            });
            
            list.append(item);
        });
        
        container.append(header).append(listr-searches-header">' +
            '<span class="popular-searches-icon">🔥</span>' +
            '<span class="popular-searches-title">Recherches Populaires</span>' +
            '<span class="popular-searches-badge">Tendances</span>' +
            '</div>');
        
        const grid = $('<div class="popular-searches-grid"></div>');
        
        popularSearches.forEach(function(search) {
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
        
        container.append(header).append(grid);
        return container;
    }
    
    $("#searchForm").on("submit", function(event) {
        event.preventDefault(); // Empêche la soumission par défaut du formulaire
        var keyword = $("#q").val();
        if (keyword) {
            window.location.href = 'search-results.php?keyword=' + encodeURIComponent(keyword);
        }
    });
    
    // initialize autocomplete; if jQuery UI not available, load it dynamically then init
    function initAutocomplete() {
        if (typeof $.fn.autocomplete !== 'function') {
            console.warn('initAutocomplete: $.fn.autocomplete not available');
            return;
        }
        
        $("#q").autocomplete({
            source: function(request, response) {
                $.ajax({
                    url: "autocomplete.php",
                    dataType: "json",
                    data: { keyword: request.term },
                    success: function(data) { 
                        console.log("Données retournées :", data); 
                        response(data); 
                    },
                    error: function(xhr, status, err) { 
                        console.error('Erreur autocomplete AJAX:', status, err, xhr.responseText); 
                        response([]); 
                    }
                });
            },
            minLength: 1,
            select: function(event, ui) {
                const item = ui.item; let url = '';
                if (!item) return;
                try {
                    if (item.type === 'product') {
                        url = 'boutique/detail.php?id=' + (item.id || '') +
                              '&proprietaire=' + (item.boutique || '') +
                              '&boutique=' + encodeURIComponent(item.boutique || '') +
                              '&id=' + (item.id || '');
                    } else if (item.type === 'sub_category') { url = 'sub-category-details.php?id=' + item.id; }
                    else if (item.type === 'category') { url = 'category-details.php?id=' + item.id; }
                    else if (item.type === 'top_category') { url = 'top-category-details.php?id=' + item.id; }
                    else if (item.type === 'boutique') { url = 'boutique-details.php?id=' + item.id; }
                    if (url) window.location.href = url;
                    else console.error('URL non définie pour l\'élément sélectionné:', item);
                } catch (ex) { console.error('Erreur lors de la sélection autocomplete:', ex, item); }
            },
            focus: function(event, ui) { event.preventDefault(); },
            open: function() {
                // Ajouter les recherches populaires au début si le champ est court
                var searchTerm = $('#q').val();
                if (searchTerm.length < 3) {
                    var menu = $(this).autocomplete('widget');
                    if (menu.find('.popular-searches').length === 0) {
                        menu.prepend(showPopularSearches());
                    }
                }
            },
            response: function(event, ui) {
                // Ajouter les recherches populaires si aucun résultat
                if (ui.content.length === 0) {
                    var menu = $(this).autocomplete('widget');
                    if (menu.find('.popular-searches').length === 0) {
                        setTimeout(function() {
                            menu.prepend(showPopularSearches());
                        }, 50);
                    }
                }
            }
        }).autocomplete("instance")._renderItem = function(ul, item) {
        // Construction de l'image selon le type
        var image = '';
        var defaultImage = 'data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iNTYiIGhlaWdodD0iNTYiIHhtbG5zPSJodHRwOi8vd3d3LnczLm9yZy8yMDAwL3N2ZyI+PHJlY3Qgd2lkdGg9IjU2IiBoZWlnaHQ9IjU2IiBmaWxsPSIjZjNmNGY2Ii8+PHRleHQgeD0iNTAlIiB5PSI1MCUiIGZvbnQtZmFtaWx5PSJBcmlhbCIgZm9udC1zaXplPSIyMCIgZmlsbD0iIzljYTNhZiIgdGV4dC1hbmNob3I9Im1pZGRsZSIgZHk9Ii4zZW0iPj88L3RleHQ+PC9zdmc+';
        
        switch (item.type) {
            case 'product':
                image = item.image ? 
                    '<img src="boutique/admin_fin/assets/uploads//' + item.image + '" class="autocomplete-image" onerror="this.src=\'' + defaultImage + '\'">' : 
                    '<img src="' + defaultImage + '" class="autocomplete-image">';
                break;
            case 'sub_category':
                image = item.image ? 
                    '<img src="boutique/admin_fin/assets/uploads/sub_categories/' + item.image + '" class="autocomplete-image" onerror="this.src=\'' + defaultImage + '\'">' : 
                    '<img src="' + defaultImage + '" class="autocomplete-image">';
                break;
            case 'category':
                image = item.image ? 
                    '<img src="boutique/admin_fin/assets/uploads/image_mid_cat/' + item.image + '" class="autocomplete-image" onerror="this.src=\'' + defaultImage + '\'">' : 
                    '<img src="' + defaultImage + '" class="autocomplete-image">';
                break;
            case 'top_category':
                image = item.image ? 
                    '<img src="boutique/admin_fin/assets/uploads/' + item.label + '/' + item.image + '" class="autocomplete-image" onerror="this.src=\'' + defaultImage + '\'">' : 
                    '<img src="' + defaultImage + '" class="autocomplete-image">';
                break;
            case 'boutique':
                image = item.image ? 
                    '<img src="boutique/admin_fin/assets/uploads/logo/' + item.label + '/' + item.image + '" class="autocomplete-image" onerror="this.src=\'' + defaultImage + '\'">' : 
                    '<img src="' + defaultImage + '" class="autocomplete-image">';
                break;
            default:
                image = '<img src="' + defaultImage + '" class="autocomplete-image">';
        }

        // Construction de l'URL
        var url = '';
        if (item.type === 'product') {
            url = 'boutique/detail.php?id=' + (item.boutique_id || '') +
                  '&proprietaire=' + (item.id_proprietaire || '') +
                  '&boutique=' + encodeURIComponent(item.nom_boutique || '') +
                  '&id=' + (item.id || '');
        } else if (item.type === 'sub_category') {
            url = 'sub-category-details.php?id=' + item.id;
        } else if (item.type === 'category') {
            url = 'category-details.php?id=' + item.id;
        } else if (item.type === 'top_category') {
            url = 'top-category-details.php?id=' + item.id;
        } else if (item.type === 'boutique') {
            url = 'boutique-details.php?id=' + item.id;
        }

        // Labels pour les types
        const typeLabels = {
            'product': 'Produit',
            'sub_category': 'Sous-catégorie',
            'category': 'Catégorie',
            'top_category': 'Top Catégorie',
            'boutique': 'Boutique'
        };

        const label = item.label || item.value || '';
        const typeLabel = typeLabels[item.type] || item.type;
        
        // Construction du HTML moderne
        const html = '<div>' +
            '<a href="' + url + '">' +
                image +
                '<div class="autocomplete-content">' +
                    '<span class="autocomplete-label">' + label + '</span>' +
                    '<span class="autocomplete-type">' + typeLabel + '</span>' +
                '</div>' +
                '<span class="type-badge type-' + item.type + '">' + typeLabel + '</span>' +
                '<span class="autocomplete-icon">→</span>' +
            '</a>' +
        '</div>';
        
        return $("<li>").append(html).appendTo(ul);
    };
    }

    // If autocomplete is ready, init immediately; otherwise try to load jQuery UI dynamically
    if (typeof $.fn.autocomplete === 'function') {
        initAutocomplete();
    } else {
        console.warn('jQuery UI not present; attempting to load dynamically');
        // ensure CSS is present
        if (!document.querySelector('link[href*="jquery-ui"]')) {
            var link = document.createElement('link'); link.rel = 'stylesheet'; link.href = 'https://code.jquery.com/ui/1.12.1/themes/base/jquery-ui.css'; document.head.appendChild(link);
        }
        $.getScript('https://code.jquery.com/ui/1.12.1/jquery-ui.min.js')
          .done(function(){ console.log('jQuery UI loaded dynamically'); initAutocomplete(); })
          .fail(function(){ console.error('Failed to load jQuery UI dynamically'); });
    }

});

    </script>
</body>
</html>
        
        <form id="searchForm" action="search-results.php" method="GET" class="header-search hs-expanded hs-round bg-white br-xs d-md-flex input-wrapper mr-4 ml-4">

          <input type="text" id="q" name="keyword" class="search-field form-control text-light border-no" placeholder="Que cherchez vous......">

          <button class="btn btn-search border-no" type="submit"><i class="w-icon-search"></i></button>
        </form>