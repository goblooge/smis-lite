<?php 
if(!issetSession('cart')){
    $array['cart'] = array();
    $array['cart']['detail']=array();
    setSession('cart',$array);
}

$total  = 0;
$detail = getSessionContent('cart','detail');
foreach($detail as $x){
    $total += $x['total'];
}
setSessionContent('cart','total',$total);

$response = ResponsePackage::getInstance();
$response ->setContent(ArrayAdapter::format("money",$total));
$response ->setStatus(ResponsePackage::$STATUS_OK);
echo $response ->getJSON();



