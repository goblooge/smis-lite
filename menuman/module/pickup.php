<?php 
global $db;
require_once "smis-base/class/MasterTemplate.php";
$master     = new MasterTemplate($db,"mm_pickup","menuman","pickup");
$master ->getUITable()->setTitle("Pick up Location");
$category = new OptionBuilder();


$head 	    = array ('No.',"Name","Picture");
$uitable = $master ->getUItable();
$uitable ->setHeader($head);
$adapter = $master ->getAdapter();
$uitable ->addModal("id","hidden","","");
$uitable ->addModal("order_number","text","Order","");
$uitable ->addModal("name","text","Name","");
$uitable ->addModal("phone","text","Phone","");
$uitable ->addModal("address","textarea","Address","");
$uitable ->addModal("picture","file-single-image","Picture","");
$adapter ->add("No.", "order_number" )
         ->add("Name", "name" )
         ->add("Picture", "picture","image-single-class-pmage" );
$master  ->setModalTitle("Pick up Location");
$master  ->getDBTable()->setOrder(" order_number ASC ",true);
$master  ->addResource("css","menuman/resource/css/pmage.css");
$master  ->addResource("js","smis-libs-out/jquery-mask/jquery.mask.js");
$master  ->addResource("js","menuman/resource/js/pickup.js");

$master  ->initialize();