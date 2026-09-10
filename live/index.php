<?php
session_start();
$isLoggedIn = isset($_SESSION['customer']);
$custId = 0;
if($isLoggedIn){
    // Essayer différentes clés possibles
    $custId = intval($_SESSION['customer']['cust_id'] ?? $_SESSION['customer']['id'] ?? $_SESSION['customer']['customer_id'] ?? 0);
}

// live and seller from query
$live_id = isset($_GET['live_id']) ? intval($_GET['live_id']) : 0;
$seller_id = isset($_GET['seller_id']) ? intval($_GET['seller_id']) : 0;

// Si pas de live_id et que l'utilisateur est un client (pas propriétaire), essayer de charger le premier live actif
if($live_id === 0 && $isLoggedIn){
    $cfgPath = __DIR__ . '/../boutique/admin_fin/inc/config.php';
    if(file_exists($cfgPath)){
        require_once($cfgPath);
        try{
            // Chercher un live actif
            $stmt = $pdo->prepare("SELECT live_id, seller_id FROM tbl_lives WHERE status = 'live' ORDER BY created_at DESC LIMIT 1");
            $stmt->execute();
            $activeLive = $stmt->fetch(PDO::FETCH_ASSOC);
            if($activeLive){
                $live_id = intval($activeLive['live_id']);
                $seller_id = intval($activeLive['seller_id']);
            }
        }catch(Exception $e){ /* ignore */ }
    }
}

// determine if current session user is owner of the boutique (seller)
$isOwner = false;
if($isLoggedIn && $seller_id > 0){
    // include DB config (lightweight) to query boutique owner
    $cfgPath = __DIR__ . '/../boutique/admin_fin/inc/config.php';
    if(file_exists($cfgPath)){
        require_once($cfgPath);
        try{
            $s = $pdo->prepare("SELECT id_proprietaire FROM tbl_boutiques WHERE id = ? LIMIT 1");
            $s->execute([$seller_id]);
            $b = $s->fetch(PDO::FETCH_ASSOC);
            if($b && isset($b['id_proprietaire']) && intval($b['id_proprietaire']) === $custId){
                $isOwner = true;
            }
        }catch(Exception $e){ /* ignore DB errors for now */ }
    }
}

// (handlers re-attachment moved to client-side script area)
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>Live Commerce TikTok-like</title>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, minimum-scale=1.0">

    <meta name="keywords" content="kimrah" />
    <meta name="description"
        content="Wolmart is powerful marketplace &amp; ecommerce responsive Html5 Template.">
    <meta name="author" content="D-THEMES">

    <!-- Favicon -->
    <link rel="icon" type="image/png" href="assets/images/icons/kimrah.png">

    <!-- 🎨 STYLES PROFESSIONNELS LIVE COMMERCE -->
    <link rel="stylesheet" href="professional_live_styles.css?v=20260302pro">

    <!-- WebFont.js -->
    <script>
        WebFontConfig = {
            google: { families: ['Poppins:400,500,600,700,800'] }
        };
        (function (d) {
            var wf = d.createElement('script'), s = d.scripts[0];
            wf.src = 'assets/js/webfont.js';
            wf.async = true;
            s.parentNode.insertBefore(wf, s);
        })(document);
    </script>
    
    <!-- SYSTÈME VIDÉO PROFESSIONNEL - Style Instagram/TikTok -->
    <script>
    // Correction critique : Toujours définir window.LiveVideoSystem avant tout autre script
    if (typeof window.LiveVideoSystem === 'undefined') {
        window.LiveVideoSystem = {
            session_id: null,
            live_id: null,
            user_id: null,
            role: null,
            peerConnection: null,
            localStream: null,
            remoteStream: null,
            signalingInterval: null,
            isConnected: false
        };
    }
    </script>
        <script src="config_livekit.js?v=<?php echo time(); ?>"></script>
        <script src="professional_video_ui.js?v=20260302sync"></script>
        <script src="broadcast_system.js?v=20260302sync"></script>
        <script src="intervention_pip.js?v=20260302sync"></script>
        <script src="webrtc_system.js?v=20260302sync"></script>
        <script src="provider_intervention_manager.js?v=20260302sync"></script>
        <script src="client_intervention_tracker.js?v=20260302sync"></script>
        <script src="client_command_handler.js?v=20260302sync"></script>
        <script src="visual_enhancements.js?v=20260302pro"></script>

    <script>
        console.log('✅ Système Vidéo Professionnel chargé');
        console.log('   ✨ Interface moderne type Instagram/TikTok');
        console.log('   🔗 WebRTC peer-to-peer SANS serveur externe');
        console.log('   📞 Gestionnaire d\'interventions pour fournisseur');
        console.log('   👤 Suivi demande d\'intervention pour client');
        console.log('   🎨 Améliorations visuelles professionnelles activées');
    </script>
    
<style>
body, html { margin:0; padding:0; height:100%; font-family: Arial; background:#000; overflow:hidden; }
#liveFeed { height:100vh; overflow-y: scroll; scroll-snap-type: y mandatory; scroll-behavior: smooth; }
.live-video { position: relative; height:100vh; scroll-snap-align: start; display:flex; justify-content:flex-end; align-items:flex-end; }
.live-video video { width:100%; height:100%; object-fit:cover; flex:1; }
.overlay { position:absolute; bottom:20px; right:20px; color:#fff; background: rgba(0,0,0,0.45); padding:10px; border-radius:8px; max-width:300px; }
.overlay h3 { margin:0 0 10px; font-size:18px; }
.product { margin-bottom:8px; }
.product button { padding:6px 10px; background:#ff3b30; color:#fff; border:none; border-radius:5px; cursor:pointer; }
.pinned { border:2px solid yellow; padding:5px; border-radius:5px; }
/* Intervene-pending button styles (desktop) */
.btn-intervene.intervene-pending{
    background: linear-gradient(90deg,#ffd366,#ffb84d);
    color: #1a1200;
    border: 1px solid rgba(0,0,0,0.08);
    font-weight:800;
    padding:8px 12px;
    border-radius:8px;
    box-shadow:0 8px 22px rgba(0,0,0,0.28);
}
.btn-intervene.intervene-pending[disabled]{
    cursor: default;
    opacity: 1;
}
.btn-intervene.intervene-pending::after{
    content: '';
    display: inline-block;
    width:12px;
    height:12px;
    margin-left:8px;
    border-radius:50%;
    border:2px solid rgba(0,0,0,0.08);
    border-top-color: rgba(0,0,0,0.18);
    vertical-align:middle;
    animation: __kr_spin 1s linear infinite;
}
@keyframes __kr_spin{ to { transform: rotate(360deg); } }
/* Static pending message shown when a request is in progress */
.intervene-static-message{
    display:inline-block;
    background: linear-gradient(90deg,#fff7e6,#fff1d0);
    color: #5a3e00;
    padding:6px 12px;
    border-radius:10px;
    font-weight:700;
    font-size:13px;
    box-shadow: 0 6px 18px rgba(0,0,0,0.25);
    margin-left:8px;
    white-space:nowrap;
}
@media (max-width:768px){
    .intervene-static-message{ font-size:15px; padding:8px 14px; margin-left:10px; }
}
    /* Chat avec design ultra-professionnel TikTok-like */
    .chat { 
        position:absolute; 
        left:20px; 
        bottom:20px; 
        width:400px; 
        max-height:55vh; 
        display:flex; 
        flex-direction:column; 
        background:rgba(15,15,15,0.75); 
        padding:0;
        border-radius:16px; 
        color:white; 
        font-size:14px; 
        backdrop-filter:blur(20px) saturate(180%); 
        box-shadow:0 12px 48px rgba(0,0,0,0.6), 0 0 0 1px rgba(255,255,255,0.05);
        border:1px solid rgba(255,255,255,0.08);
    }
    .chat-header {
        padding:12px 16px;
        border-bottom:1px solid rgba(255,255,255,0.06);
        display:flex;
        justify-content:space-between;
        align-items:center;
        min-height:20px;
    }
    .chat-count {
        font-size:11px;
        text-transform:uppercase;
        letter-spacing:0.5px;
        font-weight:600;
        color:rgba(255,215,0,0.7);
    }
    .chat .messages { 
        flex:1; 
        overflow-y:auto; 
        overflow-x:hidden; 
        padding:12px 16px;
        display:flex;
        flex-direction:column;
        gap:8px;
        scrollbar-width:thin; 
        scrollbar-color:rgba(255,255,255,0.2) transparent; 
    }
    .chat .messages::-webkit-scrollbar{width:4px}
    .chat .messages::-webkit-scrollbar-track{background:transparent}
    .chat .messages::-webkit-scrollbar-thumb{background:rgba(255,255,255,0.2);border-radius:2px}
    .chat .messages::-webkit-scrollbar-thumb:hover{background:rgba(255,255,255,0.3)}
    
    /* Input wrapper avec bouton intégré */
    .chat-input-wrapper {
        position:relative;
        padding:12px 16px 16px;
        border-top:1px solid rgba(255,255,255,0.06);
    }
    .chat-input { 
        width:100%; 
        padding:12px 50px 12px 16px;
        border-radius:24px; 
        border:1px solid rgba(255,255,255,0.12);
        background:rgba(255,255,255,0.05);
        color:#fff;
        font-size:14px;
        outline:none;
        transition:all 0.2s ease;
        box-sizing:border-box;
        resize:none;
        min-height:44px;
        max-height:120px;
        overflow-y:auto;
        font-family:inherit;
        line-height:1.4;
    }
    .chat-input::placeholder {
        color:rgba(255,255,255,0.4);
    }
    .chat-input:focus {
        background:rgba(255,255,255,0.08);
        border-color:rgba(255,215,0,0.4);
        box-shadow:0 0 0 3px rgba(255,215,0,0.08);
    }
    
    /* Bouton d'envoi intégré dans l'input */
    .chat-send-btn {
        position:absolute;
        right:22px;
        top:50%;
        transform:translateY(-50%);
        width:36px;
        height:36px;
        border-radius:50%;
        border:none;
        background:linear-gradient(135deg, #ffd700 0%, #ffed4e 100%);
        color:#000;
        cursor:pointer;
        display:flex;
        align-items:center;
        justify-content:center;
        transition:all 0.2s ease;
        box-shadow:0 2px 8px rgba(255,215,0,0.3);
    }
    .chat-send-btn:hover {
        transform:translateY(-50%) scale(1.05);
        box-shadow:0 4px 12px rgba(255,215,0,0.5);
    }
    .chat-send-btn:active {
        transform:translateY(-50%) scale(0.95);
    }
    .chat-send-btn:disabled {
        opacity:0.3;
        cursor:not-allowed;
        background:rgba(255,255,255,0.1);
    }
    .chat-send-btn svg {
        transform:translateX(1px);
    }
    
    /* Messages styling */
    .chat .message { 
        padding:10px 14px;
        background:rgba(255,255,255,0.06);
        border-radius:12px;
        opacity:1;
        transform:translateY(0);
        transition:background 0.2s ease;
        box-shadow:0 1px 3px rgba(0,0,0,0.1);
        word-wrap:break-word;
        line-height:1.4;
    }
    .chat .message:hover { 
        background:rgba(255,255,255,0.09);
    }
    .chat .message.show { 
        opacity:1; 
        transform:translateY(0);
    }
.message { margin-bottom:3px; }
/* Mobile: larger product area above chat for better visibility */
@media (max-width: 768px){
    .products-overlay{ left:8px; right:8px; bottom:180px; max-width:calc(100% - 16px); padding:6px; }
    .products-carousel{ display:flex; gap:6px; overflow-x:auto; -webkit-overflow-scrolling:touch; padding-bottom:6px; align-items:flex-start; }
    .product-card{ display:inline-block; width:70%; min-width:140px; max-width:78%; box-shadow:0 6px 18px rgba(0,0,0,0.5); background:rgba(8,8,8,0.75); border-radius:10px; padding:6px; margin-right:6px; }
    .product-card .pc-top img{ width:16px; height:16px; border-radius:6px }
    .product-card .p-name{ font-size:10px; font-weight:700 }
    .product-card .p-price{ font-size:9px; color:#ffd700 }
    .product-card .p-stock{ font-size:8px; color:#ccc }
    /* Mobile: hide the textual "Taille:" label and keep only the size value */
    .variant-size-label{ display:none !important }
    /* Hide product name on mobile to keep a compact inline layout */
    .product-card .p-name{ display:none !important }
        /* Force smaller thumbnails/text on mobile (use !important to override inline styles) */
        .product-card .pc-top img{ width:16px !important; height:16px !important; border-radius:6px !important; object-fit:cover !important }
        .product-card img{ width:10px !important; height:10px !important; object-fit:cover !important }
        .products-carousel img{ max-width:100% !important; height:auto !important }
        .product-card .p-name{ font-size:11px; font-weight:700 }
        .product-card .p-price{ font-size:10px; color:#ffd700 }
        .product-card .p-stock{ font-size:9px; color:#ccc }
            /* Variant display tweaks on mobile: show only swatch + compact size badge */
            .p-variant{ display:flex; align-items:center; gap:6px }
            .variant-color-name{ display:none !important }
    .p-actions .btn-add, .p-actions .btn-buy{ padding:6px 8px; font-size:12px; border-radius:6px }
    /* Lift chat and reduce width so product area remains prominent */
    .chat{ 
        left:50% !important; 
        transform:translateX(-50%); 
        bottom:80px !important; 
        width:calc(100% - 24px) !important; 
        max-width:720px; 
        border-radius:16px; 
        padding:0;
        font-size:14px;
        max-height:45vh;
    }
    .chat .messages{ 
        max-height:35vh;
        padding:10px 12px;
    }
    .chat-input-wrapper {
        padding:10px 12px 12px;
    }
    .chat-input {
        padding:10px 45px 10px 14px;
        font-size:14px;
    }
    .chat-send-btn {
        width:32px;
        height:32px;
        right:18px;
    }
    /* Raise floating cart so it doesn't overlap products */
    #live-cart-float{ right:14px !important; bottom:120px !important }
}

// Owner: intervene request helpers
function _renderInterveneEntry(item){
    // item: { id, cust_id, name, ts, text }
    const container = document.createElement('div');
    container.className = 'intervene-entry';
    container.dataset.reqId = item.id || '';
    container.dataset.custId = item.cust_id || '';
    container.style.border = '1px solid rgba(255,255,255,0.06)';
    container.style.padding = '8px';
    container.style.borderRadius = '6px';
    container.style.background = 'linear-gradient(180deg, rgba(255,255,255,0.02), rgba(255,255,255,0.01))';
    container.style.boxSizing = 'border-box';
    container.style.width = '100%';
    const name = item.name || ('Utilisateur ' + (item.cust_id || ''));
    const t = new Date(item.ts || Date.now());
    // resolve photo (if provided) and build initials fallback
    const parts = String(name).trim().split(/\s+/);
    const initials = (parts.length === 1) ? (parts[0].slice(0,1).toUpperCase()) : ((parts[0].slice(0,1) + parts[parts.length-1].slice(0,1)).toUpperCase());
    const rawPhoto = (item.photo || item.avatar || item.image || item.profile_photo || '');
    let photoUrl = '';
    if(rawPhoto){
        if(/^https?:\/\//i.test(rawPhoto) || rawPhoto.startsWith('../') || rawPhoto.startsWith('/')) photoUrl = rawPhoto;
        else photoUrl = '../' + rawPhoto;
    }
    const minutes = Math.max(0, Math.floor((Date.now() - t.getTime()) / 60000));
    // build a compact human readable time (no external helper required)
    const humanTime = (function(){
        if(minutes <= 0) return "à l'instant";
        if(minutes === 1) return "il y a 1 minute";
        if(minutes < 60) return `il y a ${minutes} minutes`;
        const hrs = Math.floor(minutes/60);
        if(hrs === 1) return "il y a 1 heure";
        if(hrs < 24) return `il y a ${hrs} heures`;
        const days = Math.floor(hrs/24);
        return (days === 1) ? "il y a 1 jour" : `il y a ${days} jours`;
    })();
    container.innerHTML = `
        <div style="display:flex;gap:10px;align-items:flex-start">
            <div style="width:44px;height:44px;border-radius:50%;overflow:hidden;flex:0 0 44px">
                ${ photoUrl ? (`<img src="${escapeHtml(photoUrl)}" alt="avatar" style="width:44px;height:44px;object-fit:cover;display:block" onerror="this.style.display='none';this.nextElementSibling.style.display='flex'">`) : '' }
                <div style="width:44px;height:44px;border-radius:50%;background:linear-gradient(180deg,#222,#111);display:flex;align-items:center;justify-content:center;color:#fff;font-weight:800;font-size:16px;${photoUrl? 'display:none':'display:flex'}">${escapeHtml(initials)}</div>
            </div>
            <div style="flex:1;min-width:0;display:flex;flex-direction:column;gap:6px">
                <div style="display:flex;gap:8px;align-items:center;min-width:0">
                    <div style="opacity:0.9;font-size:13px">📍 <span class="intervene-time" data-ts="${escapeHtml(t.toISOString())}">${ minutes < 60 ? ('Dans le live depuis ' + minutes + ' min') : ( (Math.floor(minutes/60) < 24) ? ('il y a ' + Math.floor(minutes/60) + ' h') : ('il y a ' + Math.floor(minutes/60/24) + ' j') ) }</span></div>
                    <div style="font-weight:800;color:#ffd;min-width:0;overflow-wrap:break-word;word-break:break-word">👤 <span style="font-weight:700;color:#fff">${escapeHtml(name)}</span> <span style="font-weight:700;color:#9ef">(connecté)</span></div>
                </div>
                <div class="intervene-payload">${escapeHtml(item.text || '')}</div>
                <div class="intervene-actions" style="margin-top:6px;display:flex;gap:8px;justify-content:flex-end">
                    <button class="btn-accept" style="background:#16a34a;border:0;color:#fff;padding:6px 8px;border-radius:8px;cursor:pointer;font-size:13px;white-space:nowrap">✅ Accepter</button>
                    <button class="btn-wait" style="background:#f59e0b;border:0;color:#111;padding:6px 8px;border-radius:8px;cursor:pointer;font-size:13px;white-space:nowrap">⏳ Attendre</button>
                    <button class="btn-reject" style="background:#ef4444;border:0;color:#fff;padding:6px 8px;border-radius:8px;cursor:pointer;font-size:13px;white-space:nowrap">❌ Refuser</button>
                </div>
            </div>
        </div>
        <div class="intervene-details" style="margin-top:8px;padding-top:6px;border-top:1px dashed rgba(255,255,255,0.04);font-size:13px;opacity:0.95">
            <div class="intervene-loading" style="opacity:0.6">Chargement des éléments du client…</div>
            <div class="intervene-events" style="display:none;flex-direction:column;gap:6px"></div>
        </div>
    `;
    // attach handlers
    const reqId = item.id || '';
    const custId = item.cust_id || '';
    container.querySelector('.btn-accept').addEventListener('click', ()=> handleInterveneAction(reqId, custId, 'accepted', container));
    container.querySelector('.btn-wait').addEventListener('click', ()=> handleInterveneAction(reqId, custId, 'waiting', container));
    container.querySelector('.btn-reject').addEventListener('click', ()=> handleInterveneAction(reqId, custId, 'rejected', container));
    return container;
}

function addInterveneRequest(item){
    try{
        // skip requests removed locally to avoid re-adding after optimistic removal
        try{ window._interveneLocallyRemoved = window._interveneLocallyRemoved || {}; }catch(e){}
        if(item && item.id && window._interveneLocallyRemoved && window._interveneLocallyRemoved[item.id]){
            console.info('addInterveneRequest: skipping locally removed request', item.id);
            return;
        }
        if(item && item.cust_id && window._interveneLocallyRemoved && window._interveneLocallyRemoved['cust_'+String(item.cust_id)]){
            console.info('addInterveneRequest: skipping locally removed customer', item.cust_id);
            return;
        }
        const list = document.getElementById('intervene-list');
        const empty = document.getElementById('intervene-empty');
        const panel = document.getElementById('intervene-panel');
        const badge = document.getElementById('intervene-badge');
        const countLabel = document.getElementById('intervene-count');
        if(!list) return;
        // avoid duplicates by req id
        const existing = list.querySelector(`.intervene-entry[data-req-id='${item.id}']`);
        if(existing) return;
        // ensure live_id is available on the item for later lookups
        if(!item.live_id) item.live_id = item.liveId || LIVE_ID;
        const entry = _renderInterveneEntry(item);
        list.insertBefore(entry, list.firstChild);
        // update global badge/preview based on actual list
        try{ updateInterveneSummary(); }catch(e){}
        // show per-live notify badge if applicable
        try{
            if(item && item.live_id){ const notify = document.getElementById('notify-'+item.live_id); if(notify){ notify.style.display='inline-block'; setTimeout(()=>{ notify.style.display='none'; },2000); } }
        }catch(e){}

        // fetch and show events related to this client for context
        (async function(){
            try{
                const detailsWrap = entry.querySelector('.intervene-details');
                const loading = detailsWrap ? detailsWrap.querySelector('.intervene-loading') : null;
                const eventsWrap = detailsWrap ? detailsWrap.querySelector('.intervene-events') : null;
                if(loading) loading.style.display = 'block';
                if(eventsWrap) eventsWrap.style.display = 'none';
                const evs = await fetchClientEvents(String(item.live_id || LIVE_ID), String(item.cust_id || ''));
                if(loading) loading.style.display = 'none';
                if(!eventsWrap) return;
                if(!evs || evs.length===0){
                    eventsWrap.innerHTML = '<div style="opacity:0.6">Aucun élément trouvé pour ce client.</div>';
                    eventsWrap.style.display = 'flex';
                    return;
                }
                eventsWrap.innerHTML = '';
                evs.forEach(ev=>{
                    try{
                        const p = document.createElement('div');
                        p.style.padding = '6px 0';
                        p.style.borderBottom = '1px solid rgba(255,255,255,0.02)';
                        const payload = (typeof ev.payload === 'string') ? (function(){ try{return JSON.parse(ev.payload);}catch(e){return {text: ev.payload}; } })() : (ev.payload||{});
                        const text = payload && (payload.text||payload.message||payload.msg) ? (payload.text||payload.message||payload.msg) : (ev.event_action || ev.event_type || 'Événement');
                        const at = ev.created_at ? new Date(ev.created_at) : new Date();
                        p.innerHTML = `<div style="font-weight:700;color:#fff;">${escapeHtml(ev.event_action||ev.event_type||'Événement')}</div><div style="opacity:0.9;margin-top:4px">${escapeHtml(text)}</div><div style="opacity:0.6;margin-top:6px;font-size:12px">${formatElapsed(at)} • ${escapeHtml(at.toLocaleString())}</div>`;
                        eventsWrap.appendChild(p);
                    }catch(e){ }
                });
                eventsWrap.style.display = 'flex';
                // refresh global badge again in case events change count
                try{ const badge = document.getElementById('intervene-badge'); const countLabel = document.getElementById('intervene-count'); if(badge){ const cur = list.children.length; badge.textContent = cur; if(countLabel) countLabel.textContent = '('+cur+')'; } }catch(e){}
            }catch(e){ console.error('fetchClientEvents for entry err', e); try{ entry.querySelector('.intervene-loading').textContent = 'Erreur chargement.' }catch(_){} }
        })();
        empty.style.display = 'none';
    }catch(e){console.error('addInterveneRequest err', e)}
    try{ window.addInterveneRequest = addInterveneRequest; }catch(e){}
}

function removeInterveneRequestByNode(node){
    try{
        const badge = document.getElementById('intervene-badge');
        const countLabel = document.getElementById('intervene-count');
        const list = document.getElementById('intervene-list');
        const empty = document.getElementById('intervene-empty');
        console.info('removeInterveneRequestByNode called', { node, listExists: !!list });
        if(!node){ console.warn('removeInterveneRequestByNode: node is falsy'); return; }
        // if passed a nested element, find parent entry
        let entry = (node.classList && node.classList.contains('intervene-entry')) ? node : (node.closest ? node.closest('.intervene-entry') : null);
        if(!entry){ console.warn('removeInterveneRequestByNode: no .intervene-entry ancestor found for', node); return; }
        if(!list) { console.warn('removeInterveneRequestByNode: intervene-list not found'); entry.remove(); return; }
        const reqId = entry.getAttribute('data-req-id');
        const custId = entry.getAttribute('data-cust-id') || entry.dataset && (entry.dataset.custId || entry.dataset.custid) || null;
        console.info('removing entry', { reqId, custId });
        entry.remove();
        // refresh badge and preview
        try{ updateInterveneSummary(); }catch(e){ console.error('error updating summary after removal', e); }
    }catch(e){console.error('removeInterveneRequestByNode err', e)}
}

// Remove entries by request id or customer id (robust fallback)
function removeInterveneByReqOrCust(reqId, custId){
    try{
        const list = document.getElementById('intervene-list');
        if(!list) { console.warn('removeInterveneByReqOrCust: list not found'); return; }
        let removed = 0;
        const entries = Array.from(list.querySelectorAll('.intervene-entry'));
        entries.forEach(e=>{
            try{
                const rid = e.getAttribute('data-req-id') || '';
                const cid = e.getAttribute('data-cust-id') || (e.dataset && (e.dataset.custId || e.dataset.custid)) || '';
                const payloadText = (e.querySelector('.intervene-payload') || {}).textContent || '';
                if((reqId && String(rid) === String(reqId)) || (custId && String(cid) === String(custId)) || (custId && payloadText && payloadText.indexOf(String(custId)) !== -1)){
                    try{ removeInterveneRequestByNode(e); removed++; }catch(ex){}
                }
            }catch(ex){}
        });
        if(removed===0) console.info('removeInterveneByReqOrCust: no matching entries removed', { reqId, custId });
        else console.info('removeInterveneByReqOrCust: removed', removed);
    }catch(e){ console.error('removeInterveneByReqOrCust err', e); }
}

// ====== LIVEKIT CONFIGURATION ======
// Configuration is now loaded from config_livekit.js
// This ensures LIVEKIT_WS_URL is properly set before any connection attempts

if (typeof LIVEKIT_WS_URL === 'undefined') {
    console.warn('⚠️ LIVEKIT_WS_URL not defined in config_livekit.js');
    console.warn('This will cause video connections to fail!');
    // Fallback to localhost (development only)
    window.LIVEKIT_WS_URL = 'ws://localhost:7880';
    console.log('Using fallback:', LIVEKIT_WS_URL);
}

// Update badge count and show a short preview of the latest pending request
function updateInterveneSummary(){
    try{
        const list = document.getElementById('intervene-list');
        const badge = document.getElementById('intervene-badge');
        const countLabel = document.getElementById('intervene-count');
        const latest = document.getElementById('intervene-latest');
        const empty = document.getElementById('intervene-empty');
        const cur = list ? list.children.length : 0;
        if(badge){ badge.textContent = cur; badge.style.display = 'inline-block'; }
        if(countLabel) countLabel.textContent = '('+cur+')';
        try{ const inline = document.getElementById('intervene-count-inline'); if(inline){ inline.textContent = String(cur); inline.style.display = 'inline-block'; } }catch(e){}
        if(cur === 0){ if(empty) empty.style.display = 'block'; if(latest) latest.style.display = 'none'; return; }
        // show preview from the newest entry (first child)
        try{
            const entry = list.children[0];
            if(!entry){ if(latest) latest.style.display = 'none'; return; }
            let preview = '';
            try{ preview = (entry.querySelector('.intervene-payload') || {}).textContent || ''; }catch(e){}
            if(!preview){
                try{ preview = entry.querySelector('.intervene-time') ? entry.querySelector('.intervene-time').textContent : ''; }catch(e){}
            }
            if(!preview) preview = entry.textContent || '';
            if(latest){ latest.textContent = preview.trim().slice(0,120); latest.title = preview.trim(); latest.style.display = 'inline-block'; }
        }catch(e){ if(latest) latest.style.display = 'none'; }
    }catch(e){ console.error('updateInterveneSummary err', e); }
}

// make the latest preview clickable to open/refresh the panel
try{
    document.addEventListener('click', function(ev){
        try{
            const latest = document.getElementById('intervene-latest');
            if(!latest) return;
            if(ev.target === latest || latest.contains(ev.target)){
                const panel = document.getElementById('intervene-panel');
                if(panel) panel.style.display = (panel.style.display === 'block') ? 'none' : 'block';
                try{ if(typeof loadPendingInterveneRequests === 'function') loadPendingInterveneRequests(); }catch(e){}
            }
        }catch(e){}
    }, true);
}catch(e){}

function handleInterveneAction(reqId, custId, action, containerNode){
    try{
        console.log('🔵 handleInterveneAction called', { reqId, custId, action, hasContainer: !!containerNode });
        console.log('🔵 containerNode:', containerNode);
        console.log('🔵 action type:', typeof action, 'value:', action);
        
        // prevent double-processing of the same logical action
        try{ window._interveneProcessed = window._interveneProcessed || {}; }catch(e){}
        const _procKey = String(reqId) + '|' + String(custId) + '|' + String(action);
        if(window._interveneProcessed[_procKey]){
            console.log('intervene action already processed, skipping', _procKey);
            return;
        }
        window._interveneProcessed[_procKey] = true;
        
        try{ window._lastRealHandled = { reqId, custId, action, ts: Date.now() }; }catch(e){}
        
        // TRAITEMENT SPECIAL POUR ACCEPTED: accepter la demande et démarrer le live
        if(action === 'accepted' && containerNode){
            console.log('🟢 Action is ACCEPTED - Starting live immediately');
            
            try{
                // 1. Arrêter le countdown s'il existe
                if(containerNode._waitInterval){
                    clearInterval(containerNode._waitInterval);
                    containerNode._waitInterval = null;
                    console.log('✅ Countdown stopped');
                }
                
                // 2. Supprimer le countdown visual s'il existe
                const countdown = containerNode.querySelector('.intervene-waiting-countdown');
                if(countdown){
                    countdown.remove();
                    console.log('✅ Countdown UI removed');
                }
                
                // 3. Désactiver tous les boutons
                const btns = containerNode.querySelectorAll('button');
                btns.forEach(b=>{ 
                    b.setAttribute('disabled','disabled'); 
                    b.dataset._oldText = b.textContent; 
                    b.textContent = '…'; 
                });
                
            }catch(e){ 
                console.error('❌ Error in accepted handler:', e); 
            }
        }
        
        // TRAITEMENT SPECIAL POUR WAITING: créer le countdown immédiatement
        if(action === 'waiting' && containerNode){
            console.log('🟡 Action is WAITING - FORCE creating countdown NOW');
            
            try{
                // Supprimer le countdown existant s'il y en a un
                const existingCountdown = containerNode.querySelector('.intervene-waiting-countdown');
                if(existingCountdown){
                    console.log('🗑️ Removing existing countdown');
                    existingCountdown.remove();
                }
                
                // 1. Cacher SEULEMENT le bouton "Attendre" - garder Accepter et Refuser visibles
                const waitBtn = containerNode.querySelector('.btn-wait');
                if(waitBtn){
                    waitBtn.style.display = 'none';
                    console.log('✅ Wait button hidden');
                }
                
                // 2. Créer et afficher le compte à rebours
                const countdownDiv = document.createElement('div');
                countdownDiv.className = 'intervene-waiting-countdown';
                countdownDiv.style.cssText = 'background:linear-gradient(90deg,#f59e0b,#d97706);color:#000;padding:12px 16px;border-radius:8px;font-weight:800;font-size:16px;text-align:center;margin-top:10px;box-shadow:0 4px 12px rgba(245,158,11,0.5);border:2px solid #d97706;display:block !important';
                
                // Récupérer le nom du client depuis l'entrée
                const clientNameEl = containerNode.querySelector('.intervene-payload');
                let clientName = 'Client';
                if(clientNameEl && clientNameEl.textContent){
                    const match = clientNameEl.textContent.match(/^(.+?)\s+demande/i);
                    if(match) clientName = match[1];
                }
                
                countdownDiv.innerHTML = `⏱️ <strong style="font-size:18px;display:block;margin-bottom:8px">${clientName}</strong><span style="font-size:14px;opacity:0.9;display:block;margin-bottom:4px">🕐 A demandé à intervenir et patiente</span><span class="countdown-timer" style="font-size:28px;color:#111;font-weight:900;display:block;margin-top:6px">5:00</span>`;
                
                containerNode.appendChild(countdownDiv);
                console.log('✅ Countdown FORCE created and appended to containerNode');
                console.log('✅ Countdown has class:', countdownDiv.className);
                console.log('✅ Countdown in DOM:', document.body.contains(countdownDiv));
                
                // 3. Démarrer le timer
                const timerSpan = countdownDiv.querySelector('.countdown-timer');
                if(timerSpan){
                    const waitSeconds = 300;
                    const expiresAt = Date.now() + (waitSeconds * 1000);
                    
                    // Stocker dans dataset pour la prolongation
                    countdownDiv.dataset.expiresAt = expiresAt;
                    countdownDiv.dataset.custId = custId;
                    console.log('✅ Countdown dataset set: custId=', custId, 'expiresAt=', expiresAt);
                    
                    const updateTimer = ()=>{
                        try{
                            // Lire depuis dataset (peut être mis à jour dynamiquement)
                            const currentExpiresAt = Number(countdownDiv.dataset.expiresAt || expiresAt);
                            // CORRECTION CRITIQUE: Utiliser Math.ceil pour arrondir vers le HAUT
                            const msRemaining = currentExpiresAt - getSyncedNow();
                            const remaining = (msRemaining <= 0) ? 0 : Math.ceil(msRemaining / 1000);
                            const mm = Math.floor(remaining / 60);
                            const ss = remaining % 60;
                            timerSpan.textContent = (mm < 10 ? '0'+mm : mm) + ':' + (ss < 10 ? '0'+ss : ss);
                            
                            // Log toutes les 10 secondes pour vérifier que ça compte
                            if(remaining % 10 === 0){
                                console.log('⏱️ Timer update:', timerSpan.textContent, 'remaining:', remaining);
                            }
                            
                            if(remaining <= 0){
                                countdownDiv.style.background = 'linear-gradient(90deg,#ef4444,#dc2626)';
                                countdownDiv.style.borderColor = '#ef4444';
                                countdownDiv.innerHTML = '⚠️ <strong style="color:#fff">TEMPS ÉCOULÉ</strong><br><span style="font-size:14px;color:#fff">Le client attend toujours</span>';
                                if(containerNode._waitInterval){ 
                                    clearInterval(containerNode._waitInterval); 
                                    containerNode._waitInterval = null; 
                                }
                            }
                        }catch(e){ console.error('timer update err', e); }
                    };
                    
                    updateTimer();
                    if(containerNode._waitInterval) clearInterval(containerNode._waitInterval);
                    containerNode._waitInterval = setInterval(updateTimer, 1000);
                    console.log('✅ Timer started with interval');
                    
                    // Vérifier après 1 seconde que le countdown est toujours là
                    setTimeout(() => {
                        console.log('🔍 After 1s - countdown still in DOM?', document.body.contains(countdownDiv));
                        console.log('🔍 After 1s - all countdowns:', document.querySelectorAll('.intervene-waiting-countdown').length);
                    }, 1000);
                }
            }catch(e){ 
                console.error('❌ Error in waiting handler:', e); 
            }
        }
        
        // disable buttons inside the container to prevent double clicks (sauf pour waiting - déjà fait)
        try{
            if(containerNode && action !== 'waiting'){
                const btns = containerNode.querySelectorAll('button');
                btns.forEach(b=>{ b.setAttribute('disabled','disabled'); b.dataset._oldText = b.textContent; b.textContent = '…'; });
            }
        }catch(e){}
        
        // Si refus après attente: nettoyer le countdown et retirer l'entrée
        if(action === 'rejected' || action === 'refused'){
            try{
                if(containerNode){
                    // Arrêter le timer d'attente s'il existe
                    if(containerNode._waitInterval){
                        clearInterval(containerNode._waitInterval);
                        containerNode._waitInterval = null;
                    }
                    // Supprimer le countdown s'il existe
                    const countdown = containerNode.querySelector('.intervene-waiting-countdown');
                    if(countdown) countdown.remove();
                }
            }catch(e){ console.error('cleanup countdown err', e); }
        }
        
        // optimistic UI: remove entry immediately (sauf pour waiting - on garde l'entrée)
        try{
            if(containerNode && action !== 'waiting'){
                try{ removeInterveneRequestByNode(containerNode); }catch(e){ console.warn('optimistic remove failed', e); }
            }
        }catch(e){}
        // send decision to server so it can be persisted or trigger notifications
        const isReject = (action === 'rejected' || action === 'refused');
        const isAccept = (action === 'accepted');
        
        // use correct spelling for server action; support dedicated actions
        let serverAction = 'intervene_response';
        if(action === 'waiting') serverAction = 'intervention_waiting';
        else if(isAccept) serverAction = 'intervention_accepted';
        else if(isReject) serverAction = 'intervention_refused';
        
        const origTextEl = containerNode ? containerNode.querySelector('.intervene-payload') : null;
        const origText = origTextEl ? (origTextEl.textContent || '') : '';
        const payloadObj = { request_id: reqId, target_cust_id: custId, response: action, original_text: origText };
        
        // Ajouter provider_id si c'est une acceptation
        if(isAccept) {
            // Si on est propriétaire du live (vendeur/fournisseur), utiliser SELLER_ID, sinon CURRENT_CUST_ID
            const providerId = (typeof IS_OWNER !== 'undefined' && IS_OWNER && typeof SELLER_ID !== 'undefined') ? SELLER_ID : currentCustForRequest;
            payloadObj.provider_id = providerId; // L'ID du fournisseur qui accepte
            console.log('🔧 Provider acceptation:', {providerId, IS_OWNER, SELLER_ID, CURRENT_CUST_ID: currentCustForRequest});
        }
        
        // for waiting, include a recommended waiting window (seconds) and a friendly message
        if(action === 'waiting'){
            try{ 
                payloadObj.waiting_seconds = 300; 
                // NE PAS envoyer expires_at - le serveur le générera pour synchronisation parfaite
                payloadObj.waiting_message = '⏳ En attente du fournisseur\nLe fournisseur vous a demandé de patienter. Il reprendra l\'échange dans quelques minutes. Merci pour votre patience.'; 
            }catch(e){}
        }
        // use safe access for globals that may be declared later in the script
        const liveIdForRequest = (typeof LIVE_ID !== 'undefined') ? LIVE_ID : '';
        const currentCustForRequest = (typeof CURRENT_CUST_ID !== 'undefined') ? CURRENT_CUST_ID : '';
        // mark as processing immediately to avoid fallback duplicate
        try{ window._interveneProcessed[_procKey] = true; }catch(e){}
        fetch('../ajax_live_activity.php', {
            method: 'POST', credentials: 'same-origin', headers: {'Content-Type':'application/json'},
            body: JSON.stringify({ live_id: liveIdForRequest, cust_id: currentCustForRequest, action: serverAction, payload: JSON.stringify(payloadObj) })
        }).then(async (res)=>{
            let ok = false; let data = null;
            try{ data = await res.json(); ok = !!(data && data.success); }catch(e){ console.warn('response parse err', e); }
            if(ok){
                console.log('intervene action recorded', data);
                
                // Si action = waiting, créer IMMÉDIATEMENT le countdown côté fournisseur
                // Utiliser expires_at du payload pour synchronisation parfaite
                if(action === 'waiting' && containerNode && data.event){
                    try{
                        // CRITIQUE: Utiliser expires_at du payload (déjà en millisecondes serveur)
                        let expiresAt;
                        if(data.event.payload) {
                            try {
                                const eventPayload = typeof data.event.payload === 'string' ? JSON.parse(data.event.payload) : data.event.payload;
                                if(eventPayload.expires_at && Number(eventPayload.expires_at) > 0) {
                                    expiresAt = Number(eventPayload.expires_at);
                                    console.log('✅ Fournisseur (immédiat): Utilisation de expires_at du serveur:', expiresAt);
                                } else if(eventPayload.created_at_ms && Number(eventPayload.created_at_ms) > 0) {
                                    expiresAt = Number(eventPayload.created_at_ms) + 300000; // 5 minutes
                                    console.log('✅ Fournisseur (immédiat): Calcul depuis created_at_ms');
                                }
                            } catch(e) {
                                console.warn('Erreur parsing payload serveur:', e);
                            }
                        }
                        
                        // Fallback si pas d'expires_at
                        if(!expiresAt) {
                            expiresAt = getSyncedNow() + 300000;
                            console.warn('⚠️ Fournisseur (immédiat): Fallback getSyncedNow()');
                        }
                        
                        console.log('🚀 Création IMMÉDIATE du countdown fournisseur');
                        
                        // Cacher le bouton Attendre
                        const waitBtn = containerNode.querySelector('.btn-wait');
                        if(waitBtn) waitBtn.style.display = 'none';
                        
                        // Créer le countdown
                        const countdownDiv = document.createElement('div');
                        countdownDiv.className = 'intervene-waiting-countdown';
                        countdownDiv.style.cssText = 'background:linear-gradient(90deg,#f59e0b,#d97706);color:#000;padding:12px 16px;border-radius:8px;font-weight:800;font-size:16px;text-align:center;margin-top:10px;box-shadow:0 4px 12px rgba(245,158,11,0.5);border:2px solid #d97706;display:block !important';
                        
                        // Récupérer le nom du client
                        const clientNameEl = containerNode.querySelector('.intervene-payload');
                        let clientName = 'Client';
                        if(clientNameEl && clientNameEl.textContent){
                            const match = clientNameEl.textContent.match(/^(.+?)\s+demande/i);
                            if(match) clientName = match[1];
                        }
                        
                        countdownDiv.innerHTML = `⏱️ <strong style="font-size:18px;display:block;margin-bottom:8px">${clientName}</strong><span style="font-size:14px;opacity:0.9;display:block;margin-bottom:4px">🕐 A demandé à intervenir et patiente</span><span class="countdown-timer" style="font-size:28px;color:#111;font-weight:900;display:block;margin-top:6px">5:00</span>`;
                        
                        // Utiliser le expiresAt du serveur
                        countdownDiv.dataset.expiresAt = expiresAt;
                        countdownDiv.dataset.custId = custId;
                        
                        containerNode.appendChild(countdownDiv);
                        
                        // Démarrer le timer
                        const timerSpan = countdownDiv.querySelector('.countdown-timer');
                        if(timerSpan){
                            const updateTimer = ()=>{
                                const expiresAt = Number(countdownDiv.dataset.expiresAt);
                                const msRemaining = expiresAt - getSyncedNow();
                                
                                // CORRECTION CRITIQUE: Utiliser Math.ceil pour uniformiser avec le client
                                // Tant qu'il reste des millisecondes (même 1ms), on affiche au moins 1 seconde
                                let remaining;
                                if(msRemaining <= 0){
                                    // Vraiment expiré (y compris la marge négative)
                                    remaining = 0;
                                } else {
                                    // Math.ceil : arrondir vers le HAUT
                                    // Si msRemaining = 1ms → remaining = 1 seconde
                                    // Si msRemaining = 999ms → remaining = 1 seconde  
                                    // Si msRemaining = 1001ms → remaining = 2 secondes
                                    remaining = Math.ceil(msRemaining / 1000);
                                }
                                
                                const mm = Math.floor(remaining / 60);
                                const ss = remaining % 60;
                                timerSpan.textContent = (mm < 10 ? '0'+mm : mm) + ':' + (ss < 10 ? '0'+ss : ss);
                                
                                // Arrêter seulement si vraiment expiré (avec une marge de 500ms)
                                if(msRemaining < -500){
                                    countdownDiv.style.background = 'linear-gradient(90deg,#ef4444,#dc2626)';
                                    countdownDiv.innerHTML = '⚠️ <strong style="color:#fff">TEMPS ÉCOULÉ</strong>';
                                    if(containerNode._waitInterval){ clearInterval(containerNode._waitInterval); containerNode._waitInterval = null; }
                                }
                            };
                            
                            updateTimer();
                            if(containerNode._waitInterval) clearInterval(containerNode._waitInterval);
                            containerNode._waitInterval = setInterval(updateTimer, 1000);
                        }
                        
                        console.log('✅ Countdown fournisseur créé IMMÉDIATEMENT avec timestamp serveur');
                    }catch(e){ console.error('Erreur création countdown fournisseur:', e); }
                }
                
                // optimistic UI: remove request from list (sauf pour waiting - on garde l'entrée avec le countdown)
                if(action !== 'waiting'){
                    removeInterveneRequestByNode(containerNode);
                }
                
                // Si action = accepted, afficher un message de confirmation côté fournisseur
                if(action === 'accepted'){
                    try{
                        showLiveBubble(liveIdForRequest, { 
                            type: 'system', 
                            text: '🟢 Demande acceptée\nVous êtes maintenant en communication avec le client.' 
                        });
                        appendPersistentMessage(liveIdForRequest, { 
                            type: 'system', 
                            text: '🟢 Demande acceptée\nVous êtes maintenant en communication avec le client.', 
                            ts: Date.now() 
                        });
                        console.log('✅ Acceptance confirmation displayed for supplier');
                        try{
                            setActiveIntervention(liveIdForRequest, custId);
                            // UTILISER LE SYSTÈME WEBRTC PROFESSIONNEL
                            console.log('🚀 Utilisation Système WebRTC Professionnel pour le fournisseur');
                            
                            // Récupérer le session_id depuis la réponse du serveur
                            let sessionId = null;
                            if(data && data.event && data.event.payload){
                                try{
                                    const eventPayload = typeof data.event.payload === 'string' ? JSON.parse(data.event.payload) : data.event.payload;
                                    sessionId = eventPayload.session_id;
                                    console.log('✅ Session ID trouvé dans la réponse:', sessionId);
                                }catch(e){
                                    console.error('❌ Erreur parsing payload:', e);
                                }
                            }
                            
                            // Fallback: récupérer depuis l'attribut du container
                            if(!sessionId && containerNode){
                                sessionId = containerNode.getAttribute('data-session-id');
                            }
                            
                            if(sessionId && typeof providerAcceptAndConnect === 'function'){
                                const providerId = (typeof IS_OWNER !== 'undefined' && IS_OWNER && typeof SELLER_ID !== 'undefined') ? SELLER_ID : currentCustForRequest;
                                providerAcceptAndConnect(liveIdForRequest, sessionId, providerId);
                            }else{
                                console.error('❌ Session ID non trouvé ou fonction non disponible');
                                showToast('error', 'Erreur: Session ID manquant');
                            }
                        }catch(e){ console.error('provider webrtc connect err', e); }
                    }catch(e){ console.error('Failed to show acceptance message:', e); }
                }
                
                try{ if(typeof showToast === 'function') showToast('success', 'Réponse envoyée'); else console.log('Réponse envoyée'); }catch(e){}
            }else{
                console.error('intervene action failed', data);
                try{ const btns = containerNode ? containerNode.querySelectorAll('button') : []; btns.forEach(b=>{ b.removeAttribute('disabled'); b.textContent = b.dataset._oldText || b.textContent; }); }catch(e){}
                try{ if(typeof showToast === 'function') showToast('error', 'Erreur serveur'); else alert('Erreur serveur'); }catch(e){ alert('Erreur serveur'); }
            }
        }).catch((err)=>{
            console.error('network err', err);
            try{ const btns = containerNode ? containerNode.querySelectorAll('button') : []; btns.forEach(b=>{ b.removeAttribute('disabled'); b.textContent = b.dataset._oldText || b.textContent; }); }catch(e){}
            try{ if(typeof showToast === 'function') showToast('error', 'Erreur réseau'); else alert('Erreur réseau'); }catch(e){ alert('Erreur réseau'); }
        });
    }catch(e){console.error(e)}
}

// Ensure the real implementation is available on the global object
try{
    // expose the real implementation and flush any queued calls
    window._realHandleInterveneAction = handleInterveneAction;
    window.handleInterveneAction = handleInterveneAction;
    if(window._interveneQueue && window._interveneQueue.length){
        const q = window._interveneQueue.splice(0);
        q.forEach(args=>{ try{ handleInterveneAction.apply(null, args); }catch(e){ console.error('flush queued intervene action err', e); } });
    }
}catch(e){}

document.addEventListener('DOMContentLoaded', function(){
    console.log('🚀 DOMContentLoaded fired - Setting up event handlers and polling');
    console.log('🔍 Checking polling conditions:', {IS_LOGGED_IN, CURRENT_CUST_ID, LIVE_ID});
    
    try{
        const ib = document.getElementById('intervene-btn');
        const panel = document.getElementById('intervene-panel');
        const closeBtn = document.getElementById('intervene-close');
        if(ib && panel){
            ib.addEventListener('click', ()=>{ panel.style.display = (panel.style.display === 'none' || panel.style.display === '') ? 'block' : 'none'; });
            closeBtn && closeBtn.addEventListener('click', ()=> panel.style.display = 'none');
        }
    }catch(e){}

        // If logged-in customer, poll for events targeted to them to catch 'intervention_waiting' actions
        try{
            console.log('🧪 Testing polling condition:', IS_LOGGED_IN && CURRENT_CUST_ID && LIVE_ID > 0);
            if(IS_LOGGED_IN && CURRENT_CUST_ID && LIVE_ID > 0){
                console.log('🔄 Starting client event polling for CURRENT_CUST_ID:', CURRENT_CUST_ID, 'LIVE_ID:', LIVE_ID);
                setInterval(async ()=>{
                    try{
                        const evs = await fetchClientEvents(LIVE_ID, CURRENT_CUST_ID);
                        if(!Array.isArray(evs)) return;
                        
                        // PREMIÈRE PASSE : Traiter les refus et acceptations EN PREMIER
                        // pour définir les flags avant de traiter les événements d'attente
                        evs.forEach(ev=>{
                            try{
                                const act = ev.action || ev.event || ev.event_action || ev.type || '';
                                
                                // ACCEPTATION: Le fournisseur a accepté la demande
                                if(String(act) === 'intervention_accepted' || String(act) === 'accepted' || String(act) === 'accepted_by_seller'){
                                    console.log('✅ Provider accepted - clearing waiting UI and starting live');
                                    console.log('📊 Event data:', ev);
                                    clearInterveneWaiting(String(ev.live_id || LIVE_ID));
                                    localStorage.removeItem(`intervene_waiting_cleared_${ev.live_id || LIVE_ID}`);
                                    // Afficher le message d'acceptation
                                    try{ 
                                        showLiveBubble(LIVE_ID, { 
                                            type: 'system', 
                                            text: '✅ Le fournisseur a accepté votre demande.\nLe live commence maintenant.' 
                                        }); 
                                        appendPersistentMessage(LIVE_ID, { 
                                            type: 'system', 
                                            text: '✅ Le fournisseur a accepté votre demande.\nLe live commence maintenant.', 
                                            ts: Date.now() 
                                        }); 
                                    }catch(e){}
                                    try{
                                        console.log('🔧 Setting active intervention for live_id:', ev.live_id || LIVE_ID);
                                        console.log('🔧 Event data:', JSON.stringify(ev));
                                        const sessionId = ev.session_id || window._clientLiveKitSessionId;
                                        console.log('🔧 SessionId:', sessionId, 'from event:', ev.session_id, 'from window:', window._clientLiveKitSessionId);
                                        window._activeIntervention = {
                                            liveId: String(ev.live_id || LIVE_ID),
                                            clientId: String(CURRENT_CUST_ID),
                                            sessionId: sessionId
                                        };
                                        // Correction : démarrage automatique de la vidéo et du bouton comme avant
                                        console.log('🔧 Checking function:', typeof clientStartWebRTCWithExistingSession, 'sessionId:', sessionId);
                                        if(typeof clientStartWebRTCWithExistingSession === 'function'){
                                            // Attempt with retries to ensure client publishes (useful for flaky permissions/auto-play)
                                            async function attemptClientStart(retries = 3, delayMs = 2000){
                                                for(let i=0;i<retries;i++){
                                                    try{
                                                        console.log(`🔁 client start attempt ${i+1}/${retries}`);
                                                        const ok = await clientStartWebRTCWithExistingSession(ev.live_id || LIVE_ID, CURRENT_CUST_ID, sessionId || null);
                                                        console.log('📞 clientStartWebRTCWithExistingSession result:', ok);
                                                        if(ok && window._clientLiveKitRoom){
                                                            return true;
                                                        }
                                                    }catch(err){
                                                        console.error('❌ clientStart attempt error:', err);
                                                    }
                                                    await new Promise(r => setTimeout(r, delayMs));
                                                }
                                                return false;
                                            }

                                            const started = await attemptClientStart(3, 2000);
                                            if(!started){
                                                console.warn('⚠️ Échec démarrage client après tentatives - demander interaction utilisateur');
                                                try{ showClientStartButton(); }catch(e){}
                                                try{ showLiveBubble(LIVE_ID, { type:'system', text: "🔒 Veuillez autoriser la caméra pour démarrer l'intervention." }); }catch(e){}
                                            }
                                        }else{
                                            console.error('❌ Fonction clientStartWebRTCWithExistingSession NON DISPONIBLE');
                                        }
                                    }catch(e){ console.error('❌ client webrtc connect err', e); }
                                }
                                
                                // ACCEPTATION ANCIENNE (pour compatibilité)
                                if(String(act) === 'intervene_response'){
                                    console.log('✅ Provider accepted (old) - clearing waiting UI');
                                    clearInterveneWaiting(String(ev.live_id || LIVE_ID));
                                    localStorage.removeItem(`intervene_waiting_cleared_${ev.live_id || LIVE_ID}`);
                                    try{ appendPersistentMessage(LIVE_ID, { type: 'system', text: '✅ Le fournisseur a repris l\'échange', ts: Date.now() }); }catch(e){}
                                }
                                
                                // REFUS: Le fournisseur a refusé
                                if(String(act) === 'intervention_refused' || String(act) === 'refused' || String(act) === 'rejected'){
                                    console.log('❌ Provider refused - clearing waiting UI and applying cooldown');
                                    // D'abord supprimer complètement l'UI d'attente
                                    clearInterveneWaiting(String(ev.live_id || LIVE_ID));
                                    
                                    // Forcer la suppression de tout message d'attente visible
                                    try{
                                        const allWaitingMsgs = document.querySelectorAll('.intervene-static-message');
                                        console.log('🧹 Force removing', allWaitingMsgs.length, 'waiting messages');
                                        allWaitingMsgs.forEach(m => m.remove());
                                    }catch(e){}
                                    
                                    // Ensuite appliquer le cooldown de 1 minute
                                    try{ 
                                        setInterveneCooldown(String(ev.live_id || LIVE_ID), 60, '⏳ Le fournisseur a refusé votre demande.\nVous pourrez redemander dans 1 minute.'); 
                                    }catch(e){ console.error('Failed to set cooldown', e); }
                                    try{ appendPersistentMessage(LIVE_ID, { type: 'system', text: '❌ Le fournisseur a refusé votre demande d\'intervention', ts: Date.now() }); }catch(e){}
                                }

                                // FIN: intervention terminée
                                if(String(act) === 'intervention_ended' || String(act) === 'intervention_end'){
                                    console.log('%c⛔ INTERVENTION TERMINÉE - NETTOYAGE IMMÉDIAT', 'background: #f00; color: #fff; font-size: 20px; font-weight: bold;');
                                    
                                    // 🔥 Supprimer le toast de connexion IMMÉDIATEMENT
                                    if(typeof window.removeConnectionToast === 'function') {
                                        window.removeConnectionToast();
                                    }
                                    
                                    // SUPPRIMER IMMÉDIATEMENT TOUS LES TOASTS ET MESSAGES DE STATUT
                                    document.querySelectorAll('[class*="toast"], [id*="toast"], [class*="status"], .bubble').forEach(el => el.remove());
                                    
                                    // Nettoyage universel instantané
                                    if(typeof window.fullLiveCleanup === 'function') window.fullLiveCleanup();
                                    
                                    return; // Arrêter tout traitement immédiatement
                                }
                            }catch(e){ }
                        });
                        
                        // DEUXIÈME PASSE : Traiter les événements d'attente
                        // Les flags de refus sont maintenant définis, donc les anciens événements seront ignorés
                        evs.forEach(ev=>{
                            try{
                                const act = ev.action || ev.event || ev.event_action || ev.type || '';
                                console.log('📨 Client polling received event:', act, 'for live:', ev.live_id);
                                
                                if(String(act) === 'intervention_waiting' || String(act) === 'client_continue_waiting'){
                                    // Vérifier d'abord si un cooldown est actif
                                    const cooldownExpires = getInterveneCooldown(String(ev.live_id || LIVE_ID));
                                    if(cooldownExpires && Number(cooldownExpires) > getSyncedNow()){
                                        console.log('⚠️ Ignoring waiting event: cooldown is active');
                                        return; // Ne pas traiter l'événement d'attente pendant un cooldown
                                    }
                                    
                                    // Vérifier si l'état d'attente a été explicitement effacé par un refus
                                    const clearedFlag = localStorage.getItem(`intervene_waiting_cleared_${ev.live_id || LIVE_ID}`);
                                    console.log('🔍 Checking cleared flag:', clearedFlag);
                                    if(clearedFlag){
                                        // Si le flag existe, c'est qu'il y a eu un refus précédent
                                        // NE JAMAIS supprimer ce flag automatiquement dans le polling
                                        // Il sera supprimé seulement lors d'une acceptation ou nouvelle demande
                                        const eventTime = ev.created_at ? new Date(ev.created_at).getTime() : Date.now();
                                        console.log('⏰ Event time:', eventTime, 'Cleared time:', Number(clearedFlag));
                                        // Ignorer TOUS les événements d'attente tant que le flag existe
                                        console.log('⛔ Ignoring waiting event: previous refusal flag exists');
                                        return;
                                    }
                                    
                                    const payload = (typeof ev.payload === 'string') ? (JSON.parse(ev.payload||'{}')||{}) : (ev.payload||{});
                                    const secs = Number(payload.waiting_seconds||300);
                                    const msg = payload.waiting_message || payload.message || '';
                                    
                                    // CRITIQUE: Utiliser expires_at du payload (déjà en millisecondes serveur)
                                    // Ne PAS recalculer depuis created_at pour éviter les problèmes de parsing de date
                                    let expiresAt;
                                    if(payload.expires_at && Number(payload.expires_at) > 0){
                                        expiresAt = Number(payload.expires_at);
                                        console.log('⏰ Client (polling): Utilisation de expires_at du serveur:', expiresAt, '→', new Date(expiresAt).toISOString());
                                    } else if(payload.created_at_ms && Number(payload.created_at_ms) > 0) {
                                        // Fallback : calculer depuis created_at_ms si disponible
                                        expiresAt = Number(payload.created_at_ms) + (secs * 1000);
                                        console.log('⏰ Client (polling): Calcul depuis created_at_ms:', new Date(expiresAt).toISOString());
                                    } else {
                                        // Fallback ultime : utiliser getSyncedNow()
                                        expiresAt = getSyncedNow() + (secs * 1000);
                                        console.warn('⚠️ Client (polling): Aucun timestamp serveur, utilisation de getSyncedNow()');
                                    }
                                    
                                    // DEBUG: Vérifier que expiresAt est valide
                                    if(!expiresAt || !isFinite(expiresAt) || expiresAt <= 0){
                                        console.error('❌ Client (polling): expiresAt invalide!', expiresAt);
                                        return;
                                    }
                                    
                                    console.log('✅ Client (polling): Mise à jour countdown avec expiresAt:', {
                                        expiresAt,
                                        date: new Date(expiresAt).toISOString(),
                                        nowMs: getSyncedNow(),
                                        nowDate: new Date(getSyncedNow()).toISOString(),
                                        msRemaining: expiresAt - getSyncedNow()
                                    });
                                    
                                    // CORRECTION: Utiliser Math.floor au lieu de Math.ceil
                                    const msRemaining = expiresAt - getSyncedNow();
                                    const remainingSecs = Math.max(0, Math.floor(msRemaining / 1000));
                                    setInterveneWaiting(String(ev.live_id || LIVE_ID), remainingSecs, msg, expiresAt);
                                }
                            }catch(e){ }
                        });
                    }catch(e){}
                }, 4000);
            }
        }catch(e){}
});

// Delegate clicks on intervene list to ensure handlers always run
try{
    const interveneList = document.getElementById('intervene-list');
    if(interveneList){
        interveneList.addEventListener('click', function(ev){
            try{
                const btn = ev.target.closest('button');
                if(!btn) return;
                const entry = btn.closest ? btn.closest('.intervene-entry') : null;
                if(!entry) return;
                const reqId = entry.getAttribute('data-req-id') || '';
                const custId = entry.getAttribute('data-cust-id') || '';
                if(btn.classList.contains('btn-reject')){
                    console.info('delegated click: reject', { reqId, custId });
                    handleInterveneAction(reqId, custId, 'rejected', entry);
                } else if(btn.classList.contains('btn-accept')){
                    console.info('delegated click: accept', { reqId, custId });
                    handleInterveneAction(reqId, custId, 'accepted', entry);
                } else if(btn.classList.contains('btn-wait')){
                    console.info('delegated click: wait', { reqId, custId });
                    handleInterveneAction(reqId, custId, 'waiting', entry);
                }
            }catch(e){ console.error('intervene-list delegate err', e); }
        });
    }
}catch(e){ console.error('setup intervene-list delegate err', e); }

// Correction : Réattacher les handlers après chaque modification du DOM
function attachGlobalInterveneHandlers() {
    document.removeEventListener('click', globalInterveneHandler, true);
    document.addEventListener('click', globalInterveneHandler, true);
}
function globalInterveneHandler(ev){
    try{
        const btn = ev.target.closest && ev.target.closest('button.btn-reject, button.btn-accept, button.btn-wait');
        if(!btn) return;
        const entry = btn.closest ? btn.closest('.intervene-entry') : null;
        if(!entry) return;
        const reqId = entry.getAttribute('data-req-id') || '';
        const custId = entry.getAttribute('data-cust-id') || '';
        if(btn.classList.contains('btn-reject')){
            console.info('global click: reject', { reqId, custId });
            try{ removeInterveneRequestByNode(entry); }catch(e){}
            handleInterveneAction(reqId, custId, 'rejected', entry);
        } else if(btn.classList.contains('btn-accept')){
            console.info('global click: accept', { reqId, custId });
            try{ removeInterveneRequestByNode(entry); }catch(e){}
            handleInterveneAction(reqId, custId, 'accepted', entry);
        } else if(btn.classList.contains('btn-wait')){
            console.info('global click: wait', { reqId, custId });
            handleInterveneAction(reqId, custId, 'waiting', entry);
        }
    }catch(e){ /* ignore */ }
}
attachGlobalInterveneHandlers();
// Réattacher après chaque ajout d'entrée
const interveneList = document.getElementById('intervene-list');
if(interveneList){
    const observer = new MutationObserver(attachGlobalInterveneHandlers);
    observer.observe(interveneList, { childList: true, subtree: true });
}

// Fetch pending intervene requests for the current live and populate the owner panel
window.loadPendingInterveneRequests = async function(){
    try{
        const list = document.getElementById('intervene-list');
        const empty = document.getElementById('intervene-empty');
        const badge = document.getElementById('intervene-badge');
        const countLabel = document.getElementById('intervene-count');
        const debugOut = document.getElementById('intervene-debug-output');
        if(!list) return;
        const q = '?live_id=' + encodeURIComponent(LIVE_ID);
        const r = await fetch('../get_pending_requests.php' + q, { credentials: 'same-origin' });
        let d;
        try{ d = await r.json(); }catch(e){ d = null; }
        if(!d || !d.success){ console.warn('loadPendingInterveneRequests: no data', d); return; }
        // ensure panel visible so owner sees entries
        try{ if(panel) panel.style.display = 'block'; }catch(e){}
        // show raw debug output if present
        try{ if(debugOut){ debugOut.style.display = 'none'; debugOut.textContent = JSON.stringify(d, null, 2); } }catch(e){}
        
        // NETTOYAGE COMPLET : Supprimer tous les countdowns "TEMPS ÉCOULÉ" avant de recharger
        try{
            const allCountdowns = document.querySelectorAll('.intervene-waiting-countdown');
            console.log('🧹 Nettoyage de', allCountdowns.length, 'countdown(s) existant(s)');
            allCountdowns.forEach(cd => {
                // Arrêter l'intervalle si existe
                const entry = cd.closest('.intervene-entry');
                if(entry && entry._waitInterval){
                    clearInterval(entry._waitInterval);
                    entry._waitInterval = null;
                }
                cd.remove();
            });
        }catch(e){ console.error('Erreur nettoyage countdowns:', e); }
        
        // clear existing entries
        list.innerHTML = '';
        const evs = Array.isArray(d.pending) ? d.pending : [];
        if(evs.length === 0){ empty && (empty.style.display = 'block'); }
        evs.forEach(ev=>{
            try{
                let payload = {};
                try{ payload = typeof ev.payload === 'string' ? JSON.parse(ev.payload) : (ev.payload || {}); }catch(e){ payload = { text: ev.payload }; }
                const requesterId = ev.cust_id || payload.cust_id || payload.customer_id || '';
                let displayName = payload.name || payload.display_name || payload.cust_name || payload.customer_name || payload.from || '';
                if(!displayName && payload.text){ const m = String(payload.text).match(/^(.+?)\s+demande/i); displayName = m ? m[1] : payload.text; }
                if(!displayName) displayName = requesterId ? ('Utilisateur ' + requesterId) : 'Quelqu\'un';
                addInterveneRequest({ id: ev.id || ('evt|'+Math.random()), live_id: ev.live_id || LIVE_ID, cust_id: requesterId, name: displayName, ts: ev.created_at || Date.now(), text: payload.text || payload.message || '', photo: payload.photo || payload.avatar || payload.image || payload.profile_photo || '' });
                try{ updateInterveneSummary(); }catch(e){}
            }catch(e){ console.error('populate pending ev err', e); }
        });
        try{ updateInterveneSummary(); }catch(e){}
        if(evs.length>0){ try{ empty && (empty.style.display='none'); }catch(e){} }
    }catch(e){ console.error('loadPendingInterveneRequests err', e); }
}

// Fetch raw pending response and display in panel debug area
window.fetchPendingRaw = async function(){
    try{
        const debugOut = document.getElementById('intervene-debug-output');
        if(!debugOut) return;
        debugOut.style.display = 'block';
        debugOut.textContent = 'Chargement…';
        const q = '?live_id=' + encodeURIComponent(LIVE_ID);
        const r = await fetch('../get_pending_requests.php' + q, { credentials: 'same-origin' });
        const text = await r.text();
        debugOut.textContent = text;
    }catch(e){ console.error('fetchPendingRaw err', e); try{ const debugOut = document.getElementById('intervene-debug-output'); if(debugOut) debugOut.textContent = 'Erreur: '+String(e); }catch(_){} }
}

// Update all intervene-time elements periodically so timestamps stay human-friendly
function updateInterveneTimes(){
    try{
        const els = document.querySelectorAll('.intervene-time');
        els.forEach(el=>{
            try{
                const ts = el.getAttribute('data-ts');
                if(!ts) return;
                const d = new Date(ts);
                const mins = Math.max(0, Math.floor((Date.now() - d.getTime()) / 60000));
                let txt = '';
                if(mins <= 0) txt = 'Dans le live depuis 0 min';
                else if(mins === 1) txt = 'Dans le live depuis 1 min';
                else if(mins < 60) txt = `Dans le live depuis ${mins} min`;
                else {
                    const hrs = Math.floor(mins/60);
                    if(hrs === 1) txt = 'il y a 1 h';
                    else if(hrs < 24) txt = `il y a ${hrs} h`;
                    else { const days = Math.floor(hrs/24); txt = (days===1)?'il y a 1 j':`il y a ${days} j`; }
                }
                el.textContent = txt;
            }catch(e){ }
        });
    }catch(e){ }
}
setInterval(updateInterveneTimes, 30000);
// initial run
setTimeout(updateInterveneTimes, 200);

function pad2(n){ return (n<10? '0'+n : ''+n); }

function formatElapsed(d){
    try{
        const now = (new Date()).getTime();
        const t = (d instanceof Date) ? d.getTime() : (Number(d) || 0);
        const diff = Math.max(0, Math.floor((now - t) / 1000));
        const mins = Math.floor(diff / 60);
        const secs = diff % 60;
        return pad2(mins) + ':' + pad2(secs);
    }catch(e){ return '00:00'; }
}
/* Mobile: enlarge pending intervene button and make full-width */
@media (max-width: 768px){
    .btn-intervene.intervene-pending{
        width:100%;
        display:block;
        text-align:center;
        padding:10px 14px;
        font-size:15px;
        border-radius:10px;
        box-shadow:0 10px 30px rgba(0,0,0,0.32);
    }
    .btn-intervene.intervene-pending::after{ width:10px; height:10px; margin-left:6px }
}

    /* Mobile prominent product panel */
    @media (max-width: 768px){
        #mobile-product-panel{ position:fixed; left:8px; right:8px; bottom:160px; z-index:2147483650; background:linear-gradient(180deg, rgba(10,10,10,0.98), rgba(0,0,0,0.95)); color:#fff; border-radius:10px; padding:6px; display:flex; gap:8px; align-items:center; box-shadow:0 10px 26px rgba(0,0,0,0.5); }
        #mobile-product-panel img{ width:80px; height:54px; object-fit:cover; border-radius:8px; }
        #mobile-product-panel .mp-info{ flex:1; display:flex; flex-direction:column; gap:4px }
        #mobile-product-panel .mp-info .name{ font-weight:800; font-size:15px }
        #mobile-product-panel .mp-info .price{ color:#ffd700; font-weight:700 }
        #mobile-product-panel .mp-actions{ display:flex; gap:8px }
        #mobile-product-panel .mp-nav{ display:flex; gap:6px; align-items:center }
        #mobile-product-panel .mp-nav button{ background:transparent;border:none;color:#fff;font-size:22px;padding:6px }
    }

/* Chat hide/show controls */
.chat-hidden{ display:none !important; }
.chat-toggle{ display:none !important; }
.chat-toggle-btn {
    background:linear-gradient(135deg, rgba(255,59,48,0.12) 0%, rgba(255,45,85,0.1) 100%);
    border:1.5px solid rgba(255,59,48,0.35);
    color:rgba(255,69,58,0.95);
    cursor:pointer;
    padding:5px;
    border-radius:50%;
    display:flex;
    align-items:center;
    justify-content:center;
    transition:all 0.35s cubic-bezier(0.34, 1.56, 0.64, 1);
    width:28px;
    height:28px;
    backdrop-filter:blur(14px) saturate(180%);
    box-shadow:0 3px 12px rgba(255,59,48,0.25), 
               inset 0 1px 0 rgba(255,255,255,0.12),
               inset 0 -1px 0 rgba(0,0,0,0.08);
    opacity:0.9;
    position:relative;
    overflow:hidden;
}
.chat-toggle-btn::after {
    content:'';
    position:absolute;
    top:0;
    left:0;
    right:0;
    bottom:0;
    background:radial-gradient(circle at center, rgba(255,255,255,0.15) 0%, transparent 70%);
    opacity:0;
    transition:opacity 0.3s ease;
}
.chat-toggle-btn:hover::after {
    opacity:1;
}
.chat-toggle-btn:hover {
    background:linear-gradient(135deg, rgba(255,59,48,0.25) 0%, rgba(255,45,85,0.22) 100%);
    border-color:rgba(255,59,48,0.65);
    color:rgba(255,255,255,1);
    box-shadow:0 6px 24px rgba(255,59,48,0.45), 
               0 0 0 4px rgba(255,59,48,0.15),
               inset 0 1px 0 rgba(255,255,255,0.25),
               inset 0 -1px 0 rgba(0,0,0,0.12);
    transform:translateY(-2px) scale(1.12) rotate(90deg);
    opacity:1;
}
.chat-toggle-btn:active {
    transform:translateY(0) scale(0.92) rotate(90deg);
    box-shadow:0 2px 10px rgba(255,59,48,0.35), 
               inset 0 2px 4px rgba(0,0,0,0.2);
    transition:all 0.15s ease;
}
.chat-toggle-btn svg {
    transition:all 0.35s cubic-bezier(0.34, 1.56, 0.64, 1);
    filter:drop-shadow(0 1px 3px rgba(255,59,48,0.35));
    position:relative;
    z-index:1;
}
.chat-toggle-btn:hover svg {
    transform:scale(1.18);
    filter:drop-shadow(0 2px 6px rgba(255,255,255,0.5)) 
           drop-shadow(0 0 4px rgba(255,59,48,0.7));
}
.chat-unhide{ position:fixed; left:50%; transform:translateX(-50%); bottom:140px; z-index:2147483650; display:none; background:#ffd700; color:#000; padding:8px 12px; border-radius:20px; font-weight:700; box-shadow:0 8px 30px rgba(0,0,0,0.4); }
@media (max-width:768px){ 
    .chat-unhide{ bottom:160px; }
    /* Style mobile pour le bouton Afficher le chat */
    .chat-unhide-pill{
        left:auto;
        right:12px;
        bottom:200px;
        padding:5px;
        width:34px;
        height:34px;
        border-radius:17px;
        justify-content:center;
        box-shadow:0 4px 20px rgba(0,0,0,0.6), 0 0 0 1px rgba(255,215,0,0.2);
    }
    .chat-unhide-pill .cup-label{display:none}
    .chat-unhide-pill svg{
        margin:0;
        width:14px;
        height:14px;
    }
    .chat-unhide-pill .cup-count{
        position:absolute;
        top:-2px;
        right:-2px;
        min-width:14px;
        height:14px;
        padding:0 3px;
        font-size:8px;
        line-height:14px;
        box-shadow:0 2px 6px rgba(255,215,0,0.5), inset 0 1px 0 rgba(255,255,255,0.3);
    }
}

/* Share menu (desktop popup + mobile bottom sheet) */
.live-share-menu{ position:fixed; z-index:2147483660; background:linear-gradient(180deg,#0f2433,#123447); color:#f8fafc; border-radius:12px; padding:10px; box-shadow:0 14px 44px rgba(8,18,40,0.45); min-width:190px; display:flex; flex-direction:column; gap:10px; transform:translateY(6px) scale(.98); opacity:0; transition:transform 220ms cubic-bezier(.2,.9,.2,1), opacity 200ms ease; border:1px solid rgba(255,255,255,0.03); }
.live-share-menu.show{ transform:translateY(0) scale(1); opacity:1 }
.live-share-option{ background:transparent; border:0; color:inherit; padding:10px 12px; text-align:left; border-radius:10px; cursor:pointer; font-weight:700 }
.live-share-option:hover{ background:rgba(255,255,255,0.06); transform:translateX(6px); transition:transform 160ms ease }
.live-share-backdrop{ position:fixed; left:0; right:0; top:0; bottom:0; background:rgba(0,0,0,0.18); z-index:2147483659; opacity:0; transition:opacity 220ms ease }
.live-share-backdrop.show{ opacity:1 }
.live-share-sheet{ position:fixed; left:0; right:0; bottom:0; z-index:2147483660; background:rgba(21,54,74,0.84); padding:14px 12px 22px; border-top-left-radius:14px; border-top-right-radius:14px; box-shadow:0 -14px 48px rgba(12,28,44,0.35); transform:translateY(110%); transition:transform 320ms cubic-bezier(.2,.9,.2,1); border-top:1px solid rgba(255,255,255,0.03); backdrop-filter: blur(8px); }
.live-share-sheet.show{ transform:translateY(0) }
.live-share-row{ display:flex; gap:8px; align-items:center; justify-content:space-around }
.live-share-option{ background:transparent; border:0; color:inherit; padding:8px; text-align:center; border-radius:12px; cursor:pointer; display:flex; flex-direction:column; align-items:center; justify-content:center; width:22%; }
.live-share-icon{ display:inline-flex; width:58px; height:58px; align-items:center; justify-content:center; border-radius:14px; background:rgba(255,255,255,0.04); font-size:20px; color:inherit }
.live-share-label{ font-weight:800; margin-top:8px; font-size:13px; text-align:center; color:#f8fafc }

/* Platform color accents: translucent background, colored SVG via currentColor */
.live-share-icon.platform-whatsapp{ background: rgba(37,211,102,0.10); color:#25D366 }
.live-share-icon.platform-facebook{ background: rgba(24,119,242,0.10); color:#1877F2 }
.live-share-icon.platform-messenger{ background: linear-gradient(45deg, rgba(0,132,255,0.08), rgba(0,106,246,0.08)); color:#0084FF }
.live-share-icon.platform-copy{ background: rgba(17,24,39,0.06); color:#111827 }
.live-share-icon.platform-other{ background: rgba(107,114,128,0.06); color:#6B7280 }

/* Ensure svg icons scale and use currentColor; prevent overflow */
.live-share-icon svg{ width:28px; height:28px; display:block }
.live-share-option{ overflow:hidden; white-space:nowrap }

/* Light-mode platform tweaks for better contrast */
.live-share-menu.light .live-share-icon.platform-whatsapp{ color:#165c3c; background: rgba(37,211,102,0.12) }
.live-share-menu.light .live-share-icon.platform-facebook{ color:#144ea6; background: rgba(24,119,242,0.10) }
.live-share-menu.light .live-share-icon.platform-messenger{ color:#006fd6; background: linear-gradient(45deg, rgba(0,132,255,0.06), rgba(0,106,246,0.06)) }
.live-share-menu.light .live-share-icon.platform-copy{ color:#0f1724; background: rgba(17,24,39,0.04) }
.live-share-menu.light .live-share-icon.platform-other{ color:#374151; background: rgba(107,114,128,0.04) }

/* Desktop-specific adjustments: smaller icons, inline layout, prevent clipping */
@media (min-width: 769px){
    .live-share-menu{ max-width:360px; padding:8px 10px; }
    .live-share-menu .live-share-option{ display:flex; align-items:center; gap:10px; padding:8px 10px; width:100%; box-sizing:border-box; }
    .live-share-menu .live-share-icon{ width:36px; height:36px; border-radius:8px; }
    .live-share-menu .live-share-icon svg{ width:18px; height:18px }
    .live-share-menu .live-share-label{ font-size:13px; color:inherit; }
    .live-share-menu .live-share-option .live-share-label{ display:inline-block; white-space:normal; }
    .live-share-menu{ overflow:visible }
}

/* Light mode variants */
.live-share-menu.light{ background:linear-gradient(180deg,#ffffff,#f3f7fa); color:#0b1720; border:1px solid rgba(11,23,32,0.06) }
.live-share-menu.light .live-share-option{ color:#0b1720 }
.live-share-menu.light .live-share-icon{ background:rgba(11,23,32,0.04); color:#0b1720 }
.live-share-sheet.light{ background:linear-gradient(180deg,#ffffff,#f7fbff); color:#0b1720 }
.live-share-sheet.light .live-share-option{ color:#0b1720 }
.live-share-sheet.light .live-share-icon{ background:rgba(11,23,32,0.06); color:#0b1720 }


@media (max-width:420px){
    .live-share-option{ width:28% }
    .live-share-icon{ width:48px; height:48px }
    .live-share-label{ font-size:11px }
}

@media (max-width:768px){
    .live-share-menu{ display:none }
}
/* Intervene entries: payload ellipsis + responsive action stacking */
.intervene-entry { box-sizing: border-box; }
.intervene-payload { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; opacity: 0.9; margin-top: 6px; font-size: 13px; max-width: 100%; }
.intervene-actions { display:flex; gap:8px; white-space:nowrap; flex-shrink:0; flex-wrap:wrap; align-items:center; }
@media (max-width:420px){
    #intervene-panel { width: calc(100% - 20px) !important; left:10px !important; right:10px !important; }
    .intervene-actions { flex-direction: column; align-items: stretch; }
    .intervene-actions button{ width:100%; box-sizing:border-box; }
    .intervene-payload { white-space: normal; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
}
/* Cooldown timer styling: ensure seconds are visible and readable on mobile */
.btn-intervene .intervene-cooldown-timer{ font-size:14px; color:#ffd700; background:transparent; padding:0; border-radius:0; display:inline-block; min-width:44px; text-align:right; }
.btn-intervene.intervene-pending .intervene-cooldown-timer{ color:#ffd700; }
@media (max-width: 768px){
    .btn-intervene{ padding:10px 14px; font-size:15px; border-radius:10px; }
    .btn-intervene .intervene-cooldown-timer{ font-size:18px; min-width:56px; padding:0; }
}
@media (max-width:420px){
    .btn-intervene .intervene-cooldown-timer{ font-size:20px; min-width:56px; padding:0; }
}
</style>
</style>
</head>
<body>

<div id="liveFeed">
    <?php if($live_id === 0): ?>
    <div style="display:flex;flex-direction:column;align-items:center;justify-content:center;height:100vh;color:white;text-align:center;padding:20px;background:linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
        <div style="font-size:48px;margin-bottom:20px;">📺</div>
        <h2 style="font-size:32px;margin-bottom:10px;font-weight:800;">Aucun live actif</h2>
        <p style="font-size:18px;opacity:0.9;margin-bottom:30px;">Il n'y a pas de live en cours pour le moment</p>
        <button onclick="window.location.reload()" style="background:white;color:#667eea;padding:12px 32px;border:none;border-radius:25px;font-size:16px;font-weight:700;cursor:pointer;box-shadow:0 4px 15px rgba(0,0,0,0.2);">
            🔄 Actualiser
        </button>
    </div>
    <?php else: ?>
    <p style="color:white;text-align:center;">Chargement du live...</p>
    <?php endif; ?>
</div>
<!-- Owner banner: shown to boutique owner when they started the live -->
<div id="owner-live-banner" style="display:none;position:fixed;left:0;right:0;top:12px;z-index:2147483661;pointer-events:none;justify-content:center">
    <div style="pointer-events:auto;background:linear-gradient(135deg, rgba(0,0,0,0.9) 0%, rgba(40,40,40,0.9) 100%);backdrop-filter:blur(20px);-webkit-backdrop-filter:blur(20px);border:1px solid rgba(255,255,255,0.15);color:#fff;padding:12px 20px;border-radius:16px;box-shadow:0 12px 40px rgba(0,0,0,0.7);display:flex;gap:14px;align-items:center;animation:bannerSlideDown 0.5s ease-out">
        <div style="width:12px;height:12px;border-radius:50%;background:#ff3b30;box-shadow:0 0 20px rgba(255,59,48,1), 0 0 40px rgba(255,59,48,0.5);animation:livePulse 1.5s ease-in-out infinite"></div>
        <div style="font-weight:800;font-size:15px;text-shadow:0 2px 8px rgba(255,59,48,0.5)">🔴 LIVE EN COURS</div>
        <div style="opacity:0.9;margin-left:8px;font-size:14px">Vous êtes en direct — Terminez le live pour quitter</div>
    </div>
</div>
<style>
@keyframes bannerSlideDown {
    from { opacity:0; transform:translateY(-20px); }
    to { opacity:1; transform:translateY(0); }
}
@keyframes livePulse {
    0%, 100% { transform:scale(1); opacity:1; }
    50% { transform:scale(1.2); opacity:0.8; }
}
</style>
<!-- Owner controls (only visible to owner) -->
<?php if($isOwner): ?>
    <div id="owner-controls" style="position:fixed;right:16px;top:80px;z-index:2147483662">
        <div style="display:flex;gap:10px;align-items:center">
            <button id="intervene-btn" style="background:linear-gradient(135deg, #0b74de 0%, #0056b3 100%);color:#fff;border:none;padding:10px 16px;border-radius:14px;font-weight:800;cursor:pointer;display:flex;align-items:center;gap:10px;box-shadow:0 8px 24px rgba(11,116,222,0.4);transition:all 0.3s ease;backdrop-filter:blur(10px);border:1px solid rgba(255,255,255,0.1)">
                <span style="font-size:18px">🔔</span>
                <span id="intervene-badge" style="background:rgba(255,255,255,0.25);padding:4px 10px;border-radius:999px;font-weight:900;min-width:28px;text-align:center;box-shadow:inset 0 2px 4px rgba(0,0,0,0.1)">0</span>
                <span id="intervene-count-inline" style="margin-left:6px;background:rgba(255,255,255,0.1);padding:3px 8px;border-radius:8px;font-weight:700;display:none;font-size:13px;color:#fff">0</span>
                <span id="intervene-latest" style="margin-left:8px;opacity:0.95;display:none;max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-size:13px"></span>
            </button>
            <button id="end-live-btn" style="background:linear-gradient(135deg, #ff3b30 0%, #e63326 100%);color:#fff;border:none;padding:12px 20px;border-radius:14px;font-weight:900;box-shadow:0 8px 32px rgba(255,59,48,0.5);cursor:pointer;transition:all 0.3s ease;border:1px solid rgba(255,255,255,0.1);font-size:15px">
                <span style="display:inline-flex;align-items:center;gap:8px">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><rect x="6" y="6" width="12" height="12" rx="2"/></svg>
                    Terminer le live
                </span>
            </button>
        </div>
        <div id="intervene-panel" style="display:none;position:absolute;right:0;top:58px;width:360px;max-height:480px;overflow:auto;background:linear-gradient(135deg, rgba(0,0,0,0.95) 0%, rgba(30,30,30,0.95) 100%);backdrop-filter:blur(25px);-webkit-backdrop-filter:blur(25px);border:1px solid rgba(255,255,255,0.15);color:#fff;padding:16px;border-radius:20px;box-shadow:0 16px 48px rgba(0,0,0,0.8);animation:panelSlideIn 0.3s ease-out;">
        <style>
        @keyframes panelSlideIn {
            from { opacity:0; transform:translateY(-10px); }
            to { opacity:1; transform:translateY(0); }
        }
        #intervene-panel::-webkit-scrollbar { width:8px; }
        #intervene-panel::-webkit-scrollbar-track { background:rgba(255,255,255,0.05); border-radius:10px; }
        #intervene-panel::-webkit-scrollbar-thumb { background:rgba(255,255,255,0.2); border-radius:10px; }
        #intervene-panel::-webkit-scrollbar-thumb:hover { background:rgba(255,255,255,0.3); }
        </style>
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px">
                <strong>🔔 Demandes d’intervention <span id="intervene-count" style="opacity:0.9;margin-left:6px">(0)</span></strong>
                <div style="display:flex;gap:8px;align-items:center">
                    <button id="intervene-debug-btn" style="background:transparent;border:1px solid rgba(255,255,255,0.06);color:#fff;padding:6px 8px;border-radius:6px;cursor:pointer;font-weight:700">Déboguer</button>
                    <button id="intervene-close" style="background:transparent;border:0;color:#fff;cursor:pointer">✕</button>
                </div>
            </div>
            <div id="intervene-list" style="display:flex;flex-direction:column;gap:10px"></div>
            <div id="intervene-empty" style="opacity:0.7;text-align:center;padding:8px">Aucune demande en attente</div>
            <pre id="intervene-debug-output" style="display:none;background:rgba(0,0,0,0.6);color:#fff;padding:8px;border-radius:6px;margin-top:8px;max-height:240px;overflow:auto;font-size:12px;white-space:pre-wrap"></pre>
        </div>
    </div>

<!-- LiveKit Requests Container -->
<div id="requests"></div>

<?php endif; ?>

<!-- Conteneur pour la vidéo locale du client (sa propre caméra) -->
<div id="client-video-preview" style="display:none;position:fixed;top:80px;right:20px;width:220px;height:165px;background:linear-gradient(135deg, #000 0%, #1a1a1a 100%);border-radius:20px;overflow:hidden;box-shadow:0 12px 40px rgba(0,0,0,0.8);z-index:2147483650;border:3px solid #10b981;transition:all 0.3s ease;animation:videoPreviewSlideIn 0.4s ease-out">
    <div style="position:absolute;top:10px;left:10px;background:linear-gradient(135deg, rgba(16,185,129,0.95) 0%, rgba(5,150,105,0.95) 100%);color:#fff;padding:6px 12px;border-radius:10px;font-size:12px;font-weight:800;z-index:10;box-shadow:0 4px 12px rgba(16,185,129,0.4);backdrop-filter:blur(10px);display:flex;align-items:center;gap:6px">
        <span style="width:8px;height:8px;background:#fff;border-radius:50%;animation:recordPulse 1.5s ease-in-out infinite"></span>
        <span>📹 Vous</span>
    </div>
</div>
<style>
@keyframes videoPreviewSlideIn {
    from { opacity:0; transform:translateX(50px); }
    to { opacity:1; transform:translateX(0); }
}
@keyframes recordPulse {
    0%, 100% { opacity:1; transform:scale(1); }
    50% { opacity:0.5; transform:scale(0.8); }
}
#client-video-preview:hover {
    transform:scale(1.05);
    box-shadow:0 16px 48px rgba(16,185,129,0.6);
}
</style>

<!-- Conteneur pour la vidéo distante (fournisseur vu par le client) -->
<div id="client-remote-video" style="display:none;position:fixed;top:0;left:0;width:100%;height:100%;background:#000;z-index:2147483640;animation:remoteVideoFadeIn 0.5s ease-out">
    <div style="position:absolute;top:20px;left:20px;background:linear-gradient(135deg, rgba(255,59,48,0.95) 0%, rgba(230,51,38,0.95) 100%);color:#fff;padding:8px 16px;border-radius:12px;font-size:14px;font-weight:800;z-index:10;box-shadow:0 4px 16px rgba(255,59,48,0.5);backdrop-filter:blur(10px);display:flex;align-items:center;gap:8px">
        <span style="width:10px;height:10px;background:#fff;border-radius:50%;box-shadow:0 0 12px rgba(255,255,255,0.8);animation:liveDot 1.5s ease-in-out infinite"></span>
        <span>👨‍💼 Fournisseur en direct</span>
    </div>
</div>
<style>
@keyframes remoteVideoFadeIn {
    from { opacity:0; }
    to { opacity:1; }
}
@keyframes liveDot {
    0%, 100% { opacity:1; transform:scale(1); }
    50% { opacity:0.6; transform:scale(1.2); }
}
</style>



<script>
// ========== SYNCHRONISATION D'HORLOGE AVEC LE SERVEUR ==========
// Problème: Les horloges des navigateurs clients peuvent avoir un décalage de quelques secondes
// Solution: Synchroniser avec le temps serveur au chargement de la page
window._serverTimeOffset = 0; // Décalage en millisecondes (serveur - client)
window._serverTimeSynced = false;

// Fonction qui retourne le temps synchronisé avec le serveur
window.getSyncedNow = function() {
    return Date.now() + window._serverTimeOffset;
};

// Synchroniser l'horloge au chargement de la page
(async function syncServerTime() {
    try {
        const beforeRequest = Date.now();
        const response = await fetch('../get_server_time.php', { cache: 'no-store' });
        const afterRequest = Date.now();
        
        if (response.ok) {
            const data = await response.json();
            if (data.success && data.server_time) {
                // Estimer le temps de latence réseau (aller-retour / 2)
                const networkLatency = (afterRequest - beforeRequest) / 2;
                
                // Le timestamp serveur + latence estimée
                const estimatedServerTime = data.server_time + networkLatency;
                
                // Calculer le décalage
                window._serverTimeOffset = estimatedServerTime - afterRequest;
                window._serverTimeSynced = true;
                
                console.log('⏰ Horloge synchronisée avec le serveur');
                console.log('   Décalage:', window._serverTimeOffset.toFixed(0), 'ms');
                console.log('   Latence réseau:', networkLatency.toFixed(0), 'ms');
                console.log('   Client:', new Date(Date.now()).toISOString());
                console.log('   Serveur:', new Date(getSyncedNow()).toISOString());
            }
        }
    } catch (e) {
        console.warn('⚠️ Impossible de synchroniser avec le serveur, utilisation du temps local', e);
        // En cas d'erreur, getSyncedNow() retournera simplement Date.now()
    }
})();
// ========== FIN SYNCHRONISATION D'HORLOGE ==========

// Global implementations (work even if caller is not owner). They fetch pending requests
// and display raw JSON in the panel. Defined early so handlers can call them anytime.
try{
    // Provide a queueing stub so actions invoked before the real handler is ready are not lost.
    window._interveneQueue = window._interveneQueue || [];
    window.handleInterveneAction = window.handleInterveneAction || function(reqId, custId, action, containerNode){
        console.warn('handleInterveneAction called before full initialization', {reqId, custId, action});
        try{ window._interveneQueue.push([reqId, custId, action, containerNode]); }catch(e){ console.error('queue push err', e); }
        try{ window._interveneProcessed = window._interveneProcessed || {}; }catch(e){}
        const _stubKey = String(reqId) + '|' + String(custId) + '|' + String(action);
        try{ window._interveneLocallyRemoved = window._interveneLocallyRemoved || {}; window._interveneLocallyRemoved[String(reqId)] = true; if(custId) window._interveneLocallyRemoved['cust_'+String(custId)] = true; }catch(e){}
        // optimistic UI removal: NE PAS supprimer pour waiting - on garde l'entrée avec le countdown
        if(action !== 'waiting'){
            try{
            function doRemoveEntry(entry){
                try{
                    if(!entry) return false;
                    const list = document.getElementById('intervene-list');
                    const badge = document.getElementById('intervene-badge');
                    const countLabel = document.getElementById('intervene-count');
                    // remove node
                    entry.remove();
                    // recalc badge
                    if(list && badge){
                        const cur = list.children.length;
                        badge.textContent = cur;
                        if(countLabel) countLabel.textContent = '('+cur+')';
                    }
                    return true;
                }catch(e){ console.warn('doRemoveEntry err', e); return false; }
            }
            if(containerNode){
                var removed = false;
                try{
                    if(typeof removeInterveneRequestByNode === 'function'){
                        try{ removeInterveneRequestByNode(containerNode); removed = true; }catch(e){ console.warn('stub optimistic remove failed on containerNode', e); }
                    }
                    if(!removed){
                        const entry = containerNode && containerNode.closest ? containerNode.closest('.intervene-entry') : containerNode;
                        if(entry){ if(doRemoveEntry(entry)) removed = true; }
                    }
                }catch(e){ console.warn('stub optimistic remove failed', e); }
            } else {
                try{
                    let entry = null;
                    if(reqId) entry = document.querySelector(`.intervene-entry[data-req-id='${reqId}']`);
                    if(!entry && custId) entry = document.querySelector(`.intervene-entry[data-cust-id='${custId}']`);
                    if(entry){ doRemoveEntry(entry); }
                    else {
                        const list = document.getElementById('intervene-list');
                        if(list){
                            const entries = Array.from(list.querySelectorAll('.intervene-entry'));
                            for(const e of entries){
                                try{
                                    const rid = e.getAttribute('data-req-id') || '';
                                    const cid = e.getAttribute('data-cust-id') || '';
                                    if((reqId && String(rid) === String(reqId)) || (custId && String(cid) === String(custId))){ doRemoveEntry(e); break; }
                                }catch(ex){}
                            }
                        }
                    }
                }catch(e){ console.warn('stub optimistic DOM lookup failed', e); }
            }
        }catch(e){ console.warn('stub optimistic removal err', e); }
        } else {
            console.log('⚠️ STUB: Skipping removal for waiting action');
        }

        // try immediate handoff to real handler if it exists
        try{ if(typeof window._realHandleInterveneAction === 'function'){ window._realHandleInterveneAction(reqId, custId, action, containerNode); return; } }catch(e){}

        // schedule a short retry in case the real handler attaches shortly
        try{ setTimeout(function(){ try{ if(typeof window._realHandleInterveneAction === 'function'){ window._realHandleInterveneAction(reqId, custId, action, containerNode); return; } }catch(e){}
            // fallback: if still no real handler, perform a safe network request so action is recorded
            try{
                if(window._interveneProcessed[_stubKey]) return;
                window._interveneProcessed[_stubKey] = true;
                try{ window._interveneLocallyRemoved = window._interveneLocallyRemoved || {}; window._interveneLocallyRemoved[String(reqId)] = true; if(custId) window._interveneLocallyRemoved['cust_'+String(custId)] = true; }catch(e){}
                const origTextEl = containerNode ? (containerNode.querySelector('.intervene-payload') || null) : null;
                const origText = origTextEl ? (origTextEl.textContent || '') : '';
                const payloadObj = { request_id: reqId, target_cust_id: custId, response: action, original_text: origText };
                                if(String(act) === 'intervention_ended' || String(act) === 'intervention_end'){
                                    console.log('%c⛔ FIN INTERVENTION (Provider side) - NETTOYAGE TOTAL', 'background: #f00; color: #fff; font-size: 20px; font-weight: bold;');
                                    
                                    // SUPPRIMER IMMÉDIATEMENT TOUS LES TOASTS ET MESSAGES
                                    document.querySelectorAll('[class*="toast"], [id*="toast"], [class*="status"], .bubble').forEach(el => el.remove());
                                    
                                    // Nettoyage universel instantané
                                    if(typeof window.fullLiveCleanup === 'function') window.fullLiveCleanup();
                                    
                                    processedEvents.add(eventKey);
                                    return; // Arrêter tout traitement
                                }
                            // place actions as a full-width row below the main info
                            node.appendChild(actions);
                            node.appendChild(details);
                            // attach handlers
                            bAccept.addEventListener('click', ()=> handleInterveneAction(entryData.id, entryData.cust_id, 'accepted', node));
                            bWait.addEventListener('click', ()=> {
                                console.log('🟠 WAIT BUTTON CLICKED!');
                                console.log('node:', node);
                                console.log('node is in DOM?', document.body.contains(node));
                                
                                // Cacher SEULEMENT le bouton "Attendre" - garder Accepter et Refuser visibles
                                if(bWait){
                                    bWait.style.display = 'none';
                                    console.log('✅ Wait button hidden');
                                }
                                
                                // Créer le countdown immédiatement
                                const existingCountdown = node.querySelector('.intervene-waiting-countdown');
                                if(existingCountdown) {
                                    console.log('Removing existing countdown');
                                    existingCountdown.remove();
                                }
                                
                                const countdownDiv = document.createElement('div');
                                countdownDiv.className = 'intervene-waiting-countdown';
                                countdownDiv.style.cssText = 'background:linear-gradient(90deg,#f59e0b,#d97706);color:#000;padding:12px 16px;border-radius:8px;font-weight:800;font-size:16px;text-align:center;margin-top:10px;box-shadow:0 4px 12px rgba(245,158,11,0.5);border:2px solid #d97706;display:block !important;visibility:visible !important;opacity:1 !important';
                countdownDiv.innerHTML = `⏱️ <strong style="font-size:18px;display:block;margin-bottom:8px">${escapeHtml(entryData.name)}</strong><span style="font-size:14px;opacity:0.9;display:block;margin-bottom:4px">🕐 A demandé à intervenir et patiente</span><span class="countdown-timer" style="font-size:28px;color:#111;font-weight:900;display:block;margin-top:6px">5:00</span>`;
                                console.log('Countdown in DOM?', document.body.contains(countdownDiv));
                                console.log('Countdown display:', countdownDiv.style.display);
                                console.log('Countdown computed display:', window.getComputedStyle(countdownDiv).display);
                                
                                // Démarrer le timer
                                const timerSpan = countdownDiv.querySelector('.countdown-timer');
                                if(timerSpan){
                                    const waitSeconds = 300;
                                    // Stocker expiresAt dans un attribut data pour pouvoir le mettre à jour
                                    const initialExpiresAt = Date.now() + (waitSeconds * 1000);
                                    countdownDiv.dataset.expiresAt = initialExpiresAt;
                                    countdownDiv.dataset.custId = entryData.cust_id; // Pour identifier le client
                                    
                                    const updateTimer = ()=>{
                                        // Lire expiresAt depuis l'attribut data (peut être mis à jour)
                                        const expiresAt = Number(countdownDiv.dataset.expiresAt || initialExpiresAt);
                                        // CORRECTION CRITIQUE: Utiliser Math.ceil pour arrondir vers le HAUT
                                        const msRemaining = expiresAt - getSyncedNow();
                                        const remaining = (msRemaining <= 0) ? 0 : Math.ceil(msRemaining / 1000);
                                        const mm = Math.floor(remaining / 60);
                                        const ss = remaining % 60;
                                        timerSpan.textContent = (mm < 10 ? '0'+mm : mm) + ':' + (ss < 10 ? '0'+ss : ss);
                                        
                                        if(remaining <= 0){
                                            countdownDiv.style.background = 'linear-gradient(90deg,#ef4444,#dc2626)';
                                            countdownDiv.innerHTML = '⚠️ <strong style="color:#fff">TEMPS ÉCOULÉ</strong>';
                                            if(node._waitInterval){ clearInterval(node._waitInterval); node._waitInterval = null; }
                                        }
                                    };
                                    
                                    updateTimer();
                                    if(node._waitInterval) clearInterval(node._waitInterval);
                                    node._waitInterval = setInterval(updateTimer, 1000);
                                    console.log('✅ Timer started');
                                }
                                
                                // Appeler handleInterveneAction pour enregistrer l'action sur le serveur
                                try{
                                    handleInterveneAction(entryData.id, entryData.cust_id, 'waiting', node);
                                }catch(e){
                                    console.error('Error calling handleInterveneAction:', e);
                                }
                                
                                // Vérifier après 100ms si le node est toujours dans le DOM
                                setTimeout(()=>{
                                    console.log('⏰ After 100ms - node still in DOM?', document.body.contains(node));
                                    console.log('⏰ After 100ms - wait button display:', bWait ? bWait.style.display : 'N/A');
                                    console.log('⏰ After 100ms - countdown still in DOM?', document.body.contains(countdownDiv));
                                }, 100);
                                
                                setTimeout(()=>{
                                    console.log('⏰ After 500ms - node still in DOM?', document.body.contains(node));
                                }, 500);
                            });
                            bReject.addEventListener('click', ()=> handleInterveneAction(entryData.id, entryData.cust_id, 'rejected', node));
                            list.insertBefore(node, list.firstChild);
                            console.log('added entry via inline builder for', displayName);
                        }catch(e){ console.error('direct insert err', e); }
                    }
                }catch(e){ console.error('populate pending ev err', e); }
            });
            return d;
        }catch(e){ console.error('loadPendingInterveneRequests err', e); return null; }
    });
}catch(e){}

// Ensure intervene button toggles panel even if DOMContentLoaded earlier failed
try{
    const ibImmediate = document.getElementById('intervene-btn');
    const panelImmediate = document.getElementById('intervene-panel');
    if(ibImmediate && panelImmediate){
        ibImmediate.addEventListener('click', async ()=>{
            try{ if(typeof loadPendingInterveneRequests === 'function'){ await loadPendingInterveneRequests(); } }catch(e){ console.error('load pending err', e); }
            panelImmediate.style.display = (panelImmediate.style.display === 'none' || panelImmediate.style.display === '') ? 'block' : 'none';
        });
        const closeBtn = document.getElementById('intervene-close'); if(closeBtn) closeBtn.addEventListener('click', ()=> panelImmediate.style.display = 'none');
        const debugBtn = document.getElementById('intervene-debug-btn'); if(debugBtn) debugBtn.addEventListener('click', ()=>{ try{ if(window.fetchPendingRaw) { window.fetchPendingRaw(); } else { console.warn('fetchPendingRaw not yet defined'); } }catch(e){console.error(e)} });
    }
}catch(e){}
</script>

<script>
// ======================
// Fonctions utiles & constantes serveur
// ======================
const liveFeed = document.getElementById('liveFeed');
const CURRENT_CUST_ID = <?php echo $custId; ?>;
const IS_LOGGED_IN = <?php echo $isLoggedIn ? 'true' : 'false'; ?>;
const LIVE_ID = <?php echo $live_id; ?>;
const SELLER_ID = <?php echo $seller_id; ?>;
const IS_OWNER = <?php echo $isOwner ? 'true' : 'false'; ?>;
// Try to expose a friendly name for the current customer if available
const CURRENT_CUST_NAME = <?php echo $isLoggedIn ? json_encode($_SESSION['customer']['display_name'] ?? $_SESSION['customer']['name'] ?? $_SESSION['customer']['cust_name'] ?? 'Vous') : 'null'; ?>;

console.log('📋 Page constants:', {CURRENT_CUST_ID, IS_LOGGED_IN, LIVE_ID, SELLER_ID, IS_OWNER, CURRENT_CUST_NAME});

// Auto-join the live and connect to the local WebSocket broadcast server
(function(){
    try{
        if(typeof LIVE_ID !== 'undefined' && LIVE_ID > 0){
            // notify server we joined (persist viewer)
            try{
                if(IS_LOGGED_IN && CURRENT_CUST_ID){
                    fetch('ajax_live_join.php', { method: 'POST', credentials: 'same-origin', headers: {'Content-Type':'application/json'}, body: JSON.stringify({ live_id: LIVE_ID, cust_id: CURRENT_CUST_ID, name: CURRENT_CUST_NAME }) }).catch(()=>{});
                }
            }catch(e){ console.warn('auto-join notify err', e); }

            // connect to WebSocket broadcast server to receive real-time viewer events
            try{
                const wsProto = (location.protocol === 'https:') ? 'wss://' : 'ws://';
                const WS_HOST = '127.0.0.1:8081';
                const WS_URL = wsProto + WS_HOST;
                let ws = null;
                function connect(){
                    try{
                        ws = new WebSocket(WS_URL);
                        ws.addEventListener('open', ()=>{
                            try{ ws.send(JSON.stringify({ action: 'subscribe', live_id: LIVE_ID, cust_id: IS_LOGGED_IN ? CURRENT_CUST_ID : null })); }catch(e){}
                        });
                        ws.addEventListener('message', ev=>{
                            try{
                                const d = JSON.parse(ev.data);
                                if(d && d.type === 'viewer_join' && Number(d.live_id) === Number(LIVE_ID)){
                                    const who = d.name || ('Utilisateur '+(d.cust_id||''));
                                    try{ showLiveBubble(LIVE_ID, { type: 'system', text: who + ' a rejoint le live', ts: Date.now() }); }catch(e){}
                                    // optional: update small viewer counter if present
                                    try{ const cnt = document.getElementById('viewer-count-'+LIVE_ID); if(cnt && !isNaN(Number(cnt.textContent))){ cnt.textContent = String(Number(cnt.textContent)+1); } }catch(e){}
                                }
                            }catch(e){}
                        });
                        ws.addEventListener('close', ()=> setTimeout(connect, 3000));
                        ws.addEventListener('error', ()=> { try{ ws.close(); }catch(e){} });
                    }catch(e){ setTimeout(connect, 3000); }
                }
                connect();
            }catch(e){ console.warn('ws connect err', e); }
        }
    }catch(e){ console.error('auto-join wrapper err', e); }
})();

// ===== INITIALISER GESTIONNAIRE D'INTERVENTIONS POUR LE FOURNISSEUR =====
if(IS_OWNER && SELLER_ID > 0 && LIVE_ID > 0){
    console.log('🔔 Fournisseur détecté - Initialisation gestionnaire d\'interventions');
    setTimeout(() => {
        if(typeof ProviderInterventionManager !== 'undefined') {
            ProviderInterventionManager.init(LIVE_ID, SELLER_ID);
        }
        // Correction : Forcer l'affichage de l'interface fournisseur si une session est active
        if(typeof window.LiveVideoSystem !== 'undefined' && window.LiveVideoSystem.session_id && typeof createProviderInterface === 'function') {
            if(!document.getElementById('provider-video-interface')) {
                createProviderInterface();
            }
            document.getElementById('provider-video-interface').style.display = 'block';
        }
    }, 1000);
}

// Vérifier si on peut démarrer le polling
if(LIVE_ID === 0){
    console.warn('⚠️ LIVE_ID is 0 - Cannot start polling. Waiting for an active live.');
} else {
    console.log('✅ LIVE_ID detected:', LIVE_ID, '- Polling can start');
    // Correction : Forcer l'affichage de l'interface client si une session est active
    if(typeof window.LiveVideoSystem !== 'undefined' && window.LiveVideoSystem.session_id && typeof createClientInterface === 'function') {
        if(!document.getElementById('live-video-interface')) {
            createClientInterface();
        }
        document.getElementById('live-video-interface').style.display = 'block';
    }
}

// ===== FETCH CLIENT EVENTS - Helper function available globally =====
window.fetchClientEvents = async function(liveId, custId){
    try{
        if(!liveId || !custId) return [];
        const q = '?live_id=' + encodeURIComponent(liveId) + '&cust_id=' + encodeURIComponent(custId);
        const r = await fetch('get_live_events.php' + q, { credentials: 'same-origin' });
        const data = await r.json();
        console.log('📥 fetchClientEvents response:', data);
        if(!data || !data.success) return [];
        return Array.isArray(data.events) ? data.events : [];
    }catch(e){ console.error('fetchClientEvents err', e); return []; }
}
console.log('✅ fetchClientEvents available globally');

// Helper to build products HTML for a live (used initially and for periodic refresh)
function buildProductsHTML(products, live){
    let html = '';
    products.forEach(p=>{
        const pinnedClass = Number(p.is_pinned)==1 ? 'pinned' : '';
        const prodId = (typeof p.variant_id !== 'undefined' && p.variant_id) ? p.variant_id : (p.product_id ?? p.live_product_id);
        const img = p.p_featured_photo ? ('../' + p.p_featured_photo) : '';
        const variantAttr = (typeof p.variant_id !== 'undefined' && p.variant_id) ? ` data-variant-id="${p.variant_id}" data-color-id="${p.color_id||''}" data-size-id="${p.size_id||''}"` : '';
        html += `
            <div class="product-card ${pinnedClass}" ${variantAttr}
                 data-live-id="${live.live_id}" data-product-id="${prodId}" data-live-product-id="${p.live_product_id}"
                 data-name="${escapeHtml(p.p_name)}" data-price="${p.price_live}" data-stock="${p.stock_live}" data-image="${img}">
                <div class="pc-top">
                    ${img?`<img src="../boutique/admin_fin/assets/uploads/uploads/${img}" alt="" style="width:48px;height:48px;object-fit:cover;border-radius:6px;margin-right:8px;vertical-align:middle">`:''}
                    <div class="p-name" style="display:inline-block;vertical-align:middle">${p.p_name}</div>
                    ${p.is_pinned==1?'<div class="pinned-badge" title="Mis en avant">★</div>':''}
                </div>
                <div class="p-meta">
                    <div class="p-price">€<span id="price-${live.live_id}-${prodId}">${p.price_live}</span></div>
                    <div class="p-stock">Stock: <span id="stock-${live.live_id}-${prodId}">${p.stock_live}</span></div>
                    ${ (p.color_name || p.size_name) ? (
                        '<div class="p-variant" style="margin-top:6px;font-size:12px;color:#ccc;display:flex;align-items:center;gap:6px">'
                        + (p.color_name ? ('<span class="variant-swatch" style="display:inline-block;width:12px;height:12px;border-radius:50%;border:1px solid rgba(0,0,0,0.12);background:' + escapeHtml(p.color_code||'#ccc') + ';vertical-align:middle;margin-right:6px"></span><span class="variant-color-name" style="color:#fff;margin-right:6px">' + escapeHtml(p.color_name) + '</span>') : '')
                        + (p.size_name ? ('<span class="variant-size" style="display:inline-flex;align-items:center;gap:6px"><span class="variant-size-label" style="opacity:0.9;margin-right:4px">Taille:</span><span class="variant-size-value" style="background:rgba(255,255,255,0.04);padding:3px 6px;border-radius:6px;color:#fff">' + escapeHtml(p.size_name) + '</span></span>') : '')
                        + '</div>'
                    ) : '' }
                </div>
                <div class="p-actions">
                    <button class="btn-add" aria-label="Ajouter" onclick="openProductModal(${prodId}, ${live.live_id}, false)">
                        <svg class="icon-cart" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="16" height="16" aria-hidden="true" focusable="false"><path fill="currentColor" d="M7 4h-2l-1 2H2v2h1l3 9h10l3-7H9.42L8.7 6H7V4zm2 16a2 2 0 1 0 0-4 2 2 0 0 0 0 4zm8 0a2 2 0 1 0 0-4 2 2 0 0 0 0 4z"/></svg>
                        <span class="add-badge" aria-hidden="true" style="display:none">0</span>
                        <span class="sr-only" style="position:absolute;left:-9999px;top:auto;width:1px;height:1px;overflow:hidden;">Ajouter</span>
                    </button>
                    <button class="btn-buy" aria-label="Acheter" onclick="openProductModal(${prodId}, ${live.live_id}, true)">Acheter</button>
                </div>
            </div>`;
    });
    return html;
}

function escapeHtml(str){
    if(!str) return '';
    return String(str).replace(/[&<>"'`]/g, function(s){
        return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":"&#39;","`":"&#x60;"}[s];
    });
}

// ======================
// POLLING CÔTÉ FOURNISSEUR : Détecter les événements intervention_waiting, client_continue_waiting et client_cancel_after_wait
// ======================
try{
    console.log('🔧 Setting up vendor polling - IS_LOGGED_IN:', IS_LOGGED_IN, 'IS_OWNER:', IS_OWNER);
    
    // Démarrer le polling pour le propriétaire (fournisseur)
    if(IS_OWNER){
        console.log('✅ Starting vendor event polling for live_id:', LIVE_ID);
        
        // Garder trace des événements déjà traités
        const processedEvents = new Set();
        
        // Tracker le dernier timestamp pour récupérer uniquement les nouveaux événements
        let lastEventTimestamp = Math.floor(Date.now() / 1000) - 300; // Commencer 5 minutes en arrière
        
        setInterval(async ()=>{
            try{
                // Récupérer les événements récents depuis le dernier timestamp
                const res = await fetch('../get_live_events.php?live_id=' + LIVE_ID + '&since=' + lastEventTimestamp + '&limit=50');
                const data = await res.json();
                
                if(!data || !data.success || !Array.isArray(data.events)){
                    console.warn('⚠️ No valid event data');
                    return;
                }
                
                // Log tous les événements pour debug
                console.log('📊 All events:', data.events.map(e => ({
                    id: e.id,
                    action: e.action || e.event_action,
                    cust_id: e.cust_id,
                    created: e.created_at
                })));
                
                // Compter les événements par type
                const eventCounts = {};
                data.events.forEach(e => {
                    const act = e.action || e.event_action || 'unknown';
                    eventCounts[act] = (eventCounts[act] || 0) + 1;
                });
                console.log('📊 Event counts:', eventCounts);
                
                // Filtrer uniquement les événements pertinents pour le fournisseur
                const relevantEvents = data.events.filter(ev => {
                    const act = ev.action || ev.event_action || ev.type || '';
                    return String(act) === 'intervention_waiting' || String(act) === 'client_continue_waiting' || String(act) === 'client_cancel_after_wait' || String(act) === 'intervention_ended';
                });
                
                if(relevantEvents.length > 0){
                    console.log('📨 Found', relevantEvents.length, 'relevant events:', relevantEvents);
                }
                
                data.events.forEach(ev =>{
                    try{
                        // Éviter de traiter le même événement deux fois
                        const eventKey = `${ev.id}_${ev.action || ev.event_action}`;
                        if(processedEvents.has(eventKey)){
                            return;
                        }
                        
                        const act = ev.action || ev.event_action || ev.type || '';
                        
                        // Détecter quand le fournisseur demande au client d'attendre
                        if(String(act) === 'intervention_waiting'){
                            // Marquer comme traité
                            processedEvents.add(eventKey);
                            
                            console.log('⏳ INTERVENTION_WAITING EVENT DETECTED!');
                            console.log('Event:', ev);
                            
                            const payload = (typeof ev.payload === 'string') ? JSON.parse(ev.payload || '{}') : (ev.payload || {});
                            const targetCustId = payload.target_cust_id || ev.cust_id;
                            
                            console.log('⏳ Target cust_id:', targetCustId);
                            console.log('⏳ Payload:', payload);
                            
                            // Vérifier si un countdown existe déjà pour ce client
                            const existingCountdown = Array.from(document.querySelectorAll('.intervene-waiting-countdown'))
                                .find(cd => String(cd.dataset.custId) === String(targetCustId));
                            
                            if(existingCountdown){
                                console.log('✅ Countdown déjà existant pour', targetCustId);
                                return;
                            }
                            
                            // Trouver l'entrée correspondante dans la liste
                            const list = document.getElementById('intervene-list');
                            console.log('🔍 Searching in intervene-list:', !!list);
                            
                            if(!list){
                                console.warn('⚠️ Intervene list not found');
                                return;
                            }
                            
                            const allEntries = list.querySelectorAll('.intervene-entry');
                            console.log('🔍 Found', allEntries.length, 'entries total');
                            
                            // Log tous les cust_id disponibles
                            allEntries.forEach((e, idx) => {
                                const eCustId = e.dataset.custId || e.getAttribute('data-cust-id');
                                console.log(`  Entry ${idx}: data-cust-id="${eCustId}"`);
                            });
                            
                            const entry = Array.from(allEntries)
                                .find(e => {
                                    const eCustId = e.dataset.custId || e.getAttribute('data-cust-id');
                                    return String(eCustId) === String(targetCustId);
                                });
                            
                            if(!entry){
                                console.warn('⚠️ Entry not found for cust_id:', targetCustId);
                                console.warn('Available cust_ids:', Array.from(allEntries).map(e => e.dataset.custId || e.getAttribute('data-cust-id')));
                                return;
                            }
                            
                            console.log('✅ Found entry for', targetCustId, '- creating countdown');
                            
                            // Cacher le bouton Attendre
                            const waitBtn = entry.querySelector('.btn-wait');
                            if(waitBtn) waitBtn.style.display = 'none';
                            
                            // Créer le countdown
                            const countdownDiv = document.createElement('div');
                            countdownDiv.className = 'intervene-waiting-countdown';
                            countdownDiv.style.cssText = 'background:linear-gradient(90deg,#f59e0b,#d97706);color:#000;padding:12px 16px;border-radius:8px;font-weight:800;font-size:16px;text-align:center;margin-top:10px;box-shadow:0 4px 12px rgba(245,158,11,0.5);border:2px solid #d97706;display:block !important';
                            
                            // Récupérer le nom du client depuis l'entrée
                            const clientNameEl = entry.querySelector('.intervene-payload');
                            let clientName = 'Client';
                            if(clientNameEl && clientNameEl.textContent){
                                const match = clientNameEl.textContent.match(/^(.+?)\s+demande/i);
                                if(match) clientName = match[1];
                            }
                            
                            countdownDiv.innerHTML = `⏱️ <strong style="font-size:18px;display:block;margin-bottom:8px">${clientName}</strong><span style="font-size:14px;opacity:0.9;display:block;margin-bottom:4px">🕐 A demandé à intervenir et patiente</span><span class="countdown-timer" style="font-size:28px;color:#111;font-weight:900;display:block;margin-top:6px">5:00</span>`;
                            
                            // CRITIQUE: Utiliser expires_at du payload (déjà en millisecondes serveur)
                            let expiresAt;
                            if(payload.expires_at && Number(payload.expires_at) > 0){
                                expiresAt = Number(payload.expires_at);
                                console.log('⏰ Fournisseur (polling): Utilisation de expires_at du serveur:', expiresAt);
                            } else if(payload.created_at_ms && Number(payload.created_at_ms) > 0) {
                                const waitSeconds = payload.waiting_seconds || 300;
                                expiresAt = Number(payload.created_at_ms) + (waitSeconds * 1000);
                                console.log('⏰ Fournisseur (polling): Calcul depuis created_at_ms');
                            } else {
                                const waitSeconds = payload.waiting_seconds || 300;
                                expiresAt = getSyncedNow() + (waitSeconds * 1000);
                                console.warn('⚠️ Fournisseur (polling): Fallback getSyncedNow()');
                            }
                            
                            // Stocker custId et expiresAt
                            countdownDiv.dataset.expiresAt = expiresAt;
                            countdownDiv.dataset.custId = targetCustId;
                            
                            entry.appendChild(countdownDiv);
                            
                            // Démarrer le timer
                            const timerSpan = countdownDiv.querySelector('.countdown-timer');
                            if(timerSpan){
                                const updateTimer = ()=>{
                                    const expiresAt = Number(countdownDiv.dataset.expiresAt);
                                    const msRemaining = expiresAt - getSyncedNow();
                                    
                                    // CORRECTION CRITIQUE: Utiliser Math.ceil pour uniformiser avec le client
                                    // Tant qu'il reste des millisecondes (même 1ms), on affiche au moins 1 seconde
                                    let remaining;
                                    if(msRemaining <= 0){
                                        // Vraiment expiré (y compris la marge négative)
                                        remaining = 0;
                                    } else {
                                        // Math.ceil : arrondir vers le HAUT
                                        // Si msRemaining = 1ms → remaining = 1 seconde
                                        // Si msRemaining = 999ms → remaining = 1 seconde  
                                        // Si msRemaining = 1001ms → remaining = 2 secondes
                                        remaining = Math.ceil(msRemaining / 1000);
                                    }
                                    
                                    const mm = Math.floor(remaining / 60);
                                    const ss = remaining % 60;
                                    timerSpan.textContent = (mm < 10 ? '0'+mm : mm) + ':' + (ss < 10 ? '0'+ss : ss);
                                    
                                    // Arrêter seulement si vraiment expiré (avec une marge de 500ms)
                                    if(msRemaining < -500){
                                        countdownDiv.style.background = 'linear-gradient(90deg,#ef4444,#dc2626)';
                                        countdownDiv.innerHTML = '⚠️ <strong style="color:#fff">TEMPS ÉCOULÉ</strong>';
                                        if(entry._waitInterval){ clearInterval(entry._waitInterval); entry._waitInterval = null; }
                                    }
                                };
                                
                                updateTimer();
                                if(entry._waitInterval) clearInterval(entry._waitInterval);
                                entry._waitInterval = setInterval(updateTimer, 1000);
                            }
                            
                            console.log('✅ Countdown créé via polling pour', targetCustId);
                        }
                        
                        // Détecter quand un client prolonge l'attente
                        if(String(act) === 'client_continue_waiting'){
                            // Marquer comme traité
                            processedEvents.add(eventKey);
                            
                            const payload = (typeof ev.payload === 'string') ? JSON.parse(ev.payload || '{}') : (ev.payload || {});
                            const targetCustId = payload.target_cust_id || ev.cust_id;
                            const waitingSeconds = payload.waiting_seconds || 300;
                            
                            console.log('🔔 Client prolonge l\'attente! Target cust_id:', targetCustId, 'Secondes:', waitingSeconds);
                            console.log('🔔 Payload:', payload);
                            
                            // Trouver le countdown correspondant à ce client et prolonger
                            const allCountdowns = document.querySelectorAll('.intervene-waiting-countdown');
                            console.log('🔍 Found', allCountdowns.length, 'countdown elements');
                            
                            let countdownUpdated = false;
                            allCountdowns.forEach((cd, idx) => {
                                console.log(`  Countdown ${idx}: custId=${cd.dataset.custId}, comparing with ${targetCustId}`);
                                if(String(cd.dataset.custId) === String(targetCustId)){
                                    // CRITIQUE: Utiliser expires_at du payload (déjà en millisecondes serveur)
                                    let newExpiresAt;
                                    if(payload.expires_at && Number(payload.expires_at) > 0){
                                        newExpiresAt = Number(payload.expires_at);
                                        console.log('⏰ Fournisseur (prolongation): Utilisation de expires_at du serveur:', newExpiresAt);
                                    } else if(payload.created_at_ms && Number(payload.created_at_ms) > 0) {
                                        newExpiresAt = Number(payload.created_at_ms) + (waitingSeconds * 1000);
                                        console.log('⏰ Fournisseur (prolongation): Calcul depuis created_at_ms');
                                    } else {
                                        newExpiresAt = getSyncedNow() + (waitingSeconds * 1000);
                                        console.warn('⚠️ Fournisseur (prolongation): Fallback getSyncedNow()');
                                    }
                                    
                                    cd.dataset.expiresAt = newExpiresAt;
                                    console.log('✅ Countdown prolongé pour le client', targetCustId, 'jusqu\'à', new Date(newExpiresAt));
                                    
                                    // Garder le style VERT de prolongation
                                    cd.style.background = 'linear-gradient(90deg,#10b981,#059669)';
                                    cd.style.borderColor = '#10b981';
                                    
                                    // Obtenir le nom du client depuis le countdown ou l'entrée
                                    const entry = cd.closest('.intervene-entry');
                                    let clientName = 'Le client';
                                    if(entry){
                                        const nameEl = entry.querySelector('.intervene-name');
                                        if(nameEl) clientName = nameEl.textContent || clientName;
                                    }
                                    
                                    // Mettre à jour le contenu SANS reconstruire complètement le HTML
                                    // Cela préserve l'intervalle qui continue de tourner
                                    const timerSpan = cd.querySelector('.countdown-timer');
                                    if(timerSpan){
                                        // Forcer une mise à jour immédiate du timer
                                        // CORRECTION CRITIQUE: Utiliser Math.ceil pour arrondir vers le HAUT
                                        const msRemaining = newExpiresAt - getSyncedNow();
                                        const remaining = (msRemaining <= 0) ? 0 : Math.ceil(msRemaining / 1000);
                                        const mm = Math.floor(remaining / 60);
                                        const ss = remaining % 60;
                                        timerSpan.textContent = (mm < 10 ? '0'+mm : mm) + ':' + (ss < 10 ? '0'+ss : ss);
                                        console.log('✅ Timer mis à jour:', timerSpan.textContent);
                                    } else {
                                        // Si pas de timer span (countdown expiré), reconstruire complètement
                                        cd.innerHTML = `⏱️ <strong style="font-size:18px;display:block;margin-bottom:8px">${clientName}</strong><span style="font-size:14px;opacity:0.9;display:block;margin-bottom:4px">🔔 Prolongé de +5 min</span><span class="countdown-timer" style="font-size:28px;color:#fff;font-weight:900;display:block;margin-top:6px">5:00</span>`;
                                        
                                        // Relancer l'intervalle pour ce countdown
                                        const timerSpanNew = cd.querySelector('.countdown-timer');
                                        if(timerSpanNew && entry){
                                            console.log('🔄 Relance de l\'intervalle pour countdown reconstruit');
                                            if(entry._waitInterval) clearInterval(entry._waitInterval);
                                            
                                            const updateTimer = ()=>{
                                                const expiresAt = Number(cd.dataset.expiresAt);
                                                // CORRECTION CRITIQUE: Utiliser Math.ceil pour arrondir vers le HAUT
                                                const msRemaining = expiresAt - getSyncedNow();
                                                const remaining = (msRemaining <= 0) ? 0 : Math.ceil(msRemaining / 1000);
                                                const mm = Math.floor(remaining / 60);
                                                const ss = remaining % 60;
                                                timerSpanNew.textContent = (mm < 10 ? '0'+mm : mm) + ':' + (ss < 10 ? '0'+ss : ss);
                                                
                                                // Arrêter seulement si vraiment expiré (avec une marge de 500ms)
                                                if(msRemaining < -500){
                                                    cd.style.background = 'linear-gradient(90deg,#ef4444,#dc2626)';
                                                    cd.innerHTML = '⚠️ <strong style="color:#fff">TEMPS ÉCOULÉ</strong>';
                                                    if(entry._waitInterval){ clearInterval(entry._waitInterval); entry._waitInterval = null; }
                                                }
                                            };
                                            
                                            updateTimer();
                                            entry._waitInterval = setInterval(updateTimer, 1000);
                                            console.log('✅ Intervalle relancé');
                                        }
                                    }
                                    
                                    countdownUpdated = true;
                                }
                            });
                            
                            // Notification visuelle pour le fournisseur
                            if(countdownUpdated){
                                try{
                                    if(typeof showToast === 'function'){
                                        showToast('info', '⏱️ Le client a prolongé l\'attente de +5 minutes');
                                    }
                                    console.log('✅✅✅ FOURNISSEUR NOTIFIÉ: Prolongation de 5 minutes!');
                                }catch(e){ console.error('Erreur notification:', e); }
                            } else if(allCountdowns.length === 0){
                                console.warn('⚠️ Aucun countdown trouvé pour prolonger!');
                            }
                        }
                        
                        // Détecter quand un client annule sa demande
                        if(String(act) === 'client_cancel_after_wait'){
                            // Marquer comme traité
                            processedEvents.add(eventKey);
                            
                            const payload = (typeof ev.payload === 'string') ? JSON.parse(ev.payload || '{}') : (ev.payload || {});
                            const targetCustId = payload.target_cust_id || ev.cust_id;
                            
                            console.log('❌ Client a annulé sa demande! Target cust_id:', targetCustId);
                            console.log('❌ Payload:', payload);
                            
                            // Trouver et supprimer le countdown correspondant à ce client
                            const allCountdowns = document.querySelectorAll('.intervene-waiting-countdown');
                            console.log('🔍 Recherche du countdown à supprimer parmi', allCountdowns.length, 'éléments');
                            
                            let countdownRemoved = false;
                            allCountdowns.forEach((cd, idx) => {
                                console.log(`  Countdown ${idx}: custId=${cd.dataset.custId}, comparing with ${targetCustId}`);
                                if(String(cd.dataset.custId) === String(targetCustId)){
                                    // Trouver l'entrée parente et arrêter l'intervalle
                                    const entry = cd.closest('.intervene-entry');
                                    if(entry && entry._waitInterval){
                                        clearInterval(entry._waitInterval);
                                        entry._waitInterval = null;
                                        console.log('⏹️ Intervalle arrêté');
                                    }
                                    
                                    // Supprimer l'entrée complète
                                    if(entry){
                                        entry.remove();
                                        console.log('✅ Entrée de demande supprimée pour le client', targetCustId);
                                        countdownRemoved = true;
                                    } else {
                                        // Supprimer seulement le countdown si pas d'entrée trouvée
                                        cd.remove();
                                        console.log('✅ Countdown supprimé pour le client', targetCustId);
                                        countdownRemoved = true;
                                    }
                                }
                            });
                            
                            // Notification visuelle pour le fournisseur
                            if(countdownRemoved){
                                try{
                                    if(typeof showToast === 'function'){
                                        showToast('warning', '❌ Le client a annulé sa demande');
                                    }
                                    console.log('✅ FOURNISSEUR NOTIFIÉ: Annulation de la demande');
                                }catch(e){ console.error('Erreur notification:', e); }
                            } else {
                                console.warn('⚠️ Aucun countdown/entrée trouvé pour le client', targetCustId);
                            }
                        }
                        
                        // FIN: intervention terminée - GESTION CÔTÉ FOURNISSEUR
                        if(String(act) === 'intervention_ended'){
                            // Marquer comme traité
                            processedEvents.add(eventKey);

                            console.log('⛔ FOURNISSEUR: Intervention ended event detected!');
                            console.log('Event:', ev);

                            const payload = (typeof ev.payload === 'string') ? JSON.parse(ev.payload || '{}') : (ev.payload || {});
                            const targetCustId = payload.target_cust_id || ev.cust_id;

                            console.log('⛔ FOURNISSEUR: Client terminé intervention - cust_id:', targetCustId);

                            // Fermer la connexion vidéo du fournisseur et WebRTC
                            try {
                                console.log('🔌 Déconnexion de la vidéo du fournisseur...');
                                // Fermer WebRTC si existe
                                if(window.peerConnection) {
                                    window.peerConnection.close();
                                    window.peerConnection = null;
                                    console.log('✅ WebRTC fournisseur fermée');
                                }
                                // Stopper tous les flux locaux
                                if(window.localStream) {
                                    window.localStream.getTracks().forEach(track => track.stop());
                                    window.localStream = null;
                                    console.log('🛑 Streams fournisseur fermés');
                                }
                                // Supprimer tous les éléments vidéo du DOM côté fournisseur
                                const videoIds = ['provider-video', 'remote-video-main', 'local-video-main'];
                                videoIds.forEach(function(vid) {
                                    var v = document.getElementById(vid);
                                    if(v) {
                                        v.pause && v.pause();
                                        v.srcObject = null;
                                        v.remove();
                                        console.log('🗑️ Élément vidéo supprimé du DOM :', vid);
                                    }
                                });
                                if(typeof disconnectProviderLiveKit === 'function'){
                                    disconnectProviderLiveKit().then(() => {
                                        console.log('✅ Vidéo fournisseur déconnectée');
                                    }).catch(e => {
                                        console.error('❌ Erreur disconnectProviderLiveKit:', e);
                                    });
                                }
                                if(typeof clearActiveIntervention === 'function'){
                                    clearActiveIntervention();
                                }
                            }catch(e){
                                console.error('❌ Erreur lors de la déconnexion fournisseur:', e);
                            }

                            // Notification visuelle pour le fournisseur
                            try{
                                if(typeof showToast === 'function'){
                                    showToast('info', '⛔ Le client a terminé l\'intervention');
                                }
                                console.log('✅ FOURNISSEUR NOTIFIÉ: Intervention terminée');
                            }catch(e){
                                console.error('Erreur notification:', e);
                            }
                        }
                    }catch(e){ console.error('Vendor polling event error:', e); }
                });
                
                // Mettre à jour le timestamp pour la prochaine requête
                if(data.events.length > 0){
                    const latestEvent = data.events[data.events.length - 1];
                    if(latestEvent.created_at){
                        const ts = new Date(latestEvent.created_at).getTime() / 1000;
                        if(ts > lastEventTimestamp){
                            lastEventTimestamp = ts;
                        }
                    }
                }
            }catch(e){ console.error('Vendor polling error:', e); }
        }, 4000); // Poll toutes les 4 secondes
    } else {
        console.warn('⚠️ Vendor polling not started - IS_OWNER is false (user is not the live owner/vendor)');
    }
}catch(e){ console.error('Vendor polling setup error:', e); }

// If user is owner, disable scroll/swipe and show owner UI
if(IS_OWNER){
    try{ 
        const lf = document.getElementById('liveFeed');
        if(lf){ lf.style.overflow = 'hidden'; lf.style.touchAction = 'none'; lf.style['-webkit-overflow-scrolling'] = 'auto'; }
    }catch(e){}
    try{ const b = document.getElementById('owner-live-banner'); if(b) b.style.display = 'flex'; }catch(e){}
    // Prevent scroll/gesture default actions
    window.addEventListener('wheel', function(e){ if(IS_OWNER) e.preventDefault(); }, { passive:false });
    window.addEventListener('touchmove', function(e){ if(IS_OWNER) e.preventDefault(); }, { passive:false });
}

    // Owner: poll pending intervene requests periodically so the bell and preview
    // update automatically without needing a full page reload.
    try{
        if(IS_OWNER){
            (function startIntervenePolling(){
                const POLL_MS = 3000;
                async function poll(){
                    try{
                        // Prefer the richer loader which populates the list and calls updateInterveneSummary
                        if(typeof loadPendingInterveneRequests === 'function'){
                            await loadPendingInterveneRequests();
                        }else if(typeof fetchPendingRaw === 'function'){
                            // fallback: fetch raw and update badge/preview
                            try{
                                const raw = await fetchPendingRaw();
                                let d = null;
                                try{ d = JSON.parse(raw); }catch(e){ d = null; }
                                if(d && Array.isArray(d.pending)){
                                    const count = d.pending.length;
                                    const badge = document.getElementById('intervene-badge');
                                    const inline = document.getElementById('intervene-count-inline');
                                    const latest = document.getElementById('intervene-latest');
                                    if(badge){ badge.textContent = String(count); badge.style.display = 'inline-block'; }
                                    if(inline){ inline.textContent = String(count); inline.style.display = 'inline-block'; }
                                    if(latest){
                                        const first = d.pending[0] || null;
                                        let preview = '';
                                        try{ const payload = first && typeof first.payload === 'string' ? JSON.parse(first.payload) : (first && first.payload) || {}; preview = payload && (payload.text || payload.message) || first.text || ''; }catch(e){}
                                        if(preview){ latest.textContent = preview.trim().slice(0,120); latest.title = preview.trim(); latest.style.display = 'inline-block'; } else { latest.style.display = 'none'; }
                                    }
                                }
                            }catch(e){ console.error('intervene polling fallback err', e); }
                        }
                    }catch(e){ console.error('intervene polling err', e); }
                }
                // run once immediately, then start interval (guard to avoid duplicates)
                try{ poll(); if(!window._intervenePollInterval){ window._intervenePollInterval = setInterval(poll, POLL_MS); } }
                catch(e){ console.error('startIntervenePolling err', e); }
            })();
        }
    }catch(e){ console.error('owner polling setup err', e); }

// Small HTML escaper required by message rendering (defined early so helper calls work)
function escapeHtml(str){
    return String(str === undefined || str === null ? '' : str)
        .replace(/&/g,'&amp;')
        .replace(/</g,'&lt;')
        .replace(/>/g,'&gt;')
        .replace(/"/g,'&quot;')
        .replace(/'/g,'&#39;');
}

// Format timestamp to human-friendly time (HH:MM)
function formatTime(ts){
    try{
        const d = new Date(Number(ts) || Date.now());
        // show hour:minute in user's locale (24h or 12h depending on browser)
        return d.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
    }catch(e){ return ''; }
}

function sendAnalytics(eventType, payload){
    try{
        fetch('send_analytics.php',{
            method:'POST',
            headers:{'Content-Type':'application/json'},
            body: JSON.stringify({ event: eventType, data: payload, cust_id: CURRENT_CUST_ID, ts: Date.now() })
        }).catch(()=>{});
    }catch(e){}
}

// Post like/unlike to server and update UI
function sendLiveLike(liveId, btn){
    try{
        if(!btn) return;
        const willLike = !btn.classList.contains('liked');
        // optimistic UI
        if(willLike){ btn.classList.add('liked'); btn.setAttribute('aria-pressed','true'); }
        else { btn.classList.remove('liked'); btn.setAttribute('aria-pressed','false'); }
        // send
        fetch('../ajax_live_like.php',{
            method:'POST',
            headers: {'Content-Type':'application/json'},
            body: JSON.stringify({ live_id: liveId, action: willLike ? 'like' : 'unlike' })
        }).then(r=>r.json()).then(data=>{
            if(!data || !data.success){
                // rollback optimistic
                if(willLike){ btn.classList.remove('liked'); btn.setAttribute('aria-pressed','false'); }
                else { btn.classList.add('liked'); btn.setAttribute('aria-pressed','true'); }
            } else {
                // optional: show small toast with count
                try{ if(typeof data.likes_count !== 'undefined') showToast('info', (data.likes_count||0) + ' j\u00e2imes'); }catch(e){}
                try{
                    if(willLike){
                        const who = (IS_LOGGED_IN && CURRENT_CUST_NAME) ? CURRENT_CUST_NAME : 'Quelqu\'un';
                        const msg = `${who} a aimé ce live`;
                        showLiveBubble(liveId, { type: 'system', text: msg });
                        appendPersistentMessage(liveId, { type: 'system', text: msg, ts: Date.now() });
                        // persist reaction server-side
                        try{ fetch('../ajax_live_reaction.php', { method: 'POST', headers: {'Content-Type':'application/json'}, body: JSON.stringify({ live_id: liveId, cust_id: CURRENT_CUST_ID, reaction: 'like', text: msg }) }).catch(()=>{}); }catch(e){}
                    }
                }catch(e){}
            }
        }).catch(err=>{
            // rollback
            if(willLike){ btn.classList.remove('liked'); btn.setAttribute('aria-pressed','false'); } else { btn.classList.add('liked'); btn.setAttribute('aria-pressed','true'); }
        });
        sendAnalytics('like',{ live_id: liveId });
    }catch(e){ console.error('sendLiveLike err', e); }
}

// Post share event and call native share/clipboard fallback
function sendLiveShare(liveId, btn){
    try{
        // Feedback visuel immédiat
        try{
            btn.style.transform = 'scale(1.15)';
            setTimeout(()=> btn.style.transform = '', 150);
        }catch(e){}
        
        // modern, animated share menu. on mobile open a bottom sheet.
        const url = location.href;
        const title = document.title || 'Live';
        const defaultText = `${title} — Regardez ce live: ${url}`;

        // close existing menus for this live
        const existing = document.getElementById('live-share-menu-'+liveId) || document.getElementById('live-share-sheet-'+liveId);
        if(existing){ 
            existing.remove(); 
        }
        // also close any backdrop
        const existingBackdrop = document.getElementById('live-share-backdrop-'+liveId);
        if(existingBackdrop) existingBackdrop.remove();

        const isMobile = window.matchMedia && window.matchMedia('(max-width:768px)').matches;
        const platforms = [
            { id: 'whatsapp', label: 'WhatsApp' },
            { id: 'facebook', label: 'Facebook' },
            { id: 'messenger', label: 'Messenger' },
            { id: 'copy', label: 'Copier le lien' },
            { id: 'other', label: 'Autres…' }
        ];

        if(isMobile){
            // backdrop
            const backdrop = document.createElement('div');
            backdrop.id = 'live-share-backdrop-'+liveId;
            backdrop.className = 'live-share-backdrop';
            backdrop.style.cssText = 'position:fixed;left:0;right:0;top:0;bottom:0;background:rgba(0,0,0,0.3);z-index:2147483658;opacity:0;transition:opacity 220ms ease;';
            
            // sheet
            const sheet = document.createElement('div');
            sheet.id = 'live-share-sheet-'+liveId;
            sheet.className = 'live-share-sheet';
            sheet.style.cssText = 'position:fixed;left:0;right:0;bottom:0;z-index:2147483659;background:rgba(21,54,74,0.84);padding:14px 12px 22px;border-top-left-radius:14px;border-top-right-radius:14px;box-shadow:0 -14px 48px rgba(12,28,44,0.35);transform:translateY(110%);transition:transform 320ms cubic-bezier(.2,.9,.2,1);border-top:1px solid rgba(255,255,255,0.03);backdrop-filter:blur(8px);';
            
            const row = document.createElement('div'); 
            row.className='live-share-row';
            row.style.cssText = 'display:flex;gap:8px;align-items:center;justify-content:space-around;';
            
            // show primary actions for clarity
            const primary = platforms.slice(0,4); // whatsapp, facebook, messenger, copy
            primary.forEach(p=>{
                const btnEl = document.createElement('button');
                btnEl.className='live-share-option';
                btnEl.setAttribute('aria-label', p.label);
                btnEl.style.cssText = 'background:transparent;border:0;color:inherit;padding:8px;text-align:center;border-radius:12px;cursor:pointer;display:flex;flex-direction:column;align-items:center;justify-content:center;width:22%;';
                btnEl.innerHTML = `<div class="live-share-icon platform-${p.id}" style="display:inline-flex;width:58px;height:58px;align-items:center;justify-content:center;border-radius:14px;background:rgba(255,255,255,0.04);font-size:20px;color:inherit">${getShareIcon(p.id)}</div><div class="live-share-label" style="font-weight:800;margin-top:8px;font-size:13px;text-align:center;color:#f8fafc">${p.label}</div>`;
                btnEl.addEventListener('click', ()=>{ doSharePlatform(liveId, p.id, defaultText, btn); closeShareUI(); });
                row.appendChild(btnEl);
            });

            sheet.appendChild(row);
            const close = document.createElement('div'); 
            close.style.textAlign='center'; 
            close.innerHTML = '<button class="live-share-option" style="font-weight:800;margin-top:10px;width:92%;padding:10px;background:rgba(255,255,255,0.06);border:1px solid rgba(255,255,255,0.1);border-radius:8px;color:#fff;cursor:pointer">Annuler</button>';
            close.querySelector('button').addEventListener('click', closeShareUI);
            sheet.appendChild(close);

            document.body.appendChild(backdrop);
            document.body.appendChild(sheet);
            
            // animate in
            requestAnimationFrame(()=>{ 
                backdrop.style.opacity = '1'; 
                sheet.style.transform = 'translateY(0)'; 
            });

            // outside tap closes
            function closeShareUI(){ 
                try{ 
                    sheet.style.transform = 'translateY(110%)';
                    backdrop.style.opacity = '0';
                    setTimeout(()=> { 
                        try{ sheet.remove(); backdrop.remove(); }catch(e){} 
                    }, 320); 
                    backdrop.removeEventListener('click', closeShareUI); 
                    document.removeEventListener('click', onDocTouch); 
                }catch(e){} 
            }
            backdrop.addEventListener('click', closeShareUI);
            function onDocTouch(e){ if(!sheet.contains(e.target)) { closeShareUI(); } }
            setTimeout(()=> document.addEventListener('click', onDocTouch), 20);
        } else {
            const menu = document.createElement('div');
            menu.id = 'live-share-menu-'+liveId;
            menu.className = 'live-share-menu';
            menu.style.cssText = 'position:fixed;z-index:2147483660;background:linear-gradient(180deg,#0f2433,#123447);color:#f8fafc;border-radius:12px;padding:10px;box-shadow:0 14px 44px rgba(8,18,40,0.45);min-width:190px;display:flex;flex-direction:column;gap:10px;transform:translateY(6px) scale(.98);opacity:0;transition:transform 220ms cubic-bezier(.2,.9,.2,1), opacity 200ms ease;border:1px solid rgba(255,255,255,0.03);';
            
            platforms.forEach(p=>{
                const b = document.createElement('button');
                b.className = 'live-share-option';
                b.style.cssText = 'background:transparent;border:0;color:inherit;padding:10px 12px;text-align:left;border-radius:10px;cursor:pointer;font-weight:700;transition:all 0.2s ease;';
                b.innerHTML = `<span style="display:inline-flex;align-items:center;gap:8px"><span class="live-share-icon platform-${p.id}" style="display:inline-flex;width:28px;height:28px;align-items:center;justify-content:center;border-radius:8px;background:rgba(255,255,255,0.04);font-size:16px;color:inherit">${getShareIcon(p.id)}</span><span class="live-share-label">${p.label}</span></span>`;
                b.addEventListener('mouseover', ()=> b.style.background = 'rgba(255,255,255,0.06)');
                b.addEventListener('mouseout', ()=> b.style.background = 'transparent');
                b.addEventListener('click', ()=>{ doSharePlatform(liveId, p.id, defaultText, btn); closeMenu(); });
                menu.appendChild(b);
            });
            document.body.appendChild(menu);

            // position near button
            try{
                menu.style.opacity = '0';
                menu.style.left = '0px'; 
                menu.style.top = '0px';
                const rect = btn.getBoundingClientRect();
                let left = rect.left + rect.width/2 - 95;
                left = Math.max(8, Math.min(left, window.innerWidth - 190 - 8));
                let top = rect.bottom + 8 + window.scrollY;
                const menuHeight = menu.offsetHeight || 200;
                if(top + menuHeight > window.scrollY + window.innerHeight - 8){
                    top = rect.top - menuHeight - 8 + window.scrollY;
                }

                menu.style.left = Math.round(left) + 'px';
                menu.style.top = Math.round(top) + 'px';
            }catch(e){ 
                menu.style.left='20px'; 
                menu.style.top='60px'; 
            }
            
            // animate in
            requestAnimationFrame(()=>{ 
                menu.style.transform = 'translateY(0) scale(1)';
                menu.style.opacity = '1';
            });
            
            function closeMenu(){ 
                try{ 
                    menu.style.transform = 'translateY(6px) scale(.98)';
                    menu.style.opacity = '0';
                    setTimeout(()=> menu.remove(), 220); 
                    document.removeEventListener('click', onDocClick); 
                }catch(e){} 
            }
            
            function onDocClick(ev){ 
                if(!menu.contains(ev.target) && ev.target !== btn) { closeMenu(); } 
            }
            setTimeout(()=> document.addEventListener('click', onDocClick), 20);
        }

        function getShareIcon(id){
            if(id==='whatsapp') return '💬';
            if(id==='facebook') return '📘';
            if(id==='messenger') return '💬';
            if(id==='copy') return '📋';
            return '…';
        }

    }catch(e){ console.error('sendLiveShare err', e); }
}

function doSharePlatform(liveId, platform, text, btn){
    try{
        const url = location.href;
        const safeText = text || (`${document.title} — Regardez ce live: ${url}`);

        // perform the platform-specific share without leaving the live (open new tab/window or use clipboard)
        if(platform === 'whatsapp'){
            const u = 'https://api.whatsapp.com/send?text=' + encodeURIComponent(safeText);
            window.open(u, '_blank');
            showToast('success', '📱 WhatsApp ouvert');
        } else if(platform === 'facebook'){
            const u = 'https://www.facebook.com/sharer/sharer.php?u=' + encodeURIComponent(url) + '&quote=' + encodeURIComponent(safeText);
            window.open(u, '_blank');
            showToast('success', '📘 Facebook ouvert');
        } else if(platform === 'messenger'){
            // attempt mobile messenger deeplink first, fallback to facebook share
            const deeplink = 'fb-messenger://share?link=' + encodeURIComponent(url);
            window.open(deeplink, '_blank');
            setTimeout(()=>{ const fb = 'https://www.facebook.com/sharer/sharer.php?u=' + encodeURIComponent(url); window.open(fb, '_blank'); }, 700);
            showToast('success', '💬 Messenger ouvert');
        } else if(platform === 'copy'){
            if(navigator.clipboard){ navigator.clipboard.writeText(safeText).then(()=> showToast('success','✅ Lien copié dans le presse-papier'), ()=> { prompt('Copiez ce lien:', safeText); }); }
            else { prompt('Copiez ce lien:', safeText); }
        } else {
            // other: try Web Share API or fallback to prompt
            if(navigator.share){ 
                navigator.share({ title: document.title, text: safeText, url: url })
                    .then(()=> showToast('success','✅ Partagé avec succès'))
                    .catch((err)=>{ 
                        if(err.name !== 'AbortError') prompt('Copiez ce lien:', safeText); 
                    }); 
            }
            else { prompt('Copiez ce lien:', safeText); }
        }

        // notify server with platform and full text
        fetch('../ajax_live_share.php', { method: 'POST', headers: {'Content-Type':'application/json'}, body: JSON.stringify({ live_id: liveId, platform: platform, text: safeText }) })
            .then(r=>r.json()).then(data=>{ if(data && data.success){ try{ if(typeof data.shares_count !== 'undefined') showToast('info',(data.shares_count||0) + ' partages'); }catch(e){} } }).catch(()=>{});

        sendAnalytics('share',{ live_id: liveId, platform: platform });
        try{
            const who = (IS_LOGGED_IN && CURRENT_CUST_NAME) ? CURRENT_CUST_NAME : 'Quelqu\'un';
            const label = (platform==='whatsapp'?'WhatsApp': platform==='facebook'?'Facebook': platform==='messenger'?'Messenger': platform==='copy'?'copié':'partagé');
            const msg = `${who} a partagé ce live (${label})`;
            showLiveBubble(liveId, { type: 'system', text: msg });
            appendPersistentMessage(liveId, { type: 'system', text: msg, ts: Date.now() });
            // persist share activity server-side
            try{ fetch('../ajax_live_activity.php', { method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify({ live_id: liveId, cust_id: CURRENT_CUST_ID, action: 'share', platform: platform, text: msg }) }).catch(()=>{}); }catch(e){}
        }catch(e){}
    }catch(e){ console.error('doSharePlatform err', e); }
}

function addToCartLive(liveProductId, liveId){
    // Appel à l'API add_to_cart existante avec les champs attendus
    const form = new FormData();
    form.append('form_add_to_cart', '1');
    // detect card; liveProductId may be a variant id, product id or live_product_id
    const card = document.querySelector(`.product-card[data-variant-id='${liveProductId}']`) || document.querySelector(`.product-card[data-product-id='${liveProductId}']`) || document.querySelector(`.product-card[data-live-product-id='${liveProductId}']`);
    const variantId = card ? (card.dataset.variantId || card.dataset.variant_id) : null;
    const liveProductIdField = card ? (card.dataset.liveProductId || card.dataset.live_product_id || card.dataset.liveProductId) : null;
    const productIdField = card ? (card.dataset.productId || card.dataset.product_id) : null;
    // prefer live_product_id as the main 'id' expected by add_to_cart API
    if(liveProductIdField) form.append('id', liveProductIdField); else form.append('id', liveProductId);
    if(variantId) form.append('variant_id', variantId);
    if(productIdField) form.append('product_id', productIdField);
    form.append('p_qty', '1');
    // try to read boutique name from DOM (if present)
    const vendorEl = document.querySelector(`#viewer-${liveId}`)?.closest('.live-video')?.querySelector('.vendor');
    const boutiqueName = vendorEl ? vendorEl.textContent.trim() : '';
    form.append('boutique', boutiqueName);
    // include live context so server can record live events
    if(liveId) form.append('live_id', liveId);

    console.log('addToCartLive: sending', liveProductId, liveId);
    fetch('../add_to_cart_ajax.php', { method:'POST', body: form })
    .then(res => res.text())
    .then(text => {
        let resp = null;
        try{ resp = JSON.parse(text); }catch(e){ console.warn('addToCartLive: non-json response', text); resp = { status: 'error', message: 'Réponse serveur invalide' }; }
        // resp: { status: 'success'|'error', message, cart_count }
            if(resp && resp.status === 'success'){
            // décrémenter le stock affiché si possible
            const stockEl = document.getElementById(`stock-${liveId}-${liveProductId}`);
            if(stockEl){ let s = parseInt(stockEl.textContent||'0'); if(!isNaN(s) && s>0){ const newS = s-1; stockEl.textContent = newS; try{ if(newS <= 3){ const card = document.querySelector(`.product-card[data-live-id='${liveId}'][data-product-id='${liveProductId}']`) || document.querySelector(`.product-card[data-live-id='${liveId}'][data-live-product-id='${liveProductId}']`); const pname = card ? (card.dataset.name || card.querySelector('.p-name')?.textContent || '') : ''; const warn = `${pname ? pname : 'Produit'} bientôt épuisé (${newS} restant${newS>1?'s':''})`; showLiveBubble(liveId, { type: 'system', text: warn }); appendPersistentMessage(liveId, { type: 'system', text: warn, ts: Date.now() }); try{ fetch('../ajax_live_activity.php', { method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify({ live_id: liveId, cust_id: CURRENT_CUST_ID, action: 'low_stock', product_id: liveProductId, text: warn, stock: newS }) }).catch(()=>{}); }catch(e){} } }catch(e){} } }
            // update global cart count if present
            const cartCountEl = document.getElementById('cart-count');
            if(cartCountEl && resp.cart_count !== undefined) cartCountEl.textContent = resp.cart_count;
            sendAnalytics('add_to_cart',{ live_id: liveId, live_product_id: liveProductId, result: 'success' });
            showToast('success', resp.message || 'Produit ajouté au panier');
                try{
                    const card = document.querySelector(`.product-card[data-live-id='${liveId}'][data-product-id='${liveProductId}']`) || document.querySelector(`.product-card[data-live-id='${liveId}'][data-live-product-id='${liveProductId}']`);
                    const pname = card ? (card.dataset.name || card.querySelector('.p-name')?.textContent || '') : '';
                    const actor = (IS_LOGGED_IN && CURRENT_CUST_NAME) ? CURRENT_CUST_NAME : 'Quelqu\'un';
                    const text = `${actor} a ajouté ${pname ? pname : 'un produit'} au panier`;
                    showLiveBubble(liveId, { type: 'system', text: text });
                    appendPersistentMessage(liveId, { type: 'system', text: text });
                    // persist add-to-cart activity server-side
                    try{ fetch('../ajax_live_activity.php', { method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify({ live_id: liveId, cust_id: CURRENT_CUST_ID, action: 'add_to_cart', product_id: liveProductId, text: text }) }).catch(()=>{}); }catch(e){}
                    // add to live cart UI (client-side)
                    try{ 
                        const variant = card ? (card.dataset.variantId || card.dataset.variant_id || '') : '';
                        addToLiveCart({ liveId: liveId, productId: liveProductId, variantId: variant, priceSource: 'live', name: pname, price: card ? card.dataset.price : 0, image: card ? card.dataset.image : '', stock: card ? card.dataset.stock : 0, qty: 1 });
                    }catch(e){}
                }catch(e){}
        } else if(resp && resp.status === 'error'){
            // don't touch stock on error
            sendAnalytics('add_to_cart_error',{ live_id: liveId, live_product_id: liveProductId, response: resp });
            const msg = resp.message || "Erreur lors de l'ajout au panier";
            // map common messages to friendlier ones
            if(msg.includes('Produit non trouvé')) showToast('error', "Produit introuvable — il n'est peut‑être plus disponible dans ce live.");
            else if(msg.includes('Stock insuffisant')) showToast('error', msg);
            else if(msg.toLowerCase().includes('déjà dans') || msg.toLowerCase().includes('deja dans')){
                try{
                    // check in-memory cart first, then persisted cart as fallback
                    const card = document.querySelector(`.product-card[data-live-id='${liveId}'][data-product-id='${liveProductId}']`) || document.querySelector(`.product-card[data-live-id='${liveId}'][data-live-product-id='${liveProductId}']`);
                    const variant = card ? (card.dataset.variantId || card.dataset.variant_id || '') : '';
                    const priceSource = card ? (card.dataset.priceSource || card.dataset.price_source || 'live') : 'live';
                    const mem = (window.__liveCart || []);
                    const persisted = (function(){ try{ const raw = localStorage.getItem('liveCart_v1'); return raw ? JSON.parse(raw) : []; }catch(e){ return []; } })();
                    const memExists = Array.isArray(mem) && mem.some(ci=> (
                        String(ci.liveId) === String(liveId) &&
                        String(ci.productId) === String(liveProductId) &&
                        String(ci.variantId || ci.variant_id || '') === String(variant) &&
                        String(ci.priceSource || ci.price_source || 'site') === String(priceSource)
                    ));
                    const persistedItem = Array.isArray(persisted) ? persisted.find(ci=> (
                        String(ci.liveId) === String(liveId) &&
                        String(ci.productId) === String(liveProductId) &&
                        String(ci.variantId || ci.variant_id || '') === String(variant) &&
                        String(ci.priceSource || ci.price_source || 'site') === String(priceSource)
                    )) : null;
                    console.debug('already-in-cart handling', { liveId, liveProductId, memExists, persistedFound: !!persistedItem });
                    if(memExists){
                        showToast('info','Produit déjà dans le panier live.');
                            } else if(persistedItem){
                        try{
                            const imp = Object.assign({}, persistedItem);
                            if(!imp.stock || Number(imp.stock) <= 0) imp.stock = 999;
                            if(!imp.qty || Number(imp.qty) <= 0) imp.qty = 1;
                            console.debug('importing persisted live-cart item', imp);
                            addToLiveCart(imp);
                                    // ensure UI reflects the change
                                    try{ updateLiveCartBadge(); setTimeout(()=>{ try{ openLiveCart(); }catch(e){} }, 250); }catch(e){}
                                    showToast('info','Panier live synchronisé depuis le stockage local.');
                        }catch(e){ console.error('import persistedItem err', e); }
                    } else {
                        // fallback: ask server-side mini cart fragment to verify session cart, then fallback to adding locally so live purchases remain possible
                        try{
                            fetch('mini_cart.php', { credentials: 'same-origin' }).then(r=>r.text()).then(html=>{
                                try{
                                    const found = html.indexOf(`data-id=\"${liveProductId}\"`) !== -1 || html.indexOf(`product.php?id=${liveProductId}`) !== -1 || html.indexOf(`data-id='${liveProductId}'`) !== -1;
                                            if(found){
                                                // If server mini-cart contains it, try to import minimal info from the card if present
                                                const card = document.querySelector(`.product-card[data-live-id='${liveId}'][data-product-id='${liveProductId}']`) || document.querySelector(`.product-card[data-live-id='${liveId}'][data-live-product-id='${liveProductId}']`);
                                                const pname = card ? (card.dataset.name || card.querySelector('.p-name')?.textContent || '') : '';
                                                const priceRaw = card ? (card.dataset.price || card.querySelector('.p-price span')?.textContent || '') : '';
                                                const price = parseFloat(String(priceRaw).replace(/[^0-9\-,\.]/g,'').replace(',','.')) || 0;
                                                const image = card ? (card.dataset.image || card.querySelector('img')?.src || '') : '';
                                                const stock = card ? (Number(card.dataset.stock || card.querySelector('.p-stock span')?.textContent || 0) || 0) : 999;
                                                try{ addToLiveCart({ liveId: liveId, productId: liveProductId, variantId: '', priceSource: 'site', name: pname, price: price, image: image, stock: stock, qty: 1 }); }catch(e){ console.error('add from mini_cart import err', e); }
                                                console.debug('mini_cart indicates product present in session; added to live cart', { liveId, liveProductId, stock });
                                                try{ updateLiveCartBadge(); setTimeout(()=>{ try{ openLiveCart(); }catch(e){} }, 250); }catch(e){}
                                                showToast('info', 'Ce produit est déjà dans votre panier (synchronisé depuis la session).');
                                            } else {
                                        // Not in server cart either — allow adding locally so users can still buy in-live
                                        try{
                                            const card = document.querySelector(`.product-card[data-live-id='${liveId}'][data-product-id='${liveProductId}']`) || document.querySelector(`.product-card[data-live-id='${liveId}'][data-live-product-id='${liveProductId}']`);
                                            const pname = card ? (card.dataset.name || card.querySelector('.p-name')?.textContent || '') : '';
                                            const priceRaw = card ? (card.dataset.price || card.querySelector('.p-price span')?.textContent || '') : '';
                                            const price = parseFloat(String(priceRaw).replace(/[^0-9\-,\.]/g,'').replace(',','.')) || 0;
                                            const image = card ? (card.dataset.image || card.querySelector('img')?.src || '') : '';
                                            const stock = card ? (Number(card.dataset.stock || card.querySelector('.p-stock span')?.textContent || 0) || 0) : 999;
                                            const item = { liveId: liveId, productId: liveProductId, name: pname, price: price, image: image, stock: stock, qty: 1 };
                                            console.debug('fallback local addToLiveCart', item);
                                            addToLiveCart(item);
                                            try{ updateLiveCartBadge(); setTimeout(()=>{ try{ openLiveCart(); }catch(e){} }, 250); }catch(e){}
                                            showToast('info','Produit ajouté au panier (ajout local).');
                                        }catch(e){ console.error('fallback addToLiveCart err', e); }
                                    }
                                }catch(e){ console.error('parse mini_cart err', e); }
                            }).catch(e=>{ console.error('fetch mini_cart err', e); });
                        }catch(e){ console.error('verify mini_cart err', e); }
                    }
                }catch(e){ console.error('check already-in-cart err', e); }
            }
            else showToast('error', msg);
        } else {
            sendAnalytics('add_to_cart_error',{ live_id: liveId, live_product_id: liveProductId, response: resp });
            showToast('error', 'Réponse inattendue du serveur.');
        }
    }).catch(err=>{
        console.error('addToCartLive error', err);
        sendAnalytics('add_to_cart_error',{ live_id: liveId, live_product_id: liveProductId, error: String(err) });
        showToast('error', 'Impossible de contacter le serveur. Réessayez.');
    });
}

// Toast notifications
function showToast(type, message, timeout=3500){
    try{
        let container = document.getElementById('toast-container');
        if(!container){
            container = document.createElement('div');
            container.id = 'toast-container';
            container.style.position = 'fixed';
            container.style.right = '20px';
            container.style.bottom = '20px';
            container.style.zIndex = 99999;
            document.body.appendChild(container);
        }
        const el = document.createElement('div');
        el.className = 'toast ' + (type||'info');
        el.textContent = message;
        el.style.background = type==='success' ? 'linear-gradient(90deg,#00b09b,#96c93d)' : (type==='error' ? 'linear-gradient(90deg,#e52d27,#b31217)' : 'rgba(0,0,0,0.7)');
        el.style.color = '#fff';
        el.style.padding = '10px 14px';
        el.style.borderRadius = '8px';
        el.style.marginTop = '8px';
        el.style.boxShadow = '0 4px 10px rgba(0,0,0,0.4)';
        el.style.fontSize = '14px';
        el.style.maxWidth = '320px';
        el.style.pointerEvents = 'auto';
        container.appendChild(el);
        setTimeout(()=>{ el.style.transition = 'opacity 300ms'; el.style.opacity = '0'; setTimeout(()=>el.remove(),300); }, timeout);
    }catch(e){ console.error('Toast error',e); }
}

// 🔥 FONCTION GLOBALE: Supprimer le toast "Fournisseur connecté"
window.removeConnectionToast = function() {
    console.log('🧹 Suppression AGRESSIVE du toast "Fournisseur connecté"...');
    
    // Méthode ULTRA AGRESSIVE: Supprimer le conteneur ENTIER
    const toastContainer = document.getElementById('toast-container');
    if(toastContainer) {
        console.log('💥 SUPPRESSION TOTALE du toast-container');
        toastContainer.remove();
    }
    
    // Double sécurité: Parcourir TOUS les éléments avec classe toast
    document.querySelectorAll('.toast, [class*="toast"], [id*="toast"]').forEach(el => {
        console.log('💥 Toast supprimé:', el.className || el.id);
        el.remove();
    });
    
    // Triple sécurité: Cibler par contenu textuel
    document.querySelectorAll('div').forEach(el => {
        if(el.textContent && (el.textContent.includes('Fournisseur connecté') || el.textContent.includes('Vidéo en cours'))) {
            console.log('💥 Element avec texte "Fournisseur connecté" supprimé');
            el.remove();
        }
    });
};

// Show a message in the chat panel
function showLiveBubble(liveId, payload){
    try{
        // Forward directly to chat panel
        const messagesWrap = document.getElementById(`messages-${liveId}`);
        if(!messagesWrap) return;
        
        // Initialize tracking to avoid duplicates
        if(!messagesWrap.dataset.seenMessages){
            messagesWrap.dataset.seenMessages = JSON.stringify([]);
        }
        
        const ts = payload.ts || Date.now();
        const msgKey = `${payload.user||''}|${payload.text||''}|${Math.floor(ts/1000)}`;
        
        let seenMsgs = [];
        try{ seenMsgs = JSON.parse(messagesWrap.dataset.seenMessages); }catch(e){}
        
        if(seenMsgs.includes(msgKey)){
            console.log('⛔ Duplicate blocked:', msgKey);
            return;
        }
        seenMsgs.push(msgKey);
        messagesWrap.dataset.seenMessages = JSON.stringify(seenMsgs);
        
        const chatDiv = document.createElement('div');
        chatDiv.className = 'message show';
        chatDiv.style.padding = '6px 0';
        const timeStr = formatTime(ts);
        
        if(payload.type === 'system'){
            chatDiv.innerHTML = `<strong style="color:#ffd700">Système</strong> <em style="opacity:0.95">${escapeHtml(payload.text||'')}</em> <span style="float:right;opacity:0.6">⏱ ${escapeHtml(timeStr)}</span>`;
        } else {
            const user = payload.user || 'Utilisateur';
            chatDiv.innerHTML = `<strong style="color:#ffd700">${escapeHtml(user)}</strong> <span style="opacity:0.95">${escapeHtml(payload.text||'')}</span> <span style="float:right;opacity:0.6">⏱ ${escapeHtml(timeStr)}</span>`;
        }
        
        messagesWrap.appendChild(chatDiv);
        // Auto-scroll only if user is near bottom (not reading old messages)
        setTimeout(() => {
            const isNearBottom = messagesWrap.scrollHeight - messagesWrap.scrollTop - messagesWrap.clientHeight < 100;
            if(isNearBottom){
                messagesWrap.scrollTop = messagesWrap.scrollHeight;
            }
        }, 50);
    }catch(e){ console.error('showLiveBubble err', e); }
}

// Removed appendPersistentMessage - using chat panel only

function buyNow(liveProductId, liveId){
    try{ sendAnalytics('buy_now_click',{ live_id: liveId, live_product_id: liveProductId });
        try{ const card = document.querySelector(`.product-card[data-live-id='${liveId}'][data-product-id='${liveProductId}']`) || document.querySelector(`.product-card[data-live-id='${liveId}'][data-live-product-id='${liveProductId}']`); const pname = card ? (card.dataset.name || card.querySelector('.p-name')?.textContent || '') : ''; const who = (IS_LOGGED_IN && CURRENT_CUST_NAME) ? CURRENT_CUST_NAME : 'Quelqu\'un'; const text = `${who} a acheté ${pname ? pname : 'un produit'}`; showLiveBubble(liveId, { type: 'system', text: text }); appendPersistentMessage(liveId, { type: 'system', text: text, ts: Date.now() }); try{ fetch('../ajax_live_activity.php', { method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify({ live_id: liveId, cust_id: CURRENT_CUST_ID, action: 'buy', product_id: liveProductId, text: text }) }).catch(()=>{}); }catch(e){} }catch(e){}
    }catch(e){}
    // rediriger vers checkout avec param (implémentation simple)
    window.location.href = '../checkout.php?buy_now=' + encodeURIComponent(liveProductId) + '&live_id=' + encodeURIComponent(liveId);
}

// Request to intervene: UI handler + server event post
function requestToIntervene(liveId, btn){
    try{
        if(!IS_LOGGED_IN){ showToast('info','Veuillez vous connecter pour demander à intervenir'); return; }
        
        // IMPORTANT: Supprimer le flag de refus précédent car c'est une NOUVELLE demande
        try{
            localStorage.removeItem(`intervene_waiting_cleared_${liveId}`);
            console.log('🔓 Cleared refusal flag for new intervention request');
        }catch(e){}
        
        // Respect cooldown if present
        try{
            const cd = getInterveneCooldown(liveId);
            if(cd && Number(cd) > getSyncedNow()){
                // CORRECTION: Utiliser Math.floor au lieu de Math.ceil
                const msRemaining = Number(cd) - getSyncedNow();
                const rem = Math.max(0, Math.floor(msRemaining / 1000));
                const mm = Math.floor(rem/60); const ss = rem % 60;
                try{ if(typeof showToast === 'function') showToast('info', `⏳ Vous pourrez redemander dans ${pad2(mm)}:${pad2(ss)}`); else alert(`⏳ Vous pourrez redemander dans ${pad2(mm)}:${pad2(ss)}`); }catch(e){}
                return;
            }
        }catch(e){ /* ignore */ }
        // Prevent duplicate requests: if localStorage already marks pending, show pending UI and stop
        try{
            // if button already visually pending, just return
            if(btn && btn.classList && btn.classList.contains('intervene-pending')){
                try{ if(typeof showToast === 'function') showToast('info','Votre demande est déjà en attente'); }catch(e){}
                return;
            }
            const pendingRaw = localStorage.getItem(_interveneKey(liveId));
            if(pendingRaw){
                try{
                    const pj = JSON.parse(pendingRaw);
                    if(pj && pj.status === 'pending'){
                        // ensure UI reflects pending state
                        try{ if(btn){ const liveDiv = btn.closest('.live-video'); showIntervenePendingUI(liveDiv); } }catch(e){}
                        try{ if(typeof showToast === 'function') showToast('info','Votre demande est déjà en attente'); }catch(e){}
                        return;
                    }
                }catch(e){}
            }
        }catch(e){}
        btn.disabled = true;
        const prev = btn.textContent;
        // immediately show pending state so user cannot re-request
        try{ const liveDiv = btn ? btn.closest('.live-video') : null; showIntervenePendingUI(liveDiv); }catch(e){}
        const who = (IS_LOGGED_IN && typeof CURRENT_CUST_NAME !== 'undefined' && CURRENT_CUST_NAME) ? CURRENT_CUST_NAME : 'Un utilisateur';
        const text = `${who} demande à intervenir`;
        // local feedback
        try{ appendPersistentMessage(liveId, { type: 'system', text: text, ts: Date.now() }); }catch(e){}
        try{ showLiveBubble(liveId, { type: 'system', text: text }); }catch(e){}
        // persist pending state so it survives reloads (do before network call)
        try{ setIntervenePending(liveId); }catch(e){}
        
        // 🚀 NOUVEAU SYSTÈME: Demande ET démarre automatiquement la vidéo
        try{
            // Vérifier que CURRENT_CUST_ID est défini
            const userId = (typeof CURRENT_CUST_ID !== 'undefined') ? CURRENT_CUST_ID : null;
            if(!userId){
                console.error('❌ CURRENT_CUST_ID non défini');
                showToast('error','Erreur: Utilisateur non identifié');
                try{ clearIntervenePending(liveId); }catch(e){}
                btn.textContent = prev;
                btn.disabled = false;
                return;
            }
            
            if(typeof clientRequestAndStartIntervention === 'function'){
                console.log('✅ Utilisation du système vidéo professionnel');
                // Utiliser le nouveau système professionnel
                clientRequestAndStartIntervention(liveId, userId).then((success)=>{
                    if(success){
                        showToast('success','📹 Vidéo démarrée! En attente du fournisseur...');
                    }else{
                        try{ clearIntervenePending(liveId); }catch(e){}
                        btn.textContent = prev;
                        btn.disabled = false;
                    }
                }).catch((err)=>{
                    console.error('❌ Erreur clientRequestAndStartIntervention:', err);
                    try{ clearIntervenePending(liveId); }catch(e){}
                    btn.textContent = prev;
                    showToast('error','Erreur: ' + (err.message || 'Inconnue'));
                    btn.disabled = false;
                });
            }else{
                console.warn('⚠️ clientRequestAndStartIntervention non disponible - utilisation fallback');
                // Fallback: ancien système
                fetch('../ajax_live_activity.php', { method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify({ live_id: liveId, cust_id: userId, action: 'request_intervene', text: text }) })
                    .then((res)=>{
                        showToast('success','Votre demande est en attente');
                    }).catch(()=>{
                        try{ clearIntervenePending(liveId); }catch(e){}
                        btn.textContent = prev; showToast('error','Erreur d\'envoi'); btn.disabled = false;
                    });
            }
        }catch(e){ 
            console.error('❌ Erreur requestToIntervene:', e);
            try{ clearIntervenePending(liveId); }catch(_){} 
            btn.disabled = false; 
            btn.textContent = prev;
            showToast('error','Erreur: ' + e.message);
        }
    }catch(e){ console.error('requestToIntervene err', e); try{ btn.disabled = false }catch(_){} }
}

function handleVisibility(videos){
    // deprecated - handled by IntersectionObserver below
}

// Persist/restore intervene request state so it survives page reloads
function _interveneKey(liveId){ return `intervene_pending_${liveId}_${CURRENT_CUST_ID}`; }
function setIntervenePending(liveId){
    try{
        if(!CURRENT_CUST_ID) return; // only for logged users
        const key = _interveneKey(liveId);
        localStorage.setItem(key, JSON.stringify({ status: 'pending', ts: Date.now() }));
        // also update any existing button in the DOM
        const viewerEl = document.getElementById(`viewer-${liveId}`);
        if(viewerEl){ const liveDiv = viewerEl.closest('.live-video'); if(liveDiv){ showIntervenePendingUI(liveDiv); } }
    }catch(e){ console.error('setIntervenePending err', e); }
}
function showIntervenePendingUI(liveDiv){
    try{
        if(!liveDiv) return;
        const btn = liveDiv.querySelector('.btn-intervene');
        if(btn){
            // save original text if not saved
            if(!btn.dataset._origText) btn.dataset._origText = btn.textContent || 'Demander à intervenir';
            btn.classList.add('intervene-pending');
            btn.disabled = true;
            // hide the interactive button
            btn.style.display = 'none';
            // add a static message element if missing
            let msg = liveDiv.querySelector('.intervene-static-message');
            if(!msg){
                msg = document.createElement('span');
                msg.className = 'intervene-static-message';
                msg.setAttribute('role','status');
                msg.setAttribute('aria-live','polite');
                msg.textContent = 'Votre demande est en attente';
                btn.insertAdjacentElement('afterend', msg);
            } else {
                msg.textContent = 'Votre demande est en attente';
                msg.style.display = 'inline-block';
            }
        }
    }catch(e){ console.error('showIntervenePendingUI err', e); }
}

function hideIntervenePendingUI(liveDiv){
    try{
        if(!liveDiv) return;
        const btn = liveDiv.querySelector('.btn-intervene');
        const msg = liveDiv.querySelector('.intervene-static-message');
        if(msg){ msg.parentNode.removeChild(msg); }
        if(btn){
            btn.classList.remove('intervene-pending');
            btn.disabled = false;
            btn.style.display = ''; // restore
            if(btn.dataset && btn.dataset._origText){ btn.textContent = btn.dataset._origText; delete btn.dataset._origText; }
            else { btn.textContent = 'Demander à intervenir'; }
        }
    }catch(e){ console.error('hideIntervenePendingUI err', e); }
}

function clearIntervenePending(liveId){
    try{
        const key = _interveneKey(liveId);
        localStorage.removeItem(key);
        const viewerEl = document.getElementById(`viewer-${liveId}`);
        if(viewerEl){ const liveDiv = viewerEl.closest('.live-video'); if(liveDiv){ hideIntervenePendingUI(liveDiv); } }
    }catch(e){ console.error('clearIntervenePending err', e); }
}
function restoreInterveneState(liveId){
    try{
        if(!CURRENT_CUST_ID) return;
        
        // CRITIQUE : Ne restaurer AUCUN état si un refus a été enregistré
        const clearedFlag = localStorage.getItem(`intervene_waiting_cleared_${liveId}`);
        if(clearedFlag){
            console.log('⚠️ restoreInterveneState blocked: refusal flag exists');
            // Nettoyer les localStorage obsolètes
            localStorage.removeItem(_interveneWaitingKey(liveId));
            localStorage.removeItem(_interveneKey(liveId));
            return;
        }
        
        // If a waiting state exists, restore that instead of the simple pending message
        try{
            const waitingRaw = localStorage.getItem(_interveneWaitingKey(liveId));
            if(waitingRaw){ const w = JSON.parse(waitingRaw); if(Number(w.expires||0) > 0){ restoreInterveneWaiting(liveId); return; } }
        }catch(e){}
        const key = _interveneKey(liveId);
        const raw = localStorage.getItem(key);
        if(!raw) return;
        const data = JSON.parse(raw);
        if(!data || data.status !== 'pending') return;
        const viewerEl = document.getElementById(`viewer-${liveId}`);
        if(!viewerEl) return;
        const liveDiv = viewerEl.closest('.live-video');
        if(!liveDiv) return;
        const btn = liveDiv.querySelector('.btn-intervene');
        if(!btn) return;
        showIntervenePendingUI(liveDiv);
    }catch(e){ console.error('restoreInterveneState err', e); }
}
// Waiting flow: show a richer waiting message + timer to the requesting client
function _interveneWaitingKey(liveId){ return `intervene_waiting_${liveId}_${CURRENT_CUST_ID}`; }
function _interveneExtensionsKey(liveId){ return `intervene_extensions_${liveId}_${CURRENT_CUST_ID}`; }
function getInterveneExtensions(liveId){ try{ const val = localStorage.getItem(_interveneExtensionsKey(liveId)); return val ? parseInt(val, 10) : 0; }catch(e){ return 0; } }
function setInterveneExtensions(liveId, count){ try{ localStorage.setItem(_interveneExtensionsKey(liveId), String(count)); }catch(e){} }
function clearInterveneExtensions(liveId){ try{ localStorage.removeItem(_interveneExtensionsKey(liveId)); }catch(e){} }
function setInterveneWaiting(liveId, seconds, message, expiresAtParam){
    try{
        if(!CURRENT_CUST_ID) return;
        
        // PROTECTION 1 : Vérifier si l'état d'attente a été refusé
        const clearedFlag = localStorage.getItem(`intervene_waiting_cleared_${liveId}`);
        if(clearedFlag){
            console.log('⚠️ setInterveneWaiting blocked: refusal flag exists at', new Date(Number(clearedFlag)));
            // Supprimer aussi tous les messages existants au cas où
            const allMsgs = document.querySelectorAll('.intervene-static-message');
            allMsgs.forEach(m => m.remove());
            return; // Ne JAMAIS créer l'UI d'attente si un refus est enregistré
        }
        
        // PROTECTION 2 : Vérifier si un cooldown est actif
        const cooldownExpires = getInterveneCooldown(liveId);
        if(cooldownExpires && Number(cooldownExpires) > getSyncedNow()){
            console.log('⚠️ setInterveneWaiting blocked: cooldown is active until', new Date(cooldownExpires));
            return; // Ne pas créer l'UI d'attente pendant un cooldown
        }
        
        // Maintenir l'état pending pour rester visible dans la liste du fournisseur
        try{ setIntervenePending(liveId); }catch(e){}
        // Utiliser expiresAtParam si fourni, sinon calculer à partir de maintenant (temps serveur synchronisé)
        const expires = expiresAtParam || (getSyncedNow() + Math.max(0, Number(seconds||300))*1000);
        
        // DEBUG: Vérifier que expires est valide avant de stocker
        if(!expires || !isFinite(expires) || expires <= 0){
            console.error('❌ setInterveneWaiting: expires invalide!', {expires, expiresAtParam, seconds});
            return;
        }
        
        console.log('💾 setInterveneWaiting: Stockage dans localStorage:', {
            liveId,
            expires,
            date: new Date(expires).toISOString(),
            nowMs: getSyncedNow(),
            nowDate: new Date(getSyncedNow()).toISOString(),
            msRemaining: expires - getSyncedNow(),
            secondsRemaining: Math.floor((expires - getSyncedNow()) / 1000)
        });
        
        localStorage.setItem(_interveneWaitingKey(liveId), JSON.stringify({ expires: expires, message: message }));
        // update UI for this live
        const viewerEl = document.getElementById(`viewer-${liveId}`);
        if(!viewerEl) return;
        const liveDiv = viewerEl.closest('.live-video'); if(!liveDiv) return;
        
        // DOUBLE VÉRIFICATION : Avant de créer le message, vérifier une dernière fois
        if(localStorage.getItem(`intervene_waiting_cleared_${liveId}`)){
            console.log('⚠️ setInterveneWaiting aborted: refusal flag appeared during execution');
            return;
        }
        
        // hide the regular intervene button so the simple "Votre demande est en attente"
        // UI does not reappear while we are in the richer waiting state
        try{ const btn = liveDiv.querySelector('.btn-intervene'); if(btn){ btn.style.display = 'none'; btn.classList.add('intervene-pending'); } }catch(e){}
        
        // VÉRIFICATION AVANT CRÉATION : S'assurer qu'aucun message d'attente n'existe déjà
        const existingMsg = liveDiv.querySelector('.intervene-static-message');
        if(existingMsg){
            console.log('🗑️ Removing existing waiting message before creating new one');
            existingMsg.remove();
        }
        
        // ensure static message element exists and populate rich content
        let msg = liveDiv.querySelector('.intervene-static-message');
        if(!msg){
            msg = document.createElement('div');
            msg.className = 'intervene-static-message';
            msg.setAttribute('role','status');
            msg.setAttribute('aria-live','polite');
            msg.style.whiteSpace = 'normal';
            liveDiv.querySelector('.btn-intervene')?.insertAdjacentElement('afterend', msg);
        }
        
        // TRIPLE VÉRIFICATION : Après création du div, vérifier si un refus est survenu
        if(localStorage.getItem(`intervene_waiting_cleared_${liveId}`)){
            console.log('⚠️ setInterveneWaiting aborting: refusal detected after msg creation');
            msg.remove();
            return;
        }
        
        // CALCUL INITIAL du temps pour éviter d'afficher 00:00 au début
        let initialTimeDisplay = '00:00';
        try{
            const raw = localStorage.getItem(_interveneWaitingKey(liveId));
            if(raw){
                const obj = JSON.parse(raw);
                const expiresValue = Number(obj.expires||0);
                if(expiresValue > 0){
                    const nowMs = getSyncedNow();
                    const msRemaining = expiresValue - nowMs;
                    if(msRemaining > 0){
                        const rem = Math.ceil(msRemaining / 1000);
                        const mm = Math.floor(rem/60); 
                        const ss = rem%60;
                        initialTimeDisplay = (mm<10? '0'+mm: mm) + ':' + (ss<10? '0'+ss: ss);
                        console.log('🎯 Temps initial calculé:', initialTimeDisplay, '(rem:', rem, 'sec)');
                    }
                }
            }
        }catch(e){
            console.warn('⚠️ Erreur calcul temps initial:', e);
        }
        
        // build rich HTML (minimal markup)
        const waitTitle = '⏳ Votre demande est en cours';
        const waitBody = `Vous avez demandé à intervenir.\nLe fournisseur a été notifié et il vous a demandé de patienter quelques minutes.\n\nIl reprendra l\'échange dès qu\'il sera disponible.\nMerci pour votre patience.`;
        const rec = '✅ Temps d\'attente recommandé : 5 minutes maximum';
        msg.innerHTML = `<strong style="display:block;margin-bottom:6px">${escapeHtml(waitTitle)}</strong><div style="opacity:0.95;margin-bottom:8px;white-space:pre-line">${escapeHtml(waitBody)}</div><div style="font-size:13px;margin-bottom:8px">⏱️ Durée d\'attente — <span class="intervene-wait-timer" style="font-weight:800;color:#ffd700">${initialTimeDisplay}</span></div><div style="opacity:0.9;margin-bottom:8px">${escapeHtml(rec)}</div><div><button class="intervene-cancel-btn" style="background:#ef4444;color:#fff;border:0;padding:6px 8px;border-radius:6px;cursor:pointer">Annuler la demande</button></div>`;
        // attach cancel handler
        const cancelBtn = msg.querySelector('.intervene-cancel-btn');
        if(cancelBtn){ cancelBtn.addEventListener('click', ()=>{ try{ clearInterveneWaiting(liveId);
                        try{ hideIntervenePendingUI(liveDiv); }catch(e){}
                        // resolve live id robustly (closure value, dataset on liveDiv, or global fallback)
                        try{
                            const resolvedLiveId = (liveId && Number(liveId) > 0) ? Number(liveId) : (liveDiv && liveDiv.dataset && liveDiv.dataset.liveId ? Number(liveDiv.dataset.liveId) : (typeof LIVE_ID !== 'undefined' ? Number(LIVE_ID) : 0));
                            const sysMsg = '❗ La demande a été annulée par le client.\nLe client a annulé après le délai d\'attente, faute de réponse de votre part.';
                            fetch('../ajax_live_activity.php', { method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify({ live_id: resolvedLiveId, cust_id: CURRENT_CUST_ID, action: 'client_cancel_after_wait', text: sysMsg, payload: JSON.stringify({ request_id: null, target_cust_id: CURRENT_CUST_ID, live_id: resolvedLiveId }) }) }).catch(()=>{});
                            showLiveBubble(resolvedLiveId, { type: 'system', text: sysMsg }); appendPersistentMessage(resolvedLiveId, { type: 'system', text: sysMsg, ts: Date.now() });
                        }catch(e){}
                    }catch(e){} }); }
        // start per-second timer
        if(liveDiv._interveneWaitingInterval) clearInterval(liveDiv._interveneWaitingInterval);
        liveDiv._interveneWaitingInterval = setInterval(()=>{
            try{
                // PROTECTION CRITIQUE : Vérifier si un refus a été reçu
                const clearedFlag = localStorage.getItem(`intervene_waiting_cleared_${liveId}`);
                if(clearedFlag){
                    console.log('⚠️ Timer detected refusal flag - stopping and removing message');
                    clearInterval(liveDiv._interveneWaitingInterval);
                    liveDiv._interveneWaitingInterval = null;
                    if(msg && msg.parentNode) msg.remove();
                    return;
                }
                
                // Vérifier aussi si un cooldown est actif
                const cooldownExpires = getInterveneCooldown(liveId);
                if(cooldownExpires && Number(cooldownExpires) > getSyncedNow()){
                    console.log('⚠️ Timer detected active cooldown - stopping and removing message');
                    clearInterval(liveDiv._interveneWaitingInterval);
                    liveDiv._interveneWaitingInterval = null;
                    if(msg && msg.parentNode) msg.remove();
                    return;
                }
                
                // DEBUG ULTRA: Logger la clé localStorage utilisée
                const storageKey = _interveneWaitingKey(liveId);
                console.log('🔑 Timer reading from localStorage key:', storageKey);
                
                const raw = localStorage.getItem(storageKey);
                
                // DEBUG ULTRA: Logger le contenu brut du localStorage
                console.log('📦 Raw localStorage content:', raw);
                
                if(!raw){ 
                    console.warn('⚠️ Timer: No localStorage data found!');
                    /* keep UI if missing localStorage; do not auto-remove here */ 
                    return; 
                }
                
                const obj = JSON.parse(raw);
                
                // DEBUG ULTRA: Logger l'objet parsé
                console.log('📋 Parsed object:', obj);
                
                // CRITIQUE: Vérifier que obj.expires est valide et dans le futur
                const expiresValue = Number(obj.expires||0);
                
                console.log('🔢 expiresValue after Number():', expiresValue);
                
                if(expiresValue === 0 || !isFinite(expiresValue)){
                    console.error('❌ Timer: expires invalide dans localStorage:', obj.expires);
                    return;
                }
                
                // DEBUG INTENSIF: Logger toutes les 5 secondes pour voir l'évolution
                const nowMs = getSyncedNow();
                
                console.log('⏰ getSyncedNow() returned:', nowMs);
                console.log('🕐 Date.now():', Date.now());
                console.log('📊 _serverTimeOffset:', window._serverTimeOffset);
                
                const msRemaining = expiresValue - nowMs;
                const secondsRemaining = Math.ceil(msRemaining / 1000);  // CORRIGÉ: Utiliser Math.ceil partout
                
                console.log('⌛ CALCUL COMPLET:', {
                    expiresValue,
                    expiresDate: new Date(expiresValue).toISOString(),
                    nowMs,
                    nowDate: new Date(nowMs).toISOString(),
                    msRemaining,
                    secondsRemaining,
                    'Math.ceil(msRemaining/1000)': Math.ceil(msRemaining / 1000),
                    'msRemaining <= 0': msRemaining <= 0
                });
                
                // CORRECTION CRITIQUE: Utiliser Math.ceil pour arrondir vers le HAUT
                // Tant qu'il reste des millisecondes (même 1ms), on affiche au moins 1 seconde
                // Cela évite complètement d'afficher 00:00 tant qu'il y a du temps restant
                let rem;
                if(msRemaining <= 0){
                    console.log('⏹️ TIMER EXPIRÉ: msRemaining =', msRemaining, '≤ 0');
                    // Vraiment expiré (y compris la marge négative jusqu'à -500ms)
                    rem = 0;
                } else {
                    // Math.ceil : arrondir vers le HAUT
                    // Si msRemaining = 1ms → rem = 1 seconde
                    // Si msRemaining = 999ms → rem = 1 seconde  
                    // Si msRemaining = 1001ms → rem = 2 secondes
                    rem = Math.ceil(msRemaining / 1000);
                    console.log('✅ TIMER ACTIF: rem =', rem, 'secondes calculées depuis msRemaining =', msRemaining);
                }
                
                const mm = Math.floor(rem/60); const ss = rem%60;
                const timeDisplay = (mm<10? '0'+mm: mm) + ':' + (ss<10? '0'+ss: ss);
                
                console.log('🖥️ AFFICHAGE:', timeDisplay, '(mm:', mm, 'ss:', ss, 'rem:', rem, ')');
                
                // DEBUG: Logger quand on affiche 00:00
                if(timeDisplay === '00:00' && msRemaining > 0){
                    console.error('🚨 BUG DÉTECTÉ: Affichage de 00:00 alors que msRemaining =', msRemaining, {
                        rem,
                        mm,
                        ss,
                        expiresValue,
                        nowMs,
                        ceilResult: Math.ceil(msRemaining / 1000)
                    });
                }
                
                const tspan = msg.querySelector('.intervene-wait-timer'); 
                if(tspan) tspan.textContent = timeDisplay;
                // Arrêter seulement si vraiment expiré (avec une marge de 500ms)
                if(msRemaining < -500){
                        // Vérifier le nombre de prolongations déjà effectuées
                        const extensionCount = getInterveneExtensions(liveId);
                        console.log('⏱️ Timer expiré - Prolongations effectuées:', extensionCount);
                        
                        // Limite atteinte : 2 prolongations maximum
                        if(extensionCount >= 2){
                            // Message FINAL après 15 minutes (2 prolongations)
                            msg.innerHTML = `<strong style="display:block;margin-bottom:6px;color:#ef4444">❗ Aucune réponse du fournisseur</strong><div style="margin-bottom:8px">Le délai maximum d\'attente est atteint.<br>Vous pouvez annuler la demande ou relancer avec un autre fournisseur.</div><div style="margin-top:10px;display:flex;gap:10px;flex-wrap:wrap"><button class="intervene-restart-btn" style="background:#10b981;color:#fff;border:0;padding:8px 12px;border-radius:6px;cursor:pointer;font-weight:700">🔄 Relancer une nouvelle demande</button><button class="intervene-cancel-btn" style="background:#ef4444;color:#fff;border:0;padding:8px 12px;border-radius:6px;cursor:pointer;font-weight:700">❌ Annuler la demande</button></div>`;
                        } else {
                            // Afficher le bouton "Continuer à attendre" (prolongations 0 ou 1)
                            msg.innerHTML = `<strong style="display:block;margin-bottom:6px">⚠️ Le fournisseur n\'a pas repris l\'échange</strong><div style="margin-bottom:8px">Vous pouvez :<div style="margin-top:10px;display:flex;gap:10px;flex-wrap:wrap"><button class="intervene-continue-btn" style="background:#10b981;color:#fff;border:0;padding:8px 12px;border-radius:6px;cursor:pointer;font-weight:700">Continuer à attendre</button><button class="intervene-cancel-btn" style="background:#ef4444;color:#fff;border:0;padding:8px 12px;border-radius:6px;cursor:pointer;font-weight:700">Annuler la demande</button></div></div>`;
                        }
                        // Handler: Continuer à attendre (ajoute 5 minutes)
                        const continueBtn = msg.querySelector('.intervene-continue-btn');
                        if(continueBtn) continueBtn.addEventListener('click', ()=>{ try{
                            // Incrémenter le compteur de prolongations
                            const currentExtensions = getInterveneExtensions(liveId);
                        const newExtensions = currentExtensions + 1;
                        setInterveneExtensions(liveId, newExtensions);
                        console.log('🔁 Prolongation n°', newExtensions);
                        
                        // Maintenir l'état pending pour rester visible dans la liste du fournisseur
                        try{ setIntervenePending(liveId); }catch(e){}
                        // Résoudre live_id et enregistrer l'événement
                        try{
                            const resolvedLiveId = (liveId && Number(liveId) > 0) ? Number(liveId) : (liveDiv && liveDiv.dataset && liveDiv.dataset.liveId ? Number(liveDiv.dataset.liveId) : (typeof LIVE_ID !== 'undefined' ? Number(LIVE_ID) : 0));
                            const clientMsg = '⏳ L\'attente a été prolongée de 5 minutes.\nLe fournisseur sera notifié dès qu\'il sera disponible.';
                            const vendorMsg = `⏳ Le client accepte de patienter (Prolongation ${newExtensions}/2).\nLe client a choisi de continuer à attendre votre disponibilité.`;
                            
                            // NE PAS calculer expires_at côté client - le serveur le fera pour synchronisation parfaite
                            // Envoyer au serveur SANS expires_at - le serveur le générera
                            const fetchPromise = fetch('../ajax_live_activity.php', { 
                                method:'POST', 
                                headers:{'Content-Type':'application/json'}, 
                                body: JSON.stringify({ 
                                    live_id: resolvedLiveId, 
                                    cust_id: CURRENT_CUST_ID, 
                                    action: 'client_continue_waiting', 
                                    text: vendorMsg, 
                                    payload: JSON.stringify({ 
                                        request_id: null, 
                                        target_cust_id: CURRENT_CUST_ID, 
                                        live_id: resolvedLiveId, 
                                        waiting_seconds: 300,
                                        extension_count: newExtensions 
                                    }) 
                                }) 
                            });
                            
                            // Attendre la réponse du serveur pour obtenir expires_at du payload
                            fetchPromise.then(async (res) => {
                                try {
                                    const data = await res.json();
                                    if(data && data.success && data.event) {
                                        // CRITIQUE: Utiliser expires_at du payload (déjà en millisecondes serveur)
                                        let expiresAt;
                                        if(data.event.payload) {
                                            try {
                                                const eventPayload = typeof data.event.payload === 'string' ? JSON.parse(data.event.payload) : data.event.payload;
                                                if(eventPayload.expires_at && Number(eventPayload.expires_at) > 0) {
                                                    expiresAt = Number(eventPayload.expires_at);
                                                    console.log('✅ Client (prolongation): Utilisation expires_at du serveur:', expiresAt);
                                                } else if(eventPayload.created_at_ms && Number(eventPayload.created_at_ms) > 0) {
                                                    expiresAt = Number(eventPayload.created_at_ms) + 300000;
                                                    console.log('✅ Client (prolongation): Calcul depuis created_at_ms');
                                                }
                                            } catch(e) {
                                                console.warn('Erreur parsing payload prolongation:', e);
                                            }
                                        }
                                        
                                        // Fallback si pas d'expires_at
                                        if(!expiresAt) {
                                            expiresAt = getSyncedNow() + 300000;
                                            console.warn('⚠️ Client (prolongation): Fallback getSyncedNow()');
                                        }
                                        
                                        // Utiliser le timestamp du serveur pour créer le countdown
                                        setInterveneWaiting(liveId, 300, message || null, expiresAt);
                                    } else {
                                        // Fallback si le serveur ne retourne pas l'événement
                                        console.warn('⚠️ Serveur n\'a pas retourné l\'événement, utilisation de getSyncedNow()');
                                        setInterveneWaiting(liveId, 300, message || null, getSyncedNow() + 300000);
                                    }
                                } catch(e) {
                                    console.error('Erreur parsing réponse serveur:', e);
                                    setInterveneWaiting(liveId, 300, message || null, getSyncedNow() + 300000);
                                }
                            }).catch((e) => {
                                console.error('Erreur fetch prolongation:', e);
                                setInterveneWaiting(liveId, 300, message || null, getSyncedNow() + 300000);
                            });
                            
                            // Réinsérer request_intervene pour rester dans la liste de notifications du fournisseur
                            const who = (typeof CURRENT_CUST_NAME !== 'undefined' && CURRENT_CUST_NAME) ? CURRENT_CUST_NAME : 'Un utilisateur';
                            const reqText = `${who} demande à intervenir`;
                            fetch('../ajax_live_activity.php', { method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify({ live_id: resolvedLiveId, cust_id: CURRENT_CUST_ID, action: 'request_intervene', text: reqText }) }).catch(()=>{});
                            // Afficher le message client localement
                            showLiveBubble(resolvedLiveId, { type: 'system', text: clientMsg }); appendPersistentMessage(resolvedLiveId, { type: 'system', text: clientMsg, ts: Date.now() });
                        }catch(e){}
                    }catch(e){} });
                    // Handler: Relancer une nouvelle demande (après 2 prolongations)
                    const restartBtn = msg.querySelector('.intervene-restart-btn');
                    if(restartBtn) restartBtn.addEventListener('click', ()=>{ try{
                        console.log('🔄 Relance d\'une nouvelle demande');
                        
                        // 1. Réinitialiser complètement l'état
                        const resolvedLiveId = (liveId && Number(liveId) > 0) ? Number(liveId) : (liveDiv && liveDiv.dataset && liveDiv.dataset.liveId ? Number(liveDiv.dataset.liveId) : (typeof LIVE_ID !== 'undefined' ? Number(LIVE_ID) : 0));
                        
                        // Réinitialiser le compteur de prolongations
                        clearInterveneExtensions(liveId);
                        
                        // Retirer TOUS les flags pour repartir à zéro
                        localStorage.removeItem(`intervene_waiting_cleared_${liveId}`);
                        localStorage.removeItem(_interveneWaitingKey(liveId));
                        
                        // Arrêter l'intervalle s'il existe
                        if(liveDiv._interveneWaitingInterval){
                            clearInterval(liveDiv._interveneWaitingInterval);
                            liveDiv._interveneWaitingInterval = null;
                        }
                        
                        console.log('✅ État réinitialisé - Compteurs et flags supprimés');
            
            // 2. Supprimer TOUS les messages d'expiration et countdown
            // Supprimer le message d'expiration principal
            if(msg && msg.parentNode){
                msg.remove();
            }
            
            // Supprimer aussi le countdown "⚠️ TEMPS ÉCOULÉ" s'il existe
            const expiredCountdown = liveDiv.querySelector('.intervene-waiting-countdown');
            if(expiredCountdown && expiredCountdown.parentNode){
                expiredCountdown.remove();
                console.log('✅ Countdown TEMPS ÉCOULÉ supprimé');
            }
            
            // 3. Afficher un message de relance au client
            const restartMsg = document.createElement('div');
            restartMsg.className = 'intervene-static-message';
            restartMsg.setAttribute('role','status');
            restartMsg.setAttribute('aria-live','polite');
            restartMsg.style.cssText = 'background:linear-gradient(90deg,#10b981,#059669);color:#fff;padding:12px 16px;border-radius:8px;font-weight:700;margin-top:10px;box-shadow:0 4px 12px rgba(16,185,129,0.5);border:2px solid #10b981';
            restartMsg.innerHTML = `🔄 <strong style="display:block;margin-bottom:6px">Nouvelle demande envoyée</strong><span style="font-size:14px;opacity:0.95">Votre demande a été relancée. Nous recherchons un fournisseur disponible.</span>`;
            
            const interveneBtn = liveDiv.querySelector('.btn-intervene');
            if(interveneBtn){
                interveneBtn.insertAdjacentElement('afterend', restartMsg);
            }
            
            // 4. Envoyer d'abord un signal d'annulation pour nettoyer l'ancienne entrée chez le fournisseur
            try{
                const cancelMsg = '🔄 Le client relance une nouvelle demande.\nL\'ancienne demande a été annulée automatiquement.';
                fetch('../ajax_live_activity.php', { 
                    method:'POST', 
                    headers:{'Content-Type':'application/json'}, 
                    body: JSON.stringify({ 
                        live_id: resolvedLiveId, 
                        cust_id: CURRENT_CUST_ID, 
                        action: 'client_cancel_after_wait', 
                        text: cancelMsg, 
                        payload: JSON.stringify({ 
                            request_id: null, 
                            target_cust_id: CURRENT_CUST_ID, 
                            live_id: resolvedLiveId,
                            restart: true
                        }) 
                    }) 
                }).catch(()=>{});
                console.log('📤 Signal d\'annulation envoyé avant relance');
            }catch(e){}
            
            // Attendre 200ms que l'annulation soit traitée, puis envoyer la nouvelle demande
            setTimeout(() => {
            
            // 5. Envoyer la nouvelle demande au serveur
            const who = (typeof CURRENT_CUST_NAME !== 'undefined' && CURRENT_CUST_NAME) ? CURRENT_CUST_NAME : 'Un utilisateur';
            const reqText = `${who} demande à intervenir`;
            
            fetch('../ajax_live_activity.php', { 
                method:'POST', 
                headers:{'Content-Type':'application/json'}, 
                body: JSON.stringify({ 
                    live_id: resolvedLiveId, 
                    cust_id: CURRENT_CUST_ID, 
                    action: 'request_intervene', 
                    text: reqText 
                }) 
            }).then(()=>{
                console.log('✅ Nouvelle demande envoyée au serveur');
                // Marquer comme pending pour que le fournisseur voit la demande
                setIntervenePending(liveId);
                
                // Rafraîchir la barre de notification
                try{
                    if(typeof updateInterveneSummary === 'function'){
                        updateInterveneSummary();
                    }
                }catch(e){ console.error('Erreur rafraîchissement notification:', e); }
                
                // FORCER le rafraîchissement immédiat de la liste côté fournisseur
                // pour que le fournisseur voit la nouvelle demande sans attendre le polling
                // On appelle plusieurs fois pour s'assurer que ça fonctionne
                try{
                    if(typeof loadPendingInterveneRequests === 'function'){
                        // Appel immédiat
                        setTimeout(() => {
                            console.log('🔄 Rafraîchissement forcé #1');
                            loadPendingInterveneRequests();
                        }, 100);
                        // Deuxième appel après 1 seconde
                        setTimeout(() => {
                            console.log('🔄 Rafraîchissement forcé #2');
                            loadPendingInterveneRequests();
                        }, 1000);
                        // Troisième appel après 2 secondes pour garantir
                        setTimeout(() => {
                            console.log('🔄 Rafraîchissement forcé #3');
                            loadPendingInterveneRequests();
                        }, 2000);
                    }
                }catch(e){ console.error('Erreur rafraîchissement liste:', e); }
                
                // Supprimer le message de relance après 3 secondes
                setTimeout(() => {
                    if(restartMsg && restartMsg.parentNode){
                        restartMsg.remove();
                    }
                    // Afficher le message pending standard
                    showIntervenePendingUI(liveDiv);
                }, 3000);
                
                try{ 
                    if(typeof showToast === 'function') showToast('success', '📨 Nouvelle demande envoyée'); 
                }catch(e){}
            }).catch((err)=>{
                console.error('❌ Erreur lors de l\'envoi de la demande:', err);
                try{ 
                    if(typeof showToast === 'function') showToast('error', 'Erreur lors de l\'envoi'); 
                }catch(e){}
            });
            
            }, 200); // Fin du setTimeout qui attend l'annulation
            
        }catch(e){ console.error('Erreur relance demande:', e); } });
                    
                    // Handler: Annuler la demande
                    const cb = msg.querySelector('.intervene-cancel-btn');
                    if(cb) cb.addEventListener('click', ()=>{ try{
                        clearInterveneWaiting(liveId);
                        try{ hideIntervenePendingUI(liveDiv); }catch(e){}
                        try{
                            const resolvedLiveId = (liveId && Number(liveId) > 0) ? Number(liveId) : (liveDiv && liveDiv.dataset && liveDiv.dataset.liveId ? Number(liveDiv.dataset.liveId) : (typeof LIVE_ID !== 'undefined' ? Number(LIVE_ID) : 0));
                            const sysMsg = '❗ La demande a été annulée par le client.\nLe client a annulé après le délai d\'attente, faute de réponse de votre part.';
                            fetch('../ajax_live_activity.php', { method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify({ live_id: resolvedLiveId, cust_id: CURRENT_CUST_ID, action: 'client_cancel_after_wait', text: sysMsg, payload: JSON.stringify({ request_id: null, target_cust_id: CURRENT_CUST_ID, live_id: resolvedLiveId }) }) }).catch(()=>{});
                            showLiveBubble(resolvedLiveId, { type: 'system', text: sysMsg }); appendPersistentMessage(resolvedLiveId, { type: 'system', text: sysMsg, ts: Date.now() });
                        }catch(e){}
                    }catch(e){ } });
                    // stop the interval but do NOT remove the message or localStorage — leave it visible for user action
                    clearInterval(liveDiv._interveneWaitingInterval);
                    liveDiv._interveneWaitingInterval = null;
                }
            }catch(e){ console.error('intervene waiting tick err', e); }
        }, 1000);
    }catch(e){ console.error('setInterveneWaiting err', e); }
}
function clearInterveneWaiting(liveId){
    try{
        console.log('🧹 clearInterveneWaiting called for live:', liveId);
        localStorage.removeItem(_interveneWaitingKey(liveId));
        // Réinitialiser le compteur de prolongations
        clearInterveneExtensions(liveId);
        console.log('🔄 Compteur de prolongations réinitialisé');
        // Marquer que l'état d'attente a été explicitement effacé pour éviter le re-déclenchement
        const clearTime = Date.now();
        localStorage.setItem(`intervene_waiting_cleared_${liveId}`, clearTime.toString());
        console.log('🔒 Set cleared flag at:', clearTime);
        // also clear the simple pending flag so the basic "Votre demande est en attente"
        // UI cannot be resurrected after the client cancels the richer waiting flow
        try{ clearIntervenePending(liveId); }catch(e){}
        
        // IMPORTANT: Supprimer TOUS les messages d'attente dans toute la page
        const allMsgs = document.querySelectorAll('.intervene-static-message');
        console.log('🗑️ Force removing ALL', allMsgs.length, 'waiting messages globally');
        allMsgs.forEach(m => {
            // Arrêter les intervalles associés si présents
            try{
                const parentDiv = m.closest('.live-video');
                if(parentDiv && parentDiv._interveneWaitingInterval){
                    clearInterval(parentDiv._interveneWaitingInterval);
                    parentDiv._interveneWaitingInterval = null;
                    console.log('⏹️ Stopped interval for message');
                }
            }catch(e){}
            m.remove();
        });
        
        // Trouver l'élément viewer et le div live
        const viewerEl = document.getElementById(`viewer-${liveId}`); 
        console.log('📺 Viewer element found:', !!viewerEl);
        if(!viewerEl){
            console.warn('⚠️ Viewer element not found after global cleanup');
            // Restaurer tous les boutons intervene
            const allBtns = document.querySelectorAll('.btn-intervene');
            allBtns.forEach(btn => {
                btn.classList.remove('intervene-pending');
                btn.style.display = '';
                btn.disabled = false;
                if(btn.dataset && btn.dataset._origText){ 
                    btn.textContent = btn.dataset._origText; 
                    delete btn.dataset._origText; 
                } else { 
                    btn.textContent = 'Demander à intervenir'; 
                }
            });
            return;
        }
        
        const liveDiv = viewerEl.closest('.live-video'); 
        console.log('📹 Live div found:', !!liveDiv);
        if(!liveDiv) return;
        
        if(liveDiv._interveneWaitingInterval){ 
            console.log('⏹️ Stopping waiting interval');
            clearInterval(liveDiv._interveneWaitingInterval); 
            liveDiv._interveneWaitingInterval = null; 
        }
        
        // Restore intervene button visibility (remove pending state)
        try{ 
            const btn = liveDiv.querySelector('.btn-intervene');
            console.log('🔘 Button found:', !!btn);
            if(btn){
                btn.classList.remove('intervene-pending');
                btn.style.display = '';
                btn.disabled = false;
                if(btn.dataset && btn.dataset._origText){ 
                    btn.textContent = btn.dataset._origText; 
                    delete btn.dataset._origText; 
                } else { 
                    btn.textContent = 'Demander à intervenir'; 
                }
                console.log('✅ Intervene button restored');
            }
        }catch(e){ console.error('Failed to restore button', e); }
        console.log('✅ clearInterveneWaiting complete');
    }catch(e){ console.error('clearInterveneWaiting err', e); }
}

function showInterveneExpired(liveId, message){
    try{
        const viewerEl = document.getElementById(`viewer-${liveId}`);
        if(!viewerEl) return;
        const liveDiv = viewerEl.closest('.live-video'); if(!liveDiv) return;
        let msg = liveDiv.querySelector('.intervene-static-message');
        if(!msg){
            msg = document.createElement('div');
            msg.className = 'intervene-static-message';
            msg.setAttribute('role','status');
            msg.setAttribute('aria-live','polite');
            msg.style.whiteSpace = 'normal';
            liveDiv.querySelector('.btn-intervene')?.insertAdjacentElement('afterend', msg);
        }
        
        // Vérifier le nombre de prolongations
        const extensionCount = getInterveneExtensions(liveId);
        console.log('📋 showInterveneExpired - Prolongations effectuées:', extensionCount);
        
        let fallback;
        if(extensionCount >= 2){
            // Message FINAL après 2 prolongations
            fallback = `<strong style="display:block;margin-bottom:6px;color:#ef4444">❗ Aucune réponse du fournisseur</strong><div style="margin-bottom:8px">Le délai maximum d\'attente est atteint.<br>Vous pouvez annuler la demande ou relancer avec un autre fournisseur.</div><div style="margin-top:10px;display:flex;gap:10px;flex-wrap:wrap"><button class="intervene-restart-btn" style="background:#10b981;color:#fff;border:0;padding:8px 12px;border-radius:6px;cursor:pointer;font-weight:700">🔄 Relancer une nouvelle demande</button><button class="intervene-cancel-btn" style="background:#ef4444;color:#fff;border:0;padding:8px 12px;border-radius:6px;cursor:pointer;font-weight:700">❌ Annuler la demande</button></div>`;
        } else {
            // Afficher "Continuer à attendre" pour prolongations 0 ou 1
            fallback = `<strong style="display:block;margin-bottom:6px">⚠️ Le fournisseur n\'a pas repris l\'échange</strong><div style="margin-bottom:8px">Vous pouvez :<div style="margin-top:10px;display:flex;gap:10px;flex-wrap:wrap"><button class="intervene-continue-btn" style="background:#10b981;color:#fff;border:0;padding:8px 12px;border-radius:6px;cursor:pointer;font-weight:700">Continuer à attendre</button><button class="intervene-cancel-btn" style="background:#ef4444;color:#fff;border:0;padding:8px 12px;border-radius:6px;cursor:pointer;font-weight:700">Annuler la demande</button></div></div>`;
        }
        
        msg.innerHTML = (message ? (`<div style="margin-bottom:8px;white-space:pre-line">${escapeHtml(message)}</div>`) : '') + fallback;
        // Handler: Continuer à attendre
        const continueBtn = msg.querySelector('.intervene-continue-btn');
        if(continueBtn) continueBtn.addEventListener('click', ()=>{ try{
            // Incrémenter le compteur de prolongations
            const currentExtensions = getInterveneExtensions(liveId);
            const newExtensions = currentExtensions + 1;
            setInterveneExtensions(liveId, newExtensions);
            console.log('🔁 Prolongation n°', newExtensions, '(showInterveneExpired)');
            
            // Maintenir l'état pending pour rester visible dans la liste du fournisseur
            try{ setIntervenePending(liveId); }catch(e){}
            // Résoudre live_id et enregistrer l'événement
            try{
                const resolvedLiveId = (liveId && Number(liveId) > 0) ? Number(liveId) : (liveDiv && liveDiv.dataset && liveDiv.dataset.liveId ? Number(liveDiv.dataset.liveId) : (typeof LIVE_ID !== 'undefined' ? Number(LIVE_ID) : 0));
                const clientMsg = '⏳ L\'attente a été prolongée de 5 minutes.\nLe fournisseur sera notifié dès qu\'il sera disponible.';
                const vendorMsg = `⏳ Le client accepte de patienter (Prolongation ${newExtensions}/2).\nLe client a choisi de continuer à attendre votre disponibilité.`;
                
                // NE PAS calculer expires_at côté client - le serveur le fera pour synchronisation parfaite
                // Envoyer au serveur SANS expires_at - le serveur le générera
                const fetchPromise = fetch('../ajax_live_activity.php', { 
                    method:'POST', 
                    headers:{'Content-Type':'application/json'}, 
                    body: JSON.stringify({ 
                        live_id: resolvedLiveId, 
                        cust_id: CURRENT_CUST_ID, 
                        action: 'client_continue_waiting', 
                        text: vendorMsg, 
                        payload: JSON.stringify({ 
                            request_id: null, 
                            target_cust_id: CURRENT_CUST_ID, 
                            live_id: resolvedLiveId, 
                            waiting_seconds: 300,
                            extension_count: newExtensions 
                        }) 
                    }) 
                });
                
                // Attendre la réponse du serveur pour obtenir expires_at du payload
                fetchPromise.then(async (res) => {
                    try {
                        const data = await res.json();
                        if(data && data.success && data.event) {
                            // CRITIQUE: Utiliser expires_at du payload (déjà en millisecondes serveur)
                            let expiresAt;
                            if(data.event.payload) {
                                try {
                                    const eventPayload = typeof data.event.payload === 'string' ? JSON.parse(data.event.payload) : data.event.payload;
                                    if(eventPayload.expires_at && Number(eventPayload.expires_at) > 0) {
                                        expiresAt = Number(eventPayload.expires_at);
                                        console.log('✅ Client (showInterveneExpired): Utilisation expires_at du serveur:', expiresAt);
                                    } else if(eventPayload.created_at_ms && Number(eventPayload.created_at_ms) > 0) {
                                        expiresAt = Number(eventPayload.created_at_ms) + 300000;
                                        console.log('✅ Client (showInterveneExpired): Calcul depuis created_at_ms');
                                    }
                                } catch(e) {
                                    console.warn('Erreur parsing payload showInterveneExpired:', e);
                                }
                            }
                            
                            // Fallback si pas d'expires_at
                            if(!expiresAt) {
                                expiresAt = getSyncedNow() + 300000;
                                console.warn('⚠️ Client (showInterveneExpired): Fallback getSyncedNow()');
                            }
                            
                            // Utiliser le timestamp du serveur pour créer le countdown
                            setInterveneWaiting(liveId, 300, message || null, expiresAt);
                        } else {
                            console.warn('⚠️ Serveur n\'a pas retourné l\'événement, utilisation de getSyncedNow()');
                            setInterveneWaiting(liveId, 300, message || null, getSyncedNow() + 300000);
                        }
                    } catch(e) {
                        console.error('Erreur parsing réponse serveur:', e);
                        setInterveneWaiting(liveId, 300, message || null, getSyncedNow() + 300000);
                    }
                }).catch((e) => {
                    console.error('Erreur fetch prolongation:', e);
                    setInterveneWaiting(liveId, 300, message || null, getSyncedNow() + 300000);
                });
                
                // Réinsérer request_intervene pour rester dans la liste de notifications du fournisseur
                const who = (typeof CURRENT_CUST_NAME !== 'undefined' && CURRENT_CUST_NAME) ? CURRENT_CUST_NAME : 'Un utilisateur';
                const reqText = `${who} demande à intervenir`;
                fetch('../ajax_live_activity.php', { method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify({ live_id: resolvedLiveId, cust_id: CURRENT_CUST_ID, action: 'request_intervene', text: reqText }) }).catch(()=>{});
                // Afficher le message client localement
                showLiveBubble(resolvedLiveId, { type: 'system', text: clientMsg }); appendPersistentMessage(resolvedLiveId, { type: 'system', text: clientMsg, ts: Date.now() });
            }catch(e){}
        }catch(e){} });
        // Handler: Relancer une nouvelle demande (après 2 prolongations)
        const restartBtn = msg.querySelector('.intervene-restart-btn');
        if(restartBtn) restartBtn.addEventListener('click', ()=>{ try{
            console.log('🔄 Relance d\'une nouvelle demande (showInterveneExpired)');
            
            // 1. Réinitialiser complètement l'état
            const resolvedLiveId = (liveId && Number(liveId) > 0) ? Number(liveId) : (liveDiv && liveDiv.dataset && liveDiv.dataset.liveId ? Number(liveDiv.dataset.liveId) : (typeof LIVE_ID !== 'undefined' ? Number(LIVE_ID) : 0));
            
            // Réinitialiser le compteur de prolongations
            clearInterveneExtensions(liveId);
            
            // Retirer TOUS les flags pour repartir à zéro
            localStorage.removeItem(`intervene_waiting_cleared_${liveId}`);
            localStorage.removeItem(_interveneWaitingKey(liveId));
            
            // Arrêter l'intervalle s'il existe
            if(liveDiv._interveneWaitingInterval){
                clearInterval(liveDiv._interveneWaitingInterval);
                liveDiv._interveneWaitingInterval = null;
            }
            
            console.log('✅ État réinitialisé - Compteurs et flags supprimés (showInterveneExpired)');
            
            // 2. Supprimer TOUS les messages d'expiration et countdown
            // Supprimer le message d'expiration principal
            if(msg && msg.parentNode){
                msg.remove();
            }
            
            // Supprimer aussi le countdown "⚠️ TEMPS ÉCOULÉ" s'il existe
            const expiredCountdown = liveDiv.querySelector('.intervene-waiting-countdown');
            if(expiredCountdown && expiredCountdown.parentNode){
                expiredCountdown.remove();
                console.log('✅ Countdown TEMPS ÉCOULÉ supprimé (showInterveneExpired)');
            }
            
            // 3. Afficher un message de relance au client
            const restartMsg = document.createElement('div');
            restartMsg.className = 'intervene-static-message';
            restartMsg.setAttribute('role','status');
            restartMsg.setAttribute('aria-live','polite');
            restartMsg.style.cssText = 'background:linear-gradient(90deg,#10b981,#059669);color:#fff;padding:12px 16px;border-radius:8px;font-weight:700;margin-top:10px;box-shadow:0 4px 12px rgba(16,185,129,0.5);border:2px solid #10b981';
            restartMsg.innerHTML = `🔄 <strong style="display:block;margin-bottom:6px">Nouvelle demande envoyée</strong><span style="font-size:14px;opacity:0.95">Votre demande a été relancée. Nous recherchons un fournisseur disponible.</span>`;
            
            const interveneBtn = liveDiv.querySelector('.btn-intervene');
            if(interveneBtn){
                interveneBtn.insertAdjacentElement('afterend', restartMsg);
            }
            
            // 4. Envoyer d'abord un signal d'annulation pour nettoyer l'ancienne entrée chez le fournisseur
            try{
                const cancelMsg = '🔄 Le client relance une nouvelle demande.\nL\'ancienne demande a été annulée automatiquement.';
                fetch('../ajax_live_activity.php', { 
                    method:'POST', 
                    headers:{'Content-Type':'application/json'}, 
                    body: JSON.stringify({ 
                        live_id: resolvedLiveId, 
                        cust_id: CURRENT_CUST_ID, 
                        action: 'client_cancel_after_wait', 
                        text: cancelMsg, 
                        payload: JSON.stringify({ 
                            request_id: null, 
                            target_cust_id: CURRENT_CUST_ID, 
                            live_id: resolvedLiveId,
                            restart: true
                        }) 
                    }) 
                }).catch(()=>{});
                console.log('📤 Signal d\'annulation envoyé avant relance (showInterveneExpired)');
            }catch(e){}
            
            // Attendre 200ms que l'annulation soit traitée, puis envoyer la nouvelle demande
            setTimeout(() => {
            
            // 5. Envoyer la nouvelle demande au serveur
            const who = (typeof CURRENT_CUST_NAME !== 'undefined' && CURRENT_CUST_NAME) ? CURRENT_CUST_NAME : 'Un utilisateur';
            const reqText = `${who} demande à intervenir`;
            
            fetch('../ajax_live_activity.php', { 
                method:'POST', 
                headers:{'Content-Type':'application/json'}, 
                body: JSON.stringify({ 
                    live_id: resolvedLiveId, 
                    cust_id: CURRENT_CUST_ID, 
                    action: 'request_intervene', 
                    text: reqText 
                }) 
            }).then(()=>{
                console.log('✅ Nouvelle demande envoyée au serveur (showInterveneExpired)');
                // Marquer comme pending pour que le fournisseur voit la demande
                setIntervenePending(liveId);
                
                // Rafraîchir la barre de notification
                try{
                    if(typeof updateInterveneSummary === 'function'){
                        updateInterveneSummary();
                    }
                }catch(e){ console.error('Erreur rafraîchissement notification:', e); }
                
                // FORCER le rafraîchissement immédiat de la liste côté fournisseur
                // pour que le fournisseur voit la nouvelle demande sans attendre le polling
                // On appelle plusieurs fois pour s'assurer que ça fonctionne
                try{
                    if(typeof loadPendingInterveneRequests === 'function'){
                        // Appel immédiat
                        setTimeout(() => {
                            console.log('🔄 Rafraîchissement forcé #1 (showInterveneExpired)');
                            loadPendingInterveneRequests();
                        }, 100);
                        // Deuxième appel après 1 seconde
                        setTimeout(() => {
                            console.log('🔄 Rafraîchissement forcé #2 (showInterveneExpired)');
                            loadPendingInterveneRequests();
                        }, 1000);
                        // Troisième appel après 2 secondes pour garantir
                        setTimeout(() => {
                            console.log('🔄 Rafraîchissement forcé #3 (showInterveneExpired)');
                            loadPendingInterveneRequests();
                        }, 2000);
                    }
                }catch(e){ console.error('Erreur rafraîchissement liste:', e); }
                
                // Supprimer le message de relance après 3 secondes
                setTimeout(() => {
                    if(restartMsg && restartMsg.parentNode){
                        restartMsg.remove();
                    }
                    // Afficher le message pending standard
                    showIntervenePendingUI(liveDiv);
                }, 3000);
                
                try{ 
                    if(typeof showToast === 'function') showToast('success', '📨 Nouvelle demande envoyée'); 
                }catch(e){}
            }).catch((err)=>{
                console.error('❌ Erreur lors de l\'envoi de la demande:', err);
                try{ 
                    if(typeof showToast === 'function') showToast('error', 'Erreur lors de l\'envoi'); 
                }catch(e){}
            });
            
            }, 200); // Fin du setTimeout qui attend l'annulation
            
        }catch(e){ console.error('Erreur relance demande:', e); } });
        // Handler: Annuler la demande
        const cb = msg.querySelector('.intervene-cancel-btn');
        if(cb) cb.addEventListener('click', ()=>{ try{
            clearInterveneWaiting(liveId);
            try{ hideIntervenePendingUI(liveDiv); }catch(e){}
            try{
                const resolvedLiveId = (liveId && Number(liveId) > 0) ? Number(liveId) : (liveDiv && liveDiv.dataset && liveDiv.dataset.liveId ? Number(liveDiv.dataset.liveId) : (typeof LIVE_ID !== 'undefined' ? Number(LIVE_ID) : 0));
                const sysMsg = '❗ La demande a été annulée par le client.\nLe client a annulé après le délai d\'attente, faute de réponse de votre part.';
                fetch('../ajax_live_activity.php', { method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify({ live_id: resolvedLiveId, cust_id: CURRENT_CUST_ID, action: 'client_cancel_after_wait', text: sysMsg, payload: JSON.stringify({ request_id: null, target_cust_id: CURRENT_CUST_ID, live_id: resolvedLiveId }) }) }).catch(()=>{});
                showLiveBubble(resolvedLiveId, { type: 'system', text: sysMsg }); appendPersistentMessage(resolvedLiveId, { type: 'system', text: sysMsg, ts: Date.now() });
            }catch(e){}
        }catch(e){} });
    }catch(e){ console.error('showInterveneExpired err', e); }
}

function restoreInterveneWaiting(liveId){
    try{
        // CRITIQUE : Ne JAMAIS restaurer si un refus a été enregistré
        const clearedFlag = localStorage.getItem(`intervene_waiting_cleared_${liveId}`);
        if(clearedFlag){
            console.log('⚠️ restoreInterveneWaiting blocked: refusal flag exists');
            // Nettoyer le localStorage d'attente obsolète
            localStorage.removeItem(_interveneWaitingKey(liveId));
            return;
        }
        
        // Ne JAMAIS restaurer si un cooldown est actif
        const cooldownExpires = getInterveneCooldown(liveId);
        if(cooldownExpires && Number(cooldownExpires) > getSyncedNow()){
            console.log('⚠️ restoreInterveneWaiting blocked: cooldown is active');
            // Nettoyer le localStorage d'attente obsolète
            localStorage.removeItem(_interveneWaitingKey(liveId));
            return;
        }
        
        const raw = localStorage.getItem(_interveneWaitingKey(liveId));
        if(!raw) return;
        const obj = JSON.parse(raw);
        if(Number(obj.expires||0) > getSyncedNow()){
            // CORRECTION CRITIQUE: Passer obj.expires DIRECTEMENT comme 4ème paramètre
            // Au lieu de recalculer les secondes, on passe le timestamp exact déjà stocké
            // Cela évite tout décalage et garantit la synchronisation parfaite
            const msRemaining = Number(obj.expires||0) - getSyncedNow();
            const secondsRemaining = Math.max(0, Math.ceil(msRemaining / 1000));
            setInterveneWaiting(liveId, secondsRemaining, obj.message, obj.expires);
        } else {
            // If waiting already expired, show the expired UI (do not auto-clear) so user can choose an action
            showInterveneExpired(liveId, obj.message || null);
        }
    }catch(e){ console.error('restoreInterveneWaiting err', e); }
}
// Intervene cooldown: prevent immediate re-requests after a refusal
function _interveneCooldownKey(liveId){ return `intervene_cooldown_${liveId}_${CURRENT_CUST_ID}`; }
function getInterveneCooldown(liveId){ try{ const raw = localStorage.getItem(_interveneCooldownKey(liveId)); if(!raw) return 0; const obj = JSON.parse(raw); return Number(obj.expires||0); }catch(e){ return 0; } }
function setInterveneCooldown(liveId, seconds, message){ try{ const expires = Date.now() + Math.max(0, Number(seconds||60))*1000; localStorage.setItem(_interveneCooldownKey(liveId), JSON.stringify({ expires: expires })); applyInterveneCooldownUI(liveId, expires, message); }catch(e){ console.error('setInterveneCooldown err', e); } }
function clearInterveneCooldown(liveId){ try{ localStorage.removeItem(_interveneCooldownKey(liveId)); const viewerEl = document.getElementById(`viewer-${liveId}`); if(viewerEl){ const liveDiv = viewerEl.closest('.live-video'); if(liveDiv){ const btn = liveDiv.querySelector('.btn-intervene'); if(btn){ if(btn._cooldownInterval){ clearInterval(btn._cooldownInterval); btn._cooldownInterval = null; } btn.classList.remove('intervene-pending'); btn.disabled = false; btn.style.display = ''; // restore original text if saved
            if(btn.dataset && btn.dataset._origText) { btn.textContent = btn.dataset._origText; delete btn.dataset._origText; }
            else { btn.textContent = 'Demander à intervenir'; }
            // remove timer element if present
            const ts = btn.querySelector && btn.querySelector('.intervene-cooldown-timer'); if(ts) ts.remove();
            delete btn.dataset._cooldownExpires; } } } }catch(e){ console.error('clearInterveneCooldown err', e); } }
function applyInterveneCooldownUI(liveId, expires, message){
    try{
        // local pad helper to avoid relying on later global definitions
        const pad2 = function(n){ return (Number(n) < 10 ? '0'+Number(n) : String(Number(n))); };
        const viewerEl = document.getElementById(`viewer-${liveId}`);
        if(!viewerEl) return;
        const liveDiv = viewerEl.closest('.live-video');
        if(!liveDiv) return;
        
        // IMPORTANT : Supprimer tout message d'attente existant AVANT d'appliquer le cooldown
        const existingMsg = liveDiv.querySelector('.intervene-static-message');
        if(existingMsg){
            console.log('🗑️ Removing existing waiting message before applying cooldown');
            existingMsg.remove();
        }
        
        const btn = liveDiv.querySelector('.btn-intervene');
        if(!btn) return;
        btn.style.display = ''; // S'assurer que le bouton est visible
        btn.disabled = true;
        btn.classList.add('intervene-pending');
        // normalize and store expiration (ms)
        let expiresMs = Number(expires||0);
        try{
            // if caller passed seconds (small number), treat as seconds offset and convert to absolute ms
            if(expiresMs && expiresMs < 1000000000000){ expiresMs = Date.now() + (expiresMs * 1000); }
        }catch(e){}
        btn.dataset._cooldownExpires = String(Number(expiresMs||0));
        try{ console.info('applyInterveneCooldownUI normalized expires', { raw: expires, expiresMs: expiresMs }); }catch(e){}
        try{ console.info('applyInterveneCooldownUI called', { liveId: liveId, expiresParam: expires, stored: getInterveneCooldown(liveId) }); }catch(e){}
        if(message){ try{ if(typeof showToast === 'function') showToast('info', message); else console.info(message); }catch(e){} }

        // ensure a visible timer element exists inside the button so seconds are always visible
        let timerSpan = btn.querySelector('.intervene-cooldown-timer');
        if(!timerSpan){
            // preserve original text in data attribute
            btn.dataset._origText = btn.textContent || '';
            // compact label: keep only clock + timer (no bar/pill)
            btn.textContent = '⏳ Vous pourrez redemander dans ';
            timerSpan = document.createElement('span');
            timerSpan.className = 'intervene-cooldown-timer';
            timerSpan.style.fontWeight = '900';
            timerSpan.style.letterSpacing = '0.3px';
            timerSpan.style.marginLeft = '6px';
            timerSpan.style.minWidth = '44px';
            timerSpan.style.display = 'inline-block';
            timerSpan.style.textAlign = 'right';
            // larger digits for visibility on mobile
            timerSpan.style.fontVariantNumeric = 'tabular-nums';
            // ensure visible color
            timerSpan.style.color = '#ffd700';
            timerSpan.style.whiteSpace = 'nowrap';
            timerSpan.textContent = '00:00';
            btn.appendChild(timerSpan);
            try{ console.info('intervene cooldown: timer span created for live', liveId, timerSpan); }catch(e){}
        }

        // NOTE: staticMsg removed above, no need to check for it anymore

        // start interval to update countdown text (per-second)
        if(btn._cooldownInterval) clearInterval(btn._cooldownInterval);
        // ensure button allows inline content to show timer
        try{ btn.style.whiteSpace = 'nowrap'; btn.style.overflow = 'visible'; }catch(e){}
        btn._cooldownInterval = setInterval(function(){
            try{
            // prefer dataset value, fallback to stored value
            let expiresT = Number(btn.dataset._cooldownExpires||0);
            if(!expiresT) expiresT = Number(getInterveneCooldown(liveId)||0);
            // if stored value appears to be seconds offset, convert to absolute ms
            if(expiresT && expiresT < 1000000000000){ expiresT = Date.now() + (expiresT * 1000); }
                // CORRECTION: Utiliser Math.floor au lieu de Math.ceil
                const msRemaining = expiresT - getSyncedNow();
                const remaining = Math.max(0, Math.floor(msRemaining / 1000));
                const mm = Math.floor(remaining/60);
                const ss = remaining%60;
                const timeStr = `${pad2(mm)}:${pad2(ss)}`;
                // update timer in button if present
                if(timerSpan) {
                    timerSpan.textContent = timeStr;
                }
                // Update button text label
                try{
                    const label = '⏳ Vous pourrez redemander dans ';
                    // ensure the text node before the span contains the full message
                    const first = btn.firstChild;
                    if(first && first.nodeType === 3){
                        first.nodeValue = label;
                    } else if(timerSpan) {
                        btn.insertBefore(document.createTextNode(label), timerSpan);
                    } else {
                        // ultimate fallback: set full text
                        btn.textContent = label + timeStr;
                    }
                    try{ console.debug('intervene cooldown tick', liveId, timeStr, { expiresT: expiresT, now: Date.now(), remaining }); }catch(e){}
                }catch(e){}

                if(remaining <= 0){ clearInterveneCooldown(liveId); }
            }catch(e){ console.error('intervene cooldown interval err', e); }
        }, 1000);
        // initial update (use dataset or expires param)
        try{
            let expiresT = Number(btn.dataset._cooldownExpires||0);
            if(!expiresT) expiresT = Number(expires||0) || Number(getInterveneCooldown(liveId)||0);
            if(expiresT && expiresT < 1000000000000){ expiresT = getSyncedNow() + (expiresT * 1000); }
            // CORRECTION: Utiliser Math.floor au lieu de Math.ceil
            const msRemaining = expiresT - getSyncedNow();
            const remaining = Math.max(0, Math.floor(msRemaining / 1000));
            const mm = Math.floor(remaining/60);
            const ss = remaining%60;
            if(timerSpan) timerSpan.textContent = `${pad2(mm)}:${pad2(ss)}`;
            else btn.textContent = `⏳ Vous pourrez redemander dans ${pad2(mm)}:${pad2(ss)}`;
        }catch(e){}
    }catch(e){ console.error('applyInterveneCooldownUI err', e); } }
function restoreInterveneCooldown(liveId){ try{ const expires = getInterveneCooldown(liveId); if(expires && Number(expires) > getSyncedNow()){ applyInterveneCooldownUI(liveId, Number(expires)); } else { clearInterveneCooldown(liveId); } }catch(e){ console.error('restoreInterveneCooldown err', e); } }

// ======================
// Chat
// ======================
function sendMessage(input, liveId){
    // prevent visitors from sending messages
    if(!IS_LOGGED_IN){ showToast('info', 'Veuillez vous connecter pour envoyer un message'); return; }
    const msg = input.value.trim();
    if(msg==='') return;
    input.value='';
    
    // IMMEDIATE display - optimistic UI for instant feedback
    try{
        const messagesWrap = document.getElementById(`messages-${liveId}`);
        if(messagesWrap){
            // Initialize tracking to avoid duplicates
            if(!messagesWrap.dataset.seenMessages){
                messagesWrap.dataset.seenMessages = JSON.stringify([]);
            }
            
            const ts = Date.now();
            const msgKey = `Moi|${msg}|${Math.floor(ts/1000)}`;
            
            let seenMsgs = [];
            try{ seenMsgs = JSON.parse(messagesWrap.dataset.seenMessages); }catch(e){}
            
            // Only add if not already in list (prevent double display)
            if(!seenMsgs.includes(msgKey)){
                seenMsgs.push(msgKey);
                messagesWrap.dataset.seenMessages = JSON.stringify(seenMsgs);
                
                const div = document.createElement('div');
                div.className = 'message show';
                div.style.padding = '6px 0';
                const who = "<?php echo $isLoggedIn ? 'Moi' : 'Visiteur'; ?>";
                const timeStr = formatTime(ts);
                div.innerHTML = `<strong style="color:#ffd700">${escapeHtml(who)}</strong> <span style="opacity:0.95">${escapeHtml(msg)}</span> <span style="float:right;opacity:0.6">⏱ ${escapeHtml(timeStr)}</span>`;
                messagesWrap.appendChild(div);
                
                // Always scroll to bottom for own messages
                messagesWrap.scrollTop = messagesWrap.scrollHeight;
            }
        }
    }catch(e){ console.error('sendMessage display err', e); }

    // send to server in background
    fetch('send_chat.php',{
        method:'POST',
        headers:{'Content-Type':'application/json'},
        body: JSON.stringify({ live_id: liveId, cust_id: <?php echo $custId; ?>, message: msg })
    })
    .then(res=>res.json())
    .then(data=>{
        if(!data.success) console.error('Erreur chat:', data.error);
    }).catch(err=>console.error('Erreur fetch chat:', err));
}

function refreshChat(liveId, chatBox){
    fetch(`get_chat.php?live_id=${liveId}`)
    .then(res=>res.json())
    .then(data=>{
        try{
            const messagesWrap = chatBox.querySelector('.messages');
            const prev = (window.__msgCountMap = window.__msgCountMap || {});
            const prevCount = prev[liveId] || 0;
            const newCount = Array.isArray(data) ? data.length : 0;
            if(newCount > prevCount){
                // show notification only on the affected live (no global toast)
                const notify = document.getElementById(`notify-${liveId}`);
                if(notify){ notify.style.display='inline-block'; setTimeout(()=>notify.style.display='none',4000); }
                try{
                    if(Array.isArray(data) && data.length>0){
                        const last = data[data.length-1];
                        showLiveBubble(liveId, { type: 'chat', user: last.user || 'Invité', text: last.message || '', ts: last.ts || Date.now() });
                        // append persistent (showLiveBubble will also append, but keep for safety)
                        appendPersistentMessage(liveId, { type: 'user', user: last.user || 'Invité', text: last.message || '', ts: last.ts || Date.now() });
                    }
                }catch(e){}
            }
            prev[liveId] = newCount;

            if(!messagesWrap) return;
            // replace messages but merge server messages with local system messages so system notices persist
            messagesWrap.innerHTML = '';
            const serverMsgs = Array.isArray(data) ? data.map(m=>({ user: m.user || 'Invité', message: m.message || m.msg || '', ts: m.ts || m.time || Date.now() })) : [];
            const localSys = (window.__localSystemMessages && window.__localSystemMessages[liveId]) ? window.__localSystemMessages[liveId].slice() : [];
            // merge and sort by timestamp
            const merged = serverMsgs.concat(localSys).sort((a,b)=> (Number(a.ts||0) - Number(b.ts||0)));
            merged.forEach((msg, idx)=>{
                const div = document.createElement('div');
                div.className = 'message';
                div.style.padding = '6px 0';
                div.innerHTML = `<strong style="color:#ffd700">${escapeHtml(msg.user||'Invité')}</strong> <span style="opacity:0.95">${escapeHtml(msg.message||'')}</span> <span style="float:right;opacity:0.6">${msg.ts?formatTime(msg.ts):''}</span>`;
                messagesWrap.appendChild(div);
                // staggered animation for nicer effect
                setTimeout(()=> div.classList.add('show'), 40 * idx);
            });
            // Only auto-scroll if user is near bottom (not reading old messages)
            const isNearBottom = messagesWrap.scrollHeight - messagesWrap.scrollTop - messagesWrap.clientHeight < 100;
            if(isNearBottom){
                messagesWrap.scrollTo({ top: messagesWrap.scrollHeight, behavior: 'smooth' });
            }
        }catch(e){ console.error('refreshChat render err', e); }
    }).catch(err=>console.error('Erreur refresh chat:', err));
}

// ======================
// Charger les lives
// ======================
fetch('get_live_list.php')
.then(res=>res.json())
.then(data=>{
    if(!data || data.length===0){
        liveFeed.innerHTML='<p style="color:white;text-align:center;">Aucun live en cours</p>';
        return;
    }
    liveFeed.innerHTML='';

    data.forEach(live=>{
        // build product cards (horizontal carousel) using shared renderer
        let productsHTML = buildProductsHTML(live.products || [], live);

        const liveDiv = document.createElement('div');
        liveDiv.className='live-video';
        liveDiv.innerHTML = `
            <video playsinline muted preload="auto" loop src="${live.video}"></video>
            <div class="live-persistent" id="live-persistent-${live.live_id}"></div>

            <div class="live-header overlay-top">
                <div class="left">
                    <div style="display:flex;gap:8px;align-items:center">
                        <div class="live-badge"><span class="dot"></span>LIVE</div>
                        <div class="title">${live.title}</div>
                    </div>
                    <div class="meta-row" style="display:flex;gap:8px;align-items:center;margin-top:6px">
                        <div class="meta-badge viewers" title="Spectateurs"><svg xmlns=\"http://www.w3.org/2000/svg\" viewBox=\"0 0 24 24\" width=\"14\" height=\"14\" aria-hidden=\"true\"><path fill=\"currentColor\" d=\"M12 5c-7 0-11 7-11 7s4 7 11 7 11-7 11-7-4-7-11-7zm0 11a4 4 0 1 1 0-8 4 4 0 0 1 0 8z\"/></svg> <span id=\"viewer-${live.live_id}\">${live.viewer_count}</span></div>
                        <div class="meta-badge messages" title="Messages"> <svg xmlns=\"http://www.w3.org/2000/svg\" viewBox=\"0 0 24 24\" width=\"14\" height=\"14\" aria-hidden=\"true\"><path fill=\"currentColor\" d=\"M20 2H4a2 2 0 0 0-2 2v14l4-2h14a2 2 0 0 0 2-2V4a2 2 0 0 0-2-2z\"/></svg> <span id=\"msg-count-${live.live_id}\">0</span></div>
                        <div class="meta-badge duration" title="Durée">⏱ <span id="duration-${live.live_id}">${Math.floor(live.duration_seconds/60)}m</span></div>
                        <div class="meta-badge pinned-info" id="pinned-${live.live_id}" style="display:none" title="Produit épinglé">🔥 <span class="pinned-name"></span> • €<span class="pinned-price"></span></div>
                    </div>
                    <div class="vendor">${live.vendor_name}</div>
                </div>
                <div class="right">
                    ${ (typeof IS_OWNER !== 'undefined' && IS_OWNER) ? '' : `<button class="btn-intervene" aria-label="Demander à intervenir" title="Demander à intervenir" onclick="requestToIntervene(${live.live_id}, this)">Demander à intervenir</button>` }
                    <div class="notify" id="notify-${live.live_id}" style="display:none;margin-left:8px;color:#ffd700;font-weight:700">• Nouveau</div>
                    <div class="actions">
                        <button class="icon-like btn-action" aria-pressed="false" aria-label="J'aime" title="J'aime" onclick="sendLiveLike(${live.live_id}, this)">
                            <svg class="icon-heart" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false"><path d="M12.1 21.35l-1.1-1.02C5.14 15.36 2 12.28 2 8.5 2 6 3.99 4 6.5 4c1.74 0 3.41.81 4.5 2.09C12.59 4.81 14.26 4 16 4 18.51 4 20.5 6 20.5 8.5c0 3.78-3.14 6.86-8.9 11.83l-1.5 1.02z"/></svg>
                        </button>
                        <button class="icon-share btn-action" aria-label="Partager" title="Partager" onclick="sendLiveShare(${live.live_id}, this)">
                            <svg class="icon-share-svg" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false"><path d="M18 16.08c-.76 0-1.44.3-1.96.77L8.91 12.7c.05-.23.09-.46.09-.7s-.04-.47-.09-.7l7-4.11A2.99 2.99 0 1 0 15 5a2.99 2.99 0 0 0 .91 2.08l-7 4.11A2.99 2.99 0 1 0 9 19a2.99 2.99 0 0 0 .91-2.08l7-4.11c.52.47 1.2.77 1.96.77A3 3 0 1 0 18 16.08z"/></svg>
                        </button>
                    </div>
                </div>
            </div>

                <div class="overlay products-overlay">
                    <div class="product-stats" id="product-stats-${live.live_id}">…</div>
                    <div class="products-carousel">${productsHTML}</div>
                </div>

            <div class="chat">
                <div class="chat-header">
                    <small class="chat-count" id="chat-count-${live.live_id}" style="opacity:0.7;font-size:12px;color:#ffd700">0 messages</small>
                </div>
                <div class="messages" id="messages-${live.live_id}"></div>
                <div class="chat-input-wrapper">
                    <textarea class="chat-input" rows="1" placeholder="<?php echo $isLoggedIn ? '💬 Votre message...' : '🔒 Connectez-vous pour chatter...'; ?>" <?php echo $isLoggedIn ? '' : 'readonly'; ?> onclick="if(!IS_LOGGED_IN){ showToast('info','Connectez-vous pour chatter'); }" onkeypress="if(event.key==='Enter' && !event.shiftKey && this.value.trim()){event.preventDefault();sendMessage(this, ${live.live_id});}" oninput="this.style.height='auto';this.style.height=Math.min(this.scrollHeight,120)+'px'"></textarea>
                    <button class="chat-send-btn" onclick="const input=this.previousElementSibling; if(input.value.trim()){sendMessage(input, ${live.live_id}); input.value=''; input.style.height='auto';}" <?php echo $isLoggedIn ? '' : 'disabled'; ?>>
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" width="20" height="20">
                            <path d="M2.01 21L23 12 2.01 3 2 10l15 2-15 2z"/>
                        </svg>
                    </button>
                </div>
            </div>
        `;

        // attach products data for mobile panel
        try{ liveDiv.__products = live.products || []; }catch(e){}
        // If current user is owner, first fetch count to update badge quickly, then load existing 'request_intervene' events
        try{
            if(typeof IS_OWNER !== 'undefined' && IS_OWNER){
                // fetch count excluding current owner
                fetch('get_live_event_count.php?live_id=' + encodeURIComponent(live.live_id) + '&event_action=request_intervene&exclude_cust=' + encodeURIComponent(CURRENT_CUST_ID), { credentials: 'same-origin' })
                .then(r=>r.json()).then(dc=>{
                    console.log('owner: get_live_event_count response', dc);
                    // Only update owner badge for the owner's live (avoid overwriting from other lives)
                    try{ if(dc && dc.success && Number(live.live_id) === Number(LIVE_ID)){ const badge = document.getElementById('intervene-badge'); const countLabel = document.getElementById('intervene-count'); console.log('owner: badge element', badge);
                                if(badge){ badge.textContent = dc.count; if(countLabel) countLabel.textContent = '('+dc.count+')'; if(dc.count>0){ const empty = document.getElementById('intervene-empty'); if(empty) empty.style.display='none'; } }
                                try{ updateInterveneSummary(); }catch(e){}
                            }
                    }catch(e){ console.error('owner: error updating badge', e); }
                }).catch((err)=>{ console.error('owner: get_live_event_count fetch err', err); }).finally(()=>{
                    // then fetch pending requests to populate the list (use dedicated endpoint so pending state survives reload)
                    fetch('../get_pending_requests.php?live_id=' + encodeURIComponent(live.live_id), { credentials: 'same-origin' })
                    .then(r=>r.json()).then(d=>{
                        console.log('owner: get_pending_requests response', d);
                            if(!d || !d.success) return;
                            // Only populate owner panel for owner's live
                            if(Number(live.live_id) !== Number(LIVE_ID)) return;
                            const evs = Array.isArray(d.pending) ? d.pending : [];
                            // set badge from pending count
                            try{ const badge = document.getElementById('intervene-badge'); const countLabel = document.getElementById('intervene-count'); if(badge){ badge.textContent = evs.length; if(countLabel) countLabel.textContent = '('+evs.length+')'; badge.style.display = 'inline-block'; if(evs.length>0){ const empty = document.getElementById('intervene-empty'); if(empty) empty.style.display='none'; } } }catch(e){}
                            evs.forEach(ev=>{
                            try{
                                let payload = {};
                                try{ payload = typeof ev.payload === 'string' ? JSON.parse(ev.payload) : (ev.payload || {}); }catch(e){ payload = { text: ev.payload }; }
                                const requesterId = ev.cust_id || payload.cust_id || payload.customer_id || '';
                                if(String(requesterId) === String(CURRENT_CUST_ID)) return;
                                let displayName = payload.name || payload.display_name || payload.cust_name || payload.customer_name || payload.from || '';
                                if(!displayName && payload.text){ const m = String(payload.text).match(/^(.+?)\s+demande/i); displayName = m ? m[1] : payload.text; }
                                if(!displayName) displayName = requesterId ? ('Utilisateur ' + requesterId) : 'Quelqu\'un';
                                addInterveneRequest({ id: ev.id || ('evt|'+Math.random()), live_id: live.live_id, cust_id: requesterId, name: displayName, ts: ev.created_at, text: payload.text || payload.message || '', photo: payload.photo || payload.avatar || payload.image || payload.profile_photo || '' });
                                try{ updateInterveneSummary(); }catch(e){}
                            }catch(e){}
                        });
                    }).catch(()=>{});
                });
            }
        }catch(e){}
        liveFeed.appendChild(liveDiv);
        // restore any persisted intervene request state and cooldown for this live (so reloads keep the pending state)
        try{ restoreInterveneState(live.live_id); }catch(e){ }
        try{ if(typeof restoreInterveneCooldown === 'function'){ restoreInterveneCooldown(live.live_id); } }catch(e){}
        try{ if(typeof restoreInterveneWaiting === 'function'){ restoreInterveneWaiting(live.live_id); } }catch(e){}
        // Product stats: display area size (px) and product count for this live
        try{
            const carousel = liveDiv.querySelector('.products-carousel');
            const statsId = 'product-stats-' + live.live_id;
            let statsEl = liveDiv.querySelector('#' + statsId);
            if(!statsEl){
                statsEl = document.createElement('div');
                statsEl.className = 'product-stats';
                statsEl.id = statsId;
                if(carousel && carousel.parentNode) carousel.parentNode.insertBefore(statsEl, carousel);
            }
            function updateProductStats(){
                try{
                    if(!carousel || !statsEl) return;
                    const count = carousel.querySelectorAll('.product-card').length || 0;
                    statsEl.textContent = `${count} produit${count>1?'s':''}`;
                }catch(e){ console.error('updateProductStats err', e); }
            }
            updateProductStats();
            window.addEventListener('resize', updateProductStats);
            const mo = new MutationObserver(()=> updateProductStats());
            if(carousel) mo.observe(carousel, { childList: true, subtree: true });
        }catch(e){ console.error('product-stats init err', e); }
        // initialize compact meta info: message count and pinned product display
        try{
            // message count
            const msgs = liveDiv.querySelector(`#messages-${live.live_id}`);
            const chatCountEl = liveDiv.querySelector(`#chat-count-${live.live_id}`);
            const msgCountEl = document.getElementById(`msg-count-${live.live_id}`);
            if(msgs && chatCountEl){ 
                const initial = msgs.children.length || 0; 
                chatCountEl.textContent = initial + (initial > 1 ? ' messages' : ' message');
                if(msgCountEl) msgCountEl.textContent = initial; 
            }
            // keep it reasonably updated (lightweight)
            setInterval(()=>{
                try{
                    const c = (liveDiv.querySelector(`#messages-${live.live_id}`) || {children:[]}).children.length || 0;
                    const el = document.getElementById(`msg-count-${live.live_id}`);
                    const cel = document.getElementById(`chat-count-${live.live_id}`);
                    if(el) el.textContent = c;
                    if(cel) cel.textContent = c + (c > 1 ? ' messages' : ' message');
                }catch(e){}
            }, 2500);

            // pinned product (show first pinned product if any)
            try{
                const pinned = (live.products || []).find(pp=> Number(pp.is_pinned) === 1);
                if(pinned){
                    const pinEl = document.getElementById(`pinned-${live.live_id}`);
                    if(pinEl){
                        const nameEl = pinEl.querySelector('.pinned-name');
                        const priceEl = pinEl.querySelector('.pinned-price');
                        if(nameEl) nameEl.textContent = pinned.p_name || pinned.name || '';
                        if(priceEl) priceEl.textContent = pinned.price_live || pinned.price || '';
                        pinEl.style.display = 'inline-flex';
                    }
                }
            }catch(e){}
        }catch(e){}
        // On mobile, move products carousel into the header's left column
        try{
            if(window.innerWidth <= 768){
                const leftCol = liveDiv.querySelector('.live-header .left');
                const productsCarousel = liveDiv.querySelector('.products-carousel');
                if(leftCol && productsCarousel){
                    const vendorEl = leftCol.querySelector('.vendor');
                    // insert carousel just AFTER the vendor name so boutique name stays above products
                    if(vendorEl && vendorEl.parentNode) vendorEl.parentNode.insertBefore(productsCarousel, vendorEl.nextSibling);
                    else leftCol.appendChild(productsCarousel);
                    // make carousel transparent and stacked vertically to avoid hiding the live video
                    productsCarousel.style.display = 'flex';
                    productsCarousel.style.flexDirection = 'column';
                    productsCarousel.style.gap = '8px';
                    productsCarousel.style.maxWidth = '100%';
                    productsCarousel.style.marginTop = '8px';
                    productsCarousel.style.background = 'transparent';
                    productsCarousel.style.padding = '0';
                    productsCarousel.style.alignItems = 'stretch';
                    productsCarousel.style.pointerEvents = 'auto';
                    // adjust product cards: full-width, minimal background (transparent), subtle border for legibility
                    Array.from(productsCarousel.querySelectorAll('.product-card')).forEach(pc=>{
                        try{
                            pc.style.width = '100%';
                            pc.style.minWidth = '100%';
                            pc.style.marginRight = '0';
                            pc.style.marginBottom = '8px';
                            pc.style.boxShadow = 'none';
                            pc.style.background = 'transparent';
                            pc.style.border = '1px solid rgba(255,255,255,0.06)';
                            pc.style.padding = '8px';
                        }catch(e){}
                    });
                }
            }
        }catch(e){}
        // Poll server for live events (likes/shares/buys/stock) to mirror them into chat/panel
        try{
            window.__lastLiveEventTs = window.__lastLiveEventTs || {};
            window.__seenLiveEvents = window.__seenLiveEvents || {};
            const liveIdForPoll = String(live.live_id);
            // initialize seen set
            window.__seenLiveEvents[liveIdForPoll] = window.__seenLiveEvents[liveIdForPoll] || new Set();
            // poll every 3s
            setInterval(()=>{
                try{
                    const last = window.__lastLiveEventTs[liveIdForPoll] || 0;
                    const q = '?live_id=' + encodeURIComponent(liveIdForPoll) + (last ? '&since=' + encodeURIComponent(last) : '');
                    fetch('get_live_events.php' + q, { credentials: 'same-origin' })
                    .then(r=>r.json()).then(data=>{
                        if(!data || !data.success) return;
                        const events = Array.isArray(data.events) ? data.events : [];
                        events.forEach(ev=>{
                            try{
                                const evId = ev.id || (ev.created_at + '|' + (ev.event_action||'') );
                                if(window.__seenLiveEvents[liveIdForPoll].has(evId)) return;
                                window.__seenLiveEvents[liveIdForPoll].add(evId);
                                // update last ts
                                try{ window.__lastLiveEventTs[liveIdForPoll] = Math.max(window.__lastLiveEventTs[liveIdForPoll]||0, Math.floor(new Date(ev.created_at).getTime()/1000)); }catch(e){}
                                // payload may be JSON string
                                let payload = {};
                                try{ payload = typeof ev.payload === 'string' ? JSON.parse(ev.payload) : (ev.payload || {}); }catch(e){ payload = { text: ev.payload }; }
                                // map known event_action values to friendly messages
                                let text = payload.text || payload.message || payload.msg || '';
                                try{
                                    const act = ev.event_action || (payload && payload.action) || '';
                                    if(!text){
                                        if(String(act) === 'intervention_waiting'){ text = payload.waiting_message || 'Le fournisseur a demandé de patienter.'; }
                                        else if(String(act) === 'intervention_refused'){ text = payload.waiting_message || 'Le fournisseur a refusé la demande.'; }
                                        else if(String(act) === 'intervene_response' || String(act) === 'accepted' || String(act) === 'accepted_by_seller'){ text = payload.original_text ? ('Le fournisseur a pris en charge la demande — ' + String(payload.original_text).slice(0,120)) : 'Le fournisseur a repris l\'échange.'; }
                                        else if(String(act) && !text) { text = String(act); }
                                    }
                                }catch(e){ }
                                // show in persistent panel and chat
                                try{ appendPersistentMessage(liveIdForPoll, { type: 'system', text: text, ts: Date.parse(ev.created_at) || Date.now() }); }catch(e){}
                                // Owner: if this is an intervene request, show in owner panel
                                try{
                                    if(typeof IS_OWNER !== 'undefined' && IS_OWNER && (ev.event_action === 'request_intervene' || (payload && payload.action === 'request_intervene'))){
                                        const reqId = ev.id || ('req|'+Math.random());
                                        const requesterId = ev.cust_id || (payload && (payload.cust_id||payload.customer_id)) ? (ev.cust_id || payload.cust_id || payload.customer_id) : '';
                                        let name = '';
                                        if(payload){ name = payload.name || payload.display_name || payload.cust_name || payload.from || payload.customer_name || ''; }
                                        if(!name && payload && payload.text){ const m = String(payload.text).match(/^(.+?)\s+demande/i); name = m ? m[1] : payload.text; }
                                        if(!name) name = requesterId ? ('Utilisateur ' + requesterId) : 'Quelqu\'un';
                                        addInterveneRequest({ id: reqId, live_id: live.live_id, cust_id: requesterId, name: name, ts: ev.created_at, text: payload && payload.text ? payload.text : text });
                                        try{ updateInterveneSummary(); }catch(e){}
                                    }
                                }catch(e){}
                                    // If this is an owner response targeted to the current client, handle waiting/refuse/accept differently
                                    try{
                                        const act = ev.event_action || (payload && payload.action) || (payload && payload.response) || '';
                                        const target = (payload && (payload.target_cust_id || (payload.response && payload.response.target_cust_id))) || (payload && payload.target) || null;

                                        // 1) Waiting: do not clear pending, show waiting UI to the requesting client
                                        if(String(act) === 'intervention_waiting' || String(act) === 'waiting' || (payload && (payload.response === 'waiting'))){
                                            try{
                                                if(target && String(target) === String(CURRENT_CUST_ID)){
                                                    const secs = Number(payload.waiting_seconds || payload.seconds || 300);
                                                    const msg = payload.waiting_message || payload.message || '';
                                                    try{ setInterveneWaiting(String(ev.live_id || liveIdForPoll), secs, msg); }catch(e){}
                                                    // do not clear pending; keep the owner's panel entry as-is so owner can later accept/refuse
                                                }
                                            }catch(e){ console.error('handle waiting err', e); }
                                        }
                                        // 2) Refused or accepted: clear pending and remove owner entry
                                        else if(String(act) === 'intervene_response' || String(act) === 'intervention_refused' || (payload && payload.response && (payload.response === 'rejected' || payload.response === 'refused' || payload.response === 'accept' || payload.response === 'accepted'))){
                                            if(target && String(target) === String(CURRENT_CUST_ID)){
                                                try{
                                                    // clear pending flag for this live
                                                    clearIntervenePending(liveIdForPoll);
                                                    // if the owner explicitly refused, start a 60s cooldown and show friendly message
                                                    const isRefused = (String(act) === 'intervention_refused') || (payload && (payload.response === 'rejected' || payload.response === 'refused' || payload.response === 'reject'));
                                                    if(isRefused){
                                                        // 🗑️ Supprimer le toast "Fournisseur connecté" s'il existe
                                                        if(typeof window.removeConnectionToast === 'function') {
                                                            window.removeConnectionToast();
                                                        }
                                                        try{ setInterveneCooldown(liveIdForPoll, 60, '⏳ Le vendeur est occupé.\nMerci de patienter et de réessayer.'); }catch(e){}
                                                    } else {
                                                        try{ showToast('success','Réponse reçue du propriétaire'); }catch(e){}
                                                    }
                                                    // remove corresponding entry from owner panel if present
                                                    try{
                                                        const list = document.getElementById('intervene-list');
                                                        console.info('attempting to remove intervene entry', { evId: ev.id, target: target, payload });
                                                        if(list){
                                                            const reqKey = ev.id || (payload && (payload.request_id || payload.requestId)) || null;
                                                            const byReq = reqKey ? list.querySelector(`.intervene-entry[data-req-id='${reqKey}']`) : null;
                                                            const byCust = target ? list.querySelector(`.intervene-entry[data-cust-id='${target}']`) : null;
                                                            console.info('remove lookup', { reqKey, byReqExists: !!byReq, byCustExists: !!byCust });
                                                            let node = byReq || byCust;
                                                            // Fallback: try matching entries by dataset.custId or inner text
                                                            if(!node){
                                                                const entries = Array.from(list.querySelectorAll('.intervene-entry'));
                                                                for(const e of entries){
                                                                    try{
                                                                        const dsCust = (e.dataset && (e.dataset.custId || e.dataset.custid || e.getAttribute('data-cust-id'))) || '';
                                                                        if(target && String(dsCust).trim() === String(target).trim()){
                                                                            node = e; break;
                                                                        }
                                                                        // also try matching by contained payload or name text
                                                                        const payloadEl = e.querySelector('.intervene-payload');
                                                                        if(payloadEl && payloadEl.textContent && payloadEl.textContent.indexOf((payload && payload.text) ? String(payload.text).slice(0,20) : '') !== -1){ node = e; break; }
                                                                    }catch(er){}
                                                                }
                                                                console.info('fallback lookup result', { found: !!node });
                                                            }
                                                            if(node){
                                                                console.info('removing intervene entry node', { reqId: node.getAttribute('data-req-id'), custId: node.getAttribute('data-cust-id') });
                                                                removeInterveneRequestByNode(node);
                                                            }
                                                            else {
                                                                console.warn('no intervene entry found to remove for', { evId: ev.id, target });
                                                            }
                                                        } else {
                                                            console.warn('intervene-list not found in DOM');
                                                        }
                                                    }catch(e){ console.error('error removing intervene entry', e); }
                                                }catch(e){}
                                            }
                                        }
                                    }catch(e){}
                                try{
                                    const messagesWrap = document.getElementById('messages-' + liveIdForPoll);
                                    if(messagesWrap){
                                        const div = document.createElement('div');
                                        div.className = 'message';
                                        const timeForChat = ev.created_at ? new Date(ev.created_at) : new Date();
                                        div.innerHTML = `<strong style="color:#ffd700">Système</strong> <em style="opacity:0.95">${escapeHtml(text)}</em> <span style="float:right;opacity:0.6">⏱ ${escapeHtml(formatTime(timeForChat))}</span>`;
                                        messagesWrap.appendChild(div);
                                        requestAnimationFrame(()=> div.classList.add('show'));
                                        messagesWrap.scrollTo({ top: messagesWrap.scrollHeight, behavior: 'smooth' });
                                    }
                                }catch(e){}
                                // floating bubble
                                try{ showLiveBubble(liveIdForPoll, { type: 'system', text: text, ts: Date.parse(ev.created_at) || Date.now() }); }catch(e){}
                            }catch(e){ console.error('process live event err', e); }
                        });
                    }).catch(()=>{});
                }catch(e){ }
            }, 3000);
        }catch(e){}
        // add chat hide/show controls (mobile) - per-live improved (per-live unhide button + visibility observer)
        try{
            const chatEl = liveDiv.querySelector('.chat');
            if(chatEl){
                const header = chatEl.querySelector('div');
                if(header){ header.style.display='flex'; header.style.justifyContent='space-between'; header.style.alignItems='center'; }
                const toggleBtn = document.createElement('button');
                toggleBtn.className = 'chat-toggle-btn';
                toggleBtn.setAttribute('aria-label', 'Masquer le chat');
                toggleBtn.setAttribute('title', 'Masquer le chat');
                toggleBtn.innerHTML = `
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" width="18" height="18">
                        <circle cx="12" cy="12" r="10" opacity="0.3"/>
                        <line x1="15" y1="9" x2="9" y2="15"/>
                        <line x1="9" y1="9" x2="15" y2="15"/>
                    </svg>
                `;
                if(header) header.appendChild(toggleBtn);

                // per-live unhide button (keeps DOM tidy and tied to this live only)
                let unhideBtn = document.getElementById('chat-unhide-' + live.live_id);
                if(!unhideBtn){
                    // Create a small floating "pill" for a more professional unhide control
                    unhideBtn = document.createElement('div');
                    unhideBtn.id = 'chat-unhide-' + live.live_id;
                    unhideBtn.className = 'chat-unhide-pill';
                    unhideBtn.setAttribute('role','button');
                    unhideBtn.dataset.liveId = String(live.live_id);
                    
                    unhideBtn.innerHTML = `
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="16" height="16" aria-hidden="true" focusable="false"><path fill="currentColor" d="M20 2H4a2 2 0 0 0-2 2v14l4-2h14a2 2 0 0 0 2-2V4a2 2 0 0 0-2-2z"/></svg>
                        <span class="cup-label">Afficher le chat</span>
                        <span class="cup-count" aria-hidden="true">0</span>
                    `;
                    document.body.appendChild(unhideBtn);
                }

                toggleBtn.addEventListener('click', ()=>{
                    chatEl.classList.add('chat-hidden');
                    try{ localStorage.setItem('chat_hidden_'+live.live_id, '1'); }catch(e){}
                    toggleBtn.style.display = 'none';
                    // show the unhide pill so user can reopen the chat
                    try{ unhideBtn.classList.add('visible'); }catch(e){}
                });

                unhideBtn.addEventListener('click', ()=>{
                    try{ chatEl.classList.remove('chat-hidden'); }catch(e){}
                    try{ localStorage.removeItem('chat_hidden_'+live.live_id); }catch(e){}
                    toggleBtn.style.display = '';
                    unhideBtn.classList.remove('visible');
                });

                try{
                    if(localStorage.getItem('chat_hidden_'+live.live_id) === '1'){
                        chatEl.classList.add('chat-hidden');
                        toggleBtn.style.display = 'none';
                        // leave unhide hidden until this live is visible (observer will show it)
                        unhideBtn.classList.remove('visible');
                    }
                }catch(e){}

                // Use IntersectionObserver to only show the unhide button when this live is in view
                try{
                    const io = new IntersectionObserver(entries=>{
                        entries.forEach(entry=>{
                            const isVisible = entry.isIntersecting && entry.intersectionRatio >= 0.45;
                            if(isVisible && chatEl.classList.contains('chat-hidden')){
                                // update small counter from the chat messages length
                                try{ const c = (liveDiv.querySelector(`#messages-${live.live_id}`) || {children:[]}).children.length || 0; const cc = unhideBtn.querySelector('.cup-count'); if(cc) cc.textContent = c; }catch(e){}
                                unhideBtn.classList.add('visible');
                            } else {
                                unhideBtn.classList.remove('visible');
                            }
                        });
                    },{ threshold: [0.45] });
                    io.observe(liveDiv);
                }catch(e){}
            }
        }catch(e){}
        // attach persistent panel toggle
        try{
            const panel = liveDiv.querySelector(`#live-persistent-${live.live_id}`);
            const toggle = liveDiv.querySelector(`#persist-toggle-${live.live_id}`);
            const storageKey = 'live_persistent_hidden_' + live.live_id;
            // restore previous state
            if(localStorage.getItem(storageKey) === '1'){ panel.classList.add('hidden'); if(toggle) toggle.textContent = 'Afficher'; }
            if(toggle){
                toggle.addEventListener('click', ()=>{
                    panel.classList.toggle('hidden');
                    const hiddenNow = panel.classList.contains('hidden');
                    toggle.textContent = hiddenNow ? 'Afficher' : 'Masquer';
                    try{ localStorage.setItem(storageKey, hiddenNow ? '1' : '0'); }catch(e){}
                });
            }
        }catch(e){/*noop*/}
        // Ensure persistent panel is visible by default for on-screen messages
        try{ const panelForce = liveDiv.querySelector(`#live-persistent-${live.live_id}`); if(panelForce) panelForce.classList.remove('hidden'); }catch(e){}

        if(<?php echo $isLoggedIn?'true':'false'; ?>){
            const chatBox=liveDiv.querySelector('.chat');
            setInterval(()=>refreshChat(live.live_id, chatBox),3000);
        }

        // create mobile product panel (prominent) if on small screen
        try{
            if(window.innerWidth <= 768 && Array.isArray(liveDiv.__products) && liveDiv.__products.length>0){
                const panelId = 'mobile-product-panel-'+live.live_id;
                if(document.getElementById(panelId)){
                    // already exists
                } else {
                    const panel = document.createElement('div'); panel.id = panelId; panel.className = 'mobile-product-panel';
                    panel.style.display = 'none';
                    document.body.appendChild(panel);
                    const products = liveDiv.__products.map(p=>({ product_id: p.product_id ?? p.live_product_id, name: p.p_name, price: p.price_live, stock: p.stock_live, image: (p.p_featured_photo?('../'+p.p_featured_photo):'') }));
                    let idx = 0;
                    function renderPanel(){
                        const cur = products[idx];
                        panel.innerHTML = `<div style="display:flex;align-items:center;gap:10px"><div class=\"mp-nav\"><button id=\"mp-prev-${live.live_id}\">‹</button></div><img src=\"${cur.image||'../assets/images/icons/kimrah.png'}\" alt=\"\"><div class=\"mp-info\"><div class=\"name\">${escapeHtml(cur.name||'Produit')}</div><div class=\"price\">€ ${escapeHtml(String(cur.price||'0.00'))}</div><div class=\"p-stock\">Stock: ${escapeHtml(String(cur.stock||'0'))}</div></div><div class=\"mp-actions\"><button id=\"mp-add-${live.live_id}\" style=\"background:#ff3b30;border:none;color:#fff;padding:8px 10px;border-radius:8px\">Ajouter</button><button id=\"mp-buy-${live.live_id}\" style=\"background:#1e90ff;border:none;color:#fff;padding:8px 10px;border-radius:8px\">Acheter</button></div><div class=\"mp-nav\"><button id=\"mp-next-${live.live_id}\">›</button></div></div>`;
                        panel.style.display = 'flex';
                        try{ document.getElementById('mp-prev-'+live.live_id).onclick = ()=>{ idx = (idx-1+products.length)%products.length; renderPanel(); }; document.getElementById('mp-next-'+live.live_id).onclick = ()=>{ idx = (idx+1)%products.length; renderPanel(); }; document.getElementById('mp-add-'+live.live_id).onclick = ()=>{ addToLiveCart({ liveId: live.live_id, productId: products[idx].product_id, variantId:'', priceSource:'live', name:products[idx].name, price:products[idx].price, image:products[idx].image, stock:products[idx].stock, qty:1 }); updateLiveCartBadge(); showToast('success','Produit ajouté au panier'); }; document.getElementById('mp-buy-'+live.live_id).onclick = ()=>{ addToLiveCart({ liveId: live.live_id, productId: products[idx].product_id, variantId:'', priceSource:'live', name:products[idx].name, price:products[idx].price, image:products[idx].image, stock:products[idx].stock, qty:1 }); updateLiveCartBadge(); openCheckoutModal(); }; }catch(e){}
                    }
                    renderPanel();
                }
            }
        }catch(e){}
    });

    // Immediate test message for first live (help debugging visibility)
    try{
        if(Array.isArray(data) && data.length>0){
            const lid = data[0].live_id;
            const testText = 'je suis prend jachette a 50 dollars';
            appendPersistentMessage(lid, { type: 'system', text: testText, ts: Date.now() });
            showLiveBubble(lid, { type: 'system', text: testText, ts: Date.now()+10 });
            console.log('Test persistent message injected for live', lid, testText);
        }
    }catch(e){ console.error('test message inject err', e); }

    // Owner: poll pending intervene requests periodically so new requests appear without reload
    try{
        if(typeof IS_OWNER !== 'undefined' && IS_OWNER && Number(LIVE_ID)){
            setInterval(()=>{
                fetch('../get_pending_requests.php?live_id=' + encodeURIComponent(LIVE_ID), { credentials: 'same-origin' })
                .then(r=>r.json()).then(d=>{
                    if(!d || !d.success) return;
                    const evs = Array.isArray(d.pending) ? d.pending : [];
                    try{ const badge = document.getElementById('intervene-badge'); const countLabel = document.getElementById('intervene-count'); if(badge){ badge.textContent = evs.length; if(countLabel) countLabel.textContent = '('+evs.length+')'; const empty = document.getElementById('intervene-empty'); if(evs.length>0 && empty) empty.style.display='none'; } }catch(e){}
                    evs.forEach(ev=>{
                        try{
                            let payload = {};
                            try{ payload = typeof ev.payload === 'string' ? JSON.parse(ev.payload) : (ev.payload || {}); }catch(e){ payload = { text: ev.payload }; }
                            const requesterId = ev.cust_id || payload.cust_id || payload.customer_id || '';
                            if(String(requesterId) === String(CURRENT_CUST_ID)) return;
                            let displayName = payload.name || payload.display_name || payload.cust_name || payload.customer_name || payload.from || '';
                            if(!displayName && payload.text){ const m = String(payload.text).match(/^(.+?)\s+demande/i); displayName = m ? m[1] : payload.text; }
                            if(!displayName) displayName = requesterId ? ('Utilisateur ' + requesterId) : 'Quelqu\'un';
                            addInterveneRequest({ id: ev.id || ('evt|'+Math.random()), live_id: LIVE_ID, cust_id: requesterId, name: displayName, ts: ev.created_at, text: payload.text || payload.message || '', photo: payload.photo || payload.avatar || payload.image || payload.profile_photo || '' });
                            try{ updateInterveneSummary(); }catch(e){}
                        }catch(e){}
                    });
                }).catch(()=>{});
            }, 3000);
        }
    }catch(e){ console.error('owner poll pending err', e); }

    // Ensure videos are muted/playsinline and attempt autoplay.
    // initialize videos and product carousel behaviour
    const videos = document.querySelectorAll('#liveFeed video');
    videos.forEach(v=>{
        v.muted = true;
        v.setAttribute('muted','');
        v.playsInline = true;
        v.setAttribute('playsinline','');
        v.preload = 'auto';
        v.loop = true;
        // Try to play, browsers may reject without a gesture; catch to avoid uncaught promise
        v.play().catch(()=>{});
    });

    // Use IntersectionObserver to play/pause when at least half-visible
    const observer = new IntersectionObserver((entries)=>{
        entries.forEach(entry=>{
            const vid = entry.target;
            if(entry.intersectionRatio >= 0.5){
                vid.play().catch(()=>{});
            } else {
                vid.pause();
            }
        });
    },{ threshold: [0.5] });

    videos.forEach(v=>observer.observe(v));

    // Demo helper: if URL contains ?demo=1, emit example persistent/chat messages
    (function(){
        try{
            const params = new URLSearchParams(location.search);
            if(params.get('demo') !== '1') return;
            // Use the first live on the page to demonstrate messages
            if(!Array.isArray(data) || data.length===0) return;
            const firstLive = data[0];
            const lid = firstLive.live_id;
            // small sequence of demo messages
            setTimeout(()=> appendPersistentMessage(lid, { type: 'system', text: 'Bienvenue au live démo — Messages visibles ici', ts: Date.now() }), 300);
            setTimeout(()=> showLiveBubble(lid, { type: 'chat', user: 'Alice', text: 'Salut tout le monde !', ts: Date.now()+400 }), 900);
            setTimeout(()=> showLiveBubble(lid, { type: 'chat', user: 'Bob', text: 'Je veux ce produit 🔥', ts: Date.now()+1200 }), 1600);
            setTimeout(()=> appendPersistentMessage(lid, { type: 'system', text: 'Offre limitée: -10% pendant le live', ts: Date.now()+2000 }), 2200);
        }catch(e){ console.error('demo init err', e); }
    })();

    // Polling: rafraîchir prix/stock/viewers toutes les 5s
    setInterval(()=>{
        fetch('get_live_list.php')
        .then(r=>r.json())
        .then(newData=>{
            if(!Array.isArray(newData)) return;
            // track per-product state to emit system messages once per change
            window.__productState = window.__productState || {};
            newData.forEach(lv=>{
                // update viewers
                const vEl = document.getElementById(`viewer-${lv.live_id}`);
                if(vEl) vEl.textContent = lv.viewer_count;
                // update start/duration
                const startEl = document.getElementById(`start-${lv.live_id}`);
                const durEl = document.getElementById(`duration-${lv.live_id}`);
                if(startEl && lv.started_at) startEl.textContent = lv.started_at;
                if(durEl && typeof lv.duration_seconds !== 'undefined') durEl.textContent = Math.floor(lv.duration_seconds/60) + 'm';
                // update products
                (lv.products||[]).forEach(p=>{
                            const prodId = p.product_id ?? p.live_product_id;
                            const priceEl = document.getElementById(`price-${lv.live_id}-${prodId}`);
                            const stockEl = document.getElementById(`stock-${lv.live_id}-${prodId}`);
                            if(priceEl) priceEl.textContent = p.price_live;
                            if(stockEl) stockEl.textContent = p.stock_live;
                            // pinned class toggle
                            const card = document.querySelector(`.product-card[data-live-id='${lv.live_id}'][data-product-id='${prodId}']`);
                    if(card){
                        if(p.is_pinned==1) card.classList.add('pinned'); else card.classList.remove('pinned');
                        // flash promo badge
                        if(p.is_flash==1) card.classList.add('promo'); else card.classList.remove('promo');
                        // popular badge when popularity high
                        if(p.popularity && p.popularity>70) card.classList.add('popular'); else card.classList.remove('popular');
                    }
                    try{
                        const key = `${lv.live_id}|${prodId}`;
                        const prev = window.__productState[key] || {};
                        // pinned detection
                        if(prev.is_pinned !== 1 && p.is_pinned==1){
                            // product just pinned
                            const pname = p.p_name || p.name || 'Produit';
                            appendPersistentMessage(lv.live_id, { type: 'system', text: `🔥 Produit épinglé: ${pname}`, ts: Date.now() });
                        }
                        // stock low detection (threshold 5)
                        const thresh = 5;
                        const prevStock = typeof prev.stock !== 'undefined' ? Number(prev.stock) : Infinity;
                        const nowStock = Number(p.stock_live || p.stock || 0);
                        if(nowStock <= thresh && (prevStock > thresh)){
                            const pname = p.p_name || p.name || 'Produit';
                            appendPersistentMessage(lv.live_id, { type: 'system', text: `⚠ Stock presque épuisé: ${pname} — ${nowStock} restants`, ts: Date.now() });
                        }
                        // save state
                        window.__productState[key] = { is_pinned: Number(p.is_pinned==1?1:0), stock: nowStock };
                        // Reconcile client-side live cart stock/qty so cart survives live refreshes
                        try{
                            window.__liveCart = window.__liveCart || [];
                            let changed = false;
                            window.__liveCart.forEach(ci=>{
                                if(String(ci.liveId) === String(lv.live_id) && String(ci.productId) === String(prodId)){
                                    const newStock = Number(nowStock);
                                    if(ci.stock !== newStock){ ci.stock = newStock; changed = true; }
                                    if(Number(ci.qty || 0) > newStock){
                                        ci.qty = Math.max(1, newStock);
                                        changed = true;
                                        try{ showToast('info', `${ci.name || 'Produit'}: quantité réduite au stock disponible`); }catch(e){}
                                    }
                                }
                            });
                            if(changed) updateLiveCartBadge();
                        }catch(e){}
                    }catch(e){}
                });

                // if new messages exist, mark notification (handled by refreshChat too)
                // noop here
            });
        }).catch(()=>{});
    },5000);

    // Periodic refresh to re-fetch the live product lists and update product carousels without reloading
    function refreshLiveProducts(){
        fetch('get_live_list.php')
        .then(r=>r.json())
        .then(newData=>{
            if(!Array.isArray(newData)) return;
            newData.forEach(lv=>{
                try{
                    const viewerEl = document.getElementById(`viewer-${lv.live_id}`);
                    if(!viewerEl) return;
                    const liveDiv = viewerEl.closest('.live-video');
                    if(!liveDiv) return;
                    const carousel = liveDiv.querySelector('.products-carousel');
                    if(!carousel) return;
                    const newHTML = buildProductsHTML(lv.products || [], lv);
                    // if server returned no products, show a friendly empty state
                    if(!newHTML || newHTML.trim() === ''){
                        if(carousel.innerHTML !== '<div class="no-products" style="color:#fff">Aucun produit disponible</div>'){
                            carousel.innerHTML = '<div class="no-products" style="color:#fff">Aucun produit disponible</div>';
                        }
                    } else {
                        if(carousel.innerHTML !== newHTML){
                            carousel.innerHTML = newHTML;
                            // when replacing product HTML, restore intervene button state for this live
                            try{ restoreInterveneState(lv.live_id); }catch(e){}
                            try{ if(typeof restoreInterveneCooldown === 'function'){ restoreInterveneCooldown(lv.live_id); } }catch(e){}
                        }
                    }
                }catch(e){ console.error('refreshLiveProducts err', e); }
            });
        }).catch(()=>{});
    }
    // Refresh every 8 seconds to pick up variant/stock/price/active changes
    setInterval(refreshLiveProducts, 8000);

    // Styling tweaks injected
        const style = document.createElement('style');
    style.textContent = `
        .overlay-top{position:absolute;left:10px;right:10px;top:10px;display:flex;justify-content:space-between;color:#fff;pointer-events:auto}
        .overlay-top .live-badge{background:rgba(255,0,0,0.9);padding:4px 8px;border-radius:12px;color:#fff;font-weight:bold;margin-right:10px;display:inline-flex;align-items:center}
        .overlay-top .dot{width:8px;height:8px;background:#fff;border-radius:50%;margin-right:6px}
        .overlay-top .title{font-size:18px;font-weight:700}
        .products-overlay{position:absolute;left:10px;bottom:20px;right:220px;background:linear-gradient(180deg, rgba(0,0,0,0.0), rgba(0,0,0,0.65));padding:10px;border-radius:8px}
        .products-carousel{display:flex;gap:8px;overflow-x:auto;padding-bottom:6px}
        .product-stats{display:inline-block;font-size:13px;font-weight:700;background:rgba(0,0,0,0.45);color:#fff;padding:6px 10px;border-radius:8px;margin-bottom:8px}
        .product-card{min-width:180px;background:rgba(255,255,255,0.06);padding:8px;border-radius:8px;color:#fff;position:relative}
        /* Desktop: slightly larger product thumbnail for better visibility */
        .product-card .pc-top img{ width:72px !important; height:72px !important; object-fit:cover; border-radius:8px !important; margin-right:10px; }
        .product-card.in-cart::after{content:'Dans le panier';position:absolute;right:8px;top:8px;background:#10b981;color:#fff;padding:4px 8px;border-radius:8px;font-size:12px;font-weight:700}
        .product-card.pinned{outline:2px solid gold}
        .product-card .p-name{font-weight:700}
        .product-card .p-price{color:#ffd700;font-size:16px}
        .product-card .p-actions{display:flex;gap:6px;margin-top:8px}
        .product-card .btn-add{background:#ff3b30;color:#fff;border:none;padding:6px;border-radius:5px}
        .product-card .btn-buy{background:#1e90ff;color:#fff;border:none;padding:6px;border-radius:5px}
        /* Professional like/share action styling */
        .actions{display:flex;gap:8px;align-items:center}
        .actions button{background:rgba(255,255,255,0.02);border:none;color:#fff;display:inline-flex;align-items:center;justify-content:center;padding:8px;border-radius:999px;cursor:pointer;width:44px;height:44px;transition:transform 160ms ease,background 160ms ease,box-shadow 160ms}
        .actions button svg{width:20px;height:20px;display:block}
        .actions button:focus{outline:0;box-shadow:0 6px 18px rgba(0,0,0,0.45),0 0 0 4px rgba(255,123,0,0.08)}
        .actions button:hover{background:rgba(255,255,255,0.04);transform:scale(1.06);box-shadow:0 8px 20px rgba(0,0,0,0.45)}
        .icon-like svg path{fill:rgba(255,255,255,0.95)}
        .icon-share svg path{fill:rgba(255,255,255,0.95)}
        /* Intervene request button */
        .btn-intervene{background:rgba(255,255,255,0.03);color:#fff;border:none;padding:6px 10px;border-radius:8px;font-weight:700;cursor:pointer;margin-right:10px;white-space:nowrap}
        .btn-intervene:active{transform:translateY(1px)}
        @media(max-width:520px){ .btn-intervene{padding:6px 8px;font-size:13px} }
        .icon-like.liked svg path{fill:#ff3b30}
        .icon-like.liked{animation:like-pop 360ms cubic-bezier(.2,.8,.2,1)}
        @keyframes like-pop{0%{transform:scale(.92)}50%{transform:scale(1.12)}100%{transform:scale(1)}}
        .chat{right:20px;top:100px;width:300px;background:rgba(0,0,0,0.6);padding:8px;border-radius:8px}
        .chat .message{border-bottom:1px dashed rgba(255,255,255,0.06);padding:6px 0}
        /* Floating professional "Afficher le chat" pill - Ultra stylisé */
        .chat-unhide-pill{
            position:fixed;
            left:16px;
            bottom:180px;
            z-index:2147483646;
            display:flex;
            align-items:center;
            gap:10px;
            padding:10px 18px;
            border-radius:999px;
            background:linear-gradient(135deg, rgba(15,15,15,0.92) 0%, rgba(25,25,25,0.88) 100%);
            color:rgba(255,255,255,0.95);
            backdrop-filter:blur(20px) saturate(180%);
            box-shadow:0 8px 32px rgba(0,0,0,0.7), 0 0 0 1px rgba(255,215,0,0.2), inset 0 1px 0 rgba(255,255,255,0.08);
            border:1px solid rgba(255,215,0,0.15);
            cursor:pointer;
            font-weight:600;
            font-size:13px;
            letter-spacing:0.3px;
            transform:translateY(12px) scale(.96);
            transition:all 300ms cubic-bezier(0.4, 0, 0.2, 1);
            opacity:0;
            pointer-events:none;
        }
        .chat-unhide-pill.visible{
            opacity:1;
            transform:translateY(0) scale(1);
            pointer-events:auto;
        }
        .chat-unhide-pill:hover{
            transform:translateY(-2px) scale(1.02);
            box-shadow:0 12px 48px rgba(255,215,0,0.25), 0 0 0 1px rgba(255,215,0,0.4), inset 0 1px 0 rgba(255,255,255,0.15);
            background:linear-gradient(135deg, rgba(255,215,0,0.15) 0%, rgba(255,165,0,0.12) 100%);
            border-color:rgba(255,215,0,0.4);
            color:#ffd700;
        }
        .chat-unhide-pill svg{
            width:20px;
            height:20px;
            color:#ffd700;
            flex-shrink:0;
            filter:drop-shadow(0 2px 4px rgba(255,215,0,0.3));
            transition:filter 0.3s ease;
        }
        .chat-unhide-pill:hover svg{
            filter:drop-shadow(0 2px 8px rgba(255,215,0,0.5));
        }
        .chat-unhide-pill .cup-label{
            color:inherit;
            font-weight:600;
            letter-spacing:0.3px;
            text-shadow:0 1px 2px rgba(0,0,0,0.2);
        }
        .chat-unhide-pill .cup-count{
            background:linear-gradient(135deg, #ffd700 0%, #ffed4e 100%);
            color:#000;
            padding:3px 8px;
            border-radius:999px;
            font-weight:800;
            font-size:11px;
            margin-left:4px;
            box-shadow:0 2px 8px rgba(255,215,0,0.4);
            min-width:20px;
            text-align:center;
        }
        .products-carousel img{display:inline-block}

        /* Floating bubbles removed: use persistent panel only */

        /* Persistent panel hidden - using chat only */
        .live-persistent{display:none !important}

        /* compact meta badges (viewers/messages/duration/pinned) */
        .meta-row{display:flex;gap:8px;align-items:center}
        .meta-badge{display:inline-flex;gap:6px;align-items:center;background:rgba(255,255,255,0.04);padding:4px 8px;border-radius:12px;font-size:12px;color:#fff}
        .meta-badge svg{color:#fff;opacity:0.95}
        .meta-badge .pinned-name{font-weight:700;margin-left:4px}

        /* Ensure chat input fits and doesn't overflow the chat box */
        .chat{ box-sizing:border-box; overflow:visible }
        .chat.chat-hidden{ display:none !important }
        .chat input{ box-sizing:border-box; width:100%; max-width:100%; }
        .chat .messages{ max-height:40vh; overflow:auto }


        /* promo/popular badges */
        .product-card.promo{box-shadow:0 0 0 2px rgba(255,69,0,0.12)}
        .product-card.promo::after{content:'FLASH';position:absolute;left:8px;top:8px;background:#ff3b30;color:#fff;padding:2px 6px;border-radius:4px;font-size:12px}
        .product-card.popular::after{content:'TOP';position:absolute;right:8px;top:8px;background:gold;color:#000;padding:2px 6px;border-radius:4px;font-size:12px}

        /* Mobile responsive */
        @media (max-width: 600px){
            #liveFeed{height:100vh}
            .products-overlay{left:0;right:0;bottom:0;padding:8px;border-radius:12px}
            .products-carousel{flex-wrap:nowrap;overflow-x:auto}
            .product-card{min-width:160px}
            .chat{left:8px;right:8px;top:auto;bottom:calc(70px + 20px);width:auto;max-height:28vh}
            .overlay-top{left:8px;right:8px;top:8px}
            .live-messages{top:40px;bottom:120px}
            /* hide duration badge on small screens to avoid large values like "966m" */
            .meta-badge.duration{display:none !important}
            /* Move persistent panel to top-left on small screens to avoid overlap with chat */
            /* push further down to avoid overlapping the boutique/vendor header */
            .live-persistent{left:8px;right:auto;bottom:auto;top:110px;width:calc(100% - 16px);max-height:35vh;overflow-y:auto;padding:6px}
            .live-persistent .persistent-msg{font-size:12px;padding:6px;margin-bottom:6px}
            /* On very small screens, show only the icon for the unhide pill */
            /* Style mobile pour le bouton Afficher le chat */
            .chat-unhide-pill{
                left:auto;
                right:12px;
                bottom:200px;
                padding:5px;
                width:34px;
                height:34px;
                border-radius:17px;
                justify-content:center;
                box-shadow:0 4px 16px rgba(0,0,0,0.5), 0 0 0 1px rgba(255,255,255,0.1);
            }
            .chat-unhide-pill .cup-label{display:none}
            .chat-unhide-pill svg{
                margin:0;
                width:14px;
                height:14px;
            }
            .chat-unhide-pill .cup-count{
                position:absolute;
                top:-2px;
                right:-2px;
                min-width:14px;
                height:14px;
                padding:0 3px;
                font-size:8px;
                line-height:14px;
                box-shadow:0 2px 6px rgba(255,215,0,0.4);
            }
        }
    `;
    document.head.appendChild(style);

    // Additional mobile-specific product-card styling for clearer visibility
    try{
        const mobileCardStyle = document.createElement('style');
        mobileCardStyle.textContent = `
            /* Compact mobile product-card: horizontal, minimal, professional */
            @media (max-width: 768px){
                .product-card{
                    display:flex !important;
                    flex-direction:row !important;
                    align-items:center !important;
                    gap:6px !important;
                    width:calc(100% - 20px) !important;
                    min-width:110px !important;
                    padding:6px 6px !important;
                    background:rgba(255,255,255,0.02) !important;
                    border-radius:10px !important;
                    box-shadow:none !important;
                    border:1px solid rgba(255,255,255,0.04) !important;
                    color:#fff !important;
                }

                .product-card img{ order:1 !important; width:8px !important; height:8px !important; object-fit:cover !important; border-radius:6px !important; flex:0 0 8px }

                .product-card .pc-top{ display:flex !important; gap:6px; align-items:center; flex:0 0 auto }

                .product-card .p-name{ order:2; font-size:9px !important; font-weight:700 !important; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; max-width:48vw; display:none !important }

                .product-card .p-meta{ order:3; display:flex; flex-direction:column; gap:1px; font-size:7px; color:#cbd5e1 }
                .product-card .p-price{ color:#ffd700; font-weight:700; font-size:8px }

                /* Actions: compact circular icon for add; hide buy to save space */
                .product-card .p-actions{ order:4; margin-left:auto; display:flex; gap:6px; align-items:center }
                .product-card .btn-add{ background:#ff3b30; color:#fff; border:none; width:18px; height:18px; padding:0; border-radius:50%; font-size:0; display:flex; align-items:center; justify-content:center; position:relative }
                .product-card .btn-add svg.icon-cart{ width:8px; height:8px; display:block; color:#fff }
                .product-card .btn-add[aria-label]{ position:relative }
                .product-card .btn-add .add-badge{ position:absolute; top:-4px; right:-4px; min-width:12px; height:12px; padding:0 3px; display:none; align-items:center; justify-content:center; background:#ffdd57; color:#000; border-radius:8px; font-size:8px; font-weight:700; line-height:12px }
                .product-card .btn-buy{ display:none !important }

                .product-card.in-cart::after{ right:8px; top:6px; font-size:11px }

                /* compact pinned badge */
                .product-card .pinned-badge{ display:inline-flex; align-items:center; justify-content:center; width:16px; height:16px; border-radius:4px; background:gold; color:#000; font-weight:800; font-size:10px; margin-left:6px }
                .product-card.pinned{ outline:none }

                .products-overlay{ left:8px; right:8px; bottom:8px; padding:6px; border-radius:10px }
                .products-carousel{ gap:8px; overflow-x:auto }
                /* slightly smaller meta icons for denser layout */
                .meta-badge svg{ width:11px; height:11px }
            }
        `;
        document.head.appendChild(mobileCardStyle);
    }catch(e){ console.error('inject mobile product-card styles err', e); }

    // Helper: escape for inline attribute (simple)
    function escapeHtml(str){
        return String(str).replace(/"/g,'&quot;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
    }

    // Modal / bottom-sheet for product quick actions
    let __liveModal = null;
    function ensureLiveModal(){
        if(__liveModal) return __liveModal;
        const modal = document.createElement('div');
        modal.id = 'live-modal';
        modal.style.position = 'fixed';
        modal.style.left = '0';
        modal.style.right = '0';
        modal.style.bottom = '0';
        modal.style.background = 'linear-gradient(180deg, rgba(0,0,0,0.9), rgba(0,0,0,0.95))';
        modal.style.color = '#fff';
        modal.style.padding = '16px';
        modal.style.borderTopLeftRadius = '12px';
        modal.style.borderTopRightRadius = '12px';
        modal.style.boxShadow = '0 -6px 30px rgba(0,0,0,0.6)';
        modal.style.transform = 'translateY(110%)';
        modal.style.transition = 'transform 280ms cubic-bezier(.2,.8,.2,1)';
        modal.style.zIndex = 99998;
        modal.style.maxHeight = '70vh';
        modal.style.overflow = 'auto';
        modal.innerHTML = `
            <div id="live-modal-close" style="text-align:right;margin-bottom:6px"><button style="background:transparent;border:none;color:#fff;font-size:20px">✕</button></div>
            <div id="live-modal-content"></div>
        `;
        document.body.appendChild(modal);
        modal.querySelector('#live-modal-close button').addEventListener('click', closeProductModal);
        __liveModal = modal;
        return modal;
    }

    // -----------------------------
    // Floating live-cart UI + drawer
    // -----------------------------
    // Persist live cart to localStorage so it survives live refreshes
    function saveLiveCartToStorage(){ try{ localStorage.setItem('liveCart_v1', JSON.stringify(window.__liveCart || [])); }catch(e){} }
    function loadLiveCartFromStorage(){ try{ const raw = localStorage.getItem('liveCart_v1'); if(!raw) return null; const arr = JSON.parse(raw); if(!Array.isArray(arr)) return null; return arr; }catch(e){ return null; } }
    window.__liveCart = loadLiveCartFromStorage() || window.__liveCart || [];
    function ensureLiveCartUI(){
        if(document.getElementById('live-cart-float')) return;
        // floating button
        const btn = document.createElement('div');
        btn.id = 'live-cart-float';
        btn.style.position = 'fixed';
        btn.style.right = '16px';
        btn.style.bottom = '16px';
        btn.style.zIndex = 2147483646;
        btn.style.cursor = 'pointer';
        btn.style.display = 'flex';
        btn.style.alignItems = 'center';
        btn.style.justifyContent = 'center';
        btn.style.width = '40px';
        btn.style.height = '40px';
        btn.style.borderRadius = '20px';
        btn.style.background = 'linear-gradient(90deg,#ff7a00,#ff3b30)';
        btn.style.boxShadow = '0 5px 14px rgba(0,0,0,0.34)';
        btn.innerHTML = `<div style="position:relative;display:flex;align-items:center;justify-content:center;color:#fff;font-size:16px"><svg xmlns=\"http://www.w3.org/2000/svg\" viewBox=\"0 0 24 24\" width=\"16\" height=\"16\" aria-hidden=\"true\" focusable=\"false\"><path fill=\"currentColor\" d=\"M7 4h-2l-1 2H2v2h1l3 9h10l3-7H9.42L8.7 6H7V4zm2 16a2 2 0 1 0 0-4 2 2 0 0 0 0 4zm8 0a2 2 0 1 0 0-4 2 2 0 0 0 0 4z\"/></svg><span id='live-cart-badge' style='position:absolute;top:-5px;right:-5px;background:#ffdd57;color:#000;border-radius:10px;padding:0 4px;font-size:10px;height:16px;line-height:16px;display:none;min-width:16px;text-align:center;font-weight:700'>0</span></div>`;
        document.body.appendChild(btn);
        btn.addEventListener('click', openLiveCart);

        // drawer overlay
        const drawer = document.createElement('div');
        drawer.id = 'live-cart-drawer';
        drawer.style.position = 'fixed';
        drawer.style.right = '0';
        drawer.style.top = '0';
        drawer.style.height = '100%';
        drawer.style.width = '380px';
        drawer.style.maxWidth = '90%';
        drawer.style.background = 'linear-gradient(180deg, rgba(10,10,10,0.98), rgba(0,0,0,0.98))';
        drawer.style.zIndex = 2147483647;
        drawer.style.transform = 'translateX(100%)';
        drawer.style.transition = 'transform 320ms cubic-bezier(.2,.8,.2,1)';
        drawer.style.boxShadow = '-8px 0 30px rgba(0,0,0,0.6)';
        drawer.style.color = '#fff';
        drawer.style.padding = '16px';
        drawer.innerHTML = `
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px">
                <div style="font-weight:800">Panier live</div>
                <div style="display:flex;gap:8px;align-items:center"><button id="live-cart-close" style="background:transparent;border:none;color:#fff;font-size:20px">✕</button></div>
            </div>
            <div id="live-cart-items" style="overflow:auto;max-height:70vh;padding-right:6px"></div>
            <div style="margin-top:12px;display:flex;justify-content:space-between;align-items:center">
                <div style="font-weight:700">Total:</div>
                <div id="live-cart-total">€0.00</div>
            </div>
            <div style="margin-top:12px"><button id="live-cart-checkout" style="width:100%;padding:10px;border-radius:8px;border:none;background:#ffd700;color:#000;font-weight:700">Ouvrir panier / Commander</button></div>
        `;
        document.body.appendChild(drawer);
        document.getElementById('live-cart-close').addEventListener('click', closeLiveCart);
        document.getElementById('live-cart-checkout').addEventListener('click', (e)=>{ e.preventDefault(); openCheckoutModal(); });
        updateLiveCartBadge();
    }

    // -----------------------------
    // In-live checkout modal (keeps user on the live page)
    // -----------------------------
    let __liveCheckoutModal = null;
    function ensureCheckoutModal(){
        if(__liveCheckoutModal) return __liveCheckoutModal;
        const modal = document.createElement('div');
        modal.id = 'live-checkout-modal';
        modal.style.position = 'fixed';
        modal.style.left = '0';
        modal.style.right = '0';
        modal.style.top = '0';
        modal.style.bottom = '0';
        modal.style.display = 'flex';
        modal.style.alignItems = 'center';
        modal.style.justifyContent = 'center';
        modal.style.background = 'rgba(0,0,0,0.6)';
        modal.style.zIndex = 2147483650;
        modal.innerHTML = `
            <div id="live-checkout-card" style="width:420px;max-width:95%;background:#0b0b0b;border-radius:10px;padding:16px;color:#fff;box-shadow:0 12px 40px rgba(0,0,0,0.6);">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px">
                    <div style="font-weight:800">Commander (Panier live)</div>
                    <div><button id="live-checkout-close" style="background:transparent;border:none;color:#fff;font-size:20px">✕</button></div>
                </div>
                <div id="live-checkout-items" style="max-height:55vh;overflow:auto;padding-right:6px;margin-bottom:12px"></div>
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px"><div style="font-weight:700">Total:</div><div id="live-checkout-total">€0.00</div></div>
                <div style="display:flex;gap:8px"><button id="live-checkout-pay" style="flex:1;padding:10px;border-radius:8px;border:none;background:#ff7a00;color:#fff;font-weight:700">Payer maintenant</button><button id="live-checkout-to-cart" style="flex:1;padding:10px;border-radius:8px;border:1px solid #444;background:transparent;color:#fff">Ouvrir panier complet</button></div>
                <div id="live-checkout-status" style="margin-top:10px;color:#ccc;font-size:13px"></div>
            </div>
        `;
        document.body.appendChild(modal);
        modal.querySelector('#live-checkout-close').addEventListener('click', closeCheckoutModal);
        modal.querySelector('#live-checkout-to-cart').addEventListener('click', ()=>{ window.location.href = '../cart.php'; });
        modal.querySelector('#live-checkout-pay').addEventListener('click', handleCheckout);
        __liveCheckoutModal = modal;
        return modal;
    }

    function openCheckoutModal(){ const modal = ensureCheckoutModal(); const itemsWrap = modal.querySelector('#live-checkout-items'); itemsWrap.innerHTML = ''; let total=0; (window.__liveCart||[]).forEach(it=>{ const row = document.createElement('div'); row.style.display='flex'; row.style.gap='10px'; row.style.alignItems='center'; row.style.padding='8px 0'; row.style.borderBottom='1px solid rgba(255,255,255,0.04)'; row.innerHTML = `<div style="flex:1"><div style="font-weight:700">${escapeHtml(it.name||'Produit')}</div><div style="color:#ffd700">€ ${escapeHtml(String(it.price||'0.00'))} × ${escapeHtml(String(it.qty||1))}</div><div style="font-size:12px;opacity:0.8">Stock: ${escapeHtml(String(it.stock||'0'))}</div></div>`; itemsWrap.appendChild(row); total += (Number(it.price||0) * Number(it.qty||1)); }); modal.querySelector('#live-checkout-total').textContent = '€' + (total.toFixed(2)); modal.style.display = 'flex'; }

    function closeCheckoutModal(){ if(!__liveCheckoutModal) return; __liveCheckoutModal.style.display = 'none'; __liveCheckoutModal.querySelector('#live-checkout-status').textContent=''; }

    function handleCheckout(){ const status = __liveCheckoutModal.querySelector('#live-checkout-status'); if(!window.__liveCart || window.__liveCart.length===0){ showToast('error','Panier vide'); return; } status.textContent = 'Traitement de la commande...';
        // Send cart payload to quick_purchase endpoint - server should handle cart purchase; fallback: show success locally
        try{
            const payload = { cart: window.__liveCart, cust_id: CURRENT_CUST_ID || null };
            fetch('quick_purchase.php', { method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify(payload) })
            .then(r=>r.json())
            .then(resp=>{
                status.textContent = '';
                if(resp && (resp.success || resp.status==='success')){
                    showToast('success','✅ Commande effectuée — Merci !');
                    // optionally clear live cart
                    window.__liveCart = [];
                    updateLiveCartBadge();
                    setTimeout(()=> closeCheckoutModal(),1200);
                } else {
                    showToast('error', resp && resp.error ? resp.error : (resp && resp.message ? resp.message : 'Erreur commande')); 
                }
            }).catch(err=>{ status.textContent=''; console.error('checkout err', err); showToast('error','Erreur réseau lors du paiement'); });
        }catch(e){ status.textContent=''; console.error('handleCheckout', e); showToast('error','Erreur interne'); }
    }

    function openLiveCart(){ ensureLiveCartUI(); document.getElementById('live-cart-drawer').style.transform = 'translateX(0%)'; }
    function closeLiveCart(){ const d=document.getElementById('live-cart-drawer'); if(d) d.style.transform='translateX(100%)'; }

    function updateLiveCartBadge(){ ensureLiveCartUI(); const b = document.getElementById('live-cart-badge'); const count = window.__liveCart.reduce((s,i)=>s + (i.qty||1), 0); if(b){ if(count>0){ b.style.display='inline-block'; b.textContent = count; } else b.style.display='none'; } saveLiveCartToStorage(); renderLiveCart(); }

    // Initialize UI from persisted cart (if any)
    try{ updateLiveCartBadge(); }catch(e){}

    function renderLiveCart(){ const wrap = document.getElementById('live-cart-items'); if(!wrap) return; wrap.innerHTML=''; let total=0; window.__liveCart.forEach((item, idx)=>{
        const row = document.createElement('div'); row.style.display='flex'; row.style.gap='10px'; row.style.alignItems='center'; row.style.padding='8px 0'; row.style.borderBottom='1px solid rgba(255,255,255,0.04)';
        const img = document.createElement('img'); img.src = item.image || '../assets/images/icons/kimrah.png'; img.style.width='52px'; img.style.height='52px'; img.style.objectFit='cover'; img.style.borderRadius='6px';
        const info = document.createElement('div'); info.style.flex='1'; info.innerHTML = `<div style="font-weight:700">${escapeHtml(item.name||'Produit')}</div><div style="color:#ffd700">€ ${escapeHtml(String(item.price||'0.00'))}</div><div style="font-size:12px;opacity:0.8">Stock: ${escapeHtml(String(item.stock||'0'))}</div><div style="font-size:12px;color:#9bd;margin-top:6px">Déjà dans votre panier</div>`;
        const qtyWrap = document.createElement('div'); qtyWrap.style.display='flex'; qtyWrap.style.flexDirection='column'; qtyWrap.style.alignItems='flex-end';
        const currentQty = Number(item.qty||1);
        const maxStock = Number(item.stock||0);
        const disableInc = currentQty >= maxStock;
        const disableDec = currentQty <= 1;
        qtyWrap.innerHTML = `<div style="display:flex;gap:6px;align-items:center"><button data-idx="${idx}" class="live-cart-dec" style="background:transparent;border:none;color:#fff" ${disableDec? 'disabled':''}>−</button><span id="live-cart-qty-${idx}">${currentQty}</span><button data-idx="${idx}" class="live-cart-inc" style="background:transparent;border:none;color:#fff" ${disableInc? 'disabled':''}>+</button></div><button data-idx="${idx}" class="live-cart-remove" style="margin-top:6px;background:transparent;border:none;color:#ff6b6b">Supprimer</button>`;
        row.appendChild(img); row.appendChild(info); row.appendChild(qtyWrap); wrap.appendChild(row);
        total += (Number(item.price||0) * Number(item.qty||1));
    });
    document.getElementById('live-cart-total').textContent = '€' + (total.toFixed(2));
    // mark product cards in the live UI as in-cart
    try{ markProductsInCart(); }catch(e){}
    // attach events
    Array.from(document.getElementsByClassName('live-cart-inc')).forEach(el=> el.addEventListener('click', (ev)=>{ const i=Number(ev.currentTarget.dataset.idx); changeLiveCartQty(i, (window.__liveCart[i].qty||1)+1); }));
    Array.from(document.getElementsByClassName('live-cart-dec')).forEach(el=> el.addEventListener('click', (ev)=>{ const i=Number(ev.currentTarget.dataset.idx); changeLiveCartQty(i, Math.max(1, (window.__liveCart[i].qty||1)-1)); }));
    Array.from(document.getElementsByClassName('live-cart-remove')).forEach(el=> el.addEventListener('click', (ev)=>{ const i=Number(ev.currentTarget.dataset.idx); removeLiveCartItem(i); }));
    }

    function addToLiveCart(item){ // item: { liveId, productId, name, price, image, stock, qty }
        try{
            window.__liveCart = window.__liveCart || [];
            const variant = item.variantId || item.variant_id || '';
            const priceSource = item.priceSource || item.price_source || 'site';
            const key = `${item.liveId}|${item.productId}|${variant}|${priceSource}`;
            const exist = window.__liveCart.find(i=> (
                String(i.liveId) === String(item.liveId) &&
                String(i.productId) === String(item.productId) &&
                String(i.variantId || i.variant_id || '') === String(variant) &&
                String(i.priceSource || i.price_source || 'site') === String(priceSource)
            ));
            const avail = Number(item.stock || 0);
            const want = Number(item.qty || 1);
            if(exist){
                const current = Number(exist.qty || 0);
                const canAdd = Math.max(0, avail - current);
                if(canAdd <= 0){ showToast('error', 'Quantité maximale en stock atteinte'); return; }
                const addQty = Math.min(canAdd, want);
                exist.qty = current + addQty;
                if(addQty < want) showToast('info', 'Quantité limitée par le stock disponible');
            } else {
                const addQty = Math.min(avail, want);
                if(addQty <= 0){ showToast('error', 'Produit en rupture de stock'); return; }
                window.__liveCart.push({ liveId: item.liveId, productId: item.productId, variantId: variant, priceSource: priceSource, name: item.name||'', price: item.price||0, image: item.image||'', stock: avail, qty: addQty });
                if(addQty < want) showToast('info', 'Quantité limitée par le stock disponible');
            }
            updateLiveCartBadge();
        }catch(e){ console.error('addToLiveCart err', e); }
    }

    function markProductsInCart(){
        try{
            // clear previous markers
            document.querySelectorAll('.product-card.in-cart').forEach(el=> el.classList.remove('in-cart'));
            // hide previous badges
            document.querySelectorAll('.product-card .btn-add .add-badge').forEach(b=>{ try{ b.style.display='none'; b.textContent='0'; }catch(e){} });
            (window.__liveCart||[]).forEach(ci=>{
                try{
                    const sel = `.product-card[data-live-id='${ci.liveId}'][data-product-id='${ci.productId}']`;
                    const card = document.querySelector(sel);
                    if(card) card.classList.add('in-cart');
                    if(card){
                        try{
                            const btn = card.querySelector('.btn-add');
                            if(btn){
                                const badge = btn.querySelector('.add-badge');
                                if(badge){ badge.textContent = String(ci.qty||1); badge.style.display = 'inline-flex'; }
                            }
                        }catch(e){}
                    }
                }catch(e){}
            });
        }catch(e){ console.error('markProductsInCart err', e); }
    }

    function changeLiveCartQty(index, qty){ try{ if(!window.__liveCart[index]) return; const item = window.__liveCart[index]; const maxStock = Number(item.stock||0); const newQty = Math.max(1, Number(qty||1)); if(newQty > maxStock){ showToast('error','Impossible: dépasse le stock disponible'); item.qty = maxStock; } else { item.qty = newQty; } updateLiveCartBadge(); // optional server update
        try{ fetch('../ajax_update_cart.php', { method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify({ action: 'update_qty', id: item.productId, qty: item.qty }) }).catch(()=>{}); }catch(e){}
    }catch(e){}
    }

    function removeLiveCartItem(index){ try{ const item = window.__liveCart[index]; if(!item) return; window.__liveCart.splice(index,1); updateLiveCartBadge(); try{ fetch('../ajax_update_cart.php', { method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify({ action: 'remove', id: item.productId }) }).catch(()=>{}); }catch(e){} }catch(e){ console.error('removeLiveCartItem', e); } }


    async function openProductModal(liveProductId, liveId, buyNow){
        // Try to find product card by variant id, product id or fallback to live_product_id
        let card = document.querySelector(`.product-card[data-live-id='${liveId}'][data-variant-id='${liveProductId}']`);
        if(!card) card = document.querySelector(`.product-card[data-live-id='${liveId}'][data-product-id='${liveProductId}']`);
        if(!card) card = document.querySelector(`.product-card[data-live-id='${liveId}'][data-live-product-id='${liveProductId}']`);
        // Fallback: try to find any matching card ignoring live-id (some renderers may omit live-id)
        if(!card){
            card = document.querySelector(`.product-card[data-variant-id='${liveProductId}']`) || document.querySelector(`.product-card[data-product-id='${liveProductId}']`) || document.querySelector(`.product-card[data-live-product-id='${liveProductId}']`);
        }
        // Final fallback: fetch current live list and search items for a matching id
        if(!card){
            try{
                console.warn('openProductModal: initial card lookup failed, fetching live list for fallback');
                const resp = await fetch('get_live_list.php');
                const list = await resp.json();
                let found = null;
                if(Array.isArray(list)){
                    for(const lv of list){
                        for(const p of (lv.products||[])){
                            if(String(p.variant_id||p.id||p.variantId||'') === String(liveProductId) || String(p.product_id||'') === String(liveProductId) || String(p.live_product_id||'') === String(liveProductId)){
                                found = { product: p, live: lv };
                                break;
                            }
                        }
                        if(found) break;
                    }
                }
                if(found){
                    // create a temporary in-DOM card so existing modal logic can use dataset attributes
                    const tmp = document.createElement('div'); tmp.className='product-card';
                    tmp.dataset.liveId = String(found.live.live_id || liveId);
                    tmp.dataset.productId = String(found.product.product_id || found.product.live_product_id || '');
                    tmp.dataset.liveProductId = String(found.product.live_product_id || '');
                    if(found.product.variant_id) tmp.dataset.variantId = String(found.product.variant_id);
                    tmp.dataset.name = found.product.p_name || found.product.name || '';
                    tmp.dataset.price = found.product.price_live || found.product.price || '';
                    tmp.dataset.stock = found.product.stock_live || found.product.stock || 0;
                    tmp.dataset.image = found.product.p_featured_photo ? ('../'+found.product.p_featured_photo) : '';
                    // attach to body temporarily (hidden)
                    tmp.style.display='none'; document.body.appendChild(tmp);
                    card = tmp;
                }
            }catch(e){ console.error('openProductModal fallback err', e); }
        }
        if(!card){ showToast('error','Produit introuvable dans l\'interface.'); return; }
        const name = card.dataset.name || card.querySelector('.p-name')?.textContent || '';
        const price = card.dataset.price || card.querySelector('.p-price span')?.textContent || '';
        const stock = parseInt(card.dataset.stock||card.querySelector('.p-stock span')?.textContent||'0');
        const image = card.dataset.image || '';

        const modal = ensureLiveModal();
        const content = modal.querySelector('#live-modal-content');
        // initial modal skeleton with variants placeholder and a hidden selectedVariant field
        content.innerHTML = `
            <div style="display:flex;gap:12px;align-items:flex-start;margin-bottom:8px">
                ${image?`<img src="${image}" alt="" style="width:180px;height:120px;object-fit:cover;border-radius:8px">`:''}
                <div style="flex:1">
                    <div style="font-size:18px;font-weight:700">${escapeHtml(name)}</div>
                    <div style="color:#ffd700;margin-top:4px">€ <span id="modal-price">${price}</span></div>
                    <div style="margin-top:4px">Stock: <span id="modal-stock">${stock}</span></div>
                    <div style="font-size:12px;color:#ccc;margin-top:6px">Live: <strong>${escapeHtml(document.querySelector('.title')?.textContent||'')}</strong></div>
                </div>
            </div>
            <div style="margin-top:8px">
                <label style="display:block;margin-bottom:6px">Quantité</label>
                <input id="modal-qty" type="number" value="1" min="1" max="${stock}" style="width:100px;padding:6px;border-radius:6px;border:none;background:#111;color:#fff">
            </div>
            <div id="modal-variants" style="margin-top:8px;display:none"></div>
            <input type="hidden" id="modal-selected-variant" value="">
            <div style="display:flex;gap:8px;margin-top:12px">
                <button id="modal-add" disabled style="flex:1;padding:10px;border-radius:8px;border:none;background:#ff3b30;color:#fff;opacity:0.6">Ajouter au panier</button>
                <button id="modal-buy" disabled style="flex:1;padding:10px;border-radius:8px;border:none;background:#1e90ff;color:#fff;opacity:0.6">Acheter maintenant</button>
            </div>
            <div id="modal-status" style="margin-top:10px;color:#ccc;font-size:13px"></div>
        `;

        // store identifiers on the modal for fallback use by action handlers
        try{
            modal.dataset.cardProductId = card.dataset.productId || card.dataset.product_id || '';
            modal.dataset.cardLiveProductId = card.dataset.liveProductId || card.dataset.live_product_id || '';
            modal.dataset.cardVariantId = existingVariant || card.dataset.variantId || card.dataset.variant_id || '';
        }catch(e){}
        // attach actions
        modal.querySelector('#modal-add').onclick = ()=>{ doAddToCartFromModal(liveProductId, liveId); };
        modal.querySelector('#modal-buy').onclick = ()=>{ doBuyNowFromModal(liveProductId, liveId); };

        // show modal
        requestAnimationFrame(()=>{ modal.style.transform = 'translateY(0%)'; });

        // If this card is a variant card (has data-variant-id), preselect that variant
        const existingVariant = card.dataset.variantId || card.dataset.variant_id || '';
        const liveProductIdField = card.dataset.liveProductId || card.dataset.live_product_id || card.dataset.liveProductId || '';
        // If we have a live_product_id, try to fetch all variants for this live product so user can choose
        if(liveProductIdField){
            fetch(`ajax_get_live_variants.php?live_product_id=${encodeURIComponent(liveProductIdField)}`)
            .then(r=>r.json())
            .then(data=>{
                console.debug('ajax_get_live_variants response', data);
                try{
                    const variantsWrap = modal.querySelector('#modal-variants');
                    if(!data || !Array.isArray(data.variants) || data.variants.length===0){
                        // no variants: if we had an existingVariant, enable buttons; else enable by default
                        const addBtn = modal.querySelector('#modal-add');
                        const buyBtn = modal.querySelector('#modal-buy');
                        if(existingVariant){ modal.querySelector('#modal-selected-variant').value = existingVariant; if(addBtn){ addBtn.disabled=false; buyBtn.disabled=false; addBtn.style.opacity=1; buyBtn.style.opacity=1; } }
                        else { if(addBtn){ addBtn.disabled=false; buyBtn.disabled=false; addBtn.style.opacity=1; buyBtn.style.opacity=1; } }
                        return;
                    }
                    // render chips for each variant (color + size) and hook click handlers
                    variantsWrap.style.display = 'block';
                    variantsWrap.innerHTML = '<div style="font-weight:700;margin-bottom:6px">Choisir la variante</div>';
                    const list = document.createElement('div'); list.style.display='flex'; list.style.flexWrap='wrap'; list.style.gap='8px';
                    data.variants.forEach(v=>{
                        const chip = document.createElement('button');
                        chip.type='button';
                        chip.className='variant-chip';
                        chip.style.padding='8px 10px';
                        chip.style.borderRadius='10px';
                        chip.style.border='1px solid rgba(255,255,255,0.06)';
                        chip.style.background='rgba(255,255,255,0.02)';
                        chip.style.color='#fff';
                        chip.style.cursor='pointer';
                        chip.style.display='inline-flex';
                        chip.style.alignItems='center';
                        chip.style.gap='8px';
                        chip.dataset.variantId = v.variant_id;
                        chip.dataset.price = v.price_live;
                        chip.dataset.stock = v.stock_live;
                        chip.innerHTML = `${v.color_name?('<span style="display:inline-block;width:14px;height:14px;border-radius:4px;background:'+escapeHtml(v.color_code||'#ccc')+';border:1px solid rgba(0,0,0,0.1)"></span>') : ''} <span style="font-weight:700">${escapeHtml(v.color_name||'')}</span> ${v.size_name?('<span style="opacity:0.85;margin-left:6px">'+escapeHtml(v.size_name)+'</span>') : ''} <span style="margin-left:8px;color:#ffd700">€${escapeHtml(String(v.price_live||''))}</span>`;
                        chip.addEventListener('click', function(){
                            // deselect previous
                            Array.from(list.querySelectorAll('.variant-chip')).forEach(c=>{ c.style.boxShadow=''; c.style.outline=''; c.style.background='rgba(255,255,255,0.02)'; });
                            this.style.background='linear-gradient(90deg, rgba(255,59,48,0.12), rgba(255,59,48,0.06))';
                            this.style.boxShadow='0 6px 18px rgba(0,0,0,0.4)';
                            // set selected variant id
                            modal.querySelector('#modal-selected-variant').value = this.dataset.variantId;
                            // update price & stock
                            const priceEl = modal.querySelector('#modal-price'); if(priceEl) priceEl.textContent = this.dataset.price;
                            const stockEl = modal.querySelector('#modal-stock'); if(stockEl) stockEl.textContent = this.dataset.stock;
                            // enable buttons
                            const addBtn = modal.querySelector('#modal-add'); const buyBtn = modal.querySelector('#modal-buy');
                            if(addBtn){ addBtn.disabled = false; addBtn.style.opacity = 1; }
                            if(buyBtn){ buyBtn.disabled = false; buyBtn.style.opacity = 1; }
                        });
                        list.appendChild(chip);
                    });
                    variantsWrap.appendChild(list);
                    // if existingVariant matches one of them, auto-select
                    if(existingVariant){ const auto = list.querySelector(`[data-variant-id='${existingVariant}']`); if(auto) auto.click(); }
                }catch(e){ console.error('render variants err', e); }
            }).catch(err=>{
                console.error('fetch variants err', err);
            });
        } else {
            // no live_product id — enable buttons so product can be added
            const addBtn = modal.querySelector('#modal-add'); const buyBtn = modal.querySelector('#modal-buy'); if(addBtn){ addBtn.disabled=false; addBtn.style.opacity=1; } if(buyBtn){ buyBtn.disabled=false; buyBtn.style.opacity=1; }
        }
    }

    function closeProductModal(){
        if(!__liveModal) return; __liveModal.style.transform = 'translateY(110%)';
        setTimeout(()=>{ if(__liveModal) __liveModal.querySelector('#live-modal-content').innerHTML=''; },300);
    }

    function doAddToCartFromModal(liveProductId, liveId){
        const qty = parseInt(document.getElementById('modal-qty').value||1);
        if(qty<=0){ showToast('error','Quantité invalide'); return; }
        // If variants are shown, require a selection
        try{
            const variantsWrap = __liveModal ? __liveModal.querySelector('#modal-variants') : null;
            if(variantsWrap && variantsWrap.style.display !== 'none'){
                const sel = document.getElementById('modal-selected-variant');
                if(!sel || !sel.value){ showToast('info','Veuillez sélectionner une variante'); return; }
            }
        }catch(e){}
        // client-side stock validation: prevent sending if requested qty exceeds displayed stock
        try{
            const card = document.querySelector(`.product-card[data-live-id='${liveId}'][data-variant-id='${liveProductId}']`) || document.querySelector(`.product-card[data-live-id='${liveId}'][data-product-id='${liveProductId}']`) || document.querySelector(`.product-card[data-live-id='${liveId}'][data-live-product-id='${liveProductId}']`);
            const available = Number(card ? (card.dataset.stock || card.querySelector('.p-stock span')?.textContent || 0) : (document.getElementById('modal-stock') ? document.getElementById('modal-stock').textContent : 0));
            if(Number(qty) > Number(available)){
                showToast('error', 'Quantité demandée dépasse le stock disponible');
                return;
            }
        }catch(e){}
        const form = new FormData();
        form.append('form_add_to_cart','1');
        // detect selected variant in modal first, otherwise fallback to card dataset or modal-stored ids
        const selectedVariant = document.getElementById('modal-selected-variant') ? document.getElementById('modal-selected-variant').value : '';
        let card = document.querySelector(`.product-card[data-variant-id='${liveProductId}']`) || document.querySelector(`.product-card[data-product-id='${liveProductId}']`) || document.querySelector(`.product-card[data-live-product-id='${liveProductId}']`);
        let variantId = selectedVariant || (card ? (card.dataset.variantId || card.dataset.variant_id) : null);
        let liveProductIdField = card ? (card.dataset.liveProductId || card.dataset.live_product_id || card.dataset.liveProductId) : null;
        let productIdField = card ? (card.dataset.productId || card.dataset.product_id) : null;
        // fallback to modal dataset when card not present
        try{
            if((!liveProductIdField || liveProductIdField === '') && __liveModal && __liveModal.dataset.cardLiveProductId){ liveProductIdField = __liveModal.dataset.cardLiveProductId || null; }
            if((!productIdField || productIdField === '') && __liveModal && __liveModal.dataset.cardProductId){ productIdField = __liveModal.dataset.cardProductId || null; }
            if((!variantId || variantId === '') && __liveModal && __liveModal.dataset.cardVariantId){ variantId = __liveModal.dataset.cardVariantId || null; }
        }catch(e){}
        if(liveProductIdField) form.append('id', liveProductIdField); else form.append('id', liveProductId);
        if(selectedVariant) form.append('variant_id', selectedVariant); else if(variantId) form.append('variant_id', variantId);
        if(productIdField) form.append('product_id', productIdField);
        form.append('p_qty', qty);
        const boutique = document.querySelector(`#viewer-${liveId}`)?.closest('.live-video')?.querySelector('.vendor')?.textContent || '';
        form.append('boutique', boutique);
        // include live context so server can record live events
        if(liveId) form.append('live_id', liveId);

        const status = __liveModal.querySelector('#modal-status');
        status.textContent = 'Ajout en cours...';

        console.log('doAddToCartFromModal: sending', liveProductId, liveId, qty);
        fetch('../add_to_cart_ajax.php',{ method:'POST', body: form })
        .then(r=>r.text())
        .then(text=>{
            let resp = null;
            try{ resp = JSON.parse(text); }catch(e){ console.warn('doAddToCartFromModal: non-json response', text); resp = { status: 'error', message: 'Réponse serveur invalide' }; }
            if(resp && resp.status === 'success'){
                // update UI
                const stockEl = document.getElementById(`stock-${liveId}-${liveProductId}`);
                if(stockEl){ let s = parseInt(stockEl.textContent||'0'); if(!isNaN(s)) stockEl.textContent = Math.max(0, s-qty); }
                const cartCountEl = document.getElementById('cart-count'); if(cartCountEl && resp.cart_count!==undefined) cartCountEl.textContent = resp.cart_count;
                sendAnalytics('add_to_cart',{ live_id: liveId, live_product_id: liveProductId, qty: qty });
                status.textContent = '';
                showToast('success', resp.message || '✅ Produit ajouté au panier');
                try{
                    const card = document.querySelector(`.product-card[data-live-id='${liveId}'][data-product-id='${liveProductId}']`) || document.querySelector(`.product-card[data-live-id='${liveId}'][data-live-product-id='${liveProductId}']`);
                    const pname = card ? (card.dataset.name || card.querySelector('.p-name')?.textContent || '') : '';
                    const actor = (IS_LOGGED_IN && CURRENT_CUST_NAME) ? CURRENT_CUST_NAME : 'Quelqu\'un';
                    const text = `${actor} a ajouté ${pname ? pname : 'un produit'} au panier`;
                    showLiveBubble(liveId, { type: 'system', text: text });
                    // Also add to client-side live cart so floating cart UI updates immediately
                    try{
                        const priceRaw = card ? (card.dataset.price || card.querySelector('.p-price span')?.textContent || '') : '';
                        const price = parseFloat(String(priceRaw).replace(/[^0-9\-,\.]/g,'').replace(',','.')) || 0;
                        const image = card ? (card.dataset.image || card.querySelector('img')?.src || '') : '';
                        const stock = card ? (Number(card.dataset.stock || card.querySelector('.p-stock span')?.textContent || 0) || 0) : 0;
                        const variant = card ? (card.dataset.variantId || card.dataset.variant_id || '') : '';
                        addToLiveCart({ liveId: liveId, productId: liveProductId, variantId: variant, priceSource: 'live', name: pname, price: price, image: image, stock: stock, qty: qty });
                    }catch(e){}
                }catch(e){}
            } else {
                status.textContent = '';
                const msg = resp?.message || 'Erreur serveur';
                if(msg.toLowerCase().includes('déjà dans') || msg.toLowerCase().includes('deja dans')){
                    try{
                        console.debug('doAddToCartFromModal: server says already in cart', { liveId, liveProductId: liveProductId, msg });
                        const card = document.querySelector(`.product-card[data-live-id='${liveId}'][data-product-id='${liveProductId}']`) || document.querySelector(`.product-card[data-live-id='${liveId}'][data-live-product-id='${liveProductId}']`);
                        const variant = card ? (card.dataset.variantId || card.dataset.variant_id || '') : '';
                        const priceSource = card ? (card.dataset.priceSource || card.dataset.price_source || 'live') : 'live';
                        const mem = (window.__liveCart || []);
                        const persisted = (function(){ try{ const raw = localStorage.getItem('liveCart_v1'); return raw ? JSON.parse(raw) : []; }catch(e){ return []; } })();
                        const memExists = Array.isArray(mem) && mem.some(ci=> (
                            String(ci.liveId) === String(liveId) &&
                            String(ci.productId) === String(liveProductId) &&
                            String(ci.variantId || ci.variant_id || '') === String(variant) &&
                            String(ci.priceSource || ci.price_source || 'site') === String(priceSource)
                        ));
                        const persistedItem = Array.isArray(persisted) ? persisted.find(ci=> (
                            String(ci.liveId) === String(liveId) &&
                            String(ci.productId) === String(liveProductId) &&
                            String(ci.variantId || ci.variant_id || '') === String(variant) &&
                            String(ci.priceSource || ci.price_source || 'site') === String(priceSource)
                        )) : null;

                        if(memExists){
                            showToast('info','Produit déjà dans le panier live.');
                        } else if(persistedItem){
                            try{ const imp = Object.assign({}, persistedItem); if(!imp.stock || Number(imp.stock)<=0) imp.stock=999; if(!imp.qty||Number(imp.qty)<=0) imp.qty=1; console.debug('doAddToCartFromModal: importing persisted', imp); addToLiveCart(imp); try{ updateLiveCartBadge(); setTimeout(()=>{ try{ openLiveCart(); }catch(e){} },250); }catch(e){} showToast('info','Panier live synchronisé depuis le stockage local.'); }catch(e){ console.error('doAddToCartFromModal import persisted err', e); }
                        } else {
                            try{
                                fetch('mini_cart.php', { credentials: 'same-origin' }).then(r=>r.text()).then(html=>{
                                    try{
                                        const found = html.indexOf(`data-id=\"${liveProductId}\"`) !== -1 || html.indexOf(`product.php?id=${liveProductId}`) !== -1 || html.indexOf(`data-id='${liveProductId}'`) !== -1;
                                        if(found){
                                            // import as site line
                                            const pname = card ? (card.dataset.name || card.querySelector('.p-name')?.textContent || '') : '';
                                            const priceRaw = card ? (card.dataset.price || card.querySelector('.p-price span')?.textContent || '') : '';
                                            const price = parseFloat(String(priceRaw).replace(/[^0-9\-,\.]/g,'').replace(',','.')) || 0;
                                            const image = card ? (card.dataset.image || card.querySelector('img')?.src || '') : '';
                                            const stock = card ? (Number(card.dataset.stock || card.querySelector('.p-stock span')?.textContent || 0) || 0) : 999;
                                            try{ addToLiveCart({ liveId: liveId, productId: liveProductId, variantId: variant, priceSource: 'site', name: pname, price: price, image: image, stock: stock, qty: 1 }); }catch(e){ console.error('doAddToCartFromModal add from mini_cart err', e); }
                                            try{ updateLiveCartBadge(); setTimeout(()=>{ try{ openLiveCart(); }catch(e){} },250); }catch(e){}
                                            showToast('info', 'Ce produit est déjà dans votre panier (synchronisé depuis la session).');
                                        } else {
                                            const pname = card ? (card.dataset.name || card.querySelector('.p-name')?.textContent || '') : '';
                                            const priceRaw = card ? (card.dataset.price || card.querySelector('.p-price span')?.textContent || '') : '';
                                            const price = parseFloat(String(priceRaw).replace(/[^0-9\-,\.]/g,'').replace(',','.')) || 0;
                                            const image = card ? (card.dataset.image || card.querySelector('img')?.src || '') : '';
                                            const stock = card ? (Number(card.dataset.stock || card.querySelector('.p-stock span')?.textContent || 0) || 0) : 999;
                                            const item = { liveId: liveId, productId: liveProductId, variantId: variant, priceSource: 'live', name: pname, price: price, image: image, stock: stock, qty: 1 };
                                            console.debug('doAddToCartFromModal fallback addToLiveCart', item);
                                            addToLiveCart(item);
                                            try{ updateLiveCartBadge(); setTimeout(()=>{ try{ openLiveCart(); }catch(e){} },250); }catch(e){}
                                            showToast('info','Produit ajouté au panier (ajout local).');
                                        }
                                    }catch(e){ console.error('doAddToCartFromModal parse mini_cart err', e); }
                                }).catch(e=>{ console.error('doAddToCartFromModal fetch mini_cart err', e); });
                            }catch(e){ console.error('doAddToCartFromModal verify mini_cart err', e); }
                        }
                    }catch(e){ console.error('doAddToCartFromModal already-in-cart handling err', e); }
                } else {
                    showToast('error', msg);
                }
            }
        }).catch(err=>{ status.textContent=''; console.error('doAddToCartFromModal error', err); showToast('error','Impossible de contacter le serveur'); });
    }

    function doBuyNowFromModal(liveProductId, liveId){
        // First add to cart, then open quick purchase mini-checkout
        const qty = parseInt(document.getElementById('modal-qty').value||1);
        if(qty<=0){ showToast('error','Quantité invalide'); return; }
        // If variants are shown, require a selection
        try{
            const variantsWrap = __liveModal ? __liveModal.querySelector('#modal-variants') : null;
            if(variantsWrap && variantsWrap.style.display !== 'none'){
                const sel = document.getElementById('modal-selected-variant');
                if(!sel || !sel.value){ showToast('info','Veuillez sélectionner une variante'); return; }
            }
        }catch(e){}
        // client-side stock validation for buy now
        try{
            const card = document.querySelector(`.product-card[data-live-id='${liveId}'][data-variant-id='${liveProductId}']`) || document.querySelector(`.product-card[data-live-id='${liveId}'][data-product-id='${liveProductId}']`) || document.querySelector(`.product-card[data-live-id='${liveId}'][data-live-product-id='${liveProductId}']`);
            const available = Number(card ? (card.dataset.stock || card.querySelector('.p-stock span')?.textContent || 0) : (document.getElementById('modal-stock') ? document.getElementById('modal-stock').textContent : 0));
            if(Number(qty) > Number(available)){
                showToast('error', 'Quantité demandée dépasse le stock disponible');
                return;
            }
        }catch(e){}
        const selectedVariant = document.getElementById('modal-selected-variant') ? document.getElementById('modal-selected-variant').value : '';
        const payload = { live_product_id: liveProductId, qty: qty, cust_id: CURRENT_CUST_ID, live_id: liveId };
        if(selectedVariant) payload.variant_id = selectedVariant;
        const status = __liveModal.querySelector('#modal-status');
        status.textContent = 'Préparation du paiement...';
        fetch('quick_purchase.php', { method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify(payload) })
        .then(r=>r.json())
        .then(resp=>{
            status.textContent = '';
            if(resp && resp.success){
                sendAnalytics('quick_purchase',{ live_id: liveId, live_product_id: liveProductId, qty: qty });
                // show confirmation mini-checkout
                showToast('success','✅ Paiement effectué — Merci !');
                // auto-close modal after short delay
                setTimeout(()=>closeProductModal(),1200);
            } else {
                showToast('error', resp && resp.error ? resp.error : 'Erreur paiement');
            }
        }).catch(err=>{ status.textContent=''; showToast('error','Erreur paiement (réseau)'); });
    }

    // Expose modal functions globally for inline onclick handlers
    window.openProductModal = openProductModal;
    window.doAddToCartFromModal = doAddToCartFromModal;
    window.doBuyNowFromModal = doBuyNowFromModal;
})
.catch(err=>{
    console.error('Erreur fetch live list:', err);
    liveFeed.innerHTML='<p style="color:red;text-align:center;">Erreur chargement lives</p>';
});
</script>

<script>
// End live button handler (owner only)
document.addEventListener('DOMContentLoaded', function(){
    try{
        if(typeof IS_OWNER !== 'undefined' && IS_OWNER){
            var btn = document.getElementById('end-live-btn');
            if(!btn) return;
            btn.addEventListener('click', function(){
                if(!confirm('Terminer le live ? Cette action arr etera la diffusion.')) return;
                btn.disabled = true; btn.textContent = 'Terminaison...';
                var body = 'live_id=' + encodeURIComponent(LIVE_ID) + '&seller_id=' + encodeURIComponent(SELLER_ID);
                fetch('end_live.php', { method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'}, body: body })
                .then(function(r){ return r.json(); })
                .then(function(resp){
                    if(resp && resp.ok){
                        alert('Live terminé.');
                        window.location.href = '../boutique/admin_fin/create_live.php?live_ended=1';
                    } else {
                        alert((resp && resp.error) ? resp.error : 'Erreur lors de la terminaison');
                        btn.disabled = false; btn.textContent = 'Terminer le live';
                    }
                }).catch(function(){ alert('Erreur réseau.'); btn.disabled=false; btn.textContent='Terminer le live'; });
            });
        }
    }catch(e){console.error(e)}
});

// End intervention button handlers
document.addEventListener('DOMContentLoaded', function(){
    try{
        const endBtn = document.getElementById('end-intervention-btn');
        if(endBtn){
            endBtn.addEventListener('click', async function(){
                if(!confirm('Terminer l\'intervention ?')) return;
                endBtn.disabled = true; endBtn.textContent = 'Terminaison...';
                // 1. Notifier le serveur (event intervention_ended)
                await endInterventionFlow();
                // 2. Fermer WebRTC côté fournisseur
                if(window.peerConnection) {
                    window.peerConnection.close();
                    window.peerConnection = null;
                    console.log('✅ WebRTC fournisseur fermée (bouton)');
                }
                // 3. Stopper tous les flux locaux
                if(window.localStream) {
                    window.localStream.getTracks().forEach(track => track.stop());
                    window.localStream = null;
                    console.log('🛑 Streams fournisseur fermés (bouton)');
                }
                // 4. Déconnecter LiveKit
                if(typeof disconnectProviderLiveKit === 'function'){
                    await disconnectProviderLiveKit();
                }
                // 5. Nettoyer l'état
                if(typeof clearActiveIntervention === 'function'){
                    clearActiveIntervention();
                }
                endBtn.disabled = false; endBtn.textContent = 'Terminer l\'intervention';
            });
        }
        const clientBtn = document.getElementById('client-end-intervention-btn');
        if(clientBtn){
            clientBtn.addEventListener('click', async function(){
                console.log('🔴 CLIENT TERMINATE BUTTON CLICKED');
                
                if(!confirm('Terminer votre intervention ?')) return;
                clientBtn.disabled = true; clientBtn.textContent = 'Terminaison...';
                
                console.log('✅ Confirmation reçue - Appel endIntervention()');
                console.log('   typeof endIntervention:', typeof endIntervention);
                console.log('   window.LiveVideoSystem:', window.LiveVideoSystem);
                
                // Utiliser Simple WebRTC
                if(typeof endIntervention === 'function'){
                    console.log('📞 Appel endIntervention()...');
                    try {
                        await endIntervention();
                        console.log('✅ endIntervention() complétée');
                    } catch(e) {
                        console.error('❌ Erreur endIntervention:', e);
                    }
                } else {
                    console.log('⚠️ endIntervention pas trouvée, fallback...');
                    try {
                        if(typeof endInterventionFlow === 'function') {
                            await endInterventionFlow();
                        }
                        if(typeof disconnectClientLiveKit === 'function') {
                            await disconnectClientLiveKit();
                        }
                        if(typeof clearActiveIntervention === 'function') {
                            clearActiveIntervention();
                        }
                    } catch(e) {
                        console.error('❌ Erreur fallback:', e);
                    }
                }
                clientBtn.disabled = false; clientBtn.textContent = 'Terminer mon intervention';
            });
        }
        const startBtn = document.getElementById('client-start-intervention-btn');
        if(startBtn){
            startBtn.addEventListener('click', async function(){
                startBtn.disabled = true; startBtn.textContent = 'Activation...';
                console.log('🚀 Utilisation Simple WebRTC pour le client');
                
                try{
                    const liveId = (window._activeIntervention && window._activeIntervention.liveId) ? window._activeIntervention.liveId : LIVE_ID;
                    const sessionId = window._clientLiveKitSessionId || (window._activeIntervention && window._activeIntervention.sessionId);
                    
                    if(!sessionId){
                        console.error('❌ Session ID manquant');
                        alert('Erreur: Session ID manquant. Veuillez redemander une intervention.');
                        startBtn.disabled = false;
                        startBtn.textContent = 'Activer caméra/micro';
                        return;
                    }
                    
                    // Utiliser Simple WebRTC au lieu de LiveKit
                    if(typeof clientStartIntervention === 'function'){
                        const ok = await clientStartIntervention(liveId, sessionId);
                        if(ok){
                            startBtn.textContent = '✅ Caméra activée';
                            setTimeout(() => {
                                hideClientStartButton();
                            }, 2000);
                        }else{
                            startBtn.disabled = false;
                            startBtn.textContent = 'Activer caméra/micro';
                        }
                    }else{
                        console.error('❌ clientStartIntervention non disponible');
                        startBtn.disabled = false;
                        startBtn.textContent = 'Activer caméra/micro';
                    }
                }catch(e){
                    console.error('❌ Erreur:', e);
                    startBtn.disabled = false;
                    startBtn.textContent = 'Activer caméra/micro';
                }
            });
        }
    }catch(e){ console.error(e); }
    
    // START CLIENT EVENT POLLING
    try{
        if(IS_LOGGED_IN && CURRENT_CUST_ID && LIVE_ID > 0){
            console.log('🔄 Starting client event polling for CURRENT_CUST_ID:', CURRENT_CUST_ID, 'LIVE_ID:', LIVE_ID);
            window.clientPollingStarted = true;
            setInterval(async ()=>{
                try{
                    const evs = await fetchClientEvents(LIVE_ID, CURRENT_CUST_ID);
                    if(!Array.isArray(evs)) return;
                    
                    evs.forEach(ev=>{
                        try{
                            const act = ev.action || ev.event || ev.event_action || ev.type || '';
                            if(String(act) === 'intervention_accepted' 
                            || String(act) === 'accepted' || String(act) === 'accepted_by_seller'){
                                console.log('✅ Provider accepted - clearing waiting UI and starting live');
                                console.log('📊 Event data:', ev);
                                const liveId = ev.live_id || LIVE_ID;
                                clearInterveneWaiting(String(liveId));
                                localStorage.removeItem(`intervene_waiting_cleared_${liveId}`);

                                let payloadObj = {};
                                try{
                                    const rawPayload = ev.payload || ev.event_data || ev.data || null;
                                    payloadObj = typeof rawPayload === 'string' ? (JSON.parse(rawPayload) || {}) : (rawPayload || {});
                                }catch(e){ payloadObj = {}; }
                                const targetCustId = String(payloadObj.target_cust_id || payloadObj.client_id || payloadObj.cust_id || '');
                                const currentCustId = String(CURRENT_CUST_ID || '');

                                try{ 
                                    showLiveBubble(liveId, { 
                                        type: 'system', 
                                        text: '✅ Le fournisseur a accepté la demande.\nLe live d’intervention commence.' 
                                    }); 
                                }catch(e){}

                                try{
                                    console.log('🔧 Setting active intervention for live_id:', liveId, 'targetCustId:', targetCustId);
                                    setActiveIntervention(liveId, targetCustId || currentCustId);
                                    
                                    // CRITIQUE: Extraire le session_id du payload
                                    const sessionId = payloadObj.session_id || null;
                                    if(!sessionId){
                                        console.error('❌ Session ID manquant dans le payload!');
                                        showToast('error', 'Erreur: Session ID manquant');
                                        return;
                                    }
                                    
                                    console.log('✅ Session ID extrait:', sessionId);
                                    
                                    // Stocker globalement pour référence
                                    window.LiveVideoSystem.session_id = sessionId;
                                    window.LiveVideoSystem.live_id = liveId;
                                    window.LiveVideoSystem.user_id = currentCustId;

                                    // Ce client est-il celui qui a demandé l'intervention?
                                    if(targetCustId && currentCustId === targetCustId){
                                        console.log('📞 CLIENT: Connexion automatique à la vidéo...');
                                        // Le client reçoit l'acceptation - pas besoin de redemander
                                        // Son système WebRTC attend déjà la réponse du provider
                                        
                                        // 🔥 PAS DE TOAST - L'utilisateur voit déjà la vidéo, pas besoin de message
                                        console.log('✅ Connexion établie - Vidéo affichée directement');
                                    } else {
                                        console.log('📺 VIEWER: Observateur du live');
                                        // C'est un observateur, pas le participant direct
                                    }
                                }catch(e){ console.error('livekit connect err', e); }
                            }
                        }catch(e){ console.error('client poll event process err', e); }
                    });
                }catch(e){ console.error('client poll loop err', e); }
            }, 4000);
        } else {
            console.warn('⚠️ Client polling not started - conditions not met:', {IS_LOGGED_IN, CURRENT_CUST_ID, LIVE_ID});
        }
    }catch(e){ console.error('client polling setup err', e); }
    
    // ⭐ POLLING POUR LES SPECTATEURS - Afficher les interventions en cours
    try {
        // Si l'utilisateur est connecté ET n'est PAS le propriétaire du live
        console.log('🔍 Check conditions polling spectateurs:', {
            IS_LOGGED_IN, 
            IS_OWNER, 
            LIVE_ID,
            CURRENT_CUST_ID,
            condition: IS_LOGGED_IN && !IS_OWNER && LIVE_ID > 0
        });
        
        if(IS_LOGGED_IN && !IS_OWNER && LIVE_ID > 0) {
            console.log('✅ 👁️ Démarrage du polling spectateurs pour voir les interventions');
            
            // Variable pour stocker l'intervention en cours d'affichage
            let currentDisplayedIntervention = null;
            
            setInterval(async () => {
                try {
                    console.log('🔄 Poll spectateur - Récupération des interventions...');
                    
                    // Récupérer les interventions actives
                    const response = await fetch('../livekite/get_intervention_broadcast.php');
                    
                    console.log('📡 Response status:', response.status, response.statusText);
                    
                    const data = await response.json();
                    
                    console.log('📦 Data reçue:', data);
                    
                    if(!data.success) {
                        console.warn('⚠️ Broadcast unsuccessful:', data);
                        return;
                    }
                    
                    if(!data.active_sessions) {
                        console.log('ℹ️ Pas de active_sessions dans la réponse');
                        return;
                    }
                    
                    console.log('🔍 Active sessions:', data.active_sessions.length, 'trouvée(s)');
                    
                    // Chercher une intervention pour CE live
                    const intervention = data.active_sessions.find(s => {
                        console.log('🔎 Check session:', s, 'vs LIVE_ID:', LIVE_ID);
                        return s.live_id == LIVE_ID && s.status === 'active';
                    });
                    
                    console.log('🎯 Intervention trouvée pour ce live:', intervention);
                    
                    if(intervention) {
                        // Il y a une intervention active
                        const interventionKey = `${intervention.session_id}_${intervention.client_id}`;
                        
                        console.log('✨ Intervention détectée:', {
                            key: interventionKey,
                            client_id: intervention.client_id,
                            CURRENT_CUST_ID,
                            isMe: CURRENT_CUST_ID && intervention.client_id == CURRENT_CUST_ID
                        });
                        
                        // Vérifier si c'est le client qui intervient (ne pas afficher pour lui)
                        if(CURRENT_CUST_ID && intervention.client_id == CURRENT_CUST_ID) {
                            console.log('📺 Je suis le client qui intervient - démarrage auto LiveKit si nécessaire');
                            // Si la fonction client existe, tenter de démarrer la publication LiveKit
                            try{
                                (async ()=>{
                                    if(typeof clientStartWebRTCWithExistingSession === 'function'){
                                        if(window._clientLiveKitRoom){
                                            console.log('⚠️ LiveKit déjà démarré pour ce client');
                                            return;
                                        }
                                        console.log('🔁 Tentative auto démarrage LiveKit pour client...');
                                        for(let i=0;i<3;i++){
                                            try{
                                                const started = await clientStartWebRTCWithExistingSession(intervention.live_id || LIVE_ID, CURRENT_CUST_ID, intervention.session_id || null);
                                                console.log('📞 clientStartWebRTCWithExistingSession auto result:', started);
                                                if(started) return;
                                            }catch(err){ console.error('❌ Erreur auto démarrage LiveKit:', err); }
                                            await new Promise(r=>setTimeout(r, 1500));
                                        }
                                        console.warn('⚠️ Auto démarrage LiveKit échoué ; montrer le bouton pour démarrer manuellement');
                                        try{ showClientStartButton(); }catch(e){}
                                    }else{
                                        console.warn('⚠️ clientStartWebRTCWithExistingSession introuvable');
                                    }
                                })();
                            }catch(e){ console.error('Erreur déclencheur auto LiveKit:', e); }
                            return;
                        }
                        
                        // Si c'est une nouvelle intervention ou pas encore affichée
                        if(currentDisplayedIntervention !== interventionKey) {
                            console.log('🎭 🔥 NOUVELLE INTERVENTION DÉTECTÉE!', intervention);
                            console.log('📢 Affichage notification + PiP pour:', intervention.client_name);
                            currentDisplayedIntervention = interventionKey;
                            
                            // Afficher notification "X a rejoint le live" style TikTok
                            showJoinNotification(intervention);
                            
                            // Afficher l'intervention aux spectateurs
                            showInterventionForViewers(intervention);
                            
                            // Tracker que ce spectateur voit l'intervention
                            if(CURRENT_CUST_ID) {
                                const trackData = {
                                    session_id: intervention.session_id,
                                    viewer_id: CURRENT_CUST_ID,
                                    action: 'view'
                                };
                                console.log('📊 Envoi tracking view:', trackData);
                                
                                fetch('livekite/track_intervention_view.php', {
                                    method: 'POST',
                                    headers: {'Content-Type': 'application/json'},
                                    body: JSON.stringify(trackData)
                                })
                                .then(r => {
                                    console.log('📥 Response status:', r.status);
                                    return r.json();
                                })
                                .then(data => {
                                    console.log('✅ Tracking view response:', data);
                                    if(data.watching_count) {
                                        const countElem = document.getElementById('viewer-count-num');
                                        if(countElem) {
                                            countElem.textContent = data.watching_count;
                                            console.log('👁️ Compteur mis à jour:', data.watching_count);
                                        }
                                    }
                                })
                                .catch(err => console.error('❌ Erreur tracking view:', err));
                            }
                        } else {
                            console.log('ℹ️ Intervention déjà affichée:', interventionKey);
                            
                            // ⚠️ IMPORTANT: Vérifier si la vidéo est bien connectée
                            // Si le PiP existe mais la vidéo n'est pas affichée, réessayer de connecter
                            const pip = document.getElementById('viewer-intervention-pip');
                            if(pip) {
                                const videoElement = document.getElementById('spectator-intervention-video');
                                const loadingMsg = document.getElementById('spectator-loading-msg');
                                
                                if(videoElement && loadingMsg) {
                                    // Si la vidéo n'est pas affichée ou n'a pas de stream
                                    const isVideoShowing = videoElement.style.display !== 'none' && videoElement.srcObject;
                                    
                                    if(!isVideoShowing) {
                                        console.log('🔄 PiP existe mais vidéo non connectée → Nouvelle tentative');
                                        const messageDiv = document.getElementById('spectator-message-div');
                                        connectSpectatorDirectlyToClient(intervention, videoElement, loadingMsg, messageDiv);
                                    } else {
                                        console.log('✅ Vidéo déjà connectée et affichée');
                                    }
                                }
                            }
                        }
                    } else {
                        // Plus d'intervention active
                        console.log('ℹ️ Aucune intervention active pour ce live');
                        
                        if(currentDisplayedIntervention) {
                            console.log('🎭 Intervention terminée - masquage de:', currentDisplayedIntervention);
                            
                            // Extraire session_id de la clé
                            const sessionId = currentDisplayedIntervention.split('_')[0];
                            
                            // Tracker que ce spectateur ne voit plus l'intervention
                            if(CURRENT_CUST_ID && sessionId) {
                                const trackData = {
                                    session_id: sessionId,
                                    viewer_id: CURRENT_CUST_ID,
                                    action: 'hide'
                                };
                                console.log('📊 Envoi tracking hide:', trackData);
                                
                                fetch('livekite/track_intervention_view.php', {
                                    method: 'POST',
                                    headers: {'Content-Type': 'application/json'},
                                    body: JSON.stringify(trackData)
                                })
                                .then(r => r.json())
                                .then(data => console.log('✅ Tracking hide response:', data))
                                .catch(err => console.error('❌ Erreur tracking hide:', err));
                            }
                            
                            hideInterventionForViewers();
                            currentDisplayedIntervention = null;
                        }
                    }
                    
                } catch(e) {
                    console.error('❌ Erreur polling spectateurs:', e);
                }
            }, 2000); // Poll toutes les 2 secondes
            
        } else {
            console.log('❌ Polling spectateurs NON démarré. Raisons possibles:');
            if(!IS_LOGGED_IN) console.log('  - IS_LOGGED_IN = false (non connecté)');
            if(IS_OWNER) console.log('  - IS_OWNER = true (vous êtes le vendeur)');
            if(LIVE_ID <= 0) console.log('  - LIVE_ID =', LIVE_ID, '(invalide ou 0)');
        }
    } catch(e) {
        console.error('❌ Erreur setup polling spectateurs:', e);
    }
});

// ========== NOTIFICATIONS STYLE TIKTOK/YOUTUBE ==========

/**
 * Affiche une notification moderne quand quelqu'un rejoint le live
 * Style TikTok/YouTube/Snapchat
 */
function showJoinNotification(intervention) {
    console.log('🔔 showJoinNotification appelée avec:', intervention);
    
    const clientName = intervention.client_name || 'Un client';
    const clientPhoto = intervention.client_photo || 'assets/images/default-avatar.png';
    const clientCity = intervention.client_city || '';
    
    console.log('📝 Données notification:', {clientName, clientPhoto, clientCity});
    
    // Créer le container de notification
    const notification = document.createElement('div');
    notification.className = 'live-join-notification';
    notification.style.cssText = `
        position: fixed;
        top: 120px;
        left: 50%;
        transform: translateX(-50%) translateY(-20px);
        background: linear-gradient(135deg, rgba(255, 255, 255, 0.95), rgba(240, 240, 240, 0.95));
        padding: 12px 20px;
        border-radius: 50px;
        display: flex;
        align-items: center;
        gap: 12px;
        box-shadow: 0 8px 32px rgba(0, 0, 0, 0.2), 0 0 0 1px rgba(255, 255, 255, 0.5);
        z-index: 999999;
        opacity: 0;
        animation: slideDownFade 0.4s ease-out forwards, slideUpFade 0.3s ease-in 3.7s forwards;
        backdrop-filter: blur(10px);
        min-width: 280px;
        max-width: 400px;
    `;
    
    // Avatar
    const avatar = document.createElement('img');
    avatar.src = clientPhoto;
    avatar.onerror = () => { avatar.src = 'assets/images/default-avatar.png'; };
    avatar.style.cssText = `
        width: 40px;
        height: 40px;
        border-radius: 50%;
        object-fit: cover;
        border: 2px solid #FF1744;
        box-shadow: 0 0 0 3px rgba(255, 23, 68, 0.2);
    `;
    
    // Info texte
    const textContainer = document.createElement('div');
    textContainer.style.cssText = `
        flex: 1;
        min-width: 0;
    `;
    
    const nameText = document.createElement('div');
    nameText.style.cssText = `
        font-weight: 700;
        font-size: 14px;
        color: #1a1a1a;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    `;
    nameText.textContent = clientName;
    
    const actionText = document.createElement('div');
    actionText.style.cssText = `
        font-size: 12px;
        color: #666;
        margin-top: 2px;
        display: flex;
        align-items: center;
        gap: 4px;
    `;
    actionText.innerHTML = `
        <span style="color: #FF1744; font-weight: 600;">●</span>
        <span>a rejoint le live</span>
        ${clientCity ? `<span style="opacity: 0.6;">• ${clientCity}</span>` : ''}
    `;
    
    // Badge "EN DIRECT"
    const liveBadge = document.createElement('div');
    liveBadge.style.cssText = `
        background: linear-gradient(135deg, #FF1744, #E91E63);
        color: white;
        padding: 6px 12px;
        border-radius: 20px;
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        box-shadow: 0 2px 8px rgba(255, 23, 68, 0.4);
        animation: pulseLive 2s ease-in-out infinite;
    `;
    liveBadge.textContent = 'EN DIRECT';
    
    textContainer.appendChild(nameText);
    textContainer.appendChild(actionText);
    notification.appendChild(avatar);
    notification.appendChild(textContainer);
    notification.appendChild(liveBadge);
    
    console.log('✅ Notification créée, ajout au body...');
    document.body.appendChild(notification);
    console.log('✅ Notification ajoutée au DOM!');
    
    // Supprimer après 4 secondes
    setTimeout(() => {
        if(notification && notification.parentNode) {
            console.log('🗑️ Suppression de la notification');
            notification.remove();
        }
    }, 4000);
    
    // Jouer un son de notification (optionnel)
    try {
        const audio = new Audio('data:audio/wav;base64,UklGRnoGAABXQVZFZm10IBAAAAABAAEAQB8AAEAfAAABAAgAZGF0YQoGAACBhYqFbF1fdJivrJBhNjVgodDbq2EcBj+a2/LDciUFLIHO8tiJNwgZaLvt559NEAxQp+PwtmMcBjiR1/LMeSwF');
        audio.volume = 0.3;
        audio.play().catch(() => {});
    } catch(e) {}
}

// Ajouter les animations CSS pour les notifications
if(!document.getElementById('live-notification-animations')) {
    const style = document.createElement('style');
    style.id = 'live-notification-animations';
    style.textContent = `
        @keyframes slideDownFade {
            0% {
                opacity: 0;
                transform: translateX(-50%) translateY(-20px) scale(0.9);
            }
            100% {
                opacity: 1;
                transform: translateX(-50%) translateY(0) scale(1);
            }
        }
        
        @keyframes slideUpFade {
            0% {
                opacity: 1;
                transform: translateX(-50%) translateY(0) scale(1);
            }
            100% {
                opacity: 0;
                transform: translateX(-50%) translateY(-20px) scale(0.9);
            }
        }
        
        @keyframes pulseLive {
            0%, 100% {
                box-shadow: 0 2px 8px rgba(255, 23, 68, 0.4);
            }
            50% {
                box-shadow: 0 2px 16px rgba(255, 23, 68, 0.8);
            }
        }
    `;
    document.head.appendChild(style);
}

/**
 * Afficher l'intervention pour les spectateurs (mode Picture-in-Picture)
 */
function showInterventionForViewers(intervention) {
    console.log('🎬 showInterventionForViewers appelée avec:', intervention);
    
    // Si c'est le fournisseur, connecter via LiveKit pour recevoir le stream
    if(IS_OWNER) {
        console.log('👨‍💼 Fournisseur détecté - connexion LiveKit');
        connectProviderLiveKit(intervention.live_id || LIVE_ID);
        return; // Le fournisseur aura son propre overlay via connectProviderLiveKit
    }
    
    // Pour les SPECTATEURS: créer un PiP qui va chercher la vidéo dans le stream
    
    // Supprimer l'ancien overlay s'il existe
    const existingOverlay = document.getElementById('viewer-intervention-pip');
    if(existingOverlay) {
        console.log('🗑️ Suppression de l\'ancien PiP');
        existingOverlay.remove();
    }
    
    console.log('🎨 Création du nouveau PiP...');
    
    // Créer un PiP (Picture-in-Picture) moderne
    const pip = document.createElement('div');
    pip.id = 'viewer-intervention-pip';
    pip.style.cssText = `
        position: fixed;
        bottom: 80px;
        right: 20px;
        width: 200px;
        height: 280px;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        border-radius: 16px;
        box-shadow: 0 10px 40px rgba(0, 0, 0, 0.5);
        z-index: 999998;
        overflow: hidden;
        border: 3px solid rgba(255, 255, 255, 0.2);
        animation: slideInFromRight 0.4s ease-out;
    `;
    
    // En-tête avec info client
    const header = document.createElement('div');
    header.style.cssText = `
        background: rgba(0, 0, 0, 0.8);
        padding: 8px 12px;
        display: flex;
        align-items: center;
        gap: 8px;
    `;
    
    // Photo du client
    const avatar = document.createElement('img');
    avatar.src = intervention.client_photo || 'assets/images/default-avatar.png';
    avatar.style.cssText = `
        width: 32px;
        height: 32px;
        border-radius: 50%;
        object-fit: cover;
    `;
    avatar.onerror = () => { avatar.src = 'assets/images/default-avatar.png'; };
    
    // Nom du client
    const nameDiv = document.createElement('div');
    nameDiv.style.cssText = 'flex: 1; color: white; font-size: 12px; font-weight: bold;';
    nameDiv.textContent = intervention.client_name || 'Client';
    
    // Badge LIVE
    const liveBadge = document.createElement('div');
    liveBadge.style.cssText = `
        background: #ff0000;
        color: white;
        padding: 2px 8px;
        border-radius: 4px;
        font-size: 10px;
        font-weight: 900;
        animation: pulse 2s infinite;
    `;
    liveBadge.textContent = 'EN DIRECT';
    
    header.appendChild(avatar);
    header.appendChild(nameDiv);
    header.appendChild(liveBadge);
    
    // Zone vidéo LIVE (vraie vidéo pas placeholder)
    const videoContainer = document.createElement('div');
    videoContainer.id = 'intervention-video-container';
    videoContainer.style.cssText = `
        flex: 1;
        display: flex;
        align-items: center;
        justify-content: center;
        background: #000;
        color: white;
        position: relative;
        overflow: hidden;
    `;
    
    // Élément vidéo pour le stream LiveKit
    const videoElement = document.createElement('video');
    videoElement.id = 'spectator-intervention-video';
    videoElement.autoplay = true;
    videoElement.playsInline = true;
    videoElement.muted = false; // Les spectateurs entendent le son
    videoElement.style.cssText = `
        width: 100%;
        height: 100%;
        object-fit: cover;
    `;
    videoContainer.appendChild(videoElement);
    
    // Overlay avec durée et chargement
    const videoOverlay = document.createElement('div');
    videoOverlay.id = 'spectator-video-overlay';
    videoOverlay.style.cssText = `
        position: absolute;
        top: 10px;
        right: 10px;
        background: rgba(0, 0, 0, 0.7);
        padding: 5px 10px;
        border-radius: 15px;
        font-size: 12px;
        color: #ff6b6b;
        font-weight: 600;
        z-index: 10;
    `;
    videoOverlay.innerHTML = '<span id="intervention-duration">00:00</span>';
    videoContainer.appendChild(videoOverlay);
    
    // Message de chargement
    const loadingMsg = document.createElement('div');
    loadingMsg.id = 'spectator-loading-msg';
    loadingMsg.style.cssText = `
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        text-align: center;
        z-index: 5;
    `;
    loadingMsg.innerHTML = `
        <div style="font-size: 40px; margin-bottom: 10px;">�️</div>
        <div style="font-weight: bold; margin-bottom: 5px;">Intervention visible</div>
        <div style="font-size: 11px; opacity: 0.8;">Regardez le stream principal</div>
    `;
    videoContainer.appendChild(loadingMsg);
    
    console.log('🎬 Connexion spectateur → client intervention');
    
    // Masquer le loading message et la vidéo initialement
    videoElement.style.display = 'none';
    loadingMsg.style.display = 'block';
    loadingMsg.innerHTML = '<div style="color:#74c0fc">📡 Connexion au client...</div>';
    
    // Message explicatif (sera masqué quand la vidéo s'affiche)
    const messageDiv = document.createElement('div');
    messageDiv.id = 'spectator-message-div';
    messageDiv.style.cssText = `
        background: rgba(0, 0, 0, 0.9);
        padding: 10px;
        color: white;
        font-size: 11px;
        text-align: center;
        line-height: 1.4;
    `;
    messageDiv.innerHTML = `
        <div style="margin-bottom: 5px;">💬 <strong>Intervention en direct</strong></div>
        <div style="opacity: 0.8;">Connexion au client...</div>
    `;
    videoContainer.appendChild(messageDiv);
    
    // Connecter directement au stream du client
    connectSpectatorDirectlyToClient(intervention, videoElement, loadingMsg, messageDiv);
    
    // Timer pour afficher la durée
    let startTime = intervention.duration_seconds || 0;
    const durationInterval = setInterval(() => {
        startTime++;
        const minutes = Math.floor(startTime / 60);
        const seconds = startTime % 60;
        const durationElem = document.getElementById('intervention-duration');
        if(durationElem) {
            durationElem.textContent = `${String(minutes).padStart(2, '0')}:${String(seconds).padStart(2, '0')}`;
        } else {
            clearInterval(durationInterval);
        }
    }, 1000);
    
    // Stocker l'interval pour le nettoyer plus tard
    pip.dataset.durationInterval = durationInterval;
    
    // Créer une connexion WebRTC directe entre spectateur et client
    console.log('📡 Démarrage connexion WebRTC spectateur → client');
    connectSpectatorDirectlyToClient(intervention, videoElement, loadingMsg, messageDiv);
    
    // Bouton pour agrandir (optionnel)
    const expandBtn = document.createElement('button');
    expandBtn.style.cssText = `
        position: absolute;
        top: 8px;
        right: 8px;
        background: rgba(255, 255, 255, 0.2);
        border: none;
        color: white;
        width: 28px;
        height: 28px;
        border-radius: 50%;
        cursor: pointer;
        font-size: 16px;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: all 0.2s;
    `;
    expandBtn.innerHTML = '⛶';
    expandBtn.title = 'Agrandir';
    expandBtn.onmouseover = () => { expandBtn.style.background = 'rgba(255, 255, 255, 0.3)'; };
    expandBtn.onmouseout = () => { expandBtn.style.background = 'rgba(255, 255, 255, 0.2)'; };
    expandBtn.onclick = () => {
        // Toggle entre petit et grand
        const isLarge = pip.style.width === '400px';
        if(isLarge) {
            pip.style.width = '200px';
            pip.style.height = '280px';
            pip.style.bottom = '80px';
            pip.style.right = '20px';
        } else {
            pip.style.width = '400px';
            pip.style.height = '560px';
            pip.style.bottom = '50%';
            pip.style.right = '50%';
            pip.style.transform = 'translate(50%, 50%)';
        }
    };
    
    pip.appendChild(expandBtn);
    
    pip.appendChild(header);
    pip.appendChild(videoContainer);
    // messageDiv est maintenant créé et ajouté dans videoContainer avant l'appel de connectSpectatorDirectlyToClient
    
    // Compteur de spectateurs regardant l'intervention
    const viewerCount = document.createElement('div');
    viewerCount.id = 'intervention-viewer-count';
    viewerCount.style.cssText = `
        position: absolute;
        bottom: 10px;
        left: 50%;
        transform: translateX(-50%);
        background: rgba(255, 20, 147, 0.9);
        padding: 6px 14px;
        border-radius: 20px;
        color: white;
        font-size: 12px;
        font-weight: 600;
        display: flex;
        align-items: center;
        gap: 6px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.3);
    `;
    viewerCount.innerHTML = '<span>👁️</span><span id="viewer-count-num">0</span><span>spectateurs</span>';
    pip.appendChild(viewerCount);
    
    console.log('✅ PiP construit');
    
    // FORCER L'AFFICHAGE du PiP
    setTimeout(() => {
        const pipCheck = document.getElementById('viewer-intervention-pip');
        if(pipCheck) {
            console.log('✅ PiP confirmé dans le DOM:', {
                display: pipCheck.style.display,
                visibility: pipCheck.style.visibility,
                opacity: pipCheck.style.opacity,
                zIndex: pipCheck.style.zIndex,
                position: pipCheck.style.position,
                bottom: pipCheck.style.bottom,
                right: pipCheck.style.right
            });
            
            // Forcer les styles au cas où quelque chose les écrase
            pipCheck.style.display = 'block';
            pipCheck.style.visibility = 'visible';
            pipCheck.style.opacity = '1';
            pipCheck.style.zIndex = '999999';
        } else {
            console.error('❌ PiP introuvable dans le DOM après ajout!');
        }
    }, 100);
    
    // Mettre à jour le compteur toutes les 3 secondes
    console.log('⏱️ Démarrage du compteur de spectateurs...');
    window.viewerCountInterval = setInterval(() => {
        if(intervention && intervention.session_id) {
            console.log('🔄 Mise à jour compteur pour session:', intervention.session_id);
            fetch('livekite/get_intervention_viewers.php?session_id=' + intervention.session_id)
                .then(response => response.json())
                .then(data => {
                    console.log('👁️ Compteur spectateurs:', data);
                    if(data.success && data.viewer_count !== undefined) {
                        const countElem = document.getElementById('viewer-count-num');
                        if(countElem) {
                            countElem.textContent = data.viewer_count;
                            console.log('✅ Compteur affiché:', data.viewer_count);
                        }
                    }
                })
                .catch(error => console.error('❌ Erreur compteur spectateurs:', error));
        }
    }, 3000);
    
    // Ajouter l'animation
    if(!document.getElementById('viewer-pip-animations')) {
        const style = document.createElement('style');
        style.id = 'viewer-pip-animations';
        style.textContent = `
            @keyframes slideInFromRight {
                from {
                    opacity: 0;
                    transform: translateX(100%);
                }
                to {
                    opacity: 1;
                    transform: translateX(0);
                }
            }
            @keyframes pulse {
                0%, 100% { opacity: 1; }
                50% { opacity: 0.6; }
            }
            #viewer-intervention-pip {
                display: block !important;
                visibility: visible !important;
            }
        `;
        document.head.appendChild(style);
        console.log('✅ Styles PiP ajoutés');
    }
    
    document.body.appendChild(pip);
    console.log('✅ PiP ajouté - devrait être visible maintenant!');
    
    // Afficher une notification toast
    if(typeof showToast === 'function') {
        showToast('info', `🎬 ${intervention.client_name} est en direct avec le vendeur`);
    }
}

/**
 * Connecter le spectateur au stream WebRTC de l'intervention (SANS LiveKit)
 */
async function connectSpectatorToIntervention(intervention, videoElement, loadingMsg) {
    console.log('📡 Connexion spectateur au stream WebRTC de l\'intervention:', intervention);
    
    try {
        // Vérifier que WebRTC est disponible (natif dans le navigateur)
        if(typeof RTCPeerConnection === 'undefined') {
            console.error('❌ WebRTC non supporté par le navigateur');
            loadingMsg.innerHTML = '<div style="color:#ff6b6b">❌ Erreur: Navigateur incompatible</div>';
            return;
        }
        
        // Initialiser window.LiveVideoSystem si nécessaire
        if(typeof window.LiveVideoSystem === 'undefined') {
            window.LiveVideoSystem = {
                peerConnection: null,
                session_id: null,
                live_id: null,
                user_id: null,
                role: 'spectator',
                remoteStream: null,
                isConnected: false
            };
            console.log('✅ LiveVideoSystem initialisé pour spectateur');
        }
        
        const roomId = `intervention_${intervention.session_id}`;
        const spectatorId = `spectator_${CURRENT_CUST_ID}`;
        
        console.log('🎫 Connexion WebRTC spectateur - Room:', roomId);
        console.log('📋 Session ID:', intervention.session_id);
        console.log('👤 Spectator ID:', spectatorId);
        
        // Afficher un message de chargement plus détaillé
        loadingMsg.innerHTML = '<div style="color:#74c0fc">📡 Récupération du stream...</div>';
        
        // Créer une connexion WebRTC en mode spectateur (receive-only)
        const peerConnection = new RTCPeerConnection({
            iceServers: [
                { urls: 'stun:stun.l.google.com:19302' },
                { urls: 'stun:stun1.l.google.com:19302' }
            ]
        });
        
        // Stocker la connexion pour la nettoyer plus tard
        window.spectatorPeerConnection = peerConnection;
        
        console.log('✅ PeerConnection créée');
        
        // Écouter les tracks distants (vidéo/audio de l'intervention)
        peerConnection.ontrack = (event) => {
            console.log('📹 Track reçu:', event.track.kind, event.streams);
            
            if(event.track.kind === 'video' && event.streams[0]) {
                // Masquer le message de chargement
                if(loadingMsg && loadingMsg.parentNode) {
                    loadingMsg.style.display = 'none';
                }
                
                // Attacher le stream à la vidéo
                videoElement.srcObject = event.streams[0];
                videoElement.play().catch(e => {
                    console.log('⚠️ Autoplay bloqué:', e);
                    loadingMsg.innerHTML = '<div style="color:#ffd43b">⚠️ Cliquez pour activer la vidéo</div>';
                    loadingMsg.style.display = 'block';
                    videoElement.addEventListener('click', () => {
                        videoElement.play();
                        loadingMsg.style.display = 'none';
                    });
                });
                console.log('✅ Vidéo attachée et affichée pour spectateur');
            }
        };
        
        peerConnection.onicecandidate = (event) => {
            if(event.candidate) {
                console.log('🧊 ICE candidate spectateur:', event.candidate.type);
                // Envoyer le candidate au serveur via signaling
                sendICECandidateToServer(intervention.session_id, event.candidate, 'spectator');
            } else {
                console.log('✅ ICE gathering terminé (spectateur)');
            }
        };
        
        peerConnection.onconnectionstatechange = () => {
            console.log('🔌 État connexion spectateur:', peerConnection.connectionState);
            
            if(peerConnection.connectionState === 'connected') {
                console.log('✅ Connecté au stream de l\'intervention');
                if(loadingMsg) loadingMsg.style.display = 'none';
            } else if(peerConnection.connectionState === 'failed') {
                console.error('❌ Connexion échouée');
                loadingMsg.innerHTML = '<div style="color:#ff6b6b">❌ Connexion échouée<br><small>Le stream n\'est plus disponible</small></div>';
                loadingMsg.style.display = 'block';
            } else if(peerConnection.connectionState === 'disconnected') {
                console.warn('⚠️ Connexion perdue');
                loadingMsg.innerHTML = '<div style="color:#ffd43b">⚠️ Reconnexion...</div>';
                loadingMsg.style.display = 'block';
            }
        };
        
        console.log('📥 Demande de l\'offre SDP au serveur...');
        loadingMsg.innerHTML = '<div style="color:#74c0fc">📥 Connexion au stream...</div>';
        
        // Demander l'offre SDP au serveur pour rejoindre le stream
        const response = await fetch('livekite/get_intervention_sdp.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({
                session_id: intervention.session_id,
                spectator_id: spectatorId,
                action: 'request_stream'
            })
        });
        
        const data = await response.json();
        console.log('📥 SDP response:', data);
        
        if(!data.success) {
            throw new Error(data.error || 'Pas de réponse du serveur');
        }
        
        if(!data.offer || !data.offer.sdp) {
            console.warn('⚠️ Pas d\'offre SDP disponible - Le client n\'a peut-être pas encore démarré son stream');
            loadingMsg.innerHTML = '<div style="color:#ffd43b">⏳ En attente du stream client...<br><small>Le client doit d\'abord activer sa caméra</small></div>';
            loadingMsg.style.display = 'block';
            
            // Réessayer dans 2 secondes
            setTimeout(() => {
                console.log('🔄 Nouvelle tentative de connexion...');
                connectSpectatorToIntervention(intervention, videoElement, loadingMsg);
            }, 2000);
            
            return;
        }
        
        console.log('✅ Offre SDP reçue, taille:', data.offer.sdp.length, 'chars');
        loadingMsg.innerHTML = '<div style="color:#74c0fc">🔗 Établissement connexion...</div>';
        
        // Recevoir l'offre du provider/client
        await peerConnection.setRemoteDescription(new RTCSessionDescription(data.offer));
        console.log('✅ Remote description définie');
        
        // Créer une réponse
        const answer = await peerConnection.createAnswer();
        await peerConnection.setLocalDescription(answer);
        console.log('✅ Answer créée et local description définie');
        
        // Envoyer la réponse au serveur
        await fetch('livekite/send_spectator_answer.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({
                session_id: intervention.session_id,
                spectator_id: spectatorId,
                answer: answer
            })
        });
        
        console.log('✅ Négociation WebRTC spectateur terminée - En attente du stream...');
        loadingMsg.innerHTML = '<div style="color:#74c0fc">⏳ Réception du stream...</div>';
        
        // Timeout de 10 secondes si pas de vidéo
        setTimeout(() => {
            if(peerConnection.connectionState !== 'connected') {
                console.warn('⚠️ Timeout: Pas de connexion établie après 10s');
                loadingMsg.innerHTML = '<div style="color:#ffd43b">⚠️ Délai dépassé<br><small>Le stream n\'est peut-être pas disponible</small></div>';
            }
        }, 10000);
        
    } catch(error) {
        console.error('❌ Erreur connexion spectateur WebRTC:', error);
        loadingMsg.innerHTML = `
            <div style="color:#ff6b6b">❌ Erreur de connexion</div>
            <div style="font-size: 11px; margin-top: 5px;">${error.message}</div>
        `;
    }
}

// Fonction helper pour envoyer ICE candidates
function sendICECandidateToServer(sessionId, candidate, role) {
    fetch('livekite/send_ice_candidate.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({
            session_id: sessionId,
            candidate: candidate,
            role: role
        })
    }).catch(e => console.error('Erreur envoi ICE:', e));
}

/**
 * Connecter spectateur directement au stream du client
 * Utilise le système WebRTC existant mais demande au CLIENT de créer une offre pour CE spectateur
 */
/**
 * Connecter spectateur directement au client - VERSION ULTRA-SIMPLIFIÉE
 * Duplique directement le stream de la vidéo principale (#videoClient)
 */
async function connectSpectatorDirectlyToClient(intervention, videoElement, loadingMsg, messageDiv = null) {
    console.log('🎬 Connexion spectateur → duplication stream principal');
    
    try {
        videoElement.style.display = 'none';
        loadingMsg.style.display = 'block';
        loadingMsg.innerHTML = '<div style="color:#74c0fc">📡 Connexion...</div>';
        
        // 🔍 DEBUG: Lister TOUTES les vidéos présentes sur la page
        console.log('🔍 === DIAGNOSTIC COMPLET DES VIDÉOS ===');
        const allVideosDebug = document.querySelectorAll('video');
        console.log(`📊 Total de ${allVideosDebug.length} élément(s) <video> sur la page`);
        
        allVideosDebug.forEach((vid, index) => {
            console.log(`\n📹 Vidéo #${index + 1}:`, {
                id: vid.id || '(pas d\'ID)',
                className: vid.className || '(pas de classe)',
                hasSrcObject: !!vid.srcObject,
                srcObjectType: vid.srcObject ? vid.srcObject.constructor.name : 'null',
                readyState: vid.readyState,
                videoWidth: vid.videoWidth,
                videoHeight: vid.videoHeight,
                paused: vid.paused,
                muted: vid.muted,
                currentTime: vid.currentTime,
                src: vid.src || '(pas de src)',
                parentId: vid.parentElement?.id || '(pas de parent ID)',
                tracks: vid.srcObject ? vid.srcObject.getTracks().map(t => ({
                    kind: t.kind,
                    enabled: t.enabled,
                    readyState: t.readyState,
                    id: t.id
                })) : []
            });
        });
        console.log('\n🔍 === FIN DIAGNOSTIC ===\n');
        
        // Chercher les vidéos possibles pour l'intervention du client
        // 1. #client-video = vidéo PiP du client qui intervient
        // 2. #remote-video-* = vidéo du client dans l'overlay global du fournisseur
        // 3. Toute vidéo dans #intervention-video-overlay
        // 4. N'importe quelle vidéo avec srcObject
        
        let sourceVideo = null;
        
        // Priorité 1: Vidéo du client (#client-video)
        console.log('🔍 Priorité 1: Recherche #client-video...');
        sourceVideo = document.getElementById('client-video');
        if(sourceVideo && sourceVideo.srcObject) {
            console.log('✅ Vidéo client trouvée: #client-video');
        } else {
            console.log('❌ #client-video:', sourceVideo ? 'trouvé mais pas de srcObject' : 'non trouvé');
            sourceVideo = null;
        }
        
        // Priorité 2: Vidéo remote dans l'overlay du fournisseur
        if(!sourceVideo) {
            console.log('🔍 Priorité 2: Recherche #intervention-video-overlay video[id^="remote-video-"]...');
            sourceVideo = document.querySelector('#intervention-video-overlay video[id^="remote-video-"]');
            if(sourceVideo && sourceVideo.srcObject) {
                console.log('✅ Vidéo remote trouvée dans overlay');
            } else {
                console.log('❌ Vidéo remote overlay:', sourceVideo ? 'trouvé mais pas de srcObject' : 'non trouvé');
                sourceVideo = null;
            }
        }
        
        // Priorité 3: Toute vidéo dans l'overlay d'intervention
        if(!sourceVideo) {
            console.log('🔍 Priorité 3: Recherche #intervention-video-overlay video...');
            sourceVideo = document.querySelector('#intervention-video-overlay video');
            if(sourceVideo && sourceVideo.srcObject) {
                console.log('✅ Vidéo trouvée dans intervention-video-overlay');
            } else {
                console.log('❌ Vidéo intervention-video-overlay:', sourceVideo ? 'trouvé mais pas de srcObject' : 'non trouvé');
                sourceVideo = null;
            }
        }
        
        // Priorité 4: N'importe quelle vidéo avec un stream actif
        if(!sourceVideo) {
            console.log('🔍 Priorité 4: Recherche toute vidéo avec srcObject...');
            const allVideos = document.querySelectorAll('video');
            for(const vid of allVideos) {
                if(vid.srcObject && vid.id !== 'spectator-intervention-video') { // Éviter de prendre notre propre vidéo PiP
                    sourceVideo = vid;
                    console.log('✅ Stream trouvé dans:', vid.id || vid.className);
                    break;
                }
            }
            if(!sourceVideo) {
                console.log('❌ Aucune vidéo avec srcObject trouvée');
            }
        }
        
        console.log('\n📹 RÉSULTAT FINAL:', {
            found: !!sourceVideo,
            id: sourceVideo?.id,
            hasStream: !!sourceVideo?.srcObject,
            readyState: sourceVideo?.readyState,
            width: sourceVideo?.videoWidth,
            height: sourceVideo?.videoHeight
        });
        
        if(sourceVideo && sourceVideo.srcObject) {
            console.log('✅ Duplication du stream pour PiP');
            
            // Dupliquer le stream
            videoElement.srcObject = sourceVideo.srcObject;
            videoElement.muted = false; // Les spectateurs entendent
            videoElement.controls = false;
            
            console.log('✅ Stream assigné:', {
                tracks: sourceVideo.srcObject.getTracks().map(t => t.kind + ':' + t.enabled).join(', '),
                readyState: sourceVideo.readyState
            });
            
            // AFFICHAGE IMMÉDIAT (comme TikTok/YouTube)
            const showVideo = () => {
                videoElement.style.display = 'block';
                videoElement.style.visibility = 'visible';
                videoElement.style.opacity = '1';
                loadingMsg.style.display = 'none';
                if(messageDiv) messageDiv.style.display = 'none';
                
                console.log('✅ Vidéo affichée');
                
                // Lancer la lecture
                videoElement.play().catch(e => {
                    console.warn('⚠️ Autoplay bloqué:', e);
                    loadingMsg.innerHTML = '<div style="color:#ffd43b; cursor:pointer; padding:10px; background:rgba(0,0,0,0.8); border-radius:8px; text-align:center;" onclick="this.previousElementSibling.play(); this.style.display=\'none\';">▶️ Cliquer pour lire</div>';
                    loadingMsg.style.display = 'block';
                });
            };
            
            // Afficher immédiatement si la vidéo source est prête
            if(sourceVideo.readyState >= 2) {
                console.log('📺 Source prête → affichage immédiat');
                showVideo();
            } else {
                console.log('⏳ Source en chargement → attente...');
                // Attendre que la source soit prête
                const waitForSource = setInterval(() => {
                    if(sourceVideo.readyState >= 2) {
                        console.log('📺 Source maintenant prête → affichage');
                        clearInterval(waitForSource);
                        showVideo();
                    }
                }, 100);
                
                // Timeout de sécurité : afficher après 2 secondes max
                setTimeout(() => {
                    clearInterval(waitForSource);
                    console.log('⏰ Timeout → affichage forcé');
                    showVideo();
                }, 2000);
            }
            
            return;
        }
        
        // FALLBACK: Aucun stream trouvé localement
        console.warn('⚠️ Aucun stream vidéo actif trouvé sur la page du spectateur');
        console.log('💡 Les spectateurs doivent se connecter à LiveKit pour voir la vidéo');
        
        // Connecter le spectateur à LiveKit pour recevoir le stream du client
        try {
            await connectSpectatorToLiveKit(intervention, videoElement, loadingMsg, messageDiv);
            return;
        } catch(e) {
            console.error('❌ Erreur connexion LiveKit spectateur:', e);
        }
        
        // Si ça échoue, continuer avec le retry
        console.warn('⚠️ LiveKit a échoué - tentative de retry...');
        
        // Attendre que la vidéo apparaisse (retry intelligent)
        
        // Fallback simple: Réessayer quelques fois
        console.warn('⚠️ Aucun stream vidéo trouvé - réessai dans 2 secondes');
        videoElement.style.display = 'none';
        loadingMsg.style.display = 'block';
        
        loadingMsg.innerHTML = `
            <div style="color:#ffd43b; text-align:center; padding:15px;">
                <div style="font-size:28px; margin-bottom:8px;">⏳</div>
                <div style="font-size:13px; font-weight:bold; margin-bottom:5px;">En attente du stream...</div>
                <div style="font-size:10px; opacity:0.8;">
                    <span id="retry-attempt">Tentative 1/10</span><br>
                    ${intervention.client_name} active sa caméra...
                </div>
            </div>
        `;
        
        if(messageDiv) {
            messageDiv.style.display = 'block';
            messageDiv.innerHTML = `
                <div style="text-align:center; opacity:0.8; font-size:11px;">
                    💡 L'intervention sera visible dès que ${intervention.client_name} active sa caméra
                </div>
            `;
        }
        
        // Réessayer 10 fois max (toutes les 2 secondes = 20 secondes)
        let attempts = 0;
        let mutationObserver = null;
        
        // Fonction de recherche avancée
        const searchForVideo = () => {
            // Chercher dans TOUS les contextes possibles
            const selectors = [
                '#client-video',
                '#intervention-video-overlay video',
                'video[id^="remote-video-"]',
                '#client-video-container video',
                '#client-video-preview video',
                '[id*="client"] video',
                '[id*="intervention"] video'
            ];
            
            for(const selector of selectors) {
                try {
                    const vid = document.querySelector(selector);
                    if(vid && vid.srcObject) {
                        console.log(`✅ Stream trouvé avec sélecteur: ${selector}`);
                        return vid;
                    }
                } catch(e) {}
            }
            
            // Recherche dans toutes les vidéos
            const allVideos = document.querySelectorAll('video');
            for(const vid of allVideos) {
                if(vid.srcObject && vid.id !== 'spectator-intervention-video') {
                    return vid;
                }
            }
            return null;
        };
        
        // Observer les mutations DOM
        mutationObserver = new MutationObserver(() => {
            const vid = searchForVideo();
            if(vid) {
                console.log('✅ Vidéo détectée via MutationObserver!');
                if(retryInterval) clearInterval(retryInterval);
                if(mutationObserver) mutationObserver.disconnect();
                connectSpectatorDirectlyToClient(intervention, videoElement, loadingMsg, messageDiv);
            }
        });
        
        mutationObserver.observe(document.body, {
            childList: true,
            subtree: true
        });
        
        const retryInterval = setInterval(() => {
            attempts++;
            const retryEl = document.getElementById('retry-attempt');
            if(retryEl) retryEl.textContent = `Tentative ${attempts}/10`;
            
            console.log(`🔄 Tentative ${attempts}/10 de connexion...`);
            
            // Chercher à nouveau la vidéo
            const vid = searchForVideo();
            if(vid && vid.srcObject) {
                console.log(`✅ Stream trouvé au ${attempts}ème essai!`);
                clearInterval(retryInterval);
                if(mutationObserver) mutationObserver.disconnect();
                
                // Relancer la connexion
                connectSpectatorDirectlyToClient(intervention, videoElement, loadingMsg, messageDiv);
                return;
            }
            
            // Abandonner après 10 tentatives (20 secondes)
            if(attempts >= 10) {
                clearInterval(retryInterval);
                if(mutationObserver) mutationObserver.disconnect();
                console.error('❌ Impossible de trouver le stream après 10 tentatives');
                loadingMsg.innerHTML = `
                    <div style="color:#ff6b6b; padding:15px; text-align:center;">
                        <div style="font-size:24px; margin-bottom:8px;">⚠️</div>
                        <div style="font-size:13px; font-weight:bold; margin-bottom:5px;">Stream indisponible</div>
                        <div style="font-size:10px; opacity:0.8;">
                            ${intervention.client_name} n'a probablement pas activé sa caméra<br>
                            <span style="opacity:0.6;">Rechargez si l'intervention a commencé</span>
                        </div>
                    </div>
                `;
            }
        }, 2000);
        
    } catch(error) {
        console.error('❌ Erreur affichage intervention:', error);
        loadingMsg.innerHTML = `
            <div style="color:#ff6b6b; padding:10px;">⚠️ Erreur: ${error.message}</div>
        `;
        loadingMsg.style.display = 'block';
        if(messageDiv) messageDiv.style.display = 'none';
    }
}

/**
 * Masquer l'intervention pour les spectateurs
 */
function hideInterventionForViewers() {
    const pip = document.getElementById('viewer-intervention-pip');
    if(pip) {
        // Déconnecter la room LiveKit si active
        if(window.spectatorInterventionRoom) {
            console.log('🔌 Déconnexion de la room spectateur');
            window.spectatorInterventionRoom.disconnect();
            window.spectatorInterventionRoom = null;
        }
        
        // Clear intervals
        if(window.viewerCountInterval) {
            clearInterval(window.viewerCountInterval);
            window.viewerCountInterval = null;
        }
        
        // Clear duration interval
        if(pip.dataset.durationInterval) {
            clearInterval(parseInt(pip.dataset.durationInterval));
        }
        
        pip.style.animation = 'slideOutToRight 0.3s ease-in';
        pip.addEventListener('animationend', () => pip.remove());
        
        // Fallback au cas où l'animation ne se déclenche pas
        setTimeout(() => {
            if(pip && pip.parentNode) pip.remove();
        }, 500);
    }
}

// Ajouter l'animation de sortie
if(!document.getElementById('viewer-pip-exit-animation')) {
    const style = document.createElement('style');
    style.id = 'viewer-pip-exit-animation';
    style.textContent = `
        @keyframes slideOutToRight {
            from {
                opacity: 1;
                transform: translateX(0);
            }
            to {
                opacity: 0;
                transform: translateX(100%);
            }
        }
    `;
    document.head.appendChild(style);
}

</script>

<!-- LiveKit Integration -->
<script>
// Note: LIVEKIT_WS_URL is now loaded from config_livekit.js
// If it's not defined, ensureLiveKitLoaded will warn about it

async function ensureLiveKitLoaded(){
    console.log('🔍 ensureLiveKitLoaded called - window.LivekitClient:', typeof window.LivekitClient);
    console.log('   LIVEKIT_WS_URL:', typeof LIVEKIT_WS_URL !== 'undefined' ? LIVEKIT_WS_URL : '❌ NOT DEFINED');
    if(window.LivekitClient){
        console.log('✅ LiveKit already loaded');
        return true;
    }
    try{
        console.log('📥 Attempting to load LiveKit SDK from CDN...');
        await new Promise((resolve, reject)=>{
            const s = document.createElement('script');
            s.src = 'https://unpkg.com/livekit-client@2.17.2/dist/livekit-client.umd.js';
            s.onload = () => {
                console.log('✅ Script loaded successfully');
                resolve();
            };
            s.onerror = (err) => {
                console.error('❌ Script load error:', err);
                reject(err);
            };
            s.timeout = 10000;
            document.head.appendChild(s);
        });
        console.log('🔍 After load - window.LivekitClient:', typeof window.LivekitClient);
        return !!window.LivekitClient;
    }catch(e){ 
        console.error('❌ LiveKit load failed:', e); 
        return false; 
    }
}

function setActiveIntervention(liveId, clientId){
    window._activeIntervention = { liveId: String(liveId||''), clientId: String(clientId||'') };
    try{
        if(typeof IS_OWNER !== 'undefined' && IS_OWNER){
            const btn = document.getElementById('end-intervention-btn');
            if(btn) btn.style.display = 'inline-flex';
        } else {
            const cbtn = document.getElementById('client-end-intervention-btn');
            if(cbtn) cbtn.style.display = 'inline-flex';
        }
    }catch(e){}
}

function clearActiveIntervention(){
    window._activeIntervention = null;
    try{
        const btn = document.getElementById('end-intervention-btn');
        if(btn) btn.style.display = 'none';
        const cbtn = document.getElementById('client-end-intervention-btn');
        if(cbtn) cbtn.style.display = 'none';
        const sbtn = document.getElementById('client-start-intervention-btn');
        if(sbtn) sbtn.style.display = 'none';
    }catch(e){}
}

function showClientStartButton(){
    try{
        const sbtn = document.getElementById('client-start-intervention-btn');
        if(sbtn) sbtn.style.display = 'inline-flex';
    }catch(e){}
}

function hideClientStartButton(){
    try{
        const sbtn = document.getElementById('client-start-intervention-btn');
        if(sbtn) sbtn.style.display = 'none';
    }catch(e){}
}

// --- LiveKit debug panel helper ---
function ensureLivekitDebugPanel(){
    try{
        if(window._livekitDebugPanel) return window._livekitDebugPanel;
        const panel = document.createElement('div');
        panel.id = 'livekit-debug-panel';
        panel.style.cssText = 'position:fixed;left:10px;bottom:10px;width:340px;max-height:45vh;overflow:auto;z-index:2147483647;background:rgba(0,0,0,0.75);color:#fff;padding:8px;border-radius:8px;font-family:monospace;font-size:12px;';
        panel.innerHTML = `<div style="font-weight:700;margin-bottom:6px">LiveKit Debug</div><div id="livekit-debug-status" style="margin-bottom:6px;color:#ffd43b">init</div><pre id="livekit-debug-log" style="white-space:pre-wrap;margin:0;line-height:1.2"></pre>`;
        document.body.appendChild(panel);
        window._livekitDebugPanel = {
            statusEl: panel.querySelector('#livekit-debug-status'),
            logEl: panel.querySelector('#livekit-debug-log'),
            append: function(msg){ const time = new Date().toLocaleTimeString(); this.logEl.innerText = time + ' - ' + msg + '\n' + this.logEl.innerText; }
        };
        return window._livekitDebugPanel;
    }catch(e){ console.warn('Failed to create livekit debug panel', e); }
}

function updateLivekitDebugStatus(txt){ try{ const p = ensureLivekitDebugPanel(); if(p && p.statusEl) p.statusEl.innerText = txt; if(p) p.append(txt); }catch(e){}
}

function appendLivekitDebug(msg){ try{ const p = ensureLivekitDebugPanel(); if(p) p.append(msg); console.log('LiveKitDebug:', msg); }catch(e){}
}

/**
 * Fonction appelée côté CLIENT pour publier sa vidéo sur LiveKit quand son intervention est acceptée
 */
async function clientStartWebRTCWithExistingSession(liveId, clientId, sessionId) {
    console.log('🎥 clientStartWebRTCWithExistingSession appelée:', {liveId, clientId, sessionId});
    
    try {
        // Vérifier si déjà connecté
        if(window._clientLiveKitRoom) {
            console.log('⚠️ Client already connected to LiveKit');
            return true;
        }
        
        // Charger le SDK LiveKit
        const ok = await ensureLiveKitLoaded();
        if(!ok) {
            console.error('❌ Failed to load LiveKit SDK for client');
            alert('Erreur: Impossible de charger LiveKit');
            return false;
        }
        
        console.log('📡 Fetching client token (publisher)...');
        
        appendLivekitDebug('Requesting client token...');
        updateLivekitDebugStatus('client: fetching token');
        // Obtenir un token PUBLISHER pour le client
        const res = await fetch('../livekite/get_client_token.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: `live_id=${encodeURIComponent(liveId)}&client_id=${encodeURIComponent(clientId)}`
        });
        
        const data = await res.json();
        console.log('🎫 Client token response:', data);
        
        if(!data || !data.success || !data.token) {
            console.error('❌ Failed to get client token');
            alert('Erreur: Impossible d\'obtenir le token LiveKit');
            return false;
        }
        
        // Demander l'accès à la caméra et au micro
        console.log('📹 Requesting media access...');
        let localVideoTrack, localAudioTrack;
        
        try {
            const stream = await navigator.mediaDevices.getUserMedia({
                video: {
                    width: { ideal: 1280 },
                    height: { ideal: 720 },
                    facingMode: 'user'
                },
                audio: {
                    echoCancellation: true,
                    noiseSuppression: true
                }
            });
            
                console.log('✅ Media access granted');
                appendLivekitDebug('Media access granted');
                updateLivekitDebugStatus('client: media ready');
            
            // Créer les tracks LiveKit à partir du MediaStream
            const videoTrackObj = stream.getVideoTracks()[0];
            const audioTrackObj = stream.getAudioTracks()[0];
            
            localVideoTrack = new window.LivekitClient.LocalVideoTrack(videoTrackObj);
            localAudioTrack = new window.LivekitClient.LocalAudioTrack(audioTrackObj);
            
        } catch(err) {
            console.error('❌ Media access denied:', err);
            alert('Veuillez autoriser l\'accès à votre caméra et microphone pour intervenir en direct');
            return false;
        }
        
        // Créer la room LiveKit
        const room = new window.LivekitClient.Room({ autoSubscribe: false }); // Le client n'a pas besoin de s'abonner
        
        // Événements pour debug
        room.on('connected', () => {
            console.log('✅ Client connected to LiveKit room');
            appendLivekitDebug('Client connected to LiveKit room');
            updateLivekitDebugStatus('client: connected');
        });
        
        room.on('disconnected', () => {
            console.log('🔌 Client disconnected from LiveKit room');
            if(localVideoTrack) localVideoTrack.stop();
            if(localAudioTrack) localAudioTrack.stop();
        });
        
        // Connecter à la room
        appendLivekitDebug('Connecting client to LiveKit: ' + LIVEKIT_WS_URL);
        updateLivekitDebugStatus('client: connecting');
        console.log('🔌 Connecting client to LiveKit...');
        await room.connect(LIVEKIT_WS_URL, data.token);
        console.log('✅ Client connected to room:', data.roomName);
        appendLivekitDebug('Client connected to room: ' + data.roomName);
        
        // Publier les tracks
        console.log('📤 Publishing video and audio tracks...');
        appendLivekitDebug('Publishing client tracks');
        updateLivekitDebugStatus('client: publishing');
        await room.localParticipant.publishTrack(localVideoTrack);
        await room.localParticipant.publishTrack(localAudioTrack);
        console.log('✅ Client tracks published to LiveKit');
        appendLivekitDebug('Client tracks published');
        updateLivekitDebugStatus('client: published');
        
        // Créer un aperçu local pour le client
        const localPreview = document.createElement('div');
        localPreview.id = 'client-local-preview';
        localPreview.style.cssText = `
            position: fixed;
            bottom: 20px;
            right: 20px;
            width: 200px;
            height: 150px;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 8px 24px rgba(0,0,0,0.3);
            z-index: 999999;
            background: #000;
        `;
        
        const videoEl = document.createElement('video');
        videoEl.autoplay = true;
        videoEl.muted = true; // Mute local preview to avoid echo
        videoEl.playsInline = true;
        videoEl.style.cssText = 'width:100%;height:100%;object-fit:cover;';
        
        localVideoTrack.attach(videoEl);
        localPreview.appendChild(videoEl);
        
        const label = document.createElement('div');
        label.textContent = '🔴 LIVE - Vous';
        label.style.cssText = 'position:absolute;top:8px;left:8px;background:rgba(255,0,0,0.9);color:#fff;padding:4px 8px;border-radius:4px;font-size:11px;font-weight:bold;';
        localPreview.appendChild(label);
        
        const closeBtn = document.createElement('button');
        closeBtn.textContent = '✕';
        closeBtn.style.cssText = 'position:absolute;top:8px;right:8px;background:rgba(0,0,0,0.7);color:#fff;border:none;width:24px;height:24px;border-radius:50%;cursor:pointer;font-size:16px;';
        closeBtn.onclick = async () => {
            if(confirm('Voulez-vous vraiment terminer votre intervention?')) {
                await clientStopWebRTC();
            }
        };
        localPreview.appendChild(closeBtn);
        
        document.body.appendChild(localPreview);
        
        // Sauvegarder la room
        window._clientLiveKitRoom = room;
        window._clientLocalVideoTrack = localVideoTrack;
        window._clientLocalAudioTrack = localAudioTrack;
        
        console.log('✅ Client WebRTC with LiveKit started successfully');
        return true;
        
    } catch(e) {
        console.error('❌ clientStartWebRTCWithExistingSession error:', e);
        alert('Erreur lors du démarrage de l\'intervention: ' + e.message);
        return false;
    }
}

/**
 * Arrêter l'intervention côté client
 */
async function clientStopWebRTC() {
    console.log('🛑 Stopping client WebRTC...');
    
    try {
        if(window._clientLiveKitRoom) {
            await window._clientLiveKitRoom.disconnect();
            window._clientLiveKitRoom = null;
        }
        
        if(window._clientLocalVideoTrack) {
            window._clientLocalVideoTrack.stop();
            window._clientLocalVideoTrack = null;
        }
        
        if(window._clientLocalAudioTrack) {
            window._clientLocalAudioTrack.stop();
            window._clientLocalAudioTrack = null;
        }
        
        // Supprimer l'aperçu local
        const preview = document.getElementById('client-local-preview');
        if(preview) preview.remove();
        
        // Informer le serveur que l'intervention est terminée
        if(window._activeIntervention) {
            try {
                await fetch('ajax_live_action.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                    body: `action=end_intervention&live_id=${window._activeIntervention.liveId}`
                });
            } catch(e) {
                console.error('Error ending intervention on server:', e);
            }
            window._activeIntervention = null;
        }
        
        console.log('✅ Client WebRTC stopped');
        
    } catch(e) {
        console.error('❌ Error stopping client WebRTC:', e);
    }
}

async function connectProviderLiveKit(liveId){
    console.log('🎥 connectProviderLiveKit called for live_id:', liveId);
    try{
        if(window._providerLiveKitRoom){
            console.log('⚠️ Provider room already exists');
            return;
        }
        const ok = await ensureLiveKitLoaded(); 
        if(!ok){
            console.error('❌ Failed to load LiveKit SDK for provider');
            return;
        }
        
        console.log('📡 Fetching viewer token for provider...');
        const res = await fetch('../livekite/get_viewer_token.php', {
            method: 'POST',
            headers: {'Content-Type':'application/x-www-form-urlencoded'},
            body: 'live_id=' + encodeURIComponent(liveId)
        });
        const data = await res.json();
        console.log('🎫 Provider token response:', data);
        if(!data || !data.success){
            console.error('❌ Failed to get provider token');
            return;
        }
        
        // Créer le conteneur vidéo GLOBAL pour afficher l'intervention (visible par TOUS)
        let globalVideoContainer = document.getElementById('intervention-video-overlay');
        if(!globalVideoContainer){
            globalVideoContainer = document.createElement('div');
            globalVideoContainer.id = 'intervention-video-overlay';
            // IMPORTANT: Ne PAS mettre position:fixed pour que ça soit dans le flux du stream
            // Les spectateurs pourront alors voir cette vidéo et la dupliquer
            globalVideoContainer.style.cssText = 'position:absolute;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.5);z-index:100;display:flex;align-items:center;justify-content:center;pointer-events:none;';
            
            // Ajouter dans le live-video principal (pas dans body)
            const liveVideoDiv = document.querySelector('.live-video');
            if(liveVideoDiv) {
                liveVideoDiv.appendChild(globalVideoContainer);
                console.log('✅ Overlay ajouté dans .live-video (visible par tous)');
            } else {
                document.body.appendChild(globalVideoContainer);
                console.log('⚠️ Overlay ajouté dans body (fallback)');
            }
            
            const videoWrapper = document.createElement('div');
            videoWrapper.style.cssText = 'position:relative;width:90%;max-width:1200px;height:80vh;background:#000;border-radius:16px;overflow:hidden;box-shadow:0 20px 60px rgba(0,0,0,0.8);';
            
            const closeBtn = document.createElement('button');
            closeBtn.textContent = '✕ Fermer';
            closeBtn.style.cssText = 'position:absolute;top:20px;right:20px;background:rgba(255,59,48,0.9);color:#fff;border:none;padding:12px 20px;border-radius:8px;font-weight:800;cursor:pointer;z-index:10;font-size:16px;';
            closeBtn.onclick = async () => {
                try{
                    await disconnectProviderLiveKit();
                    clearActiveIntervention();
                }catch(e){ console.error('Error closing intervention:', e); }
            };
            videoWrapper.appendChild(closeBtn);
            
            const titleBar = document.createElement('div');
            titleBar.textContent = '🎥 Intervention en cours';
            titleBar.style.cssText = 'position:absolute;top:20px;left:20px;background:rgba(0,0,0,0.7);color:#fff;padding:12px 20px;border-radius:8px;font-weight:800;font-size:18px;z-index:10;';
            videoWrapper.appendChild(titleBar);
            
            globalVideoContainer.appendChild(videoWrapper);
            document.body.appendChild(globalVideoContainer);
        }
        
        const room = new window.LivekitClient.Room({ autoSubscribe: true });
        
        // Écouter l'arrivée de nouveaux participants (le client)
        room.on('trackSubscribed', (track, publication, participant) => {
            console.log('📹 Track subscribed:', track.kind, 'from', participant.identity);
            appendLivekitDebug('Provider: trackSubscribed from ' + participant.identity + ' kind=' + track.kind);
            if(track.kind === 'video'){
                const videoEl = document.createElement('video');
                videoEl.autoplay = true;
                videoEl.playsInline = true;
                videoEl.style.cssText = 'width:100%;height:100%;object-fit:contain;';
                videoEl.id = 'remote-video-' + participant.identity;
                track.attach(videoEl);
                
                const wrapper = document.querySelector('#intervention-video-overlay > div');
                if(wrapper){
                    // Enlever les anciennes vidéos
                    wrapper.querySelectorAll('video').forEach(v => v.remove());
                    wrapper.appendChild(videoEl);
                }
                console.log('✅ Remote video attached and displayed globally');
                appendLivekitDebug('Provider: remote video attached for ' + participant.identity);
            }
        });
        
        room.on('trackUnsubscribed', (track, publication, participant) => {
            console.log('📹 Track unsubscribed:', track.kind);
            const videoEl = document.getElementById('remote-video-' + participant.identity);
            if(videoEl) videoEl.remove();
        });
        
        room.on('participantDisconnected', (participant) => {
            console.log('👋 Participant disconnected:', participant.identity);
            const videoEl = document.getElementById('remote-video-' + participant.identity);
            if(videoEl) videoEl.remove();
            try{ 
                clearActiveIntervention();
                const overlay = document.getElementById('intervention-video-overlay');
                if(overlay) overlay.remove();
            }catch(e){}
            appendLivekitDebug('Provider: participant disconnected ' + participant.identity);
        });
        
        await room.connect(LIVEKIT_WS_URL, data.token);
        console.log('✅ Provider connected to room as viewer');
        window._providerLiveKitRoom = room;
    }catch(e){ 
        console.error('❌ connectProviderLiveKit err:', e); 
    }
}

async function connectClientLiveKit(liveId){
    console.log('🎥 connectClientLiveKit called for live_id:', liveId);
    try{
        if(window._clientLiveKitRoom){
            console.log('⚠️ Room already exists, trying to enable camera/mic');
            try{
                await window._clientLiveKitRoom.localParticipant.enableCameraAndMicrophone();
                const pub = window._clientLiveKitRoom.localParticipant.videoTrackPublications.values().next().value;
                const track = pub?.track;
                const videoEl = document.getElementById('client-video');
                if(track && videoEl){
                    track.attach(videoEl);
                    console.log('📹 Local video attached (existing room)');
                }
                hideClientStartButton();
                return true;
            }catch(e){
                console.warn('⚠️ enable camera/mic failed on existing room:', e);
                showClientStartButton();
                return false;
            }
        }
        console.log('📦 Loading LiveKit SDK...');
        const ok = await ensureLiveKitLoaded(); 
        if(!ok){
            console.error('❌ Failed to load LiveKit SDK');
            return false;
        }
        console.log('✅ LiveKit SDK loaded, fetching token...');
        const res = await fetch('../livekite/get_client_token.php', {
            method: 'POST',
            headers: {'Content-Type':'application/x-www-form-urlencoded'},
            body: 'live_id=' + encodeURIComponent(liveId)
        });
        const data = await res.json();
        console.log('🎫 Token response:', data);
        if(!data || !data.success){
            console.error('❌ Failed to get token:', data);
            return false;
        }
        console.log('🏠 Creating room and connecting to:', LIVEKIT_WS_URL);
        const room = new window.LivekitClient.Room({ autoSubscribe: true });
        await room.connect(LIVEKIT_WS_URL, data.token);
        console.log('✅ Connected to LiveKit room successfully');
        
        // Créer le conteneur vidéo pour le client
        let clientVideoContainer = document.getElementById('client-video-container');
        if(!clientVideoContainer){
            clientVideoContainer = document.createElement('div');
            clientVideoContainer.id = 'client-video-container';
            clientVideoContainer.style.cssText = 'position:fixed;top:80px;right:20px;width:320px;height:240px;background:#000;border-radius:12px;overflow:hidden;box-shadow:0 8px 30px rgba(0,0,0,0.6);z-index:2147483650;';
            const videoEl = document.createElement('video');
            videoEl.id = 'client-video';
            videoEl.autoplay = true;
            videoEl.playsInline = true;
            videoEl.muted = true; // Mute local video to avoid echo
            videoEl.style.cssText = 'width:100%;height:100%;object-fit:cover;';
            clientVideoContainer.appendChild(videoEl);
            document.body.appendChild(clientVideoContainer);
        }
        
        // Attach local video when published
        room.on('localTrackPublished', (publication) => {
            try{
                if(publication?.track?.kind === 'video'){
                    const videoEl = document.getElementById('client-video');
                    if(videoEl){
                        publication.track.attach(videoEl);
                        console.log('📹 Local video attached (published event)');
                    }
                }
            }catch(e){ console.warn('localTrackPublished attach err', e); }
        });

        console.log('🎤 Attempting to enable camera and microphone...');
        try{
            await room.localParticipant.enableCameraAndMicrophone();
            console.log('✅ Camera and microphone enabled successfully');
            
            // Attacher la vidéo locale
            const videoTrack = room.localParticipant.videoTrackPublications.values().next().value?.track;
            if(videoTrack){
                const videoEl = document.getElementById('client-video');
                if(videoEl){
                    videoTrack.attach(videoEl);
                    console.log('📹 Video attached to element');
                }
            }
            
            hideClientStartButton();
        }catch(e){
            console.warn('⚠️ Auto camera/mic failed, require user action:', e);
            try{
                if(!window.isSecureContext && location.hostname !== 'localhost'){
                    showLiveBubble(LIVE_ID, { type:'system', text:'⚠️ Caméra bloquée sur mobile sans HTTPS. Ouvrez le site en HTTPS.' });
                }
            }catch(_){}
            showClientStartButton();
        }
        window._clientLiveKitRoom = room;
        window._clientLiveKitSessionId = data.session_id;
        return true;
    }catch(e){ 
        console.error('❌ connectClientLiveKit err:', e); 
        showClientStartButton();
    }
    return false;
}

async function disconnectClientLiveKit(){
    try{
        if(window._clientLiveKitRoom){
            try{ await window._clientLiveKitRoom.localParticipant.setMicrophoneEnabled(false); }catch(_){ }
            try{ await window._clientLiveKitRoom.localParticipant.setCameraEnabled(false); }catch(_){ }
            await window._clientLiveKitRoom.disconnect();
        }
        // Supprimer le conteneur vidéo
        const container = document.getElementById('client-video-container');
        if(container) container.remove();
    }catch(e){ console.error('disconnectClientLiveKit err', e); }
    window._clientLiveKitRoom = null;
    window._clientLiveKitSessionId = null;
}

async function disconnectProviderLiveKit(){
    try{
        if(window._providerLiveKitRoom){
            await window._providerLiveKitRoom.disconnect();
        }
        // Supprimer l'overlay vidéo global
        const overlay = document.getElementById('intervention-video-overlay');
        if(overlay) overlay.remove();

        // Supprimer ou masquer le flux vidéo principal du fournisseur
        const liveDiv = document.querySelector('.live-video');
        if(liveDiv){
            const videoEl = liveDiv.querySelector('video');
            if(videoEl){
                videoEl.pause();
                videoEl.src = '';
                videoEl.style.display = 'none';
            }
        }

        // Fermer la PeerConnection WebRTC du fournisseur
        if(window.LiveVideoSystem && window.LiveVideoSystem.peerConnection){
            try {
                window.LiveVideoSystem.peerConnection.close();
                window.LiveVideoSystem.peerConnection = null;
                console.log('✅ PeerConnection WebRTC fournisseur fermée');
            } catch(e) {
                console.error('❌ Erreur fermeture PeerConnection:', e);
            }
        }
    }catch(e){ console.error('disconnectProviderLiveKit err', e); }
    window._providerLiveKitRoom = null;
}

/**
 * Connecter un spectateur à LiveKit pour voir l'intervention
 * Similaire à connectProviderLiveKit mais pour les spectateurs
 */
async function connectSpectatorToLiveKit(intervention, videoElement, loadingMsg, messageDiv = null) {
    console.log('🎥 connectSpectatorToLiveKit appelée pour live_id:', intervention.live_id);
    
    try {
        // Afficher le chargement
        videoElement.style.display = 'none';
        loadingMsg.style.display = 'block';
        loadingMsg.innerHTML = '<div style="color:#74c0fc">📡 Connexion LiveKit...</div>';
        
        // Charger le SDK LiveKit si nécessaire
        const ok = await ensureLiveKitLoaded();
        if(!ok) {
            console.error('❌ Impossible de charger LiveKit SDK');
            loadingMsg.innerHTML = '<div style="color:#ff6b6b">❌ Erreur SDK LiveKit</div>';
            return;
        }
        
        console.log('📡 Récupération du token spectateur...');
        appendLivekitDebug('Spectator: requesting token');
        updateLivekitDebugStatus('spectator: fetching token');
        
        // Récupérer un token viewer pour ce spectateur
        const res = await fetch('../livekite/get_viewer_token.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: 'live_id=' + encodeURIComponent(intervention.live_id)
        });
        
        const data = await res.json();
        console.log('🎫 Token spectateur reçu:', data);
        
        if(!data || !data.success) {
            console.error('❌ Échec récupération token spectateur');
            loadingMsg.innerHTML = '<div style="color:#ff6b6b">❌ Token non disponible</div>';
            return;
        }
        
        console.log('🏠 Création de la room spectateur...');
        appendLivekitDebug('Spectator: creating room object');
        updateLivekitDebugStatus('spectator: connecting');
        
        // Créer une room LiveKit
        const room = new window.LivekitClient.Room({ autoSubscribe: true });
        
        // Écouter quand un participant rejoint
        room.on('participantConnected', (participant) => {
            console.log('👤 Participant connecté:', participant.identity, 'tracks:', participant.trackPublications.size);
            loadingMsg.innerHTML = '<div style="color:#74c0fc">⏳ En attente du flux vidéo de ' + participant.identity + '...</div>';
        });
        
        // Écouter l'arrivée des tracks vidéo
        room.on('trackSubscribed', (track, publication, participant) => {
            console.log('📹 Track reçu:', track.kind, 'de', participant.identity);
            
            if(track.kind === 'video') {
                console.log('✅ Track vidéo reçu - attachement à videoElement');
                
                // Attacher la vidéo à notre élément PiP
                track.attach(videoElement);
                
                // Afficher la vidéo
                videoElement.style.display = 'block';
                videoElement.style.visibility = 'visible';
                videoElement.style.opacity = '1';
                loadingMsg.style.display = 'none';
                if(messageDiv) messageDiv.style.display = 'none';
                
                console.log('✅ Vidéo spectateur affichée avec succès');
                
                // Lancer la lecture
                videoElement.play().catch(e => {
                    console.warn('⚠️ Autoplay bloqué:', e);
                    loadingMsg.innerHTML = '<div style="color:#ffd43b; cursor:pointer; padding:10px; background:rgba(0,0,0,0.8); border-radius:8px; text-align:center;" onclick="this.previousElementSibling.play(); this.style.display=\'none\';">▶️ Cliquer pour lire</div>';
                    loadingMsg.style.display = 'block';
                });
            }
        });
        
        room.on('trackUnsubscribed', (track, publication, participant) => {
            console.log('📹 Track désinscrit:', track.kind);
            if(track.kind === 'video') {
                track.detach(videoElement);
                videoElement.style.display = 'none';
                loadingMsg.style.display = 'block';
                loadingMsg.innerHTML = '<div style="color:#ffd43b">⏸️ Vidéo interrompue</div>';
            }
        });
        
        room.on('participantDisconnected', (participant) => {
            console.log('👋 Participant déconnecté:', participant.identity);
            videoElement.style.display = 'none';
            loadingMsg.style.display = 'block';
            loadingMsg.innerHTML = '<div style="color:#ffd43b">👋 Intervention terminée</div>';
        });
        
        // Se connecter à la room
        appendLivekitDebug('Spectator: connecting to ' + LIVEKIT_WS_URL);
        console.log('🔌 Connexion à LiveKit avec URL:', LIVEKIT_WS_URL);
        await room.connect(LIVEKIT_WS_URL, data.token);
        console.log('✅ Spectateur connecté à la room LiveKit');
        appendLivekitDebug('Spectator connected to room: ' + data.roomName);
        updateLivekitDebugStatus('spectator: connected');
        
        // Vérifier s'il y a déjà des participants avec des tracks vidéo
        const participants = Array.from(room.remoteParticipants.values());
        console.log('👥 Participants dans la room:', participants.length);
        
        if(participants.length === 0) {
            loadingMsg.innerHTML = '<div style="color:#ffd43b">⏳ En attente qu\'un client intervienne...</div>';
        } else {
            // Vérifier si des tracks sont déjà publiés
            let hasVideoTrack = false;
            participants.forEach(p => {
                console.log('   - ' + p.identity + ' (tracks: ' + p.trackPublications.size + ')');
                p.trackPublications.forEach((pub, key) => {
                    console.log('     * Track:', pub.kind, 'source:', pub.source);
                    if(pub.kind === 'video' && pub.track) {
                        hasVideoTrack = true;
                        // Attacher immédiatement
                        pub.track.attach(videoElement);
                        videoElement.style.display = 'block';
                        loadingMsg.style.display = 'none';
                        if(messageDiv) messageDiv.style.display = 'none';
                        videoElement.play().catch(e => console.warn('Autoplay:', e));
                    }
                });
            });
            
            if(!hasVideoTrack) {
                loadingMsg.innerHTML = '<div style="color:#ffd43b">⏳ En attente de la vidéo du client...</div>';
            }
        }
        
        // Stocker la room pour déconnexion ultérieure
        window.spectatorInterventionRoom = room;
        
    } catch(e) {
        console.error('❌ Erreur connectSpectatorToLiveKit:', e);
        loadingMsg.innerHTML = `
            <div style="color:#ff6b6b; padding:10px;">
                ❌ Erreur connexion: ${e.message}
            </div>
        `;
        loadingMsg.style.display = 'block';
    }
}

async function endInterventionFlow(){
    try{
        const liveId = (window._activeIntervention && window._activeIntervention.liveId) ? window._activeIntervention.liveId : LIVE_ID;
        const targetCust = (window._activeIntervention && window._activeIntervention.clientId) ? window._activeIntervention.clientId : (typeof CURRENT_CUST_ID !== 'undefined' ? CURRENT_CUST_ID : null);
        let sessionId = (window._activeIntervention && window._activeIntervention.sessionId) ? window._activeIntervention.sessionId : (window.LiveVideoSystem && window.LiveVideoSystem.session_id ? window.LiveVideoSystem.session_id : null);
        // Si sessionId absent, essayer de le récupérer via AJAX
        if(!sessionId && liveId && targetCust){
            try {
                const res = await fetch(`../livekite/get_session_id.php?live_id=${liveId}&client_id=${targetCust}`);
                const data = await res.json();
                if(data && data.success && data.session_id){
                    sessionId = data.session_id;
                }
            }catch(e){ console.error('get_session_id AJAX err', e); }
        }
        const payloadObj = { target_cust_id: targetCust, session_id: sessionId };
        const requestBody = { live_id: liveId, cust_id: CURRENT_CUST_ID, action: 'intervention_ended', payload: JSON.stringify(payloadObj) };
        console.log('🟢 endInterventionFlow: sending AJAX', requestBody);
        const response = await fetch('../ajax_live_activity.php', {
            method: 'POST',
            credentials: 'same-origin',
            headers: {'Content-Type':'application/json'},
            body: JSON.stringify(requestBody)
        });
        const respJson = await response.json().catch(()=>null);
        console.log('🟢 endInterventionFlow: server response', respJson);
    }catch(e){ console.error('endInterventionFlow err', e); }
}

async function requestIntervene(live_id, provider_id){
    const res = await fetch('/request_intervene.php', {
        method: 'POST',
        body: new URLSearchParams({ live_id, provider_id })
    });
    const data = await res.json();
    alert(data.message);
}

async function loadPendingRequests(live_id){
    const res = await fetch(`../livekite/get_pending_requests.php?live_id=${live_id}`);
    const requests = await res.json();
    let html = '';
    requests.forEach(r => {
        html += `<div style="padding:8px;background:rgba(255,255,255,0.04);border-radius:8px;margin:6px 0;display:flex;justify-content:space-between;align-items:center">
                    <span>${r.cust_name || 'Client ' + (r.client_id || '')}</span>
                    <button onclick="acceptRequest(${r.session_id})" style="background:#0b74de;color:#fff;border:none;padding:6px 12px;border-radius:6px;cursor:pointer;font-weight:600">Accepter</button>
                 </div>`;
    });
    document.getElementById('requests').innerHTML = html || '<div style="opacity:0.7">Aucune demande en attente</div>';
}

async function acceptRequest(session_id){
    try {
        const res = await fetch('../livekite/accept_request.php', {
            method: 'POST',
            body: new URLSearchParams({ session_id })
        });
        const data = await res.json();
        if(data.success){
            console.log('✅ Intervention acceptée', { session_id, roomName: data.roomName });
            await joinAsSpeaker(data.token, data.roomName, session_id);
        } else {
            alert('❌ ' + (data.message || 'Erreur lors de l\'acceptation'));
        }
    } catch(e) {
        console.error('Erreur acceptRequest:', e);
        alert('Erreur: ' + e.message);
    }
}

async function joinAsSpeaker(token, roomName, session_id){
    try {
        console.log('🎤 Connexion à LiveKit...', { roomName, session_id });
        
        const room = new window.LivekitClient.Room();
        await room.connect(LIVEKIT_WS_URL, token);
        console.log('✅ Connecté à LiveKit');
        
        await room.localParticipant.enableCameraAndMicrophone();
        console.log('✅ Caméra et microphone activés');
        
        room.on('participantConnected', participant => {
            console.log('👤 ' + participant.identity + ' rejoint le live');
        });
        
        room.on('participantDisconnected', participant => {
            console.log('👤 ' + participant.identity + ' a quitté le live');
        });
        
        // Garder la session active
        window._currentLiveKitRoom = room;
        window._currentSessionId = session_id;
        
    } catch(e) {
        console.error('Erreur joinAsSpeaker:', e);
        alert('Erreur connexion: ' + e.message);
    }
}

async function endIntervention(session_id){
    try {
        // 1. Récupérer session_id et live_id si pas fournis
        if(!session_id) {
            session_id = window.LiveVideoSystem?.session_id;
        }
        let live_id = window.LiveVideoSystem?.live_id;
        
        // Fallback: Si pas de live_id, chercher dans le DOM
        if(!live_id) {
            const urlParams = new URLSearchParams(window.location.search);
            live_id = urlParams.get('live_id') || urlParams.get('id');
        }
        
        const client_id = CURRENT_CUST_ID;
        
        console.log('📞 Client termine intervention:', { session_id, live_id, client_id });
        
        if(!session_id || !live_id) {
            console.error('❌ Erreur: session_id ou live_id manquant!', { session_id, live_id });
            if(typeof showToast === 'function') {
                showToast('error', '❌ Session invalide');
            }
            return;
        }
        
        // 2. Fermer la WebRTC connection IMMÉDIATEMENT
        if(window.peerConnection) {
            window.peerConnection.close();
            window.peerConnection = null;
            console.log('🔌 WebRTC fermée');
        }
        
        // 3. Fermer la room LiveKit
        if(window._currentLiveKitRoom) {
            await window._currentLiveKitRoom.disconnect();
            console.log('✅ Déconnecté de LiveKit');
        }
        
        // 4. Arrêter les tracks audio/vidéo
        if(window.localStream) {
            window.localStream.getTracks().forEach(track => track.stop());
            window.localStream = null;
            console.log('🛑 Streams fermés');
        }
        
        // 5. Notifier le serveur que le client a terminé
        console.log('📤 Appel client_end_intervention.php avec:', { session_id, live_id, client_id });
        const notifyRes = await fetch('../livekite/client_end_intervention.php', {
            method: 'POST',
            body: new URLSearchParams({ 
                session_id: session_id,
                live_id: live_id,
                client_id: client_id
            })
        });
        const notifyData = await notifyRes.json();
        
        console.log('📥 Réponse client_end_intervention.php:', notifyData);
        
        if(!notifyData.success) {
            console.error('⚠️ Erreur notification:', notifyData.error);
        } else {
            console.log('✅ Notification envoyée au provider - Event créé!');
        }
        
        // 6. Appeler end_intervention.php
        const res = await fetch('../livekite/end_intervention.php', {
            method: 'POST',
            body: new URLSearchParams({ session_id })
        });
        const data = await res.json();
        
        // 7. Masquer l'interface vidéo
        setTimeout(() => {
            const videoInterface = document.getElementById('live-video-interface');
            if(videoInterface) {
                videoInterface.style.display = 'none';
                console.log('✅ Interface vidéo masquée');
            }
            
            // 8. Afficher le live à nouveau
            const liveDiv = document.querySelector('[data-live-id="' + live_id + '"]');
            if(liveDiv) {
                liveDiv.style.display = 'block';
                console.log('✅ Retour au live normal');
            }
            
            if(data.success) {
                if(typeof showToast === 'function') {
                    showToast('success', '✅ Intervention terminée');
                }
                window._currentLiveKitRoom = null;
                window._currentSessionId = null;
            } else {
                if(typeof showToast === 'function') {
                    showToast('error', '❌ ' + (data.message || 'Erreur lors de la terminaison'));
                }
            }
        }, 500);
        
    } catch(e) {
        console.error('Erreur endIntervention:', e);
        if(typeof showToast === 'function') {
            showToast('error', '❌ Erreur: ' + e.message);
        }
    }
}
</script>

<script>




</script>

</body>
</html>
