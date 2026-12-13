<?php 
global $db;
if(isset($_POST['command']) && $_POST['command']=="sorting"  ){
    $list = $_POST['list'];
    $dbt = new DBTable($db,"mm_modifier_group");
    foreach($list as $l){
        $dbt->update(array("order_number"=>$l['order_number']+1),array("id"=>$l['id']));
    }
    $res = ResponsePackage::getInstance();
    $res->echoJSON();
    return;
}

require_once "smis-base/class/MasterSlaveTemplate.php";
$master = new MasterSlaveTemplate($db,"mm_modifier_group","menuman","o_modifier2depth_detail");
$uitable  = $master ->getUITable();
$uitable->setPrintButtonEnable(false);
$uitable->setReloadButtonEnable(false);
$master ->getDBTable()->setOrder(" order_number ASC ",true);
$uitable  ->setHeader(array("No.","Name","Description","Type","Has Quantity"));

$uitable  ->setDefaultLimitNumber(50);
$id_child   = 0;
$name_child = "";
if($master ->getDBResponder()->isPreload()){
    $id_child   = $_POST['parent_id'];
    $dbtaebl    = new DBTable($db,"mm_modifier_group");
    $mg         = $dbtaebl->select($id_child);
    $name_child = $mg->group_name;   
}

if($master ->getDBResponder()->isView()){
    $master ->getDBTable()->addCustomKriteria(" id_child "," ='".$_POST['id_child']."' ");
}

$master ->getUITable()
        ->addModal("id_child","hidden","",$id_child)
        ->addModal("name_child","hidden","",$name_child,"n",null,true);

$form = $master ->getForm();
$master ->getUITable() ->setTitle("Sub Modifier of ".$name_child);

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
          ->addModal("is_quantity","checkbox","Has Quantity","");
$master ->setModalTitle("Modifier");

$master ->addRegulerData("id_child","id_child",MasterTemplate::$DATA_ID_VALUE);
$master ->setAutoReload(true);
$master ->getUITable()->setFooterControlVisible(false);
$master ->getUITable()->setButtonMode(Button::$ICONIC);

$but = new Button("","","");
$but->addClass("btn btn-primary handle-sub-modifier");
$but->setIcon("fas fa-arrows-alt-v");
$but->setIsButton(Button::$ICONIC);
$master ->getUITable()->addContentButton("",$but);
$master ->addModuleResource("js","menuman","o_modifier2depth_detail.js");
$master     ->addRegulerData("merchant_subdomain",$_POST["merchant_subdomain"]);
$master ->getDBTable()->setOrder("order_number ASC");
$master ->initialize();