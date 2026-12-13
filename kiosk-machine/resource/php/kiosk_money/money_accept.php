<?php

global $user;
global $db;

require_once 'smis-base/class/MasterTemplate.php';
require_once 'smis-base/class/MasterSlaveTemplate.php';
require_once 'kiosk-machine/class/table/MoneyAcceptTable.php';
require_once 'smis-base/class/ExcelResponder.php';

if(isset($_POST['command']) && $_POST['command']=="truncate"){
    $machine = $_POST['machine'];
    $query = "DELETE FROM kiosk_money WHERE machine = '".$machine."' ";
    $db->query($query);

    $res = ResponsePackage::getInstance();
    $res->setAlert(true,$machine,"Data Removed !!!");
    $res->echoJSON();
    return;
}

$pemreg = new MasterSlaveTemplate($db, "kiosk_money", "kiosk-machine", "money_accept");
$ex = new ExcelResponder($pemreg->getDBTable(),$pemreg->getUITable(),$pemreg->getAdapter());
$ex->setTruncate(true);
$pemreg->setDBResponder($ex);

$pemreg->setPrototipe(true,"","","kiosk-machine");
$tbl = new MoneyAcceptTable(array ('No.','Machine','Input Time',"Money","Taken","Taker","Guid"));
$tbl ->setName("money_accept");
$tbl ->setTruncateEnable(true);


$pemreg->setUITable($tbl);

$adapter = new SummaryAdapter(true,"No.");
$adapter->add("Machine", "machine");
$adapter->add("Guid", "guid");
$adapter->add("Input Time", "dtime","date d M Y H:i:s");
//$adapter->add("Send Time", "gen_datetime","date d M Y H:i:s");
$adapter->add("Money", "money","money");
$adapter->add("Currency", "currency");
$adapter->add("Taken", "status","trivial_1_<i class='fa fa-check'></i>_");
$adapter->add("Taker", "tax_bind");
//$adapter->add("Hash", "gen_hash");
//$adapter->add("Status", "tax_bind","trivial_0_Open_Locked");
//$adapter->add("Pay For", "menu");
$adapter->addSummary("Money", "money","money");
$adapter->addFixValue("Currency","Total");

$ex->setFileName("Money Statistic.xls");
$ex->addColumn("A","No.");
$ex->addColumn("B","Machine");
$ex->addColumn("C","Input Time");
//$ex->addColumn("D","Send Time");
//$ex->addColumn("D","Currency");
$ex->addColumn("D","Money");
//$ex->addColumn("G","Hash");
//$ex->addColumn("H","Status");
//$ex->addColumn("I","Pay For");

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
    if(isset($_POST['dtime_from']) && $_POST['dtime_from']!=""){
        $pemreg	->getDBtable()->addCustomKriteria("dtime >=", "'".$_POST['dtime_from']."'");
    }
    if(isset($_POST['dtime_to']) && $_POST['dtime_to']!=""){
        $pemreg	->getDBtable()->addCustomKriteria("dtime <=", "'".$_POST['dtime_to']."'");
    }
    if(isset($_POST['tax_bind']) && $_POST['tax_bind']!=""){
        $pemreg	->getDBtable()->addCustomKriteria("tax_bind =", "'".$_POST['tax_bind']."'");
    }
    if(isset($_POST['denom']) && $_POST['denom']!=""){
        $pemreg	->getDBtable()->addCustomKriteria("money =", "'".$_POST['denom']."'");
    }
    

    if($_POST['spend']=="day"){
        $qv = " SELECT machine, date(dtime) as dtime, SUM(money) as money, currency FROM kiosk_money ";
        $qc = " SELECT count(*) FROM kiosk_money ";
        $pemreg	->getDBtable()->setPreferredQuery(true,$qv,$qc);
        $pemreg	->getDBtable()->setUseWhereforView(true);
        $pemreg	->getDBtable()->setGroupBy(true," date(dtime) ");
        $pemreg	->getDBtable()->setOrder(" date(dtime) ASC ",true);
        $adapter->add("Input Time", "dtime","date d M Y");
    }else if($_POST['spend']=="week"){
        $qv = " SELECT machine, concat('week ',week(dtime),' of ',year(dtime)) as dtime, SUM(money) as money, currency FROM kiosk_money ";
        $qc = " SELECT count(*) FROM kiosk_money ";
        $pemreg	->getDBtable()->setPreferredQuery(true,$qv,$qc);
        $pemreg	->getDBtable()->setUseWhereforView(true);
        $pemreg	->getDBtable()->setGroupBy(true," concat('week ',week(dtime),' of ',year(dtime)) ");
        $pemreg	->getDBtable()->setOrder(" dtime ASC ",true);
        $adapter->add("Input Time", "dtime");
    }else if($_POST['spend']=="month"){
        $qv = " SELECT machine, concat('1-',month(dtime),'-',year(dtime)) as dtime, SUM(money) as money, currency FROM kiosk_money ";
        $qc = " SELECT count(*) FROM kiosk_money ";
        $pemreg	->getDBtable()->setPreferredQuery(true,$qv,$qc);
        $pemreg	->getDBtable()->setUseWhereforView(true);
        $pemreg	->getDBtable()->setGroupBy(true," concat('1-',month(dtime),'-',year(dtime)) ");
        $pemreg	->getDBtable()->setOrder(" dtime ASC ",true);
        $adapter->add("Input Time", "dtime","date M-Y");
    }else if($_POST['spend']=="year"){
        $qv = " SELECT machine, year(dtime) as dtime, SUM(money) as money, currency FROM kiosk_money ";
        $qc = " SELECT count(*) FROM kiosk_money ";
        $pemreg	->getDBtable()->setPreferredQuery(true,$qv,$qc);
        $pemreg	->getDBtable()->setUseWhereforView(true);
        $pemreg	->getDBtable()->setGroupBy(true," year(dtime) ");
        $pemreg	->getDBtable()->setOrder(" year(dtime) ASC ",true);
        $adapter->add("Input Time", "dtime");
    }
}

if($pemreg->getDBResponder()->isExcel()){
    $_POST['dari'] = $_POST['dtime_from'];
    $_POST['sampai'] = $_POST['dtime_to'];
    $ex->addCustomHeader("A2","A2:E2","Machine : ".$_POST['machine']);
    $ex->setFirstLine(3);
    $ex->setEndLineBoldEnable(true);
    $ex->addResetMoney("E","Money","money");
    $adapter->add("Money", "money");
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
        $pemreg ->addModuleResource("css","kiosk-machine","money_accept.css");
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
		 ->addNoClear("dtime_from")
		 ->addNoClear("dtime_to")
		 ->setDateEnable(true)
		 ->getUItable()
         ->addModal("owner", "select", "Owner", $owner)
         ->addModal("tax_bind", "text", "Transaction Bind", "")
		 ->addModal("machine", "select", "Machine", $machine)
         ->addModal("spend", "select", "Report", $span->getContent())
         ->addModal("denom", "text", "Denom", "")
		 ->addModal("dtime_from", "datetime", "Time From", "")
		 ->addModal("dtime_to", "datetime", "Time To", "");
$form = $pemreg->getForm();
$button = new ButtonGroup();
$view  = $button->add("","","View","money_accept.view()","btn-primary","","fa fa-search");
$excel = $button->add("","","Excel","money_accept.excel()","btn-primary","","fa fa-file-excel-o");

$form->addElement("",$view);
$form->addElement("",$excel);


$pemreg->setAdapter($adapter);
$pemreg->setDateTimeEnable(true);
$pemreg->addRegulerData("machine", "machine","id-value");
$pemreg->addRegulerData("dtime_from", "dtime_from","id-value");
$pemreg->addRegulerData("dtime_to", "dtime_to","id-value");
$pemreg->addRegulerData("spend", "spend","id-value");
$pemreg->addRegulerData("tax_bind", "tax_bind","id-value");
$pemreg->addRegulerData("denom", "denom","id-value");

$pemreg ->addModuleResource("js","kiosk-machine","money_accept.js");
$pemreg->initialize();