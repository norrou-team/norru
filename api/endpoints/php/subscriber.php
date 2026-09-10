<?php require_once('header.php'); ?>

<section class="content-header">
	<div class="content-header-left">
		<h1>Tes Abonnés</h1>
	</div>
	<div class="content-header-right">
		<!--<a href="subscriber-remove.php" class="btn btn-primary btn-sm">Supprimer les abonnés</a>-->
		<a href="subscriber-csv.php" class="btn btn-primary btn-sm">Exporter en cv</a>
	</div>
</section>


<section class="content">
  <div class="row">
    <div class="col-md-12">
      <div class="box box-info">        
				<div class="box-body table-responsive px-3 py-3">
					<table id="example1" class="table table-bordered table-hover table-striped table-modern">
			<thead>
			    <tr>
			        <th>#</th>
					<th>Profil</th>
					<th>Nom</th>
			        <th>E-mail de l'abonné</th>
			        <th>Action</th>
			    </tr>
			</thead>
            <tbody>
            	<?php
				    $get_boutique= $_GET['boutique'];			
					$i=0;
					$statements = $pdo->prepare("SELECT * FROM tbl_boutiques WHERE nom_boutique='$get_boutique'");
				    $statements->execute();
                    $boutique = $statements->fetch();
					

					$statements = $pdo->prepare("SELECT * FROM follow WHERE id_following=?");
				    $statements->execute([$boutique['id']]);
                    $follow = $statements->fetchAll(PDO::FETCH_ASSOC);
				    foreach ($follow as $row) {

					$user = $pdo->prepare("SELECT * FROM tbl_customer WHERE cust_id =?");
                    $user->execute([$row['id_follower']]);
                    $user_ = $user->fetch();
					$i++;
            		?>
					<tr>
	                    <td><?php echo $i; ?></td>
						<td><a href="../../assets/uploads/profil/<?php echo $user_['photo_profil']; ?>"><img style="width: 50px;" src="../../assets/uploads/profil/<?php echo $user_['photo_profil']; ?>"></a></td>
	                    <td><?php echo $user_['cust_name']; ?></td>
						<td><?php echo $user_['cust_email']; ?></td>
						<td class="text-center">
							<a href="#" class="btn btn-sm btn-outline-danger me-2" data-href="follow.php?followedid=<?php echo $row['id_follower'] ?>" data-toggle="modal" data-target="#confirm-delete">Supprimer ce follower</a>
							<button class="btn btn-sm btn-primary btn-message" data-client-id="<?php echo $row['id_follower']; ?>" data-client-name="<?php echo htmlspecialchars($user_['cust_name'], ENT_QUOTES); ?>">Message</button>
						</td>
	                </tr>
            		<?php
            	}
			
            	?>
            </tbody>
          </table>
        </div>
      </div>
  

</section>


<div class="modal fade" id="confirm-delete" tabindex="-1" role="dialog" aria-labelledby="myModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-hidden="true">&times;</button>
                <h4 class="modal-title" id="myModalLabel"> Confirmation</h4>
            </div>
            <div class="modal-body">
                Voulez vraiment retirer cette abonné
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Annuler</button>
                <a class="btn btn-danger btn-ok">Retirer</a>
            </div>
        </div>
    </div>
</div>


<?php require_once('footer.php'); ?>

<!-- Chat Modal (Quick Message to Subscriber) -->
<div class="modal fade" id="chatModal" tabindex="-1" aria-hidden="true">
	<div class="modal-dialog modal-lg modal-dialog-centered">
		<div class="modal-content">
			<div class="modal-header">
				<h5 class="modal-title">Conversation avec <span id="chat-client-name"></span></h5>
				<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
			</div>
			<div class="modal-body p-0" style="height:70vh;">
				<iframe id="chat-iframe" src="about:blank" style="width:100%;height:100%;border:0;" title="Chat"></iframe>
			</div>
			<div class="modal-footer">
				<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fermer</button>
			</div>
		</div>
	</div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function(){
		// Open the chat modal and load chat.php with client id
		document.querySelectorAll('.btn-message').forEach(function(btn){
				btn.addEventListener('click', function(e){
						e.preventDefault();
						var clientId = btn.getAttribute('data-client-id');
						var clientName = btn.getAttribute('data-client-name') || '';
						if(!clientId) return;
						var iframe = document.getElementById('chat-iframe');
						var titleSpan = document.getElementById('chat-client-name');
						if(titleSpan) titleSpan.textContent = clientName;
						// Build chat URL; chat.php should accept client_id param and optionally boutique
						var boutique = encodeURIComponent('<?php echo addslashes($_GET['boutique'] ?? ''); ?>');
						iframe.src = 'chat.php?client_id=' + encodeURIComponent(clientId) + '&boutique=' + boutique;
						// Show bootstrap modal (supports both BS3 and BS5 fallbacks)
						var modalEl = document.getElementById('chatModal');
						if(window.bootstrap && bootstrap.Modal){
								var m = new bootstrap.Modal(modalEl); m.show();
						} else if(window.jQuery){
								jQuery(modalEl).modal('show');
						}
				});
		});
});
</script>

<script>
// Auto-poll subscribers list so new followers appear without page reload
(function(){
	var boutique = '<?php echo addslashes($_GET['boutique'] ?? ''); ?>';
	if(!boutique) return;

	var lastHtml = null;
	var POLL_INTERVAL = 8000; // milliseconds

	function pollSubscribers(){
		fetch('subscriber_rows.php?boutique=' + encodeURIComponent(boutique), { credentials: 'same-origin' })
			.then(function(r){ return r.text(); })
			.then(function(html){
				if(lastHtml === null){
					// first load: populate table if empty
					var tbody = document.querySelector('#example1 tbody');
					if(tbody && tbody.innerHTML.trim() === '') tbody.innerHTML = html;
					lastHtml = html;
					return;
				}
				if(html !== lastHtml){
					lastHtml = html;
					var tbody = document.querySelector('#example1 tbody');
					if(tbody) tbody.innerHTML = html;
					if(typeof showToast === 'function') showToast('info', 'La liste des abonnés a été mise à jour.');
				}
			}).catch(function(err){
				// silent fail; keep polling
				console.warn('pollSubscribers error', err);
			});
	}

	// Start polling after a short delay so the page can finish loading
	setTimeout(function(){
		pollSubscribers();
		setInterval(pollSubscribers, POLL_INTERVAL);
	}, 1000);
})();
</script>
