<?php 
global $db;
require_once "smis-base/class/MasterTemplate.php";
$master     = new MasterTemplate($db,"smis_adm_printer","smis-administrator","printer_management");
$category = new OptionBuilder();
$head 	    = array ('No.',"Machine","URL","Port","Code","Default");
$uitable = $master ->getUItable();
$uitable ->setHeader($head);
$adapter = $master ->getAdapter();
$adapter ->setUseNumber(true,"No.","back.");
$uitable ->addModal("id","hidden","","");
$uitable ->addModal("machine","text","Machine","");
$uitable ->addModal("url","text","URL","");
$uitable ->addModal("port","text","Port","");
$uitable ->addModal("code","text","Code","");
$uitable ->addModal("is_default","checkbox","Default","");
$adapter ->add("Machine", "machine" )
         ->add("URL", "url" )
         ->add("Port", "port" )
         ->add("Code", "code" )
         ->add("Default", "is_default","trivial_1_<i class='fa fa-check'></i>_" );
$master  ->setModalTitle("Printer");
$master  ->setWssEnabled(true);
$master  ->initialize();