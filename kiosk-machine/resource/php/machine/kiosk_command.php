<?php 

global $db;
global $user;
require_once "smis-base/class/MasterTemplate.php";
$master = new MasterTemplate($db,"kiosk_command","kiosk-machine","kiosk_command");
$uitable  = $master ->getUITable();
$uitable  ->setHeader(array ('No.','Time',"Command","Params","User","Taken"));
$uitable  ->setTitle("");
$master ->setModalTitle("Machine Cash Box");
$master ->setTimeEnable(true);
$master ->getUITable()->setFooterVisible(true);
$master ->getAdapter()->setUseNumber(true,"No.","back.");
$master ->getAdapter()->add("Time","c_time","date d M Y H:i:s");
$master ->getAdapter()->add("Command","command");
$master ->getAdapter()->add("Params","params");
$master ->getAdapter()->add("User","user");
$master ->getAdapter()->add("Taken","is_taken","trivial_1_Taken_Not Yet");
$master ->getDBTable()->addCustomKriteria("machine"," ='".$_POST['machine']."' ");

$master ->getDBTable()->setOrder(" is_taken DESC, c_time DESC ",true);
$master ->addRegulerData("machine","machine_name_active","free-id-value");
$master ->getUITable()->setForceToNonPhone(true);
$master ->getUITable()->setDefaultLimitNumber(10);
$master ->getUITable()->setDelButtonEnable(false);
$master ->getUITable()->setAddButtonEnable(false);
$master ->getUITable()->setPrintButtonEnable(false);
$master ->getUITable()->setAction(false);
$master ->setAutoReload(true);
$master ->initialize();