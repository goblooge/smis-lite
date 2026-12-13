<?php 

global $db;
global $user;
require_once "smis-base/class/MasterTemplate.php";
$master = new MasterTemplate($db,"kiosk_money_box","kiosk-machine","kiosk_box");
$uitable  = $master ->getUITable();
$uitable  ->setHeader(array ('No.','Type',"Money","Stored","Inhibited","Route","Currency","Min","Max"));
$uitable  ->setTitle("");
$master ->setModalTitle("Machine Cash Box");
$master ->setTimeEnable(true);
$master ->getDBTable()->setShowAll(true);
$master ->getUITable()->setFooterVisible(false);
$master ->getAdapter()->setUseNumber(true,"No.","back.");
$master ->getAdapter()->add("Type","type","trivial_coin_<span class='badge badge-info'>Coin</span>_<span class='badge badge-important'>Notes</span>");
$master ->getAdapter()->add("Money","money");
$master ->getAdapter()->add("Stored","stored_box");
$master ->getAdapter()->add("Inhibited","inhibited","trivial_1_Yes_No");
$master ->getAdapter()->add("Route","route","trivial_payout_<span class='badge badge-success'>Payout</span>_<span class='badge badge-warning'>Cashbox</span>");
$master ->getAdapter()->add("Currency","currency");
$master ->getAdapter()->add("Min","min_item");
$master ->getAdapter()->add("Max","max_item");
$master ->getDBTable()->addCustomKriteria("machine"," ='".$_POST['machine']."' ");
$master ->getDBTable()->setOrder(" type DESC, money DESC ",true);
$master ->addRegulerData("machine","machine_name_active","free-id-value");
$master ->getUITable()->setForceToNonPhone(true);
$master ->getUITable()->setSearchVisible(false);
$master ->getUITable()->setLimitationVisible(false);
$master ->getUITable()->setDefaultLimitNumber(10);
$master ->getUITable()->setDelButtonEnable(false);
$master ->getUITable()->setAddButtonEnable(false);
$master ->getUITable()->setPrintButtonEnable(false);

$master ->getUITable()->addModal("id","hidden");
$master ->getUITable()->addModal("min_item","text","Min. Stored","");
$master ->getUITable()->addModal("max_item","text","Max. Stored","");
$master ->addResource("js","kiosk-machine/resource/js/kiosk_box.js");
$master ->setAutoReload(false);
$master ->initialize();