<?php
// delete_policy.php
require_once('header.php');

$policy_id = isset($_GET['id']) ? (int)$_GET['id'] : null;
$boutique_id = isset($_GET['boutique_id']) ? (int)$_GET['boutique_id'] : null;

if (!$policy_id) {
    // nothing to do, redirect back if boutique known
    if ($boutique_id) {
        header('Location: save_policy.php?id=' . $boutique_id);
        exit;
    }
    die('Policy id missing.');
}

try {
    // If boutique_id not provided, fetch it first to be able to redirect back
    if (!$boutique_id) {
        $s = $pdo->prepare('SELECT boutique_id FROM tbl_boutique_policies WHERE policy_id = ? LIMIT 1');
        $s->execute([$policy_id]);
        $r = $s->fetch(PDO::FETCH_ASSOC);
        if ($r) $boutique_id = (int)$r['boutique_id'];
    }

    $stmt = $pdo->prepare('DELETE FROM tbl_boutique_policies WHERE policy_id = ?');
    $stmt->execute([$policy_id]);

    if ($boutique_id) {
        header('Location: save_policy.php?id=' . $boutique_id . '&deleted=1');
        exit;
    } else {
        header('Location: save_policy.php?deleted=1');
        exit;
    }
} catch (Throwable $e) {
    // On error, redirect back with error message as GET param (short) or show simple message
    $msg = urlencode('Erreur suppression: ' . $e->getMessage());
    if ($boutique_id) {
        header('Location: save_policy.php?id=' . $boutique_id . '&error=' . $msg);
    } else {
        header('Location: save_policy.php?error=' . $msg);
    }
    exit;
}
