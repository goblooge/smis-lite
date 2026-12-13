<?php

global $TIME_START;
global $MEMORY_START;
global $MEMORY_PEAK_START;
global $installed;
global $authorize;
$TIME_START		= microtime(true);
$MEMORY_START = memory_get_usage();
$MEMORY_PEAK_START = memory_get_peak_usage();

global $CHANGE_COOKIE;
$CHANGE_COOKIE 	= true;
global $VIRTUAL_PATH;
$VIRTUAL_PATH 	= "";
global $wpdb;

if(file_exists("smis-config.php")){
	require_once ("smis-config.php");
}

if(defined('SMIS_DEBUG') && SMIS_DEBUG){
	ini_set('display_errors', 1);
	ini_set('display_startup_errors', 1);
	error_reporting(E_ALL);
}else{
	ini_set('display_errors', 0);
	ini_set('display_startup_errors', 0);
	if (defined('E_STRICT') && PHP_VERSION_ID < 80400) {
		error_reporting(E_ALL & ~E_NOTICE & ~E_DEPRECATED & ~E_STRICT);
	} else {
		error_reporting(E_ALL & ~E_NOTICE & ~E_DEPRECATED);
	}
}

if(defined("SMIS_NON_WWW") && isset($_SERVER['HTTP_HOST'])){
	if(SMIS_NON_WWW==1){
		//redirect www to non www
		$protocol = (@$_SERVER["HTTPS"] == "on") ? "https://" : "http://";
		if (substr($_SERVER['HTTP_HOST'], 0, 4) == 'www.') {
			$path = str_replace("www.","",$_SERVER['HTTP_HOST']).'/'.$_SERVER['REQUEST_URI'];
			$path = str_replace("//","/",$path);
			$url = 'location: '.$protocol.$path;
			header ($url);
			exit;
		}		
	}else if(SMIS_NON_WWW==-1){
		//redirect non www to www
		$protocol = (@$_SERVER["HTTPS"] == "on") ? "https://" : "http://";
		if (substr($_SERVER['HTTP_HOST'], 0, 4) !== 'www.') {
			$path = "www.".$_SERVER['HTTP_HOST'].'/'.$_SERVER['REQUEST_URI'];
			$path = str_replace("//","/",$path);
			$url = 'location: '.$protocol.$path;
			header ($url);
			exit;
		}
	}
}


require_once 'smis-base/php/smis-include-ui.php';
require_once 'smis-base/php/smis-include-system.php';
require_once 'smis-base/functions/smis-libs-function-string.php';
require_once 'smis-base/functions/smis-libs-function-essential.php';
require_once 'smis-base/functions/smis-libs-function-ui.php';

$is_https = (isset($_SERVER['HTTPS']) && ($_SERVER['HTTPS'] === 'on' || $_SERVER['HTTPS'] === '1')) 
	|| (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https') 
	|| (isset($_SERVER['HTTP_X_FORWARDED_SSL']) && $_SERVER['HTTP_X_FORWARDED_SSL'] === 'on')
	|| (isset($_SERVER['HTTP_X_FORWARDED_SCHEME']) && $_SERVER['HTTP_X_FORWARDED_SCHEME'] === 'https')
	|| (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443);

if(defined("SMIS_CROSS_COOKIE") && SMIS_CROSS_COOKIE==1){
	session_set_cookie_params([
		'lifetime' => 0,
		'path' => '/',
		'secure' => true, // Required for SameSite=None
		'httponly' => true,
		'samesite' => 'None' // Allow cross-origin iframe use
	]);
}else{
	if(!defined('SMIS_CROSS_COOKIE')){
		define('SMIS_CROSS_COOKIE', 0);
	}
	session_set_cookie_params([
		'lifetime' => 0,
		'path' => '/',
		'secure' => $is_https,
		'httponly' => true,
		'samesite' => 'Lax'
	]);
}


$prev = getSessionPrefix();
if($prev!=""){
	session_name($prev);	
}
start_session_safe();


$ajax 							= is_ajax() || ( isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'POST'); // bypass non ajax request
$installed 						= is_system_installed(); 						                                        // check is this system was installed
$installing 					= is_installing_process (); 	
$authorize						= false;
$VIRTUAL_PATH					= get_virtual_path();

if(!is_dir("smis-temp")){
	@mkdir("smis-temp", 0777, true);
}
@file_put_contents("smis-temp/directlog.txt",
	"[" . date("Y-m-d H:i:s") . "] index bootstrap " .
	json_encode(array(
		"request_uri" => isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : "",
		"virtual_path" => $VIRTUAL_PATH,
		"ajax" => $ajax ? 1 : 0
	), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . PHP_EOL,
	FILE_APPEND
);

if(is_no_db() && !$ajax && !is_direct() && !is_download() && !is_secret_download()){
	require_once 'smis-base/php/smis-nodb-headless.php';
	return;
}

// check is this request is installing request
setSession('smis-cache-version',"");

if (! $installed) {	
	require_once 'smis-base/php/smis-function.php'; 
	if (! $ajax ) {
		require_once 'smis-base/functions/smis-libs-function-ui.php';
		require_once 'smis-base/php/smis-index.php';
	} else if(isset($_POST['body-loader'])){
		require_once 'smis-base/functions/smis-libs-function-ui.php';
		require_once 'smis-base/php/smis-function.php'; 
		require_once 'smis-base/php/smis-body.php';
	}else if ($installing) { // install using ajax
		require_once 'smis-base/php/smis-install-action.php';
		require_once 'smis-base/php/smis-end-process.php';
	} else { // ajax but not installed
		if (isset ( $_COOKIE ["smis-index"] )) {
			setcookie ( "smis-index", '', time () - 7000000 );
		}
		setSession("user",null);
		session_destroy ();
		
		$response = new ResponsePackage();
		$response ->setAlertVisible(true)
				  ->setStatus(ResponsePackage::$STATUS_NOT_INSTALLED)
				  ->setAlertContent("System Not Installed", "The smis system is not installed", "alert-danger")
				  ->setContent("");
		echo json_encode($response->getPackage());
	}
} else {
	$realtime			= is_realtime();			// check is this the realtime request
	$authorize 			= is_authorize($realtime); 	// check is the user was authorized
	$is_try_login 		= is_try_login(); 			// check is that trying login
	$is_registration 	= is_registration(); 		// check is that trying login

	if ($authorize && class_exists('DeviceLocker') && DeviceLocker::isLockedSession() && !isset($argv)) {
		if (isset($_COOKIE['smis-index'])) {
			$lockedIndexCookie = json_decode($_COOKIE['smis-index'], true);
			if (is_array($lockedIndexCookie) && isset($lockedIndexCookie['page']) && trim((string)$lockedIndexCookie['page']) === 'smis-administrator') {
				unset($_COOKIE['smis-index']);
				setcookie('smis-index', '', time() - 3600, '/');
			}
		}
		$lockedTargetUrl = DeviceLocker::getLockedTargetUrl();
		$isLoginDirect = (trim(strtolower((string)$VIRTUAL_PATH), "/") === "sapi/user/login") || (isset($_GET['smis_direct']) && trim((string)$_GET['smis_direct']) === "ulogin");
		if (!$isLoginDirect && DeviceLocker::isAdminRequestBlocked($_POST, $_GET)) {
			if ($ajax) {
				if (!headers_sent()) {
					header("HTTP/1.1 403 Forbidden");
					header("Content-Type: application/json; charset=utf-8");
				}
				$blockedRes = ResponsePackage::getInstance();
				$blockedRes->setStatus(ResponsePackage::$STATUS_OK);
				$blockedRes->setAlert(true, "Device Locked", "Access to administrator modules is disabled for locked devices.", ResponsePackage::$TIPE_DANGER);
				$blockedRes->setContent(null);
				$blockedRes->echoJSON();
			} else {
				$lockedAbsoluteUrl = DeviceLocker::buildAbsoluteUrl($lockedTargetUrl);
				if (!headers_sent()) {
					header("Location: " . $lockedAbsoluteUrl, true, 302);
				}
			}
			require_once 'smis-base/php/smis-end-process.php';
			return;
		}
		if (!$ajax && !$is_try_login && !$is_registration && !is_download() && !is_secret_download()) {
			if (!DeviceLocker::isCurrentRequestAllowed($lockedTargetUrl, null, $_GET, get_base_url(), $VIRTUAL_PATH)) {
				$lockedAbsoluteUrl = DeviceLocker::buildAbsoluteUrl($lockedTargetUrl);
				if (!headers_sent()) {
					header("Location: " . $lockedAbsoluteUrl, true, 302);
				}
				require_once 'smis-base/php/smis-end-process.php';
				return;
			}
		}
	}

	if ($is_try_login) {
		require_once 'smis-base/php/smis-function.php';
		require_once 'smis-base/php/smis-init-variable.php';
		require_once 'smis-base/php/smis-login-page.php';
		require_once 'smis-base/php/smis-end-process.php';
	} else if ($is_registration) {
		require_once 'smis-base/php/smis-function.php';
		require_once 'smis-base/php/smis-init-variable.php';
		require_once 'smis-base/php/smis-registration.php';
		require_once 'smis-base/php/smis-end-process.php';
	} else if (is_download ()) { // download file only
		require_once ("smis-base/php/smis-download.php");
	} else if (is_secret_download ()) { // secret file download (checks access on click)
		require_once ("smis-base/php/smis-secret-download.php");
	}else if($VIRTUAL_PATH!="" && $VIRTUAL_PATH!="index.php"){
		//$dbconnector = new DBConnector ( SMIS_SERVER, SMIS_DATABASE, SMIS_USERNAME, SMIS_PASSWORD );
		//$result 	 = $dbconnector->connect ();
		require_once 'smis-base/php/smis-function.php';
		require_once 'smis-base/php/smis-init-variable.php';
		require_once "smis-base/php/smis-php-ini.php";
		require_once 'smis-administrator/virtual-path.php';
		require_once 'smis-base/php/smis-end-process.php';
	}else if ( (! $authorize || is_direct()) && !isset($_POST['smis_upload_token']) ) {
		if(is_direct()){
            require_once 'smis-base/php/smis-function.php';
			require_once 'smis-base/php/smis-init-variable.php';
            require_once "smis-base/php/smis-php-ini.php";
            
            $cache_version 					= getSettings($db, "smis-cache-version", "");
            if($cache_version=="-1"){
                $cache_version = date("Ymdhisu");
            }
            $cache_version 					= $cache_version==""?"":"?no-cache=".$cache_version;
			setSession('smis-cache-version',$cache_version);          
            date_default_timezone_set (getSettings ( $db, "smis_autonomous_timezone", "Asia/Jakarta") );
            require_once "smis-base/php/smis-direct.php";
        }else{
			require_once 'smis-base/php/smis-function.php';
			require_once 'smis-base/php/smis-init-variable.php';
			require_once "smis-base/php/smis-php-ini.php";
			//$dbconnector = new DBConnector ( SMIS_SERVER, SMIS_DATABASE, SMIS_USERNAME, SMIS_PASSWORD );
			//$result 	 = $dbconnector->connect ();
			$enable_frnt = getSettings($db,"smis-frontpage-enabled","0");
			$override = getSettings($db,"smis-frontpage-override","0");
			$landpage 	 = getSettings($db,"smis-frontpage-landing","0");
            date_default_timezone_set (getSettings ( $db, "smis_autonomous_timezone", "Asia/Jakarta") );
            
			if($enable_frnt=="1" && $landpage!="" || $enable_frnt=="2"){
                /**front page enabled */
                $cache_version 					= getSettings($db, "smis-cache-version", "");
                if($cache_version=="-1"){
                    $cache_version = date("Ymdhisu");
                }
                $cache_version 					= $cache_version==""?"":"?no-cache=".$cache_version;
				setSession("smis-cache-version",$cache_version);
				if($ajax && !isset($argv) ) {
					if(isset($_POST['body-loader'])){
						require_once 'smis-base/php/smis-body.php';
					}else{
						require_once $landpage.'/index.php';
					}					
				} else {
					if($override=="1" && !is_force_loginpage()){
						$landpage	= getSettings($db,"smis-frontpage-landing","0");
						require_once $landpage."/frontpage.php";
					}else{
						/**this function used to determine weather need to update all resource */
						require_once 'smis-base/php/smis-index.php';
					}
				}
			}else{
				/**front page disabled */
				if($ajax) {
					if(isset($_POST['body-loader'])){
						require_once 'smis-base/php/smis-body.php';
					}else{
						require_once 'smis-base/php/smis-login-out.php';
					}
				} else {
					require_once 'smis-base/php/smis-login-out-reload.php';
					require_once 'smis-base/php/smis-function.php';
					require_once 'smis-base/php/smis-index.php';
				}
			}
		}
		require_once 'smis-base/php/smis-end-process.php';
	} else {
		//$dbconnector = new DBConnector ( SMIS_SERVER, SMIS_DATABASE, SMIS_USERNAME, SMIS_PASSWORD );
		//$result 	 = $dbconnector->connect ();
		require_once 'smis-base/php/smis-function.php';
		require_once 'smis-base/php/smis-init-variable.php';
		require_once "smis-base/php/smis-php-ini.php";

		/**this function used to determine weather need to update all resource */
		$cache_version 					= getSettings($db, "smis-cache-version", "");
		if($cache_version=="-1"){
			$cache_version = date("Ymdhisu");
		}
		$cache_version 					= $cache_version==""?"":"?no-cache=".$cache_version;
		setSession('smis-cache-version',$cache_version);
		date_default_timezone_set (getSettings ( $db, "smis_autonomous_timezone", "Asia/Jakarta") );
		
		if(isset($_POST['smis_upload_token']) && !isset($_POST['command'])){
			require_once 'smis-base/php/smis-upload.php';
		}else{
			if (! isset ( $_POST ['page'] )){
				/* then ready show the default home page*/
				require_once 'smis-base/php/smis-base.php';               
			}
			if(isset($_POST['body-loader'])){
				require_once 'smis-base/php/smis-body.php';
			}else if (isset ( $_POST ['download_token'] ) || $ajax) {
				ob_start ();
				if(getSettings($db, "smis-debuggable-mode","0")=="1"){
					show_error();
				}
				try{
					require_once (loadPage ());
				}catch(Exception $e){
					global $querylog;
					if($querylog!=null)
						$querylog->addError("Load Error : ".$e->getMessage());
					}
				$result = ob_get_clean ();
				if ($CHANGE_COOKIE && ! isset ( $_POST ['smis_help'] )) {
					changeCookie ();
				}
				echo $result;
			} else{
				require_once 'smis-base/php/smis-index.php';
			}
		}
		require_once 'smis-base/php/smis-end-process.php';
	}
}
