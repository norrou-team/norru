<?php
require_once('header.php');
// Return only <tr> rows for AJAX refresh. Expects ?boutique=...
$get_boutique = $_GET['boutique'] ?? '';
if(!$get_boutique) { http_response_code(400); echo 'Missing boutique'; exit; }

$pdo_local = $pdo;
$statements = $pdo_local->prepare("SELECT * FROM tbl_boutiques WHERE nom_boutique = ?");
$statements->execute([$get_boutique]);
$boutique = $statements->fetch();
if(!$boutique){ echo '<tr><td colspan="5">Boutique introuvable</td></tr>'; exit; }

$statements = $pdo_local->prepare("SELECT * FROM follow WHERE id_following=?");
$statements->execute([$boutique['id']]);
$follow = $statements->fetchAll(PDO::FETCH_ASSOC);
$i = 0;
foreach($follow as $row){
    $user = $pdo_local->prepare("SELECT * FROM tbl_customer WHERE cust_id = ?");
    $user->execute([$row['id_follower']]);
    $user_ = $user->fetch();
    $i++;
    $photo = htmlspecialchars($user_['photo_profil'] ?? '');
    $name = htmlspecialchars($user_['cust_name'] ?? '');
    $email = htmlspecialchars($user_['cust_email'] ?? '');
    $idf = (int)$row['id_follower'];
    echo "<tr data-client-id=\"{$idf}\">\n";
    echo "  <td>{$i}</td>\n";
    echo "  <td><a href=\"../../assets/uploads/profil/{$photo}\"><img style=\"width:50px;\" src=\"../../assets/uploads/profil/{$photo}\"></a></td>\n";
    echo "  <td>{$name}</td>\n";
    echo "  <td>{$email}</td>\n";
    echo "  <td class=\"text-center\">";
    echo "    <a href=\"follow.php?followedid={$idf}\" class=\"btn btn-sm btn-outline-danger me-2 btn-delete\" data-client-id=\"{$idf}\">Supprimer ce follower</a>";
    echo "    <button class=\"btn btn-sm btn-primary btn-message\" data-client-id=\"{$idf}\" data-client-name=\"{$name}\">Message</button>";
    echo "  </td>\n";
    echo "</tr>\n";
}

exit;
