<?php 
global $db;
require_once "smis-base/class/MasterTemplate.php";
require_once "menuman/function/get_current_restaurant.php";
require_once "menuman/class/adapter/DeskAdapter.php";

$current = get_current_restaurant();
if($current==null || $current==""){
    echo "Please Make Merchant First and Set it as Single Mode";
    return;
}

$master = new MasterTemplate($db,"mm_desk","menuman","desk");
$uitable = $master->getUITable();
$uitable->setHeader(array('No.',"Desk Number","Desk Code","QR Code"));
$uitable->addModal("id","hidden","","");
$uitable->addModal("desk_number","text","Desk Number","","n");
$uitable->addModal("subdomain","hidden","",$current,"n",null,true);

$adapter = new DeskAdapter(true,"No.");
$adapter->add("Desk Number","desk_number");
$master->setAdapter($adapter);

$master->setModalTitle("Desk");
$master->getDBTable()->setOrder(" desk_number ASC ",true);
$master->getDBTable()->addCustomKriteria("subdomain","='".$current."' ");
$master->addModuleResource("js","menuman","desk.js");

if($master->getDBResponder()->isSave()){
    $master->getDBResponder()->addColumnFixValue("subdomain",$current);
}

$master->initialize();
