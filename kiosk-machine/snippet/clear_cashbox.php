<?php 
global $db;
global $user;

$query = "UPDATE kiosk_machine SET last_clear = '".date("Y-m-d H:i:s")."', cash_box=0 WHERE id = '".$_POST['id_machine']."' ";
$db->query($query);

$response = new ResponsePackage();
$response->setAlert(true,"Success","Cash Box Cleared...");
$response->echoJSON();