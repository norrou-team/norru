<?php
// shipping-country.php
require_once('header.php');
// Accept boutique id from GET (initial load) or POST (after submit)
$boutique_id = isset($_GET['id']) ? (int)$_GET['id'] : (isset($_POST['boutique_id']) ? (int)$_POST['boutique_id'] : null);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    $policy_type = $_POST['policy_type'];
    $title = isset($_POST['title']) ? trim($_POST['title']) : '';
    $description = $_POST['description'];
    $is_active = isset($_POST['is_active']) ? 1 : 0;

    // Vérification simple
    if (!$boutique_id || !$policy_type || !$title || !$description) {
        $msg = urlencode('Tous les champs sont obligatoires.');
        header("Location: save_policy.php?id=" . $boutique_id . "&error={$msg}");
        exit;
    }

    // Vérification anti-doublon : même boutique, même type, même titre (insensible à la casse)
    $chk = $pdo->prepare("SELECT policy_id FROM tbl_boutique_policies WHERE boutique_id = ? AND policy_type = ? AND LOWER(title) = LOWER(?) LIMIT 1");
    $chk->execute([$boutique_id, $policy_type, $title]);
    if ($chk->fetch()) {
        $msg = urlencode('Une politique avec le même titre existe déjà pour ce type.');
        header("Location: save_policy.php?id=" . $boutique_id . "&error={$msg}");
        exit;
    }

    // Insertion
    $stmt = $pdo->prepare("
        INSERT INTO tbl_boutique_policies
        (boutique_id, policy_type, title, description, is_active)
        VALUES (:boutique_id, :policy_type, :title, :description, :is_active)
    ");

    $stmt->execute([
        ':boutique_id' => $boutique_id,
        ':policy_type' => $policy_type,
        ':title' => $title,
        ':description' => $description,
        ':is_active' => $is_active
    ]);

    // Redirect back to this page (POST-Redirect-GET) so la page se recharge et la liste est mise à jour
    header("Location: save_policy.php?id=" . $boutique_id . "&success=1");
    exit;
}
?>
<section class="content-header">
	<div class="content-header-left">
		<h1>View Photos</h1>
	</div>
	<div class="content-header-right">
		<a href="photo-add.php" class="btn btn-primary btn-sm">Add New</a>
	</div>
</section>

<script>
// Préconisations de titres par type
const titleOptions = {
   delivery: [
        'Livraison selon la zone',
        'Livraison standard',
        'Livraison locale uniquement'
    ],
    return: [
        'Retours acceptés',
        'Retours sous conditions',
        'Aucun retour'
    ],
    warranty: [
        'Garantie boutique',
        'Garantie fabricant',
        'Aucune garantie'
    ]
};

function showTitleControlFor(type){
    const sel = document.getElementById('title_select');
    const txt = document.getElementById('title_text');
    const hidden = document.getElementById('title_hidden');

    // clear
    sel.innerHTML = '';
    hidden.value = '';

    if (type in titleOptions){
        // populate select
        titleOptions[type].forEach(function(opt){
            const o = document.createElement('option'); o.value = opt; o.text = opt; sel.appendChild(o);
        });
        sel.style.display = '';
        txt.style.display = 'none';
        // set hidden to first option by default
        hidden.value = sel.options.length ? sel.options[0].value : '';
        // trigger change so duplicate-check runs
        try{ sel.dispatchEvent(new Event('change', { bubbles: true })); }catch(e){}
    } else {
        // custom
        sel.style.display = 'none';
        txt.style.display = '';
        txt.value = '';
        hidden.value = '';
        // trigger input so duplicate-check runs
        try{ txt.dispatchEvent(new Event('input', { bubbles: true })); }catch(e){}
    }
}

document.addEventListener('DOMContentLoaded', function(){
    const typeEl = document.getElementById('policy_type');
    const sel = document.getElementById('title_select');
    const txt = document.getElementById('title_text');
    const hidden = document.getElementById('title_hidden');
    if (!typeEl || !hidden) return;

    // initialize controls according to current selection
    showTitleControlFor(typeEl.value);

    // when policy type changes, update title control
    typeEl.addEventListener('change', function(){
        showTitleControlFor(this.value);
    });

    // when user selects a suggested title, update hidden
    sel.addEventListener('change', function(){
        hidden.value = this.value;
    });

    // when user types custom title, update hidden
    txt.addEventListener('input', function(){
        hidden.value = this.value;
    });

    // before submit: ensure hidden title is filled (if select visible, use its value; if text visible, use text)
    const form = document.querySelector('form[method="POST"][action="save_policy.php"]');
    if (form){
        form.addEventListener('submit', function(e){
            if (sel.style.display !== 'none'){
                hidden.value = sel.value || '';
            } else if (txt.style.display !== 'none'){
                hidden.value = txt.value.trim();
            }
            // simple client-side validation: require a title
            if (!hidden.value){
                e.preventDefault();
                alert('Veuillez choisir ou saisir un titre pour la politique.');
            }
        });
    }
});
</script>
<script>
// Duplicate check (AJAX) — added to provide immediate feedback before submit
document.addEventListener('DOMContentLoaded', function(){
    const typeEl = document.getElementById('policy_type');
    const sel = document.getElementById('title_select');
    const txt = document.getElementById('title_text');
    const hidden = document.getElementById('title_hidden');
    const dupAlert = document.getElementById('dup_alert');
    const form = document.querySelector('form[method="POST"][action="save_policy.php"]');
    const submitBtn = form ? form.querySelector('button[type="submit"]') : null;
    if (!typeEl || !hidden || !dupAlert) return;

    function setDuplicateState(isDup){
        const text = document.getElementById('dup_alert_text');
        const closeBtn = document.getElementById('dup_alert_close');
        if (isDup){
            text.textContent = 'Une politique avec ce titre existe déjà pour ce type.';
            dupAlert.classList.remove('d-none');
            if (submitBtn) submitBtn.disabled = true;
            if (closeBtn) closeBtn.style.display = '';
        } else {
            dupAlert.classList.add('d-none');
            text.textContent = '';
            if (submitBtn) submitBtn.disabled = false;
            if (closeBtn) closeBtn.style.display = 'none';
        }
    }

    let dupTimeout = null;
    // Build a local cache of existing policies visible in the table for instant checks
    const existingPolicies = {};
    (function buildLocalCache(){
        const rows = document.querySelectorAll('table.table tbody tr');
        rows.forEach(function(tr){
            const cols = tr.querySelectorAll('td');
            if (cols.length >= 2){
                const ttype = cols[0].textContent.trim().toLowerCase();
                const ttitle = cols[1].textContent.trim().toLowerCase();
                if (!existingPolicies[ttype]) existingPolicies[ttype] = new Set();
                existingPolicies[ttype].add(ttitle);
            }
        });
    })();

    function checkDuplicate(titleToCheck){
        if (!titleToCheck){ setDuplicateState(false); return; }
        const normalized = titleToCheck.trim().toLowerCase();
        const localSet = existingPolicies[typeEl.value] || null;
        if (localSet && localSet.has(normalized)){
            // immediate duplicate detected locally
            setDuplicateState(true);
            return;
        }
        // otherwise fallback to AJAX check
        if (dupTimeout) clearTimeout(dupTimeout);
        dupTimeout = setTimeout(function(){
            const data = new FormData();
            data.append('boutique_id', <?= json_encode($boutique_id) ?>);
            data.append('policy_type', typeEl.value);
            data.append('title', titleToCheck);
            fetch('check_policy_duplicate.php', { method: 'POST', body: data })
                .then(r => r.json())
                .then(json => {
                    if (json.ok) setDuplicateState(!!json.exists);
                    else setDuplicateState(false);
                }).catch(()=> setDuplicateState(false));
        }, 300);
    }

    function updateHiddenAndCheck(){
        if (sel && sel.style.display !== 'none') hidden.value = sel.value || '';
        else if (txt && txt.style.display !== 'none') hidden.value = txt.value.trim();
        if (hidden.value) checkDuplicate(hidden.value);
        else setDuplicateState(false);
    }

    if (typeEl) typeEl.addEventListener('change', function(){ setTimeout(updateHiddenAndCheck, 0); });
    if (sel) sel.addEventListener('change', updateHiddenAndCheck);
    if (txt) txt.addEventListener('input', updateHiddenAndCheck);

    if (form){
        form.addEventListener('submit', function(e){
            updateHiddenAndCheck();
            if (!hidden.value){ e.preventDefault(); alert('Veuillez choisir ou saisir un titre pour la politique.'); return; }
            if (submitBtn && submitBtn.disabled){ e.preventDefault(); alert('Impossible d\'enregistrer : un titre identique existe déjà.'); }
        });
    }

    // initial
    updateHiddenAndCheck();
    // close button handler: hide alert when user clicks X (does not re-enable submit if duplicate still true)
    const dupCloseBtn = document.getElementById('dup_alert_close');
    if (dupCloseBtn) {
        dupCloseBtn.addEventListener('click', function(){
            dupAlert.classList.add('d-none');
        });
    }
});
</script>
<section class="content">

<?php if (isset($_GET['success'])): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        La politique a été enregistrée avec succès.
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
    </div>
<?php endif; ?>

<?php if (isset($_GET['deleted'])): ?>
    <div class="alert alert-warning alert-dismissible fade show" role="alert">
        La politique a bien été supprimée.
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
    </div>
<?php endif; ?>

<?php if (isset($_GET['error'])): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <?= htmlspecialchars(urldecode($_GET['error'])) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
    </div>
<?php endif; ?>

    <div class="row">
    <div class="col-md-12">


      <div class="box box-info">    
<form method="POST" action="save_policy.php">
    <input type="hidden" name="boutique_id" value="<?= $boutique_id ?>">

    <div class="mb-3">
        <label for="policy_type" class="form-label">Type de politique</label>
       <select name="policy_type" id="policy_type" class="form-select" required>
    <option value="delivery">Livraison</option>
    <option value="return">Retour</option>
    <option value="warranty">Garantie</option>
</select>

    </div>

    <div class="mb-3">
        <label for="title" class="form-label">Titre</label>
        <!-- Hidden final title (posted) -->
        <input type="hidden" name="title" id="title_hidden" value="">

        <!-- Select with suggested titles (no name) -->
        <select id="title_select" class="form-select" style="display:none;"></select>

        <!-- Free text fallback for custom titles (no name) -->
        <input type="text" id="title_text" class="form-control" placeholder="Saisissez un titre personnalisé" style="display:none;">
        <small class="form-text text-muted">Choisissez un titre pré-défini selon le type de politique, ou saisissez un titre personnalisé.</small>
        <div id="dup_alert" class="alert alert-danger mt-2 d-none" role="alert">
            <span id="dup_alert_text"></span>
            <button type="button" class="btn-close" id="dup_alert_close" aria-label="Fermer"></button>
        </div>
    </div>

    <div class="mb-3">
        <label for="description" class="form-label">Description</label>
        <textarea name="description" id="description" class="form-control" rows="4" placeholder="Décrivez les conditions de la politique..." required></textarea>
    </div>

    <div class="form-check mb-3">
        <input class="form-check-input" type="checkbox" value="1" name="is_active" id="is_active" checked>
        <label class="form-check-label" for="is_active">
            Activer la politique
        </label>
    </div>

    <button type="submit" class="btn btn-primary">Enregistrer</button>
</form>
     </div>
      </div> 

</section>

<?php
$stmt = $pdo->prepare("SELECT * FROM tbl_boutique_policies WHERE boutique_id = ? ORDER BY policy_type");
$stmt->execute([$boutique_id]);
$policies = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<table class="table">
    <thead>
        <tr>
            <th>Type</th>
            <th>Titre</th>
            <th>Description</th>
            <th>Actif</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach($policies as $p): ?>
            <tr>
                <td><?= htmlspecialchars($p['policy_type']) ?></td>
                <td><?= htmlspecialchars($p['title']) ?></td>
                <td><?= htmlspecialchars($p['description']) ?></td>
                <td><?= $p['is_active'] ? 'Oui' : 'Non' ?></td>
                <td>
                    <a href="edit_policy.php?id=<?= $p['policy_id'] ?>" class="btn btn-sm btn-warning">Éditer</a>
                    <a href="delete_policy.php?id=<?= $p['policy_id'] ?>&boutique_id=<?= $boutique_id ?>" class="btn btn-sm btn-danger" onclick="return confirm('Supprimer cette politique ?');">Supprimer</a>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<?php require_once('footer.php'); ?>
<!-- error alert handled above near the form for immediate visibility -->
