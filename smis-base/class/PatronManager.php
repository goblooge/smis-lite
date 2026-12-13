<?php 

class PatronManager{
    private static $manager;
    private static $colChecked = false;
    private $ptable;
    private $current_access;
    private $current_subscribe;
    private $st_mmode;
    private $css;
    private $user_dashboard;
    private $user_navigator;
    private $user_home;

    public static $MENU_NOMENU = "nomenu";
    public static $MENU_MULTIPLE = "multiple";
    public static $MENU_SINGLE = "single";
    public static $MENU_SINGLE_5 = "single_5";
    public static $MENU_SINGLE_6 = "single_6";
    public static $MENU_SINGLE_7 = "single_7";
    public static $MENU_SINGLE_8 = "single_8";
    public static $MENU_SIDEBAR = "sidebar";
    public static $MENU_BOTTOM = "bottom";
    public static $MENU_COMPACT = "compact";
    
    private function __construct(Database $db){
        $this->ptable = new DBTable($db,"smis_adm_patron");
        $this->st_mmode = "";
        $this->css = "";
        $this->user_dashboard = "";
        $this->user_navigator = "";
        $this->user_home = "";
        $this->current_access = array();
        $this->current_subscribe = array();
    }

    private function ensureEventSubscribedColumn(){
        if(self::$colChecked) return;
        global $wpdb;
        if($wpdb != null && method_exists($wpdb, "get_var")){
            $hasCol = $wpdb->get_var("SHOW COLUMNS FROM smis_adm_patron LIKE 'event_subscribed'");
            if(!$hasCol){
                $wpdb->query("ALTER TABLE smis_adm_patron ADD COLUMN event_subscribed TEXT NULL");
            }
            self::$colChecked = true;
        }
    }

    public function setCSS($css){
        $this->css = $css;
        return $this;
    }

    public function setDashboard($dashboard){
        $this->user_dashboard = $dashboard;
        return $this;
    }

    public function setHome($home){
        $this->user_home= $home;
        return $this;
    }

    public function setSidebarMode($st_mode){
        $this->st_mmode = $st_mode;
        return $this;
    }

    public function setNavigator($navigator){
        $this->user_navigator = $navigator;
        return $this;
    }


    public function addAccess($name,$access){
        if(!isset($this->current_access[$name] ) ){
            $this->current_access[$name] = array();
        }
        $this->current_access[$name][$access] =1 ;
        return $this;
    }

    /**
     * Subscribe an event or list of events to this Access Template.
     * Supports:
     * - addSubscribe("event_name")
     * - addSubscribe("module_name", "event_name")
     * - addSubscribe(array("event_1", "event_2"))
     *
     * @param string|array $event
     * @param string|null $event_name
     * @return $this
     */
    public function addSubscribe($event, $event_name = null){
        if (is_array($event)) {
            foreach ($event as $ev) {
                if (!empty($ev) && is_string($ev)) {
                    $this->current_subscribe[] = trim($ev);
                }
            }
        } else if (!is_null($event_name) && is_string($event_name) && trim($event_name) !== "") {
            $this->current_subscribe[] = trim($event_name);
        } else if (is_string($event) && trim($event) !== "") {
            $this->current_subscribe[] = trim($event);
        }
        $this->current_subscribe = array_values(array_unique($this->current_subscribe));
        return $this;
    }

    /**
     * Alias for addSubscribe
     *
     * @param string|array $event
     * @param string|null $event_name
     * @return $this
     */
    public function addEventSubscribe($event, $event_name = null){
        return $this->addSubscribe($event, $event_name);
    }

    /**
     * Replace currently configured subscriptions with an array of events
     *
     * @param array $events
     * @return $this
     */
    public function setSubscribe(array $events){
        $this->current_subscribe = array();
        return $this->addSubscribe($events);
    }

    /**
     * Get array of currently configured subscriptions before commit
     *
     * @return array
     */
    public function getSubscribe(){
        return $this->current_subscribe;
    }

    public function commit($name,$modul){
        $this->ensureEventSubscribedColumn();

        $up['is_predefined']    = 1;
        $up['name']             = $name;
        $up['predefined_by']    = $modul;
        
        $data['is_predefined']    = 1;
        $data['name']             = $name;
        $data['predefined_by']    = $modul;
        $data['prop']             = "";
        $data['menu']             = json_encode($this->current_access);
        $data['event_subscribed'] = json_encode(array_values(array_unique($this->current_subscribe)));

        $data['st_mmode']         = $this->st_mmode;
        $data['css']              = $this->css;
        $data['user_dashboard']   = $this->user_dashboard;
        $data['user_navigator']   = $this->user_navigator;
        $data['user_home']        = $this->user_home;
        
        if($this->ptable->is_exist($up,true)){
            $this->ptable->update($data,$up);
        }else{
            $this->ptable->insert($data);
        }     
        $this->current_access = array();
        $this->current_subscribe = array();
        $this->st_mmode = "";
        $this->css = "";
        $this->user_dashboard = "";
        $this->user_navigator = "";
        $this->user_home = "";
        return;
    }

    public function delPatron($name,$modul){
        $id = $this->getPatronID($name,$modul);
        $this->ptable->update(array("prop"=>"del"),array("id"=>$id));
    }

    public function getPatronID($name,$modul=null){
        $up['name']             = $name;
        if(!is_null($modul)){
            $up['is_predefined']    = 1;
            $up['predefined_by']    = $modul;    
        }
        $patron = $this->ptable->select($up);
        if($patron==null){
            return 0;
        }
        return $patron->id;
    }

    /**
     * @return PatronManager
     */
    public static function getInstance(Database $db){
        if(self::$manager==null){
            self::$manager = new PatronManager($db);
        }
        return self::$manager;
    }
}