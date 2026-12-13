<?php

require_once "smis-base/class/PasswordSecurity.php";

/**
 * this class used for detecting user
 * that used this system
 * so everything that user used in this system
 * like edit, delete, login, remove, adding and etc 
 * would log in the system
 * 
 * @author      : Nurul Huda
 * @version     : 1.1.0
 * @license     : Apache 2
 * @copyright   : goblooge@gmail.com
 * @since       : 14 Januari 2014
 * @database    : smis_adm_user
 * */

class User
{
	/*@var string*/
	private $name;
	/*@var string*/
	private $username;
	/*@var string*/
	private $session;
	/*@var string*/
	private $email;
	/*@var string*/
	private $menu;
	/*@var string*/
	private $id;
	/*@var string*/
	private $ip;
	/*@var string*/
	private $mac;
	/*@var array*/
	private $post;
	/*@var string*/
	private $capability;
	/*@var string*/
	private $last_ps;
	/*@var string*/
	private $last_fetch;
	/*@var string*/
	private $password;
	/*@var string*/
	private $patron;
	/*@var string*/
	private $patron_id;
	/*@var string*/
	private $timediff;
	/*@var string*/
	private $foto;
	/*@var string*/
	private $time_out;
	/*@var string*/
	private $st_mmode;
	/*@var string*/
	private $pin;
	/*@var string*/
	private $notification;
	/*@var string*/
	private $color_slide;
	/*@var string*/
	private $color_invert;
	/*@var string*/
	private $color_grayscale;
	/*@var string*/
	private $slider;
	/*@var string*/
	private $service;
	/*@var string*/
	private $code;
	/*@var string*/
	private $css;
	/*@var string*/
	private $autonomous;
	/*@var boolean*/
	private $allow_all;
	/*@var string*/
	private $user_dashboard;
	/*@var string*/
	private $user_navigator;
	/*@var string*/
	private $user_home;

	/*@var string*/
	private $language;
	/*@var boolean*/
	private $no_timeout;
	/*@var boolean*/
	private $revoke_access;
	/*@var string*/
	private $login_cookie;
	/*@var string*/
	private $event_subscribed;
	/*@var string*/
	private $patron_event_subscribed;




	public function __construct()
	{
		$this->ip			= $this->get_client_ip();
		$this->mac			= $this->get_mac_address($this->ip);
		$this->post			= json_encode($this->getPostRaw());
		$this->notification	= null;
		$this->service		= "";
		$this->code			= "";
		$this->css			= null;
		$this->session		= "";
		$this->no_timeout	= false;
		$this->revoke_access	= false;
		$this->login_cookie	= "";
		$this->event_subscribed = "[]";
		$this->patron_event_subscribed = "[]";
	}

	public static function hasNoTimeoutColumn()
	{
		global $wpdb;
		static $available = null;
		if ($available === null) {
			$available = $wpdb->get_var("SHOW COLUMNS FROM smis_adm_user LIKE 'no_timeout'") != null;
		}
		return $available;
	}

	public static function authenticateCredentials($username, $password)
	{
		global $wpdb;
		$username = $wpdb->escapeString((string)$username);
		$query = "SELECT *,DATE_FORMAT(last_change,'%d %b %Y %H:%i') as last_ps, " .
			"FLOOR(HOUR(TIMEDIFF(last_change, CURRENT_TIMESTAMP())) / 24) as timediff " .
			"FROM smis_adm_user WHERE username='" . $username . "' AND prop!='del'";
		$row = $wpdb->get_row($query);
		if ($row == null) {
			// Constant-time defense against user enumeration timing attacks
			PasswordSecurity::verify($password, '$2y$10$abcdefghijklmnopqrstuvABCDEFGHJKLMNOPQRSTUVWXYZ012345');
			return null;
		}
		if (!PasswordSecurity::verify($password, $row->password)) {
			return null;
		}
		PasswordSecurity::rehashAfterSuccessfulLogin($wpdb, $row->id, $password, $row->password);
		return $row;
	}

	public function setAutonomous($autonomous)
	{
		$this->autonomous	= $autonomous;
		return $this;
	}

	public function setUser($user_data)
	{
		if ($user_data == null) {
			return;
		}
		$row = (array)$user_data;
		$this->name				= $row['realname'];
		$this->id				= $row['id'];
		$this->username			= $row['username'];
		$this->menu				= json_decode($row['menu'], true);
		$this->email			= $row['email'];
		$this->capability		= $row['authority'];
		$this->last_ps			= $row['last_change'];
		$this->password			= $row['password'];
		$this->timediff			= isset($row['timediff']) ? $row['timediff'] : 0;
		$this->foto				= $row['foto'];
		$this->session			= $row['session'];
		$this->last_fetch		= $row['last_fetch'];
		$this->time_out			= $row['timeout'];
		$this->st_mmode			= $row['st_mmode'];
		$this->color_slide		= $row['color_slide'];
		$this->color_invert		= $row['color_invert'];
		$this->color_grayscale	= $row['color_grayscale'];
		$this->css				= $row['css'];
		$this->pin				= $row['pin'];
		$this->slider			= isset($row['slider']) ? $row['slider'] : 0;
		$this->allow_all	    = isset($row['allow_all']) ? $row['allow_all'] == "1" : false;
		$this->patron			= isset($row['patron_name']) ? $row['patron_name'] : "";
		$this->patron_id		= isset($row['patron_id']) ? $row['patron_id'] : "";

		$this->user_dashboard	= isset($row['user_dashboard']) ? $row['user_dashboard'] : "";
		$this->user_navigator	= isset($row['user_navigator']) ? $row['user_navigator'] : "";
		$this->user_home		= isset($row['user_home']) ? $row['user_home'] : "";
		$this->language			= isset($row['language']) ? $row['language'] : "";
		$this->no_timeout		= isset($row['no_timeout']) && intval($row['no_timeout']) === 1;
		$this->revoke_access	= isset($row['revoke_access']) && intval($row['revoke_access']) === 1;
		$this->login_cookie		= isset($row['login_cookie']) ? (string)$row['login_cookie'] : "";
		$this->event_subscribed	= isset($row['event_subscribed']) ? (string)$row['event_subscribed'] : "[]";

		if ($this->language != "") {
			setSession("language", $this->language);
		}


		$menus = null;
		if (isset($row['patron_id'])) {
			global $wpdb;
			$query = "SELECT * FROM smis_adm_patron  WHERE id = '" . $row['patron_id'] . "' ;";
			$menus = $wpdb->get_row($query);
		}
		$patron_menu = array();
		if ($menus != null) {
			/**overridig default user setting with patron settings */
			$patron_menu		    = json_decode($menus->menu, true);
			$this->menu = $patron_menu;
			if (isset($menus->event_subscribed) && !empty($menus->event_subscribed)) {
				$this->patron_event_subscribed = (string)$menus->event_subscribed;
			}
			$array_menu = (array) $menus;
			if (isset($array_menu['user_dashboard']) && trim($array_menu['user_dashboard']) != "") {
				$this->user_dashboard = $array_menu['user_dashboard'];
			}
			if (isset($array_menu['user_navigator']) && trim($array_menu['user_navigator']) != "") {
				$this->user_navigator = $array_menu['user_navigator'];
			}
			if (isset($array_menu['user_home']) && trim($array_menu['user_home']) != "") {
				$this->user_home = $array_menu['user_home'];
			}
			if (isset($array_menu['st_mmode']) && trim($array_menu['st_mmode']) != "") {
				$this->st_mmode = $array_menu['st_mmode'];
			}
			if (isset($array_menu['css']) && trim($array_menu['css']) != "") {
				$this->css = $array_menu['css'];
			}
		}

		/*else{
            $patron_menu			= json_decode($row['menu'],true);
            $this->menu = $patron_menu;
        }*/

		/*
        $user_menu = $this->menu;
        $merge_menu = array();
        if(is_array($user_menu)){
            foreach($user_menu as $key=>$submenu){
                if(!isset($merge_menu[$key])){
                    $merge_menu[$key]=array();
                }
                foreach($submenu as $subkey=>$value){
                    if($value=="1"){
                        $merge_menu[$key][$subkey]=1;
                    }
                }
            }
        }

        if(is_array($patron_menu)){
            foreach($patron_menu as $key=>$submenu){
                if(!isset($merge_menu[$key])){
                    $merge_menu[$key]=array();
                }
                foreach($submenu as $subkey=>$value){
                    if($value=="1"){
                        $merge_menu[$key][$subkey]=1;
                    }
                }
            }
        }
        */
		//$this->menu = $merge_menu;
	}

	/**@brief this function used for getting event subscribed by user (merged with access template / patron subscriptions)
	 * @return array
	 */
	public function getEventSubscribed()
	{
		$userSubs = array();
		try {
			$res = json_decode($this->event_subscribed, true);
			if (is_array($res)) {
				$userSubs = $res;
			}
		} catch (Exception $e) {
			$userSubs = array();
		}

		$patronSubs = array();
		try {
			if (!empty($this->patron_event_subscribed)) {
				$pRes = json_decode($this->patron_event_subscribed, true);
				if (is_array($pRes)) {
					$patronSubs = $pRes;
				}
			}
		} catch (Exception $e) {
			$patronSubs = array();
		}

		return array_values(array_unique(array_merge($patronSubs, $userSubs)));
	}

	/**@brief this function returns only events inherited from the user's access template
	 * @return array
	 */
	public function getPatronEventSubscribed()
	{
		try {
			if (!empty($this->patron_event_subscribed)) {
				$pRes = json_decode($this->patron_event_subscribed, true);
				if (is_array($pRes)) {
					return $pRes;
				}
			}
		} catch (Exception $e) {
		}
		return array();
	}

	/**@brief this function used for setting event subscribed by user
	 * @param array|string $events
	 * @return $this
	 */
	public function setEventSubscribed($events)
	{
		$this->event_subscribed = is_string($events) ? $events : json_encode($events);
		return $this;
	}

	public function getPin()
	{
		return $this->pin;
	}

	public function getPatron()
	{
		return $this->patron;
	}

	public function getPatronID()
	{
		return $this->patron_id;
	}

	public function getEmail()
	{
		return $this->email;
	}

	public function getSliderModel()
	{
		return $this->slider;
	}

	public function getCSS()
	{
		return $this->css;
	}

	public function setService($service)
	{
		$this->service = $service;
	}

	public function setCode($code)
	{
		$this->code = $code;
	}

	public function getCode()
	{
		return $this->code;
	}

	public function getService()
	{
		return $this->service;
	}

	public function getSettingsNavigatorMode()
	{
		return $this->st_mmode;
	}

	public function loadUser($id)
	{
		global $wpdb;
		$query		= "	SELECT *,DATE_FORMAT(last_change,'%d %b %Y %H:%i') as last_ps ,
						FLOOR(HOUR(TIMEDIFF(last_change, CURRENT_TIMESTAMP())) / 24) as timediff
						FROM smis_adm_user WHERE id='" . (string)$id . "' AND prop!='del'";
		$user_row	= $wpdb->get_row($query);
		if ($user_row == null) {
			return false;
		}
		$this->setUser($user_row);
		return true;
	}

	public function loadCookie($cookie)
	{
		global $wpdb;
		$cookie = (string)$cookie;
		$is_no_timeout_token = strpos($cookie, "nt:") === 0;
		$token = $is_no_timeout_token ? substr($cookie, 3) : $cookie;
		if ($is_no_timeout_token && (strlen($token) !== 64 || !ctype_xdigit($token))) {
			return false;
		}

		$settings_cookie = "SELECT value FROM smis_adm_settings WHERE name = 'smis-login-remember' ";
		$remember = $wpdb->get_var($settings_cookie);
		if (!$is_no_timeout_token && $remember == null) {
			return false;
		}

		$lookup = $is_no_timeout_token ? hash("sha256", $token) : $token;
		$lookup = $wpdb->escapeString($lookup);
		$query		= "	SELECT *,DATE_FORMAT(last_change,'%d %b %Y %H:%i') as last_ps ,
						FLOOR(HOUR(TIMEDIFF(last_change, CURRENT_TIMESTAMP())) / 24) as timediff FROM smis_adm_user WHERE login_cookie='" . $lookup . "' AND prop!='del'";
		$user_row	= $wpdb->get_row($query);
		if ($user_row != null) {
			$this->setUser($user_row);
			if ($this->revoke_access || ($is_no_timeout_token && !$this->isNoTimeout())) {
				return false;
			}
			// Preserve a validated no-timeout token during recovery. Rotating it
			// here makes concurrent AJAX recovery requests invalidate each other.
			$this->login($is_no_timeout_token ? 1 : 0, $is_no_timeout_token);
			return true;
		} else {
			return false;
		}
	}

	public function getNotification()
	{
		if ($this->notification == null) {
			global $wpdb;
			$query	= "	SELECT count(*) as total 
                    	FROM smis_base_notification 
                    	WHERE (
                    	        user LIKE '%" . $this->username . " %'
                    	        OR user LIKE '%" . $this->username . "' 
								OR user = ''
                    	    ) 
                    	AND ( 
                    	        readby NOT LIKE '%" . $this->username . " %'
                    	        AND readby NOT LIKE '%" . $this->username . "' 
                    	    )";
			$total	= $wpdb->get_var($query);
			$this->notification = $total * 1;
		}
		return $this->notification;
	}

	public function checkSession($is_smis_realtime = false)
	{
		global $wpdb;
		if ($this->revoke_access) {
			return false;
		}
		$query = "select value from smis_adm_settings where name = 'smis-multiple-login' ";
		$multiple = $wpdb->get_var($query);
		if ($multiple) {
			// Multiple login does not compare token equality, but an empty database
			// session is the server-side kill switch used by logout/revocation.
			return issetSession("session") && trim((string)$this->session) != "";
		}

		$ses = getSession('session') == $this->session;
		$notreload = $this->isNoTimeout() ? true : $this->isNotReload($is_smis_realtime);
		//$log = $ses?"SESSION GOOD":"SESSION NO GOOD";;
		//$log .= $notreload?" RELOAD GOOD":" RELOAD NO GOOD";;
		//file_put_contents("smis-temp/log.txt",$log."\n\n",FILE_APPEND);
		return $ses && $notreload;
	}

	public function isNotReload($is_smis_realtime = false)
	{
		global $wpdb;
		//$query		= "select if(UNIX_TIMESTAMP('".$this->last_fetch."') > UNIX_TIMESTAMP(NOW()-INTERVAL ".$this->time_out." MINUTE), 1, 0) as last_fetch";
		//$var		= $wpdb->get_var($query);
		$query = "select value from smis_adm_settings where name = 'smis_autonomous_timezone' ";
		$tx = $wpdb->get_var($query);
		if ($tx != null) {
			$timezone = trim($tx);
			if ($timezone != "") {
				date_default_timezone_set($timezone);
			}
		}
		//file_put_contents("smis-temp/log.txt","======".date("Y-m-d H:i:s")."===\n",FILE_APPEND);
		if ($this->last_fetch == null) {
			return false;
		}
		$last_time = strtotime($this->last_fetch);
		$now_time = strtotime("now");
		$timout = intval($this->time_out) * 60;
		if ($timout == 0) {
			$timout = 600;
		}
		$var = 0;

		//$log = "";
		//$log .= "timezone (".$tx.") >> lf($this->last_fetch = $last_time) + to($timout)  vs now ($now_time) ";

		if ($last_time + $timout >= $now_time) {
			$var = 1;
			//$log .=  " --> true";
		}
		//file_put_contents("smis-temp/log.txt",$log."\n",FILE_APPEND);

		$query = "select value from smis_adm_settings where name = 'smis-enable-realtime-prevent-logout' ";
		$prevent = $wpdb->get_var($query);

		if (!$is_smis_realtime || $prevent == "1") {
			$query 	= "UPDATE smis_adm_user SET last_fetch='" . date("Y-m-d H:i:s") . "' WHERE id='" . $this->id . "'";
			$wpdb->query($query);
		}
		return $var == 1;
	}

	/**
	 * this used for setting user when user using a service
	 * the data will be set hardway because somtime the user not registered 
	 * in this autonomous
	 * @param $name string username
	 * @param $ip is the user computer ip address
	 */
	public function setRawUser($name, $ip)
	{
		$this->name	= $name;
		$this->ip	= $ip;
		return $this;
	}

	public function getFoto()
	{
		if ($this->foto != "") {
			if (file_exists("smis-upload/" . $this->foto)) {
				return $this->foto;
			}
		}
		return "";
	}

	public function getTimeOut()
	{
		return $this->time_out;
	}

	public function isNoTimeout()
	{
		return $this->no_timeout === true;
	}

	private function getNoTimeoutCookieExpiry()
	{
		return time() + (10 * 365 * 86400);
	}

	private function createNoTimeoutToken()
	{
		global $wpdb;
		$token = bin2hex(random_bytes(32));
		$hash = hash("sha256", $token);
		$query = "UPDATE smis_adm_user SET login_cookie='" . $wpdb->escapeString($hash) . "' WHERE id='" . $wpdb->escapeString($this->id) . "'";
		if ($wpdb->query($query) === false) {
			return false;
		}
		$this->login_cookie = $hash;
		setSMISCookie("userid", "nt:" . $token, $this->getNoTimeoutCookieExpiry());
		return true;
	}

	public function ensurePersistentLogin()
	{
		if (!$this->isNoTimeout() || $this->revoke_access) {
			return false;
		}
		$cookie = issetHasCookie("userid") ? (string)getCookie("userid") : "";
		if (strpos($cookie, "nt:") === 0) {
			$token = substr($cookie, 3);
			if (strlen($token) === 64 && ctype_xdigit($token) && hash_equals($this->login_cookie, hash("sha256", $token))) {
				setSMISCookie("userid", $cookie, $this->getNoTimeoutCookieExpiry());
				return true;
			}
		}
		return $this->createNoTimeoutToken();
	}

	public static function revokePersistentLogin($id, $deactivate = true, $revoke_auth_tokens = true)
	{
		global $wpdb;
		$id = $wpdb->escapeString((string)$id);
		$active = $deactivate ? ", is_active=''" : "";
		$revoked = $wpdb->query("UPDATE smis_adm_user SET login_cookie='', session=''" . $active . " WHERE id='" . $id . "'");
		if ($revoke_auth_tokens && $wpdb->get_var("SHOW TABLES LIKE 'smis_adm_user_auth'") != null) {
			$wpdb->query("UPDATE smis_adm_user_auth SET is_active='0', prop='del', device_cookie_hash='' WHERE user_id='" . $id . "'");
		}
		return $revoked;
	}

	public function saveSliderMode($slider)
	{
		$this->slider			= $slider;
		$this->save("slider", $slider);
		return $this;
	}

	public function saveTimeOut($number)
	{
		$this->time_out			= $number;
		$this->save("timeout", $number);
		return $this;
	}

	public function saveColorInvert($color_invert)
	{
		$this->color_invert		= $color_invert;
		$this->save("color_invert", $color_invert);
		return $this;
	}

	public function saveColorGrayscale($color_grayscale)
	{
		$this->color_grayscale	= $color_grayscale;
		$this->save("color_grayscale", $color_grayscale);
		return $this;
	}

	public function saveColorSlide($color_slide)
	{
		$this->color_slide		= $color_slide;
		$this->save("color_slide", $color_slide);
		return $this;
	}

	public function saveLanguage($language)
	{
		$this->language		= $language;
		$this->save("language", $language);
		setSession("language", $this->language);
		return $this;
	}

	public function saveNavigatorMode($mode)
	{
		$this->st_mmode			= $mode;
		$this->save("st_mmode", $mode);
		return $this;
	}

	public function saveCSS($css)
	{
		$this->css				= $css;
		$this->save("css", $css);
		return $this;
	}

	public function save($name, $value)
	{
		global 	$wpdb;
		$datetime	= date("Y-m-d H:i:s");
		$query		= "UPDATE smis_adm_user set " . $name . "='" . $value . "',  origin_updated='" . $this->autonomous . "', time_updated='" . $datetime . "' WHERE id='" . $this->id . "' ";
		$wpdb->query($query);
		return $this;
	}

	public function getColorSlide()
	{
		return $this->color_slide;
	}

	public function getColorInvert()
	{
		return $this->color_invert;
	}

	public function getColorGrayscale()
	{
		return $this->color_grayscale;
	}

	public function login($udecide = 0, $preserve_no_timeout_token = false)
	{
		global 	$wpdb;
		if ($this->revoke_access) {
			return false;
		}
		if (session_status() === PHP_SESSION_ACTIVE) {
			session_regenerate_id(true);
		}
		$session	= bin2hex(random_bytes(16));
		setSession('userid', $this->id);
		setSession('session', $session);

		$settings_cookie = "SELECT value FROM smis_adm_settings WHERE name = 'smis-login-remember' ";
		$allow_user_decide = "SELECT value FROM smis_adm_settings WHERE name = 'smis-login-remember-user-decide' ";


		$remember = $wpdb->get_var($settings_cookie);
		if ($remember == null) {
			$remember = 0;
		}
		$user_decide =  $wpdb->get_var($allow_user_decide);
		if ($user_decide == null) {
			$user_decide = 0;
		} else {
			$user_decide = 1;
		}

		$query = "";
		if ($this->isNoTimeout()) {
			$query		= "UPDATE smis_adm_user set last_login_ip='" . $this->ip . "' , last_login_time=CURRENT_TIMESTAMP(), last_fetch=CURRENT_TIMESTAMP(), session='" . $session . "',  is_active='active' WHERE id='" . $this->id . "'  ";
			$wpdb->query($query);
			$this->session = $session;
			if ($preserve_no_timeout_token) {
				$this->ensurePersistentLogin();
			} else {
				$this->createNoTimeoutToken();
			}
			return $this;
		} else if ($remember * 1 == 1 && ($user_decide == 0 || ($user_decide == 1 && $udecide == 1))) {
			$query		= "UPDATE smis_adm_user set last_login_ip='" . $this->ip . "' , last_login_time=CURRENT_TIMESTAMP(), last_fetch=CURRENT_TIMESTAMP(), session='" . $session . "',  is_active='active', login_cookie='$session' WHERE id='" . $this->id . "'  ";
			$duration = "SELECT value FROM smis_adm_settings WHERE name = 'smis-login-remember-duration' ";
			$timout = time() + ($wpdb->get_var($duration) * 86400);
			setSMISCookie("userid", $session, $timout);
		} else {
			$query		= "UPDATE smis_adm_user set last_login_ip='" . $this->ip . "' , last_login_time=CURRENT_TIMESTAMP(), last_fetch=CURRENT_TIMESTAMP(), session='" . $session . "',  is_active='active' WHERE id='" . $this->id . "' ";
		}
		$wpdb->query($query);
		$this->session = $session;
		return $this;
	}

	/**
	 * Establish a PHP session for a Device Token WebView without rotating login_cookie
	 * or invalidating sibling device sessions belonging to the same user.
	 */
	public function establishDeviceSession($preserve_session_id = false)
	{
		global $wpdb;
		if ($this->revoke_access) {
			return false;
		}
		if (!$preserve_session_id && session_status() === PHP_SESSION_ACTIVE) {
			session_regenerate_id(true);
		}
		$session = trim((string) $this->session);
		if ($session === "") {
			$session = bin2hex(random_bytes(16));
			$wpdb->query(
				"UPDATE smis_adm_user SET last_login_ip='" . $wpdb->escapeString((string) $this->ip) . "', " .
				"last_login_time=CURRENT_TIMESTAMP(), last_fetch=CURRENT_TIMESTAMP(), session='" . $wpdb->escapeString($session) . "', " .
				"is_active='active' WHERE id='" . $wpdb->escapeString((string) $this->id) . "'"
			);
			$this->session = $session;
		} else {
			$wpdb->query(
				"UPDATE smis_adm_user SET last_login_ip='" . $wpdb->escapeString((string) $this->ip) . "', " .
				"last_fetch=CURRENT_TIMESTAMP(), is_active='active' WHERE id='" . $wpdb->escapeString((string) $this->id) . "'"
			);
		}
		setSession('userid', $this->id);
		setSession('session', $session);
		return $this;
	}

	public function isRevokeAccess()
	{
		return $this->revoke_access === true;
	}

	public function isLogin()
	{
		if (issetSession('userid')) {
			return true;
		}
		return false;
	}


	public function loginByDirect($username, $password)
	{
		$data_user = self::authenticateCredentials($username, $password);
		if ($data_user != null) {
			$this->setUser($data_user);
			return true;
		}
		return false;
	}

	public function loginByUsername($username)
	{
		global 	$wpdb;
		$username   = $wpdb->escapeString((string)$username);
		$query		= "SELECT *,DATE_FORMAT(last_change,'%d %b %Y %H:%i') as last_ps ,
						FLOOR(HOUR(TIMEDIFF(last_change, CURRENT_TIMESTAMP())) / 24) as timediff
						FROM smis_adm_user WHERE username='$username' AND prop!='del' ";
		$data_user	= $wpdb->get_row($query);
		if ($data_user != null) {
			$this->setUser($data_user);
			return true;
		}
		return false;
	}

	public function getUserByUsername($username)
	{
		global 	$wpdb;
		$username   = $wpdb->escapeString((string)$username);
		$query		= "SELECT * FROM smis_adm_user WHERE username='$username' AND prop!='del' ";
		$data_user	= $wpdb->get_row($query);
		if ($data_user != null) {
			return $data_user;
		}
		return false;
	}

	public function logout()
	{
		global 	$wpdb;
		$id		= getSession('userid');
		// A normal web logout revokes the web session/cookie only. Password,
		// disable, delete, and no-timeout changes still revoke device/API tokens.
		self::revokePersistentLogin($id, true, false);
		unsetSMISCookie("userid");
		return $this;
	}

	public function getLastChange()
	{
		if ($this->timediff * 1 > 30) {
			return "<div style='color:#992222'><strong>" . ArrayAdapter::format("date d M Y H:i", $this->last_ps) . " (Your Password have been " . $this->timediff . " Day Old or More, Please Change)</strong></div>";
		}
		return ArrayAdapter::format("date d M Y H:i", $this->last_ps);
	}

	public function rangeChange()
	{
		return $this->timediff * 1;
	}

	public function updatePassword($old, $new)
	{
		global $wpdb;
		if (function_exists('smis_is_strong_password') && !smis_is_strong_password($new)) {
			return false;
		}
		if (PasswordSecurity::verify($old, $this->password)) {
			try {
				$new_hash = PasswordSecurity::hashForDatabase($wpdb, $new);
			} catch (RuntimeException $e) {
				return false;
			}
			$new_hash = $wpdb->escapeString($new_hash);
			$query	= "UPDATE smis_adm_user SET password='" . $new_hash . "', last_change=CURRENT_TIMESTAMP() WHERE id='" . $this->id . "'";
			$updated = $wpdb->query($query);
			if (intval($updated) > 0) {
				self::revokePersistentLogin($this->id, true);
				$this->loadUser($this->id);
				return true;
			}
		}
		return false;
	}

	public function isAuthorize($page, $action)
	{
		if ($this->allow_all) {
			return true;
		}
		if ($this->menu != null && isset($this->menu[$page]) && isset($this->menu[$page][$action]) && $this->menu[$page][$action] == "1")
			return true;
		return false;
	}

	public function isAllowAll()
	{
		return $this->allow_all;
	}

	public function getDashboard()
	{
		return $this->user_dashboard;
	}


	public function getHome()
	{
		return $this->user_home;
	}

	public function getLanguage()
	{
		return $this->language;
	}

	public function getNavigator()
	{
		return $this->user_navigator;
	}

	public function getMenu()
	{
		return $this->menu;
	}

	public function isAdministrator()
	{
		return $this->capability == "administrator";
	}

	public function isOperator()
	{
		return $this->capability == "operator";
	}

	public function isPatron($pname)
	{
		return $this->patron == $pname;
	}

	public function getCapability()
	{
		return $this->capability;
	}

	public function getUsername()
	{
		return $this->username;
	}

	public function getName()
	{
		return $this->username . " (" . $this->name . ")";
	}

	public function getNameOnly()
	{
		return $this->name;
	}

	public function getIp()
	{
		return $this->ip;
	}

	public function getPost()
	{
		return $this->post;
	}

	public function getMac()
	{
		return $this->mac;
	}

	public function getID()
	{
		return $this->id;
	}

	function get_client_ip()
	{
		require_once 'smis-base/functions/smis-libs-function-essential.php';
		return getClientIP();
	}

	function get_mac_address($ipAddres)
	{
		$macAddr = false;
		#run the external command, break output into lines
		$arp = "arp -a " . $ipAddres;
		$lines = explode("\n", $arp);

		#look for the output line describing our IP address
		foreach ($lines as $line) {
			$cols = preg_split('/\s+/', trim($line));
			if ($cols[0] == $ipAddres) {
				$macAddr = $cols[1];
			}
		}
		return $macAddr;
	}

	function getAllPost()
	{
		$result = "";
		foreach ($_POST as $key => $value) {
			$result .= "<div>" . $key . " : " . $value . "</div></br>";
		}
		return $result;
	}

	function getPostRaw()
	{
		return $this->redactSensitivePost($_POST);
	}

	private function redactSensitivePost($value)
	{
		if (!is_array($value)) {
			return $value;
		}
		$result = array();
		foreach ($value as $key => $item) {
			$name = strtolower((string)$key);
			$is_sensitive = strpos($name, 'password') !== false ||
				in_array($name, array('pass', 'old', 'new', 'retype', 'c_password', 'c_re_type', 'upass', 'pin', 'token', 'reset_token'), true);
			$result[$key] = $is_sensitive ? '[redacted]' : $this->redactSensitivePost($item);
		}
		return $result;
	}
}
