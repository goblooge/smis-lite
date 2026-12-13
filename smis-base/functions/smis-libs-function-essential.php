<?php 

/**
 * scan and build folder look
 * @params $folder is the folder name
 * @params $prefix is a prefix] is the prefix
 * @params $isLast if false the will not recursively scan
 * 
 */
function printTree($folder, $prefix = '', $isLast = true) {
    if (!is_dir($folder)) {
        return;
    }
    $folder = rtrim($folder, DIRECTORY_SEPARATOR);
    $items = scandir($folder);
    if (!is_array($items)) {
        return;
    }
    $items = array_diff($items, ['.', '..']);
    $items = array_values($items);
    $count = count($items);

    $folderName = basename($folder);
    echo $prefix . ($isLast ? '└── ' : '├── ') . $folderName . DIRECTORY_SEPARATOR . PHP_EOL;
    $prefix .= $isLast ? '    ' : '│   ';

    foreach ($items as $index => $item) {
        $path = $folder . DIRECTORY_SEPARATOR . $item;
        $isLastItem = $index === $count - 1;
        if (is_dir($path)) {
            printTree($path, $prefix, $isLastItem);
        } else {
            echo $prefix . ($isLastItem ? '└── ' : '├── ') . $item . PHP_EOL;
        }
    }
}

function start_session_safe($conn = null){
    if (session_status() === PHP_SESSION_ACTIVE) {
        return true;
    }

    $ssid = get_ssid($conn);

    if ($ssid) {
        session_id($ssid);
    }

    session_start();

    return true;
}

/**
 * marking is the web socket is enabled
 */
function is_web_socket_enabled(){
if (!defined('SMIS_WEB_SOCKET')) {
        define('SMIS_WEB_SOCKET', 0);
    }
    return (int) SMIS_WEB_SOCKET === 1;
}



/**timeout of websocket session default 900 second (15 minute) */
function get_web_socket_timeout(){
	if(!defined("SMIS_WEB_SOCKET_TIMEOUT")){
		define('SMIS_WEB_SOCKET_TIMEOUT',900);
    }
	return SMIS_WEB_SOCKET_TIMEOUT;
}

function getMaxTableList(){
	if (!defined('SMIS_MAX_LIST')) {
        define('SMIS_MAX_LIST', 10000);
    }
    return (int) SMIS_MAX_LIST;
}

function is_force_to_duplicate(){
	 if (!defined('SMIS_FORCE_DUPLICATE')) {
        define('SMIS_FORCE_DUPLICATE', 0);
    }
    return (int) SMIS_FORCE_DUPLICATE === 1;
}

/**
 * getting client ip address
 * @return string the ip addres
 */
function getClientIP() {
	$ipaddress = '';
	if (getenv('HTTP_CLIENT_IP'))
		$ipaddress = getenv('HTTP_CLIENT_IP');
	else if(getenv('HTTP_X_FORWARDED_FOR'))
		$ipaddress = getenv('HTTP_X_FORWARDED_FOR');
	else if(getenv('HTTP_X_FORWARDED'))
		$ipaddress = getenv('HTTP_X_FORWARDED');
	else if(getenv('HTTP_FORWARDED_FOR'))
		$ipaddress = getenv('HTTP_FORWARDED_FOR');
	else if(getenv('HTTP_FORWARDED'))
		$ipaddress = getenv('HTTP_FORWARDED');
	else if(getenv('REMOTE_ADDR'))
		$ipaddress = getenv('REMOTE_ADDR');
	else
		$ipaddress = 'UNKNOWN';

	return $ipaddress;
}

function getUserDevice(){
	if(isset($_SESSION['udevice'])){
		return $_SESSION['udevice'];
	}
	if(defined("SMIS_DEVICE")){
		$_SESSION['udevice'] = SMIS_DEVICE;
		return $_SESSION['udevice'];
    } 

    //_______________DETECT DEVICES__________________//
    $tablet_browser = 0;
    $mobile_browser = 0;
    if (preg_match('/(tablet|ipad|playbook)|(android(?!.*(mobi|opera mini)))/i', strtolower($_SERVER['HTTP_USER_AGENT']))) {
        $tablet_browser++;
    }

    if (preg_match('/(up.browser|up.link|mmp|symbian|smartphone|midp|wap|phone|android|iemobile)/i', strtolower($_SERVER['HTTP_USER_AGENT']))) {
        $mobile_browser++;
    }

    if ((strpos(strtolower($_SERVER['HTTP_ACCEPT']),'application/vnd.wap.xhtml+xml') > 0) or ((isset($_SERVER['HTTP_X_WAP_PROFILE']) or isset($_SERVER['HTTP_PROFILE'])))) {
        $mobile_browser++;
    }

    $mobile_ua = strtolower(substr($_SERVER['HTTP_USER_AGENT'], 0, 4));
    $mobile_agents = array(
        'w3c ','acs-','alav','alca','amoi','audi','avan','benq','bird','blac',
        'blaz','brew','cell','cldc','cmd-','dang','doco','eric','hipt','inno',
        'ipaq','java','jigs','kddi','keji','leno','lg-c','lg-d','lg-g','lge-',
        'maui','maxo','midp','mits','mmef','mobi','mot-','moto','mwbp','nec-',
        'newt','noki','palm','pana','pant','phil','play','port','prox',
        'qwap','sage','sams','sany','sch-','sec-','send','seri','sgh-','shar',
        'sie-','siem','smal','smar','sony','sph-','symb','t-mo','teli','tim-',
        'tosh','tsm-','upg1','upsi','vk-v','voda','wap-','wapa','wapi','wapp',
        'wapr','webc','winw','winw','xda ','xda-');

    if (in_array($mobile_ua,$mobile_agents)) {
        $mobile_browser++;
    }

    if (strpos(strtolower($_SERVER['HTTP_USER_AGENT']),'opera mini') > 0) {
        $mobile_browser++;
        //Check for tablets on opera mini alternative headers
        $stock_ua = strtolower(isset($_SERVER['HTTP_X_OPERAMINI_PHONE_UA'])?$_SERVER['HTTP_X_OPERAMINI_PHONE_UA']:(isset($_SERVER['HTTP_DEVICE_STOCK_UA'])?$_SERVER['HTTP_DEVICE_STOCK_UA']:''));
        if (preg_match('/(tablet|ipad|playbook)|(android(?!.*mobile))/i', $stock_ua)) {
        $tablet_browser++;
        }
    }

    if ($tablet_browser > 0) {
		$_SESSION['udevice'] = "tablet";
		define('SMIS_DEVICE','tablet');
    }else if ($mobile_browser > 0) {
		$_SESSION['udevice'] = "phone";
		define('SMIS_DEVICE','phone');
    }else {
		$_SESSION['udevice'] = "desktop";
		define('SMIS_DEVICE','desktop');
    }

	return $_SESSION['udevice'];
    //_______________END DETECTING DEVICES__________________//
}

/**this used to be synch is the virtual path exist or not */
function get_virtual_path(){	
	if(!isset($_SERVER['HTTP_HOST'])){
		return "";
	}
	$VPATH = "";
	$basePath = "";
	$requestUri = isset($_SERVER['REQUEST_URI']) ? (string) $_SERVER['REQUEST_URI'] : "";
	$requestPath = "";
	$logDir = "smis-temp";
	$logFile = $logDir . "/directlog.txt";
	try{
		if(!defined('SMIS_HTACCESS')){
			define('SMIS_HTACCESS',0);
		}

		if(SMIS_HTACCESS==1){
			$baseUrl = defined('SMIS_BASE_URL') ? SMIS_BASE_URL : "";
			$parsedBasePath = parse_url($baseUrl, PHP_URL_PATH);
			$parsedRequestPath = parse_url($requestUri, PHP_URL_PATH);

			$basePath = $parsedBasePath === false || $parsedBasePath === null ? "" : (string) $parsedBasePath;
			$requestPath = $parsedRequestPath === false || $parsedRequestPath === null ? "" : (string) $parsedRequestPath;

			if($requestPath === "" && $requestUri !== ""){
				$requestOnly = explode("?", $requestUri, 2);
				$requestPath = isset($requestOnly[0]) ? (string) $requestOnly[0] : "";
			}

			$basePath = rtrim(trim($basePath), "/");
			$requestPath = trim($requestPath);

			if($basePath !== "" && strpos($requestPath, $basePath) === 0){
				$VPATH = substr($requestPath, strlen($basePath));
			}else{
				$VPATH = $requestPath;
			}

			if($VPATH === false){
				$VPATH = "";
			}

			$VPATH = ltrim($VPATH, "/");
			if($VPATH !== "" && !preg_match('/\.php$/i', $VPATH) && substr($VPATH, -1)!="/"){
				$VPATH .= "/";
			}
		}
	}catch(Exception $e){
		$VPATH = "";
	}

	if(!is_dir($logDir)){
		@mkdir($logDir, 0777, true);
	}
	@file_put_contents($logFile,
		"[" . date("Y-m-d H:i:s") . "] get_virtual_path " .
		json_encode(array(
			"request_uri" => $requestUri,
			"host" => isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : "",
			"smis_base_url" => defined('SMIS_BASE_URL') ? SMIS_BASE_URL : "",
			"smis_htaccess" => defined('SMIS_HTACCESS') ? SMIS_HTACCESS : "undefined",
			"base_path" => $basePath,
			"request_path" => $requestPath,
			"virtual_path" => $VPATH
		), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . PHP_EOL,
		FILE_APPEND
	);

	return $VPATH;
}

function get_currency(){
    if(!defined('SMIS_CURRENCY')){
        define('SMIS_CURRENCY',"$");
    }
    return SMIS_CURRENCY;
}

function get_precision(){
    if(!defined('SMIS_CURRENCY_PRECISION')){
        define('SMIS_CURRENCY_PRECISION',2);
    }
    return SMIS_CURRENCY_PRECISION;
}

function is_language_enable(){
    if(!defined('SMIS_LANGUAGE')){
        define('SMIS_LANGUAGE',0);
    }
    return SMIS_LANGUAGE;
}

/**
 * @brief this function used for indicated that 
 *          this methode is direct function
 *          that used user to take data without login
 * @return  true if this is a direct calling
 */
function is_direct(){
    if(isset($_GET['smis_direct']) && $_GET['smis_direct']!=""){
        return true;
    }
    return false;
}

/**
 * @brief checking weather the 
 *        chache for service is enabled or not
 * @return  boolean true ir service cache enabled
 */
function is_cached(){
    if(!defined("SMIS_SERVICE_CACHE")){
		define('SMIS_SERVICE_CACHE',0);
        return false;
    }else{
		
	}
    return SMIS_SERVICE_CACHE==1;
}

/**
 * check is this request in terminal
 * php based for scheduled event
 * it called in index.php
 * @param Array $argv
 * @return boolean
 */
function is_terminal($argv){
    if( (php_sapi_name() == 'cli' || php_sapi_name() == 'cgi-fcgi') || $argv!=null){
	    return true;
	}
	return false;
}


/**
 * logout from smis
 */
function logout($conn = null){

    // 1. remove custom cookie
    if(isset($_COOKIE["smis-index"])){
        unset($_COOKIE["smis-index"]);
        setcookie("smis-index", '', time()-7000000);
        changeCookie();
    }

    // 2. get ssid safely
    $ssid = get_ssid($conn);

    // 3. delete memcached session (if enabled)
    if(is_web_socket_enabled() && $ssid){
        require_once "smis-base/class/SmisMemCache.php";
        $smis_memcached = SmisMemCache::getSmisMemCache();
        $smis_memcached->delData($ssid);
    }

    // 4. start session if not started
    if (session_status() !== PHP_SESSION_ACTIVE) {
        if($ssid){
            session_id($ssid);
        }
        session_start();
    }

    // 5. clear all session data
    $_SESSION = [];

    // 6. destroy session
    session_destroy();

    // 7. delete PHP session cookie (IMPORTANT)
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(),'',
            time() - 42000,
            $params["path"],
            $params["domain"],
            $params["secure"],
            $params["httponly"]
        );
    }
    return true;
}

function anti_autocomplete($name){
	return md5($name.microtime())."_".rand(0,9999);
};

/**
 * get this Autonomous Title
 * if not set will return default SMIS Abrevation
 * @return String Title
 */
function getTitle(){
	if(function_exists("getSettings")){
		global $db;
		return getSettings($db, "smis_autonomous_abbrevation", "");;
	}
	return "";
}

function logoDefault(){
	require 'smis-base/php/smis-logo.php';
	if(file_exists("smis-temp/smis-logo.png")){
		return "smis-temp/smis-logo.png";
	}
	if(file_exists("smis-temp/smis-logo.jpg")){
		return "smis-temp/smis-logo.jpg";
	}
	if(file_exists("smis-temp/smis-logo.svg")){
		return "smis-temp/smis-logo.svg";
	}
	if(strpos($SMIS_LOGO,"image/svg")!==false){
		base64_to_jpeg($SMIS_LOGO,"smis-temp/smis-logo.svg");
		if(!file_exists("smis-temp/smis-logo.svg")){
			return $SMIS_LOGO;
		}else{
			return "smis-temp/smis-logo.svg";
		}
	}else if(strpos($SMIS_LOGO,"image/png")!==false){
		$img = str_replace('data:image/png;base64,', '', $SMIS_LOGO);
		$img = str_replace(' ', '+', $img);
		$data = base64_decode($img);
		$file = "smis-temp/smis-logo.png";
		@file_put_contents($file, $data);
		if(!file_exists("smis-temp/smis-logo.png")){
			return $SMIS_LOGO;
		}else{
			return "smis-temp/smis-logo.png";
		}
	}else{
		base64_to_jpeg($SMIS_LOGO,"smis-temp/smis-logo.jpg");
		if(!file_exists("smis-temp/smis-logo.jpg")){
			return $SMIS_LOGO;
		}else{
			return "smis-temp/smis-logo.jpg";
		}
	}
	
}



/**
 * get this autonomous Logo, if not set
 * will return the smis default logo
 * @return String this autonomous logo
 */
function getLogo($essential=false){
	$logo="";
	$default=true;
	if(function_exists("getSettings") && !$essential){
		global $db;
		$logo=getSettings($db, "smis_autonomous_logo", "");
		if($logo!="" && file_exists("smis-upload/".$logo)) {
			$logo=get_fileurl($logo);
			$default=false;
		}
	}
	
	if($default){
		$logo=logoDefault();
	}
	return $logo;
}

/**
 * get this autonomous Favicon Logo, if not set
 * will return the smis default logo
 * @return String this autonomous logo
 */
function getFavicon($essential=false){
	$logo="";
	$default=true;
	if(function_exists("getSettings") && !$essential){
		global $db;
		$logo=getSettings($db, "smis_autonomous_favicon", "");
		if($logo!="" && file_exists("smis-upload/".$logo)) {
			$logo=get_fileurl($logo);
			$default=false;
		}
	}
	
	if($default){
		$logo=getLogo($essential);
	}
	return $logo;
}



function getLogoAsBase64($essential=false){
    $logo="";
	$default=true;
	if(function_exists("getSettings") && !$essential){
		global $db;
		$logo=getSettings($db, "smis_autonomous_logo", "");
		if($logo!="" && file_exists("smis-upload/".$logo)) {
            $logo=get_fileurl($logo);
            $type = pathinfo($logo, PATHINFO_EXTENSION);
            $data = file_get_contents($logo);
            $base64 = 'data:image/' . $type . ';base64,' . base64_encode($data);
            $logo = $base64;
			$default=false;
		}
	}
	
	if($default){
        require 'smis-base/php/smis-logo.php';
		$logo=$SMIS_LOGO;
	}
	return $logo;
}

/**return the logo for PDF 
 * note that logo for PDF not support
 * interlaced
 */
function getLogoNonInterlaced($essential=false){
	$logo="";
	$default=true;
	if(function_exists("getSettings") && !$essential){
		global $db;
		$logo=getSettings($db, "smis_autonomous_non_interlaced_logo", "");
		if($logo!="" && file_exists("smis-upload/".$logo)) {
			$logo=get_fileurl($logo);
			$default=false;
		}
	}
	
	if($default){
		$logo=logoDefault();
	}
	return $logo;
}



/**
 * this function used to convert from base64 image into
 * binary image file
 */
function base64_to_jpeg( $base64_string, $output_file ) {
	$dir = dirname($output_file);
	if($dir !== "" && $dir !== "." && !is_dir($dir)){
		@mkdir($dir, 0755, true);
	}
	$ifp = @fopen( $output_file, 'wb' );
	if($ifp === false){
		return false;
	}
	$data = explode( ',', (string)$base64_string );
	$decoded = isset($data[1]) ? base64_decode( $data[1] ) : false;
	if($decoded !== false){
		fwrite( $ifp, $decoded );
	}
	fclose( $ifp );
	return $output_file;
}


/**
 * get this autonomous Logo, if not set
 * will return the smis default logo
 * @return String this autonomous logo
 */
function getLogoBW($essential=false){
	$logo="";
	$default=true;
	if(function_exists("getSettings") && !$essential){
		global $db;
		$logo=getSettings($db, "smis_autonomous_bw_logo", "");
		if($logo!="" && file_exists("smis-upload/".$logo)){
			$logo=get_fileurl($logo);
			$default=false;
		}
	}
	
	if($default){
		$logo=getLogo($essential);
	}
	return $logo;
}

/**
 * get this autonomous Logo, if not set
 * will return the smis default logo
 * @return String this autonomous logo
 */
function getLogoLoading($essential=false){	
	$logo="";
	if(function_exists("getSettings") && !$essential){
		global $db;
		$logo=getSettings($db, "smis_autonomous_loading_logo", "");
		if($logo=="") {
			require 'smis-base/php/smis-logo.php';
			$logo=$SMIS_LOGO;
		}else {
			if(file_exists("smis-upload/".$logo)){
				$logo=get_fileurl($logo);
			}else{
				require 'smis-base/php/smis-logo.php';
				$logo=$SMIS_LOGO;
			}
		}
	}else{
		require 'smis-base/php/smis-logo.php';
		$logo=$SMIS_LOGO;
	}
	return $logo;
}

/**
 * get the sound of this system
 * @return string sound url
 */
function getSound(){
	return 'smis-base/sound/pixiedust.wav';
}


function loadPage(){
	$page=$_POST['page'];
	$action=$_POST['action'];
	$pro_name=isset($_POST['prototype_name'])?$_POST['prototype_name']:"";
	$pro_slug=isset($_POST['prototype_slug'])?$_POST['prototype_slug']:"";
	$pro_implement=isset($_POST['prototype_implement'])?$_POST['prototype_implement']:"";
	
	if(file_exists($pro_implement."/index.php")){
		return $pro_implement."/index.php";
	}else if(file_exists($page."/index.php")){
		return $page."/index.php";
	}else {
		return "smis-administrator/404.php";
	}
}

/**
 * set to change the cookie
 * @param boolean $bool
 */
function setChangeCookie($bool){
	global $CHANGE_COOKIE;
	$CHANGE_COOKIE=$bool;
}

/**
 * change the system cookie
 */
function changeCookie(){	
	$page=isset($_POST['page'])?$_POST['page']:"";
	$action=isset($_POST['action'])?$_POST['action']:"";
	$pro_name=isset($_POST['prototype_name'])?$_POST['prototype_name']:"";
	$pro_slug=isset($_POST['prototype_slug'])?$_POST['prototype_slug']:"";
    $pro_implement=isset($_POST['prototype_implement'])?$_POST['prototype_implement']:"";	
    
	if($page!="smis-base" && !isset($_POST['download_token']) &&  $action!="notification" ){		
        $array = array();
        $array['page'] = $page;
        $array['action'] = $action;
        $array['prototype_name'] = $pro_name;
        $array['prototype_slug'] = $pro_slug;
        $array['prototype_implement'] = $pro_implement;
        if(isset($_POST['action_tab'])){
            $array['action_tab'] = $_POST['action_tab'];
        }
        if(isset($_POST['smis_icon'])){
            $array['smis_icon'] = $_POST['smis_icon'];
        }
        if(isset($_POST['smis_title'])){
            $array['smis_title'] = $_POST['smis_title'];
        }    
		if(!isset($_POST['no-cookie-change'])){
			setrawcookie("smis-index",rawurlencode(json_encode($array)));
		}
	}
}

/**
 * @brief force to change the cookie.
 * @param String $action 
 * @return  
 */
function forceChangeCookie($page,$action){
    $pro_name=isset($_POST['prototype_name'])?$_POST['prototype_name']:"";
	$pro_slug=isset($_POST['prototype_slug'])?$_POST['prototype_slug']:"";
	$pro_implement=isset($_POST['prototype_implement'])?$_POST['prototype_implement']:"";	
	if($page!="smis-base" && !isset($_POST['download_token']) &&  $action!="notification" ){		
		$array=array(
					"page"=>$page,
					"action"=>$action,
					"prototype_name"=>$pro_name,
					"prototype_slug"=>$pro_slug,
					"prototype_implement"=>$pro_implement
				);
		setrawcookie("smis-index",rawurlencode(json_encode($array)));
	}
}

function is_memcached_enabled(){
	if(defined("SMIS_MEMCACHED_ENABLE")){
		return SMIS_MEMCACHED_ENABLE==1;
	}else{
		define('SMIS_MEMCACHED_ENABLE',0);
	}
	return false;
}


function get_memcached_server(){
	if(defined("SMIS_MEMCACHED_SERVER")){
		return SMIS_MEMCACHED_SERVER;
	}else{
		define('SMIS_MEMCACHED_SERVER',"localhost");
	}
	return "localhost";
}

function get_memcached_port(){
	if(defined("SMIS_MEMCACHED_PORT")){
		return SMIS_MEMCACHED_PORT;
	}else{
		define('SMIS_MEMCACHED_PORT',11211);
	}
	return 11211;
}

function get_memcached_locker_timeout(){
	if(defined('SMIS_MEMCACHED_LOCKER_TIMEOUT')){
		return SMIS_MEMCACHED_LOCKER_TIMEOUT;
	}else{
		define('SMIS_MEMCACHED_LOCKER_TIMEOUT',60);
	}
	return 60;
}

function is_no_db(){
	if(defined('SMIS_NODB')){
		return true;
	}
	return false;
}



/**
 * checking is the sytem in installed
 * @return boolean
 */
function is_system_installed(){
	if(is_no_db()){
		global $wpdb;
		$dbconnector = new DBConnector(SMIS_SERVER,SMIS_DATABASE,SMIS_USERNAME,SMIS_PASSWORD);
		$wpdb = new DBController($dbconnector);
		return true;
	}
	
	if(defined ( "MULTIPLE_INSTALLATOR" )){
		return false;
	}
	
	if(!file_exists("smis-config.php")){
		return false;
	}
	require_once("smis-config.php");
	if(!defined('SMIS_SERVER')) {
		return false;
	}

	$dbconnector = new DBConnector(SMIS_SERVER,SMIS_DATABASE,SMIS_USERNAME,SMIS_PASSWORD);
	$result = $dbconnector->connect();
	if($result==null){
		return false;
	}
	global $wpdb;
	$wpdb = new DBController($dbconnector);
	if(!$wpdb->is_installed()){
		return false;
	}
	return true;
}

/**
 * check wether this is multisite installator or not.
 * if true then do the multisite installator.
 * 
 * */ 
 function is_multisite(){
	 return defined ( "MULTIPLE_INSTALLATOR" ) || defined ( "MULTISITE" );
 }

/**
 * checking is that installation process
 * @return boolean
 */
function is_installing_process(){
	if(isset($_POST['action']) && $_POST['action']=="smis-install-action")
		return true;
	return false;
}

/**
 * this used for checking is the system an ajax or not
 * @return boolean
 */
function is_ajax(){
	if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest' &&  isset($_POST['page']) && isset($_POST['action']) ){
		return true;
	}
	return false;
}

function getSessionPrefix(){
	if(!defined('SMIS_SESSION_PREFIX')){
		define('SMIS_SESSION_PREFIX','SMIS'); 
	}
	return SMIS_SESSION_PREFIX;
}

/**check weather it is on web socket or not */
function is_on_websocket(){
	if(session_id()==""){
		return true;
	}else{
		return false;
	}
}

function get_ssid($conn = null){
    // 1. If session already active
    if (session_id() !== "") {
        return session_id();
    }

    // 2. Normal HTTP (AJAX / browser)
    if (isset($_COOKIE[session_name()])) {
        return $_COOKIE[session_name()];
    }

    // 3. WebSocket (from headers)
    if ($conn !== null && isset($conn->httpRequest)) {
        $headers = $conn->httpRequest->getHeaders();

        if (isset($headers['Cookie'])) {
            parse_str(str_replace('; ', '&', $headers['Cookie']), $cookies);

            if (isset($cookies[session_name()])) {
                return $cookies[session_name()];
            }
        }
    }
    return null;
}

function unsetSession($name, $conn = null){
    $key = getSessionPrefix() . "-" . $name;
    if(is_web_socket_enabled()){
        $ssid = get_ssid($conn);
        if(!$ssid){
            return false;
        }
        require_once "smis-base/class/SmisMemCache.php";
        $smis_memcached = SmisMemCache::getSmisMemCache();
        $value = $smis_memcached->getData($ssid);
        if(is_array($value) && isset($value[$key])){
            unset($value[$key]);
            $smis_memcached->setData($ssid,$value,get_web_socket_timeout());
        }
        return true;
    } else {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        unset($_SESSION[$key]);
        return true;
    }
}

function unsetSessionContent($name, $content_name, $conn = null){
    $key = getSessionPrefix() . "-" . $name;
    if(is_web_socket_enabled()){
        $ssid = get_ssid($conn);
        if(!$ssid){
            return false;
        }
        require_once "smis-base/class/SmisMemCache.php";
        $smis_memcached = SmisMemCache::getSmisMemCache();
        $value = $smis_memcached->getData($ssid);
        if(is_array($value) && isset($value[$key][$content_name])){
            unset($value[$key][$content_name]);
            $smis_memcached->setData($ssid, $value, get_web_socket_timeout());
        }
        return true;
    } else {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        unset($_SESSION[$key][$content_name]);
        return true;
    }
}

function getSessionAll(){
	if(is_web_socket_enabled()){
		$ssid = get_ssid();
		require_once "smis-base/class/SmisMemCache.php";
		$smis_memcached = SmisMemCache::getSmisMemCache();
		$value = $smis_memcached->getData($ssid);
		return $value;
	}else{
		return $_SESSION;
	}	
	
}

function getSession($name, $conn = null){
    $key = getSessionPrefix() . "-" . $name;
    if(is_web_socket_enabled()){
        $ssid = get_ssid($conn);
        if(!$ssid){
            return null;
        }
        require_once "smis-base/class/SmisMemCache.php";
        $smis_memcached = SmisMemCache::getSmisMemCache();
        $value = $smis_memcached->getData($ssid);
        return (is_array($value) && isset($value[$key]))? $value[$key]: null;
    } else {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        return $_SESSION[$key] ?? null;
    }
}

function setSession($name, $value, $conn = null){
    $key = getSessionPrefix() . "-" . $name;
    // 🔹 WebSocket / Memcached mode
    if(is_web_socket_enabled()){
        $ssid = get_ssid($conn);
        // ❗ critical validation
        if(!$ssid){
            return false;
        }
        require_once "smis-base/class/SmisMemCache.php";
        $smis_memcached = SmisMemCache::getSmisMemCache();
        $valuex = $smis_memcached->getData($ssid);
        // ✅ fix null crash
        if(!is_array($valuex)){
            $valuex = [];
        }
        // ✅ consistent key naming (IMPORTANT)
        $valuex[$key] = $value;
        $smis_memcached->setData($ssid,$valuex,get_web_socket_timeout());
        return true;
    } else {
        // 🔹 Normal PHP session mode
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        $_SESSION[$key] = $value;
        return true;
    }
}

function setSessionContent($name, $content_name, $value, $conn = null){
    $key = getSessionPrefix() . "-" . $name;
    if(is_web_socket_enabled()){
        $ssid = get_ssid($conn);
        if(!$ssid){
            return false;
        }
        require_once "smis-base/class/SmisMemCache.php";
        $smis_memcached = SmisMemCache::getSmisMemCache();
        $valuex = $smis_memcached->getData($ssid);
        if(!is_array($valuex)){
            $valuex = [];
        }
        if(!isset($valuex[$key]) || !is_array($valuex[$key])){
            $valuex[$key] = [];
        }
        $valuex[$key][$content_name] = $value;
        $smis_memcached->setData($ssid,$valuex,get_web_socket_timeout());
        return true;
    } else {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        if(!isset($_SESSION[$key]) || !is_array($_SESSION[$key])){
            $_SESSION[$key] = [];
        }
        $_SESSION[$key][$content_name] = $value;
        return true;
    }
}

function getSessionContent($name, $content_name, $conn = null){
    $key = getSessionPrefix() . "-" . $name;
    if(is_web_socket_enabled()){
        $ssid = get_ssid($conn);
        if(!$ssid){
            return null;
        }
        require_once "smis-base/class/SmisMemCache.php";
        $smis_memcached = SmisMemCache::getSmisMemCache();
        $valuex = $smis_memcached->getData($ssid);
        return (is_array($valuex) && isset($valuex[$key][$content_name]))? $valuex[$key][$content_name]: null;
    } else {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        return $_SESSION[$key][$content_name] ?? null;
    }
}

function issetSessionContent($name,$content_name){
	if(is_web_socket_enabled()){
		$ssid = get_ssid();
		require_once "smis-base/class/SmisMemCache.php";
		$smis_memcached = SmisMemCache::getSmisMemCache();
		$valuex = $smis_memcached->getData($ssid);
		if(isset($valuex[$name])){
			return isset($valuex[$name][$content_name]);
		}
	}else{
		if(isset($_SESSION[getSessionPrefix()."-".$name])){
			return isset($_SESSION[getSessionPrefix()."-".$name][$content_name]);
		}
	}
	return false;
}

function issetSession($name, $conn = null){
    $key = getSessionPrefix() . "-" . $name;
    if(is_web_socket_enabled()){
        $ssid = get_ssid($conn);
        if(!$ssid){
            return false;
        }
        require_once "smis-base/class/SmisMemCache.php";
        $smis_memcached = SmisMemCache::getSmisMemCache();
        $value = $smis_memcached->getData($ssid);
        return is_array($value) && isset($value[$key]);
    } else {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        return isset($_SESSION[$key]);
    }
}

function getCookie($name){
	return $_COOKIE[getSessionPrefix()."-".$name];
}

function issetHasCookie($name){
	return isset($_COOKIE[getSessionPrefix()."-".$name]) && $_COOKIE[getSessionPrefix()."-".$name]!="";
}

function setSMISCookie($name,$value,$duration){
	$secure = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS']!=='' && strtolower($_SERVER['HTTPS'])!=='off';
	$same_site = (defined("SMIS_CROSS_COOKIE") && SMIS_CROSS_COOKIE==1)?"None":"Lax";
	setcookie(getSessionPrefix()."-".$name,$value,array(
		'expires'=>$duration,
		'path'=>'/',
		'secure'=>$secure || $same_site==="None",
		'httponly'=>true,
		'samesite'=>$same_site
	));
}

function unsetSMISCookie($name){
	$secure = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS']!=='' && strtolower($_SERVER['HTTPS'])!=='off';
	$same_site = (defined("SMIS_CROSS_COOKIE") && SMIS_CROSS_COOKIE==1)?"None":"Lax";
	setcookie(getSessionPrefix()."-".$name,"",array(
		'expires'=>time()-3600,
		'path'=>'/',
		'secure'=>$secure || $same_site==="None",
		'httponly'=>true,
		'samesite'=>$same_site
	));
}

/**
 * check is user authorize to do something
 * it called in index.php
 * @param string $is_realtime
 * @return boolean
 */
function is_authorize($is_realtime=false){
	require_once "smis-base/class/DeviceLocker.php";
	global $wpdb;
	$force_frontpage = isset($_GET['smis-frontpage']) && $_GET['smis-frontpage']=="1";
	$has_device_context = issetSession('device_auth_id') || issetHasCookie(DeviceLocker::COOKIE_NAME);
	if($force_frontpage && !$has_device_context){
		return false;
	}
	if(issetSession('userid')){
		global $user;
		$user=new User();
		if(!$user->loadUser(getSession('userid'))){
			DeviceLocker::clearDeviceSessionAndCookie();
			return false;
		}
		if(issetSession('device_auth_id')){
			$device_check = DeviceLocker::verifyActiveDeviceSession($wpdb, $user->getID());
			if(!$device_check['valid'] || $user->isRevokeAccess()){
				DeviceLocker::clearDeviceSessionAndCookie();
				logout();
				return false;
			}
			if($force_frontpage && !DeviceLocker::isLockedSession()){
				return false;
			}
			return true;
		}
		$session_ok = $user->checkSession($is_realtime);
		if($session_ok){
			$user->ensurePersistentLogin();
			return $session_ok;
		}
	}

	if(issetHasCookie(DeviceLocker::COOKIE_NAME)){
		global $user;
		$user=new User();
		if(DeviceLocker::recoverFromCookie($wpdb, $user)){
			if($force_frontpage && !DeviceLocker::isLockedSession()){
				return false;
			}
			return true;
		}
	}

	if($force_frontpage){
		return false;
	}
	
	if(issetHasCookie('userid')){
		global $user;
		$user=new User();
		$loaded = $user->loadCookie(getCookie('userid'));
		if(!$loaded){
			unsetSMISCookie('userid');
		}
		return $loaded;
	}
	//return true;
	return false;
}

function is_force_loginpage(){
	if(isset($_GET['smis-frontpage']) && $_GET['smis-frontpage']=="0"){
		return true;
	}
	return false;
}

/**
 * check whether reques is download mode
 * true if yes
 * @return boolean
 */
function is_download(){
	if(isset($_POST['smis_download']) )
		return true;
	return false;
}

/**
 * Check whether the current request is a secret file download (index.php?fisec=<id>).
 * @return boolean
 */
function is_secret_download(){
	if(isset($_GET['fisec']) && trim((string)$_GET['fisec']) !== '')
		return true;
	return false;
}

/**
 * check is this a server bus that request this system
 * @return boolean
 */
function is_serverbus_request(){
	if(isset($_POST['msg']) && isset($_POST['smis-agent']) && $_POST['smis-agent']=="smis-service" )
		return true;
	return false;
}


/**
 * check is the system try to register
 * @return boolean
 */
function is_registration(){
	if(isset($_POST['action']) && $_POST['action']=="smis-registration" )
		return true;
	return false;
}

/**
 * check is this a server bus that request this system
 * @return boolean
 */
function is_try_login(){
	if(isset($_POST['action']) && $_POST['action']=="smis-login-page" )
		return true;
	return false;
}

/**
 * check whether is the realtime mode
 * if yes return true, otherwise return false
 * @return boolean
 */
function is_realtime(){
	if(isset($_POST['action']) && $_POST['action']=="smis-realtime" )
		return true;
	return false;
}


function getFilePerm($file){
	$perms = fileperms($file);
	
	if (($perms & 0xC000) == 0xC000) {// Socket
		$info = 's';
	} elseif (($perms & 0xA000) == 0xA000) {// Symbolic Link
		$info = 'l';
	} elseif (($perms & 0x8000) == 0x8000) { // Regular
		$info = '-';
	} elseif (($perms & 0x6000) == 0x6000) { // Block special
		$info = 'b';
	} elseif (($perms & 0x4000) == 0x4000) { // Directory
		$info = 'd';
	} elseif (($perms & 0x2000) == 0x2000) { // Character special
		$info = 'c';
	} elseif (($perms & 0x1000) == 0x1000) {// FIFO pipe
		$info = 'p';
	} else {// Unknown
		$info = 'u';
	}
	
	// Owner
	$info .= (($perms & 0x0100) ? 'r' : '-');
	$info .= (($perms & 0x0080) ? 'w' : '-');
	$info .= (($perms & 0x0040) ?
			(($perms & 0x0800) ? 's' : 'x' ) :
			(($perms & 0x0800) ? 'S' : '-'));
	
	// Group
	$info .= (($perms & 0x0020) ? 'r' : '-');
	$info .= (($perms & 0x0010) ? 'w' : '-');
	$info .= (($perms & 0x0008) ?
			(($perms & 0x0400) ? 's' : 'x' ) :
			(($perms & 0x0400) ? 'S' : '-'));
	
	// World
	$info .= (($perms & 0x0004) ? 'r' : '-');
	$info .= (($perms & 0x0002) ? 'w' : '-');
	$info .= (($perms & 0x0001) ?
			(($perms & 0x0200) ? 't' : 'x' ) :
			(($perms & 0x0200) ? 'T' : '-'));
	return $info;
	
}

/**
 * get all file inside Directory
 * @param string $dir path to the dir
 * @param boolean $recursive if true it will return recursively
 * @return array of string.
 */
function getAllFileInDir($directory,$recursive=false,$file_only=true,$showfileinfo=false){
	if(! file_exists($directory)) return array();
	$dir = new DirectoryIterator($directory);
	$result=array();
	$key=array();
	foreach ($dir as $fileinfo) {
		if (!$fileinfo->isDot()) {
			$name=$fileinfo->getFileName();
			$result_content=$name;
			if($showfileinfo){
				$result_content=array();
				$result_content['name']=$name;
				$result_content['path']=$directory."/".$name;
                $result_content['owner']=fileowner($directory."/".$name);
                if(function_exists ( "posix_getpwuid" )){
                    $psix=posix_getpwuid($result_content['owner']);
                }else{
                    $psix['name'] = "windows";
                }
				$result_content['user']=$psix['name'];				
				$result_content['size']=filesize($result_content['path']);
				$result_content['hidden']=startsWith($name,".");
				$result_content['mode']=decoct(fileperms($result_content['path']) & 0777) ;
				$result_content['fd']=is_file($result_content['path'])?"file":"directory";
				$result_content['istext']=substr(finfo_file(finfo_open(FILEINFO_MIME),$result_content['path']), 0, 4) == 'text';
			}
			$is_file=is_file($directory."/".$name);
			if( $is_file || ($is_file && !$recursive && !$file_only) ){
				$key[]=$name;
				$result[]=$result_content;
			}else if(is_dir($directory."/".$name) ){
				if(!$file_only){
					$key[]=$name;
					$result[]=$result_content;
				}
				if($recursive){
					$key[]=$name;
					$result[][$name]=getAllFileInDir($directory."/".$name,$recursive,$file_only,$showfileinfo);
				}
			}
		}
	}
	
	if(empty($key)) asort($result);
	else array_multisort($key,SORT_ASC,$result);
	
	return $result;
}

function show_error(){
	ini_set('display_errors', 1);
	ini_set('display_startup_errors', 1);
	error_reporting(E_ALL);
}

function listFullPath(&$array,$directory,$list){
	if(is_array($list)){
		foreach($list as $name=>$content){
			if(is_string($name)) $array[$name]=$directory."/".$name;
			if(is_string($content)) $array[$content]=$directory."/".$content;
			if(is_array($content)) {
				if(is_string($name)) listFullPath($array,$directory."/".$name,$content);
				else listFullPath($array,$directory,$content);
			}
		}
	}
}

function get_entity_name($db,$slug){
	$dbtable = new DBTable($db,"smis_adm_prototype");
	$x		 = $dbtable ->select(array("slug"=>$slug));
	if($x!=null){
		return $x->nama;
	}
	return "";

}

function get_machine(){
	if(!defined("SMIS_MACHINE")){
		define('SMIS_MACHINE',"");
	}
	return trim((string)SMIS_MACHINE);
}
