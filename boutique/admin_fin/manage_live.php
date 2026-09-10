<?php require_once('header.php');

$live_id = isset($_GET['live_id']) ? intval($_GET['live_id']) : 0;
$seller_id = isset($_GET['seller_id']) ? intval($_GET['seller_id']) : 0;

// If seller_id not provided, try to resolve it from boutique parameters
$boutique_name = '';
if($seller_id <= 0){
  // try GET 'id' (boutique id) or GET 'boutique' (nom_boutique)
  $boutique_id_param = isset($_GET['id']) ? intval($_GET['id']) : 0;
  $boutique_name_param = isset($_GET['boutique']) ? trim($_GET['boutique']) : '';
  if($boutique_id_param > 0){
    $stmt = $pdo->prepare("SELECT id, nom_boutique FROM tbl_boutiques WHERE id = ? LIMIT 1");
    $stmt->execute([$boutique_id_param]);
    $b = $stmt->fetch(PDO::FETCH_ASSOC);
    if($b){ $seller_id = intval($b['id']); $boutique_name = $b['nom_boutique']; }
  }elseif($boutique_name_param !== ''){
    $stmt = $pdo->prepare("SELECT id, nom_boutique FROM tbl_boutiques WHERE nom_boutique = ? LIMIT 1");
    $stmt->execute([$boutique_name_param]);
    $b = $stmt->fetch(PDO::FETCH_ASSOC);
    if($b){ $seller_id = intval($b['id']); $boutique_name = $b['nom_boutique']; }
  }
} else {
  // optionally load boutique name for provided seller_id
  $stmt = $pdo->prepare("SELECT nom_boutique FROM tbl_boutiques WHERE id = ? LIMIT 1");
  $stmt->execute([$seller_id]);
  $b = $stmt->fetch(PDO::FETCH_ASSOC);
  if($b) $boutique_name = $b['nom_boutique'];
}

// Produits du vendeur (fallback to seller_id)
$products = [];
if($seller_id > 0){
  $products = $pdo->prepare(
    "SELECT p_id, p_name, p_current_price, p_featured_photo, p_qty FROM tbl_product WHERE  nom_boutique = ? ORDER BY p_name"
  );
  $products->execute([ $boutique_name]);
  $products = $products->fetchAll();
}
?>
<h2>Ajouter des produits au live</h2>

<?php if(empty($products)): ?>
  <p>Aucun produit trouvé pour cette boutique.</p>
<?php else: ?>
  <style>
    /* Ensure product cards layout doesn't overlap inputs; responsive stack on small screens */
    .live-product-card{border:1px solid #e6e6e6;padding:10px;border-radius:8px;background:#fff;display:flex;gap:10px;align-items:flex-start;position:relative}
    .live-product-card .img-wrap{flex:0 0 80px;position:relative;z-index:1}
    .live-product-card .info-wrap{flex:1;position:relative;z-index:2}
    .live-product-card img{display:block;width:80px;height:80px;object-fit:cover;border-radius:6px;border:1px solid #ddd}
    /* Prevent product title from overflowing card: clamp to 2 lines with ellipsis, fallback to single-line ellipsis */
    .live-product-card .p-title{min-width:0;overflow:hidden}
    .live-product-card .p-title strong{
      display: -webkit-box;
      -webkit-line-clamp: 2;
      -webkit-box-orient: vertical;
      overflow: hidden;
      text-overflow: ellipsis;
      white-space: normal;
      line-height: 1.2em;
      max-height: 2.4em; /* 2 lines * line-height */
      word-break: break-word;
    }
    /* Fallback for browsers not supporting -webkit-line-clamp: force single-line ellipsis */
    @supports not (-webkit-line-clamp: 2) {
      .live-product-card .p-title strong{ white-space:nowrap; overflow:hidden; text-overflow:ellipsis; max-height:none }
    }
    /* Ensure info-wrap doesn't allow overflow to push outside card */
    .live-product-card .info-wrap{overflow:hidden}
    @media(max-width:520px){
      .live-product-card{flex-direction:column;align-items:center}
      .live-product-card .img-wrap{flex:0 0 auto}
      .live-product-card .info-wrap{width:100%}
      .live-product-card .controls{width:100%;display:flex;gap:8px;flex-wrap:wrap}
    }
    .live-product-card input, .live-product-card label{position:relative;z-index:3}
    .live-product-card{position:relative}
    .live-product-card .badge-live{position:absolute;top:10px;right:10px;background:#28a745;color:#fff;padding:4px 8px;border-radius:12px;font-size:12px;z-index:5;border:1px solid rgba(0,0,0,0.06)}
  </style>

  <form id="add-live-products-form" action="add_live_products.php" method="post">
    <input type="hidden" name="live_id" value="<?= $live_id ?>">
    <div style="display:flex;align-items:center;gap:12px;margin-bottom:12px">
      <label style="display:flex;align-items:center;gap:8px;font-weight:600"><input id="select-all" type="checkbox"> Tout sélectionner</label>
      <button type="button" id="prefill-prices" class="btn" style="padding:6px 10px;border-radius:6px;background:#f5f5f5;border:1px solid #e6e6e6">Préremplir prix</button>
      <small style="color:#666">Cochez les produits, indiquez prix/stock puis cliquez sur "Ajouter les produits sélectionnés".</small>
    </div>
    <?php if($live_id > 0): ?>
      <div style="margin-bottom:12px">
        <a href="manage_variants.php?live_id=<?= $live_id ?>" class="btn" style="padding:6px 10px;border-radius:6px;background:#fff;border:1px solid #e6e6e6;color:#333;text-decoration:none">Gérer variantes pour tous les produits du live</a>
      </div>
    <?php endif; ?>
    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:14px;">
      <?php
      // prepare once: check if product already in tbl_live_products for this live
      $checkStmt = $pdo->prepare("SELECT id FROM tbl_live_products WHERE live_id = ? AND product_id = ? LIMIT 1");
      foreach($products as $p): 
        $img = $p['p_featured_photo'] ? ('../' . ltrim($p['p_featured_photo'], '/')) : '../assets/images/icons/kimrah.png';
        // Normalize price string (e.g., "48,90") to float for number_format
        $price_raw = isset($p['p_current_price']) ? (string)$p['p_current_price'] : '0';
        $price_clean = str_replace(' ', '', $price_raw); // remove spaces
        $price_clean = str_replace(',', '.', $price_clean); // convert comma decimal to dot
        $price_val = floatval(preg_replace('/[^0-9.\-\.]/', '', $price_clean));
        // Pre-fill stock from product table if available
        $stock_val = isset($p['p_qty']) ? intval($p['p_qty']) : 0;
        // check if already added to this live
        $found = 0;
        if($live_id > 0){
          $checkStmt->execute([$live_id, $p['p_id']]);
          $found = $checkStmt->fetchColumn();
        }
      ?>
      <div class="live-product-card" data-product-id="<?= $p['p_id'] ?>">
        <?php if($found){ ?>
          <span class="badge-live">Ajouté au live</span>
        <?php } ?>
        <div class="img-wrap">
          <img src="assets/uploads/uploads/<?= htmlspecialchars($img) ?>" alt="<?= htmlspecialchars($p['p_name']) ?>">
        </div>
        <div class="info-wrap">
          <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:8px">
            <div class="p-title" style="flex:1;min-width:0" title="<?= htmlspecialchars($p['p_name']) ?>">
              <strong style="font-size:14px;display:block;line-height:1.2;overflow:hidden;word-break:break-word;"><?= htmlspecialchars($p['p_name']) ?></strong>
            </div>
            <div class="p-actions" style="flex:0 0 auto;margin-left:8px;white-space:nowrap">
              <label style="font-size:13px"><input type="checkbox" name="selected[]" value="<?= $p['p_id'] ?>"> Ajouter</label>
              <?php if($live_id>0){
                if($found){ ?>
                  <a href="manage_variants.php?live_product_id=<?= $found ?>" style="margin-left:8px;font-size:13px;color:#1e90ff;text-decoration:none">Gérer variantes</a>
                <?php } else { ?>
                  <span style="margin-left:8px;color:#999;font-size:12px">(non ajouté au live)</span>
                <?php }
              } ?>
            </div>
          </div>
          <div style="margin-top:8px;color:#666">Prix actuel: € <?= number_format($price_val,2) ?></div>
            <div class="controls" style="margin-top:8px;display:flex;gap:8px;align-items:center;flex-wrap:wrap">
            <label style="font-size:13px;color:#333;min-width:70px;flex:0 0 auto">Prix LIVE</label>
            <input class="price-input" data-pid="<?= $p['p_id'] ?>" type="number" step="0.01" name="price_live[<?= $p['p_id'] ?>]" value="<?= htmlspecialchars(number_format($price_val,2,'.','')) ?>" placeholder="ex: <?= number_format($price_val,2) ?>" style="width:120px;padding:6px;border:1px solid #e6e6e6;border-radius:6px">
            <label style="font-size:13px;color:#333;min-width:80px;flex:0 0 auto">Stock LIVE</label>
            <input class="stock-input" type="number" name="stock_live[<?= $p['p_id'] ?>]" placeholder="ex: 10" value="<?= htmlspecialchars($stock_val) ?>" style="width:90px;padding:6px;border:1px solid #e6e6e6;border-radius:6px;background:#fff">
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <div style="margin-top:14px;display:flex;gap:10px">
      <button type="submit" class="btn btn-primary" style="padding:8px 12px;border-radius:6px">Ajouter les produits sélectionnés</button>
      <a href="manage_live.php" class="btn" style="padding:8px 12px;border-radius:6px;background:#f5f5f5;border:1px solid #e6e6e6;color:#333;text-decoration:none">Annuler</a>
    </div>
  </form>
<?php endif; ?>

<script>
// Toggle checkbox when clicking on card (but ignore clicks on inputs/labels)
document.querySelectorAll('.live-product-card').forEach(card=>{
  card.addEventListener('click', function(e){
    const tag = e.target.tagName.toLowerCase();
    if(['input','label','button','a','select','textarea'].includes(tag)) return; // let native
    const pid = this.dataset.productId;
    const cb = this.querySelector('input[type="checkbox"][name="selected[]"][value="'+pid+'"]');
    if(cb){ cb.checked = !cb.checked; }
  });
});

// Select all behavior
const selectAll = document.getElementById('select-all');
if(selectAll){
  selectAll.addEventListener('change', function(){
    document.querySelectorAll('input[type="checkbox"][name="selected[]"]').forEach(cb=>cb.checked = this.checked);
  });
}

// Prefill prices button: fill empty price inputs with data-price (value already set), just focus first
const prefillBtn = document.getElementById('prefill-prices');
if(prefillBtn){
  prefillBtn.addEventListener('click', function(){
    const first = document.querySelector('.price-input');
    if(first) { first.focus(); showToast && typeof showToast === 'function' && showToast('success','Prix préremplis'); }
  });
}

// Ensure inputs are clickable (defensive)
document.querySelectorAll('.live-product-card input, .live-product-card label').forEach(el=> el.style.pointerEvents = 'auto');
</script>
