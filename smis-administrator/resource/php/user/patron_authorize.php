<?php
global $db;
if(isset($_POST['super_command'])&& $_POST['super_command']=="patron_user"){
	$header    = array('No.','Name');
	$dbtable   = new DBTable($db, "smis_adm_patron");
	$dktable   = new Table($header, "", NULL, true);
	$dktable   ->setName("patron_user");
	$dktable   ->setModel(Table::$SELECT);
    $dkadapter = new SimpleAdapter();
    $dkadapter ->setUseNumber(true,"No.","back.");
	$dkadapter ->add("Name", "name");
	$user      = new DBResponder($dbtable, $dktable, $dkadapter);
	
	$super = new SuperCommand();
	$super ->addResponder("patron_user", $user);
	$init  = $super->initialize();
	if($init != null){
		echo $init;
		return;
	}
}

if(isset($_POST['command'])){
	require_once "smis-framework/smis/ui/composite/Navigator.php";
	require_once "smis-framework/smis/ui/composite/Menu.php";
	require_once "smis-framework/smis/api/Plugin.php";
	require_once "smis-framework/smis/log/User.php";
	require_once "smis-base/php/smis-base.php";
	global $NAVIGATOR;
	if($_POST['command']== 'show'){
		$patron_userid 	= $_POST['patron_userid'];
        
        $dbtable        = new DBTable($db,"smis_adm_patron");
        $grup_user      = $dbtable ->select($patron_userid);
        
		$settings 		= json_decode($grup_user->menu,true);
        $menus 			= $NAVIGATOR->getMenus();
		require_once 'smis-administrator/class/adapter/MenuAdapter.php';
		$menuadapter 	= new MenuAdapter($settings,"","patron_authorize");
		$menuadapter ->setIDPrefix("patron_");
		$content 		= $menuadapter->getContent($menus);
		$accordion 		= new Tabulator("patron_authorize_permission", "smis-access-card-grid", Tabulator::$ACCORDION);
		foreach($content as $nama => $isi){
			$component 	= $isi['Component'];
			$result 	= "";
			foreach($component as $one_tick){
			   $result .= $one_tick;
			}
			$accordion  ->add("patron_authorize_".$isi['Slug'], $isi['Name'], $result, Tabulator::$TYPE_HTML);
		}
		echo $accordion	->getHtml();
	} else if($_POST['command']== 'save'){
        $patron_userid    = $_POST['patron_userid'];
		$menu 			= $_POST['menu'];
		$submenu 		= $_POST['submenu'];
        $value 			= $_POST['value'];
        
        $dbtable        = new DBTable($db,"smis_adm_patron");
        $grup_user      = $dbtable ->select($patron_userid);
        
        $current_menus  = json_decode($grup_user->menu,true);
        $saved_settings = addUserAuthorization($current_menus, $menu, $submenu, $value);
        
		$json_settings 	= json_encode($saved_settings);
        $dbtable        ->update(array("menu"=>$json_settings),array("id"=>$_POST['patron_userid']));
        
		$pack 			= ResponsePackage::getInstance();
		$pack			->setStatus(ResponsePackage::$STATUS_OK);
		$pack			->setAlertVisible(false);
		$pack			->setAlertContent("Settings Saved", "Menu $menu, Submenu $submenu and value $value Has Been Saved", ResponsePackage::$TIPE_INFO);
		$data			= $pack->getPackage();
		$data['t']		= $settings;
		echo json_encode($data);
	} else if($_POST['command']== 'save_all'){
		$patron_userid  = $_POST['patron_userid'];
		$menu 			= $_POST['menu'];
		$value 			= isset($_POST['value']) && intval($_POST['value']) === 1 ? 1 : 0;
		$submenus 		= isset($_POST['submenus']) && is_array($_POST['submenus']) ? $_POST['submenus'] : array();
		
		$dbtable        = new DBTable($db,"smis_adm_patron");
		$grup_user      = $dbtable ->select($patron_userid);
		
		$current_menus  = json_decode($grup_user->menu,true);
		if (!is_array($current_menus)) {
			$current_menus = array();
		}
		if (!isset($current_menus[$menu])) {
			$current_menus[$menu] = array();
		}
		if (empty($submenus)) {
			global $NAVIGATOR;
			$allMenus = $NAVIGATOR->getMenus();
			if (isset($allMenus[$menu])) {
				$mObj = $allMenus[$menu];
				if (method_exists($mObj, 'getComponent')) {
					$comps = $mObj->getComponent();
					if (is_array($comps)) {
						foreach ($comps as $c) {
							$act = is_object($c) && method_exists($c, 'getAction') ? $c->getAction() : "";
							if ($act !== "") $submenus[] = $act;
						}
					}
				}
			}
		}
		foreach ($submenus as $sub) {
			$current_menus[$menu][$sub] = $value;
		}
		
		$json_settings 	= json_encode($current_menus);
		$dbtable        ->update(array("menu"=>$json_settings),array("id"=>$_POST['patron_userid']));
		
		$pack 			= ResponsePackage::getInstance();
		$pack			->setStatus(ResponsePackage::$STATUS_OK);
		$pack			->setAlertVisible(false);
		$pack			->setAlertContent("Settings Saved", "All submenus in $menu set to $value", ResponsePackage::$TIPE_INFO);
		$data			= $pack->getPackage();
		$data['t']		= $current_menus;
		echo json_encode($data);
	}
	return;
}

$select = new Button('authorityshow', 'show', 'show');
$select ->setClass("btn-primary");
$select ->setAction("patron_authorize.chooser('patron_authorize','name','patron_user',patron_user,'Patron')");
$select ->setIcon("fa fa-check");
$select ->setIsButton(Button::$ICONIC);

$goToEvents = new Button('gotoeventsubscribe', 'events', 'Event Subscribe');
$goToEvents ->setClass("btn-info");
$goToEvents ->setAction("if($('#patron_authorize_id').val() != ''){ activeTab('#patron_event_subscribe'); patron_event_user.select($('#patron_authorize_id').val()); } else { activeTab('#patron_event_subscribe'); }");
$goToEvents ->setIcon("fa fa-bell");
$goToEvents ->setIsButton(Button::$ICONIC_TEXT);

$uitable = new Table(array());
$uitable ->setName("patron_authorize");
$uitable ->addModal("id", "hidden", "", "")
		 ->addModal("is_predefined", "hidden", "", "")
		 ->addModal("name","text", "Name", "");
$form   = $uitable->getModal()->getForm();
$form   ->addElement("", $select);
$form   ->addElement("", $goToEvents);

echo $form->getHtml();
echo "<div id='clearer' class='clear'></div>";
echo "<div id='table_content_patron' class='well'></div>";
echo addCSS ("framework/bootstrap/css/bootstrap-switch.css");
echo addJS  ("framework/bootstrap/js/bootstrap-switch.js");
echo addJS  ("framework/smis/js/table_action.js");
echo addJS  ("administrator/resource/js/module/patron_authorize.js?v=" . time());
echo addCSS ("administrator/resource/css/patron_authorize.css");
