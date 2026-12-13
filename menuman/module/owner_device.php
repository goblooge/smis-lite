<?php 
require_once "smis-base/class/MasterTemplate.php";
$template = new MasterTemplate($db,"mm_device","menuman","owner_device");
$uitable = $template->getUITable();
$uitable  ->setHeader(array("No.","Serial Number","Restaurant","Kitchen/Kiosk","Notes","Real Device","Last Online"));
$uitable  ->setTitle("Serial Number");
$uitable  ->setDetailButtonEnable(true);
$uitable  ->setDefaultLimitNumber(50);
$fk = new OptionBuilder();
$fk->add("Kiosk","1");
$fk->add("Kitchen","0",1);
$fk->add("Operator","0",1);

$resto = array();
if($template   ->getDBResponder()->isPreload()){
    require_once "smis-base/class/HelperData.php";
    $resto = HelperData::getSelector($db,"mm_owner","subdomain","subdomain");
    $resto[] = array("name"=>"","value"=>"","default"=>1);

}

$psize = new OptionBuilder();
$psize->add(" N/A ",0,1);
$psize->add("58 mm",58,0);
$psize->add("80 mm",80,0);
$psize->add("Windows PDF",-1,0);


$template   ->getAdapter()
            ->setUseNumber(true,"No.","back.")
            ->add("Serial Number","serial")
            ->add("Restaurant","restaurant")
            ->add("Last Online","last_ol","date d M Y H:i:s")
            ->add("Notes","notes")
            ->add("Kitchen/Kiosk","frontend","trivial_1_Kiosk_Kitchen")
            ->add("Real Device","live_device","trivial_1_<font class='badge badge-important'>Live Device</font>_<font class='badge'>Not Live Device</font>")
            ;
$uitable  ->addModal("id","hidden","","")
          ->addModal("serial","text","Serial NUmber","","n")
          ->addModal("frontend","select","Kitchen/Kiosk",$fk->getContent(),"n")
          ->addModal("restaurant","select","Merchant",$resto,"n")
          ->addModal("notes","textarea","Notes","","n")
          ->addModal("printername","text","Printer Name","","y")
          ->addModal("printsize","select","Printer Size",$psize->getContent(),"y")
          ->addModal("live_device","checkbox","Real Device",$psize->getContent(),"y")
          ;
          
$template ->setModalTitle("Owner");
$template ->setMultipleInput(true);
$template ->setAutofocus(true);
$template ->setNextEnter(true);
$template ->getUITable()->addContentButtonItem("","","Activate","activate_owner","btn-primary","","fa fa-thumbs-up");
$template ->getUITable()->addContentButtonItem("","","De Activate","de_activate_owner","btn-primary","","fa fa-thumbs-down");
$template ->addModuleResource("js","menuman","owner_device.js");
$template ->initialize();