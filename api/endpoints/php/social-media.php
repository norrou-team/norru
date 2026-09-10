<?php require_once('header.php'); ?>





<?php
$boutique_id = intval($_GET['id'] ?? 0);

// Verify owner: only boutique owner can access this page

if (empty($_SESSION['customer']['cust_id'])) {
    header('HTTP/1.1 403 Forbidden');
    echo 'Accès non autorisé.'; exit;
}
$current_user = $_SESSION['customer']['cust_id'];
$stmtOwner = $pdo->prepare("SELECT id_proprietaire FROM tbl_boutiques WHERE id = ?");
$stmtOwner->execute([$boutique_id]);
$ownerRow = $stmtOwner->fetch(PDO::FETCH_ASSOC);
if (!$ownerRow || intval($ownerRow['id_proprietaire']) !== intval($current_user)) {
    header('HTTP/1.1 403 Forbidden');
    echo 'Vous n\'êtes pas le propriétaire de cette boutique.'; exit;
}

// CSRF token
if (empty($_SESSION['csrf_social'])) {
    $_SESSION['csrf_social'] = bin2hex(random_bytes(16));
}

/* ------------------------------------------------------------
   1. Vérifier si la boutique a déjà des réseaux sociaux
------------------------------------------------------------ */
$statement = $pdo->prepare("SELECT COUNT(*) FROM tbl_social WHERE boutique_id = ?");
$statement->execute([$boutique_id]);
$exists = $statement->fetchColumn();

if ($exists == 0) {
    // Insérer les réseaux sociaux par défaut
    $defaultSocials = [
        ['Facebook',   'fa fa-facebook'],
        ['Instagram',  'fa fa-instagram'],
        ['WhatsApp',   'fa fa-whatsapp'],
        ['YouTube',    'fa fa-youtube-play'],
        
    ];

    foreach ($defaultSocials as $s) {
        $stmt = $pdo->prepare("
            INSERT INTO tbl_social (boutique_id, social_name, social_icon, social_url)
            VALUES (?, ?, ?, NULL)
        ");
        $stmt->execute([$boutique_id, $s[0], $s[1]]);
    }
}

/* ------------------------------------------------------------
   2. Mise à jour des réseaux sociaux
------------------------------------------------------------ */
if (isset($_POST['form1'])) {
    // Check CSRF
    $postedToken = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_social'] ?? '', $postedToken)) {
        header('HTTP/1.1 400 Bad Request');
        $error_message = 'Jeton CSRF invalide.';
    } else {
        // proceed with validation & update
    }
    // Only allow updating existing social URLs. Per-network normalization/validation.
    $field_messages = array();
    if (!empty($_POST['social']) && is_array($_POST['social'])) {
        $updateStmt = $pdo->prepare("UPDATE tbl_social SET social_url = ? WHERE social_name = ? AND boutique_id = ?");
        foreach ($_POST['social'] as $name => $url) {
            $original = trim((string)$url);
            $normalized = null;
            $note = '';

            if ($original !== '') {
                $lowerName = mb_strtolower($name);
                $u = $original;

                // WhatsApp: if vendor gives a phone-like value, convert to wa.me full URL
                if (strpos($lowerName, 'whatsapp') !== false) {
                    // If there is a posted country code for this field, use it when building wa.me
                    $posted_cc = trim($_POST['social_cc'][$name] ?? '');
                    // If input looks like a phone (digits, spaces, +), extract digits
                    if (preg_match('/^\+?[0-9\s\-()]+$/', $u)) {
                        $digits = preg_replace('/\D+/', '', $u);
                        if ($digits !== '') {
                            $cc_digits = preg_replace('/\D+/', '', $posted_cc);
                            // Determine local part: if digits start with cc_digits, strip it
                            $local = $digits;
                            if ($cc_digits !== '' && strpos($digits, $cc_digits) === 0) {
                                $local = substr($digits, strlen($cc_digits));
                            }
                            // If posted cc exists, require local EXACTLY 9 digits
                            if ($cc_digits !== '') {
                                if (strlen($local) !== 9) {
                                    $field_messages[] = htmlspecialchars($name) . ": Le numéro local doit contenir exactement 9 chiffres (après l'indicatif). Actuellement : " . strlen($local) . ".";
                                    $normalized = null;
                                } else {
                                    $digits = $cc_digits . $local;
                                    $normalized = 'https://wa.me/' . $digits;
                                    $note = 'Numéro converti en lien wa.me.';
                                }
                            } else {
                                // No posted cc: require exactly 9 digits total
                                if (strlen($local) !== 9) {
                                    $field_messages[] = htmlspecialchars($name) . ": Le numéro doit contenir exactement 9 chiffres (sans indicatif). Actuellement : " . strlen($local) . ".";
                                    $normalized = null;
                                } else {
                                    $normalized = 'https://wa.me/' . $local;
                                    $note = 'Numéro converti en lien wa.me.';
                                }
                            }
                        }
                    } elseif (preg_match('#(wa\.me|whatsapp\.com|api\.whatsapp\.com)#i', $u)) {
                        // ensure scheme
                        if (!preg_match('#^https?://#i', $u)) $u = 'https://' . $u;
                        $normalized = $u;
                        $note = 'WhatsApp URL conservée.';
                    } else {
                        // try to add scheme if looks like domain
                        if (!preg_match('#^https?://#i', $u) && preg_match('/\./', $u)) {
                            $u = 'https://' . $u;
                        }
                        $normalized = $u;
                        $note = 'WhatsApp valeur normalisée.';
                    }

                // Twitter / X: convert username to https://x.com/username or keep URL
                } elseif (stripos($lowerName, 'twitter') !== false || strtolower($name) === 'x') {
                    if (preg_match('#(twitter\.com|x\.com)#i', $u)) {
                        if (!preg_match('#^https?://#i', $u)) $u = 'https://' . $u;
                        $normalized = $u;
                        $note = 'URL Twitter/X conservée.';
                    } else {
                        $username = preg_replace('/^@+/', '', $u);
                        $username = trim($username, "/ \t\n\r\0\x0B");
                        if ($username !== '') {
                            $normalized = 'https://x.com/' . $username;
                            $note = 'Username converti en https://x.com/' . $username;
                        }
                    }

                // Default: ensure http(s) scheme and store full URL
                } else {
                    if (!preg_match('#^https?://#i', $u)) {
                        $u = 'https://' . $u;
                        $note = 'Préfixe https:// ajouté.';
                    }
                    $normalized = $u;
                }

                // Sanitize and validate URL when it looks like a URL (starts with http)
                if ($normalized !== null && preg_match('#^https?://#i', $normalized)) {
                    $san = filter_var($normalized, FILTER_SANITIZE_URL);
                    if (filter_var($san, FILTER_VALIDATE_URL)) {
                        $normalized = $san;
                    } else {
                        $field_messages[] = htmlspecialchars($name) . ': URL invalide, champ vidé.';
                        $normalized = null;
                    }
                }
            }

            // Persist normalized value (or NULL)
            $updateStmt->execute([$normalized, $name, $boutique_id]);
            if ($note !== '') $field_messages[] = htmlspecialchars($name) . ': ' . $note;
        }
    }

    $success_message = 'Les liens des réseaux sociaux ont été mis à jour.';
    if (!empty($field_messages)) $info_message = implode('<br>', $field_messages);
}

/* ------------------------------------------------------------
   3. Charger les réseaux sociaux
------------------------------------------------------------ */
$statement = $pdo->prepare("SELECT * FROM tbl_social WHERE boutique_id = ?");
$statement->execute([$boutique_id]);
$socials = $statement->fetchAll(PDO::FETCH_ASSOC);

?>

<section class="content-header">
    <h1>Réseaux sociaux de la boutique</h1>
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

            <form class="form-horizontal" action="" method="post">
                <div class="box box-info">
                    <div class="box-body">
                        <p>Ajoutez les liens des réseaux sociaux. Laissez vide pour ne pas afficher.</p>

                        <?php foreach ($socials as $s): ?>
                            <div class="form-group row align-items-center">
                                <label class="col-sm-2 control-label"><?php echo htmlspecialchars($s['social_name']); ?></label>
                                <div class="col-sm-1">
                                    <i class="<?php echo htmlspecialchars($s['social_icon']); ?> fa-2x" aria-hidden="true"></i>
                                </div>
                                <div class="col-sm-8">
                                    <?php
                                    $sname = $s['social_name'];
                                    $surl = trim($s['social_url'] ?? '');
                                    // Special UI for WhatsApp: show country code selector + number input when possible
                                    if (stripos($sname, 'whatsapp') !== false) {
                                        // Try to extract digits from existing wa.me links
                                        $prefill_cc = '';
                                        $prefill_num = '';
                                        if ($surl !== '') {
                                            if (preg_match('#wa\.me/(\+?\d+)#i', $surl, $m)) {
                                                $all = preg_replace('/\D+/', '', $m[1]);
                                                // try to match known country codes (longest first)
                                                $codes = ['243','212','221','225','237','216','33','44','1'];
                                                $matched = '';
                                                foreach ($codes as $cc) {
                                                    if (strpos($all, $cc) === 0 && strlen($cc) > strlen($matched)) {
                                                        $matched = $cc;
                                                    }
                                                }
                                                if ($matched !== '') {
                                                    $prefill_cc = '+' . $matched;
                                                    $prefill_num = substr($all, strlen($matched));
                                                } else {
                                                    // fallback: no CC detected
                                                    $prefill_num = $all;
                                                }
                                            } else {
                                                // if it's a full whatsapp.com URL or other, leave as-is in the input
                                                $prefill_num = $surl;
                                            }
                                        }
                                        // country code select
                                        ?>
                                        <div class="row">
                                            <div class="col-sm-3">
                                                <select name="social_cc[<?php echo htmlspecialchars($sname); ?>]" class="form-control">
                                                    <option value="">Indicatif (ex: +243)</option>
                                                    <option value="+1" <?php if($prefill_cc==='+1') echo 'selected'; ?>>🇺🇸 +1 (USA)</option>
                                                    <option value="+33" <?php if($prefill_cc==='+33') echo 'selected'; ?>>🇫🇷 +33 (FR)</option>
                                                    <option value="+44" <?php if($prefill_cc==='+44') echo 'selected'; ?>>🇬🇧 +44 (UK)</option>
                                                    <option value="+212" <?php if($prefill_cc==='+212') echo 'selected'; ?>>🇲🇦 +212 (MA)</option>
                                                    <option value="+221" <?php if($prefill_cc==='+221') echo 'selected'; ?>>🇸🇳 +221 (SN)</option>
                                                    <option value="+243" <?php if($prefill_cc==='+243') echo 'selected'; ?>>🇨🇩 +243 (CD)</option>
                                                    <option value="+237" <?php if($prefill_cc==='+237') echo 'selected'; ?>>🇨🇲 +237 (CM)</option>
                                                    <option value="+225" <?php if($prefill_cc==='+225') echo 'selected'; ?>>🇨🇮 +225 (CI)</option>
                                                    <option value="+216" <?php if($prefill_cc==='+216') echo 'selected'; ?>>🇹🇳 +216 (TN)</option>
                                                </select>
                                            </div>
                                            <div class="col-sm-9">
                                                <input
                                                    type="text"
                                                    class="form-control whatsapp-input"
                                                    name="social[<?php echo htmlspecialchars($sname); ?>]"
                                                    value="<?php echo htmlspecialchars($prefill_num !== '' ? $prefill_num : $surl); ?>"
                                                    placeholder="Numéro (ex: 820123456) ou lien wa.me/..."
                                                >
                                            </div>
                                        </div>
                                        <?php
                                    } else {
                                        // default input for other networks
                                        ?>
                                        <input
                                            type="text"
                                            class="form-control"
                                            name="social[<?php echo htmlspecialchars($sname); ?>]"
                                            value="<?php echo htmlspecialchars($surl); ?>"
                                            placeholder="https://..."
                                        >
                                        <?php
                                    }
                                    ?>
                                </div>
                            </div>
                        <?php endforeach; ?>

                        <div class="form-group">
                            <label class="col-sm-2 control-label"></label>
                            <div class="col-sm-6">
                                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_social']); ?>">
                                            <button type="submit" class="btn btn-success" name="form1">Sauvegarder</button>
                            </div>
                        </div>

                    </div>
                </div>
            </form>

        </div>
    </div>
</section>













<?php require_once('footer.php'); ?>

<script>
// Client-side validation for social inputs (WhatsApp, Twitter/X, general URL)
document.addEventListener('DOMContentLoaded', function(){
    var form = document.querySelector('form.form-horizontal');
    if(!form) return;

    function setError(input, msg){
        var next = input.nextElementSibling;
        if(next && next.classList.contains('help-block')){
            next.textContent = msg;
        } else {
            var d = document.createElement('div'); d.className = 'help-block text-danger'; d.textContent = msg;
            input.parentNode.appendChild(d);
        }
        input.classList.add('is-invalid');
    }
    function clearError(input){
        var next = input.nextElementSibling;
        if(next && next.classList.contains('help-block')) next.remove();
        input.classList.remove('is-invalid');
    }

    function validateField(input){
        clearError(input);
        var name = input.name || '';
        var val = input.value.trim();
        if(val === '') return true; // empty allowed

        // WhatsApp rules
        if(/whatsapp/i.test(name)){
            // allow phone-like strings or URLs containing wa.me or whatsapp.com
            if(/^(https?:\/\/)?(wa\.me|whatsapp\.com|api\.whatsapp\.com)/i.test(val)) return true;
            if(/^\+?[0-9\s\-()]+$/.test(val)){
                // check length using country code if provided
                var m = input.name.match(/social\[(.*)\]/);
                var key = m ? m[1] : null;
                var ccSel = key ? form.querySelector('select[name="social_cc['+key+']"]') : null;
                var digits = val.replace(/\D+/g,'');
                if(ccSel && ccSel.value){
                    var ccDigits = ccSel.value.replace(/\D+/g,'');
                    // if digits doesn't already start with ccDigits, add for checking
                    if(digits.indexOf(ccDigits) !== 0) digits = ccDigits + digits;
                }
                if(digits.length < 8 || digits.length > 15){
                    setError(input, 'WhatsApp: le numéro doit contenir entre 8 et 15 chiffres (avec indicatif).');
                    return false;
                }
                return true;
            }
            setError(input, 'WhatsApp: entrez un numéro (ex: 820123456 ou +243820123456) ou un lien wa.me/whatsapp.com.');
            return false;
        }

        // Twitter/X rules
        if(/twitter|x/i.test(name)){
            if(/^@?[-_A-Za-z0-9]+$/.test(val)) return true; // username
            if(/^https?:\/\//i.test(val)) return true; // url
            setError(input, 'Twitter/X: entrez @nom or nom or full URL.');
            return false;
        }

        // Default: must be a valid URL or will be prefixed but we still do a simple check
        if(/^https?:\/\//i.test(val) || /^[^\s]+\.[^\s]{2,}$/.test(val)){
            return true;
        }
        setError(input, 'URL invalide: entrez une URL ou domaine (ex: example.com).');
        return false;
    }

    // attach listeners
    form.querySelectorAll('input[name^="social["]').forEach(function(input){
        input.addEventListener('input', function(){ validateField(input); });
    });

    form.addEventListener('submit', function(e){
        var ok = true;
        form.querySelectorAll('input[name^="social["]').forEach(function(input){
            if(!validateField(input)) ok = false;
        });
        if(!ok){ e.preventDefault(); alert('Veuillez corriger les champs marqués en rouge.'); }
    });
});
</script>
