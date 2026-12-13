<?php 
global $db;
global $user;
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

require_once "smis-base/class/MasterTemplate.php";
$master     = new MasterTemplate($db,"mm_modifier_group","menuman","o_modifier2depth");
$uitable    = $master ->getUITable();
$uitable    ->setPrintButtonEnable(false);
$uitable    ->setReloadButtonEnable(false);

$master     ->getDBTable()->setOrder(" order_number ASC ",true);
$uitable    ->setHeader(array("No.","Name","Description"));
$uitable    ->setTitle("Modifier - 2 Depth");
$uitable    ->setDefaultLimitNumber(50);
$master     ->getAdapter()
            ->add("No.","order_number","back.")
            ->add("Name","group_name")
            ->add("Description","description");
$uitable    ->addModal("id","hidden","","")
            ->addModal("group_name","text","Name","","n")
            ->addModal("description","textarea","Description","","n")
            //->addModal("order_number","text","Order Number","","y")
            ->addModal("is_depth","hidden","","1","n")
            ->addModal("subdomain","text","Sub Domain",$_POST['merchant_subdomain'],"y",null,true);
$master     ->setModalTitle("Modifier");
$master     ->getDBTable()
            ->addCustomKriteria(" is_depth "," = 1 ");

$but        = new Button("","","");
$but        ->addClass("btn btn-primary handle-modifier");
$but        ->setIcon("fas fa-arrows-alt-v");
$but        ->setIsButton(Button::$ICONIC);
$master     ->getUITable()->addContentButton("",$but);

$but        = new Button("","","");
$but        ->addClass("btn btn-primary");
$but        ->setIcon("fas fa-angle-double-right");
$but        ->setIsButton(Button::$ICONIC);
$master     ->getUITable()->addContentButton("detail",$but);
$master     ->getDBTable()->setShowAll(true);
$master     ->addModuleResource("js","menuman","jquery-ui.js");
$master     ->addModuleResource("js","menuman","o_modifier2depth.js");
$master     ->addResource("css","menuman/resource/css/o_modifier2depth.css");
$master     ->getUITable()
            ->setFooterVisible(false);
$master     ->getUITable()
            ->setButtonMode(Button::$ICONIC);
$master     ->getDBTable()->addCustomKriteria("subdomain","='".$_POST['merchant_subdomain']."' ");
$master     ->addRegulerData("merchant_subdomain",$_POST["merchant_subdomain"]);
$master     ->initialize();