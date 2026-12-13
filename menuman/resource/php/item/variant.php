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
    $mod  = $mds?implode(",",$mds):'';

    $query = "SELECT * FROM mm_modifier_group WHERE ( id IN ($mod) ) AND is_depth = 0 ";
    //if($user->getPatron()=="Restaurant Owner"){
    //    $query .= " AND subdomain = '".getSession("kr-subdomain-login")."' ";
    //}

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
$m->getUITable()->addModal("name","text","Name","","n");
$m->getUITable()->addModal("price","money","Price","","n");
$m->getUITable()->addModal("description","textarea","Description","");
$m->getUITable()->addModal("photo","file-single-image","Photo","");
$m->getUITable()->addModal("subdomain","hidden","",getSession("kr-subdomain-login"),"y",null,true);
$m->getUITable()->addModal("","label","Modifier Exclude","");
$m->getUITable()->addModal("modifiers_exclude","multiple-checkbox","",$modifier->getContent(),"y",null,true);

if(getUserDevice()=="phone"){
    $m->getUITable()->setDetailButtonEnable(true);
}else{
    $m->getUITable()->setRowAction("detail");

    $but = new Button("","","");
    $but->addClass("btn btn-primary handle-variant");
    $but->setIcon("fas fa-arrows-alt-v");
    $but->setIsButton(Button::$ICONIC);
    $m ->getUITable()->addContentButton("",$but);

}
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
        $m ->getDBTable()->addCustomKriteria("subdomain","='".getSession("kr-subdomain-login")."' ");
    }
}
$m->addModuleResource("js","menuman","jquery-ui.js");
$m->addModuleResource("js","menuman","variant.js");

if($m->getDBResponder()->isSave()){
    $m->getDBResponder()->addColumnFixValue("last_edit",date("Y-m-d H:i:s"));
    $m->getDBResponder()->addColumnFixValue("last_operator",$user->getUsername());
    $m->getDBResponder()->addColumnFixValue("last_edit",$user->get_client_ip());
}

if($m->getDBResponder()->isSave() || $m->getDBResponder()->isDel()){
    setSettings($db,"kr-last-edit",date("Y-m-d H:i:s"));
    if($m->getDBResponder()->isDel()){
        $dbt = new DBTable($db,"mm_variant_modifier");    
        $dbt->update(array("prop"=>"del"),array("id_variant"=>$_POST['id']));
    }
}

$m->initialize();
if($m->getDBResponder()->isSave()){
    $query = "SELECT MIN(price) as minimal FROM mm_variant WHERE id_item = '".$_POST['id_item']."' AND prop!='del' ";
    $minimal = $db->get_var($query);
    $query = "UPDATE mm_item SET price='$minimal' WHERE id=".$_POST['id_item']." ";
    $db->query($query);
}
