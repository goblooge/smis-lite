<?php 
global $db;
$idx['email']      = $_POST['email'];
$idx['password']   = md5($_POST['password']);

$dbtable = new DBTable($db,"mm_customer");
$customer = $dbtable ->select($idx);


$response = ResponsePackage::getInstance();
$response ->setStatus(ResponsePackage::$STATUS_OK);
if($customer==null){
    $response ->setContent(0);
    $response ->setWarning(true,"Credential Wrong","Please Check Username and Password");
}else{
    $_SESSION['name'] = $customer->name;
    $_SESSION['email'] = $customer->email;
    $_SESSION['phone'] = $customer->phone;
    $_SESSION['address'] = $customer->address;
    $_SESSION['card'] = $customer->card;
    $response ->setContent(1);
}

echo $response->getJSON();