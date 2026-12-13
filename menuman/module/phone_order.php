<?php 
global $db;
global $user;
require_once "smis-base/class/MasterSlaveTemplate.php";
require_once "menuman/class/responder/PhoneOrderResponder.php";
$head   = array ('No.',"Name","Address","Phone","Order Type","Paid");
$master = new MasterSlaveTemplate($db,"mm_phone_order","menuman","phone_order");
$dbres  = new PhoneOrderResponder($master->getDBTable(),$master->getUITable(),$master->getAdapter());
$master->setDBResponder($dbres);

if($master->getDBResponder()->isPreload() && $user->isAdministrator()){
    if($user->isAdministrator()){
        require_once "smis-base/class/HelperData.php";
        $subx = HelperData::getSelector($db,"mm_owner","subdomain","subdomain", getSession("kr-current-item-subdomain",$_POST['s_subdomain']),null,array("longitude","latitude"));  
        $uitb = new Table();
        $uitb->setName("milleage");
        $master->getUITable()->addModal("subdomain","select","Restaurant",$subx);
        $master->getUITable()->addModal("r_longitude","hidden","","");
        $master->getUITable()->addModal("r_latitude","hidden","","");
    }else{
        $dbta = new DBTable($db,"mm_owner");
        $owner = $dbta->select(array("subdomain"=>getSession("kr-subdomain-login")));
        $master->getUITable()->addModal("subdomain","hidden","",getSession("kr-subdomain-login"));
        $master->getUITable()->addModal("r_longitude","hidden","",$owner->longitude);
        $master->getUITable()->addModal("r_latitude","hidden","",$owner->latitude);
    }
}

$master->getForm(false,"Telephonic Order");
$uitable = $master ->getUItable();
$uitable ->setHeader($head);
$adapter = $master ->getAdapter();
$sotype = new OptionBuilder();
$sotype->add("Deliver","deliver");
$sotype->add("Pickup","pickup");
$sotype->add("Shop","shop");

$uitable ->addModal("id","hidden","","");
$uitable ->addModal("order_type","select","Order Type",$sotype->getContent(),"n");
$uitable ->addModal("phone","text","Phone","","n");
$uitable ->addModal("fname","text","First Name","","n");
$uitable ->addModal("lname","text","Last Name","","n");
$uitable ->addModal("postal_code","text","Postal Code","","n");
$uitable ->addModal("address","textarea","Address","","n",null,true);
$uitable ->addModal("longitude","hidden","","","n");
$uitable ->addModal("latitude","hidden","","","n");
$uitable ->addModal("milleage","hidden","","","n");
$uitable ->addModal("distance","text","Distance","","n",null,true);
$uitable ->addModal("delivery_price","money","Delivery Service","","n",null,true);

$master  ->addJSColumn("id",true);
$master  ->addJSColumn("order_type");
$master  ->addJSColumn("phone");
$master  ->addJSColumn("fname");
$master  ->addJSColumn("lname");
$master  ->addJSColumn("postal_code");
$master  ->addJSColumn("address");
$master  ->addJSColumn("longitude");
$master  ->addJSColumn("latitude");
$master  ->addJSColumn("delivery_price");
$master  ->addJSColumn("distance");
$master  ->addJSColumn("milleage");

$master  ->setModalComponentSize(Modal::$MEDIUM);
$adapter ->setUseNumber(true,"No.","back.")
         ->add("Name", "name" )
         ->add("Phone", "phone" )
         ->add("Postal Code", "postal_code" )
         ->add("Address","address" )
         ->add("Order Type", "order_type" );
$master  ->setModalTitle("Telephonic Order");
$master  ->addResource("js","smis-libs-out/jquery-mask/jquery.mask.js");
$master  ->addModuleResource("js","menuman","phone_order.js");

$dbta = new DBTable($db,"mm_postcode",array("id","idtide","searcher","postcode","fake","full_address"));
$adap = new SimpleAdapter();
$adap->add("Name","searcher");
$uit = new Table();
$uit->setName("searcher");
require_once "menuman/class/responder/PhoneOrderResponder.php";
$dbres = new PhoneOrderResponder($dbta,new Table(),$adap);
$master  ->addSuperCommandResponder("searcher",$dbres);
$master  ->addSuperCommandArray("searcher","address","full_address");

$dbta = new DBTable($db,"mm_customer",array("id","phone"));
$adap = new SimpleAdapter();
$adap->add("Phone","phone");
$uit = new Table();
$uit->setName("customer");
require_once "menuman/class/responder/PostCodeResponder.php";
$dbres = new DBResponder($dbta,new Table(),$adap);
$master  ->addSuperCommandResponder("customer",$dbres);
$master  ->addSuperCommandArray("customer","id","id");
$master  ->addSuperCommandArray("customer","address","address");
$master  ->addSuperCommandArray("customer","fname","fname");
$master  ->addSuperCommandArray("customer","lname","lname");
$master  ->addSuperCommandArray("customer","postal_code","postal_code");
$master  ->addSuperCommandArray("customer","longitude","longitude");
$master  ->addSuperCommandArray("customer","latitude","latitude");
$master  ->addSuperCommandArray("customer","milleage","milleage");
$master  ->getUITable()->setSaveButtonName("Make Order");
$master  ->addRegulerData("subdomain","subdomain","id-value");
$master  ->initialize();