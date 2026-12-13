<?php
global $user;
global $db;

require_once 'smis-base/class/MasterTemplate.php';
require_once 'smis-base/class/MasterSlaveTemplate.php';
require_once 'kiosk-machine/class/table/MoneyLogTable.php';

if($_POST['commnad'] && $_POST['command']=="truncate"){
    $machine = $_POST['machine'];
    $query = "DELETE FROM kiosk_money_log WHERE machine = '".$machine."' ";
    $db->query($query);

    $res = ResponsePackage::getInstance();
    $res->setAlert(true,$machine,"Data Removed !!!");
    $res->echoJSON();
    return;
}


$pemreg = new MasterSlaveTemplate($db, "kiosk_money_log", "kiosk-machine", "money_log");
$pemreg->getDBResponder()->setTruncate(true);

$tbl = new MoneyLogTable(array ('No.','Machine','Input Time',"Send Time","Money","Hash","Status","Guid"));
$tbl ->setName("money_log");
$tbl ->setAddButtonEnable(false);
$tbl->setTruncateEnable(true);
$pemreg->setUITable($tbl);


if($pemreg->getDBResponder()->isView()){
    if(isset($_POST['machine']) && $_POST['machine']!=""){
        $pemreg	->getDBtable()->addCustomKriteria("machine", "='".$_POST['machine']."'");
    }
    if(isset($_POST['dtime_from']) && $_POST['dtime_from']!=""){
        $pemreg	->getDBtable()->addCustomKriteria("dtime >=", "'".$_POST['dtime_from']."'");
    }
    if(isset($_POST['dtime_to']) && $_POST['dtime_to']!=""){
        $pemreg	->getDBtable()->addCustomKriteria("dtime <=", "'".$_POST['dtime_to']."'");
    }
    if(isset($_POST['status']) && $_POST['status']!=""){
        $pemreg	->getDBtable()->addCustomKriteria("status", "='".$_POST['status']."'");
    }
}
$pemreg->getUItable()->setEditButtonEnable(false);
$pemreg->getUItable()->setPrintButtonEnable(false);
$pemreg->getUItable()->setReloadButtonEnable(false);
$pemreg->getUItable()->setDelButtonEnable(false);
//$pemreg->getUItable()->setPrintPreviewElementButtonEnable(true);

$status = new OptionBuilder();
$status ->add("Accept","1","0");
$status ->add("Reject","0","0");
$status ->add("","","1");

$machine = array();
if($pemreg ->getDBResponder()->isPreload()){
    require_once "smis-base/class/HelperData.php";
    $kriteria = array();
    if($user->getPatron()=="Kiosk Owner"){
        $kriteria[] = " owner = '".$user->getUsername()."'  ";
    }
    $machine = HelperData::getSelector($db,"kiosk_machine","name","name",NULL,NULL,NULL,$kriteria);
}



$pemreg  ->addNoClear("machine")
		 ->addNoClear("dtime_from")
		 ->addNoClear("dtime_to")
		 ->setDateEnable(true)
		 ->getUItable()
		 ->addModal("machine", "select", "Machine", $machine )
		 ->addModal("dtime_from", "datetime", "Time From", "")
         ->addModal("dtime_to", "datetime", "Time To", "")
         ->addModal("status", "select", "Status", $status->getContent());
$form = $pemreg->getForm();

$button = new ButtonGroup();
$view  = $button->add("","","View","money_log.view()","btn-primary","","fa fa-search");
$form->addElement("",$view);


$adapter = new SimpleAdapter(true,"No.");
$adapter->add("Machine", "machine");
$adapter->add("Input Time", "dtime","date d M Y H:i:s");
$adapter->add("Send Time", "gen_datetime","date d M Y H:i:s");
$adapter->add("Money", "money","money");
$adapter->add("Currency", "currency");
$adapter->add("Hash", "gen_hash");
$adapter->add("Guid", "guid");
$adapter->add("Status", "status","trivial_1_Accept_Reject");


$pemreg->setAdapter($adapter);
$pemreg->setDateTimeEnable(true);
$pemreg->addRegulerData("machine", "machine","id-value");
$pemreg->addRegulerData("dtime_from", "dtime_from","id-value");
$pemreg->addRegulerData("dtime_to", "dtime_to","id-value");
$pemreg->addRegulerData("status", "status","id-value");

$pemreg ->addModuleResource("js","kiosk-machine","money_log.js");
$pemreg->initialize();