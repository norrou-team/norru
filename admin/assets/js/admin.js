/* ===== Nouru Admin — Realtime & utilities ===== */
(function(){
  const CFG = window.__NOURU_ADMIN__ || {};
  const BASE = CFG.base || '';
  const INTERVAL = Math.max(5000, CFG.refreshInterval || 15000);

  // ---------- Helpers ----------
  function qs(s, c){return (c||document).querySelector(s)}
  function qsa(s, c){return Array.from((c||document).querySelectorAll(s))}
  function fmt(n){return (n==null||isNaN(n))?'—':Number(n).toLocaleString('fr-FR')}
  function money(n){return (n==null||isNaN(n))?'—':Number(n).toLocaleString('fr-FR')+' FC'}
  function toast(msg, type){
    const t = document.createElement('div');
    t.textContent = msg;
    t.style.cssText = 'position:fixed;top:20px;right:20px;z-index:9999;padding:12px 18px;border-radius:10px;font-size:13px;font-weight:600;color:#fff;background:'+(type==='err'?'#B91C1C':type==='warn'?'#B45309':'#141414')+';box-shadow:0 10px 30px rgba(0,0,0,.3);animation:slideIn .3s';
    document.body.appendChild(t);
    setTimeout(()=>{t.style.opacity='0';t.style.transform='translateX(10px)';t.style.transition='all .3s';setTimeout(()=>t.remove(),300)},3200);
  }
  window.NouruAdmin = { toast };

  // ---------- Realtime stats polling ----------
  async function fetchStats(){
    try{
      const r = await fetch(BASE + '/api/stats.php?t=' + Date.now(), { credentials:'same-origin' });
      if(!r.ok) throw new Error('HTTP '+r.status);
      const d = await r.json();
      if(!d.ok) return;
      // Mettre à jour toutes les cartes avec data-stat
      qsa('[data-stat]').forEach(el=>{
        const k = el.getAttribute('data-stat');
        if(d.stats[k] !== undefined){
          const v = d.stats[k];
          const isMoney = el.hasAttribute('data-money');
          el.textContent = isMoney ? money(v) : fmt(v);
        }
      });
      // Badges de nav (ex: nouvelles commandes)
      qsa('[data-badge]').forEach(el=>{
        const k = el.getAttribute('data-badge');
        if(d.badges && d.badges[k] !== undefined){
          const v = Number(d.badges[k])||0;
          el.textContent = v > 99 ? '99+' : v;
          el.style.display = v > 0 ? '' : 'none';
        }
      });
      // Dernière mise à jour
      const stamp = qs('[data-last-update]');
      if(stamp){ stamp.textContent = new Date().toLocaleTimeString('fr-FR'); }
    }catch(e){ /* silent */ }
  }

  // ---------- Realtime tables polling ----------
  async function fetchFeed(container){
    const url = container.getAttribute('data-feed');
    if(!url) return;
    try{
      const r = await fetch(BASE + url + (url.includes('?')?'&':'?') + 't=' + Date.now(), { credentials:'same-origin' });
      if(!r.ok) return;
      const html = await r.text();
      container.innerHTML = html;
    }catch(e){}
  }

  // ---------- Confirmer destructive actions ----------
  document.addEventListener('click', function(e){
    const el = e.target.closest('[data-confirm]');
    if(!el) return;
    if(!confirm(el.getAttribute('data-confirm'))){ e.preventDefault(); e.stopPropagation(); }
  });

  // ---------- AJAX action buttons (activate/suspend/approve/reject) ----------
  document.addEventListener('click', async function(e){
    const btn = e.target.closest('[data-action]');
    if(!btn) return;
    e.preventDefault();
    const action = btn.getAttribute('data-action');
    const entity = btn.getAttribute('data-entity');
    const id = btn.getAttribute('data-id');
    const confirmMsg = btn.getAttribute('data-confirm');
    if(confirmMsg && !confirm(confirmMsg)) return;
    // Motif demandé (refus d'une boutique : le vendeur le voit dans l'app).
    const reasonPrompt = btn.getAttribute('data-reason-prompt');
    let reason = '';
    if(reasonPrompt){ reason = (prompt(reasonPrompt) || '').trim(); if(!reason) return; }
    btn.disabled = true;
    const originalLabel = btn.innerHTML;
    btn.innerHTML = '…';
    try{
      const fd = new FormData();
      fd.append('action', action);
      fd.append('entity', entity);
      fd.append('id', id);
      fd.append('csrf_token', CFG.csrf || '');
      if(reason) fd.append('reason', reason);
      const r = await fetch(BASE + '/api/actions.php', { method:'POST', body:fd, credentials:'same-origin' });
      const d = await r.json();
      if(d.ok){
        toast(d.message || 'Action réussie', 'ok');
        // Mise à jour live de la ligne (optionnel)
        const row = btn.closest('tr,[data-row]');
        if(d.new_status && row){
          const bEl = row.querySelector('[data-status]');
          if(bEl) bEl.textContent = d.new_status;
        }
        // Refresh feed si demandé
        if(btn.hasAttribute('data-refresh-feed')){
          const feed = document.querySelector('[data-feed]');
          if(feed) fetchFeed(feed);
        }
        // Refresh stats
        fetchStats();
      } else {
        toast(d.error || 'Erreur', 'err');
      }
    }catch(err){
      toast('Erreur réseau', 'err');
    } finally {
      btn.disabled = false;
      btn.innerHTML = originalLabel;
    }
  });

  // ---------- Lancer les boucles de polling ----------
  function startRealtime(){
    fetchStats();
    qsa('[data-feed]').forEach(fetchFeed);
    setInterval(()=>{
      if(document.visibilityState === 'visible'){
        fetchStats();
        qsa('[data-feed]').forEach(fetchFeed);
      }
    }, INTERVAL);
  }

  // ---------- Charts auto-refresh ----------
  window.__charts = window.__charts || {};
  async function refreshChart(canvasId, endpoint){
    try{
      const separator = endpoint.includes('?') ? '&' : '?';
      const r = await fetch(BASE + endpoint + separator + 't=' + Date.now(), { credentials:'same-origin' });
      const d = await r.json();
      if(!d.ok) return;
      const ch = window.__charts[canvasId];
      if(!ch) return;
      ch.data.labels = d.labels;
      ch.data.datasets.forEach((ds,i)=>{ if(d.series[i]) ds.data = d.series[i].data; });
      ch.update('none');
    }catch(e){}
  }
  window.NouruAdmin.refreshChart = refreshChart;

  if(document.readyState === 'loading'){
    document.addEventListener('DOMContentLoaded', startRealtime);
  } else {
    startRealtime();
  }
})();
