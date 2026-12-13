<?php 
global $db;
ob_start();

$query = "UPDATE mm_owner set updaters = updaters+1 WHERE single_mode=1 AND prop!='del' ";
$db->query($query);
setSettings($db,"kr-last-update",date("Y-m-d H:i:s"));
// require_once "menuman/direct/api-fetch.php";
// require_once "menuman/snippet/do_front_update.php";
ob_get_clean();