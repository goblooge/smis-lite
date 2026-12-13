<?php

require_once "menuman/resource/php/frontpage2/fp2-cart-helper.php";

$id = isset($_POST['id']) ? trim((string) $_POST['id']) : "";
$detail = getSessionContent('cart', 'detail');
if(!is_array($detail)){
    $detail = array();
}

if($id !== "" && isset($detail[$id])){
    unset($detail[$id]);
}

$cartTotal = 0;
$cartQty = 0;
foreach($detail as $row){
    $cartTotal += isset($row['total']) ? doubleval($row['total']) : 0;
    $cartQty += isset($row['qty']) ? intval($row['qty']) : 0;
}

setSessionContent('cart', 'detail', $detail);
setSessionContent('cart', 'total', $cartTotal);

$response = ResponsePackage::getInstance();
$response->setStatus(ResponsePackage::$STATUS_OK);
$response->setContent(fp2_get_cart_state_data());
echo $response->getJSON();
