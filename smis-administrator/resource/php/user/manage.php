<?php

global $db;
global $user;
global $wpdb;
require_once "smis-administrator/class/table/ManageUserTable.php";
require_once "smis-base/class/PasswordSecurity.php";

$header	 = array('Name','Username','Email','Authority','Last IP','Last Login',"Last Seen",'Last Change','Foto'/**,"Active" */,"Allow All","Access","Disabled","Module");
$uitable = new ManageUserTable($header ,"Manage User",NULL,true);
$uitable->setName("manage");
$uitable->setControlPosition(Table::$CONTROL_TOP);
$uitable->setAddButtonEnable(true);
if(isset($_POST['command']) && $_POST['command']=="changer"){
	$m = ResponsePackage::getInstance();
	if(!$user || !$user->isAdministrator()){
		$m->setWarning(true,"Not Authorized","Only an administrator can change another user's password.");
		$m->echoJSON();
		return;
	}
	if(!isset($_POST['c_password'],$_POST['c_re_type'],$_POST['c_id']) || $_POST['c_password']==="" || $_POST['c_password']!==$_POST['c_re_type']){
		$m->setWarning(true,"Invalid Password","Enter the same non-empty password twice.");
		$m->echoJSON();
		return;
	}
    $dbtable = new DBTable($db,"smis_adm_user");
	$target_user = $dbtable->select(array("id"=>$_POST['c_id']));
	if($target_user==null){
		$m->setWarning(true,"User Not Found","The selected user no longer exists.");
		$m->echoJSON();
		return;
	}
	try{
		$password_hash = PasswordSecurity::hashForDatabase($wpdb,$_POST['c_password']);
	}catch(RuntimeException $e){
		$m->setWarning(true,"Password Database Update Required","Change <strong>smis_adm_user.password</strong> to <strong>VARCHAR(255)</strong> manually, then try again.");
		$m->echoJSON();
		return;
	}
    $update = array("password"=>$password_hash,"last_change"=>date("Y-m-d H:i:s"));
    $updated = $dbtable->update($update,array("id"=>$_POST['c_id']));
	if(intval($updated)>0){
		User::revokePersistentLogin($_POST['c_id'],true);
		$m->setAlertContent("Success","Password Successfully Changed","alert-success");
		$m->setAlertVisible(true);
	}else{
		$m->setWarning(true,"Failed","Password could not be changed.");
	}
    $m->echoJSON();
    return;
}

if(isset($_POST['command']) && $_POST['command']=="change_password"){
    $dbtable = new DBTable($db,"smis_adm_user");
    $ux = $dbtable->select($_POST['id']);

    $uitable->addModal("c_id","hidden","",$_POST['id']);
    $uitable->addModal("c_username","hidden","",$ux->username);
    $uitable->addModal("c_password","password","Password","");
    $uitable->addModal("c_re_type","password","Re Type","");
    
    $btn 	 = new Button("","","Change Password");
    $btn 	 ->setIsButton(Button::$ICONIC)
             ->setIcon("fa fa-save")
             ->setAction("manage.changer()")
             ->setClass("btn-info");
    $f = $uitable->getModal()->getForm()->getHtml();
    $m = ResponsePackage::getInstance();
    $m->setWarning(true,"Change Password",$f);
    $m->addWarningButton($btn);
    $m->echoJSON();
    return;
}



$btn 	 = new Button("","","Reset");
$btn 	 ->setIsButton(Button::$ICONIC)
	 	 ->setIcon("fa fa-sync-alt")
	 	 ->setClass("btn-info");
$restore  = new Button("","","Restore");
$restore  ->setIsButton(Button::$ICONIC)
		  ->setIcon("fa fa-undo")
		  ->setClass("btn-inverse");
$access  = new Button("","","Access");
$access  ->setIsButton(Button::$ICONIC)
		 ->setIcon("fa fa-key")
		 ->setClass("btn-inverse");

$event_subscribe = new Button("","","Event Subscribe");
$event_subscribe ->setIsButton(Button::$ICONIC)
                 ->setIcon("fa fa-bell")
                 ->setClass("btn-inverse");

$bind_device = new Button("","","Bind Device");
$bind_device ->setIsButton(Button::$ICONIC)
             ->setIcon("fa fa-mobile-alt")
             ->setClass("btn-inverse");

$secure  = new Button("","","Set Password");
$secure  ->setIsButton(Button::$ICONIC)
         ->setIcon("fa fa-shield-alt")
         ->setClass("btn-inverse");

$enabled  = new Button("","","Enable");
$enabled  ->setIsButton(Button::$ICONIC)
         ->setIcon("fa fa-check")
         ->setClass("btn-inverse");

$disabled  = new Button("","","Disable");
$disabled  ->setIsButton(Button::$ICONIC)
         ->setIcon("fa fa-times")
         ->setClass("btn-inverse");

         $uitable ->setMaxContentButton(1,"Action");    

$uitable ->addContentButton("reset",$btn)
		 ->addContentButton("access",$access)
         ->addContentButton("event_subscribe",$event_subscribe)
         ->addContentButton("bind_device",$bind_device)
         ->addContentButton("restore",$restore)
         ->addContentButton("secure",$secure)
         ->addContentButton("enable_user",$enabled)
         ->addContentButton("disable_user",$disabled)
         ;
$uitable ->setReloadButtonEnable(false);
$uitable ->setPrintButtonEnable(false);
$uitable ->setClipboardButtonEnable(false);

/* this is respond when system have to response */
if(isset($_POST['command'])){
	require_once 'smis-administrator/class/adapter/ManageUserAdapter.php';
	require_once 'smis-administrator/class/responder/ManageUserResponder.php';
	$array	 = array('id','realname','username','email','authority','foto',"is_active","patron_id","patron_name","pin","allow_all","user_dashboard","user_home","user_navigator","st_mmode","css","revoke_access");
	if(User::hasNoTimeoutColumn()){
		$array[] = "no_timeout";
	}
	$adapter = new ManageUserAdapter();
	$dbtable = new DBTable($db,"smis_adm_user",$array);
	if($user->getCapability()=="operator"){
		$dbtable ->addCustomKriteria("authority","!='administrator'");
	}
	
    $dbres 	 = new ManageUserResponder($dbtable,$uitable,$adapter);
    $dbres	 ->setAutonomous(getSettings($db,"smis_autonomous_id",""));
    $dbres	 ->setDuplicate(false,"");

    if($dbres->isSave() && $_POST['id']==""){
        $query  = "SELECT id,prop FROM smis_adm_user WHERE username = '".$_POST['username']."' ";
        $dta    = $db->get_row($query);
        if($dta!=null){
            $id = $dta->id;
            $prop = $dta->prop;
            if($prop=='del'){
                $dbres->addColumnFixValue("prop","");
                $dbres->addColumnFixValue("id",$id);
                $dbres ->setExistIncludeDel(true);
            }else{
                $res = ResponsePackage::getInstance();
                $res ->setStatus(ResponsePackage::$STATUS_OK);
                $res ->setWarning(true,"Username Exist","Unfortunately This (".$_POST['username'].") username already used , Please Choose Another username ");
                echo $res->getJSON();
                return;
            }
        }
    }
	$data 	 = $dbres->command($_POST['command']);
    if($_POST['command']=="list"){
		$dbtable ->setDelete(true);
		$dbtable ->setRealDelete(true);
	}
    $dbres	 ->setAutonomous(getSettings($db,"smis_autonomous_id",""));
	if($_POST['command']=="save" && $_POST['id']==""){
		$dbres->addColumnFixValue("st_mmode","sidebar");
	}
	echo json_encode($data);
	return;
}

/* This is Modal Form and used for add and edit the table */
$author  = new OptionBuilder();
$author  ->add("User","user")
		 ->add("Operator","operator");
if($user->getCapability()=="administrator"){
	$author ->add("Administrator","administrator");
}

$dbtable = new DBTable($db,"smis_adm_patron");
$dbtable ->setShowAll(true);
$data = $dbtable ->view("","0");
$list = $data['data'];
$login = new OptionBuilder();
$login ->add("","","1");
foreach($list as $u){
    $login ->add($u->name,$u->id);
}

$home    = new OptionBuilder();
$home ->add("","",$chome==""?"1":"0");

$nav      = new OptionBuilder();
$nav ->add("","",$cnavigator==""?"1":"0");

$dashboard  = new OptionBuilder();
$dashboard ->add("","",$cdashboard==""?"1":"0");

$list_bg 		 = getAllFileInDir ( "smis-theme/" );
$option_css		 = new OptionBuilder();
foreach ( $list_bg as $slug ) {
	$option_css->add($slug,$slug,0,"Original");
}

$list = getListActivePlugins(false);
foreach($list as $name=>$link){
    if(file_exists($link."/home.php")){
        $home ->add($name,$link,$chome==$link?"1":"0");    
    }
    if(file_exists($link."/navigator.php")){
        $nav ->add($name,$link,$cnavigator==$link?"1":"0");    
    }
    if(file_exists($link."/dashboard.php")){
        $dashboard ->add($name,$link,$cdashboard==$link?"1":"0");    
    }
    
    if(file_exists($link."/styles.css")){
        $option_css ->add($name."-styles",$link,0,"Module");    
    }

    if(file_exists($link."/resource/css/styles.css")){
        $option_css ->add($name."-styles",$link,$current_css==$link?"1":"0","Module");    
    }

    $flist = getAllFileInDir($link."/resource/css/");
	foreach($flist as $f){
		if($f!="styles.css" && strpos($f,"styles-")!==false){
			$nm = str_replace("styles-","",$f);
			$nm = str_replace(".css","",$nm);
			$option_css ->add($name."/".$nm."-styles",$link."/".$nm,$current_css==$link."/".$nm?"1":"0","Module");
		}
	}
}


$opsi_mmode		 = new OptionBuilder();
$opsi_mmode		 ->add("Multiple Menu","multiple")
				 ->add("Single Menu","single")
				 ->add("Single Menu > 5","single_5")
				 ->add("Single Menu > 6","single_6")
				 ->add("Single Menu > 7","single_7")
				 ->add("Single Menu > 8","single_8")
				 ->add("Sidebar Menu","sidebar")
                 ->add("Bottom Menu","bottom")
                 ->add("Compact Menu","compact")
				 ->add("No Menu","nomenu");

$uitable ->addModal("id","hidden","","")
		 ->addModal("realname","text","Name","")
		 ->addModal("revoke_access","checkbox","Disable","")
		 ->addModal("username","text","Username","")
		 ->addModal("email","text","Email","")
		 ->addModal("authority","select","Authority",$author->getContent())
         ->addModal("foto","file-single-image","Photo","")
         ->addModal("patron_id","select","Access",$login->getContent())
         ->addModal("allow_all","checkbox","Allow All","")
         ->addModal("pin","text","PIN","");

if($user->isAdministrator()){
	$uitable ->addModal("","label","User Interface","");
	if(User::hasNoTimeoutColumn()){
		$uitable->addModal("no_timeout","checkbox","No Login Timeout","");
	}
	$uitable ->addModal("css","select","Theme",$option_css->getContent())
            ->addModal("user_dashboard","select","Dashboard",$dashboard->getContent())
            ->addModal("user_home","select","Home",$home->getContent())
            ->addModal("user_navigator","select","Navigator",$nav->getContent())
            ->addModal("st_mmode","select","Mode",$opsi_mmode->getContent());
}

$modal   = $uitable->getModal();
$modal   ->setTitle("User");

$pendingBindCount = 0;
if (!isset($_POST['command']) && $user != null && ($user->isAdministrator() || $user->getCapability() === "operator")) {
    require_once "smis-administrator/class/DeviceBindRequestManager.php";
    $bindReqManager = new DeviceBindRequestManager($db);
    $pendingBindCount = $bindReqManager->countPendingRequests();
}

if ($pendingBindCount > 0) {
    echo "<div id='manage_pending_bind_banner' class='alert alert-warning' style='display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:12px;'>
        <span><i class='fa fa-mobile-alt'></i> <strong><span id='manage_pending_bind_banner_count'>" . intval($pendingBindCount) . "</span> new device bind request(s)</strong> waiting for approval.</span>
        <button type='button' class='btn btn-sm btn-primary' onclick=\"activeTab('#binddevicetabs'); if(typeof smisLoadPendingBindRequests==='function'){ smisLoadPendingBindRequests(); }\">
            <i class='fa fa-link'></i> Open Bind Device Requests
        </button>
    </div>";
}

echo $uitable ->getHtml();
echo $modal	  ->getHtml();
echo addJS  ("framework/smis/js/table_action.js");
echo addJS  ("administrator/resource/js/module/manage.js");
echo "<script type='text/javascript'>
$(document).ready(function(){
    var fnEventSub = function(id){
        activeTab('#eventsubscribetabs');
        if (typeof event_subscribe_user !== 'undefined' && event_subscribe_user) {
            event_subscribe_user.select(id);
        }
    };
    var fnBindDevice = function(id){
        activeTab('#binddevicetabs');
        if (typeof bind_device_user !== 'undefined' && bind_device_user) {
            bind_device_user.select(id);
        }
    };
    if (typeof TableAction !== 'undefined') {
        TableAction.prototype.event_subscribe = fnEventSub;
        TableAction.prototype.bind_device = fnBindDevice;
    }
    if (typeof ManageAction !== 'undefined') {
        ManageAction.prototype.event_subscribe = fnEventSub;
        ManageAction.prototype.bind_device = fnBindDevice;
    }
    if (typeof manage !== 'undefined' && manage) {
        manage.event_subscribe = fnEventSub;
        manage.bind_device = fnBindDevice;
    }
    if (window.smisOpenBindDeviceTabOnLoad) {
        window.smisOpenBindDeviceTabOnLoad = false;
        activeTab('#binddevicetabs');
        if (typeof smisLoadPendingBindRequests === 'function') {
            smisLoadPendingBindRequests();
        }
    }
});
</script>";
echo addCSS ("administrator/resource/css/manage.css");
