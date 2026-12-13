<?php
global $user;
global $db;
if(isset($_POST['command']) && $_POST['command']=="sorting"){
    $list = $_POST['list'];
    $dbt = null;
    $dbt = new DBTable($db,"mm_modifier");  
    foreach($list as $l){
        $dbt->update(array("order_number"=>$l['order_number']+1),array("id"=>$l['id']));
    }
    $res = ResponsePackage::getInstance();
    $res->echoJSON();
    return;
}

require_once "smis-base/class/MasterTemplate.php";
//require_once "menuman/class/responder/ModifierResponder.php";
$master = new MasterTemplate($db,"mm_modifier","menuman","modifier_detail");

$adapter = $master->getAdapter();
//$adapter ->setUseNumber(true,"No.","back.");
$adapter ->add("No.","order_number");
$adapter ->add("Name","name");
$adapter ->add("Price","price");
//$adapter ->add("Photo","photo","image-single-class-dmage");

$master->getDBtable()->setOrder("order_number ASC");
$master->getUItable()->setHeader(array("No.","Name","Price"));
$master->getAdapter()->add("No.","order_number","back.");
$master->getAdapter()->add("Name","name");
$master->getAdapter()->add("Price","price","money");
$master->getUItable()->setPrintButtonEnable(false);
$master->getUItable()->setFooterVisible(false);
$master->getUItable()->setEditButtonEnable(true);
$master->setModalTitle("Modifier");

$auto = new OptionBuilder();
$auto->add("Automatic Add to All Item","0","1");
$auto->add("Dont Do That","1","0");

$table = $master->getUItable();
$table ->setName("modifier_detail");
$table ->addModal("id","hidden","","");
$table ->addModal("order_number","text","Order Number","");
$table ->addModal("name","text","Name","","n");
//$table ->addModal("photo","file-single-image","Photo","");
$table ->addModal("price","money","Price","0");
$table ->addModal("no_automatic","hidden","","1");

$master->addRegulerData("group_id","modifier_edit_id",MasterTemplate::$DATA_FREE_ID_VALUE);
$master->addSaveData("group_id","modifier_edit_id",MasterTemplate::$DATA_FREE_ID_VALUE);
//$responder->setParentID($_POST['group_id']);

// $but = new Button("","","");
// $but->addClass("btn btn-primary");
// $but->setIcon("fas fa-list-alt");
// $but->setIsButton(Button::$ICONIC);
// $master ->getUITable()->addContentButton("cek_item",$but);


$but = new Button("","","");
$but->addClass("btn btn-primary handle-modifier handle");
$but->setIcon("fas fa-arrows-alt-v");
$but->setIsButton(Button::$ICONIC);
$master ->getUITable()->addContentButton("",$but);
$master ->getUITable()->setButtonMode(Button::$ICONIC);



$master->getDBtable()->setShowAll(true);
$master->getUITable()->setReloadButtonEnable(false);
$master->getDBtable()->setOrder("order_number ASC");
$master ->addModuleResource("js","menuman","jquery-ui.js");
$master->addModuleResource("css","menuman","modifier_detail.css");
$master->addModuleResource("js","menuman","modifier_detail.js");

if($master->getDBResponder()->isView()){
    $master->getDBTable()->addCustomKriteria("group_id","='".$_POST['group_id']."'");
}

if($master->getDBResponder()->isSave()){
    $master->getDBResponder()->addColumnFixValue("last_edit",date("Y-m-d H:i:s"));
    $master->getDBResponder()->addColumnFixValue("last_operator",$user->getUsername());
    $master->getDBResponder()->addColumnFixValue("last_edit",$user->get_client_ip());
}

if($master->getDBResponder()->isSave() || $master->getDBResponder()->isDel()){
    setSettings($db,"kr-last-edit",date("Y-m-d H:i:s"));
}

if($master->getDBResponder()->isDel()){
    $query = "UPDATE prop='del' FROM mm_variant_modifier WHERE id_modifier = '".$_POST['id']."' ";
    $db->query($query);
}

if($master->getDBResponder()->isSave()){
    $query = "UPDATE name_modifier='".$_POST['name']."' FROM mm_variant_modifier WHERE id_modifier = '".$_POST['id']."' ";
    $db->query($query);
}

$master->initialize();