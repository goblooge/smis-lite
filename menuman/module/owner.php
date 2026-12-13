<?php 
global $db;
require_once "menuman/function/get_current_restaurant.php";
$current = get_current_restaurant();

require_once "smis-base/class/MasterTemplate.php";
$template = new MasterTemplate($db,"mm_owner","menuman","owner");
$uitable = $template->getUITable();
$uitable  ->setHeader(array("No.","Username","Work Space","Cash Only","Is Active","Welcome Voice","JS Version","Data Version","Repair"));
$uitable  ->setTitle("Merchant");
$uitable  ->setDetailButtonEnable(true);
$uitable  ->setDefaultLimitNumber(50);

if($current!=null){
    $uitable  ->setDelButtonEnable(false);
    $uitable  ->setAddButtonEnable(false);    
}

$b = ButtonGroup::generateButton("","Duplicate","Duplicate","","btn-primary","","fa fa-copy");
$uitable  ->addContentButton("duplicate_restaurant",$b);
$template   ->getAdapter()
            ->setUseNumber(true,"No.","back.")
            ->add("Username","username")
            ->add("Password","password")
            ->add("Work Space","subdomain")
            ->add("Welcome Voice","welcome_voice","file-audio-play")
            // ->add("Web Welcome Voice","web_welcome_voice","file-audio-play")
            ->add("Email","email")
            ->add("JS Version","vers")
            ->add("Data Version","updaters")
            ->add("Cash Only","cash_only","trivial_1_Yes_No")
            ->add("Is Active","is_active","trivial_1_Yes_No")
            ->add("Repair","repairing","trivial_1_<i class='fa fa-cogs'></i>_No")
            ;
$uitable  ->addModal("id","hidden","","")
          ->addModal("username","text","User Name","","n")
          ->addModal("password","text","Password","","n")
          ->addModal("subdomain","text","Work Domain","","n")
          ->addModal("single_mode","checkbox","Single Mode","","n")
          
          ->addModal("cash_only","checkbox","Cash Only","","n")
          ->addModal("skip_timepick","checkbox","Skip Time Pick","","n")
          ->addModal("voice_disabled","checkbox","Disable Voice","","n")
          ->addModal("welcome_voice","file-single-audio","Welcome Message","","n")
          ->addModal("web_welcome_voice","file-single-audio","Web Welcome Message","","n")
          
          ->addModal("","label","Contacts","","n")
          ->addModal("email","text","E-mail","","n")
          ->addModal("phone","text","Phone","","n")
          ->addModal("","label","Location","","n")
          ->addModal("address","gps|owner|-2.5673747402059206|53.761685749073976","Address","")
          ->addModal("longitude","text","Longitude","")
          ->addModal("latitude","text","Latitude","")
          ->addModal("","label","Stripe Setup","","n")
          ->addModal("st_secret","text","Secret Key","","n")
          ->addModal("st_public","text","Public Key","","n")
          ->addModal("st_currency","text","Currency","gpb","n")
          ->addModal("","label","Machine Detector","","n")
          ->addModal("machine_server","text","URL Tools","http://localhost:8082/")
          ->addModal("machine_code","text","Code Tools","1234567890")
          ->addModal("","label","Printer","","n")
          ->addModal("printername","text","Printer Name","")
          ;
$template ->setModalTitle("Owner");
$template ->setMultipleInput(true);
$template ->setAutofocus(true);
$template ->setNextEnter(true);
$template ->getUITable()->addContentButtonItem("","","Activate","activate_owner","btn-primary","","fa fa-thumbs-up");
$template ->getUITable()->addContentButtonItem("","","De Activate","de_activate_owner","btn-primary","","fa fa-thumbs-down");
$template ->getUITable()->addContentButtonItem("","","Upgrade JS","upgrading","btn-primary","","fa fa-upload");
$template ->getUITable()->addContentButtonItem("","","Update Data","updating","btn-primary","","fa fa-arrow-up");
$template ->getUITable()->addContentButtonItem("","","Repair","repairing","btn-primary","","fa fa-cogs");
$template ->getUITable()->addContentButtonItem("","","Onboarding","onboarding","btn-primary","","fa fa-file");
$template ->addModuleResource("js","menuman","owner.js");
$template ->initialize();