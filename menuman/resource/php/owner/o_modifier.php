<?php 
global $db;
global $user;
if(isset($_POST['command']) && $_POST['command']=="sorting"){
    $list = $_POST['list'];
    $dbt = null;
    $dbt = new DBTable($db,"mm_modifier_group");  
    foreach($list as $l){
        $dbt->update(array("order_number"=>$l['order_number']+1),array("id"=>$l['id']));
    }
    $res = ResponsePackage::getInstance();
    $res->echoJSON();
    return;
}

require_once "smis-base/class/MasterTemplate.php";
$master = new MasterTemplate($db,"mm_modifier_group","menuman","o_modifier");
$uitable  = $master ->getUITable();
$uitable->setPrintButtonEnable(false);
$uitable->setReloadButtonEnable(false);
$master ->getDBTable()->setOrder(" order_number ASC ",true);
$uitable  ->setHeader(array("No.","Name","Description","Type","Has Quantity"));
$uitable  ->setTitle("Modifier");
$uitable  ->setDefaultLimitNumber(50);
$master   ->getAdapter()
            ->add("No.","order_number","back.")
            ->add("Name","group_name")
            ->add("Description","description")
            ->add("Type","is_multiple","trivial_1_Multiple_Single")
            ->add("Has Quantity","is_quantity","trivial_1_Yes_No");
$uitable  ->addModal("id","hidden","","")
          ->addModal("group_name","text","Name","","n")
          ->addModal("description","textarea","Description","","n")
          ->addModal("is_multiple","checkbox","Multiple","","y")
          ->addModal("order_number","text","Order Number","","y")
          ->addModal("is_quantity","checkbox","Has Quantity","")
          ->addModal("subdomain","text","Sub Domain",$_POST["merchant_subdomain"],"y",null,true);
$master ->setModalTitle("Modifier");

$master ->setAutofocus(true);
$master ->addModuleResource("js","menuman","jquery-ui.js");
$master ->addResource("js","menuman/resource/js/o_modifier.js");
$master ->addResource("css","menuman/resource/css/o_modifier.css");
$master ->getDBTable()->addCustomKriteria(" id_child","=0 ");
$master ->getDBTable()->addCustomKriteria(" is_depth","=0 ");
$master ->getDBTable()->setShowAll(true);
$master ->getUITable()->setFooterVisible(false);
$master ->getUITable()->setButtonMode(Button::$ICONIC);
$master ->getDBTable()->addCustomKriteria("subdomain","='".$_POST["merchant_subdomain"]."' ");
$but = new Button("","","");
$but->addClass("btn btn-primary handle");
$but->setIcon("fas fa-arrows-alt-v");
$but->setIsButton(Button::$ICONIC);
$master ->getUITable()->addContentButton("",$but);
$master ->addRegulerData("merchant_subdomain",$_POST["merchant_subdomain"]);
$master ->initialize();