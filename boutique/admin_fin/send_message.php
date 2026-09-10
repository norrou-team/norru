<?php
session_start();
include("style/admin/inc/config.php");

header('Content-Type: application/json');

// récupération de données (POST ou JSON)

// Si JSON, sinon POST classique
if (isset($_SERVER['CONTENT_TYPE']) && strpos($_SERVER['CONTENT_TYPE'], 'application/json') !== false) {
    $data = json_decode(file_get_contents('php://input'), true);
    $boutique_id = isset($data['boutique_id']) ? (int)$data['boutique_id'] : 0;
    $cust_id     = isset($data['cust_id'])     ? (int)$data['cust_id']     : 0;
    $message     = trim($data['message'] ?? '');
    $files       = [];
} else {
    $boutique_id = (int)($_POST['boutique_id'] ?? 0);
    $cust_id     = (int)($_POST['cust_id'] ?? 0);
    $message     = trim($_POST['message'] ?? '');
    $files       = $_FILES['files'] ?? null;
}


if (!$boutique_id || !$cust_id) {
    echo json_encode(['success' => false, 'error' => 'Identifiants manquants']);
    exit;
}

// Autoriser message vide si fichiers présents
$hasFiles = $files && isset($files['name']) && (is_array($files['name']) ? count(array_filter($files['name'])) > 0 : !empty($files['name']));
if ($message === '' && !$hasFiles) {
    echo json_encode(['success' => false, 'error' => 'Aucun message ni fichier fourni']);
    exit;
}

try {
    $pdo->beginTransaction();

    // 1️⃣ Gestion de la conversation
    $sqlConv = "
        INSERT INTO tbl_conversations (cust_id, boutique_id, last_message, last_update, status)
        VALUES (:cust_id, :boutique_id, :last_message, NOW(), 'active')
        ON DUPLICATE KEY UPDATE
            last_message = VALUES(last_message),
            last_update  = NOW(),
            conv_id = LAST_INSERT_ID(conv_id)
    ";
    $stmt = $pdo->prepare($sqlConv);
    $stmt->execute([
        'cust_id' => $cust_id,
        'boutique_id' => $boutique_id,
        'last_message' => $message ?: '[Fichier média]'
    ]);

    $conv_id = (int)$pdo->lastInsertId();
    if ($conv_id === 0) {
        $stmt = $pdo->prepare("SELECT conv_id FROM tbl_conversations WHERE cust_id=:cust AND boutique_id=:bout LIMIT 1");
        $stmt->execute(['cust' => $cust_id, 'bout' => $boutique_id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) throw new Exception("Impossible de récupérer conv_id");
        $conv_id = (int)$row['conv_id'];
    }

    // 2️⃣ Gestion des fichiers (images / vidéos)
    $mediaFiles = [];
    $allowedExts = ['jpg','jpeg','png','gif','mp4','webm','mov','avi','mkv'];
    $maxSize = 30 * 1024 * 1024; // 30 Mo
    if ($hasFiles) {
        $uploadDir = 'uploads/chat/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

        $handleFile = function($name, $tmp, $size) use ($allowedExts, $maxSize, $uploadDir, &$mediaFiles) {
            $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
            if (!in_array($ext, $allowedExts)) {
                throw new Exception("Extension non autorisée: $ext");
            }
            if ($size > $maxSize) {
                throw new Exception("Fichier trop volumineux: $name");
            }
            $file = time().'_'.uniqid().'.'.$ext;
            $path = $uploadDir.$file;
            if (move_uploaded_file($tmp, $path)) {
                $mediaFiles[] = $path;
            } else {
                throw new Exception("Erreur upload: $name");
            }
        };

        if (is_array($files['name'])) {
            foreach ($files['name'] as $k => $name) {
                if (empty($name)) continue;
                $tmp  = $files['tmp_name'][$k];
                $size = $files['size'][$k];
                $handleFile($name, $tmp, $size);
            }
        } else {
            $name = $files['name'];
            $tmp  = $files['tmp_name'];
            $size = $files['size'];
            $handleFile($name, $tmp, $size);
        }
    }

    // 3️⃣ Enregistrer le message
    $sqlMsg = "
        INSERT INTO tbl_messages (conv_id, sender_id, receiver_id, message, vus, lu, created_at, media)
        VALUES (:conv, :sender, :receiver, :msg, 0, 0, NOW(), :media)
    ";
    $stmt = $pdo->prepare($sqlMsg);
    $stmt->execute([
        'conv' => $conv_id,
        'sender' => $boutique_id,
        'receiver' => $cust_id,
        'msg' => $message ?: (count($mediaFiles) ? '[Média]' : ''),
        'media' => count($mediaFiles) ? json_encode($mediaFiles) : null
    ]);

    $pdo->commit();
    echo json_encode(['success' => true, 'conv_id' => $conv_id, 'media' => $mediaFiles]);

} catch (PDOException $e) {
    $pdo->rollBack();
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>
