<?php 
/**cek payment */
$random_id = getSession("random-id-payment");

$dbtaebl = new DBTable($db,"mm_stripe_payment");
$success = $dbtaebl->is_exist(array("random_id"=>$random_id));
$res = ResponsePackage::getInstance();

if($success){
    //do suscces thing
    $res->setWarning(true,"Payment Received","Your Payment has been confirmed");
    $res->setContent(1);
}else{
    $res->setContent(0);
    //still waiting
}
$res->echoJSON();