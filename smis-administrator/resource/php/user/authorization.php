<?php
global $db;

if(isset($_POST['super_command'])&& $_POST['super_command']=="user"){
	$header=array('Name','Username',"Authority");
	$dbtable=new DBTable($db, "smis_adm_user");
	$dbtable->addCustomKriteria("module","=''");
	$dktable = new Table($header, "", NULL, true);
	$dktable->setName("user");
	$dktable->setModel(Table::$SELECT);
	$dktable->setControlPosition(Table::$CONTROL_TOP);
	$dktable->setLimitationVisible(false);
	$dktable->setPaginationVisible(false);
	$dkadapter = new SimpleAdapter();
	$dkadapter->add("Name", "realname");
	$dkadapter->add("Username", "username");
	$dkadapter->add("Authority", "authority");
	$user= new DBResponder($dbtable, $dktable, $dkadapter, "dokter");
	
	$super = new SuperCommand();
	$super->addResponder("user", $user);
	$init = $super->initialize();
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
		$userid 		= $_POST['userid'];
		$user 			= new User();
		$user			->loadUser($userid);
		$settings 		= $user->getMenu();
		$menus 			= $NAVIGATOR->getMenus();

		require_once 'smis-administrator/class/adapter/MenuAdapter.php';
		$menuadapter 	= new MenuAdapter($settings,$user->getCapability());
		$content 		= $menuadapter->getContent($menus);
		$accordion 		= new Tabulator("authorization_permission", "smis-access-card-grid", Tabulator::$ACCORDION);
		foreach($content as $nama => $isi){
			$component 	= $isi['Component'];
			$result 	= "";
			foreach($component as $one_tick){
			   $result .= $one_tick;
			}
			$accordion  ->add("user_authorize_".$isi['Slug'], $isi['Name'], $result, Tabulator::$TYPE_HTML);
		}
		echo $accordion	->getHtml();
	} else if($_POST['command']== 'save'){
		$userid 		= $_POST['userid'];
		$menu 			= $_POST['menu'];
		$submenu 		= $_POST['submenu'];
		$value 			= $_POST['value'];
		$save_user 		= new User();
        $save_user		->setAutonomous(getSettings($db,"smis_autonomous_id",""));
		$save_user		->loadUser($userid);
		$settings 		= $save_user->getMenu();
		$saved_settings = addUserAuthorization($settings, $menu, $submenu, $value);
		$json_settings 	= json_encode($saved_settings);
		$save_user		->save("menu", $json_settings);
		$pack 			= ResponsePackage::getInstance();
		$pack			->setStatus(ResponsePackage::$STATUS_OK);
		$pack			->setAlertVisible(false);
		$pack			->setAlertContent("Settings Saved", "Menu $menu, Submenu $submenu and value $value Has Been Saved", ResponsePackage::$TIPE_INFO);
		$data			= $pack->getPackage();
		$data['t']		= $settings;
		echo json_encode($data);
	} else if($_POST['command']== 'save_all'){
		$userid 		= $_POST['userid'];
		$menu 			= $_POST['menu'];
		$value 			= isset($_POST['value']) && intval($_POST['value']) === 1 ? 1 : 0;
		$submenus 		= isset($_POST['submenus']) && is_array($_POST['submenus']) ? $_POST['submenus'] : array();
		$save_user 		= new User();
		$save_user		->setAutonomous(getSettings($db,"smis_autonomous_id",""));
		$save_user		->loadUser($userid);
		$settings 		= $save_user->getMenu();
		if (!is_array($settings)) {
			$settings = array();
		}
		if (!isset($settings[$menu])) {
			$settings[$menu] = array();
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
			$settings[$menu][$sub] = $value;
		}
		$json_settings 	= json_encode($settings);
		$save_user		->save("menu", $json_settings);
		$pack 			= ResponsePackage::getInstance();
		$pack			->setStatus(ResponsePackage::$STATUS_OK);
		$pack			->setAlertVisible(false);
		$pack			->setAlertContent("Settings Saved", "All submenus in $menu set to $value", ResponsePackage::$TIPE_INFO);
		$data			= $pack->getPackage();
		$data['t']		= $settings;
		echo json_encode($data);
	}
	return;
}

$select = new Button('authorityshow', 'show', 'show');
$select->setClass("btn-primary");
$select->setAction("authorization.chooser('authority','username','user',user)");
$select->setIcon("fa fa-check");
$select->setIsButton(Button::$ICONIC);
$uitable=new Table(array());
$uitable->setName("authorization");
$uitable->addModal("id", "hidden", "", "")
		->addModal("nama","text", "Name", "")
		->addModal("username", "text", "Username", "")
		->addModal("authority", "text", "Authority", "");
$form=$uitable->getModal()->getForm();
$form->addElement("", $select);

echo $form->getHtml();
echo "<div id='clearer' class='clear'></div>";
echo "<div id='table_content' class='well'>";
echo "</div>";
echo addCSS("framework/bootstrap/css/bootstrap-switch.css");
echo addJS("framework/bootstrap/js/bootstrap-switch.js");
echo addJS("framework/smis/js/table_action.js");
echo addJS("administrator/resource/js/module/authorization.js");
echo addCSS("administrator/resource/css/authorization.css");
?>
