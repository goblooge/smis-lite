<?php

require_once "menuman/resource/php/frontpage2/fp2-cart-helper.php";

if(!issetSession('cart')){
    $array = array();
    $array['cart'] = array();
    $array['cart']['detail'] = array();
    setSession('cart', $array);
}

$idCart = isset($_POST['id_cart']) ? trim((string) $_POST['id_cart']) : md5(date("Y-m-d H:i:s") . rand(1, 999999));
$idItem = isset($_POST['id_item']) ? intval($_POST['id_item']) : 0;
$name = isset($_POST['name']) ? trim((string) $_POST['name']) : "";
$basePrice = isset($_POST['price']) ? doubleval($_POST['price']) : 0;
$qty = isset($_POST['qty']) ? max(1, intval($_POST['qty'])) : 1;
$picture = isset($_POST['picture']) ? trim((string) $_POST['picture']) : "";
$idVariant = isset($_POST['id_variant']) ? intval($_POST['id_variant']) : 0;
$nameVariant = isset($_POST['name_variant']) ? trim((string) $_POST['name_variant']) : "";
$noted = isset($_POST['note']) ? trim((string) $_POST['note']) : "";
$modifier = isset($_POST['modifier']) && is_array($_POST['modifier']) ? $_POST['modifier'] : array();

if($picture === ""){
    $picture = "../menuman/resource/image/default.jpg";
}

$price = $basePrice;
$newmod = array();
foreach($modifier as $m){
    if(!isset($m['modqty']) || intval($m['modqty']) === 0){
        $m['modqty'] = 1;
    }
    $modPrice = isset($m['price']) ? doubleval($m['price']) : 0;
    $price += $modPrice * intval($m['modqty']);
    $newmod[] = $m;
}

$total = $qty * $price;
$detail = getSessionContent('cart', 'detail');
if(!is_array($detail)){
    $detail = array();
}

$detail[$idCart] = array(
    "id" => $idItem,
    "id_cart" => $idCart,
    "variant_id" => $idVariant,
    "name_variant" => $nameVariant,
    "name" => $name,
    "base_price" => $basePrice,
    "price" => $price,
    "total" => $total,
    "qty" => $qty,
    "photo" => $picture,
    "modifier" => $newmod,
    "note" => $noted,
);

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
