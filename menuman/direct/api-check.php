<?php 
 if($_SERVER['REQUEST_METHOD'] == 'POST'){  
    $string = file_get_contents('php://input');
    $json = json_decode($string,true); 
    $random_id = $json['random_id'];
 }else{
     $random_id = $_GET['random_id'];
 }
$dbtaebl = new DBTable($db,"mm_stripe_payment");
$success = $dbtaebl->is_exist(array("random_id"=>trim($random_id)));

if($success){
    $dbtaebl = new DBTable($db,"mm_order");
    $order = $dbtaebl->select(array("card"=>trim($random_id)));
    echo json_encode(array("status"=>1,"number"=>$order->number));
}else{
    echo json_encode(array("status"=>0,"number"=>0));
}