<?php
/** this is for gcointnote */

global $db;
$dbtable = new DBTable($db,"smis_adm_print");
$x = $dbtable ->select(array("is_taken"=>0,"filtering"=>$_GET['filtering']));
$data = array();
if($x==null){
    $data['print']="";
    $data['code']="0";
}else{
    $update = array("is_taken"=>1,"ptime"=>date("Y-m-d H:i:s"));
    $dbtable->update($update,array("id"=>$x->id));
    $data['print']=$x->print;
    $data['code']="1";
}
header('Content-Type: text/plain; charset=utf-8');
echo json_encode($data);