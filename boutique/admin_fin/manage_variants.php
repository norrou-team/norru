<?php require_once('header.php');

$live_id = isset($_GET['live_id']) ? intval($_GET['live_id']) : 0;
$live_product_id = isset($_GET['live_product_id']) ? intval($_GET['live_product_id']) : 0;

$products = [];
if($live_product_id > 0){
  $stmt = $pdo->prepare("SELECT lp.id AS live_product_id, lp.product_id, lp.price_live, lp.stock_live, p.p_name, p.p_featured_photo FROM tbl_live_products lp JOIN tbl_product p ON p.p_id = lp.product_id WHERE lp.id = ? LIMIT 1");
  $stmt->execute([$live_product_id]);
  $row = $stmt->fetch(PDO::FETCH_ASSOC);
  if($row) $products[] = $row;
}elseif($live_id > 0){
  $stmt = $pdo->prepare("SELECT lp.id AS live_product_id, lp.product_id, lp.price_live, lp.stock_live, p.p_name, p.p_featured_photo FROM tbl_live_products lp LEFT JOIN tbl_product p ON p.p_id = lp.product_id WHERE lp.live_id = ? ORDER BY COALESCE(p.p_name, lp.product_id)");
  $stmt->execute([$live_id]);
  $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
  if(empty($products)){
    echo '<p>Aucun produit associé à ce live (vérifiez que des produits ont été ajoutés).</p>';
    echo '<p><a href="manage_live.php?live_id='.intval($live_id).'">Retour</a></p>';
    return;
  }
}else{
  echo '<p>Paramètre manquant : spécifiez `live_id` ou `live_product_id` dans l’URL.</p>';
  return;
}
?>

<h2>Variantes LIVE</h2>

<form id="live-variants-form" method="post" action="save_live_variant.php">
  <input type="hidden" name="live_id" value="<?= htmlspecialchars($live_id) ?>">
  <div style="display:flex;flex-direction:column;gap:18px">
  <?php foreach($products as $prod):
    $lp_id = intval($prod['live_product_id']);
    $p_id = intval($prod['product_id']);
    $img = $prod['p_featured_photo'] ? ('../' . ltrim($prod['p_featured_photo'], '/')) : '../assets/images/icons/kimrah.png';
    // fetch colors and sizes for this product (get names & codes)
    $cst = $pdo->prepare("SELECT c.color_id, col.color_name, col.color_code FROM tbl_product_color c JOIN tbl_color col ON col.color_id = c.color_id WHERE c.p_id = ?");
    $cst->execute([$p_id]);
    $colors = $cst->fetchAll(PDO::FETCH_ASSOC);
    $sst = $pdo->prepare("SELECT s.size_id, sz.size_name FROM tbl_product_size s JOIN tbl_size sz ON sz.size_id = s.size_id WHERE s.p_id = ?");
    $sst->execute([$p_id]);
    $sizes = $sst->fetchAll(PDO::FETCH_ASSOC);
    // fetch existing live variants (stock/price/active) for this live_product
    $vst = $pdo->prepare("SELECT color_id, size_id, stock_live, price_live, COALESCE(active,1) AS active FROM tbl_live_product_variants WHERE live_product_id = ?");
    $vst->execute([$lp_id]);
    $vrows = $vst->fetchAll(PDO::FETCH_ASSOC);
    $existing = [];
    foreach($vrows as $vr){
      $ck = intval($vr['color_id'] ? $vr['color_id'] : 0);
      $sk = intval($vr['size_id'] ? $vr['size_id'] : 0);
      $existing[$ck][$sk] = $vr;
    }
  ?>
      <div style="border:1px solid #e6e6e6;padding:12px;border-radius:8px;display:flex;gap:12px;align-items:flex-start">
    <div style="flex:0 0 100px">
      <img src="assets/uploads/uploads/<?= htmlspecialchars($img) ?>" alt="" style="width:100px;height:100px;object-fit:cover;border-radius:6px;border:1px solid #ddd">
    </div>
    <div style="flex:1;min-width:0">
      <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:12px">
        <h3 style="margin:0 0 6px;font-size:16px;flex:1"><?= htmlspecialchars($prod['p_name']) ?> <small style="color:#666;font-weight:600">(produit #<?= $p_id ?>)</small></h3>
        <div style="flex:0 0 auto;display:flex;gap:8px;align-items:center">
          <button type="button" class="open-delete-modal" data-live-product-id="<?= $lp_id ?>" data-live-id="<?= $live_id ?>" data-product-name="<?= htmlspecialchars($prod['p_name'], ENT_QUOTES) ?>" style="background:#ff4d4f;border:none;color:#fff;padding:6px 8px;border-radius:6px;cursor:pointer">Supprimer</button>
        </div>
      </div>
      <input type="hidden" name="live_product_ids[]" value="<?= $lp_id ?>">
      <?php if(!empty($colors) && !empty($sizes)): ?>
        <table style="width:100%;border-collapse:collapse;margin-top:8px">
          <tr style="background:#fafafa"><th style="padding:6px;border:1px solid #eee">Couleur</th><th style="padding:6px;border:1px solid #eee">Taille</th><th style="padding:6px;border:1px solid #eee">Stock LIVE</th><th style="padding:6px;border:1px solid #eee">Prix LIVE</th></tr>
          <?php foreach($colors as $c): foreach($sizes as $s): ?>
            <tr>
              <td style="padding:6px;border:1px solid #eee">
                <?= htmlspecialchars($c['color_name']) ?>
                <?php if(!empty($c['color_code'])): ?>
                  <span style="display:inline-block;width:14px;height:14px;border-radius:3px;border:1px solid #ccc;margin-left:8px;vertical-align:middle;background:<?= htmlspecialchars($c['color_code']) ?>"></span>
                <?php endif; ?>
              </td>
              <td style="padding:6px;border:1px solid #eee"><?= htmlspecialchars($s['size_name']) ?></td>
              <?php
                $exStock = isset($existing[intval($c['color_id'])][intval($s['size_id'])]['stock_live']) ? $existing[intval($c['color_id'])][intval($s['size_id'])]['stock_live'] : '';
                $exPrice = isset($existing[intval($c['color_id'])][intval($s['size_id'])]['price_live']) ? $existing[intval($c['color_id'])][intval($s['size_id'])]['price_live'] : '';
                $exActive = isset($existing[intval($c['color_id'])][intval($s['size_id'])]['active']) ? intval($existing[intval($c['color_id'])][intval($s['size_id'])]['active']) : 1;
                $d_color = intval($c['color_id']); $d_size = intval($s['size_id']);
              ?>
              <td style="padding:6px;border:1px solid #eee">
                <input type="number" min="0" name="stock[<?= $lp_id ?>][<?= intval($c['color_id']) ?>][<?= intval($s['size_id']) ?>]" value="<?= $exStock !== '' ? htmlspecialchars($exStock) : '' ?>" style="width:90px;padding:6px;border:1px solid #ddd;border-radius:4px">
              </td>
              <td style="padding:6px;border:1px solid #eee">
                <input type="number" step="0.01" name="price[<?= $lp_id ?>][<?= intval($c['color_id']) ?>][<?= intval($s['size_id']) ?>]" value="<?= $exPrice !== '' ? htmlspecialchars($exPrice) : '' ?>" style="width:110px;padding:6px;border:1px solid #ddd;border-radius:4px">
                <?php if($exStock !== ''): ?>
                  <div style="color:#666;font-size:12px;margin-top:6px">Stock existant : <?= htmlspecialchars(is_numeric($exStock) ? number_format((int)$exStock, 0, ',', ' ') : $exStock) ?></div>
                <?php endif; ?>
                <?php if($exPrice !== ''): ?>
                  <div style="color:#666;font-size:12px;margin-top:6px">Prix existant : <?= htmlspecialchars(is_numeric($exPrice) ? number_format((float)$exPrice, 2, ',', ' ') : $exPrice) ?></div>
                <?php endif; ?>
                <div style="margin-top:6px"><label style="font-size:13px"><input type="checkbox" class="active-toggle" data-lp="<?= $lp_id ?>" data-color="<?= intval($c['color_id']) ?>" data-size="<?= intval($s['size_id']) ?>" name="active[<?= $lp_id ?>][<?= intval($c['color_id']) ?>][<?= intval($s['size_id']) ?>]" value="1" <?= $exActive ? 'checked' : '' ?>> Activé</label></div>
              </td>
            </tr>
          <?php endforeach; endforeach; ?>
        </table>
      <?php elseif(!empty($colors) && empty($sizes)): ?>
        <table style="width:100%;border-collapse:collapse;margin-top:8px">
          <tr style="background:#fafafa"><th style="padding:6px;border:1px solid #eee">Couleur</th><th style="padding:6px;border:1px solid #eee">Stock LIVE</th><th style="padding:6px;border:1px solid #eee">Prix LIVE</th></tr>
          <?php foreach($colors as $c): ?>
            <tr>
              <td style="padding:6px;border:1px solid #eee"><?= htmlspecialchars($c['color_name']) ?> <?php if(!empty($c['color_code'])): ?><span style="display:inline-block;width:14px;height:14px;border-radius:3px;border:1px solid #ccc;margin-left:8px;vertical-align:middle;background:<?= htmlspecialchars($c['color_code']) ?>"></span><?php endif; ?></td>
              <?php $exStock = isset($existing[intval($c['color_id'])][0]['stock_live']) ? $existing[intval($c['color_id'])][0]['stock_live'] : ''; $exPrice = isset($existing[intval($c['color_id'])][0]['price_live']) ? $existing[intval($c['color_id'])][0]['price_live'] : ''; $exActive = isset($existing[intval($c['color_id'])][0]['active']) ? intval($existing[intval($c['color_id'])][0]['active']) : 1; ?>
              <td style="padding:6px;border:1px solid #eee"><input type="number" min="0" name="stock[<?= $lp_id ?>][<?= intval($c['color_id']) ?>]" value="<?= $exStock !== '' ? htmlspecialchars($exStock) : '' ?>" style="width:90px;padding:6px;border:1px solid #ddd;border-radius:4px"></td>
              <td style="padding:6px;border:1px solid #eee"><input type="number" step="0.01" name="price[<?= $lp_id ?>][<?= intval($c['color_id']) ?>]" value="<?= $exPrice !== '' ? htmlspecialchars($exPrice) : '' ?>" style="width:110px;padding:6px;border:1px solid #ddd;border-radius:4px">
                <?php if($exStock !== ''): ?><div style="color:#666;font-size:12px;margin-top:6px">Stock existant : <?= htmlspecialchars(is_numeric($exStock) ? number_format((int)$exStock, 0, ',', ' ') : $exStock) ?></div><?php endif; ?>
                <?php if($exPrice !== ''): ?><div style="color:#666;font-size:12px;margin-top:6px">Prix existant : <?= htmlspecialchars(is_numeric($exPrice) ? number_format((float)$exPrice, 2, ',', ' ') : $exPrice) ?></div><?php endif; ?>
                <div style="margin-top:6px"><label style="font-size:13px"><input type="checkbox" class="active-toggle" data-lp="<?= $lp_id ?>" data-color="<?= intval($c['color_id']) ?>" data-size="0" name="active[<?= $lp_id ?>][<?= intval($c['color_id']) ?>]" value="1" <?= $exActive ? 'checked' : '' ?>> Activé</label></div>
              </td>
            </tr>
          <?php endforeach; ?>
        </table>
      <?php elseif(empty($colors) && !empty($sizes)): ?>
        <table style="width:100%;border-collapse:collapse;margin-top:8px">
          <tr style="background:#fafafa"><th style="padding:6px;border:1px solid #eee">Taille</th><th style="padding:6px;border:1px solid #eee">Stock LIVE</th><th style="padding:6px;border:1px solid #eee">Prix LIVE</th></tr>
          <?php foreach($sizes as $s): ?>
            <tr>
              <td style="padding:6px;border:1px solid #eee"><?= htmlspecialchars($s['size_name']) ?></td>
              <?php $exStock = isset($existing[0][intval($s['size_id'])]['stock_live']) ? $existing[0][intval($s['size_id'])]['stock_live'] : ''; $exPrice = isset($existing[0][intval($s['size_id'])]['price_live']) ? $existing[0][intval($s['size_id'])]['price_live'] : ''; $exActive = isset($existing[0][intval($s['size_id'])]['active']) ? intval($existing[0][intval($s['size_id'])]['active']) : 1; ?>
              <td style="padding:6px;border:1px solid #eee"><input type="number" min="0" name="stock[<?= $lp_id ?>][0][<?= intval($s['size_id']) ?>]" value="<?= $exStock !== '' ? htmlspecialchars($exStock) : '' ?>" style="width:90px;padding:6px;border:1px solid #ddd;border-radius:4px"></td>
              <td style="padding:6px;border:1px solid #eee"><input type="number" step="0.01" name="price[<?= $lp_id ?>][0][<?= intval($s['size_id']) ?>]" value="<?= $exPrice !== '' ? htmlspecialchars($exPrice) : '' ?>" style="width:110px;padding:6px;border:1px solid #ddd;border-radius:4px">
                <?php if($exStock !== ''): ?><div style="color:#666;font-size:12px;margin-top:6px">Stock existant : <?= htmlspecialchars(is_numeric($exStock) ? number_format((int)$exStock, 0, ',', ' ') : $exStock) ?></div><?php endif; ?>
                <?php if($exPrice !== ''): ?><div style="color:#666;font-size:12px;margin-top:6px">Prix existant : <?= htmlspecialchars(is_numeric($exPrice) ? number_format((float)$exPrice, 2, ',', ' ') : $exPrice) ?></div><?php endif; ?>
                <div style="margin-top:6px"><label style="font-size:13px"><input type="checkbox" class="active-toggle" data-lp="<?= $lp_id ?>" data-color="0" data-size="<?= intval($s['size_id']) ?>" name="active[<?= $lp_id ?>][0][<?= intval($s['size_id']) ?>]" value="1" <?= $exActive ? 'checked' : '' ?>> Activé</label></div>
              </td>
            </tr>
          <?php endforeach; ?>
        </table>
      <?php else: ?>
        <!-- no variants: simple stock/price per product -->
        <?php $exSimpleStock = isset($existing[0][0]['stock_live']) ? $existing[0][0]['stock_live'] : $prod['stock_live']; $exSimplePrice = isset($existing[0][0]['price_live']) ? $existing[0][0]['price_live'] : $prod['price_live']; $exSimpleActive = isset($existing[0][0]['active']) ? intval($existing[0][0]['active']) : 1; ?>
        <div style="margin-top:8px;display:flex;flex-direction:column;gap:8px">
          <div style="display:flex;gap:12px;align-items:center">
            <label style="min-width:80px">Stock LIVE</label>
            <input type="number" min="0" name="stock_simple[<?= $lp_id ?>]" value="<?= htmlspecialchars($exSimpleStock) ?>" style="width:110px;padding:6px;border:1px solid #ddd;border-radius:4px">
            <label style="min-width:80px">Prix LIVE</label>
            <input type="number" step="0.01" name="price_simple[<?= $lp_id ?>]" value="<?= htmlspecialchars($exSimplePrice) ?>" style="width:140px;padding:6px;border:1px solid #ddd;border-radius:4px">
            <label style="margin-left:8px;font-size:13px"><input type="checkbox" class="active-toggle" data-lp="<?= $lp_id ?>" data-color="0" data-size="0" name="active_simple[<?= $lp_id ?>]" value="1" <?= $exSimpleActive ? 'checked' : '' ?>> Activé</label>
          </div>
          <div style="color:#666;font-size:12px">
            <?php if($exSimpleStock !== ''): ?>Stock existant : <?= htmlspecialchars(is_numeric($exSimpleStock) ? number_format((int)$exSimpleStock,0,',',' ') : $exSimpleStock) ?><?php endif; ?>
            <?php if($exSimplePrice !== ''): ?> &nbsp;|&nbsp; Prix existant : <?= htmlspecialchars(is_numeric($exSimplePrice) ? number_format((float)$exSimplePrice,2,',',' ') : $exSimplePrice) ?><?php endif; ?>
          </div>
        </div>
      <?php endif; ?>
    </div>
  </div>
  <?php endforeach; ?>
  </div>

  <div style="margin-top:14px">
    <button type="submit" class="btn btn-primary" style="padding:8px 12px;border-radius:6px">Enregistrer toutes les variantes</button>
    <a href="manage_live.php" class="btn" style="padding:8px 12px;border-radius:6px;background:#f5f5f5;border:1px solid #e6e6e6;color:#333;text-decoration:none;margin-left:8px">Retour</a>
  </div>
</form>

<script>
// small UX: focus first input
document.addEventListener('DOMContentLoaded', ()=>{ const first = document.querySelector('input[type="number"]'); if(first) first.focus(); });
</script>

<?php if(isset($_GET['removed_name']) || isset($_GET['removed'])): ?>
<script>
document.addEventListener('DOMContentLoaded', function(){
  try{
    var name = <?= isset($_GET['removed_name']) ? json_encode(urldecode($_GET['removed_name'])) : 'null' ?>;
    if(name){ showToast('success', 'Produit supprimé : ' + String(name)); }
    else { showToast('success', 'Produit supprimé'); }
  }catch(e){ console.error(e); }
});
</script>
<?php endif; ?>

<!-- Delete confirmation modal -->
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
// modal behaviour
document.addEventListener('click', function(e){
  var btn = e.target.closest && e.target.closest('.open-delete-modal');
  if(!btn) return;
  var lp = btn.dataset.liveProductId;
  var live = btn.dataset.liveId || '';
  var name = btn.dataset.productName || 'Produit';
  var modal = document.getElementById('delete-modal');
  var title = document.getElementById('delete-modal-title');
  var sub = document.getElementById('delete-modal-sub');
  var confirm = document.getElementById('delete-confirm');
  title.textContent = 'Supprimer « ' + name + ' » ?';
  sub.textContent = 'Cette action supprimera le produit du live. Cette opération est irréversible.';
  confirm.href = 'remove_live_product.php?live_product_id=' + encodeURIComponent(lp) + '&live_id=' + encodeURIComponent(live);
  modal.style.display = 'flex';
  modal.setAttribute('aria-hidden','false');
});

document.getElementById('delete-cancel').addEventListener('click', function(){
  var modal = document.getElementById('delete-modal'); modal.style.display='none'; modal.setAttribute('aria-hidden','true');
});

// close when clicking outside dialog
document.getElementById('delete-modal').addEventListener('click', function(e){ if(e.target === this){ this.style.display='none'; this.setAttribute('aria-hidden','true'); } });
</script>

<script>
// Immediate toggle of active flag via AJAX
document.addEventListener('change', function(e){
  var cb = e.target.closest && e.target.closest('.active-toggle');
  if(!cb) return;
  var lp = cb.dataset.lp || cb.getAttribute('data-lp');
  var color = cb.dataset.color || cb.getAttribute('data-color');
  var size = cb.dataset.size || cb.getAttribute('data-size');
  var active = cb.checked ? 1 : 0;
  var fd = new FormData();
  fd.append('live_product_id', lp);
  fd.append('color_id', color);
  fd.append('size_id', size);
  fd.append('active', active);
  fetch('ajax_toggle_variant_active.php', { method: 'POST', body: fd, credentials: 'same-origin' })
    .then(function(r){ return r.json(); })
    .then(function(json){
      if(json && json.ok){ showToast('success', json.message || 'Mis à jour'); }
      else{ showToast('error', json.message || 'Erreur'); }
    }).catch(function(err){ console.error(err); showToast('error','Erreur réseau'); });
});
</script>

