<?php require_once('header.php'); ?>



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
        .gc-loading-msg { 
            display: block; 
            text-align: center; 
            padding: 20px; 
            color: #999; 
            list-style: none;
            will-change: contents;
        }
        .gc-loading-msg i { 
            display: inline-block; 
            vertical-align: middle;
            transform: translateZ(0);
            backface-visibility: hidden;
            will-change: transform;
        }
        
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

/* ============================================== */
/* === GC: High-end visual polish (overrides) === */
/* Small block — non-destructive enhancements that raise visual quality */
/* ============================================== */

/* App surface */
#gc-interface-root { background: linear-gradient(180deg, #ffffff 0%, #fbfdff 40%); }

/* Sidebar refinement */
.gc-sidebar { box-shadow: 0 6px 24px rgba(16,24,40,0.06); border-radius: 18px; overflow: hidden; }
.gc-sidebar-header { padding: 26px 22px 14px 22px; }
.gc-sidebar-title span { letter-spacing: -0.2px; }

/* Contact item */
.contact-item, .gc-chat-item {
    background: linear-gradient(180deg, transparent, rgba(11,87,208,0.01));
    border-radius: 14px;
    padding: 14px 12px;
    transition: transform 0.22s cubic-bezier(.2,.9,.3,1), box-shadow 0.22s;
}
.contact-item:hover, .gc-chat-item:hover { transform: translateY(-3px); box-shadow: 0 8px 22px rgba(16,24,40,0.06); }

.contact-item .profile-picture, .gc-avatar-wrapper { width: 52px; height: 52px; flex: 0 0 52px; }
.contact-item .profile-picture img, .gc-avatar { width: 52px; height: 52px; border-radius: 12px; object-fit: cover; box-shadow: 0 6px 18px rgba(11,87,208,0.08); }

.title, .gc-name { font-size: 15px; font-weight: 600; color: #0f1724; }
.subtitle, .gc-last-msg { color: #6b7280; font-size: 13px; }
.timestamp, .gc-time { color: #9ca3af; font-size: 12px; }

/* Unread badge */
.badge-unread, .gc-badge { background: linear-gradient(135deg, var(--gc-primary) 0%, #0a7ef0 100%); box-shadow: 0 6px 16px rgba(11,87,208,0.18); border: none; }

/* Messages area */
.gc-messages-wrapper { background: linear-gradient(180deg, rgba(11,87,208,0.02), transparent); padding: 100px 22px 120px 22px; }
.date-separator, .gc-date-separator { background: rgba(15,23,36,0.03); color: #374151; font-weight: 600; padding: 6px 14px; border-radius: 999px; box-shadow: inset 0 -1px 0 rgba(0,0,0,0.02); }

/* Bubble polish */
.msg-bubble, .gc-bubble { border-radius: 18px; padding: 12px 16px; font-size: 15px; line-height: 1.45; box-shadow: 0 6px 18px rgba(2,6,23,0.06); }
.message.sent .msg-bubble, .gc-msg-out .gc-bubble { background: linear-gradient(135deg, var(--gc-primary), #0a7ef0); color: #fff; }
.message.received .msg-bubble, .gc-msg-in .gc-bubble { background: #fff; color: #0f1724; border: 1px solid rgba(15,23,36,0.04); }

/* Timestamp and meta */
.msg-meta .time, .gc-timestamp { font-size: 11px; color: rgba(15,23,36,0.5); margin-left: 8px; }
.read-status { color: rgba(255,255,255,0.85); margin-left:6px; }

/* Smooth appear for new messages (subtle) */
.message { transition: transform 220ms cubic-bezier(.2,.9,.3,1), opacity 220ms; }
.message.enter { opacity: 0; transform: translateY(6px); }
.message.enter-active { opacity: 1; transform: translateY(0); }

/* Input area */
.gc-input-container { background: linear-gradient(180deg,#ffffff,#f7fbff); border-radius: 28px; padding: 10px; box-shadow: 0 12px 40px rgba(2,6,23,0.06); }
.gc-text-input { padding: 12px 10px; font-size: 15px; }
.gc-send-btn { background: linear-gradient(135deg, #0b57d0, #0a7ef0); color: #fff; border-radius: 10px; width:44px; height:44px; display:flex; align-items:center; justify-content:center; box-shadow: 0 8px 22px rgba(11,87,208,0.18); }

/* Mobile tweaks */
@media (max-width: 768px) {
    .contact-item .profile-picture img, .gc-avatar { border-radius: 10px; }
}

/* Accessibility */
.contact-item:focus { outline: 3px solid rgba(11,87,208,0.12); }

    </style>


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
                <li class="gc-loading-msg" style="text-align:center; padding:20px; color:#999; list-style:none;">
                    <i class="fas fa-circle-notch fa-spin"></i> Chargement...
                </li>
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
<?php
        // Déterminer correctement les IDs pour le contexte "boutique/admin".
        // Comportement attendu pour cette page admin:
        // - Si `?id=` est fourni, l'ID représente l'ID de la boutique (boutique_id) dont
        //   nous voulons voir les messages (correspond à `receiver_id` dans `tbl_messages`).
        // - `send` (ou `send_id`/`client_id`) peut être fourni pour pré-sélectionner une conversation.
        // - À défaut, on tombe en back-up sur la session `$_SESSION['boutique']['boutique_id']`.

        // boutique id (receiver_id) — pour cette page admin nous utilisons uniquement GET 'id'
        $store_id = 0;
        if (isset($_GET['id']) && is_numeric($_GET['id'])) {
            $store_id = (int) $_GET['id'];
        } else {
            // Aucun id fourni — la page admin nécessite `?id=` pour charger la boutique
            $store_id = 0;
        }

        // send_id: optional conversation partner / client id
        $send_id = null;
        if (isset($_GET['send']) && is_numeric($_GET['send'])) $send_id = (int) $_GET['send'];
        elseif (isset($_GET['send_id']) && is_numeric($_GET['send_id'])) $send_id = (int) $_GET['send_id'];
        elseif (isset($_GET['client_id']) && is_numeric($_GET['client_id'])) $send_id = (int) $_GET['client_id'];

        // Expose sanitized IDs to the inline JS below
        // Note: fall back to 0 to avoid undefined notices in JS when PHP variables are empty
        $store_id = (int) $store_id;
        $send_id  = $send_id === null ? 0 : (int) $send_id;
        ?>
    <script>
        // Variables injectées par PHP pour que le fichier JS externe fonctionne
        // Utilise les variables calculées plus haut : $store_id et $send_id
        const $store_id = <?php echo (int) $store_id; ?>;
        const $send_id = <?php echo (int) $send_id; ?>;

        const CONFIG = {
            // storeId : ID de la boutique (utilisé comme owner / receiver_id côté messages admin)
            storeId: $store_id,
            initialContactId: $send_id
        };
    </script>

 <script>
        // Logique "Vivante" et encapsulée
        (function() {
            // Legacy initializer (guarded). If legacy DOM IDs are not present, skip this block.
            const root = document.getElementById('gc-interface-root');
            const input = document.getElementById('gc-message-input');
            const sendBtn = document.getElementById('gc-send-trigger');
            const scrollArea = document.getElementById('gc-scroll-area');
            const backBtn = document.getElementById('gc-back-btn');
            const typingIndicator = document.getElementById('gc-typing');

            // If the legacy IDs are not present in the DOM, do nothing.
            if (!root || (!input && !document.getElementById('messageInput'))) return;

            // If we have legacy input elements, wire them safely (but only if present)
            function safeAddListener(el, evt, fn) {
                if (el && el.addEventListener) el.addEventListener(evt, fn);
            }

            // 1. Fonction pour envoyer un message (legacy UI)
            function sendMessage() {
                const activeInput = input || document.getElementById('messageInput');
                const activeTyping = typingIndicator || document.getElementById('typingIndicator');
                const activeScroll = scrollArea || document.getElementById('chat-body');
                if (!activeInput) return;

                const text = activeInput.value.trim();
                if(!text) return;

                const time = new Date().toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'});
                const msgHTML = `
                    <div class="gc-msg gc-msg-out">
                        <div class="gc-bubble">
                            ${text}
                            <span class="gc-timestamp">${time} <i class="fa-solid fa-check"></i></span>
                        </div>
                    </div>
                `;

                if (activeTyping && activeTyping.insertAdjacentHTML) {
                    activeTyping.insertAdjacentHTML('beforebegin', msgHTML);
                } else if (activeScroll && activeScroll.insertAdjacentHTML) {
                    activeScroll.insertAdjacentHTML('beforeend', msgHTML);
                }
                activeInput.value = '';
                if (activeScroll) activeScroll.scrollTop = activeScroll.scrollHeight;
            }

            // 3. Event Listeners (safely)
            safeAddListener(sendBtn, 'click', sendMessage);
            safeAddListener(input, 'keypress', (e) => { if(e.key === 'Enter') sendMessage(); });

            // 4. Mobile helpers (only if root exists)
            window.openChat = function(name, status, element) {
                if (!element) return;
                document.querySelectorAll('.gc-chat-item').forEach(i => i.classList.remove('active'));
                element.classList.add('active');
                const headerName = document.querySelector('.gc-header-name');
                const headerStatus = document.querySelector('.gc-header-status');
                if (headerName) headerName.innerText = name;
                if (headerStatus) headerStatus.innerText = status;
                if(window.innerWidth <= 768 && root) root.classList.add('gc-view-conversation');
            };

            safeAddListener(backBtn, 'click', () => {
                if (root) root.classList.remove('gc-view-conversation');
            });

        })();
    </script>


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
            pollMessages: 2000, // Poll every 2s for more real-time feel
            pollTyping: 2000,
            // Reduce contacts/status polling to 5s so unread badges show faster
            updateStatus: 5000
        }
    };

    // --- State Management ---
    const state = {
        currentContactId: null,
        isTyping: false,
        typingTimeout: null,
        attachedFiles: [],
        messagesCache: '',
        contactsCache: '',
        contactsLoading: false,
        lastMessagesIds: [],
        tmpMsgs: [],
        lastScrollHeight: 0,
        // Pause polling until this timestamp (ms since epoch). Used to avoid immediate re-poll
        // after actions like mark-as-read which may cause temporary race conditions.
        pausePollingUntil: 0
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

    // Root element for mobile view toggles
    const ROOT = document.getElementById('gc-interface-root');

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
        ,
        // Retourne une chaîne relative en français pour une date ISO
        timeAgo: (iso) => {
            try {
                if (!iso) return '';
                const d = new Date(iso);
                if (isNaN(d.getTime())) return '';
                const now = new Date();
                const diff = Math.floor((now - d) / 1000); // seconds
                if (diff < 5) return "à l'instant";
                if (diff < 60) return `il y a ${diff} seconde${diff > 1 ? 's' : ''}`;
                const mins = Math.floor(diff / 60);
                if (mins < 60) return mins === 1 ? 'il y a 1 minute' : `il y a ${mins} minutes`;
                const hours = Math.floor(mins / 60);
                if (hours < 24) return hours === 1 ? 'il y a 1 heure' : `il y a ${hours} heures`;
                // Yesterday
                const yesterday = new Date();
                yesterday.setDate(now.getDate() - 1);
                if (d.getDate() === yesterday.getDate() && d.getMonth() === yesterday.getMonth() && d.getFullYear() === yesterday.getFullYear()) {
                    return `hier à ${d.toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit' })}`;
                }
                const days = Math.floor(hours / 24);
                if (days < 30) return days === 1 ? 'il y a 1 jour' : `il y a ${days} jours`;
                // Otherwise return localized date (day month [year if not this year])
                const options = { day: 'numeric', month: 'long' };
                if (d.getFullYear() !== now.getFullYear()) options.year = 'numeric';
                return d.toLocaleDateString('fr-FR', options);
            } catch (e) { return ''; }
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
            // Controlled polling for contacts (low frequency) to refresh unread counts
            if (!window.__gc_contacts_polling_installed) {
                window.__gc_contacts_polling_installed = true;
                (function contactsPoll() {
                    Contacts.load(false).finally(() => {
                        setTimeout(contactsPoll, CONFIG.intervals.updateStatus);
                    });
                })();
            }
        },
        load: (showLoader = true) => {
            if (state.contactsLoading) return Promise.resolve();
            state.contactsLoading = true;

            if (showLoader && UI.contactsList) {
                UI.contactsList.innerHTML = `
                    <li class="gc-loading-msg" style="text-align:center; padding:20px; color:#999; list-style:none;">
                        <i class="fas fa-circle-notch fa-spin"></i> Chargement...
                    </li>`;
            }

            // Pass boutique id to endpoint so admin variant returns clients for this boutique
            const contactsUrl = `${CONFIG.endpoints.getContacts}?id=${encodeURIComponent(CONFIG.storeId)}`;
            return fetch(contactsUrl)
                .then(res => res.json())
                .then(data => {
                    try {
                        const raw = JSON.stringify(data || []);
                        if (raw === state.contactsCache) {
                            // No change — keep current DOM to avoid reflows
                            state.contactsLoading = false;
                            return;
                        }
                        state.contactsCache = raw;
                    } catch (e) {
                        // If serialization fails, continue and re-render
                    }

                    // If server returned nothing or empty array, show a friendly placeholder
                    if (!data || (Array.isArray(data) && data.length === 0)) {
                        UI.contactsList.innerHTML = `<li class="gc-loading-msg" style="text-align:center; padding:20px; color:#999; list-style:none;">Aucune conversation pour cette boutique</li>`;
                        state.contactsLoading = false;
                        return;
                    }

                    // Build fragment to replace list in one operation
                    const frag = document.createDocumentFragment();
                    let activeLi = null;
                    data.forEach(c => {
                        // Normalize server shape to the shape expected by Contacts.createItem
                        // Server (get_clients.php) returns: client_id, client_name, photo, last_message, created_at, unread_count
                        const mapped = {
                                boutique_id: c.client_id || c.boutique_id || 0,
                                nom_boutique: c.client_name || c.nom_boutique || ('Client #' + (c.client_id || c.boutique_id || '')),
                                logo: c.photo || c.logo || null,
                                last_message: c.last_message || c.message || '',
                                created_at: c.created_at || c.createdAt || null,
                                time_ago: c.time_ago || c.timeAgo || c.last_message_time_ago || null,
                                unread_count: c.unread_count != null ? c.unread_count : (c.unreadCount || 0)
                            };

                        const li = Contacts.createItem(mapped);
                        frag.appendChild(li);
                        if (state.currentContactId == mapped.boutique_id) {
                            li.classList.add('active');
                            activeLi = li;
                        }
                    });

                    UI.contactsList.innerHTML = '';
                    UI.contactsList.appendChild(frag);

                    // Handle initial load with ID from URL (only once)
                    if (CONFIG.initialContactId && !state.currentContactId) {
                        const targetLi = UI.contactsList.querySelector(`li[data-id="${CONFIG.initialContactId}"]`);
                        if (targetLi) {
                            targetLi.click();
                        } else {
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
                .catch(err => console.error('Contacts load error:', err))
                .finally(() => { state.contactsLoading = false; });
        },
        createItem: (c) => {
            const li = document.createElement('li');
            li.className = 'contact-item';
            li.dataset.id = c.boutique_id;
            
            const logo = c.logo ? `admin/uploads/boutique/${c.logo}` : 'assets/img/default-store.png'; // Use a valid default
            // Prefer server-provided human time (French) if available, otherwise fall back to a localized date
            const tsIso = c.created_at || '';
            const date = c.time_ago || c.last_message_time_ago || (tsIso ? Utils.timeAgo(tsIso) : '');
            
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
                    <small class="timestamp" data-ts="${Utils.escapeHtml(tsIso)}">${date}</small>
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

            // Polling: controlled recursive timeout, respecting page visibility
            if (!window.__gc_polling_installed) {
                window.__gc_polling_installed = true;
                window.__gc_polling_paused = false;

                document.addEventListener('visibilitychange', () => {
                    // If tab is hidden, pause aggressive polling
                    window.__gc_polling_paused = document.hidden;
                });

                (function pollLoop() {
                    if (window.__gc_polling_paused) {
                        // When paused, wait longer
                        setTimeout(pollLoop, Math.max(60000, CONFIG.intervals.updateStatus * 3));
                        return;
                    }

                    // Temporary pause guard: if an action (eg. mark-as-read) set a pause timestamp,
                    // avoid immediate polling which can re-introduce badges due to race conditions.
                    if (Date.now() < (state.pausePollingUntil || 0)) {
                        // check again soon but not as aggressively as active polling
                        setTimeout(pollLoop, 1000);
                        return;
                    }

                    if (state.currentContactId) {
                        // Load messages for active conversation, then schedule next poll
                        Promise.resolve()
                            .then(() => Chat.loadMessages(state.currentContactId))
                            .finally(() => {
                                Chat.checkTypingStatus();
                                setTimeout(pollLoop, CONFIG.intervals.pollMessages);
                            });
                    } else {
                        // No open conversation: poll less frequently for status/contacts
                        setTimeout(pollLoop, CONFIG.intervals.updateStatus);
                    }
                })();
            }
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
            // If on mobile, show conversation pane
            if (window.innerWidth <= 768 && ROOT) {
                ROOT.classList.add('gc-view-conversation');
            }
            // Reset mobile view state if needed (e.g., remove 'hidden' class from chat area)
        },
        loadMessages: (clientId, forceScroll = false) => {
            if (!clientId) return;

            fetch(`${CONFIG.endpoints.getMessages}?store_id=${CONFIG.storeId}&client_id=${clientId}`)
                .then(res => res.json())
                .then(data => {
                    // Debug: show raw payload in console to help identify missing fields
                    console.debug('getMessages payload (raw):', data);

                    // Normalize payload: API may return an array or an object { messages: [...] }
                    let payloadMessages = [];
                    if (Array.isArray(data)) payloadMessages = data;
                    else if (data && Array.isArray(data.messages)) payloadMessages = data.messages;
                    else if (data && Array.isArray(data.data)) payloadMessages = data.data;
                    else if (data && Array.isArray(data.msgs)) payloadMessages = data.msgs;
                    else payloadMessages = [];

                    console.debug('getMessages payload (normalized array):', payloadMessages);

                    // If developer appended ?debug_msgs=1 to the URL, render raw JSON into chat body
                    try {
                        if (window.location && window.location.search && window.location.search.indexOf('debug_msgs=1') !== -1) {
                            UI.chatBody.innerHTML = `<pre style="white-space:pre-wrap; word-break:break-word; padding:12px;">${Utils.escapeHtml(JSON.stringify(payloadMessages, null, 2))}</pre>`;
                            return;
                        }
                    } catch (e) {
                        console.warn('debug render failed', e);
                    }

                    // --- Immediate contacts update for incoming messages ---
                    // Detect new incoming messages (sender != store) that are not yet in state.lastMessagesIds
                    try {
                        const known = new Set((state.lastMessagesIds || []).map(String));
                        const unseen = [];
                        payloadMessages.forEach(pm => {
                            // Attempt to resolve message id and sender with common field names
                            const msgId = String(pm.msg_id || pm.id || pm.msgId || pm.id_message || pm.idMessage || '');
                            const sender = String(pm.sender_id || pm.sender || pm.from || pm.from_id || '');
                            if (sender !== String(CONFIG.storeId) && msgId && !known.has(msgId)) {
                                unseen.push(pm);
                            }
                        });

                        if (unseen.length > 0) {
                            // Use the latest unseen message as preview
                            const latest = unseen[unseen.length - 1];
                            const previewText = (latest.message || latest.msg || latest.text || '').toString().trim().slice(0, 120);
                            const timeIso = latest.created_at || new Date().toISOString();
                            const timeLabel = Utils.timeAgo(timeIso);

                            // Update DOM item if present
                            const contactSelector = `li[data-id="${clientId}"]`;
                            const existingLi = UI.contactsList ? UI.contactsList.querySelector(contactSelector) : null;
                            if (existingLi) {
                                const subtitle = existingLi.querySelector('.subtitle'); if (subtitle) subtitle.textContent = previewText;
                                const ts = existingLi.querySelector('.timestamp'); if (ts) { ts.dataset.ts = timeIso; ts.textContent = timeLabel; }

                                // update or add badge
                                let badge = existingLi.querySelector('.badge-unread');
                                const inc = unseen.length;
                                if (!badge) {
                                    badge = document.createElement('span');
                                    badge.className = 'badge-unread';
                                    badge.textContent = String(inc);
                                    const top = existingLi.querySelector('.top-line');
                                    if (top) top.appendChild(badge);
                                } else {
                                    const current = parseInt(badge.textContent || '0') || 0;
                                    badge.textContent = String(current + inc);
                                }

                                // move contact to top for recency
                                try { UI.contactsList.prepend(existingLi); } catch (e) { /* ignore */ }
                            } else {
                                // create a minimal contact entry to show at top
                                const mapped = {
                                    boutique_id: clientId,
                                    nom_boutique: `Vendeur #${clientId}`,
                                    logo: null,
                                    last_message: previewText,
                                    created_at: (new Date()).toISOString(),
                                    time_ago: timeLabel,
                                    unread_count: unseen.length
                                };
                                try { UI.contactsList.prepend(Contacts.createItem(mapped)); } catch (e) { /* ignore */ }
                            }

                            // Update in-memory contacts cache so the next scheduled polling doesn't immediately overwrite our optimistic preview
                            try {
                                const arr = JSON.parse(state.contactsCache || '[]');
                                let found = false;
                                for (let i = 0; i < arr.length; i++) {
                                    const c = arr[i];
                                    const cid = String(c.client_id || c.boutique_id || c.cust_id || '');
                                    if (cid === String(clientId)) {
                                        c.last_message = previewText;
                                        c.time_ago = timeLabel;
                                        c.created_at = (new Date()).toISOString();
                                        c.unread_count = (parseInt(c.unread_count || '0') || 0) + unseen.length;
                                        // move to front
                                        arr.splice(i, 1);
                                        arr.unshift(c);
                                        found = true;
                                        break;
                                    }
                                }
                                if (!found) {
                                    arr.unshift({ client_id: clientId, client_name: `Vendeur #${clientId}`, photo: null, last_message: previewText, created_at: (new Date()).toISOString(), time_ago: timeLabel, unread_count: unseen.length });
                                }
                                state.contactsCache = JSON.stringify(arr);
                            } catch (e) {
                                // ignore cache update errors
                            }
                        }
                    } catch (e) {
                        console.warn('contacts immediate update failed', e);
                    }

                    Chat.renderMessages(payloadMessages, forceScroll);
                })
                .catch(err => console.error('Message load error', err));
        },
        renderMessages: (messages, forceScroll) => {
            // Accept either an array or an object (safety): normalize to an array called `raw`
            const raw = Array.isArray(messages) ? messages : (messages && Array.isArray(messages.messages) ? messages.messages : []);
            // Append-only strategy: on initial load render all; on subsequent loads append only new messages
            // Normalize incoming message objects to expected field names
            const msgs = raw.map(m => ({
                msg_id: m.msg_id || m.id || m.msgId || 0,
                message: m.message || m.msg || m.text || '',
                sender_id: (m.sender_id || m.sender || m.from || 0),
                receiver_id: (m.receiver_id || m.receiver || m.to || 0),
                created_at: m.created_at || m.created || m.date || (new Date()).toISOString(),
                media: m.media || m.files || null,
                // preserve original for debugging
                __raw: m
            }));

            // Helper: normalize strings for tolerant matching
            const normalize = s => String(s || '').replace(/\s+/g,' ').trim().toLowerCase();

            // Helper: render single message HTML (used to replace placeholders)
            const renderSingle = (m) => {
                const date = new Date(m.created_at);
                const isSender = String(m.sender_id) === String(CONFIG.storeId);
                const msgClass = isSender ? 'sent' : 'received';
                const timeStr = date.toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit' });
                const mediaHtml = Chat.renderMedia(m.media);
                const content = m.message === 'Ce message a été supprimé' ? `<span class="deleted-msg"><i class="fas fa-ban"></i> Message supprimé</span>` : Utils.escapeHtml(m.message);

                return `\
                    <div class="message ${msgClass}" id="msg-${m.msg_id}">\
                        <div class="msg-bubble">\
                            ${(!isSender && (m.message !== 'Ce message a été supprimé')) ? `<button class="msg-opts-btn" onclick="Chat.showActions(event, ${m.msg_id}, ${isSender}, ${m.message === 'Ce message a été supprimé'})"><i class="fas fa-chevron-down"></i></button>` : ''}\
                            ${isSender && (m.message !== 'Ce message a été supprimé') ? `<button class="msg-opts-btn" onclick="Chat.showActions(event, ${m.msg_id}, ${isSender}, ${m.message === 'Ce message a été supprimé'})"><i class="fas fa-chevron-down"></i></button>` : ''}\
                            ${mediaHtml}\
                            ${content ? `<div class="msg-text">${content}</div>` : ''}\
                            <div class="msg-meta">\
                                <span class="time">${timeStr}</span>\
                                ${isSender ? `<i class="fas fa-check-double read-status"></i>` : ''}\
                            </div>\
                        </div>\
                    </div>\
                `;
            };

            // Replace optimistic placeholders by matching on normalized text OR timestamp proximity
            try {
                msgs.forEach(m => {
                    const norm = normalize(m.message);
                    const tsServer = isNaN(Date.parse(m.created_at)) ? Date.now() : Date.parse(m.created_at);

                    let foundIndex = -1;
                    for (let i = 0; i < state.tmpMsgs.length; i++) {
                        const e = state.tmpMsgs[i];
                        if (String(e.sender) === String(m.sender_id) && String(e.receiver) === String(m.receiver_id)) {
                            if (e.norm === norm) { foundIndex = i; break; }
                            if (Math.abs((e.ts || 0) - tsServer) <= 5000) { foundIndex = i; break; }
                        }
                    }

                    if (foundIndex !== -1) {
                        const entry = state.tmpMsgs[foundIndex];
                        const tmpEl = document.getElementById('msg-' + entry.tmpId);
                        try {
                            if (tmpEl) {
                                // replace placeholder with server HTML (keeps order)
                                tmpEl.outerHTML = renderSingle(m);
                            }
                        } catch (e) { /* ignore DOM replace errors */ }

                        // replace tmp id in lastMessagesIds with real id
                        state.lastMessagesIds = (state.lastMessagesIds || []).map(id => (String(id) === String(entry.tmpId) ? String(m.msg_id) : id));
                        // remove tmp entry
                        state.tmpMsgs.splice(foundIndex, 1);
                    }
                });
            } catch (e) { /* non-fatal */ }

            // JSON-based quick check to bail out when identical
            try {
                const raw = JSON.stringify(msgs);
                if (raw === state.messagesCache && !forceScroll) return;
                // We'll still use raw to update cache below
            } catch (e) {}

            if (!msgs || msgs.length === 0) {
                if (state.messagesCache !== 'empty') {
                    UI.chatBody.innerHTML = `<div class="empty-chat-placeholder">Commencez la conversation...</div>`;
                    state.messagesCache = 'empty';
                    state.lastMessagesIds = [];
                }
                return;
            }

            // If we have lastMessagesIds, append only new messages
            const incomingIds = msgs.map(m => String(m.msg_id));

            // First load: build full HTML
            if (!state.lastMessagesIds || state.lastMessagesIds.length === 0) {
                let html = '';
                let lastDate = '';
                msgs.forEach(m => {
                    const date = new Date(m.created_at);
                    const dateStr = date.toLocaleDateString('fr-FR', { weekday: 'long', day: 'numeric', month: 'long' });
                    if (dateStr !== lastDate) {
                        html += `<div class="date-separator"><span>${dateStr}</span></div>`;
                        lastDate = dateStr;
                    }
                    const isSender = m.sender_id == CONFIG.storeId;
                    const msgClass = isSender ? 'sent' : 'received';
                    const timeStr = date.toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit' });
                    const mediaHtml = Chat.renderMedia(m.media);
                    const content = m.message === 'Ce message a été supprimé' ? `<span class="deleted-msg"><i class="fas fa-ban"></i> Message supprimé</span>` : Utils.escapeHtml(m.message);
                    html += `
                        <div class="message ${msgClass}" id="msg-${m.msg_id}">
                            <div class="msg-bubble">
                                ${!isSender && (m.message !== 'Ce message a été supprimé') ? `<button class="msg-opts-btn" onclick="Chat.showActions(event, ${m.msg_id}, ${isSender}, ${m.message === 'Ce message a été supprimé'})"><i class="fas fa-chevron-down"></i></button>` : ''}
                                ${isSender && (m.message !== 'Ce message a été supprimé') ? `<button class="msg-opts-btn" onclick="Chat.showActions(event, ${m.msg_id}, ${isSender}, ${m.message === 'Ce message a été supprimé'})"><i class="fas fa-chevron-down"></i></button>` : ''}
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

                UI.chatBody.innerHTML = html;
                state.lastMessagesIds = incomingIds;
                try { state.messagesCache = JSON.stringify(msgs); } catch (e) {}
                if (forceScroll) Chat.scrollToBottom();
                return;
            }

            // Subsequent updates: compute new messages and append them
            const existing = new Set(state.lastMessagesIds.map(String));
            const newMsgs = msgs.filter(m => !existing.has(String(m.msg_id)));
            if (newMsgs.length === 0) {
                // Nothing new — update cache and return
                try { state.messagesCache = JSON.stringify(msgs); } catch (e) {}
                return;
            }

            // Build HTML for new messages (preserve date separators when needed)
            let appendHtml = '';
            let lastKnownDate = '';
            if (state.lastMessagesIds.length > 0) {
                // Determine date of last known message
                const lastId = state.lastMessagesIds[state.lastMessagesIds.length - 1];
                const lastMsg = msgs.find(m => String(m.msg_id) === String(lastId));
                if (lastMsg) lastKnownDate = new Date(lastMsg.created_at).toLocaleDateString('fr-FR', { weekday: 'long', day: 'numeric', month: 'long' });
            }

            // Avoid appending messages that are already present in the DOM (safety against race conditions)
            const newMsgsToAppend = newMsgs.filter(m => {
                try { return !document.getElementById('msg-' + String(m.msg_id)); } catch (e) { return true; }
            });

            newMsgsToAppend.forEach(m => {
                const date = new Date(m.created_at);
                const dateStr = date.toLocaleDateString('fr-FR', { weekday: 'long', day: 'numeric', month: 'long' });
                if (dateStr !== lastKnownDate) {
                    appendHtml += `<div class="date-separator"><span>${dateStr}</span></div>`;
                    lastKnownDate = dateStr;
                }
                const isSender = m.sender_id == CONFIG.storeId;
                const msgClass = isSender ? 'sent' : 'received';
                const timeStr = date.toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit' });
                const mediaHtml = Chat.renderMedia(m.media);
                const content = m.message === 'Ce message a été supprimé' ? `<span class="deleted-msg"><i class="fas fa-ban"></i> Message supprimé</span>` : Utils.escapeHtml(m.message);
                appendHtml += `
                    <div class="message ${msgClass}" id="msg-${m.msg_id}">
                        <div class="msg-bubble">
                            ${!isSender && (m.message !== 'Ce message a été supprimé') ? `<button class="msg-opts-btn" onclick="Chat.showActions(event, ${m.msg_id}, ${isSender}, ${m.message === 'Ce message a été supprimé'})"><i class="fas fa-chevron-down"></i></button>` : ''}
                            ${isSender && (m.message !== 'Ce message a été supprimé') ? `<button class="msg-opts-btn" onclick="Chat.showActions(event, ${m.msg_id}, ${isSender}, ${m.message === 'Ce message a été supprimé'})"><i class="fas fa-chevron-down"></i></button>` : ''}
                            ${mediaHtml}
                            ${content ? `<div class="msg-text">${content}</div>` : ''}
                            <div class="msg-meta">
                                <span class="time">${timeStr}</span>
                                ${isSender ? `<i class="fas fa-check-double read-status"></i>` : ''}
                            </div>
                        </div>
                    </div>
                `;
                state.lastMessagesIds.push(String(m.msg_id));
            });

            // Append in one DOM operation
            UI.chatBody.insertAdjacentHTML('beforeend', appendHtml);
            try { state.messagesCache = JSON.stringify(msgs); } catch (e) {}
            if (forceScroll) Chat.scrollToBottom();
        },
        renderMedia: (mediaJson) => {
            if (!mediaJson) return '';
            // Normalize input: may be JSON string, comma-separated, a single URL, or a placeholder like 'media'
            let files = [];
            try {
                if (typeof mediaJson === 'string') {
                    const s = mediaJson.trim();
                    if (s === '' || s.toLowerCase() === 'null') return '';
                    // Try JSON
                    if ((s.startsWith('[') && s.endsWith(']')) || (s.startsWith('{') && s.endsWith('}'))) {
                        const parsed = JSON.parse(s);
                        if (Array.isArray(parsed)) files = parsed;
                        else if (typeof parsed === 'object' && parsed !== null) {
                            // object may contain file list under a key
                            const vals = Object.values(parsed).flat();
                            files = Array.isArray(vals) ? vals : [String(vals)];
                        }
                    } else if (s.indexOf(',') !== -1) {
                        files = s.split(',').map(x => x.trim()).filter(Boolean);
                    } else if (s.indexOf('|') !== -1) {
                        files = s.split('|').map(x => x.trim()).filter(Boolean);
                    } else if (s === 'media') {
                        // placeholder only — return empty (server should provide file URLs)
                        return '';
                    } else {
                        // Single value — likely a path
                        files = [s];
                    }
                } else if (Array.isArray(mediaJson)) {
                    files = mediaJson;
                }
            } catch (err) {
                console.warn('renderMedia: could not parse media field', err, mediaJson);
                return '';
            }

            if (!files || files.length === 0) return '';

            // Build polished HTML grid
            let html = '<div class="media-grid">';
            files.forEach(raw => {
                if (!raw) return;
                const file = String(raw).trim();
                const url = file; // assume relative or absolute URL as stored by server
                const ext = (file.split('.').pop() || '').toLowerCase();
                const imageExt = ['jpg','jpeg','png','gif','webp','svg'];
                const videoExt = ['mp4','webm','ogg'];

                if (imageExt.includes(ext)) {
                    html += `
                        <div class="media-item">
                            <img src="${url}" alt="media" loading="lazy" onclick="Chat.openLightbox(decodeURIComponent('${encodeURIComponent(url)}'), 'image')">
                        </div>`;
                } else if (videoExt.includes(ext)) {
                    html += `
                        <div class="media-item">
                            <video src="${url}" preload="metadata" controls onmouseover="this.play()" onmouseout="this.pause()"></video>
                        </div>`;
                } else {
                    // Generic file link with filename and icon
                    const name = url.split('/').pop();
                    html += `
                        <div class="media-item file-link">
                            <a href="${url}" target="_blank" rel="noopener noreferrer">
                                <div style="display:flex; align-items:center; gap:8px;">
                                    <i class="fas fa-file-alt" style="font-size:18px; color:#374151"></i>
                                    <span style="font-size:13px; color:#374151">${Utils.escapeHtml(name)}</span>
                                </div>
                            </a>
                        </div>`;
                }
            });
            html += '</div>';
            return html;
        },
        sendMessage: () => {
            const text = UI.messageInput.value.trim();
            if ((!text && state.attachedFiles.length === 0) || !state.currentContactId) return;

            const formData = new FormData();
            formData.append('boutique_id', CONFIG.storeId);
            formData.append('cust_id', state.currentContactId);
            formData.append('message', text);
            
            state.attachedFiles.forEach(file => formData.append('files[]', file));

            // Optimistic UI Update: append a temporary message so the sender sees it instantly
            try {
                const tmpId = `tmp-${Date.now()}`;
                const tmpMsg = {
                    msg_id: tmpId,
                    message: text,
                    sender_id: CONFIG.storeId,
                    receiver_id: state.currentContactId,
                    created_at: (new Date()).toISOString(),
                    media: null,
                    __raw: { optimistic: true }
                };

                // register temporary message signature so we can remove it when server confirms
                const normalize = (s) => String(s || '').replace(/\s+/g,' ').trim().toLowerCase();
                const sig = normalize(text);
                state.tmpMsgs.push({ tmpId, sender: tmpMsg.sender_id, receiver: tmpMsg.receiver_id, norm: sig, ts: Date.now() });
                // add tmp id to form so server can echo it back (reliable reconciliation)
                try { formData.append('client_tmp_id', tmpId); } catch (e) { /* ignore if FormData not available */ }

                // Append immediately to the UI (renderMessages will append only new ids)
                Chat.renderMessages([tmpMsg], true);
                // Prevent immediate polling from interfering while server processes send
                state.pausePollingUntil = Date.now() + 3000;
                // Immediately update contacts list preview so UI feels instant
                try {
                    const previewText = (text || '').trim().slice(0, 120);
                    const timeIso = (new Date()).toISOString();
                    const timeLabel = Utils.timeAgo(timeIso);
                    const contactSelector = `li[data-id="${state.currentContactId}"]`;
                    const existingLi = UI.contactsList.querySelector(contactSelector);

                    if (existingLi) {
                        const subtitle = existingLi.querySelector('.subtitle');
                        if (subtitle) subtitle.textContent = previewText;
                        const ts = existingLi.querySelector('.timestamp');
                        if (ts) { ts.dataset.ts = timeIso; ts.textContent = timeLabel; }
                        // move to top for recency
                        UI.contactsList.prepend(existingLi);
                    } else {
                        const mapped = {
                            boutique_id: state.currentContactId,
                            nom_boutique: `Vendeur #${state.currentContactId}`,
                            logo: null,
                            last_message: previewText,
                            created_at: timeIso,
                            time_ago: timeLabel,
                            unread_count: 0
                        };
                        const newLi = Contacts.createItem(mapped);
                        UI.contactsList.prepend(newLi);
                    }

                    // Update contacts cache (so subsequent polling won't immediately overwrite our optimistic preview)
                    try {
                        const arr = JSON.parse(state.contactsCache || '[]');
                        let found = false;
                        for (let i = 0; i < arr.length; i++) {
                            const c = arr[i];
                            if (String(c.client_id || c.boutique_id) === String(state.currentContactId)) {
                                c.last_message = previewText;
                                c.time_ago = timeLabel;
                                c.created_at = (new Date()).toISOString();
                                found = true;
                                // move to front
                                arr.splice(i, 1);
                                arr.unshift(c);
                                break;
                            }
                        }
                        if (!found) {
                            arr.unshift({ client_id: state.currentContactId, client_name: `Vendeur #${state.currentContactId}`, photo: null, last_message: previewText, created_at: (new Date()).toISOString(), time_ago: timeLabel, unread_count: 0 });
                        }
                        state.contactsCache = JSON.stringify(arr);
                    } catch (e) { /* ignore cache update errors */ }
                } catch (e) { console.warn('contacts quick-update failed', e); }
            } catch (e) {
                console.warn('optimistic render failed', e);
            }

            // Clear Input
            UI.messageInput.value = '';
            UI.messageInput.style.height = 'auto'; // Reset height if auto-expanding
            state.attachedFiles = [];
            UI.previewContainer.innerHTML = '';
            UI.fileInput.value = '';

            fetch(CONFIG.endpoints.sendMessage, { method: 'POST', body: formData })
                .then(res => res.json())
                .then(data => {
                    if (data && data.success) {
                        // Prefer deterministic reconciliation: update internal tmp state so
                        // Chat.loadMessages can replace the optimistic placeholder without
                        // causing duplicate entries. Do NOT remove the DOM element here.

                        try {
                            const tmp = data.client_tmp_id || data.clientTmpId || null;
                            const realId = data.msg_id || data.msgId || data.id || null;
                            if (tmp) {
                                // Remove optimistic DOM node if present to avoid duplicates
                                try {
                                    const el = document.getElementById('msg-' + String(tmp));
                                    if (el) el.remove();
                                } catch (e) { /* ignore DOM removal errors */ }

                                // Replace tmp id in lastMessagesIds with authoritative id (if provided)
                                if (realId && Array.isArray(state.lastMessagesIds)) {
                                    state.lastMessagesIds = state.lastMessagesIds.map(id => (String(id) === String(tmp) ? String(realId) : id));
                                }

                                // Remove tmp entry from tmpMsgs so renderMessages won't try to match it later
                                for (let i = 0; i < state.tmpMsgs.length; i++) {
                                    if (String(state.tmpMsgs[i].tmpId) === String(tmp)) { state.tmpMsgs.splice(i, 1); break; }
                                }
                            }
                        } catch (e) { /* non-fatal */ }

                        // Pause polling briefly to avoid races, then refresh from server for authoritative state
                        state.pausePollingUntil = Date.now() + 800;
                        Chat.loadMessages(state.currentContactId, true);
                    } else {
                        Utils.showToast((data && data.error) || "Erreur d'envoi", 'error');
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
            if (!clientId) return;

            // Optimistically update UI: remove badge from contact item
            try {
                const li = UI.contactsList.querySelector(`li[data-id="${clientId}"]`);
                if (li) {
                    const badge = li.querySelector('.badge-unread');
                    if (badge) badge.remove();
                }

                // Also update cached contacts (so next contact poll won't re-add badge)
                if (state.contactsCache) {
                    try {
                        const arr = JSON.parse(state.contactsCache || '[]');
                        let changed = false;
                        for (let i = 0; i < arr.length; i++) {
                            const c = arr[i];
                            if (String(c.boutique_id) === String(clientId) || String(c.cust_id) === String(clientId)) {
                                if (c.unread_count && c.unread_count !== 0) {
                                    c.unread_count = 0;
                                    changed = true;
                                }
                            }
                        }
                        if (changed) state.contactsCache = JSON.stringify(arr);
                    } catch (e) {
                        // ignore cache update errors
                    }
                }
            } catch (e) { /* ignore UI update errors */ }

            // Send a robust POST with multiple common parameter names to increase compatibility
            const params = new URLSearchParams();
            params.append('store_id', CONFIG.storeId);
            params.append('client_id', clientId);
            params.append('boutique_id', CONFIG.storeId);
            params.append('cust_id', clientId);
            params.append('unread', 0);

            fetch(CONFIG.endpoints.markRead, {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: params.toString()
            })
            .then(res => res.json().catch(() => ({})))
            .then(data => {
                if (data && data.success === false) {
                    console.warn('markAsRead returned failure', data);
                }

                // Pause polling briefly to allow the server-side mark-as-read to settle
                // and avoid immediate re-poll that might re-add the unread badge due to timing.
                try { state.pausePollingUntil = Date.now() + 3000; } catch (e) { /* noop */ }
            })
            .catch(err => console.warn('markAsRead error', err));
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

    // Periodic updater: refresh relative timestamps in contacts every 30s
    (function startTimeAgoUpdater() {
        const refresh = () => {
            try {
                if (!UI.contactsList) return;
                const nodes = UI.contactsList.querySelectorAll('.timestamp');
                nodes.forEach(n => {
                    const ts = n.dataset ? n.dataset.ts : null;
                    if (ts) {
                        const txt = Utils.timeAgo(ts);
                        if (txt) n.textContent = txt;
                    }
                });
            } catch (e) { /* ignore */ }
        };
        // run once immediately and then on interval
        refresh();
        setInterval(refresh, 30000);
    })();

    // WebSocket support removed — polling remains as the realtime mechanism.
    // The app will continue to poll `get_messages.php` and `get_clients.php` on intervals.
});
</script>



</body>
</html>


<?php require_once('footer.php'); ?>