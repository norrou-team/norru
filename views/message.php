<?php require('partials/headers_.php'); ?>
<?php require('redirection.php'); ?>
<!-- ======================= -->
<!-- MAIN CHAT LAYOUT -->
<!-- ======================= -->
<?php
$store_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$cust_id  = $_SESSION['customer']['cust_id'] ?? 0;
$send_id  = isset($_GET['send']) ? (int)$_GET['send'] : 0;

if (!$store_id) die("ID boutique invalide");
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chat System Pro - High End</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    
    <style>
        /* ============================================== */
        /* === 1. CONFIGURATION & VARIABLES (ISOLATION) === */
        /* ============================================== */
        :root {
            /* Palette Sophistiquée */
            --gc-bg-app: #ffffff;
            --gc-bg-sidebar: #f8f9fa;
            --gc-primary: #0b57d0;      /* Bleu Gemini */
            --gc-primary-light: #e8f0fe;
            --gc-text-main: #1e1e1e;
            --gc-text-muted: #757575;
            --gc-border: #e0e0e0;
            
            /* Bulles de chat */
            --gc-msg-in-bg: #f2f2f2;
            --gc-msg-out-bg: #0b57d0;   /* Message sortant bleu */
            --gc-msg-out-text: #ffffff;
            
            /* Effets */
            --gc-shadow-sm: 0 1px 2px rgba(0,0,0,0.05);
            --gc-shadow-float: 0 4px 12px rgba(0,0,0,0.08);
            --gc-glass: rgba(255, 255, 255, 0.85);
            --gc-blur: blur(12px);
            --gc-radius-pill: 999px;
            --gc-radius-card: 20px;
            
            /* Animation */
            --gc-transition: all 0.3s cubic-bezier(0.25, 0.8, 0.25, 1);
        }

        /* Reset Isolé */
        #gc-interface-root {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            box-sizing: border-box;
            width: 100%;
            height: 100vh;
            display: flex;
            overflow: hidden;
            background-color: var(--gc-bg-app);
            color: var(--gc-text-main);
            position: relative;
        }

        #gc-interface-root * { box-sizing: border-box; outline: none; -webkit-tap-highlight-color: transparent; }

        /* Custom Scrollbar (Très élégant) */
        .gc-chat-list::-webkit-scrollbar, .gc-messages-wrapper::-webkit-scrollbar { width: 6px; }
        .gc-chat-list::-webkit-scrollbar-track, .gc-messages-wrapper::-webkit-scrollbar-track { background: transparent; }
        .gc-chat-list::-webkit-scrollbar-thumb, .gc-messages-wrapper::-webkit-scrollbar-thumb { background-color: rgba(0,0,0,0.1); border-radius: 10px; }
        .gc-chat-list:hover::-webkit-scrollbar-thumb, .gc-messages-wrapper:hover::-webkit-scrollbar-thumb { background-color: rgba(0,0,0,0.2); }

        /* ============================================== */
        /* === 2. SIDEBAR (MODERNE & ÉPURÉE) === */
        /* ============================================== */
        .gc-sidebar {
            width: 340px;
            background-color: var(--gc-bg-sidebar);
            display: flex;
            flex-direction: column;
            border-right: 1px solid var(--gc-border);
            flex-shrink: 0;
            z-index: 20;
            transition: transform 0.4s cubic-bezier(0.16, 1, 0.3, 1);
        }

        .gc-sidebar-header { padding: 24px 20px 10px 20px; }

        .gc-sidebar-title {
            font-size: 22px;
            font-weight: 600;
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .gc-icon-btn {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            color: var(--gc-text-main);
            transition: var(--gc-transition);
        }
        .gc-icon-btn:hover { background-color: rgba(0,0,0,0.05); }

        /* Recherche */
        .gc-search-wrapper { position: relative; margin-bottom: 10px; }
        .gc-search-input {
            width: 100%;
            background: #fff;
            border: 1px solid transparent;
            padding: 12px 40px 12px 16px;
            border-radius: 12px;
            font-size: 14px;
            color: var(--gc-text-main);
            box-shadow: var(--gc-shadow-sm);
            transition: var(--gc-transition);
        }
        .gc-search-input:focus {
            box-shadow: 0 0 0 2px rgba(11, 87, 208, 0.2);
            border-color: var(--gc-primary);
        }
        .gc-search-icon { position: absolute; right: 15px; top: 50%; transform: translateY(-50%); color: var(--gc-text-muted); pointer-events: none; }

        /* Liste */
        .gc-chat-list { flex: 1; overflow-y: auto; padding: 10px; }
        
        .gc-chat-item {
            display: flex;
            align-items: center;
            padding: 12px;
            margin-bottom: 4px;
            border-radius: 12px;
            cursor: pointer;
            transition: all 0.2s ease;
            border: 1px solid transparent;
        }
        .gc-chat-item:hover { background-color: #e9eef6; }
        .gc-chat-item.active { background-color: var(--gc-primary-light); border-color: rgba(11, 87, 208, 0.1); }
        .gc-chat-item.active .gc-name { color: var(--gc-primary); font-weight: 600; }

        .gc-avatar-wrapper { position: relative; margin-right: 14px; }
        .gc-avatar {
            width: 44px;
            height: 44px;
            border-radius: 50%;
            display: flex;
            justify-content: center;
            align-items: center;
            color: #fff;
            font-weight: 600;
            font-size: 15px;
            box-shadow: inset 0 0 0 1px rgba(0,0,0,0.05);
        }
        /* Status Dot */
        .gc-status-dot {
            position: absolute;
            bottom: 2px;
            right: 0;
            width: 12px;
            height: 12px;
            background: #22c55e;
            border: 2px solid var(--gc-bg-sidebar);
            border-radius: 50%;
        }
        .gc-chat-item:hover .gc-status-dot { border-color: #e9eef6; }
        .gc-chat-item.active .gc-status-dot { border-color: var(--gc-primary-light); }

        .gc-avatar-blue { background: linear-gradient(135deg, #4285f4, #34a853); }
        .gc-avatar-orange { background: linear-gradient(135deg, #fa7b17, #fbbc04); }
        .gc-avatar-purple { background: linear-gradient(135deg, #a142f4, #ea4335); }

        .gc-chat-info { flex: 1; min-width: 0; }
        .gc-name { font-size: 15px; font-weight: 500; margin-bottom: 4px; color: var(--gc-text-main); }
        .gc-last-msg { font-size: 13px; color: var(--gc-text-muted); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        
        .gc-meta { display: flex; flex-direction: column; align-items: flex-end; margin-left: 10px; }
        .gc-time { font-size: 11px; color: var(--gc-text-muted); font-weight: 500; }
        .gc-badge {
            background: var(--gc-primary); color: white;
            font-size: 10px; font-weight: 700;
            padding: 2px 7px; border-radius: 10px; margin-top: 6px;
            box-shadow: 0 2px 4px rgba(11, 87, 208, 0.3);
        }

        /* ============================================== */
        /* === 3. MAIN AREA (CHAT) === */
        /* ============================================== */
        .gc-main-area {
            flex: 1;
            display: flex;
            flex-direction: column;
            background-color: #fff;
            position: relative;
            background-image: 
                radial-gradient(circle at 50% 50%, rgba(11, 87, 208, 0.03) 0%, transparent 50%);
        }

        /* Header "Glassmorphism" */
        .gc-chat-header {
            height: 72px;
            display: flex;
            align-items: center;
            padding: 0 24px;
            background: rgba(255, 255, 255, 0.85);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border-bottom: 1px solid rgba(0,0,0,0.06);
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            z-index: 10;
        }

        .gc-header-info { flex: 1; display: flex; flex-direction: column; justify-content: center; margin-left: 10px;}
        .gc-header-name { font-size: 16px; font-weight: 600; color: var(--gc-text-main); }
        .gc-header-status { font-size: 12px; color: #22c55e; display: flex; align-items: center; gap: 4px; font-weight: 500; }
        .gc-header-status::before { content:''; width: 6px; height: 6px; background: currentColor; border-radius: 50%; }

        .gc-mobile-back { display: none; font-size: 20px; color: var(--gc-text-main); cursor: pointer; padding: 8px; margin-right: 5px; }

        /* Outils */
        .gc-header-tools { display: flex; gap: 8px; }
        .gc-tool-btn {
            background: transparent; border: none;
            width: 40px; height: 40px; border-radius: 50%;
            color: var(--gc-text-muted); cursor: pointer;
            transition: all 0.2s; display: flex; align-items: center; justify-content: center; font-size: 18px;
        }
        .gc-tool-btn:hover { background: #f0f0f0; color: var(--gc-primary); }

        /* ============================================== */
        /* === 4. MESSAGES (ANIMATIONS & STYLE) === */
        /* ============================================== */
        .gc-messages-wrapper {
            flex: 1;
            padding: 90px 20px 100px 20px; /* Padding pour header et footer */
            overflow-y: auto;
            display: flex;
            flex-direction: column;
            gap: 20px;
            scroll-behavior: smooth;
        }

        .gc-date-separator {
            align-self: center;
            font-size: 11px;
            font-weight: 600;
            color: var(--gc-text-muted);
            background: #f0f0f0;
            padding: 4px 12px;
            border-radius: 12px;
            margin: 10px 0;
            opacity: 0.8;
        }

        .gc-msg {
            display: flex;
            max-width: 70%;
            animation: gcSlideUp 0.3s ease-out forwards;
            opacity: 0;
            transform: translateY(10px);
        }
        @keyframes gcSlideUp { to { opacity: 1; transform: translateY(0); } }

        .gc-msg-in { align-self: flex-start; }
        .gc-msg-out { align-self: flex-end; justify-content: flex-end; }

        .gc-bubble {
            padding: 12px 18px;
            border-radius: 18px;
            font-size: 15px;
            line-height: 1.5;
            position: relative;
            box-shadow: 0 1px 2px rgba(0,0,0,0.06);
            transition: transform 0.2s;
        }
        .gc-bubble:hover { transform: translateY(-1px); }

        /* Style Entrant */
        .gc-msg-in .gc-bubble {
            background-color: var(--gc-msg-in-bg);
            color: var(--gc-text-main);
            border-bottom-left-radius: 4px;
        }

        /* Style Sortant */
        .gc-msg-out .gc-bubble {
            background-color: var(--gc-msg-out-bg);
            color: var(--gc-msg-out-text);
            border-bottom-right-radius: 4px;
            box-shadow: 0 4px 10px rgba(11, 87, 208, 0.25); /* Ombre colorée */
        }
        
        .gc-timestamp {
            font-size: 10px;
            display: block;
            margin-top: 4px;
            text-align: right;
            opacity: 0.7;
        }
        .gc-msg-out .gc-timestamp { color: rgba(255,255,255,0.8); }
        .gc-check { margin-left: 4px; font-size: 11px; }

        /* Media */
        .gc-bubble-media { padding: 5px; background: #fff; border: 1px solid #eee; }
        .gc-bubble-media img { display: block; width: 100%; border-radius: 14px; cursor: pointer; transition: opacity 0.2s;}
        .gc-bubble-media img:hover { opacity: 0.9; }

        /* Audio */
        .gc-bubble-audio { display: flex; align-items: center; gap: 12px; padding: 12px 16px; min-width: 240px; }
        .gc-play-btn {
            border: none; background: #fff; width: 36px; height: 36px;
            border-radius: 50%; cursor: pointer; color: var(--gc-primary);
            display: flex; align-items: center; justify-content: center;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1); transition: transform 0.2s;
        }
        .gc-play-btn:active { transform: scale(0.9); }
        .gc-waveform { height: 4px; flex: 1; background: rgba(255,255,255,0.3); border-radius: 2px; position: relative; overflow: hidden; }
        .gc-waveform::after { content:''; position: absolute; left: 0; top: 0; height: 100%; width: 60%; background: #fff; border-radius: 2px; }

        /* Indicateur de frappe */
        .gc-typing {
            display: none; align-self: flex-start; margin-left: 20px; margin-bottom: 20px;
            background: #f2f2f2; padding: 10px 15px; border-radius: 18px; border-bottom-left-radius: 4px;
        }
        .gc-dot { width: 8px; height: 8px; background: #999; border-radius: 50%; display: inline-block; animation: gcBounce 1.4s infinite ease-in-out both; margin: 0 2px;}
        .gc-dot:nth-child(1) { animation-delay: -0.32s; }
        .gc-dot:nth-child(2) { animation-delay: -0.16s; }
        @keyframes gcBounce { 0%, 80%, 100% { transform: scale(0); } 40% { transform: scale(1); } }


        /* ============================================== */
        /* === 5. INPUT ZONE (GEMINI STYLE) === */
        /* ============================================== */
        .gc-input-zone {
            position: absolute;
            bottom: 0; left: 0; right: 0;
            padding: 20px 24px 24px 24px;
            background: linear-gradient(to top, #fff 60%, rgba(255,255,255,0) 100%);
            z-index: 10;
        }

        .gc-input-container {
            max-width: 800px;
            margin: 0 auto;
            background: #f0f4f9;
            border-radius: 30px;
            display: flex;
            align-items: center;
            padding: 8px;
            box-shadow: 0 2px 6px rgba(0,0,0,0.05);
            border: 1px solid transparent;
            transition: all 0.3s ease;
        }
        
        .gc-input-container:focus-within {
            background: #fff;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
            border-color: #d0d7de;
        }

        .gc-attach-btn {
            width: 40px; height: 40px; border-radius: 50%;
            border: none; background: #e0e9f8; color: #0b57d0;
            font-size: 16px; cursor: pointer; margin-right: 8px;
            transition: transform 0.2s; flex-shrink: 0;
            display: flex; align-items: center; justify-content: center;
        }
        .gc-attach-btn:hover { transform: rotate(90deg); }

        .gc-text-input {
            flex: 1;
            border: none;
            background: transparent;
            font-size: 16px;
            max-height: 100px;
            padding: 10px 5px;
            color: var(--gc-text-main);
            font-family: inherit;
        }
        .gc-text-input::placeholder { color: #888; }

        .gc-actions-right { display: flex; align-items: center; gap: 4px; }
        
        .gc-icon-action {
            width: 40px; height: 40px;
            border: none; background: transparent;
            color: var(--gc-text-muted);
            border-radius: 50%; cursor: pointer; font-size: 18px;
            transition: all 0.2s; display: flex; align-items: center; justify-content: center;
        }
        .gc-icon-action:hover { background: #e0e0e0; color: var(--gc-text-main); }
        
        .gc-send-btn {
            color: var(--gc-primary);
            transform: scale(0.9); opacity: 0.8;
        }
        .gc-text-input:not(:placeholder-shown) ~ .gc-actions-right .gc-send-btn {
            transform: scale(1); opacity: 1; background: #e0e9f8;
        }

        /* ============================================== */
        /* === 6. RESPONSIVE === */
        /* ============================================== */
        @media (max-width: 768px) {
            .gc-sidebar { position: absolute; height: 100%; width: 100%; transform: translateX(0); }
            .gc-main-area { position: absolute; height: 100%; width: 100%; transform: translateX(100%); transition: transform 0.3s cubic-bezier(0.4, 0, 0.2, 1); z-index: 50; }
            
            /* État Conversation Ouverte */
            #gc-interface-root.gc-view-conversation .gc-sidebar { transform: translateX(-20%); opacity: 0; pointer-events: none;}
            #gc-interface-root.gc-view-conversation .gc-main-area { transform: translateX(0); }
            
            .gc-mobile-back { display: block; }
            .gc-input-zone { padding: 10px 15px 15px 15px; }
            .gc-sidebar-header { padding-top: 15px; }
        }

        /* ============================================================ */
/* === PATCH CSS : ADAPTATION POUR LE JAVASCRIPT DYNAMIQUE === */
/* ============================================================ */

/* 1. ADAPTATION LISTE CONTACTS (JS: .contact-item -> CSS: .gc-chat-item) */
.contact-item {
    display: flex;
    align-items: center;
    padding: 12px;
    margin-bottom: 4px;
    border-radius: 12px;
    cursor: pointer;
    transition: all 0.2s ease;
    border: 1px solid transparent;
}
.contact-item:hover { background-color: #e9eef6; }
.contact-item.active { 
    background-color: var(--gc-primary-light, #e8f0fe); 
    border-color: rgba(11, 87, 208, 0.1); 
}

/* Éléments internes du contact */
.contact-item .profile-picture img {
    width: 44px; height: 44px; border-radius: 50%; object-fit: cover;
    box-shadow: inset 0 0 0 1px rgba(0,0,0,0.1); margin-right: 14px;
}
.contact-item .content { flex: 1; min-width: 0; }
.contact-item .top-line { display: flex; justify-content: space-between; align-items: center; margin-bottom: 4px; }
.contact-item .title { font-size: 15px; font-weight: 600; color: #1e1e1e; }
.contact-item.active .title { color: #0b57d0; }
.contact-item .subtitle { font-size: 13px; color: #757575; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; margin: 0; }
.contact-item .timestamp { font-size: 11px; color: #999; text-align: right; display: block; margin-top: 2px;}
.badge-unread {
    background: #0b57d0; color: white; font-size: 10px; font-weight: 700;
    padding: 2px 7px; border-radius: 10px; margin-left: 5px;
}

/* 2. ADAPTATION MESSAGES (JS: .message.sent/received -> CSS: .gc-msg) */
.message {
    display: flex;
    max-width: 75%;
    margin-bottom: 12px;
    animation: gcFadeIn 0.3s ease-out;
}
@keyframes gcFadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }

/* Message Envoyé (Moi) */
.message.sent {
    align-self: flex-end;
    justify-content: flex-end;
}
.message.sent .msg-bubble {
    background-color: #0b57d0; /* Bleu Gemini */
    color: white;
    border-radius: 18px;
    border-bottom-right-radius: 4px;
    box-shadow: 0 4px 10px rgba(11, 87, 208, 0.25);
}
.message.sent .time { color: rgba(255,255,255,0.8); }

/* Message Reçu (Client) */
.message.received {
    align-self: flex-start;
}
.message.received .msg-bubble {
    background-color: #f2f2f2;
    color: #1e1e1e;
    border-radius: 18px;
    border-bottom-left-radius: 4px;
}
.message.received .time { color: #757575; }

/* Bulle commune */
.msg-bubble {
    padding: 12px 16px;
    font-size: 15px;
    line-height: 1.5;
    position: relative;
    max-width: 100%;
    word-wrap: break-word;
}

/* Métadonnées message */
.msg-meta {
    display: flex;
    align-items: center;
    justify-content: flex-end;
    gap: 5px;
    margin-top: 4px;
    font-size: 11px;
}
.msg-opts-btn {
    position: absolute; top: 5px; right: 5px;
    background: transparent; border: none; color: inherit; opacity: 0; cursor: pointer;
}
.msg-bubble:hover .msg-opts-btn { opacity: 0.7; }

/* 3. ADAPTATION MEDIAS & PREVIEW */
.gc-preview-area {
    display: flex; gap: 10px; padding: 10px 24px;
    overflow-x: auto; background: rgba(255,255,255,0.8);
    position: absolute; bottom: 80px; left: 0; right: 0;
    backdrop-filter: blur(5px); z-index: 5;
}
.preview-item { position: relative; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
.preview-item img, .preview-item video { max-height: 80px; display: block; }
.preview-item .remove-btn {
    position: absolute; top: 0; right: 0; background: rgba(0,0,0,0.5);
    color: white; width: 20px; height: 20px; text-align: center; cursor: pointer; line-height: 20px;
}

/* Media Grid dans le chat */
.media-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(100px, 1fr)); gap: 5px; margin-bottom: 5px; }
.media-item img, .media-item video { width: 100%; border-radius: 12px; cursor: pointer; transition: transform 0.2s; }
.media-item img:hover { transform: scale(1.02); }

/* Suggestions de recherche */
.search-suggestions {
    position: absolute; top: 100%; left: 0; right: 0;
    background: white; border: 1px solid #eee;
    border-radius: 12px; box-shadow: 0 10px 30px rgba(0,0,0,0.1);
    z-index: 50; display: none; max-height: 300px; overflow-y: auto;
}
.sugg-item { display: flex; align-items: center; padding: 10px; cursor: pointer; border-bottom: 1px solid #f9f9f9; }
.sugg-item:hover, .sugg-item.active { background: #f0f4f9; }
.sugg-item img { width: 32px; height: 32px; border-radius: 50%; margin-right: 10px; }
.sugg-title { font-weight: 600; font-size: 14px; }
.sugg-sub { font-size: 12px; color: #888; }

/* Menu Contextuel (Suppression) */
.context-menu {
    background: white; border-radius: 8px; box-shadow: 0 5px 20px rgba(0,0,0,0.15);
    position: absolute; z-index: 1000; overflow: hidden; animation: popIn 0.1s ease-out;
}
.menu-item { padding: 10px 20px; cursor: pointer; font-size: 14px; display: flex; align-items: center; gap: 10px; }
.menu-item:hover { background: #f5f5f5; }
.menu-item.text-danger { color: #d32f2f; }
.menu-item.text-danger:hover { background: #fee2e2; }

/* Lightbox */
.lightbox {
    position: fixed; top: 0; left: 0; width: 100%; height: 100%;
    background: rgba(0,0,0,0.9); z-index: 20000; display: flex;
    justify-content: center; align-items: center; opacity: 0; pointer-events: none; transition: opacity 0.3s;
}
.lightbox.active { opacity: 1; pointer-events: auto; }
.lightbox-content { max-width: 90%; max-height: 90%; border-radius: 8px; box-shadow: 0 0 20px rgba(0,0,0,0.5); }
.lightbox-close { position: absolute; top: 20px; right: 30px; color: white; font-size: 40px; cursor: pointer; }
    </style>
</head>
<body>

  <!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Messagerie Professionnelle</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    
    <link rel="stylesheet" href="styles.css">
</head>
<body>

    <div id="gc-interface-root">
        
        <div class="gc-sidebar">
            <div class="gc-sidebar-header">
                <div class="gc-sidebar-title">
                    <span>Messages</span>
                    <div style="display:flex; gap:10px;">
                        <div class="gc-icon-btn"><i class="fa-solid fa-sliders"></i></div>
                    </div>
                </div>
                
                <div class="gc-search-wrapper">
                    <input type="text" class="gc-search-input" id="searchInput" placeholder="Rechercher un client..." autocomplete="off">
                    <i class="fa-solid fa-magnifying-glass gc-search-icon"></i>
                    <div id="searchSuggestions" class="search-suggestions"></div>
                </div>
            </div>
            
            <ul class="gc-chat-list" id="contactsList">
                <div style="text-align:center; padding:20px; color:#999;">
                    <i class="fas fa-circle-notch fa-spin"></i> Chargement...
                </div>
            </ul>
        </div>

        <div class="gc-main-area">
            
            <div class="gc-chat-header">
                <i class="fa-solid fa-arrow-left gc-mobile-back" id="gc-back-btn"></i>
                
                <div class="gc-avatar-wrapper" style="margin-right: 15px;">
                    <img id="chatAvatar" src="https://via.placeholder.com/44" class="gc-avatar" style="object-fit:cover;">
                </div>

                <div class="gc-header-info">
                    <div class="gc-header-name" id="chatUsername">Sélectionnez une conversation</div>
                    <div class="gc-header-status" id="chatStatus"></div>
                </div>

                <div class="gc-header-tools">
                    <button class="gc-tool-btn"><i class="fa-solid fa-phone"></i></button>
                    <button class="gc-tool-btn"><i class="fa-solid fa-video"></i></button>
                    <button class="gc-tool-btn"><i class="fa-solid fa-ellipsis-vertical"></i></button>
                </div>
            </div>

            <div class="gc-messages-wrapper" id="chat-body">
                <div style="height:100%; display:flex; flex-direction:column; align-items:center; justify-content:center; color:#ccc; opacity:0.6;">
                    <i class="far fa-comments" style="font-size: 48px; margin-bottom:15px;"></i>
                    <p>Vos échanges apparaîtront ici</p>
                </div>
            </div>

            <div class="gc-typing" id="typingIndicator">
                <div class="gc-dot"></div><div class="gc-dot"></div><div class="gc-dot"></div>
            </div>

            <div id="previewContainer" class="gc-preview-area"></div>

            <div class="gc-input-zone">
                <div class="gc-input-container">
                    <button class="gc-attach-btn" id="attachBtn"><i class="fa-solid fa-plus"></i></button>
                    
                    <input type="file" id="fileInput" multiple style="display: none;">

                    <input type="text" class="gc-text-input" id="messageInput" placeholder="Écrire un message..." autocomplete="off">
                    
                    <div class="gc-actions-right">
                        <button class="gc-icon-action"><i class="fa-regular fa-face-smile"></i></button>
                        <button class="gc-icon-action gc-send-btn" id="sendBtn"><i class="fa-solid fa-paper-plane"></i></button>
                    </div>
                </div>
            </div>

        </div>
    </div>

    <script>
        // Variables injectées par PHP pour que le fichier JS externe fonctionne
        const PHP_CONFIG = {
            storeId: <?= isset($store_id) ? $store_id : 0 ?>, // ID de votre boutique (vendeur)
            sendId: <?= isset($_GET['send_id']) ? (int)$_GET['send_id'] : 'null' ?> // ID du client si on vient depuis "Contacter"
        };
    </script>

    <script src="chat_system_pro.js"></script> 

</body>
</html>

    <script>
        // Logique "Vivante" et encapsulée
        (function() {
            const root = document.getElementById('gc-interface-root');
            const input = document.getElementById('gc-message-input');
            const sendBtn = document.getElementById('gc-send-trigger');
            const scrollArea = document.getElementById('gc-scroll-area');
            const backBtn = document.getElementById('gc-back-btn');
            const typingIndicator = document.getElementById('gc-typing');
            
            // 1. Fonction pour envoyer un message
            function sendMessage() {
                const text = input.value.trim();
                if(!text) return;

                // Créer le HTML du message sortant
                const time = new Date().toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'});
                const msgHTML = `
                    <div class="gc-msg gc-msg-out">
                        <div class="gc-bubble">
                            ${text}
                            <span class="gc-timestamp">${time} <i class="fa-solid fa-check"></i></span>
                        </div>
                    </div>
                `;

                // Insérer avant l'indicateur de frappe
                typingIndicator.insertAdjacentHTML('beforebegin', msgHTML);
                input.value = '';
                scrollToBottom();

                // Simulation de réponse
                setTimeout(() => {
                    typingIndicator.style.display = 'block';
                    scrollToBottom();
                    
                    setTimeout(() => {
                        typingIndicator.style.display = 'none';
                        const replyHTML = `
                            <div class="gc-msg gc-msg-in">
                                <div class="gc-bubble">
                                    C'est noté ! Je regarde ça tout de suite. 👍
                                    <span class="gc-timestamp">${new Date().toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'})}</span>
                                </div>
                            </div>
                        `;
                        typingIndicator.insertAdjacentHTML('beforebegin', replyHTML);
                        scrollToBottom();
                    }, 2000); // 2 secondes de "frappe"

                }, 600);
            }

            // 2. Scroll automatique en bas
            function scrollToBottom() {
                scrollArea.scrollTop = scrollArea.scrollHeight;
            }

            // 3. Event Listeners
            sendBtn.addEventListener('click', sendMessage);
            input.addEventListener('keypress', (e) => {
                if(e.key === 'Enter') sendMessage();
            });

            // 4. Gestion Mobile
            window.openChat = function(name, status, element) {
                // Gestion visuelle active
                document.querySelectorAll('.gc-chat-item').forEach(i => i.classList.remove('active'));
                element.classList.add('active');
                
                // Update Header
                document.querySelector('.gc-header-name').innerText = name;
                document.querySelector('.gc-header-status').innerText = status;

                // Transition Mobile
                if(window.innerWidth <= 768) {
                    root.classList.add('gc-view-conversation');
                }
            };

            backBtn.addEventListener('click', () => {
                root.classList.remove('gc-view-conversation');
            });

        })();
    </script>
</body>
</html>








































































<script>
  /**
 * Chat System Logic - High Quality & Professional
 * Modularized for better maintainability and performance.
 */

document.addEventListener('DOMContentLoaded', () => {
    // --- Configuration & Constants ---
    const CONFIG = {
        storeId: <?= $store_id ?>,
        initialContactId: <?= $send_id ?>,
        endpoints: {
            getContacts: 'get_clients.php',
            getMessages: 'get_messages.php',
            sendMessage: 'send_message.php',
            markRead: 'mark_as_read.php',
            typingStatus: 'set_typing_status.php',
            getTypingStatus: 'get_typing_status.php',
            deleteMessage: 'ajax_delete_message.php', // Unified delete endpoint recommended
            deleteForMe: 'ajax_delete_message_for_me.php'
        },
        intervals: {
            pollMessages: 3000, // Poll every 3s
            pollTyping: 2000,
            updateStatus: 20000
        }
    };

    // --- State Management ---
    const state = {
        currentContactId: null,
        isTyping: false,
        typingTimeout: null,
        attachedFiles: [],
        messagesCache: '',
        lastScrollHeight: 0
    };

    // --- DOM Elements ---
    const UI = {
        searchInput: document.getElementById('searchInput'),
        contactsList: document.getElementById('contactsList'),
        chatBody: document.getElementById('chat-body'),
        messageInput: document.getElementById('messageInput'),
        sendBtn: document.getElementById('sendBtn'),
        typingIndicator: document.getElementById('typingIndicator'),
        attachBtn: document.getElementById('attachBtn'),
        fileInput: document.getElementById('fileInput'),
        previewContainer: document.getElementById('previewContainer'),
        chatUsername: document.getElementById('chatUsername'),
        chatAvatar: document.getElementById('chatAvatar'),
        suggestionsBox: document.getElementById('searchSuggestions')
    };

    // --- Utilities ---
    const Utils = {
        debounce: (fn, wait = 200) => {
            let t;
            return (...args) => {
                clearTimeout(t);
                t = setTimeout(() => fn(...args), wait);
            };
        },
        escapeHtml: (str) => {
            return String(str)
                .replace(/&/g, "&amp;")
                .replace(/</g, "&lt;")
                .replace(/>/g, "&gt;")
                .replace(/"/g, "&quot;")
                .replace(/'/g, "&#039;");
        },
        showToast: (message, type = 'info') => {
            let container = document.getElementById('toastContainer');
            if (!container) {
                container = document.createElement('div');
                container.id = 'toastContainer';
                Object.assign(container.style, {
                    position: 'fixed', right: '20px', bottom: '20px', zIndex: '20000', display: 'flex', flexDirection: 'column', gap: '10px'
                });
                document.body.appendChild(container);
            }
            const toast = document.createElement('div');
            toast.textContent = message;
            Object.assign(toast.style, {
                padding: '12px 16px', borderRadius: '8px', color: '#fff', boxShadow: '0 4px 14px rgba(0,0,0,0.15)',
                opacity: '0', transform: 'translateY(10px)', transition: 'all 0.3s ease', fontSize: '14px', fontWeight: '500'
            });
            
            if (type === 'success') toast.style.background = '#10B981'; // Emerald 500
            else if (type === 'error') toast.style.background = '#EF4444'; // Red 500
            else toast.style.background = '#374151'; // Gray 700

            container.appendChild(toast);
            
            // Animation
            requestAnimationFrame(() => {
                toast.style.opacity = '1';
                toast.style.transform = 'translateY(0)';
            });

            setTimeout(() => {
                toast.style.opacity = '0';
                toast.style.transform = 'translateY(10px)';
                setTimeout(() => toast.remove(), 300);
            }, 3500);
        }
    };

    // --- Feature: Search & Suggestions ---
    const Search = {
        init: () => {
            if (!UI.searchInput || !UI.contactsList) return;
            UI.searchInput.addEventListener('input', Search.handleInput);
            
            // Initial caching of original text for search reset
            Search.cacheOriginalText();
        },
        cacheOriginalText: () => {
            UI.contactsList.querySelectorAll('li.contact-item').forEach(li => {
                const title = li.querySelector('.title');
                const subtitle = li.querySelector('.subtitle');
                if (title && !title.dataset.orig) title.dataset.orig = title.textContent;
                if (subtitle && !subtitle.dataset.orig) subtitle.dataset.orig = subtitle.textContent;
            });
        },
        handleInput: Utils.debounce(() => {
            const term = (UI.searchInput.value || '').toLowerCase().trim();
            const items = Array.from(UI.contactsList.querySelectorAll('li.contact-item'));
            let matchCount = 0;

            // Remove previous "no result" message
            const noRes = UI.contactsList.querySelector('.no-result-msg');
            if(noRes) noRes.remove();

            items.forEach(li => {
                const titleEl = li.querySelector('.title');
                const subEl = li.querySelector('.subtitle');
                const name = (titleEl?.dataset.orig || '').toLowerCase();
                const msg = (subEl?.dataset.orig || '').toLowerCase();

                const isMatch = term === '' || name.includes(term) || msg.includes(term);

                if (isMatch) {
                    li.style.display = '';
                    // Simple highlighting logic could go here
                    matchCount++;
                } else {
                    li.style.display = 'none';
                }
            });

            if (matchCount === 0 && term !== '') {
                const msg = document.createElement('li');
                msg.className = 'no-result-msg';
                msg.innerHTML = `<div style="text-align:center; padding: 20px; color: #9CA3AF;">Aucun résultat trouvé</div>`;
                UI.contactsList.appendChild(msg);
            }
        }, 150)
    };

    // --- Feature: Contact Management ---
    const Contacts = {
        init: () => {
            Contacts.load();
            // Optional: Poll contacts list periodically if needed for new incoming messages
            // setInterval(Contacts.load, 15000); 
        },
        load: () => {
            fetch(CONFIG.endpoints.getContacts)
                .then(res => res.json())
                .then(data => {
                    UI.contactsList.innerHTML = ''; // Clear list (consider diffing for better performance in huge lists)
                    let activeLi = null;

                    data.forEach(c => {
                        const li = Contacts.createItem(c);
                        UI.contactsList.appendChild(li);

                        // If this is the active contact, mark it
                        if (state.currentContactId == c.boutique_id) {
                            li.classList.add('active');
                            activeLi = li;
                        }
                    });

                    // Handle initial load with ID from URL
                    if (CONFIG.initialContactId && !state.currentContactId) {
                        const targetLi = UI.contactsList.querySelector(`li[data-id="${CONFIG.initialContactId}"]`);
                        if (targetLi) {
                            targetLi.click();
                        } else {
                            // Create temp contact if not in list yet
                            const tempLi = Contacts.createItem({
                                boutique_id: CONFIG.initialContactId,
                                nom_boutique: `Vendeur #${CONFIG.initialContactId}`,
                                last_message: 'Nouvelle conversation',
                                created_at: new Date().toISOString(),
                                unread_count: 0
                            });
                            UI.contactsList.prepend(tempLi);
                            tempLi.click();
                        }
                    }
                    
                    // Re-init search cache
                    Search.cacheOriginalText();
                })
                .catch(err => console.error('Contacts load error:', err));
        },
        createItem: (c) => {
            const li = document.createElement('li');
            li.className = 'contact-item';
            li.dataset.id = c.boutique_id;
            
            const logo = c.logo ? `admin/uploads/boutique/${c.logo}` : 'assets/img/default-store.png'; // Use a valid default
            const date = c.created_at ? new Date(c.created_at).toLocaleDateString() : '';
            
            li.innerHTML = `
                <div class="profile-picture">
                    <img src="${logo}" alt="${Utils.escapeHtml(c.nom_boutique)}" onerror="this.src='https://via.placeholder.com/40(x40?text=Store'">
                </div>
                <div class="content">
                    <div class="top-line">
                        <span class="title">${Utils.escapeHtml(c.nom_boutique)}</span>
                        ${c.unread_count > 0 ? `<span class="badge-unread">${c.unread_count}</span>` : ''}
                    </div>
                    <p class="subtitle">${Utils.escapeHtml(c.last_message || '')}</p>
                    <small class="timestamp">${date}</small>
                </div>
            `;

            li.addEventListener('click', () => Chat.selectContact(c.boutique_id, c.nom_boutique, logo, li));
            return li;
        }
    };

    // --- Feature: Chat Logic ---
    const Chat = {
        init: () => {
            // Bind inputs
            UI.messageInput.addEventListener('keydown', (e) => {
                if (e.key === 'Enter' && !e.shiftKey) {
                    e.preventDefault();
                    Chat.sendMessage();
                }
            });
            UI.sendBtn.addEventListener('click', Chat.sendMessage);
            
            // Attachments
            UI.attachBtn.addEventListener('click', () => UI.fileInput.click());
            UI.fileInput.addEventListener('change', Chat.handleFileSelect);

            // Typing status
            UI.messageInput.addEventListener('input', Chat.handleTyping);

            // Polling
            setInterval(() => {
                if (state.currentContactId) {
                    Chat.loadMessages(state.currentContactId);
                    Chat.checkTypingStatus();
                }
            }, CONFIG.intervals.pollMessages);
        },
        selectContact: (id, name, logo, liElement) => {
            state.currentContactId = id;
            
            // UI Updates
            document.querySelectorAll('.contact-item').forEach(el => el.classList.remove('active'));
            if(liElement) liElement.classList.add('active');
            
            UI.chatUsername.textContent = name;
            if (logo && UI.chatAvatar) {
                // If it's an icon, replace with img, or update src
                if(UI.chatAvatar.tagName === 'IMG') UI.chatAvatar.src = logo;
                else {
                    const newImg = document.createElement('img');
                    newImg.id = 'chatAvatar';
                    newImg.className = 'store-logo';
                    newImg.src = logo;
                    UI.chatAvatar.replaceWith(newImg);
                    UI.chatAvatar = newImg; // Update ref
                }
            }

            // Remove badge
            const badge = liElement.querySelector('.badge-unread');
            if(badge) badge.remove();

            // Load Data
            Chat.loadMessages(id, true);
            Chat.markAsRead(id);
            
            // Focus input
            UI.messageInput.focus();
            
            // Reset mobile view state if needed (e.g., remove 'hidden' class from chat area)
        },
        loadMessages: (clientId, forceScroll = false) => {
            if (!clientId) return;

            fetch(`${CONFIG.endpoints.getMessages}?store_id=${CONFIG.storeId}&client_id=${clientId}`)
                .then(res => res.json())
                .then(data => {
                    Chat.renderMessages(data, forceScroll);
                })
                .catch(err => console.error('Message load error', err));
        },
        renderMessages: (messages, forceScroll) => {
            // Simple checksum or length check could optimize this to avoid re-rendering if no changes
            // For now, we rebuild. In a React/Vue app, virtual DOM handles this.
            
            if (!messages || messages.length === 0) {
                if (state.messagesCache !== 'empty') {
                    UI.chatBody.innerHTML = `<div class="empty-chat-placeholder">Commencez la conversation...</div>`;
                    state.messagesCache = 'empty';
                }
                return;
            }

            // Construct HTML string
            let html = '';
            let lastDate = '';

            messages.forEach(m => {
                const date = new Date(m.created_at);
                const dateStr = date.toLocaleDateString('fr-FR', { weekday: 'long', day: 'numeric', month: 'long' });
                
                if (dateStr !== lastDate) {
                    html += `<div class="date-separator"><span>${dateStr}</span></div>`;
                    lastDate = dateStr;
                }

                const isSender = m.sender_id == CONFIG.storeId;
                const msgClass = isSender ? 'sent' : 'received';
                const timeStr = date.toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit' });
                
                // Media handling
                let mediaHtml = Chat.renderMedia(m.media);
                
                // Content
                const content = m.message === 'Ce message a été supprimé' 
                    ? `<span class="deleted-msg"><i class="fas fa-ban"></i> Message supprimé</span>` 
                    : Utils.escapeHtml(m.message);

                html += `
                    <div class="message ${msgClass}" id="msg-${m.msg_id}">
                        <div class="msg-bubble">
                            ${!isSender && (m.message !== 'Ce message a été supprimé') ? 
                                `<button class="msg-opts-btn" onclick="Chat.showActions(event, ${m.msg_id}, ${isSender}, ${m.message === 'Ce message a été supprimé'})"><i class="fas fa-chevron-down"></i></button>` 
                                : ''}
                            ${isSender && (m.message !== 'Ce message a été supprimé') ? 
                                `<button class="msg-opts-btn" onclick="Chat.showActions(event, ${m.msg_id}, ${isSender}, ${m.message === 'Ce message a été supprimé'})"><i class="fas fa-chevron-down"></i></button>` 
                                : ''}
                            
                            ${mediaHtml}
                            ${content ? `<div class="msg-text">${content}</div>` : ''}
                            <div class="msg-meta">
                                <span class="time">${timeStr}</span>
                                ${isSender ? `<i class="fas fa-check-double read-status"></i>` : ''}
                            </div>
                        </div>
                    </div>
                `;
            });

            // Update DOM only if changed (rough check)
            // Ideally, compare a hash of the data. 
            // Here we check if HTML length changed significantly or force flag is true
            // To prevent jitter, we only update if content is different.
            if (UI.chatBody.innerHTML !== html) {
                const wasAtBottom = (UI.chatBody.scrollHeight - UI.chatBody.scrollTop === UI.chatBody.clientHeight);
                
                UI.chatBody.innerHTML = html;
                
                if (forceScroll || wasAtBottom) {
                    Chat.scrollToBottom();
                }
            }
        },
        renderMedia: (mediaJson) => {
            if (!mediaJson) return '';
            try {
                const files = JSON.parse(mediaJson);
                if (!Array.isArray(files) || files.length === 0) return '';

                let html = '<div class="media-grid">';
                files.forEach(file => {
                    const ext = file.split('.').pop().toLowerCase();
                    if (['jpg', 'jpeg', 'png', 'gif', 'webp'].includes(ext)) {
                        html += `<div class="media-item"><img src="${file}" onclick="Chat.openLightbox('${file}', 'image')" loading="lazy"></div>`;
                    } else if (['mp4', 'webm'].includes(ext)) {
                        html += `<div class="media-item"><video src="${file}" controls></video></div>`;
                    } else {
                        html += `<div class="media-item file-link"><a href="${file}" target="_blank"><i class="fas fa-file-download"></i> Télécharger fichier</a></div>`;
                    }
                });
                html += '</div>';
                return html;
            } catch (e) {
                console.error('Media parse error', e);
                return '';
            }
        },
        sendMessage: () => {
            const text = UI.messageInput.value.trim();
            if ((!text && state.attachedFiles.length === 0) || !state.currentContactId) return;

            const formData = new FormData();
            formData.append('boutique_id', CONFIG.storeId);
            formData.append('cust_id', state.currentContactId);
            formData.append('message', text);
            
            state.attachedFiles.forEach(file => formData.append('files[]', file));

            // Optimistic UI Update (Optional: Add message immediately with "sending" state)
            // ...

            // Clear Input
            UI.messageInput.value = '';
            UI.messageInput.style.height = 'auto'; // Reset height if auto-expanding
            state.attachedFiles = [];
            UI.previewContainer.innerHTML = '';
            UI.fileInput.value = '';

            fetch(CONFIG.endpoints.sendMessage, { method: 'POST', body: formData })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        Chat.loadMessages(state.currentContactId, true);
                    } else {
                        Utils.showToast(data.error || "Erreur d'envoi", 'error');
                    }
                })
                .catch(() => Utils.showToast("Erreur réseau", 'error'));
        },
        handleFileSelect: (e) => {
            const files = Array.from(e.target.files);
            state.attachedFiles = [...state.attachedFiles, ...files];
            
            UI.previewContainer.innerHTML = '';
            state.attachedFiles.forEach((file, index) => {
                const reader = new FileReader();
                reader.onload = (ev) => {
                    const div = document.createElement('div');
                    div.className = 'preview-item';
                    
                    let content = '';
                    if (file.type.startsWith('image/')) {
                        content = `<img src="${ev.target.result}">`;
                    } else {
                        content = `<div class="file-icon"><i class="fas fa-file"></i></div>`;
                    }
                    
                    div.innerHTML = `
                        ${content}
                        <span class="remove-btn" onclick="Chat.removeAttachment(${index})">&times;</span>
                    `;
                    UI.previewContainer.appendChild(div);
                };
                reader.readAsDataURL(file);
            });
        },
        removeAttachment: (index) => {
            state.attachedFiles.splice(index, 1);
            // Re-render preview (simple way: clear and trigger change logic manually or extract render logic)
            // For simplicity, just clearing UI here. In prod, refactor render logic.
            const items = UI.previewContainer.querySelectorAll('.preview-item');
            if(items[index]) items[index].remove();
        },
        handleTyping: () => {
            if (!state.isTyping) {
                state.isTyping = true;
                Chat.sendTypingStatus(true);
            }
            clearTimeout(state.typingTimeout);
            state.typingTimeout = setTimeout(() => {
                state.isTyping = false;
                Chat.sendTypingStatus(false);
            }, 2000);
        },
        sendTypingStatus: (isTyping) => {
            if (!state.currentContactId) return;
            fetch(CONFIG.endpoints.typingStatus, {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `is_typing=${isTyping ? 1 : 0}&contact_id=${state.currentContactId}`
            });
        },
        checkTypingStatus: () => {
            if (!state.currentContactId) return;
            fetch(`${CONFIG.endpoints.getTypingStatus}?contact_id=${state.currentContactId}`)
                .then(res => res.json())
                .then(data => {
                    if (data.is_typing) {
                        UI.typingIndicator.classList.add('visible');
                        Chat.scrollToBottom();
                    } else {
                        UI.typingIndicator.classList.remove('visible');
                    }
                })
                .catch(() => {});
        },
        markAsRead: (clientId) => {
            fetch(CONFIG.endpoints.markRead, {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: `store_id=${CONFIG.storeId}&client_id=${clientId}`
            });
        },
        scrollToBottom: () => {
            UI.chatBody.scrollTop = UI.chatBody.scrollHeight;
        },
        // --- Actions Menu (Contextual) ---
        showActions: (e, msgId, isSender, isDeleted) => {
            e.stopPropagation();
            // Remove existing menu
            const existing = document.getElementById('msgContextMenu');
            if (existing) existing.remove();

            const menu = document.createElement('div');
            menu.id = 'msgContextMenu';
            menu.className = 'context-menu';
            
            let options = '';
            
            // Option: Delete for me (Always available usually)
            options += `<div class="menu-item" onclick="Chat.performAction('deleteForMe', ${msgId})"><i class="fas fa-eraser"></i> Supprimer pour moi</div>`;
            
            // Option: Delete for everyone (Only if sender and not already deleted)
            if (isSender && !isDeleted) {
                options += `<div class="menu-item" onclick="Chat.performAction('deleteForAll', ${msgId})"><i class="fas fa-trash-alt"></i> Supprimer pour tous</div>`;
            }
            
            // Option: Delete Forever (Only if sender)
            if (isSender) {
                 options += `<div class="menu-item text-danger" onclick="Chat.performAction('deleteDef', ${msgId})"><i class="fas fa-times-circle"></i> Supprimer définitivement</div>`;
            }

            menu.innerHTML = options;
            
            // Positioning logic
            const rect = e.target.getBoundingClientRect();
            menu.style.top = `${rect.bottom + window.scrollY + 5}px`;
            // Align right if close to edge
            if (window.innerWidth - rect.left < 200) {
                menu.style.right = `${window.innerWidth - rect.right}px`;
            } else {
                menu.style.left = `${rect.left}px`;
            }

            document.body.appendChild(menu);

            // Close handler
            const closeHandler = () => {
                menu.remove();
                document.removeEventListener('click', closeHandler);
            };
            // Delay adding listener slightly to avoid immediate trigger
            setTimeout(() => document.addEventListener('click', closeHandler), 0);
        },
        performAction: (action, msgId) => {
            let endpoint = '';
            let body = `msg_id=${msgId}`;

            if (action === 'deleteForMe') {
                endpoint = CONFIG.endpoints.deleteForMe;
            } else if (action === 'deleteForAll') {
                if(!confirm('Voulez-vous supprimer ce message pour tout le monde ?')) return;
                endpoint = CONFIG.endpoints.deleteMessage;
                body += '&soft=1';
            } else if (action === 'deleteDef') {
                if(!confirm('Cette action est irréversible. Continuer ?')) return;
                endpoint = CONFIG.endpoints.deleteMessage;
                body += '&hard=1';
            }

            fetch(endpoint, {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: body
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    Utils.showToast('Action effectuée', 'success');
                    Chat.loadMessages(state.currentContactId); // Refresh to show change
                } else {
                    Utils.showToast(data.error || 'Erreur', 'error');
                }
            })
            .catch(() => Utils.showToast('Erreur serveur', 'error'));
        },
        // --- Lightbox ---
        openLightbox: (src, type) => {
            const lightbox = document.createElement('div');
            lightbox.id = 'lightbox-overlay';
            lightbox.className = 'lightbox active';
            
            const content = type === 'image' 
                ? `<img src="${src}" class="lightbox-content">`
                : `<video src="${src}" controls autoplay class="lightbox-content"></video>`;
            
            lightbox.innerHTML = `
                <span class="lightbox-close">&times;</span>
                ${content}
            `;
            
            lightbox.querySelector('.lightbox-close').onclick = () => lightbox.remove();
            lightbox.onclick = (e) => { if(e.target === lightbox) lightbox.remove(); };
            
            document.body.appendChild(lightbox);
        }
    };

    // --- Global Access (For onclick in HTML strings) ---
    window.Chat = {
        showActions: Chat.showActions,
        performAction: Chat.performAction,
        openLightbox: Chat.openLightbox,
        removeAttachment: Chat.removeAttachment
    };

    // --- Initialization ---
    Search.init();
    Contacts.init();
    Chat.init();
});
</script>



</body>
</html>




         <?php  require('partials/footer.php');?>
         <!-- Plugin JS File -->
    <script src="assets/vendor/jquery/jquery.min.js"></script>
    <script src="assets/vendor/jquery.plugin/jquery.plugin.min.js"></script>
    <script src="assets/vendor/sticky/sticky.min.js"></script>
    <script src="assets/vendor/imagesloaded/imagesloaded.pkgd.min.js"></script>
    <script src="assets/vendor/jquery.countdown/jquery.countdown.min.js"></script>
    <script src="assets/vendor/swiper/swiper-bundle.min.js"></script>
    <script src="assets/vendor/magnific-popup/jquery.magnific-popup.min.js"></script>
    <script src="assets/vendor/jquery.gmap/jquery.gmap.min.js"></script>

    <!-- Main JS -->
    <script src="assets/js/main.min.js"></script>

    <script src="https://maps.googleapis.com/maps/api/js?key="></script>
    <script>

        /*
        Map Settings

            Find the Latitude and Longitude of your address:
                - https://www.latlong.net/
                - http://www.findlatitudeandlongitude.com/find-address-from-latitude-and-longitude/

        */

        // Map Markers
        var mapMarkers = [{
            address: "New York, NY 10017",
            html: "<strong>New York Office<\/strong><br>New York, NY 10017",
            popup: true
        }];

        // Map Initial Location
        var initLatitude = 40.75198;
        var initLongitude = -73.96978;

        // Map Extended Settings
        var mapSettings = {
            controls: {
                draggable: !window.Wolmart.isMobile,
                panControl: true,
                zoomControl: true,
                mapTypeControl: true,
                scaleControl: true,
                streetViewControl: true,
                overviewMapControl: true
            },
            scrollwheel: false,
            markers: mapMarkers,
            latitude: initLatitude,
            longitude: initLongitude,
            zoom: 11
        };

        var map = $('#googlemaps').gMap(mapSettings);

        // Map text-center At
        var mapCenterAt = function (options, e) {
            e.preventDefault();
            $('#googlemaps').gMap("centerAt", options);
        }

    </script>
</body>

</html>