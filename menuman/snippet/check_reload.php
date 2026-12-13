<?php 
global $db;
$subdomain = $_POST['subdomain'];
$device_serial = $_POST['device'];
//TODO LOG which device that actually running this check.

if($device_serial!=""){
    $query = "UPDATE mm_device set last_ol = '".date("Y-m-d H:i:s")."'WHERE `serial`='$device_serial' ";
    $db->query($query);
}


$dbtal = new DBTable($db,"mm_owner");
$woner = $dbtal->select(array("subdomain"=>$subdomain));
$version = "";
$updaters = "";

if($woner!=null){
    $version = $woner->vers;
    $updaters = $woner->updaters;
}else{
    $version = 0;
    $updaters = 0;
}


$array = array(
    "version"=>$version,
    "updaters"=>$updaters
);

$r = new ResponsePackage();
$r->setContent($array);
$r->echoJSON();

