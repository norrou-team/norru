<?php
session_start();
include("style/admin/inc/config.php");

$id_boutique = intval($_GET['id_boutique']);
$cust_id = intval($_GET['cust_id'] ?? 0);

$cmd = "python3 recommandation_boutique_5.py $id_boutique $cust_id";
$output = shell_exec($cmd);
echo $output;
