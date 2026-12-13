
<?php 
global $db;
global $user;
if(isset($_POST['command']) && $_POST['command']=="sorting"  ){
    $list = $_POST['list'];
    $dbt = new DBTable($db,"mm_category");
    foreach($list as $l){
        $dbt->update(array("order_number"=>$l['order_number']+1),array("id"=>$l['id']));
    }
    $res = ResponsePackage::getInstance();
    $res->echoJSON();
    return;
}

require_once "smis-base/class/MasterTemplate.php";
$template = new MasterTemplate($db,"mm_category","menuman","o_category");
$uitable  = $template ->getUITable();
$uitable->setPrintButtonEnable(false);
$uitable->setReloadButtonEnable(false);
$uitable->setButtonMode(Button::$ICONIC);

$uitable  ->setHeader(array("No.","Name","Photo"));
$uitable  ->setTitle("Category");
$uitable  ->setDefaultLimitNumber(50);
$template   ->getAdapter()
            ->setUseNumber(true,"No.","back.")
            ->add("Name","name")
            ->add("Photo","photo","image-single-class-dmage");
$uitable  ->addModal("id","hidden","","")
          ->addModal("name","text","Name","","n")
          ->addModal("photo","file-single-image","Photo","","n")
          ->addModal("subdomain","text","Sub Domain",$_POST['merchant_subdomain'],"y",null,true);
$template ->setModalTitle("Category");
$template ->setMultipleInput(true);
$template ->setAutofocus(true);
$template ->setNextEnter(true);

$but = new Button("","","");
$but->addClass("btn btn-primary handle");
$but->setIcon("fas fa-arrows-alt-v");
$but->setIsButton(Button::$ICONIC);
$template ->getUITable()->addContentButton("",$but);

$template ->addModuleResource("js","menuman","jquery-ui.js");
$template ->addModuleResource("js","menuman","o_category.js");
$template ->addModuleResource("css","menuman","o_category.css");
$template ->getDBTable()->setShowAll(true);
$template ->getDBTable()->setOrder("order_number ASC");
$template ->getUITable()->setFooterVisible(false);
$template ->getDBTable()->addCustomKriteria("subdomain","='".$_POST["merchant_subdomain"]."' ");
$template ->addRegulerData("merchant_subdomain",$_POST["merchant_subdomain"]);
$template ->initialize();