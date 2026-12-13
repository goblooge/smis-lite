<?php 
global $db;
global $user;
require_once "smis-base/class/MasterTemplate.php";
$template = new MasterTemplate($db,"mm_item","menuman","item_list");
$uitable  = $template ->getUITable();
$uitable->setPrintButtonEnable(false);
$uitable->setReloadButtonEnable(false);
//$uitable->setMaxContentButton(1,"Action");

$uitable  ->setHeader(array("No.","Category","Name"));
$uitable  ->setTitle("Menu");
$uitable  ->setDefaultLimitNumber(50);
$uitable  ->setButtonMode(Button::$ICONIC);
$uitable  ->setRowAction("detail");
//$uitable  ->setCloneButtonEnable(true);
//$uitable  ->setDetailButtonEnable(true);

//$detail = new Button("","","Variant");
//$detail->setIcon("fa fa-list-alt");
//$detail->setClass("btn btn-primary");
//$detail->setIsButton(Button::$ICONIC_TEXT);
//$uitable  ->addContentButton("detail",$detail);

$category = array();
$modifier = array();
if($template->getDBResponder()->isPreload()){
    require_once "smis-base/class/HelperData.php";
    if($user->getPatron()=="Restaurant Owner"){
        $kriteria = array("subdomain"=>" ='".getSession("kr-subdomain-login")."'");
        $category = HelperData::getSelector($db,"mm_category","name","id",null,null,null,$kriteria);
        $kriteria = array(" id_child"=>" = 0 ","subdomain"=>" ='".getSession("kr-subdomain-login")."'");
        $modifier = HelperData::getSelector($db,"mm_modifier_group","group_name","id",null,null,null,$kriteria);
    }else{
        $category = HelperData::getSelector($db,"mm_category","name","id");
        $kriteria = array(" id_child"=>" = 0 ");
        $modifier = HelperData::getSelector($db,"mm_modifier_group","group_name","id",null,null,null,$kriteria);
    }
}
$template   ->getDBTable()->setOrder("category_id ASC");
$template   ->getAdapter()
            ->setUseNumber(true,"No.","back.")
            ->add("Name","name")
            ->add("Price","price","money")
            ->add("Category","category_name");
            //->add("Photo","photo","image-single-class-dmage");
$uitable  ->addModal("id","hidden","","")
          ->addModal("category_id","select","Category",$category,"n")
          ->addModal("name","text","Name","","n")
          ->addModal("photo","file-single-image","Photo","","n")
          ->addModal("modifier","multiple-checkbox","Modifier",$modifier,"y")
          ->addModal("description","summernote","Description","","y")
          ->addModal("is_single_variant","checkbox","Single Variant","","y")
          ->addModal("subdomain","text","Sub Domain",getSession("kr-subdomain-login"),"y",null,true);
$template ->setModalTitle("Menu");
//$template ->setMultipleInput(true);
$template ->setAutofocus(true);
$template ->setNextEnter(true);
$template ->addModuleResource("js","menuman","jquery-ui.js");
$template ->addSaveData("category_name","category_id","id-text");
$template ->addModuleResource("js","menuman","item_list.js");
$template ->addModuleResource("css","menuman","item_list.css");
$template ->getDBTable()->setShowAll(true);
$template ->getUITable()->setFooterVisible(false);
if($user->getPatron()=="Restaurant Owner"){
    $template ->getDBTable()->addCustomKriteria("subdomain","='".getSession("kr-subdomain-login")."' ");
}
$template ->initialize();

//if($template->getDBResponder()->isSave()){
//    $id_new = $_POST['id'];
//    if($template->getDBResponder()->isSaveNew()){
//        $id_new = $template->getDBTable()->get_inserted_id();
//    }
//
//    require_once "menuman/function/rebuild_cache.php";
//    rebuild_cache($db,$id_new,$_POST['description']);
//}