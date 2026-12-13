<?php 
	
    require_once 'smis-base/functions/smis-libs-function-base.php';
    require_once "smis-base/class/UserManager.php";
	$token = $_GET['pass-reset'];

    $um  = UserManager::getInstance($db);
    $check = $um->checkToken($token);
    $modal=new Modal("smis-login","","Reset Password");
    $modal->setAlwaysShow(true);
	$logo=getLogo();
    $modal->addHTML("<div id='smis_logo' ><img src='".$logo."'></div>","before");

    if($check==1){
        $token=new Hidden("token","token",$_GET['pass-reset']);
        $pass1 = new Password("one-password","one-password","");
        $pass1->addAtribute("placeholder","Type New Password");
    
        $pass2=new Password("new-password","new-password","");
        $pass2->addAtribute("placeholder","Re Type New Password");
    
        $modal->addElement("",$pass1);
        $modal->addElement("",$pass2);
        $modal->addElement("",$token);
        
        $front_button = new Button("fp-do-reset", "", " Save");
        $front_button->setIcon("fa fa-save");
        $front_button->addClass("btn btn-primary btn-right");
        $front_button->setAction("save_new_password()");
        $front_button->setIsButton(Button::$ICONIC_TEXT);
        $modal->addFooter($front_button);
    
    }else if($check==0){
        $modal->addElement("",new Html("","","Your Reset Token did not found, please back to login screen and try again, make sure you click on correct link"));
    }else if($check==-1){
        $modal->addElement("",new Html("","","Your Token have been expired, please try back on login screen and make sure you click correct link"));
    }
    $log_in=new Button("back-to-login", "", " Login");
    $log_in->setIcon("fa fa-arrow-left");
    $log_in->addClass("btn btn-primary btn-left");
    $log_in->setAction("javascript:;");
    $log_in->addAtribute("href",get_base_url()."index.php?smis-frontpage=0");
    $log_in->addAtribute("target","_self");
    $log_in->setIsButton(Button::$ICONIC_TEXT);
    $modal->addFooter($log_in);


	
    $res="<div id='body'>";
    
    if(getUserDevice()=="phone"){
        $modal->addHTML($log_in->getHtml(),"after");
        $modal->clearFooter();
    }
    $res.= $modal->getHtml();

	$res.= addJS("framework/smis/js/table_action.js");
	$login_fp = getSettings($db,"smis-frontpage-login","");
	$result = "";
    $res.= addCSS("base/css/smis-login-page-no-frontpage.css");
	$res.= addJS("base/js/smis-login-page.js");
	$res.= addJS("base/js/smis-base-android.js");
	$res.="</div>";
	$res.="<div class='login-page-custom'>".$result."</div>";
	echo $res;