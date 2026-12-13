<?php 
global $db;
require_once "smis-base/class/MasterTemplate.php";
$template = new MasterTemplate($db,"kiosk_owner","kiosk-machine","owner");
$uitable  = $template ->getUITable();
if(isset($_POST['command']) && $_POST['command']=="changer"){   
    require_once "smis-base/class/UserManager.php";
    $ud = UserManager::getInstance($db);
    $ud->resetPassword($_POST['c_username'],$_POST['c_password']);

    $m = new ResponsePackage();
    $m->setAlertContent("Success","Password Successfully Changed","alert-success");
    $m->setAlertVisible(true);
    $m->echoJSON();
    return;
}

if(isset($_POST['command']) && $_POST['command']=="change_password"){
    $dbtable = new DBTable($db,"kiosk_owner");
    $ux = $dbtable->select($_POST['id']);

    $uitable->addModal("c_username","hidden","",$ux->username);
    $uitable->addModal("c_password","password","Password","");
    $uitable->addModal("c_re_type","password","Re Type","");
    
    $btn 	 = new Button("","","Change Password");
    $btn 	 ->setIsButton(Button::$ICONIC)
             ->setIcon("fa fa-save")
             ->setAction("owner.changer()")
             ->setClass("btn-info");
    $f = $uitable->getModal()->getForm()->getHtml();
    $m = new ResponsePackage();
    $m->setWarning(true,"Change Password",$f);
    $m->addWarningButton($btn);
    $m->echoJSON();
    return;
}


if(isset($_POST['command']) && $_POST['command']=="reset"){
    $uname = $template->getDBTable()->select($_POST['id']);
    require_once "smis-base/class/UserManager.php";
    $ud = UserManager::getInstance($db);
    $ud->resetPassword($uname->username,"default");
    $res = new ResponsePackage();
    $res->setAlertContent("Reseted","Password Resetted");
    $res->setAlertVisible(true);
    echo $res->getJSON();
    return;
}

$uitable  ->setReloadButtonEnable(false);
$uitable  ->setPrintButtonEnable(false);
$uitable  ->setHeader(array("No.","User Name","Name","Phone","Email"));
$uitable  ->setTitle("Owner");
$uitable  ->setDefaultLimitNumber(10);

$btn 	 = new Button("","","Reset");
$btn 	 ->setIsButton(Button::$ICONIC_TEXT)
	 	 ->setIcon("fa fa-sync-alt")
	 	 ->setClass("btn-info");
$uitable  ->addContentButton("reset",$btn);   

$btn 	 = new Button("","","Change Password");
$btn 	 ->setIsButton(Button::$ICONIC_TEXT)
	 	 ->setIcon("fa fa-shield-alt")
	 	 ->setClass("btn-info");
$uitable  ->addContentButton("secure",$btn);   

$template->getUITable()  ->addModal("id","hidden","","")
          ->addModal("name","text","Name","","n")
          ->addModal("username","text","Username","","n")
          ->addModal("phone","text","Phone","","n")
          ->addModal("email","text","Email","","n","");
if($template->getDBResponder()->isSave()){
    require_once "smis-base/class/UserManager.php";
    $ud = UserManager::getInstance($db);
    $ud->setAlwaysUpdateOnAdd(true);
    $ud->addUser("Kiosk Owner","kiosk-machine",$_POST['name'],$_POST['username'],'default',$_POST['ir_email'],"user","","","","","","");
}

if($template->getDBResponder()->isDel()){
    $uname = $template->getDBTable()->select($_POST['id']);
    require_once "smis-base/class/UserManager.php";
    $ud = UserManager::getInstance($db);
    $ud->RealDeleteUser($uname->username);
}

$dbtable = $template->getDBTable();
//$dbtable->setPreferredView(true,"ivr_vrestaurant");
$adapter = $template->getAdapter();
$adapter->setUseNumber(true,"No.","back.");
$adapter->add("User Name","username");
$adapter->add("Name","name");
$adapter->add("Phone","phone");
$adapter->add("Email","email");

$template ->setModalComponentSize(Modal::$MEDIUM);
$template ->setModalTitle("Owner");
$template->addDisableOnEdit("username");
$template ->addModuleResource("js","kiosk-machine","owner.js");
$template ->initialize();         