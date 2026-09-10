
<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/style/admin/inc/config.php';

// Vérifie que l'utilisateur est connecté (adapter selon votre logique)
if (!isset($_SESSION['customer']['cust_id']) && !isset($_SESSION['admin'])) {
	echo json_encode(['success' => false, 'error' => 'Non autorisé']);
	exit;
}

$msg_id = isset($_POST['msg_id']) ? (int)$_POST['msg_id'] : 0;
if (!$msg_id) {
	echo json_encode(['success' => false, 'error' => 'ID manquant']);
	exit;
}


// soft=1 : soft delete (remplacer le message par 'Ce message a été supprimé')
// hard=1 : suppression définitive
$isSoft = isset($_POST['soft']) && $_POST['soft'] == '1';
$isHard = isset($_POST['hard']) && $_POST['hard'] == '1';

// helper: robust path check (relative or absolute)
function resolve_path($path) {
	if (!$path) return '';
	// Si c'est une URL, extraire le path et mapper vers DOCUMENT_ROOT
	if (strpos($path, 'http://') === 0 || strpos($path, 'https://') === 0) {
		$parts = parse_url($path);
		if (!empty($parts['path'])) {
			$doc = $_SERVER['DOCUMENT_ROOT'] ?? dirname(__DIR__, 2);
			$candidate = rtrim($doc, '/\\') . $parts['path'];
			if (file_exists($candidate)) return $candidate;
		}
	}
	if (file_exists($path)) return $path;
	// essayer relatif au dossier actuel
	$try = __DIR__ . DIRECTORY_SEPARATOR . ltrim($path, '/\\');
	if (file_exists($try)) return $try;
	// essayer relatif au parent (projet racine)
	$try2 = dirname(__DIR__) . DIRECTORY_SEPARATOR . ltrim($path, '/\\');
	if (file_exists($try2)) return $try2;
	return $path; // best-effort (peut être une URL)
}

try {
	// Récupérer le message pour gérer médias
	$stmt = $pdo->prepare('SELECT media, message, sender_id FROM tbl_messages WHERE msg_id = ?');
	$stmt->execute([$msg_id]);
	$row = $stmt->fetch(PDO::FETCH_ASSOC);
	if (!$row) throw new Exception('Message introuvable');

	// Vérifier permissions : seul l'expéditeur ou un admin peut supprimer pour tous/définitivement
	$sessionUser = $_SESSION['customer']['cust_id'] ?? ($_SESSION['admin'] ?? 0);
	$isAdmin = isset($_SESSION['admin']);
	if (!$isAdmin && $sessionUser != $row['sender_id'] && ($isSoft || $isHard)) {
		echo json_encode(['success' => false, 'error' => 'Permission refusée']);
		exit;
	}

	// Décoder liste médias
	$medias = [];
	if (!empty($row['media'])) {
		$decoded = json_decode($row['media'], true);
		if (is_array($decoded)) $medias = $decoded;
		else $medias = array_filter(array_map('trim', explode(',', $row['media'])));
	}

	$archiveDir = __DIR__ . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'archive';
	if (!is_dir($archiveDir)) @mkdir($archiveDir, 0755, true);

	if ($isSoft) {
		// Soft delete: move media files to archive then clear media column and replace message
		$moved = [];
		$moveErrors = [];
		foreach ($medias as $file) {
			$src = resolve_path($file);
			if (is_file($src)) {
				$destName = $msg_id . '_' . time() . '_' . basename($file);
				$dest = $archiveDir . DIRECTORY_SEPARATOR . $destName;
				if (@rename($src, $dest)) {
					$moved[] = $dest;
				} else {
					$moveErrors[] = "Impossible de déplacer $src -> $dest";
				}
			} else {
				// essayer: si src n'est pas un fichier, ajouter une erreur pour debug
				$moveErrors[] = "Fichier introuvable: $src";
			}
		}
		$stmt = $pdo->prepare('UPDATE tbl_messages SET message = ?, media = NULL WHERE msg_id = ?');
		$ok = $stmt->execute(['Ce message a été supprimé', $msg_id]);
		echo json_encode(['success' => (bool)$ok, 'soft' => true, 'moved' => $moved, 'errors' => $moveErrors]);
		exit;
	}

	// Si on arrive ici et isHard demandé ou message déjà soft-delete -> suppression définitive
	// Supprimer aussi dans l'archive (basename match)
	$deleted = [];
	$deleteErrors = [];
	foreach ($medias as $file) {
		$base = basename($file);
		// try original locations
		$orig = resolve_path($file);
		if (is_file($orig)) {
			if (@unlink($orig)) $deleted[] = $orig;
			else $deleteErrors[] = "Impossible de supprimer $orig";
		}
		// try archive with patterns (contains msg_id and basename)
		$pattern = $archiveDir . DIRECTORY_SEPARATOR . $msg_id . '_*' . $base;
		foreach (glob($pattern) as $af) {
			if (is_file($af)) {
				if (@unlink($af)) $deleted[] = $af;
				else $deleteErrors[] = "Impossible de supprimer $af";
			}
		}
	}

	// Suppression définitive
	$stmt = $pdo->prepare('DELETE FROM tbl_messages WHERE msg_id = ?');
	$ok = $stmt->execute([$msg_id]);
	echo json_encode(['success' => (bool)$ok, 'hard' => true, 'deleted_files' => $deleted, 'errors' => $deleteErrors]);

} catch (Exception $e) {
	echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
