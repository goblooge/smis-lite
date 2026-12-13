<?php
global $db;
global $user;
require_once 'smis-base/class/MasterTemplate.php';
require_once 'smis-base/class/MasterSlaveTemplate.php';
require_once 'menuman/class/responder/OrderHistoryResponder.php';
require_once 'menuman/class/table/OrderHistoryTable.php';
require_once 'menuman/class/adapter/OrderAdapter.php';

$array = array ('No.',"Order Number","Time",'Total',"Name","Status","Service");
$pemreg = new MasterSlaveTemplate($db, "mm_order", "menuman", "o_order_history");
$nt = new OrderHistoryTable($array);
$nt->setName("o_order_history");
$pemreg->setUITable($nt);
$pemreg->addJSColumn("id");
$pemreg->addJSColumn("status");

$tbl = new OrderHistoryResponder($pemreg->getDBTable(),$pemreg->getUITable(),$pemreg->getAdapter());
$pemreg->setDBResponder($tbl);
if($pemreg->getDBResponder()->isView()){
    $pemreg	->getDBtable()->addCustomKriteria(" DATE(ctime) ", " = '".date("Y-m-d")."'");
    $pemreg	->getDBtable()->addCustomKriteria(" status ", " != 'Reject' ");
    if(isset($_POST['order_id']) && $_POST['order_id']!=""){
        $_POST['kriteria'] = $_POST['order_id'];
    }
    $pemreg	->getDBtable()->setOrder(" id DESC ");
    $pemreg ->getDBTable()->addCustomKriteria("subdomain","='".$_POST['merchant_subdomain']."' ");
}

$pemreg ->getUItable()
        ->setRowAction("detail")
        ->setDelButtonEnable(true)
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
         ->addModal("order_id", "text", "", "","y","text",false,"o_order_history|fa fa-search",true,NULL,"Search #");
$form = $pemreg->getForm();

//$button = new Button("","","Search");
//$button ->setIcon("fa fa-search");
//$button ->setIsButton(Button::$ICONIC_TEXT);
//$button ->setClass("btn btn-primary");
//$button ->setAction("order_history.view()");

$form ->addElement("",$button);

$adapter = new OrderAdapter(true,"No.");
$adapter->add("Time", "ctime","date h:i A");
$adapter->add("Total", "total","only-money");
$adapter ->add("Order Number", "id","front #" )
         ->add("Service", "service" )
         ->add("Delivery", "delivery" )
         ->add("Pickup", "pickup","date h:i A" )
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
$pemreg->setAutoReload(true);


$opt = new OptionBuilder();
$opt ->add("New","",1);
$opt ->addSingle("Accept");
$opt ->addSingle("Done");
$pemreg->getUITable()->addModal("id","hidden","","");
$pemreg->getUITable()->addModal("status","select","Status",$opt ->getContent());
$pemreg->setModalTitle("Change Order Status");
$pemreg->addModuleResource("js","menuman","o_order_history.js");
$pemreg->addModuleResource("css","menuman","o_order_history.css");
$pemreg->addRegulerData("merchant_subdomain",$_POST['merchant_subdomain']);
$pemreg->initialize();


if($pemreg->getDBResponder()->isPreload()){
    echo "<audio loop id='beep'  src='menuman/resource/sound/beep.ogg'></audio>";
    echo "<div id='beep_container' onclick='o_order_history.hide_beep()'>
            <div id='total_beep'></div>
            <div id='detail_beep'></div>
        </div>";

    echo "<div id='no-order'>
            <h2>No Order</h2>
        </div>";

    echo "<div class='clear'>
            <br><br>
            <table id='bottom-table'></table>
        </div>";
}