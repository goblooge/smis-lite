<?php 
global $db;
require_once "smis-base/class/MasterTemplate.php";
$head 	    = array ('No.',"First","Last","Phone","Postal Code","Address");
$master     = new MasterTemplate($db,"mm_customer","menuman","customer");
$uitable = $master ->getUItable();
$uitable ->setHeader($head);
$adapter = $master ->getAdapter();
$uitable ->addModal("id","hidden","","");
$uitable ->addModal("phone","text","Phone","","n");
$uitable ->addModal("fname","text","First Name","","n");
$uitable ->addModal("lname","text","Last Name","","n");
$uitable ->addModal("postal_code","text","Postal Code","","n");
$uitable ->addModal("address","textarea","Address","","n");
$uitable ->addModal("longitude","text","Longitude","","n");
$uitable ->addModal("latitude","text","Latitude","","n");


$master  ->setModalComponentSize(Modal::$MEDIUM);
$adapter ->setUseNumber(true,"No.","back.")
         ->add("First", "fname" )
         ->add("Last", "lname" )
         ->add("Phone", "phone" )
         ->add("Postal Code", "postal_code" )
         ->add("Address","address" );
$master  ->setModalTitle("Customer");
$master  ->addResource("js","smis-libs-out/jquery-mask/jquery.mask.js");
$master  ->addModuleResource("js","menuman","customer.js");

$dbta = new DBTable($db,"mm_postcode",array("id","idtide","searcher","postcode","fake","full_address"));
$adap = new SimpleAdapter();
$adap->add("Name","searcher");
$uit = new Table();
$uit->setName("searcher");
require_once "menuman/class/responder/PostCodeResponder.php";
$dbres = new PostCodeResponder($dbta,new Table(),$adap);
$master  ->addSuperCommandResponder("searcher",$dbres);
$master  ->addSuperCommandArray("searcher","address","full_address");
$master  ->initialize();