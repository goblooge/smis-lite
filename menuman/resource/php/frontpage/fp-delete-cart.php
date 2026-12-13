<?php 

if(!issetSession('cart')){
    $array['cart'] = array();
    $array['cart']['detail']=array();
    setSession('cart',$array);
}

$id_cart = $_POST['id'];
$cart = getSession('cart');
unset($cart['detail'][$id_cart]);
$total  = 0;
$detail = $cart['detail'];
foreach($detail as $x){
    $total += $x['total'];
}
$cart['total'] = $total;
setSession('cart',$cart);

$response = ResponsePackage::getInstance();
$response ->setContent(ArrayAdapter::format("money",$total));
$response ->setStatus(ResponsePackage::$STATUS_OK);
echo $response ->getJSON();

