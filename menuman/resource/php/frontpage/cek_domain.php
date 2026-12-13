<?php 
$name = $_POST['subdomain'];
$dbtable = new DBTable($db,"mm_owner");
$row = $dbtable->select(array("subdomain"=>$name));
$r = ResponsePackage::getInstance();
if($row!=null){
    $r->setAlert(true,"Workspace Already taken","unfortunately workspace name <strong>".$name."</strong> Already taken by others, please use another workspace name ",Alert::$DANGER);
    $r->setContent(0);
}else{
    $r->setContent(1);
}

$r->echoJSON();
