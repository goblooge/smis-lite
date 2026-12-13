
<?php 
global $db;
global $user;

require_once "smis-base/class/MasterTemplate.php";
$template = new MasterTemplate($db,"mm_milleage","menuman","milleage");
$uitable  = $template ->getUITable();
$uitable->setPrintButtonEnable(false);
$uitable->setButtonMode(Button::$ICONIC);

$uitable  ->setTitle("");
$uitable  ->setHeader(array("No.","Mill","Price"));
$uitable  ->setDefaultLimitNumber(50);

$template   ->getAdapter()
            ->setUseNumber(true,"No.","back.")
            ->add("Restaurant","subdomain")
            ->add("Mill","mill","back Mill")
            ->add("Price","price","money");
$uitable  ->addModal("id","hidden","","")
          ->addModal("mill","text","Mill","","n")
          ->addModal("price","money","Price","","n");

$template ->setModalTitle("Milleage");
$template ->setMultipleInput(true);
$template ->setAutofocus(true);
$template ->setNextEnter(true);

$template ->getDBTable()->setShowAll(true);
$template ->getDBTable()->setOrder("mill ASC");
$template ->getUITable()->setFooterVisible(false);
if($template->getDBResponder()->isSave()){
    $template->getDBResponder()->addColumnFixValue("subdomain",$_POST['s_subdomain']);
}
if(isset($_POST['s_subdomain']) && $_POST['s_subdomain']!=""){
    setSession("kr-current-item-subdomain",$_POST['s_subdomain']);
    $template ->getDBTable()->addCustomKriteria(" subdomain "," ='".$_POST['s_subdomain']."' ");
}
$template->addRegulerData("s_subdomain","s_subdomain","id-value");

if($template->getDBResponder()->isPreload() && $user->isAdministrator()){
    if($user->isAdministrator()){
        require_once "smis-base/class/HelperData.php";
        $subx = HelperData::getSelector($db,"mm_owner","subdomain","subdomain", getSession("kr-current-item-subdomain",$_POST['s_subdomain']),null,null);   
        $uitb = new Table();
        $uitb->setName("milleage");
        $uitb  ->addModal("s_subdomain","select","Resturant",$subx);
        $form = $uitb  ->getModal()->getForm();
        $form->setTitle("Milleage");
        echo $form->getHtml();
    }else{
        $hiden = new Hidden("milleage_s_subdomain","",getSession("kr-subdomain-login"));
        echo $hiden->getHtml();
    }
}
$template ->addModuleResource("js","menuman","milleage.js");
$template ->initialize();