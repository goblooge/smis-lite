<?php 
global $db;
global $user;

$current = null;
if(!isset($_POST['command']) ){
    require_once "menuman/function/get_current_restaurant.php";
    $current = get_current_restaurant();
    if($current==null  || $current==""){
        echo "Please Make Merchant First and Set it as Single Mode";
        return;
    }
    setSession("kr-subdomain-login",$current);
    //$hiden = new Hidden("modifier_s_subdomain","",$current);
    //echo $hiden->getHtml();
}


if(isset($_POST['command']) && $_POST['command']=="sorting"  ){
    $list = $_POST['list'];
    $dbt = new DBTable($db,"mm_item");
    foreach($list as $l){
        $dbt->update(array("order_number"=>$l['order_number']+1),array("id"=>$l['id']));
    }
    $res = ResponsePackage::getInstance();
    $res->echoJSON();
    return;
}

require_once "menuman/class/table/ProductTable.php";
require_once "menuman/class/adapter/ProductAdapter.php";
require_once "menuman/class/responder/ItemResponder.php";
require_once "smis-base/class/MasterTemplate.php";

$template = new MasterTemplate($db,"mm_item","menuman","item");
$uitable  = new ProductTable("Item",3,true);
$uitable->setDefaultLimitNumber(10);
$dbres  = new ItemResponder($template->getDBTable(),$template->getUITable(),$template->getAdapter());
$template->setDBResponder($dbres);
$uitable->setProperty("Photo","Name","Price",null,"Description");
$uitable->setName("item");
$template->setUITable($uitable);

$adapter = new ProductAdapter();
$template->setAdapter($adapter);

$uitable->setPrintButtonEnable(false);
$uitable->setReloadButtonEnable(false);
$uitable->setEditButtonEnable(false);
$uitable->setDelButtonEnable(false);

//$uitable->setMaxContentButton(1,"Action");

$uitable  ->setHeader(array("No.","Category","Name"));
$uitable  ->setTitle("Menu");
$uitable  ->setButtonMode(Button::$ICONIC);
$uitable  ->setRowAction("detail");

$oos = Button::generateButton("id","Out of Stock","Disabled","","btn btn-special","","fa fa-times");
$oos->setIsButton(Button::$ICONIC_TEXT);

$clone = Button::generateButton("id","","","","btn btn-danger","","fa fa-copy");
$clone->setIsButton(Button::$ICONIC);

$edit = Button::generateButton("id","","","","btn btn-primary","","fa fa-edit");
$edit->setIsButton(Button::$ICONIC);

$del = Button::generateButton("id","","","","btn btn-primary","","fa fa-trash");
$del->setIsButton(Button::$ICONIC);

$handle = Button::generateButton("id","","","","btn btn-primary btn-handle","","fas fa-arrows-alt-v");
$handle->setIsButton(Button::$ICONIC);

$av = Button::generateButton("id","Available","Active","","btn btn-success","","fa fa-check");
$av->setIsButton(Button::$ICONIC_TEXT);
if(getUserDevice()=="phone"){
    $av->setValue("");
    $oos->setValue("");
}
$uitable  ->addContentButton("editing",$edit);
$uitable  ->addContentButton("del",$del);
//$uitable  ->addContentButton("cloning",$clone);
$uitable  ->addContentButton("out_of_stock",$av);
$uitable  ->addContentButton("available",$oos);



$template   ->getDBTable()->setOrder("category_id ASC");
$template ->setModalTitle("Menu");

//$template ->setMultipleInput(true);
// if(getUserDevice()=="phone"){

    // $template ->getDBTable()->setMaximum(20);
// }else{

    $template ->getDBTable()->setShowAll(true);
// }

/*
if($user->getPatron()=="Restaurant Owner"){
    $template ->getDBTable()->addCustomKriteria("subdomain","='".getSession("kr-subdomain-login")."' ");
}else{
    if($_POST['subdomain']!=""){
        $template ->getDBTable()->addCustomKriteria("subdomain","='".$_POST['subdomain']."' ");
    }
}*/

if($_POST['category']!=""){
    $template ->getDBTable()->addCustomKriteria("category_id","='".$_POST['category']."' ");
    if(getUserDevice()!="phone"){
        $uitable  ->addContentButton("handle",$handle);
    }
}

$category = array();
$modifier = array();
$subx = array();
if($template->getDBResponder()->isPreload()){
    require_once "smis-base/class/HelperData.php";
    //if($user->isPatron("Restaurant Owner")){
        //$kriteria = array("subdomain"=>" ='".getSession("kr-subdomain-login")."'");
        $category = HelperData::getSelector($db,"mm_category","name","id",null,null,array("subdomain"),null);
        //$kriteria = array(" id_child"=>" = 0 ");//,"subdomain"=>" ='".getSession("kr-subdomain-login")."'");
        $modifier = HelperData::getSelector($db,"mm_modifier_group","group_name","id",null,null,null,null);
    //}else{
    //    $category = HelperData::getSelector($db,"mm_category","name","id",null,null,array("subdomain"));
    //    $kriteria = array(" id_child"=>" = 0 ");
    //    $modifier = HelperData::getSelector($db,"mm_modifier_group","group_name","id",null,null,null,$kriteria);
    //    $subx = HelperData::getSelector($db,"mm_owner","subdomain","subdomain",null,null,null);
    //}
}

if($template->getDBResponder()->isView()){
    if($user->isAdministrator()){
        setSession("kr-current-item-subdomain",$_POST['subdomain']);
    }
    setSession("kr-current-item-category",$_POST['category']);
}

$uitable  ->addModal("id","hidden","","")
          ->addModal("category_id","select","Category",$category,"n")
          ->addModal("name","text","Name","","n")
          ->addModal("photo","file-single-image","Photo","menuman/resource/image/default.jpg","n")
          //->addModal("modifier","multiple-checkbox","Modifier",$modifier,"y")
          ->addModal("description","text","Description","","y")
          ->addModal("variant_voice","file-single-audio","Voice","","y")
          ->addModal("is_single_variant","checkbox","Single Variant","","y");

//if($user->getPatron()=="Restaurant Owner"){
$uitable->addModal("subdomain","hidden","",$current,"n",null,true);    
//}else{
//    $uitable ->addModal("subdomain","select","Sub Domain",$subx,"n",null,false);
//}
          
$template ->setModalTitle("Menu");

$template ->addModuleResource("css","menuman","product-table.css");
$template ->addModuleResource("js","menuman","jquery-ui.js");
$template ->addModuleResource("js","menuman","item.js");
$template ->addModuleResource("js","menuman","switching.js");
$template ->getDBTable()->setOrder("order_number ASC");
$template ->setAutoReload(false);


if($template->getDBResponder()->isSave()){
    $template->getDBResponder()->addColumnFixValue("last_edit",date("Y-m-d H:i:s"));
    $template->getDBResponder()->addColumnFixValue("last_operator",$user->getUsername());
    $template->getDBResponder()->addColumnFixValue("last_edit",$user->get_client_ip());
    require_once "menuman/function/get_current_restaurant.php";
    $current = get_current_restaurant();
    $template->getDBResponder()->addColumnFixValue("subdomain",$current);
}

if($template->getDBResponder()->isSave() || $template->getDBResponder()->isDel()){
    setSettings($db,"kr-last-edit",date("Y-m-d H:i:s"));
}

if(!$user->isAdministrator()){
    // setSession("kr-current-item-subdomain",$_POST['subdomain']);
    $template ->addModuleResource("js","menuman","checking_new_order.js");
}
$template ->initialize();

/*
if($template->getDBResponder()->isSave()){
    $id_new = $_POST['id'];
    if($template->getDBResponder()->isSaveNew()){
        $id_new = $template->getDBTable()->get_inserted_id();
    }

    require_once "menuman/function/rebuild_cache.php";
    rebuild_cache($db,$id_new);
}*/