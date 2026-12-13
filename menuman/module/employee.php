
<?php 
global $db;
global $user;

require_once "smis-base/class/MasterTemplate.php";
$template = new MasterTemplate($db,"mm_employee","menuman","employee");
$uitable  = $template ->getUITable();
$uitable->setPrintButtonEnable(false);
$uitable->setButtonMode(Button::$ICONIC);

$uitable  ->setTitle("");
$uitable  ->setHeader(array("No.","First Name","Last Name","Username","Password"));
$uitable  ->setDefaultLimitNumber(50);

$template   ->getAdapter()
            ->setUseNumber(true,"No.","back.")
            ->add("First Name","fname")
            ->add("Last Name","lname")
            ->add("Username","username")
            ->add("Password","password");
$uitable  ->addModal("id","hidden","","")
          ->addModal("fname","text","First Name","","n")
          ->addModal("mname","text","Middle Name","")
          ->addModal("lname","text","Last Name","","n")
          ->addModal("password","text","Password","","n")
          ->addModal("status","checkbox","Enable","1")
          ->addModal("username","hidden","","");
$template ->setModalTitle("Employee");
$template ->setMultipleInput(true);
$template ->setAutofocus(true);
$template ->setNextEnter(true);

$template ->getDBTable()->setShowAll(true);
$template ->getUITable()->setFooterVisible(false);
if($template->getDBResponder()->isSave()){
    $template->getDBResponder()->addColumnFixValue("subdomain",$_POST['s_subdomain']);
    require_once "smis-base/class/UserManager.php";
    $ud = UserManager::getInstance($db);
    $ud->setAlwaysUpdateOnAdd(true);
    $uname = $ud->generateUsername($_POST['fname'],$_POST['mname'],$_POST['lname'],$_POST['s_subdomain']);
    $template->getDBResponder()->addColumnFixValue("username",$uname);
    $password = "default";
    $ud->addUser("Restaurant Employee","megapos",$_POST['fname']." ".$_POST['mname']." ".$_POST['lname'],$uname,$password,"-","user","","","","","","");    
    
    if($_POST['status']==0){
        $ud = UserManager::getInstance($db);
        $ud->delUser($_POST['username']);
    }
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
        $uitb->setName("employee");
        $uitb  ->addModal("s_subdomain","select","Resturant",$subx);
        $form = $uitb  ->getModal()->getForm();
        $form->setTitle("Employee");
        echo $form->getHtml();
    }else{
        $hiden = new Hidden("employee_s_subdomain","",getSession("kr-subdomain-login"));
        echo $hiden->getHtml();
    }
}
$template ->addModuleResource("js","menuman","employee.js");
$template ->initialize();