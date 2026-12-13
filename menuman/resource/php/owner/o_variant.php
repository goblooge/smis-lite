<?php 
global $user;
if(isset($_POST['command']) && $_POST['command']=="sorting"  ){
    $list = $_POST['list'];
    $dbt = new DBTable($db,"mm_variant");
    foreach($list as $l){
        $dbt->update(array("order_number"=>$l['order_number']+1),array("id"=>$l['id']));
    }
    $res = ResponsePackage::getInstance();
    $res->echoJSON();
    return;
}

require_once "smis-base/class/MasterSlaveTemplate.php";
$m = new MasterSlaveTemplate($db,"mm_variant",$_POST['page'],$_POST['action']);
$id_item = "";
$name_item = "";
$modifier = new OptionBuilder();
if($m->getDBResponder()->isPreload()){
    $id_item = $_POST['parent_id'];
    $item = new DBTable($db,"mm_item");
    $it = $item->select($id_item);
    $name_item = $it->name; 
    $mds = json_decode($it->modifier,true);
    $mod  = implode(",",$mds);

    $query = "SELECT * FROM mm_modifier_group WHERE ( id IN ($mod) OR id_child IN ($mod) ) AND is_depth = 0 AND subdomain = '".$_POST['merchant_subdomain']."' ";
    $r = $db->get_result($query);
    foreach($r as $x){
        $modifier->add($x->group_name,$x->id);
    }
}
$m->getUITable()->addModal("id_item","hidden","",$id_item);
$m->getUITable()->addModal("name_item","hidden","",$name_item,"n",null,true);
$m->getUITable()->setFooterVisible(false);
$form = $m->getForm()->setTitle("Variant of ".$name_item );

$m->getUITable()->clearContent();
$m->getUITable()->addModal("id","hidden","","");
$m->getUITable()->addModal("order_number","text","Number","");
$m->getUITable()->addModal("name","text","Name","");
$m->getUITable()->addModal("price","money","Price","");
$m->getUITable()->addModal("description","textarea","Description","");
$m->getUITable()->addModal("photo","file-single-image","Photo","");
$m->getUITable()->addModal("subdomain","text","Sub Domain",$_POST['merchant_subdomain'],"y",null,true);
$m->getUITable()->addModal("","label","Modifier Exclude","");
$m->getUITable()->addModal("modifiers_exclude","multiple-checkbox","",$modifier->getContent(),"y",null,true);

$m->getUITable()->setRowAction("detail");
$m->getUITable()->setButtonMode(Button::$ICONIC);

$m->getUITable()->setHeader(array("No.","Name","Price"));
$m->getAdapter()->add("No.","order_number","back.");
$m->getAdapter()->add("Name","name");
$m->getAdapter()->add("Price","price","money");

$m->getUITable()->setReloadButtonEnable(false);
$m->getUITable()->setPrintButtonEnable(false);
$m->setModalTitle("Add Variant");
$m->setAutoReload(true);
$m->addRegulerData("id_item","id_item",MasterTemplate::$DATA_ID_VALUE);

if($m->getDBResponder()->isView()){
    $m->getDBTable()->addCustomKriteria(" id_item "," ='".$_POST['id_item']."' ");
    $m->getDBTable()->setShowAll(true);
    $m->getDBTable()->setOrder("order_number ASC");    
    if($user->getPatron()=="Restaurant Owner"){
        $m ->getDBTable()->addCustomKriteria("subdomain","='".$_POST['merchant_subdomain']."' ");
    }
}
$m->addModuleResource("js","menuman","jquery-ui.js");
$m->addModuleResource("js","menuman","o_variant.js");

$but = new Button("","","");
$but->addClass("btn btn-primary handle-variant");
$but->setIcon("fas fa-arrows-alt-v");
$but->setIsButton(Button::$ICONIC);
$m ->getUITable()->addContentButton("",$but);
$m ->addRegulerData("merchant_subdomain",$_POST["merchant_subdomain"]);
$m->initialize();