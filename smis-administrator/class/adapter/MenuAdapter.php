<?php 

class MenuAdapter extends ArrayAdapter {
	private $setting;
	private $on_all;
	private $of_all;
	private $btgrup;
    private $authority;
    private $action;
	private $prefix;
	public function __construct($usersetting,$authority,$action="authorization") {
		parent::__construct ();
		$this->authority = $authority;
		$this->setting 	 = $usersetting;
		$this->on_all	 = new Button("","","On All");
		$this->on_all	 ->setClass("btn-primary on-all");
		$this->on_all	 ->setIcon("fa fa-toggle-on");
		$this->on_all	 ->setIsButton(Button::$ICONIC_TEXT);
		$this->of_all	 = new Button("","","Off All");
		$this->of_all	 ->setClass("btn-danger off-all");
		$this->of_all	 ->setIcon("fa fa-toggle-off");
		$this->of_all	 ->setIsButton(Button::$ICONIC_TEXT);
		$this->btgrup	 = new ButtonGroup("","","");
		$this->btgrup	 ->addButton($this->on_all)
                         ->addButton($this->of_all);
        $this->action = $action;
    }
    
	public function setIDPrefix($prefix){
		$this->prefix=$prefix;
	}

	public function getUserSettings($menu, $submenu) {
		return getUserAuthorization ( $this->setting, $menu, $submenu );
	}

	public function getContent($data) {
		$content 	= array ();
		foreach ( $data as $d ) {
			$adapt 	= $this->adapt ( $d );
			if ($adapt != null) {
				$number 			= count ( $content );
				$content [$number] 	= $adapt;
			}
		}
		return $content;
	}

	public function adapt($menu) {
		$menu_name 			= $menu->getName ();
		$menus_component 	= $menu->getComponent ();
		$component 			= array ();
		$first				= true;
		$proto_implement = "";
		foreach ( $menus_component as $slug => $submenu ) {
			$menu_key 		= $submenu->getPage ();
			if($first){
				$this->of_all		->setAction($this->action.".ofall('".$menu_key."')");
				$this->on_all		->setAction($this->action.".onall('".$menu_key."')");
				$component[]		= $this->btgrup->getHTML();
				$first				= false;
			}
			if ($menu_key == "smis-administrator" || $menu_name == null || $menu_name == "" || ($menu_key=="operator" && $this->authority=="user") ){
				return null;
			}
			$submenu_desc 	= $submenu->getDescription ();
			$submenu_name 	= $submenu->getName ();
			$submenu_key 	= $submenu->getAction ();
			$submenu_icon 	= $submenu->getProperty ('icon');
			$proto_implement = $submenu->getProperty ('prototype_implement');
			if ($submenu_name == "" || $submenu_name == null)
				continue;
			$value 			= $this->getUserSettings ( $menu_key, $submenu_key );
			$check 			= new CheckBox ( $this->prefix.$menu_key."_".$submenu_key, "<i class=\"$submenu_icon\"></i> ".$submenu_name, $value );
			$check			->setAtribute ( "menu='" . $menu_key . "' submenu='" . $submenu_key . "' " );
			$component[] 	= "<div class='smis-access-item clear'>" . $check->getHtml () . "<div class='i_desc smis-access-item-desc'>".$submenu_desc."</div></div>";
		}
		$icon = $menu->getProperty("icon");
		$menu_key = str_replace("-","_",$proto_implement==""?$menu_key:$proto_implement);
		$plugins 				= array ();
		$plugins ['Name'] 		= "<i class='$icon'></i> ".ArrayAdapter::format("unslug",$menu_key." <i class='fa fa-chevron-right'></i> ".$menu_name);
		$plugins ['Slug'] 		= ArrayAdapter::format("slug",$menu_key."__".$menu_name);
		$plugins ['Component'] 	= $component;
		return $plugins;
	}
}
