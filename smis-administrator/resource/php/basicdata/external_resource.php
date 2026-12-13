<?php 
global $db;
require_once "smis-base/class/MasterTemplate.php";
$user_type = new OptionBuilder();
$user_type ->add("Login User","login");
$user_type ->add("Log Out User","logout");
$user_type ->add("Both","login logout");

$type = new OptionBuilder();
$type ->add("Javascript","js");
$type ->add("Stylesheet","css");
$type ->add("Script","script");

$header      = array("No.","Position","Resource","Type","On User","Status");
$master      = new MasterTemplate($db,"smis_adm_external_resource","smis-administrator","external_resource");
$master ->getUItable()
        ->setPrintButtonEnable(false)
        ->setReloadButtonEnable(false)
        ->addModal("id","hidden","","")
        ->addModal("position","text","Position","")
        ->addModal("active","checkbox","Active","")
        ->addModal("on_user","select","User Type",$user_type->getContent())
        ->addModal("type","select","Type",$type->getContent())
        ->addModal("resource","text","Resource Path","")
        ->addModal("scripted","textarea","Script","")
        ->setHeader($header);
$master ->getAdapter()
        ->add("Position","position")
        ->add("On User","on_user")
        ->add("Resource","resource")
        ->add("Status","active","trivial_1_Yes_No")
        ->add("Type","type")
        ->setUseNumber(true,"No.","back.");
$master->setModalTitle("External Resource");
$master->setWssEnabled(true);
$master->initialize();
