<?php
global $db;
global $user;

if(isset($_POST['command']) && $_POST['command']=="clean"){
    $db->query("truncate kiosk_event_log");
    $db->query("truncate kiosk_machine_log");
    $db->query("truncate kiosk_machine_message");
    $db->query("truncate kiosk_money_log");
    //$db->query("truncate kiosk_money");
    //$db->query("truncate kiosk_mlog");
    $db->query("truncate kiosk_trigger_log");
    return;
}
$device =  new OptionBuilder();
$device->add("","",1);
$device->add("Note","Note");
$device->add("Coin","Coin");

require_once "smis-base/class/MasterSlaveTemplate.php";
$master = new MasterSlaveTemplate($db,"kiosk_event_log","kiosk-machine","kiosk_log");
$master->getUITable()->addModal("start","datetime","Start","");
$master->getUITable()->addModal("end","datetime","End","");
$master->getUITable()->addModal("device", "select", "Device", $device->getContent());
$master->getUITable()->addModal("search", "text", "search", "");
$master->addFlag("start","Please Fill Start","Start Cannot be Empty");
$master->addFlag("end","Please Fill End","Start Cannot be Empty");
$form = $master->getForm(false,"Kiosk Machine Event");
$form->addElement("",ButtonGroup::generateButton("","","View","kiosk_log.view()","btn-primary","","fa fa-search"));
$form->addElement("",ButtonGroup::generateButton("","","Clean","kiosk_log.clean()","btn-special","","fa fa-broom"));

$uitable  = $master ->getUITable();
$uitable  ->setHeader(array ('No.','Time',"Status","Message"));
$uitable  ->setTitle("");
$uitable  ->setAction(false);

$master ->setModalTitle("Machine Event Log");
$master ->setTimeEnable(true);
$master ->getAdapter()->setUseNumber(true,"No.","back.");
$master ->getAdapter()->add("Time","ctime","date d M Y H:i:s");
$master ->getAdapter()->add("Title","title");
$master ->getAdapter()->add("Status","status");
$master ->getAdapter()->add("Message","message");
if(isset($_POST['machine'])){
    $master ->getDBTable()->addCustomKriteria("machine"," ='".$_POST['machine']."' ");
}

$master ->getDBTable()->setOrder(" ctime DESC ",true);
$master ->addRegulerData("machine","machine_name_active","free-id-value");
$master ->getUITable()->setForceToNonPhone(true);
$master ->getUITable()->setSearchVisible(false);
$master ->getUITable()->setLimitationVisible(false);
$master ->getUITable()->setDefaultLimitNumber(10);

if($master->getDBResponder()->isView()){
    if($_POST['start']!=""){
        $master->getDBTable()->addCustomKriteria("ctime>=","'".$_POST['start']."'");
    }
    if($_POST['end']!=""){
        $master->getDBTable()->addCustomKriteria("ctime<=","'".$_POST['end']."'");
    }
    if($_POST['device']!=""){
        $master->getDBTable()->addCustomKriteria("message"," LIKE '%".$_POST['device']."%'");
    }
    if(isset($_POST['search']) && $_POST['search']!=""){
        $master	->getDBtable()->addCustomKriteria("message", " LIKE '%".$_POST['search']."%'");
    }
    $_POST['max']=50;
}

$master ->addRegulerData("start","start","id-value");
$master ->addRegulerData("end","end","id-value");
$master->addRegulerData("device", "device","id-value");
$master->addRegulerData("search", "search", "id-value");
$master ->setDateTimeEnable(true);
$master ->setAutoReload(false);
$master ->addModuleResource("js","kiosk-machine","kiosk_log.js");
$master ->initialize();
