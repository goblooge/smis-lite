<?php 
global $db;
file_put_contents("smis-temp/nb_receipt_".$_POST['id_receipt'].".jpg", base64_decode(explode(",", $_POST['image'])[1]));

$response = ResponsePackage::getInstance();
$response ->setStatus(ResponsePackage::$STATUS_OK);
$response ->setReload(true,3000);
echo $response->getJSON();