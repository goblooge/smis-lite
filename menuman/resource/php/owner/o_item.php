<?php 
global $db;
global $user;
require_once "menuman/class/table/ProductTable.php";
require_once "menuman/class/adapter/ProductAdapter.php";
require_once "smis-base/class/MasterTemplate.php";

$template = new MasterTemplate($db,"mm_item","menuman","o_item");
$uitable  = new ProductTable("Item",3,true);
$uitable->setMerchantSelect(false);
$uitable->setProperty("Photo","Name","Price",null,"Description");
$uitable->setName("o_item");
$template->setUITable($uitable);

$adapter = new ProductAdapter();
$template->setAdapter($adapter);

$uitable->setPrintButtonEnable(false);
$uitable->setReloadButtonEnable(false);
//$uitable->setMaxContentButton(1,"Action");

$uitable  ->setHeader(array("No.","Category","Name"));
$uitable  ->setTitle("Menu");
$uitable  ->setDefaultLimitNumber(50);
$uitable  ->setButtonMode(Button::$ICONIC);
$uitable  ->setRowAction("detail");

$oos = Button::generateButton("id","Out of Stock","Out of Stock","","btn btn-special","","fa fa-times");
$oos->setIsButton(Button::$ICONIC_TEXT);
$av = Button::generateButton("id","Available","Available","","btn btn-success","","fa fa-check");
$av->setIsButton(Button::$ICONIC_TEXT);

$uitable  ->addContentButton("out_of_stock",$av);
$uitable  ->addContentButton("available",$oos);


$template   ->getDBTable()->setOrder("category_id ASC");
$template ->setModalTitle("Menu");

//$template ->setMultipleInput(true);
$template ->getDBTable()->setShowAll(true);
$template ->getDBTable()->addCustomKriteria("subdomain","='".$_POST['merchant_subdomain']."' ");


if($_POST['category']!=""){
    $template ->getDBTable()->addCustomKriteria("category_id","='".$_POST['category']."' ");
}

$category = array();
$modifier = array();
if($template->getDBResponder()->isPreload()){
    require_once "smis-base/class/HelperData.php";
    $kriteria = array("subdomain"=>" ='".$_POST['merchant_subdomain']."'");
    $category = HelperData::getSelector($db,"mm_category","name","id",null,null,null,$kriteria);
    $kriteria = array(" id_child"=>" = 0 ","subdomain"=>" ='".$_POST['merchant_subdomain']."'");
    $modifier = HelperData::getSelector($db,"mm_modifier_group","group_name","id",null,null,null,$kriteria);
}

$uitable  ->addModal("id","hidden","","")
          ->addModal("category_id","select","Category",$category,"n")
          ->addModal("name","text","Name","","n")
          ->addModal("photo","file-single-image","Photo","","n")
          ->addModal("modifier","multiple-checkbox","Modifier",$modifier,"y")
          ->addModal("description","summernote","Description","","y")
          ->addModal("is_single_variant","checkbox","Single Variant","","y")
          ->addModal("subdomain","text","Sub Domain",$_POST['merchant_subdomain'],"y",null,true);
$template ->setModalTitle("Menu");
$template ->addRegulerData("merchant_subdomain",$_POST["merchant_subdomain"]);
$template ->addModuleResource("css","menuman","product-table.css");
$template ->addModuleResource("js","menuman","o_item.js");
$template ->initialize();