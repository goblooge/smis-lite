
<?php 
global $db;
global $user;
$dbtable = new DBTable($db,"mm_category");
$current = null;
if(!isset($_POST['command']) ){
    require_once "menuman/function/get_current_restaurant.php";
    $current = get_current_restaurant();
    if($current==null  || $current==""){
        echo "Please Make Merchant First and Set it as Single Mode";
        return;
    }
    $hiden = new Hidden("category_s_subdomain","",$current);
    echo $hiden->getHtml();
}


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
require_once "menuman/class/adapter/CategoryListAdapter.php";
require_once "menuman/class/responder/CategoryListResponder.php";

$template = new MasterTemplate($db,"mm_category","menuman","category");
require_once "menuman/function/get_current_restaurant.php";
$current = get_current_restaurant();
if($template->getDBResponder()->isSave()){
    $template->getDBResponder()->addColumnFixValue("subdomain",$current);
}

$adaterp = new CategoryListAdapter();
$dbres = new CategoryListResponder($template->getDBTable(),$template->getUITable(),$adaterp);
$template->setAdapter($adaterp);
$template->setDBResponder($dbres);

$uitable  = $template ->getUITable();
$uitable->setPrintButtonEnable(false);
$uitable->setReloadButtonEnable(false);
$uitable->setButtonMode(Button::$ICONIC);

if(isset($_POST['s_subdomain']) && $_POST['s_subdomain']!=""){
    setSession("kr-current-item-subdomain",$_POST['s_subdomain']);
    $adaterp->setModifier($db,$_POST['s_subdomain']);
}

$uitable  ->setHeader(array("No.","Name","Photo"));
if(getUserDevice()=="phone"){
    $uitable  ->setHeader(array("Name","Photo"));
}

$subx = array();
$modifier = array();
if($template->getDBResponder()->isPreload()){
    require_once "smis-base/class/HelperData.php";
    if($user->isAdministrator()){
        $subx = HelperData::getSelector($db,"mm_owner","subdomain","subdomain", getSession("kr-current-item-subdomain",$_POST['s_subdomain']),null,null);       
    }else{
        $template->getUITable()->setAddButtonEnable(false);
    }

    $modifier = HelperData::getSelector($db,"mm_modifier_group","group_name","id");       
}
// $cat = array(
//     "id"=>"",
//     "order_number"=>""
// );
$order_number = 0;
$id = $_POST['id'];
if($id!="" && $id!="0"){
    $x = $dbtable->select($id);
    $order_number = $x->order_number;    
}else{
    $query = "SELECT * FROM mm_category WHERE prop!='del' order by order_number desc";
    $last_category = $db->get_row($query);
    $order_number = intval($last_category->order_number)+1;
}
// print_r($order_number);
// print_r($id);
$uitable  ->setTitle("Category");
$uitable  ->setDefaultLimitNumber(50);
$template   ->getAdapter()
            ->setUseNumber(true,"No.","back.")
            ->add("Name","name")
            ->add("Photo","photo","image-single-class-noclick-dmage");
$uitable  ->addModal("id","hidden","","")
          ->addModal("order_number","hidden","",$order_number)
          ->addModal("name","text","Name","","n")
          ->addModal("show_desc","checkbox","Show Description on Receipt")
          ->addModal("photo","file-single-image","Photo","","n")
          ->addModal("modifier_used","multiple-checkbox","Modifier",$modifier);

$template ->setModalTitle("Category");
$template ->setMultipleInput(true);
$template ->setAutofocus(true);
$template ->setNextEnter(true);

$uitable ->setMaxContentButton(100,"Action");
// if($user->isAdministrator()){
    // $b = ButtonGroup::generateButton("","","Move To","","btn-warning","","fa fa-exchange-alt");
    // $uitable ->addContentButton("move_to",$b);

    //$b = ButtonGroup::generateButton("","","Restaurant","","btn-special","","fa fa-store");
    //$uitable ->addContentButton("detail",$b);
    // $b = ButtonGroup::generateButton("","","Item","","btn-warning","","fa fa-list-alt");
    // $uitable ->addContentButton("all_item",$b);
// }

if(getUserDevice()!="phone"){
    $but = new Button("","","");
    $but->addClass("btn btn-primary handle");
    $but->setIcon("fas fa-arrows-alt-v");
    $but->setIsButton(Button::$ICONIC);
    $template ->getUITable()->addContentButton("",$but);    
}

$template->addModuleResource("js","menuman","switching.js");
$template ->addModuleResource("js","menuman","jquery-ui.js");
$template ->addModuleResource("js","menuman","category.js");
$template ->addModuleResource("css","menuman","category.css");
$template ->getDBTable()->setShowAll(true);
$template ->getDBTable()->setOrder("order_number ASC");
$template ->getUITable()->setFooterVisible(false);


/*

if($template->getDBResponder()->isPreload() && $user->isAdministrator()){
    if($user->isAdministrator()){
        $uitb = new Table();
        $uitb->setName("category");
        $uitb  ->addModal("s_subdomain","select","Restaurant",$subx);
        $form = $uitb  ->getModal()->getForm();
        $form->setTitle("Category");
        echo $form->getHtml();
    }else{
        $hiden = new Hidden("category_s_subdomain","",getSession("kr-subdomain-login"));
        echo $hiden->getHtml();
    }
}*/

if($template->getDBResponder()->isSave()){
    $template->getDBResponder()->addColumnFixValue("last_edit",date("Y-m-d H:i:s"));
    $template->getDBResponder()->addColumnFixValue("last_operator",$user->getUsername());
    $template->getDBResponder()->addColumnFixValue("last_edit",$user->get_client_ip());
    $id = $_POST['id'];
    $modifier_used = $_POST['modifier_used'];
    $dbt = new DBTable($db,"mm_item");    
    $dbt->update(array("modifier"=>json_encode($modifier_used)),array("category_id"=>$id));
   
}

if($template->getDBResponder()->isSave() || $template->getDBResponder()->isDel()){
    setSettings($db,"kr-last-edit",date("Y-m-d H:i:s"));
    if($template->getDBResponder()->isDel()){
        $dbt = new DBTable($db,"mm_item");    
        $dbt->update(array("prop"=>"del"),array("category_id"=>$id));
    }
}


$template ->initialize();

if($template->getDBResponder()->isPreload() || $template->getDBResponder()->isSave() || $template->getDBResponder()->isDel()){
   
    
    $query = "SELECT id FROM mm_category WHERE prop!='del' ";
    $res = $db->get_result($query);
    $cat = array();
    foreach($res as $x){
        $cat[] = $x->id;
    }

    $btable = new DBTable($db,"mm_owner");
    $btable->update(array("category"=>implode(",",$cat)),array("subdomain"=>$current));
}