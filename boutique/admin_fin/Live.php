<?php require_once('header.php'); ?>

<?php
$error_message = '';
if(isset($_POST['form1'])) {
    $valid = 1;
    if(empty($_POST['subject_text'])) {
        $valid = 0;
        $error_message .= 'Subject can not be empty\n';
    }
    if(empty($_POST['message_text'])) {
        $valid = 0;
        $error_message .= 'Subject can not be empty\n';
    }
    if($valid == 1) {

        $subject_text = strip_tags($_POST['subject_text']);
        $message_text = strip_tags($_POST['message_text']);

        // Getting Customer Email Address
        $statement = $pdo->prepare("SELECT * FROM tbl_customer WHERE cust_id=?");
        $statement->execute(array($_POST['cust_id']));
        $result = $statement->fetchAll(PDO::FETCH_ASSOC);                            
        foreach ($result as $row) {
            $cust_email = $row['cust_email'];
        }

        // Getting Admin Email Address
        $statement = $pdo->prepare("SELECT * FROM tbl_settings WHERE id=1");
        $statement->execute();
        $result = $statement->fetchAll(PDO::FETCH_ASSOC);                            
        foreach ($result as $row) {
            $admin_email = $row['contact_email'];
        }

        $order_detail = '';
        $statement = $pdo->prepare("SELECT * FROM tbl_payment WHERE payment_id=?");
        $statement->execute(array($_POST['payment_id']));
        $result = $statement->fetchAll(PDO::FETCH_ASSOC);                            
        foreach ($result as $row) {
        	
        	if($row['payment_method'] == 'PayPal'):
        		$payment_details = '
Transaction Id: '.$row['txnid'].'<br>
        		';
        	elseif($row['payment_method'] == 'Stripe'):
				$payment_details = '
Transaction Id: '.$row['txnid'].'<br>
Card number: '.$row['card_number'].'<br>
Card CVV: '.$row['card_cvv'].'<br>
Card Month: '.$row['card_month'].'<br>
Card Year: '.$row['card_year'].'<br>
        		';
        	elseif($row['payment_method'] == 'Bank Deposit'):
				$payment_details = '
Transaction Details: <br>'.$row['bank_transaction_info'];
        	endif;

            $order_detail .= '
Customer Name: '.$row['customer_name'].'<br>
Customer Email: '.$row['customer_email'].'<br>
Payment Method: '.$row['payment_method'].'<br>
Payment Date: '.$row['payment_date'].'<br>
Payment Details: <br>'.$payment_details.'<br>
Paid Amount: '.$row['paid_amount'].'<br>
Payment Status: '.$row['payment_status'].'<br>
Shipping Status: '.$row['shipping_status'].'<br>
Payment Id: '.$row['payment_id'].'<br>
            ';
        }

        $i=0;
        $statement = $pdo->prepare("SELECT * FROM tbl_order WHERE payment_id=?");
        $statement->execute(array($_POST['payment_id']));
        $result = $statement->fetchAll(PDO::FETCH_ASSOC);                            
        foreach ($result as $row) {
            $i++;
            $order_detail .= '
<br><b><u>Product Item '.$i.'</u></b><br>
Product Name: '.$row['product_name'].'<br>
Size: '.$row['size'].'<br>
Color: '.$row['color'].'<br>
Quantity: '.$row['quantity'].'<br>
Unit Price: '.$row['unit_price'].'<br>
            ';
        }

             $boutique_ids = $pdo->prepare("SELECT * FROM tbl_boutiques WHERE nom_boutique = ?"); 
             $boutique_ids->execute(array($get_boutique)); 
             $boutique_ids = $boutique_ids->fetch(); 

        $statement = $pdo->prepare("INSERT INTO tbl_customer_message (subject,message,order_detail,cust_id,boutique_id) VALUES (?,?,?,?,?)");
        $statement->execute(array($subject_text,$message_text,$order_detail,$_POST['cust_id'],$boutique_ids['id']));

        // sending email
        $to_customer = $cust_email;
        $message = '
<html><body>
<h3>Message: </h3>
'.$message_text.'
<h3>Order Details: </h3>
'.$order_detail.'
</body></html>
';
        $headers = 'From: ' . $admin_email . "\r\n" .
                   'Reply-To: ' . $admin_email . "\r\n" .
                   'X-Mailer: PHP/' . phpversion() . "\r\n" . 
                   "MIME-Version: 1.0\r\n" . 
                   "Content-Type: text/html; charset=ISO-8859-1\r\n";

        // Sending email to admin                  
        mail($to_customer, $subject_text, $message, $headers);
        
        $success_message = 'Your email to customer is sent successfully.';

    }
}
?>
 <?php  require('gestion_erreur.php');?>
<?php if(isset($_GET['live_started'])): ?>
<div class="alert alert-success">Live démarré avec succès !</div>
<?php endif; ?>

<?php if(isset($_GET['live_ended'])): ?>
<div class="alert alert-warning">Live terminé.</div>
<?php endif; ?>

<section class="content-header">
	<div class="content-header-left">
		<h1>Live</h1>
	</div>
</section>


<section class="content">

  <div class="row">
    <div class="col-md-12">


      <div class="box box-info">
        
        <div class="box-body table-responsive">
                <form id="create-live-form" action="create_live.php?id=<?= $_GET['id']?>&proprietaire=<?php echo urlencode($_GET['proprietaire'] ?? ''); ?>&boutique=<?php echo urlencode($get_boutique ?? ''); ?>" method="post" onsubmit="return validateCreateLive(this)">
    <div class="card" style="max-width:720px;margin:12px auto;padding:18px;background:#fff;border-radius:8px;box-shadow:0 6px 18px rgba(0,0,0,0.06)">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px">
            <h3 style="margin:0;font-size:18px">Créer un live</h3>
            <small style="color:#666">Boutique: <strong><?php echo htmlspecialchars($get_boutique ?? $shop_name ?? '—'); ?></strong></small>
        </div>

        <div class="form-group" style="margin-bottom:10px">
            <label for="title" style="font-weight:700;margin-bottom:6px;display:block">Titre du live</label>
            <input id="title" name="title" type="text" class="form-control" placeholder="Ex: Vente flash - T-shirts" style="padding:10px;border:1px solid #e6e6e6;border-radius:6px;width:100%" required>
            <small style="color:#777">Le titre sera visible pendant le live. Utilisez un titre court et clair.</small>
        </div>

        <div style="display:flex;gap:10px;align-items:center;margin-top:12px">
            <button type="submit" class="btn btn-primary" style="padding:8px 14px;border-radius:6px">Créer le live</button>
            <a href="manage_live.php" class="btn btn-default" style="padding:8px 12px;border-radius:6px;background:#f5f5f5;border:1px solid #e6e6e6;color:#333;text-decoration:none">Annuler</a>
        </div>
    </div>
</form>
<?php
// Ensure we have a seller id to query lives for (fall back to 0)
$seller_id = isset($shop_id) ? intval($shop_id) : 0;
try{
  $stmt = $pdo->prepare(
    "SELECT l.live_id, l.title, l.status, l.started_at, l.ended_at, COUNT(lp.id) AS products_count
     FROM tbl_lives l
     LEFT JOIN tbl_live_products lp ON lp.live_id = l.live_id
     WHERE l.seller_id = ?
     GROUP BY l.live_id
     ORDER BY l.status DESC, l.started_at DESC"
  );
  $stmt->execute([$seller_id]);
  $lives = $stmt->fetchAll(PDO::FETCH_ASSOC);
}catch(Exception $e){
  $lives = [];
}

?>
<table class="table table-striped">
  <thead>
    <tr>
      <th>#</th>
      <th>Titre</th>
      <th>Statut</th>
      <th>Début</th>
      <th>Fin</th>
      <th>Produits</th>
      <th>Actions</th>
    </tr>
  </thead>
  <tbody>
    <!-- Boucle PHP -->
    <?php foreach($lives as $i => $live): ?>
      <tr data-live-id="<?= intval($live['live_id']) ?>">
        <td><?= $i+1 ?></td>
        <td class="live-title-cell"><?= htmlspecialchars($live['title']) ?></td>
        <td><?= $live['status'] ?></td>
        <td><?= $live['started_at'] ?></td>
        <td><?= $live['ended_at'] ?? '-' ?></td>
        <td><?= $live['products_count'] ?></td>
        <td>
         <button type="button" class="btn btn-sm btn-primary edit-live-btn" data-live-id="<?= intval($live['live_id']) ?>" data-live-title="<?= htmlspecialchars($live['title'], ENT_QUOTES) ?>">Editer</button>
<a href="manage_live.php?live_id=<?= intval($live['live_id']) ?>&seller_id=<?= intval($seller_id) ?>" class="btn btn-sm btn-success">Ajouter produit</a>

<?php if($live['status'] === 'scheduled' || $live['status'] === 'ended'): ?>
  <!-- Bouton démarrer seulement si le live n'est pas actif; opens in new tab -->
  <form method="post" action="start_live.php?id=<?= urlencode($seller_id) ?>" target="_blank" style="display:inline;">
    <input type="hidden" name="live_id" value="<?= $live['live_id'] ?>">
    <button type="submit" class="btn btn-sm btn-warning">Démarrer le live</button>
  </form>
<?php elseif($live['status'] === 'live'): ?>
    <!-- Bouton terminer si le live est en cours -->
    <form method="post" action="end_live.php" style="display:inline;">
        <input type="hidden" name="live_id" value="<?= $live['live_id'] ?>">
        <button type="submit" class="btn btn-sm btn-danger">Terminer</button>
    </form>
<?php else: ?>
    <!-- Replay si le live est terminé -->
    <button class="btn btn-sm btn-info">Replay</button>
<?php endif; ?>
<?php if($live['status'] === 'scheduled'): ?>
    <button class="btn btn-warning">Démarrer</button>
    <button class="btn btn-primary">Éditer</button>
    <button class="btn btn-danger">Supprimer</button>

<?php elseif($live['status'] === 'live'): ?>
    <button class="btn btn-success">Accéder au live</button>
    <button class="btn btn-danger">Terminer</button>

<?php elseif($live['status'] === 'ended'): ?>
    <button class="btn btn-info">Replay</button>
    <button class="btn btn-danger">Supprimer</button>
<?php endif; ?>

            <!-- Supprimer le live (styled modal confirmation) -->
            <form method="post" action="remove_live.php" class="remove-live-form" data-title="<?= htmlspecialchars($live['title'], ENT_QUOTES) ?>" style="display:inline;margin-left:6px">
                <input type="hidden" name="live_id" value="<?= intval($live['live_id']) ?>">
                <input type="hidden" name="seller_id" value="<?= intval($seller_id) ?>">
                <button type="submit" class="btn btn-sm btn-danger">Supprimer le live</button>
            </form>

        </td>
      </tr>
    <?php endforeach; ?>
  </tbody>
</table>

<script>
function validateCreateLive(form){
    try{
        var t = (form.title.value||'').trim();
        if(!t){ alert('Veuillez saisir le titre du live'); form.title.focus(); return false; }
        form.title.value = t;
        return true;
    }catch(e){ return true; }
}
</script>

        </div>
      </div>
  

</section>


<!-- Custom delete confirmation modal (styled) -->
<div id="delete-modal" aria-hidden="true" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.45);z-index:99999;align-items:center;justify-content:center;padding:20px">
  <div style="background:#fff;border-radius:10px;max-width:520px;width:100%;box-shadow:0 12px 40px rgba(0,0,0,0.25);overflow:hidden">
    <div style="padding:18px 20px;border-bottom:1px solid #f0f0f0;display:flex;gap:12px;align-items:center">
      <div style="width:44px;height:44px;border-radius:8px;background:#fff;display:flex;align-items:center;justify-content:center;border:1px solid #ffecec;color:#ff4d4f;font-size:18px">!</div>
      <div style="flex:1">
        <div id="delete-modal-title" style="font-weight:700;font-size:16px">Confirmer la suppression</div>
        <div id="delete-modal-sub" style="color:#666;margin-top:6px">Voulez-vous vraiment supprimer ce produit du live ?</div>
      </div>
    </div>
    <div style="padding:14px 20px;display:flex;gap:10px;justify-content:flex-end;background:#fff">
      <button id="delete-cancel" style="background:#f4f4f5;border:1px solid #e6e6e6;padding:8px 12px;border-radius:8px;cursor:pointer">Annuler</button>
      <a id="delete-confirm" href="#" style="background:#ff4d4f;color:#fff;padding:8px 12px;border-radius:8px;text-decoration:none">Supprimer</a>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function(){
    var modal = document.getElementById('delete-modal');
    var titleEl = document.getElementById('delete-modal-title');
    var subEl = document.getElementById('delete-modal-sub');
    var cancelBtn = document.getElementById('delete-cancel');
    var confirmBtn = document.getElementById('delete-confirm');
    var currentForm = null;

    function showModal(title, sub){
        titleEl.textContent = title;
        subEl.textContent = sub;
        modal.style.display = 'flex';
        modal.setAttribute('aria-hidden','false');
    }
    function hideModal(){
        modal.style.display = 'none';
        modal.setAttribute('aria-hidden','true');
        currentForm = null;
    }

    document.querySelectorAll('.remove-live-form').forEach(function(form){
        form.addEventListener('submit', function(e){
            e.preventDefault();
            currentForm = form;
            var title = form.getAttribute('data-title') || 'Confirmer la suppression';
            var body = form.getAttribute('data-body') || 'Voulez-vous vraiment supprimer ce produit du live ?';
            showModal(title, body);
        });
    });

    cancelBtn.addEventListener('click', function(){ hideModal(); });

    confirmBtn.addEventListener('click', function(e){
        e.preventDefault();
        if(currentForm){ currentForm.submit(); }
        hideModal();
    });

    // Close when clicking on overlay
    modal.addEventListener('click', function(e){ if(e.target === modal) hideModal(); });

    // Escape key closes modal
    document.addEventListener('keydown', function(e){ if(e.key === 'Escape' && modal.style.display === 'flex') hideModal(); });
});
</script>

<!-- Edit live modal -->
<div id="edit-live-modal" aria-hidden="true" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.35);z-index:99999;align-items:center;justify-content:center;padding:20px">
  <div style="background:#fff;border-radius:10px;max-width:520px;width:100%;box-shadow:0 12px 40px rgba(0,0,0,0.25);overflow:hidden">
    <div style="padding:16px 20px;border-bottom:1px solid #f0f0f0">
      <div id="edit-live-title" style="font-weight:700;font-size:16px">Modifier le titre du live</div>
      <div style="color:#666;margin-top:6px;font-size:13px">Changez le titre ci-dessous puis cliquez sur Enregistrer.</div>
    </div>
    <div style="padding:14px 20px;background:#fff">
      <input id="edit-live-input" type="text" style="width:100%;padding:10px;border:1px solid #e6e6e6;border-radius:6px;font-size:15px" />
    </div>
    <div style="padding:12px 20px;display:flex;gap:10px;justify-content:flex-end;background:#fff">
      <button id="edit-live-cancel" style="background:#f4f4f5;border:1px solid #e6e6e6;padding:8px 12px;border-radius:8px;cursor:pointer">Annuler</button>
      <button id="edit-live-save" style="background:#1e90ff;color:#fff;padding:8px 12px;border-radius:8px;border:none;cursor:pointer">Enregistrer</button>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function(){
    var modal = document.getElementById('edit-live-modal');
    var input = document.getElementById('edit-live-input');
    var cancel = document.getElementById('edit-live-cancel');
    var save = document.getElementById('edit-live-save');
    var currentLiveId = null;

    function showEdit(title){ input.value = title||''; modal.style.display = 'flex'; input.focus(); }
    function hideEdit(){ modal.style.display = 'none'; currentLiveId = null; }

    document.querySelectorAll('.edit-live-btn').forEach(function(btn){
        btn.addEventListener('click', function(){
            currentLiveId = btn.getAttribute('data-live-id');
            var title = btn.getAttribute('data-live-title') || '';
            showEdit(title);
        });
    });

    cancel.addEventListener('click', function(){ hideEdit(); });

    save.addEventListener('click', function(){
        if(!currentLiveId) return hideEdit();
        var newTitle = (input.value||'').trim();
        if(newTitle === ''){ alert('Le titre ne peut pas être vide'); input.focus(); return; }
        save.disabled = true; save.textContent = 'Enregistrement...';
        var body = 'live_id=' + encodeURIComponent(currentLiveId) + '&title=' + encodeURIComponent(newTitle);
        fetch('update_live.php', { method: 'POST', headers: {'Content-Type':'application/x-www-form-urlencoded'}, body: body })
        .then(function(res){
          return res.text().then(function(text){ return { ok: res.ok, status: res.status, text: text }; });
        })
        .then(function(obj){
          var data = null;
          try{ data = JSON.parse(obj.text); }catch(e){ throw new Error('Réponse invalide du serveur: ' + obj.text); }
          if(obj.ok && data && data.ok){
            var tr = document.querySelector('tr[data-live-id="'+currentLiveId+'"]');
            if(tr){
              var cell = tr.querySelector('.live-title-cell');
              if(cell) cell.textContent = newTitle;
              var editBtn = tr.querySelector('.edit-live-btn');
              if(editBtn) editBtn.setAttribute('data-live-title', newTitle);
            }
            if(typeof showToast === 'function') showToast('success','Titre mis à jour');
          } else {
            throw new Error((data && data.error) ? data.error : ('Erreur serveur (' + (obj.status || '??') + ')'));
          }
        })
        .catch(function(err){ alert(err && err.message ? err.message : 'Erreur réseau lors de la mise à jour'); })
        .finally(function(){ save.disabled = false; save.textContent = 'Enregistrer'; hideEdit(); });
    });

    // close on overlay click
    modal.addEventListener('click', function(e){ if(e.target === modal) hideEdit(); });
    document.addEventListener('keydown', function(e){ if(e.key === 'Escape' && modal.style.display === 'flex') hideEdit(); });
});
</script>

<?php require_once('footer.php'); ?>