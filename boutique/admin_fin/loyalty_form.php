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

// load existing if exists
$stmt = $pdo->prepare("SELECT * FROM tbl_loyalty_programs WHERE boutique_id = :b LIMIT 1");
$stmt->execute([':b'=>$boutiqueId]);
$prog = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
?>


<section class="content-header">
    <h1>Programme de fidélité</h1>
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
                  <form id="loyaltyForm" method="post" action="save_loyalty.php?id=<?php echo htmlspecialchars($boutiqueId); ?>&boutique=<?php echo urlencode($nom_boutique); ?>" class="card">
    <div id="loyaltyAlerts" role="status" aria-live="polite" style="margin-bottom:12px"></div>

    <div class="form-header mb-3" style="display:flex;justify-content:space-between;align-items:center;">
      <div>
        <h3 style="margin:0;font-size:18px">Programme de fidélité</h3>
        <div class="admin-note">Boutique: <strong><?=htmlspecialchars($nom_boutique)?></strong></div>
      </div>
      <div>
        <button type="button" class="btn" onclick="document.getElementById('loyaltyForm').reset();">Réinitialiser</button>
      </div>
    </div>

    <div class="row">
      <div class="col-md-4 mb-3">
        <label class="form-label">Points par unité <span class="admin-note">(ex: 10 points / 1000 FC)</span></label>
        <input name="points_per_currency" class="form-control" type="number" value="<?=htmlspecialchars($prog['points_per_currency'] ?? 10)?>" required />
        <div class="admin-note">Définissez combien de points sont gagnés par unité monétaire.</div>
      </div>
      <div class="col-md-4 mb-3">
        <label class="form-label">Bonus de bienvenue</label>
        <input name="welcome_bonus" class="form-control" type="number" value="<?=htmlspecialchars($prog['welcome_bonus'] ?? 0)?>" />
        <div class="admin-note">Points offerts au premier achat.</div>
      </div>
      <div class="col-md-4 mb-3">
        <label class="form-label">Bonus d'anniversaire</label>
        <input name="birthday_bonus" class="form-control" type="number" value="<?=htmlspecialchars($prog['birthday_bonus'] ?? 0)?>" />
        <div class="admin-note">Points à offrir le jour d'anniversaire du client.</div>
      </div>
    </div>

    <div class="row">
      <div class="col-md-6 mb-3">
        <label class="form-label">Montant minimum pour gagner des points</label>
        <input name="min_order_for_points" class="form-control" type="number" step="0.01" value="<?=htmlspecialchars($prog['min_order_for_points'] ?? 0)?>" />
        <div class="admin-note">Montant minimum d'achat requis pour générer des points.</div>
      </div>
      <div class="col-md-6 mb-3">
        <label class="form-label">Points maximum par commande <span class="admin-note">(optionnel)</span></label>
        <input name="max_points_per_order" class="form-control" type="number" value="<?=htmlspecialchars($prog['max_points_per_order'] ?? '')?>" />
        <div class="admin-note">Laissez vide pour désactiver le plafond.</div>
      </div>
    </div>

    <div class="form-check mb-3">
      <input class="form-check-input" type="checkbox" name="is_active" id="is_active" value="1" <?= (isset($prog['is_active']) && $prog['is_active']) ? 'checked' : '' ?>>
      <label class="form-check-label" for="is_active">Activer le programme</label>
      <div class="admin-note">Désactivez temporairement pour suspendre la distribution de points.</div>
    </div>

    <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;margin-top:8px">
      <input type="hidden" name="csrf_token" value="<?=htmlspecialchars($_SESSION['csrf_token'])?>" />
      <div></div>
      <button id="loyaltySubmit" class="btn btn-primary">Enregistrer</button>
    </div>
  </form>

                    </div>
                </div>
           

        </div>
    </div>
</section>


















<!doctype html>
<html>
<head>
  <meta charset="utf-8"><title>Programme fidélité</title>
  </head>
<body class="p-4">
<div class="container">
  <h3></h3>
  
</div>
</body>
</html>

<script>
document.addEventListener('DOMContentLoaded', function(){
  const form = document.getElementById('loyaltyForm');
  const alertsEl = document.getElementById('loyaltyAlerts');
  const submitBtn = document.getElementById('loyaltySubmit');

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
      const span = document.createElement('span'); span.textContent = a.message || JSON.stringify(a);
      const btn = document.createElement('button'); btn.type='button'; btn.className='close'; btn.innerHTML='×'; btn.addEventListener('click', ()=>div.remove());
      div.appendChild(span); div.appendChild(btn); alertsEl.appendChild(div);
    });
  }

  form.addEventListener('submit', async function(ev){
    ev.preventDefault();
    clearAlerts();
    // client pre-validation
    const ppc = parseInt(form.querySelector('input[name="points_per_currency"]').value || '0',10);
    const minOrder = parseFloat(form.querySelector('input[name="min_order_for_points"]').value || '0');
    const maxPerOrder = form.querySelector('input[name="max_points_per_order"]').value;
    const clientErrors = [];
    if (!(ppc > 0)) clientErrors.push('Le ratio "points par unité" doit être supérieur à 0.');
    if (minOrder < 0) clientErrors.push('Le montant minimum doit être positif.');
    if (maxPerOrder !== '' && parseInt(maxPerOrder,10) <= 0) clientErrors.push('Le nombre maximum de points par commande doit être supérieur à 0 ou laissé vide.');
    if (clientErrors.length > 0){ renderAlerts(clientErrors.map(m=>({type:'error',message:m}))); return; }

    const fd = new FormData(form);
    try{
      submitBtn.disabled = true;
      const res = await fetch(form.action, { method: 'POST', body: fd });
      const json = await res.json();
      if (!json) throw new Error('Réponse invalide');
      if (json.success){
        renderAlerts(json.alerts || [{type:'success',message:'Sauvegarde réussie.'}]);
        // optionally disable form
        form.querySelectorAll('input,button').forEach(i=>i.disabled=true);
      } else {
        renderAlerts(json.alerts || [{type:'error',message:'Erreur lors de la sauvegarde.'}]);
      }
    } catch (err){
      renderAlerts([{type:'error',message:'Erreur réseau ou serveur: '+err.message}]);
    } finally { submitBtn.disabled = false; }
  });

});
</script>

			
			
		</div>
	</div>

</section>

<?php require_once('footer.php'); ?>