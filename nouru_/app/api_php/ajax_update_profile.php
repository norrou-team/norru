<?php
// ajax_update_profile.php - mise a jour dynamique du profil client mobile.
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/_security_bootstrap.php';
nouru_bootstrap_api('ajax_update_profile');
header('Access-Control-Allow-Headers: Content-Type, X-Session-Id');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

function up_session_id_from_request(): ?string {
    $headers = function_exists('getallheaders') ? getallheaders() : [];
    $sid = $headers['X-Session-Id'] ?? $headers['x-session-id'] ?? ($_SERVER['HTTP_X_SESSION_ID'] ?? null);
    if (!is_string($sid) || trim($sid) === '') $sid = $_POST['session_id'] ?? $_GET['session_id'] ?? null;
    if (!is_string($sid)) return null;
    $sid = trim($sid);
    return preg_match('/^[a-zA-Z0-9,_-]{8,128}$/', $sid) ? $sid : null;
}

$sid = up_session_id_from_request();
if ($sid) session_id($sid);
if (session_status() === PHP_SESSION_NONE) session_start();

require_once dirname(__FILE__, 4) . '/style/admin/inc/config.php';

function up_json(array $payload, int $status = 200): void {
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function up_s($value): string { return trim((string)($value ?? '')); }

function up_column_exists(PDO $pdo, string $table, string $column): bool {
    static $cache = [];
    $key = $table . '.' . $column;
    if (array_key_exists($key, $cache)) return $cache[$key];
    try {
        $st = $pdo->prepare("SHOW COLUMNS FROM `$table` LIKE ?");
        $st->execute([$column]);
        return $cache[$key] = (bool)$st->fetchColumn();
    } catch (Throwable $e) {
        return $cache[$key] = false;
    }
}

function up_table_exists(PDO $pdo, string $table): bool {
    static $cache = [];
    if (array_key_exists($table, $cache)) return $cache[$table];
    try {
        $st = $pdo->prepare('SHOW TABLES LIKE ?');
        $st->execute([$table]);
        return $cache[$table] = (bool)$st->fetchColumn();
    } catch (Throwable $e) {
        return $cache[$table] = false;
    }
}

function up_save_profile_photo(int $custId, string $base64): string {
    $base64 = trim($base64);
    if ($base64 === '') return '';
    if (preg_match('#^data:image/([a-zA-Z0-9.+-]+);base64,#', $base64, $m)) {
        $ext = strtolower($m[1]);
        $base64 = preg_replace('#^data:image/[a-zA-Z0-9.+-]+;base64,#', '', $base64);
    } else {
        $ext = 'jpg';
    }
    $ext = in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true) ? ($ext === 'jpeg' ? 'jpg' : $ext) : 'jpg';
    $bytes = base64_decode($base64, true);
    if ($bytes === false || strlen($bytes) < 128) throw new Exception('photo_invalide');
    if (strlen($bytes) > 4 * 1024 * 1024) throw new Exception('photo_trop_lourde');
    $dir = dirname(__FILE__, 4) . '/assets/uploads/profil';
    if (!is_dir($dir)) @mkdir($dir, 0775, true);
    if (!is_dir($dir) || !is_writable($dir)) throw new Exception('dossier_photo_indisponible');
    $name = 'nouru-user-' . $custId . '-' . date('YmdHis') . '.' . $ext;
    file_put_contents($dir . '/' . $name, $bytes, LOCK_EX);
    return $name;
}

function up_update(PDO $pdo, string $table, array $values, string $where, array $whereParams): void {
    if (!up_table_exists($pdo, $table)) return;
    $sets = [];
    $params = [];
    foreach ($values as $col => $value) {
        if (up_column_exists($pdo, $table, $col)) {
            $sets[] = "`$col` = ?";
            $params[] = $value;
        }
    }
    if (!$sets) return;
    $st = $pdo->prepare("UPDATE `$table` SET " . implode(', ', $sets) . " WHERE $where");
    $st->execute(array_merge($params, $whereParams));
}

function up_first_input(array $input, array $keys): ?string {
    foreach ($keys as $key) {
        if (array_key_exists($key, $input)) return up_s($input[$key] ?? '');
    }
    return null;
}

function up_normalize_date(?string $value): ?string {
    $value = up_s($value);
    if ($value === '') return null;
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) return $value;
    if (preg_match('/^(\d{1,2})[\/.-](\d{1,2})[\/.-](\d{4})$/', $value, $m)) {
        return sprintf('%04d-%02d-%02d', (int)$m[3], (int)$m[2], (int)$m[1]);
    }
    return null;
}

function up_verify_password(string $password, string $stored): bool {
    $stored = trim($stored);
    if ($password === '' || $stored === '') return false;
    $info = password_get_info($stored);
    if (!empty($info['algo'])) return password_verify($password, $stored);
    if (preg_match('/^[a-f0-9]{32}$/i', $stored)) return hash_equals(strtolower($stored), md5($password));
    return hash_equals($stored, $password);
}

$custId = (int)($_SESSION['customer']['cust_id'] ?? $_SESSION['customer']['id'] ?? 0);
if ($custId <= 0) up_json(['success' => false, 'error' => 'Utilisateur non connecte'], 401);

$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input)) $input = $_POST ?: [];

$action = strtolower(up_s($input['action'] ?? ''));
if ($action === 'buyer_mode') {
    try {
        if (!up_column_exists($pdo, 'tbl_customer', 'buyer_mode')) {
            up_json([
                'success' => false,
                'error' => 'Migration profil requise.',
                'migration' => 'php scripts/migrate-runtime-schema-remediation.php',
            ], 503);
        }
        $st = $pdo->prepare('SELECT type_user FROM tbl_customer WHERE cust_id = ? LIMIT 1');
        $st->execute([$custId]);
        $typeUser = strtolower(up_s($st->fetchColumn()));
        if ($typeUser !== 'fournisseur') up_json(['success' => false, 'error' => 'Mode achat reserve aux comptes fournisseur.'], 403);
        $buyerMode = !empty($input['buyer_mode']) ? 1 : 0;
        up_update($pdo, 'tbl_customer', ['buyer_mode' => $buyerMode], 'cust_id = ?', [$custId]);
        if (isset($_SESSION['customer']) && is_array($_SESSION['customer'])) {
            $_SESSION['customer']['buyer_mode'] = $buyerMode;
        }
        up_json([
            'success' => true,
            'message' => $buyerMode ? 'Mode achat active.' : 'Mode achat desactive.',
            'buyer_mode' => $buyerMode === 1,
        ]);
    } catch (Throwable $e) {
        error_log('buyer mode update: ' . $e->getMessage());
        up_json(['success' => false, 'error' => 'Le mode achat n\'a pas pu etre enregistre.'], 500);
    }
}

$firstname = up_s($input['firstname'] ?? '');
$lastname = up_s($input['lastname'] ?? '');
$displayName = up_s($input['display_name'] ?? '');
$email = strtolower(up_s($input['email'] ?? ''));
$phone = up_s($input['phone'] ?? '');
$address = up_s($input['address'] ?? '');
$city = up_s($input['city'] ?? '');
$country = up_s($input['country'] ?? '');
$dateOfBirth = up_normalize_date($input['date_of_birth'] ?? $input['birth_date'] ?? $input['birthday'] ?? null);
$photo = up_s($input['photo'] ?? '');
$photoBase64 = up_s($input['photo_base64'] ?? '');
$removePhoto = !empty($input['remove_photo']);
$deliveryCountry = up_s($input['delivery_country'] ?? $country);
$deliveryCity = up_s($input['delivery_city'] ?? $city);
$deliveryCommune = up_s($input['delivery_commune'] ?? '');
$deliveryQuartier = up_s($input['delivery_quartier'] ?? '');
$deliveryAvenue = up_s($input['delivery_avenue'] ?? '');
$deliveryNumber = up_s($input['delivery_number'] ?? $input['delivery_numero'] ?? '');
$billingCountry = up_s($input['billing_country'] ?? '');
$billingCity = up_s($input['billing_city'] ?? '');
$billingCommune = up_s($input['billing_commune'] ?? '');
$billingQuartier = up_s($input['billing_quartier'] ?? '');
$billingAvenue = up_s($input['billing_avenue'] ?? '');
$billingNumber = up_s($input['billing_number'] ?? $input['billing_numero'] ?? '');
$shopDescription = up_first_input($input, ['shop_description', 'description_boutique', 'boutique_description']);
$shopEmail = up_first_input($input, ['shop_email', 'boutique_email']);
$shopPhone = up_first_input($input, ['shop_phone', 'boutique_phone']);
$shopAddress = up_first_input($input, ['shop_address', 'boutique_address']);
$shopCity = up_first_input($input, ['shop_city', 'boutique_city']);
$pushEnabled = array_key_exists('push_enabled', $input) ? (!empty($input['push_enabled']) ? 1 : 0) : null;
$lowDataMode = array_key_exists('low_data_mode', $input) ? (!empty($input['low_data_mode']) ? 1 : 0) : null;
$biometricPreference = array_key_exists('biometric_preference', $input) ? (!empty($input['biometric_preference']) ? 1 : 0) : null;
$preferredCurrencyRaw = array_key_exists('preferred_currency', $input) ? up_s($input['preferred_currency']) : '';
$preferredCurrency = $preferredCurrencyRaw !== ''
    ? (strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $preferredCurrencyRaw), 0, 12)) ?: 'FC')
    : null;
$preferredLanguage = array_key_exists('preferred_language', $input) ? strtolower(substr(preg_replace('/[^a-zA-Z-]/', '', up_s($input['preferred_language'])), 0, 20)) : null;
$privacyMode = array_key_exists('privacy_mode', $input) ? substr(preg_replace('/[^a-zA-Z0-9_-]/', '', strtolower(up_s($input['privacy_mode']))), 0, 40) : null;
$currentPassword = (string)($input['cur_password'] ?? $input['current_password'] ?? '');
$newPassword = (string)($input['new_password'] ?? '');
$confirmPassword = (string)($input['conf_password'] ?? $input['confirm_password'] ?? '');

if ($displayName === '') $displayName = trim($firstname . ' ' . $lastname);
if ($displayName === '') up_json(['success' => false, 'error' => 'Nom affiche requis.'], 422);
if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) up_json(['success' => false, 'error' => 'Email invalide.'], 422);
if ($phone !== '' && strlen(preg_replace('/\D+/', '', $phone)) < 8) up_json(['success' => false, 'error' => 'Numero de telephone invalide.'], 422);
if (array_key_exists('date_of_birth', $input) && up_s($input['date_of_birth']) !== '' && $dateOfBirth === null) up_json(['success' => false, 'error' => 'Date de naissance invalide.'], 422);
if ($newPassword !== '' && strlen($newPassword) < 6) up_json(['success' => false, 'error' => 'Le nouveau mot de passe doit contenir au moins 6 caracteres.'], 422);
if ($newPassword !== '' && $newPassword !== $confirmPassword) up_json(['success' => false, 'error' => 'Les nouveaux mots de passe ne correspondent pas.'], 422);

try {
    $st = $pdo->prepare('SELECT cust_id, cust_password, cust_email, cust_phone, type_user FROM tbl_customer WHERE cust_id = ? LIMIT 1');
    $st->execute([$custId]);
    $existing = $st->fetch(PDO::FETCH_ASSOC);
    if (!$existing) up_json(['success' => false, 'error' => 'Profil introuvable'], 404);

    if ($email !== strtolower(up_s($existing['cust_email'] ?? ''))) {
        $check = $pdo->prepare('SELECT cust_id FROM tbl_customer WHERE cust_email = ? AND cust_id <> ? LIMIT 1');
        $check->execute([$email, $custId]);
        if ($check->fetchColumn()) up_json(['success' => false, 'error' => 'Cet e-mail est deja utilise.'], 409);
    }
    if ($phone !== '') {
        $normalizedPhone = preg_replace('/\D+/', '', $phone);
        $checkPhone = $pdo->prepare('SELECT cust_id FROM tbl_customer WHERE REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(cust_phone, " ", ""), "-", ""), ".", ""), "+", ""), "(", ""), ")", "") = ? AND cust_id <> ? LIMIT 1');
        $checkPhone->execute([$normalizedPhone, $custId]);
        if ($checkPhone->fetchColumn()) up_json(['success' => false, 'error' => 'Ce numero de telephone est deja utilise.'], 409);
    }

    $pdo->beginTransaction();
    if ($newPassword !== '') {
        if (!up_verify_password($currentPassword, (string)($existing['cust_password'] ?? ''))) {
            $pdo->rollBack();
            up_json(['success' => false, 'error' => 'Mot de passe actuel incorrect.'], 401);
        }
        up_update($pdo, 'tbl_customer', ['cust_password' => password_hash($newPassword, PASSWORD_DEFAULT)], 'cust_id = ?', [$custId]);
    }
    if ($photoBase64 !== '') {
        $photo = up_save_profile_photo($custId, $photoBase64);
    } elseif ($removePhoto) {
        $photo = '';
    }

    $updates = [
        'cust_firstname' => $firstname,
        'cust_lastname' => $lastname,
        'cust_name' => $displayName,
        'cust_b_name' => $displayName,
        'cust_email' => $email,
        'cust_phone' => $phone,
        'date_of_birth' => $dateOfBirth,
        'cust_address' => $address,
        'cust_city' => $city,
        'cust_country' => $country,
        'delivery_country' => $deliveryCountry,
        'delivery_city' => $deliveryCity,
        'delivery_commune' => $deliveryCommune,
        'delivery_quartier' => $deliveryQuartier,
        'delivery_avenue' => $deliveryAvenue,
        'delivery_number' => $deliveryNumber,
        'billing_country' => $billingCountry,
        'billing_city' => $billingCity,
        'billing_commune' => $billingCommune,
        'billing_quartier' => $billingQuartier,
        'billing_avenue' => $billingAvenue,
        'billing_number' => $billingNumber,
    ];
    if ($pushEnabled !== null) $updates['push_enabled'] = $pushEnabled;
    if ($lowDataMode !== null) $updates['low_data_mode'] = $lowDataMode;
    if ($biometricPreference !== null) $updates['biometric_preference'] = $biometricPreference;
    if ($preferredCurrency !== null) $updates['preferred_currency'] = $preferredCurrency;
    if ($preferredLanguage !== null && $preferredLanguage !== '') $updates['preferred_language'] = $preferredLanguage;
    if ($privacyMode !== null && $privacyMode !== '') $updates['privacy_mode'] = $privacyMode;
    if ($photo !== '' || $removePhoto) $updates['photo_profil'] = $photo !== '' ? $photo : null;
    if (up_column_exists($pdo, 'tbl_customer', 'email_verified') && $email !== strtolower(up_s($existing['cust_email'] ?? ''))) {
        $updates['email_verified'] = 0;
    }
    if (up_column_exists($pdo, 'tbl_customer', 'phone_verified') && preg_replace('/\D+/', '', $phone) !== preg_replace('/\D+/', '', up_s($existing['cust_phone'] ?? ''))) {
        $updates['phone_verified'] = 0;
    }
    up_update($pdo, 'tbl_customer', $updates, 'cust_id = ?', [$custId]);

    if (strtolower(up_s($existing['type_user'] ?? '')) === 'fournisseur') {
        $boutiqueTable = up_table_exists($pdo, 'tbl_boutiques') ? 'tbl_boutiques' : (up_table_exists($pdo, 'tbl_boutique') ? 'tbl_boutique' : '');
        if ($boutiqueTable !== '') {
            $shopUpdates = [];
            if ($shopDescription !== null) {
                $shopUpdates['description_boutique'] = $shopDescription;
                $shopUpdates['description'] = $shopDescription;
            }
            if ($shopEmail !== null) $shopUpdates['email'] = $shopEmail;
            if ($shopPhone !== null) {
                $shopUpdates['numero_telephone'] = $shopPhone;
                $shopUpdates['telephone'] = $shopPhone;
                $shopUpdates['phone'] = $shopPhone;
            }
            if ($shopAddress !== null) {
                $shopUpdates['adress_physique'] = $shopAddress;
                $shopUpdates['adresse'] = $shopAddress;
                $shopUpdates['address'] = $shopAddress;
            }
            if ($shopCity !== null) {
                $shopUpdates['ville'] = $shopCity;
                $shopUpdates['city'] = $shopCity;
            }
            up_update($pdo, $boutiqueTable, $shopUpdates, 'id_proprietaire = ?', [$custId]);
        }
    }
    $pdo->commit();

    if (isset($_SESSION['customer']) && is_array($_SESSION['customer'])) {
        $_SESSION['customer']['cust_firstname'] = $firstname;
        $_SESSION['customer']['cust_lastname'] = $lastname;
        $_SESSION['customer']['cust_b_name'] = $displayName;
        $_SESSION['customer']['cust_name'] = $displayName;
        $_SESSION['customer']['name'] = $displayName;
        $_SESSION['customer']['display_name'] = $displayName;
        $_SESSION['customer']['cust_email'] = $email;
        $_SESSION['customer']['email'] = $email;
        $_SESSION['customer']['cust_phone'] = $phone;
        $_SESSION['customer']['date_of_birth'] = $dateOfBirth;
        $_SESSION['customer']['cust_address'] = $address;
        $_SESSION['customer']['cust_city'] = $city;
        $_SESSION['customer']['cust_country'] = $country;
        if ($photo !== '' || $removePhoto) {
            $_SESSION['customer']['photo_profil'] = $photo ?: null;
            $_SESSION['customer']['photo'] = $photo ?: null;
        }
    }

    up_json([
        'success' => true,
        'message' => 'Profil mis a jour',
        'user' => [
            'firstname' => $firstname,
            'lastname' => $lastname,
            'display_name' => $displayName,
            'full_name' => trim($firstname . ' ' . $lastname) ?: $displayName,
            'email' => $email,
            'phone' => $phone,
            'date_of_birth' => $dateOfBirth,
            'address' => $address,
            'city' => $city,
            'country' => $country,
            'delivery_country' => $deliveryCountry,
            'delivery_city' => $deliveryCity,
            'delivery_commune' => $deliveryCommune,
            'delivery_quartier' => $deliveryQuartier,
            'delivery_avenue' => $deliveryAvenue,
            'delivery_number' => $deliveryNumber,
            'billing_country' => $billingCountry,
            'billing_city' => $billingCity,
            'billing_commune' => $billingCommune,
            'billing_quartier' => $billingQuartier,
            'billing_avenue' => $billingAvenue,
            'billing_number' => $billingNumber,
            'photo' => $photo ?: null,
            'preferences' => [
                'push_enabled' => $pushEnabled === null ? null : $pushEnabled === 1,
                'low_data_mode' => $lowDataMode === null ? null : $lowDataMode === 1,
                'biometric_preference' => $biometricPreference === null ? null : $biometricPreference === 1,
                'language' => $preferredLanguage,
                'privacy_mode' => $privacyMode,
                'currency' => $preferredCurrency,
            ],
        ],
    ]);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('ajax_update_profile error: ' . $e->getMessage());
    up_json(['success' => false, 'error' => 'Erreur serveur'], 500);
}
