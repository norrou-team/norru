<?php
// Simple server-rendered Coupons & Loyalty panel
// Expects $pdo and $boutique (array with id and nom_boutique) available in caller
<script>
// Minimal client-side dynamic mode: create charts from embedded JSON
(function(){
  const btn = document.getElementById('couponsToggleDynamic');
  const exportBtn = document.getElementById('couponsExportCsv');
  const currencySelect = document.getElementById('couponsCurrency');
  const dataEl = document.getElementById('couponsPanelData');
  if(!dataEl) return;
  const pdata = JSON.parse(dataEl.textContent || '{}');
  let dynamic = false;
  let charts = [];

  // default conversion rate 1 EUR = 655.957 FCFA (if you want a different rate, change below)
  let eurToFcfaRate = 655.957;

  function downloadCsv(filename, rows){
    const csv = rows.map(r=> r.map(c=> '"'+String(c).replace(/"/g,'""')+'"').join(',')).join('\n');
    const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a'); a.href = url; a.download = filename; document.body.appendChild(a); a.click(); a.remove(); URL.revokeObjectURL(url);
  }

  function formatCurrencyFromEUR(eurValue, currency){
    currency = currency || (currencySelect ? currencySelect.value : 'EUR');
    const v = Number(eurValue) || 0;
    if(currency === 'FCFA'){
      // show as integer FCFA
      return Math.round(v * eurToFcfaRate).toLocaleString('fr-FR');
    }
    // default EUR with 2 decimals
    return v.toFixed(2).replace('.',',');
  }

  function updateCurrencyDisplay(){
    const cur = currencySelect ? currencySelect.value : 'EUR';
    const sym = cur === 'FCFA' ? 'FCFA' : '€';
    document.querySelectorAll('.currencySymbol').forEach(el=> el.textContent = sym);
    document.querySelectorAll('.currencyValue').forEach(el=>{
      const eur = parseFloat(el.getAttribute('data-eur')) || 0;
      el.textContent = formatCurrencyFromEUR(eur, cur);
    });
  }

  // export CSV with converted values
  if(exportBtn){
    exportBtn.addEventListener('click', function(){
      const from = (pdata.last7 && pdata.last7[0]) || '';
      const to = (pdata.last7 && pdata.last7[pdata.last7.length-1]) || '';
      const bname = (pdata.boutique_name || '').replace(/[^a-z0-9_\-]/ig,'') || 'boutique';
      const filename = `coupons_${bname}_${from}_to_${to}.csv`;
      <?php
      // Rewritten coupons_loyalty_panel.php
      // The file now renders server-side tables and provides an embedded JSON for optional dynamic charts.
      if (!isset($pdo)) {
          echo '<div class="alert alert-danger">Erreur: base de données non disponible.</div>';
          return;
      }
      // (The main logic is at top of file in previous section — file updated.)
