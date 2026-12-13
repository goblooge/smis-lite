
<?php 
global $db;
global $user;
$dbtable = new DBTable($db,"mm_printer");
$current = null;
if(!isset($_POST['command']) ){
    require_once "menuman/function/get_current_restaurant.php";
    $current = get_current_restaurant();
    if($current==null  || $current==""){
        echo "Please Make Merchant First and Set it as Single Mode";
        return;
    }
    $hiden = new Hidden("printer_s_subdomain","",$current);
    echo $hiden->getHtml();
}


require_once "smis-base/class/MasterTemplate.php";
require_once "menuman/class/adapter/PrinterListAdapter.php";
require_once "menuman/class/responder/PrinterListResponder.php";

$template = new MasterTemplate($db,"mm_printer","menuman","printer");
require_once "menuman/function/get_current_restaurant.php";
$current = get_current_restaurant();
if($template->getDBResponder()->isSave()){
    $template->getDBResponder()->addColumnFixValue("subdomain",$current);
}

$adaterp = new PrinterListAdapter();
$dbres = new PrinterListResponder($template->getDBTable(),$template->getUITable(),$adaterp);
$template->setAdapter($adaterp);
$template->setDBResponder($dbres);

$uitable  = $template ->getUITable();
$uitable->setPrintButtonEnable(false);
$uitable->setReloadButtonEnable(false);
$uitable->setButtonMode(Button::$ICONIC);


$uitable  ->setHeader(array("No.","Name"));
if(getUserDevice()=="phone"){
    $uitable  ->setHeader(array("Name"));
}


$category = array();
if($template->getDBResponder()->isPreload()){
    require_once "smis-base/class/HelperData.php"; 
    $category = HelperData::getSelector($db,"mm_category","name","id");       
}

$plus = new Button("", "", "Select All");
$plus->setIsButton(Button::$ICONIC_TEXT);
$plus->setClass("p-select-all btn btn-primary");
$plus->setAction("printer.select_all()");
// $plus->setIcon("fa fa-check");


$uitable  ->setTitle("printer");
$uitable  ->setDefaultLimitNumber(50);
$template   ->getAdapter()
            ->setUseNumber(true,"No.","back.")
            ->add("Name","name");
            
$uitable  ->addModal("id","hidden","","")
       
          ->addModal("name","text","Name","","n")
          ->addModal("","label",$plus->getHtml(),"","n")
          ->addModal("category_used","multiple-checkbox","Category",$category,"n");

$template ->setModalTitle("printer");
$template ->setMultipleInput(true);
$template ->setAutofocus(true);
$template ->setNextEnter(true);

$uitable ->setMaxContentButton(100,"Action");

$template ->addModuleResource("js","menuman","jquery-ui.js");
if(!$user->isAdministrator()){
    $template ->addModuleResource("js","menuman","checking_new_order.js");
}
$template ->addModuleResource("js","menuman","printer.js");
$template ->addModuleResource("css","menuman","printer.css");
$template ->getDBTable()->setShowAll(true);
$template ->getUITable()->setFooterVisible(false);
$template ->initialize();
