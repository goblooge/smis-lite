<?php

global $user;
global $db;

require_once 'smis-base/class/MasterTemplate.php';
require_once 'smis-base/class/MasterSlaveTemplate.php';
require_once 'kiosk-machine/class/table/MoneyAcceptTable.php';
require_once 'smis-base/class/ExcelResponder.php';

if($_POST['commnad'] && $_POST['command']=="truncate"){
    $machine = $_POST['machine'];
    $query = "DELETE FROM kiosk_mlog WHERE machine = '".$machine."' ";
    $db->query($query);

    $res = ResponsePackage::getInstance();
    $res->setAlert(true,$machine,"Data Removed !!!");
    $res->echoJSON();
    return;
}

$pemreg = new MasterSlaveTemplate($db, "kiosk_mlog", "kiosk-machine", "money_customer");
$ex = new ExcelResponder($pemreg->getDBTable(),$pemreg->getUITable(),$pemreg->getAdapter());
$ex->setTruncate(true);
$pemreg->setDBResponder($ex);

$pemreg->setPrototipe(true,"","","kiosk-machine");
$header = array ('No.','Machine','Time',"Money");
if($user->isAdministrator()){
    $header = array ('No.','Machine','Time',"Money","Status");
}else{
    $pemreg->getDBTable()->addCustomKriteria("pick","=1");
}
$tbl = new MoneyAcceptTable($header);
$tbl ->setName("money_customer");
$tbl ->setTruncateEnable(true);


$pemreg->setUITable($tbl);

$adapter = new SummaryAdapter(true,"No.");
$adapter->add("Machine", "machine");
$adapter->add("Time", "ctime","date d M Y H:i:s");
//$adapter->add("Send Time", "gen_datetime","date d M Y H:i:s");
$adapter->add("Money", "money","money");
$adapter->add("Status", "pick","trivial_1_<i class='fa fa-check'></i>_");

//$adapter->add("Hash", "gen_hash");
//$adapter->add("Status", "tax_bind","trivial_0_Open_Locked");
//$adapter->add("Pay For", "menu");
$adapter->addSummary("Money", "money","money");
$adapter->addFixValue("Currency","Total");

$ex->setFileName("Money Statistic.xls");
$ex->addColumn("A","No.");
$ex->addColumn("B","Machine");
$ex->addColumn("C","Time");
//$ex->addColumn("D","Send Time");
//$ex->addColumn("D","Currency");
$ex->addColumn("D","Money");
//$ex->addColumn("G","Hash");
//$ex->addColumn("H","Status");
//$ex->addColumn("I","Pay For");

if($user->isAdministrator()){
    $ex->addColumn("E","Status");
}

if($pemreg->getDBResponder()->isView() || $pemreg->getDBResponder()->isExcel()){
    if(isset($_POST['machine']) && $_POST['machine']!=""){
        if($user->getPatron()=="Kiosk Owner"){
            $mtb = new DBTable($db,"kiosk_machine");
            $mc = $mtb->select(array("name"=>$_POST['machine']));
            $revenue = $mc->revenue;
            if($revenue=="half"){
                $pemreg	->getDBtable()->addCustomKriteria(" MOD(id,2) ", " =1 ");
            }
        }
        $pemreg	->getDBtable()->addCustomKriteria("machine", "='".$_POST['machine']."'");
    }
    if(isset($_POST['ctime_from']) && $_POST['ctime_from']!=""){
        $pemreg	->getDBtable()->addCustomKriteria("ctime >=", "'".$_POST['ctime_from']."'");
    }
    if(isset($_POST['ctime_to']) && $_POST['ctime_to']!=""){
        $pemreg	->getDBtable()->addCustomKriteria("ctime <=", "'".$_POST['ctime_to']."'");
    }

    if($_POST['spend']=="day"){
        $qv = " SELECT machine, date(ctime) as ctime, SUM(money) as money FROM kiosk_mlog ";
        $qc = " SELECT count(*) FROM kiosk_mlog ";
        $pemreg	->getDBtable()->setPreferredQuery(true,$qv,$qc);
        $pemreg	->getDBtable()->setUseWhereforView(true);
        $pemreg	->getDBtable()->setGroupBy(true," date(ctime) ");
        $pemreg	->getDBtable()->setOrder(" date(ctime) ASC ",true);
        $adapter->add("Time", "ctime","date d M Y");
    }else if($_POST['spend']=="week"){
        $qv = " SELECT machine, concat('week ',week(ctime),' of ',year(ctime)) as ctime, SUM(money) as money FROM kiosk_mlog ";
        $qc = " SELECT count(*) FROM kiosk_mlog ";
        $pemreg	->getDBtable()->setPreferredQuery(true,$qv,$qc);
        $pemreg	->getDBtable()->setUseWhereforView(true);
        $pemreg	->getDBtable()->setGroupBy(true," concat('week ',week(ctime),' of ',year(ctime)) ");
        $pemreg	->getDBtable()->setOrder(" ctime ASC ",true);
        $adapter->add("Time", "ctime");
    }else if($_POST['spend']=="month"){
        $qv = " SELECT machine, concat('1-',month(ctime),'-',year(ctime)) as ctime, SUM(money) as money FROM kiosk_mlog ";
        $qc = " SELECT count(*) FROM kiosk_mlog ";
        $pemreg	->getDBtable()->setPreferredQuery(true,$qv,$qc);
        $pemreg	->getDBtable()->setUseWhereforView(true);
        $pemreg	->getDBtable()->setGroupBy(true," concat('1-',month(ctime),'-',year(ctime)) ");
        $pemreg	->getDBtable()->setOrder(" ctime ASC ",true);
        $adapter->add("Time", "ctime","date M-Y");
    }else if($_POST['spend']=="year"){
        $qv = " SELECT machine, year(ctime) as ctime, SUM(money) as money FROM kiosk_mlog ";
        $qc = " SELECT count(*) FROM kiosk_mlog ";
        $pemreg	->getDBtable()->setPreferredQuery(true,$qv,$qc);
        $pemreg	->getDBtable()->setUseWhereforView(true);
        $pemreg	->getDBtable()->setGroupBy(true," year(ctime) ");
        $pemreg	->getDBtable()->setOrder(" year(ctime) ASC ",true);
        $adapter->add("Time", "ctime");
    }
}

if($pemreg->getDBResponder()->isExcel()){
    $_POST['dari'] = $_POST['ctime_from'];
    $_POST['sampai'] = $_POST['ctime_to'];
    $ex->addCustomHeader("A2","A2:E2","Machine : ".$_POST['machine']);
    $ex->setFirstLine(3);
    $ex->setEndLineBoldEnable(true);
    $ex->addResetMoney("E","Money","money");

    $adapter->add("Money", "money");
    $adapter->add("Status", "pick","trivial_1_Taken_Hide");
    $adapter->addSummary("Money", "money");
    $pemreg->getDBTable()->setShowAll(true);
}

$machine = array();
$owner = array();
if($pemreg ->getDBResponder()->isPreload()){
    require_once "smis-base/class/HelperData.php";
    $kriteria = array();
    $machine = HelperData::getSelector($db,"kiosk_machine","name","name",NULL,NULL,array("owner"),$kriteria);
    $owner = HelperData::getSelector($db,"kiosk_owner","name","username",NULL,NULL,NULL);

    if($user->getPatron()=="Kiosk Owner"){
        $kriteria[] = " owner = '".$user->getUsername()."'  ";
        $pemreg ->addModuleResource("css","kiosk-machine","money_customer.css");
    }else{
        $machine[] = array("name"=>"","value"=>"","default"=>1);
    }
    
    $owner[] = array("name"=>"","value"=>"","default"=>1);
    
}

$span = new OptionBuilder();
$span->add("","","1");
$span->add("Dayly","day");
$span->add("Weekly","week");
$span->add("Monthly","month");
$span->add("Yearly","year");

$pemreg ->getUItable()
        ->setEditButtonEnable(false)
        ->setDelButtonEnable(false)
        ->setAddButtonEnable(false)
        ->setPrintButtonEnable(false)
        ->setReloadButtonEnable(false)
        ->setPrintPreviewElementButtonEnable(true);
$pemreg  ->addNoClear("machine")
		 ->addNoClear("ctime_from")
		 ->addNoClear("ctime_to")
		 ->setDateEnable(true)
		 ->getUItable()
         ->addModal("owner", "select", "Owner", $owner)
		 ->addModal("machine", "select", "Machine", $machine)
         ->addModal("spend", "select", "Report", $span->getContent())
		 ->addModal("ctime_from", "datetime", "Time From", "")
		 ->addModal("ctime_to", "datetime", "Time To", "");
$form = $pemreg->getForm();
$button = new ButtonGroup();
$view  = $button->add("","","View","money_customer.view()","btn-primary","","fa fa-search");
$excel = $button->add("","","Excel","money_customer.excel()","btn-primary","","fa fa-file-excel-o");

$form->addElement("",$view);
$form->addElement("",$excel);


$pemreg->setAdapter($adapter);
$pemreg->setDateTimeEnable(true);
$pemreg->addRegulerData("machine", "machine","id-value");
$pemreg->addRegulerData("ctime_from", "ctime_from","id-value");
$pemreg->addRegulerData("ctime_to", "ctime_to","id-value");
$pemreg->addRegulerData("spend", "spend","id-value");
//$pemreg ->addModuleResource("js","kiosk-machine","money_customer.js");
$pemreg->initialize();