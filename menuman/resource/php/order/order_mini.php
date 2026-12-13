<?php
global $db;
global $user;
require_once 'smis-base/class/MasterTemplate.php';
require_once 'smis-base/class/MasterSlaveTemplate.php';
require_once 'menuman/class/responder/OrderHistoryResponder.php';
require_once 'menuman/class/table/OrderHIstoryMiniTable.php';
require_once 'menuman/class/adapter/OrderAdapter.php';

$order_view_mode = isset($_POST['payment_filter']) && $_POST['payment_filter'] != ""
    ? $_POST['payment_filter']
    : (isset($GLOBALS["menuman_order_view_mode"]) ? $GLOBALS["menuman_order_view_mode"] : "");

$array = array ("Order No.","Name","Order Type","Desk");
$pemreg = new MasterTemplate($db, "mm_order", "menuman", "order_mini");
$pemreg->getAdapter()->add("Order Number","number");
$pemreg->getAdapter()->add("Name","name","empty No Name");
$pemreg->getAdapter()->add("Order Type","status","trivial_0_Shop_Shop");
$pemreg->getAdapter()->add("Desk","desk");
$nt = new OrderHIstoryMiniTable($array);
$nt->setForceToNonPhone(true);
$nt->setName("order_mini");
$pemreg->setUITable($nt);
$pemreg->addJSColumn("id");
$pemreg->addJSColumn("status");
$tbl = new OrderHistoryResponder($pemreg->getDBTable(),$pemreg->getUITable(),$pemreg->getAdapter());

$pemreg->setDBResponder($tbl);
if($pemreg->getDBResponder()->isView()){
    $current_day = date("Y-m-d");
    $current_hour = date("H");
    if(intval($current_hour)<7){
        $current_day = date('Y-m-d',strtotime("-1 days"));
    }

    $pemreg	->getDBtable()->addCustomKriteria(" ctime ", " >= '".$current_day." 07:00:00'");
    $pemreg	->getDBtable()->addCustomKriteria(" status ", " != 'Reject' ");
    $pemreg	->getDBtable()->addCustomKriteria(" status ", " != 'Rejected' ");
    if($order_view_mode=="pending"){
        $pemreg	->getDBtable()->addCustomKriteria(" is_paid ", " = '0' ");
    }else{
        $pemreg	->getDBtable()->addCustomKriteria(" is_paid ", " = '1' ");
    }
    if(isset($_POST['order_id']) && $_POST['order_id']!=""){
        $_POST['kriteria'] = $_POST['order_id'];
    }
    $pemreg	->getDBtable()->setOrder(" id DESC ");
    if($user->getPatron()=="Restaurant Owner"){
        $pemreg ->getDBTable()->addCustomKriteria("subdomain","='".getSession("kr-subdomain-login")."' ");
    }
    $pemreg	->getDBtable()->setShowAll(true);
}
$pemreg->addModuleResource("js","menuman","switching.js");
$pemreg->addModuleResource("js","menuman","order_mini.js");
$pemreg->addModuleResource("css","menuman","order_mini.css");
$pemreg->addRegulerData("payment_filter", "payment_filter","id-value");
$pemreg->initialize();

if($pemreg->getDBResponder()->isPreload()){
    $payment_filter = new Hidden("payment_filter","",$order_view_mode);
    echo $payment_filter->getHtml();
    echo "<audio loop id='beep'  src='menuman/resource/sound/beep.ogg'></audio>";
    echo "<div id='beep_container' onclick='order_mini.hide_beep()'>
            <div id='detail_beep'></div>
    </div>";

    $title = $order_view_mode=="pending" ? "Pending Order" : "Order Today";
    echo "<div><h5 id='title-order'>".$title."</h5></div>";
    echo "<div id='btb-container'>
            <table id='bottom-table'></table>
        </div>";
    echo "<input type='hidden' id='on_order_mini' value='1'>";
    $checkvalue = getSettings($db,"ks-print-on-accept","")?1:0;
    echo "<input type='hidden' id='print_on_accept_button' value='$checkvalue'>";

    $accept = new Button("accept_button","","Accept");
    $accept ->setIcon("fa fa-check");
    $accept ->setIsButton(Button::$ICONIC_TEXT);
    $accept ->setClass("btn btn-success");
    $accept ->setAction("order_mini.accept_it()");

        
    $reject = new Button("reject_button","","Reject");
    $reject ->setIcon("fa fa-trash");
    $reject ->setIsButton(Button::$ICONIC_TEXT);
    $reject ->setClass("btn btn-inverse");
    $reject ->setAction("order_mini.reject_it()");

    $print = new Button("print_button","","Print");
    $print ->setIcon("fa fa-print");
    $print ->setIsButton(Button::$ICONIC_TEXT);
    $print ->setClass("btn btn-primary  btn-right");
    $print ->setAction("order_mini.print_it()");

    $retry = new Button("retry_receipt_button","","Retry Receipt");
    $retry ->setIcon("fa fa-print");
    $retry ->setIsButton(Button::$ICONIC_TEXT);
    $retry ->setClass("btn btn-warning btn-right");
    $retry ->setAction("order_mini.retry_receipt_it()");

    $reload = new Button("reload_button","","Reload");
    $reload ->setIcon("fa fa-synch-alt");
    $reload ->setIsButton(Button::$ICONIC_TEXT);
    $reload ->setClass("btn btn-primary btn-left");
    $reload ->setAction("order_mini.refresh()");
    echo "<div class='action-button'>".$reload->getHtml()."  ".$retry->getHtml()." ".$print->getHtml()."</div>";

    $printername = "IposPrinter";
    $printsize = "58";
    if($user->getPatron()=="Restaurant Owner"){
        $printername = getSession("kr-printer-name");
        if($printername==""){
            $qprint = "SELECT printername FROM mm_owner WHERE subdomain = '".getSession("kr-subdomain-login")."' ";
            $printername = trim($db->get_var($qprint));
            if($printername==""){
                $printername = "IposPrinter";
            }    
        }

        $printsize = getSession("kr-printer-size");
        if($printsize==""){
            $printsize = "58";
        }
        
    }
    $hid = new Hidden("printername","",$printername);
    echo $hid->getHtml();
    $hid = new Hidden("printersize","",$printsize);
    echo $hid->getHtml();
}
