<?php require_once('header.php'); ?>


<section class="content">
	<div class="row">
		<div class="col-md-12">

			<?php


// Ensure boutique logged
if (!isset($_GET['id'])) {
    echo "Accès refusé.";
    exit;
}
$boutiqueId = intval($_GET['id']);
$nom_boutique= ($_GET['boutique']) ? trim($_GET['boutique']) : '';
// Generate CSRF token if not present
if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(24));

// Load boutique products for selection
$stmt = $pdo->prepare("SELECT p_id, p_name FROM tbl_product WHERE nom_boutique = :b AND actif = 1 ORDER BY p_name ASC");
$stmt->execute([':b'=>$nom_boutique]);
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>



<section class="content-header">
    <h1>Créer un coupon</h1>
</section>

<section class="content">
    <div class="row">
        <div class="col-md-12">

            <?php if (!empty($success_message)): ?>
                <div class="callout callout-success">
                    <p><?php echo $success_message; ?></p>
                </div>
            <?php endif; ?>

            <?php if (!empty($info_message)): ?>
                <div class="callout callout-info">
                    <p><?php echo $info_message; ?></p>
                </div>
            <?php endif; ?>

                 <div class="box box-info">
                    <div class="box-body">
                       <form id="couponForm" method="post" action="create_coupon.php?id=<?php echo htmlspecialchars($boutiqueId); ?>&boutique=<?php echo urlencode($nom_boutique); ?>" class="card">
    <div id="couponAlerts" role="status" aria-live="polite" style="margin-bottom:12px"></div>

    <div class="form-header mb-3" style="display:flex;justify-content:space-between;align-items:center;">
      <div>
        <h3 style="margin:0;font-size:18px">Nouveau coupon</h3>
        <div class="admin-note">Boutique: <strong><?=htmlspecialchars($nom_boutique)?></strong></div>
      </div>
      <div>
        <button type="button" class="btn" onclick="document.getElementById('couponForm').reset();">Réinitialiser</button>
      </div>
    </div>

    <div class="mb-3">
      <label class="form-label">Type de coupon</label>
      <select name="type" id="type" class="form-select styled-select" required>
        <option value="code">Code (client saisit)</option>
        <option value="automatic">Automatique</option>
      </select>
      <div class="admin-note">Choisissez si le client doit entrer un code ou si le coupon s'applique automatiquement.</div>
    </div>

    <div class="mb-3" id="codeGroup">
      <label class="form-label">Code du coupon <span class="admin-note">(ex: BOUTIQUE10)</span></label>
      <div style="display:flex;gap:8px;align-items:center">
        <input name="code" id="code" type="text" class="form-control" maxlength="64" placeholder="Laissez vide pour coupon automatique" />
        <div class="admin-note" style="white-space:nowrap;color:var(--muted);font-size:13px">Max 64 caractères</div>
      </div>
    </div>

    <div class="row">
      <div class="col-md-6 mb-3">
        <label class="form-label">Type de réduction</label>
        <select name="discount_type" class="form-select" required>
          <option value="percentage">Pourcentage (%)</option>
          <option value="fixed">Montant fixe</option>
        </select>
      </div>
      <div class="col-md-6 mb-3">
        <label class="form-label">Valeur de la réduction</label>
        <input name="discount_value" type="number" step="0.01" min="0" class="form-control" required />
        <div class="admin-note">Si vous utilisez un pourcentage, saisissez un nombre entre 1 et 80.</div>
      </div>
    </div>

    <div class="mb-3">
      <label class="form-label">Réduction maximale <span class="admin-note">(optionnel)</span></label>
      <input name="max_discount" type="number" step="0.01" class="form-control" />
      <div class="admin-note">Montant maximum que le coupon peut rembourser (laisser vide si non applicable).</div>
    </div>

    <div class="mb-3">
      <label class="form-label">Montant minimum de commande</label>
      <input name="min_order_amount" type="number" step="0.01" class="form-control" value="0" />
      <div class="admin-note">Commande minimale requise pour que le coupon soit applicable.</div>
    </div>

    <div class="row">
      <div class="col-md-6 mb-3">
        <label class="form-label">Date début</label>
        <input name="start_date" type="datetime-local" class="form-control" />
      </div>
      <div class="col-md-6 mb-3">
        <label class="form-label">Date fin</label>
        <input name="end_date" type="datetime-local" class="form-control" />
      </div>
    </div>

    <div class="mb-3 form-check">
      <input name="is_automatic" id="is_automatic" type="checkbox" class="form-check-input" value="1" />
      <label class="form-check-label" for="is_automatic">Appliquer automatiquement</label>
      <div class="admin-note">Si activé, le coupon sera appliqué automatiquement lorsque les conditions sont remplies.</div>
    </div>

    <div class="row">
      <div class="col-md-4 mb-3">
        <label class="form-label">Limite totale d'utilisation <span class="admin-note">(optionnel)</span></label>
        <input name="usage_limit" type="number" class="form-control" />
      </div>
      <div class="col-md-4 mb-3">
        <label class="form-label">Limite par client</label>
        <input name="per_user_limit" type="number" class="form-control" value="1" />
      </div>
      <div class="col-md-4 mb-3">
        <label class="form-label">Groupe cible</label>
        <select name="target_group" class="form-select">
          <option value="all">Tous</option>
          <option value="followers">Followers</option>
          <option value="new_customers">Nouveaux clients</option>
          <option value="birthday">Anniversaire</option>
        </select>
      </div>
    </div>

    <div class="mb-3">
      <label class="form-label">Appliquer sur</label>
      <div style="display:flex;gap:12px;align-items:center">
        <label class="form-check" style="display:flex;align-items:center;gap:8px"><input class="form-check-input" type="radio" name="apply_on" id="apply_on_all" value="all" checked> <span>Toute la boutique</span></label>
        <label class="form-check" style="display:flex;align-items:center;gap:8px"><input class="form-check-input" type="radio" name="apply_on" id="apply_on_products" value="products"> <span>Produits précis</span></label>
      </div>
    </div>

    <div class="mb-3" id="productsSelect" style="display:none;">
      <label class="form-label">Sélectionner les produits <span class="admin-note">(Ctrl/Cmd+clic pour multi)</span></label>
      <select name="product_ids[]" class="form-select" multiple size="6">
        <?php foreach($products as $p): ?>
          <option value="<?=htmlspecialchars($p['p_id'])?>"><?=htmlspecialchars($p['p_name'])?></option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="mb-3">
      <label class="form-label">Description publique</label>
      <textarea name="description" class="form-control" rows="2" placeholder="Texte court affiché aux clients"></textarea>
    </div>

    <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;margin-top:8px">
      <input type="hidden" name="csrf_token" value="<?=htmlspecialchars($_SESSION['csrf_token'])?>" />
      <div></div>
      <button type="submit" class="btn btn-primary">Créer le coupon</button>
    </div>
  </form>

                    </div>
                </div>
           

        </div>
    </div>
</section>



























<script>
document.getElementById('type').addEventListener('change', function(){
  document.getElementById('codeGroup').style.display = (this.value === 'code') ? 'block' : 'none';
});
document.querySelectorAll('input[name="apply_on"]').forEach(function(el){
  el.addEventListener('change', function(){
    document.getElementById('productsSelect').style.display = (this.value === 'products') ? 'block' : 'none';
  });
});

// AJAX submit to get structured alerts back from server
document.addEventListener('DOMContentLoaded', function(){
  const form = document.getElementById('couponForm');
  const alertsEl = document.getElementById('couponAlerts');
  const startInput = document.querySelector('input[name="start_date"]');
  const endInput = document.querySelector('input[name="end_date"]');
  const submitBtn = form.querySelector('button[type="submit"]');

  // Prefill start_date with now if empty
  if (startInput && !startInput.value) {
    const now = new Date();
    const isoLocal = now.toISOString().slice(0,16);
    startInput.value = isoLocal;
  }

  function clearAlerts(){ alertsEl.innerHTML = ''; }
  function renderAlerts(list){
    clearAlerts();
    if (!list || !Array.isArray(list)) return;
    list.forEach(a => {
      const div = document.createElement('div');
      const t = a.type || 'info';
      let cls = 'info';
      if (t==='error') cls='danger'; else if (t==='warning') cls='warning'; else if (t==='success') cls='success';
      div.className = 'alert alert-' + cls + ' alert-dismissible';
      div.style.marginBottom = '8px';
      // close button
      const btn = document.createElement('button'); btn.type='button'; btn.className='close'; btn.style.marginLeft='12px'; btn.innerHTML='×';
      btn.addEventListener('click', ()=>{ div.remove(); });
      const span = document.createElement('span'); span.textContent = a.message || JSON.stringify(a);
      div.appendChild(span);
      div.appendChild(btn);
      alertsEl.appendChild(div);
    });
  }

  function validateForm(){
    const errors = [];
    const type = (form.querySelector('select[name="type"]')?.value || 'code');
    const code = (form.querySelector('input[name="code"]')?.value || '').trim();
    const discountType = (form.querySelector('select[name="discount_type"]')?.value || 'percentage');
    const discountValue = parseFloat(form.querySelector('input[name="discount_value"]')?.value || '0');
    const applyOn = (form.querySelector('input[name="apply_on"]:checked')?.value || 'all');

    if (type === 'code' && code === '') errors.push('Le code est requis pour un coupon de type code.');
    if (!['percentage','fixed'].includes(discountType)) errors.push('Type de réduction invalide.');
    if (!(discountValue > 0)) errors.push('Valeur de réduction invalide.');
    if (discountType === 'percentage' && discountValue > 80) errors.push('La valeur de réduction ne peut dépasser 80% (contrôle client).');

    if (applyOn === 'products'){
      const sel = form.querySelector('select[name="product_ids[]"]');
      if (!sel || sel.selectedOptions.length === 0) errors.push('Sélectionne au moins un produit si le coupon s\'applique sur des produits précis.');
    }

    // Dates
    const s = startInput?.value;
    const e = endInput?.value;
    if (s && e){
      const sTs = Date.parse(s);
      const eTs = Date.parse(e);
      if (isNaN(sTs) || isNaN(eTs)) errors.push('Format de date invalide.');
      else {
        if (eTs <= sTs) errors.push('La date de fin doit être supérieure à la date de début.');
        const maxMs = 90 * 24 * 60 * 60 * 1000;
        if ((eTs - sTs) > maxMs) errors.push('La durée maximale d\'un coupon est de 90 jours.');
      }
    }

    return errors;
  }

  form.addEventListener('submit', async function(ev){
    ev.preventDefault();
    clearAlerts();
    const clientErrors = validateForm();
    if (clientErrors.length > 0){
      renderAlerts(clientErrors.map(m => ({type:'error', message:m}))); return;
    }

    // proceed to submit via fetch
    const fd = new FormData(form);
    try{
      // If applying on products, validate product metadata server-side before final submit
      const applyOn = (form.querySelector('input[name="apply_on"]:checked')?.value || 'all');
      const discountType = form.querySelector('select[name="discount_type"]')?.value || 'percentage';
      const discountValue = parseFloat(form.querySelector('input[name="discount_value"]')?.value || '0');
      if (applyOn === 'products'){
        const sel = form.querySelector('select[name="product_ids[]"]');
        const ids = Array.from(sel.selectedOptions).map(o=>o.value);
        if (ids.length > 0){
          const metaRes = await fetch('ajax_product_meta.php', { method: 'POST', body: new URLSearchParams({ product_ids: ids.join(','), boutique: '<?php echo addslashes($nom_boutique); ?>' }) });
          const metaJson = await metaRes.json();
          if (!metaJson || !metaJson.success){
            renderAlerts([{type:'error', message:'Impossible de valider les produits sélectionnés.'}]); submitBtn.disabled = false; return;
          }
          const prodErrors = [];
          (metaJson.products || []).forEach(p => {
            if (p.on_promotion) prodErrors.push(`Produit ${p.p_name} est en promotion — coupon non autorisé.`);
            if (discountType === 'fixed' && discountValue > 0 && p.p_current_price > 0 && discountValue > (p.p_current_price * 0.8)) prodErrors.push(`Réduction fixe (${discountValue}) dépasse 80% du produit ${p.p_name}.`);
          });
          if (prodErrors.length > 0){ renderAlerts(prodErrors.map(m=>({type:'error',message:m}))); submitBtn.disabled = false; return; }
        }
      }

      submitBtn.disabled = true;
      const res = await fetch(form.action, { method: 'POST', body: fd });
      const json = await res.json();
      if (!json) throw new Error('Réponse invalide du serveur');
      if (json.success){
        renderAlerts(json.alerts || [{type:'success', message:'Coupon créé.'}]);
        form.querySelectorAll('input,select,button,textarea').forEach(el=>el.disabled=true);
        const link = document.createElement('a'); link.href = 'coupons.php?boutique='+encodeURIComponent('<?php echo addslashes($nom_boutique); ?>'); link.textContent='Voir les coupons'; link.style.display='inline-block'; link.style.marginTop='8px'; alertsEl.appendChild(link);
      } else {
        renderAlerts(json.alerts || [{type:'error', message:'Une erreur est survenue.'}]);
      }
    } catch (err){
      renderAlerts([{type:'error', message:'Erreur réseau ou serveur: '+err.message}]);
    } finally { submitBtn.disabled = false; }
  });
});
</script>
</body>
</html>

			
			
		</div>
	</div>

</section>

<?php require_once('footer.php'); ?>