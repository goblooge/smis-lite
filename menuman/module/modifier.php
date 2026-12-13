<?php 
global $db;
global $user;
// print_r($user);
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

$current = null;
require_once "menuman/function/get_current_restaurant.php";
$current = get_current_restaurant();
if(!isset($_POST['command']) ){
    if($current==null || $current==""){
        echo "Please Make Merchant First and Set it as Single Mode";
        return;
    }

    $hiden = new Hidden("modifier_s_subdomain","",$current);
    echo $hiden->getHtml();
}

require_once "smis-base/class/MasterTemplate.php";
require_once "menuman/class/adapter/ModifierListAdapter.php";
require_once "menuman/class/responder/ModifierListResponder.php";
$master = new MasterTemplate($db,"mm_modifier_group","menuman","modifier");
$adaterp = new ModifierListAdapter();
$dbres = new ModifierListResponder($master->getDBTable(),$master->getUITable(),$adaterp);
$master->setDBResponder($dbres);
$master->setAdapter($adaterp);
$subx = array();
if($master->getDBResponder()->isPreload()){
    require_once "smis-base/class/HelperData.php";
    if($user->isAdministrator()){
        $cur_domain = getSession("kr-current-item-subdomain");
        $subx = HelperData::getSelector($db,"mm_owner","subdomain","subdomain",$cur_domain,null,null);       
    }
}



$uitable  = $master ->getUITable();
$uitable->setTitle("Modifier");
$uitable->setPrintButtonEnable(false);
$uitable->setReloadButtonEnable(false);
$master ->getDBTable()->setOrder(" order_number ASC ",true);
$uitable  ->setHeader(array("No.","Name","Description","Type","Qty","Voice"));
$uitable  ->setDefaultLimitNumber(50);
$master   ->getAdapter()
            ->add("No.","order_number","back.")
            ->add("Name","group_name")
            ->add("Description","description")
            ->add("Type","is_multiple","trivial_1_Multiple_<strong>Single</strong>")
            ->add("Qty","is_quantity","trivial_1_Yes_No")
            ->add("Voice","mod_voice","file-audio-play");
// $uitable  ->addModal("id","hidden","","")
//           ->addModal("group_name","text","Name","","n")
//           ->addModal("description","textarea","Description","","n")
//           ->addModal("is_multiple","checkbox","Multiple","","y")
//           ->addModal("order_number","text","Order Number","","y")
//           ->addModal("is_quantity","checkbox","Has Quantity","")
//           ->addModal("mod_voice","file-single-audio","Voice","");

$master ->setModalTitle("Modifier");

$master ->setAutofocus(true);
$master ->addModuleResource("js","menuman","jquery-ui.js");
$master ->addResource("js","menuman/resource/js/modifier.js");
$master ->addResource("css","menuman/resource/css/modifier.css");
$master ->getDBTable()->addCustomKriteria(" id_child","=0 ");
$master ->getDBTable()->addCustomKriteria(" is_depth","=0 ");
$master ->getDBTable()->setShowAll(true);
$master ->getUITable()->setFooterVisible(false);
$master ->getUITable()->setButtonMode(Button::$ICONIC);

if(isset($_POST['s_subdomain']) && $_POST['s_subdomain']!=""){
    setSession("kr-current-item-subdomain",$_POST['s_subdomain']);
    $adaterp->setModifier($db,$_POST['s_subdomain']);
}

if(getUserDevice()!="phone"){
    $but = new Button("","","");
    $but->addClass("btn btn-primary handle");
    $but->setIcon("fas fa-arrows-alt-v");
    $but->setIsButton(Button::$ICONIC);
    $master ->getUITable()->addContentButton("",$but);    
}else{
    $uitable  ->setHeader(array("Name","Description","Type"));
}

// if($user->isAdministrator()){
//     $b = ButtonGroup::generateButton("","","Detail","","btn-special","","fa fa-list");
//     $uitable ->addContentButton("detail",$b);
// }

if($master->getDBResponder()->isSave()){
    $master->getDBResponder()->addColumnFixValue("last_edit",date("Y-m-d H:i:s"));
    $master->getDBResponder()->addColumnFixValue("last_operator",$user->getUsername());
    $master->getDBResponder()->addColumnFixValue("last_edit",$user->get_client_ip());
}

if($master->getDBResponder()->isSave() || $master->getDBResponder()->isDel()){
    setSettings($db,"kr-last-edit",date("Y-m-d H:i:s"));
}

$master ->setAutoReload(false);
$master ->initialize();




if($master->getDBResponder()->isPreload() || $master->getDBResponder()->isSave() || $master->getDBResponder()->isDel()){
    $query = "SELECT id FROM mm_modifier_group WHERE prop!='del' ";
    $res = $db->get_result($query);
    $cat = array();
    foreach($res as $x){
        $cat[] = $x->id;
    }

    $btable = new DBTable($db,"mm_owner");
    $btable->update(array("modifier"=>implode(",",$cat)),array("subdomain"=>$current));
}

/**adding to delete the child on mm_modifier 
if($master->getDBResponder()->isDel()){
     $query = "UPDATE mm_modifier set prop='del' WHERE GROUP id = '".$_POST['']."' ";
     $db->query($query);
}
*/