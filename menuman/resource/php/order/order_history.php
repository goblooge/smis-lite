<?php
global $db;
global $user;
require_once 'smis-base/class/MasterTemplate.php';
require_once 'smis-base/class/MasterSlaveTemplate.php';
require_once 'menuman/class/responder/OrderHistoryResponder.php';
require_once 'menuman/class/table/OrderHistoryTable.php';
require_once 'menuman/class/adapter/OrderAdapter.php';

$order_view_mode = isset($_POST['payment_filter']) && $_POST['payment_filter'] != ""
    ? $_POST['payment_filter']
    : (isset($GLOBALS["menuman_order_view_mode"]) ? $GLOBALS["menuman_order_view_mode"] : "");

$array = array ('No.',"Order Number","Time",'Total',"Name","Status","Service","Desk");
$pemreg = new MasterSlaveTemplate($db, "mm_order", "menuman", "order_history");
$nt = new OrderHistoryTable($array);
$nt->setName("order_history");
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

    if(isset($_POST['in_summary']) && $_POST['in_summary']=='1'){
        if(isset($_POST['in_summary_yesterday']) && $_POST['in_summary_yesterday']=='1'){
            $yesterday = date('Y-m-d',strtotime("-2 days"));
            $pemreg	->getDBtable()->addCustomKriteria(" ctime ", " >= '".$yesterday." 07:00:00' ");            
            $pemreg	->getDBtable()->addCustomKriteria(" ctime ", " <= '".$current_day." 07:00:00' ");
        }else{
            $pemreg	->getDBtable()->addCustomKriteria(" ctime ", " >= '".$current_day." 07:00:00' ");
        }
        
        // $pemreg	->getDBtable()->addCustomKriteria(" status ", " != 'Reject' ");
    }else{
        $pemreg	->getDBtable()->addCustomKriteria(" ctime ", " >= '".$current_day." 07:00:00' ");
        $pemreg	->getDBtable()->addCustomKriteria(" status ", " != 'Reject' ");
        $pemreg	->getDBtable()->addCustomKriteria(" status ", " != 'Rejected' ");
    }
    if($order_view_mode=="paid"){
        $pemreg	->getDBtable()->addCustomKriteria(" is_paid ", " = '1' ");
    }else if($order_view_mode=="pending"){
        $pemreg	->getDBtable()->addCustomKriteria(" is_paid ", " = '0' ");
    }
    if(isset($_POST['order_id']) && $_POST['order_id']!=""){
        $_POST['kriteria'] = $_POST['order_id'];
    }
    $pemreg	->getDBtable()->setOrder(" id DESC ");
    if($user->getPatron()=="Restaurant Owner"){
        $pemreg ->getDBTable()->addCustomKriteria("subdomain","='".getSession("kr-subdomain-login")."' ");
    }else if($user->isAdministrator()){
        $pemreg ->getDBTable()->addCustomKriteria("subdomain","='".$_POST['s_subdomain']."' ");
    }
    $pemreg	->getDBtable()->setShowAll(true);
}

$pemreg ->getUItable()
        ->setRowAction("detail")
        ->setDelButtonEnable(false)
        ->setDetailButtonEnable(true)
        ->setAddButtonEnable(false)
        ->setPrintButtonEnable(false)
        ->setReloadButtonEnable(false)
        ->setDetailButtonEnable(false)
        ->setEditButtonEnable(false)
        ->setPrintPreviewElementButtonEnable(false);
$pemreg  ->addNoClear("dtime_from")
         ->addNoClear("dtime_to")
         ->addNoClear("order_id")
		 ->setDateEnable(true)
         ->getUItable()
         ->setFooterVisible(false)
         ->addModal("order_id", "text", "", "","y","text",false,"order_history|fa fa-search",true,NULL,"Search #");

if($pemreg->getDBResponder()->isPreload() && $user->isAdministrator()){
    $pemreg ->getUITable()->addModal("s_subdomain","hidden","",getSession("kr-subdomain-login"));
}
$form = $pemreg->getForm();

//$button = new Button("","","Search");
//$button ->setIcon("fa fa-search");
//$button ->setIsButton(Button::$ICONIC_TEXT);
//$button ->setClass("btn btn-primary");
//$button ->setAction("order_history.view()");

//$form ->addElement("",$button);

$adapter = new OrderAdapter(true,"No.");
$adapter->add("Time", "ctime","date h:i A");
$adapter->add("Total", "total","only-money");
$adapter ->add("Order Number", "number" )
         ->add("Service", "service" )
         ->add("Delivery", "delivery" )
         ->add("Pickup", "pickup","date h:i A" )
         ->add("Desk", "desk" )
         ->add("Card", "card" )
         ->add("Note", "note" )
         ->add("Paywith", "paywith" )
         ->add("Status", "status" )
         ->add("Name", "name" )
         ->add("Phone", "phone" )
         ->add("smis-tr-class", "status","trivial__blink_" );
$pemreg->setAdapter($adapter);
$pemreg->setDateEnable(true);
$pemreg->addRegulerData("dtime_from", "dtime_from","id-value");
$pemreg->addRegulerData("dtime_to", "dtime_to","id-value");
$pemreg->addRegulerData("order_id", "order_id","id-value");
$pemreg->addRegulerData("s_subdomain", "s_subdomain","id-value");
$pemreg->addRegulerData("payment_filter", "payment_filter","id-value");
$pemreg->setAutoReload(true);


$opt = new OptionBuilder();
$opt ->add("New","",1);
$opt ->addSingle("Accept");
$opt ->addSingle("Done");
$pemreg->getUITable()->addModal("id","hidden","","");
$pemreg->getUITable()->addModal("status","select","Status",$opt ->getContent());
$pemreg->setModalTitle("Change Order Status");
$pemreg->addModuleResource("js","menuman","order_history.js");
$pemreg->addModuleResource("css","menuman","order_history.css");


if($pemreg->getDBResponder()->isDel()){
    $dbt = new DBTable($db,"mm_order_detail");    
    $dbt->update(array("prop"=>"del"),array("order_id"=>$_POST['id']));
}

$pemreg->initialize();


if($pemreg->getDBResponder()->isPreload()){
    $payment_filter = new Hidden("payment_filter","",$order_view_mode);
    echo $payment_filter->getHtml();
    echo "<audio loop id='beep'  src='menuman/resource/sound/beep.ogg'></audio>";
    echo "<div id='beep_container' onclick='order_history.hide_beep()'>
            <div id='total_beep'></div>
            <div id='detail_beep'></div>
            
    </div>";
    echo "<input type='hidden' id='on_order_history' value='1'>";
    $checkvalue = getSettings($db,"ks-print-on-accept","")?1:0;
    echo "<input type='hidden' id='print_on_accept_button' value='$checkvalue'>";
    echo "<div id='no-order'>
            <h2>No Order</h2>
        </div>";

    echo "<div class='clear'>
            <br><br>
            <table id='bottom-table'></table>
        </div>";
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

    // if(issetSession("kr-apk-version")){
    //     $v_apk = getSession("kr-apk-version");
    //     $current_version_android = getSettings($db,"ks-android-version","0");

    //     if($v_apk!=$current_version_android){
    //         $alert = new Alert("","Android Update ".$current_version_android,"download at https://android.megapos.site/ for both Kitchen and Front Panel !!");
    //         echo $alert->getHTML();
    //     }
    // }
    
}
