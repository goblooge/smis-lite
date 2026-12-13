<?php 
/**
 * this function allow user to 
 * access smis directly without even login
 * it's same like blog post
 * 
 * @author : Nurul Huda
 * @since  : 18 Apr 2017
 * @version : 1.0.0
 * @copyright : goblooge@gmail.com
 * @license : LGPLv3
 * */
 

require_once ('smis-base/php/smis-function.php');

function smis_direct_get_bearer_token()
{
    $header = "";
    if (isset($_SERVER["HTTP_AUTHORIZATION"])) {
        $header = $_SERVER["HTTP_AUTHORIZATION"];
    } else if (isset($_SERVER["Authorization"])) {
        $header = $_SERVER["Authorization"];
    } else if (function_exists("apache_request_headers")) {
        $headers = apache_request_headers();
        if (isset($headers["Authorization"])) {
            $header = $headers["Authorization"];
        } else if (isset($headers["authorization"])) {
            $header = $headers["authorization"];
        }
    }

    $header = trim((string) $header);
    if ($header != "" && stripos($header, "Bearer ") === 0) {
        return trim(substr($header, 7));
    }

    if (isset($_POST["bearer"])) {
        return trim((string) $_POST["bearer"]);
    }
    if (isset($_GET["bearer"])) {
        return trim((string) $_GET["bearer"]);
    }
    if (isset($_POST["token"])) {
        return trim((string) $_POST["token"]);
    }
    if (isset($_GET["token"])) {
        return trim((string) $_GET["token"]);
    }

    return "";
}

function smis_direct_get_utc_timestamp()
{
    if (isset($_POST["utc_timestamp"])) {
        return $_POST["utc_timestamp"];
    }
    if (isset($_GET["utc_timestamp"])) {
        return $_GET["utc_timestamp"];
    }
    if (isset($_POST["timestamp"])) {
        return $_POST["timestamp"];
    }
    if (isset($_GET["timestamp"])) {
        return $_GET["timestamp"];
    }
    if (isset($_SERVER["HTTP_X_SMIS_UTC_TIMESTAMP"])) {
        return $_SERVER["HTTP_X_SMIS_UTC_TIMESTAMP"];
    }
    return "";
}

function smis_direct_get_device_id()
{
    if (isset($_POST["device_id"])) {
        return trim((string) $_POST["device_id"]);
    }
    if (isset($_GET["device_id"])) {
        return trim((string) $_GET["device_id"]);
    }
    if (isset($_POST["mac_address"])) {
        return trim((string) $_POST["mac_address"]);
    }
    if (isset($_SERVER["HTTP_X_DEVICE_ID"])) {
        return trim((string) $_SERVER["HTTP_X_DEVICE_ID"]);
    }
    return "";
}

function smis_direct_get_device_name()
{
    if (isset($_POST["device_name"])) {
        return trim((string) $_POST["device_name"]);
    }
    if (isset($_GET["device_name"])) {
        return trim((string) $_GET["device_name"]);
    }
    if (isset($_SERVER["HTTP_X_DEVICE_NAME"])) {
        return trim((string) $_SERVER["HTTP_X_DEVICE_NAME"]);
    }
    return "";
}

function smis_direct_get_command_for_log()
{
    $keys = array("command", "service_action", "app_command");
    foreach ($keys as $key) {
        if (isset($_POST[$key]) && trim((string) $_POST[$key]) != "") {
            return trim((string) $_POST[$key]);
        }
        if (isset($_GET[$key]) && trim((string) $_GET[$key]) != "") {
            return trim((string) $_GET[$key]);
        }
    }
    return "";
}

function smis_direct_log_bearer_debug($message, $context = null)
{
    global $querylog;
    if (!isset($querylog) || $querylog == null) {
        return;
    }

    $querylog->addMessage("[BearerDebug] " . $message);
    if ($context !== null) {
        if (!is_string($context)) {
            $context = json_encode($context, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        }
        $querylog->addMessage("[BearerDebug] " . $context);
    }
}

function smis_direct_get_headers_for_log()
{
    if (function_exists("getallheaders")) {
        $headers = getallheaders();
        if (is_array($headers)) {
            return $headers;
        }
    }

    if (function_exists("apache_request_headers")) {
        $headers = apache_request_headers();
        if (is_array($headers)) {
            return $headers;
        }
    }

    $headers = array();
    foreach ($_SERVER as $key => $value) {
        if (strpos($key, "HTTP_") === 0) {
            $name = strtolower(str_replace("_", "-", substr($key, 5)));
            $name = ucwords($name, "-");
            $headers[$name] = $value;
        }
    }
    if (isset($_SERVER["CONTENT_TYPE"])) {
        $headers["Content-Type"] = $_SERVER["CONTENT_TYPE"];
    }
    if (isset($_SERVER["CONTENT_LENGTH"])) {
        $headers["Content-Length"] = $_SERVER["CONTENT_LENGTH"];
    }
    return $headers;
}

function smis_direct_get_last_php_error_for_log($previousError = null)
{
    $error = error_get_last();
    if ($error == null) {
        return "";
    }
    if ($previousError != null && $error == $previousError) {
        return "";
    }

    return array(
        "type" => isset($error["type"]) ? $error["type"] : "",
        "message" => isset($error["message"]) ? $error["message"] : "",
        "file" => isset($error["file"]) ? $error["file"] : "",
        "line" => isset($error["line"]) ? $error["line"] : ""
    );
}

function smis_direct_log_service_api($directory, $response, $error = "")
{
    global $querylog;
    if (!isset($querylog) || $querylog == null || !is_object($querylog) || !method_exists($querylog, "logServiceApi")) {
        return;
    }

    $serviceId = 0;
    $vpath = "";
    if ($directory != null) {
        $serviceId = isset($directory->id) ? intval($directory->id) : 0;
        $vpath = isset($directory->vpath) ? $directory->vpath : "";
    }

    $querylog->logServiceApi(
        $serviceId,
        curPageURL(),
        $_POST,
        $_GET,
        smis_direct_get_headers_for_log(),
        $vpath,
        $response,
        $error,
        smis_direct_get_command_for_log()
    );
}

function smis_direct_shutdown_log_service_api($directory, $previousError = null)
{
    $error = error_get_last();
    if ($error == null || ($previousError != null && $error == $previousError)) {
        return;
    }

    $fatalTypes = array(E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR);
    if (!in_array($error["type"], $fatalTypes)) {
        return;
    }

    $response = "";
    if (ob_get_level() > 0) {
        $response = ob_get_contents();
    }
    smis_direct_log_service_api($directory, $response, array(
        "type" => isset($error["type"]) ? $error["type"] : "",
        "message" => isset($error["message"]) ? $error["message"] : "",
        "file" => isset($error["file"]) ? $error["file"] : "",
        "line" => isset($error["line"]) ? $error["line"] : ""
    ));
}

function smis_direct_is_disabled($directory)
{
    return $directory != null && isset($directory->is_disable) && intval($directory->is_disable) == 1;
}

global $db;
global $user;
$filter               = array();
$filter['service']    = $_GET['smis_direct'];
$filter['password']   = isset($_GET['smis_direct_password'])?$_GET['smis_direct_password']:$_GET['sdp'];
$filter['autonomous'] = isset($_GET['smis_direct_autonomous'])?$_GET['smis_direct_autonomous']:$_GET['sda'];

$dbtable    = new DBTable($db,"smis_adm_directory");
$x          = null;
if(isset($_GET['smis_direct_id']) && intval($_GET['smis_direct_id']) > 0){
    $x = $dbtable->select(intval($_GET['smis_direct_id']));
}
if($x == null){
    $x = $dbtable->select($filter);
}
$useRawUser = true;
if($x==null){
    //get default
    $x = $dbtable ->select(array("df"=>1));
    if(smis_direct_is_disabled($x)){
        $x = null;
    }
    if($x==null){
        echo "Direct Service Not Found and no default";
        return ;
    }
}

if(smis_direct_is_disabled($x)){
    if(!headers_sent()){
        header("HTTP/1.1 404 Not Found");
    }
    $response = "Direct Service Not Found";
    smis_direct_log_service_api($x, $response, array(
        "message" => "Direct service is disabled by administrator."
    ));
    echo $response;
    return;
}

if (class_exists("DeviceLocker") && DeviceLocker::isLockedSession()) {
    $directModule = isset($x->module) ? trim((string) $x->module) : "";
    $directProvider = isset($x->provider) ? trim((string) $x->provider) : "";
    if ($directModule === "smis-administrator" && $directProvider !== "smis-administrator/direct/user_login.php") {
        if (!headers_sent()) {
            header("HTTP/1.1 403 Forbidden");
            header("Content-Type: application/json; charset=utf-8");
        }
        $response = json_encode(array(
            "status" => "error",
            "message" => "Administrator direct services are disabled for locked devices."
        ), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        smis_direct_log_service_api($x, $response, array(
            "message" => "Blocked administrator direct service for locked device."
        ));
        echo $response;
        return;
    }
}

if(isset($x->is_secret) && $x->is_secret*1==1){
    $useRawUser = false;
    if(!$user->isLogin()){
        require_once "smis-administrator/class/UserAuthManager.php";
        $manager = new UserAuthManager($db);
        $deviceId = smis_direct_get_device_id();
        $utcTimestamp = smis_direct_get_utc_timestamp();
        $bearer = smis_direct_get_bearer_token();
        $validated = $manager->validateBearerAccess($deviceId, $utcTimestamp, $bearer);

        if(!$validated["status"]){
            if (isset($validated["debug"])) {
                smis_direct_log_bearer_debug("Bearer validation failed: " . $validated["message"], $validated["debug"]);
            } else {
                smis_direct_log_bearer_debug("Bearer validation failed: " . $validated["message"]);
            }
            if(!headers_sent()){
                header("HTTP/1.1 401 Unauthorized");
                header("Content-Type: application/json; charset=utf-8");
            }
            $response = json_encode(array(
                "status" => "error",
                "message" => $validated["message"]
            ), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            smis_direct_log_service_api($x, $response, array(
                "message" => $validated["message"],
                "debug" => isset($validated["debug"]) ? $validated["debug"] : array()
            ));
            echo $response;
            return;
        }

        $auth = $validated["auth"];
        if (isset($validated["debug"])) {
            smis_direct_log_bearer_debug("Bearer validation success.", $validated["debug"]);
        } else {
            smis_direct_log_bearer_debug("Bearer validation success.");
        }
        $authUser = new User();
        $authUser->setAutonomous(getSettings($db, "smis_autonomous_id", ""));
        if (!$authUser->loginByUsername($auth->username)) {
            smis_direct_log_bearer_debug("Bearer user load failed for username " . (isset($auth->username) ? $auth->username : ""));
            if(!headers_sent()){
                header("HTTP/1.1 401 Unauthorized");
                header("Content-Type: application/json; charset=utf-8");
            }
            $response = json_encode(array(
                "status" => "error",
                "message" => "User for this bearer is no longer available."
            ));
            smis_direct_log_service_api($x, $response, array(
                "message" => "User for this bearer is no longer available.",
                "username" => isset($auth->username) ? $auth->username : ""
            ));
            echo $response;
            return;
        }

        $authUser->login(1);
        $manager->touchLogin($auth->id, getClientIP(), smis_direct_get_device_name());
        $user = $authUser;
    }
}

ob_start ();
if(getSettings($db, "smis-debuggable-mode","0")=="1"){
    show_error();
}
if($useRawUser){
    $user->setRawUser("", $filter['autonomous']);
}
$smis_direct_error_before_provider = error_get_last();
register_shutdown_function("smis_direct_shutdown_log_service_api", $x, $smis_direct_error_before_provider);
require_once ($x->provider);
$result = ob_get_clean ();
smis_direct_log_service_api($x, $result, smis_direct_get_last_php_error_for_log($smis_direct_error_before_provider));
if ($CHANGE_COOKIE && ! isset ( $_POST ['smis_help'] )) {
    changeCookie ();
}
echo $result;
